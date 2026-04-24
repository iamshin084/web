@php
    $active_nav = 'ai-tutor';
@endphp
@extends('layouts.faculty')

@section('title', 'AI Learning Assistant')

@section('before_html')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
@endsection

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/ai-tutor.css') }}">
    <style>
        .ai-assistant-layout {
            display: flex;
            gap: 0;
            height: calc(100vh - 120px);
            position: relative;
        }

        /* Sidebar */
        .chat-history-sidebar {
            width: 280px;
            background: white;
            border-radius: 1rem 0 0 1rem;
            border-right: 1px solid rgba(0,0,0,0.08);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            flex-shrink: 0;
            transition: all 0.3s ease;
        }
        .sidebar-header {
            padding: 1.25rem;
            border-bottom: 1px solid rgba(0,0,0,0.08);
        }
        .sidebar-new-chat-btn {
            width: 100%;
            padding: 0.75rem;
            background: linear-gradient(135deg, #0d6efd 0%, #0b5ed7 100%);
            color: white;
            border: none;
            border-radius: 0.75rem;
            font-weight: 600;
            font-size: 0.875rem;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        .sidebar-new-chat-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(13,110,253,0.3);
        }
        .sessions-list {
            flex: 1;
            overflow-y: auto;
            padding: 0.75rem;
        }
        .session-group { margin-bottom: 1.25rem; }
        .session-group-title {
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #6c757d;
            padding: 0.5rem 0.75rem;
        }
        .session-item {
            padding: 0.75rem;
            border-radius: 0.75rem;
            cursor: pointer;
            transition: all 0.2s ease;
            margin-bottom: 0.25rem;
            position: relative;
        }
        .session-item:hover { background: #f8f9fa; }
        .session-item.active {
            background: rgba(13,110,253,0.1);
            border-left: 3px solid #0d6efd;
        }
        .session-title {
            font-weight: 600;
            font-size: 0.85rem;
            color: #1e293b;
            margin-bottom: 0.25rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 0.25rem;
        }
        .session-title span {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            flex: 1;
        }
        .session-meta {
            font-size: 0.65rem;
            color: #94a3b8;
            display: flex;
            gap: 0.75rem;
        }
        .delete-session {
            opacity: 0;
            background: none;
            border: none;
            color: #dc3545;
            cursor: pointer;
            padding: 0.25rem;
            border-radius: 0.375rem;
            transition: all 0.2s;
            flex-shrink: 0;
        }
        .session-item:hover .delete-session { opacity: 1; }
        .delete-session:hover { background: rgba(220,53,69,0.1); }

        /* Main Chat */
        .chat-container {
            flex: 1;
            background: white;
            border-radius: 0 1rem 1rem 0;
            display: flex;
            flex-direction: column;
            height: 100%;
            min-width: 0;
        }

        /* File Upload */
        .upload-btn {
            background: none;
            border: 1.5px solid #e2e8f0;
            border-radius: 50%;
            width: 36px;
            height: 36px;
            min-width: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: #64748b;
            font-size: 1rem;
            transition: all 0.2s;
            flex-shrink: 0;
        }
        .upload-btn:hover {
            background: #eff6ff;
            border-color: #0d6efd;
            color: #0d6efd;
        }
        .file-preview-bar {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.4rem 1.25rem;
            background: #eff6ff;
            border-top: 1px solid #bfdbfe;
            font-size: 0.82rem;
            color: #1d4ed8;
        }
        .remove-file-btn {
            background: none;
            border: none;
            color: #64748b;
            cursor: pointer;
            padding: 0.1rem 0.3rem;
            border-radius: 0.25rem;
            margin-left: auto;
        }
        .remove-file-btn:hover { background: #fee2e2; color: #dc2626; }

        /* Message extras */
        .message-bubble pre {
            background: rgba(0,0,0,0.05);
            padding: 0.6rem 0.8rem;
            border-radius: 0.5rem;
            overflow-x: auto;
            font-size: 0.78rem;
            margin: 0.4rem 0;
            white-space: pre-wrap;
            word-break: break-word;
        }
        .message-bubble code {
            font-family: 'Courier New', monospace;
            font-size: 0.82em;
            background: rgba(0,0,0,0.07);
            padding: 0.1rem 0.3rem;
            border-radius: 0.25rem;
        }
        .message-bubble pre code { background: none; padding: 0; }
        .message-bubble h3 { font-size: 1.1rem; font-weight: 700; margin: 0.6rem 0 0.2rem; }
        .message-bubble h4 { font-size: 1rem; font-weight: 700; margin: 0.5rem 0 0.2rem; }
        .message-bubble ul, .message-bubble ol { padding-left: 1.3rem; margin: 0.3rem 0; }
        .message-bubble li { margin-bottom: 0.2rem; }
        .message-bubble hr { border: none; border-top: 1px solid rgba(0,0,0,0.1); margin: 0.5rem 0; }

        /* Mobile */
        .sidebar-toggle {
            display: none;
            position: fixed;
            left: 1rem;
            top: 80px;
            z-index: 1000;
            background: #0d6efd;
            color: white;
            border: none;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }
        @media (max-width: 768px) {
            .sidebar-toggle { display: flex; align-items: center; justify-content: center; }
            .chat-history-sidebar {
                position: fixed; left: -280px; top: 0;
                height: 100vh; z-index: 1050; border-radius: 0;
            }
            .chat-history-sidebar.open { left: 0; }
            .chat-container { border-radius: 1rem; }
        }
    </style>
@endsection

@section('content')
<button class="sidebar-toggle" id="sidebarToggle" onclick="toggleSidebar()">
    <i class="bi bi-chat-left-text"></i>
</button>

<div class="ai-assistant-layout">

    {{-- Sidebar --}}
    <div class="chat-history-sidebar" id="chatSidebar">
        <div class="sidebar-header">
            <button class="sidebar-new-chat-btn" onclick="startNewChat()">
                <i class="bi bi-plus-lg"></i> New Chat
            </button>
        </div>
        <div class="sessions-list" id="sessionsList">
            <div class="text-center text-muted py-3">
                <i class="bi bi-hourglass-split"></i> Loading...
            </div>
        </div>
    </div>

    {{-- Main Chat --}}
    <div class="chat-container">

        {{-- Header --}}
        <div class="chat-header">
            <div class="chat-header-left">
                <div class="ai-avatar">
                    <i class="bi bi-robot"></i>
                </div>
                <div class="chat-header-info">
                    <h6>AI Learning Assistant</h6>
                    <small id="headerSubtitle">Powered by DeepSeek · Ready to help</small>
                </div>
            </div>
            <button class="new-chat-btn" onclick="startNewChat()">
                <i class="bi bi-plus-lg"></i> New Chat
            </button>
        </div>

        {{-- Messages --}}
        <div class="chat-messages" id="chatMessages">
            <div class="message ai">
                <div class="message-avatar"><i class="bi bi-robot"></i></div>
                <div>
                    <div class="message-bubble">
                        <p>👋 <strong>Hello{{ !empty($user_name) ? ', ' . explode(' ', $user_name)[0] : '' }}!</strong></p>
                        <p>I'm your <strong>AI Learning Assistant</strong>. Here's what I can do:</p>
                        <ul>
                            <li>📚 <strong>Generate complete lessons</strong> — from your uploaded files or the web</li>
                            <li>📝 <strong>Create student reviewers</strong> with LOTS &amp; HOTS questions</li>
                            <li>💡 <strong>Explain any concept</strong> with examples and analogies</li>
                            <li>🌐 <strong>Draw from online knowledge</strong> to supplement your materials</li>
                            <li>🧠 <strong>Build practice quizzes</strong> tailored to your topic</li>
                        </ul>
                        <p style="margin-top:0.5rem;padding:0.5rem 0.75rem;background:rgba(13,110,253,0.07);border-radius:0.5rem;font-size:0.85rem;">
                            💡 <strong>Tip:</strong> Click the <strong>+</strong> button to upload your teaching materials (PDF, Word, PPTX, TXT) — I'll use them to generate personalized lessons and reviewers.
                        </p>
                    </div>
                    <div class="message-time">{{ date('g:i A') }}</div>
                </div>
            </div>
        </div>

        {{-- Typing Indicator --}}
        <div class="typing-indicator" id="typingIndicator" style="display:none;">
            <div class="dots">
                <div class="dot"></div>
                <div class="dot"></div>
                <div class="dot"></div>
                <span class="text">AI is thinking...</span>
            </div>
        </div>

        {{-- Suggestion Chips --}}
        <div class="suggestions" id="suggestions">
            <div class="suggestion-chip" onclick="askQuestion('Generate a complete lesson about [topic] — include learning objectives, content, activities, and assessment questions')">
                <i class="bi bi-journal-text"></i> Generate a lesson
            </div>
            <div class="suggestion-chip" onclick="askQuestion('Create a comprehensive student reviewer with key concepts, summary, and LOTS & HOTS questions for [topic]')">
                <i class="bi bi-file-earmark-check"></i> Create a reviewer
            </div>
            <div class="suggestion-chip" onclick="askQuestion('Explain the concept of [topic] clearly with examples and analogies')">
                <i class="bi bi-lightbulb"></i> Explain a concept
            </div>
            <div class="suggestion-chip" onclick="askQuestion('Generate 10 practice quiz questions (mix of LOTS and HOTS) about [topic]')">
                <i class="bi bi-question-circle"></i> Make quiz questions
            </div>
            <div class="suggestion-chip" onclick="askQuestion('Summarize the key points and important concepts about [topic]')">
                <i class="bi bi-list-check"></i> Summarize key points
            </div>
        </div>

        {{-- File Preview Bar --}}
        <div class="file-preview-bar" id="filePreviewBar" style="display:none;">
            <i class="bi bi-paperclip"></i>
            <span id="fileNameDisplay"></span>
            <button class="remove-file-btn" onclick="clearFilePreview()" title="Remove file">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        {{-- Input Area --}}
        <div class="chat-input-area">
            <input type="file" id="fileInput"
                   accept=".txt,.pdf,.docx,.pptx,.md,.csv"
                   style="display:none;"
                   onchange="handleFileSelect(this)">
            <div class="chat-input-wrapper">
                <button class="upload-btn"
                        onclick="document.getElementById('fileInput').click()"
                        title="Upload teaching materials (PDF, Word, PPTX, TXT)">
                    <i class="bi bi-plus-lg"></i>
                </button>
                <textarea
                    id="questionInput"
                    rows="1"
                    placeholder="Ask anything, generate a lesson, create a reviewer..."></textarea>
                <button class="send-btn" id="sendBtn" title="Send" onclick="sendMessage()">
                    <i class="bi bi-send-fill"></i>
                </button>
            </div>
        </div>

    </div>
</div>
@endsection

@section('scripts')
<script>
// CSRF Token setup
window.Laravel = { csrfToken: '{{ csrf_token() }}' };

// Routes
window.AI_CHAT_URL = '{{ route("faculty.ai-chat") }}';
window.AI_SESSIONS_URL = '{{ route("faculty.ai-chat-sessions") }}';
window.AI_MESSAGES_URL = '{{ route("faculty.ai-chat-messages") }}';
window.AI_DELETE_URL = '{{ route("faculty.ai-chat-delete") }}';
window.SELECTED_CLASS_ID = {{ $class_id ?? 0 }};

// Main AI Chat JavaScript
let currentSessionId = 0;
let isLoading = false;
let suggestionsHidden = false;
let retryQuestion = '';
let pendingFile = null;

// Sidebar toggle
function toggleSidebar() {
    document.getElementById('chatSidebar').classList.toggle('open');
}

// Load sessions from server
function loadSessions() {
    fetch(window.AI_SESSIONS_URL)
        .then(r => r.json())
        .then(d => { if (d.success) renderSessions(d.sessions); })
        .catch(e => console.error('Sessions error:', e));
}

function renderSessions(sessions) {
    const container = document.getElementById('sessionsList');
    if (!sessions || sessions.length === 0) {
        container.innerHTML = `
            <div class="text-center text-muted py-4">
                <i class="bi bi-chat-square-text" style="font-size:2rem;opacity:0.4;"></i>
                <p class="small mt-2 mb-0">No conversations yet.</p>
                <p class="small">Start chatting to save history.</p>
            </div>`;
        return;
    }

    const now = new Date();
    const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
    const yest = new Date(today); yest.setDate(yest.getDate() - 1);
    const week = new Date(today); week.setDate(week.getDate() - 7);
    const groups = { today: [], yesterday: [], thisWeek: [], older: [] };

    sessions.forEach(s => {
        const d = new Date(new Date(s.last_activity).toDateString());
        if (d >= today) groups.today.push(s);
        else if (d >= yest) groups.yesterday.push(s);
        else if (d >= week) groups.thisWeek.push(s);
        else groups.older.push(s);
    });

    const labels = { today: 'Today', yesterday: 'Yesterday', thisWeek: 'This Week', older: 'Older' };
    let html = '';
    for (const [key, list] of Object.entries(groups)) {
        if (!list.length) continue;
        html += `<div class="session-group">
            <div class="session-group-title">${labels[key]}</div>
            ${list.map(s => renderSessionItem(s)).join('')}
        </div>`;
    }
    container.innerHTML = html;
}

function renderSessionItem(s) {
    const time = new Date(s.last_activity).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    const active = currentSessionId == s.id ? 'active' : '';
    const title = escapeHtml(s.title || 'New Conversation');
    return `
        <div class="session-item ${active}" data-session-id="${s.id}" onclick="loadSession(${s.id})">
            <div class="session-title">
                <span>${title}</span>
                <button class="delete-session"
                        onclick="event.stopPropagation(); deleteSession(${s.id})"
                        title="Delete conversation">
                    <i class="bi bi-trash"></i>
                </button>
            </div>
            <div class="session-meta">
                <span><i class="bi bi-chat"></i> ${s.message_count || 0} msgs</span>
                <span><i class="bi bi-clock"></i> ${time}</span>
            </div>
        </div>`;
}

function loadSession(sessionId) {
    currentSessionId = sessionId;
    document.querySelectorAll('.session-item').forEach(el => {
        el.classList.toggle('active', el.dataset.sessionId == sessionId);
    });
    fetch(`${window.AI_MESSAGES_URL}?session_id=${sessionId}`)
        .then(r => r.json())
        .then(data => {
            const container = document.getElementById('chatMessages');
            if (data.success && data.messages && data.messages.length > 0) {
                container.innerHTML = '';
                suggestionsHidden = true;
                document.getElementById('suggestions').style.display = 'none';
                data.messages.forEach(m => appendMessage(m.role, m.content, m.created_at));
                scrollToBottom();
            } else {
                resetToWelcome();
            }
        })
        .catch(e => console.error('Load session error:', e));
}

function startNewChat() {
    currentSessionId = 0;
    resetToWelcome();
    document.querySelectorAll('.session-item').forEach(el => el.classList.remove('active'));
    clearFilePreview();
    document.getElementById('questionInput').focus();
}

function deleteSession(sessionId) {
    if (!confirm('Delete this conversation? This cannot be undone.')) return;
    fetch(window.AI_DELETE_URL, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.Laravel.csrfToken },
        body: JSON.stringify({ session_id: sessionId })
    })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                if (currentSessionId == sessionId) startNewChat();
                loadSessions();
            }
        })
        .catch(e => console.error('Delete error:', e));
}

// File handling
function handleFileSelect(input) {
    if (input.files && input.files.length > 0) {
        pendingFile = input.files[0];
        document.getElementById('fileNameDisplay').textContent = pendingFile.name;
        document.getElementById('filePreviewBar').style.display = 'flex';
    }
}

function clearFilePreview() {
    document.getElementById('fileInput').value = '';
    document.getElementById('filePreviewBar').style.display = 'none';
    document.getElementById('fileNameDisplay').textContent = '';
    pendingFile = null;
}

// Send message with file support
async function sendMessage() {
    const input = document.getElementById('questionInput');
    const question = input.value.trim();
    const hasFile = pendingFile !== null;

    if ((!question && !hasFile) || isLoading) return;

    // Store for retry
    retryQuestion = question;

    // Build display message
    let displayMessage = question;
    if (hasFile && question) {
        displayMessage = question + '\n\n📎 Attached: ' + pendingFile.name;
    } else if (hasFile && !question) {
        displayMessage = '📎 Uploaded file: ' + pendingFile.name;
    }

    appendMessage('user', displayMessage);
    input.value = '';
    input.style.height = 'auto';

    // Hide suggestions
    if (!suggestionsHidden) {
        document.getElementById('suggestions').style.display = 'none';
        suggestionsHidden = true;
    }

    // Show typing indicator
    isLoading = true;
    document.getElementById('typingIndicator').style.display = 'flex';
    document.getElementById('sendBtn').disabled = true;
    scrollToBottom();

    try {
        const formData = new FormData();
        formData.append('question', question || 'Please analyze this uploaded file');
        formData.append('session_id', currentSessionId);
        formData.append('class_id', window.SELECTED_CLASS_ID || 0);
        formData.append('_token', window.Laravel.csrfToken);

        if (hasFile) {
            formData.append('attachment', pendingFile);
        }

        const response = await fetch(window.AI_CHAT_URL, {
            method: 'POST',
            body: formData
        });

        document.getElementById('typingIndicator').style.display = 'none';
        isLoading = false;
        document.getElementById('sendBtn').disabled = false;

        if (!response.ok) throw new Error('HTTP ' + response.status);

        const data = await response.json();

        if (data.success) {
            if (data.session_id > 0) {
                currentSessionId = data.session_id;
            }
            const answer = data.fallback
                ? '⚠️ AI service temporarily unavailable. Please try again.\n\n' + (data.answer || '')
                : (data.answer || 'No response received.');
            appendMessage('assistant', answer);
            loadSessions(); // Refresh sidebar
            clearFilePreview(); // Clear file after successful send
        } else {
            appendMessage('assistant', '⚠️ ' + (data.error || 'Something went wrong. Please try again.'));
        }

    } catch (err) {
        document.getElementById('typingIndicator').style.display = 'none';
        isLoading = false;
        document.getElementById('sendBtn').disabled = false;
        appendErrorMessage('Unable to reach the AI service. Please check your internet connection and try again.');
        console.error('sendMessage error:', err);
    }

    scrollToBottom();
}

function askQuestion(text) {
    const input = document.getElementById('questionInput');
    input.value = text;
    autoResize(input);
    input.focus();
    // Set cursor at [topic] placeholder
    const idx = text.indexOf('[topic]');
    if (idx !== -1) {
        input.setSelectionRange(idx, idx + 7);
    }
}

function appendMessage(role, content, timestamp) {
    const container = document.getElementById('chatMessages');
    const isUser = role === 'user';
    const time = timestamp
        ? new Date(timestamp).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
        : new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });

    let bubbleHtml;
    if (isUser) {
        bubbleHtml = escapeHtml(content).replace(/\n/g, '<br>');
    } else {
        bubbleHtml = formatMarkdown(content);
    }

    const copyBtn = isUser ? '' :
        `<button class="copy-msg-btn" onclick="copyMessage(this)" title="Copy response" style="background:none;border:none;color:#b0bec5;cursor:pointer;margin-left:0.5rem;">
            <i class="bi bi-clipboard"></i>
        </button>`;

    const div = document.createElement('div');
    div.className = `message ${isUser ? 'user' : 'ai'}`;
    div.innerHTML = `
        <div class="message-avatar"><i class="bi ${isUser ? 'bi-person' : 'bi-robot'}"></i></div>
        <div>
            <div class="message-bubble">${bubbleHtml}</div>
            <div class="message-time">${time}${copyBtn}</div>
        </div>`;
    container.appendChild(div);
}

function appendErrorMessage(msg) {
    const container = document.getElementById('chatMessages');
    const time = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    const div = document.createElement('div');
    div.className = 'message ai';
    div.innerHTML = `
        <div class="message-avatar"><i class="bi bi-robot"></i></div>
        <div>
            <div class="message-bubble error-bubble" style="border-left:3px solid #dc3545;background:#fff8f8;">
                <p><strong>⚠️ Connection Error</strong></p>
                <p style="font-size:0.88rem;color:#555;">${escapeHtml(msg)}</p>
                <button class="retry-btn" onclick="retryLastMessage()" style="display:inline-flex;align-items:center;gap:0.3rem;margin-top:0.5rem;padding:0.3rem 0.75rem;background:#0d6efd;color:white;border:none;border-radius:0.5rem;cursor:pointer;">
                    <i class="bi bi-arrow-clockwise"></i> Retry
                </button>
            </div>
            <div class="message-time">${time}</div>
        </div>`;
    container.appendChild(div);
}

function retryLastMessage() {
    if (!retryQuestion && !pendingFile) return;
    if (retryQuestion) {
        document.getElementById('questionInput').value = retryQuestion;
    }
    autoResize(document.getElementById('questionInput'));
    sendMessage();
}

function copyMessage(btn) {
    const bubble = btn.closest('div').previousElementSibling || btn.closest('div').querySelector('.message-bubble');
    const text = bubble.innerText || bubble.textContent || '';
    navigator.clipboard.writeText(text.trim()).then(() => {
        btn.innerHTML = '<i class="bi bi-clipboard-check"></i>';
        btn.style.color = '#22c55e';
        setTimeout(() => {
            btn.innerHTML = '<i class="bi bi-clipboard"></i>';
            btn.style.color = '';
        }, 2000);
    }).catch(() => {
        const ta = document.createElement('textarea');
        ta.value = text.trim();
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        document.body.removeChild(ta);
        btn.innerHTML = '<i class="bi bi-clipboard-check"></i>';
        setTimeout(() => { btn.innerHTML = '<i class="bi bi-clipboard"></i>'; }, 2000);
    });
}

function resetToWelcome() {
    const t = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    document.getElementById('chatMessages').innerHTML = `
        <div class="message ai">
            <div class="message-avatar"><i class="bi bi-robot"></i></div>
            <div>
                <div class="message-bubble">
                    <p>👋 <strong>Hello! Ready to create amazing educational content?</strong></p>
                    <p>Upload a file and tell me what to create:</p>
                    <ul>
                        <li>📚 "Generate a complete lesson from this file"</li>
                        <li>📝 "Create a student reviewer with LOTS &amp; HOTS questions"</li>
                        <li>🧠 "Build a practice quiz from this material"</li>
                        <li>💡 "Explain the key concepts with examples"</li>
                    </ul>
                    <p style="font-size:0.85rem;background:rgba(13,110,253,0.07);padding:0.5rem 0.75rem;border-radius:0.5rem;margin-top:0.5rem;">
                        💡 <strong>Tip:</strong> Click the <strong>+</strong> button to upload your teaching materials first!
                    </p>
                </div>
                <div class="message-time">${t}</div>
            </div>
        </div>`;
    suggestionsHidden = false;
    document.getElementById('suggestions').style.display = '';
    document.getElementById('headerSubtitle').textContent = 'Powered by DeepSeek · Ready to help';
}

// Markdown formatter
function formatMarkdown(text) {
    if (!text) return '';
    let t = text;

    // Code blocks
    const codeBlocks = [];
    t = t.replace(/```[\w]*\n?([\s\S]*?)```/g, (_, code) => {
        const safe = code.trim()
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        codeBlocks.push(`<pre><code>${safe}</code></pre>`);
        return `\x00CB${codeBlocks.length - 1}\x00`;
    });

    // Inline code
    t = t.replace(/`([^`\n]+)`/g, '<code>$1</code>');

    // Headers
    t = t.replace(/^#### (.+)$/gm, '<h5>$1</h5>');
    t = t.replace(/^### (.+)$/gm, '<h4>$1</h4>');
    t = t.replace(/^## (.+)$/gm, '<h3 style="font-size:1.05rem;">$1</h3>');
    t = t.replace(/^# (.+)$/gm, '<h3 style="font-size:1.15rem;">$1</h3>');

    // Bold / italic
    t = t.replace(/\*\*\*(.+?)\*\*\*/g, '<strong><em>$1</em></strong>');
    t = t.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
    t = t.replace(/\*([^*\n]+)\*/g, '<em>$1</em>');

    // Horizontal rule
    t = t.replace(/^---+$/gm, '<hr>');

    // Lists
    const lines = t.split('\n');
    const out = [];
    let inUl = false, inOl = false;
    for (const line of lines) {
        const ulM = line.match(/^[-*+] (.+)$/);
        const olM = line.match(/^\d+\. (.+)$/);
        if (ulM) {
            if (inOl) { out.push('</ol>'); inOl = false; }
            if (!inUl) { out.push('<ul>'); inUl = true; }
            out.push(`<li>${ulM[1]}</li>`);
        } else if (olM) {
            if (inUl) { out.push('</ul>'); inUl = false; }
            if (!inOl) { out.push('<ol>'); inOl = true; }
            out.push(`<li>${olM[1]}</li>`);
        } else {
            if (inUl) { out.push('</ul>'); inUl = false; }
            if (inOl) { out.push('</ol>'); inOl = false; }
            out.push(line);
        }
    }
    if (inUl) out.push('</ul>');
    if (inOl) out.push('</ol>');
    t = out.join('\n');

    // Paragraphs
    t = t.split(/\n\n+/).map(block => {
        const trimmed = block.trim();
        if (!trimmed) return '';
        if (/^<(h[1-6]|ul|ol|pre|hr|blockquote)/i.test(trimmed)) return trimmed;
        if (/^\x00CB\d+\x00$/.test(trimmed)) return trimmed;
        return '<p>' + trimmed.replace(/\n/g, '<br>') + '</p>';
    }).join('');

    // Restore code blocks
    t = t.replace(/\x00CB(\d+)\x00/g, (_, i) => codeBlocks[parseInt(i)]);

    return t;
}

// Utilities
function scrollToBottom() {
    const c = document.getElementById('chatMessages');
    c.scrollTop = c.scrollHeight;
}

function autoResize(el) {
    el.style.height = 'auto';
    el.style.height = Math.min(el.scrollHeight, 160) + 'px';
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    loadSessions();

    const ta = document.getElementById('questionInput');
    ta.addEventListener('input', () => autoResize(ta));
    ta.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
        }
    });

    ta.focus();
});
</script>
@endsection