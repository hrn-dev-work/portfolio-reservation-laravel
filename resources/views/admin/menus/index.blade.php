@extends('layouts.admin')
@section('title', 'メニュー')
@section('content')
<div class="row" style="margin-bottom:14px">
    <h1 style="margin:0">メニュー</h1>
    <div class="spacer"></div>
    <a class="btn" href="{{ route('admin.menus.create') }}">＋ メニューを登録</a>
</div>
<table>
    <thead><tr><th>メニュー名</th><th>所要時間</th><th>料金（税込）</th><th>予約ページ</th><th></th></tr></thead>
    <tbody>
    @foreach ($menus as $m)
        <tr>
            <td>{{ $m->name }}</td>
            <td>{{ $m->duration_minutes }}分</td>
            <td>{{ number_format($m->price) }}円</td>
            <td>{{ $m->is_active ? '表示' : '非表示' }}</td>
            <td><a href="{{ route('admin.menus.edit', $m) }}">編集</a></td>
        </tr>
    @endforeach
    </tbody>
</table>
@endsection
