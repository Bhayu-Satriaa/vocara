@php
    $isEdit = $user->exists;
    $action = $isEdit ? route('admin.akun-staf.update', $user) : route('admin.akun-staf.store');
@endphp

<form method="POST" action="{{ $action }}" class="space-y-4">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="name" class="label">Nama <span class="required-star text-danger" hidden>*</span></label>
            <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required class="input">
            @error('name') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="email" class="label">Email <span class="required-star text-danger" hidden>*</span></label>
            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required class="input">
            @error('email') <p class="field-error">{{ $message }}</p> @enderror
        </div>
    </div>

    <div>
        <label for="role" class="label">Role <span class="required-star text-danger" hidden>*</span></label>
        <select id="role" name="role" required class="input">
            @foreach (\App\Models\User::ROLE_STAF as $role)
                <option value="{{ $role }}" @selected(old('role', $user->role) === $role)>{{ ucfirst($role) }}</option>
            @endforeach
        </select>
        @error('role') <p class="field-error">{{ $message }}</p> @enderror
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="password" class="label">Password @if (! $isEdit)<span class="required-star text-danger" hidden>*</span>@endif {{ $isEdit ? '(opsional)' : '' }}</label>
            <input id="password" name="password" type="password" @required(! $isEdit) class="input" autocomplete="new-password">
            @error('password') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password_confirmation" class="label">Ulangi password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" @required(! $isEdit) class="input" autocomplete="new-password">
        </div>
    </div>

    <p class="text-[12px] text-faint">Minimal 8 karakter.{{ $isEdit ? ' Kosongkan kalau tidak ingin mengganti password.' : '' }}</p>

    <label class="flex cursor-pointer items-center gap-2 text-[13px] text-ink">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active ?? true)) class="h-4 w-4 rounded border-line accent-primary">
        Akun aktif
    </label>

    <div class="flex flex-col-reverse gap-2.5 pt-1 sm:flex-row sm:justify-end">
        <a href="{{ route('admin.akun-staf.index') }}" class="btn-secondary btn-lg sm:w-auto">Batal</a>
        <button type="submit" class="btn-primary btn-lg sm:w-auto">{{ $isEdit ? 'Simpan perubahan' : 'Buat akun' }}</button>
    </div>
</form>
