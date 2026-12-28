// Shows only the field for the chosen source. Without JavaScript both stay visible.
export function setUpGuideForm(form) {
    const showSource = () => form.querySelectorAll('[data-source]').forEach((field) => {
        field.hidden = field.dataset.source !== form.elements.source.value;
    });

    form.addEventListener('change', showSource);
    showSource();

    return showSource;
}

// The form on its own page. In a dialog form-dialog.js sets it up and sends it.
const form = document.querySelector('[data-guide-form]');

if (form) {
    const button = form.querySelector('[data-sending]');
    const label = button.textContent;
    const showSource = setUpGuideForm(form);

    // Large files take a while, so the form cannot be sent twice.
    form.addEventListener('submit', () => {
        button.disabled = true;
        button.textContent = button.dataset.sending;
    });

    window.addEventListener('pageshow', () => {
        button.disabled = false;
        button.textContent = label;
        showSource();
    });
}
