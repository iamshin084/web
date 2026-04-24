@extends('layouts.admin')

@section('title', 'LEARNOVA++ | Create Account')

@push('styles')
<style>
    .create-account-container {
        max-width: 1400px;
        margin: 0 auto;
    }

    /* Role Toggle */
    .role-toggle {
        display: flex;
        gap: 1rem;
        margin-bottom: 2rem;
        background: var(--card-bg, #fff);
        padding: 0.5rem;
        border-radius: 1rem;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }

    .role-btn {
        flex: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.75rem;
        padding: 1rem 1.5rem;
        border: none;
        border-radius: 0.75rem;
        background: transparent;
        font-size: 1rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        color: #6c757d;
    }

    .role-btn i, .role-btn svg {
        font-size: 1.25rem;
    }

    .role-btn.active {
        background: linear-gradient(135deg, #2d6a4f 0%, #40916c 100%);
        color: white;
        box-shadow: 0 4px 12px rgba(45, 106, 79, 0.3);
    }

    .role-btn:not(.active):hover {
        background: #f8f9fa;
        color: #2d6a4f;
    }

    /* Form Panels */
    .form-panel {
        display: none;
        animation: fadeIn 0.4s ease;
    }

    .form-panel.active {
        display: block;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }

    /* Form Card */
    .form-card {
        background: var(--card-bg, #fff);
        border-radius: 1.25rem;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        overflow: hidden;
        margin-bottom: 1.5rem;
    }

    .form-card-header {
        background: linear-gradient(135deg, #f8f9fa 0%, #fff 100%);
        padding: 1.5rem 2rem;
        border-bottom: 2px solid #e9ecef;
    }

    .form-card-header h3 {
        margin: 0;
        font-size: 1.25rem;
        font-weight: 600;
        color: #2d6a4f;
    }

    .form-card-header p {
        margin: 0.25rem 0 0;
        font-size: 0.875rem;
        color: #6c757d;
    }

    .form-card-body {
        padding: 2rem;
    }

    /* Form Grid */
    .form-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 1.5rem;
    }

    .form-group {
        margin-bottom: 0;
    }

    .form-group.full-width {
        grid-column: span 2;
    }

    .form-label {
        display: block;
        font-weight: 600;
        margin-bottom: 0.5rem;
        color: #2d6a4f;
        font-size: 0.875rem;
    }

    .form-label .required {
        color: #dc3545;
        margin-left: 0.25rem;
    }

    .form-control, .form-select {
        width: 100%;
        padding: 0.75rem 1rem;
        border: 2px solid #e9ecef;
        border-radius: 0.75rem;
        font-size: 0.875rem;
        transition: all 0.2s ease;
        background: #fff;
    }

    .form-control:focus, .form-select:focus {
        outline: none;
        border-color: #2d6a4f;
        box-shadow: 0 0 0 3px rgba(45, 106, 79, 0.1);
    }

    /* Subjects Preview */
    .subjects-preview {
        background: #f8f9fa;
        border-radius: 0.75rem;
        padding: 1rem;
        margin-top: 1rem;
    }

    .subjects-preview-title {
        font-size: 0.875rem;
        font-weight: 600;
        color: #2d6a4f;
        margin-bottom: 0.75rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .subjects-list {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
    }

    .subject-badge {
        background: white;
        border: 1px solid #dee2e6;
        padding: 0.375rem 0.75rem;
        border-radius: 2rem;
        font-size: 0.75rem;
        color: #495057;
        transition: all 0.2s;
    }

    .subject-badge:hover {
        background: #2d6a4f;
        color: white;
        border-color: #2d6a4f;
    }

    /* Bulk Import Section */
    .bulk-import-section {
        background: #f8f9fa;
        border-radius: 1rem;
        padding: 1.5rem;
        margin-top: 1.5rem;
        border: 1px dashed #2d6a4f;
    }

    .bulk-import-title {
        font-weight: 700;
        color: #2d6a4f;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .import-drop-zone {
        border: 2px dashed #dee2e6;
        border-radius: 1rem;
        padding: 2rem;
        text-align: center;
        background: white;
        transition: all 0.2s ease;
        cursor: pointer;
    }

    .import-drop-zone:hover {
        border-color: #2d6a4f;
        background: rgba(45, 106, 79, 0.02);
    }

    .import-drop-zone.dragover {
        border-color: #2d6a4f;
        background: rgba(45, 106, 79, 0.05);
    }

    .drop-zone-icon {
        font-size: 2rem;
        color: #2d6a4f;
        margin-bottom: 0.5rem;
    }

    .selected-file-name {
        font-weight: 600;
        color: #2d6a4f;
        margin-top: 0.5rem;
        font-size: 0.875rem;
    }

    .template-link {
        margin-top: 1rem;
        text-align: center;
    }

    .btn-download {
        background: none;
        border: none;
        color: #2d6a4f;
        text-decoration: underline;
        cursor: pointer;
        font-size: 0.875rem;
    }

    /* Action Buttons */
    .form-actions {
        margin-top: 2rem;
        padding-top: 1.5rem;
        border-top: 1px solid #e9ecef;
        display: flex;
        justify-content: flex-end;
        gap: 1rem;
    }

    .btn-create {
        background: linear-gradient(135deg, #2d6a4f 0%, #40916c 100%);
        color: white;
        border: none;
        padding: 0.75rem 2rem;
        border-radius: 0.75rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    .btn-create:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(45, 106, 79, 0.3);
    }

    .btn-secondary {
        background: #6c757d;
        color: white;
        border: none;
        padding: 0.75rem 2rem;
        border-radius: 0.75rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    /* Alert Messages */
    .alert {
        padding: 1rem 1.25rem;
        border-radius: 0.75rem;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .alert-success {
        background: #d4edda;
        border: 1px solid #c3e6cb;
        color: #155724;
    }

    .alert-danger {
        background: #f8d7da;
        border: 1px solid #f5c6cb;
        color: #721c24;
    }

    .alert-warning {
        background: #fff3cd;
        border: 1px solid #ffeeba;
        color: #856404;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .form-grid {
            grid-template-columns: 1fr;
        }
        
        .form-group.full-width {
            grid-column: span 1;
        }
        
        .form-card-body {
            padding: 1.5rem;
        }
        
        .role-btn {
            padding: 0.75rem 1rem;
            font-size: 0.875rem;
        }
    }
</style>
@endpush

@section('content')
<div class="create-account-container">
    <div class="page-header mb-4">
        <h2>Create Account</h2>
        <p class="text-muted">Create student and faculty accounts individually or in bulk</p>
    </div>

    @if (!empty($success_message))
        <div class="alert alert-success">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                <polyline points="22 4 12 14.01 9 11.01"/>
            </svg>
            {!! $success_message !!}
        </div>
    @endif

    @if (!empty($error_message))
        <div class="alert alert-danger">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"/>
                <line x1="12" y1="8" x2="12" y2="12"/>
                <line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
            {!! $error_message !!}
        </div>
    @endif

    <!-- Role Toggle -->
    <div class="role-toggle">
        <button type="button" class="role-btn active" data-role="student">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                <circle cx="12" cy="7" r="4"/>
            </svg>
            Student Account
        </button>
        <button type="button" class="role-btn" data-role="faculty">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="2" y="7" width="20" height="14" rx="2" ry="2"/>
                <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>
            </svg>
            Faculty Account
        </button>
    </div>

    <!-- Student Form Panel -->
    <div class="form-panel active" data-panel="student">
        <!-- Single Add Form -->
        <div class="form-card">
            <div class="form-card-header">
                <h3>Add Single Student</h3>
                <p>Fill in the details to create a new student account</p>
            </div>
            <div class="form-card-body">
                <form method="POST" action="{{ route('admin.create-faculty-account') }}" id="studentForm">
                    @csrf
                    <input type="hidden" name="account_kind" value="student">
                    <input type="hidden" name="action" value="add_student">

                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Student ID <span class="required">*</span></label>
                            <input type="text" name="student_id" class="form-control" required placeholder="e.g., 2024-001">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Email Address <span class="required">*</span></label>
                            <input type="email" name="email" class="form-control" required placeholder="student@example.com">
                            <small class="text-muted" style="font-size: 0.75rem;">Allowed: @gmail.com, @yahoo.com, @outlook.com</small>
                        </div>

                        <div class="form-group">
                            <label class="form-label">First Name <span class="required">*</span></label>
                            <input type="text" name="first_name" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Last Name <span class="required">*</span></label>
                            <input type="text" name="last_name" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Phone Number</label>
                            <input type="tel" name="phone" class="form-control" placeholder="09XXXXXXXXX">
                            <small class="text-muted" style="font-size: 0.75rem;">Optional, must start with 09 (11 digits)</small>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Track/Program <span class="required">*</span></label>
                            <select name="track_type" id="studentTrack" class="form-select" required>
                                <option value="">Select Track</option>
                                <option value="Academic">Academic Track</option>
                                <option value="TechPro">TechPro Track</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Grade Level <span class="required">*</span></label>
                            <select name="grade_level" id="studentGrade" class="form-select" required>
                                <option value="">Select Grade</option>
                                <option value="11">Grade 11</option>
                                <option value="12">Grade 12</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Section</label>
                            <select name="section_id" id="studentSection" class="form-select">
                                <option value="">Auto Assign Section</option>
                                @foreach($section_options as $s)
                                    <option value="{{ $s['id'] }}" 
                                        data-track="{{ $s['track_norm'] }}" 
                                        data-grade="{{ $s['grade_norm'] }}">
                                        {{ $s['section_name'] }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted" style="font-size: 0.75rem;">Leave empty for auto-assignment</small>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Parent/Guardian Name</label>
                            <input type="text" name="parent_name" class="form-control" placeholder="Optional">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Parent/Guardian Phone</label>
                            <input type="tel" name="parent_phone" class="form-control" placeholder="09XXXXXXXXX">
                        </div>

                        <div class="form-group full-width">
                            <div class="subjects-preview">
                                <div class="subjects-preview-title">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
                                        <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                                    </svg>
                                    Subjects Preview
                                </div>
                                <div id="subjectsPreviewList" class="subjects-list">
                                    <span class="text-muted">Select track and grade to see subjects</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn-create">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20 14.66V20a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h5.34"/>
                                <polygon points="18 2 22 6 12 16 8 16 8 12 18 2"/>
                            </svg>
                            Create Student Account
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Bulk Import Form -->
        <div class="bulk-import-section">
            <div class="bulk-import-title">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 16v-4M12 8h.01M12 20a8 8 0 1 0 0-16 8 8 0 0 0 0 16z"/>
                </svg>
                Bulk Import Students
            </div>
            <p class="text-muted small mb-3">Upload a CSV file to import multiple students at once. Download the template for the correct format.</p>
            
            <form method="POST" action="{{ route('admin.create-faculty-account') }}" enctype="multipart/form-data" id="studentBulkForm">
                @csrf
                <input type="hidden" name="account_kind" value="student">
                <input type="hidden" name="action" value="bulk_import_students">
                
                <div class="import-drop-zone" id="studentDropZone">
                    <div class="drop-zone-icon">
                        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                            <polyline points="7 10 12 15 17 10"/>
                            <line x1="12" y1="15" x2="12" y2="3"/>
                        </svg>
                    </div>
                    <p>Drag & drop CSV file here or click to browse</p>
                    <input type="file" name="import_file" id="studentImportFile" accept=".csv" style="display: none;">
                    <div id="studentSelectedFile" class="selected-file-name"></div>
                </div>
                
                <div class="template-link">
                    <button type="button" class="btn-download" onclick="downloadStudentTemplate()">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                            <polyline points="7 10 12 15 17 10"/>
                            <line x1="12" y1="15" x2="12" y2="3"/>
                        </svg>
                        Download Student CSV Template
                    </button>
                </div>
                
                <div class="form-actions mt-3">
                    <button type="submit" class="btn-create" onclick="return validateBulkFile('student')">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12 16v-4M12 8h.01M12 20a8 8 0 1 0 0-16 8 8 0 0 0 0 16z"/>
                        </svg>
                        Import Students
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Faculty Form Panel -->
    <div class="form-panel" data-panel="faculty">
        <!-- Single Add Form -->
        <div class="form-card">
            <div class="form-card-header">
                <h3>Add Single Faculty</h3>
                <p>Fill in the details to create a new faculty account</p>
            </div>
            <div class="form-card-body">
                <form method="POST" action="{{ route('admin.create-faculty-account') }}" id="facultyForm">
                    @csrf
                    <input type="hidden" name="account_kind" value="faculty">

                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Employee ID <span class="required">*</span></label>
                            <input type="text" name="employee_id" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Email Address <span class="required">*</span></label>
                            <input type="email" name="email" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">First Name <span class="required">*</span></label>
                            <input type="text" name="first_name" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Middle Name</label>
                            <input type="text" name="middle_name" class="form-control">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Last Name <span class="required">*</span></label>
                            <input type="text" name="last_name" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Mobile Phone</label>
                            <input type="tel" name="mobile_phone" id="facultyPhone" class="form-control" placeholder="09XXXXXXXXX">
                            <small class="text-muted" style="font-size: 0.75rem;">Must be exactly 11 digits</small>
                        </div>

                        @if(isset($user_role) && $user_role === 'Dean')
                        <div class="form-group">
                            <label class="form-label">Account Type</label>
                            <select name="account_type" class="form-select">
                                <option value="2">Faculty</option>
                            </select>
                            <small class="text-muted">Deans can only create Faculty accounts</small>
                        </div>
                        @else
                        <div class="form-group">
                            <label class="form-label">Account Type</label>
                            <select name="account_type" class="form-select">
                                <option value="2">Faculty</option>
                                <option value="3">Dean</option>
                            </select>
                        </div>
                        @endif
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn-create">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20 14.66V20a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h5.34"/>
                                <polygon points="18 2 22 6 12 16 8 16 8 12 18 2"/>
                            </svg>
                            Create Faculty Account
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Bulk Import Form -->
        <div class="bulk-import-section">
            <div class="bulk-import-title">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 16v-4M12 8h.01M12 20a8 8 0 1 0 0-16 8 8 0 0 0 0 16z"/>
                </svg>
                Bulk Import Faculty
            </div>
            <p class="text-muted small mb-3">Upload a CSV file to import multiple faculty members at once. Download the template for the correct format.</p>
            
            <form method="POST" action="{{ route('admin.create-faculty-account') }}" enctype="multipart/form-data" id="facultyBulkForm">
                @csrf
                <input type="hidden" name="account_kind" value="faculty">
                <input type="hidden" name="action" value="bulk_import_faculty">
                
                <div class="import-drop-zone" id="facultyDropZone">
                    <div class="drop-zone-icon">
                        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                            <polyline points="7 10 12 15 17 10"/>
                            <line x1="12" y1="15" x2="12" y2="3"/>
                        </svg>
                    </div>
                    <p>Drag & drop CSV file here or click to browse</p>
                    <input type="file" name="import_file" id="facultyImportFile" accept=".csv" style="display: none;">
                    <div id="facultySelectedFile" class="selected-file-name"></div>
                </div>
                
                <div class="template-link">
                    <button type="button" class="btn-download" onclick="downloadFacultyTemplate()">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                            <polyline points="7 10 12 15 17 10"/>
                            <line x1="12" y1="15" x2="12" y2="3"/>
                        </svg>
                        Download Faculty CSV Template
                    </button>
                </div>
                
                <div class="form-actions mt-3">
                    <button type="submit" class="btn-create" onclick="return validateBulkFile('faculty')">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12 16v-4M12 8h.01M12 20a8 8 0 1 0 0-16 8 8 0 0 0 0 16z"/>
                        </svg>
                        Import Faculty
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Role switching
const roleBtns = document.querySelectorAll('.role-btn');
const panels = document.querySelectorAll('.form-panel');

roleBtns.forEach(btn => {
    btn.addEventListener('click', function() {
        const role = this.dataset.role;
        
        roleBtns.forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        
        panels.forEach(panel => {
            if (panel.dataset.panel === role) {
                panel.classList.add('active');
            } else {
                panel.classList.remove('active');
            }
        });
    });
});

// Section filtering
const trackSelect = document.getElementById('studentTrack');
const gradeSelect = document.getElementById('studentGrade');
const sectionSelect = document.getElementById('studentSection');

function filterSections() {
    const track = trackSelect?.value;
    const grade = gradeSelect?.value;
    
    if (sectionSelect) {
        Array.from(sectionSelect.options).forEach(opt => {
            if (!opt.value) return;
            const optTrack = opt.dataset.track;
            const optGrade = opt.dataset.grade;
            
            if (optTrack === track && optGrade === grade) {
                opt.hidden = false;
            } else {
                opt.hidden = true;
                if (opt.selected) sectionSelect.value = '';
            }
        });
    }
}

trackSelect?.addEventListener('change', filterSections);
gradeSelect?.addEventListener('change', filterSections);

// Phone validation
const facultyPhone = document.getElementById('facultyPhone');
if (facultyPhone) {
    facultyPhone.addEventListener('input', function() {
        this.value = this.value.replace(/\D/g, '').slice(0, 11);
    });
}

const studentPhone = document.querySelector('input[name="phone"]');
if (studentPhone) {
    studentPhone.addEventListener('input', function() {
        this.value = this.value.replace(/\D/g, '').slice(0, 11);
    });
}

const parentPhone = document.querySelector('input[name="parent_phone"]');
if (parentPhone) {
    parentPhone.addEventListener('input', function() {
        this.value = this.value.replace(/\D/g, '').slice(0, 11);
    });
}

// Subjects preview
const subjectsData = @json($subjects_by_program_grade_track);
const previewContainer = document.getElementById('subjectsPreviewList');

function updateSubjectsPreview() {
    const track = trackSelect?.value;
    const grade = gradeSelect?.value;
    
    if (!track || !grade) {
        if (previewContainer) previewContainer.innerHTML = '<span class="text-muted">Select track and grade to see subjects</span>';
        return;
    }
    
    const key = track + '|' + grade;
    const subjects = subjectsData[key] || [];
    
    if (subjects.length === 0) {
        if (previewContainer) previewContainer.innerHTML = '<span class="text-muted">No subjects found for this track and grade</span>';
        return;
    }
    
    let html = '';
    subjects.forEach(subject => {
        html += `<span class="subject-badge">${escapeHtml(subject.subject_name)}</span>`;
    });
    if (previewContainer) previewContainer.innerHTML = html;
}

trackSelect?.addEventListener('change', updateSubjectsPreview);
gradeSelect?.addEventListener('change', updateSubjectsPreview);

// Bulk import drop zones
function setupDropZone(zoneId, fileInputId, selectedFileId) {
    const zone = document.getElementById(zoneId);
    const fileInput = document.getElementById(fileInputId);
    const selectedFile = document.getElementById(selectedFileId);
    
    if (!zone || !fileInput) return;
    
    zone.addEventListener('click', () => fileInput.click());
    
    zone.addEventListener('dragover', (e) => {
        e.preventDefault();
        zone.classList.add('dragover');
    });
    
    zone.addEventListener('dragleave', () => {
        zone.classList.remove('dragover');
    });
    
    zone.addEventListener('drop', (e) => {
        e.preventDefault();
        zone.classList.remove('dragover');
        const files = e.dataTransfer.files;
        if (files.length > 0) {
            fileInput.files = files;
            updateSelectedFile(fileInput, selectedFile);
        }
    });
    
    fileInput.addEventListener('change', () => {
        updateSelectedFile(fileInput, selectedFile);
    });
}

function updateSelectedFile(fileInput, selectedFile) {
    if (fileInput.files.length > 0) {
        selectedFile.textContent = `Selected: ${fileInput.files[0].name}`;
    } else {
        selectedFile.textContent = '';
    }
}

function validateBulkFile(type) {
    const fileInput = document.getElementById(`${type}ImportFile`);
    if (!fileInput.files || fileInput.files.length === 0) {
        alert('Please select a CSV file to import');
        return false;
    }
    const fileName = fileInput.files[0].name;
    if (!fileName.endsWith('.csv')) {
        alert('Please upload a CSV file');
        return false;
    }
    return true;
}

function downloadStudentTemplate() {
    const template = "Student ID,First Name,Last Name,Email,Phone,Track,Grade,Section,Parent Name,Parent Phone\n" +
                    "IMNHS2024001,John,Doe,john.doe@gmail.com,09123456789,Academic,11,ACAD 11-01,Jane Doe,09123456790\n" +
                    "IMNHS2024002,Jane,Smith,jane.smith@yahoo.com,09234567890,TechPro,11,TECH 11-01,John Smith,09234567891\n" +
                    "IMNHS2024003,Maria,Santos,maria.santos@outlook.com,09345678901,Academic,12,ACAD 12-01,Jose Santos,09345678902";
    
    downloadCSV(template, 'student_import_template.csv');
}

function downloadFacultyTemplate() {
    const template = "Employee ID,First Name,Middle Name,Last Name,Email,Mobile Phone,Account Type\n" +
                    "EMP2024001,John,,Doe,john.doe@school.edu.ph,09123456789,Faculty\n" +
                    "EMP2024002,Jane,Ann,Smith,jane.smith@school.edu.ph,09234567890,Faculty\n" +
                    "EMP2024003,Robert,,Brown,robert.brown@school.edu.ph,09345678901,Dean";
    
    downloadCSV(template, 'faculty_import_template.csv');
}

function downloadCSV(content, filename) {
    const blob = new Blob([content], { type: 'text/csv' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = filename;
    link.click();
    URL.revokeObjectURL(link.href);
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Initialize drop zones
setupDropZone('studentDropZone', 'studentImportFile', 'studentSelectedFile');
setupDropZone('facultyDropZone', 'facultyImportFile', 'facultySelectedFile');

// Initial load if values exist
if (trackSelect?.value && gradeSelect?.value) {
    updateSubjectsPreview();
}
</script>
@endsection