<?php

namespace Tests\Feature;

use App\Mail\DocumentDeleteMail;
use App\Models\Document;
use App\Services\DeletionNotificationConsumer;
use App\Services\DocumentService;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class DocumentLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_uploads_small_pdf_privately_with_24_hour_expiry(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 12:00:00'));
        Storage::fake('local');
        $file = UploadedFile::fake()->createWithContent('small.pdf', "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF");

        $this->postJson(route('documents.store'), ['file' => $file])->assertCreated();

        $document = Document::query()->sole();
        $this->assertSame('small.pdf', $document->original_name);
        $this->assertSame('local', $document->disk);
        $this->assertSame('2026-12-02 12:00:00', $document->expires_at->format('Y-m-d H:i:s'));
        Storage::disk('local')->assertExists($document->path);
        $this->assertDatabaseCount('deletion_notifications', 0);
    }

    public function test_rejects_empty_file_without_storing_it(): void
    {
        Storage::fake('local');

        $this->postJson(route('documents.store'), [
            'file' => UploadedFile::fake()->createWithContent('empty.pdf', ''),
        ])->assertUnprocessable()->assertJsonValidationErrors('file');

        $this->assertDatabaseCount('documents', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_manual_deletion_records_an_event_consumable_as_email_and_is_idempotent(): void
    {
        $this->freezeTime();
        Storage::fake('local');
        Mail::fake();
        config(['documents.notification_email' => 'notifications@example.test']);
        $document = Document::factory()->create();
        Storage::disk('local')->put($document->path, 'test');

        $this->deleteJson(route('documents.destroy', $document->id))->assertNoContent();
        $this->deleteJson(route('documents.destroy', $document->id))->assertNoContent();

        $this->assertModelMissing($document);
        Storage::disk('local')->assertMissing($document->path);
        $this->assertDatabaseCount('deletion_notifications', 1);
        $event = DB::table('deletion_notifications')->sole();
        $this->assertNull($event->published_at);
        $consumer = app(DeletionNotificationConsumer::class);
        $consumer->send($consumer->prepare($event->payload), config('documents.notification_email'));
        Mail::assertSent(DocumentDeleteMail::class, fn (DocumentDeleteMail $mail): bool => $mail->hasTo('notifications@example.test') && $mail->documentName === 'report.pdf'
            && $mail->reason === 'manual' && $mail->deletedAt === now()->toIso8601String()
        );
        Mail::assertSentCount(1);
    }

    public function test_expiration_deletes_only_due_documents_and_records_expired_reason(): void
    {
        $this->freezeTime();
        Storage::fake('local');
        config(['documents.notification_email' => 'notifications@example.test']);
        $expired = Document::factory()->expired()->create();
        $active = Document::factory()->create();
        Storage::disk('local')->put($expired->path, 'expired');
        Storage::disk('local')->put($active->path, 'active');

        $this->artisan('documents:delete-expired')->assertSuccessful();

        $this->assertModelMissing($expired);
        $this->assertModelExists($active);
        Storage::disk('local')->assertMissing($expired->path);
        Storage::disk('local')->assertExists($active->path);
        $payload = json_decode(DB::table('deletion_notifications')->sole()->payload, true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('expired', $payload['reason']);
        $this->assertFalse(app(DocumentService::class)->delete($active->id, true));
        $this->assertDatabaseCount('deletion_notifications', 1);
    }

    public function test_storage_failure_rolls_back_document_and_outbox_changes(): void
    {
        config(['documents.notification_email' => 'notifications@example.test']);
        $document = Document::factory()->create();
        $disk = Mockery::mock(Filesystem::class);
        $disk->shouldReceive('exists')->once()->with($document->path)->andReturnTrue();
        $disk->shouldReceive('delete')->once()->with($document->path)->andReturnFalse();
        Storage::shouldReceive('disk')->once()->with('local')->andReturn($disk);

        try {
            app(DocumentService::class)->delete($document->id);
            $this->fail('Expected storage deletion to fail.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Failed to delete document from storage.', $exception->getMessage());
        }

        $this->assertModelExists($document);
        $this->assertDatabaseCount('deletion_notifications', 0);
    }

    public function test_deletes_record_and_records_notification_when_file_is_already_missing(): void
    {
        Storage::fake('local');
        config(['documents.notification_email' => 'notifications@example.test']);
        $document = Document::factory()->create();

        $this->assertTrue(app(DocumentService::class)->delete($document->id));

        $this->assertModelMissing($document);
        $this->assertDatabaseCount('deletion_notifications', 1);
    }
}
