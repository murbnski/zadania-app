const dialog = document.getElementById('confirm-dialog');

if (dialog) {
    const accept = dialog.querySelector('[data-accept]');
    let pending = null;

    // Forms with data-confirm are sent only after the user accepts.
    document.addEventListener('submit', (event) => {
        if (!event.target.dataset.confirm) {
            return;
        }

        event.preventDefault();
        pending = event.target;
        dialog.querySelector('#confirm-dialog-title').textContent = pending.dataset.confirmTitle;
        dialog.querySelector('#confirm-dialog-text').textContent = pending.dataset.confirm;
        accept.textContent = pending.dataset.confirmButton;
        dialog.showModal();
    });

    accept.addEventListener('click', () => {
        accept.disabled = true;
        // Unlike requestSubmit(), this does not trigger the listener above again.
        pending.submit();
    });

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog || event.target.closest('[data-close]')) {
            dialog.close();
        }
    });

    window.addEventListener('pageshow', () => {
        accept.disabled = false;
        dialog.close();
    });
}
