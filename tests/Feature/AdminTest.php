<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Menu;
use App\Models\Reservation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-21 09:00', 'Asia/Tokyo')); // 月曜
    }

    public static function adminUrls(): array
    {
        return [
            'カレンダー' => ['/admin'],
            '顧客' => ['/admin/customers'],
            'メニュー' => ['/admin/menus'],
            '予約の登録' => ['/admin/reservations/create'],
        ];
    }

    #[Test]
    #[DataProvider('adminUrls')]
    public function ログインしていないとき、管理画面に入れずログイン画面へ移る(string $url): void
    {
        $response = $this->get($url);

        $response->assertRedirect('/admin/login');
    }

    #[Test]
    public function パスワードが違うとき、ログインできない(): void
    {
        User::factory()->create(['email' => 'staff@example.com']);

        $response = $this->post('/admin/login', ['email' => 'staff@example.com', 'password' => 'wrong']);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    #[Test]
    public function 正しいパスワードのとき、ログインしてカレンダーへ移る(): void
    {
        $user = User::factory()->create(['email' => 'staff@example.com']);

        $response = $this->post('/admin/login', ['email' => 'staff@example.com', 'password' => 'password']);

        $response->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);
    }

    #[Test]
    public function 名前で検索したとき、その顧客だけが表示される(): void
    {
        Customer::factory()->create(['name' => '架空 花子', 'phone' => '090-0000-1111']);
        Customer::factory()->create(['name' => '見本 太郎', 'phone' => '090-0000-2222']);

        $response = $this->actingAs(User::factory()->create())->get('/admin/customers?q=花子');

        $response->assertOk()->assertSee('架空 花子')->assertDontSee('見本 太郎');
    }

    #[Test]
    public function 電話番号の一部で検索したとき、その顧客だけが表示される(): void
    {
        Customer::factory()->create(['name' => '架空 花子', 'phone' => '090-0000-1111']);
        Customer::factory()->create(['name' => '見本 太郎', 'phone' => '090-0000-2222']);

        $response = $this->actingAs(User::factory()->create())->get('/admin/customers?q=2222');

        $response->assertOk()->assertSee('見本 太郎')->assertDontSee('架空 花子');
    }

    #[Test]
    public function 顧客を登録したとき、台帳に保存される(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->post('/admin/customers', ['name' => '架空 一郎', 'phone' => '090-0000-3333', 'note' => '肩こりが強め']);

        $response->assertRedirect();
        $this->assertSame('肩こりが強め', Customer::sole()->note);
    }

    #[Test]
    public function 来店メモを編集したとき、台帳の内容が変わる(): void
    {
        $this->actingAs(User::factory()->create());
        $customer = Customer::factory()->create(['name' => '架空 一郎', 'note' => '肩こりが強め']);

        $response = $this->put("/admin/customers/{$customer->id}", ['name' => '架空 一郎', 'note' => '次回は60分コース希望']);

        $response->assertRedirect();
        $this->assertSame('次回は60分コース希望', $customer->fresh()->note);
    }

    #[Test]
    public function 名前が空のとき、顧客を登録できない(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->post('/admin/customers', ['name' => '']);

        $response->assertSessionHasErrors('name');
        $this->assertSame(0, Customer::count());
    }

    #[Test]
    public function 所要時間が30分単位でないとき、メニューを保存できない(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->post('/admin/menus', ['name' => 'ヘッドスパ', 'duration_minutes' => 45, 'price' => 3300]);

        $response->assertSessionHasErrors('duration_minutes');
    }

    #[Test]
    public function 所要時間が30分単位のとき、メニューを保存できる(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->post('/admin/menus', ['name' => 'ヘッドスパ', 'duration_minutes' => 30, 'price' => 3300, 'is_active' => '1']);

        $response->assertRedirect('/admin/menus');
        $this->assertSame(3300, Menu::sole()->price);
    }

    #[Test]
    public function 空いている時間を管理画面から登録したとき、予約が作られる(): void
    {
        $this->actingAs(User::factory()->create());
        $form = $this->reservationForm('10:00');

        $response = $this->post('/admin/reservations', $form);

        $response->assertRedirect('/admin?week=2026-12-21');
        $this->assertSame(1, Reservation::count());
    }

    #[Test]
    public function 重なる時間を管理画面から登録したとき、エラーになり予約は増えない(): void
    {
        $this->actingAs(User::factory()->create());
        $form = $this->reservationForm('10:00');
        $this->post('/admin/reservations', $form);

        $response = $this->post('/admin/reservations', ['time' => '10:30'] + $form);

        $response->assertSessionHasErrors(['time' => 'その時間はすでに予約が入っています。']);
        $this->assertSame(1, Reservation::count());
    }

    #[Test]
    public function 予約があるとき、週カレンダーに時刻とお名前が表示される(): void
    {
        $this->actingAs(User::factory()->create());
        $this->bookedReservation();

        $response = $this->get('/admin');

        $response->assertOk()->assertSee('14:00 架空 さくら')->assertSee('定休日');
    }

    #[Test]
    public function 予約をキャンセルしたとき、週カレンダーから消える(): void
    {
        $this->actingAs(User::factory()->create());
        $reservation = $this->bookedReservation();

        $this->post("/admin/reservations/{$reservation->id}/cancel")->assertRedirect();

        $this->get('/admin')->assertDontSee('14:00 架空 さくら');
    }

    private function reservationForm(string $time): array
    {
        $customer = Customer::factory()->create();
        $menu = Menu::factory()->create(['duration_minutes' => 60]);

        return ['customer_id' => $customer->id, 'menu_id' => $menu->id, 'date' => '2026-12-21', 'time' => $time];
    }

    private function bookedReservation(): Reservation
    {
        $customer = Customer::factory()->create(['name' => '架空 さくら']);
        $menu = Menu::factory()->create(['name' => 'ボディケア60分']);

        return Reservation::create([
            'customer_id' => $customer->id, 'menu_id' => $menu->id, 'status' => 'booked',
            'starts_at' => '2026-12-23 14:00', 'ends_at' => '2026-12-23 15:00',
        ]);
    }
}
