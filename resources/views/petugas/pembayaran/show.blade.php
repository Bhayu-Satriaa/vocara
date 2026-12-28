@extends('layouts.app')

@section('judul', 'Tagihan Kunjungan')
@section('crumb', 'Pembayaran')
@section('main-class', 'max-w-3xl px-6 xl:px-8 pt-9 pb-14 max-[1080px]:px-4 max-[1080px]:pt-7')

@section('isi')
    <div>
        <a href="{{ route('petugas.pembayaran.index') }}" class="inline-flex items-center gap-1.5 text-[13px] font-medium text-primary no-underline hover:underline">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="shrink-0"><path d="m15 18-6-6 6-6"/></svg> Kembali ke daftar pembayaran
        </a>

        <div class="mt-2 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-[24px] leading-tight font-bold tracking-tight text-ink">Tagihan {{ $visit->patient?->nama_lengkap ?? '-' }}</h1>
                <p class="mt-1 text-sm text-muted">
                    {{ $visit->tgl_kunjungan?->format('d/m/Y') }} {{ substr($visit->jam, 0, 5) }}
                    &middot; {{ $visit->poli?->nama ?? '-' }}
                    &middot; {{ $visit->doctor?->user?->name ?? '-' }}
                </p>
            </div>
            <span class="rounded-md px-2.5 py-1 text-[12px] font-semibold {{ $payment->lunas() ? 'bg-green-soft text-green-ink' : 'bg-rose-50 text-rose-600' }}">
                {{ $payment->lunas() ? 'Lunas' : 'Belum bayar' }}
            </span>
        </div>

        <div class="mt-6 overflow-hidden rounded-[14px] border border-line bg-surface shadow-[0_1px_2px_rgba(16,24,40,.05)]">
            <div class="border-b border-line px-5 py-3.5">
                <p class="text-[13px] font-medium text-muted">Kwitansi <span class="font-mono">{{ $payment->nomor_kwitansi }}</span></p>
            </div>

            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-sm capitalize tracking-tight text-ink/80">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Rincian</th>
                        <th class="px-5 py-3 font-semibold">Qty</th>
                        <th class="px-5 py-3 font-semibold">Harga</th>
                        <th class="px-5 py-3 text-right font-semibold">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-soft">
                    @foreach ($rincianJasa as $baris)
                        <tr>
                            <td class="px-5 py-3 text-ink">{{ $baris['nama'] }}</td>
                            <td class="px-5 py-3 text-muted">{{ $baris['qty'] }}</td>
                            <td class="px-5 py-3 text-muted">Rp{{ number_format($baris['harga'], 0, ',', '.') }}</td>
                            <td class="px-5 py-3 text-right text-ink">Rp{{ number_format($baris['subtotal'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    @foreach ($rincianObat as $baris)
                        <tr>
                            <td class="px-5 py-3 text-ink">{{ $baris['nama'] }}</td>
                            <td class="px-5 py-3 text-muted">{{ $baris['qty'] }}</td>
                            <td class="px-5 py-3 text-muted">Rp{{ number_format($baris['harga'], 0, ',', '.') }}</td>
                            <td class="px-5 py-3 text-right text-ink">Rp{{ number_format($baris['subtotal'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="border-t border-line bg-slate-50/60">
                    <tr>
                        <td colspan="3" class="px-5 py-3 text-right text-[13px] text-muted">Total jasa</td>
                        <td class="px-5 py-3 text-right text-ink">Rp{{ number_format((float) $payment->total_jasa, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td colspan="3" class="px-5 py-3 text-right text-[13px] text-muted">Total obat</td>
                        <td class="px-5 py-3 text-right text-ink">Rp{{ number_format((float) $payment->total_obat, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td colspan="3" class="px-5 py-3 text-right text-[14px] font-semibold text-ink">Total bayar</td>
                        <td class="px-5 py-3 text-right text-[14px] font-bold text-ink">Rp{{ number_format((float) $payment->total_bayar, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        @if ($payment->lunas())
            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-[14px] border border-line bg-surface p-4">
                <p class="text-sm text-muted">
                    Lunas via <span class="font-medium text-ink">{{ ucfirst($payment->metode ?? '-') }}</span>
                    sejumlah <span class="font-medium text-ink">Rp{{ number_format((float) ($payment->jumlah_bayar ?? $payment->total_bayar), 0, ',', '.') }}</span>
                    pada {{ $payment->dibayar_at?->format('d/m/Y H:i') ?? '-' }}
                    @if ($payment->kasir) oleh {{ $payment->kasir->name }} @endif
                </p>
                <a href="{{ route('petugas.pembayaran.kwitansi', $visit) }}"
                   class="inline-flex h-[34px] items-center rounded-[8px] bg-primary px-3.5 text-[13px] font-semibold text-white no-underline hover:bg-primary-hover">
                    Cetak kwitansi
                </a>
            </div>
        @endif

        @if (in_array($visit->status, ['pembayaran', 'selesai'], true))
            <form method="POST" action="{{ route('petugas.pembayaran.bayar', $visit) }}"
                  class="mt-4 rounded-[14px] border border-line bg-surface p-4 shadow-[0_1px_2px_rgba(16,24,40,.05)]">
                @csrf
                <p class="text-[15px] font-semibold text-ink">Pembayaran</p>
                <p class="mt-0.5 text-[12.5px] text-muted">Centang lunas untuk menutup tagihan; status kunjungan ikut menjadi selesai.</p>

                <div class="mt-3 grid grid-cols-2 gap-3 sm:flex sm:flex-wrap sm:items-end sm:gap-4">
                    <label class="col-span-2 flex h-[34px] cursor-pointer items-center gap-2 text-sm text-ink">
                        <input type="checkbox" name="lunas" value="1"
                               @checked(old('lunas', $payment->lunas()))
                               class="h-4 w-4 accent-primary">
                        Lunas
                    </label>

                    <label class="block min-w-0 text-[12.5px] text-muted">Metode pembayaran
                        <select name="metode" required
                                class="mt-1 block h-[34px] w-full rounded-[8px] border border-line bg-white px-2.5 text-[13px] text-ink focus:border-primary focus:outline-none sm:w-auto">
                            @foreach (\App\Http\Controllers\Petugas\PembayaranController::METODE as $metode)
                                <option value="{{ $metode }}" @selected(old('metode', $payment->metode ?? 'tunai') === $metode)>{{ ucfirst($metode) }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="block min-w-0 text-[12.5px] text-muted">Jumlah pembayaran (Rp)
                        <input type="number" name="jumlah_bayar" min="0" step="500" required
                               value="{{ old('jumlah_bayar', $payment->jumlah_bayar ?? $payment->total_bayar) }}"
                               class="mt-1 block h-[34px] w-full rounded-[8px] border border-line bg-white px-2.5 text-[13px] text-ink focus:border-primary focus:outline-none sm:w-44">
                    </label>

                    <button type="submit"
                            class="inline-flex h-[34px] items-center rounded-[8px] bg-primary px-4 text-[13px] font-semibold text-white hover:bg-primary-hover">
                        Simpan pembayaran
                    </button>
                </div>

                @foreach (['metode', 'jumlah_bayar', 'lunas'] as $kolomError)
                    @error($kolomError)
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                @endforeach
            </form>
        @else
            <div class="mt-4 rounded-[14px] border border-line bg-surface p-4 text-sm text-muted">
                Kunjungan ini belum berada di tahap pembayaran.
            </div>
        @endif
    </div>
@endsection
