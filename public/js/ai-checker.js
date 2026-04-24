document.addEventListener('DOMContentLoaded', function () {
    let currentAnalysisType = 'grammar';

    // Analysis type buttons
    document.querySelectorAll('.analysis-type-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.analysis-type-btn').forEach(function (b) {
                b.classList.remove('active');
            });
            this.classList.add('active');
            currentAnalysisType = this.getAttribute('data-type');
        });
    });

    const analyzeBtn       = document.getElementById('analyzeBtn');
    const textToAnalyze    = document.getElementById('textToAnalyze');
    const resultsContainer = document.getElementById('resultsContainer');

    analyzeBtn.addEventListener('click', async function () {
        const text = textToAnalyze.value.trim();
        if (!text) {
            alert('Please enter some text to analyze.');
            return;
        }

        analyzeBtn.disabled = true;
        analyzeBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Analyzing...';

        const formData = new FormData();
        formData.append('text', text);
        formData.append('analysis_type', currentAnalysisType);
        formData.append('_token', document.querySelector('meta[name="csrf-token"]').content);

        try {
            const response = await fetch(window.AI_ANALYZE_URL, {
                method: 'POST',
                body: formData
            });
            const data = await response.json();
            displayResults(data, currentAnalysisType);
            addToRecentAnalyses(text.substring(0, 100), currentAnalysisType, data.score);
        } catch (error) {
            console.error('Error:', error);
            resultsContainer.innerHTML =
                '<div class="alert alert-danger"><i class="bi bi-exclamation-triangle"></i> Error analyzing text. Please try again.</div>';
        } finally {
            analyzeBtn.disabled = false;
            analyzeBtn.innerHTML = '<i class="bi bi-stars"></i> Analyze Text';
        }
    });

    function displayResults(data, type) {
        let html = '';
        switch (type) {
            case 'grammar':
                html = `<div class="analysis-result">
                    <div class="text-center mb-3">
                        <div class="score-circle" id="scoreCircle" style="background:conic-gradient(var(--primary) 0deg ${Math.round(data.score * 3.6)}deg,#e5e5e5 ${Math.round(data.score * 3.6)}deg 360deg)">
                            <div class="score-inner">${data.score}</div>
                        </div>
                        <h5 class="mt-2">Grammar Score</h5>
                    </div>
                    <div class="mb-3"><strong>Issues Found:</strong> ${data.errors.count}</div>
                    <div class="mb-3"><strong>Error Types:</strong>
                        <ul class="mb-2">${Object.entries(data.errors.types).map(([k,v]) => `<li>${k.replace(/_/g,' ')}: ${v}</li>`).join('')}</ul>
                    </div>
                    <div class="mb-3"><strong>Suggestions:</strong>
                        <ul>${data.errors.suggestions.map(s => `<li>${s}</li>`).join('')}</ul>
                    </div>
                    <div class="mb-3"><strong>Suggested Correction:</strong>
                        <div class="bg-light p-2 rounded mt-1"><small>${escapeHtml(data.corrections.suggested)}</small></div>
                    </div>
                </div>`;
                break;

            case 'plagiarism':
                html = `<div class="analysis-result">
                    <div class="text-center mb-3">
                        <div class="score-circle" style="background:conic-gradient(var(--primary) 0deg ${Math.round(data.score * 3.6)}deg,#e5e5e5 ${Math.round(data.score * 3.6)}deg 360deg)">
                            <div class="score-inner">${data.score}</div>
                        </div>
                        <h5 class="mt-2">Originality Score</h5>
                    </div>
                    <div class="mb-3"><strong>Similarity Percentage:</strong> ${data.similarity_percentage}%</div>
                    <div class="mb-3"><strong>Unique Score:</strong> ${data.unique_score}%</div>
                    ${data.sources && data.sources.length ? `<div class="mb-3"><strong>Potential Sources:</strong><ul>${data.sources.map(s=>`<li>${s.source}: ${s.similarity}% similarity</li>`).join('')}</ul></div>` : ''}
                    <div class="mb-3"><strong>Recommendation:</strong><p class="mt-1">${escapeHtml(data.recommendation)}</p></div>
                </div>`;
                break;

            case 'clarity':
                html = `<div class="analysis-result">
                    <div class="text-center mb-3">
                        <div class="score-circle" style="background:conic-gradient(var(--primary) 0deg ${Math.round(data.score * 3.6)}deg,#e5e5e5 ${Math.round(data.score * 3.6)}deg 360deg)">
                            <div class="score-inner">${data.score}</div>
                        </div>
                        <h5 class="mt-2">Clarity Score</h5>
                    </div>
                    <div class="mb-3"><strong>Readability Score:</strong> ${data.readability_score}/100</div>
                    <div class="mb-3"><strong>Grade Level:</strong> ${data.grade_level}</div>
                    <div class="mb-3"><strong>Strengths:</strong><ul>${data.feedback.strengths.map(s=>`<li>${s}</li>`).join('')}</ul></div>
                    <div class="mb-3"><strong>Improvements:</strong><ul>${data.feedback.improvements.map(i=>`<li>${i}</li>`).join('')}</ul></div>
                    <div class="mb-3"><strong>Suggestion:</strong><p class="mt-1">${escapeHtml(data.suggestions)}</p></div>
                </div>`;
                break;

            case 'sentiment':
                html = `<div class="analysis-result">
                    <div class="text-center mb-3">
                        <div class="score-circle" style="background:conic-gradient(var(--primary) 0deg ${Math.round(data.score * 3.6)}deg,#e5e5e5 ${Math.round(data.score * 3.6)}deg 360deg)">
                            <div class="score-inner">${data.score}</div>
                        </div>
                        <h5 class="mt-2">Sentiment Score</h5>
                    </div>
                    <div class="mb-3"><strong>Polarity:</strong> ${data.polarity > 0 ? 'Positive' : (data.polarity < 0 ? 'Negative' : 'Neutral')}</div>
                    <div class="mb-3"><strong>Subjectivity:</strong> ${data.subjectivity}%</div>
                    <div class="mb-3"><strong>Tones:</strong><ul>
                        <li>Academic: ${data.tones.academic}%</li>
                        <li>Professional: ${data.tones.professional}%</li>
                        <li>Formal: ${data.tones.formal}%</li>
                    </ul></div>
                    <div class="mb-3"><strong>Emotion Distribution:</strong>
                        <div class="progress mb-2"><div class="progress-bar bg-success" style="width:${data.emotion.positive}%">Positive</div></div>
                        <div class="progress mb-2"><div class="progress-bar bg-secondary" style="width:${data.emotion.neutral}%">Neutral</div></div>
                        <div class="progress"><div class="progress-bar bg-danger" style="width:${data.emotion.negative}%">Negative</div></div>
                    </div>
                </div>`;
                break;
        }
        resultsContainer.innerHTML = html;
    }

    function addToRecentAnalyses(text, type, score) {
        const container = document.getElementById('recentAnalyses');
        let existing = container.innerHTML;
        if (existing.includes('No recent analyses')) existing = '';
        const badge = score >= 80 ? 'badge-success' : (score >= 60 ? 'badge-warning' : 'badge-danger');
        const newHtml = `<div class="analysis-result mb-2">
            <div class="d-flex justify-content-between align-items-center">
                <div><strong>${type.toUpperCase()}</strong> – ${escapeHtml(text.substring(0, 50))}...</div>
                <div><span class="badge ${badge}">Score: ${score}</span></div>
            </div>
            <small class="text-muted">${new Date().toLocaleString()}</small>
        </div>`;
        container.innerHTML = newHtml + existing;
        const items = container.children;
        if (items.length > 5) {
            for (let i = items.length - 1; i >= 5; i--) items[i].remove();
        }
    }

    function escapeHtml(text) {
        if (!text) return '';
        const d = document.createElement('div');
        d.textContent = text;
        return d.innerHTML;
    }
});
