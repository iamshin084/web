@extends('layouts.admin')

@section('title', 'Archive - LEARNOVA++')

@section('app_container_class', 'archive-page')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/archive.css') }}">
@endpush

@section('content')
                <div class="page-header">
                    <div class="page-title">
                        <h2><i class="bi bi-archive me-2"></i>{{ $page_title }}</h2>
                        <p>Manage archived and retrieved content.</p>
                    </div>
                </div>

                @if(!empty($archive_message))
                    <div class="alert alert-info alert-dismissible fade show" role="alert">
                        {{ $archive_message }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                <div class="archive-type-nav">
                    <a href="{{ route('admin.archive', ['type' => 'files', 'status' => $status_filter]) }}" class="btn {{ $display_type === 'files' ? 'active' : 'btn-outline-primary' }}"><i class="bi bi-file-text"></i> Files</a>
                    <a href="{{ route('admin.archive', ['type' => 'folders', 'status' => $status_filter]) }}" class="btn {{ $display_type === 'folders' ? 'active' : 'btn-outline-primary' }}"><i class="bi bi-folder"></i> Folders</a>
                    <a href="{{ route('admin.archive', ['type' => 'forms', 'status' => $status_filter]) }}" class="btn {{ $display_type === 'forms' ? 'active' : 'btn-outline-primary' }}"><i class="bi bi-files"></i> Forms</a>
                    <a href="{{ route('admin.archive', ['type' => 'academic_years', 'status' => $status_filter]) }}" class="btn {{ $display_type === 'academic_years' ? 'active' : 'btn-outline-primary' }}"><i class="bi bi-calendar3"></i> Academic Years</a>
                </div>

                <div class="status-filter-buttons">
                    <a href="{{ route('admin.archive', ['type' => $display_type, 'status' => 'archived']) }}" class="btn {{ $status_filter === 'archived' ? 'active' : 'btn-outline-primary' }}"><i class="bi bi-archive"></i> Archived</a>
                    <a href="{{ route('admin.archive', ['type' => $display_type, 'status' => 'retrieved']) }}" class="btn {{ $status_filter === 'retrieved' ? 'active' : 'btn-outline-primary' }}"><i class="bi bi-arrow-counterclockwise"></i> Retrieved</a>
                    <a href="{{ route('admin.archive', ['type' => $display_type, 'status' => 'all']) }}" class="btn {{ $status_filter === 'all' ? 'active' : 'btn-outline-primary' }}"><i class="bi bi-list"></i> All</a>
                </div>

                <div class="table-container">
                    <div class="card-header">
                        <h5 class="mb-0">{{ $page_title }}</h5>
                    </div>
                    <div class="table-responsive">
                        @if($display_type === 'files')
                            <table class="table table-hover">
                                <thead><tr><th>File Name</th><th>Program</th><th>Uploaded By</th><th>Upload Date</th><th>Status</th><th>Actions</th></tr></thead>
                                <tbody>
                                @forelse($files as $row)
                                    <tr>
                                        <td>{{ $row['file_name'] }}</td>
                                        <td>{{ $row['program_name'] }}</td>
                                        <td>{{ $row['owner_name'] }}</td>
                                        <td>{{ \Carbon\Carbon::parse($row['uploaded_at'])->format('M j, Y') }}</td>
                                        <td><span class="status-badge {{ strtolower((string) $row['status']) === 'archived' ? 'badge-warning' : 'badge-success' }}">{{ $row['status'] ?: 'Active' }}</span></td>
                                        <td class="action-buttons">
                                            <a href="{{ asset($row['file_path']) }}" class="btn btn-sm btn-success" target="_blank"><i class="bi bi-download"></i> Download</a>
                                            @if(strtolower((string) $row['status']) === 'archived')
                                                <a href="{{ route('admin.archive', ['type' => 'files', 'id' => $row['id'], 'action' => 'retrieve', 'status' => $status_filter]) }}" class="btn btn-sm btn-primary"><i class="bi bi-arrow-counterclockwise"></i> Retrieve</a>
                                            @else
                                                <a href="{{ route('admin.archive', ['type' => 'files', 'id' => $row['id'], 'action' => 'archive', 'status' => $status_filter]) }}" class="btn btn-sm btn-secondary"><i class="bi bi-archive"></i> Archive</a>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6"><div class="empty-state"><i class="bi bi-file-earmark-x"></i><h5>No files found</h5></div></td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        @elseif($display_type === 'folders')
                            <table class="table table-hover">
                                <thead><tr><th>Folder Name</th><th>Program</th><th>Created By</th><th>Created Date</th><th>Status</th><th>Actions</th></tr></thead>
                                <tbody>
                                @forelse($folders as $row)
                                    @php $isArchived = ((int) ($row['is_archived'] ?? 0) === 1) || strtolower((string) ($row['status'] ?? '')) === 'archived'; @endphp
                                    <tr>
                                        <td>{{ $row['folder_name'] }}</td>
                                        <td>{{ $row['program_name'] }}</td>
                                        <td>{{ $row['owner_name'] }}</td>
                                        <td>{{ \Carbon\Carbon::parse($row['created_at'])->format('M j, Y') }}</td>
                                        <td><span class="status-badge {{ $isArchived ? 'badge-warning' : 'badge-success' }}">{{ $isArchived ? 'Archived' : ($row['status'] ?: 'Active') }}</span></td>
                                        <td class="action-buttons">
                                            @if($isArchived)
                                                <a href="{{ route('admin.archive', ['type' => 'folders', 'folder_id' => $row['id'], 'action' => 'retrieve', 'status' => $status_filter]) }}" class="btn btn-sm btn-primary"><i class="bi bi-arrow-counterclockwise"></i> Retrieve</a>
                                            @else
                                                <a href="{{ route('admin.archive', ['type' => 'folders', 'folder_id' => $row['id'], 'action' => 'archive', 'status' => $status_filter]) }}" class="btn btn-sm btn-secondary"><i class="bi bi-archive"></i> Archive</a>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6"><div class="empty-state"><i class="bi bi-folder-x"></i><h5>No folders found</h5></div></td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        @elseif($display_type === 'forms')
                            <table class="table table-hover">
                                <thead><tr><th>Form Name</th><th>Program</th><th>Uploaded By</th><th>Upload Date</th><th>Status</th><th>Actions</th></tr></thead>
                                <tbody>
                                @forelse($forms as $row)
                                    @php $displayName = $row['form_name'] ?: $row['file_name']; @endphp
                                    <tr>
                                        <td>{{ $displayName }}</td>
                                        <td>{{ $row['program_name'] }}</td>
                                        <td>{{ $row['uploader_name'] }}</td>
                                        <td>{{ \Carbon\Carbon::parse($row['uploaded_at'])->format('M j, Y') }}</td>
                                        <td><span class="status-badge {{ strtolower((string) $row['status']) === 'archived' ? 'badge-warning' : 'badge-success' }}">{{ $row['status'] ?: 'Active' }}</span></td>
                                        <td class="action-buttons">
                                            <a href="{{ asset($row['file_path']) }}" class="btn btn-sm btn-success" target="_blank"><i class="bi bi-download"></i> Download</a>
                                            @if(strtolower((string) $row['status']) === 'archived')
                                                <a href="{{ route('admin.archive', ['type' => 'forms', 'id' => $row['id'], 'action' => 'retrieve', 'status' => $status_filter]) }}" class="btn btn-sm btn-primary"><i class="bi bi-arrow-counterclockwise"></i> Retrieve</a>
                                            @else
                                                <a href="{{ route('admin.archive', ['type' => 'forms', 'id' => $row['id'], 'action' => 'archive', 'status' => $status_filter]) }}" class="btn btn-sm btn-secondary"><i class="bi bi-archive"></i> Archive</a>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6"><div class="empty-state"><i class="bi bi-file-earmark-x"></i><h5>No forms found</h5></div></td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        @else
                            <table class="table table-hover">
                                <thead><tr><th>Academic Year</th><th>Semester</th><th>School</th><th>Created Date</th><th>Status</th><th>Actions</th></tr></thead>
                                <tbody>
                                @forelse($academic_years as $row)
                                    <tr>
                                        <td>{{ $row['academic_year'] }}</td>
                                        <td>{{ $row['semester'] ?? '1st Semester' }}</td>
                                        <td>{{ $row['school_name'] }}</td>
                                        <td>{{ \Carbon\Carbon::parse($row['created_at'])->format('M j, Y') }}</td>
                                        <td><span class="status-badge {{ strtolower((string) $row['status']) === 'archived' ? 'badge-warning' : 'badge-success' }}">{{ $row['status'] ?: 'Active' }}</span></td>
                                        <td class="action-buttons">
                                            @if(strtolower((string) $row['status']) === 'archived')
                                                <a href="{{ route('admin.archive', ['type' => 'academic_years', 'ay_id' => $row['id'], 'action' => 'retrieve_ay', 'status' => $status_filter]) }}" class="btn btn-sm btn-primary"><i class="bi bi-arrow-counterclockwise"></i> Retrieve</a>
                                            @else
                                                <a href="{{ route('admin.archive', ['type' => 'academic_years', 'ay_id' => $row['id'], 'action' => 'archive_ay', 'status' => $status_filter]) }}" class="btn btn-sm btn-secondary"><i class="bi bi-archive"></i> Archive</a>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6"><div class="empty-state"><i class="bi bi-calendar-x"></i><h5>No academic years found</h5></div></td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        @endif
                    </div>
                </div>
@endsection

@push('scripts')
<script src="{{ asset('js/archive.js') }}"></script>
@endpush