<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Menu;
use App\Models\Reservation;
use App\Services\ReservationRuleException;
use App\Services\ReservationService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $this->travelTo(CarbonImmutable::parse('2026-12-21 09:00'));
        $this->service = app(ReservationService::class);
        $this->cut = Menu::factory()->create(['name' => 'カット', 'duration_minutes' => 60]);
        $this->customer = Customer::factory()->create();
    }

    private function at(string $datetime): CarbonImmutable
    {
        return CarbonImmutable::parse($datetime);
    }

    private function bookAt(string $datetime, ?Menu $menu = null): Reservation
    {
        return $this->service->book($this->customer, $menu ?? $this->cut, $this->at($datetime));
    }

    public function test_空いている枠は予約できる(): void
    {
        $r = $this->bookAt('2026-12-21 10:00');

        $this->assertSame('2026-12-21 11:00', $r->ends_at->format('Y-m-d H:i'));
        $this->assertDatabaseCount('reservations', 1);
    }

    public function test_時間が一部でも重なる予約はできない(): void
    {
        $this->bookAt('2026-12-21 10:00'); // 10:00〜11:00

        $this->expectException(ReservationRuleException::class);
        $this->expectExceptionMessage('すでに予約が入っています');
        $this->bookAt('2026-12-21 10:30');
    }

    public function test_長いメニューが後ろの予約にかぶる場合もできない(): void
    {
        $this->bookAt('2026-12-21 12:00'); // 12:00〜13:00
        $color = Menu::factory()->create(['name' => 'カット＋カラー', 'duration_minutes' => 120]);

        $this->assertSame('その時間はすでに予約が入っています。', $this->service->violation($color, $this->at('2026-12-21 11:00')));
    }

    public function test_前の予約の終わりと同時に始まる予約はできる(): void
    {
        $this->bookAt('2026-12-21 10:00'); // 〜11:00
        $this->bookAt('2026-12-21 11:00');

        $this->assertDatabaseCount('reservations', 2);
    }

    public function test_開店前に始まる予約はできない(): void
    {
        $this->assertStringContainsString('営業時間', $this->service->violation($this->cut, $this->at('2026-12-21 09:30')));
    }

    public function test_閉店時刻を過ぎて終わる予約はできない(): void
    {
        $this->assertNull($this->service->violation($this->cut, $this->at('2026-12-21 18:00')));   // 19:00に終わる
        $this->assertStringContainsString('営業時間', $this->service->violation($this->cut, $this->at('2026-12-21 18:30')));
    }

    public function test_定休日は予約できない(): void
    {
        $this->assertSame('定休日のため予約できません。', $this->service->violation($this->cut, $this->at('2026-12-22 10:00')));
    }

    public function test_過去の日時は予約できない(): void
    {
        $this->assertSame('過去の日時は予約できません。', $this->service->violation($this->cut, $this->at('2026-12-20 10:00')));
    }

    public function test_開始時刻は30分刻み(): void
    {
        $this->assertStringContainsString('30分刻み', $this->service->violation($this->cut, $this->at('2026-12-21 10:15')));
    }

    public function test_キャンセルした枠はまた予約できる(): void
    {
        $first = $this->bookAt('2026-12-21 10:00');
        $this->service->cancel($first);

        $this->bookAt('2026-12-21 10:00');

        $this->assertSame(1, Reservation::booked()->count());
    }

    public function test_空き枠の一覧から埋まっている時間が消える(): void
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

    public function test_定休日の空き枠は0件(): void
    {
        $this->assertSame([], $this->service->availableSlots($this->cut, $this->at('2026-12-22')));
    }
}
