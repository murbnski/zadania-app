document.querySelectorAll('[data-slider]').forEach((slider) => {
    const track = slider.querySelector('[data-track]');
    const prev = slider.querySelector('[data-prev]');
    const next = slider.querySelector('[data-next]');
    const dots = slider.querySelector('[data-dots]');
    const template = slider.querySelector('template');

    let perPage = 1;
    let pages = 1;

    const step = () => {
        const [first, second] = track.children;

        return second ? second.offsetLeft - first.offsetLeft : track.clientWidth;
    };

    const current = () => {
        const atEnd = track.scrollLeft >= track.scrollWidth - track.clientWidth - 2;

        return atEnd ? pages - 1 : Math.min(Math.round(track.scrollLeft / (step() * perPage)), pages - 1);
    };

    const goTo = (page) => track.scrollTo({
        left: page * perPage * step(),
        behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
    });

    const update = () => {
        const page = current();

        prev.disabled = page === 0;
        next.disabled = page === pages - 1;
        [...dots.children].forEach((dot, index) => dot.setAttribute('aria-current', index === page));
    };

    // One dot is one screen of cards, so their number depends on the width.
    const layout = () => {
        const gap = parseFloat(getComputedStyle(track).columnGap) || 0;

        perPage = Math.max(1, Math.floor((track.clientWidth + gap + 1) / step()));
        pages = Math.ceil(track.children.length / perPage);
        prev.hidden = next.hidden = pages === 1;

        dots.replaceChildren(...Array.from({ length: pages === 1 ? 0 : pages }, (_, index) => {
            const dot = template.content.firstElementChild.cloneNode(true);
            dot.setAttribute('aria-label', `Strona ${index + 1} z ${pages}`);
            dot.addEventListener('click', () => goTo(index));

            return dot;
        }));

        update();
    };

    prev.addEventListener('click', () => goTo(current() - 1));
    next.addEventListener('click', () => goTo(current() + 1));
    track.addEventListener('scroll', update, { passive: true });
    new ResizeObserver(layout).observe(track);
});

const dialog = document.getElementById('guide-video');

if (dialog) {
    const video = dialog.querySelector('video');
    const error = dialog.querySelector('[data-error]');

    document.querySelectorAll('[data-video][href]').forEach((link) => {
        link.addEventListener('click', (event) => {
            // Keep "open in new tab" working.
            if (event.ctrlKey || event.metaKey || event.shiftKey) {
                return;
            }

            event.preventDefault();
            dialog.querySelector('#guide-video-title').textContent = link.dataset.title;
            dialog.querySelector('[data-description]').textContent = link.dataset.description;
            error.hidden = true;
            video.src = link.href;
            dialog.showModal();
            // The browser may block autoplay, the controls still work then.
            video.play().catch(() => {});
        });
    });

    video.addEventListener('error', () => (error.hidden = !video.hasAttribute('src')));

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog || event.target.closest('[data-close]')) {
            dialog.close();
        }
    });

    // Also runs after Escape. Removing the source stops the download too.
    dialog.addEventListener('close', () => {
        video.pause();
        video.removeAttribute('src');
        video.load();
    });
}
