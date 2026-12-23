@extends('layouts.app')

@section('judul', $item->exists ? 'Ubah '.$judul : 'Tambah '.$judul)
@section('crumb', 'Data master')
@section('main-class', 'max-w-2xl px-6 xl:px-8 pt-9 pb-14 max-[1080px]:px-4 max-[1080px]:pt-7')

@section('isi')
    @php
        $isEdit = $item->exists;
        $action = $isEdit
            ? route('admin.data-master.update', [$master, $item->id])
            : route('admin.data-master.store', $master);
    @endphp

    <div>
        <a href="{{ route('admin.data-master.index', $master) }}" class="text-[13px] font-medium text-primary no-underline hover:underline">
            &larr; Kembali ke {{ strtolower($judul) }}
        </a>
        <h1 class="mt-2 text-[24px] leading-tight font-bold tracking-tight text-ink">
            {{ $isEdit ? 'Ubah' : 'Tambah' }} {{ strtolower($judul) }}
        </h1>

        <form method="POST" action="{{ $action }}"
              class="mt-5 space-y-4 rounded-[14px] border border-line bg-surface p-5 shadow-[0_1px_2px_rgba(16,24,40,.05)]">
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
                    <label class="flex cursor-pointer items-center gap-2 text-sm text-ink">
                        <input type="checkbox" name="{{ $nama }}" value="1"
                               @checked(old($nama, $item->{$nama} ?? true))
                               class="h-4 w-4 accent-primary">
                        {{ $f['label'] }}
                    </label>
                @else
                    <div>
                        <label for="{{ $nama }}" class="block text-xs font-semibold uppercase tracking-wider text-muted">
                            {{ $f['label'] }}@if (! empty($f['required'])) <span class="text-rose-600">*</span> @endif
                        </label>

                        @if ($f['type'] === 'textarea')
                            <textarea id="{{ $nama }}" name="{{ $nama }}" rows="3" maxlength="{{ $f['max'] ?? 2000 }}"
                                      class="mt-1.5 block w-full rounded-lg border border-line bg-slate-50 px-3.5 py-2 text-sm text-ink focus:border-primary focus:bg-white focus:outline-none focus:ring-1 focus:ring-primary">{{ $nilai }}</textarea>
                        @elseif ($f['type'] === 'select')
                            <select id="{{ $nama }}" name="{{ $nama }}" @required(! empty($f['required'])) class="mt-1.5 block w-full rounded-lg border border-line bg-slate-50 px-3.5 py-2 text-sm text-ink focus:border-primary focus:bg-white focus:outline-none focus:ring-1 focus:ring-primary">
                                <option value="">Pilih {{ strtolower($f['label']) }}</option>
                                @foreach ($f['options'] as $kunci => $labelOpsi)
                                    <option value="{{ $kunci }}" @selected((string) $nilai === (string) $kunci)>{{ $labelOpsi }}</option>
                                @endforeach
                            </select>
                            @if (empty($f['options']) && ! empty($f['kosong']))
                                <p class="mt-1 text-xs text-muted">{{ $f['kosong'] }}</p>
                            @endif
                        @else
                            <input id="{{ $nama }}" name="{{ $nama }}" type="{{ $f['type'] }}"
                                   value="{{ $nilai }}"
                                   @if ($f['type'] === 'number') step="{{ $f['step'] ?? 1 }}" min="{{ $f['min'] ?? 0 }}" @endif
                                   @if (! empty($f['max']) && $f['type'] !== 'number') maxlength="{{ $f['max'] }}" @endif
                                   @required(! empty($f['required']))
                                   class="mt-1.5 block w-full rounded-lg border border-line bg-slate-50 px-3.5 py-2 text-sm text-ink focus:border-primary focus:bg-white focus:outline-none focus:ring-1 focus:ring-primary">
                        @endif

                        @if ($error)
                            <p class="mt-1 text-xs text-rose-600">{{ $error }}</p>
                        @endif
                    </div>
                @endif
            @endforeach

            <div class="flex items-center justify-end gap-3 pt-3">
                <a href="{{ route('admin.data-master.index', $master) }}"
                   class="inline-flex h-[38px] items-center justify-center rounded-[9px] border border-line bg-surface px-4 text-sm font-semibold text-ink no-underline hover:bg-slate-50">
                    Batal
                </a>
                <button type="submit"
                        class="inline-flex h-[38px] items-center justify-center rounded-[9px] bg-primary px-5 text-sm font-semibold text-white hover:bg-primary-hover">
                    {{ $isEdit ? 'Simpan perubahan' : 'Tambah' }}
                </button>
            </div>
        </form>
    </div>
@endsection
