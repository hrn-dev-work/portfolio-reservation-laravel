@extends('layouts.booking')
@section('title', 'ご予約')
@section('main_class', 'narrow')
@section('style')
    .steps h2 { font-size: 1rem; margin: 0 0 10px; }
    .steps h2 span { display: inline-block; width: 24px; height: 24px; line-height: 24px; text-align: center; border-radius: 50%; background: var(--main); color: #fff; margin-right: 8px; font-size: .85rem; }
    .chips { display: flex; flex-wrap: wrap; gap: 8px; }
    .chips a, .chips label { display: inline-block; border: 1px solid #cfd6dc; border-radius: 8px; padding: 8px 12px; text-decoration: none; color: var(--text); background: #fff; font-weight: 400; margin: 0; cursor: pointer; }
    .chips a.on { border-color: var(--main); background: var(--main-soft); color: var(--main); font-weight: 700; }
    .chips a.off { color: #b3bac1; background: #f4f5f6; pointer-events: none; }
    .chips input { display: none; }
    .chips input:checked + span { color: var(--main); font-weight: 700; }
    .chips label:has(input:checked) { border-color: var(--main); background: var(--main-soft); }
    .menu-list a { display: flex; justify-content: space-between; width: 100%; }
@endsection
@section('content')
<h1>ご予約</h1>
@if ($errors->has('time'))<div class="alert">{{ $errors->first('time') }}</div>@endif

<div class="steps">
<div class="card">
    <h2><span>1</span>メニューを選ぶ</h2>
    <div class="chips menu-list">
        @foreach ($menus as $m)
            <a href="{{ route('booking.index', ['menu' => $m->id, 'date' => $date->toDateString()]) }}" class="{{ $menu && $menu->id === $m->id ? 'on' : '' }}">
                <span>{{ $m->name }}（{{ $m->duration_minutes }}分）</span><span>{{ number_format($m->price) }}円</span>
            </a>
        @endforeach
    </div>
</div>

<div class="card">
    <h2><span>2</span>日にちを選ぶ</h2>
    <div class="chips">
        @foreach ($dates->take(14) as $d)
            @php $closed = in_array($d->dayOfWeek, config('shop.closed_weekdays'), true); @endphp
            <a href="{{ route('booking.index', ['menu' => $menu?->id, 'date' => $d->toDateString()]) }}" class="{{ $d->isSameDay($date) ? 'on' : '' }} {{ $closed ? 'off' : '' }}">
                {{ $d->isoFormat('M/D（ddd）') }}{{ $closed ? ' 休' : '' }}
            </a>
        @endforeach
    </div>
</div>

<form method="POST" action="{{ route('booking.store') }}">
    @csrf
    <input type="hidden" name="menu_id" value="{{ $menu?->id }}">
    <input type="hidden" name="date" value="{{ $date->toDateString() }}">
    <div class="card">
        <h2><span>3</span>時間を選ぶ（{{ $date->isoFormat('M月D日（ddd）') }}）</h2>
        @if (count($slots) === 0)
            <p class="muted">この日は空いている時間がありません。別の日をお選びください。</p>
        @else
            <div class="chips">
                @foreach ($slots as $s)
                    <label><input type="radio" name="time" value="{{ $s->format('H:i') }}" @checked(old('time') === $s->format('H:i'))><span>{{ $s->format('H:i') }}</span></label>
                @endforeach
            </div>
        @endif
    </div>

    @if (count($slots) > 0)
    <div class="card">
        <h2><span>4</span>お客様の情報</h2>
        <label for="name">お名前</label>
        <input type="text" id="name" name="name" value="{{ old('name') }}" placeholder="例：山田 花子（架空）">
        @error('name')<p class="error">{{ $message }}</p>@enderror
        <label for="email">メールアドレス</label>
        <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="例：hanako@example.com">
        @error('email')<p class="error">{{ $message }}</p>@enderror
        <label for="phone">電話番号</label>
        <input type="text" id="phone" name="phone" value="{{ old('phone') }}" placeholder="例：090-0000-0000">
        @error('phone')<p class="error">{{ $message }}</p>@enderror
        <label for="note">ご要望（任意）</label>
        <textarea id="note" name="note">{{ old('note') }}</textarea>
        <button class="btn" style="width:100%;margin-top:16px;padding:12px">この内容で予約する</button>
    </div>
    @endif
</form>
</div>
@endsection
