@extends('layouts.base')
@section('header')
<header class="top">
    <div class="brand">{{ config('shop.name') }}<small>管理画面</small></div>
    <nav>
        <a href="{{ route('admin.calendar') }}" class="{{ request()->routeIs('admin.calendar') ? 'on' : '' }}">予約カレンダー</a>
        <a href="{{ route('admin.reservations.create') }}" class="{{ request()->routeIs('admin.reservations.*') ? 'on' : '' }}">予約を登録</a>
        <a href="{{ route('admin.customers.index') }}" class="{{ request()->routeIs('admin.customers.*') ? 'on' : '' }}">顧客</a>
        <a href="{{ route('admin.menus.index') }}" class="{{ request()->routeIs('admin.menus.*') ? 'on' : '' }}">メニュー</a>
    </nav>
    <form method="POST" action="{{ route('admin.logout') }}">@csrf<button class="btn link">ログアウト</button></form>
</header>
@endsection
