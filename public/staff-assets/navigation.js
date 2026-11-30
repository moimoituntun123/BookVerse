const sidebar = document.getElementById('sidebar');
const shade = document.getElementById('mobile-shade');
const toggle = document.getElementById('menu-toggle');

export function setMenuOpen(open) {
    sidebar.classList.toggle('open', open);
    shade.classList.toggle('visible', open);
    toggle.setAttribute('aria-expanded', String(open));
}

toggle.addEventListener('click', () => setMenuOpen(!sidebar.classList.contains('open')));
shade.addEventListener('click', () => setMenuOpen(false));
