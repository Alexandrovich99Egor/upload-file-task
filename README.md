# Filekeep

Temporary PDF/DOCX storage built with Laravel 13, PHP 8.4, MySQL 8.4,
RabbitMQ 4, Bootstrap 5, and jQuery. The UI is in English.

## Features

- Asynchronous uploads with server-side MIME/extension validation and a 10 MiB
  per-file limit (shown as 10 MB in the UI).
- Private file storage and metadata in MySQL.
- A separate, paginated file list with manual deletion.
- Expiration 24 hours after upload, checked every minute.
- RabbitMQ-backed email notifications for manual and automatic deletion.
  Laravel's log mailer works locally without an SMTP server.

## Local setup

Requirements: Docker Engine with Docker Compose v2, Node.js 24 with npm, and Git.
Host PHP and Composer are not required. Commands below assume Linux.

The Docker image provides the PHP runtime and Composer; application code and
dependencies are bind-mounted from the checkout. Build frontend assets and install
Composer dependencies on the host checkout using the commands below before starting
the application. The image alone is not a standalone application deployment.

```sh
git clone https://github.com/Alexandrovich99Egor/upload-file-task.git
cd upload-file-task
cp .env.example .env
```

Edit `.env` before starting containers:

- Set non-empty `DB_PASSWORD`, `MYSQL_ROOT_PASSWORD`, and `RABBITMQ_PASSWORD`.
- Set `DOCUMENT_NOTIFICATION_EMAIL` to the desired recipient.
- Set `LOCAL_UID` and `LOCAL_GID` to the output of `id -u` and `id -g` so the
  containers can write to the bind-mounted project directories.
- Keep `DB_HOST=mysql` and `RABBITMQ_HOST=rabbitmq` for Docker networking.

```sh
docker compose build app
docker compose run --rm --no-deps -e COMPOSER_HOME=/tmp/composer app composer install --no-interaction
docker compose run --rm --no-deps app php artisan key:generate
npm ci
npm run build
docker compose up -d mysql rabbitmq
```

Wait for MySQL to accept connections and RabbitMQ to finish booting. Readiness can
be checked with:

```sh
docker compose exec mysql mysqladmin ping -h 127.0.0.1 --silent
docker compose exec rabbitmq rabbitmq-diagnostics -q ping
```

Then initialize the schema and start the application:

```sh
docker compose run --rm --no-deps app php artisan migrate --no-interaction
docker compose up -d app nginx scheduler
```

- Upload: http://127.0.0.1:8080/
- Files: http://127.0.0.1:8080/documents
- RabbitMQ management: http://127.0.0.1:15672/ (credentials from `.env`).
- MySQL from the host: `127.0.0.1:3306` (database and credentials from `.env`).

MySQL and RabbitMQ management ports are bound to loopback. Nginx publishes port
8080 on all host interfaces. If a port is occupied, change its host-side mapping
in `compose.yaml`. After changing scheduler configuration or code, run
`docker compose restart scheduler`. After frontend changes, run `npm run build`.

MySQL and RabbitMQ use named Docker volumes. Uploaded documents are in
`storage/app/private/documents`. Do not run `docker compose down -v` unless you
intend to delete database and broker data. Existing volume credentials are not
changed by editing `.env`.

## Application structure

- `StoreDocumentRequest`: file validation.
- `DocumentController`: HTTP input/output.
- `DocumentService`: upload, listing, deletion, and expiration.
- `DeletionNotificationService`: transactional outbox and RabbitMQ publishing.
- `RabbitMqService`: shared RabbitMQ connection and queue setup with cleanup.
- `ConsumeDeletionNotifications`: consumer loop and acknowledgements.
- `DeletionNotificationConsumer`: event validation and mail delivery.
- `DocumentDeleteMail`: deletion email content.
- `routes/console.php`: scheduled commands.

Routes: `GET /`, `GET /documents`, `POST /documents` (multipart field `file`),
`DELETE /documents/{id}`. Mutations use Laravel CSRF protection.

There is no authentication or per-user ownership: this is a shared local demo,
not a public multi-user file service. Editing or downloading file contents is
not implemented because the task requires listing and deletion only.

## Document expiration and deletion notifications

Set `DOCUMENT_NOTIFICATION_EMAIL` in `.env` to the notification recipient. RabbitMQ
uses `RABBITMQ_HOST`, `RABBITMQ_PORT`, `RABBITMQ_USER`, `RABBITMQ_PASSWORD`,
`RABBITMQ_VHOST`, and `RABBITMQ_NOTIFICATION_QUEUE` (default:
`document.deletion.notifications`).

After installing dependencies, run the migrations and scheduler:

```sh
docker compose exec app php artisan migrate
docker compose up -d scheduler
```

The scheduler checks `expires_at` every minute, so documents are deleted on the
first scheduled run after their 24-hour retention period. Both manual and automatic
deletions create an event in `deletion_notifications` in the same database
transaction that removes the document record. If storage deletion fails, the
transaction rolls back. Filesystem operations themselves cannot be rolled back;
retrying deletion also handles an already-missing file.

Pending notifications are published every minute as persistent JSON messages to a
durable RabbitMQ queue, with publisher confirmations. Broker failures leave events
pending for the next run. Delivery is at least once: a crash after broker confirmation
but before the database update can cause redelivery. The consumer does not deduplicate
events, so duplicate emails are possible, including after a crash between mail
sending and acknowledgement.

Message fields: `event_id`, `type` (`document.deleted`), `to`, `subject`, `body`,
`document` (id, name, size, uploaded_at, expires_at), `reason` (`manual` or `expired`),
and `deleted_at`. The consumer reads `document.name`, `reason`, and `deleted_at`,
then sends an email to the current `DOCUMENT_NOTIFICATION_EMAIL` from configuration.
The event's `to` field records the recipient at deletion time; it does not override
the current configuration. Published event records are retained in MySQL.

Set `MAIL_MAILER=log` for local verification and inspect `storage/logs/laravel.log`
(with the default logging configuration). SMTP can be configured through Laravel's
mail settings if needed. The scheduler starts the consumer in the background every minute with a
55-second listening limit and overlap protection. `--once` exits after processing one message; combine it
with `--timeout` to also exit when the queue is empty. A synchronous mail send can
outlast the listening limit.

Messages are acknowledged only after sending succeeds. Invalid JSON or invalid
event fields are rejected without requeue (no dead-letter queue is configured).
On mail failure, the message is requeued and the consumer exits with failure for
a later retry. Restart the scheduler after updating its code or configuration.

Commands for manual operation:

```sh
docker compose exec app php artisan documents:delete-expired
docker compose exec app php artisan documents:publish-notifications
docker compose exec app php artisan documents:consume-notifications --once --timeout=10
```

AI usage and reconstructed prompt summaries are documented in [AI_PROMPTS.md](AI_PROMPTS.md).
