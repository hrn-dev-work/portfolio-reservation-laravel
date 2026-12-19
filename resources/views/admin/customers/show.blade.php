@extends('layouts.admin')
@section('title', $customer->name)
@section('content')
<div class="row" style="margin-bottom:14px">
    <h1 style="margin:0">{{ $customer->name }} 様</h1>
    <span class="muted">{{ $customer->kana }}</span>
    <div class="spacer"></div>
    <a class="btn sub" href="{{ route('admin.customers.edit', $customer) }}">編集</a>
    <a class="btn" href="{{ route('admin.reservations.create', ['customer' => $customer->id]) }}">＋ この方の予約を登録</a>
</div>
<div class="card">
    <div class="row" style="gap:40px">
        <div><div class="muted">電話番号</div>{{ $customer->phone ?: '—' }}</div>
        <div><div class="muted">メールアドレス</div>{{ $customer->email ?: '—' }}</div>
    </div>
    <div style="margin-top:12px"><div class="muted">来店メモ</div>{!! nl2br(e($customer->note ?: '—')) !!}</div>
</div>
<h2 style="font-size:1.1rem">予約の履歴</h2>
<table>
    <thead><tr><th>日時</th><th>メニュー</th><th>受付</th><th>状態</th><th>メモ</th><th></th></tr></thead>
    <tbody>
    @forelse ($reservations as $r)
        <tr>
            <td>{{ $r->starts_at->isoFormat('YYYY/M/D（ddd）H:mm') }}〜{{ $r->ends_at->format('H:i') }}</td>
            <td>{{ $r->menu->name }}</td>
            <td><span class="tag {{ $r->source }}">{{ $r->source === 'web' ? '予約ページ' : 'スタッフ' }}</span></td>
            <td>@if ($r->status === 'cancelled')<span class="tag cancel">キャンセル</span>@else 予約中 @endif</td>
            <td class="muted">{{ $r->note }}</td>
            <td>
                @if ($r->status === 'booked' && $r->starts_at->isFuture())
                    <form method="POST" action="{{ route('admin.reservations.cancel', $r) }}" onsubmit="return confirm('この予約をキャンセルしますか？')">
                        @csrf<button class="btn danger">キャンセル</button>
                    </form>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="6">予約はまだありません。</td></tr>
    @endforelse
    </tbody>
</table>
@endsection
