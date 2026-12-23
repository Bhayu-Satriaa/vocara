<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Kunjungan {{ $dari }} - {{ $sampai }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #111827; font-size: 12px; }
        h1 { margin: 0; font-size: 18px; }
        .muted { color: #6b7280; }
        .header { border-bottom: 1px solid #d1d5db; padding-bottom: 10px; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #d1d5db; padding: 7px 9px; text-align: left; }
        th { background: #f3f4f6; font-weight: bold; }
        td.angka, th.angka { text-align: right; }
        tfoot td { font-weight: bold; background: #f9fafb; }
        .footer { margin-top: 18px; font-size: 10px; color: #6b7280; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Klinik Sehat</h1>
        <p class="muted" style="margin: 4px 0 0;">Laporan rekap kunjungan per poli</p>
        <p style="margin: 6px 0 0;">
            Periode {{ \Carbon\Carbon::parse($dari)->locale('id')->translatedFormat('j M Y') }} –
            {{ \Carbon\Carbon::parse($sampai)->locale('id')->translatedFormat('j M Y') }}, tanpa kunjungan batal.
        </p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Poli</th>
                <th class="angka">Total kunjungan</th>
                <th class="angka">Lunas</th>
                <th class="angka">Belum bayar</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rekap as $baris)
                <tr>
                    <td>{{ $baris['poli'] }}</td>
                    <td class="angka">{{ $baris['total'] }}</td>
                    <td class="angka">{{ $baris['lunas'] }}</td>
                    <td class="angka">{{ $baris['belum'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" style="text-align:center;" class="muted">Belum ada kunjungan pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td>Total</td>
                <td class="angka">{{ $total }}</td>
                <td class="angka">{{ array_sum(array_column($rekap, 'lunas')) }}</td>
                <td class="angka">{{ array_sum(array_column($rekap, 'belum')) }}</td>
            </tr>
        </tfoot>
    </table>

    <p class="footer">Dicetak {{ now()->format('d/m/Y H:i') }} oleh {{ auth()->user()->name ?? 'Admin' }}.</p>
</body>
</html>
