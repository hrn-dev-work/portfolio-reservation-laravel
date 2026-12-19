@extends('layouts.admin')
@section('title', '予約の登録')
@section('main_class', 'narrow')
@section('content')
<h1>予約の登録</h1>
<p class="muted">電話などで受けた予約を登録します。時間が重なる予約・営業時間外・定休日は登録できません。</p>
@if ($errors->has('time'))<div class="alert">{{ $errors->first('time') }}</div>@endif
<div class="card">
    <form method="POST" action="{{ route('admin.reservations.store') }}">
        @csrf
        <label for="customer_id">お客様</label>
        <select id="customer_id" name="customer_id">
            <option value="">選んでください</option>
            @foreach ($customers as $c)
                <option value="{{ $c->id }}" @selected(old('customer_id', $selectedCustomer) == $c->id)>{{ $c->name }}{{ $c->phone ? '（'.$c->phone.'）' : '' }}</option>
            @endforeach
        </select>
        @error('customer_id')<p class="error">{{ $message }}</p>@enderror
        <p class="muted" style="margin:4px 0 0">初めての方は <a href="{{ route('admin.customers.create') }}">顧客を登録</a> してから予約してください。</p>

        <label for="menu_id">メニュー</label>
        <select id="menu_id" name="menu_id">
            @foreach ($menus as $m)
                <option value="{{ $m->id }}" @selected(old('menu_id') == $m->id)>{{ $m->name }}（{{ $m->duration_minutes }}分・{{ number_format($m->price) }}円）</option>
            @endforeach
        </select>
        @error('menu_id')<p class="error">{{ $message }}</p>@enderror

        <div class="row" style="gap:12px;align-items:flex-start">
            <div style="flex:1"><label for="date">日付</label><input type="date" id="date" name="date" value="{{ old('date', $date) }}">
                @error('date')<p class="error">{{ $message }}</p>@enderror</div>
            <div style="flex:1"><label for="time">開始時刻</label>
                <select id="time" name="time">
                    @for ($t = \Carbon\CarbonImmutable::parse(config('shop.open')); $t->lessThan(\Carbon\CarbonImmutable::parse(config('shop.close'))); $t = $t->addMinutes(config('shop.slot_minutes')))
                        <option value="{{ $t->format('H:i') }}" @selected(old('time') === $t->format('H:i'))>{{ $t->format('H:i') }}</option>
                    @endfor
                </select></div>
        </div>
        <label for="note">メモ</label>
        <textarea id="note" name="note">{{ old('note') }}</textarea>
        <div class="row" style="margin-top:18px">
            <button class="btn">登録する</button>
            <a class="btn sub" href="{{ route('admin.calendar') }}">戻る</a>
        </div>
    </form>
</div>
@endsection
