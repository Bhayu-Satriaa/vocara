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

window.modalSedangTerbuka = () => !!document.querySelector('dialog.modal-app[open]');
window.sinkronKunciGulir = () => {
    document.documentElement.classList.toggle('modal-terbuka', window.modalSedangTerbuka());
};

// Modal <dialog class="modal-app">: buka lewat window.bukaModal('id') / [data-buka-modal="id"], tutup lewat [data-tutup-modal].
window.bukaModal = (id) => {
    const dialog = document.getElementById(id);
    if (dialog && typeof dialog.showModal === 'function' && !dialog.open) {
        dialog.showModal();
    }
    window.sinkronKunciGulir();
};
window.tutupModal = (id) => {
    const dialog = document.getElementById(id);
    if (!dialog?.open || dialog.dataset.menutup === '1') return;

    // Tanpa animasi untuk pengguna yang memilih reduced motion.
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        dialog.close();
        window.sinkronKunciGulir();
        return;
    }

    // Mainkan animasi keluar dulu, baru tutup <dialog>-nya.
    dialog.dataset.menutup = '1';
    dialog.classList.add('modal-menutup');
    let selesai = false;
    const akhiri = () => {
        if (selesai) return;
        selesai = true;
        dialog.classList.remove('modal-menutup');
        delete dialog.dataset.menutup;
        if (dialog.open) dialog.close();
        window.sinkronKunciGulir();
    };
    dialog.querySelector('.sheet-panel')?.addEventListener('animationend', akhiri, { once: true });
    setTimeout(akhiri, 260); // cadangan kalau animationend tidak terpanggil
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
        window.tutupModal(event.target.id);
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Enter' && event.key !== ' ') return;
    if (event.target.closest('button, a, input, select, textarea, label, form')) return;
    const buka = event.target.closest('[data-buka-modal]');
    if (!buka) return;
    event.preventDefault();
    window.bukaModal(buka.dataset.bukaModal);
});

// Jaga kunci gulir tetap sinkron jika dialog ditutup lewat cara native (mis. Esc/form).
document.addEventListener('close', (event) => {
    if (event.target.matches?.('dialog.modal-app')) window.sinkronKunciGulir();
}, true);

// Tombol Escape pada <dialog>: tahan dulu supaya animasi keluar bisa jalan.
document.addEventListener('cancel', (event) => {
    const dialog = event.target;
    if (dialog?.matches?.('dialog.modal-app') && dialog.open && !dialog.dataset.menutup) {
        event.preventDefault();
        window.tutupModal(dialog.id);
    }
}, true);

// Asterisk (*) field wajib: tersembunyi sampai pengguna mencoba menyimpan dalam keadaan kosong
// (validasi HTML5) atau server mengembalikan error validasi untuk field itu.
(() => {
    const bintangField = (field) => {
        if (!field) return null;
        if (field.id) {
            const dariFor = document.querySelector(`label[for="${CSS.escape(field.id)}"] .required-star`);
            if (dariFor) return dariFor;
        }
        return field.closest('label')?.querySelector('.required-star')
            || field.parentElement?.querySelector('.required-star')
            || null;
    };

    const tampil = (field) => { const b = bintangField(field); if (b) b.hidden = false; };
    const kosong = (field) => {
        if (field.type === 'checkbox' || field.type === 'radio') return field.required && !field.checked;
        return !String(field.value || '').trim();
    };

    // Browser memicu 'invalid' untuk field required yang kosong saat form dipaksa submit.
    document.addEventListener('invalid', (event) => {
        if (event.target.matches?.('input, select, textarea')) tampil(event.target);
    }, true);

    // Begitu field diisi, bintangnya disembunyikan lagi.
    const cekIsi = (event) => {
        const el = event.target;
        if (!el.matches?.('input, select, textarea')) return;
        const b = bintangField(el);
        if (b && !kosong(el)) b.hidden = true;
    };
    document.addEventListener('input', cekIsi, true);
    document.addEventListener('change', cekIsi, true);

    // Error validasi dari server (halaman redirect back): bintang muncul di field yang masih kosong.
    window.tandaiBintangErrorServer = (namaField = null) => {
        const daftar = namaField
            ? [namaField]
            : Array.from(document.querySelectorAll('.field-error')).map((err) => err.parentElement?.querySelector('[name]')?.getAttribute('name')).filter(Boolean);
        daftar.forEach((nama) => {
            const field = document.querySelector(`[name="${CSS.escape(nama)}"]`);
            if (field && kosong(field)) tampil(field);
        });
    };
})();

// Baris/kartu dengan [data-buka-url] bisa diklik untuk membuka halaman detail.
(() => {
    const pemicu = (el) => el?.closest?.('[data-buka-url]');
    const interaktif = (el) => el?.closest?.('button, a, input, select, textarea, label, form');
    const buka = (el) => {
        const url = el?.dataset?.bukaUrl;
        if (url) window.location.href = url;
    };

    document.addEventListener('click', (e) => {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        const el = pemicu(e.target);
        if (!el) return;
        const i = interaktif(e.target);
        if (i && i !== el) return;
        buka(el);
    });

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Enter' && e.key !== ' ') return;
        if (e.target.closest('button, a, input, select, textarea, label, form')) return;
        const el = pemicu(e.target);
        if (!el) return;
        e.preventDefault();
        buka(el);
    });
})();

// Toast flash global ([data-toast]): animasi masuk, tampil beberapa detik, lalu animasi keluar.
(() => {
    document.querySelectorAll('[data-toast]').forEach((toast) => {
        let sudah = false;
        const lepas = () => {
            toast.remove();
        };
        const tutup = () => {
            if (sudah || !toast.isConnected) return;
            sudah = true;
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                lepas();
                return;
            }
            toast.classList.remove('toast-masuk');
            // Paksa reflow supaya animasi keluar pasti berjalan walau masuk belum selesai.
            void toast.offsetWidth;
            toast.classList.add('toast-keluar');
            let selesai = false;
            const akhiri = () => {
                if (selesai) return;
                selesai = true;
                lepas();
            };
            toast.addEventListener('animationend', akhiri, { once: true });
            setTimeout(akhiri, 320); // cadangan kalau animationend tidak terpanggil
        };
        toast.querySelector('[data-tutup-toast]')?.addEventListener('click', tutup);
        setTimeout(tutup, Number(toast.dataset.toastDurasi) || 4000);
    });
})();
