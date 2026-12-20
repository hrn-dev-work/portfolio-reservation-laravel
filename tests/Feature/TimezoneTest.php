<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Menu;
use App\Models\Reservation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** 日時は DB に UTC で入れ、画面では日本時間で見せる */
class TimezoneTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    #[Test]
    public function 日本時間の11時に予約したとき、_d_bには_ut_cの2時で保存される(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-21 09:00', 'Asia/Tokyo'));
        $menu = Menu::factory()->create(['duration_minutes' => 60]);
        $form = [
            'menu_id' => $menu->id, 'date' => '2026-12-23', 'time' => '11:00',
            'name' => '架空 花子', 'email' => 'hanako@example.com', 'phone' => '090-0000-1111',
        ];

        $this->post('/booking', $form)->assertRedirect('/booking/thanks');

        $row = DB::table('reservations')->sole();
        $this->assertSame('2026-12-23 02:00:00', $row->starts_at);
        $this->assertSame('2026-12-23 03:00:00', $row->ends_at);
    }

    #[Test]
    public function d_bに_ut_cの5時で入っている予約は、カレンダーに日本時間の14時で表示される(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-21 09:00', 'Asia/Tokyo'));
        $this->actingAs(User::factory()->create());
        $customer = Customer::factory()->create(['name' => '架空 さくら']);
        $menu = Menu::factory()->create();
        DB::table('reservations')->insert([
            'customer_id' => $customer->id, 'menu_id' => $menu->id, 'status' => 'booked', 'source' => 'admin',
            'starts_at' => '2026-12-23 05:00:00', 'ends_at' => '2026-12-23 06:00:00',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->get('/admin');

        $response->assertOk()->assertSee('14:00 架空 さくら');
    }

    #[Test]
    public function 予約を読み出したとき、日時は日本時間になる(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-21 09:00', 'Asia/Tokyo'));
        $reservation = Reservation::create([
            'customer_id' => Customer::factory()->create()->id, 'menu_id' => Menu::factory()->create()->id,
            'status' => 'booked', 'starts_at' => '2026-12-23 14:00', 'ends_at' => '2026-12-23 15:00',
        ]);

        $fresh = $reservation->fresh();

        $this->assertSame('2026-12-23 14:00 Asia/Tokyo', $fresh->starts_at->format('Y-m-d H:i e'));
    }

    #[Test]
    public function ut_cではまだ前日でも日本時間で翌日のとき、予約ページの今日は日本の日付になる(): void
    {
        // UTC 2026-12-21 15:30 は、日本時間 2026-12-22（火・定休日）0:30
        $this->travelTo(CarbonImmutable::parse('2026-12-21 15:30', 'UTC'));
        Menu::factory()->create(['duration_minutes' => 60]);

        $response = $this->get('/');

        $response->assertOk()->assertSee('時間を選ぶ（12月22日（火））');
    }
}
