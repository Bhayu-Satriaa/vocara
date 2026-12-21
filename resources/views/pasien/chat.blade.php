@extends('layouts.app')

@section('judul', 'Tanya Chatbot')

@section('isi')
    <div class="mb-5">
        <h1 class="page-title">Tanya chatbot</h1>
        <p class="page-sub">Tanya soal pendaftaran, kartu QR, jadwal, atau layanan klinik.</p>
    </div>

    <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_340px]">
        {{-- Kartu chat --}}
        <section class="card-lg flex flex-col p-5 lg:p-6">
            <div class="flex items-center justify-between gap-3 border-b border-line-soft pb-3.5">
                <div class="flex items-center gap-2">
                    <h2 class="section-title">Tanya chatbot</h2>
                    <span class="pill-primary">Asisten AI</span>
                </div>
                <a href="{{ route('pasien.chat') }}" title="Mulai ulang" aria-label="Mulai ulang percakapan"
                   class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-line text-muted no-underline transition hover:bg-slate-50 hover:text-ink">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><polyline points="21 3 21 9 15 9"/></svg>
                </a>
            </div>

            <div id="daftar-pesan" class="max-h-[420px] space-y-3 overflow-y-auto py-4">
                @forelse ($pesan as $baris)
                    @if ($baris->pengirim === 'pengguna')
                        <div class="flex justify-end">
                            <div class="chat-bubble max-w-[85%] rounded-[12px] rounded-br-[4px] bg-primary px-3.5 py-2.5 text-[13px] leading-[1.45] text-white"
                                 style="animation-delay: {{ min($loop->index * 45, 270) }}ms">
                                {{ $baris->isi }}
                            </div>
                        </div>
                    @else
                        <div class="flex justify-start">
                            <div class="chat-bubble max-w-[85%] rounded-[12px] rounded-bl-[4px] border border-line-soft bg-slate-50 px-3.5 py-2.5 text-[13px] leading-[1.45] text-ink"
                                 style="animation-delay: {{ min($loop->index * 45, 270) }}ms">
                                {{ $baris->isi }}
                            </div>
                        </div>
                    @endif
                @empty
                    <p class="rounded-[10px] border border-dashed border-line bg-slate-50 px-3.5 py-4 text-center text-[12.5px] text-muted">Belum ada percakapan. Tulis pertanyaanmu di bawah.</p>
                @endforelse
            </div>

            <form method="POST" action="{{ route('pasien.chat.kirim') }}" class="flex items-end gap-2 border-t border-line-soft pt-3.5">
                @csrf
                <div class="flex-1">
                    <label for="pesan" class="sr-only">Pertanyaan</label>
                    <textarea id="pesan" name="pesan" rows="1" maxlength="500" required
                              class="input h-10 min-h-10 resize-none py-2"
                              placeholder="Tulis pertanyaanmu...">{{ old('pesan') }}</textarea>
                    @error('pesan')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit" class="btn-primary h-10 shrink-0">Kirim</button>
            </form>

            <p class="mt-3 text-[11.5px] text-faint">Percakapan ini tersimpan sebagai riwayat chatbot, bukan rekam medis.</p>
        </section>

        {{-- Kolom kanan --}}
        <aside class="space-y-4">
            <section class="card p-5">
                <h2 class="section-title">Janji temu aktif</h2>
                @if (! $pasien)
                    <p class="mt-2 text-[12.5px] leading-[1.5] text-muted">Belum ada data diri. Lengkapi profil dulu supaya janji temu bisa dibuat.</p>
                @elseif (! $pasien->sudahTerverifikasi())
                    <p class="mt-2 text-[12.5px] leading-[1.5] text-muted">
                        Data diri <strong class="text-ink">{{ $pasien->nama_lengkap }}</strong> belum diverifikasi petugas.
                        Tunjukkan kartu QR di meja pendaftaran saat datang pertama kali — setelah itu chatbot bisa
                        membuatkan janji. Sementara ini chatbot hanya menjawab FAQ dan belum bisa membuat janji temu.
                    </p>
                @elseif ($janji->isEmpty())
                    <p class="mt-2 text-[12.5px] leading-[1.5] text-muted">Belum ada janji. Contoh: "saya mau daftar ke dokter gigi besok pagi".</p>
                @else
                    <div class="mt-3 space-y-3">
                        @foreach ($janji as $baris)
                            <div class="border-b border-line-soft pb-3 last:border-0 last:pb-0">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="truncate text-[13px] font-semibold text-ink">{{ $baris->doctor?->user?->name }} · {{ $baris->poli?->nama }}</p>
                                        <p class="mt-0.5 text-[12px] text-muted">{{ $baris->tgl_kunjungan?->locale('id')->translatedFormat('D, j M Y') }} · {{ substr((string) $baris->jam, 0, 5) }}</p>
                                    </div>
                                    <span class="{{ $baris->status === 'booking' ? 'pill-primary' : 'pill-green' }} shrink-0">{{ $baris->status === 'booking' ? 'Booking' : 'Check-in' }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <div class="rounded-[14px] border border-amber-soft bg-amber-soft px-4 py-3.5 text-[12.5px] leading-[1.5] text-amber-ink">
                <p class="font-semibold">Informasi dari chatbot bukan pengganti pemeriksaan dokter.</p>
                <p class="mt-0.5">Keluhan yang dirasa berat sebaiknya langsung disampaikan ke petugas atau dokter.</p>
            </div>
        </aside>
    </div>

    @push('scripts')
        <script>
            (() => {
                const daftar = document.getElementById('daftar-pesan');
                if (daftar) daftar.scrollTop = daftar.scrollHeight;

                // Enter mengirim pesan; Shift+Enter menambah baris baru.
                const pesan = document.getElementById('pesan');
                pesan?.addEventListener('keydown', (event) => {
                    if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
                        event.preventDefault();
                        pesan.form?.requestSubmit();
                    }
                });
            })();
        </script>
    @endpush
@endsection
