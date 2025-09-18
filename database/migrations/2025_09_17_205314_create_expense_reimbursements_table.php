<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('expense_reimbursements', function (Blueprint $table) {
            $table->id();

            // Employee Information
            $table->string('employee_id'); // Bitrix24 user ID
            $table->string('employee_name');
            $table->string('employee_email');
            $table->string('department')->nullable();
            $table->string('manager_id')->nullable(); // Bitrix24 manager user ID

            // Expense Details
            $table->string('expense_type'); // travel, meals, office_supplies, etc.
            $table->string('category'); // specific subcategory
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3)->default('USD');
            $table->date('expense_date');
            $table->text('description');
            $table->string('vendor_name')->nullable();
            $table->string('project_code')->nullable();
            $table->string('cost_center')->nullable();

            // Receipt Information
            $table->json('receipt_files')->nullable(); // Store file paths/URLs
            $table->boolean('receipt_required')->default(true);
            $table->boolean('receipt_uploaded')->default(false);

            // Approval Workflow
            $table->enum('status', [
                'draft', 'submitted', 'pending_manager', 'pending_finance',
                'approved', 'rejected', 'paid', 'partially_approved'
            ])->default('draft');
            $table->string('approval_level')->default('manager'); // manager, finance, cfo
            $table->json('approval_history')->nullable(); // Track approval steps
            $table->text('rejection_reason')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('paid_at')->nullable();

            // Validation & Compliance
            $table->decimal('budget_limit', 10, 2)->nullable();
            $table->boolean('policy_compliant')->default(true);
            $table->json('policy_violations')->nullable();
            $table->boolean('requires_additional_approval')->default(false);

            // Integration Fields
            $table->string('bitrix24_deal_id')->nullable();
            $table->string('bitrix24_task_id')->nullable();
            $table->string('external_reference')->nullable();

            // Audit Trail
            $table->string('created_by');
            $table->string('updated_by')->nullable();
            $table->json('audit_log')->nullable();

            $table->timestamps();

            // Indexes
            $table->index(['employee_id', 'status']);
            $table->index(['manager_id', 'status']);
            $table->index('expense_date');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('expense_reimbursements');
    }
};
