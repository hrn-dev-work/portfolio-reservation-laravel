<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/** 予約のルールに合わないときの例外。メッセージはそのまま画面に出せる日本語 */
class ReservationRuleException extends RuntimeException {}
