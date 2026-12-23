// Keeps each row consistent: no view means no access, and every action needs view.
document.querySelector('[data-permissions]')?.addEventListener('change', (event) => {
    const boxes = [...event.target.closest('tr').querySelectorAll('input[type="checkbox"]')];
    const view = boxes.find((box) => box.value === 'view');
    const others = boxes.filter((box) => box !== view);

    if (event.target === view && !view.checked) {
        others.filter((box) => !box.disabled).forEach((box) => (box.checked = false));
    }

    // Also covers actions the editor cannot revoke, which still need view.
    if (others.some((box) => box.checked)) {
        view.checked = true;
    }
});
