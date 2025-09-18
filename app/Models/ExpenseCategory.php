<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExpenseCategory extends Model
{
    protected $fillable = [
        'expense_type_id',
        'name',
        'code',
        'description',
        'receipt_threshold',
        'receipt_always_required',
        'approval_threshold',
        'is_active',
        'sort_order',
        'validation_rules'
    ];

    protected $casts = [
        'receipt_threshold' => 'decimal:2',
        'approval_threshold' => 'decimal:2',
        'receipt_always_required' => 'boolean',
        'is_active' => 'boolean',
        'validation_rules' => 'array'
    ];

    public function expenseType(): BelongsTo
    {
        return $this->belongsTo(ExpenseType::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    public function isReceiptRequired(float $amount): bool
    {
        // Check category-specific requirement first
        if ($this->receipt_always_required !== null) {
            if ($this->receipt_always_required) {
                return true;
            }
        }

        // Check category-specific threshold
        if ($this->receipt_threshold !== null) {
            return $amount > $this->receipt_threshold;
        }

        // Fall back to expense type rules
        return $this->expenseType->isReceiptRequired($amount);
    }

    public function requiresAdditionalApproval(float $amount): bool
    {
        // Check category-specific threshold first
        if ($this->approval_threshold && $amount > $this->approval_threshold) {
            return true;
        }

        // Fall back to expense type rules
        return $this->expenseType->requiresAdditionalApproval($amount);
    }
}
