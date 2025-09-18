<?php

namespace App\Services;

use App\Models\ExpenseReimbursement;
use App\Services\Bitrix24Service;
use Illuminate\Support\Facades\Log;

class ExpenseWorkflowService
{
    protected Bitrix24Service $bitrix24;

    public function __construct(Bitrix24Service $bitrix24)
    {
        $this->bitrix24 = $bitrix24;
    }

    public function determineApprovalChain(string $employeeId, float $amount): array
    {
        $approvalChain = [];

        // Get employee details from Bitrix24
        $employee = $this->getEmployeeDetails($employeeId);

        if (!$employee) {
            throw new \Exception("Employee not found in Bitrix24");
        }

        // Step 1: Follow the Bitrix24 reporting hierarchy
        $directManager = $this->getDirectManager($employeeId);
        if ($directManager) {
            $approvalChain[] = [
                'level' => 'manager',
                'approver_id' => $directManager['ID'],
                'approver_name' => $directManager['NAME'] . ' ' . $directManager['LAST_NAME'],
                'title' => $directManager['WORK_POSITION'] ?? 'Manager',
                'required' => true,
                'order' => 1,
                'reason' => 'Direct manager approval (Bitrix24 hierarchy)'
            ];
        }

        // Step 2: Department Head (only if different from direct manager)
        $departmentHead = $this->getDepartmentHead($employee['UF_DEPARTMENT'] ?? null);
        if ($departmentHead && $departmentHead['ID'] !== ($directManager['ID'] ?? null)) {
            $approvalChain[] = [
                'level' => 'department_head',
                'approver_id' => $departmentHead['ID'],
                'approver_name' => $departmentHead['NAME'] . ' ' . $departmentHead['LAST_NAME'],
                'title' => $departmentHead['WORK_POSITION'] ?? 'Department Head',
                'required' => true,
                'order' => 2,
                'reason' => 'Department head approval (Bitrix24 hierarchy)'
            ];
        }

        // Step 3: Finance Team (always required for payment processing)
        $financeApprovers = $this->getFinanceTeamApprovers();
        foreach ($financeApprovers as $index => $approver) {
            $approvalChain[] = [
                'level' => 'finance',
                'approver_id' => $approver['ID'],
                'approver_name' => $approver['NAME'] . ' ' . $approver['LAST_NAME'],
                'title' => $approver['WORK_POSITION'] ?? 'Finance',
                'required' => true,
                'order' => 3 + $index,
                'reason' => 'Finance approval for payment processing'
            ];
            break; // Only take the first finance approver
        }

        // Sort by order
        usort($approvalChain, fn($a, $b) => $a['order'] <=> $b['order']);

        // If no manager found, go directly to finance
        if (empty($approvalChain) || !$directManager) {
            $financeApprovers = $this->getFinanceTeamApprovers();
            if (!empty($financeApprovers)) {
                $approvalChain = [[
                    'level' => 'finance',
                    'approver_id' => $financeApprovers[0]['ID'],
                    'approver_name' => $financeApprovers[0]['NAME'] . ' ' . $financeApprovers[0]['LAST_NAME'],
                    'title' => $financeApprovers[0]['WORK_POSITION'] ?? 'Finance',
                    'required' => true,
                    'order' => 1,
                    'reason' => 'Direct finance approval (no manager found in hierarchy)'
                ]];
            }
        }

        return $approvalChain;
    }

    public function submitForApproval(ExpenseReimbursement $expense): bool
    {
        try {
            // Determine approval chain
            $approvalChain = $this->determineApprovalChain(
                $expense->employee_id,
                (float) $expense->amount
            );

            // Update expense with approval chain
            $expense->approval_history = [
                'chain' => $approvalChain,
                'current_step' => 0,
                'steps' => []
            ];

            // Set status to first approval level
            $firstApprover = $approvalChain[0] ?? null;
            if ($firstApprover) {
                $expense->status = ExpenseReimbursement::STATUS_PENDING_MANAGER;
                $expense->approval_level = $firstApprover['level'];
                $expense->submitted_at = now();
            }

            $expense->save();

            // Create Bitrix24 task for first approver
            $this->createApprovalTask($expense, $firstApprover);

            // Send notification
            $this->sendApprovalNotification($expense, $firstApprover);

            return true;

        } catch (\Exception $e) {
            Log::error('Failed to submit expense for approval', [
                'expense_id' => $expense->id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    public function processApproval(ExpenseReimbursement $expense, string $approverId, string $action, ?string $comments = null): bool
    {
        try {
            $approvalHistory = $expense->approval_history;
            $currentStep = $approvalHistory['current_step'];
            $approvalChain = $approvalHistory['chain'];

            // Validate approver
            $currentApprover = $approvalChain[$currentStep] ?? null;
            if (!$currentApprover || $currentApprover['approver_id'] !== $approverId) {
                throw new \Exception('Invalid approver for current step');
            }

            // Record approval step
            $approvalHistory['steps'][] = [
                'approver_id' => $approverId,
                'approver_name' => $currentApprover['approver_name'],
                'action' => $action,
                'comments' => $comments,
                'timestamp' => now()->toISOString(),
                'level' => $currentApprover['level']
            ];

            if ($action === 'approve') {
                // Move to next step
                $approvalHistory['current_step']++;
                $nextApprover = $approvalChain[$approvalHistory['current_step']] ?? null;

                if ($nextApprover) {
                    // More approvals needed
                    $expense->status = $this->getStatusForLevel($nextApprover['level']);
                    $expense->approval_level = $nextApprover['level'];

                    // Create task for next approver
                    $this->createApprovalTask($expense, $nextApprover);
                    $this->sendApprovalNotification($expense, $nextApprover);
                } else {
                    // All approvals completed
                    $expense->status = ExpenseReimbursement::STATUS_APPROVED;
                    $expense->approved_at = now();

                    // Create payment task for finance
                    $this->createPaymentTask($expense);
                }

            } elseif ($action === 'reject') {
                $expense->status = ExpenseReimbursement::STATUS_REJECTED;
                $expense->rejection_reason = $comments;

                // Notify employee of rejection
                $this->sendRejectionNotification($expense, $comments);
            }

            $expense->approval_history = $approvalHistory;
            $expense->save();

            return true;

        } catch (\Exception $e) {
            Log::error('Failed to process approval', [
                'expense_id' => $expense->id,
                'approver_id' => $approverId,
                'action' => $action,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    protected function getEmployeeDetails(string $employeeId): ?array
    {
        try {
            $response = $this->bitrix24->makeRequest('user.get', [
                'filter' => ['ID' => $employeeId]
            ]);
            return $response[0] ?? null;
        } catch (\Exception $e) {
            Log::error('Failed to get employee details', ['employee_id' => $employeeId]);
            return null;
        }
    }

    protected function getDirectManager(string $employeeId): ?array
    {
        try {
            $employee = $this->getEmployeeDetails($employeeId);
            if (!$employee || !isset($employee['UF_HEAD'])) {
                return null;
            }

            return $this->getEmployeeDetails($employee['UF_HEAD']);
        } catch (\Exception $e) {
            Log::error('Failed to get direct manager', ['employee_id' => $employeeId]);
            return null;
        }
    }

    protected function getDepartmentHead(?string $departmentId = null): ?array
    {
        if (!$departmentId) return null;

        try {
            // Get department structure
            $response = $this->bitrix24->makeRequest('department.get', [
                'filter' => ['ID' => $departmentId]
            ]);

            $department = $response[0] ?? null;
            if (!$department || !isset($department['UF_HEAD'])) {
                return null;
            }

            return $this->getEmployeeDetails($department['UF_HEAD']);
        } catch (\Exception $e) {
            Log::error('Failed to get department head', ['department_id' => $departmentId]);
            return null;
        }
    }

    protected function getFinanceTeamApprovers(): array
    {
        try {
            // Get users with finance role or in finance department
            $response = $this->bitrix24->makeRequest('user.get', [
                'filter' => [
                    'UF_DEPARTMENT' => $this->getFinanceDepartmentId(),
                    'ACTIVE' => 'Y'
                ]
            ]);

            // Filter for finance approvers (you can customize this logic)
            return array_filter($response, function($user) {
                $position = strtolower($user['WORK_POSITION'] ?? '');
                return strpos($position, 'finance') !== false ||
                       strpos($position, 'controller') !== false ||
                       strpos($position, 'accounting') !== false;
            });

        } catch (\Exception $e) {
            Log::error('Failed to get finance team approvers');
            return [];
        }
    }

    protected function getExecutiveApprovers(): array
    {
        try {
            $response = $this->bitrix24->makeRequest('user.get', [
                'filter' => ['ACTIVE' => 'Y']
            ]);

            // Filter for executives
            return array_filter($response, function($user) {
                $position = strtolower($user['WORK_POSITION'] ?? '');
                return strpos($position, 'ceo') !== false ||
                       strpos($position, 'cfo') !== false ||
                       strpos($position, 'president') !== false ||
                       strpos($position, 'director') !== false;
            });

        } catch (\Exception $e) {
            Log::error('Failed to get executive approvers');
            return [];
        }
    }

    protected function createApprovalTask(ExpenseReimbursement $expense, array $approver): void
    {
        try {
            $this->bitrix24->makeRequest('tasks.task.add', [
                'fields' => [
                    'TITLE' => "Expense Approval Required - {$expense->employee_name}",
                    'DESCRIPTION' => $this->buildTaskDescription($expense),
                    'RESPONSIBLE_ID' => $approver['approver_id'],
                    'CREATED_BY' => $expense->employee_id,
                    'DEADLINE' => now()->addDays(3)->toISOString(),
                    'PRIORITY' => 1, // High priority
                    'UF_EXPENSE_ID' => $expense->id
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to create approval task', [
                'expense_id' => $expense->id,
                'approver_id' => $approver['approver_id']
            ]);
        }
    }

    protected function sendApprovalNotification(ExpenseReimbursement $expense, array $approver): void
    {
        // Implementation for sending notifications via Bitrix24 IM or email
    }

    protected function sendRejectionNotification(ExpenseReimbursement $expense, string $reason): void
    {
        // Implementation for sending rejection notifications
    }

    protected function createPaymentTask(ExpenseReimbursement $expense): void
    {
        try {
            $financeTeam = $this->getFinanceTeamApprovers();
            $responsibleId = $financeTeam[0]['ID'] ?? null;

            if ($responsibleId) {
                $this->bitrix24->makeRequest('tasks.task.add', [
                    'fields' => [
                        'TITLE' => "Process Payment - {$expense->employee_name}",
                        'DESCRIPTION' => $this->buildPaymentTaskDescription($expense),
                        'RESPONSIBLE_ID' => $responsibleId,
                        'CREATED_BY' => 1, // System user
                        'DEADLINE' => now()->addDays(5)->toISOString(),
                        'PRIORITY' => 1,
                        'UF_EXPENSE_ID' => $expense->id
                    ]
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Failed to create payment task', ['expense_id' => $expense->id]);
        }
    }

    protected function buildTaskDescription(ExpenseReimbursement $expense): string
    {
        return "Expense Details:\n" .
               "Employee: {$expense->employee_name}\n" .
               "Amount: {$expense->formatted_amount}\n" .
               "Type: {$expense->expense_type}\n" .
               "Date: " . (\Carbon\Carbon::parse($expense->expense_date)->format('Y-m-d')) . "\n" .
               "Description: {$expense->description}\n\n" .
               "Please review and approve/reject this expense request.";
    }

    protected function buildPaymentTaskDescription(ExpenseReimbursement $expense): string
    {
        return "Approved Expense Payment:\n" .
               "Employee: {$expense->employee_name}\n" .
               "Amount: {$expense->formatted_amount}\n" .
               "Approved at: {$expense->approved_at->format('Y-m-d H:i')}\n\n" .
               "Please process payment for this approved expense.";
    }

    protected function getStatusForLevel(string $level): string
    {
        return match($level) {
            'manager' => ExpenseReimbursement::STATUS_PENDING_MANAGER,
            'department_head' => ExpenseReimbursement::STATUS_PENDING_MANAGER,
            'finance' => ExpenseReimbursement::STATUS_PENDING_FINANCE,
            'executive' => ExpenseReimbursement::STATUS_PENDING_FINANCE,
            default => ExpenseReimbursement::STATUS_SUBMITTED
        };
    }

    // Configuration methods (these should be configurable per organization)
    protected function getManagerApprovalLimit(?array $manager): float
    {
        if (!$manager) return 0.00;

        // Get manager's approval limit based on their position/level
        $position = strtolower($manager['WORK_POSITION'] ?? '');

        // Position-based approval limits
        if (strpos($position, 'senior') !== false || strpos($position, 'lead') !== false) {
            return 5000.00; // Senior managers can approve up to ₦5,000
        } elseif (strpos($position, 'supervisor') !== false || strpos($position, 'team lead') !== false) {
            return 2500.00; // Supervisors can approve up to ₦2,500
        } elseif (strpos($position, 'manager') !== false) {
            return 3000.00; // Regular managers can approve up to ₦3,000
        } else {
            return 1000.00; // Default manager limit ₦1,000
        }
    }

    protected function getDepartmentApprovalLimit(?string $departmentId = null): float
    {
        // Different departments may have different approval limits
        return match($departmentId) {
            'sales' => 7500.00,      // Sales managers can approve more
            'engineering' => 10000.00, // Tech expenses often higher
            'marketing' => 8000.00,   // Marketing campaigns
            'hr' => 5000.00,         // HR expenses
            'finance' => 15000.00,   // Finance team has higher limits
            default => 5000.00       // Default department head limit
        };
    }

    protected function getFinanceApprovalThreshold(): float
    {
        return 10000.00; // Finance approval required over ₦10,000
    }

    protected function getFinanceApprovalLimit(): float
    {
        return 25000.00; // Finance can approve up to ₦25,000
    }

    protected function getExecutiveApprovalThreshold(): float
    {
        return 25000.00; // Executive approval required over ₦25,000
    }

    protected function getFinanceDepartmentId(): string
    {
        return '1'; // This should be configurable
    }

    /**
     * Get simplified approval chain explanation for UI display
     */
    public function getApprovalChainExplanation(string $employeeId, float $amount): array
    {
        $employee = $this->getEmployeeDetails($employeeId);
        $directManager = $this->getDirectManager($employeeId);
        $departmentHead = $this->getDepartmentHead($employee['UF_DEPARTMENT'] ?? null);

        $explanation = [
            'total_steps' => 0,
            'estimated_time' => '1-2 business days',
            'steps' => []
        ];

        $stepCount = 1;

        // Step 1: Direct Manager (if exists)
        if ($directManager) {
            $explanation['steps'][] = [
                'step' => $stepCount++,
                'approver' => $directManager['NAME'] . ' ' . $directManager['LAST_NAME'],
                'title' => $directManager['WORK_POSITION'] ?? 'Manager',
                'reason' => 'Your direct manager (Bitrix24 hierarchy)',
                'required' => true
            ];
        }

        // Step 2: Department Head (if different from manager)
        if ($departmentHead && $departmentHead['ID'] !== ($directManager['ID'] ?? null)) {
            $explanation['steps'][] = [
                'step' => $stepCount++,
                'approver' => $departmentHead['NAME'] . ' ' . $departmentHead['LAST_NAME'],
                'title' => $departmentHead['WORK_POSITION'] ?? 'Department Head',
                'reason' => 'Department head (Bitrix24 hierarchy)',
                'required' => true
            ];
        }

        // Step 3: Finance (always required for payment)
        $financeApprovers = $this->getFinanceTeamApprovers();
        if (!empty($financeApprovers)) {
            $explanation['steps'][] = [
                'step' => $stepCount++,
                'approver' => $financeApprovers[0]['NAME'] . ' ' . $financeApprovers[0]['LAST_NAME'],
                'title' => $financeApprovers[0]['WORK_POSITION'] ?? 'Finance Manager',
                'reason' => 'Finance approval for payment processing',
                'required' => true
            ];
        }

        $explanation['total_steps'] = count($explanation['steps']);

        // Estimate time based on number of approvers
        if ($explanation['total_steps'] <= 2) {
            $explanation['estimated_time'] = '1-3 business days';
        } elseif ($explanation['total_steps'] === 3) {
            $explanation['estimated_time'] = '2-4 business days';
        } else {
            $explanation['estimated_time'] = '3-5 business days';
        }

        // If no hierarchy found, default to finance only
        if (empty($explanation['steps'])) {
            $explanation['steps'][] = [
                'step' => 1,
                'approver' => 'Finance Team',
                'title' => 'Finance Manager',
                'reason' => 'Direct finance approval (no manager hierarchy found)',
                'required' => true
            ];
            $explanation['total_steps'] = 1;
            $explanation['estimated_time'] = '1-2 business days';
        }

        return $explanation;
    }
}