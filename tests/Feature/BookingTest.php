<?php

namespace Tests\Feature;

use App\Mail\ReservationConfirmedMail;
use App\Models\Customer;
use App\Models\Menu;
use App\Models\Reservation;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** お客様向けの予約ページ */
class BookingTest extends TestCase
{
    use RefreshDatabase;

    private Menu $menu;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-21 09:00')); // 月曜
        Mail::fake();
        $this->menu = Menu::factory()->create(['name' => 'ボディケア60分', 'duration_minutes' => 60]);
    }

    private function form(array $override = []): array
    {
        return $override + [
            'menu_id' => $this->menu->id, 'date' => '2026-12-23', 'time' => '11:00',
            'name' => '架空 花子', 'email' => 'Hanako@Example.com', 'phone' => '090-0000-1111',
        ];
    }

    public function test_空いている時間が表示される(): void
    {
        $this->get('/?date=2026-12-23')->assertOk()
            ->assertSee('ボディケア60分')->assertSee('10:00')->assertSee('18:00');
    }

    public function test_定休日は空き時間が出ない(): void
    {
        $this->get('/?date=2026-12-22')->assertOk()->assertSee('空いている時間がありません');
    }

    public function test_予約すると顧客と予約が作られ確認メールが届く(): void
    {
        $this->post('/booking', $this->form())->assertRedirect('/booking/thanks');

        $r = Reservation::sole();
        $this->assertSame('web', $r->source);
        $this->assertSame('hanako@example.com', $r->customer->email); // 小文字にそろえる
        Mail::assertSent(ReservationConfirmedMail::class, fn ($m) => $m->hasTo('hanako@example.com'));

        $this->get('/booking/thanks')->assertSee('2026年12月23日（水）11:00');
    }

    public function test_同じメールアドレスのお客様は同じ顧客として扱う(): void
    {
        $this->post('/booking', $this->form());
        $this->post('/booking', $this->form(['time' => '15:00', 'email' => 'hanako@example.com']));

        $this->assertSame(1, Customer::count());
        $this->assertSame(2, Reservation::count());
    }

    public function test_埋まった時間への申し込みはエラーになりメールも送らない(): void
    {
        $this->post('/booking', $this->form());
        Mail::fake();

        $this->post('/booking', $this->form(['email' => 'other@example.com', 'time' => '11:30']))
            ->assertSessionHasErrors('time');

        $this->assertSame(1, Reservation::count());
        Mail::assertNothingSent();
    }

    public function test_非表示のメニューは予約できない(): void
    {
        $this->menu->update(['is_active' => false]);

        $this->post('/booking', $this->form())->assertNotFound();
    }

    public function test_完了ページは予約した直後しか見られない(): void
    {
        $this->get('/booking/thanks')->assertRedirect('/');
    }
}
