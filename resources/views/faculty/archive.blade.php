@php
    $active_nav         = 'archive';
    $show_create_folder = $is_faculty ?? false;
@endphp
@extends('layouts.faculty')

@section('title', 'Archive')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/faculty-archive.css') }}">
@endsection

@section('header_center')
    <form action="{{ route('faculty.search') }}" method="get" class="search-form">
        <div class="search-input-group">
            <i class="bi bi-search search-icon"></i>
            <input type="text" name="q" placeholder="Search files..." class="search-input" value="{{ request('q') }}">
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Search</button>
    </form>
@endsection

@section('content')
<div class="content-wrapper">

    {{-- Page Header --}}
    <div class="page-header">
        <div class="page-title">
            <h2><i class="bi bi-archive me-2"></i>{{ $page_title }}</h2>
            <p>
                @if($display_type === 'academic_years') Manage archived academic years
                @elseif($display_type === 'forms') Manage archived and retrieved forms
                @elseif($display_type === 'folders') Manage archived and retrieved folders
                @else Manage archived and retrieved files
                @endif
            </p>
        </div>
    </div>

    {{-- Flash messages --}}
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

    {{-- Archive type tabs --}}
    <div class="archive-type-nav">
        <a href="{{ route('faculty.archive', ['type' => 'files', 'status' => $status_filter]) }}"
           class="btn {{ $display_type === 'files' ? 'active' : 'btn-outline-primary' }}">
            <i class="bi bi-file-text"></i> Files
        </a>
        <a href="{{ route('faculty.archive', ['type' => 'folders', 'status' => $status_filter]) }}"
           class="btn {{ $display_type === 'folders' ? 'active' : 'btn-outline-primary' }}">
            <i class="bi bi-folder"></i> Folders
        </a>
        @if($is_admin)
            <a href="{{ route('faculty.archive', ['type' => 'forms', 'status' => $status_filter]) }}"
               class="btn {{ $display_type === 'forms' ? 'active' : 'btn-outline-primary' }}">
                <i class="bi bi-files"></i> Forms
            </a>
            <a href="{{ route('faculty.archive', ['type' => 'academic_years', 'status' => $status_filter]) }}"
               class="btn {{ $display_type === 'academic_years' ? 'active' : 'btn-outline-primary' }}">
                <i class="bi bi-calendar3"></i>
                <span class="d-none d-sm-inline">Academic Years</span><span class="d-sm-none">A.Y.</span>
            </a>
        @endif
    </div>

    {{-- Status filter tabs --}}
    @php
        $labels = [
            'files'          => ['archived' => 'Archived Files',    'retrieved' => 'Retrieved Files',    'all' => 'All Files'],
            'folders'        => ['archived' => 'Archived Folders',  'retrieved' => 'Retrieved Folders',  'all' => 'All Folders'],
            'forms'          => ['archived' => 'Archived Forms',    'retrieved' => 'Retrieved Forms',    'all' => 'All Forms'],
            'academic_years' => ['archived' => 'Archived A.Y.',     'retrieved' => 'Retrieved A.Y.',     'all' => 'All A.Y.'],
        ];
        $type_labels = $labels[$display_type] ?? $labels['files'];
        $icons = ['archived' => 'bi-archive', 'retrieved' => 'bi-arrow-counterclockwise', 'all' => 'bi-list'];
    @endphp
    <div class="status-filter-buttons">
        @foreach(['archived', 'retrieved', 'all'] as $sf)
            <a href="{{ route('faculty.archive', ['type' => $display_type, 'status' => $sf]) }}"
               class="btn {{ $status_filter === $sf ? 'active' : 'btn-outline-primary' }}">
                <i class="bi {{ $icons[$sf] }}"></i> {{ $type_labels[$sf] }}
            </a>
        @endforeach
    </div>

    {{-- Table container --}}
    <div class="table-container">
        <div class="card-header">
            <h5 class="mb-0">
                <i class="bi bi-{{ $display_type === 'files' ? 'file-text' : ($display_type === 'forms' ? 'files' : ($display_type === 'folders' ? 'folder' : 'calendar3')) }} me-2"></i>
                {{ $page_title }}
            </h5>
        </div>
        <div class="table-responsive">

            @if($display_type === 'files')
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>File Name</th>
                        <th>Program</th>
                        @if($is_admin)<th>Uploaded By</th>@endif
                        <th>Upload Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($files as $row)
                    <tr>
                        <td>{{ $row['file_name'] }}</td>
                        <td>{{ $row['program_name'] }}</td>
                        @if($is_admin)<td>{{ $row['faculty_name'] ?? '' }}</td>@endif
                        <td>{{ \Carbon\Carbon::parse($row['uploaded_at'])->format('M j, Y') }}</td>
                        <td>
                            @if($row['status'] === 'Archived') <span class="badge-warning">Archived</span>
                            @elseif($row['status'] === 'Retrieved') <span class="badge-success">Retrieved</span>
                            @else <span class="badge-info">Active</span>
                            @endif
                        </td>
                        <td>
                            <div class="action-buttons">
                                <a href="{{ $row['file_path'] }}" class="btn btn-sm btn-success" target="_blank">
                                    <i class="bi bi-download"></i> Download
                                </a>
                                @if($row['status'] === 'Archived')
                                    <a href="{{ route('faculty.archive', ['type' => 'files', 'id' => $row['id'], 'action' => 'retrieve', 'status' => $status_filter]) }}"
                                       class="btn btn-sm btn-primary retrieve-btn">
                                        <i class="bi bi-arrow-counterclockwise"></i> Retrieve
                                    </a>
                                @else
                                    <a href="{{ route('faculty.archive', ['type' => 'files', 'id' => $row['id'], 'action' => 'archive', 'status' => $status_filter]) }}"
                                       class="btn btn-sm btn-secondary">
                                        <i class="bi bi-archive"></i> Archive
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $is_admin ? 6 : 5 }}">
                            <div class="empty-state">
                                <i class="bi bi-file-earmark-x"></i>
                                <h5>No {{ $status_filter }} Files Found</h5>
                                <p>No files match the current filter.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>

            @elseif($display_type === 'folders')
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Folder Name</th>
                        <th>Program</th>
                        @if($is_admin)<th>Created By</th>@endif
                        <th>Created Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($folders as $fr)
                    <tr>
                        <td>{{ $fr['folder_name'] }}</td>
                        <td>{{ $fr['program_name'] }}</td>
                        @if($is_admin)<td>{{ $fr['owner_name'] }}</td>@endif
                        <td>{{ \Carbon\Carbon::parse($fr['created_at'])->format('M j, Y') }}</td>
                        <td>
                            @if($fr['status'] === 'Archived' || $fr['is_archived'] == 1)
                                <span class="badge-warning">Archived</span>
                            @elseif($fr['status'] === 'Retrieved' || $fr['is_archived'] == 0)
                                <span class="badge-success">Retrieved</span>
                            @else
                                <span class="badge-info">Active</span>
                            @endif
                        </td>
                        <td>
                            <div class="action-buttons">
                                @if($fr['status'] === 'Archived' || $fr['is_archived'] == 1)
                                    <a href="{{ route('faculty.archive', ['type' => 'folders', 'folder_id' => $fr['id'], 'action' => 'retrieve', 'status' => $status_filter]) }}"
                                       class="btn btn-sm btn-primary">
                                        <i class="bi bi-arrow-counterclockwise"></i> Retrieve
                                    </a>
                                @else
                                    <a href="{{ route('faculty.archive', ['type' => 'folders', 'folder_id' => $fr['id'], 'action' => 'archive', 'status' => $status_filter]) }}"
                                       class="btn btn-sm btn-secondary">
                                        <i class="bi bi-archive"></i> Archive
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $is_admin ? 6 : 5 }}">
                            <div class="empty-state">
                                <i class="bi bi-folder-x"></i>
                                <h5>No {{ $status_filter }} Folders Found</h5>
                                <p>No folders match the current filter.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>

            @elseif($display_type === 'forms' && $is_admin)
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Form Name</th><th>Program</th><th>Uploaded By</th>
                        <th>Upload Date</th><th>Status</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($forms as $form_row)
                    <tr>
                        <td>{{ $form_row['display_name'] }}</td>
                        <td>{{ $form_row['program_name'] }}</td>
                        <td>{{ $form_row['uploader_name'] ?? 'Unknown' }}</td>
                        <td>{{ \Carbon\Carbon::parse($form_row['uploaded_at'])->format('M j, Y') }}</td>
                        <td>
                            @if($form_row['status'] === 'Archived') <span class="badge-warning">Archived</span>
                            @elseif($form_row['status'] === 'Retrieved') <span class="badge-success">Retrieved</span>
                            @else <span class="badge-info">Active</span>
                            @endif
                        </td>
                        <td>
                            <div class="action-buttons">
                                <a href="{{ $form_row['file_path'] }}" class="btn btn-sm btn-success" target="_blank">
                                    <i class="bi bi-download"></i> Download
                                </a>
                                @if($form_row['status'] === 'Archived')
                                    <a href="{{ route('faculty.archive', ['type' => 'forms', 'id' => $form_row['id'], 'action' => 'retrieve', 'status' => $status_filter]) }}"
                                       class="btn btn-sm btn-primary retrieve-btn">
                                        <i class="bi bi-arrow-counterclockwise"></i> Retrieve
                                    </a>
                                @else
                                    <a href="{{ route('faculty.archive', ['type' => 'forms', 'id' => $form_row['id'], 'action' => 'archive', 'status' => $status_filter]) }}"
                                       class="btn btn-sm btn-secondary">
                                        <i class="bi bi-archive"></i> Archive
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">
                        <div class="empty-state"><i class="bi bi-file-earmark-x"></i>
                            <h5>No {{ $status_filter }} Forms Found</h5><p>No forms match the current filter.</p>
                        </div>
                    </td></tr>
                @endforelse
                </tbody>
            </table>

            @elseif($display_type === 'academic_years' && $is_admin)
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Academic Year</th><th>Semester</th><th>School</th>
                        <th>Created Date</th><th>Status</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($academic_years as $ay_row)
                    <tr>
                        <td><strong>{{ $ay_row['academic_year'] }}</strong></td>
                        <td>{{ $ay_row['semester'] ?? '1st Semester' }}</td>
                        <td>{{ $ay_row['school_name'] }}</td>
                        <td>{{ \Carbon\Carbon::parse($ay_row['created_at'])->format('M j, Y') }}</td>
                        <td>
                            @if($ay_row['status'] === 'Archived') <span class="badge-warning">Archived</span>
                            @elseif($ay_row['status'] === 'Retrieved') <span class="badge-success">Retrieved</span>
                            @else <span class="badge-info">Active</span>
                            @endif
                        </td>
                        <td>
                            <div class="action-buttons">
                                @if($ay_row['status'] === 'Archived')
                                    <a href="{{ route('faculty.archive', ['type' => 'academic_years', 'ay_id' => $ay_row['id'], 'action' => 'retrieve_ay', 'status' => $status_filter]) }}"
                                       class="btn btn-sm btn-primary">
                                        <i class="bi bi-arrow-counterclockwise"></i> Retrieve
                                    </a>
                                @else
                                    <a href="{{ route('faculty.archive', ['type' => 'academic_years', 'ay_id' => $ay_row['id'], 'action' => 'archive_ay', 'status' => $status_filter]) }}"
                                       class="btn btn-sm btn-secondary">
                                        <i class="bi bi-archive"></i> Archive
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5">
                        <div class="empty-state"><i class="bi bi-calendar-x"></i>
                            <h5>No {{ $status_filter }} Academic Years Found</h5>
                            <p>No academic years match the current filter.</p>
                        </div>
                    </td></tr>
                @endforelse
                </tbody>
            </table>
            @endif

        </div>{{-- /.table-responsive --}}
    </div>{{-- /.table-container --}}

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
            <form method="POST" action="{{ route('faculty.archive') }}">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="program_id" class="form-label fw-semibold">Select Program</label>
                        <select class="form-select" id="program_id" name="program_id" required>
                            <option value="">Choose a program...</option>
                            @foreach($programs_list as $prog)
                                <option value="{{ $prog['id'] }}">{{ $prog['program_name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="folder_name" class="form-label">Folder Name</label>
                        <input type="text" class="form-control" id="folder_name" name="folder_name"
                               required maxlength="100" placeholder="Enter folder name...">
                        <div class="form-text">Maximum 100 characters.</div>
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

{{-- Retrieve Confirm Modal --}}
<div class="modal fade" id="retrieveModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-arrow-counterclockwise me-2"></i>Confirm Retrieve</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p id="retrieveModalText">Are you sure you want to retrieve this item?</p>
                <p class="text-muted small">Retrieved items will be moved back to the active section.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <a href="#" id="confirmRetrieve" class="btn btn-primary">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>Yes, Retrieve
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
    <script src="{{ asset('js/faculty-archive.js') }}"></script>
@endsection
