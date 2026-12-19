@extends('layouts.base')
@section('title', 'ログイン')
@section('main_class', 'narrow')
@section('content')
<div class="card" style="max-width:420px;margin:40px auto">
    <h1>管理画面ログイン</h1>
    <p class="muted">{{ config('shop.name') }} のスタッフ用です。</p>
    <form method="POST" action="{{ route('admin.login') }}">
        @csrf
        <label for="email">メールアドレス</label>
        <input type="email" id="email" name="email" value="{{ old('email') }}" autofocus>
        @error('email')<p class="error">{{ $message }}</p>@enderror
        <label for="password">パスワード</label>
        <input type="password" id="password" name="password">
        @error('password')<p class="error">{{ $message }}</p>@enderror
        <label style="font-weight:400"><input type="checkbox" name="remember"> ログイン状態を保持する</label>
        <button class="btn" style="width:100%;margin-top:12px;padding:11px">ログイン</button>
    </form>
</div>
@endsection
