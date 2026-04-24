/**
 * Minimal safe Markdown → HTML (headings #–######, **bold**, lists, ---, paragraphs).
 */
(function (global) {
    function escapeHtml(text) {
        if (text == null || text === '') return '';
        return String(text).replace(/[&<>"']/g, function (c) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
        });
    }

    function inlineFormat(line) {
        const parts = String(line).split(/(\*\*[^*]+\*\*)/g);
        return parts
            .map(function (p) {
                const m = p.match(/^\*\*([^*]+)\*\*$/);
                if (m) return '<strong>' + escapeHtml(m[1]) + '</strong>';
                return escapeHtml(p);
            })
            .join('');
    }

    function render(md) {
        if (!md || !String(md).trim()) {
            return '<p class="text-muted small mb-0">(empty)</p>';
        }
        const lines = String(md).replace(/\r\n/g, '\n').split('\n');
        let html = '';
        let inUl = false;
        function closeUl() {
            if (inUl) {
                html += '</ul>';
                inUl = false;
            }
        }

        for (let i = 0; i < lines.length; i++) {
            const raw = lines[i];
            const t = raw.trim();
            if (t === '') {
                closeUl();
                continue;
            }
            if (t === '---' || t === '***' || t === '___') {
                closeUl();
                html += '<hr class="learnova-md-hr">';
                continue;
            }

            let m;
            if ((m = t.match(/^######\s+(.*)$/))) {
                closeUl();
                html += '<h6 class="learnova-md-h">' + inlineFormat(m[1]) + '</h6>';
                continue;
            }
            if ((m = t.match(/^#####\s+(.*)$/))) {
                closeUl();
                html += '<h5 class="learnova-md-h">' + inlineFormat(m[1]) + '</h5>';
                continue;
            }
            if ((m = t.match(/^####\s+(.*)$/))) {
                closeUl();
                html += '<h4 class="learnova-md-h">' + inlineFormat(m[1]) + '</h4>';
                continue;
            }
            if ((m = t.match(/^###\s+(.*)$/))) {
                closeUl();
                html += '<h3 class="learnova-md-h">' + inlineFormat(m[1]) + '</h3>';
                continue;
            }
            if ((m = t.match(/^##\s+(.*)$/))) {
                closeUl();
                html += '<h2 class="learnova-md-h">' + inlineFormat(m[1]) + '</h2>';
                continue;
            }
            if ((m = t.match(/^#\s+(.*)$/))) {
                closeUl();
                html += '<h1 class="learnova-md-h">' + inlineFormat(m[1]) + '</h1>';
                continue;
            }

            if ((m = t.match(/^[-*]\s+(.*)$/))) {
                if (!inUl) {
                    html += '<ul class="learnova-md-ul">';
                    inUl = true;
                }
                html += '<li>' + inlineFormat(m[1]) + '</li>';
                continue;
            }

            closeUl();
            html += '<p class="learnova-md-p">' + inlineFormat(t) + '</p>';
        }
        closeUl();
        return html;
    }

    function openPreview(raw, title) {
        const modalEl = document.getElementById('markdownPreviewModal');
        const bodyEl = modalEl ? modalEl.querySelector('.learnova-md-preview-body') : null;
        const titleEl = modalEl ? modalEl.querySelector('.learnova-md-preview-title') : null;
        if (!modalEl || !bodyEl) return;
        bodyEl.innerHTML = LearnovaMarkdown.render(raw);
        if (titleEl) titleEl.textContent = title || 'Formatted preview';
        const ModalCtor = global.bootstrap && global.bootstrap.Modal;
        if (ModalCtor) {
            const inst = ModalCtor.getOrCreateInstance
                ? ModalCtor.getOrCreateInstance(modalEl)
                : new ModalCtor(modalEl);
            inst.show();
        }
    }

    global.LearnovaMarkdown = { render: render, escapeHtml: escapeHtml, openPreview: openPreview };
})(typeof window !== 'undefined' ? window : this);
