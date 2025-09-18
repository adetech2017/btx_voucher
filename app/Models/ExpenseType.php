<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExpenseType extends Model
{
    protected $fillable = [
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

    public function categories(): HasMany
    {
        return $this->hasMany(ExpenseCategory::class)->where('is_active', true)->orderBy('sort_order');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    public function isReceiptRequired(float $amount): bool
    {
        if ($this->receipt_always_required) {
            return true;
        }

        return $amount > $this->receipt_threshold;
    }

    public function requiresAdditionalApproval(float $amount): bool
    {
        return $this->approval_threshold && $amount > $this->approval_threshold;
    }
}
