<?php

namespace App\Console\Commands;

use App\Services\DeletionNotificationConsumer;
use App\Services\RabbitMqService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use JsonException;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Exception\AMQPTimeoutException;
use PhpAmqpLib\Message\AMQPMessage;
use Throwable;
use UnexpectedValueException;

class ConsumeDeletionNotifications extends Command
{
    protected $signature = 'documents:consume-notifications
                            {--once : Process one message and exit}
                            {--timeout=0 : Stop after N seconds}';

    protected $description = 'Listen to RabbitMQ queue and send deletion email notifications';

    private bool $shouldStop = false;

    public function handle(RabbitMqService $rabbitmq, DeletionNotificationConsumer $consumer): int
    {
        $this->shouldStop = false;
        $defaultRecipient = config('documents.notification_email');

        if (! filter_var($defaultRecipient, FILTER_VALIDATE_EMAIL)) {
            $this->error('Notification email is not configured (documents.notification_email).');

            return self::FAILURE;
        }

        return $rabbitmq->withChannel(function (AMQPChannel $channel, string $queue) use ($defaultRecipient, $consumer): int {
            $channel->basic_qos(null, 1, null);

            $this->info("Listening queue [{$queue}]...");

            $failed = false;
            $callback = function (AMQPMessage $message) use ($defaultRecipient, $consumer, &$failed): void {
                $this->shouldStop = (bool) $this->option('once');

                try {
                    $mail = $consumer->prepare($message->getBody());
                } catch (JsonException|UnexpectedValueException $exception) {
                    Log::error('Invalid RabbitMQ notification', ['error' => $exception->getMessage()]);
                    $message->nack(false);

                    return;
                }

                try {
                    $consumer->send($mail, $defaultRecipient);
                } catch (Throwable $exception) {
                    Log::error('Failed to send deletion email', ['error' => $exception->getMessage()]);
                    $message->nack(true);
                    $this->shouldStop = true;
                    $failed = true;

                    return;
                }

                $message->ack();
                $this->info("Email sent for [{$mail->documentName}] to [{$defaultRecipient}].");
            };

            $channel->basic_consume($queue, '', false, false, false, false, $callback);

            $timeout = (int) $this->option('timeout');
            $deadline = $timeout > 0 ? time() + $timeout : null;

            while ($channel->is_consuming() && ! $this->shouldStop) {
                if ($deadline !== null && time() >= $deadline) {
                    break;
                }

                try {
                    $channel->wait(null, false, 2);
                } catch (AMQPTimeoutException) {
                    continue;
                }
            }

            return $failed ? self::FAILURE : self::SUCCESS;
        });
    }
}
