{{ $reservation->customer->name }} 様

{{ config('shop.name') }}です。ご予約を受け付けました。

■ メニュー：{{ $reservation->menu->name }}（{{ $reservation->menu->duration_minutes }}分・{{ number_format($reservation->menu->price) }}円）
■ 日時：{{ $reservation->starts_at->isoFormat('YYYY年M月D日（ddd）H:mm') }}〜{{ $reservation->ends_at->format('H:i') }}

変更・キャンセルはお電話でご連絡ください。

※このメールはポートフォリオ用の架空の店舗から送られたサンプルです。
