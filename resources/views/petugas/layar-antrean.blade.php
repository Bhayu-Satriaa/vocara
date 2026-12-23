<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Layar Ruang Tunggu — Vocara</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-canvas font-sans text-ink antialiased selection:bg-primary selection:text-white">
    @php
        $dipanggil = $snapshot['dipanggil'] ?? null;
        $berikutnya = $snapshot['berikutnya'] ?? [];
        $ringkasan = $snapshot['ringkasan'] ?? ['menunggu' => 0, 'diperiksa' => 0, 'selesai' => 0];
    @endphp

    <div class="mx-auto flex min-h-screen max-w-[1600px] flex-col justify-between px-6 py-5 lg:px-10 lg:py-7">
        {{-- Header --}}
        <header class="card flex flex-wrap items-center justify-between gap-4 px-6 py-4">
            <div class="flex items-center gap-3.5">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-[12px] bg-primary text-white shadow-[0_8px_18px_-8px_rgba(29,78,216,0.6)]">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M12 4v16M4 12h16"/></svg>
                </span>
                <div>
                    <h1 class="text-xl font-bold tracking-[-0.4px] text-ink lg:text-2xl">Vocara</h1>
                    <p class="text-[13px] font-medium text-muted lg:text-sm">Layar Antrean Ruang Tunggu &middot; Sistem Klinik Kesehatan</p>
                </div>
            </div>

            <div class="flex items-center gap-4 lg:gap-6">
                <span class="inline-flex items-center gap-2 rounded-full bg-green-soft px-3.5 py-1.5 text-xs font-semibold text-green-ink lg:text-[13px]">
                    <span class="h-2 w-2 animate-pulse rounded-full bg-green-ink"></span>
                    <span>Live &middot; <span id="waktu-update" class="font-mono">{{ $snapshot['diperbarui'] ?? now()->format('H:i:s') }}</span></span>
                </span>

                <div class="text-right">
                    <p id="jam-sekarang" class="font-mono text-2xl font-bold tracking-[-0.5px] tabular-nums text-ink lg:text-3xl">--:--:--</p>
                    <p id="tanggal-sekarang" class="text-xs font-medium text-muted lg:text-[13px]"></p>
                </div>

                <button type="button" id="btn-fullscreen" class="btn-secondary" title="Mode layar penuh">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3H5a2 2 0 0 0-2 2v3m18 0V5a2 2 0 0 0-2-2h-3m0 18h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3"/></svg>
                    <span class="max-sm:hidden">Layar Penuh</span>
                </button>
            </div>
        </header>

        {{-- Konten Utama --}}
        <main class="my-5 grid flex-1 grid-cols-1 gap-6 lg:my-6 lg:grid-cols-12">
            {{-- Panel Sedang Dipanggil (Gradien Biru Vocara) --}}
            <section id="kartu-dipanggil"
                     class="relative flex flex-col justify-between overflow-hidden rounded-[20px] p-8 text-white transition duration-300 lg:col-span-7 lg:p-11"
                     style="background-image: linear-gradient(135deg, #1d4ed8, #3b82f6); box-shadow: 0 22px 40px -20px rgba(29, 78, 216, 0.55);">
                <div class="flex items-center justify-between gap-4">
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/20 px-4 py-1.5 text-sm font-semibold text-white backdrop-blur-xs lg:text-base">
                        <span class="h-2.5 w-2.5 rounded-full bg-white"></span>
                        Sedang Dipanggil
                    </span>
                    <span id="status-dipanggil"
                          class="rounded-full bg-surface px-4 py-1.5 text-sm font-semibold text-primary lg:text-base {{ $dipanggil ? '' : 'hidden' }}">
                        {{ $dipanggil['status'] ?? '' }}
                    </span>
                </div>

                <div class="my-auto flex flex-col items-center justify-center py-8 text-center">
                    <p class="text-base font-semibold text-white/85 lg:text-xl">Nomor Antrean</p>
                    <div id="nomor-dipanggil"
                         class="mt-3 font-mono text-[110px] leading-none font-bold tracking-[-4px] tabular-nums text-white sm:text-[145px] lg:text-[185px]">
                        {{ $dipanggil ? '#' . $dipanggil['nomor'] : '---' }}
                    </div>
                    <div id="poli-dipanggil"
                         class="mt-7 rounded-[14px] bg-white/15 px-8 py-4 text-2xl font-bold tracking-[-0.4px] text-white backdrop-blur-xs lg:text-4xl">
                        {{ $dipanggil ? $dipanggil['poli'] : 'Menunggu panggilan berikutnya' }}
                    </div>
                </div>

                <p class="text-center text-sm font-medium text-white/80 lg:text-base">
                    Mohon perhatikan nomor antrean dan poli tujuan Anda.
                </p>
            </section>

            {{-- Panel Antrean Berikutnya (Kartu Putih Vocara) --}}
            <section class="card-lg flex flex-col justify-between p-6 lg:col-span-5 lg:p-8">
                <div>
                    <div class="flex items-center justify-between gap-3 border-b border-line pb-4">
                        <div>
                            <h2 class="text-xl font-bold tracking-[-0.4px] text-ink lg:text-2xl">Antrean Berikutnya</h2>
                            <p class="mt-0.5 text-[13px] text-muted">Daftar nomor antrean yang menunggu dipanggil</p>
                        </div>
                        <span class="rounded-full bg-amber-soft px-3 py-1 text-xs font-semibold text-amber-ink lg:text-[13px]">
                            Menunggu: <span id="jumlah-menunggu" class="font-mono">{{ $ringkasan['menunggu'] }}</span>
                        </span>
                    </div>

                    <div id="daftar-berikutnya" class="mt-5 space-y-3">
                        @forelse ($berikutnya as $item)
                            <div class="flex items-center justify-between gap-4 rounded-[12px] border border-line bg-slate-50 px-5 py-3.5">
                                <span class="font-mono text-3xl font-bold tracking-[-1px] tabular-nums text-primary lg:text-4xl">
                                    #{{ $item['nomor'] }}
                                </span>
                                <span class="truncate text-right text-lg font-semibold tracking-[-0.2px] text-ink lg:text-xl">
                                    {{ $item['poli'] }}
                                </span>
                            </div>
                        @empty
                            <div class="rounded-[12px] border border-dashed border-line bg-slate-50 px-5 py-12 text-center">
                                <p class="text-base font-medium text-muted">Belum ada antrean menunggu.</p>
                            </div>
                        @endforelse
                    </div>
                </div>

                {{-- Ringkasan Angka Hari Ini --}}
                <div class="mt-6 grid grid-cols-3 gap-3 border-t border-line pt-5">
                    <div class="rounded-[12px] bg-amber-soft/70 p-4 text-center">
                        <p class="text-xs font-semibold text-amber-ink">Menunggu</p>
                        <p id="stat-menunggu" class="mt-1 font-mono text-2xl font-bold tabular-nums text-ink lg:text-3xl">{{ $ringkasan['menunggu'] }}</p>
                    </div>
                    <div class="rounded-[12px] bg-primary-soft p-4 text-center">
                        <p class="text-xs font-semibold text-primary">Diperiksa</p>
                        <p id="stat-diperiksa" class="mt-1 font-mono text-2xl font-bold tabular-nums text-ink lg:text-3xl">{{ $ringkasan['diperiksa'] }}</p>
                    </div>
                    <div class="rounded-[12px] bg-green-soft p-4 text-center">
                        <p class="text-xs font-semibold text-green-ink">Selesai</p>
                        <p id="stat-selesai" class="mt-1 font-mono text-2xl font-bold tabular-nums text-ink lg:text-3xl">{{ $ringkasan['selesai'] }}</p>
                    </div>
                </div>
            </section>
        </main>

        {{-- Footer --}}
        <footer class="flex flex-wrap items-center justify-between gap-2 px-1 text-xs font-medium text-muted lg:text-[13px]">
            <span>Vocara &mdash; Sistem Informasi Klinik Kesehatan</span>
            <span>Pembaruan otomatis setiap 4 detik</span>
        </footer>
    </div>

    <script>
        (function () {
            const dataUrl = @json(route('petugas.layar.data'));
            const elJam = document.getElementById('jam-sekarang');
            const elTanggal = document.getElementById('tanggal-sekarang');
            const elWaktuUpdate = document.getElementById('waktu-update');
            const elKartuDipanggil = document.getElementById('kartu-dipanggil');
            const elNomorDipanggil = document.getElementById('nomor-dipanggil');
            const elPoliDipanggil = document.getElementById('poli-dipanggil');
            const elStatusDipanggil = document.getElementById('status-dipanggil');
            const elDaftarBerikutnya = document.getElementById('daftar-berikutnya');
            const elJumlahMenunggu = document.getElementById('jumlah-menunggu');
            const elStatMenunggu = document.getElementById('stat-menunggu');
            const elStatDiperiksa = document.getElementById('stat-diperiksa');
            const elStatSelesai = document.getElementById('stat-selesai');
            const btnFullscreen = document.getElementById('btn-fullscreen');

            let lastNomor = @json($dipanggil ? $dipanggil['nomor'] : null);

            function updateJam() {
                const now = new Date();
                elJam.textContent = now.toLocaleTimeString('id-ID', { hour12: false });
                elTanggal.textContent = now.toLocaleDateString('id-ID', {
                    weekday: 'long',
                    day: 'numeric',
                    month: 'long',
                    year: 'numeric',
                });
            }

            function renderBerikutnya(items) {
                if (!items || items.length === 0) {
                    elDaftarBerikutnya.innerHTML =
                        '<div class="rounded-[12px] border border-dashed border-line bg-slate-50 px-5 py-12 text-center">' +
                        '<p class="text-base font-medium text-muted">Belum ada antrean menunggu.</p>' +
                        '</div>';
                    return;
                }

                elDaftarBerikutnya.innerHTML = '';
                items.forEach((item) => {
                    const row = document.createElement('div');
                    row.className = 'flex items-center justify-between gap-4 rounded-[12px] border border-line bg-slate-50 px-5 py-3.5';

                    const nomor = document.createElement('span');
                    nomor.className = 'font-mono text-3xl font-bold tracking-[-1px] tabular-nums text-primary lg:text-4xl';
                    nomor.textContent = '#' + item.nomor;

                    const poli = document.createElement('span');
                    poli.className = 'truncate text-right text-lg font-semibold tracking-[-0.2px] text-ink lg:text-xl';
                    poli.textContent = item.poli;

                    row.appendChild(nomor);
                    row.appendChild(poli);
                    elDaftarBerikutnya.appendChild(row);
                });
            }

            async function refreshAntrean() {
                try {
                    const res = await fetch(dataUrl, {
                        headers: { 'Accept': 'application/json' },
                        cache: 'no-store',
                    });
                    if (!res.ok) return;

                    const data = await res.json();
                    const dipanggil = data.dipanggil;

                    if (dipanggil) {
                        elNomorDipanggil.textContent = '#' + dipanggil.nomor;
                        elPoliDipanggil.textContent = dipanggil.poli;
                        elStatusDipanggil.textContent = dipanggil.status;
                        elStatusDipanggil.classList.remove('hidden');

                        if (lastNomor !== dipanggil.nomor) {
                            elKartuDipanggil.classList.add('ring-4', 'ring-primary-light');
                            setTimeout(() => elKartuDipanggil.classList.remove('ring-4', 'ring-primary-light'), 1800);
                            lastNomor = dipanggil.nomor;
                        }
                    } else {
                        elNomorDipanggil.textContent = '---';
                        elPoliDipanggil.textContent = 'Menunggu panggilan berikutnya';
                        elStatusDipanggil.classList.add('hidden');
                        lastNomor = null;
                    }

                    renderBerikutnya(data.berikutnya);

                    if (data.ringkasan) {
                        elJumlahMenunggu.textContent = data.ringkasan.menunggu ?? 0;
                        elStatMenunggu.textContent = data.ringkasan.menunggu ?? 0;
                        elStatDiperiksa.textContent = data.ringkasan.diperiksa ?? 0;
                        elStatSelesai.textContent = data.ringkasan.selesai ?? 0;
                    }

                    if (data.diperbarui) {
                        elWaktuUpdate.textContent = data.diperbarui;
                    }
                } catch (err) {
                    // Diamkan error jaringan sementara; polling berikutnya akan mencoba lagi.
                }
            }

            if (btnFullscreen) {
                btnFullscreen.addEventListener('click', () => {
                    if (!document.fullscreenElement) {
                        document.documentElement.requestFullscreen?.();
                    } else {
                        document.exitFullscreen?.();
                    }
                });
            }

            updateJam();
            setInterval(updateJam, 1000);
            setInterval(refreshAntrean, 4000);
        })();
    </script>
</body>
</html>
