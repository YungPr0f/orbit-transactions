<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreTransactionRequest;
use App\Services\TransactionService;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    protected TransactionService $transactionService;

    public function __construct(TransactionService $transactionService)
    {
        $this->transactionService = $transactionService;
    }

    public function index(Request $request)
    {
        $filters = $request->validate([
            'user_id'          => 'nullable|uuid|exists:users,id',
            'transaction_type' => 'nullable|string|in:credit,debit',
            'page_size'        => 'nullable|integer'
        ]);

        $transactions = $this->transactionService->getTransactions($filters);

        return response()->json([
            'success' => true,
            'message' => 'Transactions retrieved successfully',
            'data' => $transactions
        ]);
    }

    public function store(StoreTransactionRequest $request)
    {
        $transaction = $this->transactionService->saveTransaction($request->validated());

        $message = match ($transaction->status) {
            'failed' => $transaction->metadata['failure_reason'] ?? 'Transaction failed. Please try again.',
            default => 'Transaction saved successfully',
        };

        if ($transaction->status === 'failed') {
            return response()->json([
                'success' => false,
                'message' => $message,
                'data' => $transaction
            ], 400);
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $transaction
        ], 201);
    }
}

