// Sidebar desktop mengecil (state dibaca layout sebelum paint; di sini hanya toggle).
document.querySelector('#toggle-sidebar')?.addEventListener('click', () => {
    const mengecil = document.documentElement.toggleAttribute('data-collapsed');
    localStorage.setItem('vocara.sidebar', mengecil ? 'collapsed' : 'full');
});

// Mobile (<1024px): sidebar jadi drawer 280px; rail collapse hanya untuk desktop.
const layarSempit = window.matchMedia('(max-width: 1023px)');
const backdropSidebar = document.querySelector('#backdrop-sidebar');

const setDrawer = (buka) => {
    document.documentElement.toggleAttribute('data-drawer', buka);
    document.querySelector('#buka-sidebar')?.setAttribute('aria-expanded', buka ? 'true' : 'false');
};

document.querySelector('#buka-sidebar')?.addEventListener('click', () => setDrawer(true));
document.querySelector('#tutup-sidebar')?.addEventListener('click', () => setDrawer(false));
backdropSidebar?.addEventListener('click', () => setDrawer(false));

const buangCollapseDiMobile = () => {
    if (layarSempit.matches) {
        document.documentElement.removeAttribute('data-collapsed');
        setDrawer(false);
    }
};
buangCollapseDiMobile();
layarSempit.addEventListener('change', buangCollapseDiMobile);

// Dropdown generik (profil, notifikasi): [data-dropdown] > [data-dropdown-tombol] + [data-dropdown-panel].
const tutupSemuaDropdown = (kecuali = null) => {
    document.querySelectorAll('[data-dropdown]').forEach((wrap) => {
        if (wrap === kecuali) return;
        const panel = wrap.querySelector(':scope > [data-dropdown-panel]');
        const tombol = wrap.querySelector(':scope > [data-dropdown-tombol]');
        if (panel) panel.dataset.open = 'false';
        if (tombol) tombol.setAttribute('aria-expanded', 'false');
    });
};

document.querySelectorAll('[data-dropdown]').forEach((wrap) => {
    const tombol = wrap.querySelector(':scope > [data-dropdown-tombol]');
    const panel = wrap.querySelector(':scope > [data-dropdown-panel]');
    if (!tombol || !panel) return;
    panel.dataset.open = panel.dataset.open || 'false';
    tombol.addEventListener('click', (event) => {
        event.stopPropagation();
        const terbuka = panel.dataset.open === 'true';
        tutupSemuaDropdown(wrap);
        panel.dataset.open = terbuka ? 'false' : 'true';
        tombol.setAttribute('aria-expanded', terbuka ? 'false' : 'true');
    });
    panel.addEventListener('click', (event) => event.stopPropagation());
});

document.addEventListener('click', () => tutupSemuaDropdown());
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        tutupSemuaDropdown();
        setDrawer(false);
    }
});

// Modal <dialog class="modal-app">: buka lewat window.bukaModal('id') / [data-buka-modal="id"], tutup lewat [data-tutup-modal].
window.bukaModal = (id) => {
    const dialog = document.getElementById(id);
    if (dialog && typeof dialog.showModal === 'function' && !dialog.open) {
        dialog.showModal();
    }
};
window.tutupModal = (id) => {
    const dialog = document.getElementById(id);
    if (dialog?.open) dialog.close();
};
document.addEventListener('click', (event) => {
    const buka = event.target.closest('[data-buka-modal]');
    if (buka) {
        event.preventDefault();
        window.bukaModal(buka.dataset.bukaModal);
        return;
    }
    const tutup = event.target.closest('[data-tutup-modal]');
    if (tutup) {
        event.preventDefault();
        window.tutupModal(tutup.dataset.tutupModal || tutup.closest('dialog')?.id);
        return;
    }
    if (event.target.matches?.('dialog.modal-app')) {
        event.target.close();
    }
});
