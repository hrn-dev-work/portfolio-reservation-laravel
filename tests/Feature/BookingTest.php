<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\ReservationConfirmedMail;
use App\Models\Customer;
use App\Models\Menu;
use App\Models\Reservation;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** お客様向けの予約ページ */
class BookingTest extends TestCase
{
    use RefreshDatabase;

    private Menu $menu;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-21 09:00', 'Asia/Tokyo')); // 月曜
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

    #[Test]
    public function 営業日を選んだとき、空いている時間が表示される(): void
    {
        $this->get('/?date=2026-12-23')->assertOk()
            ->assertSee('ボディケア60分')->assertSee('10:00')->assertSee('18:00');
    }

    #[Test]
    public function 定休日を選んだとき、空き時間が出ない(): void
    {
        $this->get('/?date=2026-12-22')->assertOk()->assertSee('空いている時間がありません');
    }

    #[Test]
    public function 予約したとき、顧客と予約が作られ確認メールが届く(): void
    {
        $this->post('/booking', $this->form())->assertRedirect('/booking/thanks');

        $r = Reservation::sole();
        $this->assertSame('web', $r->source);
        $this->assertSame('hanako@example.com', $r->customer->email); // 小文字にそろえる
        Mail::assertSent(ReservationConfirmedMail::class, fn ($m) => $m->hasTo('hanako@example.com'));

        $this->get('/booking/thanks')->assertSee('2026年12月23日（水）11:00');
    }

    #[Test]
    public function 同じメールアドレスで2回予約したとき、顧客は1人のまま(): void
    {
        $this->post('/booking', $this->form());
        $this->post('/booking', $this->form(['time' => '15:00', 'email' => 'hanako@example.com']));

        $this->assertSame(1, Customer::count());
        $this->assertSame(2, Reservation::count());
    }

    #[Test]
    public function 埋まった時間に申し込んだとき、エラーになりメールも送らない(): void
    {
        $this->post('/booking', $this->form());
        Mail::fake();

        $this->post('/booking', $this->form(['email' => 'other@example.com', 'time' => '11:30']))
            ->assertSessionHasErrors('time');

        $this->assertSame(1, Reservation::count());
        Mail::assertNothingSent();
    }

    #[Test]
    public function 非表示のメニューを送ったとき、予約できない(): void
    {
        $this->menu->update(['is_active' => false]);

        $this->post('/booking', $this->form())->assertNotFound();
    }

    #[Test]
    public function 予約していないとき、完了ページは見られない(): void
    {
        $this->get('/booking/thanks')->assertRedirect('/');
    }
}
