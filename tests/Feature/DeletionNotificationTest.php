<?php

namespace Tests\Feature;

use App\Mail\DocumentDeleteMail;
use App\Services\DeletionNotificationService;
use App\Services\RabbitMqService;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Mockery;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Message\AMQPMessage;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class DeletionNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_sends_published_payload_to_configured_recipient_before_acknowledging(): void
    {
        Mail::fake();
        config(['documents.notification_email' => 'notifications@example.test']);
        $message = Mockery::mock(AMQPMessage::class)->makePartial();
        $message->setBody($this->payload());
        $message->shouldReceive('ack')->once()->andReturnUsing(function (): void {
            Mail::assertSent(DocumentDeleteMail::class, fn (DocumentDeleteMail $mail): bool => $mail->hasTo('notifications@example.test')
                && $mail->documentName === 'report.pdf'
                && $mail->reason === 'expired'
                && $mail->deletedAt === '2026-12-01T12:00:00+00:00'
            );
        });
        $message->shouldNotReceive('nack');
        $this->consumeMessage($message);

        $this->artisan('documents:consume-notifications --once')->assertSuccessful();
        Mail::assertSentCount(1);
    }

    #[DataProvider('invalidPayloads')]
    public function test_rejects_invalid_messages_without_sending_mail(string $payload): void
    {
        Mail::fake();
        config(['documents.notification_email' => 'notifications@example.test']);
        $message = Mockery::mock(AMQPMessage::class)->makePartial();
        $message->setBody($payload);
        $message->shouldReceive('nack')->once()->with(false);
        $message->shouldNotReceive('ack');
        $this->consumeMessage($message);

        $this->artisan('documents:consume-notifications --once')->assertSuccessful();
        Mail::assertNothingSent();
    }

    public static function invalidPayloads(): array
    {
        return [
            'broken json' => ['{'],
            'scalar' => ['null'],
            'missing fields' => ['{"type":"document.deleted"}'],
            'wrong event' => ['{"type":"document.uploaded","document":{"name":"test.pdf"},"reason":"manual","deleted_at":"2026-12-01"}'],
            'invalid name' => ['{"type":"document.deleted","document":{"name":5},"reason":"manual","deleted_at":"2026-12-01"}'],
            'invalid reason' => ['{"type":"document.deleted","document":{"name":"test.pdf"},"reason":"unknown","deleted_at":"2026-12-01"}'],
            'invalid timestamp' => ['{"type":"document.deleted","document":{"name":"test.pdf"},"reason":"manual","deleted_at":null}'],
        ];
    }

    public function test_requeues_and_exits_on_mail_failure(): void
    {
        config(['documents.notification_email' => 'notifications@example.test']);
        Mail::shouldReceive('to')->once()->with('notifications@example.test')->andThrow(new RuntimeException('Mailer unavailable'));
        $message = Mockery::mock(AMQPMessage::class)->makePartial();
        $message->setBody($this->payload());
        $message->shouldReceive('nack')->once()->with(true);
        $message->shouldNotReceive('ack');
        $this->consumeMessage($message);

        $this->artisan('documents:consume-notifications')->assertFailed();
    }

    public function test_mail_payload_exception_is_requeued_instead_of_discarded(): void
    {
        config(['documents.notification_email' => 'notifications@example.test']);
        Mail::shouldReceive('to')->once()->andThrow(new \UnexpectedValueException('Mail failure'));
        $message = Mockery::mock(AMQPMessage::class)->makePartial();
        $message->setBody($this->payload());
        $message->shouldReceive('nack')->once()->with(true);
        $message->shouldNotReceive('ack');
        $this->consumeMessage($message);

        $this->artisan('documents:consume-notifications')->assertFailed();
    }

    public function test_acknowledgement_failure_does_not_attempt_a_second_response(): void
    {
        Mail::fake();
        config(['documents.notification_email' => 'notifications@example.test']);
        $message = Mockery::mock(AMQPMessage::class)->makePartial();
        $message->setBody($this->payload());
        $message->shouldReceive('ack')->once()->andThrow(new RuntimeException('Connection lost'));
        $message->shouldNotReceive('nack');
        $this->consumeMessage($message);

        try {
            $this->artisan('documents:consume-notifications --once')->run();
            $this->fail('Expected acknowledgement failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Connection lost', $exception->getMessage());
        }

        Mail::assertSentCount(1);
    }

    public function test_invalid_recipient_fails_before_connecting(): void
    {
        Mail::fake();
        config(['documents.notification_email' => 'invalid']);
        $this->mock(RabbitMqService::class)->shouldNotReceive('withChannel');

        $this->artisan('documents:consume-notifications --once')->assertFailed();
        Mail::assertNothingSent();
    }

    public function test_escapes_filename_and_timestamp_in_email(): void
    {
        $html = (new DocumentDeleteMail('<img src=x>.pdf', 'manual', '<script>bad</script>'))->render();

        $this->assertStringContainsString('&lt;img src=x&gt;.pdf', $html);
        $this->assertStringNotContainsString('<img src=x>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('Manual deletion', $html);
    }

    public function test_marks_outbox_published_only_after_broker_confirmation(): void
    {
        $id = DB::table('deletion_notifications')->insertGetId([
            'event_id' => 'c6baf652-8fb9-4e4c-bc5a-84ec2d704fff',
            'payload' => $this->payload(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $channel = Mockery::mock(AMQPChannel::class);
        $channel->shouldReceive('confirm_select')->once();
        $channel->shouldReceive('set_nack_handler')->once();
        $channel->shouldReceive('set_return_listener')->once();
        $channel->shouldReceive('basic_publish')->once()->withArgs(function (AMQPMessage $message, string $exchange, string $queue, bool $mandatory): bool {
            return $message->getBody() === $this->payload()
                && $message->get('delivery_mode') === AMQPMessage::DELIVERY_MODE_PERSISTENT
                && $exchange === '' && $queue === 'test.notifications' && $mandatory;
        });
        $channel->shouldReceive('wait_for_pending_acks_returns')->once()->with(5.0)->andReturnUsing(function () use ($id): void {
            $this->assertDatabaseHas('deletion_notifications', ['id' => $id, 'published_at' => null]);
        });
        $this->mock(RabbitMqService::class)->shouldReceive('withChannel')->once()
            ->andReturnUsing(fn (Closure $callback): int => $callback($channel, 'test.notifications'));

        $this->assertSame(1, app(DeletionNotificationService::class)->publishPending());
        $this->assertNotNull(DB::table('deletion_notifications')->where('id', $id)->value('published_at'));
    }

    private function consumeMessage(AMQPMessage $message): void
    {
        $callback = null;
        $channel = Mockery::mock(AMQPChannel::class);
        $channel->shouldReceive('basic_qos')->once()->with(null, 1, null);
        $channel->shouldReceive('basic_consume')->once()->andReturnUsing(function (string $queue, string $tag, bool $local, bool $noAck, bool $exclusive, bool $noWait, Closure $handler) use (&$callback): void {
            $callback = $handler;
        });
        $channel->shouldReceive('is_consuming')->andReturn(true);
        $channel->shouldReceive('wait')->once()->andReturnUsing(function () use (&$callback, $message): void {
            $callback($message);
        });
        $this->mock(RabbitMqService::class)->shouldReceive('withChannel')->once()
            ->andReturnUsing(fn (Closure $handler): int => $handler($channel, 'test.notifications'));
    }

    private function payload(): string
    {
        return json_encode([
            'type' => 'document.deleted',
            'to' => 'old-recipient@example.test',
            'document' => ['name' => 'report.pdf'],
            'reason' => 'expired',
            'deleted_at' => '2026-12-01T12:00:00+00:00',
        ], JSON_THROW_ON_ERROR);
    }
}
