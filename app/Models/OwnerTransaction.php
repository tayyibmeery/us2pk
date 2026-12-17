<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OwnerTransaction extends Model
{
    protected $fillable = [
        'owner_id',
        'type',
        'amount',
        'account_id',
        'date',
        'reference_no',
        'notes',
    ];

    protected $casts = [
        'amount' => 'float',
        'date'   => 'date',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /**
     * capital_in           → business owes owner more (+)
     * profit_distribution  → business owes owner more (+)
     * drawing              → owner took money out    (−)
     */
    public function isCredit(): bool
    {
        return in_array($this->type, ['capital_in', 'profit_distribution'], true);
    }

    public function signedAmount(): float
    {
        return $this->isCredit() ? (float) $this->amount : -(float) $this->amount;
    }
}
