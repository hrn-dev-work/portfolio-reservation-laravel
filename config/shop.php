<?php

declare(strict_types=1);

// 架空の店舗の設定。営業時間や定休日はここで変えられる
return [
    'name' => 'サロン こもれび（架空）',
    'timezone' => 'Asia/Tokyo',  // 画面・メール・営業時間はこの時刻で扱う（DB は UTC）
    'open' => '10:00',          // 開店
    'close' => '19:00',         // 閉店（施術はこの時刻までに終わる必要がある）
    'closed_weekdays' => [2],   // 定休日（0=日, 1=月, 2=火 ...）
    'slot_minutes' => 30,       // 予約を受け付ける時刻の刻み
    'booking_days_ahead' => 30, // お客様が何日先まで予約できるか
];
