<?php

declare(strict_types=1);


namespace App\Http\Requests;

use App\Enums\OrderStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'affiliate_id' => 'nullable|integer|exists:affiliates,id',
            'status' => ['nullable', 'string', Rule::in(array_column(OrderStatus::cases(), 'value'))],
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
            'min_value' => 'nullable|numeric|min:0',
            'max_value' => 'nullable|numeric|min:0',
            'sort_by' => 'nullable|string|in:id,status,created_at,total_value',
            'sort_dir' => 'nullable|string|in:asc,desc',
        ];
    }
}
