<?php

namespace App\Services;

use Closure;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Connection\AMQPStreamConnection;

class RabbitMqService
{
    /** @param Closure(AMQPChannel, string): int $callback */
    public function withChannel(Closure $callback): int
    {
        $config = config('documents.rabbitmq');
        $connection = new AMQPStreamConnection(
            $config['host'], $config['port'], $config['user'], $config['password'], $config['vhost'],
            connection_timeout: 3.0, read_write_timeout: 10.0,
        );

        try {
            $channel = $connection->channel();
            $channel->queue_declare($config['queue'], false, true, false, false);

            return $callback($channel, $config['queue']);
        } finally {
            $connection->close();
        }
    }
}
