@extends('layouts.admin')
@section('title', $menu->exists ? 'メニューの編集' : 'メニューの登録')
@section('main_class', 'narrow')
@section('content')
<h1>{{ $menu->exists ? 'メニューの編集' : 'メニューの登録' }}</h1>
<div class="card">
    <form method="POST" action="{{ $menu->exists ? route('admin.menus.update', $menu) : route('admin.menus.store') }}">
        @csrf
        @if ($menu->exists) @method('PUT') @endif
        <label for="name">メニュー名</label>
        <input type="text" id="name" name="name" value="{{ old('name', $menu->name) }}">
        @error('name')<p class="error">{{ $message }}</p>@enderror
        <label for="duration_minutes">所要時間（分・{{ config('shop.slot_minutes') }}分単位）</label>
        <input type="number" id="duration_minutes" name="duration_minutes" step="{{ config('shop.slot_minutes') }}" value="{{ old('duration_minutes', $menu->duration_minutes) }}">
        @error('duration_minutes')<p class="error">{{ $message }}</p>@enderror
        <label for="price">料金（円・税込）</label>
        <input type="number" id="price" name="price" value="{{ old('price', $menu->price) }}">
        @error('price')<p class="error">{{ $message }}</p>@enderror
        <label style="font-weight:400"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $menu->is_active))> 予約ページに表示する</label>
        <div class="row" style="margin-top:18px">
            <button class="btn">保存する</button>
            <a class="btn sub" href="{{ route('admin.menus.index') }}">戻る</a>
        </div>
    </form>
</div>
@endsection
