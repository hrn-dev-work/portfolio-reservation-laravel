<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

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
            ? CarbonImmutable::parse($request->query('week'))
            : CarbonImmutable::today();
        $monday = $base->startOfWeek(CarbonImmutable::MONDAY);
        $days = collect(range(0, 6))->map(fn ($i) => $monday->addDays($i));

        $reservations = Reservation::with(['customer', 'menu'])
            ->booked()
            ->whereBetween('starts_at', [$monday, $monday->addDays(7)])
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
