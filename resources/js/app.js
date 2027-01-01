/*
 * FestiFondo — JavaScript común a todas las páginas (lo carga <x-layout.document>).
 *
 * Usa atributos data-* en lugar de onclick="..." para que el HTML no dependa
 * de funciones globales:
 *   data-ff-dropdown      → botón que abre/cierra un .ff-dropdown del header
 *   data-ff-menu-toggle   → botón ☰ que abre/cierra el menú lateral (celular/tablet)
 *   data-ff-menu-close    → cierra el menú lateral (botón ✕ y fondo oscuro)
 */

const DESKTOP = window.matchMedia('(min-width: 1024px)');

// ── Menú desplegable del header ─────────────────────────────────────────────

function closeDropdowns(except = null) {
    document.querySelectorAll('.ff-dropdown.open').forEach((dd) => {
        if (dd === except) return;
        dd.classList.remove('open');
        dd.querySelector('[data-ff-dropdown]')?.setAttribute('aria-expanded', 'false');
    });
}

function toggleDropdown(button) {
    const dropdown = button.closest('.ff-dropdown');
    const willOpen = !dropdown.classList.contains('open');
    closeDropdowns(dropdown);
    dropdown.classList.toggle('open', willOpen);
    button.setAttribute('aria-expanded', String(willOpen));
}

// ── Menú lateral (celular/tablet) ───────────────────────────────────────────

function isMenuOpen() {
    return document.body.classList.contains('ff-menu-open');
}

function setMenu(open) {
    document.body.classList.toggle('ff-menu-open', open);
    document.querySelectorAll('[data-ff-menu-toggle]').forEach((btn) => {
        btn.setAttribute('aria-expanded', String(open));
        btn.setAttribute('aria-label', open ? 'Cerrar menú' : 'Abrir menú');
    });
    if (open) {
        document.querySelector('#ff-sidebar [data-ff-menu-close]')?.focus();
    }
}

// ── Eventos ─────────────────────────────────────────────────────────────────

document.addEventListener('click', (event) => {
    const target = event.target;

    const dropdownBtn = target.closest('[data-ff-dropdown]');
    if (dropdownBtn) {
        toggleDropdown(dropdownBtn);
        return;
    }
    if (!target.closest('.ff-dropdown')) {
        closeDropdowns();
    }

    if (target.closest('[data-ff-menu-toggle]')) {
        setMenu(!isMenuOpen());
    } else if (target.closest('[data-ff-menu-close]')) {
        setMenu(false);
    } else if (isMenuOpen() && target.closest('#ff-sidebar a')) {
        setMenu(false); // al elegir un enlace, se cierra el menú
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    closeDropdowns();
    if (isMenuOpen()) {
        setMenu(false);
        document.querySelector('[data-ff-menu-toggle]')?.focus();
    }
    document.querySelectorAll('.ff-modal-backdrop').forEach((modal) => {
        if (modal.style.display === 'flex') {
            modal.style.display = 'none';
        }
    });
});

// Si se agranda la ventana a escritorio con el menú abierto, se cierra.
DESKTOP.addEventListener('change', (event) => {
    if (event.matches) setMenu(false);
});
