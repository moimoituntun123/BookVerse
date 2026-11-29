const sidebar = document.getElementById('sidebar');
const shade = document.getElementById('shade');
const toggle = document.getElementById('menu-toggle');

export function setMenuOpen(open) {
    sidebar.classList.toggle('open', open);
    shade.classList.toggle('show', open);
    toggle.setAttribute('aria-expanded', String(open));
}

toggle.addEventListener('click', () => setMenuOpen(!sidebar.classList.contains('open')));
shade.addEventListener('click', () => setMenuOpen(false));
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && sidebar.classList.contains('open')) {
        setMenuOpen(false);
        toggle.focus();
    }
});
