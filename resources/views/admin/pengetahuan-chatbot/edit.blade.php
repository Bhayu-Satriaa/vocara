@extends('layouts.app')

@section('judul', 'Ubah Pengetahuan Chatbot')
@section('crumb', 'Pengetahuan chatbot')

@section('isi')
    <div class="mx-auto max-w-2xl">
        <div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h1 class="page-title">Ubah pengetahuan chatbot</h1>
                <p class="page-sub">{{ $item->pertanyaan }}</p>
            </div>
            <a href="{{ route('admin.pengetahuan-chatbot.index') }}" class="btn-secondary btn-sm shrink-0">&larr; Kembali</a>
        </div>

        <div class="card p-5 lg:p-6">
            @include('admin.pengetahuan-chatbot._form')
        </div>
    </div>
@endsection