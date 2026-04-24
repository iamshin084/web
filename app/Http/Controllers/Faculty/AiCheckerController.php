<?php

namespace App\Http\Controllers\Faculty;

use App\Http\Controllers\Controller;
use App\Support\AiHelper;
use App\Support\LegacyDashboardBootstrap;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiCheckerController extends Controller
{
    public function show(Request $request)
    {
        [$conn] = LegacyDashboardBootstrap::boot();
        require_once app_path('Support/ai_checker_runtime.php');
        $data = learnova_ai_checker_run($request, $conn);
        $conn->close();
        return view('faculty.ai-checker', $data);
    }

    public function analyze(Request $request): JsonResponse
    {
        [$conn] = LegacyDashboardBootstrap::boot();
        require_once app_path('Support/ai_checker_runtime.php');
        $pageData = learnova_ai_checker_run($request, $conn);
        $user_db_id = $pageData['user_db_id'];

        $text          = (string) $request->input('text', '');
        $analysis_type = (string) $request->input('analysis_type', 'grammar');

        $analysis = $this->analyzeWithAI($text, $analysis_type);

        // Log to DB (non-critical)
        try {
            $sq = $conn->prepare("
                INSERT INTO content_analysis_logs (content_type, content_text, analysis_results, ai_score, feedback)
                VALUES (?, ?, ?, ?, ?)
            ");
            if ($sq) {
                $results_json = json_encode($analysis);
                $ai_score     = (float) ($analysis['score'] ?? 0);
                $feedback_raw = $analysis['feedback'] ?? null;
                $feedback_str = is_array($feedback_raw) ? json_encode($feedback_raw) : (string) ($feedback_raw ?? '');
                $sq->bind_param('sssds', $analysis_type, $text, $results_json, $ai_score, $feedback_str);
                $sq->execute();
                $sq->close();
            }
        } catch (\Exception $e) {
            \Log::warning('AI Checker: log save failed — ' . $e->getMessage());
        }

        $conn->close();
        return response()->json($analysis);
    }

    private function analyzeWithAI(string $text, string $type): array
    {
        $prompts = [
            'grammar' => "You are an expert English grammar checker for academic writing. Analyze the following text and return a JSON response with EXACTLY this structure (no markdown, no code fences, just raw JSON):\n{\n  \"score\": <number 0-100>,\n  \"errors\": {\n    \"count\": <total errors>,\n    \"types\": {\n      \"subject_verb_agreement\": <count>,\n      \"punctuation\": <count>,\n      \"spelling\": <count>,\n      \"sentence_structure\": <count>\n    },\n    \"suggestions\": [\"suggestion 1\", \"suggestion 2\", \"suggestion 3\"]\n  },\n  \"corrections\": {\n    \"original\": \"<problematic sentence>\",\n    \"suggested\": \"<corrected version>\"\n  }\n}\n\nTEXT TO ANALYZE:\n",
            'plagiarism' => "You are an academic integrity specialist. Analyze the following text for signs of plagiarism, AI-generated content, and originality. Return a JSON response with EXACTLY this structure (no markdown, no code fences, just raw JSON):\n{\n  \"score\": <number 0-100 representing originality>,\n  \"similarity_percentage\": <estimated % of non-original content>,\n  \"unique_score\": <number 0-100>,\n  \"sources\": [{\"source\": \"<likely source type>\", \"similarity\": <percentage>}],\n  \"recommendation\": \"<detailed assessment and advice>\"\n}\n\nTEXT TO ANALYZE:\n",
            'clarity' => "You are a readability and clarity expert for academic writing. Analyze the following text and return a JSON response with EXACTLY this structure (no markdown, no code fences, just raw JSON):\n{\n  \"score\": <number 0-100>,\n  \"readability_score\": <Flesch readability score 0-100>,\n  \"grade_level\": <estimated grade level>,\n  \"feedback\": {\n    \"strengths\": [\"strength 1\", \"strength 2\"],\n    \"improvements\": [\"improvement 1\", \"improvement 2\", \"improvement 3\"]\n  },\n  \"suggestions\": \"<overall suggestion>\"\n}\n\nTEXT TO ANALYZE:\n",
            'sentiment' => "You are a text sentiment and tone analysis expert. Analyze the following text and return a JSON response with EXACTLY this structure (no markdown, no code fences, just raw JSON):\n{\n  \"score\": <number 0-100, 50 is neutral>,\n  \"polarity\": <number -1 to 1>,\n  \"subjectivity\": <number 0-100>,\n  \"tones\": {\n    \"academic\": <% 0-100>,\n    \"professional\": <% 0-100>,\n    \"formal\": <% 0-100>\n  },\n  \"emotion\": {\n    \"positive\": <% 0-100>,\n    \"neutral\": <% 0-100>,\n    \"negative\": <% 0-100>\n  }\n}\n\nTEXT TO ANALYZE:\n",
        ];

        $prompt = ($prompts[$type] ?? $prompts['grammar']) . $text;

        $messages = [
            ['role' => 'system', 'content' => 'You are a precise text analysis tool. Always respond with valid JSON only. No markdown formatting, no code fences, no explanations outside the JSON.'],
            ['role' => 'user',   'content' => $prompt],
        ];

        $response = AiHelper::call($messages, [
            'model'       => 'deepseek/deepseek-chat',
            'max_tokens'  => 1024,
            'temperature' => 0.3,
        ]);

        if ($response['success']) {
            $content = preg_replace('/^```(?:json)?\s*/m', '', (string) $response['content']);
            $content = preg_replace('/\s*```$/m', '', $content);
            $content = trim($content);
            $parsed  = json_decode($content, true);
            if ($parsed && is_array($parsed)) {
                return $parsed;
            }
        }

        return $this->fallbackAnalysis($type, $text);
    }

    private function fallbackAnalysis(string $type, string $text): array
    {
        $fallbacks = [
            'grammar' => [
                'score'       => 70,
                'errors'      => [
                    'count'   => 0,
                    'types'   => ['subject_verb_agreement' => 0, 'punctuation' => 0, 'spelling' => 0, 'sentence_structure' => 0],
                    'suggestions' => ['AI analysis unavailable. Please try again later.'],
                ],
                'corrections' => ['original' => substr($text, 0, 200), 'suggested' => 'AI service temporarily unavailable'],
            ],
            'plagiarism' => [
                'score'                 => 0,
                'similarity_percentage' => 0,
                'unique_score'          => 0,
                'sources'               => [],
                'recommendation'        => 'AI analysis unavailable. Please try again later.',
            ],
            'clarity' => [
                'score'            => 0,
                'readability_score'=> 0,
                'grade_level'      => 0,
                'feedback'         => ['strengths' => ['Analysis pending'], 'improvements' => ['AI service temporarily unavailable']],
                'suggestions'      => 'Please try again later.',
            ],
            'sentiment' => [
                'score'       => 50,
                'polarity'    => 0,
                'subjectivity'=> 50,
                'tones'       => ['academic' => 0, 'professional' => 0, 'formal' => 0],
                'emotion'     => ['positive' => 0, 'neutral' => 100, 'negative' => 0],
            ],
        ];

        return $fallbacks[$type] ?? $fallbacks['grammar'];
    }
}
