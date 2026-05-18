<?php

namespace App\Http\Controllers\Api\V1;

use App\Events\DocumentUploaded;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Document\ListDocumentRequest;
use App\Http\Requests\Api\V1\Document\UpdateDocumentRequest;
use App\Http\Requests\Api\V1\Document\UploadDocumentRequest;
use App\Http\Resources\Api\V1\DocumentResource;
use App\Models\Document;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

/**
 * @group Documents
 *
 * Upload, retrieve, and manage client documents stored on Amazon S3.
 * Files are stored at private S3 keys; use `GET /{document}/signed-url` to obtain a
 * 15-minute pre-signed download URL. Hard-delete removes both the S3 object and the DB record.
 */
class DocumentController extends Controller
{
    /**
     * List Documents
     *
     * Returns a paginated list of documents. Filter by client, filing pipeline, type, or status.
     *
     * @response 200 {"success":true,"message":"Documents retrieved successfully","data":[{"id":"01hx...","client_id":"01hx...","filing_pipeline_id":"01hx...","document_type":"T4","original_name":"acme_t4_2025.pdf","file_size":204800,"mime_type":"application/pdf","status":"pending","uploaded_by":"01hx...","tags":["tax","2025"],"created_at":"2026-05-13T10:00:00+00:00"}],"meta":{"current_page":1,"last_page":1,"per_page":15,"total":6,"from":1,"to":6},"links":{}}
     */
    public function index(ListDocumentRequest $request): JsonResponse
    {
        $query = Document::query()
            ->filterByClient($request->client_id)
            ->filterByPipeline($request->filing_pipeline_id)
            ->filterByType($request->document_type)
            ->filterByStatus($request->status)
            ->with(['uploader']);

        $documents = $query->paginate($request->integer('per_page', 15));

        return ApiResponse::paginated(
            $documents->through(fn($d) => new DocumentResource($d)),
            'Documents retrieved successfully'
        );
    }

    /**
     * Upload Document
     *
     * Multipart file upload (max 20 MB). Stores the file on S3 and saves metadata.
     * Dispatches `DocumentUploaded` event, which auto-updates the filing checklist if
     * a matching checklist item exists for the `document_type`.
     *
     * @bodyParam file file required The file to upload (PDF, DOC, DOCX, XLS, XLSX, JPG, PNG, CSV, TXT). Max 20 MB.
     * @bodyParam client_id string required Client UUID. Example: 01hx8f3k2m...
     * @bodyParam filing_pipeline_id string optional Filing pipeline UUID to associate.
     * @bodyParam document_type string required Document type label (maps to checklist item_name). Example: T4
     * @bodyParam tags string[] optional Array of string tags. Example: ["tax","2025"]
     * @bodyParam metadata object optional Arbitrary key-value metadata.
     * @response 201 {"success":true,"message":"Document uploaded successfully","data":{"id":"01hx...","original_name":"acme_t4_2025.pdf","file_size":204800,"mime_type":"application/pdf","status":"pending","document_type":"T4","download_url":null}}
     */
    public function upload(UploadDocumentRequest $request): JsonResponse
    {
        $file   = $request->file('file');
        $userId = $request->user()->id;

        $disk     = config('filesystems.default', 'local') === 's3' ? 's3' : 'public';
        $filename = uniqid('doc_', true) . '_' . $file->getClientOriginalName();
        $subdir   = 'documents/' . ($request->client_id ?? 'general');
        $path     = Storage::disk($disk)->putFileAs($subdir, $file, $filename);
        $fileUrl  = $disk === 'public'
            ? Storage::disk('public')->url($subdir . '/' . $filename)
            : $path;

        $document = Document::create([
            'client_id'          => $request->client_id,
            'filing_pipeline_id' => $request->filing_pipeline_id,
            'document_type'      => $request->document_type ?? $file->getClientOriginalName(),
            'original_name'      => $file->getClientOriginalName(),
            'file_url'           => $fileUrl,
            'file_size'          => $file->getSize(),
            'mime_type'          => $file->getMimeType(),
            'status'             => Document::STATUS_PENDING,
            'uploaded_by'        => $userId,
            'metadata'           => $request->metadata,
            'tags'               => $request->tags,
        ]);

        DocumentUploaded::dispatch($document);

        return ApiResponse::created(new DocumentResource($document->load('uploader')), 'Document uploaded successfully.');
    }

    /**
     * Upload File Only — stores the file and returns { file_url } with no DB record.
     * Used by integrations.Core.UploadFile on the frontend.
     */
    public function uploadFileOnly(\Illuminate\Http\Request $request): JsonResponse
    {
        $file = $request->file('file');
        if (! $file) {
            return ApiResponse::error('No file provided.', [], 422);
        }

        $disk     = config('filesystems.default', 'local') === 's3' ? 's3' : 'public';
        $filename = uniqid('doc_', true) . '_' . $file->getClientOriginalName();
        $subdir   = 'documents/uploads';
        Storage::disk($disk)->putFileAs($subdir, $file, $filename);
        $fileUrl  = $disk === 'public'
            ? Storage::disk('public')->url($subdir . '/' . $filename)
            : $subdir . '/' . $filename;

        return ApiResponse::success(['file_url' => $fileUrl], 'File uploaded successfully.');
    }

    /**
     * Create Document Record (from pre-uploaded file_url)
     *
     * Used when the file has already been uploaded and you only need to persist the metadata.
     */
    public function store(\Illuminate\Http\Request $request): JsonResponse
    {
        $data = $request->all();

        $document = Document::create([
            'client_id'          => $data['client_id'] ?? null,
            'filing_pipeline_id' => $data['filing_pipeline_id'] ?? $data['service_filing_id'] ?? null,
            'document_type'      => $data['document_type'] ?? $data['document_name'] ?? 'Unknown',
            'original_name'      => $data['document_name'] ?? $data['original_name'] ?? 'document',
            'file_url'           => $data['file_url'] ?? null,
            'file_size'          => $data['file_size'] ?? 0,
            'mime_type'          => $data['mime_type'] ?? 'application/octet-stream',
            'status'             => $data['status'] ?? Document::STATUS_PENDING,
            'uploaded_by'        => auth()->id(),
            'metadata'           => $data['metadata'] ?? null,
            'tags'               => $data['tags'] ?? null,
        ]);

        return ApiResponse::created(new DocumentResource($document->load('uploader')), 'Document created successfully.');
    }

    /**
     * Get Document
     *
     * @urlParam document string required The document's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Operation successful","data":{"id":"01hx...","original_name":"acme_t4_2025.pdf","status":"verified","download_url":"https://s3.amazonaws.com/bucket/documents/...?X-Amz-Expires=900"}}
     * @response 404 {"success":false,"message":"Document not found."}
     */
    public function show(string $id): JsonResponse
    {
        $document = Document::with(['uploader', 'checklistItem'])->find($id);

        if (! $document) {
            return ApiResponse::notFound('Document not found.');
        }

        return ApiResponse::success(new DocumentResource($document));
    }

    /**
     * Update Document
     *
     * Update document metadata: type, status, tags, or metadata. File itself cannot be replaced — delete and re-upload.
     *
     * @urlParam document string required The document's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Document updated.","data":{"id":"01hx...","status":"verified","document_type":"T4"}}
     */
    public function update(UpdateDocumentRequest $request, string $id): JsonResponse
    {
        $document = Document::find($id);

        if (! $document) {
            return ApiResponse::notFound('Document not found.');
        }

        $document->update($request->validated());

        return ApiResponse::success(new DocumentResource($document->load('uploader')), 'Document updated.');
    }

    /**
     * Delete Document
     *
     * Deletes the S3 object and the database record permanently (no soft delete).
     *
     * @urlParam document string required The document's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Document deleted.","data":null}
     */
    public function destroy(string $id): JsonResponse
    {
        $document = Document::find($id);

        if (! $document) {
            return ApiResponse::notFound('Document not found.');
        }

        Storage::disk('s3')->delete($document->file_url);
        $document->delete();

        return ApiResponse::success(null, 'Document deleted.');
    }

    /**
     * Get Signed URL
     *
     * Generates a 15-minute pre-signed S3 URL for direct browser download. The URL expires after 15 minutes.
     *
     * @urlParam document string required The document's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Operation successful","data":{"document_id":"01hx...","url":"https://s3.amazonaws.com/bucket/documents/...?X-Amz-Expires=900&X-Amz-Signature=...","expires_at":"2026-05-13T10:15:00+00:00"}}
     */
    public function signedUrl(string $id): JsonResponse
    {
        $document = Document::find($id);

        if (! $document) {
            return ApiResponse::notFound('Document not found.');
        }

        $url = Storage::disk('s3')->temporaryUrl($document->file_url, now()->addMinutes(15));

        return ApiResponse::success([
            'document_id' => $document->id,
            'url'         => $url,
            'expires_at'  => now()->addMinutes(15)->toIso8601String(),
        ]);
    }
}
