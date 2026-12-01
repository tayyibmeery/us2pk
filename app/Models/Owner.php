<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Owner extends Model
{
    protected $fillable = ['name', 'email', 'phone', 'share_percentage', 'is_active'];

    protected $casts = [
        'share_percentage' => 'float',
        'is_active' => 'boolean',
    ];

    public function transactions(): HasMany
    {
        return $this->hasMany(OwnerTransaction::class);
    }

    // Total amount given to the business
    public function getTotalCapitalAttribute(): float
    {
        return (float) $this->transactions()->where('type', 'capital_in')->sum('amount');
    }

    // Total amount taken from the business
    public function getTotalDrawingsAttribute(): float
    {
        return (float) $this->transactions()->whereIn('type', ['drawing', 'profit_distribution'])->sum('amount');
    }

    // Net Balance
    public function getBalanceAttribute(): float
    {
        return $this->total_capital - $this->total_drawings;
    }
}
