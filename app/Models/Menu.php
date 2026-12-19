<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'duration_minutes', 'price', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'duration_minutes' => 'integer', 'price' => 'integer'];
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
