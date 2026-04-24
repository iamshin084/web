@extends('layouts.admin')

@section('title', 'SHS Academic Structure | LEARNOVA++')

@push('styles')
<style>
    .structure-container {
        max-width: 1400px;
        margin: 0 auto;
    }
    
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 1.5rem;
        margin-bottom: 2rem;
    }
    
    .stat-card {
        background: white;
        border-radius: 1rem;
        padding: 1.25rem;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        border: 1px solid #e9ecef;
    }
    
    .stat-value {
        font-size: 1.75rem;
        font-weight: 800;
        color: #2d6a4f;
    }
    
    .program-card, .section-card-item {
        background: white;
        border-radius: 0.75rem;
        padding: 1rem;
        border: 1px solid #e9ecef;
        margin-bottom: 1rem;
    }
    
    .program-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 0.75rem;
        padding-bottom: 0.5rem;
        border-bottom: 1px solid #e9ecef;
    }
    
    .program-name {
        font-weight: 700;
        color: #2d6a4f;
        font-size: 1.1rem;
    }
    
    .badge-track {
        padding: 0.25rem 0.75rem;
        border-radius: 2rem;
        font-size: 0.7rem;
        font-weight: 600;
    }
    
    .badge-academic {
        background: rgba(45, 106, 79, 0.1);
        color: #2d6a4f;
    }
    
    .badge-techpro {
        background: rgba(255, 193, 7, 0.1);
        color: #856404;
    }
    
    .sections-list {
        margin-top: 0.5rem;
    }
    
    .section-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.75rem;
        border-bottom: 1px solid #f0f0f0;
    }
    
    .section-row:last-child {
        border-bottom: none;
    }
    
    .section-info {
        flex: 1;
    }
    
    .section-name {
        font-weight: 600;
        margin-bottom: 0.25rem;
        font-size: 0.9rem;
    }
    
    .section-meta {
        font-size: 0.7rem;
        color: #6c757d;
    }
    
    .btn-sm {
        padding: 0.25rem 0.5rem;
        font-size: 0.7rem;
    }
    
    .form-card {
        background: white;
        border-radius: 1rem;
        padding: 1.25rem;
        border: 1px solid #e9ecef;
        margin-bottom: 1.5rem;
    }
    
    .form-title {
        font-weight: 700;
        color: #2d6a4f;
        margin-bottom: 1rem;
        padding-bottom: 0.5rem;
        border-bottom: 2px solid #e9ecef;
    }
    
    .filter-bar {
        background: #f8f9fa;
        padding: 1rem;
        border-radius: 0.75rem;
        margin-bottom: 1rem;
        display: flex;
        gap: 1rem;
        flex-wrap: wrap;
        align-items: flex-end;
    }
    
    .filter-group {
        flex: 1;
        min-width: 150px;
    }
    
    .filter-group label {
        font-size: 0.7rem;
        font-weight: 600;
        text-transform: uppercase;
        color: #6c757d;
        margin-bottom: 0.25rem;
        display: block;
    }
    
    .filter-group select, .filter-group input {
        width: 100%;
        padding: 0.5rem;
        border: 1px solid #dee2e6;
        border-radius: 0.5rem;
        font-size: 0.875rem;
    }
    
    .btn-reset {
        padding: 0.5rem 1rem;
        background: #6c757d;
        color: white;
        border: none;
        border-radius: 0.5rem;
        cursor: pointer;
        font-size: 0.875rem;
    }
    
    .btn-reset:hover {
        background: #5a6268;
    }
    
    .pagination-wrapper {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 1rem;
        padding-top: 1rem;
        border-top: 1px solid #e9ecef;
    }
    
    .pagination-info {
        font-size: 0.8rem;
        color: #6c757d;
    }
    
    .pagination-buttons {
        display: flex;
        gap: 0.5rem;
    }
    
    .page-btn {
        padding: 0.375rem 0.75rem;
        border: 1px solid #dee2e6;
        background: white;
        border-radius: 0.375rem;
        cursor: pointer;
        transition: all 0.2s;
    }
    
    .page-btn:hover:not(:disabled) {
        background: #2d6a4f;
        color: white;
        border-color: #2d6a4f;
    }
    
    .page-btn:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }
    
    .page-btn.active {
        background: #2d6a4f;
        color: white;
        border-color: #2d6a4f;
    }
    
    .empty-state {
        text-align: center;
        padding: 2rem;
        color: #6c757d;
    }
    
    @media (max-width: 768px) {
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }
        
        .filter-bar {
            flex-direction: column;
        }
        
        .filter-group {
            width: 100%;
        }
    }
</style>
@endpush

@section('content')
<div class="structure-container">
    <div class="page-header mb-4">
        <h2 class="h4 mb-1">SHS Academic Structure</h2>
        <p class="text-muted mb-0">Manage programs and sections for Senior High School</p>
    </div>

    @if(!empty($success))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle-fill me-2"></i>{{ $success }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(!empty($error))
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $error }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-value">{{ $total_programs ?? 0 }}</div>
            <div class="text-muted small">Total Programs</div>
        </div>
        <div class="stat-card">
            <div class="stat-value">{{ $total_sections ?? 0 }}</div>
            <div class="text-muted small">Total Sections</div>
        </div>
        <div class="stat-card">
            <div class="stat-value">{{ $academic_sections ?? 0 }}</div>
            <div class="text-muted small">Academic Sections</div>
        </div>
        <div class="stat-card">
            <div class="stat-value">{{ $techpro_sections ?? 0 }}</div>
            <div class="text-muted small">TechPro Sections</div>
        </div>
    </div>

    <div class="row">
        <!-- Add Program Section -->
        <div class="col-md-5">
            <div class="form-card">
                <div class="form-title"><i class="bi bi-plus-circle me-2"></i>Add Program</div>
                <form method="POST" action="{{ route('admin.manage-academic-structure') }}">
                    @csrf
                    <input type="hidden" name="form_action" value="add_program">
                    <div class="mb-3">
                        <label class="form-label">Program Name</label>
                        <input type="text" name="program_name" class="form-control" required placeholder="e.g., Academic Track, TechPro">
                    </div>
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-plus"></i> Add Program</button>
                </form>
            </div>

            <div class="form-card">
                <div class="form-title"><i class="bi bi-plus-circle me-2"></i>Add Section</div>
                <form method="POST" action="{{ route('admin.manage-academic-structure') }}">
                    @csrf
                    <input type="hidden" name="form_action" value="add_section">
                    <div class="mb-3">
                        <label class="form-label">Program</label>
                        <select name="program_id" class="form-select" required>
                            <option value="">Select Program</option>
                            @foreach($programs ?? [] as $program)
                                <option value="{{ $program['id'] }}">{{ $program['program_name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Section Name</label>
                        <input type="text" name="section_name" class="form-control" required placeholder="e.g., ACAD 11-01">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Grade Level</label>
                        <select name="grade_level" class="form-select" required>
                            <option value="11">Grade 11</option>
                            <option value="12">Grade 12</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Room Number (Optional)</label>
                        <input type="text" name="room_number" class="form-control" placeholder="e.g., Room 101">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Max Students</label>
                        <input type="number" name="max_students" class="form-control" value="45" min="1">
                    </div>
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-plus"></i> Add Section</button>
                </form>
            </div>
        </div>

        <!-- Programs and Sections List with Filters and Pagination -->
        <div class="col-md-7">
            <div class="form-card">
                <div class="form-title"><i class="bi bi-diagram-3 me-2"></i>Programs & Sections</div>
                
                <!-- Filters -->
                <div class="filter-bar">
                    <div class="filter-group">
                        <label>Filter by Program</label>
                        <select id="filterProgram" class="form-select">
                            <option value="">All Programs</option>
                            @foreach($programs ?? [] as $program)
                                <option value="{{ $program['id'] }}">{{ $program['program_name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Filter by Grade Level</label>
                        <select id="filterGrade" class="form-select">
                            <option value="">All Grades</option>
                            <option value="11">Grade 11</option>
                            <option value="12">Grade 12</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Filter by Track</label>
                        <select id="filterTrack" class="form-select">
                            <option value="">All Tracks</option>
                            <option value="Academic">Academic</option>
                            <option value="TechPro">TechPro</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>&nbsp;</label>
                        <button class="btn-reset" onclick="resetFilters()">Reset Filters</button>
                    </div>
                </div>
                
                <!-- Programs Container (filtered) -->
                <div id="programsContainer"></div>
                
                <!-- Pagination -->
                <div class="pagination-wrapper" id="paginationWrapper" style="display: none;">
                    <div class="pagination-info" id="paginationInfo"></div>
                    <div class="pagination-buttons" id="paginationButtons"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Data from PHP
const allPrograms = @json($programs ?? []);
const allSections = @json($sections ?? []);
let currentPage = 1;
const itemsPerPage = 5;
let filteredPrograms = [];

// Group sections by program
function getSectionsByProgram(programId) {
    return allSections.filter(section => section.program_id == programId);
}

// Apply filters
function applyFilters() {
    const programFilter = document.getElementById('filterProgram').value;
    const gradeFilter = document.getElementById('filterGrade').value;
    const trackFilter = document.getElementById('filterTrack').value;
    
    filteredPrograms = allPrograms.filter(program => {
        // Filter by program
        if (programFilter && program.id != programFilter) {
            return false;
        }
        
        // Get sections for this program
        const programSections = getSectionsByProgram(program.id);
        
        // If no sections and no filters, include
        if (programSections.length === 0) {
            return true;
        }
        
        // Check if any section matches the grade/track filters
        let hasMatchingSection = false;
        
        for (const section of programSections) {
            let matches = true;
            
            if (gradeFilter && section.grade_level != gradeFilter) {
                matches = false;
            }
            if (trackFilter && section.track_type != trackFilter) {
                matches = false;
            }
            
            if (matches) {
                hasMatchingSection = true;
                break;
            }
        }
        
        return hasMatchingSection;
    });
    
    currentPage = 1;
    renderPrograms();
}

// Render programs with pagination
function renderPrograms() {
    const container = document.getElementById('programsContainer');
    const totalItems = filteredPrograms.length;
    const totalPages = Math.ceil(totalItems / itemsPerPage);
    const startIndex = (currentPage - 1) * itemsPerPage;
    const endIndex = startIndex + itemsPerPage;
    const pagePrograms = filteredPrograms.slice(startIndex, endIndex);
    
    if (pagePrograms.length === 0) {
        container.innerHTML = '<div class="empty-state"><i class="bi bi-inbox fs-1"></i><p class="mt-2">No programs found matching the filters</p></div>';
        document.getElementById('paginationWrapper').style.display = 'none';
        return;
    }
    
    let html = '';
    for (const program of pagePrograms) {
        const programSections = getSectionsByProgram(program.id);
        const gradeFilter = document.getElementById('filterGrade').value;
        const trackFilter = document.getElementById('filterTrack').value;
        
        // Filter sections
        let filteredSections = programSections;
        if (gradeFilter) {
            filteredSections = filteredSections.filter(s => s.grade_level == gradeFilter);
        }
        if (trackFilter) {
            filteredSections = filteredSections.filter(s => s.track_type == trackFilter);
        }
        
        html += `
            <div class="program-card">
                <div class="program-header">
                    <span class="program-name">${escapeHtml(program.program_name)}</span>
                    <span class="badge-track ${program.program_name.toLowerCase().includes('techpro') ? 'badge-techpro' : 'badge-academic'}">
                        ${program.program_name.toLowerCase().includes('techpro') ? 'TechPro Track' : 'Academic Track'}
                    </span>
                </div>
                <div class="sections-list">
        `;
        
        if (filteredSections.length > 0) {
            for (const section of filteredSections) {
                html += `
                    <div class="section-row">
                        <div class="section-info">
                            <div class="section-name">${escapeHtml(section.section_name)}</div>
                            <div class="section-meta">
                                Grade ${section.grade_level || 'N/A'} | 
                                Room: ${escapeHtml(section.room_number) || 'Not assigned'} | 
                                Students: ${section.current_students || 0}/${section.max_students || 45}
                            </div>
                        </div>
                        <div>
                            <form method="POST" action="{{ route('admin.manage-academic-structure') }}" class="d-inline" onsubmit="return confirm('Delete this section?');">
                                @csrf
                                <input type="hidden" name="form_action" value="delete_section">
                                <input type="hidden" name="section_id" value="${section.id}">
                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                `;
            }
        } else {
            html += '<div class="text-muted small py-2 text-center">No sections added yet</div>';
        }
        
        html += `
                </div>
            </div>
        `;
    }
    
    container.innerHTML = html;
    
    // Render pagination
    if (totalPages > 1) {
        document.getElementById('paginationWrapper').style.display = 'flex';
        document.getElementById('paginationInfo').innerHTML = `Showing ${startIndex + 1} to ${Math.min(endIndex, totalItems)} of ${totalItems} programs`;
        
        let buttonsHtml = '';
        buttonsHtml += `<button class="page-btn" onclick="changePage(${currentPage - 1})" ${currentPage === 1 ? 'disabled' : ''}>← Prev</button>`;
        
        for (let i = 1; i <= totalPages; i++) {
            if (i === 1 || i === totalPages || (i >= currentPage - 1 && i <= currentPage + 1)) {
                buttonsHtml += `<button class="page-btn ${i === currentPage ? 'active' : ''}" onclick="changePage(${i})">${i}</button>`;
            } else if (i === currentPage - 2 || i === currentPage + 2) {
                buttonsHtml += `<span class="page-btn disabled">...</span>`;
            }
        }
        
        buttonsHtml += `<button class="page-btn" onclick="changePage(${currentPage + 1})" ${currentPage === totalPages ? 'disabled' : ''}>Next →</button>`;
        document.getElementById('paginationButtons').innerHTML = buttonsHtml;
    } else {
        document.getElementById('paginationWrapper').style.display = 'none';
    }
}

function changePage(page) {
    if (page < 1) return;
    const totalPages = Math.ceil(filteredPrograms.length / itemsPerPage);
    if (page > totalPages) return;
    currentPage = page;
    renderPrograms();
}

function resetFilters() {
    document.getElementById('filterProgram').value = '';
    document.getElementById('filterGrade').value = '';
    document.getElementById('filterTrack').value = '';
    applyFilters();
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    applyFilters();
    
    document.getElementById('filterProgram').addEventListener('change', applyFilters);
    document.getElementById('filterGrade').addEventListener('change', applyFilters);
    document.getElementById('filterTrack').addEventListener('change', applyFilters);
});
</script>
@endsection