@extends('layouts.app')

@section('title', 'Files')

@section('content')
    <div class="card upload-card">
        <div class="card-body">
            <div class="d-flex align-items-center justify-content-between gap-3 mb-4">
                <h2 class="section-title mb-0">Uploaded files <span class="count-badge">{{ $documents->total() }}</span></h2>
                <a class="btn btn-primary" href="{{ route('upload') }}">Upload files</a>
            </div>
            <div id="delete-error" class="alert alert-danger d-none" role="alert"></div>
            @if ($documents->isEmpty())
                <div class="empty-selection">No uploaded files.</div>
            @else
                <div class="table-responsive">
                    <table class="table documents-table align-middle mb-0">
                        <caption class="visually-hidden">Uploaded documents and expiration dates. All dates are in UTC.</caption>
                        <thead><tr><th scope="col">File</th><th scope="col">Uploaded <span class="date-zone">UTC</span></th><th scope="col">Expires <span class="date-zone">UTC</span></th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
                        <tbody>
                            @foreach ($documents as $document)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <span class="file-type {{ strtolower(pathinfo($document->original_name, PATHINFO_EXTENSION)) === 'docx' ? 'docx' : '' }}" aria-hidden="true">{{ strtoupper(pathinfo($document->original_name, PATHINFO_EXTENSION)) }}</span>
                                            <div class="file-details">
                                                <div class="file-name">{{ $document->original_name }}</div>
                                                <div class="file-meta">{{ $document->size < 1048576 ? number_format($document->size / 1024, 1).' KB' : number_format($document->size / 1048576, 1).' MB' }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><time datetime="{{ $document->created_at->toIso8601String() }}">{{ $document->created_at->copy()->utc()->format('M j, Y') }}<span class="d-block file-meta">{{ $document->created_at->copy()->utc()->format('H:i') }}</span></time></td>
                                    <td>
                                        <time datetime="{{ $document->expires_at->toIso8601String() }}">{{ $document->expires_at->utc()->format('M j, Y') }}<span class="d-block file-meta">{{ $document->expires_at->utc()->format('H:i') }}</span></time>
                                        @if ($document->expires_at->isPast())
                                            <span class="badge text-bg-secondary mt-1">Expired</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-outline-danger btn-sm delete-document"
                                            data-url="{{ route('documents.destroy', $document) }}"
                                            data-name="{{ $document->original_name }}"
                                            aria-label="Delete {{ $document->original_name }}">Delete</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($documents->hasPages())
                    <div class="documents-pagination mt-4">{{ $documents->links('pagination::bootstrap-5') }}</div>
                @endif
            @endif
        </div>
    </div>
@endsection
