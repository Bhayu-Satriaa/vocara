@extends('layouts.app')

@section('judul', 'Tanya Chatbot')

@section('isi')
    @php
        $labelStatus = fn ($status) => $status === 'booking' ? 'Booking' : 'Check-in';
        $warnaStatus = fn ($status) => $status === 'booking' ? 'pill-primary' : 'pill-green';
    @endphp

    <div class="mb-5">
        <h1 class="text-[18px] leading-[1.4] font-semibold tracking-[-0.5px] text-ink lg:text-[30px] lg:leading-[1.2] lg:font-bold lg:tracking-[-0.75px]">Tanya chatbot</h1>
        <p class="mt-1 text-[13px] leading-[1.45] text-muted lg:text-[14px] lg:leading-[1.5] lg:tracking-[-0.5px]">Tanya soal pendaftaran, kartu QR, jadwal, atau layanan klinik.</p>
    </div>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,1fr)_360px] lg:items-start lg:gap-5">
        <div class="flex min-w-0 flex-col gap-4">
            <section class="rounded-[14px] border border-line bg-surface p-4 shadow-[0_1px_2px_rgba(16,24,40,.04)] lg:rounded-[16px] lg:p-6">
                <div class="flex flex-col gap-2.5 lg:gap-3.5">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <p class="text-[14px] leading-[1.4] font-semibold text-ink lg:hidden">Asisten AI</p>
                            <p class="hidden text-[16px] leading-[1.4] font-semibold tracking-[-0.5px] text-ink lg:block">Tanya chatbot</p>
                            <span class="hidden h-[26px] items-center rounded-[8px] bg-primary-soft px-2.5 text-[12px] leading-[1.3] font-semibold text-primary lg:inline-flex">Asisten AI</span>
                        </div>
                        <form method="POST" action="{{ route('pasien.chat.baru') }}">
                            @csrf
                            <button type="submit"
                                    class="inline-flex h-[32px] items-center gap-1.5 rounded-[8px] border border-line bg-surface px-3 text-[12px] leading-[1.3] font-semibold text-ink hover:bg-slate-50 max-lg:h-auto max-lg:rounded-none max-lg:border-0 max-lg:bg-transparent max-lg:p-0 max-lg:text-[12.5px] max-lg:text-primary">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><path d="M21 3v6h-6"/></svg>
                                Percakapan baru
                            </button>
                        </form>
                    </div>

                    <div id="kotak-chat" class="max-h-96 space-y-2.5 overflow-x-hidden overflow-y-auto px-2">
                        @forelse ($pesan as $baris)
                            @if ($baris->pengirim === 'pengguna')
                                <div class="flex items-start justify-end">
                                    <div class="gelembung-pengguna chat-bubble min-w-0 max-w-[240px] break-words whitespace-pre-wrap rounded-[12px] bg-primary px-2.5 pt-2 pb-2.5 text-[13px] leading-[1.45] tracking-[-0.5px] text-white lg:max-w-[440px] lg:px-3.5 lg:pt-2.5 lg:pb-2.5 lg:text-[14px] lg:leading-[1.5]">{{ $baris->isi }}</div>
                                </div>
                            @else
                                <div class="flex items-start gap-1">
                                    <div class="gelembung-bot chat-bubble min-w-0 max-w-[240px] break-words whitespace-pre-wrap rounded-[12px] bg-slate-50 px-2.5 pt-2 pb-2.5 text-[13px] leading-[1.45] tracking-[-0.5px] text-ink lg:max-w-[440px] lg:border lg:border-line lg:px-3.5 lg:pt-2.5 lg:pb-2.5 lg:text-[14px] lg:leading-[1.5]">{{ $baris->isi }}</div>
                                    <button type="button"
                                            class="btn-baca inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-[8px] border border-line bg-surface text-muted hover:bg-slate-50 hover:text-ink"
                                            data-teks="{{ $baris->isi }}"
                                            title="Bacakan jawaban" aria-label="Bacakan jawaban">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 5 6 9H3v6h3l5 4V5z"/><path d="M15.5 8.5a5 5 0 0 1 0 7"/><path d="M18.5 5.5a9 9 0 0 1 0 13"/></svg>
                                    </button>
                                </div>
                            @endif
                        @empty
                            <p id="pesan-kosong" class="text-[13px] leading-[1.45] text-muted">Belum ada percakapan. Tulis pertanyaanmu di bawah.</p>
                        @endforelse
                    </div>

                    <form method="POST" action="{{ route('pasien.chat.kirim') }}" id="form-chat"
                          data-alir="{{ config('services.llm.chat_stream') ? route('pasien.chat.alir') : '' }}"
                          data-suara="{{ route('pasien.chat.suara') }}"
                          data-tts="{{ route('pasien.chat.tts') }}"
                          data-dengar="{{ route('pasien.chat.dengar') }}"
                          class="flex items-center gap-2 lg:gap-2.5">
                        @csrf
                        <div class="min-w-0 flex-1">
                            <label for="pesan" class="sr-only">Pertanyaan</label>
                            {{-- Textarea satu baris yang tumbuh ke bawah saat teks panjang, supaya
                                 tulisannya turun ke baris baru, bukan melebar ke samping. --}}
                            <textarea id="pesan" name="pesan" rows="1" maxlength="500" required
                                      class="block max-h-32 min-h-[42px] w-full resize-none overflow-y-auto rounded-[8px] border border-line bg-slate-50 px-3 py-2.5 text-[13.5px] leading-[1.4] text-ink placeholder:text-faint focus:border-primary focus:bg-surface focus:outline-none lg:text-[14px]"
                                      placeholder="Tulis pertanyaanmu...">{{ old('pesan') }}</textarea>
                            @error('pesan')
                                <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                        {{-- Tombol STT (bicara): tampil hanya kalau browser mendukung Web Speech API. --}}
                        <button type="button" id="tombol-mic" hidden
                                class="inline-flex h-[42px] w-[42px] shrink-0 items-center justify-center rounded-[8px] border border-line bg-surface text-muted hover:bg-slate-50 hover:text-ink"
                                title="Bicara ke chatbot" aria-label="Bicara ke chatbot" aria-pressed="false">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="2" width="6" height="11" rx="3"/><path d="M5 10a7 7 0 0 0 14 0"/><path d="M12 17v4"/><path d="M8 21h8"/></svg>
                        </button>
                        <button type="submit" id="tombol-kirim"
                                title="Kirim" aria-label="Kirim"
                                class="inline-flex h-[42px] w-[42px] shrink-0 items-center justify-center rounded-[8px] bg-primary text-white hover:bg-primary-hover disabled:opacity-50">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 2 11 13"/><path d="M22 2 15 22l-4-9-9-4Z"/></svg>
                        </button>
                    </form>
                    <p id="galat-suara" class="hidden text-xs text-danger"></p>
                    <p class="hidden text-[13px] leading-[1.45] text-muted lg:block">
                        Percakapan ini hanya berlaku untuk sesi login ini — keluar atau tekan
                        <strong class="font-semibold">Percakapan baru</strong> untuk mulai dari layar kosong. Riwayatnya tetap
                        tersimpan sebagai riwayat chatbot, bukan rekam medis.
                    </p>
                </div>
            </section>

            <p class="text-[12.5px] leading-[1.45] text-muted lg:hidden">
                Percakapan ini hanya berlaku untuk sesi login ini — keluar atau tekan
                <strong class="font-semibold">Percakapan baru</strong> untuk mulai dari layar kosong. Riwayatnya tetap
                tersimpan sebagai riwayat chatbot, bukan rekam medis.
            </p>
        </div>

        <div class="flex min-w-0 flex-col gap-4">
            <section id="panel-janji" class="rounded-[14px] border border-line bg-surface p-4 shadow-[0_1px_2px_rgba(16,24,40,.04)] lg:rounded-[16px] lg:p-5">
                <div class="flex flex-col gap-1 lg:gap-2.5">
                    @php
                        $satuJanji = $janji->count() === 1 ? $janji->first() : null;
                    @endphp
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-[14px] leading-[1.4] font-semibold text-ink lg:text-[16px]">Janji temu aktif</h2>
                        @if ($satuJanji)
                            <span class="{{ $warnaStatus($satuJanji->status) }} shrink-0 lg:hidden">{{ $labelStatus($satuJanji->status) }}</span>
                        @endif
                    </div>

                    @if (! $pasien)
                        <p class="text-[13px] leading-[1.45] text-muted">
                            Belum ada data diri. Lengkapi profil dulu supaya janji temu bisa dibuat.
                        </p>
                    @elseif (! $pasien->sudahTerverifikasi())
                        <p class="text-[13px] leading-[1.45] text-muted">
                            Data diri <strong class="font-semibold text-ink">{{ $pasien->nama_lengkap }}</strong> belum diverifikasi petugas. Tunjukkan
                            kartu QR di meja pendaftaran saat datang pertama kali — setelah itu chatbot bisa
                            membuatkan janji. Sementara ini chatbot hanya menjawab FAQ dan belum bisa membuat janji temu.
                        </p>
                    @elseif ($janji->isEmpty())
                        <p class="text-[13px] leading-[1.45] text-muted">
                            Belum ada janji. Contoh: "saya mau daftar ke dokter gigi besok pagi".
                        </p>
                    @else
                        @foreach ($janji as $baris)
                            <div class="{{ ! $loop->first ? 'border-t border-line-soft pt-2.5' : 'mt-1.5' }} lg:mt-0 lg:border-t lg:border-line-soft lg:pt-2.5 lg:first:mt-0 lg:first:border-t-0 lg:first:pt-0">
                                <div class="flex items-start justify-between gap-2">
                                    <p class="min-w-0 text-[13.5px] leading-[1.4] font-semibold text-ink lg:text-[14px] lg:leading-[1.5]">
                                        {{ $baris->doctor?->user?->name }} · {{ $baris->poli?->nama }}
                                    </p>
                                    @if ($janji->count() > 1)
                                        <span class="{{ $warnaStatus($baris->status) }} shrink-0 lg:hidden">{{ $labelStatus($baris->status) }}</span>
                                    @endif
                                </div>
                                <p class="mt-0.5 text-[12.5px] leading-[1.45] text-muted lg:text-[13px]">
                                    {{ $baris->tgl_kunjungan?->locale('id')->translatedFormat('D, j M Y') }} &middot; {{ str_replace(':', '.', substr((string) $baris->jam, 0, 5)) }}
                                </p>
                                <div class="mt-2.5 hidden lg:block">
                                    <span class="{{ $warnaStatus($baris->status) }}">{{ $labelStatus($baris->status) }}</span>
                                </div>
                            </div>
                        @endforeach
                    @endif
                </div>
            </section>

            <div class="flex flex-col gap-1 rounded-[14px] bg-amber-soft px-4 py-3.5 text-amber-ink lg:p-4">
                <p class="text-[13px] leading-[1.4] font-semibold lg:text-[14px] lg:leading-[1.5] lg:tracking-[-0.2px]">Informasi dari chatbot bukan pengganti pemeriksaan dokter.</p>
                <p class="text-[12.5px] leading-[1.45] lg:text-[13px]">Keluhan yang dirasa berat sebaiknya langsung disampaikan ke petugas atau dokter.</p>
            </div>
        </div>
    </div>

    <script>
        // Kirim pertanyaan lewat fetch + baca balasan mengalir (SSE) supaya:
        // 1) jawaban muncul bertahap (tidak menunggu selesai),
        // 2) penanda "sedang menyusun" tampil DI DALAM kotak chat, bukan spinner tab,
        // 3) halaman tidak dimuat ulang sehingga posisi scroll tidak melompat.
        (() => {
            const form = document.getElementById('form-chat');
            const input = document.getElementById('pesan');
            const kotak = document.getElementById('kotak-chat');

            if (!form || !input || !kotak || !window.fetch || !window.TextDecoder) {
                return; // browser lama: pakai jalur form biasa
            }

            const tombolKirim = document.getElementById('tombol-kirim');
            const tombolMic = document.getElementById('tombol-mic');
            const papanGalat = document.getElementById('galat-suara');
            const token = () => form.querySelector('input[name="_token"]').value;
            const suaraDidukung = 'speechSynthesis' in window;

            // === Log pemakaian suara (best effort: gagal log tidak mengganggu chat) ===
            const catatSuara = (tipe, teks, durasi) => {
                fetch(form.dataset.suara, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token(),
                    },
                    body: JSON.stringify({ tipe, teks, durasi_detik: durasi ?? null }),
                    keepalive: true,
                }).catch(() => {});
            };

            // === TTS: bacakan jawaban bot ===
            // Coba TTS native (Gemini TTS lewat 9Router); kalau gagal pakai Web Speech browser.
            const audioCache = new Map();

            const suarakanBrowser = (teks) => {
                if (!suaraDidukung || !teks) return;

                window.speechSynthesis.cancel();
                const u = new SpeechSynthesisUtterance(teks);
                u.lang = 'id-ID';
                u.rate = 0.95;

                const idVoice = window.speechSynthesis.getVoices()
                    .find((v) => v.lang === 'id-ID' || v.lang.startsWith('id'));
                if (idVoice) u.voice = idVoice;

                const mulai = Date.now();
                u.onend = () => catatSuara('tts', teks, Math.round((Date.now() - mulai) / 1000));
                window.speechSynthesis.speak(u);
            };

            const suarakan = async (teks) => {
                if (!teks) return;

                try {
                    let url = audioCache.get(teks);
                    if (!url) {
                        const jawab = await fetch(form.dataset.tts, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'audio/mpeg',
                                'X-CSRF-TOKEN': token(),
                            },
                            body: JSON.stringify({ teks }),
                        });
                        if (!jawab.ok) throw new Error('tts native gagal');
                        url = URL.createObjectURL(await jawab.blob());
                        audioCache.set(teks, url);
                        if (audioCache.size > 20) {
                            const [lama, alamat] = audioCache.entries().next().value;
                            URL.revokeObjectURL(alamat);
                            audioCache.delete(lama);
                        }
                    }

                    const audio = new Audio(url);
                    const mulai = Date.now();
                    await new Promise((resolve, reject) => {
                        audio.onended = () => {
                            catatSuara('tts', teks, Math.round((Date.now() - mulai) / 1000));
                            resolve();
                        };
                        audio.onerror = reject;
                        audio.play().catch(reject);
                    });
                    return;
                } catch (e) {}

                suarakanBrowser(teks);
            };

            // Satu listener untuk semua tombol bacakan (yang dirender server maupun yang baru).
            kotak.addEventListener('click', (e) => {
                const tombol = e.target.closest('.btn-baca');
                if (!tombol) return;
                suarakan(tombol.dataset.teks || tombol.previousElementSibling?.textContent || '');
            });

            const pasangTombolBaca = (isi) => {
                if (!isi || isi.parentElement.querySelector('.btn-baca')) return;

                const tombol = document.createElement('button');
                tombol.type = 'button';
                tombol.className = 'btn-baca inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-[8px] border border-line bg-surface text-muted hover:bg-slate-50 hover:text-ink';
                tombol.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 5 6 9H3v6h3l5 4V5z"/><path d="M15.5 8.5a5 5 0 0 1 0 7"/><path d="M18.5 5.5a9 9 0 0 1 0 13"/></svg>';
                tombol.title = 'Bacakan jawaban';
                tombol.setAttribute('aria-label', 'Bacakan jawaban');
                tombol.dataset.teks = isi.textContent;
                isi.parentElement.appendChild(tombol);
            };

            // Kotak pesan tumbuh KE BAWAH saat teks panjang (bukan melebar ke samping).
            const sesuaikanTinggi = () => {
                input.style.height = 'auto';
                input.style.height = Math.min(input.scrollHeight, 128) + 'px';
            };

            input.addEventListener('input', sesuaikanTinggi);
            sesuaikanTinggi();

            const labelAlat = {
                daftar_dokter: 'mencari dokter yang praktik',
                cek_jadwal: 'mengecek jam kosong',
                buat_janji: 'membuat janji',
                cek_janji: 'membaca janji aktif',
                batal_janji: 'membatalkan janji',
            };

            const gelembung = (pengirim, teks) => {
                const baris = document.createElement('div');
                baris.className = pengirim === 'pengguna' ? 'flex justify-end' : 'flex items-start gap-1';

                const isi = document.createElement('div');
                isi.className = pengirim === 'pengguna'
                    ? 'gelembung-pengguna chat-bubble min-w-0 max-w-[240px] break-words whitespace-pre-wrap rounded-[12px] bg-primary px-2.5 pt-2 pb-2.5 text-[13px] leading-[1.45] tracking-[-0.5px] text-white lg:max-w-[440px] lg:px-3.5 lg:pt-2.5 lg:pb-2.5 lg:text-[14px] lg:leading-[1.5]'
                    : 'gelembung-bot chat-bubble min-w-0 max-w-[240px] break-words whitespace-pre-wrap rounded-[12px] bg-slate-50 px-2.5 pt-2 pb-2.5 text-[13px] leading-[1.45] tracking-[-0.5px] text-ink lg:max-w-[440px] lg:border lg:border-line lg:px-3.5 lg:pt-2.5 lg:pb-2.5 lg:text-[14px] lg:leading-[1.5]';
                isi.textContent = teks;

                baris.appendChild(isi);
                kotak.appendChild(baris);

                return isi;
            };

            const hampirDiBawah = () => kotak.scrollHeight - kotak.scrollTop - kotak.clientHeight < 80;
            const keBawah = () => { kotak.scrollTop = kotak.scrollHeight; };

            const segarkanJanji = async (intent) => {
                if (intent !== 'buat_janji' && intent !== 'batal_janji') return;

                const panel = document.getElementById('panel-janji');
                if (!panel) return;

                const gulir = window.scrollY;
                const halaman = await fetch(window.location.href, { headers: { 'Accept': 'text/html' } });
                const dokumen = new DOMParser().parseFromString(await halaman.text(), 'text/html');
                const baru = dokumen.getElementById('panel-janji');

                if (baru) {
                    panel.innerHTML = baru.innerHTML;
                    window.scrollTo(0, gulir); // jangan melompat setelah panel diganti
                }
            };

            // Enter langsung mengirim; tombol ikon kirim tetap ada untuk yang suka klik.
            input.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    form.requestSubmit();
                }
            });

            let sibuk = false;

            const pesanGalat = async (jawab) => {
                try {
                    const data = await jawab.json();
                    return data.pesan || data.message || 'Maaf, jawaban belum bisa disusun. Coba tanyakan lagi.';
                } catch {
                    return 'Maaf, jawaban belum bisa disusun. Coba tanyakan lagi.';
                }
            };

            const kirimPesan = async (pesan, tipeInput) => {
                if (sibuk || pesan === '') return;

                sibuk = true;
                if (tombolKirim) tombolKirim.disabled = true;
                if (pengenal) pengenal.stop();
                if (sedangRekam) perekam?.stop();

                document.getElementById('pesan-kosong')?.remove();

                const dekatBawah = hampirDiBawah();

                gelembung('pengguna', pesan);
                input.value = '';
                sesuaikanTinggi();

                const tunggu = gelembung('bot', '');
                tunggu.innerHTML = '<span class="inline-flex items-center gap-1.5 text-muted">'
                    + '<span class="h-1.5 w-1.5 animate-bounce rounded-full bg-slate-400"></span>'
                    + '<span class="h-1.5 w-1.5 animate-bounce rounded-full bg-slate-400" style="animation-delay:.15s"></span>'
                    + '<span class="h-1.5 w-1.5 animate-bounce rounded-full bg-slate-400" style="animation-delay:.3s"></span>'
                    + '<span class="text-[12px]">menyusun jawaban…</span></span>';

                if (dekatBawah) keBawah();

                try {
                    const kepala = {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token(),
                    };
                    const badan = JSON.stringify({ pesan, tipe_input: tipeInput });

                    if (form.dataset.alir === '') {
                        // === Mode bawaan: satu permintaan JSON ===
                        // Terukur lebih cepat di 9Router lokal (1,5-2,2 dtk) daripada mode
                        // streaming (8-17 dtk), dan tetap tanpa muat ulang halaman.
                        const jawab = await fetch(form.action, {
                            method: 'POST',
                            headers: { ...kepala, 'Accept': 'application/json' },
                            body: badan,
                        });

                        if (jawab.status === 429) {
                            tunggu.textContent = await pesanGalat(jawab);
                            return;
                        }

                        if (!jawab.ok) throw new Error('jawaban tidak tersedia');

                        const data = await jawab.json();
                        tunggu.textContent = data.jawaban ?? '';

                        if (tunggu.textContent === '') {
                            tunggu.textContent = 'Maaf, jawaban belum bisa disusun. Coba tanyakan lagi.';
                        }

                        pasangTombolBaca(tunggu);
                        await segarkanJanji(data.intent);
                    } else {
                        // === Mode streaming (opsional: CHAT_STREAM=true) ===
                        const jawab = await fetch(form.dataset.alir, {
                            method: 'POST',
                            headers: { ...kepala, 'Accept': 'text/event-stream' },
                            body: badan,
                        });

                        if (jawab.status === 429) {
                            tunggu.textContent = await pesanGalat(jawab);
                            return;
                        }

                        if (!jawab.ok || !jawab.body) throw new Error('jalur streaming tidak tersedia');

                        const pembaca = jawab.body.getReader();
                        const dekoder = new TextDecoder();
                        let sisa = '';
                        let teks = '';
                        let sudahAdaTeks = false;
                        let intent = null;

                        while (true) {
                            const { value, done } = await pembaca.read();
                            if (done) break;

                            sisa += dekoder.decode(value, { stream: true });

                            const blok = sisa.split('\n\n');
                            sisa = blok.pop() ?? '';

                            for (const satuBlok of blok) {
                                for (const baris of satuBlok.split('\n')) {
                                    if (!baris.startsWith('data:')) continue;

                                    const muatan = baris.slice(5).trim();
                                    if (muatan === '' || muatan === '[DONE]') continue;

                                    let peristiwa;
                                    try {
                                        peristiwa = JSON.parse(muatan);
                                    } catch {
                                        continue;
                                    }

                                    if (peristiwa.delta) {
                                        if (!sudahAdaTeks) {
                                            tunggu.textContent = '';
                                            sudahAdaTeks = true;
                                        }

                                        teks += peristiwa.delta;
                                        tunggu.textContent = teks;

                                        if (dekatBawah) keBawah();
                                    } else if (peristiwa.alat) {
                                        tunggu.textContent = (labelAlat[peristiwa.alat] ?? 'memproses') + '…';
                                    } else if (peristiwa.selesai) {
                                        intent = peristiwa.intent;
                                    }
                                }
                            }
                        }

                        if (!sudahAdaTeks) {
                            tunggu.textContent = 'Maaf, jawaban belum bisa disusun. Coba tanyakan lagi.';
                        }

                        pasangTombolBaca(tunggu);
                        await segarkanJanji(intent);
                    }

                    // Input lewat suara → jawaban langsung dibacakan (auto-TTS).
                    if (tipeInput === 'suara') suarakan(tunggu.textContent);
                } catch (galat) {
                    if (tipeInput === 'suara') {
                        // Jangan jatuh ke submit form (form tidak mengirim tipe_input=suara).
                        tunggu.textContent = 'Maaf, jawaban belum bisa disusun. Coba tanyakan lagi.';
                    } else {
                        // Jalur biasa: halaman dimuat ulang (tetap berfungsi tanpa JS/streaming).
                        tunggu.remove();
                        form.submit();
                        return;
                    }
                } finally {
                    sibuk = false;
                    if (tombolKirim) tombolKirim.disabled = false;
                    if (dekatBawah) keBawah();
                    input.focus();
                }
            };

            form.addEventListener('submit', (e) => {
                const pesan = input.value.trim();
                if (pesan === '') return;

                e.preventDefault();
                kirimPesan(pesan, 'teks');
            });

            // === STT: tombol mikrofon bicara ke chatbot ===
            // Coba rekam suara → transkripsi native (9Router). Kalau MediaRecorder/izin gagal,
            // jatuh ke SpeechRecognition browser.
            const Pengenal = window.SpeechRecognition || window.webkitSpeechRecognition;
            const bisaRekam = !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia && window.MediaRecorder);
            let pengenal = null;
            let mendengar = false;
            let perekam = null;
            let potonganSuara = [];
            let aliranMic = null;
            let sedangRekam = false;

            const tampilGalatSuara = (pesan) => {
                if (!papanGalat) return;
                papanGalat.textContent = pesan;
                papanGalat.classList.remove('hidden');
            };

            const ikonMic = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="2" width="6" height="11" rx="3"/><path d="M5 10a7 7 0 0 0 14 0"/><path d="M12 17v4"/><path d="M8 21h8"/></svg>';
            const ikonStop = '<svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6" y="6" width="12" height="12" rx="2"/></svg>';
            const ikonMuat = '<svg class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-6.22-8.56"/></svg>';

            const aturTombolMic = (aktif, label) => {
                if (!tombolMic) return;
                tombolMic.innerHTML = aktif ? ikonStop : ikonMic;
                tombolMic.setAttribute('aria-pressed', aktif ? 'true' : 'false');
                tombolMic.title = aktif ? (label || 'Berhenti mendengar') : 'Bicara ke chatbot';
            };

            const selesaiDengar = () => {
                mendengar = false;
                if (tombolMic) tombolMic.disabled = false;
                aturTombolMic(false);
            };

            const mulaiDengarBrowser = () => {
                if (!Pengenal) {
                    tampilGalatSuara('Browser ini belum mendukung input suara. Ketik pertanyaanmu.');
                    return;
                }

                pengenal = new Pengenal();
                pengenal.lang = 'id-ID';
                pengenal.interimResults = false;
                pengenal.maxAlternatives = 1;

                pengenal.onstart = () => {
                    mendengar = true;
                    aturTombolMic(true, 'Berhenti mendengar');
                    papanGalat?.classList.add('hidden');
                };

                pengenal.onend = selesaiDengar;

                pengenal.onerror = (e) => {
                    if (e.error !== 'aborted' && e.error !== 'no-speech') {
                        tampilGalatSuara('Mikrofon tidak bisa dipakai. Pastikan izin mikrofon diberikan (butuh localhost/HTTPS).');
                    }
                };

                pengenal.onresult = (e) => {
                    const teks = (e.results[0]?.[0]?.transcript ?? '').trim();
                    if (teks === '') return;
                    catatSuara('stt', teks, null);
                    kirimPesan(teks, 'suara');
                };

                try {
                    pengenal.start();
                } catch {
                    selesaiDengar();
                }
            };

            const mulaiRekamNative = async () => {
                try {
                    aliranMic = await navigator.mediaDevices.getUserMedia({ audio: true });
                    potonganSuara = [];
                    perekam = new MediaRecorder(aliranMic);

                    perekam.ondataavailable = (e) => {
                        if (e.data && e.data.size > 0) potonganSuara.push(e.data);
                    };

                    perekam.onstop = async () => {
                        aliranMic?.getTracks().forEach((t) => t.stop());
                        aliranMic = null;
                        sedangRekam = false;
                        if (tombolMic) {
                            tombolMic.disabled = true;
                            tombolMic.innerHTML = ikonMuat;
                        }

                        let gagal = false;
                        try {
                            const blob = new Blob(potonganSuara, { type: perekam.mimeType || 'audio/webm' });
                            const data = new FormData();
                            data.append('audio', blob, 'suara.webm');
                            const jawab = await fetch(form.dataset.dengar, {
                                method: 'POST',
                                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token() },
                                body: data,
                            });
                            if (!jawab.ok) throw new Error('stt native gagal');
                            const hasil = await jawab.json();
                            const teks = (hasil.teks || '').trim();
                            if (teks === '') {
                                tampilGalatSuara('Suara tidak terbaca. Coba bicara lebih jelas.');
                            } else {
                                catatSuara('stt', teks, null);
                                kirimPesan(teks, 'suara');
                            }
                        } catch (e) {
                            gagal = true;
                        }

                        if (tombolMic) tombolMic.disabled = false;

                        // STT native gagal → cadangan Web Speech API browser.
                        if (gagal) {
                            mulaiDengarBrowser();
                        } else {
                            aturTombolMic(false);
                        }
                    };

                    perekam.start();
                    sedangRekam = true;
                    aturTombolMic(true, 'Berhenti merekam');
                    papanGalat?.classList.add('hidden');
                } catch (e) {
                    // Izin mikrofon ditolak / MediaRecorder gagal → coba Web Speech browser.
                    mulaiDengarBrowser();
                }
            };

            if ((bisaRekam || Pengenal) && tombolMic) {
                tombolMic.hidden = false;

                tombolMic.addEventListener('click', () => {
                    if (sedangRekam) {
                        perekam?.stop();
                        return;
                    }

                    if (mendengar) {
                        pengenal?.stop();
                        return;
                    }

                    if (bisaRekam) {
                        mulaiRekamNative();
                    } else {
                        mulaiDengarBrowser();
                    }
                });
            }
        })();
    </script>
@endsection
