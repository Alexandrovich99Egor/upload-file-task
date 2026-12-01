import $ from 'jquery';

let deleting = false;

$('.delete-document').on('click', async function () {
    if (deleting) return;

    const button = $(this);
    if (!window.confirm(`Delete "${button.attr('data-name')}"? This cannot be undone.`)) return;

    deleting = true;
    $('.delete-document').prop('disabled', true);
    button.text('Deleting…');
    $('#delete-error').addClass('d-none').empty();

    try {
        await $.ajax({
            url: button.attr('data-url'),
            method: 'DELETE',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
            },
        });

        const url = new URL(window.location.href);
        if ($('.delete-document').length === 1 && Number(url.searchParams.get('page')) > 1) {
            url.searchParams.set('page', Number(url.searchParams.get('page')) - 1);
        }
        window.location.replace(url.href);
    } catch (xhr) {
        let message = 'Could not delete the file. Please try again.';
        if (xhr.status === 419) {
            message = 'Your session has expired. Please refresh the page.';
        } else if (xhr.status === 0) {
            message = 'Connection lost. Refresh the list to check whether the file was deleted.';
        }
        $('#delete-error').text(message).removeClass('d-none');
        deleting = false;
        $('.delete-document').prop('disabled', false);
        button.text('Delete');
    }
});
