<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reservation extends Model
{
    use HasFactory;

    public const BOOKED = 'booked';

    public const CANCELLED = 'cancelled';

    protected $fillable = ['customer_id', 'menu_id', 'starts_at', 'ends_at', 'status', 'source', 'note'];

    protected function casts(): array
    {
        return ['starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    public function scopeBooked($query)
    {
        return $query->where('status', self::BOOKED);
    }

    /** [$start, $end) と時間が重なる予約 */
    public function scopeOverlapping($query, $start, $end)
    {
        return $query->where('starts_at', '<', $end)->where('ends_at', '>', $start);
    }
}
