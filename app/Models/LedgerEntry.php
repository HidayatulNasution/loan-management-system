<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LedgerEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'batch_id',
        'gl_account_id',
        'amount',
        'type',
        'entry_date',
        'description',
        'transaction_type',
        'transaction_id',
        'loan_id',
        'organization_id',
        'branch_id'
    ];

    protected $casts = [
        'entry_date' => 'date',
        'amount' => 'integer',
    ];

    /**
     * Get the GL account for this entry
     */
    public function glAccount()
    {
        return $this->belongsTo(GlAccount::class);
    }

    /**
     * Get the polymorphic transaction
     */
    public function transaction()
    {
        return $this->morphTo();
    }

    /**
     * Get the loan (if applicable)
     */
    public function loan()
    {
        return $this->belongsTo(Loan::class);
    }

    /**
     * Convert cents to dollars for display
     */
    public function getAmountInDollarsAttribute()
    {
        return $this->amount / 100;
    }

    /**
     * Scope to filter by batch
     */
    public function scopeByBatch($query, $batchId)
    {
        return $query->where('batch_id', $batchId);
    }

    /**
     * Scope to filter by date range
     */
    public function scopeDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('entry_date', [$startDate, $endDate]);
    }
}
