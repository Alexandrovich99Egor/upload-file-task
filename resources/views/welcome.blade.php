@extends('layouts.app')

@section('title', 'Upload files')

@section('content')
    <div class="card upload-card">
        <div class="card-body">
                            <div id="drop-zone" class="drop-zone">
                                <div class="upload-symbol" aria-hidden="true">
                                    <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V4m-5 5 5-5 5 5M4 15v4a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-4"/></svg>
                                </div>
                                <h3>Drag and drop files here</h3>
                                <label class="btn btn-primary choose-button" for="file-input">Choose files</label>
                                <input id="file-input" class="file-input" type="file" multiple accept=".pdf,.docx,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document" aria-label="Choose PDF or DOCX files" aria-describedby="file-hint">
                                <div id="file-hint" class="file-hint">PDF and DOCX · up to 10 MB per file</div>
                            </div>
                            <div id="file-errors" class="alert alert-danger mt-3 mb-0 d-none" role="alert"></div>
                            <div class="selection-heading d-flex justify-content-between align-items-center gap-3">
                                <h3 class="mb-0">Selected files <span id="file-count" class="count-badge">0</span></h3>
                                <button id="clear-files" class="btn btn-link p-0 d-none" type="button">Clear all</button>
                            </div>
                            <div id="empty-selection" class="empty-selection">No files selected.</div>
                            <ul id="file-list" class="list-group list-group-flush" aria-label="Selected documents"></ul>
                            <div class="upload-footer">
                                <p id="selection-summary" class="mb-0" role="status" aria-live="polite">No files selected</p>
                                <button id="upload-button" data-url="{{ route('documents.store') }}" class="btn btn-primary" type="button" disabled>Upload files</button>
                            </div>
                            <div id="upload-notice" class="alert alert-info mt-3 mb-0 d-none" role="status"></div>
        </div>
    </div>
@endsection
