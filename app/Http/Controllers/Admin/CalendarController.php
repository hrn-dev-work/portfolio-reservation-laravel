<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Casts\ShopDateTime;
use App\Http\Controllers\Controller;
use App\Models\Reservation;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** 週表示のカレンダー（月曜はじまり） */
class CalendarController extends Controller
{
    public function index(Request $request)
    {
        $base = $request->filled('week')
            ? CarbonImmutable::parse($request->query('week'), config('shop.timezone'))
            : CarbonImmutable::today(config('shop.timezone'));
        $monday = $base->startOfWeek(CarbonImmutable::MONDAY);
        $days = collect(range(0, 6))->map(fn ($i) => $monday->addDays($i));

        $reservations = Reservation::with(['customer', 'menu'])
            ->booked()
            ->where('starts_at', '>=', ShopDateTime::toUtc($monday)->format('Y-m-d H:i:s'))
            ->where('starts_at', '<', ShopDateTime::toUtc($monday->addDays(7))->format('Y-m-d H:i:s'))
            ->orderBy('starts_at')
            ->get()
            ->groupBy(fn ($r) => $r->starts_at->toDateString());

        return view('admin.calendar', [
            'days' => $days,
            'reservations' => $reservations,
            'prevWeek' => $monday->subWeek()->toDateString(),
            'nextWeek' => $monday->addWeek()->toDateString(),
            'hours' => range((int) config('shop.open'), (int) config('shop.close') - 1),
        ]);
    }
}
