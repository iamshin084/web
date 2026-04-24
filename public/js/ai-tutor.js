document.addEventListener('DOMContentLoaded', function () {
    // Class selection
    document.getElementById('classSelect').addEventListener('change', function () {
        const val = this.value;
        if (val) {
            window.location.href = window.AI_TUTOR_URL + '?class_id=' + val;
        } else {
            window.location.href = window.AI_TUTOR_URL;
        }
    });

    let isProcessing = false;

    function autoResize(el) {
        el.style.height = 'auto';
        el.style.height = Math.min(el.scrollHeight, 120) + 'px';
    }

    const questionInput = document.getElementById('questionInput');
    questionInput.addEventListener('input', function () { autoResize(this); });
    questionInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendQuestion();
        }
    });

    document.getElementById('sendBtn').addEventListener('click', sendQuestion);
    questionInput.focus();

    async function sendQuestion() {
        const question = questionInput.value.trim();
        if (!question || isProcessing) return;

        isProcessing = true;
        addMessage(question, 'user');
        questionInput.value = '';
        questionInput.style.height = 'auto';
        document.getElementById('suggestions').style.display = 'none';

        const typing = document.getElementById('typingIndicator');
        typing.style.display = 'block';
        scrollToBottom();
        document.getElementById('sendBtn').disabled = true;

        try {
            const formData = new FormData();
            formData.append('question', question);
            formData.append('class_id', window.SELECTED_CLASS_ID || 0);
            formData.append('_token', document.querySelector('meta[name="csrf-token"]').content);

            const response = await fetch(window.AI_CHAT_URL, {
                method: 'POST',
                body: formData
            });
            const data = await response.json();
            typing.style.display = 'none';

            if (data.error) {
                addMessage('⚠️ ' + data.error, 'ai');
            } else if (data.success) {
                addMessage(data.answer, 'ai', data.fallback);
            }
        } catch (err) {
            console.error(err);
            typing.style.display = 'none';
            addMessage('⚠️ **Connection Error**\n\nUnable to reach the AI service. Please check your internet connection and try again.', 'ai');
        } finally {
            isProcessing = false;
            document.getElementById('sendBtn').disabled = false;
            questionInput.focus();
        }
    }

    window.askQuestion = function (question) {
        questionInput.value = question;
        sendQuestion();
    };

    function addMessage(text, sender, isFallback) {
        const container = document.getElementById('chatMessages');
        const div = document.createElement('div');
        div.className = 'message ' + sender;

        const avatar = document.createElement('div');
        avatar.className = 'message-avatar';
        avatar.innerHTML = sender === 'ai'
            ? '<i class="bi bi-robot"></i>'
            : '<i class="bi bi-person-fill"></i>';

        const wrapper = document.createElement('div');
        const bubble  = document.createElement('div');
        bubble.className = 'message-bubble';
        bubble.innerHTML = formatMarkdown(text);
        if (isFallback) bubble.style.borderLeft = '3px solid #f59e0b';

        const time = document.createElement('div');
        time.className = 'message-time';
        time.textContent = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });

        wrapper.appendChild(bubble);
        wrapper.appendChild(time);

        if (sender === 'user') {
            div.appendChild(wrapper);
            div.appendChild(avatar);
        } else {
            div.appendChild(avatar);
            div.appendChild(wrapper);
        }
        container.appendChild(div);
        scrollToBottom();
    }

    function formatMarkdown(text) {
        if (!text) return '';
        return text
            .replace(/```(\w*)\n([\s\S]*?)```/g, '<pre><code class="language-$1">$2</code></pre>')
            .replace(/`([^`]+)`/g, '<code>$1</code>')
            .replace(/^#### (.*$)/gm, '<h4>$1</h4>')
            .replace(/^### (.*$)/gm, '<h3>$1</h3>')
            .replace(/^## (.*$)/gm, '<h2>$1</h2>')
            .replace(/^# (.*$)/gm,  '<h1>$1</h1>')
            .replace(/\*\*\*(.*?)\*\*\*/g, '<strong><em>$1</em></strong>')
            .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
            .replace(/\*(.*?)\*/g, '<em>$1</em>')
            .replace(/^[\-\*] (.*$)/gm, '<li>$1</li>')
            .replace(/^\d+\. (.*$)/gm, '<li>$1</li>')
            .replace(/(<li>.*<\/li>\n?)+/g, '<ul>$&</ul>')
            .replace(/\n\n/g, '</p><p>')
            .replace(/\n/g, '<br>')
            .replace(/^(.+)/, '<p>$1</p>')
            .replace(/<p><\/p>/g, '')
            .replace(/<p>(<h[1-6]>)/g, '$1')
            .replace(/(<\/h[1-6]>)<\/p>/g, '$1')
            .replace(/<p>(<ul>)/g, '$1')
            .replace(/(<\/ul>)<\/p>/g, '$1')
            .replace(/<p>(<pre>)/g, '$1')
            .replace(/(<\/pre>)<\/p>/g, '$1');
    }

    function scrollToBottom() {
        const c = document.getElementById('chatMessages');
        requestAnimationFrame(function () { c.scrollTop = c.scrollHeight; });
    }

    window.clearChat = async function () {
        try {
            const formData = new FormData();
            formData.append('reset', '1');
            formData.append('_token', document.querySelector('meta[name="csrf-token"]').content);
            await fetch(window.AI_CHAT_URL, { method: 'POST', body: formData });
        } catch (e) { /* silent */ }
        window.location.reload();
    };
});
