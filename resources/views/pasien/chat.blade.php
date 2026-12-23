@extends('layouts.app')

@section('judul', 'Tanya Chatbot')

@section('isi')
    <div class="mx-auto max-w-2xl">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-ink">Tanya chatbot</h1>
                <p class="mt-1 text-sm text-muted">
                    Tanyakan informasi/FAQ klinik (pendaftaran, kartu QR, jadwal, layanan) atau
                    buat janji temu. Chatbot tidak memilihkan poli berdasarkan keluhan.
                </p>
            </div>

            <form method="POST" action="{{ route('pasien.chat.baru') }}">
                @csrf
                <button type="submit"
                        class="shrink-0 rounded-[9px] border border-line bg-surface px-3 py-2 text-[13px] font-semibold text-ink hover:bg-slate-50">
                    Percakapan baru
                </button>
            </form>
        </div>

        <div class="mt-4 rounded-xl border border-amber-soft bg-amber-soft px-4 py-3 text-sm text-amber-ink">
            Informasi dari chatbot <strong>bukan pengganti pemeriksaan dokter</strong>. Keluhan yang
            dirasa berat sebaiknya langsung disampaikan ke petugas atau dokter.
        </div>

        <div id="panel-janji" class="mt-4 rounded-xl border border-line bg-surface p-4">
            <h2 class="text-sm font-semibold text-ink">Janji temu aktif</h2>
            @if (! $pasien)
                <p class="mt-1 text-sm text-muted">
                    Belum ada data diri. Lengkapi profil dulu supaya janji temu bisa dibuat.
                </p>
            @elseif (! $pasien->sudahTerverifikasi())
                <p class="mt-1 text-sm text-muted">
                    Data diri <strong>{{ $pasien->nama_lengkap }}</strong> belum diverifikasi petugas. Tunjukkan
                    kartu QR di meja pendaftaran saat datang pertama kali — setelah itu chatbot bisa
                    membuatkan janji. Sementara ini chatbot hanya menjawab FAQ dan belum bisa membuat janji temu.
                </p>
            @elseif ($janji->isEmpty())
                <p class="mt-1 text-sm text-muted">
                    Belum ada janji. Contoh: "saya mau daftar ke dokter gigi besok pagi".
                </p>
            @else
                <ul class="mt-2 space-y-1 text-sm text-ink">
                    @foreach ($janji as $baris)
                        <li>
                            {{ $baris->doctor?->user?->name }} &middot; {{ $baris->poli?->nama }} &middot;
                            {{ $baris->tgl_kunjungan?->format('d M Y') }} {{ substr((string) $baris->jam, 0, 5) }}
                            <span class="text-muted">({{ $baris->status }})</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="mt-4 rounded-xl border border-line bg-surface">
            <div id="kotak-chat" class="max-h-96 space-y-3 overflow-x-hidden overflow-y-auto p-4">
                @forelse ($pesan as $baris)
                    @if ($baris->pengirim === 'pengguna')
                        <div class="flex justify-end">
                            <div class="min-w-0 max-w-[85%] break-words whitespace-pre-wrap rounded-xl bg-primary px-3 py-2 text-sm text-white">
                                {{ $baris->isi }}
                            </div>
                        </div>
                    @else
                        <div class="flex items-start gap-1">
                            <div class="min-w-0 max-w-[85%] break-words whitespace-pre-wrap rounded-xl bg-canvas px-3 py-2 text-sm text-ink">
                                {{ $baris->isi }}
                            </div>
                            <button type="button"
                                    class="btn-baca shrink-0 rounded-lg border border-line px-2 py-1 text-xs text-muted hover:text-ink"
                                    data-teks="{{ $baris->isi }}"
                                    title="Bacakan jawaban" aria-label="Bacakan jawaban">🔊</button>
                        </div>
                    @endif
                @empty
                    <p id="pesan-kosong" class="text-sm text-muted">Belum ada percakapan. Tulis pertanyaanmu di bawah.</p>
                @endforelse
            </div>

            <form method="POST" action="{{ route('pasien.chat.kirim') }}" id="form-chat"
                  data-alir="{{ config('services.llm.chat_stream') ? route('pasien.chat.alir') : '' }}"
                  data-suara="{{ route('pasien.chat.suara') }}"
                  data-tts="{{ route('pasien.chat.tts') }}"
                  data-dengar="{{ route('pasien.chat.dengar') }}"
                  class="flex items-center gap-2 border-t border-line-soft p-3">
                @csrf
                <div class="flex-1">
                    <label for="pesan" class="sr-only">Pertanyaan</label>
                    {{-- Textarea satu baris yang tumbuh ke bawah saat teks panjang, supaya
                         tulisannya turun ke baris baru, bukan melebar ke samping. --}}
                    <textarea id="pesan" name="pesan" rows="1" maxlength="500" required
                              class="block max-h-32 w-full resize-none overflow-y-auto rounded-lg border border-line px-3 py-2 text-sm leading-6"
                              placeholder="cth. apa syarat daftar berobat?">{{ old('pesan') }}</textarea>
                    @error('pesan')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                {{-- Tombol STT (bicara): tampil hanya kalau browser mendukung Web Speech API. --}}
                <button type="button" id="tombol-mic" hidden
                        class="shrink-0 rounded-lg border border-line px-3 py-2 text-sm text-ink hover:bg-slate-50"
                        title="Bicara ke chatbot" aria-label="Bicara ke chatbot">🎤</button>
                <button type="submit" id="tombol-kirim"
                        class="rounded-lg bg-primary px-4 py-2 text-sm text-white hover:bg-primary-hover disabled:opacity-50">
                    Kirim
                </button>
            </form>
            <p id="galat-suara" class="hidden px-3 pb-3 text-xs text-red-600"></p>
        </div>

        <p class="mt-3 text-xs text-faint">
            Percakapan ini hanya berlaku untuk sesi login ini — keluar atau tekan
            <strong>Percakapan baru</strong> untuk mulai dari layar kosong. Riwayatnya tetap
            tersimpan sebagai riwayat chatbot, bukan rekam medis.
        </p>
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
            const janjiTts = new Map();

            const suarakanBrowser = (teks) => new Promise((resolve) => {
                if (!suaraDidukung || !teks) return resolve();

                window.speechSynthesis.cancel();
                const u = new SpeechSynthesisUtterance(teks);
                u.lang = 'id-ID';
                u.rate = 0.95;

                const idVoice = window.speechSynthesis.getVoices()
                    .find((v) => v.lang === 'id-ID' || v.lang.startsWith('id'));
                if (idVoice) u.voice = idVoice;

                const mulai = Date.now();
                const selesai = () => {
                    catatSuara('tts', teks, Math.round((Date.now() - mulai) / 1000));
                    resolve();
                };
                u.onend = selesai;
                u.onerror = selesai;
                window.speechSynthesis.speak(u);
            });

            const ambilAudioTts = (teks) => {
                if (audioCache.has(teks)) return Promise.resolve(audioCache.get(teks));
                if (!janjiTts.has(teks)) {
                    const janji = fetch(form.dataset.tts, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'audio/mpeg',
                            'X-CSRF-TOKEN': token(),
                        },
                        body: JSON.stringify({ teks }),
                    })
                        .then((jawab) => {
                            if (!jawab.ok) throw new Error('tts native gagal');
                            return jawab.blob();
                        })
                        .then((blob) => {
                            const url = URL.createObjectURL(blob);
                            audioCache.set(teks, url);
                            if (audioCache.size > 20) {
                                const [lama, alamat] = audioCache.entries().next().value;
                                URL.revokeObjectURL(alamat);
                                audioCache.delete(lama);
                            }
                            return url;
                        })
                        .catch((e) => {
                            janjiTts.delete(teks);
                            throw e;
                        });
                    janjiTts.set(teks, janji);
                }
                return janjiTts.get(teks);
            };

            const suarakan = async (teks) => {
                if (!teks) return;

                try {
                    // Kalau audio sudah di-prefetch (hover/fokus), mainkan langsung tanpa await
                    // supaya tidak kena blokir autoplay browser.
                    let alamat = audioCache.get(teks);
                    let audio;
                    if (alamat) {
                        audio = new Audio(alamat);
                    } else {
                        alamat = await ambilAudioTts(teks);
                        audio = new Audio(alamat);
                    }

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

                await suarakanBrowser(teks);
            };

            // Prefetch saat kursor menyentuh / fokus tombol 🔊.
            const prefetchTts = (tombol) => {
                const teks = tombol?.dataset?.teks || tombol?.previousElementSibling?.textContent || '';
                if (teks) ambilAudioTts(teks).catch(() => {});
            };
            ['pointerover', 'focusin'].forEach((acara) => {
                kotak.addEventListener(acara, (e) => {
                    const tombol = e.target.closest?.('.btn-baca');
                    if (tombol) prefetchTts(tombol);
                });
            });

            // Satu listener untuk semua tombol 🔊 (yang dirender server maupun yang baru).
            kotak.addEventListener('click', async (e) => {
                const tombol = e.target.closest('.btn-baca');
                if (!tombol || tombol.dataset.sibuk === '1') return;

                const teks = tombol.dataset.teks || tombol.previousElementSibling?.textContent || '';
                if (!teks) return;

                tombol.dataset.sibuk = '1';
                const label = tombol.textContent;
                tombol.textContent = '⏳';

                try {
                    await suarakan(teks);
                    if (!suaraDidukung && !audioCache.has(teks)) {
                        tampilGalatSuara('Suara tidak tersedia di browser ini dan server TTS tidak bisa dihubungi.');
                    }
                } finally {
                    tombol.textContent = label;
                    delete tombol.dataset.sibuk;
                }
            });

            const pasangTombolBaca = (isi) => {
                if (!isi || isi.parentElement.querySelector('.btn-baca')) return;

                const tombol = document.createElement('button');
                tombol.type = 'button';
                tombol.className = 'btn-baca shrink-0 rounded-lg border border-line px-2 py-1 text-xs text-muted hover:text-ink';
                tombol.textContent = '🔊';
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
                    ? 'min-w-0 max-w-[85%] break-words whitespace-pre-wrap rounded-xl bg-primary px-3 py-2 text-sm text-white'
                    : 'min-w-0 max-w-[85%] break-words whitespace-pre-wrap rounded-xl bg-canvas px-3 py-2 text-sm text-ink';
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

            // Enter langsung mengirim; tombol "Kirim" tetap ada untuk yang suka klik.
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
                    + '<span class="text-xs">menyusun jawaban…</span></span>';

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

            // === STT: tombol 🎤 bicara ke chatbot ===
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
            let pemantauSuara = null;

            const hentikanPemantau = () => {
                if (pemantauSuara) {
                    clearInterval(pemantauSuara);
                    pemantauSuara = null;
                }
            };

            // Berhenti otomatis saat pemakai selesai bicara (diam ~1,5 dtk) atau maks 20 dtk,
            // supaya satu klik 🎤 → bicara → langsung terkirim seperti SpeechRecognition.
            const pasangPemantauDiam = (stream) => {
                hentikanPemantau();
                try {
                    const ctx = new (window.AudioContext || window.webkitAudioContext)();
                    const sumber = ctx.createMediaStreamSource(stream);
                    const analis = ctx.createAnalyser();
                    analis.fftSize = 1024;
                    sumber.connect(analis);
                    const data = new Uint8Array(analis.fftSize);
                    const mulai = Date.now();
                    let diamSejak = Date.now();

                    pemantauSuara = setInterval(() => {
                        if (!sedangRekam) {
                            hentikanPemantau();
                            ctx.close?.();
                            return;
                        }
                        analis.getByteTimeDomainData(data);
                        let jumlah = 0;
                        for (let i = 0; i < data.length; i++) {
                            const v = (data[i] - 128) / 128;
                            jumlah += v * v;
                        }
                        const rms = Math.sqrt(jumlah / data.length);
                        const sekarang = Date.now();
                        if (rms > 0.02) diamSejak = sekarang;
                        const diamLama = sekarang - diamSejak;

                        if ((sekarang - mulai > 1500 && diamLama > 1500) || sekarang - mulai > 20000) {
                            hentikanPemantau();
                            ctx.close?.();
                            perekam?.stop();
                        }
                    }, 150);
                } catch (e) {}
            };

            const tampilGalatSuara = (pesan) => {
                if (!papanGalat) return;
                papanGalat.textContent = pesan;
                papanGalat.classList.remove('hidden');
            };

            const aturTombolMic = (aktif, label) => {
                if (!tombolMic) return;
                tombolMic.textContent = aktif ? '⏹' : '🎤';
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
                        hentikanPemantau();
                        aliranMic?.getTracks().forEach((t) => t.stop());
                        aliranMic = null;
                        sedangRekam = false;
                        if (tombolMic) {
                            tombolMic.disabled = true;
                            tombolMic.textContent = '⏳';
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
                    pasangPemantauDiam(aliranMic);
                } catch (e) {
                    hentikanPemantau();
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
