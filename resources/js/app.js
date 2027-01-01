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
