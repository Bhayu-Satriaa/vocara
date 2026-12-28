<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Kunjungan {{ $dari }} – {{ $sampai }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-white p-8 text-ink antialiased">
    <div class="mx-auto max-w-3xl">
        <div class="mb-6 flex items-center justify-between gap-4 print:hidden">
            <a href="{{ route('admin.laporan.index', ['dari' => $dari, 'sampai' => $sampai]) }}"
               class="inline-flex items-center gap-1.5 text-[13px] font-medium text-primary no-underline hover:underline">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="shrink-0"><path d="m15 18-6-6 6-6"/></svg> Kembali ke laporan
            </a>
            <button type="button" onclick="window.print()"
                    class="inline-flex h-[34px] items-center rounded-[8px] bg-primary px-3.5 text-[13px] font-semibold text-white hover:bg-primary-hover">
                Cetak
            </button>
        </div>

        <div class="border-b border-line pb-4">
            <h1 class="text-[22px] font-bold tracking-tight">Klinik Sehat</h1>
            <p class="text-sm text-muted">Laporan rekap kunjungan per poli</p>
            <p class="mt-1 text-sm">
                Periode {{ \Carbon\Carbon::parse($dari)->locale('id')->translatedFormat('j M Y') }} –
                {{ \Carbon\Carbon::parse($sampai)->locale('id')->translatedFormat('j M Y') }},
                tanpa kunjungan batal.
            </p>
        </div>

        <table class="mt-6 w-full text-left text-sm">
            <thead class="border-b border-line">
                <tr>
                    <th class="py-2 font-semibold">Poli</th>
                    <th class="py-2 font-semibold">Total kunjungan</th>
                    <th class="py-2 font-semibold">Lunas</th>
                    <th class="py-2 font-semibold">Belum bayar</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line-soft">
                @forelse ($rekap as $baris)
                    <tr>
                        <td class="py-2 font-medium">{{ $baris['poli'] }}</td>
                        <td class="py-2">{{ $baris['total'] }}</td>
                        <td class="py-2">{{ $baris['lunas'] }}</td>
                        <td class="py-2">{{ $baris['belum'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="py-6 text-center text-muted">Belum ada kunjungan pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot class="border-t border-line">
                <tr>
                    <td class="py-2 font-semibold">Total</td>
                    <td class="py-2 font-semibold">{{ $total }}</td>
                    <td class="py-2 font-semibold">{{ array_sum(array_column($rekap, 'lunas')) }}</td>
                    <td class="py-2 font-semibold">{{ array_sum(array_column($rekap, 'belum')) }}</td>
                </tr>
            </tfoot>
        </table>

        <p class="mt-6 text-xs text-muted">
            Dicetak {{ now()->format('d/m/Y H:i') }} oleh {{ auth()->user()->name ?? 'Admin' }}.
        </p>
    </div>
</body>
</html>
