@extends('layouts.app')

@section('judul', 'Tambah Pengetahuan Chatbot')
@section('crumb', 'Pengetahuan chatbot')

@section('isi')
    <div class="mx-auto max-w-2xl">
        <div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h1 class="page-title">Tambah pengetahuan chatbot</h1>
                <p class="page-sub">Tulis pertanyaan seperti pasien bertanya, lalu jawabannya.</p>
            </div>
            <a href="{{ route('admin.pengetahuan-chatbot.index') }}" class="btn-secondary btn-sm shrink-0">&larr; Kembali</a>
        </div>

        <div class="card p-5 lg:p-6">
            @include('admin.pengetahuan-chatbot._form')
        </div>
    </div>
@endsection