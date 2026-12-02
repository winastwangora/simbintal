@extends('public.layouts.app')

@section('title', 'Aktivasi akun | SIMBINTAL')

@section('content')
<div class="container-page max-w-md py-12">
    <h1 class="mb-2 text-2xl font-bold text-brand-900">Aktivasi akun</h1>
    <p class="mb-6 text-muted">Halo {{ $user->name }}. Tetapkan kata sandi untuk mengaktifkan akun Anda.</p>

    <form method="post" action="{{ request()->fullUrl() }}" class="space-y-4">
        @csrf
        <div>
            <label for="sandi" class="mb-1 block text-sm font-medium">Kata sandi baru</label>
            <input id="sandi" name="sandi" type="password" required minlength="10" autocomplete="new-password" class="min-h-11 w-full rounded-lg border border-gray-300 px-3">
            <p class="mt-1 text-xs text-muted">Minimal 10 karakter dengan huruf besar, huruf kecil, dan angka.</p>
        </div>
        <div>
            <label for="sandi_confirmation" class="mb-1 block text-sm font-medium">Ulangi kata sandi</label>
            <input id="sandi_confirmation" name="sandi_confirmation" type="password" required autocomplete="new-password" class="min-h-11 w-full rounded-lg border border-gray-300 px-3">
        </div>
        @error('sandi')<p role="alert" class="text-sm text-red-700">{{ $message }}</p>@enderror
        <button class="btn-primary w-full">Aktifkan akun</button>
    </form>
</div>
@endsection
