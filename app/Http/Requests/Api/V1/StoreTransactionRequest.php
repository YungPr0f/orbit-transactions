<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\TransactionType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreTransactionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // return false;
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'idempotency_key' => $this->header('Idempotency-Key'),
            'reference' => TransactionType::fromRequest($this->type)?->value . '_' . $this->currency . '_' . uniqid(),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'id' => 'nullable|uuid|unique:transactions,id',
            'user_id' => 'required|uuid|exists:users,id',
            'wallet_id' => 'required|uuid|exists:wallets,id',
            'type' => 'required|in:credit,debit',
            'amount' => 'required|numeric|decimal:0,2',
            'idempotency_key' => 'required|string|unique:transactions,idempotency_key',
            'reference' => 'required|string|unique:transactions,reference',
        ];
    }
}
