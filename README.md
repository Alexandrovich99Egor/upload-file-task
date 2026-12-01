# Filekeep

Temporary PDF/DOCX storage built with Laravel 13, PHP 8.4, MySQL 8.4,
RabbitMQ 4, Bootstrap 5, and jQuery. The UI is in English.

## Features

- Asynchronous uploads with server-side MIME/extension validation and a 10 MiB
  per-file limit (shown as 10 MB in the UI).
- Private file storage and metadata in MySQL.
- A separate, paginated file list with manual deletion.
- Expiration 24 hours after upload, checked every minute.
- RabbitMQ notification messages for manual and automatic deletion. SMTP and
  the email consumer are intentionally not implemented.

## Local setup

Requirements: Docker Engine with Docker Compose v2, Node.js 24 with npm, and Git.
Host PHP and Composer are not required. Commands below assume Linux.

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

Host ports are bound to loopback. If a port is occupied, change its host-side
mapping in `compose.yaml`. After changing scheduler configuration or code, run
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
pending for the next run. Delivery is at least once: consumers must deduplicate by
`event_id` (also the AMQP `message_id`) because a crash after broker confirmation but
before the database update can cause redelivery.

Message fields: `event_id`, `type` (`document.deleted`), `to`, `subject`, `body`,
`document` (id, name, size, uploaded_at, expires_at), `reason` (`manual` or `expired`),
and `deleted_at`. There is no email consumer or SMTP integration; messages remain
in RabbitMQ until consumed. Published event records are retained in MySQL.

Commands for manual operation:

```sh
docker compose exec app php artisan documents:delete-expired
docker compose exec app php artisan documents:publish-notifications
```
