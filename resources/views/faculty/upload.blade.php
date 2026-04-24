@php
    $active_nav         = 'upload';
    $show_create_folder = $is_faculty ?? false;
@endphp
@extends('layouts.faculty')

@section('title', 'Upload File')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/faculty-upload.css') }}">
@endsection

@section('header_center')
    <form action="{{ route('faculty.search') }}" method="get" class="search-form">
        <div class="search-input-group">
            <i class="bi bi-search search-icon"></i>
            <input type="text" name="q" placeholder="Search files..." class="search-input">
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Search</button>
    </form>
@endsection

@section('content')
<div class="content-wrapper">

    {{-- Page Header --}}
    <div class="page-header">
        <div class="page-title">
            <h2><i class="bi bi-cloud-upload me-2"></i>Upload File</h2>
            <p>Upload academic files to the repository</p>
        </div>
    </div>

    {{-- Flash Messages --}}
    @if(session('success_message'))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success_message') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error_message'))
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error_message') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($is_faculty)
    {{-- Faculty: Program Folders --}}
    <div class="dashboard-section">
        <div class="section-header">
            <h3><i class="bi bi-folder-fill me-2"></i>Program Folders</h3>
            <p>Browse files by program in {{ $school_name ?: 'your school' }}</p>
        </div>
        <div class="row g-3">
            @forelse($faculty_program_folders as $program)
                <div class="col-md-6 col-lg-4">
                    <div class="folder-card"
                         onclick="window.location.href='{{ url('files/browse.php?program_id=' . $program['id']) }}'">
                        <div class="folder-icon"><i class="bi bi-folder-fill"></i></div>
                        <div class="folder-info">
                            <h5>{{ $program['program_name'] }}</h5>
                            <p class="text-muted">{{ $program['file_count'] }} files</p>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <p class="text-muted">No programs found for your school.</p>
                </div>
            @endforelse
        </div>
    </div>

    {{-- Faculty: Recent Files --}}
    <div class="dashboard-section">
        <div class="section-header">
            <h3><i class="bi bi-file-earmark-text me-2"></i>My Recent Files</h3>
            <p>Your recently uploaded files</p>
        </div>
        <div class="files-grid">
            @php
                $icons = [
                    'pdf'        => 'bi-file-earmark-pdf-fill text-danger',
                    'word'       => 'bi-file-earmark-word-fill text-primary',
                    'excel'      => 'bi-file-earmark-excel-fill text-success',
                    'powerpoint' => 'bi-file-earmark-ppt-fill text-warning',
                    'image'      => 'bi-file-earmark-image-fill text-info',
                    'file'       => 'bi-file-earmark-fill text-secondary',
                ];
            @endphp
            @forelse($recent_files as $file)
                <div class="file-card"
                     onclick="window.location.href='{{ url('files/view.php?id=' . $file['id']) }}'">
                    <div class="file-icon">
                        <i class="bi {{ $icons[$file['file_type']] ?? $icons['file'] }}"></i>
                    </div>
                    <div class="file-info">
                        <h6>{{ $file['file_name'] }}</h6>
                        <p>{{ $file['program_name'] }}</p>
                        <p>{{ \Carbon\Carbon::parse($file['uploaded_at'])->format('M j, Y') }}</p>
                    </div>
                </div>
            @empty
                <p class="text-muted col-span-full">No recent files found.</p>
            @endforelse
        </div>
    </div>

    {{-- Faculty Upload Form --}}
    <div class="upload-card">
        <h4><i class="bi bi-cloud-upload me-2"></i>Upload New File</h4>
        @if($selected_program_id && $valid_program)
            <div class="alert alert-info mb-3">
                <i class="bi bi-info-circle me-2"></i>
                <strong>Uploading to:</strong> {{ $valid_program['program_name'] }}
                <a href="{{ route('faculty.upload') }}" class="btn btn-sm btn-outline-secondary ms-2">
                    <i class="bi bi-x-circle me-1"></i>Change Program
                </a>
            </div>
        @endif
        <form action="{{ route('faculty.upload') }}" method="post" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="department_id" value="{{ $faculty_school_id }}">
            <div class="mb-3">
                <label class="form-label">Select Program</label>
                @if($faculty_program)
                    <input type="hidden" name="program_id" value="{{ $faculty_program['id'] }}">
                    <input type="text" class="form-control" value="{{ $faculty_program['program_name'] }}" readonly>
                @else
                    <select class="form-select" name="program_id" disabled>
                        <option value="">No assigned program</option>
                    </select>
                @endif
            </div>
            <div class="mb-3">
                <label class="form-label">Select File</label>
                <input type="file" class="form-control" name="file" required>
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-cloud-upload me-1"></i>Upload File
            </button>
        </form>
    </div>

    @else
    {{-- Admin / Dean Upload Form --}}
    <div class="upload-card">
        <h4><i class="bi bi-cloud-upload me-2"></i>Upload New File</h4>
        <form action="{{ route('faculty.upload') }}" method="post" enctype="multipart/form-data">
            @csrf
            @if($account_type === 3 && $dean_school_id)
                <input type="hidden" name="department_id" value="{{ $dean_school_id }}">
                <div class="mb-3">
                    <label class="form-label">Department</label>
                    <input type="text" class="form-control" value="{{ $school_name }}" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label">Select Program</label>
                    <select class="form-select" name="program_id" required>
                        <option value="">Select Program</option>
                        @foreach($all_programs_admin as $p)
                            <option value="{{ $p['id'] }}">{{ $p['program_name'] }}</option>
                        @endforeach
                    </select>
                </div>
            @else
                <div class="mb-3">
                    <label class="form-label">Select Department</label>
                    <select class="form-select" id="department_id" name="department_id" required>
                        <option value="">Select Department</option>
                        @foreach($all_schools_admin as $dept)
                            <option value="{{ $dept['id'] }}">{{ $dept['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Select Program</label>
                    <select class="form-select" id="program_id" name="program_id" required disabled>
                        <option value="">Select Program</option>
                        @foreach($all_programs_admin as $prog)
                            <option value="{{ $prog['id'] }}" data-school="{{ $prog['school_id'] }}">{{ $prog['program_name'] }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="mb-3">
                <label class="form-label">Select File</label>
                <input type="file" class="form-control" name="file" required>
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-cloud-upload me-1"></i>Upload File
            </button>
        </form>
    </div>
    @endif

</div>{{-- /.content-wrapper --}}
@endsection

@section('modals')
{{-- Create Folder Modal (faculty only) --}}
@if($is_faculty)
<div class="modal fade" id="createFolderModal" tabindex="-1" aria-labelledby="createFolderModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="createFolderModalLabel">
                    <i class="bi bi-folder-plus me-2"></i>Create New Folder
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="{{ route('faculty.upload') }}">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="cf_program_id" class="form-label fw-semibold">Select Program</label>
                        <select class="form-select" id="cf_program_id" name="program_id" required>
                            <option value="">Choose a program...</option>
                            @foreach($programs_list as $prog)
                                <option value="{{ $prog['id'] }}">{{ $prog['program_name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="cf_folder_name" class="form-label">Folder Name</label>
                        <input type="text" class="form-control" id="cf_folder_name" name="folder_name"
                               required maxlength="100" placeholder="Enter folder name...">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="create_folder" class="btn btn-success">
                        <i class="bi bi-folder-plus me-1"></i>Create Folder
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@section('scripts')
    <script src="{{ asset('js/faculty-upload.js') }}"></script>
@endsection
