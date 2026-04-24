@php
    $active_nav = 'ai-checker';
@endphp
@extends('layouts.faculty')

@section('title', 'AI Checker')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/ai-checker.css') }}">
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
<div class="container-fluid py-4">
    <h2 class="mb-2"><i class="bi bi-check-circle me-2"></i>AI Content Checker</h2>
    <p class="text-muted mb-4">Analyze student submissions, essays, and assignments for grammar, plagiarism, and clarity</p>

    <div class="row">
        {{-- Input Panel --}}
        <div class="col-lg-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <i class="bi bi-pencil-square me-2"></i> Text to Analyze
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Analysis Type</label>
                        <div class="btn-group w-100" role="group">
                            <button type="button" class="btn btn-outline-primary analysis-type-btn active" data-type="grammar">Grammar</button>
                            <button type="button" class="btn btn-outline-primary analysis-type-btn" data-type="plagiarism">Plagiarism</button>
                            <button type="button" class="btn btn-outline-primary analysis-type-btn" data-type="clarity">Clarity</button>
                            <button type="button" class="btn btn-outline-primary analysis-type-btn" data-type="sentiment">Sentiment</button>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Text Content</label>
                        <textarea id="textToAnalyze" class="form-control" rows="10"
                            placeholder="Paste the text you want to analyze here..."></textarea>
                    </div>
                    <button class="btn btn-primary w-100" id="analyzeBtn">
                        <i class="bi bi-stars"></i> Analyze Text
                    </button>
                </div>
            </div>
        </div>

        {{-- Results Panel --}}
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <i class="bi bi-graph-up me-2"></i> Analysis Results
                </div>
                <div class="card-body" id="resultsContainer">
                    <div class="text-center text-muted py-5">
                        <i class="bi bi-robot display-4"></i>
                        <p class="mt-3">Enter text and click analyze to see AI-powered insights.</p>
                        <small>The AI will check for grammar issues, plagiarism, clarity, and sentiment.</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Recent Analyses --}}
    <div class="card mt-1">
        <div class="card-header">
            <i class="bi bi-clock-history me-2"></i> Recent Analyses
        </div>
        <div class="card-body">
            <div id="recentAnalyses">
                <p class="text-muted text-center">No recent analyses yet. Run an analysis to see results here.</p>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    window.AI_ANALYZE_URL = '{{ route('faculty.ai-analyze') }}';
</script>
<script src="{{ asset('js/ai-checker.js') }}"></script>
@endsection
