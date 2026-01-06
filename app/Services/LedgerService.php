<?php

namespace App\Services;

use App\Models\GlAccount;
use App\Models\LedgerEntry;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LedgerService
{
    /**
     * Record a balanced transaction
     * 
     * @param array $entries [['gl_account_id' => 1, 'type' => 'debit', 'amount' => 10000], ...]
     * @param string $description
     * @param Carbon $date
     * @param Model|null $transactionModel
     * @param int|null $loanId
     * @return \Illuminate\Support\Collection
     * @throws \Exception
     */
    public function recordTransaction(
        array $entries,
        string $description,
        Carbon $date,
        $transactionModel = null,
        $loanId = null
    ) {
        // Validate balanced entries
        $totalDebits = collect($entries)->where('type', 'debit')->sum('amount');
        $totalCredits = collect($entries)->where('type', 'credit')->sum('amount');
        
        if ($totalDebits !== $totalCredits) {
            throw new \Exception("Transaction not balanced. Debits: {$totalDebits}, Credits: {$totalCredits}");
        }

        if (empty($entries)) {
            throw new \Exception("No entries provided");
        }
        
        $batchId = Str::uuid();
        $organizationId = auth()->user()->organization_id;
        $branchId = auth()->user()->branch_id;
        
        $ledgerEntries = collect();
        
        DB::transaction(function () use ($entries, $description, $date, $batchId, $organizationId, $branchId, $transactionModel, $loanId, &$ledgerEntries) {
            foreach ($entries as $entry) {
                $ledgerEntry = LedgerEntry::create([
                    'batch_id' => $batchId,
                    'gl_account_id' => $entry['gl_account_id'],
                    'amount' => $entry['amount'], // Already in cents
                    'type' => $entry['type'],
                    'entry_date' => $date,
                    'description' => $description,
                    'transaction_type' => $transactionModel ? get_class($transactionModel) : null,
                    'transaction_id' => $transactionModel?->id,
                    'loan_id' => $loanId,
                    'organization_id' => $organizationId,
                    'branch_id' => $branchId,
                ]);
                
                $ledgerEntries->push($ledgerEntry);
            }
        });
        
        return $ledgerEntries;
    }
    
    /**
     * Get trial balance (sum of all account balances)
     * 
     * @param int $organizationId
     * @param Carbon|null $asOfDate
     * @return \Illuminate\Support\Collection
     */
    public function getTrialBalance($organizationId, $asOfDate = null)
    {
        $query = GlAccount::where('organization_id', $organizationId)
            ->with(['ledgerEntries' => function ($q) use ($asOfDate) {
                if ($asOfDate) {
                    $q->where('entry_date', '<=', $asOfDate);
                }
            }]);
        
        return $query->get()->map(function ($account) {
            return [
                'account' => $account->name,
                'code' => $account->code,
                'type' => $account->type,
                'balance' => $account->balance,
                'balance_in_dollars' => $account->balance_in_dollars,
            ];
        });
    }

    /**
     * Verify that a batch is balanced
     * 
     * @param string $batchId
     * @return bool
     */
    public function isBatchBalanced($batchId)
    {
        $entries = LedgerEntry::where('batch_id', $batchId)->get();
        
        $totalDebits = $entries->where('type', 'debit')->sum('amount');
        $totalCredits = $entries->where('type', 'credit')->sum('amount');
        
        return $totalDebits === $totalCredits;
    }

    /**
     * Get all entries for a specific batch
     * 
     * @param string $batchId
     * @return \Illuminate\Support\Collection
     */
    public function getBatchEntries($batchId)
    {
        return LedgerEntry::where('batch_id', $batchId)
            ->with('glAccount')
            ->get();
    }
}
