{{-- Form data pasien walk-in / Pasien Baru. Butuh: $aksi, $tombol (label submit), $batalUrl. --}}
<form method="POST" action="{{ $aksi }}" class="space-y-4">
    @csrf

    <div>
        <label for="nama_lengkap" class="label">Nama lengkap <span class="required-star text-danger" hidden>*</span></label>
        <input type="text" id="nama_lengkap" name="nama_lengkap" value="{{ old('nama_lengkap') }}" required
               class="input" placeholder="Nama sesuai KTP">
        @error('nama_lengkap') <p class="field-error">{{ $message }}</p> @enderror
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="tgl_lahir" class="label">Tanggal lahir <span class="required-star text-danger" hidden>*</span></label>
            <input type="date" id="tgl_lahir" name="tgl_lahir" value="{{ old('tgl_lahir') }}" required class="input">
            @error('tgl_lahir') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="jenis_kelamin" class="label">Jenis kelamin <span class="required-star text-danger" hidden>*</span></label>
            <select id="jenis_kelamin" name="jenis_kelamin" required class="input">
                <option value="">Pilih jenis kelamin</option>
                <option value="L" @selected(old('jenis_kelamin') === 'L')>Laki-laki</option>
                <option value="P" @selected(old('jenis_kelamin') === 'P')>Perempuan</option>
            </select>
            @error('jenis_kelamin') <p class="field-error">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="no_wa" class="label">No. WhatsApp / HP <span class="required-star text-danger" hidden>*</span></label>
            <input type="text" id="no_wa" name="no_wa" value="{{ old('no_wa') }}" required class="input" placeholder="Contoh: 081234567890">
            @error('no_wa') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="golongan_darah" class="label">Golongan darah</label>
            <select id="golongan_darah" name="golongan_darah" class="input">
                <option value="-" @selected(old('golongan_darah', '-') === '-')>Tidak tahu (-)</option>
                <option value="A" @selected(old('golongan_darah') === 'A')>A</option>
                <option value="B" @selected(old('golongan_darah') === 'B')>B</option>
                <option value="AB" @selected(old('golongan_darah') === 'AB')>AB</option>
                <option value="O" @selected(old('golongan_darah') === 'O')>O</option>
            </select>
            @error('golongan_darah') <p class="field-error">{{ $message }}</p> @enderror
        </div>
    </div>

    <div>
        <label for="alamat" class="label">Alamat lengkap (sesuai KTP)</label>
        <textarea id="alamat" name="alamat" rows="2" class="input" placeholder="Alamat domisili / tempat tinggal pasien">{{ old('alamat') }}</textarea>
        @error('alamat') <p class="field-error">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="alergi" class="label">Riwayat alergi obat / makanan (opsional)</label>
        <input type="text" id="alergi" name="alergi" value="{{ old('alergi') }}" class="input" placeholder="Kosongkan jika tidak ada">
        @error('alergi') <p class="field-error">{{ $message }}</p> @enderror
    </div>

    <label class="flex cursor-pointer items-start gap-3 rounded-[10px] border border-line-soft bg-slate-50 p-3.5">
        <input type="checkbox" name="verifikasi_langsung" value="1" @checked(old('verifikasi_langsung', '1')) class="mt-0.5 h-4 w-4 rounded border-line text-primary focus:ring-primary">
        <span>
            <span class="block text-[13px] font-semibold text-ink">Verifikasi identitas fisik KTP</span>
            <span class="block text-[12px] leading-[1.45] text-muted">Centang jika nama, tanggal lahir, dan alamat pasien sudah dicocokkan dengan KTP fisik saat pendaftaran.</span>
        </span>
    </label>

    <div class="flex flex-col-reverse items-stretch gap-2.5 pt-1 sm:flex-row sm:justify-end">
        <a href="{{ $batalUrl }}" class="btn-secondary btn-lg sm:w-auto">Batal</a>
        <button type="submit" class="btn-primary btn-lg sm:w-auto">{{ $tombol }}</button>
    </div>
</form>
