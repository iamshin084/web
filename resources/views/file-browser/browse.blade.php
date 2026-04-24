@php $active_nav = 'myfiles'; $show_create_folder = $can_create_folder_quick ?? false; @endphp
@extends('layouts.faculty')

@section('title')
    {{ $program['program_name'] }}{{ $current_folder ? ' - ' . $current_folder['folder_name'] : '' }} Files
@endsection

@section('styles')
<link rel="stylesheet" href="{{ asset('css/file-browser.css') }}">
@endsection

@section('content')
<div class="content-wrapper">

    {{-- Breadcrumb --}}
    <nav class="breadcrumb-nav">
        <a href="{{ $is_admin || $is_dean ? route('dashboard') : route('dashboard.user') }}" class="breadcrumb-item">
            <i class="bi bi-house-door"></i>
            Dashboard
        </a>
        <span class="breadcrumb-separator">/</span>
        <a href="{{ route('files.browse', ['program_id' => $program_id]) }}" class="breadcrumb-item">
            {{ $program['program_name'] }}
        </a>
        @if ($current_folder)
            <span class="breadcrumb-separator">/</span>
            <span class="breadcrumb-item active">{{ $current_folder['folder_name'] }}</span>
        @endif
    </nav>

    {{-- Flash messages --}}
    @if (!empty($success_message))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-2"></i>{{ $success_message }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if (!empty($error_message))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle me-2"></i>{{ $error_message }}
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
            <h2>
                {{ $program['program_name'] }}
                @if ($current_folder)
                    - {{ $current_folder['folder_name'] }}
                @endif
            </h2>
            <p>{{ $program['school_name'] }}</p>

            {{-- View + Sort controls --}}
            <div class="view-sort-container">
                <div class="view-toggle">
                    <a href="{{ route('files.browse', array_filter(['program_id' => $program_id, 'folder_id' => $folder_id, 'sort' => $sort, 'view' => 'grid', 'search' => $search ?: null, 'uploader' => $uploader_search ?: null])) }}"
                       class="view-toggle-btn {{ $view_mode === 'grid' ? 'active' : '' }}" title="Grid View">
                        <i class="bi bi-grid-3x3-gap"></i>
                    </a>
                    <a href="{{ route('files.browse', array_filter(['program_id' => $program_id, 'folder_id' => $folder_id, 'sort' => $sort, 'view' => 'list', 'search' => $search ?: null, 'uploader' => $uploader_search ?: null])) }}"
                       class="view-toggle-btn {{ $view_mode === 'list' ? 'active' : '' }}" title="List View">
                        <i class="bi bi-list-ul"></i>
                    </a>
                </div>
                <div class="sort-dropdown">
                    <label class="sort-label">Sort by:</label>
                    <select class="form-select form-select-sm" id="sortSelect">
                        <option value="newest" {{ $sort === 'newest' ? 'selected' : '' }}>Newest First</option>
                        <option value="oldest" {{ $sort === 'oldest' ? 'selected' : '' }}>Oldest First</option>
                        <option value="az"     {{ $sort === 'az'     ? 'selected' : '' }}>A-Z</option>
                        <option value="za"     {{ $sort === 'za'     ? 'selected' : '' }}>Z-A</option>
                        <option value="size_desc" {{ $sort === 'size_desc' ? 'selected' : '' }}>Size (Largest)</option>
                        <option value="size_asc"  {{ $sort === 'size_asc'  ? 'selected' : '' }}>Size (Smallest)</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="page-actions">
            <div class="primary-actions">
                @if ($can_modify_program)
                    <button type="button" class="btn btn-primary btn-sm"
                            data-bs-toggle="modal" data-bs-target="#createFolderModal"
                            {{ $folder_id !== null ? 'data-parent="' . $folder_id . '"' : '' }}>
                        <i class="bi bi-folder-plus"></i> New Folder
                    </button>
                    <button type="button" class="btn btn-primary btn-sm"
                            data-bs-toggle="modal" data-bs-target="#uploadFileModal">
                        <i class="bi bi-cloud-upload"></i> Upload File
                    </button>
                @else
                    <button type="button" class="btn btn-primary btn-sm" disabled title="You cannot create folders in other programs">
                        <i class="bi bi-folder-plus"></i> New Folder
                    </button>
                    <button type="button" class="btn btn-primary btn-sm" disabled title="You cannot upload files to other programs">
                        <i class="bi bi-cloud-upload"></i> Upload File
                    </button>
                @endif
            </div>
            <div class="secondary-actions">
                <a href="{{ $is_admin || $is_dean ? route('dashboard') : route('dashboard.user') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left"></i> Back to Home
                </a>
            </div>
        </div>
    </div>

    {{-- Folders Section --}}
    <div class="folders-section">
        <div class="folders-header d-flex align-items-center justify-content-between">
            <h3><i class="bi bi-folder2-open"></i> Folders</h3>

            @if ($is_admin)
                <form method="get" action="{{ route('files.browse') }}" class="d-flex align-items-center">
                    <input type="hidden" name="program_id" value="{{ $program_id }}">
                    @if ($selected_ay_id)
                        <input type="hidden" name="ay_id" value="{{ $selected_ay_id }}">
                    @endif
                    <input type="text" name="uploader" class="form-control form-control-sm me-2"
                           placeholder="Search faculty by name" value="{{ $uploader_search }}">
                    <button type="submit" class="btn btn-outline-primary me-2">Search</button>
                    @if (!empty($uploader_search))
                        <a href="{{ route('files.browse', array_filter(['program_id' => $program_id, 'ay_id' => $selected_ay_id])) }}"
                           class="btn btn-secondary btn-sm">Clear</a>
                    @endif
                </form>
            @endif
        </div>

        <div class="folders-grid">
            @foreach ($folders as $folder)
                <a href="{{ route('files.browse', ['program_id' => $program_id, 'folder_id' => $folder['id']]) }}"
                   class="folder-card {{ $folder['school_class'] }}-folder">
                    <div class="folder-icon">
                        <i class="bi bi-folder-fill"></i>
                    </div>
                    <div class="folder-name">{{ $folder['folder_name'] }}</div>
                    <div class="folder-count">{{ $folder['file_count'] }} files</div>
                    <div class="folder-meta mt-2">
                        <i class="bi bi-person"></i>
                        {{ !empty($folder['uploader_name']) ? $folder['uploader_name'] : 'Unknown' }}<br>
                        <i class="bi bi-clock"></i>
                        {{ !empty($folder['created_at']) ? \Carbon\Carbon::parse($folder['created_at'])->format('M d, Y h:i A') : 'Unknown' }}
                    </div>

                    <div class="mt-2" style="width:100%; display:flex; justify-content:center; gap:0.5rem;">
                        @if ($folder['can_archive'])
                            <button type="button" class="btn btn-outline-secondary btn-sm archive-folder-btn"
                                    data-folder-id="{{ $folder['id'] }}"
                                    data-folder-name="{{ htmlspecialchars($folder['folder_name'], ENT_QUOTES) }}">
                                <i class="bi bi-archive"></i> Archive
                            </button>
                        @else
                            <button type="button" class="btn btn-outline-secondary btn-sm" disabled
                                    title="You cannot archive this folder">
                                <i class="bi bi-archive"></i> Archive
                            </button>
                        @endif
                    </div>
                </a>
            @endforeach

            @if (empty($folders))
                <p class="text-muted small mt-2">No folders yet.</p>
            @endif
        </div>
    </div>

    {{-- Files Section --}}
    <div class="section-header">
        <h3>{{ $current_folder ? 'Files in ' . $current_folder['folder_name'] : 'All Files' }}</h3>
    </div>

    @if (count($files) > 0)
        @if ($view_mode === 'grid')
            <div class="files-grid">
                @foreach ($files as $file)
                    <div class="file-card">
                        <div class="file-icon">
                            <i class="bi {{ $file['file_icon'] }}"></i>
                        </div>
                        <div class="file-details">
                            <h5 title="{{ $file['file_name'] }}">{{ $file['file_name'] }}</h5>
                            <div class="file-meta">
                                <i class="bi bi-person"></i>
                                {{ !empty($file['uploader_name']) ? $file['uploader_name'] : 'Unknown' }}
                                &bull; <i class="bi bi-clock"></i>
                                {{ \Carbon\Carbon::parse($file['uploaded_at'])->format('M d, Y h:i A') }}
                            </div>
                            @if (!empty($file['document_type']))
                                <div class="mt-1">
                                    <span class="badge bg-info text-dark">{{ $file['document_type'] }}</span>
                                </div>
                            @endif
                        </div>
                        <div class="file-actions">
                            <a href="{{ route('files.download', ['id' => $file['id']]) }}"
                               class="btn btn-outline-primary btn-icon" title="Download">
                                <i class="bi bi-download"></i>
                            </a>
                            @if ($file['can_archive'])
                                <button class="btn btn-outline-secondary btn-icon archive-btn"
                                        data-file-id="{{ $file['id'] }}"
                                        data-file-name="{{ $file['file_name'] }}"
                                        title="Archive">
                                    <i class="bi bi-archive"></i>
                                </button>
                            @else
                                <button class="btn btn-outline-secondary btn-icon" disabled
                                        title="You cannot archive files from another program">
                                    <i class="bi bi-archive"></i>
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="files-list">
                @foreach ($files as $file)
                    <div class="file-list-item">
                        <div class="file-list-icon">
                            <i class="bi {{ $file['file_icon'] }}"></i>
                        </div>
                        <div class="file-list-details">
                            <div class="file-list-name" title="{{ $file['file_name'] }}">{{ $file['file_name'] }}</div>
                            <div class="file-list-meta">
                                <span><i class="bi bi-person"></i> {{ $file['uploader_name'] ?? 'Unknown' }}</span>
                                <span><i class="bi bi-clock"></i> {{ \Carbon\Carbon::parse($file['uploaded_at'])->format('M d, Y h:i A') }}</span>
                                @if (!empty($file['document_type']))
                                    <span class="ms-2"><span class="badge bg-info text-dark">{{ $file['document_type'] }}</span></span>
                                @endif
                            </div>
                        </div>
                        <div class="file-list-actions">
                            <a href="{{ route('files.download', ['id' => $file['id']]) }}"
                               class="btn btn-outline-primary btn-sm" title="Download">
                                <i class="bi bi-download"></i>
                            </a>
                            @if ($file['can_archive'])
                                <button class="btn btn-outline-secondary btn-sm archive-btn"
                                        data-file-id="{{ $file['id'] }}"
                                        data-file-name="{{ $file['file_name'] }}"
                                        title="Archive">
                                    <i class="bi bi-archive"></i>
                                </button>
                            @else
                                <button class="btn btn-outline-secondary btn-sm" disabled
                                        title="You cannot archive files from another program">
                                    <i class="bi bi-archive"></i>
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    @else
        <div class="empty-state">
            <i class="bi bi-inbox"></i>
            <h4>No files found</h4>
            <p>
                @if (!empty($search))
                    No files match your search criteria. Try a different search term.
                @else
                    Start by uploading your first file to this {{ $current_folder ? 'folder' : 'program' }}.
                @endif
            </p>
            @if (empty($search) && $can_modify_program)
                <button type="button" class="btn btn-primary"
                        data-bs-toggle="modal" data-bs-target="#uploadFileModal">
                    <i class="bi bi-cloud-upload"></i> Upload File
                </button>
            @endif
        </div>
    @endif

</div>{{-- end .content-wrapper --}}

{{-- ── Create Folder Modal ─────────────────────────────────────────────────── --}}
<div class="modal fade" id="createFolderModal" tabindex="-1" aria-labelledby="createFolderModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="createFolderModalLabel">
                    <i class="bi bi-folder-plus"></i> Create New Folder
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="{{ route('files.folder.create') }}">
                @csrf
                <input type="hidden" name="program_id" value="{{ $program_id }}">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="folder_name" class="form-label">Folder Name</label>
                        <input type="text" class="form-control" id="folder_name" name="folder_name"
                               required placeholder="Enter folder name">
                        <input type="hidden" id="parent_folder_id" name="parent_folder_id" value="">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-folder-plus"></i> Create Folder
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ── Upload File Modal ───────────────────────────────────────────────────── --}}
<div class="modal fade" id="uploadFileModal" tabindex="-1" aria-labelledby="uploadFileModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="uploadFileModalLabel">
                    <i class="bi bi-cloud-upload me-2"></i>Upload File
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="uploadForm" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <input type="hidden" name="ajax_upload" value="1">
                    <input type="hidden" name="program_id" value="{{ $program_id }}">
                    <input type="hidden" name="folder_id" value="{{ $folder_id !== null ? $folder_id : '' }}">

                    <div class="mb-3">
                        <label for="file_input" class="form-label">Choose file</label>
                        <input type="file" class="form-control" id="file_input" name="file" required>
                    </div>
                    <div class="mb-3">
                        <label for="document_type" class="form-label">Document Type (optional)</label>
                        <select name="document_type" id="document_type" class="form-select">
                            <option value="">-- Select --</option>
                            <option>Class Record</option>
                            <option>Syllabus</option>
                            <option>Exam Questions</option>
                            <option>Other</option>
                        </select>
                    </div>
                    <div id="uploadAlert" class="alert d-none" role="alert"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="uploadSubmit">Upload</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ── Archive File Confirmation Modal ────────────────────────────────────── --}}
<div class="modal fade" id="archiveModal" tabindex="-1" aria-labelledby="archiveModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="archiveModalLabel">Confirm Archive</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p id="archiveModalBody">Are you sure you want to archive this file?</p>
                <p class="text-muted small">Archived files will be moved to the archive section and can be restored later.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="confirmArchive">Yes, Archive</button>
            </div>
        </div>
    </div>
</div>

{{-- ── Archive Folder Confirmation Modal ──────────────────────────────────── --}}
<div class="modal fade" id="archiveFolderModal" tabindex="-1" aria-labelledby="archiveFolderModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="archiveFolderModalLabel">
                    <i class="bi bi-archive me-2"></i>Confirm Archive Folder
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p id="archiveFolderBody">Are you sure you want to archive this folder?</p>
                <p class="text-muted small">This will archive all files inside the folder as well. You can restore them later.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="confirmArchiveFolder">Yes, Archive Folder</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
window.FILE_BROWSER_UPLOAD_URL   = '{{ route('files.upload') }}';
window.FILE_BROWSER_ARCHIVE_URL  = '{{ route('files.archive') }}';
window.FILE_BROWSER_DELETE_URL   = '{{ route('files.delete') }}';
window.FILE_BROWSER_DOWNLOAD_URL = '{{ route('files.download') }}';
window.FILE_BROWSER_BROWSE_URL   = '{{ route('files.browse') }}';
window.FILE_BROWSER_FOLDER_URL   = '{{ route('files.folder.create') }}';
window.FILE_BROWSER_PROGRAM_ID   = {{ $program_id }};
window.FILE_BROWSER_FOLDER_ID    = {{ $folder_id ?? 'null' }};
window.FILE_BROWSER_IS_ADMIN     = {{ $is_admin ? 'true' : 'false' }};
window.FILE_BROWSER_IS_DEAN      = {{ $is_dean ? 'true' : 'false' }};
window.FILE_BROWSER_SORT         = '{{ $sort }}';
window.FILE_BROWSER_VIEW_MODE    = '{{ $view_mode }}';
window.FILE_BROWSER_SEARCH       = '{{ addslashes($search) }}';
window.FILE_BROWSER_UPLOADER     = '{{ addslashes($uploader_search) }}';
window.CSRF_TOKEN                = '{{ csrf_token() }}';
</script>
<script src="{{ asset('js/file-browser.js') }}"></script>
@endsection
