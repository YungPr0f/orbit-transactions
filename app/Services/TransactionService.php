<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;

class TransactionService
{
    public function getTransactions(array $filters = [])
    {
        $pageSize = $filters['page_size'] ?? 10;

        return Transaction::query()
            ->when($filters['user_id'] ?? null, function ($query, $userId) {
                $query->where('user_id', $userId);
            })
            ->when($filters['transaction_type'] ?? null, function ($query, $type) {
                $query->where('transaction_type', $type);
            })
            ->latest()
            ->paginate($pageSize, ['*'], 'page_number')->items();
    }

    public function saveTransaction($data)
    {
        if(isset($data['idempotency_key'])) {
            $existingTransaction = Transaction::where('idempotency_key', $data['idempotency_key'])->first();

            if ($existingTransaction) {
                return $existingTransaction;
            }
        }

        if($data['type'] === 'debit' && !$this->checkWalletBalance(User::find($data['user_id']), $data['amount'])) {
            $data['status'] = 'failed';

            $metadata = $data['metadata'] ?? [];
            $metadata['failure_reason'] = 'Insufficient wallet balance. Please fund your wallet and try again.';
            $data['metadata'] = $metadata;
        }

        if($this->checkDuplicateTransaction($data)) {
            $data['status'] = 'failed';

            $metadata = $data['metadata'] ?? [];
            $metadata['failure_reason'] = 'Duplicate transaction detected. Please try again later.';
            $data['metadata'] = $metadata;
        }

        $transaction = Transaction::create($data);

        return $transaction;
    }

    public function checkDuplicateTransaction($data)
    {
        $timeWindow = now()->subMinutes(5);

        return Transaction::where('user_id', $data['user_id'])
            // ->where('reference', $data['reference'])
            ->where('amount', $data['amount'])
            ->where('type', $data['type'])
            ->where('status', '!=', 'failed') // Ignore failed transactions
            ->where('created_at', '>=', $timeWindow)
            ->exists();
    }

    public function checkWalletBalance($user, $amount): bool
    {
        $currentBalance = $user->wallet->balance;

        return $currentBalance >= $amount;
    }

    public function userFlaggedTransactions($userId, $pageSize = 10)
    {
        $transactions = Transaction::where('user_id', $userId)->where('verdict', '!=', 'ok')->paginate($pageSize, ['*'], 'page_number');

        return $transactions->items();
    }
}
