# AI-Assisted Development

## Scope and approach

The prompts below are condensed English reconstructions of conversational Russian
requests, based on the project notes and available conversation. They are not a
verbatim transcript.

The work was split into focused iterations: upload UI, server-side storage,
document management, background processing, and the email delivery follow-up.
Shared project instructions supplied the stack and coding conventions: Laravel,
MySQL, RabbitMQ, Bootstrap, jQuery, English UI text, Form Requests, thin controllers,
and business logic in services.

Each request identified the change and the relevant constraints. Follow-up requests
reviewed the implementation against the assignment and addressed specific issues.
The sections below separate the requested behavior from the resulting technical
choices.

## 1. Upload interface

> Build the upload page using Bootstrap and jQuery. Support drag and drop, show
> the selected files, and allow removing them before upload. Display the file
> restrictions and the 24-hour retention policy. Keep the UI in English.

**Instruction rationale:** Specifying the existing frontend stack avoided adding
another framework. Describing the user interactions gave the assistant a concrete
scope for the page.

**Result:** A Blade upload page with file selection, removal, progress feedback,
and asynchronous requests. Bootstrap components provide the layout; jQuery handles
browser interactions.

## 2. Validation and storage

> Connect the upload page to the backend. Accept PDF and DOCX files up to 10 MB,
> validate them on the server, and store their metadata in MySQL. Use a Form
> Request for validation and a service for storage. Set expiry to 24 hours.

**Instruction rationale:** Server-side validation enforces the restrictions
independently of the browser. The architectural constraints keep HTTP handling
separate from storage and persistence.

**Result:** `StoreDocumentRequest` validates uploads, and `DocumentService` stores
files privately with generated paths and preserves their original names in the
database. The implemented size limit is 10 MiB, displayed as 10 MB. Storage cleanup
after a failed database insert was added as an implementation safeguard.

## 3. Listing and deletion

> Add a separate page listing uploaded files with a delete action. Delete expired
> files automatically after 24 hours. Reuse the deletion logic for manual actions
> and the scheduled command.

**Instruction rationale:** Both deletion paths need consistent behavior. Reusing
the service avoids separate implementations that could diverge.

**Result:** A paginated document list and the `documents:delete-expired` command.
Deletion locks the record, rechecks expiry for scheduled processing, removes the
stored file, and deletes the database record.

## 4. RabbitMQ and Docker

> Publish a notification through RabbitMQ when a document is deleted. Configure
> the notification address through .env. Set up Docker for the application,
> database, RabbitMQ, and scheduled commands.

**Instruction rationale:** Environment configuration keeps deployment settings out
of application code. Including background processes in Docker makes local setup
reproducible.

**Result:** Docker Compose runs the required services. A database outbox records
the deletion event in the same transaction as the record deletion. A separate
publisher sends persistent messages to a durable queue and waits for confirmation.
The outbox was an implementation choice to allow retrying publication after broker
outages.

## 5. Email delivery after reviewer feedback

> The reviewer clarified that SMTP is optional, but sending the email is required.
> Complete the RabbitMQ consumer so it sends the deletion notification to the
> address from .env. Laravel's log mailer is acceptable for local use.

**Instruction rationale:** This clarified the acceptance criterion: publication to
RabbitMQ alone does not complete the notification workflow.

**Result:** `documents:consume-notifications` reads events and sends
`DocumentDeleteMail` through Laravel's mailer. `MAIL_MAILER=log` provides a local
option without an SMTP server. Messages are acknowledged after sending succeeds;
mail failures requeue the message and stop the consumer until a later run.

## 6. Review and refinement

> Review the repeated RabbitMQ connection setup and move shared logic into a
> service where appropriate. Check the architecture and coding conventions, fix
> the identified issues, and make the AI prompt documentation professional and
> consistent with my requests.

**Instruction rationale:** The request targets the existing implementation and
its concrete defects, keeping the revision within the assignment's scope.

**Result:** `RabbitMqService` centralizes connection and queue setup.
`DeletionNotificationConsumer` handles event validation and email delivery; the
command controls consumption and acknowledgements. The review also corrected the
event field mapping, escaped email HTML, fixed validation of files below 1 KiB,
and separated mail failures from acknowledgement failures. The scheduled consumer
runs in the background so it does not block other scheduled tasks.

## Verification

The feature tests exercise upload validation and storage, manual and scheduled
deletion, outbox creation and rollback, compatibility between recorded events and
email processing, configured recipients, HTML escaping, and message acknowledgement
and retry behavior.

Run the test suite in the application container:

```sh
docker compose exec -T app php artisan test --compact
```

These tests use an isolated SQLite database, fake storage and mail where
appropriate, and mocked AMQP channels. They do not verify live broker connectivity,
SMTP delivery, MySQL locking behavior, or browser interactions.

Delivery is at least once: failures between sending and acknowledgement can cause
duplicate emails. Filesystem deletion cannot be rolled back by a database
transaction. These limits are documented in the README.
