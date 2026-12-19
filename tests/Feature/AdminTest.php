<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Menu;
use App\Models\Reservation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-21 09:00')); // 月曜
    }

    public function test_ログインしないと管理画面に入れない(): void
    {
        foreach (['/admin', '/admin/customers', '/admin/menus', '/admin/reservations/create'] as $url) {
            $this->get($url)->assertRedirect('/admin/login');
        }
    }

    public function test_正しいパスワードでログインできる(): void
    {
        $user = User::factory()->create(['email' => 'staff@example.com']);

        $this->post('/admin/login', ['email' => 'staff@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/admin/login', ['email' => 'staff@example.com', 'password' => 'password'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);
    }

    public function test_顧客を名前や電話番号で検索できる(): void
    {
        Customer::factory()->create(['name' => '架空 花子', 'phone' => '090-0000-1111']);
        Customer::factory()->create(['name' => '見本 太郎', 'phone' => '090-0000-2222']);

        $this->actingAs(User::factory()->create())
            ->get('/admin/customers?q=花子')->assertOk()->assertSee('架空 花子')->assertDontSee('見本 太郎');
        $this->get('/admin/customers?q=2222')->assertSee('見本 太郎')->assertDontSee('架空 花子');
    }

    public function test_顧客を登録・編集できる(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/admin/customers', ['name' => '架空 一郎', 'phone' => '090-0000-3333', 'note' => '肩こりが強め'])
            ->assertRedirect();
        $c = Customer::sole();
        $this->put("/admin/customers/{$c->id}", ['name' => '架空 一郎', 'note' => '次回は60分コース希望'])->assertRedirect();

        $this->assertSame('次回は60分コース希望', $c->fresh()->note);
        $this->post('/admin/customers', ['name' => ''])->assertSessionHasErrors('name');
    }

    public function test_メニューの所要時間は30分単位(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/admin/menus', ['name' => 'ヘッドスパ', 'duration_minutes' => 45, 'price' => 3300])
            ->assertSessionHasErrors('duration_minutes');
        $this->post('/admin/menus', ['name' => 'ヘッドスパ', 'duration_minutes' => 30, 'price' => 3300, 'is_active' => '1'])
            ->assertRedirect('/admin/menus');
    }

    public function test_管理画面から予約を登録でき_重なる予約はエラーになる(): void
    {
        $this->actingAs(User::factory()->create());
        $customer = Customer::factory()->create();
        $menu = Menu::factory()->create(['duration_minutes' => 60]);
        $form = ['customer_id' => $customer->id, 'menu_id' => $menu->id, 'date' => '2026-12-21', 'time' => '10:00'];

        $this->post('/admin/reservations', $form)->assertRedirect('/admin?week=2026-12-21');
        $this->post('/admin/reservations', ['time' => '10:30'] + $form)
            ->assertSessionHasErrors(['time' => 'その時間はすでに予約が入っています。']);

        $this->assertSame(1, Reservation::count());
    }

    public function test_週カレンダーに予約が表示され_キャンセルすると消える(): void
    {
        $this->actingAs(User::factory()->create());
        $customer = Customer::factory()->create(['name' => '架空 さくら']);
        $menu = Menu::factory()->create(['name' => 'ボディケア60分']);
        $r = Reservation::create([
            'customer_id' => $customer->id, 'menu_id' => $menu->id, 'status' => 'booked',
            'starts_at' => '2026-12-23 14:00', 'ends_at' => '2026-12-23 15:00',
        ]);

        $this->get('/admin')->assertOk()->assertSee('14:00 架空 さくら')->assertSee('定休日');

        $this->post("/admin/reservations/{$r->id}/cancel")->assertRedirect();
        $this->get('/admin')->assertDontSee('14:00 架空 さくら');
    }
}
