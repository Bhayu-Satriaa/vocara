@extends('layouts.app')

@section('judul', 'Panggil Antrean')

@section('isi')
    <div class="mb-5">
        <h1 class="page-title">Panggil Antrean</h1>
        <p class="page-sub">Panggil pasien dengan suara otomatis sesuai nomor antrean.</p>
    </div>

    <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_340px]">
        <div class="space-y-4">
            {{-- Sedang dipanggil --}}
            <section class="card p-5 lg:p-6">
                <p class="text-[11px] font-semibold text-primary">Sedang dipanggil</p>
                @if ($sedang)
                    <p class="mt-2 text-[34px] leading-[1.1] font-bold tracking-[-2px] text-ink">{{ $sedang->no_antrian ? '#'.$sedang->no_antrian : '—' }}</p>
                    <p class="mt-1 text-[14px] font-semibold text-ink">{{ $sedang->patient?->nama_lengkap ?? 'Pasien' }} · {{ $sedang->poli?->nama ?? 'Poli' }}</p>
                    <p class="mt-1 text-[13px] text-muted">Panggilan diputar otomatis lewat pengeras suara.</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <button type="button" class="btn-secondary btn-sm" data-ulang="{{ $sedang->id }}"
                                data-suara-url="{{ route('petugas.antrean.suara', $sedang) }}"
                                data-teks="Nomor antrean {{ $sedang->no_antrian ?? '-' }}, atas nama {{ $sedang->patient?->nama_lengkap ?? 'pasien' }}, silakan menuju {{ $sedang->poli?->nama ?? 'ruang pemeriksaan' }}.">
                            Ulangi panggilan
                        </button>
                        @if ($siap->isNotEmpty())
                            @php $berikut = $siap->first(); @endphp
                            <button type="button" class="btn-primary btn-sm"
                                    data-panggil="{{ $berikut->id }}"
                                    data-suara-url="{{ route('petugas.antrean.suara', $berikut) }}"
                                    data-teks="Nomor antrean {{ $berikut->no_antrian ?? '-' }}, atas nama {{ $berikut->patient?->nama_lengkap ?? 'pasien' }}, silakan menuju {{ $berikut->poli?->nama ?? 'ruang pemeriksaan' }}.">
                                Panggil berikutnya
                            </button>
                        @endif
                    </div>
                @else
                    <p class="mt-2 text-[14px] font-semibold text-ink">Belum ada antrean yang dipanggil hari ini.</p>
                    <p class="mt-1 text-[13px] text-muted">Pilih pasien dari antrean siap dipanggil di bawah.</p>
                @endif
            </section>

            {{-- Antrean siap dipanggil --}}
            <section class="card-lg p-5 lg:p-6">
                <h2 class="section-title mb-3">Antrean siap dipanggil</h2>
                @forelse ($siap as $v)
                    <div class="flex items-center justify-between gap-3 border-b border-line-soft py-3 first:pt-0 last:border-0 last:pb-0">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[10px] bg-primary-soft text-[12px] font-bold text-primary">#{{ $v->no_antrian ?? '-' }}</span>
                            <div class="min-w-0">
                                <p class="truncate text-[14px] font-semibold text-ink">{{ $v->patient?->nama_lengkap ?? 'Pasien' }}</p>
                                <p class="truncate text-[12px] text-muted">{{ $v->poli?->nama ?? '—' }}@if ($v->doctor?->user?->name) · {{ $v->doctor->user->name }}@endif</p>
                            </div>
                        </div>
                        <button type="button" class="btn-primary btn-sm"
                                data-panggil="{{ $v->id }}"
                                data-suara-url="{{ route('petugas.antrean.suara', $v) }}"
                                data-teks="Nomor antrean {{ $v->no_antrian ?? '-' }}, atas nama {{ $v->patient?->nama_lengkap ?? 'pasien' }}, silakan menuju {{ $v->poli?->nama ?? 'ruang pemeriksaan' }}.">
                            Panggil
                        </button>
                    </div>
                @empty
                    <p class="text-[13px] text-muted">Tidak ada antrean berstatus menunggu saat ini.</p>
                @endforelse
            </section>
        </div>

        {{-- Pengaturan suara --}}
        <section class="card p-5">
            <h2 class="section-title">Pengaturan suara</h2>
            <div class="mt-4 space-y-3">
                <label class="block">
                    <span class="label">Bahasa</span>
                    <select id="suara-bahasa" class="input h-[38px]">
                        <option value="id-ID" selected>Bahasa Indonesia</option>
                        <option value="en-US">English</option>
                    </select>
                </label>
                <label class="block">
                    <span class="label">Suara</span>
                    <select id="suara-jenis" class="input h-[38px]">
                        <option value="perempuan" selected>Perempuan</option>
                        <option value="laki">Laki-laki</option>
                    </select>
                </label>
                <label class="flex cursor-pointer items-start gap-2.5 rounded-[10px] border border-line-soft bg-slate-50 p-3">
                    <input type="checkbox" id="suara-otomatis" checked class="mt-0.5 h-4 w-4 rounded border-line accent-primary">
                    <span>
                        <span class="block text-[13px] font-semibold text-ink">Panggilan otomatis</span>
                        <span class="block text-[12px] leading-[1.45] text-muted">TTS membacakan nomor antrean dan poli tujuan.</span>
                    </span>
                </label>
                <p class="text-[12px] leading-[1.45] text-faint">Suara native: Gemini TTS (Kore / Puck) lewat gateway 9Router. Kalau server suara tidak tersedia, otomatis kembali ke Web Speech API browser.</p>
            </div>
        </section>
    </div>

    @push('scripts')
        <script>
            (() => {
                const bahasa = document.getElementById('suara-bahasa');
                const jenis = document.getElementById('suara-jenis');
                const otomatis = document.getElementById('suara-otomatis');

                try {
                    const simpan = JSON.parse(localStorage.getItem('vocara.suara') || '{}');
                    if (simpan.bahasa) bahasa.value = simpan.bahasa;
                    if (simpan.jenis) jenis.value = simpan.jenis;
                    if (typeof simpan.otomatis === 'boolean') otomatis.checked = simpan.otomatis;
                } catch (e) {}

                [bahasa, jenis, otomatis].forEach((el) => el.addEventListener('change', () => {
                    localStorage.setItem('vocara.suara', JSON.stringify({ bahasa: bahasa.value, jenis: jenis.value, otomatis: otomatis.checked }));
                }));

                const pilihSuara = () => {
                    const daftar = window.speechSynthesis?.getVoices?.() || [];
                    const kandidat = daftar.filter((v) => v.lang && v.lang.startsWith(bahasa.value.slice(0, 2)));
                    const cocok = kandidat.find((v) => jenis.value === 'perempuan' ? /perempuan|female|wanita|siti|damayanti/i.test(v.name) : /laki|male|pria|andika|ardi/i.test(v.name));
                    return cocok || kandidat[0] || null;
                };

                const suarakanBrowser = (teks) => new Promise((resolve) => {
                    if (!('speechSynthesis' in window)) return resolve();
                    window.speechSynthesis.cancel();
                    const u = new SpeechSynthesisUtterance(teks);
                    u.lang = bahasa.value;
                    const suara = pilihSuara();
                    if (suara) u.voice = suara;
                    u.rate = 0.95;
                    u.onend = resolve;
                    u.onerror = resolve;
                    window.speechSynthesis.speak(u);
                });

                // TTS native (Gemini TTS lewat 9Router). Gagal → cadangan Web Speech browser.
                // Audio di-prefetch saat hover/fokus + tombol pertama saat load supaya play()
                // bisa dipanggil langsung di dalam gestur klik (tidak diblokir autoplay policy).
                const janjiAudio = new Map();
                const urlSiap = new Map();

                const urlSuara = (btn) => {
                    const dasar = btn?.dataset?.suaraUrl;
                    return dasar ? `${dasar}?jenis=${encodeURIComponent(jenis.value)}` : '';
                };

                const ambilAudio = (url) => {
                    if (!url) return Promise.reject(new Error('url kosong'));
                    if (!janjiAudio.has(url)) {
                        const janji = fetch(url, { headers: { 'Accept': 'audio/mpeg' } })
                            .then((jawab) => {
                                if (!jawab.ok) throw new Error('tts native gagal');
                                return jawab.blob();
                            })
                            .then((blob) => {
                                const alamat = URL.createObjectURL(blob);
                                urlSiap.set(url, alamat);
                                return alamat;
                            })
                            .catch((e) => {
                                janjiAudio.delete(url);
                                throw e;
                            });
                        janjiAudio.set(url, janji);
                    }
                    return janjiAudio.get(url);
                };

                const prefetch = (btn) => {
                    const url = urlSuara(btn);
                    if (url) ambilAudio(url).catch(() => {});
                };

                const suarakan = async (url, teks) => {
                    if (url) {
                        try {
                            let alamat = urlSiap.get(url);
                            let audio;
                            if (alamat) {
                                audio = new Audio(alamat); // play sinkron di dalam gestur klik
                            } else {
                                alamat = await ambilAudio(url);
                                audio = new Audio(alamat);
                            }
                            await new Promise((resolve, reject) => {
                                audio.onended = resolve;
                                audio.onerror = reject;
                                audio.play().catch(reject);
                            });
                            return;
                        } catch (e) {}
                    }
                    await suarakanBrowser(teks);
                };

                const semuaTombol = Array.from(document.querySelectorAll('[data-ulang], [data-panggil]'));
                semuaTombol.slice(0, 2).forEach(prefetch);
                semuaTombol.forEach((btn) => {
                    btn.addEventListener('pointerenter', () => prefetch(btn));
                    btn.addEventListener('focus', () => prefetch(btn));
                });

                [bahasa, jenis].forEach((el) => el.addEventListener('change', () => {
                    janjiAudio.clear();
                    urlSiap.clear();
                    semuaTombol.slice(0, 2).forEach(prefetch);
                }));

                document.querySelectorAll('[data-ulang]').forEach((btn) => btn.addEventListener('click', () => suarakan(urlSuara(btn), btn.dataset.teks || '')));
                document.querySelectorAll('[data-panggil]').forEach((btn) => {
                    btn.addEventListener('click', async () => {
                        const teks = btn.dataset.teks || '';
                        const url = urlSuara(btn);
                        btn.disabled = true;
                        const catat = fetch(`/dashboard/antrean/${btn.dataset.panggil}/panggil`, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
                        }).catch(() => {});
                        if (otomatis.checked) {
                            btn.textContent = 'Menyiapkan suara…';
                            await suarakan(url, teks);
                        }
                        await catat;
                        window.location.reload();
                    });
                });
            })();
        </script>
    @endpush
@endsection
