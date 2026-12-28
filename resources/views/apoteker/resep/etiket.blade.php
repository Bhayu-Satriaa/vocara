<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Etiket obat — {{ $prescription->visit->patient->nama_lengkap }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: "Segoe UI", Arial, sans-serif;
            margin: 0;
            padding: 24px;
            background: #f4f5f7;
            color: #111827;
        }
        .toolbar {
            display: flex; align-items: center; justify-content: space-between;
            gap: 12px; margin: 0 auto 18px; max-width: 720px;
        }
        .toolbar h1 { font-size: 16px; margin: 0; }
        .toolbar p { margin: 2px 0 0; font-size: 12px; color: #6b7280; }
        .toolbar button {
            border: 0; border-radius: 10px; padding: 10px 16px; font-size: 13px;
            font-weight: 600; background: #0f766e; color: #fff; cursor: pointer;
        }
        .toolbar a {
            display: inline-flex; align-items: center; gap: 5px;
            font-size: 13px; font-weight: 600; color: #0f766e; text-decoration: none;
            padding: 8px 12px; border: 1px solid #99f6e4; border-radius: 10px; background: #f0fdfa;
        }
        .toolbar a:hover { text-decoration: underline; background: #ccfbf1; }
        .lembar { max-width: 720px; margin: 0 auto; display: grid; grid-template-columns: 1fr; gap: 12px; }
        .etiket {
            border: 1.5px solid #111827; border-radius: 8px; padding: 12px 14px;
            background: #fff; page-break-inside: avoid;
        }
        .etiket-head { display: flex; justify-content: space-between; gap: 10px; border-bottom: 1px dashed #9ca3af; padding-bottom: 6px; }
        .klinik { font-size: 13px; font-weight: 700; letter-spacing: .02em; }
        .nomor { font-size: 10px; color: #6b7280; font-family: ui-monospace, Consolas, monospace; }
        .obat { margin-top: 8px; font-size: 17px; font-weight: 700; line-height: 1.2; }
        .dosis { margin-top: 2px; font-size: 12px; color: #374151; }
        .aturan { margin-top: 4px; font-size: 13px; font-weight: 600; }
        .kaki { margin-top: 8px; display: flex; justify-content: space-between; gap: 10px; font-size: 10.5px; color: #4b5563; border-top: 1px dashed #9ca3af; padding-top: 6px; }
        .kosong { background: #fff; border: 1px dashed #9ca3af; border-radius: 8px; padding: 24px; text-align: center; font-size: 13px; color: #6b7280; }

        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none; }
            .lembar { max-width: none; gap: 8px; }
            .etiket { border-color: #000; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div>
            <h1>Etiket obat</h1>
            <p>{{ $prescription->visit->patient->nama_lengkap }} &bull; {{ $prescription->visit->patient->no_rm }}</p>
        </div>
        <div style="display:flex; align-items:center; gap:12px;">
            <a href="{{ route('apoteker.resep.show', $prescription) }}" style="display:inline-flex; align-items:center; gap:6px;"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="shrink-0"><path d="m15 18-6-6 6-6"/></svg> Kembali ke resep</a>
            <button type="button" onclick="window.print()">Cetak etiket</button>
        </div>
    </div>

    <div class="lembar">
        @forelse ($prescription->items as $item)
            <div class="etiket">
                <div class="etiket-head">
                    <span class="klinik">KLINIK SEHAT &bull; {{ $prescription->visit->poli?->nama }}</span>
                    <span class="nomor">RM {{ $prescription->visit->patient->no_rm }} &bull; {{ $prescription->created_at?->format('d/m/Y') }}</span>
                </div>

                <p class="obat">{{ $item->nama_obat ?: $item->medicine?->nama }}</p>
                <p class="dosis">
                    Jumlah: {{ $item->jumlah }} {{ $item->medicine?->satuan }}
                    @if ($item->dosis)
                        &bull; Dosis: {{ $item->dosis }}
                    @endif
                </p>
                <p class="aturan">{{ $item->aturan_pakai ?: 'Aturan pakai belum ditulis' }}</p>

                <div class="kaki">
                    <span>{{ $prescription->visit->patient->nama_lengkap }}</span>
                    <span>{{ $prescription->visit->doctor?->user?->name }}</span>
                </div>
            </div>
        @empty
            <p class="kosong">Resep ini tidak berisi obat, jadi tidak ada etiket yang perlu dicetak.</p>
        @endforelse
    </div>
</body>
</html>
