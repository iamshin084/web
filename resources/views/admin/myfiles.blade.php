@extends('layouts.admin')

@section('title', 'Files - LEARNOVA++')

@section('app_container_class', 'myfiles-page')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/myfiles.css') }}">
@endpush

@section('content')
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <div class="page-header">
                    <div class="page-title">
                        <h2>{{ $current_folder['program_name'] ?? 'Files' }}{{ !empty($current_folder['folder_name']) ? ' - ' . $current_folder['folder_name'] : '' }}</h2>
                        <p>{{ !empty($current_folder['folder_name']) ? 'Browsing folder contents' : 'Manage uploaded files and documents' }}</p>
                    </div>
                    <div class="page-actions">
                        <a href="{{ route('admin.upload', ['program_id' => (int) ($selected_program_id ?? 0), 'folder_id' => (int) ($selected_folder_id ?? 0), 'return_to' => route('admin.myfiles', ['program_id' => (int) ($selected_program_id ?? 0), 'folder_id' => (int) ($selected_folder_id ?? 0)])]) }}" class="btn btn-primary">
                            <i class="bi bi-plus-lg"></i> Upload New File
                        </a>
                        <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#createFolderModal">
                            <i class="bi bi-folder-plus"></i> Create New Folder
                        </button>
                        <div class="dropdown">
                            <button class="btn btn-outline-primary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-sort-down"></i> Sort
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="{{ route('admin.myfiles', ['sort' => 'date_desc']) }}">Newest First</a></li>
                                <li><a class="dropdown-item" href="{{ route('admin.myfiles', ['sort' => 'date_asc']) }}">Oldest First</a></li>
                                <li><a class="dropdown-item" href="{{ route('admin.myfiles', ['sort' => 'name_asc']) }}">Name (A-Z)</a></li>
                                <li><a class="dropdown-item" href="{{ route('admin.myfiles', ['sort' => 'name_desc']) }}">Name (Z-A)</a></li>
                            </ul>
                        </div>
                        <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Back to Home
                        </a>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header d-flex align-items-center py-3">
                        <h5 class="mb-0 d-flex align-items-center gap-2">
                            <i class="bi bi-folder" aria-hidden="true"></i>
                            <span>Recently Added Folders</span>
                        </h5>
                    </div>
                    <div class="card-body">
                        @if(!empty($folders))
                            <div class="row">
                                @foreach($folders as $folder)
                                    <div class="col-md-4 mb-3">
                                        <a href="{{ route('admin.myfiles', ['folder_id' => (int) $folder['id'], 'program_id' => (int) $folder['program_id']]) }}" class="text-decoration-none">
                                            <div class="folder-item p-3 border rounded">
                                                <div class="d-flex align-items-center">
                                                    <i class="bi bi-folder text-warning fs-3 me-3"></i>
                                                    <div>
                                                        <h6 class="mb-1 text-dark">{{ $folder['folder_name'] }}</h6>
                                                        <p class="text-muted small mb-0">
                                                            Program: {{ $folder['program_name'] }}
                                                            @if(isset($folder['faculty_name']))<br>By: {{ $folder['faculty_name'] }}@endif
                                                            <br>Created: {{ \Carbon\Carbon::parse($folder['created_at'])->format('M j, Y') }}
                                                        </p>
                                                    </div>
                                                </div>
                                            </div>
                                        </a>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="text-center py-3 text-muted">
                                <i class="bi bi-folder-x" style="font-size:2rem;"></i>
                                <p class="mb-0">No folders found yet.</p>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="table-container">
                    <div class="card-header d-flex align-items-center py-3">
                        <h5 class="mb-0 d-flex align-items-center gap-2">
                            <i class="bi bi-files" aria-hidden="true"></i>
                            <span>{{ !empty($current_folder['folder_name']) ? 'Files in ' . $current_folder['folder_name'] : 'Files Management' }}</span>
                        </h5>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                            <tr>
                                <th>File Name</th>
                                <th>Program</th>
                                @if(!$is_faculty)<th>Uploaded By</th>@endif
                                <th>Upload Date</th>
                                <th>Actions</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($files as $row)
                                <tr class="file-row">
                                    <td>{{ $row['file_name'] }}</td>
                                    <td>{{ $row['program_name'] }}</td>
                                    @if(!$is_faculty)<td>{{ $row['faculty_name'] ?? '-' }}</td>@endif
                                    <td>{{ \Carbon\Carbon::parse($row['uploaded_at'])->format('M j, Y') }}</td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="{{ $row['file_path'] }}" class="btn btn-primary btn-sm" target="_blank">
                                                <i class="bi bi-download"></i> Download
                                            </a>
                                            <a href="#" class="btn btn-sm btn-secondary archive-btn"
                                               data-file-id="{{ (int) $row['id'] }}"
                                               data-file-name="{{ $row['file_name'] }}">
                                                <i class="bi bi-archive"></i> Archive
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $is_faculty ? 4 : 5 }}" class="text-center py-4">
                                        <div class="empty-state">
                                            <i class="bi bi-files"></i>
                                            <h5>No Files Found</h5>
                                            <p>Upload your first file to get started.</p>
                                            <a href="{{ route('admin.upload', ['program_id' => (int) ($selected_program_id ?? 0), 'folder_id' => (int) ($selected_folder_id ?? 0), 'return_to' => route('admin.myfiles', ['program_id' => (int) ($selected_program_id ?? 0), 'folder_id' => (int) ($selected_folder_id ?? 0)])]) }}" class="btn btn-primary mt-2">
                                                <i class="bi bi-upload"></i> Upload File
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

    <div class="modal fade" id="createFolderModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('admin.myfiles') }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Create New Folder</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="school_id" class="form-label">School</label>
                            <select class="form-select" id="school_id" name="school_id" required>
                                <option value="">Select School</option>
                                @foreach($schools as $school)
                                    <option value="{{ (int) $school['id'] }}">{{ $school['name'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="program_id" class="form-label">Program</label>
                            <select class="form-select" id="program_id" name="program_id" required>
                                <option value="">Select Program</option>
                                @foreach($programs as $program)
                                    <option value="{{ (int) $program['id'] }}" data-school="{{ (int) $program['school_id'] }}">{{ $program['program_name'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="folder_name" class="form-label">Folder Name</label>
                            <input type="text" class="form-control" id="folder_name" name="folder_name" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="create_folder" value="1" class="btn btn-primary">Create Folder</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="archiveModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Archive</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p id="archiveModalText">Are you sure you want to archive this file?</p>
                    <p class="text-muted small">Archived files will be moved to the archive section and can be restored later.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <a href="#" id="confirmArchive" class="btn btn-primary">Yes, Archive File</a>
                </div>
            </div>
        </div>
    </div>

<script type="application/json" id="myfiles-page-data">{!! json_encode([
    'archiveBaseUrl' => route('admin.page', ['page' => 'archive']),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection

@push('scripts')
<script src="{{ asset('js/myfiles.js') }}"></script>
@endpush