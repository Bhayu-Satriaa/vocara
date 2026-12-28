<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Layar Ruang Tunggu — Vocara</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>html { scrollbar-gutter: auto !important; }</style>
</head>
<body class="min-h-screen bg-canvas font-sans text-ink antialiased selection:bg-primary selection:text-white">
    @php
        $dipanggil = $snapshot['dipanggil'] ?? null;
        $berikutnya = $snapshot['berikutnya'] ?? [];
        $ringkasan = $snapshot['ringkasan'] ?? ['menunggu' => 0, 'diperiksa' => 0, 'selesai' => 0];
    @endphp

    <div class="mx-auto flex min-h-screen w-full max-w-[1920px] flex-col items-center gap-6 px-4 py-5 sm:px-8 lg:px-12 xl:px-16 2xl:px-[200px] 2xl:py-[28px]">
        {{-- Header --}}
        <header class="flex w-full shrink-0 flex-wrap items-center justify-between gap-4 rounded-[14px] border border-line bg-surface px-6 py-4 shadow-[0_1px_2px_rgba(16,24,40,.04)]">
            <div class="flex items-center gap-3.5">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-[12px] bg-primary text-white">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M12 4v16M4 12h16"/></svg>
                </span>
                <div class="flex flex-col gap-0.5">
                    <h1 class="text-[24px] leading-[1.25] font-bold tracking-[-0.5px] text-ink">Vocara</h1>
                    <p class="text-[14px] leading-[1.5] font-medium text-muted">Layar Antrean Ruang Tunggu</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-4 lg:gap-6">
                <span class="inline-flex items-center gap-2 rounded-full bg-green-soft px-[14px] py-1.5 text-[13px] leading-[1.4] font-semibold text-green-ink">
                    <span class="h-2 w-2 rounded-full bg-green-ink"></span>
                    <span>Live &middot;</span>
                    <span id="waktu-update" class="font-mono font-bold tabular-nums">{{ $snapshot['diperbarui'] ?? now()->format('H:i:s') }}</span>
                </span>

                <div class="flex flex-col items-end text-right">
                    <p id="jam-sekarang" class="font-mono text-[30px] leading-[1.15] font-bold tracking-[-1px] tabular-nums text-ink">--:--:--</p>
                    <p id="tanggal-sekarang" class="text-[13px] leading-[1.4] font-medium text-muted"></p>
                </div>

                <button type="button" id="btn-fullscreen"
                        class="inline-flex h-[38px] items-center justify-center gap-2 rounded-[8px] border border-line bg-surface px-[14px] text-[13px] leading-[1.4] font-semibold text-ink transition-colors hover:bg-slate-50 max-sm:w-full">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3H5a2 2 0 0 0-2 2v3m18 0V5a2 2 0 0 0-2-2h-3m0 18h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3"/></svg>
                    Layar Penuh
                </button>
            </div>
        </header>

        {{-- Konten Utama --}}
        <main class="grid w-full flex-1 grid-cols-1 items-stretch gap-6 lg:grid-cols-[minmax(0,877fr)_minmax(0,619fr)]">
            {{-- Panel Sedang Dipanggil (Gradien Biru Vocara) --}}
            <section id="kartu-dipanggil"
                     class="relative flex flex-col items-center justify-between overflow-hidden rounded-[20px] p-6 text-white transition duration-300 sm:p-8 lg:p-11"
                     style="background-image: linear-gradient(128.6719435068189deg, #1d4ed8 0%, #3b82f6 71.429%); box-shadow: 0 22px 40px 0 rgba(29, 78, 216, 0.4);">
                <div class="flex w-full items-center justify-between gap-4">
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/20 px-4 py-1.5 text-[16px] leading-[1.4] font-semibold text-white">
                        <span class="h-2.5 w-2.5 rounded-full bg-white"></span>
                        Sedang Dipanggil
                    </span>
                    <span id="status-dipanggil"
                          class="rounded-full bg-surface px-4 py-1.5 text-[16px] leading-[1.4] font-semibold text-primary {{ $dipanggil ? '' : 'hidden' }}">
                        {{ $dipanggil['status'] ?? '' }}
                    </span>
                </div>

                <div class="flex flex-col items-center gap-3 text-center">
                    <p class="text-[20px] leading-[1.4] font-semibold text-white/85">Nomor Antrean</p>
                    <div id="nomor-dipanggil"
                         class="font-mono text-[84px] leading-none font-bold tracking-[-3px] tabular-nums text-white sm:text-[120px] xl:text-[160px] 2xl:text-[185px] 2xl:tracking-[-6px]">
                        {{ $dipanggil ? '#'.$dipanggil['nomor'] : '---' }}
                    </div>
                    <div class="flex flex-col items-center pt-4">
                        <div id="poli-dipanggil"
                             class="rounded-[14px] bg-white/15 px-5 py-3 text-2xl leading-[1.2] font-bold tracking-[-0.5px] text-white sm:px-8 sm:py-4 sm:text-[36px]">
                            {{ $dipanggil ? $dipanggil['poli'] : 'Menunggu panggilan berikutnya' }}
                        </div>
                    </div>
                </div>

                <p class="text-center text-[16px] leading-[1.5] font-medium text-white/80">
                    Mohon perhatikan nomor antrean dan poli tujuan Anda.
                </p>
            </section>

            {{-- Panel Antrean Berikutnya (Kartu Putih Vocara) --}}
            <section class="flex flex-col justify-between rounded-[16px] border border-line bg-surface p-6 shadow-[0_1px_2px_rgba(16,24,40,.04)] lg:px-8 lg:pt-8 lg:pb-[30px]">
                <div class="flex flex-1 flex-col">
                    <div class="flex shrink-0 flex-col">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex flex-col gap-1">
                                <h2 class="text-xl leading-[1.3] font-bold tracking-[-0.4px] text-ink lg:text-[24px]">Antrean Berikutnya</h2>
                                <p class="text-[13px] leading-[1.5] text-muted">Daftar nomor antrean yang menunggu dipanggil</p>
                            </div>
                            <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-amber-soft px-3 py-1 text-[13px] leading-[1.4] font-semibold text-amber-ink">
                                Menunggu: <span id="jumlah-menunggu" class="font-mono font-bold tabular-nums">{{ $ringkasan['menunggu'] }}</span>
                            </span>
                        </div>
                        <div class="mt-4 h-px w-full bg-line"></div>
                    </div>

                    <div id="daftar-berikutnya" class="flex flex-1 flex-col gap-2 pt-5">
                        @forelse ($berikutnya as $item)
                            <div class="flex shrink-0 items-center justify-between rounded-[12px] border border-line bg-slate-50 px-5 py-3">
                                <span class="font-mono text-[28px] leading-[1.1] font-bold tracking-[-1px] tabular-nums text-primary sm:text-[36px]">#{{ $item['nomor'] }}</span>
                                <span class="truncate text-right text-[17px] leading-[1.3] font-semibold text-ink sm:text-[20px]">{{ $item['poli'] }}</span>
                            </div>
                        @empty
                            <div class="flex flex-1 items-center justify-center rounded-[12px] border border-line bg-slate-50 px-5 py-12 text-center">
                                <p class="text-[16px] leading-[1.5] font-medium text-muted">Belum ada antrean menunggu.</p>
                            </div>
                        @endforelse
                    </div>
                </div>

                {{-- Ringkasan Angka Hari Ini --}}
                <div class="mt-6 shrink-0 border-t border-line pt-5">
                    <div class="grid grid-cols-3 gap-3 text-center">
                        <div class="flex flex-col items-center gap-1 rounded-[12px] bg-amber-soft p-4">
                            <p class="text-[12px] leading-[1.4] font-semibold text-amber-ink">Menunggu</p>
                            <p id="stat-menunggu" class="font-mono text-[30px] leading-[1.2] font-bold tracking-[-0.5px] tabular-nums text-ink">{{ $ringkasan['menunggu'] }}</p>
                        </div>
                        <div class="flex flex-col items-center gap-1 rounded-[12px] bg-primary-soft p-4">
                            <p class="text-[12px] leading-[1.4] font-semibold text-primary">Diperiksa</p>
                            <p id="stat-diperiksa" class="font-mono text-[30px] leading-[1.2] font-bold tracking-[-0.5px] tabular-nums text-ink">{{ $ringkasan['diperiksa'] }}</p>
                        </div>
                        <div class="flex flex-col items-center gap-1 rounded-[12px] bg-green-soft p-4">
                            <p class="text-[12px] leading-[1.4] font-semibold text-green-ink">Selesai</p>
                            <p id="stat-selesai" class="font-mono text-[30px] leading-[1.2] font-bold tracking-[-0.5px] tabular-nums text-ink">{{ $ringkasan['selesai'] }}</p>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        {{-- Footer --}}
        <footer class="flex w-full shrink-0 items-center justify-between text-[13px] leading-[1.4] font-medium text-muted">
            <span>Vocara</span>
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
                const dua = (n) => String(n).padStart(2, '0');
                const jam = `${dua(now.getHours())}:${dua(now.getMinutes())}:${dua(now.getSeconds())}`;
                elJam.textContent = jam;
                if (elWaktuUpdate) elWaktuUpdate.textContent = jam;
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
                        '<div class="flex flex-1 items-center justify-center rounded-[12px] border border-line bg-slate-50 px-5 py-12 text-center">' +
                        '<p class="text-[16px] leading-[1.5] font-medium text-muted">Belum ada antrean menunggu.</p>' +
                        '</div>';
                    return;
                }

                elDaftarBerikutnya.innerHTML = '';
                items.forEach((item) => {
                    const row = document.createElement('div');
                    row.className = 'flex shrink-0 items-center justify-between rounded-[12px] border border-line bg-slate-50 px-5 py-3';

                    const nomor = document.createElement('span');
                    nomor.className = 'font-mono text-[28px] leading-[1.1] font-bold tracking-[-1px] tabular-nums text-primary sm:text-[36px]';
                    nomor.textContent = '#' + item.nomor;

                    const poli = document.createElement('span');
                    poli.className = 'truncate text-right text-[17px] leading-[1.3] font-semibold text-ink sm:text-[20px]';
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
