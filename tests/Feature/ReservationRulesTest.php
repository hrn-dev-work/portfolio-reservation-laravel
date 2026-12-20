<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Menu;
use App\Models\Reservation;
use App\Services\ReservationRuleException;
use App\Services\ReservationService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * 予約のルールのテスト。
 * 「今」は 2026-12-21（月）9:00 に固定。12-22（火）は定休日、営業時間は 10:00〜19:00。
 */
class ReservationRulesTest extends TestCase
{
    use RefreshDatabase;

    private ReservationService $service;

    private Menu $cut;      // 60分

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-21 09:00', 'Asia/Tokyo'));
        $this->service = app(ReservationService::class);
        $this->cut = Menu::factory()->create(['name' => 'カット', 'duration_minutes' => 60]);
        $this->customer = Customer::factory()->create();
    }

    private function at(string $datetime): CarbonImmutable
    {
        return CarbonImmutable::parse($datetime, 'Asia/Tokyo');
    }

    private function bookAt(string $datetime, ?Menu $menu = null): Reservation
    {
        return $this->service->book($this->customer, $menu ?? $this->cut, $this->at($datetime));
    }

    #[Test]
    public function 空いている枠のとき、予約できる(): void
    {
        $r = $this->bookAt('2026-12-21 10:00');

        $this->assertSame('2026-12-21 11:00', $r->ends_at->format('Y-m-d H:i'));
        $this->assertDatabaseCount('reservations', 1);
    }

    #[Test]
    public function 時間が一部でも重なるとき、予約できない(): void
    {
        $this->bookAt('2026-12-21 10:00'); // 10:00〜11:00

        $this->expectException(ReservationRuleException::class);
        $this->expectExceptionMessage('すでに予約が入っています');
        $this->bookAt('2026-12-21 10:30');
    }

    #[Test]
    public function 長いメニューが後ろの予約にかぶるとき、予約できない(): void
    {
        $this->bookAt('2026-12-21 12:00'); // 12:00〜13:00
        $color = Menu::factory()->create(['name' => 'カット＋カラー', 'duration_minutes' => 120]);

        $this->assertSame('その時間はすでに予約が入っています。', $this->service->violation($color, $this->at('2026-12-21 11:00')));
    }

    #[Test]
    public function 前の予約の終わりと同時に始まるとき、予約できる(): void
    {
        $this->bookAt('2026-12-21 10:00'); // 〜11:00
        $this->bookAt('2026-12-21 11:00');

        $this->assertDatabaseCount('reservations', 2);
    }

    #[Test]
    public function 開店前に始まるとき、予約できない(): void
    {
        $this->assertStringContainsString('営業時間', $this->service->violation($this->cut, $this->at('2026-12-21 09:30')));
    }

    #[Test]
    public function 閉店時刻を過ぎて終わるとき、予約できない(): void
    {
        $violation = $this->service->violation($this->cut, $this->at('2026-12-21 18:30')); // 19:30に終わる

        $this->assertStringContainsString('営業時間', $violation);
    }

    #[Test]
    public function 閉店時刻ちょうどに終わるとき、予約できる(): void
    {
        $violation = $this->service->violation($this->cut, $this->at('2026-12-21 18:00')); // 19:00に終わる

        $this->assertNull($violation);
    }

    #[Test]
    public function 定休日のとき、予約できない(): void
    {
        $this->assertSame('定休日のため予約できません。', $this->service->violation($this->cut, $this->at('2026-12-22 10:00')));
    }

    #[Test]
    public function 過去の日時のとき、予約できない(): void
    {
        $this->assertSame('過去の日時は予約できません。', $this->service->violation($this->cut, $this->at('2026-12-20 10:00')));
    }

    #[Test]
    public function 開始時刻が30分刻みでないとき、予約できない(): void
    {
        $this->assertStringContainsString('30分刻み', $this->service->violation($this->cut, $this->at('2026-12-21 10:15')));
    }

    #[Test]
    public function キャンセルした枠のとき、また予約できる(): void
    {
        $first = $this->bookAt('2026-12-21 10:00');
        $this->service->cancel($first);

        $this->bookAt('2026-12-21 10:00');

        $this->assertSame(1, Reservation::booked()->count());
    }

    #[Test]
    public function 予約が入っているとき、空き枠の一覧から重なる時間が消える(): void
    {
        $this->bookAt('2026-12-21 13:00'); // 13:00〜14:00

        $slots = array_map(fn ($t) => $t->format('H:i'), $this->service->availableSlots($this->cut, $this->at('2026-12-21')));

        $this->assertSame('10:00', $slots[0]);
        $this->assertSame('18:00', end($slots)); // 60分のメニューは18:00が最後
        $this->assertNotContains('12:30', $slots); // 12:30〜13:30 は13:00の予約と重なる
        $this->assertNotContains('13:00', $slots);
        $this->assertNotContains('13:30', $slots);
        $this->assertContains('12:00', $slots);
        $this->assertContains('14:00', $slots);
    }

    #[Test]
    public function 定休日のとき、空き枠は0件になる(): void
    {
        $this->assertSame([], $this->service->availableSlots($this->cut, $this->at('2026-12-22')));
    }
}
