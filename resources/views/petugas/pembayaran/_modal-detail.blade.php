@php
    $visit = $detail['visit'];
    $payment = $detail['payment'];
    $rincianJasa = $detail['rincianJasa'];
    $rincianObat = $detail['rincianObat'];
@endphp

<dialog id="modal-tagihan-{{ $visit->id }}" class="modal-app modal-center">
    <div class="sheet-panel sheet-panel-md">
        <div class="mx-auto mb-3 h-1 w-9 rounded-full bg-slate-100 sm:hidden"></div>
        <div class="mb-4 flex items-start gap-3">
            <div class="min-w-0 flex-1">
                <h2 class="text-[18px] leading-[1.3] font-bold tracking-[-0.3px] text-ink">
                    Tagihan {{ $visit->patient?->nama_lengkap ?? '-' }}
                </h2>
                <p class="mt-0.5 text-[12.5px] leading-[1.45] text-muted">
                    {{ $visit->tgl_kunjungan?->format('d/m/Y') }} {{ substr((string) $visit->jam, 0, 5) }}
                    &middot; {{ $visit->poli?->nama ?? '-' }}
                    &middot; {{ $visit->doctor?->user?->name ?? '-' }}
                    &middot; Kwitansi <span class="font-mono">{{ $payment->nomor_kwitansi }}</span>
                </p>
            </div>
            <span class="shrink-0 rounded-md px-2.5 py-1 text-[12px] font-semibold {{ $payment->lunas() ? 'bg-green-soft text-green-ink' : 'bg-rose-50 text-rose-600' }}">
                {{ $payment->lunas() ? 'Lunas' : 'Belum bayar' }}
            </span>
            <button type="button" data-tutup-modal="modal-tagihan-{{ $visit->id }}" aria-label="Tutup"
                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-muted hover:text-ink">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </div>

        <div class="max-h-[58vh] overflow-y-auto rounded-[12px] border border-line">
            <table class="w-full text-left text-[13px]">
                <thead class="bg-slate-50 text-[12px] text-muted">
                    <tr>
                        <th class="px-4 py-2.5 font-semibold">Rincian</th>
                        <th class="px-4 py-2.5 font-semibold">Qty</th>
                        <th class="px-4 py-2.5 font-semibold">Harga</th>
                        <th class="px-4 py-2.5 text-right font-semibold">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-soft">
                    @foreach ($rincianJasa as $baris)
                        <tr>
                            <td class="px-4 py-2.5 text-ink">{{ $baris['nama'] }}</td>
                            <td class="px-4 py-2.5 text-muted">{{ $baris['qty'] }}</td>
                            <td class="px-4 py-2.5 text-muted">Rp{{ number_format($baris['harga'], 0, ',', '.') }}</td>
                            <td class="px-4 py-2.5 text-right text-ink">Rp{{ number_format($baris['subtotal'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    @foreach ($rincianObat as $baris)
                        <tr>
                            <td class="px-4 py-2.5 text-ink">{{ $baris['nama'] }}</td>
                            <td class="px-4 py-2.5 text-muted">{{ $baris['qty'] }}</td>
                            <td class="px-4 py-2.5 text-muted">Rp{{ number_format($baris['harga'], 0, ',', '.') }}</td>
                            <td class="px-4 py-2.5 text-right text-ink">Rp{{ number_format($baris['subtotal'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="border-t border-line bg-slate-50/60">
                    <tr>
                        <td colspan="3" class="px-4 py-2.5 text-right text-[12.5px] text-muted">Total jasa</td>
                        <td class="px-4 py-2.5 text-right text-ink">Rp{{ number_format((float) $payment->total_jasa, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td colspan="3" class="px-4 py-2.5 text-right text-[12.5px] text-muted">Total obat</td>
                        <td class="px-4 py-2.5 text-right text-ink">Rp{{ number_format((float) $payment->total_obat, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td colspan="3" class="px-4 py-2.5 text-right text-[13px] font-semibold text-ink">Total bayar</td>
                        <td class="px-4 py-2.5 text-right text-[13px] font-bold text-ink">Rp{{ number_format((float) $payment->total_bayar, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        @if ($payment->lunas())
            <p class="mt-3 text-[12.5px] leading-[1.5] text-muted">
                Lunas via <span class="font-medium text-ink">{{ ucfirst($payment->metode ?? '-') }}</span>
                sejumlah <span class="font-medium text-ink">Rp{{ number_format((float) ($payment->jumlah_bayar ?? $payment->total_bayar), 0, ',', '.') }}</span>
                pada {{ $payment->dibayar_at?->format('d/m/Y H:i') ?? '-' }}
                @if ($payment->kasir) oleh <span class="font-medium text-ink">{{ $payment->kasir->name }}</span> @endif
            </p>
        @endif

        @if ($payment->lunas())
            <div class="mt-4 flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                <button type="button" data-tutup-modal="modal-tagihan-{{ $visit->id }}" class="btn-secondary btn-lg sm:w-auto">Tutup</button>
                <a href="{{ route('petugas.pembayaran.kwitansi', $visit) }}" class="btn-primary btn-lg justify-center sm:w-auto">Cetak kwitansi</a>
            </div>
        @elseif (in_array($visit->status, ['pembayaran', 'selesai'], true))
            <form method="POST" action="{{ route('petugas.pembayaran.bayar', $visit) }}" class="mt-4 border-t border-line pt-4">
                @csrf
                <input type="hidden" name="asal" value="index">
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
                </div>

                @foreach (['metode', 'jumlah_bayar', 'lunas'] as $kolomError)
                    @error($kolomError)
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                @endforeach

                <div class="mt-4 flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                    <button type="button" data-tutup-modal="modal-tagihan-{{ $visit->id }}" class="btn-secondary btn-lg sm:w-auto">Batal</button>
                    <button type="submit" class="btn-primary btn-lg sm:w-auto">Simpan pembayaran</button>
                </div>
            </form>
        @else
            <div class="mt-4 flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                <button type="button" data-tutup-modal="modal-tagihan-{{ $visit->id }}" class="btn-secondary btn-lg sm:w-auto">Tutup</button>
            </div>
        @endif
    </div>
</dialog>
