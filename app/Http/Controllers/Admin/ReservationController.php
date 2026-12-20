<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Menu;
use App\Models\Reservation;
use App\Services\ReservationRuleException;
use App\Services\ReservationService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** 電話などで受けた予約をスタッフが登録する */
class ReservationController extends Controller
{
    public function create(Request $request)
    {
        return view('admin.reservations.create', [
            'customers' => Customer::orderBy('kana')->orderBy('id')->get(),
            'menus' => Menu::active()->orderBy('id')->get(),
            'selectedCustomer' => $request->query('customer'),
            'date' => $request->query('date', CarbonImmutable::today(config('shop.timezone'))->toDateString()),
        ]);
    }

    public function store(Request $request, ReservationService $service)
    {
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'menu_id' => ['required', 'exists:menus,id'],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [], ['customer_id' => 'お客様', 'menu_id' => 'メニュー', 'date' => '日付', 'time' => '時刻']);

        try {
            $reservation = $service->book(
                Customer::findOrFail($data['customer_id']),
                Menu::findOrFail($data['menu_id']),
                CarbonImmutable::parse($data['date'].' '.$data['time'], config('shop.timezone')),
                'admin',
                $data['note'] ?? null,
            );
        } catch (ReservationRuleException $e) {
            return back()->withInput()->withErrors(['time' => $e->getMessage()]);
        }

        return redirect()->route('admin.calendar', ['week' => $reservation->starts_at->toDateString()])
            ->with('status', '予約を登録しました。');
    }

    public function cancel(Reservation $reservation, ReservationService $service)
    {
        $service->cancel($reservation);

        return back()->with('status', '予約をキャンセルしました。');
    }
}
