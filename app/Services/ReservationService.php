<?php

declare(strict_types=1);

namespace App\Services;

use App\Casts\ShopDateTime;
use App\Models\Customer;
use App\Models\Menu;
use App\Models\Reservation;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * 予約の業務ルールをまとめたクラス。
 * 画面（管理画面・お客様向けページ）はどちらもここを通して予約するので、ルールが1か所にまとまる。
 *
 * ルール
 *  1. 過去の日時は予約できない
 *  2. 定休日は予約できない
 *  3. 開店前に始まる・閉店後に終わる予約はできない
 *  4. 開始時刻は30分刻み
 *  5. 他の予約と時間が重なる予約はできない（キャンセル済みは数えない）
 */
class ReservationService
{
    /** ルールに合わない理由を返す。問題なければ null */
    public function violation(Menu $menu, CarbonImmutable $start, ?int $ignoreReservationId = null): ?string
    {
        $start = $this->toShopTime($start);
        $end = $start->addMinutes($menu->duration_minutes);
        [$open, $close] = $this->businessHours($start);

        if ($start->lessThan(CarbonImmutable::now())) {
            return '過去の日時は予約できません。';
        }
        if (in_array($start->dayOfWeek, config('shop.closed_weekdays'), true)) {
            return '定休日のため予約できません。';
        }
        if ($start->lessThan($open) || $end->greaterThan($close)) {
            return sprintf('営業時間（%s〜%s）内に終わる時間を選んでください。', config('shop.open'), config('shop.close'));
        }
        if ((int) abs($open->diffInMinutes($start)) % config('shop.slot_minutes') !== 0 || $start->second !== 0) {
            return sprintf('開始時刻は%d分刻みで選んでください。', config('shop.slot_minutes'));
        }

        $overlap = Reservation::booked()
            ->overlapping($start, $end)
            ->when($ignoreReservationId, fn ($q) => $q->whereKeyNot($ignoreReservationId))
            ->exists();
        if ($overlap) {
            return 'その時間はすでに予約が入っています。';
        }

        return null;
    }

    /**
     * 予約を登録する。同時に申し込まれても二重にならないよう、確認と登録を1つのトランザクションで行う。
     *
     * @throws ReservationRuleException
     */
    public function book(Customer $customer, Menu $menu, CarbonImmutable $start, string $source = 'admin', ?string $note = null): Reservation
    {
        $start = $this->toShopTime($start);

        return DB::transaction(function () use ($customer, $menu, $start, $source, $note) {
            // 同じ日（店の日付）の予約行をロックしてから重なりを確認する（MySQLなどで有効）
            $dayStart = $start->startOfDay();
            Reservation::booked()
                ->where('starts_at', '>=', ShopDateTime::toUtc($dayStart)->format('Y-m-d H:i:s'))
                ->where('starts_at', '<', ShopDateTime::toUtc($dayStart->addDay())->format('Y-m-d H:i:s'))
                ->lockForUpdate()
                ->get();

            if ($reason = $this->violation($menu, $start)) {
                throw new ReservationRuleException($reason);
            }

            return Reservation::create([
                'customer_id' => $customer->id,
                'menu_id' => $menu->id,
                'starts_at' => $start,
                'ends_at' => $start->addMinutes($menu->duration_minutes),
                'status' => Reservation::BOOKED,
                'source' => $source,
                'note' => $note,
            ]);
        });
    }

    public function cancel(Reservation $reservation): void
    {
        $reservation->update(['status' => Reservation::CANCELLED]);
    }

    /**
     * その日に、そのメニューで予約できる開始時刻の一覧
     *
     * @return CarbonImmutable[]
     */
    public function availableSlots(Menu $menu, CarbonImmutable $date): array
    {
        [$open, $close] = $this->businessHours($this->toShopTime($date));
        $slots = [];
        for ($t = $open; $t->addMinutes($menu->duration_minutes)->lessThanOrEqualTo($close); $t = $t->addMinutes(config('shop.slot_minutes'))) {
            if ($this->violation($menu, $t) === null) {
                $slots[] = $t;
            }
        }

        return $slots;
    }

    /** 営業時間や定休日は店の時刻で判定するので、受け取った日時を店のタイムゾーンにそろえる */
    private function toShopTime(CarbonImmutable $dateTime): CarbonImmutable
    {
        return $dateTime->setTimezone(config('shop.timezone'));
    }

    /** @return CarbonImmutable[] [開店, 閉店] */
    private function businessHours(CarbonImmutable $date): array
    {
        $day = $date->startOfDay();

        return [
            $day->setTimeFromTimeString(config('shop.open')),
            $day->setTimeFromTimeString(config('shop.close')),
        ];
    }
}
