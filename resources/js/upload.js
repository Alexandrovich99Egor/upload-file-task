import $ from 'jquery';

const input = document.getElementById('file-input');

if (input) {
    const maxSize = 10 * 1024 * 1024;
    let files = [];
    let dragDepth = 0;
    let uploading = false;
    const formatSize = (bytes) => bytes < 1024 * 1024
        ? `${Math.ceil(bytes / 1024)} KB`
        : `${(bytes / 1024 / 1024).toLocaleString('en-US', { maximumFractionDigits: 1 })} MB`;
    const key = (file) => `${file.name}:${file.size}:${file.lastModified}`;

    function render() {
        $('#file-list').empty();
        files.forEach((file, index) => {
            const extension = file.name.split('.').pop().toLowerCase();
            const row = $('<li>', { class: 'list-group-item file-row' });
            $('<span>', { class: `file-type ${extension}`, text: extension.toUpperCase(), 'aria-hidden': 'true' }).appendTo(row);
            const details = $('<div>', { class: 'file-details' }).appendTo(row);
            $('<div>', { class: 'file-name', text: file.name }).appendTo(details);
            $('<div>', { class: 'file-meta', text: `${formatSize(file.size)} · Ready to upload` }).appendTo(details);
            $('<button>', { type: 'button', class: 'btn remove-file', disabled: uploading, text: '×', 'aria-label': `Remove ${file.name}` })
                .on('click', () => {
                    files.splice(index, 1);
                    render();
                    $('#file-input').trigger('focus');
                }).appendTo(row);
            row.appendTo('#file-list');
        });
        $('#file-count').text(files.length);
        $('#empty-selection').toggleClass('d-none', files.length > 0);
        $('#clear-files').toggleClass('d-none', files.length === 0);
        $('#upload-button').prop('disabled', uploading || files.length === 0);
        $('#selection-summary').text(files.length
            ? `Selected: ${files.length} · ${formatSize(files.reduce((sum, file) => sum + file.size, 0))}`
            : 'No files selected');
        $('#file-input, #clear-files').prop('disabled', uploading);
        $('#drop-zone').toggleClass('is-uploading', uploading);
    }

    function addFiles(selected) {
        if (uploading) return;
        $('#upload-notice').addClass('d-none');
        const errors = [];
        for (const file of selected) {
            if (!/\.(pdf|docx)$/i.test(file.name)) {
                errors.push(`${file.name}: only PDF and DOCX files are supported.`);
            } else if (file.size === 0) {
                errors.push(`${file.name}: the file is empty.`);
            } else if (file.size > maxSize) {
                errors.push(`${file.name}: the file exceeds 10 MB.`);
            } else if (files.some((existing) => key(existing) === key(file))) {
                errors.push(`${file.name}: already added.`);
            } else {
                files.push(file);
            }
        }
        const alert = $('#file-errors').empty().toggleClass('d-none', errors.length === 0);
        errors.forEach((message) => $('<div>').text(message).appendTo(alert));
        input.value = '';
        render();
    }

    $(input).on('change', () => addFiles(input.files));
    $('#clear-files').on('click', () => {
        files = [];
        $('#file-errors').empty().addClass('d-none');
        render();
        input.focus();
    });
    $('#drop-zone').on('dragenter', (event) => {
        event.preventDefault();
        dragDepth++;
        $('#drop-zone').addClass('is-dragging');
    }).on('dragover', (event) => {
        event.preventDefault();
        event.originalEvent.dataTransfer.dropEffect = 'copy';
    }).on('dragleave', (event) => {
        event.preventDefault();
        if (--dragDepth <= 0) $('#drop-zone').removeClass('is-dragging');
    }).on('drop', (event) => {
        event.preventDefault();
        dragDepth = 0;
        $('#drop-zone').removeClass('is-dragging');
        addFiles(event.originalEvent.dataTransfer.files);
    });
    $(document).on('dragover drop', (event) => {
        if (Array.from(event.originalEvent.dataTransfer?.types ?? []).includes('Files')) event.preventDefault();
    });
    $('#upload-button').on('click', async () => {
        if (uploading || files.length === 0) return;
        uploading = true;
        const batch = [...files];
        const errors = [];
        let uploaded = 0;
        $('#file-errors').empty().addClass('d-none');
        $('#upload-notice').addClass('d-none');
        render();

        for (const [index, file] of batch.entries()) {
            $('#upload-button').text(`Uploading ${index + 1} of ${batch.length}…`);
            const body = new FormData();
            body.append('file', file);
            try {
                await $.ajax({
                    url: $('#upload-button').data('url'),
                    method: 'POST',
                    data: body,
                    processData: false,
                    contentType: false,
                    dataType: 'json',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                    },
                });
                uploaded++;
                files = files.filter((selected) => selected !== file);
            } catch (xhr) {
                let message = 'Upload failed. Please try again.';
                if (xhr.status === 422) {
                    message = xhr.responseJSON?.errors?.file?.[0] ?? 'The file did not pass validation.';
                } else if (xhr.status === 413) {
                    message = 'The request exceeds the server size limit.';
                } else if (xhr.status === 419) {
                    message = 'Your session has expired. Please refresh the page.';
                } else if (xhr.status === 0) {
                    message = 'Connection lost. The file may have been saved; check before uploading again.';
                }
                errors.push(`${file.name}: ${message}`);
            }
        }

        uploading = false;
        render();
        $('#upload-button').text('Upload files');
        const alert = $('#file-errors').empty().toggleClass('d-none', errors.length === 0);
        errors.forEach((message) => $('<div>').text(message).appendTo(alert));
        if (uploaded > 0) {
            $('#upload-notice').removeClass('d-none alert-info').addClass('alert-success')
                .text(`Files uploaded: ${uploaded}. Retention period: 24 hours.`);
        }
    });
}
