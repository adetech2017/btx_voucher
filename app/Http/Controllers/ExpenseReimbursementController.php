<?php

namespace App\Http\Controllers;

use App\Models\ExpenseReimbursement;
use App\Services\ExpenseWorkflowService;
use App\Services\Bitrix24Service;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class ExpenseReimbursementController extends Controller
{
    protected ExpenseWorkflowService $workflowService;
    protected Bitrix24Service $bitrix24Service;

    public function __construct(ExpenseWorkflowService $workflowService, Bitrix24Service $bitrix24Service)
    {
        $this->workflowService = $workflowService;
        $this->bitrix24Service = $bitrix24Service;
    }

    public function index(Request $request): JsonResponse
    {
        $query = ExpenseReimbursement::query();

        // Filter by employee
        if ($request->has('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        // Filter by manager
        if ($request->has('manager_id')) {
            $query->where('manager_id', $request->manager_id);
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by date range
        if ($request->has('from_date')) {
            $query->where('expense_date', '>=', $request->from_date);
        }
        if ($request->has('to_date')) {
            $query->where('expense_date', '<=', $request->to_date);
        }

        $expenses = $query->orderBy('created_at', 'desc')->paginate(20);

        return response()->json($expenses);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'expense_type' => 'required|string',
            'category' => 'required|string',
            'amount' => 'required|numeric|min:0.01',
            'currency' => 'string|size:3',
            'expense_date' => 'required|date|before_or_equal:today',
            'description' => 'required|string|max:1000',
            'vendor_name' => 'nullable|string|max:255',
            'project_code' => 'nullable|string|max:50',
            'cost_center' => 'nullable|string|max:50',
            'receipt_files' => 'nullable|array',
            'receipt_files.*' => 'file|mimes:jpg,jpeg,png,pdf|max:5120', // 5MB max
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            // Get current user from Bitrix24
            $currentUser = $this->bitrix24Service->getCurrentUser();
            if (!$currentUser) {
                return response()->json(['error' => 'Unable to get current user'], 401);
            }

            // Handle receipt file uploads
            $receiptFiles = [];
            if ($request->hasFile('receipt_files')) {
                foreach ($request->file('receipt_files') as $file) {
                    $path = $file->store('receipts/' . $currentUser['ID'], 'public');
                    $receiptFiles[] = [
                        'path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'size' => $file->getSize(),
                        'uploaded_at' => now()->toISOString()
                    ];
                }
            }

            // Get manager information
            $manager = $this->getEmployeeManager($currentUser['ID']);

            $expense = ExpenseReimbursement::create([
                'employee_id' => $currentUser['ID'],
                'employee_name' => $currentUser['NAME'] . ' ' . $currentUser['LAST_NAME'],
                'employee_email' => $currentUser['EMAIL'],
                'department' => $currentUser['UF_DEPARTMENT'] ?? null,
                'manager_id' => $manager['ID'] ?? null,
                'expense_type' => $request->expense_type,
                'category' => $request->category,
                'amount' => $request->amount,
                'currency' => $request->currency ?? 'USD',
                'expense_date' => $request->expense_date,
                'description' => $request->description,
                'vendor_name' => $request->vendor_name,
                'project_code' => $request->project_code,
                'cost_center' => $request->cost_center,
                'receipt_files' => $receiptFiles,
                'receipt_uploaded' => !empty($receiptFiles),
                'receipt_required' => $this->isReceiptRequired($request->expense_type, $request->amount),
                'created_by' => $currentUser['ID'],
                'bitrix24_deal_id' => $request->deal_id,
                'bitrix24_task_id' => $request->task_id,
            ]);

            // Add audit entry
            $expense->addAuditEntry('created', $request->all());
            $expense->save();

            return response()->json([
                'expense' => $expense,
                'message' => 'Expense created successfully'
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to create expense: ' . $e->getMessage()
            ], 500);
        }
    }

    public function show(ExpenseReimbursement $expense): JsonResponse
    {
        return response()->json($expense);
    }

    public function update(Request $request, ExpenseReimbursement $expense): JsonResponse
    {
        if (!$expense->canBeEdited()) {
            return response()->json(['error' => 'Expense cannot be edited in current status'], 403);
        }

        $validator = Validator::make($request->all(), [
            'expense_type' => 'sometimes|required|string',
            'category' => 'sometimes|required|string',
            'amount' => 'sometimes|required|numeric|min:0.01',
            'expense_date' => 'sometimes|required|date|before_or_equal:today',
            'description' => 'sometimes|required|string|max:1000',
            'vendor_name' => 'nullable|string|max:255',
            'project_code' => 'nullable|string|max:50',
            'cost_center' => 'nullable|string|max:50',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $oldData = $expense->toArray();
            $expense->update($request->only([
                'expense_type', 'category', 'amount', 'expense_date',
                'description', 'vendor_name', 'project_code', 'cost_center'
            ]));

            // Add audit entry
            $expense->addAuditEntry('updated', [
                'old' => $oldData,
                'new' => $request->all()
            ]);
            $expense->save();

            return response()->json([
                'expense' => $expense,
                'message' => 'Expense updated successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to update expense: ' . $e->getMessage()
            ], 500);
        }
    }

    public function submit(ExpenseReimbursement $expense): JsonResponse
    {
        if (!$expense->canBeSubmitted()) {
            return response()->json(['error' => 'Expense cannot be submitted'], 403);
        }

        try {
            $success = $this->workflowService->submitForApproval($expense);

            if ($success) {
                return response()->json([
                    'expense' => $expense->fresh(),
                    'message' => 'Expense submitted for approval successfully'
                ]);
            } else {
                return response()->json(['error' => 'Failed to submit expense'], 500);
            }

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to submit expense: ' . $e->getMessage()
            ], 500);
        }
    }

    public function approve(Request $request, ExpenseReimbursement $expense): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'action' => 'required|in:approve,reject',
            'comments' => 'nullable|string|max:1000'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $currentUser = $this->bitrix24Service->getCurrentUser();
            if (!$currentUser) {
                return response()->json(['error' => 'Unable to get current user'], 401);
            }

            $success = $this->workflowService->processApproval(
                $expense,
                $currentUser['ID'],
                $request->action,
                $request->comments
            );

            if ($success) {
                return response()->json([
                    'expense' => $expense->fresh(),
                    'message' => ucfirst($request->action) . ' processed successfully'
                ]);
            } else {
                return response()->json(['error' => 'Failed to process approval'], 500);
            }

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to process approval: ' . $e->getMessage()
            ], 500);
        }
    }

    public function uploadReceipt(Request $request, ExpenseReimbursement $expense): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'receipt' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $file = $request->file('receipt');
            $path = $file->store('receipts/' . $expense->employee_id, 'public');

            $receiptFiles = $expense->receipt_files ?? [];
            $receiptFiles[] = [
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'size' => $file->getSize(),
                'uploaded_at' => now()->toISOString()
            ];

            $expense->update([
                'receipt_files' => $receiptFiles,
                'receipt_uploaded' => true
            ]);

            return response()->json([
                'expense' => $expense,
                'message' => 'Receipt uploaded successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to upload receipt: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getApprovalChain(ExpenseReimbursement $expense): JsonResponse
    {
        try {
            $chain = $this->workflowService->determineApprovalChain(
                $expense->employee_id,
                (float) $expense->amount
            );

            return response()->json(['approval_chain' => $chain]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to get approval chain: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getPendingApprovals(Request $request): JsonResponse
    {
        try {
            $currentUser = $this->bitrix24Service->getCurrentUser();
            if (!$currentUser) {
                return response()->json(['error' => 'Unable to get current user'], 401);
            }

            // Get expenses where current user is the next approver
            $expenses = ExpenseReimbursement::where('status', 'like', 'pending_%')
                ->get()
                ->filter(function ($expense) use ($currentUser) {
                    $approvalHistory = $expense->approval_history;
                    if (!$approvalHistory || !isset($approvalHistory['chain'])) {
                        return false;
                    }

                    $currentStep = $approvalHistory['current_step'] ?? 0;
                    $currentApprover = $approvalHistory['chain'][$currentStep] ?? null;

                    return $currentApprover && $currentApprover['approver_id'] === $currentUser['ID'];
                });

            return response()->json(['pending_approvals' => $expenses->values()]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to get pending approvals: ' . $e->getMessage()
            ], 500);
        }
    }

    public function previewApprovalChain(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'employee_id' => 'required|string',
            'amount' => 'required|numeric|min:0.01'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $explanation = $this->workflowService->getApprovalChainExplanation(
                $request->employee_id,
                $request->amount
            );

            return response()->json([
                'explanation' => $explanation,
                'message' => 'Approval chain determined based on Bitrix24 hierarchy'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to get approval chain: ' . $e->getMessage()
            ], 500);
        }
    }

    protected function getEmployeeManager(string $employeeId): ?array
    {
        try {
            $employee = $this->bitrix24Service->makeRequest('user.get', [
                'filter' => ['ID' => $employeeId]
            ]);

            if (!$employee || !isset($employee[0]['UF_HEAD'])) {
                return null;
            }

            $manager = $this->bitrix24Service->makeRequest('user.get', [
                'filter' => ['ID' => $employee[0]['UF_HEAD']]
            ]);

            return $manager[0] ?? null;

        } catch (\Exception $e) {
            return null;
        }
    }

    protected function isReceiptRequired(string $expenseType, float $amount): bool
    {
        // Define receipt requirements based on expense type and amount
        $requirementRules = [
            'travel' => $amount > 25.00,
            'meals' => $amount > 10.00,
            'office_supplies' => $amount > 50.00,
            'training' => true, // Always required
            'entertainment' => true, // Always required
            'communication' => $amount > 100.00,
            'other' => $amount > 25.00
        ];

        return $requirementRules[$expenseType] ?? ($amount > 25.00);
    }
}
