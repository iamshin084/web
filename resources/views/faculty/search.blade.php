@php
    $active_nav         = 'search';
    $show_create_folder = $is_faculty ?? false;
@endphp
@extends('layouts.faculty')

@section('title', 'Search Repository')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/faculty-search.css') }}">
@endsection

@section('header_center')
    <form action="{{ route('faculty.search') }}" method="get" class="search-form">
        <div class="search-input-group">
            <i class="bi bi-search search-icon"></i>
            <input type="text" name="q" placeholder="Search files..." class="search-input"
                   value="{{ $search_term }}">
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Search</button>
    </form>
@endsection

@section('content')
<div class="content-wrapper">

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

    {{-- Page Header --}}
    <div class="page-header">
        <div class="page-title">
            <h2><i class="bi bi-search me-2"></i>Search Repository</h2>
            <p>Find files and documents across all programs</p>
        </div>
    </div>

    {{-- Main Search Form --}}
    <form action="{{ route('faculty.search') }}" method="GET" class="main-search-form">
        <div class="search-input-group">
            <i class="bi bi-search search-icon"></i>
            <input type="text" name="q" class="search-input"
                   placeholder="Enter file name, program, or keyword..."
                   value="{{ $search_term }}">
        </div>
        <div class="d-grid mt-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-search me-1"></i> Search Repository
            </button>
        </div>
    </form>

    {{-- Results --}}
    @if($search_term !== '')
        <div class="results-count">
            {{ $result_count }} result{{ $result_count !== 1 ? 's' : '' }} for
            "<strong>{{ $search_term }}</strong>"
        </div>

        @if($result_count > 0)
            @php
                $icon_map = [
                    'pdf'     => 'bi-file-earmark-pdf',
                    'doc'     => 'bi-file-earmark-word',
                    'xls'     => 'bi-file-earmark-excel',
                    'ppt'     => 'bi-file-earmark-ppt',
                    'img'     => 'bi-file-earmark-image',
                    'zip'     => 'bi-file-earmark-zip',
                    'default' => 'bi-file-earmark',
                ];
            @endphp
            <div class="table-responsive">
                <table class="results-table">
                    <thead>
                        <tr>
                            <th>File Name</th>
                            <th>Program</th>
                            <th>Uploaded By</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($results as $row)
                            @php
                                $ext = strtolower(pathinfo($row['file_path'], PATHINFO_EXTENSION));
                                $ic  = in_array($ext, ['pdf'])            ? 'pdf'
                                     : (in_array($ext, ['doc','docx'])    ? 'doc'
                                     : (in_array($ext, ['xls','xlsx'])    ? 'xls'
                                     : (in_array($ext, ['ppt','pptx'])    ? 'ppt'
                                     : (in_array($ext, ['jpg','jpeg','png','gif']) ? 'img'
                                     : (in_array($ext, ['zip','rar'])     ? 'zip' : 'default')))));
                            @endphp
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="file-icon {{ $ic }}">
                                            <i class="bi {{ $icon_map[$ic] }}"></i>
                                        </div>
                                        <div>
                                            <div class="fw-medium">{{ $row['file_name'] }}</div>
                                            <div class="text-muted" style="font-size:0.75rem;">{{ strtoupper($ext) }} file</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-muted">{{ $row['program_name'] }}</td>
                                <td class="text-muted">{{ $row['uploader_name'] }}</td>
                                <td class="text-muted">{{ \Carbon\Carbon::parse($row['uploaded_at'])->format('M d, Y') }}</td>
                                <td>
                                    <div class="file-actions">
                                        <a href="{{ $row['file_path'] }}" class="btn btn-sm btn-primary" download>
                                            <i class="bi bi-download"></i> Download
                                        </a>
                                        <button type="button" class="btn btn-sm btn-secondary archive-btn"
                                                data-file-id="{{ $row['id'] }}"
                                                data-file-name="{{ $row['file_name'] }}">
                                            <i class="bi bi-archive"></i> Archive
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="empty-state">
                <i class="bi bi-file-earmark-x"></i>
                <h3>No Results Found</h3>
                <p>No files matched "<strong>{{ $search_term }}</strong>". Try different keywords.</p>
            </div>
            <div class="search-suggestions">
                <h4>Search Suggestions:</h4>
                <div class="suggestion-tags">
                    @foreach($suggestions as $s)
                        <a href="{{ route('faculty.search', ['q' => $s]) }}" class="suggestion-tag">{{ ucfirst($s) }}</a>
                    @endforeach
                </div>
            </div>
        @endif
    @else
        <div class="empty-state">
            <i class="bi bi-search"></i>
            <h3>Search the Repository</h3>
            <p>Enter keywords above to find files and documents</p>
        </div>
        <div class="search-suggestions">
            <h4>Popular Searches:</h4>
            <div class="suggestion-tags">
                @foreach($suggestions as $s)
                    <a href="{{ route('faculty.search', ['q' => $s]) }}" class="suggestion-tag">{{ ucfirst($s) }}</a>
                @endforeach
            </div>
        </div>
    @endif

</div>{{-- /.content-wrapper --}}
@endsection

@section('modals')
{{-- Archive Confirm Modal --}}
<div class="modal fade" id="archiveModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-archive me-2"></i>Confirm Archive</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p id="archiveModalText">Are you sure you want to archive this file?</p>
                <p class="text-muted small">Archived files can be restored later from the Archive section.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <a href="#" id="confirmArchive" class="btn btn-primary">
                    <i class="bi bi-archive me-1"></i>Yes, Archive File
                </a>
            </div>
        </div>
    </div>
</div>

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
            <form method="POST" action="{{ route('faculty.search') }}">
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
    <script src="{{ asset('js/faculty-search.js') }}"></script>
@endsection
