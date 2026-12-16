@extends('layouts.app')

@section('title', 'Daftar')

@section('content')
<div class="auth-page">
    <div class="auth-decoration"><span class="eyebrow">KOTA LEBIH BAIK, MULAI DARI KITA</span><h1>Jadilah bagian<br>dari <span class="text-accent">solusinya.</span></h1><p>Satu akun untuk menyampaikan aspirasi dan memantau tindak lanjut secara transparan.</p></div>
    <form class="auth-card" method="POST" action="{{ route('register.store') }}">
        @csrf
        <span class="eyebrow">GABUNG RUANGWARGA</span><h2>Buat akun warga</h2><p class="muted">Informasi akun Anda tidak akan tampil pada laporan publik.</p>
        <div class="form-field"><label for="name">Nama lengkap</label><input id="name" name="name" value="{{ old('name') }}" autocomplete="name" maxlength="120" required>@error('name')<span class="field-error">{{ $message }}</span>@enderror</div>
        <div class="form-field"><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>@error('email')<span class="field-error">{{ $message }}</span>@enderror</div>
        <div class="form-field"><label for="password">Kata sandi</label><input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>@error('password')<span class="field-error">{{ $message }}</span>@enderror</div>
        <div class="form-field"><label for="password_confirmation">Ulangi kata sandi</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required></div>
        <button class="button button-primary button-wide auth-submit" type="submit">Buat akun <span aria-hidden="true">→</span></button>
        <p class="auth-switch">Sudah memiliki akun? <a href="{{ route('login') }}">Masuk</a></p>
    </form>
</div>
@endsection
