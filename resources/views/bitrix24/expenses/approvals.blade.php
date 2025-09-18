@extends('bitrix24.layout')

@section('title', 'Expense Approvals Dashboard')

@section('content')
<h2>Expense Approvals Dashboard</h2>

<div id="approverInfo" style="background: #e3f2fd; padding: 15px; margin-bottom: 20px; border-radius: 4px;">
    Loading approver information...
</div>

<!-- Approval Summary Cards -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; margin-bottom: 20px;">
    <div style="background: #fff3cd; padding: 20px; border-radius: 4px; text-align: center; border-left: 4px solid #ffc107;">
        <h3 style="margin: 0; color: #856404;" id="pendingMyApprovalCount">-</h3>
        <small>Pending My Approval</small>
        <br><small style="color: #856404;">Requires immediate attention</small>
    </div>
    <div style="background: #d4edda; padding: 20px; border-radius: 4px; text-align: center; border-left: 4px solid #28a745;">
        <h3 style="margin: 0; color: #155724;" id="approvedByMeCount">-</h3>
        <small>Approved by Me This Month</small>
    </div>
    <div style="background: #f8d7da; padding: 20px; border-radius: 4px; text-align: center; border-left: 4px solid #dc3545;">
        <h3 style="margin: 0; color: #721c24;" id="rejectedByMeCount">-</h3>
        <small>Rejected by Me This Month</small>
    </div>
    <div style="background: #cfe2ff; padding: 20px; border-radius: 4px; text-align: center; border-left: 4px solid #007bff;">
        <h3 style="margin: 0; color: #052c65;" id="totalApprovalValue">-</h3>
        <small>Total Approved Value</small>
    </div>
</div>

<!-- Filter and Search -->
<div style="background: #f8f9fa; padding: 15px; margin-bottom: 20px; border-radius: 4px;">
    <h4 style="margin-top: 0;">Filter Expenses</h4>
    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr auto; gap: 15px; align-items: end;">
        <div class="form-group" style="margin-bottom: 0;">
            <label for="filterApprovalStage">Approval Stage</label>
            <select id="filterApprovalStage">
                <option value="">All Stages</option>
                <option value="pending_my_approval">Pending My Approval</option>
                <option value="approved_by_me">Approved by Me</option>
                <option value="rejected_by_me">Rejected by Me</option>
                <option value="pending_others">Pending Others</option>
            </select>
        </div>

        <div class="form-group" style="margin-bottom: 0;">
            <label for="filterEmployee">Employee</label>
            <select id="filterEmployee">
                <option value="">All Employees</option>
            </select>
        </div>

        <div class="form-group" style="margin-bottom: 0;">
            <label for="filterAmountRange">Amount Range</label>
            <select id="filterAmountRange">
                <option value="">All Amounts</option>
                <option value="0-1000">₦0 - ₦1,000</option>
                <option value="1000-5000">₦1,000 - ₦5,000</option>
                <option value="5000-25000">₦5,000 - ₦25,000</option>
                <option value="25000+">₦25,000+</option>
            </select>
        </div>

        <div class="form-group" style="margin-bottom: 0;">
            <label for="filterDate">Date Range</label>
            <select id="filterDate">
                <option value="">All Time</option>
                <option value="today">Today</option>
                <option value="week">This Week</option>
                <option value="month">This Month</option>
                <option value="quarter">This Quarter</option>
            </select>
        </div>

        <button onclick="applyApprovalFilters()" class="btn">Filter</button>
    </div>
</div>

<!-- Quick Actions -->
<div style="margin-bottom: 20px;">
    <button onclick="approveAllEligible()" class="btn" style="background: #28a745; margin-right: 10px;">Bulk Approve Eligible</button>
    <button onclick="exportApprovalReport()" class="btn" style="background: #17a2b8;">Export Report</button>
    <button onclick="refreshApprovals()" class="btn" style="background: #6c757d;">Refresh</button>
</div>

<!-- Approval Workflow Tabs -->
<div style="margin-bottom: 20px;">
    <div style="display: flex; border-bottom: 1px solid #dee2e6;">
        <button class="tab-button active" onclick="switchTab('pending')" id="pendingTab">
            Pending My Approval (<span id="pendingTabCount">0</span>)
        </button>
        <button class="tab-button" onclick="switchTab('processed')" id="processedTab">
            My Processed Expenses
        </button>
        <button class="tab-button" onclick="switchTab('all')" id="allTab">
            All Approvals
        </button>
    </div>
</div>

<!-- Expenses Table -->
<div id="approvalsContainer">
    <div style="text-align: center; padding: 40px; color: #666;">
        Loading approval queue...
    </div>
</div>

<!-- Pagination -->
<div id="approvalPaginationContainer" style="margin-top: 20px; text-align: center;">
</div>

<!-- Bulk Approval Modal -->
<div id="bulkApprovalModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000;">
    <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 30px; border-radius: 8px; max-width: 600px; width: 90%;">
        <h3>Bulk Approval</h3>
        <div id="bulkApprovalContent"></div>
        <div style="margin-top: 20px; text-align: right;">
            <button onclick="closeBulkApprovalModal()" class="btn" style="background: #6c757d; margin-right: 10px;">Cancel</button>
            <button onclick="confirmBulkApproval()" class="btn" style="background: #28a745;">Approve Selected</button>
        </div>
    </div>
</div>

<!-- Individual Approval Modal -->
<div id="approvalModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000;">
    <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 30px; border-radius: 8px; max-width: 900px; width: 95%; max-height: 90%; overflow-y: auto;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h3 style="margin: 0;">Expense Approval</h3>
            <button onclick="closeApprovalModal()" style="background: none; border: none; font-size: 24px; cursor: pointer;">&times;</button>
        </div>
        <div id="approvalModalContent">Loading...</div>
    </div>
</div>

<style>
.tab-button {
    padding: 10px 20px;
    border: none;
    background: none;
    cursor: pointer;
    border-bottom: 2px solid transparent;
    font-weight: 500;
}

.tab-button.active {
    border-bottom-color: #007bff;
    color: #007bff;
}

.tab-button:hover {
    background: #f8f9fa;
}
</style>
@endsection

@section('scripts-init')
// Get current user info from Bitrix24
let currentUser = null;
let approvalsData = [];
let currentApprovalPage = 1;
let approvalFilters = {};
let activeTab = 'pending';

BX24.callMethod('user.current', {}, function(result) {
    if (result.data()) {
        currentUser = result.data();
        document.getElementById('approverInfo').innerHTML = `
            <strong>Approver:</strong> ${currentUser.NAME} ${currentUser.LAST_NAME}<br>
            <strong>Position:</strong> ${currentUser.WORK_POSITION || 'Not specified'}<br>
            <strong>Department:</strong> ${currentUser.UF_DEPARTMENT || 'Not specified'}<br>
            <strong>Role:</strong> Manager/Approver
        `;

        // Load approval data
        loadPendingApprovals();
        loadEmployeesForFilter();
        calculateApprovalSummary();
    }
});
@endsection

@section('scripts')
<script>
// Load pending approvals for current user
function loadPendingApprovals(page = 1) {
    if (!currentUser) return;

    currentApprovalPage = page;
    const params = new URLSearchParams({
        page: page,
        ...approvalFilters
    });

    let endpoint = '/api/expenses-pending';
    if (activeTab === 'processed') {
        params.append('processed_by', currentUser.ID);
        endpoint = '/api/expenses';
    } else if (activeTab === 'all') {
        params.append('approver_id', currentUser.ID);
        endpoint = '/api/expenses';
    }

    fetch(`${endpoint}?${params}`)
    .then(response => response.json())
    .then(data => {
        if (activeTab === 'pending') {
            approvalsData = data.pending_approvals || [];
            renderApprovalTable(approvalsData);
            document.getElementById('pendingTabCount').textContent = approvalsData.length;
        } else {
            approvalsData = data.data || data;
            renderApprovalTable(approvalsData);
            renderApprovalPagination(data);
        }
    })
    .catch(error => {
        console.error('Error loading approvals:', error);
        document.getElementById('approvalsContainer').innerHTML =
            '<div style="text-align: center; padding: 40px; color: #dc3545;">Error loading approvals</div>';
    });
}

// Render approval table
function renderApprovalTable(approvals) {
    const container = document.getElementById('approvalsContainer');

    if (!approvals || approvals.length === 0) {
        let message = 'No expenses found';
        if (activeTab === 'pending') {
            message = 'No expenses pending your approval';
        }

        container.innerHTML = `
            <div style="text-align: center; padding: 40px; color: #666;">
                <h4>${message}</h4>
                <p>All caught up! Check back later for new submissions.</p>
            </div>`;
        return;
    }

    let html = `
        <table style="width: 100%; border-collapse: collapse; background: white; border-radius: 4px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
            <thead style="background: #f8f9fa;">
                <tr>
                    ${activeTab === 'pending' ? '<th style="padding: 15px; text-align: center;"><input type="checkbox" id="selectAllApprovals" onchange="toggleSelectAll()"></th>' : ''}
                    <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6;">Employee</th>
                    <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6;">Expense Details</th>
                    <th style="padding: 15px; text-align: right; border-bottom: 1px solid #dee2e6;">Amount</th>
                    <th style="padding: 15px; text-align: center; border-bottom: 1px solid #dee2e6;">Submitted</th>
                    <th style="padding: 15px; text-align: center; border-bottom: 1px solid #dee2e6;">Priority</th>
                    <th style="padding: 15px; text-align: center; border-bottom: 1px solid #dee2e6;">Approval Stage</th>
                    <th style="padding: 15px; text-align: center; border-bottom: 1px solid #dee2e6;">Actions</th>
                </tr>
            </thead>
            <tbody>
    `;

    approvals.forEach(expense => {
        const priority = getExpensePriority(expense);
        const daysSinceSubmitted = getDaysSinceSubmitted(expense.submitted_at);
        const approvalStage = getDetailedApprovalStage(expense);

        html += `
            <tr style="border-bottom: 1px solid #f8f9fa; ${priority.urgent ? 'background: #fff3cd;' : ''}">
                ${activeTab === 'pending' ? `
                    <td style="padding: 15px; text-align: center;">
                        <input type="checkbox" class="approval-checkbox" value="${expense.id}">
                    </td>
                ` : ''}
                <td style="padding: 15px;">
                    <div>
                        <strong>${expense.employee_name}</strong><br>
                        <small style="color: #666;">${expense.employee_email}</small><br>
                        <small style="color: #666;">Dept: ${expense.department || 'N/A'}</small>
                    </div>
                </td>
                <td style="padding: 15px;">
                    <div>
                        <strong>${expense.expense_type} - ${expense.category}</strong><br>
                        <div style="max-width: 250px; overflow: hidden; text-overflow: ellipsis; color: #666;">
                            ${expense.description}
                        </div>
                        ${expense.vendor_name ? `<small style="color: #666;">Vendor: ${expense.vendor_name}</small><br>` : ''}
                        <small style="color: #666;">Date: ${formatDate(expense.expense_date)}</small>
                    </div>
                </td>
                <td style="padding: 15px; text-align: right;">
                    <strong style="font-size: 16px;">${expense.currency} ${parseFloat(expense.amount).toLocaleString()}</strong>
                    ${expense.receipt_uploaded ? '<br><span style="color: #28a745; font-size: 12px;">✓ Receipt</span>' : '<br><span style="color: #dc3545; font-size: 12px;">✗ No Receipt</span>'}
                </td>
                <td style="padding: 15px; text-align: center;">
                    <div style="font-size: 12px;">
                        ${formatDate(expense.submitted_at)}<br>
                        <span style="color: ${daysSinceSubmitted > 3 ? '#dc3545' : '#666'};">
                            ${daysSinceSubmitted} day${daysSinceSubmitted !== 1 ? 's' : ''} ago
                        </span>
                    </div>
                </td>
                <td style="padding: 15px; text-align: center;">
                    <span style="padding: 4px 8px; border-radius: 12px; font-size: 11px; font-weight: bold; color: white; background: ${priority.color};">
                        ${priority.label}
                    </span>
                </td>
                <td style="padding: 15px; text-align: center;">
                    <div style="font-size: 12px;">
                        ${approvalStage.html}
                    </div>
                </td>
                <td style="padding: 15px; text-align: center;">
                    <button onclick="reviewExpense(${expense.id})" class="btn" style="padding: 5px 10px; font-size: 12px;">Review</button>
                    ${activeTab === 'pending' ? `
                        <br>
                        <button onclick="quickApprove(${expense.id})" class="btn" style="padding: 3px 8px; font-size: 11px; background: #28a745; margin-top: 5px;">Quick Approve</button>
                    ` : ''}
                </td>
            </tr>
        `;
    });

    html += '</tbody></table>';
    container.innerHTML = html;
}

// Get expense priority
function getExpensePriority(expense) {
    const amount = parseFloat(expense.amount);
    const daysSinceSubmitted = getDaysSinceSubmitted(expense.submitted_at);

    if (amount > 25000 || daysSinceSubmitted > 5) {
        return { label: 'HIGH', color: '#dc3545', urgent: true };
    } else if (amount > 5000 || daysSinceSubmitted > 3) {
        return { label: 'MEDIUM', color: '#ffc107', urgent: false };
    } else {
        return { label: 'LOW', color: '#28a745', urgent: false };
    }
}

// Get days since submitted
function getDaysSinceSubmitted(submittedAt) {
    if (!submittedAt) return 0;
    const submitted = new Date(submittedAt);
    const now = new Date();
    return Math.floor((now - submitted) / (1000 * 60 * 60 * 24));
}

// Get detailed approval stage
function getDetailedApprovalStage(expense) {
    if (!expense.approval_history || !expense.approval_history.chain) {
        return { html: '<span style="color: #666;">No workflow</span>' };
    }

    const chain = expense.approval_history.chain;
    const currentStep = expense.approval_history.current_step || 0;
    const currentApprover = chain[currentStep];

    if (currentApprover && currentApprover.approver_id === currentUser.ID) {
        return {
            html: `<strong style="color: #ffc107;">⏳ YOUR TURN</strong><br>
                   <small>Stage ${currentStep + 1} of ${chain.length}</small>`
        };
    }

    let html = `<strong>Stage ${currentStep + 1} of ${chain.length}</strong><br>`;
    if (currentApprover) {
        html += `<span style="color: #666;">${currentApprover.approver_name}</span><br>`;
        html += `<small>${currentApprover.title}</small>`;
    }

    return { html: html };
}

// Switch between tabs
function switchTab(tab) {
    activeTab = tab;

    // Update tab buttons
    document.querySelectorAll('.tab-button').forEach(btn => btn.classList.remove('active'));
    document.getElementById(tab + 'Tab').classList.add('active');

    // Reload data
    loadPendingApprovals(1);
}

// Apply approval filters
function applyApprovalFilters() {
    approvalFilters = {};

    const stage = document.getElementById('filterApprovalStage').value;
    const employee = document.getElementById('filterEmployee').value;
    const amountRange = document.getElementById('filterAmountRange').value;
    const dateRange = document.getElementById('filterDate').value;

    if (stage) approvalFilters.approval_stage = stage;
    if (employee) approvalFilters.employee_id = employee;
    if (amountRange) approvalFilters.amount_range = amountRange;
    if (dateRange) approvalFilters.date_range = dateRange;

    loadPendingApprovals(1);
}

// Review expense (open modal)
function reviewExpense(expenseId) {
    fetch(`/api/expenses/${expenseId}`)
    .then(response => response.json())
    .then(expense => {
        showApprovalModal(expense);
    })
    .catch(error => {
        console.error('Error loading expense for review:', error);
        showNotification('Error loading expense details', 'error');
    });
}

// Show approval modal
function showApprovalModal(expense) {
    const modal = document.getElementById('approvalModal');
    const content = document.getElementById('approvalModalContent');

    const approvalHistory = expense.approval_history || {};
    const chain = approvalHistory.chain || [];
    const steps = approvalHistory.steps || [];
    const currentStep = approvalHistory.current_step || 0;
    const isMyTurn = chain[currentStep] && chain[currentStep].approver_id === currentUser.ID;

    content.innerHTML = `
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
            <div>
                <h4>Expense Details</h4>
                <div style="background: #f8f9fa; padding: 15px; border-radius: 4px; margin-bottom: 15px;">
                    <p><strong>Employee:</strong> ${expense.employee_name}</p>
                    <p><strong>Type:</strong> ${expense.expense_type}</p>
                    <p><strong>Category:</strong> ${expense.category}</p>
                    <p><strong>Amount:</strong> <span style="font-size: 18px; color: #007bff;">${expense.currency} ${parseFloat(expense.amount).toLocaleString()}</span></p>
                    <p><strong>Date:</strong> ${formatDate(expense.expense_date)}</p>
                    <p><strong>Vendor:</strong> ${expense.vendor_name || 'N/A'}</p>
                </div>

                <h4>Description</h4>
                <p style="background: #f8f9fa; padding: 15px; border-radius: 4px;">${expense.description}</p>

                ${expense.receipt_files && expense.receipt_files.length > 0 ? `
                    <h4>Receipts (${expense.receipt_files.length})</h4>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 10px;">
                        ${expense.receipt_files.map(file => `
                            <div style="border: 1px solid #dee2e6; border-radius: 4px; padding: 10px; text-align: center;">
                                <a href="/storage/${file.path}" target="_blank" style="text-decoration: none;">
                                    <div style="margin-bottom: 5px;">📄</div>
                                    <small>${file.original_name}</small><br>
                                    <small style="color: #666;">${(file.size / 1024).toFixed(1)} KB</small>
                                </a>
                            </div>
                        `).join('')}
                    </div>
                ` : `
                    <div style="background: #f8d7da; padding: 15px; border-radius: 4px; color: #721c24;">
                        <strong>⚠ No receipts uploaded</strong><br>
                        Consider requesting receipts before approving.
                    </div>
                `}
            </div>

            <div>
                <h4>Approval Workflow</h4>
                <div style="margin-bottom: 20px;">
                    ${chain.map((approver, index) => {
                        const completed = steps.find(step => step.approver_id === approver.approver_id);
                        const isCurrent = index === currentStep && !completed;
                        const isMyStep = approver.approver_id === currentUser.ID;

                        let statusIcon = '⏳';
                        let statusColor = '#ffc107';
                        let bgColor = '#f8f9fa';

                        if (completed) {
                            statusIcon = completed.action === 'approve' ? '✅' : '❌';
                            statusColor = completed.action === 'approve' ? '#28a745' : '#dc3545';
                        } else if (isCurrent && isMyStep) {
                            bgColor = '#fff3cd';
                        }

                        return `
                            <div style="display: flex; align-items: center; padding: 15px; border-left: 3px solid ${statusColor}; margin-bottom: 10px; background: ${bgColor}; border-radius: 4px;">
                                <span style="font-size: 20px; margin-right: 15px;">${statusIcon}</span>
                                <div style="flex: 1;">
                                    <strong>${approver.approver_name}</strong> ${isMyStep ? '(You)' : ''}<br>
                                    <small style="color: #666;">${approver.title} - Level: ${approver.level}</small>
                                    ${completed ? `<br><small style="color: ${statusColor}; font-weight: bold;">${completed.action.toUpperCase()} on ${new Date(completed.timestamp).toLocaleString()}</small>` : ''}
                                    ${completed && completed.comments ? `<br><em style="color: #666;">"${completed.comments}"</em>` : ''}
                                    ${isCurrent && isMyStep ? '<br><span style="color: #856404; font-weight: bold;">⏳ AWAITING YOUR DECISION</span>' : ''}
                                </div>
                            </div>
                        `;
                    }).join('')}
                </div>

                ${isMyTurn ? `
                    <div style="background: #cfe2ff; padding: 20px; border-radius: 4px;">
                        <h4 style="margin-top: 0; color: #052c65;">Your Decision Required</h4>

                        <div class="form-group">
                            <label for="approvalComments">Comments (Optional)</label>
                            <textarea id="approvalComments" rows="3" placeholder="Add comments about your decision..." style="width: 100%; box-sizing: border-box;"></textarea>
                        </div>

                        <div style="margin-top: 15px;">
                            <button onclick="processApproval(${expense.id}, 'approve')" class="btn" style="background: #28a745; margin-right: 10px;">
                                ✅ Approve
                            </button>
                            <button onclick="processApproval(${expense.id}, 'reject')" class="btn" style="background: #dc3545;">
                                ❌ Reject
                            </button>
                        </div>
                    </div>
                ` : `
                    <div style="background: #f8f9fa; padding: 15px; border-radius: 4px; text-align: center; color: #666;">
                        Not your turn to approve this expense.
                    </div>
                `}
            </div>
        </div>
    `;

    modal.style.display = 'block';
}

// Process approval decision
function processApproval(expenseId, action) {
    const comments = document.getElementById('approvalComments').value.trim();

    if (action === 'reject' && !comments) {
        alert('Please provide a reason for rejection.');
        return;
    }

    const confirmMessage = action === 'approve' ?
        'Are you sure you want to approve this expense?' :
        'Are you sure you want to reject this expense?';

    if (!confirm(confirmMessage)) {
        return;
    }

    fetch(`/api/expenses/${expenseId}/approve`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('[name="_token"]').value,
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            action: action,
            comments: comments
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.expense) {
            showNotification(`Expense ${action}d successfully!`, 'success');
            closeApprovalModal();
            loadPendingApprovals(currentApprovalPage);
            calculateApprovalSummary();
        } else {
            showNotification('Error processing approval: ' + (data.error || 'Unknown error'), 'error');
        }
    })
    .catch(error => {
        showNotification('Error processing approval: ' + error.message, 'error');
    });
}

// Quick approve (without opening modal)
function quickApprove(expenseId) {
    if (!confirm('Quick approve this expense? This action cannot be undone.')) {
        return;
    }

    processApprovalDirect(expenseId, 'approve', 'Quick approval');
}

// Process approval directly
function processApprovalDirect(expenseId, action, comments = '') {
    fetch(`/api/expenses/${expenseId}/approve`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('[name="_token"]').value,
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            action: action,
            comments: comments
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.expense) {
            showNotification(`Expense ${action}d successfully!`, 'success');
            loadPendingApprovals(currentApprovalPage);
            calculateApprovalSummary();
        } else {
            showNotification('Error: ' + (data.error || 'Unknown error'), 'error');
        }
    })
    .catch(error => {
        showNotification('Error: ' + error.message, 'error');
    });
}

// Close approval modal
function closeApprovalModal() {
    document.getElementById('approvalModal').style.display = 'none';
}

// Load employees for filter
function loadEmployeesForFilter() {
    // This would typically load from Bitrix24 API
    // For now, we'll populate as expenses are loaded
}

// Calculate approval summary
function calculateApprovalSummary() {
    if (!currentUser) return;

    // Get current month's data
    const now = new Date();
    const firstDay = new Date(now.getFullYear(), now.getMonth(), 1).toISOString().split('T')[0];
    const lastDay = new Date(now.getFullYear(), now.getMonth() + 1, 0).toISOString().split('T')[0];

    // This would be more sophisticated in a real implementation
    Promise.all([
        fetch('/api/expenses-pending').then(r => r.json()),
        fetch(`/api/expenses?processed_by=${currentUser.ID}&from_date=${firstDay}&to_date=${lastDay}`).then(r => r.json())
    ])
    .then(([pendingData, processedData]) => {
        const pending = pendingData.pending_approvals || [];
        const processed = processedData.data || [];

        let approvedCount = 0;
        let rejectedCount = 0;
        let totalValue = 0;

        processed.forEach(expense => {
            const myStep = expense.approval_history?.steps?.find(step => step.approver_id === currentUser.ID);
            if (myStep) {
                if (myStep.action === 'approve') {
                    approvedCount++;
                    totalValue += parseFloat(expense.amount);
                } else if (myStep.action === 'reject') {
                    rejectedCount++;
                }
            }
        });

        document.getElementById('pendingMyApprovalCount').textContent = pending.length;
        document.getElementById('approvedByMeCount').textContent = approvedCount;
        document.getElementById('rejectedByMeCount').textContent = rejectedCount;
        document.getElementById('totalApprovalValue').textContent = `₦${totalValue.toLocaleString()}`;
    })
    .catch(error => console.error('Error calculating summary:', error));
}

// Utility functions
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
}

function refreshApprovals() {
    loadPendingApprovals(currentApprovalPage);
    calculateApprovalSummary();
    showNotification('Approvals refreshed', 'info');
}

// Close modal when clicking outside
document.getElementById('approvalModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeApprovalModal();
    }
});

// Resize window for better display
resizeWindow(1400, 900);
</script>
@endsection