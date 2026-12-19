@extends('layouts.admin')
@section('title', '顧客一覧')
@section('content')
<div class="row" style="margin-bottom:14px">
    <h1 style="margin:0">顧客一覧</h1>
    <div class="spacer"></div>
    <form method="GET" class="row" style="gap:6px">
        <input type="search" name="q" value="{{ $q }}" placeholder="名前・ふりがな・電話・メールで検索" style="width:300px">
        <button class="btn sub">検索</button>
    </form>
    <a class="btn" href="{{ route('admin.customers.create') }}">＋ 顧客を登録</a>
</div>
<table>
    <thead><tr><th>お名前</th><th>ふりがな</th><th>電話番号</th><th>メールアドレス</th><th>予約数</th><th>来店メモ</th></tr></thead>
    <tbody>
    @forelse ($customers as $c)
        <tr>
            <td><a href="{{ route('admin.customers.show', $c) }}">{{ $c->name }}</a></td>
            <td>{{ $c->kana }}</td>
            <td>{{ $c->phone }}</td>
            <td>{{ $c->email }}</td>
            <td>{{ $c->reservations_count }}</td>
            <td class="muted">{{ \Illuminate\Support\Str::limit($c->note, 30) }}</td>
        </tr>
    @empty
        <tr><td colspan="6">該当する顧客はいません。</td></tr>
    @endforelse
    </tbody>
</table>
{{ $customers->links() }}
@endsection
