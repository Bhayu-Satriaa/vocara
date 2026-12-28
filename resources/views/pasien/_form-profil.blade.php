{{--
    Satu data diri (pasien). Dipakai halaman Lengkapi Profil, Tambah data diri, dan
    Ubah data diri — jadi tampilannya tetap sama di semua tahap.
    Variabel: $pasien (|null), $aksi, $metode ('POST'|'PUT'), $tombol, $pilihUtama (bool),
              $namaDefault (string), $hubungan (string|null; null = wajib pilih),
              $modalForm (bool; true = susunan 2 kolom di dalam modal), $fieldPrefix,
              $dialogId (id modal untuk tombol Batal & buka ulang saat validasi gagal)
--}}
@php
    $modalForm = $modalForm ?? false;
    $fieldPrefix = $fieldPrefix ?? '';
@endphp

@if ($pasien && ! $modalForm)
    <p class="mb-4 rounded-[10px] border border-line bg-surface px-4 py-3 text-[12.5px] text-muted shadow-[0_1px_2px_rgba(16,24,40,.05)]">
        Nomor rekam medis: <strong class="font-mono text-ink">{{ $pasien->no_rm ?? 'belum terbit' }}</strong> · kartu QR tetap memakai token yang lama.
    </p>
@endif

<form method="POST" action="{{ $aksi }}" class="{{ $modalForm ? 'flex flex-col gap-3 sm:gap-4' : 'space-y-4' }}">
    @csrf
    @if ($metode === 'PUT')
        @method('PUT')
    @endif
    @if ($modalForm)
        <input type="hidden" name="_modal" value="{{ $dialogId ?? '' }}">
    @endif

    <div class="{{ $modalForm ? 'grid grid-cols-2 gap-x-2.5 gap-y-3 sm:gap-x-4 sm:gap-y-4' : 'space-y-4' }}">
        <div class="{{ $modalForm ? 'col-span-2 sm:col-span-1' : '' }}">
            <label for="{{ $fieldPrefix }}nama_lengkap" class="label">Nama lengkap (sesuai KTP) <span class="required-star text-danger" hidden>*</span></label>
            <input id="{{ $fieldPrefix }}nama_lengkap" name="nama_lengkap" type="text" required value="{{ old('nama_lengkap', $pasien->nama_lengkap ?? $namaDefault) }}" class="input" placeholder="Contoh: Budi Santoso">
            @error('nama_lengkap') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div class="{{ $modalForm ? 'col-span-2 sm:col-span-1' : '' }}">
            <label for="{{ $fieldPrefix }}hubungan_keluarga" class="label">Data diri ini milik siapa <span class="required-star text-danger" hidden>*</span></label>
            <select id="{{ $fieldPrefix }}hubungan_keluarga" name="hubungan_keluarga" required class="input">
                @if ($hubungan === null)
                    <option value="" disabled @selected(! old('hubungan_keluarga', $pasien?->hubungan_keluarga))>{{ $modalForm ? 'Pilih hubungan' : '-- pilih --' }}</option>
                @endif
                @foreach (\App\Models\Patient::HUBUNGAN as $pilihan)
                    <option value="{{ $pilihan }}" @selected(old('hubungan_keluarga', $pasien->hubungan_keluarga ?? $hubungan) === $pilihan)>{{ $pilihan }}</option>
                @endforeach
            </select>
            @error('hubungan_keluarga') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div class="{{ $modalForm ? 'col-span-2 sm:col-span-1' : '' }}">
            <label for="{{ $fieldPrefix }}no_wa" class="label">Nomor WA aktif <span class="required-star text-danger" hidden>*</span></label>
            <input id="{{ $fieldPrefix }}no_wa" name="no_wa" type="text" required value="{{ old('no_wa', $pasien->no_wa ?? '') }}" class="input" placeholder="081234567890">
            @error('no_wa') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div class="{{ $modalForm ? 'contents' : 'grid grid-cols-1 gap-4 sm:grid-cols-2' }}">
            <div class="{{ $modalForm ? 'col-span-1' : '' }}">
                <label for="{{ $fieldPrefix }}tgl_lahir" class="label">Tanggal lahir <span class="required-star text-danger" hidden>*</span></label>
                <input id="{{ $fieldPrefix }}tgl_lahir" name="tgl_lahir" type="date" required value="{{ old('tgl_lahir', isset($pasien) ? $pasien->tgl_lahir?->format('Y-m-d') : '') }}" class="input">
                @error('tgl_lahir') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div class="{{ $modalForm ? 'col-span-1' : '' }}">
                <label for="{{ $fieldPrefix }}jenis_kelamin" class="label">Jenis kelamin <span class="required-star text-danger" hidden>*</span></label>
                <select id="{{ $fieldPrefix }}jenis_kelamin" name="jenis_kelamin" required class="input">
                    <option value="" disabled @selected(old('jenis_kelamin', $pasien->jenis_kelamin ?? '') === '')>{{ $modalForm ? 'Pilih jenis kelamin' : 'Pilih jenis kelamin' }}</option>
                    <option value="L" @selected(old('jenis_kelamin', $pasien->jenis_kelamin ?? '') === 'L')>Laki-laki</option>
                    <option value="P" @selected(old('jenis_kelamin', $pasien->jenis_kelamin ?? '') === 'P')>Perempuan</option>
                </select>
                @error('jenis_kelamin') <p class="field-error">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="{{ $modalForm ? 'col-span-2 sm:col-span-1' : '' }}">
            <label for="{{ $fieldPrefix }}golongan_darah" class="label">Golongan darah (opsional)</label>
            <select id="{{ $fieldPrefix }}golongan_darah" name="golongan_darah" class="input">
                @foreach (['-' => 'Belum tahu', 'A' => 'A', 'B' => 'B', 'AB' => 'AB', 'O' => 'O'] as $nilai => $label)
                    <option value="{{ $nilai }}" @selected(old('golongan_darah', $pasien->golongan_darah ?? '-') === $nilai)>{{ $label }}</option>
                @endforeach
            </select>
            @error('golongan_darah') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div class="{{ $modalForm ? 'col-span-2' : '' }}">
            <label for="{{ $fieldPrefix }}alamat" class="label">Alamat (opsional)</label>
            <textarea id="{{ $fieldPrefix }}alamat" name="alamat" rows="{{ $modalForm ? 2 : 3 }}" class="input resize-none {{ $modalForm ? 'min-h-[64px]' : '' }}" placeholder="Mis. Jl. Melati No. 5, Kel. Sukamaju">{{ old('alamat', $pasien->alamat ?? '') }}</textarea>
            @error('alamat') <p class="field-error">{{ $message }}</p> @enderror
        </div>
    </div>

    @if ($pilihUtama)
        <label class="{{ $modalForm ? 'flex cursor-pointer items-start gap-2.5' : 'flex cursor-pointer items-start gap-3 rounded-[10px] border border-line-soft bg-slate-50 px-3.5 py-3 text-[13px] text-muted' }}">
            <input type="checkbox" name="is_utama" value="1" class="{{ $modalForm ? 'mt-0.5 h-[18px] w-[18px] shrink-0 rounded-[4px] border border-line accent-primary' : 'mt-0.5 h-4 w-4 rounded border-line accent-primary' }}" @checked(old('is_utama', false))>
            <span class="{{ $modalForm ? 'text-[12.5px] leading-[1.4] text-ink sm:text-[14px] sm:leading-[1.5] sm:font-semibold sm:tracking-[-0.2px]' : '' }}">Langsung jadikan data diri ini yang dipakai untuk kartu QR dan booking.</span>
        </label>
    @endif

    @if ($modalForm)
        <div class="flex gap-2.5 sm:justify-end">
            <button type="button" data-tutup-modal="{{ $dialogId ?? '' }}" class="btn-secondary h-11 flex-1 justify-center px-3.5 sm:h-10 sm:flex-none">Batal</button>
            <button type="submit" class="btn-primary h-11 flex-1 justify-center px-4 sm:h-10 sm:flex-none">{{ $tombol }}</button>
        </div>
    @else
        <button type="submit" class="btn-primary btn-lg sm:w-auto">{{ $tombol }}</button>
    @endif
</form>
