<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kwitansi {{ $payment->nomor_kwitansi }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-white p-8 text-ink antialiased">
    <div class="mx-auto max-w-2xl">
        <div class="mb-6 flex items-start justify-between gap-4 print:hidden">
            <a href="{{ route('petugas.pembayaran.index', ['status' => $payment->lunas() ? 'lunas' : 'belum', 'buka' => $visit->id]) }}" class="inline-flex items-center gap-1.5 text-[13px] font-medium text-primary no-underline hover:underline">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="shrink-0"><path d="m15 18-6-6 6-6"/></svg> Kembali ke tagihan
            </a>
            <button type="button" onclick="window.print()"
                    class="inline-flex h-[34px] items-center rounded-[8px] bg-primary px-3.5 text-[13px] font-semibold text-white hover:bg-primary-hover">
                Cetak
            </button>
        </div>

        <div class="border-b border-line pb-4">
            <h1 class="text-[22px] font-bold tracking-tight">Klinik Sehat</h1>
            <p class="text-sm text-muted">Kwitansi pembayaran kunjungan</p>
        </div>

        <div class="mt-4 grid grid-cols-2 gap-2 text-sm">
            <p><span class="text-muted">No. kwitansi:</span> <span class="font-mono font-semibold">{{ $payment->nomor_kwitansi }}</span></p>
            <p><span class="text-muted">Tanggal:</span> {{ $payment->dibayar_at?->format('d/m/Y H:i') ?? now()->format('d/m/Y') }}</p>
            <p><span class="text-muted">Pasien:</span> {{ $visit->patient?->nama_lengkap ?? '-' }}</p>
            <p><span class="text-muted">No. RM:</span> {{ $visit->patient?->no_rm ?? '-' }}</p>
            <p><span class="text-muted">Poli:</span> {{ $visit->poli?->nama ?? '-' }}</p>
            <p><span class="text-muted">Dokter:</span> {{ $visit->doctor?->user?->name ?? '-' }}</p>
        </div>

        <table class="mt-6 w-full text-left text-sm">
            <thead class="border-b border-line">
                <tr>
                    <th class="py-2 font-semibold">Rincian</th>
                    <th class="py-2 font-semibold">Qty</th>
                    <th class="py-2 font-semibold">Harga</th>
                    <th class="py-2 text-right font-semibold">Subtotal</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line-soft">
                @foreach (array_merge($rincianJasa, $rincianObat) as $baris)
                    <tr>
                        <td class="py-2">{{ $baris['nama'] }}</td>
                        <td class="py-2">{{ $baris['qty'] }}</td>
                        <td class="py-2">Rp{{ number_format($baris['harga'], 0, ',', '.') }}</td>
                        <td class="py-2 text-right">Rp{{ number_format($baris['subtotal'], 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="mt-4 flex justify-end">
            <p class="text-[15px] font-bold">Total bayar: Rp{{ number_format((float) $payment->total_bayar, 0, ',', '.') }}</p>
        </div>

        <div class="mt-6 border-t border-line pt-4 text-sm">
            <p>Status: <span class="font-semibold">{{ $payment->lunas() ? 'LUNAS' : 'BELUM BAYAR' }}</span>
                @if ($payment->metode) &middot; Metode: {{ ucfirst($payment->metode) }} @endif
                &middot; Jumlah bayar: Rp{{ number_format((float) ($payment->jumlah_bayar ?? $payment->total_bayar), 0, ',', '.') }}
            </p>
            @if ($payment->kasir)
                <p class="text-muted">Petugas: {{ $payment->kasir->name }}</p>
            @endif
        </div>
    </div>
</body>
</html>
