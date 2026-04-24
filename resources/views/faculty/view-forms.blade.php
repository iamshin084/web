@php $active_nav = 'view-forms'; @endphp
@extends('layouts.faculty')

@section('title', 'View Forms')

@section('styles')
<link rel="stylesheet" href="{{ asset('css/view-forms.css') }}">
@endsection

@section('content')
<div class="content-wrapper">
    <div class="page-header">
        <div class="page-title">
            <h2><i class="bi bi-files me-2"></i>View Forms</h2>
            <p>View and download administrative and academic forms for your program.</p>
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
                        <a href="{{ asset($form['file_path']) }}" class="btn btn-primary btn-sm" download>
                            <i class="bi bi-download"></i> Download
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="forms-grid">
            <div class="empty-state">
                <i class="bi bi-file-earmark-x"></i>
                <h4>No Forms Available</h4>
                <p>There are currently no forms uploaded for your program.</p>
            </div>
        </div>
    @endif
</div>
@endsection

@section('scripts')
<script src="{{ asset('js/view-forms.js') }}"></script>
@endsection
