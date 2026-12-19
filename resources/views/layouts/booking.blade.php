@extends('layouts.base')
@section('header')
<header class="top">
    <div class="brand">{{ config('shop.name') }}<small>Web予約</small></div>
    <span class="muted" style="margin-left:auto">営業時間 {{ config('shop.open') }}〜{{ config('shop.close') }}／火曜定休</span>
</header>
@endsection
