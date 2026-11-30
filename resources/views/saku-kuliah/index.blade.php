@extends('layouts.app')

@php
    $tab = $activeTab ?? 'dashboard';
    $meta = [
        'dashboard' => ['title' => 'Dashboard',           'subtitle' => 'Ringkasan jadwal, tenggat tugas, dan kalender kuliah'],
        'draft'     => ['title' => 'Periksa Tugas',       'subtitle' => 'Analisis celah argumen draf makalah, esai, & proposal'],
        'schedule'  => ['title' => 'Jadwal',              'subtitle' => 'Perencana anti-tabrakan minggu kuliah'],
        'expenses'  => ['title' => 'Biaya & Pengeluaran', 'subtitle' => 'Estimasi biaya & pemakaian token AI'],
    ];
@endphp

@section('title', $meta[$tab]['title'])
@section('subtitle', $meta[$tab]['subtitle'])

@section('content')
    {{-- Header halaman --}}
    <div class="mb-6">
        <h1 class="text-xl font-semibold">{{ $meta[$tab]['title'] }}</h1>
        <p class="text-sm text-[#706f6c] dark:text-[#A1A09A]">{{ $meta[$tab]['subtitle'] }}</p>
    </div>

    {{-- Notifikasi sukses / error / validasi --}}
    @if (session('success'))
        <div class="mb-5 p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-900/50 text-xs text-emerald-800 dark:text-emerald-300">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="mb-5 p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-900/50 text-xs text-rose-800 dark:text-rose-300">
            <strong>Gagal:</strong> {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-5 p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-900/50 text-xs text-rose-800 dark:text-rose-300">
            <p class="font-semibold mb-1">Periksa kembali isian formulir:</p>
            <ul class="list-disc pl-4 space-y-0.5">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Konten halaman (Navigasi ganda di tengah sudah dihapus; navigasi utama ada di sidebar) --}}
    <div>
        @switch($tab)
            @case('dashboard')
                @include('saku-kuliah.partials.dashboard')
                @break
            @case('draft')
                @include('saku-kuliah.partials.draft')
                @break
            @case('schedule')
                @include('saku-kuliah.partials.schedule')
                @break
            @case('expenses')
                @include('saku-kuliah.partials.expenses')
                @break
        @endswitch
    </div>

    {{-- Disclaimer etika --}}
    @include('saku-kuliah.partials.disclaimer')
@endsection
