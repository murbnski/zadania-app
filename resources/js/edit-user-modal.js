const dialog = document.getElementById('edit-user');

if (dialog) {
    const title = dialog.querySelector('#edit-user-title');
    const content = dialog.querySelector('[data-content]');

    document.querySelectorAll('[data-edit-user]').forEach((link) => {
        link.addEventListener('click', async (event) => {
            // Keep "open in new tab" working.
            if (event.ctrlKey || event.metaKey || event.shiftKey) {
                return;
            }

            event.preventDefault();

            try {
                const response = await fetch(link.href);
                const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                const form = page.querySelector('main form');

                if (!response.ok || response.redirected || !form) {
                    throw new Error('Edit form unavailable');
                }

                title.textContent = page.querySelector('main h1').textContent;
                content.replaceChildren(form);
                dialog.showModal();
                form.elements.first_name.focus();
            } catch {
                // The regular edit page shows the form or the reason it is unavailable.
                window.location.assign(link.href);
            }
        });
    });

    dialog.addEventListener('click', (event) => {
        if (event.target.closest('[data-close]')) {
            event.preventDefault();
            dialog.close();
        }
    });

    dialog.addEventListener('close', () => content.replaceChildren());

    dialog.addEventListener('submit', async (event) => {
        event.preventDefault();

        const form = event.target;
        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        clearErrors(form);

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: new FormData(form),
                redirect: 'manual',
            });

            if (response.status === 422) {
                showErrors(form, (await response.json()).errors);
                button.disabled = false;

                return;
            }

            // Saved (redirect) or no longer allowed: the reloaded list shows the outcome.
            window.location.reload();
        } catch {
            showMessage(button.parentElement, 'Nie udało się zapisać zmian. Sprawdź połączenie i spróbuj ponownie.');
            button.disabled = false;
        }
    });
}

function clearErrors(form) {
    form.querySelectorAll('[data-error]').forEach((element) => element.remove());
    form.querySelectorAll('[aria-invalid]').forEach((field) => {
        field.removeAttribute('aria-invalid');
        field.removeAttribute('aria-describedby');
        field.classList.replace('border-primary', 'border-line');
    });
}

function showErrors(form, errors) {
    Object.entries(errors).forEach(([name, messages]) => {
        const field = form.elements[name];

        if (!field) {
            return;
        }

        field.setAttribute('aria-invalid', 'true');
        field.setAttribute('aria-describedby', `${name}-error`);
        field.classList.replace('border-line', 'border-primary');
        showMessage(field, messages[0], `${name}-error`);
    });

    form.querySelector('[aria-invalid]')?.focus();
}

function showMessage(element, message, id = '') {
    const paragraph = document.createElement('p');
    paragraph.id = id;
    paragraph.dataset.error = '';
    paragraph.className = 'mt-1 text-sm text-primary';
    paragraph.textContent = message;
    element.after(paragraph);
}
