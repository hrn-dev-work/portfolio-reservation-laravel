@extends('layouts.admin')
@section('title', $customer->exists ? '顧客情報の編集' : '顧客の登録')
@section('main_class', 'narrow')
@section('content')
<h1>{{ $customer->exists ? '顧客情報の編集' : '顧客の登録' }}</h1>
<div class="card">
    <form method="POST" action="{{ $customer->exists ? route('admin.customers.update', $customer) : route('admin.customers.store') }}">
        @csrf
        @if ($customer->exists) @method('PUT') @endif
        @foreach (['name' => 'お名前', 'kana' => 'ふりがな', 'phone' => '電話番号', 'email' => 'メールアドレス'] as $field => $label)
            <label for="{{ $field }}">{{ $label }}</label>
            <input type="{{ $field === 'email' ? 'email' : 'text' }}" id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $customer->$field) }}">
            @error($field)<p class="error">{{ $message }}</p>@enderror
        @endforeach
        <label for="note">来店メモ</label>
        <textarea id="note" name="note" placeholder="好み・注意点など">{{ old('note', $customer->note) }}</textarea>
        @error('note')<p class="error">{{ $message }}</p>@enderror
        <div class="row" style="margin-top:18px">
            <button class="btn">保存する</button>
            <a class="btn sub" href="{{ $customer->exists ? route('admin.customers.show', $customer) : route('admin.customers.index') }}">戻る</a>
        </div>
    </form>
</div>
@endsection
