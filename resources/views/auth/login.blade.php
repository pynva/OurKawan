@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
<div class="auth-page">
    <div class="auth-decoration"><span class="eyebrow">BERSAMA MEMBANGUN KOTA</span><h1>Suara Anda<br><span class="text-accent">menggerakkan</span><br>perubahan.</h1><p>Masuk untuk mengirim laporan dan mengikuti perkembangannya.</p></div>
    <form class="auth-card" method="POST" action="{{ route('login.store') }}">
        @csrf
        <span class="eyebrow">SELAMAT DATANG KEMBALI</span><h2>Masuk ke akun</h2><p class="muted">Lanjutkan kontribusi Anda untuk kota yang lebih baik.</p>
        <div class="form-field"><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>@error('email')<span class="field-error">{{ $message }}</span>@enderror</div>
        <div class="form-field"><label for="password">Kata sandi</label><input id="password" name="password" type="password" autocomplete="current-password" required>@error('password')<span class="field-error">{{ $message }}</span>@enderror</div>
        <label class="checkbox-label"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
        <button class="button button-primary button-wide auth-submit" type="submit">Masuk <span aria-hidden="true">→</span></button>
        <p class="auth-switch">Belum punya akun? <a href="{{ route('register') }}">Daftar sebagai warga</a></p>
    </form>
</div>
@endsection
