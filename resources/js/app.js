// Phone and tablet menu
const sidebar = document.getElementById('sidebar');
const openButton = document.getElementById('menu-open');
const backdrop = document.getElementById('menu-backdrop');

if (sidebar && openButton && backdrop) {
    const setOpen = (open) => {
        sidebar.classList.toggle('max-lg:hidden', !open);
        backdrop.classList.toggle('hidden', !open);
        openButton.setAttribute('aria-expanded', String(open));
        (open ? sidebar.querySelector('a') : openButton).focus();
    };

    openButton.addEventListener('click', () => setOpen(true));
    backdrop.addEventListener('click', () => setOpen(false));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && openButton.getAttribute('aria-expanded') === 'true') {
            setOpen(false);
        }
    });
}

// Pages with live data reload themselves
const refresh = document.querySelector('[data-refresh]');

if (refresh) {
    let editing = false;
    document.addEventListener('input', () => { editing = true; });

    setInterval(() => {
        if (!document.hidden && !editing) {
            window.location.reload();
        }
    }, Number(refresh.dataset.refresh) * 1000);
}

// Show progress on slow buttons
document.querySelectorAll('form[data-busy]').forEach((form) => {
    form.addEventListener('submit', () => {
        const button = form.querySelector('button');
        button.textContent = form.dataset.busy;
        button.disabled = true;
    });
});
