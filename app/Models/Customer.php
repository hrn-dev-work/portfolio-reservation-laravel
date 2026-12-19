<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'kana', 'email', 'phone', 'note'];

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    /** 名前・ふりがな・電話・メールで検索 */
    public function scopeSearch($query, ?string $keyword)
    {
        $keyword = trim((string) $keyword);
        if ($keyword === '') {
            return $query;
        }

        return $query->where(function ($q) use ($keyword) {
            foreach (['name', 'kana', 'phone', 'email'] as $col) {
                $q->orWhere($col, 'like', '%'.$keyword.'%');
            }
        });
    }
}
