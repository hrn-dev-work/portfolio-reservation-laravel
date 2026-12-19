@extends('layouts.admin')
@section('title', '予約カレンダー')
@section('style')
    .week { display: grid; grid-template-columns: 56px repeat(7, 1fr); background: #fff; border: 1px solid var(--line); border-radius: 10px; overflow: hidden; }
    .week .head { padding: 8px; text-align: center; font-weight: 700; border-bottom: 1px solid var(--line); background: #f1f4f3; font-size: .9rem; }
    .week .head.today { background: var(--main); color: #fff; }
    .week .head.closed { color: #a0a8b0; }
    .week .times { border-right: 1px solid var(--line); }
    .week .times div { height: 56px; font-size: .75rem; color: var(--muted); text-align: right; padding: 2px 6px; border-bottom: 1px dashed var(--line); }
    .week .day { position: relative; border-right: 1px solid var(--line); background: repeating-linear-gradient(#fff 0 55px, #eef1f3 55px 56px); }
    .week .day.closed { background: repeating-linear-gradient(45deg, #f4f5f6 0 8px, #eceff1 8px 16px); }
    .rsv { position: absolute; left: 4px; right: 4px; border-radius: 6px; padding: 3px 6px; font-size: .78rem; line-height: 1.35; background: var(--main-soft); border-left: 4px solid var(--main); overflow: hidden; }
    .rsv.web { background: #e8f0fe; border-left-color: #2a5bd7; }
    .rsv b { display: block; }
    .rsv.short { white-space: nowrap; text-overflow: ellipsis; padding-top: 4px; }
    .rsv.short b { display: inline; margin-right: 4px; }
    .legend { display: flex; gap: 14px; font-size: .85rem; color: var(--muted); margin-top: 10px; }
    .legend span::before { content: ""; display: inline-block; width: 10px; height: 10px; border-radius: 2px; margin-right: 4px; background: var(--main); }
    .legend span.web::before { background: #2a5bd7; }
@endsection
@section('content')
@php
    $open = \Carbon\CarbonImmutable::parse(config('shop.open'));
    $minuteHeight = 56 / 60;
@endphp
<div class="row" style="margin-bottom:14px">
    <h1 style="margin:0">予約カレンダー</h1>
    <span class="muted">{{ $days->first()->isoFormat('YYYY年M月D日') }} 〜 {{ $days->last()->isoFormat('M月D日') }}</span>
    <div class="spacer"></div>
    <a class="btn sub" href="{{ route('admin.calendar', ['week' => $prevWeek]) }}">← 前の週</a>
    <a class="btn sub" href="{{ route('admin.calendar') }}">今週</a>
    <a class="btn sub" href="{{ route('admin.calendar', ['week' => $nextWeek]) }}">次の週 →</a>
    <a class="btn" href="{{ route('admin.reservations.create') }}">＋ 予約を登録</a>
</div>
<div class="week">
    <div class="head"></div>
    @foreach ($days as $day)
        @php $closed = in_array($day->dayOfWeek, config('shop.closed_weekdays'), true); @endphp
        <div class="head {{ $day->isToday() ? 'today' : '' }} {{ $closed ? 'closed' : '' }}">
            {{ $day->isoFormat('M/D（ddd）') }}{{ $closed ? ' 定休日' : '' }}
        </div>
    @endforeach
    <div class="times">
        @foreach ($hours as $h)<div>{{ $h }}:00</div>@endforeach
    </div>
    @foreach ($days as $day)
        @php $closed = in_array($day->dayOfWeek, config('shop.closed_weekdays'), true); @endphp
        <div class="day {{ $closed ? 'closed' : '' }}" style="height: {{ count($hours) * 56 }}px">
            @foreach ($reservations->get($day->toDateString(), []) as $r)
                @php
                    $top = ($r->starts_at->hour * 60 + $r->starts_at->minute - ($open->hour * 60 + $open->minute)) * $minuteHeight;
                    $height = $r->menu->duration_minutes * $minuteHeight - 2;
                @endphp
                <a href="{{ route('admin.customers.show', $r->customer) }}" class="rsv {{ $r->source }} {{ $r->menu->duration_minutes <= 30 ? 'short' : '' }}" style="top: {{ $top }}px; height: {{ $height }}px; text-decoration:none; color:inherit">
                    <b>{{ $r->starts_at->format('H:i') }} {{ $r->customer->name }}</b>{{ $r->menu->name }}
                </a>
            @endforeach
        </div>
    @endforeach
</div>
<div class="legend"><span>電話などでスタッフが登録</span><span class="web">予約ページから</span></div>
@endsection
