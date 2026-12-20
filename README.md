# 小さなお店の予約と顧客を管理する。時間が重なる予約は登録できない（見本アプリ）

[![日本語](https://img.shields.io/badge/%E6%97%A5%E6%9C%AC%E8%AA%9E-0969da?style=for-the-badge)](./README.md) [![English](https://img.shields.io/badge/English-57606a?style=for-the-badge)](./README.en.md)

## これは何か

小さなお店向けの予約・顧客管理のWebアプリです。スタッフ用の **管理画面**（予約カレンダー・顧客台帳・メニュー）と、お客様用の **Web予約ページ** があり、どちらから入った予約も **同じルールで二重予約を防ぎます**。
「予約を電話・紙・LINEでばらばらに管理していて、二重予約や見落としが起きる」という困りごとに向けた見本です。

| 週表示の予約カレンダー（管理画面） | お客様向けの予約ページ |
|---|---|
| ![予約カレンダー](docs/screenshots/1-calendar.png) | ![予約ページ](docs/screenshots/2-booking.png) |

| 重なる予約は登録できない | 顧客台帳（来店メモ・予約の履歴） |
|---|---|
| ![二重予約のエラー](docs/screenshots/3-double-booking.png) | ![顧客の詳細](docs/screenshots/4-customer.png) |

## 誰向けか

- サロン・整体院・教室など、予約で動く小さなお店
- 電話の予約とWebの予約を、1つの台帳にまとめたい人

## できること

**スタッフ用（ログインが必要）**
- 週表示の予約カレンダー（定休日の表示、スタッフ登録とWeb予約の色分け）
- 電話などで受けた予約の登録・キャンセル
- 顧客台帳：検索（名前・ふりがな・電話・メール）、登録・編集、来店メモ、予約の履歴
- メニュー：名前・所要時間・料金、予約ページへの表示・非表示

**お客様用（ログイン不要）**
- メニュー → 日にち → **空いている時間だけ** を選んで予約
- 予約の確認メール
- 同じメールアドレスの方は、同じ顧客として台帳にまとまる

## やらないこと

- 予約時の支払い（事前のカード払い）はしません。
- スタッフごとの担当や、複数の席・部屋の管理はしません（1枠を1件で使う前提です）。
- **データはすべて架空**です（「サロン こもれび（架空）」・顧客・予約は実在しません）。

## 予約のルール

予約のルールは `app/Services/ReservationService.php` の一箇所にまとめ、管理画面・予約ページのどちらもここを通して登録します。

| ルール | テスト |
|---|---|
| 他の予約と時間が **一部でも重なる** 予約はできない | 重なる予約／長いメニューが後ろの予約にかぶる場合 |
| 前の予約の終わりと同時に始まる予約は **できる** | 11:00に終わる予約のあとに11:00開始 |
| 開店前に始まる・**閉店後に終わる** 予約はできない | 60分メニューは18:00開始まで、18:30開始は不可 |
| 定休日（火曜）は予約できない | 定休日の空き枠は0件 |
| 過去の日時は予約できない | |
| 開始時刻は30分刻み | 10:15開始は不可 |
| キャンセルした枠は、また予約できる | |
| 予約ページには、上のルールを満たす時間だけを出す | 埋まっている時間が一覧から消える |

営業時間・定休日・刻み・何日先まで受け付けるかは `config/shop.php` で変えられます。

## データの構造

```mermaid
erDiagram
    customers ||--o{ reservations : "予約する"
    menus ||--o{ reservations : "メニュー"
    customers {
        bigint id
        string name "お名前"
        string kana "ふりがな"
        string email
        string phone
        text note "来店メモ"
    }
    menus {
        bigint id
        string name
        int duration_minutes "所要時間"
        int price "料金（税込）"
        bool is_active "予約ページに表示"
    }
    reservations {
        bigint id
        bigint customer_id
        bigint menu_id
        datetime starts_at
        datetime ends_at
        string status "booked / cancelled"
        string source "admin / web"
        text note
    }
```

## 安全のための工夫

| 工夫 | 理由 |
|---|---|
| 予約の確認と登録を1つのトランザクションで行い、その日の予約行をロックする | ほぼ同時の申し込みで二重予約にならないように（MySQLなど行ロックのあるDBで有効） |
| 管理画面はログイン必須、ログインと予約の送信に回数制限 | 総当たり・連打を防ぐ |
| パスワードはハッシュ化して保存（Laravel標準） | |
| 予約完了ページのURLに予約IDを出さない | 他の人の予約内容を見られないように |
| 予約ページから選べないメニュー（非表示）は、送信されても受け付けない | 画面を書き換えた送信への対策 |
| メールアドレスは小文字にそろえて保存 | 同じ人が別の顧客として増えないように |
| 日時はDBにUTCで保存し、画面・メール・営業時間の判定だけ日本時間（`config/shop.php` の `timezone`）にする | サーバーやDBのタイムゾーン設定が変わっても、予約の時刻がずれないように |

## テスト

[![tests](https://github.com/hrn-dev-work/portfolio-reservation-laravel/actions/workflows/tests.yml/badge.svg)](https://github.com/hrn-dev-work/portfolio-reservation-laravel/actions/workflows/tests.yml) [![secret-audit](https://github.com/hrn-dev-work/portfolio-reservation-laravel/actions/workflows/secret-audit.yml/badge.svg)](https://github.com/hrn-dev-work/portfolio-reservation-laravel/actions/workflows/secret-audit.yml)

```bash
php artisan test
```

| ファイル | 内容 |
|---|---|
| `tests/Feature/ReservationRulesTest.php` | 予約のルール（13本） |
| `tests/Feature/AdminTest.php` | ログイン、顧客の検索・登録・編集、メニュー、予約の登録と二重予約のエラー、カレンダーとキャンセル（17本） |
| `tests/Feature/BookingTest.php` | 予約ページの空き時間、予約と確認メール、同じ顧客の判定、埋まった時間・非表示メニューの拒否（7本） |
| `tests/Feature/TimezoneTest.php` | DBにはUTCで入り、画面では日本時間で出ること。UTCではまだ前日の時間帯でも、予約ページの「今日」が日本の日付になること（4本） |

テストでは「今」を 2026-12-21（月）9:00（日本時間）に固定して、日付に左右されないようにしています。

## 動かし方

必要なもの：PHP 8.3以上、Composer（Windowsなら [Laravel Herd](https://herd.laravel.com/windows) が手軽です）

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite   # Windowsは: type nul > database\database.sqlite
php artisan migrate --seed       # 架空のメニュー・顧客30人・予約約100件が入ります
php artisan serve
```

- 予約ページ：http://localhost:8000
- 管理画面：http://localhost:8000/admin （デモ用ログイン `demo@example.com` / `password`）
- 確認メールは `MAIL_MAILER=log` のため `storage/logs/laravel.log` に出ます

## 実際の案件で使うときの線引き

- 本番サーバーへの反映は、手順書をお渡しして発注者さま側で行っていただく形を基本にします。
- 個人情報を扱うため、本番ではHTTPS、バックアップ、管理者アカウントの管理（デモ用パスワードは使わない）を前提にします。
- 決済（事前カード払い）は別の作品 [portfolio-stripe-checkout-laravel](https://github.com/hrn-dev-work/portfolio-stripe-checkout-laravel) の仕組みを組み込めます。

## 使った技術

Laravel 13 / PHP 8.3 / SQLite（MySQLにも切り替え可）/ Blade / PHPUnit / GitHub Actions

## 主なファイル

| ファイル | 役割 |
|---|---|
| `app/Services/ReservationService.php` | 予約のルール・空き時間の計算・登録 |
| `app/Http/Controllers/Booking/BookingController.php` | お客様向けの予約ページ |
| `app/Http/Controllers/Admin/*` | 管理画面（カレンダー・予約・顧客・メニュー・ログイン） |
| `config/shop.php` | 営業時間・定休日などの設定 |
| `database/seeders/DatabaseSeeder.php` | 架空データ |

エージェント（AI）向けのメモは英語のみです（`CONTEXT.md`、`docs/agents/`）。

---

作成：HRN（ポートフォリオ用のサンプル）
