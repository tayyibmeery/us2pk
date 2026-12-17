<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Owner extends Model
{
    protected $fillable = ['name', 'email', 'phone', 'share_percentage', 'is_active'];

    protected $casts = [
        'share_percentage' => 'float',
        'is_active'        => 'boolean',
    ];

    public function transactions(): HasMany
    {
        return $this->hasMany(OwnerTransaction::class);
    }

    /**
     * Owner put money INTO the business.
     */
    public function getTotalCapitalAttribute(): float
    {
        return (float) $this->transactions()->where('type', 'capital_in')->sum('amount');
    }

    /**
     * Owner earned profit credited to their equity.
     * This ADDS to what the business owes them.
     */
    public function getTotalProfitDistributedAttribute(): float
    {
        return (float) $this->transactions()->where('type', 'profit_distribution')->sum('amount');
    }

    /**
     * Owner took money OUT of the business (actual cash withdrawals).
     * This SUBTRACTS from what the business owes them.
     */
    public function getTotalDrawingsAttribute(): float
    {
        return (float) $this->transactions()->where('type', 'drawing')->sum('amount');
    }

    /**
     * Net balance:
     *   positive  → business owes the owner
     *   negative  → owner owes the business
     *
     *   Balance = Capital In + Profit Credited − Cash Withdrawn
     */
    public function getBalanceAttribute(): float
    {
        return $this->total_capital
            + $this->total_profit_distributed
            - $this->total_drawings;
    }
}
