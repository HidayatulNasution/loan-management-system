<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GlAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'type',
        'category',
        'description',
        'is_active',
        'organization_id'
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get all ledger entries for this account
     */
    public function ledgerEntries()
    {
        return $this->hasMany(LedgerEntry::class);
    }

    /**
     * Scope to get only active accounts
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to filter by account type
     */
    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Calculate current balance for this account
     * Asset/Expense: Debit increases, Credit decreases
     * Liability/Equity/Revenue: Credit increases, Debit decreases
     */
    public function getBalanceAttribute()
    {
        $debits = $this->ledgerEntries()->where('type', 'debit')->sum('amount');
        $credits = $this->ledgerEntries()->where('type', 'credit')->sum('amount');
        
        // Asset/Expense accounts: Debit increases, Credit decreases
        if (in_array($this->type, ['Asset', 'Expense'])) {
            return $debits - $credits;
        }
        
        // Liability/Equity/Revenue accounts: Credit increases, Debit decreases
        return $credits - $debits;
    }

    /**
     * Get balance in dollars (from cents)
     */
    public function getBalanceInDollarsAttribute()
    {
        return $this->balance / 100;
    }
}
