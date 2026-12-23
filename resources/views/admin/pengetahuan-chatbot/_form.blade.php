@php
    $isEdit = $item->exists;
    $action = $isEdit ? route('admin.pengetahuan-chatbot.update', $item) : route('admin.pengetahuan-chatbot.store');
@endphp

<form method="POST" action="{{ $action }}" class="space-y-4">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div>
        <label for="kategori" class="label">Kategori <span class="required-star text-danger" hidden>*</span></label>
        <input id="kategori" name="kategori" type="text" value="{{ old('kategori', $item->kategori) }}" required maxlength="50"
               placeholder="Mis. Pendaftaran, Kartu QR, Layanan, Biaya" class="input">
        @error('kategori') <p class="field-error">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="pertanyaan" class="label">Pertanyaan pasien <span class="required-star text-danger" hidden>*</span></label>
        <input id="pertanyaan" name="pertanyaan" type="text" value="{{ old('pertanyaan', $item->pertanyaan) }}" required maxlength="255"
               placeholder='Mis. "syarat daftar berobat apa saja"' class="input">
        @error('pertanyaan') <p class="field-error">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="jawaban" class="label">Jawaban <span class="required-star text-danger" hidden>*</span></label>
        <textarea id="jawaban" name="jawaban" rows="4" required class="input">{{ old('jawaban', $item->jawaban) }}</textarea>
        @error('jawaban') <p class="field-error">{{ $message }}</p> @enderror
    </div>

    <label class="flex cursor-pointer items-center gap-2 text-[13px] text-ink">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $item->is_active ?? true)) class="h-4 w-4 rounded border-line accent-primary">
        Dipakai chatbot
    </label>

    <div class="flex flex-col-reverse gap-2.5 pt-1 sm:flex-row sm:justify-end">
        <a href="{{ route('admin.pengetahuan-chatbot.index') }}" class="btn-secondary btn-lg sm:w-auto">Batal</a>
        <button type="submit" class="btn-primary btn-lg sm:w-auto">{{ $isEdit ? 'Simpan perubahan' : 'Tambah' }}</button>
    </div>
</form>
