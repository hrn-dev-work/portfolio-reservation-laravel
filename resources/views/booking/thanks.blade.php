@extends('layouts.booking')
@section('title', 'ご予約ありがとうございます')
@section('main_class', 'narrow')
@section('content')
<div class="card">
    <h1>ご予約ありがとうございます</h1>
    <p>次の内容でご予約を受け付けました。確認のメールをお送りしています。</p>
    <table>
        <tr><th>メニュー</th><td>{{ $booked['menu'] }}</td></tr>
        <tr><th>日時</th><td>{{ $booked['starts_at'] }}</td></tr>
    </table>
    <p class="muted" style="margin-top:16px">変更・キャンセルはお電話でご連絡ください。</p>
    <a href="{{ route('booking.index') }}">予約ページに戻る</a>
</div>
@endsection
