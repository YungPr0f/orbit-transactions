<?php

namespace App\Observers;

use App\Jobs\UpdateWalletBalanceJob;
use App\Models\Transaction;

class TransactionObserver
{
    public function created(Transaction $transaction): void
    {
        if ($transaction->status === 'pending') {
            UpdateWalletBalanceJob::dispatch($transaction)->onQueue('wallet-updates');
        }
    }

    public function updated(Transaction $transaction): void
    {
        if (
            $transaction->wasChanged('status') &&
            $transaction->status === 'pending'  // reset back to pending for manual retry
        ) {
            UpdateWalletBalanceJob::dispatch($transaction)->onQueue('wallet-updates');
        }
    }
}
