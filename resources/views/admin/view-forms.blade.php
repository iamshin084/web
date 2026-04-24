@extends('layouts.admin')

@section('title', 'View Forms - LEARNOVA++')

@section('app_container_class', 'view-forms-page')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/view-forms.css') }}">
@endpush

@section('content')
                <div class="page-header">
                    <div class="page-title">
                        <h2><i class="bi bi-files me-2"></i>View Forms</h2>
                        <p>View and manage uploaded administrative and academic forms.</p>
                    </div>
                </div>

                @if(!empty($view_forms_message))
                    <div class="alert alert-info alert-dismissible fade show" role="alert">
                        {{ $view_forms_message }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                <div class="sort-row">
                    <label for="sortForms">Sort by:</label>
                    <select class="form-select" id="sortForms">
                        <option value="newest">Newest First</option>
                        <option value="oldest">Oldest First</option>
                        <option value="name">Form Name</option>
                    </select>
                </div>

                @if(count($forms) > 0)
                    <div class="forms-grid" id="formsGrid">
                        @foreach($forms as $form)
                            @php $displayName = $form['form_name'] ?: $form['file_name']; @endphp
                            <div class="form-card" data-name="{{ strtolower($displayName) }}" data-date="{{ $form['uploaded_at'] }}">
                                <div>
                                    <div class="form-icon-title">
                                        <div class="form-icon"><i class="bi bi-file-earmark-pdf"></i></div>
                                        <h4>{{ $displayName }}</h4>
                                    </div>
                                    <div class="form-meta">Uploaded on {{ \Carbon\Carbon::parse($form['uploaded_at'])->format('M j, Y') }}</div>
                                    <div>
                                        @if(!empty($form['school_name']))<div class="form-detail-item"><i class="bi bi-buildings"></i><span>{{ $form['school_name'] }}</span></div>@endif
                                        @if(!empty($form['program_name']))<div class="form-detail-item"><i class="bi bi-mortarboard"></i><span>{{ $form['program_name'] }}</span></div>@endif
                                        @if(!empty($form['academic_year']))<div class="form-detail-item"><i class="bi bi-calendar"></i><span>{{ $form['academic_year'] }}</span></div>@endif
                                        @if(!empty($form['semester']))<div class="form-detail-item"><i class="bi bi-calendar-week"></i><span>{{ $form['semester'] }}</span></div>@endif
                                        @if(!empty($form['uploader_name']))<div class="form-detail-item"><i class="bi bi-person"></i><span>By {{ $form['uploader_name'] }}</span></div>@endif
                                    </div>
                                </div>
                                <div class="form-actions">
                                    <a href="{{ asset($form['file_path']) }}" class="btn btn-primary btn-sm" download><i class="bi bi-download"></i> Download</a>
                                    <button type="button" class="btn btn-outline-secondary btn-sm archive-trigger" data-file-id="{{ (int) $form['id'] }}"><i class="bi bi-archive"></i> Archive</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="forms-grid">
                        <div class="empty-state">
                            <i class="bi bi-file-earmark-x"></i>
                            <h4>No Forms Available</h4>
                            <p>There are currently no forms uploaded to the system.</p>
                        </div>
                    </div>
                @endif

                @if(!empty($archived_forms))
                    <div class="archived-section">
                        <h5><i class="bi bi-archive me-2"></i>Archived Forms</h5>
                        <div class="forms-grid">
                            @foreach($archived_forms as $form)
                                @php $displayName = $form['form_name'] ?: $form['file_name']; @endphp
                                <div class="form-card archived-form-card">
                                    <div>
                                        <div class="form-icon-title">
                                            <div class="form-icon"><i class="bi bi-file-earmark-pdf"></i></div>
                                            <h4>{{ $displayName }}</h4>
                                        </div>
                                        <div class="form-meta">Archived | Uploaded {{ \Carbon\Carbon::parse($form['uploaded_at'])->format('M j, Y') }}</div>
                                        @if(!empty($form['program_name']))<div class="form-detail-item"><i class="bi bi-mortarboard"></i><span>{{ $form['program_name'] }}</span></div>@endif
                                    </div>
                                    <div class="form-actions">
                                        <form method="POST" action="{{ route('admin.view-forms') }}">
                                            @csrf
                                            <input type="hidden" name="file_id" value="{{ (int) $form['id'] }}">
                                            <input type="hidden" name="action" value="retrieve">
                                            <button type="submit" class="btn btn-outline-primary btn-sm"><i class="bi bi-arrow-counterclockwise"></i> Restore</button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

<div class="modal fade" id="archiveModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-archive me-2"></i>Confirm Archive</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to archive this form?</p>
                <p class="text-muted small">Archived forms can be restored later.</p>
                <form method="POST" id="archiveForm" action="{{ route('admin.view-forms') }}">
                    @csrf
                    <input type="hidden" name="file_id" id="archiveFileId">
                    <input type="hidden" name="action" value="archive">
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="confirmArchiveBtn">Archive Form</button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script src="{{ asset('js/view-forms.js') }}"></script>
@endpush