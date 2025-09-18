<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Auth;

class ExpenseReimbursement extends Model
{
    protected $fillable = [
        'employee_id',
        'employee_name',
        'employee_email',
        'department',
        'manager_id',
        'expense_type',
        'category',
        'amount',
        'currency',
        'expense_date',
        'description',
        'vendor_name',
        'project_code',
        'cost_center',
        'receipt_files',
        'receipt_required',
        'receipt_uploaded',
        'status',
        'approval_level',
        'approval_history',
        'rejection_reason',
        'submitted_at',
        'approved_at',
        'paid_at',
        'budget_limit',
        'policy_compliant',
        'policy_violations',
        'requires_additional_approval',
        'bitrix24_deal_id',
        'bitrix24_task_id',
        'external_reference',
        'created_by',
        'updated_by',
        'audit_log'
    ];

    protected $casts = [
        'receipt_files' => 'array',
        'approval_history' => 'array',
        'policy_violations' => 'array',
        'audit_log' => 'array',
        'expense_date' => 'date',
        'submitted_at' => 'datetime',
        'approved_at' => 'datetime',
        'paid_at' => 'datetime',
        'receipt_required' => 'boolean',
        'receipt_uploaded' => 'boolean',
        'policy_compliant' => 'boolean',
        'requires_additional_approval' => 'boolean',
        'amount' => 'decimal:2',
        'budget_limit' => 'decimal:2'
    ];

    // Status constants
    const STATUS_DRAFT = 'draft';
    const STATUS_SUBMITTED = 'submitted';
    const STATUS_PENDING_MANAGER = 'pending_manager';
    const STATUS_PENDING_FINANCE = 'pending_finance';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';
    const STATUS_PAID = 'paid';
    const STATUS_PARTIALLY_APPROVED = 'partially_approved';

    // Expense type constants
    const TYPE_TRAVEL = 'travel';
    const TYPE_MEALS = 'meals';
    const TYPE_OFFICE_SUPPLIES = 'office_supplies';
    const TYPE_TRAINING = 'training';
    const TYPE_ENTERTAINMENT = 'entertainment';
    const TYPE_COMMUNICATION = 'communication';
    const TYPE_OTHER = 'other';

    public function isPending(): bool
    {
        return in_array($this->status, [
            self::STATUS_SUBMITTED,
            self::STATUS_PENDING_MANAGER,
            self::STATUS_PENDING_FINANCE
        ]);
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function canBeEdited(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_REJECTED]);
    }

    public function canBeSubmitted(): bool
    {
        return $this->status === self::STATUS_DRAFT && $this->isValid();
    }

    public function isValid(): bool
    {
        return $this->amount > 0 &&
               !empty($this->expense_type) &&
               !empty($this->description) &&
               (!$this->receipt_required || $this->receipt_uploaded);
    }

    public function addApprovalStep(string $approver, string $action, string $comments = null): void
    {
        $history = $this->approval_history ?? [];
        $history[] = [
            'approver_id' => $approver,
            'action' => $action,
            'comments' => $comments,
            'timestamp' => now()->toISOString()
        ];
        $this->approval_history = $history;
    }

    public function addAuditEntry(string $action, array $data = []): void
    {
        $audit = $this->audit_log ?? [];
        $audit[] = [
            'action' => $action,
            'data' => $data,
            'timestamp' => now()->toISOString(),
            'user_id' => Auth::id() ?? 'system'
        ];
        $this->audit_log = $audit;
    }

    protected function formattedAmount(): Attribute
    {
        return Attribute::make(
            get: fn () => number_format((float) $this->amount, 2) . ' ' . $this->currency
        );
    }

    public static function getExpenseTypes(): array
    {
        return [
            self::TYPE_TRAVEL => 'Travel & Transportation',
            self::TYPE_MEALS => 'Meals & Entertainment',
            self::TYPE_OFFICE_SUPPLIES => 'Office Supplies',
            self::TYPE_TRAINING => 'Training & Development',
            self::TYPE_ENTERTAINMENT => 'Client Entertainment',
            self::TYPE_COMMUNICATION => 'Communication',
            self::TYPE_OTHER => 'Other'
        ];
    }

    public static function getStatusLabels(): array
    {
        return [
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_SUBMITTED => 'Submitted',
            self::STATUS_PENDING_MANAGER => 'Pending Manager Approval',
            self::STATUS_PENDING_FINANCE => 'Pending Finance Approval',
            self::STATUS_APPROVED => 'Approved',
            self::STATUS_REJECTED => 'Rejected',
            self::STATUS_PAID => 'Paid',
            self::STATUS_PARTIALLY_APPROVED => 'Partially Approved'
        ];
    }
}
