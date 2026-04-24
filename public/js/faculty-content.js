// Test Bank Functions
function toggleTestBankOptions(select) {
    const optionsDiv = document.getElementById('tb_options_div');
    if (optionsDiv) {
        optionsDiv.style.display = select.value === 'multiple_choice' ? 'block' : 'none';
    }
}

function toggleOptions(select) {
    const qItem = select.closest('.question-item');
    if (qItem) {
        const optionsDiv = qItem.querySelector('.question-options');
        if (optionsDiv) optionsDiv.style.display = select.value === 'multiple_choice' ? 'block' : 'none';
    }
}

function toggleCognitiveHint(select) {
    const qItem = select.closest('.question-item');
    if (qItem) {
        const hintDiv = qItem.querySelector('.cognitive-hint');
        if (hintDiv) {
            if (select.value === 'LOTS') {
                hintDiv.innerHTML = '<i class="bi bi-lightbulb"></i> LOTS Question: Tests remembering, understanding, and applying basic concepts.';
            } else {
                hintDiv.innerHTML = '<i class="bi bi-stars"></i> HOTS Question: Tests analyzing, evaluating, and creating - requires critical thinking.';
            }
        }
    }
}

function filterTestBankList() {
    const program = document.getElementById('filter_tb_program').value;
    const difficulty = document.getElementById('filter_tb_difficulty').value;
    const cognitive = document.getElementById('filter_tb_cognitive').value;
    const search = document.getElementById('filter_tb_search').value.toLowerCase();
    
    const cards = document.querySelectorAll('.test-bank-card');
    cards.forEach(card => {
        let show = true;
        if (program && card.dataset.program !== program) show = false;
        if (difficulty && card.dataset.difficulty !== difficulty) show = false;
        if (cognitive && card.dataset.cognitive !== cognitive) show = false;
        if (search && !card.dataset.question.includes(search)) show = false;
        card.style.display = show ? 'block' : 'none';
    });
}

function filterPickerQuestions() {
    const cognitive = document.getElementById('picker_filter_cognitive').value;
    const difficulty = document.getElementById('picker_filter_difficulty').value;
    const items = document.querySelectorAll('.test-bank-picker-item');
    
    items.forEach(item => {
        let show = true;
        if (cognitive && item.dataset.cognitive !== cognitive) show = false;
        if (difficulty && item.dataset.difficulty !== difficulty) show = false;
        item.style.display = show ? 'block' : 'none';
    });
}

document.addEventListener('DOMContentLoaded', function () {
    // Mobile sidebar toggle
    const menuToggle = document.getElementById('menuToggle');
    const appContainer = document.getElementById('appContainer');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    
    if (menuToggle) menuToggle.addEventListener('click', () => appContainer.classList.toggle('sidebar-active'));
    if (sidebarOverlay) sidebarOverlay.addEventListener('click', () => appContainer.classList.remove('sidebar-active'));
    window.addEventListener('resize', () => { if (window.innerWidth > 768) appContainer.classList.remove('sidebar-active'); });
    
    // Set default due dates
    const defaultDue = new Date();
    defaultDue.setDate(defaultDue.getDate() + 7);
    defaultDue.setHours(23, 59);
    const defaultDueStr = defaultDue.toISOString().slice(0, 16);
    
    document.querySelectorAll('input[name="due_date"], input[name="auto_due_date"]').forEach(input => {
        if (!input.value) input.value = defaultDueStr;
    });

    const assignmentMode = document.getElementById('assignmentSubmissionMode');
    const assignmentExtWrap = document.getElementById('assignmentAllowedExtWrap');
    function toggleAssignmentExt() {
        if (!assignmentMode || !assignmentExtWrap) return;
        assignmentExtWrap.style.display = assignmentMode.value === 'text_only' ? 'none' : 'block';
    }
    if (assignmentMode) {
        assignmentMode.addEventListener('change', toggleAssignmentExt);
        toggleAssignmentExt();
    }

    // View Lesson
    document.querySelectorAll('.view-lesson').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('viewLessonTitle').textContent = this.dataset.title;
            let html = `<p><strong>Description:</strong> ${escapeHtml(this.dataset.description || 'None')}</p>`;
            html += `<p><strong>Content:</strong></p><div class="border rounded p-3 bg-light" style="white-space:pre-wrap">${escapeHtml(this.dataset.content || 'None')}</div>`;
            if (this.dataset.file) html += `<div class="mt-3"><a href="${this.dataset.file}" class="btn btn-sm btn-primary" target="_blank"><i class="bi bi-download me-1"></i>Download Attachment</a></div>`;
            document.getElementById('viewLessonContent').innerHTML = html;
            new bootstrap.Modal(document.getElementById('viewLessonModal')).show();
        });
    });
    
    // View Assignment
    document.querySelectorAll('.view-assignment').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('viewAssignmentTitle').textContent = this.dataset.title;
            let html = `<p><strong>Due Date:</strong> ${new Date(this.dataset.due).toLocaleString()}</p>`;
            html += `<p><strong>Max Score:</strong> ${this.dataset.score}</p>`;
            const mode = this.dataset.submissionMode || 'either';
            const modeLabels = {
                file_only: 'Students must upload a file.',
                text_only: 'Students must submit a written answer (text) only.',
                both: 'Students must submit a file and written text.',
                either: 'Students must submit a file or written text (or both).'
            };
            html += `<div class="alert alert-light border py-2 small mb-2"><strong>Submission rule:</strong> ${modeLabels[mode] || modeLabels.either}`;
            const ext = (this.dataset.allowedExt || '').trim();
            if (mode !== 'text_only' && ext) {
                html += `<br><span class="text-muted">Allowed file types:</span> <code>${escapeHtml(ext)}</code>`;
            }
            html += '</div>';
            html += `<p><strong>Description:</strong> ${escapeHtml(this.dataset.description || 'None')}</p>`;
            html += `<p><strong>Instructions:</strong></p><div class="border rounded p-3 bg-light" style="white-space:pre-wrap">${escapeHtml(this.dataset.instructions || 'None')}</div>`;
            if (this.dataset.file) html += `<div class="mt-3"><a href="${encodeURI(this.dataset.file)}" class="btn btn-sm btn-primary" target="_blank" rel="noopener"><i class="bi bi-download me-1"></i>Faculty attachment</a></div>`;
            document.getElementById('viewAssignmentContent').innerHTML = html;
            new bootstrap.Modal(document.getElementById('viewAssignmentModal')).show();
        });
    });
    
    // View Task
    document.querySelectorAll('.view-task').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('viewTaskTitle').textContent = this.dataset.title;
            let html = `<p><strong>Due Date:</strong> ${new Date(this.dataset.due).toLocaleString()}</p>`;
            html += `<p><strong>Max Score:</strong> ${this.dataset.score}</p>`;
            html += `<p><strong>Description:</strong> ${escapeHtml(this.dataset.description || 'None')}</p>`;
            html += `<p><strong>Instructions:</strong></p><div class="border rounded p-3 bg-light" style="white-space:pre-wrap">${escapeHtml(this.dataset.instructions || 'None')}</div>`;
            if (this.dataset.file) html += `<div class="mt-3"><a href="${this.dataset.file}" class="btn btn-sm btn-primary" target="_blank"><i class="bi bi-download me-1"></i>Download Attachment</a></div>`;
            document.getElementById('viewTaskContent').innerHTML = html;
            new bootstrap.Modal(document.getElementById('viewTaskModal')).show();
        });
    });

    // View Quiz
    document.querySelectorAll('.view-quiz').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('viewQuizTitle').textContent = this.dataset.title;

            const lots  = parseInt(this.dataset.lots  || 0);
            const hots  = parseInt(this.dataset.hots  || 0);
            const total = parseInt(this.dataset.questionCount || (lots + hots));
            const time  = parseInt(this.dataset.time  || 0);

            let html = `<p><strong>Due Date:</strong> ${new Date(this.dataset.due).toLocaleString()}</p>`;
            html += `<p><strong>Max Score:</strong> ${this.dataset.score}</p>`;
            if (time > 0) html += `<p><strong>Time Limit:</strong> ${time} minutes</p>`;
            html += `<p><strong>Total Questions:</strong> ${total}</p>`;
            html += `<p>
                        <span class="badge bg-primary me-1">LOTS: ${lots}</span>
                        <span class="badge bg-warning text-dark">HOTS: ${hots}</span>
                     </p>`;
            html += `<p><strong>Description:</strong> ${escapeHtml(this.dataset.description || 'None')}</p>`;

            document.getElementById('viewQuizContent').innerHTML = html;
            new bootstrap.Modal(document.getElementById('viewQuizModal')).show();
        });
    });
    
    // View Submission
    document.querySelectorAll('.view-submission').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('viewSubmissionStudent').textContent = this.dataset.student;
            let html = `<p><strong>Submitted:</strong> ${new Date(this.dataset.submitted).toLocaleString()}</p>`;
            if (this.dataset.score) {
                html += `<p><strong>Score:</strong> ${this.dataset.score}</p>`;
            }
            if (this.dataset.answer_text) {
                html += `<p><strong>Answer:</strong></p><div class="border rounded p-3 bg-light" style="white-space:pre-wrap">${escapeHtml(this.dataset.answer_text)}</div>`;
            }
            if (this.dataset.answer_file) {
                html += `<div class="mt-3"><a href="${this.dataset.answer_file}" class="btn btn-sm btn-primary" target="_blank"><i class="bi bi-download me-1"></i>Download Submission</a></div>`;
            }
            document.getElementById('viewSubmissionContent').innerHTML = html;
            new bootstrap.Modal(document.getElementById('viewSubmissionModal')).show();
        });
    });
    
    // Add Assignment from Test Bank
    document.querySelectorAll('.add-assignment-from-bank').forEach(btn => {
        btn.addEventListener('click', function () {
            const qid = this.dataset.qid;
            const qtext = this.dataset.question;
            const ans = this.dataset.answer;
            document.getElementById('tb_assignment_question_id').value = qid;
            document.getElementById('tb_assignment_title').value = qtext.substring(0, 120);
            document.getElementById('tb_assignment_instructions').value = "Answer this question:\n\n" + qtext + "\n\nExpected Answer: " + ans;
            document.getElementById('tb_assignment_points').value = this.dataset.points || 10;
            const modal = new bootstrap.Modal(document.getElementById('createAssignmentFromTbModal'));
            modal.show();
        });
    });
    
    // Generate from Test Bank picker (checkboxes use name="selected_questions[]" — not .tb-picker-checkbox)
    const pickerBtn = document.getElementById('generateFromTbBtn');
    if (pickerBtn) {
        pickerBtn.addEventListener('click', function () {
            const modal = document.getElementById('testBankPickerModal');
            const scope = modal || document;
            const selected = Array.from(scope.querySelectorAll('input[name="selected_questions[]"]:checked')).map(function (cb) {
                return cb.value;
            });
            if (!selected.length) {
                alert('Please select at least one question from Test Bank.');
                return;
            }
            const hiddenIds = document.getElementById('tb_selected_question_ids');
            if (hiddenIds) hiddenIds.value = selected.join(',');
            const form = pickerBtn.closest('form');
            if (form) form.submit();
        });
    }
    
    // Question type toggle
    const typeSelect = document.getElementById('tb_question_type');
    if (typeSelect) {
        toggleTestBankOptions(typeSelect);
        typeSelect.addEventListener('change', function () {
            toggleTestBankOptions(this);
        });
    }
    
    // Dynamic question builder
    let qCount = document.querySelectorAll('.question-item').length || 1;
    const addBtn = document.getElementById('add-question-btn');
    if (addBtn) {
        addBtn.addEventListener('click', function () {
            const container = document.getElementById('questions-container');
            const template = document.querySelector('.question-item').cloneNode(true);
            template.querySelectorAll('input, textarea, select').forEach(el => { if (el.type !== 'button') el.value = ''; });
            const strong = template.querySelector('strong');
            if (strong) strong.textContent = 'Question ' + (++qCount);
            const rb = template.querySelector('.remove-question');
            if (rb) {
                rb.style.display = 'block';
                rb.onclick = () => template.remove();
            }
            const cognitiveSelect = template.querySelector('select[name="cognitive_level[]"]');
            if (cognitiveSelect) toggleCognitiveHint(cognitiveSelect);
            container.appendChild(template);
        });
    }
    
    document.querySelectorAll('select[name="cognitive_level[]"]').forEach(select => {
        toggleCognitiveHint(select);
    });
    
    // Delete content items
    const deleteModal = new bootstrap.Modal(document.getElementById('deleteConfirmModal'));
    document.querySelectorAll('.delete-item').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('deleteItemName').textContent = this.dataset.title;
            document.getElementById('deleteItemType').value = this.dataset.type;
            document.getElementById('deleteItemId').value = this.dataset.id;
            deleteModal.show();
        });
    });
    const confirmBtn = document.getElementById('confirmDeleteBtn');
    if (confirmBtn) confirmBtn.addEventListener('click', () => document.getElementById('deleteForm').submit());
    
    // Test Bank Filters
    const filterProgram = document.getElementById('filter_tb_program');
    const filterDifficulty = document.getElementById('filter_tb_difficulty');
    const filterCognitive = document.getElementById('filter_tb_cognitive');
    const filterSearch = document.getElementById('filter_tb_search');
    
    if (filterProgram) filterProgram.addEventListener('change', filterTestBankList);
    if (filterDifficulty) filterDifficulty.addEventListener('change', filterTestBankList);
    if (filterCognitive) filterCognitive.addEventListener('change', filterTestBankList);
    if (filterSearch) filterSearch.addEventListener('keyup', filterTestBankList);
    
    // Edit Test Bank
    const editBtns = document.querySelectorAll('.edit-test-bank');
    const addTestBankModal = new bootstrap.Modal(document.getElementById('addTestBankModal'));
    
    editBtns.forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('test_bank_action').name = 'update_test_bank';
            document.getElementById('test_bank_id').value = this.dataset.id;
            document.getElementById('tb_program_id').value = this.dataset.program;
            document.getElementById('tb_subject').value = this.dataset.subject;
            document.getElementById('tb_topic').value = this.dataset.topic;
            document.getElementById('tb_difficulty').value = this.dataset.difficulty;
            document.getElementById('tb_cognitive_level').value = this.dataset.cognitive;
            document.getElementById('tb_skill_category').value = this.dataset.skill || '';
            document.getElementById('tb_question_type').value = this.dataset.type;
            document.getElementById('tb_question_text').value = this.dataset.question;
            
            const optionsVal = this.dataset.options;
            if (optionsVal && optionsVal !== 'null') {
                try {
                    const options = JSON.parse(optionsVal);
                    if (Array.isArray(options)) {
                        document.getElementById('tb_options').value = options.join('\n');
                    }
                } catch(e) {}
            } else {
                document.getElementById('tb_options').value = '';
            }
            
            document.getElementById('tb_correct_answer').value = this.dataset.answer;
            document.getElementById('tb_explanation').value = this.dataset.explanation;
            document.getElementById('tb_points').value = this.dataset.points;
            
            const typeSelect = document.getElementById('tb_question_type');
            toggleTestBankOptions(typeSelect);
            document.getElementById('testBankSubmitBtn').textContent = 'Update Question';
            addTestBankModal.show();
        });
    });
    
    // Reset form when modal is closed
    const addTestBankModalElement = document.getElementById('addTestBankModal');
    if (addTestBankModalElement) {
        addTestBankModalElement.addEventListener('hidden.bs.modal', function () {
            document.getElementById('testBankForm').reset();
            document.getElementById('test_bank_id').value = '0';
            document.getElementById('testBankSubmitBtn').textContent = 'Add to Test Bank';
            document.getElementById('test_bank_action').name = 'add_to_test_bank';
        });
    }
    
    // Delete Test Bank
    const deleteTbBtns = document.querySelectorAll('.delete-test-bank');
    const deleteTbModal = new bootstrap.Modal(document.getElementById('deleteTestBankConfirmModal'));
    
    deleteTbBtns.forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('deleteTbQuestionName').textContent = this.dataset.question;
            document.getElementById('delete_tb_id').value = this.dataset.id;
            deleteTbModal.show();
        });
    });
    
    const confirmDeleteTbBtn = document.getElementById('confirmDeleteTbBtn');
    if (confirmDeleteTbBtn) {
        confirmDeleteTbBtn.addEventListener('click', function () {
            document.getElementById('deleteTestBankForm').submit();
        });
    }

    const aiLessonForm = document.getElementById('aiLessonForm');
    const aiLessonGenBtn = document.getElementById('aiLessonGenerateBtn');
    const aiLessonTa = document.getElementById('aiLessonContentField');
    const aiLessonAlert = document.getElementById('aiLessonGenAlert');
    const aiLessonSubmitBtn = document.getElementById('aiLessonSubmitBtn');
    const aiLessonPreviewBtn = document.getElementById('aiLessonPreviewBtn');
    const aiLessonModalEl = document.getElementById('aiLessonModal');
    let aiLessonReadyForSubmit = false;

    if (aiLessonModalEl && aiLessonSubmitBtn) {
        aiLessonModalEl.addEventListener('shown.bs.modal', function () {
            aiLessonReadyForSubmit = false;
            aiLessonSubmitBtn.disabled = true;
        });
    }
    if (aiLessonPreviewBtn && aiLessonTa) {
        aiLessonPreviewBtn.addEventListener('click', function () {
            if (window.LearnovaMarkdown) {
                window.LearnovaMarkdown.openPreview(aiLessonTa.value, 'Lesson preview');
            }
        });
    }
    if (aiLessonForm && aiLessonGenBtn && aiLessonTa && aiLessonAlert) {
        const genLabel = aiLessonGenBtn.querySelector('.ai-lesson-gen-label');
        const genSpin = aiLessonGenBtn.querySelector('.ai-lesson-gen-spinner');
        aiLessonGenBtn.addEventListener('click', function () {
            const sid = aiLessonForm.querySelector('input[name="schedule_id"]');
            if (!sid || !sid.value || sid.value === '0') {
                aiLessonAlert.textContent = 'Please select a class first (make sure the Lessons tab is active with a class selected).';
                aiLessonAlert.className = 'form-text text-danger';
                return;
            }
            const fd = new FormData();
            fd.append('schedule_id', sid.value);
            fd.append('lesson_title', (document.getElementById('aiLessonTitleInput') || {}).value || '');
            fd.append('skill_gaps', (document.getElementById('aiLessonSkillGaps') || {}).value || '');
            fd.append('cognitive_focus', (document.getElementById('aiLessonCognitiveFocus') || {}).value || 'BOTH');
            aiLessonGenBtn.disabled = true;
            if (genLabel) genLabel.classList.add('d-none');
            if (genSpin) genSpin.classList.remove('d-none');
            aiLessonAlert.textContent = 'Calling AI... please wait (this may take 15–60 seconds).';
            aiLessonAlert.className = 'form-text text-info';
            fetch('/ajax/generate-ai-lesson', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
                body: fd
            })
                .then(function (r) { return r.json(); })
                .then(function (j) {
                    if (!j.success) {
                        aiLessonAlert.textContent = j.message || 'Failed to generate content.';
                        aiLessonAlert.className = 'form-text text-danger';
                        if (aiLessonSubmitBtn) aiLessonSubmitBtn.disabled = true;
                        return;
                    }
                    aiLessonTa.value = j.content || '';
                    aiLessonReadyForSubmit = true;
                    if (aiLessonSubmitBtn) aiLessonSubmitBtn.disabled = false;
                    aiLessonAlert.textContent = 'Done! Review the content, edit if needed, then click Submit for Review.';
                    aiLessonAlert.className = 'form-text text-success';
                })
                .catch(function () {
                    aiLessonAlert.textContent = 'Network error or server did not respond.';
                    aiLessonAlert.className = 'form-text text-danger';
                })
                .finally(function () {
                    aiLessonGenBtn.disabled = false;
                    if (genLabel) genLabel.classList.remove('d-none');
                    if (genSpin) genSpin.classList.add('d-none');
                });
        });
        aiLessonForm.addEventListener('submit', function (e) {
            if (!aiLessonTa.value.trim()) {
                e.preventDefault();
                aiLessonAlert.textContent = 'Please click Generate with AI and wait until the lesson text appears.';
                aiLessonAlert.className = 'form-text text-danger';
                return;
            }
            if (!aiLessonReadyForSubmit) {
                e.preventDefault();
                aiLessonAlert.textContent = 'Please click Generate with AI first and wait until generation succeeds before submitting.';
                aiLessonAlert.className = 'form-text text-danger';
            }
        });
    }
});

function escapeHtml(text) {
    if (!text) return '';
    return text.replace(/[&<>"']/g, function(m) {
        if (m === '&') return '&amp;';
        if (m === '<') return '&lt;';
        if (m === '>') return '&gt;';
        if (m === '"') return '&quot;';
        return '&#39;';
    });
}
