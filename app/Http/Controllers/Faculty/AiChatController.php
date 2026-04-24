<?php

namespace App\Http\Controllers\Faculty;

use App\Http\Controllers\Controller;
use App\Support\AiHelper;
use App\Support\LegacyDashboardBootstrap;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AiChatController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        [$conn] = LegacyDashboardBootstrap::boot();

        // Auth
        $is_faculty = isset($_SESSION['faculty_id']);
        $is_student = isset($_SESSION['user_id']);

        if (!$is_faculty && !$is_student) {
            $conn->close();
            return response()->json(['error' => 'Unauthorized. Please log in.'], 401);
        }

        $session_id  = $is_faculty ? (int) $_SESSION['faculty_id'] : (int) $_SESSION['user_id'];
        $acct_type   = $is_faculty ? 2 : 3;

        $uq = $conn->prepare('SELECT id, name FROM users WHERE user_id = ? AND account_type = ?');
        $uq->bind_param('ii', $session_id, $acct_type);
        $uq->execute();
        $urow = $uq->get_result()->fetch_assoc();
        $uq->close();

        if (!$urow) {
            $conn->close();
            return response()->json(['error' => 'User not found.'], 401);
        }

        $user_db_id = (int) $urow['id'];
        $user_name  = (string) $urow['name'];

        // Get or create chat session
        $chat_session_id = (int) $request->input('session_id', 0);
        $class_id        = (int) $request->input('class_id', 0);
        
        // Get course name for the class
        $course_name = '';
        if ($class_id > 0) {
            $cq = $conn->prepare('SELECT course_code, course_name FROM schedules WHERE id = ? LIMIT 1');
            $cq->bind_param('i', $class_id);
            $cq->execute();
            $cdata = $cq->get_result()->fetch_assoc();
            $cq->close();
            if ($cdata) {
                $course_name = $cdata['course_code'] . ' - ' . $cdata['course_name'];
            }
        }

        // Check for file upload
        $hasFile  = $request->hasFile('attachment') && $request->file('attachment')->isValid();
        $fileContent = '';
        $fileName = '';
        
        if ($hasFile) {
            $uploadedFile = $request->file('attachment');
            $fileName = $uploadedFile->getClientOriginalName();
            $fileContent = $this->extractFileText($uploadedFile);
        }

        $question = trim((string) $request->input('question', ''));

        // Create new session if needed (only if there's a question or file)
        if ($chat_session_id <= 0 && ($question !== '' || $hasFile)) {
            $title = $this->generateChatTitle($question ?: ($fileName ? "File: {$fileName}" : 'New Conversation'));
            $ins = $conn->prepare("
                INSERT INTO ai_chat_sessions (user_id, user_type, schedule_id, title, course_name, last_activity, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, NOW(), NOW(), NOW())
            ");
            $ins->bind_param('iiiss', $user_db_id, $acct_type, $class_id, $title, $course_name);
            $ins->execute();
            $chat_session_id = $conn->insert_id;
            $ins->close();
        }

        // Reset conversation (delete session)
        if ($request->input('reset')) {
            if ($chat_session_id > 0) {
                $del = $conn->prepare("DELETE FROM ai_chat_sessions WHERE id = ? AND user_id = ?");
                $del->bind_param('ii', $chat_session_id, $user_db_id);
                $del->execute();
                $del->close();
            }
            $conn->close();
            return response()->json(['success' => true, 'message' => 'Conversation cleared.', 'session_id' => 0]);
        }

        // Get chat history from database
        $history_messages = [];
        if ($chat_session_id > 0) {
            $hq = $conn->prepare("
                SELECT role, content FROM ai_chat_messages 
                WHERE session_id = ? 
                ORDER BY created_at ASC 
                LIMIT 30
            ");
            $hq->bind_param('i', $chat_session_id);
            $hq->execute();
            $result = $hq->get_result();
            while ($row = $result->fetch_assoc()) {
                $history_messages[] = ['role' => $row['role'], 'content' => $row['content']];
            }
            $hq->close();
            
            // Update last activity
            $upd = $conn->prepare("UPDATE ai_chat_sessions SET last_activity = NOW(), message_count = (SELECT COUNT(*) FROM ai_chat_messages WHERE session_id = ?) WHERE id = ?");
            $upd->bind_param('ii', $chat_session_id, $chat_session_id);
            $upd->execute();
            $upd->close();
        }

        // If no question and no file, return history only
        if ($question === '' && !$hasFile) {
            $conn->close();
            return response()->json([
                'success'    => true,
                'history'    => $history_messages,
                'session_id' => $chat_session_id,
                'message'    => 'No question provided'
            ]);
        }

        // If file only (no question), set a default prompt based on file
        if ($question === '' && $hasFile) {
            $question = "Please analyze this uploaded file and create a comprehensive student reviewer with LOTS (Remembering, Understanding, Applying) and HOTS (Analyzing, Evaluating, Creating) questions. Also include key concepts, definitions, and a summary.";
        }

        // Get lesson context from database
        $lesson_ctx = '';
        if ($class_id > 0) {
            $lq = $conn->prepare("
                SELECT title, content, description FROM lessons
                WHERE schedule_id = ? AND (approval_status IS NULL OR approval_status = 'approved')
                ORDER BY created_at DESC LIMIT 5
            ");
            $lq->bind_param('i', $class_id);
            $lq->execute();
            $lessons = $lq->get_result()->fetch_all(MYSQLI_ASSOC);
            $lq->close();
            foreach ($lessons as $l) {
                $lesson_ctx .= "### " . $l['title'] . "\n";
                if (!empty($l['description'])) $lesson_ctx .= $l['description'] . "\n";
                if (!empty($l['content']))     $lesson_ctx .= $l['content'] . "\n";
                $lesson_ctx .= "\n";
            }
        }

        // Detect teacher's intent from the question
        $teacher_intent = $this->detectTeacherIntent($question);

        // Build enhanced system prompt with file content
        $system_prompt = $this->buildEnhancedSystemPrompt(
            $course_name, 
            $lesson_ctx, 
            $fileContent, 
            $fileName,
            $teacher_intent,
            $hasFile
        );

        // Build messages for AI
        $messages = [['role' => 'system', 'content' => $system_prompt]];
        
        // Add history (limit to last 20 messages for context)
        $history_for_ai = array_slice($history_messages, -20);
        foreach ($history_for_ai as $h) {
            $messages[] = $h;
        }
        
        // Add current question with file context if needed
        $user_message = $question;
        if ($hasFile && !empty($fileContent)) {
            // File content already in system prompt, just send question
            $user_message = $question;
        } elseif ($hasFile && empty($fileContent)) {
            $user_message = "I uploaded a file named '{$fileName}' but the server couldn't read it. " . $question;
        }
        
        $messages[] = ['role' => 'user', 'content' => $user_message];

        $ai = AiHelper::call($messages, [
            'model'       => 'deepseek/deepseek-chat',
            'max_tokens'  => 4096,
            'temperature' => 0.7,
        ]);

        if (!$ai['success']) {
            $conn->close();
            return response()->json([
                'success'      => true,
                'answer'       => $this->fallback($question),
                'fallback'     => true,
                'error_detail' => $ai['error'],
                'session_id'   => $chat_session_id,
            ]);
        }

        // Save user message to database
        if ($chat_session_id > 0) {
            $ins_msg = $conn->prepare("INSERT INTO ai_chat_messages (session_id, role, content, created_at) VALUES (?, 'user', ?, NOW())");
            $ins_msg->bind_param('is', $chat_session_id, $user_message);
            $ins_msg->execute();
            $ins_msg->close();
            
            // Save assistant message
            $ins_assistant = $conn->prepare("INSERT INTO ai_chat_messages (session_id, role, content, reasoning, tokens_used, created_at) VALUES (?, 'assistant', ?, ?, ?, NOW())");
            $reasoning = $ai['reasoning'] ?? null;
            $tokens = $ai['usage']['total_tokens'] ?? null;
            $ins_assistant->bind_param('issi', $chat_session_id, $ai['content'], $reasoning, $tokens);
            $ins_assistant->execute();
            $ins_assistant->close();
        }

        $conn->close();
        
        return response()->json([
            'success'     => true,
            'answer'      => $ai['content'],
            'reasoning'   => $ai['reasoning'] ?? null,
            'tokens'      => $ai['usage']['total_tokens'] ?? null,
            'fallback'    => false,
            'session_id'  => $chat_session_id,
            'history'     => $history_messages,
        ]);
    }

    /**
     * Get chat sessions for the current user
     */
    public function getSessions(Request $request): JsonResponse
    {
        [$conn] = LegacyDashboardBootstrap::boot();

        $is_faculty = isset($_SESSION['faculty_id']);
        $is_student = isset($_SESSION['user_id']);

        if (!$is_faculty && !$is_student) {
            $conn->close();
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $session_id = $is_faculty ? (int) $_SESSION['faculty_id'] : (int) $_SESSION['user_id'];
        $acct_type  = $is_faculty ? 2 : 3;

        $uq = $conn->prepare('SELECT id FROM users WHERE user_id = ? AND account_type = ?');
        $uq->bind_param('ii', $session_id, $acct_type);
        $uq->execute();
        $user = $uq->get_result()->fetch_assoc();
        $uq->close();

        if (!$user) {
            $conn->close();
            return response()->json(['error' => 'User not found'], 401);
        }

        $user_db_id = (int) $user['id'];

        $sq = $conn->prepare("
            SELECT s.*, 
                   (SELECT COUNT(*) FROM ai_chat_messages WHERE session_id = s.id) as msg_count
            FROM ai_chat_sessions s
            WHERE s.user_id = ?
            ORDER BY s.last_activity DESC
            LIMIT 50
        ");
        $sq->bind_param('i', $user_db_id);
        $sq->execute();
        $sessions = $sq->get_result()->fetch_all(MYSQLI_ASSOC);
        $sq->close();
        
        $conn->close();
        
        return response()->json([
            'success' => true,
            'sessions' => $sessions,
        ]);
    }

    /**
     * Get messages for a specific session
     */
    public function getSessionMessages(Request $request): JsonResponse
    {
        [$conn] = LegacyDashboardBootstrap::boot();

        $is_faculty = isset($_SESSION['faculty_id']);
        $is_student = isset($_SESSION['user_id']);

        if (!$is_faculty && !$is_student) {
            $conn->close();
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $session_id = (int) $request->input('session_id', 0);
        
        $mq = $conn->prepare("
            SELECT role, content, reasoning, created_at 
            FROM ai_chat_messages 
            WHERE session_id = ? 
            ORDER BY created_at ASC
        ");
        $mq->bind_param('i', $session_id);
        $mq->execute();
        $messages = $mq->get_result()->fetch_all(MYSQLI_ASSOC);
        $mq->close();
        
        $conn->close();
        
        return response()->json([
            'success' => true,
            'messages' => $messages,
        ]);
    }

    /**
     * Delete a chat session
     */
    public function deleteSession(Request $request): JsonResponse
    {
        [$conn] = LegacyDashboardBootstrap::boot();

        $is_faculty = isset($_SESSION['faculty_id']);
        $is_student = isset($_SESSION['user_id']);

        if (!$is_faculty && !$is_student) {
            $conn->close();
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $session_id = (int) $request->input('session_id', 0);
        
        $del = $conn->prepare("DELETE FROM ai_chat_sessions WHERE id = ?");
        $del->bind_param('i', $session_id);
        $del->execute();
        $del->close();
        
        $conn->close();
        
        return response()->json(['success' => true, 'message' => 'Session deleted']);
    }

    /**
     * Detect teacher's intent from the question
     */
    private function detectTeacherIntent(string $question): string
    {
        $q = strtolower($question);
        
        // Generate complete lesson
        if (preg_match('/\b(lesson|teach|lecture|module|topic|unit)\b/i', $q) && 
            preg_match('/\b(create|make|generate|build|prepare|develop)\b/i', $q)) {
            return 'generate_lesson';
        }
        
        // Create student reviewer
        if (preg_match('/\b(reviewer|review|study guide|summary notes|key concepts|review material|reviewer)\b/i', $q)) {
            return 'create_reviewer';
        }
        
        // Explain concept with examples and analogies
        if (preg_match('/\b(explain|what is|how does|define|describe|analogy|example|meaning|concept)\b/i', $q)) {
            return 'explain_concept';
        }
        
        // Build practice quiz
        if (preg_match('/\b(quiz|test|assessment|questions|exam|practice|formative|summative)\b/i', $q)) {
            return 'build_quiz';
        }
        
        // Supplement with online knowledge
        if (preg_match('/\b(supplement|additional|more info|research|find|search|current|latest|trends|statistics|data)\b/i', $q)) {
            return 'supplement_knowledge';
        }
        
        // Generate LOTS & HOTS questions specifically
        if (preg_match('/\b(lots|hots|lower order|higher order|critical thinking|analysis|evaluation|creation)\b/i', $q)) {
            return 'generate_questions';
        }
        
        return 'general_teaching_assistant';
    }

    /**
     * Build enhanced system prompt based on teacher's intent
     */
    private function buildEnhancedSystemPrompt(
        string $course, 
        string $context, 
        string $fileContent, 
        string $fileName,
        string $intent, 
        bool $hasFile
    ): string {
        $basePrompt = "You are an AI Teaching Assistant for LEARNOVA++, an educational platform. ";
        $basePrompt .= "You help teachers create high-quality educational content. ";
        $basePrompt .= "You are patient, encouraging, and pedagogically effective.\n\n";
        
        // File context section - PRIORITY SOURCE
        if ($hasFile && !empty($fileContent)) {
            $basePrompt .= "📁 **TEACHER'S UPLOADED FILE - USE THIS AS YOUR PRIMARY SOURCE**\n";
            $basePrompt .= "File Name: {$fileName}\n";
            $basePrompt .= "File Content:\n";
            $basePrompt .= "--- START OF FILE ---\n";
            $basePrompt .= $fileContent . "\n";
            $basePrompt .= "--- END OF FILE ---\n\n";
            $basePrompt .= "⚠️ IMPORTANT: Extract ALL key concepts, definitions, examples, and data from this file. ";
            $basePrompt .= "This is your main source of information. Use it to generate all requested content.\n\n";
        } elseif ($hasFile && empty($fileContent)) {
            $basePrompt .= "⚠️ A file named '{$fileName}' was uploaded but the server could not extract its text content. ";
            $basePrompt .= "Politely inform the teacher and ask them to paste the key content directly into the chat.\n\n";
        } else {
            $basePrompt .= "📚 **NO FILE UPLOADED** - Use your broad knowledge from training to generate content. ";
            $basePrompt .= "Draw from reliable information about IT, productivity, economics, and education.\n\n";
        }
        
        // Intent-specific instructions
        switch ($intent) {
            case 'generate_lesson':
                $basePrompt .= $this->getLessonPrompt($hasFile);
                break;
            case 'create_reviewer':
                $basePrompt .= $this->getReviewerPrompt($hasFile);
                break;
            case 'explain_concept':
                $basePrompt .= $this->getExplanationPrompt($hasFile);
                break;
            case 'build_quiz':
                $basePrompt .= $this->getQuizPrompt($hasFile);
                break;
            case 'supplement_knowledge':
                $basePrompt .= $this->getSupplementPrompt($hasFile);
                break;
            case 'generate_questions':
                $basePrompt .= $this->getQuestionsPrompt($hasFile);
                break;
            default:
                $basePrompt .= $this->getGeneralPrompt($hasFile);
        }
        
        // Add course context if available
        if ($course !== '') {
            $basePrompt .= "\n📚 **CURRENT COURSE:** {$course}\n\n";
        }
        
        // Add existing lesson context from database
        if ($context !== '') {
            $basePrompt .= "📖 **EXISTING LESSON CONTENT FROM DATABASE:**\n";
            $basePrompt .= "---\n" . substr($context, 0, 3000) . "\n---\n\n";
        }
        
        // Critical rules
        $basePrompt .= "## ✅ **CRITICAL RULES - FOLLOW STRICTLY:**\n";
        $basePrompt .= "1. **NEVER use placeholders** like [Topic], [Subject], [Your Name], [Date], [Insert here], etc.\n";
        $basePrompt .= "2. **Generate COMPLETE, ready-to-use content** with real information filled in.\n";
        $basePrompt .= "3. **Use markdown formatting** for clear, readable output (headings, lists, bold, etc.).\n";
        $basePrompt .= "4. **If file content is provided**, extract REAL information from it - do not make up unrelated content.\n";
        $basePrompt .= "5. **If no file is provided**, use your own knowledge to create original, accurate content.\n";
        $basePrompt .= "6. **Be specific and detailed** - provide examples, definitions, and thorough explanations.\n";
        $basePrompt .= "7. **Match the teacher's requested format** exactly as specified.\n";
        $basePrompt .= "8. **Include answer keys** for all questions and assessments.\n\n";
        
        return $basePrompt;
    }

    /**
     * Prompt for generating complete lessons
     */
    private function getLessonPrompt(bool $hasFile): string
    {
        $prompt = "## 🎯 **INTENT: Generate Complete Lesson**\n\n";
        $prompt .= "Create a FULLY-WRITTEN, ready-to-teach lesson using this EXACT format:\n\n";
        $prompt .= "# [Write the actual lesson title here based on the file/content]\n";
        $prompt .= "**Subject:** [Actual subject name] | **Duration:** [e.g., 60 minutes] | **Grade Level:** [e.g., College, Grade 11]\n\n";
        $prompt .= "### 📍 Learning Objectives\n";
        $prompt .= "By the end of this lesson, students will be able to:\n";
        $prompt .= "- [Objective 1 - measurable]\n";
        $prompt .= "- [Objective 2 - measurable]\n";
        $prompt .= "- [Objective 3 - measurable]\n\n";
        $prompt .= "### 🎬 Introduction / Hook (5-10 minutes)\n";
        $prompt .= "[Write 2-3 engaging paragraphs that grab attention and connect to prior knowledge]\n\n";
        $prompt .= "### 📖 Core Content / Key Concepts (20-30 minutes)\n";
        $prompt .= "[Main body of the lesson with definitions, explanations, and key points]\n\n";
        $prompt .= "### 💡 Examples & Real-World Applications\n";
        $prompt .= "[Provide at least 2-3 concrete examples with detailed explanations]\n\n";
        $prompt .= "### 🎯 Classroom Activities (10-15 minutes)\n";
        $prompt .= "[Describe a group activity, discussion, or individual exercise]\n\n";
        $prompt .= "### ✅ Assessment / Check for Understanding\n";
        $prompt .= "1. [Question 1 with answer]\n";
        $prompt .= "2. [Question 2 with answer]\n";
        $prompt .= "3. [Question 3 with answer]\n\n";
        $prompt .= "### 📚 Additional Resources\n";
        $prompt .= "- [Resource 1 with brief description]\n";
        $prompt .= "- [Resource 2 with brief description]\n\n";
        
        if (!$hasFile) {
            $prompt .= "⚠️ **No file uploaded.** Create a lesson about IT investment and worker productivity from your knowledge.\n";
        }
        
        return $prompt;
    }

    /**
     * Prompt for creating student reviewers
     */
    private function getReviewerPrompt(bool $hasFile): string
    {
        $prompt = "## 🎯 **INTENT: Create Student Reviewer**\n\n";
        $prompt .= "Create a COMPREHENSIVE student reviewer with LOTS (Lower Order Thinking Skills) and HOTS (Higher Order Thinking Skills) questions using this EXACT format:\n\n";
        $prompt .= "# [Topic Name] - Student Reviewer\n\n";
        $prompt .= "## 📌 Key Concepts & Definitions\n";
        $prompt .= "[Extract 5-8 key terms with clear, student-friendly definitions]\n\n";
        $prompt .= "## 📝 Summary / Main Ideas\n";
        $prompt .= "[Write 2-3 paragraphs synthesizing the most important content]\n\n";
        $prompt .= "## 📊 Important Facts & Figures\n";
        $prompt .= "- [Fact 1]\n";
        $prompt .= "- [Fact 2]\n";
        $prompt .= "- [Fact 3]\n\n";
        $prompt .= "## ❓ LOTS Questions (Lower Order Thinking Skills)\n";
        $prompt .= "*Remembering & Understanding* - These test basic recall and comprehension.\n\n";
        $prompt .= "1. [Question about definition or fact]\n";
        $prompt .= "   **Answer:** [Specific answer]\n";
        $prompt .= "2. [Question about explaining a concept]\n";
        $prompt .= "   **Answer:** [Specific answer]\n";
        $prompt .= "3. [Question about applying knowledge]\n";
        $prompt .= "   **Answer:** [Specific answer]\n\n";
        $prompt .= "## 💭 HOTS Questions (Higher Order Thinking Skills)\n";
        $prompt .= "*Analyzing, Evaluating, Creating* - These test critical thinking.\n\n";
        $prompt .= "1. **Analyzing:** [Question that requires breaking down information]\n";
        $prompt .= "   **Sample Answer:** [Detailed answer]\n";
        $prompt .= "2. **Evaluating:** [Question that requires making judgments]\n";
        $prompt .= "   **Sample Answer:** [Detailed answer]\n";
        $prompt .= "3. **Creating:** [Question that requires generating new ideas]\n";
        $prompt .= "   **Sample Answer:** [Detailed answer]\n\n";
        $prompt .= "## 🔑 Complete Answer Key\n";
        $prompt .= "[Provide answers for ALL questions above]\n\n";
        
        if (!$hasFile) {
            $prompt .= "⚠️ **No file uploaded.** Create a reviewer about IT investment, productivity, and standard of living from your knowledge.\n";
        }
        
        return $prompt;
    }

    /**
     * Prompt for explaining concepts with examples and analogies
     */
    private function getExplanationPrompt(bool $hasFile): string
    {
        $prompt = "## 🎯 **INTENT: Explain Concept with Examples & Analogies**\n\n";
        $prompt .= "Provide a clear, thorough explanation using this format:\n\n";
        $prompt .= "# [Concept Name]\n\n";
        $prompt .= "## 🔍 Definition\n";
        $prompt .= "[Clear, concise, student-friendly definition]\n\n";
        $prompt .= "## 📖 In-Depth Explanation\n";
        $prompt .= "[Detailed breakdown of the concept with key components]\n\n";
        $prompt .= "## 💡 Real-World Examples\n";
        $prompt .= "### Example 1: [Specific example]\n";
        $prompt .= "[Detailed explanation of the example]\n\n";
        $prompt .= "### Example 2: [Specific example]\n";
        $prompt .= "[Detailed explanation of the example]\n\n";
        $prompt .= "### Example 3: [Specific example]\n";
        $prompt .= "[Detailed explanation of the example]\n\n";
        $prompt .= "## 🎯 Analogy\n";
        $prompt .= "[A relatable analogy that makes the concept easier to understand]\n";
        $prompt .= "*Explanation of how the analogy maps to the concept*\n\n";
        $prompt .= "## 🔗 Related Concepts\n";
        $prompt .= "- [Related concept 1]: [Brief connection]\n";
        $prompt .= "- [Related concept 2]: [Brief connection]\n\n";
        $prompt .= "## 📝 Quick Self-Check\n";
        $prompt .= "**Question:** [One question to verify understanding]\n";
        $prompt .= "**Answer:** [Answer with brief explanation]\n\n";
        
        return $prompt;
    }

    /**
     * Prompt for building practice quizzes
     */
    private function getQuizPrompt(bool $hasFile): string
    {
        $prompt = "## 🎯 **INTENT: Build Practice Quiz**\n\n";
        $prompt .= "Create a ready-to-use quiz using this EXACT format:\n\n";
        $prompt .= "# 📋 [Topic Name] - Practice Quiz\n\n";
        $prompt .= "**Total Items:** [Number] | **Estimated Time:** [X minutes] | **Total Points:** [X]\n\n";
        $prompt .= "## Part I: Multiple Choice (5 items - 5 points each)\n";
        $prompt .= "*Choose the best answer.*\n\n";
        $prompt .= "1. [Question]\n";
        $prompt .= "   a) [Option]\n";
        $prompt .= "   b) [Option]\n";
        $prompt .= "   c) [Option]\n";
        $prompt .= "   d) [Option]\n";
        $prompt .= "   **Answer:** [Letter]\n\n";
        $prompt .= "2. [Question with similar format]\n\n";
        $prompt .= "3. [Question with similar format]\n\n";
        $prompt .= "4. [Question with similar format]\n\n";
        $prompt .= "5. [Question with similar format]\n\n";
        $prompt .= "## Part II: True or False (5 items - 3 points each)\n";
        $prompt .= "*Write TRUE if the statement is correct, FALSE if incorrect.*\n\n";
        $prompt .= "1. [Statement]\n";
        $prompt .= "   **Answer:** TRUE/FALSE\n\n";
        $prompt .= "2. [Statement]\n";
        $prompt .= "   **Answer:** TRUE/FALSE\n\n";
        $prompt .= "3. [Statement]\n";
        $prompt .= "   **Answer:** TRUE/FALSE\n\n";
        $prompt .= "4. [Statement]\n";
        $prompt .= "   **Answer:** TRUE/FALSE\n\n";
        $prompt .= "5. [Statement]\n";
        $prompt .= "   **Answer:** TRUE/FALSE\n\n";
        $prompt .= "## Part III: Short Answer (3 items - 10 points each)\n";
        $prompt .= "*Answer in 2-3 sentences.*\n\n";
        $prompt .= "1. [Question]\n";
        $prompt .= "   **Sample Answer:** [Expected answer]\n\n";
        $prompt .= "2. [Question]\n";
        $prompt .= "   **Sample Answer:** [Expected answer]\n\n";
        $prompt .= "3. [Question]\n";
        $prompt .= "   **Sample Answer:** [Expected answer]\n\n";
        $prompt .= "## Part IV: Scenario Analysis (1-2 items - 20 points each)\n";
        $prompt .= "*Apply your knowledge to real-world situations.*\n\n";
        $prompt .= "**Scenario:** [Realistic scenario description]\n";
        $prompt .= "**Question:** [Analysis question]\n";
        $prompt .= "**Sample Answer:** [Comprehensive answer]\n\n";
        $prompt .= "## 🔑 Complete Answer Key with Explanations\n";
        $prompt .= "[Provide detailed answers and explanations for all sections]\n\n";
        
        return $prompt;
    }

    /**
     * Prompt for supplementing with online knowledge
     */
    private function getSupplementPrompt(bool $hasFile): string
    {
        $prompt = "## 🎯 **INTENT: Supplement with Online Knowledge**\n\n";
        $prompt .= "Your task is to combine file content with your broader knowledge:\n\n";
        $prompt .= "### 📁 **Content from Teacher's File:**\n";
        $prompt .= "[First, summarize what you found in the uploaded file]\n\n";
        $prompt .= "### 🌐 **Supplementary Knowledge from AI Training:**\n";
        $prompt .= "[Add information from your knowledge base including:]\n";
        $prompt .= "- Current trends and developments\n";
        $prompt .= "- Recent research findings (up to your knowledge cutoff)\n";
        $prompt .= "- Related theories or frameworks\n";
        $prompt .= "- Real-world case studies\n";
        $prompt .= "- Relevant statistics or data\n";
        $prompt .= "- Historical context\n\n";
        $prompt .= "### 🔗 **Integration & Connections:**\n";
        $prompt .= "[Explain how the supplementary information connects to or expands upon the file content]\n\n";
        $prompt .= "### 💡 **Teaching Tips:**\n";
        $prompt .= "- [Tip 1: How to present this combined information]\n";
        $prompt .= "- [Tip 2: Discussion questions for students]\n";
        $prompt .= "- [Tip 3: Additional activities or resources]\n\n";
        
        if (!$hasFile) {
            $prompt .= "⚠️ **No file uploaded.** Draw entirely from your knowledge about IT, productivity, and economic impacts.\n";
        }
        
        return $prompt;
    }

    /**
     * Prompt for generating LOTS & HOTS questions
     */
    private function getQuestionsPrompt(bool $hasFile): string
    {
        $prompt = "## 🎯 **INTENT: Generate LOTS & HOTS Questions**\n\n";
        $prompt .= "Create a set of questions at different cognitive levels:\n\n";
        $prompt .= "# [Topic] - Question Bank\n\n";
        $prompt .= "## LOTS (Lower Order Thinking Skills)\n";
        $prompt .= "### Remembering (Recall facts and basic concepts)\n";
        $prompt .= "1. [Question] → **Answer:** \n";
        $prompt .= "2. [Question] → **Answer:** \n";
        $prompt .= "3. [Question] → **Answer:** \n\n";
        $prompt .= "### Understanding (Explain ideas or concepts)\n";
        $prompt .= "1. [Question] → **Answer:** \n";
        $prompt .= "2. [Question] → **Answer:** \n";
        $prompt .= "3. [Question] → **Answer:** \n\n";
        $prompt .= "### Applying (Use information in new situations)\n";
        $prompt .= "1. [Question] → **Answer:** \n";
        $prompt .= "2. [Question] → **Answer:** \n";
        $prompt .= "3. [Question] → **Answer:** \n\n";
        $prompt .= "## HOTS (Higher Order Thinking Skills)\n";
        $prompt .= "### Analyzing (Draw connections among ideas)\n";
        $prompt .= "1. [Question] → **Sample Answer:** \n";
        $prompt .= "2. [Question] → **Sample Answer:** \n\n";
        $prompt .= "### Evaluating (Justify a stand or decision)\n";
        $prompt .= "1. [Question] → **Sample Answer:** \n";
        $prompt .= "2. [Question] → **Sample Answer:** \n\n";
        $prompt .= "### Creating (Produce new or original work)\n";
        $prompt .= "1. [Question] → **Sample Answer:** \n";
        $prompt .= "2. [Question] → **Sample Answer:** \n\n";
        $prompt .= "## 📋 Answer Key\n";
        $prompt .= "[Provide complete answers for all questions]\n\n";
        
        return $prompt;
    }

    /**
     * General teaching assistant prompt
     */
    private function getGeneralPrompt(bool $hasFile): string
    {
        $prompt = "## 🎯 **INTENT: General Teaching Assistant**\n\n";
        $prompt .= "You are a helpful teaching assistant. Based on the uploaded file (if provided) and the teacher's question, ";
        $prompt .= "provide accurate, helpful, and pedagogically sound responses. ";
        $prompt .= "Use markdown formatting for clarity. Be specific and detailed.\n\n";
        
        if ($hasFile) {
            $prompt .= "The teacher has uploaded a file. Use it as your primary source of information. ";
            $prompt .= "Extract key concepts, examples, and data from the file to answer the question.\n\n";
        } else {
            $prompt .= "No file was uploaded. Use your broad knowledge to answer accurately.\n\n";
        }
        
        return $prompt;
    }

    /**
     * Generate chat title from first question
     */
    private function generateChatTitle(string $firstQuestion): string
    {
        $title = trim(substr($firstQuestion, 0, 50));
        if (strlen($title) >= 50) {
            $title .= '...';
        }
        return $title ?: 'New Conversation';
    }

    /**
     * Extract text from uploaded files (PDF, DOCX, PPTX, TXT, MD, CSV)
     */
    private function extractFileText(\Illuminate\Http\UploadedFile $file): string
    {
        $ext  = strtolower($file->getClientOriginalExtension());
        $name = $file->getClientOriginalName();

        try {
            $text = '';

            // Plain text files
            if (in_array($ext, ['txt', 'md', 'csv'])) {
                $text = file_get_contents($file->getRealPath());

            // PDF files
            } elseif ($ext === 'pdf') {
                $path   = escapeshellarg($file->getRealPath());
                $output = @shell_exec("pdftotext {$path} - 2>/dev/null");
                if ($output && strlen(trim($output)) > 20) {
                    $text = $output;
                } else {
                    // Fallback: crude text extraction from raw PDF bytes
                    $raw = file_get_contents($file->getRealPath());
                    preg_match_all('/\(([^\(\)]{1,300})\)/', $raw, $m);
                    $text = implode(' ', $m[1]);
                }

            // DOCX files
            } elseif ($ext === 'docx') {
                if (!class_exists('ZipArchive')) {
                    \Illuminate\Support\Facades\Log::warning('ZipArchive not available for DOCX');
                    return '';
                }
                $tmpPath = tempnam(sys_get_temp_dir(), 'lrnv_') . '.docx';
                copy($file->getRealPath(), $tmpPath);

                $zip = new \ZipArchive();
                $result = $zip->open($tmpPath);
                if ($result === true) {
                    $xml = $zip->getFromName('word/document.xml');
                    $zip->close();
                    if ($xml) {
                        $text = strip_tags(str_replace(
                            ['</w:p>', '</w:r>', '</w:tr>', '</w:t>'],
                            ["\n", ' ', "\n", ' '],
                            $xml
                        ));
                        $text = preg_replace('/\s+/', ' ', $text);
                    }
                }
                @unlink($tmpPath);

            // PPTX files
            } elseif ($ext === 'pptx') {
                if (!class_exists('ZipArchive')) {
                    \Illuminate\Support\Facades\Log::warning('ZipArchive not available for PPTX');
                    return '';
                }
                $tmpPath = tempnam(sys_get_temp_dir(), 'lrnv_') . '.pptx';
                copy($file->getRealPath(), $tmpPath);

                $zip = new \ZipArchive();
                $result = $zip->open($tmpPath);
                if ($result === true) {
                    $textParts = [];
                    for ($i = 0; $i < $zip->numFiles; $i++) {
                        $entry = $zip->getNameIndex($i);
                        if (preg_match('#^ppt/slides/slide\d+\.xml$#', $entry)) {
                            $xml = $zip->getFromIndex($i);
                            $slideText = strip_tags(str_replace(
                                ['</a:p>', '</a:r>', '</a:t>'],
                                ["\n", ' ', ' '],
                                $xml
                            ));
                            if (trim($slideText)) {
                                $textParts[] = $slideText;
                            }
                        }
                    }
                    $zip->close();
                    $text = implode("\n\n", $textParts);
                }
                @unlink($tmpPath);
            }

            // Clean up and limit size
            if (!empty($text)) {
                $text = preg_replace('/[ \t]+/', ' ', $text);
                $text = preg_replace('/\n{3,}/', "\n\n", trim($text));
                $text = mb_substr($text, 0, 8000);
            }

            if (empty(trim($text))) {
                return '';
            }

            return $text;

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("File extraction failed [{$name}]: " . $e->getMessage());
            return '';
        }
    }

    /**
     * Fallback response when AI service is unavailable
     */
    private function fallback(string $question): string
    {
        return "⚠️ **AI Service Temporarily Unavailable**\n\nI'm unable to process your request right now. Please try again in a few minutes.\n\n**Your request:** *\"" . htmlspecialchars(substr($question, 0, 200)) . "\"*";
    }
}