@extends('layouts.app')

@section('judul', ($item->exists ? 'Ubah ' : 'Tambah ').$judul)

@section('isi')
    @php
        $isEdit = $item->exists;
        $action = $isEdit
            ? route('admin.data-master.update', [$master, $item->id])
            : route('admin.data-master.store', $master);
        $sub = $isEdit && $master === 'dokter'
            ? (($item->user?->name ?? '-').' · '.($item->poli?->nama ?? '-'))
            : null;
    @endphp

    <div class="mx-auto max-w-2xl">
        <div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h1 class="page-title">{{ $isEdit ? 'Ubah' : 'Tambah' }} {{ strtolower($judul) }}</h1>
                @if ($sub)
                    <p class="page-sub">{{ $sub }}</p>
                @endif
            </div>
            <a href="{{ route('admin.data-master.index', $master) }}" class="btn-secondary btn-sm shrink-0 gap-1.5"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="shrink-0"><path d="m15 18-6-6 6-6"/></svg> Kembali</a>
        </div>

        <div class="card p-5 lg:p-6">
            <form method="POST" action="{{ $action }}" class="space-y-3.5">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                @foreach ($fields as $f)
                    @php
                        $nama = $f['name'];
                        $nilai = old($nama, $item->{$nama} ?? '');
                        $error = $errors->first($nama);
                    @endphp

                    @if ($f['type'] === 'checkbox')
                        <label class="flex cursor-pointer items-center gap-2 text-[13px] text-ink">
                            <input type="checkbox" name="{{ $nama }}" value="1"
                                   @checked(session()->hasOldInput() ? old($nama) : ($item->exists ? $item->{$nama} : true))
                                   class="h-[18px] w-[18px] rounded border-line accent-primary">
                            {{ $f['label'] }}
                        </label>
                    @else
                        <div>
                            <label for="{{ $nama }}" class="label">
                                {{ $f['label'] }}@if (! empty($f['required'])) <span class="required-star text-danger" hidden>*</span> @endif
                            </label>

                            @if ($f['type'] === 'textarea')
                                <textarea id="{{ $nama }}" name="{{ $nama }}" rows="3" maxlength="{{ $f['max'] ?? 2000 }}"
                                          @required(! empty($f['required']))
                                          class="input">{{ $nilai }}</textarea>
                            @elseif ($f['type'] === 'select')
                                <select id="{{ $nama }}" name="{{ $nama }}" @required(! empty($f['required'])) class="input">
                                    <option value="">{{ $f['placeholder'] ?? 'Pilih '.strtolower($f['label']) }}</option>
                                    @foreach ($f['options'] as $kunci => $labelOpsi)
                                        <option value="{{ $kunci }}" @selected((string) $nilai === (string) $kunci)>{{ $labelOpsi }}</option>
                                    @endforeach
                                </select>
                                @if (empty($f['options']) && ! empty($f['kosong']))
                                    <p class="mt-1 text-[12px] text-muted">{{ $f['kosong'] }}</p>
                                @endif
                            @else
                                <input id="{{ $nama }}" name="{{ $nama }}" type="{{ $f['type'] }}"
                                       value="{{ $nilai }}"
                                       @if ($f['type'] === 'number') step="{{ $f['step'] ?? 1 }}" min="{{ $f['min'] ?? 0 }}" @endif
                                       @if (! empty($f['max']) && $f['type'] !== 'number') maxlength="{{ $f['max'] }}" @endif
                                       @required(! empty($f['required']))
                                       class="input">
                            @endif

                            @if ($error)
                                <p class="field-error">{{ $error }}</p>
                            @endif
                        </div>
                    @endif
                @endforeach

                <div class="grid grid-cols-2 gap-2.5 pt-1 sm:flex sm:justify-end">
                    <a href="{{ route('admin.data-master.index', $master) }}" class="btn-secondary btn-lg sm:w-auto">Batal</a>
                    <button type="submit" class="btn-primary btn-lg sm:w-auto">{{ $isEdit ? 'Simpan perubahan' : 'Tambah' }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection
