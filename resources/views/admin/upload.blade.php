@extends('layouts.admin')

@section('title', 'Upload Files - LEARNOVA++')

@section('app_container_class', 'upload-page')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/upload.css') }}">
@endpush

@section('content')
                <div class="page-header">
                    <div class="page-title">
                        <h2>Upload Files</h2>
                        <p>Upload files by department and program.</p>
                    </div>
                    <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary back-btn">
                        <i class="bi bi-arrow-left"></i> Back to Home
                    </a>
                </div>

                @if(!empty($upload_message))
                    <div class="alert alert-info alert-dismissible fade show" role="alert">
                        {{ $upload_message }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if(request()->filled('folder_id'))
                    <div class="alert alert-secondary">
                        Upload mode: files will be saved to selected folder ID <strong>{{ (int) request('folder_id') }}</strong>.
                    </div>
                @endif

                <div class="upload-form-container">
                    <div class="upload-form-card">
                        <form action="{{ route('admin.upload') }}" method="post" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="folder_id" value="{{ (int) request('folder_id', 0) }}">
                            <input type="hidden" name="return_to" value="{{ request('return_to', '') }}">
                            @if($session_account_type === 3 && $dean_school_id > 0)
                                @php $deanDept = $departments[0] ?? null; @endphp
                                <input type="hidden" name="department_id" value="{{ (int) ($deanDept['id'] ?? 0) }}">
                                <div class="mb-3">
                                    <label class="form-label">Department</label>
                                    <input type="text" class="form-control" value="{{ $deanDept['name'] ?? 'N/A' }}" readonly>
                                    <div class="form-text">Department is set to your assigned school.</div>
                                </div>
                                <div class="mb-3">
                                    <label for="program_id" class="form-label">Select Program</label>
                                    <select class="form-select" id="program_id" name="program_id" required>
                                        <option value="">Select Program</option>
                                        @foreach($programs as $program)
                                            <option value="{{ (int) $program['id'] }}">{{ $program['program_name'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @else
                                <div class="mb-3">
                                    <label for="department_id" class="form-label">Select Department</label>
                                    <select class="form-select" id="department_id" name="department_id" required>
                                        <option value="">Select Department</option>
                                        @foreach($departments as $department)
                                            <option value="{{ (int) $department['id'] }}">{{ $department['name'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="program_id" class="form-label">Select Program</label>
                                    <select class="form-select" id="program_id" name="program_id" required disabled>
                                        <option value="">Select Department First</option>
                                    </select>
                                </div>
                            @endif

                            <div class="mb-3">
                                <label for="document_type" class="form-label">Document Type</label>
                                <input type="text" class="form-control" id="document_type" name="document_type" placeholder="General" maxlength="100">
                            </div>

                            <div class="mb-3">
                                <label for="file" class="form-label">Select File</label>
                                <input type="file" class="form-control" id="file" name="file" required>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-cloud-upload me-1"></i> Upload File
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
@endsection

@push('scripts')
<script id="upload-programs-data" type="application/json">{!! json_encode($programs, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
<script src="{{ asset('js/upload.js') }}"></script>
@endpush