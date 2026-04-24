@php
    $active_nav         = 'myfiles';
    $show_create_folder = true;
@endphp
@extends('layouts.faculty')

@section('title', 'My Files')

@section('styles')
<link rel="stylesheet" href="{{ asset('css/my-files.css') }}">
@endsection

@section('content')
            <div class="content-wrapper">

                {{-- Flash messages --}}
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle me-2"></i>{{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                {{-- Page Header --}}
                <div class="page-header">
                    <div class="page-title">
                        <h2><i class="bi bi-file-text me-2"></i>My Files</h2>
                        <p>Manage your uploaded files and documents</p>
                    </div>
                    <div class="page-actions">
                        @if ($is_admin)
                            <a href="{{ url('user-upload.php') }}" class="btn btn-primary">
                                <i class="bi bi-plus-lg"></i> Upload New File
                            </a>
                        @endif
                        <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#createFolderModal">
                            <i class="bi bi-folder-plus"></i> Create Folder
                        </button>
                        <div class="dropdown">
                            <button class="btn btn-outline-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                <i class="bi bi-sort-down"></i> Sort
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item {{ $sort === 'date_desc' ? 'active' : '' }}" href="{{ route('faculty.my-files', array_filter(['sort' => 'date_desc', 'ay_id' => $selected_ay_id])) }}">Newest First</a></li>
                                <li><a class="dropdown-item {{ $sort === 'date_asc'  ? 'active' : '' }}" href="{{ route('faculty.my-files', array_filter(['sort' => 'date_asc',  'ay_id' => $selected_ay_id])) }}">Oldest First</a></li>
                                <li><a class="dropdown-item {{ $sort === 'name_asc'  ? 'active' : '' }}" href="{{ route('faculty.my-files', array_filter(['sort' => 'name_asc',  'ay_id' => $selected_ay_id])) }}">Name (A-Z)</a></li>
                                <li><a class="dropdown-item {{ $sort === 'name_desc' ? 'active' : '' }}" href="{{ route('faculty.my-files', array_filter(['sort' => 'name_desc', 'ay_id' => $selected_ay_id])) }}">Name (Z-A)</a></li>
                            </ul>
                        </div>
                        <a href="{{ route('faculty.user-dashboard') }}" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Back to Home
                        </a>
                    </div>
                </div>

                {{-- Recently Added Folders --}}
                <div class="folders-container mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="bi bi-folder me-2"></i>Recently Added Folders
                                <span class="badge bg-light text-dark ms-2">{{ count($folders) }}</span>
                            </h5>
                        </div>
                        <div class="card-body">
                            @if (!empty($folders))
                                <div class="row">
                                    @foreach ($folders as $folder)
                                        <div class="col-md-4 mb-3">
                                            <a href="{{ url('files/browse.php?program_id=' . $folder['program_id'] . '&folder_id=' . $folder['id']) }}" class="text-decoration-none">
                                                <div class="folder-item p-3 border rounded">
                                                    <div class="d-flex align-items-center">
                                                        <i class="bi bi-folder text-warning fs-3 me-3"></i>
                                                        <div>
                                                            <h6 class="mb-1">{{ $folder['folder_name'] }}</h6>
                                                            <p class="text-muted small mb-0">
                                                                {{ $folder['program_name'] }}
                                                                @if ($is_admin && isset($folder['creator_name']))
                                                                    <br>By: {{ $folder['creator_name'] }}
                                                                @endif
                                                                <br>Created: {{ date('M j, Y', strtotime($folder['created_at'])) }}
                                                            </p>
                                                        </div>
                                                    </div>
                                                </div>
                                            </a>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="text-center py-3">
                                    <i class="bi bi-folder-x text-muted" style="font-size:2rem;"></i>
                                    <p class="text-muted mb-1 mt-2">No folders found yet.</p>
                                    <a href="#" data-bs-toggle="modal" data-bs-target="#createFolderModal" class="fw-medium text-decoration-none" style="color:#3F7D58;">
                                        Create your first folder
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Files Table --}}
                <div class="table-container">
                    {{-- Desktop --}}
                    <div class="table-responsive d-none d-md-block">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>File Name</th>
                                    <th>Program</th>
                                    <th>Folder</th>
                                    <th>Upload Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($files as $file)
                                    <tr>
                                        <td>{{ $file['file_name'] }}</td>
                                        <td>{{ $file['program_name'] }}</td>
                                        <td>
                                            @if (!empty($file['folder_name']))
                                                <span class="badge bg-secondary">{{ $file['folder_name'] }}</span>
                                            @else
                                                <span class="text-muted">Root</span>
                                            @endif
                                        </td>
                                        <td>{{ date('M j, Y', strtotime($file['uploaded_at'])) }}</td>
                                        <td>
                                            <div class="d-flex gap-2 flex-nowrap">
                                                <a href="{{ $file['file_path'] }}" class="btn btn-sm btn-success" target="_blank">
                                                    <i class="bi bi-download"></i> Download
                                                </a>
                                                <button class="btn btn-sm btn-secondary archive-btn"
                                                        data-file-id="{{ $file['id'] }}"
                                                        data-file-name="{{ $file['file_name'] }}">
                                                    <i class="bi bi-archive"></i> Archive
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-4">
                                            No files found.
                                            @if ($is_admin)
                                                <a href="{{ url('user-upload.php') }}" style="color:#3F7D58;">Upload your first file</a>.
                                            @endif
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- Mobile Cards --}}
                    <div class="d-md-none p-3">
                        @forelse ($files as $file)
                            <div class="file-card card">
                                <div class="card-body">
                                    <h6 class="fw-semibold mb-2">{{ $file['file_name'] }}</h6>
                                    <div class="d-flex flex-wrap gap-2 mb-2">
                                        <span class="badge bg-primary">{{ $file['program_name'] }}</span>
                                        @if (!empty($file['folder_name']))
                                            <span class="badge bg-secondary"><i class="bi bi-folder me-1"></i>{{ $file['folder_name'] }}</span>
                                        @endif
                                    </div>
                                    <div class="text-muted small mb-3">
                                        <i class="bi bi-calendar me-1"></i>{{ date('M j, Y', strtotime($file['uploaded_at'])) }}
                                    </div>
                                    <div class="d-flex gap-2">
                                        <a href="{{ $file['file_path'] }}" class="btn btn-sm btn-success flex-fill" target="_blank">
                                            <i class="bi bi-download me-1"></i>Download
                                        </a>
                                        <button class="btn btn-sm btn-secondary archive-btn flex-fill"
                                                data-file-id="{{ $file['id'] }}"
                                                data-file-name="{{ $file['file_name'] }}">
                                            <i class="bi bi-archive me-1"></i>Archive
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-4">
                                <i class="bi bi-file-text display-4 text-muted mb-3"></i>
                                <p class="text-muted">No files found.</p>
                                @if ($is_admin)
                                    <a href="{{ url('user-upload.php') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Upload First File</a>
                                @endif
                            </div>
                        @endforelse
                    </div>
                </div>

            </div>{{-- /.content-wrapper --}}

@endsection

@section('modals')

    {{-- ===== MODALS ===== --}}

    {{-- Create Folder --}}
    <div class="modal fade" id="createFolderModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-folder-plus me-2"></i>Create New Folder</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="{{ route('faculty.my-files') }}">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Select Program</label>
                            <select class="form-select" name="program_id" required>
                                <option value="">Choose a program...</option>
                                @foreach ($programs_list as $prog)
                                    <option value="{{ $prog['id'] }}">{{ $prog['program_name'] }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Select the program where you want to create the folder</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Folder Name</label>
                            <input type="text" class="form-control" name="folder_name" required maxlength="100" placeholder="Enter folder name...">
                            <div class="form-text">Maximum 100 characters. E.g., "Assignments", "Lectures"</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="create_folder" value="1" class="btn btn-success">
                            <i class="bi bi-folder-plus me-1"></i>Create Folder
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Archive Confirm --}}
    <div class="modal fade" id="archiveModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title"><i class="bi bi-archive me-2"></i>Archive File</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <p>Are you sure you want to archive <strong id="fileName"></strong>?</p>
                    <p class="text-muted small">Archived files will be moved to the archive section and will no longer be visible in the main repository.</p>
                    <form id="archiveForm" method="POST" action="{{ url('archive-file.php') }}">
                        @csrf
                        <input type="hidden" name="file_id" id="fileId">
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" onclick="document.getElementById('archiveForm').submit()"><i class="bi bi-archive me-1"></i>Archive File</button>
                </div>
            </div>
        </div>
    </div>

@endsection

@section('scripts')
<script src="{{ asset('js/my-files.js') }}"></script>
@endsection
