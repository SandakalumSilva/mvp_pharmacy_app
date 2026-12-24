<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasFactory;

    public const WALK_IN_NAME = 'Walk-in Customer';

    protected $fillable = [
        'name',
        'phone',
        'email',
        'date_of_birth',
        'address',
        'city',
        'notes',
        'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function isWalkIn(): bool
    {
        return $this->name === self::WALK_IN_NAME;
    }
}
