{{--
    Modal Detail Pasien (desain Figma 01a · Detail Pasien).
    Dipakai di halaman Data pasien admin dan halaman Antrean admin.
    Tombol pemicu: <button data-detail-pasien="{{ id }}" data-detail-url="{{ route('admin.pasien.show', $p) }}">
--}}
<dialog id="modal-detail-pasien" class="modal-app modal-center">
    <div class="sheet-panel sheet-panel-lg">
        <div class="mx-auto mb-3 h-1 w-9 rounded-full bg-slate-100 sm:hidden"></div>

        <div class="mb-4 flex items-start justify-between gap-3">
            <div class="min-w-0">
                <h2 class="text-[22px] leading-[1.3] font-bold tracking-[-0.4px] text-ink">Detail Pasien</h2>
                <p class="mt-0.5 text-[13px] leading-[1.45] text-muted" id="detail-sub">Profil lengkap, kartu QR, dan riwayat kunjungan pasien.</p>
            </div>
            <button type="button" data-tutup-modal="modal-detail-pasien" aria-label="Tutup"
                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-muted hover:text-ink">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </div>

        <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-[minmax(0,320px)_minmax(0,1fr)]">
            {{-- Kolom kiri: profil + kartu QR --}}
            <div class="space-y-4">
                <section class="rounded-[14px] border border-line bg-slate-50 p-4">
                    <div class="flex items-start gap-3">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-primary-soft text-[16px] font-bold text-primary" id="detail-inisial">—</span>
                        <div class="min-w-0">
                            <p class="text-[17px] leading-[1.3] font-bold tracking-[-0.3px] text-ink" id="detail-nama">—</p>
                            <p class="font-mono text-[12.5px] font-semibold text-primary" id="detail-rm">—</p>
                            <span class="pill-green mt-1.5" id="detail-badge">Terverifikasi</span>
                        </div>
                    </div>

                    <dl class="mt-4 space-y-2.5 text-[12.5px]">
                        @foreach ([
                            ['no_wa', 'No. WhatsApp'],
                            ['tgl_lahir', 'Tanggal lahir'],
                            ['jenis_kelamin', 'Jenis kelamin'],
                            ['golongan_darah', 'Golongan darah'],
                            ['alamat', 'Alamat'],
                            ['alergi', 'Alergi obat / makanan'],
                        ] as [$kunci, $label])
                            <div class="flex items-start justify-between gap-3">
                                <dt class="shrink-0 text-muted">{{ $label }}</dt>
                                <dd class="text-right font-medium text-ink" id="detail-{{ $kunci }}">—</dd>
                            </div>
                        @endforeach
                    </dl>

                    <div class="mt-4 flex flex-wrap gap-2">
                        <a href="#" id="detail-cetak" target="_blank" class="btn-secondary btn-sm">Cetak kartu</a>
                    </div>
                </section>

                <section class="rounded-[14px] border border-line bg-surface p-4">
                    <h3 class="text-[14px] font-semibold text-ink">Kartu QR</h3>
                    <div class="mt-3 flex justify-center rounded-[10px] border border-line bg-slate-50 p-3" id="detail-qr">
                        <span class="text-[12px] text-faint">Memuat QR...</span>
                    </div>
                    <p class="mt-3 text-[11.5px] font-semibold tracking-[.03em] text-muted uppercase">Token QR</p>
                    <p class="mt-0.5 font-mono text-[11.5px] break-all text-ink" id="detail-token">—</p>
                    <p class="mt-2 text-[11.5px] leading-[1.45] text-faint">Kartu QR bisa dicetak ulang kapan saja dari halaman ini.</p>
                </section>
            </div>

            {{-- Kolom kanan: ringkasan + riwayat kunjungan --}}
            <div class="space-y-4">
                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                    <div class="rounded-[12px] border border-line bg-surface p-3">
                        <p class="text-[11.5px] leading-[1.4] text-muted">Total kunjungan</p>
                        <p class="mt-0.5 text-[15px] font-bold text-ink" id="detail-total">—</p>
                    </div>
                    <div class="rounded-[12px] border border-line bg-surface p-3">
                        <p class="text-[11.5px] leading-[1.4] text-muted">Kunjungan terakhir</p>
                        <p class="mt-0.5 text-[15px] font-bold text-ink" id="detail-terakhir">—</p>
                    </div>
                    <div class="rounded-[12px] border border-line bg-surface p-3">
                        <p class="text-[11.5px] leading-[1.4] text-muted">Poli terakhir</p>
                        <p class="mt-0.5 text-[15px] font-bold text-ink" id="detail-poli">—</p>
                    </div>
                </div>

                <section class="rounded-[14px] border border-line bg-surface p-4">
                    <h3 class="mb-3 text-[14px] font-semibold text-ink">Riwayat kunjungan</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[420px] text-left">
                            <thead>
                                <tr class="text-[11.5px] text-muted">
                                    <th class="pb-2 font-medium">Tanggal</th>
                                    <th class="pb-2 font-medium">Poli &amp; dokter</th>
                                    <th class="pb-2 font-medium">Diagnosis</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line-soft text-[12.5px]" id="detail-riwayat">
                                <tr>
                                    <td colspan="3" class="py-5 text-center text-muted">Memuat riwayat...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>
    </div>
</dialog>

@push('scripts')
    <script>
        (() => {
            const modal = document.getElementById('modal-detail-pasien');
            if (!modal) return;

            const isi = (id, teks) => { const el = document.getElementById(id); if (el) el.textContent = teks ?? '—'; };
            const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

            const tampilkan = (d) => {
                isi('detail-sub', `Profil lengkap, kartu QR, dan riwayat kunjungan ${d.nama_lengkap}.`);
                isi('detail-inisial', d.inisial);
                isi('detail-nama', d.nama_lengkap);
                isi('detail-rm', d.no_rm ? `RM ${d.no_rm}` : 'Belum ada RM');
                const badge = document.getElementById('detail-badge');
                badge.textContent = d.terverifikasi ? 'Terverifikasi' : 'Belum verifikasi';
                badge.className = d.terverifikasi ? 'pill-green mt-1.5' : 'pill-amber mt-1.5';
                isi('detail-no_wa', d.no_wa);
                isi('detail-tgl_lahir', d.tgl_lahir);
                isi('detail-jenis_kelamin', d.jenis_kelamin);
                isi('detail-golongan_darah', d.golongan_darah);
                isi('detail-alamat', d.alamat);
                isi('detail-alergi', d.alergi);
                document.getElementById('detail-cetak').href = d.cetak_url;
                document.getElementById('detail-qr').innerHTML = d.qr_svg;
                isi('detail-token', d.qr_token || '—');
                isi('detail-total', `${d.statistik.total_kunjungan} kali`);
                isi('detail-terakhir', d.statistik.kunjungan_terakhir);
                isi('detail-poli', d.statistik.poli_terakhir);

                const tbody = document.getElementById('detail-riwayat');
                tbody.innerHTML = d.riwayat.length
                    ? d.riwayat.map((r) => `
                        <tr>
                            <td class="py-2.5 pr-2 align-top font-medium text-ink whitespace-nowrap">${esc(r.tanggal)}</td>
                            <td class="py-2.5 pr-2 align-top text-muted">${esc(r.poli)} · ${esc(r.dokter)}</td>
                            <td class="py-2.5 align-top text-ink">${esc(r.diagnosis)}</td>
                        </tr>`).join('')
                    : '<tr><td colspan="3" class="py-6 text-center text-[12.5px] text-muted">Belum ada riwayat kunjungan.</td></tr>';
            };

            document.addEventListener('click', async (e) => {
                const btn = e.target.closest('[data-detail-pasien]');
                if (!btn) return;
                // Klik tombol/link aksi di dalam baris tidak boleh ikut membuka detail.
                const interaktif = e.target.closest('button, a, input, select, textarea, label, form');
                if (interaktif && interaktif !== btn) return;
                const url = btn.dataset.detailUrl || `/dashboard/pasien/${btn.dataset.detailPasien}/detail`;
                try {
                    const res = await fetch(`${url}?format=json`, { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) throw new Error('gagal');
                    tampilkan(await res.json());
                    window.bukaModal('modal-detail-pasien');
                } catch (err) {
                    alert('Detail pasien gagal dimuat. Coba lagi.');
                }
            });

            // Baris/kartu pasien bisa dibuka lewat keyboard (Enter / Spasi).
            document.addEventListener('keydown', (e) => {
                if (e.key !== 'Enter' && e.key !== ' ') return;
                if (e.target.closest('button, a, input, select, textarea, label, form')) return;
                const el = e.target.closest?.('[data-detail-pasien]');
                if (!el) return;
                e.preventDefault();
                el.click();
            });
        })();
    </script>
@endpush
