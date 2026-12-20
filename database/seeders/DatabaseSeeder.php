<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Menu;
use App\Models\Reservation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * 画面を確かめるための架空データ。
 * スタッフ1名、メニュー5件、顧客30人、前後2週間の予約 約100件。
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(20261220); // 毎回同じデータになるように

        User::create([
            'name' => 'デモ スタッフ',
            'email' => 'demo@example.com',
            'password' => 'password', // デモ用。本番では使わない
        ]);

        $menus = collect([
            ['ボディケア60分', 60, 6600],
            ['ボディケア90分', 90, 9350],
            ['ヘッドスパ30分', 30, 3300],
            ['足つぼ60分', 60, 5500],
            ['初回カウンセリング＋施術', 90, 7700],
        ])->map(fn ($m) => Menu::create(['name' => $m[0], 'duration_minutes' => $m[1], 'price' => $m[2]]));

        $family = ['架空', '見本', '仮名', '例示', '試験', '模擬', '想定', '空想'];
        $familyKana = ['かくう', 'みほん', 'かめい', 'れいじ', 'しけん', 'もぎ', 'そうてい', 'くうそう'];
        $given = ['花子', '太郎', 'さくら', '一郎', '美咲', '健', 'ゆい', '翔', 'あおい', '陽菜'];
        $givenKana = ['はなこ', 'たろう', 'さくら', 'いちろう', 'みさき', 'けん', 'ゆい', 'しょう', 'あおい', 'ひな'];
        $notes = [null, null, '肩こりが強め。強めの圧が好み', '腰痛あり。うつ伏せは短めに', '会話は少なめが好み', 'アロマは柑橘系', null, '妊娠中のため要確認（架空）'];

        $customers = collect(range(0, 29))->map(function ($i) use ($family, $familyKana, $given, $givenKana, $notes) {
            $f = $i % 8;
            $g = intdiv($i, 3) % 10;

            return Customer::create([
                'name' => $family[$f].' '.$given[$g],
                'kana' => $familyKana[$f].' '.$givenKana[$g],
                'email' => sprintf('guest%02d@example.com', $i + 1),
                'phone' => sprintf('090-0000-%04d', 1000 + $i * 37),
                'note' => $notes[$i % count($notes)],
            ]);
        });

        $today = CarbonImmutable::today(config('shop.timezone'));
        $count = 0;
        for ($d = -14; $d <= 14; $d++) {
            $day = $today->addDays($d);
            if (in_array($day->dayOfWeek, config('shop.closed_weekdays'), true)) {
                continue;
            }
            $t = $day->setTimeFromTimeString(config('shop.open'));
            $close = $day->setTimeFromTimeString(config('shop.close'));
            while (true) {
                $t = $t->addMinutes(30 * mt_rand(0, 3)); // 空き時間をランダムに入れる
                $menu = $menus[mt_rand(0, $menus->count() - 1)];
                $end = $t->addMinutes($menu->duration_minutes);
                if ($end->greaterThan($close)) {
                    break;
                }
                Reservation::create([
                    'customer_id' => $customers[mt_rand(0, 29)]->id,
                    'menu_id' => $menu->id,
                    'starts_at' => $t,
                    'ends_at' => $end,
                    'status' => mt_rand(1, 12) === 1 ? Reservation::CANCELLED : Reservation::BOOKED,
                    'source' => mt_rand(1, 3) === 1 ? 'web' : 'admin',
                ]);
                $count++;
                $t = $end;
            }
        }

        $this->command?->info("予約を{$count}件作りました。ログイン：demo@example.com / password");
    }
}
