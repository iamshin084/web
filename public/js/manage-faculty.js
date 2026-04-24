const manageFacultyPageData = (() => {
    const el = document.getElementById('manage-faculty-page-data');
    if (!el) {
        return {
            manageFacultyUrl: window.location.pathname,
            shsOptionsUrl: '/legacy/ajax/shs-assignment-options.php',
            profileUrl: '/profile',
            programsData: [],
            gradingPeriodOptions: ['1st Semester', '2nd Semester', '3rd Semester + Summer Class'],
            shsGradeLevelOptions: [
                { value: '11', label: 'Grade 11' },
                { value: '12', label: 'Grade 12' },
                { value: 'both', label: 'All grades (11 & 12)' },
            ],
        };
    }
    try {
        const parsed = JSON.parse(el.textContent || '{}');
        const defaultGrades = [
            { value: '11', label: 'Grade 11' },
            { value: '12', label: 'Grade 12' },
            { value: 'both', label: 'All grades (11 & 12)' },
        ];
        return {
            manageFacultyUrl: parsed.manageFacultyUrl || window.location.pathname,
            shsOptionsUrl: parsed.shsOptionsUrl || '/legacy/ajax/shs-assignment-options.php',
            profileUrl: parsed.profileUrl || '/profile',
            programsData: Array.isArray(parsed.programsData) ? parsed.programsData : [],
            gradingPeriodOptions: Array.isArray(parsed.gradingPeriodOptions) ? parsed.gradingPeriodOptions : ['1st Semester', '2nd Semester', '3rd Semester + Summer Class'],
            shsGradeLevelOptions: Array.isArray(parsed.shsGradeLevelOptions) && parsed.shsGradeLevelOptions.length
                ? parsed.shsGradeLevelOptions
                : defaultGrades,
        };
    } catch (e) {
        return {
            manageFacultyUrl: window.location.pathname,
            shsOptionsUrl: '/legacy/ajax/shs-assignment-options.php',
            profileUrl: '/profile',
            programsData: [],
            gradingPeriodOptions: ['1st Semester', '2nd Semester', '3rd Semester + Summer Class'],
            shsGradeLevelOptions: [
                { value: '11', label: 'Grade 11' },
                { value: '12', label: 'Grade 12' },
                { value: 'both', label: 'All grades (11 & 12)' },
            ],
        };
    }
})();

    function fillAssignShsGradeOptions() {
        const sel = document.getElementById('assign_shs_grade');
        if (!sel) {
            return;
        }
        const opts = manageFacultyPageData.shsGradeLevelOptions || [];
        const current = String(sel.value || '');
        sel.innerHTML = '<option value="">Select grade level</option>';
        opts.forEach(function (g) {
            const v = String(g.value != null ? g.value : '');
            const lab = String(g.label != null ? g.label : 'Grade ' + v);
            if (v === '') {
                return;
            }
            const o = document.createElement('option');
            o.value = v;
            o.textContent = lab;
            if (v === current) {
                o.selected = true;
            }
            sel.appendChild(o);
        });
    }

const allPrograms = manageFacultyPageData.programsData;

// Dynamic program filtering based on school selection
document.addEventListener('DOMContentLoaded', function() {
    const schoolSelect = document.getElementById('school');
    const programSelect = document.getElementById('program');
    const schoolSelectMobile = document.getElementById('school_mobile');
    const programSelectMobile = document.getElementById('program_mobile');

    function selectedAssignSelectId(selectEl) {
        if (!selectEl || selectEl.selectedIndex < 0) {
            return '';
        }
        const opt = selectEl.options[selectEl.selectedIndex];
        if (!opt || opt.disabled) {
            return '';
        }
        let v = String(opt.value != null ? opt.value : '').trim();
        if (v === '' && opt.getAttribute) {
            v = String(opt.getAttribute('data-entity-id') || '').trim();
        }
        return v;
    }

    function fillAssignGradingOptions() {
        const gradingSelect = document.getElementById('assign_grading');
        if (!gradingSelect) return;
        const current = String(gradingSelect.value || '');
        gradingSelect.innerHTML = '<option value="">Select grading period</option>';
        const options = manageFacultyPageData.gradingPeriodOptions || [];
        options.forEach(function (label) {
            const value = String(label || '').trim();
            if (value === '') return;
            const opt = document.createElement('option');
            opt.value = value;
            opt.textContent = value;
            if (value === current) opt.selected = true;
            gradingSelect.appendChild(opt);
        });
    }
    fillAssignGradingOptions();
    
    // Remove auto-submit from mobile form dropdowns
    if (schoolSelectMobile && programSelectMobile) {
        schoolSelectMobile.removeAttribute('onchange');
        programSelectMobile.removeAttribute('onchange');
        
        // Add event listener for dynamic program filtering on mobile
        schoolSelectMobile.addEventListener('change', function() {
            updateProgramDropdown(this.value, programSelectMobile);
        });
    }
    
    // Function to update program dropdown based on selected school
    function updateProgramDropdown(selectedSchool, programDropdown) {
        // Store current selection
        const currentSelection = programDropdown.value;
        
        // Clear existing options except the first one
        while (programDropdown.options.length > 1) {
            programDropdown.remove(1);
        }
        
        const filtered = !selectedSchool
            ? allPrograms
            : allPrograms.filter(p => String(p.school_name || '') === String(selectedSchool));
        filtered.forEach(function (p) {
            const name = String(p.program_name || '');
            if (name !== '') {
                programDropdown.add(new Option(name, name));
            }
        });
        
        // Restore previous selection if it still exists in the new options
        if (currentSelection && Array.from(programDropdown.options).some(opt => opt.value === currentSelection)) {
            programDropdown.value = currentSelection;
        } else {
            programDropdown.value = '';
        }
    }
    
    // Initialize mobile program dropdown based on current school selection
    if (schoolSelectMobile && programSelectMobile) {
        const currentSchool = schoolSelectMobile.value;
        updateProgramDropdown(currentSchool, programSelectMobile);
    }
    
    // Logout Modal Trigger
    const logoutLink = document.querySelector('.logout-btn');
    
    if (logoutLink) {
        logoutLink.setAttribute('href', '#');
        logoutLink.setAttribute('data-bs-toggle', 'modal');
        logoutLink.setAttribute('data-bs-target', '#logoutModal');
    }
    
    // Mobile Collapsible Navigation Logic - UPDATED
const menuToggle = document.getElementById('menuToggle');
const sidebarOverlay = document.getElementById('sidebarOverlay');
const appContainer = document.getElementById('appContainer');

function toggleSidebar() {
    appContainer.classList.toggle('sidebar-active');
    // Prevent body scroll when sidebar is open
    document.body.style.overflow = appContainer.classList.contains('sidebar-active') ? 'hidden' : '';
}

if (menuToggle) {
    menuToggle.addEventListener('click', function(e) {
        e.stopPropagation(); // Prevent event bubbling
        toggleSidebar();
    });
}

if (sidebarOverlay) {
    sidebarOverlay.addEventListener('click', function(e) {
        e.stopPropagation();
        toggleSidebar();
    });
}

// Close sidebar when a nav item is clicked on mobile
document.querySelectorAll('.sidebar-nav .nav-item').forEach(item => {
    item.addEventListener('click', (e) => {
        if (window.innerWidth <= 768) {
            e.stopPropagation();
            appContainer.classList.remove('sidebar-active');
            document.body.style.overflow = '';
        }
    });
});

// Phone number validation for edit modal
function validatePhoneNumber(phoneInput) {
    const phoneValue = phoneInput.value;
    const phonePattern = /^[0-9]{11}$/;
    
    if (phoneValue && !phonePattern.test(phoneValue)) {
        phoneInput.classList.add('is-invalid');
        return false;
    } else {
        phoneInput.classList.remove('is-invalid');
        return true;
    }
}

// Edit Faculty Modal handler
const editFacultyModal = document.getElementById('editFacultyModal');
if (editFacultyModal) {
    editFacultyModal.addEventListener('show.bs.modal', function(event) {
        const button = event.relatedTarget;
        const facultyId = button.getAttribute('data-faculty-id');
        const facultyName = button.getAttribute('data-faculty-name');
        const facultyEmail = button.getAttribute('data-faculty-email');
        const facultyMobile = button.getAttribute('data-faculty-mobile') || '';
        const facultyStatus = button.getAttribute('data-faculty-status');
        
        // Update modal content (read-only display + status only)
        document.getElementById('edit_faculty_id').value = facultyId;
        const nameDisp = document.getElementById('edit_faculty_name_display');
        const emailDisp = document.getElementById('edit_faculty_email_display');
        const mobileDisp = document.getElementById('edit_faculty_mobile_display');
        if (nameDisp) nameDisp.textContent = facultyName || '—';
        if (emailDisp) emailDisp.textContent = facultyEmail || '—';
        if (mobileDisp) mobileDisp.textContent = (facultyMobile && facultyMobile.trim() !== '') ? facultyMobile : '—';
        
        // Only set status if the field exists
        const statusField = document.getElementById('edit_faculty_status');
        if (statusField) {
            statusField.value = facultyStatus;
        }
    });
}

// Edit Faculty Form submission
const editFacultyForm = document.getElementById('editFacultyForm');
if (editFacultyForm) {
    editFacultyForm.addEventListener('submit', function(e) {
        e.preventDefault();

        const formData = new FormData(this);
        const submitBtn = this.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        
        // Show loading state
        submitBtn.innerHTML = '<i class="bi bi-hourglass-split me-1"></i>Saving...';
        submitBtn.disabled = true;
        
        fetch(manageFacultyPageData.manageFacultyUrl, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showSuccessMessage(data.message || 'Faculty status updated successfully.');
                
                // Close modal after a short delay
                setTimeout(() => {
                    const modal = bootstrap.Modal.getInstance(document.getElementById('editFacultyModal'));
                    modal.hide();
                    
                    // Reload the page to show updated data
                    setTimeout(() => {
                        location.reload();
                    }, 1000);
                }, 1500);
            } else {
                alert('Error: ' + data.message);
                // Reset button
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while updating the faculty account.');
            // Reset button
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        });
    });
}

// Function to show success message
function showSuccessMessage(message) {
    // Remove any existing success messages
    const existingAlerts = document.querySelectorAll('.alert-success');
    existingAlerts.forEach(alert => alert.remove());
    
    // Create success alert
    const alertDiv = document.createElement('div');
    alertDiv.className = 'alert alert-success alert-dismissible fade show';
    alertDiv.innerHTML = `
        <i class="bi bi-check-circle-fill me-2"></i>${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    `;
    
    // Add styles for the alert
    alertDiv.style.cssText = `
        position: fixed;
        top: 100px;
        right: 20px;
        z-index: 9999;
        min-width: 300px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    `;
    
    // Add to page
    document.body.appendChild(alertDiv);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (alertDiv.parentNode) {
            alertDiv.remove();
        }
    }, 5000);
}

// Activate / Deactivate modal (same ?toggle= URL flips status server-side)
const deactivateModal = document.getElementById('deactivateModal');
if (deactivateModal) {
    deactivateModal.addEventListener('show.bs.modal', function(event) {
        const button = event.relatedTarget;
        const facultyId = button.getAttribute('data-faculty-id');
        const facultyName = button.getAttribute('data-faculty-name');
        const facultyEmail = button.getAttribute('data-faculty-email');
        const facultyDepartment = button.getAttribute('data-faculty-department');
        const facultyProgram = button.getAttribute('data-faculty-program');
        const statusRaw = (button.getAttribute('data-faculty-status') || 'Active').trim();
        const isInactive = statusRaw.toLowerCase() === 'inactive';

        document.getElementById('modal-faculty-name').textContent = facultyName;
        document.getElementById('modal-faculty-email').textContent = facultyEmail;
        document.getElementById('modal-faculty-department').textContent = facultyDepartment;
        document.getElementById('modal-faculty-program').textContent = facultyProgram;

        const titleEl = document.getElementById('deactivateModalLabel');
        const headingEl = document.getElementById('statusToggleModalHeading');
        const bodyEl = document.getElementById('statusToggleModalBody');
        const confirmBtn = document.getElementById('confirmDeactivate');
        const confirmLabel = document.getElementById('confirmDeactivateLabel');

        if (isInactive) {
            titleEl.textContent = 'Confirm Account Activation';
            headingEl.textContent = 'Activate Faculty Account';
            bodyEl.textContent = 'This account is currently inactive. Activate it to allow this faculty member to access the system again.';
            confirmBtn.className = 'btn btn-success';
            confirmBtn.querySelector('i').className = 'bi bi-person-check';
            confirmLabel.textContent = 'Yes, Activate Account';
        } else {
            titleEl.textContent = 'Confirm Account Deactivation';
            headingEl.textContent = 'Deactivate Faculty Account';
            bodyEl.textContent = 'Are you sure you want to deactivate this faculty account? This action will prevent the faculty member from accessing the system.';
            confirmBtn.className = 'btn btn-danger';
            confirmBtn.querySelector('i').className = 'bi bi-person-x';
            confirmLabel.textContent = 'Yes, Deactivate Account';
        }

        confirmBtn.href = '?toggle=' + facultyId;
    });
}

// CRITICAL FIX: Force action buttons to be visible on mobile
function forceActionButtonsVisible() {
    const actionHeaders = document.querySelectorAll('.actions-header');
    const actionCells = document.querySelectorAll('.actions-cell');
    const actionButtons = document.querySelectorAll('.action-buttons');
    
    if (window.innerWidth <= 768) {
        // Force display on mobile for all action-related elements
        actionHeaders.forEach(header => {
            header.style.display = 'table-cell';
            header.style.visibility = 'visible';
            header.style.width = '180px';
        });
        
        actionCells.forEach(cell => {
            cell.style.display = 'table-cell';
            cell.style.visibility = 'visible';
            cell.style.width = '180px';
        });
        
        actionButtons.forEach(button => {
            button.style.display = 'flex';
            button.style.visibility = 'visible';
        });
    }
}

// Run on load
forceActionButtonsVisible();

// Run on resize
window.addEventListener('resize', forceActionButtonsVisible);

// Run after a short delay to ensure everything is rendered
setTimeout(forceActionButtonsVisible, 100);
setTimeout(forceActionButtonsVisible, 500);

// Safety check - run every second for 5 seconds
let safetyChecks = 0;
const safetyInterval = setInterval(() => {
    forceActionButtonsVisible();
    safetyChecks++;
    if (safetyChecks >= 5) {
        clearInterval(safetyInterval);
    }
}, 1000);

// Close sidebar on window resize if it becomes desktop view
window.addEventListener('resize', () => {
    if (window.innerWidth > 768) {
        appContainer.classList.remove('sidebar-active');
        document.body.style.overflow = '';
    }
});

// Assign Faculty Modal handler - UPDATED for new section options
const assignFacultyModal = document.getElementById('assignFacultyModal');
if (assignFacultyModal) {
    assignFacultyModal.addEventListener('show.bs.modal', function(event) {
        const button = event.relatedTarget;
        const facultyId = button.getAttribute('data-faculty-id');
        const facultyName = button.getAttribute('data-faculty-name');
        const facultyEmail = button.getAttribute('data-faculty-email');
        const facultyProgram = button.getAttribute('data-faculty-program');
        
        // Update modal content
        document.getElementById('assign_faculty_id').value = facultyId;
        document.getElementById('assign_faculty_name').textContent = facultyName;
        document.getElementById('assign_faculty_email').textContent = facultyEmail;
        document.getElementById('assign_faculty_program').textContent = facultyProgram;
        
        // Reset form fields (SHS flow)
        fillAssignShsGradeOptions();
        document.getElementById('assign_school').value = '';
        const ap = document.getElementById('assign_program');
        ap.innerHTML = '<option value="">Select grade level first</option>';
        ap.disabled = true;
        document.getElementById('assign_shs_grade').value = '';
        const ayear = document.getElementById('assign_academic_year');
        if (ayear) {
            ayear.value = '';
        }
        document.getElementById('assign_grading').value = '';
        const ac = document.getElementById('assign_cluster');
        if (ac) {
            ac.innerHTML = '<option value="">Select track first</option>';
            ac.disabled = true;
            ac.value = '';
        }
        const as = document.getElementById('assign_section');
        as.innerHTML = '<option value="">Select cluster / track and grade first</option>';
        as.disabled = true;
        const sub = document.getElementById('assign_subject');
        sub.innerHTML = '<option value="">Select track and grade first</option>';
        sub.disabled = true;
        document.getElementById('assign_section_display').value = '';
        document.getElementById('assign_subject_display').value = '';
    });
    
    // Handle assignment type toggle
    const typeRadios = document.querySelectorAll('input[name="assignment_type"]');
    const classSection = document.getElementById('classAssignmentSection');
    const programSection = document.getElementById('programAssignmentSection');
    const deanSection = document.getElementById('deanAssignmentSection');
    
    typeRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            // Hide all sections
            classSection.style.display = 'none';
            programSection.style.display = 'none';
            deanSection.style.display = 'none';
            
            // Show selected section
            if (this.value === 'class') {
                classSection.style.display = 'block';
                // Make class fields required
                document.getElementById('assign_school').required = false;
                document.getElementById('assign_shs_grade').required = true;
                document.getElementById('assign_program').required = true;
                const ayearEl = document.getElementById('assign_academic_year');
                if (ayearEl) {
                    ayearEl.required = true;
                }
                document.getElementById('assign_grading').required = true;
                document.getElementById('assign_cluster').required = false;
                document.getElementById('assign_section').required = true;
                document.getElementById('assign_subject').required = true;
                
                // Make other fields not required
                document.getElementById('coord_school').required = false;
                document.getElementById('coord_program').required = false;
                document.getElementById('dean_school').required = false;
            } else if (this.value === 'program') {
                programSection.style.display = 'block';
                // Make program fields required
                document.getElementById('coord_school').required = true;
                document.getElementById('coord_program').required = true;
                
                // Make other fields not required
                document.getElementById('assign_school').required = false;
                document.getElementById('assign_shs_grade').required = false;
                document.getElementById('assign_program').required = false;
                const ayearP = document.getElementById('assign_academic_year');
                if (ayearP) {
                    ayearP.required = false;
                }
                document.getElementById('assign_grading').required = false;
                document.getElementById('assign_cluster').required = false;
                document.getElementById('assign_section').required = false;
                document.getElementById('assign_subject').required = false;
                document.getElementById('dean_school').required = false;
            } else if (this.value === 'dean') {
                deanSection.style.display = 'block';
                // Make dean field required
                document.getElementById('dean_school').required = true;
                
                // Make other fields not required
                document.getElementById('assign_school').required = false;
                document.getElementById('assign_shs_grade').required = false;
                document.getElementById('assign_program').required = false;
                const ayearD = document.getElementById('assign_academic_year');
                if (ayearD) {
                    ayearD.required = false;
                }
                document.getElementById('assign_grading').required = false;
                document.getElementById('assign_cluster').required = false;
                document.getElementById('assign_section').required = false;
                document.getElementById('assign_subject').required = false;
                document.getElementById('coord_school').required = false;
                document.getElementById('coord_program').required = false;
            }
        });
    });

    const assignSchool = document.getElementById('assign_school');
    const assignShsGrade = document.getElementById('assign_shs_grade');
    const assignProgram = document.getElementById('assign_program');
    const assignCluster = document.getElementById('assign_cluster');
    const assignSection = document.getElementById('assign_section');
    const assignSubject = document.getElementById('assign_subject');
    const sectionDisplay = document.getElementById('assign_section_display');
    const subjectDisplay = document.getElementById('assign_subject_display');

    function shsBase() {
        return manageFacultyPageData.shsOptionsUrl;
    }

    function isShsProgram(program) {
        const t = String(program.program_type || '').toLowerCase();
        const n = String(program.program_name || '').toLowerCase();
        return t.indexOf('academic') !== -1 || t.indexOf('techpro') !== -1 || n.indexOf('academic') !== -1 || n.indexOf('techpro') !== -1;
    }

    /** Same scope rules as Manage Programs: map school bucket name → 11 / 12 / both. */
    function schoolScopeFromName(name) {
        const n = String(name || '').toLowerCase().trim();
        if (n === '') {
            return 'both';
        }
        if (n.indexOf('all grade') !== -1) {
            return 'both';
        }
        const has11 = n.indexOf('grade 11') !== -1 || /\b11\b/.test(n);
        const has12 = n.indexOf('grade 12') !== -1 || /\b12\b/.test(n);
        if (has11 && !has12) {
            return '11';
        }
        if (has12 && !has11) {
            return '12';
        }
        return 'both';
    }

    /** Prefer whole-SHS rows, then G11, then G12 (matches manage_programs_runtime). */
    function bucketPriorityFromSchoolName(name) {
        const n = String(name || '').toLowerCase().trim();
        if (n === '') {
            return 5;
        }
        if (n.indexOf('all grade') !== -1) {
            return 0;
        }
        if (n.indexOf('grade 11') !== -1 || /\bgrade\s*11\b/.test(n)) {
            return 1;
        }
        if (n.indexOf('grade 12') !== -1 || /\bgrade\s*12\b/.test(n)) {
            return 2;
        }
        if (n.indexOf('all') !== -1) {
            return 0;
        }
        return 5;
    }

    function programMatchesAssignGrade(p, grade) {
        const scope = schoolScopeFromName(p.school_name);
        if (grade === '11') {
            return scope === '11' || scope === 'both';
        }
        if (grade === '12') {
            return scope === '12' || scope === 'both';
        }
        if (grade === 'both') {
            return scope === 'both' || scope === '11' || scope === '12';
        }
        return false;
    }

    function isTechProProgram(p) {
        const pt = String(p.program_type || '').toLowerCase();
        return pt.indexOf('tech') !== -1 || String(p.program_name || '').toLowerCase().indexOf('techpro') !== -1;
    }

    /** At most two rows: Academic Track + TechPro for the selected grade bucket (merged program ids). */
    function buildShsTrackOptionsForGrade(programs, grade) {
        let filtered = (programs || []).filter(function (p) {
            return isShsProgram(p) && programMatchesAssignGrade(p, grade);
        });
        if (grade === 'both' && filtered.length) {
            const onlyBothBucket = filtered.filter(function (p) {
                return schoolScopeFromName(p.school_name) === 'both';
            });
            if (onlyBothBucket.length) {
                filtered = onlyBothBucket;
            }
        }
        const academic = { ids: [], school_id: null, repId: null, bestPri: 999 };
        const tech = { ids: [], school_id: null, repId: null, bestPri: 999 };
        function consider(bucket, p) {
            const pri = bucketPriorityFromSchoolName(p.school_name);
            const id = Number(p.id);
            if (Number.isNaN(id) || id <= 0) {
                return;
            }
            bucket.ids.push(id);
            if (pri < bucket.bestPri) {
                bucket.bestPri = pri;
                bucket.repId = id;
                bucket.school_id = p.school_id;
            }
        }
        filtered.forEach(function (p) {
            consider(isTechProProgram(p) ? tech : academic, p);
        });
        function uniq(ids) {
            return ids.filter(function (x, i, a) { return a.indexOf(x) === i; });
        }
        const rows = [];
        if (academic.ids.length) {
            const ids = uniq(academic.ids);
            rows.push({
                id: academic.repId || ids[0],
                school_id: academic.school_id,
                program_name: 'Academic Track',
                program_type: 'Academic Track',
                merged_program_ids: ids
            });
        }
        if (tech.ids.length) {
            const ids = uniq(tech.ids);
            rows.push({
                id: tech.repId || ids[0],
                school_id: tech.school_id,
                program_name: 'TechPro',
                program_type: 'TechPro',
                merged_program_ids: ids
            });
        }
        return rows;
    }

    function loadProgramsForAssignGrade() {
        const grade = assignShsGrade.value;
        assignProgram.innerHTML = '<option value="">Loading…</option>';
        assignProgram.disabled = true;
        assignCluster.innerHTML = '<option value="">Select track first</option>';
        assignCluster.disabled = true;
        assignCluster.value = '';
        assignSection.innerHTML = '<option value="">Select cluster / track and grade first</option>';
        assignSection.disabled = true;
        assignSubject.innerHTML = '<option value="">Select track and grade first</option>';
        assignSubject.disabled = true;
        sectionDisplay.value = '';
        subjectDisplay.value = '';
        assignSchool.value = '';
        if (!grade) {
            assignProgram.innerHTML = '<option value="">Select grade level first</option>';
            return;
        }

        const rows = buildShsTrackOptionsForGrade(allPrograms || [], grade);
        if (!rows.length) {
            assignProgram.innerHTML = '<option value="">No Academic / TechPro rows for this grade</option>';
            assignProgram.disabled = true;
            return;
        }
        assignProgram.innerHTML = '<option value="">Select track (Academic / TechPro)</option>';
        rows.forEach(function (p) {
            const o = document.createElement('option');
            o.value = p.id;
            o.textContent = p.program_type;
            if (p.school_id !== undefined && p.school_id !== null) {
                o.setAttribute('data-school-id', String(p.school_id));
            }
            o.setAttribute('data-merged-program-ids', (p.merged_program_ids || [p.id]).join(','));
            assignProgram.appendChild(o);
        });
        assignProgram.disabled = false;
    }

    function loadSubjectsOnly() {
        const programId = assignProgram.value;
        const grade = assignShsGrade.value;
        const schoolId = assignSchool.value;
        const opt = assignProgram.options[assignProgram.selectedIndex];
        const merged = opt && opt.getAttribute ? opt.getAttribute('data-merged-program-ids') : '';
        assignSubject.innerHTML = '<option value="">Loading…</option>';
        assignSubject.disabled = true;
        if (!programId || !grade) {
            assignSubject.innerHTML = '<option value="">Select track and grade first</option>';
            return;
        }
        let url = shsBase() + '?action=subjects&program_id=' + encodeURIComponent(programId) + '&grade_level=' + encodeURIComponent(grade);
        if (schoolId) {
            url += '&school_id=' + encodeURIComponent(schoolId);
        }
        if (merged) {
            url += '&program_ids=' + encodeURIComponent(merged);
        }
        fetch(url)
            .then(function (r) { return r.json(); })
            .then(function (data) {
                assignSubject.innerHTML = '<option value="">Select subject</option>';
                const sl = data.subjects || [];
                if (sl.length === 0) {
                    assignSubject.innerHTML += '<option value="" disabled>No subjects — add them in Programs &amp; Subjects</option>';
                } else {
                    sl.forEach(function (s) {
                        const o = document.createElement('option');
                        const sid = (s && (s.id !== undefined && s.id !== null)) ? String(s.id) : '';
                        o.value = sid;
                        if (sid !== '') {
                            o.setAttribute('data-entity-id', sid);
                        }
                        o.textContent = s.subject_code + ' — ' + s.subject_name + ' (' + s.semester + ')';
                        assignSubject.appendChild(o);
                    });
                }
                assignSubject.disabled = false;
            });
    }

    function loadSectionsByCluster(clusterId) {
        assignSection.innerHTML = '<option value="">Loading…</option>';
        assignSection.disabled = true;
        sectionDisplay.value = '';
        if (!clusterId) {
            assignSection.innerHTML = '<option value="">Select cluster</option>';
            return;
        }
        fetch(shsBase() + '?action=sections&cluster_id=' + encodeURIComponent(clusterId))
            .then(function (r) { return r.json(); })
            .then(function (data) {
                assignSection.innerHTML = '<option value="">Select section</option>';
                const list = data.sections || [];
                if (list.length === 0) {
                    assignSection.innerHTML += '<option value="" disabled>No sections yet</option>';
                } else {
                    list.forEach(function (sec) {
                        const o = document.createElement('option');
                        const seid = (sec && (sec.id !== undefined && sec.id !== null)) ? String(sec.id) : '';
                        o.value = seid;
                        if (seid !== '') {
                            o.setAttribute('data-entity-id', seid);
                        }
                        if (sec.cluster_id !== undefined && sec.cluster_id !== null) {
                            o.setAttribute('data-cluster-id', String(sec.cluster_id));
                        }
                        const gl = sec.grade_level === 'both' ? '11–12' : sec.grade_level;
                        o.textContent = sec.section_name + ' (G' + gl + (sec.track_type ? ', ' + sec.track_type : '') + ')';
                        assignSection.appendChild(o);
                    });
                }
                assignSection.disabled = false;
            });
    }

    function loadSectionsFallbackByContext() {
        const programId = assignProgram.value;
        const grade = assignShsGrade.value;
        const opt = assignProgram.options[assignProgram.selectedIndex];
        const merged = opt && opt.getAttribute ? opt.getAttribute('data-merged-program-ids') : '';
        assignSection.innerHTML = '<option value="">Loading…</option>';
        assignSection.disabled = true;
        sectionDisplay.value = '';
        let secUrl = shsBase() + '?action=sections_by_context&program_id=' + encodeURIComponent(programId) + '&grade_level=' + encodeURIComponent(grade);
        if (merged) {
            secUrl += '&program_ids=' + encodeURIComponent(merged);
        }
        fetch(secUrl)
            .then(function (r) { return r.json(); })
            .then(function (data) {
                assignSection.innerHTML = '<option value="">Select section</option>';
                const list = data.sections || [];
                if (list.length === 0) {
                    assignSection.innerHTML += '<option value="" disabled>No sections — configure Academic Structure</option>';
                } else {
                    list.forEach(function (sec) {
                        const o = document.createElement('option');
                        const seid = (sec && (sec.id !== undefined && sec.id !== null)) ? String(sec.id) : '';
                        o.value = seid;
                        if (seid !== '') {
                            o.setAttribute('data-entity-id', seid);
                        }
                        if (sec.cluster_id !== undefined && sec.cluster_id !== null) {
                            o.setAttribute('data-cluster-id', String(sec.cluster_id));
                        }
                        const gl = sec.grade_level === 'both' ? '11–12' : sec.grade_level;
                        o.textContent = sec.section_name + ' (G' + gl + ')';
                        assignSection.appendChild(o);
                    });
                }
                assignSection.disabled = false;
            });
    }

    function loadClustersThenSections() {
        const programId = assignProgram.value;
        const grade = assignShsGrade.value;
        const opt = assignProgram.options[assignProgram.selectedIndex];
        const merged = opt && opt.getAttribute ? opt.getAttribute('data-merged-program-ids') : '';
        assignCluster.innerHTML = '<option value="">Loading…</option>';
        assignCluster.disabled = true;
        assignCluster.value = '';
        assignSection.innerHTML = '<option value="">…</option>';
        assignSection.disabled = true;
        if (!programId || !grade) {
            assignCluster.innerHTML = '<option value="">Select track first</option>';
            return;
        }
        let clusterUrl = shsBase() + '?action=clusters&program_id=' + encodeURIComponent(programId) + '&grade_level=' + encodeURIComponent(grade);
        if (merged) {
            clusterUrl += '&program_ids=' + encodeURIComponent(merged);
        }
        fetch(clusterUrl)
            .then(function (r) { return r.json(); })
            .then(function (data) {
                const list = data.clusters || [];
                if (list.length === 0) {
                    assignCluster.innerHTML = '<option value="">(No clusters — use section list below)</option>';
                    assignCluster.disabled = true;
                    loadSectionsFallbackByContext();
                } else {
                    assignCluster.innerHTML = '<option value="">Select cluster (strand)</option>';
                    list.forEach(function (c) {
                        const o = document.createElement('option');
                        o.value = String(c.id);
                        const code = c.cluster_code ? ' [' + c.cluster_code + ']' : '';
                        o.textContent = (c.cluster_name || 'Cluster') + code;
                        assignCluster.appendChild(o);
                    });
                    assignCluster.disabled = false;
                }
            });
    }

    function onProgramOrGradeChanged() {
        const opt = assignProgram.options[assignProgram.selectedIndex];
        assignSchool.value = (opt && opt.getAttribute('data-school-id')) ? opt.getAttribute('data-school-id') : '';
        loadSubjectsOnly();
        loadClustersThenSections();
    }
    if (assignShsGrade) {
        assignShsGrade.addEventListener('change', loadProgramsForAssignGrade);
    }
    if (assignProgram) {
        assignProgram.addEventListener('change', onProgramOrGradeChanged);
    }
    if (assignCluster) {
        assignCluster.addEventListener('change', function () {
            const cid = assignCluster.value;
            if (cid) {
                loadSectionsByCluster(cid);
            } else {
                assignSection.innerHTML = '<option value="">Select cluster</option>';
                assignSection.disabled = true;
            }
        });
    }

    if (assignSection) {
        assignSection.addEventListener('change', function() {
            const opt = assignSection.options[assignSection.selectedIndex];
            if (opt && !opt.disabled) {
                assignCluster.value = opt.getAttribute('data-cluster-id') || '';
                sectionDisplay.value = (opt.textContent || '').trim();
            } else {
                assignCluster.value = '';
                sectionDisplay.value = '';
            }
        });
    }
    if (assignSubject) {
        assignSubject.addEventListener('change', function() {
            const opt = assignSubject.options[assignSubject.selectedIndex];
            if (opt && !opt.disabled) {
                subjectDisplay.value = (opt.textContent || '').trim();
            } else {
                subjectDisplay.value = '';
            }
        });
    }
    
    // Dynamic program loading for coordinator assignment
    const coordSchool = document.getElementById('coord_school');
    const coordProgram = document.getElementById('coord_program');
    const programsData = allPrograms;
    
    if (coordSchool) {
        coordSchool.addEventListener('change', function() {
            const schoolId = this.value;
            
            // Clear program dropdown
            coordProgram.innerHTML = '<option value="">Select Program</option>';
            
            if (schoolId) {
                // Filter programs by school
                const filteredPrograms = programsData.filter(p => p.school_id == schoolId);
                
                filteredPrograms.forEach(program => {
                    const option = document.createElement('option');
                    option.value = program.id;
                    option.textContent = program.program_name;
                    coordProgram.appendChild(option);
                });
            }
        });
    }
}

// Handle assign faculty form submission
const assignFacultyForm = document.getElementById('assignFacultyForm');
if (assignFacultyForm) {
    assignFacultyForm.addEventListener('submit', function(e) {
        e.preventDefault();

        const typeClass = document.getElementById('typeClass');
        if (typeClass && typeClass.checked) {
            // Disabled <select> fields are NOT submitted by the browser — must enable before FormData
            ['assign_program', 'assign_cluster', 'assign_section', 'assign_subject'].forEach(function(id) {
                const el = document.getElementById(id);
                if (el) {
                    el.disabled = false;
                }
            });
            const as = document.getElementById('assign_section');
            const su = document.getElementById('assign_subject');
            const sd = document.getElementById('assign_section_display');
            const subd = document.getElementById('assign_subject_display');
            if (as && sd) {
                const o = as.options[as.selectedIndex];
                if (o && !o.disabled) {
                    sd.value = (o.textContent || '').trim();
                }
            }
            if (su && subd) {
                const o2 = su.options[su.selectedIndex];
                if (o2 && !o2.disabled) {
                    subd.value = (o2.textContent || '').trim();
                }
            }
        }

        let fetchBody;
        let fetchHeaders = {};
        const typeClassEl = document.getElementById('typeClass');
        if (typeClassEl && typeClassEl.checked) {
            const p = new URLSearchParams();
            const csrfTokenEl = document.querySelector('#assignFacultyForm input[name="_token"]');
            p.set('_token', csrfTokenEl ? csrfTokenEl.value : '');
            p.set('action', 'assign_faculty');
            p.set('faculty_id', (document.getElementById('assign_faculty_id') || {}).value || '');
            const atRadio = document.querySelector('input[name="assignment_type"]:checked');
            p.set('assignment_type', atRadio ? atRadio.value : 'class');
            p.set('school_id', (document.getElementById('assign_school') || {}).value || '');
            p.set('shs_grade_level', (document.getElementById('assign_shs_grade') || {}).value || '');
            p.set('program_id', (document.getElementById('assign_program') || {}).value || '');
            p.set('cluster_id', (document.getElementById('assign_cluster') || {}).value || '');
            p.set('section_id', selectedAssignSelectId(document.getElementById('assign_section')));
            p.set('academic_year_id', (document.getElementById('assign_academic_year') || {}).value || '');
            p.set('grading_period', (document.getElementById('assign_grading') || {}).value || '');
            p.set('subject_id', selectedAssignSelectId(document.getElementById('assign_subject')));
            p.set('section_display', (document.getElementById('assign_section_display') || {}).value || '');
            p.set('subject_display', (document.getElementById('assign_subject_display') || {}).value || '');
            fetchBody = p.toString();
            fetchHeaders['Content-Type'] = 'application/x-www-form-urlencoded; charset=UTF-8';
        } else {
            fetchBody = new FormData(this);
        }

        const submitBtn = this.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        
        // Show loading state
        submitBtn.innerHTML = '<i class="bi bi-hourglass-split me-1"></i>Assigning...';
        submitBtn.disabled = true;
        
        fetch(manageFacultyPageData.manageFacultyUrl, {
            method: 'POST',
            headers: fetchHeaders,
            body: fetchBody
        })
        .then(response => response.text().then(function(text) {
            const raw = String(text || '').trim();
            const successHint = /faculty assigned successfully/i.test(raw);
            if (raw !== '') {
                try {
                    return JSON.parse(raw);
                } catch (err) {
                    // Handle noisy PHP output (warnings/notices) wrapped around JSON.
                    const firstBrace = raw.indexOf('{');
                    const lastBrace = raw.lastIndexOf('}');
                    if (firstBrace !== -1 && lastBrace > firstBrace) {
                        const jsonSlice = raw.slice(firstBrace, lastBrace + 1);
                        try {
                            return JSON.parse(jsonSlice);
                        } catch (_ignored) {
                            // Fall through to success hint / error object.
                        }
                    }
                    if (response.ok && successHint) {
                        return { success: true, message: 'Faculty assigned successfully.' };
                    }
                }
            }
            return {
                success: false,
                message: 'Server returned invalid response.',
                debug_response: raw.slice(0, 400)
            };
        }))
        .then(data => {
            if (data.success) {
                // Show success message
                showSuccessMessage('Faculty assigned successfully!');
                
                // Close modal after a short delay
                setTimeout(() => {
                    const modal = bootstrap.Modal.getInstance(document.getElementById('assignFacultyModal'));
                    modal.hide();
                    
                    // Reload the page to show updated data
                    setTimeout(() => {
                        location.reload();
                    }, 1000);
                }, 1500);
            } else {
                let msg = data.message || 'Unknown error';
                if (data.missing_fields && data.missing_fields.length) {
                    msg += '\n\nMissing: ' + data.missing_fields.join(', ');
                }
                if (data.debug_response) {
                    msg += '\n\nDebug: ' + data.debug_response;
                }
                alert('Error: ' + msg);
                // Reset button
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            const detail = (error && error.message) ? ('\n\nDetail: ' + error.message) : '';
            alert('An error occurred while assigning the faculty.' + detail);
            // Reset button
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        });
    });
}

});

// Add this to your existing JavaScript
document.addEventListener('DOMContentLoaded', function() {
    // Fix dropdown positioning on mobile
    const userDropdown = document.querySelector('.user-info.dropdown');
    if (userDropdown) {
        userDropdown.addEventListener('show.bs.dropdown', function() {
            if (window.innerWidth <= 768) {
                const dropdownMenu = this.querySelector('.dropdown-menu');
                const rect = this.getBoundingClientRect();
                const viewportHeight = window.innerHeight;
                
                // Check if dropdown would go off-screen and adjust if needed
                if (rect.bottom + dropdownMenu.offsetHeight > viewportHeight) {
                    dropdownMenu.style.top = 'auto';
                    dropdownMenu.style.bottom = '100%';
                    dropdownMenu.style.marginTop = '0';
                    dropdownMenu.style.marginBottom = '0.5rem';
                }
            }
        });
        
        userDropdown.addEventListener('hide.bs.dropdown', function() {
            // Reset styles when dropdown closes
            const dropdownMenu = this.querySelector('.dropdown-menu');
            dropdownMenu.style.top = '';
            dropdownMenu.style.bottom = '';
            dropdownMenu.style.marginTop = '';
            dropdownMenu.style.marginBottom = '';
        });
    }
});

// Add this to your existing JavaScript
document.addEventListener('DOMContentLoaded', function() {
    // Handle Profile dropdown item click
    document.querySelectorAll('.user-info .dropdown-item').forEach(item => {
        item.addEventListener('click', function(e) {
            if (this.textContent.includes('Profile')) {
                e.preventDefault();
                
                // Close the dropdown
                const dropdown = document.querySelector('.user-info.dropdown');
                if (dropdown) {
                    const bsDropdown = bootstrap.Dropdown.getInstance(dropdown);
                    if (bsDropdown) {
                        bsDropdown.hide();
                    }
                }
                
                // Navigate to profile page
                window.location.href = manageFacultyPageData.profileUrl;
            }
        });
    });
});