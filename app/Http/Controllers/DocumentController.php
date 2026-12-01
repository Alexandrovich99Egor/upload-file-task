<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDocumentRequest;
use App\Services\DocumentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

class DocumentController extends Controller
{
    public function index(DocumentService $documentService): View
    {
        return view('documents.index', ['documents' => $documentService->paginate()]);
    }

    public function destroy(int $document, DocumentService $documentService): Response
    {
        $documentService->delete($document);

        return response()->noContent();
    }

    public function store(StoreDocumentRequest $request, DocumentService $documentService): JsonResponse
    {
        $document = $documentService->upload($request->file('file'));

        return response()->json([
            'data' => [
                'id' => $document->id,
                'name' => $document->original_name,
                'mime_type' => $document->mime_type,
                'size' => $document->size,
                'created_at' => $document->created_at->toIso8601String(),
                'expires_at' => $document->expires_at->toIso8601String(),
            ],
        ], 201);
    }
}
