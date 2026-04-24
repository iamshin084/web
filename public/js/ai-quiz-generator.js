document.addEventListener('DOMContentLoaded', function () {
    // Toggle source type
    const sourceType     = document.getElementById('sourceType');
    const lessonSelectDiv = document.getElementById('lessonSelectDiv');
    const customTextDiv  = document.getElementById('customTextDiv');

    sourceType.addEventListener('change', function () {
        if (this.value === 'lesson') {
            lessonSelectDiv.style.display = 'block';
            customTextDiv.style.display   = 'none';
        } else {
            lessonSelectDiv.style.display = 'none';
            customTextDiv.style.display   = 'block';
        }
    });

    // Class selection reload
    document.getElementById('classSelect').addEventListener('change', function () {
        window.location.href = window.QUIZ_PAGE_URL + '?class_id=' + this.value;
    });

    const quizForm         = document.getElementById('quizGeneratorForm');
    const generateBtn      = document.getElementById('generateBtn');
    const loadingSpinner   = document.getElementById('loadingSpinner');
    const questionsContainer = document.getElementById('questionsContainer');
    const actionButtons    = document.getElementById('actionButtons');
    let currentQuestions   = [];

    quizForm.addEventListener('submit', async function (e) {
        e.preventDefault();
        loadingSpinner.style.display   = 'block';
        questionsContainer.innerHTML   = '';
        actionButtons.style.display    = 'none';
        generateBtn.disabled           = true;

        const formData = new FormData(this);
        formData.append('_token', document.querySelector('meta[name="csrf-token"]').content);

        try {
            const response = await fetch(window.GENERATE_QUIZ_URL, {
                method: 'POST',
                body: formData
            });
            const data = await response.json();
            loadingSpinner.style.display = 'none';

            if (data.error) {
                questionsContainer.innerHTML =
                    `<div class="alert alert-danger"><i class="bi bi-exclamation-triangle"></i> ${data.error}</div>`;
                return;
            }

            if (data.success) {
                currentQuestions = data.questions;
                displayQuestions(data.questions);
                actionButtons.style.display = 'block';
            }
        } catch (err) {
            console.error('Error:', err);
            loadingSpinner.style.display = 'none';
            questionsContainer.innerHTML =
                '<div class="alert alert-danger"><i class="bi bi-exclamation-triangle"></i> Error generating quiz. Please try again.</div>';
        } finally {
            generateBtn.disabled = false;
        }
    });

    function displayQuestions(questions) {
        let html = '<div class="alert alert-info mb-3"><i class="bi bi-info-circle"></i> AI-generated questions below. Review and edit before saving.</div>';
        questions.forEach(function (q, index) {
            html += `<div class="generated-question" data-question-index="${index}">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <h6 class="mb-0">Question ${index + 1}</h6>
                    <div>
                        <span class="question-badge bg-${q.difficulty === 'easy' ? 'success' : (q.difficulty === 'hard' ? 'danger' : 'warning')} text-white">${q.difficulty}</span>
                        <span class="question-badge bg-info text-white ms-1">${q.type.replace('_', ' ')}</span>
                    </div>
                </div>
                <p class="mb-2"><strong>${escapeHtml(q.text)}</strong></p>`;
            if (q.options && q.options.length) {
                html += `<div class="mb-2 ps-3"><small class="text-muted">Options:</small>
                    <ul class="mb-1">${q.options.map(o => `<li>${escapeHtml(o)}</li>`).join('')}</ul></div>`;
            }
            html += `<div class="mb-2"><small class="text-muted">Correct Answer:</small> <strong>${escapeHtml(q.correct_answer)}</strong></div>
                <div class="mb-2">
                    <label class="form-label small">Points:</label>
                    <input type="number" class="form-control form-control-sm" value="${q.points}" style="width:80px;" onchange="updateQuestion(${index},'points',+this.value)">
                </div>
                <div class="mb-2">
                    <label class="form-label small">Topic:</label>
                    <input type="text" class="form-control form-control-sm" value="${escapeHtml(q.topic||'')}" placeholder="Add topic" onchange="updateQuestion(${index},'topic',this.value)">
                </div>
            </div>`;
        });
        questionsContainer.innerHTML = html;
    }

    window.updateQuestion = function (index, field, value) {
        if (currentQuestions[index]) currentQuestions[index][field] = value;
    };

    function escapeHtml(text) {
        if (!text) return '';
        const d = document.createElement('div');
        d.textContent = String(text);
        return d.innerHTML;
    }

    // Save to test bank
    document.getElementById('saveToTestBankBtn')?.addEventListener('click', async function () {
        if (!currentQuestions.length) return;
        const formData = new FormData();
        formData.append('questions', JSON.stringify(currentQuestions));
        formData.append('class_id', document.getElementById('classSelect').value);
        formData.append('_token', document.querySelector('meta[name="csrf-token"]').content);
        try {
            const res  = await fetch(window.SAVE_TEST_BANK_URL, { method: 'POST', body: formData });
            let data = {};
            try {
                data = await res.json();
            } catch (parseErr) {
                console.error(parseErr);
                alert('Error saving to test bank (invalid server response).');
                return;
            }
            if (data.success) {
                alert(data.message || 'Saved.');
                window.location.href = window.TEST_BANK_URL || '#';
            } else {
                alert(data.message || 'Error saving to test bank');
            }
        } catch (err) {
            console.error(err);
            alert('Error saving to test bank');
        }
    });

    // Generate reviewer (download as markdown)
    document.getElementById('generateReviewerBtn')?.addEventListener('click', function () {
        if (!currentQuestions.length) return;
        let md = '# AI-Generated Reviewer\n\nKey concepts to review:\n\n';
        currentQuestions.forEach(function (q, i) {
            md += `## Topic ${i+1}: ${q.topic || 'General'}\n- **Question:** ${q.text}\n- **Key point:** ${q.correct_answer}\n\n`;
        });
        const blob = new Blob([md], { type: 'text/markdown' });
        const url  = URL.createObjectURL(blob);
        const a    = document.createElement('a');
        a.href     = url;
        a.download = `reviewer_${new Date().toISOString().slice(0,10)}.md`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    });
});
