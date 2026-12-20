<?php

declare(strict_types=1);

namespace App\Http\Controllers\Booking;

use App\Http\Controllers\Controller;
use App\Mail\ReservationConfirmedMail;
use App\Models\Customer;
use App\Models\Menu;
use App\Services\ReservationRuleException;
use App\Services\ReservationService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/** お客様向けの予約ページ（ログイン不要） */
class BookingController extends Controller
{
    public function index(Request $request, ReservationService $service)
    {
        $menus = Menu::active()->orderBy('id')->get();
        $menu = $menus->firstWhere('id', (int) $request->query('menu')) ?? $menus->first();

        $today = CarbonImmutable::today(config('shop.timezone'));
        $dates = collect(range(0, config('shop.booking_days_ahead') - 1))->map(fn ($i) => $today->addDays($i));
        $date = $request->filled('date') ? CarbonImmutable::parse($request->query('date'), config('shop.timezone'))->startOfDay() : $today;
        if ($date->lessThan($today) || $date->greaterThan($dates->last())) {
            $date = $today;
        }

        return view('booking.index', [
            'menus' => $menus,
            'menu' => $menu,
            'dates' => $dates,
            'date' => $date,
            'slots' => $menu ? $service->availableSlots($menu, $date) : [],
        ]);
    }

    public function store(Request $request, ReservationService $service)
    {
        $data = $request->validate([
            'menu_id' => ['required', 'exists:menus,id'],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'name' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [], ['name' => 'お名前', 'email' => 'メールアドレス', 'phone' => '電話番号', 'time' => '時間']);

        $menu = Menu::active()->findOrFail($data['menu_id']);
        $start = CarbonImmutable::parse($data['date'].' '.$data['time'], config('shop.timezone'));

        if ($start->greaterThan(CarbonImmutable::today(config('shop.timezone'))->addDays(config('shop.booking_days_ahead')))) {
            return back()->withInput()->withErrors(['time' => 'その日はまだ予約を受け付けていません。']);
        }

        try {
            $reservation = DB::transaction(function () use ($data, $menu, $start, $service) {
                // 同じメールアドレスのお客様がいれば、その方の予約として登録する
                $customer = Customer::firstOrCreate(
                    ['email' => mb_strtolower($data['email'])],
                    ['name' => $data['name'], 'phone' => $data['phone']],
                );

                return $service->book($customer, $menu, $start, 'web', $data['note'] ?? null);
            });
        } catch (ReservationRuleException $e) {
            return back()->withInput()->withErrors(['time' => $e->getMessage().' 別の時間をお選びください。']);
        }

        Mail::to($reservation->customer->email)->send(new ReservationConfirmedMail($reservation));

        // 完了ページには、今の申し込みの内容だけを表示する（URLに予約IDを出さない）
        return redirect()->route('booking.thanks')->with('booked', [
            'menu' => $menu->name,
            'starts_at' => $reservation->starts_at->isoFormat('YYYY年M月D日（ddd）H:mm'),
        ]);
    }

    public function thanks(Request $request)
    {
        $booked = $request->session()->get('booked');
        if (! $booked) {
            return redirect()->route('booking.index');
        }

        return view('booking.thanks', ['booked' => $booked]);
    }
}
