<?php

namespace App\Jobs;

use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class UpdateWalletBalanceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 10;

    public function __construct(public Transaction $transaction) {}

    public function handle(): void
    {
        $transaction = Transaction::find($this->transaction->id);

        if ($transaction->status === 'completed') {
            Log::info('Transaction already processed, skipping', [
                'idempotency_key' => $transaction->idempotency_key,
            ]);
            return;
        }

        if ($transaction->status !== 'pending') {
            Log::warning('Transaction in unexpected state, skipping', [
                'idempotency_key' => $transaction->idempotency_key,
                'status'          => $transaction->status,
            ]);
            return;
        }

        $acquired = Wallet::where('user_id', $transaction->user_id)
            ->where(function ($query) {
                $query->whereNull('locked_at')
                    ->orWhere('locked_at', '<', now()->subSeconds(30));
            })
            ->update(['locked_at' => now()]);

        if (!$acquired) {
            $this->release(5); // Wallet busy — re-queue, not a failure
            return;
        }

        try {
            DB::transaction(function () use ($transaction) {
                $wallet = Wallet::where('user_id', $transaction->user_id)
                    ->firstOrFail();

                $ledgerAmount = match ($transaction->type) {
                    'credit' =>  $transaction->amount,
                    'debit'  => -$transaction->amount,
                    default  => throw new \Exception("Unknown type: {$transaction->type}"),
                };

                $inserted = DB::table('wallet_ledger')->insertOrIgnore([
                    'wallet_id'       => $wallet->id,
                    'transaction_id'  => $transaction->id,
                    'idempotency_key' => $transaction->idempotency_key,
                    'amount'          => $ledgerAmount,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);

                if (!$inserted) {
                    Log::info('Ledger entry exists, completing transaction status update', [
                        'idempotency_key' => $transaction->idempotency_key,
                    ]);
                } else {
                    // ── Step 3: Update wallet balance ──────────────────────
                    $wallet->balance = DB::table('wallet_ledger')
                        ->where('wallet_id', $wallet->id)
                        ->sum('amount');

                    $wallet->save();
                }

                $transaction->update(['status' => 'completed']);

                Log::info('Transaction processed successfully', [
                    'idempotency_key' => $transaction->idempotency_key,
                    'new_balance'     => $wallet->balance ?? $wallet->fresh()->balance,
                ]);
            });
        } finally {
            Wallet::where('user_id', $transaction->user_id)
                ->update(['locked_at' => null]);
        }
    }

    public function failed(\Throwable $e): void
    {
        Log::error('UpdateWalletBalanceJob failed', [
            'transaction_id' => $this->transaction->id,
            'error'          => $e->getMessage(),
        ]);
    }
}