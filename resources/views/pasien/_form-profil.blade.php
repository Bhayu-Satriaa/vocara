{{--
    Satu data diri (pasien). Dipakai halaman Lengkapi Profil, Tambah data diri, dan
    Ubah data diri — jadi tampilannya tetap sama di semua tahap.
    Variabel: $pasien (|null), $aksi, $metode ('POST'|'PUT'), $tombol, $pilihUtama (bool),
              $namaDefault (string), $hubungan (string|null; null = wajib pilih)
--}}

@if ($pasien)
    <p class="mb-4 rounded-[10px] border border-line bg-surface px-4 py-3 text-[12.5px] text-muted shadow-[0_1px_2px_rgba(16,24,40,.05)]">
        Nomor rekam medis: <strong class="font-mono text-ink">{{ $pasien->no_rm ?? 'belum terbit' }}</strong> · kartu QR tetap memakai token yang lama.
    </p>
@endif

<form method="POST" action="{{ $aksi }}" class="space-y-4">
    @csrf
    @if ($metode === 'PUT')
        @method('PUT')
    @endif

    <div>
        <label for="nama_lengkap" class="label">Nama lengkap (sesuai KTP) <span class="required-star text-danger" hidden>*</span></label>
        <input id="nama_lengkap" name="nama_lengkap" type="text" required value="{{ old('nama_lengkap', $pasien->nama_lengkap ?? $namaDefault) }}" class="input">
        @error('nama_lengkap') <p class="field-error">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="hubungan_keluarga" class="label">Data diri ini milik siapa <span class="required-star text-danger" hidden>*</span></label>
        <select id="hubungan_keluarga" name="hubungan_keluarga" required class="input">
            @if ($hubungan === null)
                <option value="" disabled @selected(! old('hubungan_keluarga', $pasien?->hubungan_keluarga))>-- pilih --</option>
            @endif
            @foreach (\App\Models\Patient::HUBUNGAN as $pilihan)
                <option value="{{ $pilihan }}" @selected(old('hubungan_keluarga', $pasien->hubungan_keluarga ?? $hubungan) === $pilihan)>{{ $pilihan }}</option>
            @endforeach
        </select>
        @error('hubungan_keluarga') <p class="field-error">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="no_wa" class="label">Nomor WA aktif <span class="required-star text-danger" hidden>*</span></label>
        <input id="no_wa" name="no_wa" type="text" required value="{{ old('no_wa', $pasien->no_wa ?? '') }}" class="input" placeholder="Contoh: 081234567890">
        @error('no_wa') <p class="field-error">{{ $message }}</p> @enderror
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="tgl_lahir" class="label">Tanggal lahir <span class="required-star text-danger" hidden>*</span></label>
            <input id="tgl_lahir" name="tgl_lahir" type="date" required value="{{ old('tgl_lahir', isset($pasien) ? $pasien->tgl_lahir?->format('Y-m-d') : '') }}" class="input">
            @error('tgl_lahir') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="jenis_kelamin" class="label">Jenis kelamin <span class="required-star text-danger" hidden>*</span></label>
            <select id="jenis_kelamin" name="jenis_kelamin" required class="input">
                <option value="L" @selected(old('jenis_kelamin', $pasien->jenis_kelamin ?? '') === 'L')>Laki-laki</option>
                <option value="P" @selected(old('jenis_kelamin', $pasien->jenis_kelamin ?? '') === 'P')>Perempuan</option>
            </select>
            @error('jenis_kelamin') <p class="field-error">{{ $message }}</p> @enderror
        </div>
    </div>

    <div>
        <label for="golongan_darah" class="label">Golongan darah (opsional)</label>
        <select id="golongan_darah" name="golongan_darah" class="input">
            @foreach (['-' => 'belum tahu', 'A' => 'A', 'B' => 'B', 'AB' => 'AB', 'O' => 'O'] as $nilai => $label)
                <option value="{{ $nilai }}" @selected(old('golongan_darah', $pasien->golongan_darah ?? '-') === $nilai)>{{ $label }}</option>
            @endforeach
        </select>
        @error('golongan_darah') <p class="field-error">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="alamat" class="label">Alamat (opsional)</label>
        <textarea id="alamat" name="alamat" rows="3" class="input">{{ old('alamat', $pasien->alamat ?? '') }}</textarea>
        @error('alamat') <p class="field-error">{{ $message }}</p> @enderror
    </div>

    @if ($pilihUtama)
        <label class="flex cursor-pointer items-start gap-3 rounded-[10px] border border-line-soft bg-slate-50 px-3.5 py-3 text-[13px] text-muted">
            <input type="checkbox" name="is_utama" value="1" class="mt-0.5 h-4 w-4 rounded border-line accent-primary" @checked(old('is_utama', false))>
            <span>Langsung jadikan data diri ini yang dipakai untuk kartu QR dan booking.</span>
        </label>
    @endif

    <button type="submit" class="btn-primary btn-lg sm:w-auto">{{ $tombol }}</button>
</form>
