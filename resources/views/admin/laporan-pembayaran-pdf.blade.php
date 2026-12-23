<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Pembayaran</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #111827; font-size: 10px; }
        h1 { margin: 0; font-size: 17px; }
        .muted { color: #6b7280; }
        .header { border-bottom: 1px solid #d1d5db; padding-bottom: 8px; margin-bottom: 12px; }
        .ringkasan { margin: 10px 0 12px; }
        .ringkasan span { margin-right: 18px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #d1d5db; padding: 5px 6px; text-align: left; }
        th { background: #f3f4f6; font-weight: bold; }
        td.angka, th.angka { text-align: right; }
        .footer { margin-top: 14px; font-size: 9px; color: #6b7280; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Klinik Sehat</h1>
        <p class="muted" style="margin: 4px 0 0;">Laporan pembayaran kunjungan</p>
        <p style="margin: 6px 0 0;">
            Filter status: {{ $status }}@if ($cari !== '') &middot; Cari: {{ $cari }}@endif
            &middot; Dicetak {{ now()->format('d/m/Y H:i') }} oleh {{ auth()->user()->name ?? 'Admin' }}
        </p>
    </div>

    <div class="ringkasan">
        <span>Jumlah transaksi: <strong>{{ $ringkasan['transaksi'] }}</strong></span>
        <span>Total lunas: <strong>Rp{{ number_format($ringkasan['total_lunas'], 0, ',', '.') }}</strong></span>
        <span>Total belum bayar: <strong>Rp{{ number_format($ringkasan['total_belum'], 0, ',', '.') }}</strong></span>
    </div>

    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Kwitansi</th>
                <th>Pasien</th>
                <th>Poli</th>
                <th>Metode</th>
                <th>Status</th>
                <th class="angka">Total</th>
                <th class="angka">Jumlah bayar</th>
                <th>Kasir</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pembayaran as $p)
                <tr>
                    <td>{{ ($p->dibayar_at ?? $p->created_at)?->format('d/m/Y H:i') ?? '-' }}</td>
                    <td>{{ $p->nomor_kwitansi }}</td>
                    <td>{{ $p->visit?->patient?->nama_lengkap ?? '-' }}</td>
                    <td>{{ $p->visit?->poli?->nama ?? '-' }}</td>
                    <td>{{ $p->metode ? ucfirst($p->metode) : '-' }}</td>
                    <td>{{ $p->lunas() ? 'Lunas' : 'Belum bayar' }}</td>
                    <td class="angka">Rp{{ number_format((float) $p->total_bayar, 0, ',', '.') }}</td>
                    <td class="angka">{{ $p->jumlah_bayar !== null ? 'Rp'.number_format((float) $p->jumlah_bayar, 0, ',', '.') : '-' }}</td>
                    <td>{{ $p->kasir?->name ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" style="text-align:center;" class="muted">Belum ada data pembayaran pada filter ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <p class="footer">Dokumen ini dibuat otomatis oleh Sistem Informasi Klinik Sehat.</p>
</body>
</html>
