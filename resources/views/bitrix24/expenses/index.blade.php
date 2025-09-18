@extends('bitrix24.layout')

@section('title', 'My Expenses')

@section('content')
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
    <h2>My Expenses</h2>
    <a href="/bitrix24/expenses/create" class="btn">+ New Expense</a>
</div>

<div id="employeeInfo" style="background: #e8f5e8; padding: 15px; margin-bottom: 20px; border-radius: 4px;">
    Loading employee information...
</div>

<!-- Filter Controls -->
<div style="background: #f8f9fa; padding: 15px; margin-bottom: 20px; border-radius: 4px;">
    <h4 style="margin-top: 0;">Filter Expenses</h4>
    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr auto; gap: 15px; align-items: end;">
        <div class="form-group" style="margin-bottom: 0;">
            <label for="filterStatus">Status</label>
            <select id="filterStatus">
                <option value="">All Statuses</option>
                <option value="draft">Draft</option>
                <option value="submitted">Submitted</option>
                <option value="pending_manager">Pending Manager</option>
                <option value="pending_finance">Pending Finance</option>
                <option value="approved">Approved</option>
                <option value="rejected">Rejected</option>
                <option value="paid">Paid</option>
            </select>
        </div>

        <div class="form-group" style="margin-bottom: 0;">
            <label for="filterType">Expense Type</label>
            <select id="filterType">
                <option value="">All Types</option>
            </select>
        </div>

        <div class="form-group" style="margin-bottom: 0;">
            <label for="filterFromDate">From Date</label>
            <input type="date" id="filterFromDate">
        </div>

        <div class="form-group" style="margin-bottom: 0;">
            <label for="filterToDate">To Date</label>
            <input type="date" id="filterToDate">
        </div>

        <button onclick="applyFilters()" class="btn">Filter</button>
    </div>
</div>

<!-- Summary Cards -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px;">
    <div style="background: #fff3cd; padding: 15px; border-radius: 4px; text-align: center;">
        <h3 style="margin: 0; color: #856404;" id="pendingCount">-</h3>
        <small>Pending Approval</small>
    </div>
    <div style="background: #d1edff; padding: 15px; border-radius: 4px; text-align: center;">
        <h3 style="margin: 0; color: #0f5132;" id="approvedCount">-</h3>
        <small>Approved</small>
    </div>
    <div style="background: #f8d7da; padding: 15px; border-radius: 4px; text-align: center;">
        <h3 style="margin: 0; color: #721c24;" id="rejectedCount">-</h3>
        <small>Rejected</small>
    </div>
    <div style="background: #d4edda; padding: 15px; border-radius: 4px; text-align: center;">
        <h3 style="margin: 0; color: #155724;" id="totalAmount">-</h3>
        <small>Total This Month</small>
    </div>
</div>

<!-- Expenses Table -->
<div id="expensesContainer">
    <div style="text-align: center; padding: 40px; color: #666;">
        Loading expenses...
    </div>
</div>

<!-- Pagination -->
<div id="paginationContainer" style="margin-top: 20px; text-align: center;">
</div>

<!-- Expense Details Modal -->
<div id="expenseModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000;">
    <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 30px; border-radius: 8px; max-width: 800px; width: 90%; max-height: 90%; overflow-y: auto;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h3 style="margin: 0;">Expense Details</h3>
            <button onclick="closeExpenseModal()" style="background: none; border: none; font-size: 24px; cursor: pointer;">&times;</button>
        </div>
        <div id="expenseModalContent">
            Loading...
        </div>
    </div>
</div>
@endsection

@section('scripts-init')
// Get current user info from Bitrix24
let currentUser = null;
let expensesData = [];
let currentPage = 1;
let filters = {};

BX24.callMethod('user.current', {}, function(result) {
    if (result.data()) {
        currentUser = result.data();
        document.getElementById('employeeInfo').innerHTML = `
            <strong>Employee:</strong> ${currentUser.NAME} ${currentUser.LAST_NAME}<br>
            <strong>Email:</strong> ${currentUser.EMAIL}<br>
            <strong>Department:</strong> ${currentUser.UF_DEPARTMENT || 'Not specified'}
        `;

        // Load expenses for current user
        loadExpenses();
        loadExpenseTypes();
        calculateSummary();
    }
});
@endsection

@section('scripts')
<script>
// Load expense types for filter
function loadExpenseTypes() {
    fetch('/api/expense-types')
    .then(response => response.json())
    .then(data => {
        const filterType = document.getElementById('filterType');
        data.expense_types.forEach(type => {
            const option = document.createElement('option');
            option.value = type.code;
            option.textContent = type.name;
            filterType.appendChild(option);
        });
    })
    .catch(error => console.error('Error loading expense types:', error));
}

// Load expenses
function loadExpenses(page = 1) {
    if (!currentUser) return;

    currentPage = page;
    const params = new URLSearchParams({
        employee_id: currentUser.ID,
        page: page,
        ...filters
    });

    fetch(`/api/expenses?${params}`)
    .then(response => response.json())
    .then(data => {
        expensesData = data;
        renderExpensesTable(data);
        renderPagination(data);
    })
    .catch(error => {
        console.error('Error loading expenses:', error);
        document.getElementById('expensesContainer').innerHTML =
            '<div style="text-align: center; padding: 40px; color: #dc3545;">Error loading expenses</div>';
    });
}

// Render expenses table
function renderExpensesTable(data) {
    const container = document.getElementById('expensesContainer');

    if (!data.data || data.data.length === 0) {
        container.innerHTML = `
            <div style="text-align: center; padding: 40px; color: #666;">
                <h4>No expenses found</h4>
                <p>Create your first expense to get started.</p>
                <a href="/bitrix24/expenses/create" class="btn">+ Create Expense</a>
            </div>`;
        return;
    }

    let html = `
        <table style="width: 100%; border-collapse: collapse; background: white; border-radius: 4px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
            <thead style="background: #f8f9fa;">
                <tr>
                    <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6;">Date</th>
                    <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6;">Type & Category</th>
                    <th style="padding: 15px; text-align: left; border-bottom: 1px solid #dee2e6;">Description</th>
                    <th style="padding: 15px; text-align: right; border-bottom: 1px solid #dee2e6;">Amount</th>
                    <th style="padding: 15px; text-align: center; border-bottom: 1px solid #dee2e6;">Status</th>
                    <th style="padding: 15px; text-align: center; border-bottom: 1px solid #dee2e6;">Approval Stage</th>
                    <th style="padding: 15px; text-align: center; border-bottom: 1px solid #dee2e6;">Actions</th>
                </tr>
            </thead>
            <tbody>
    `;

    data.data.forEach(expense => {
        const statusColor = getStatusColor(expense.status);
        const approvalStage = getApprovalStageInfo(expense);

        html += `
            <tr style="border-bottom: 1px solid #f8f9fa;">
                <td style="padding: 15px;">${formatDate(expense.expense_date)}</td>
                <td style="padding: 15px;">
                    <strong>${expense.expense_type}</strong><br>
                    <small style="color: #666;">${expense.category}</small>
                </td>
                <td style="padding: 15px;">
                    <div style="max-width: 200px; overflow: hidden; text-overflow: ellipsis;">
                        ${expense.description}
                    </div>
                    ${expense.vendor_name ? `<small style="color: #666;">Vendor: ${expense.vendor_name}</small>` : ''}
                </td>
                <td style="padding: 15px; text-align: right;">
                    <strong>${expense.currency} ${parseFloat(expense.amount).toLocaleString()}</strong>
                </td>
                <td style="padding: 15px; text-align: center;">
                    <span style="padding: 4px 8px; border-radius: 12px; font-size: 12px; font-weight: bold; color: white; background: ${statusColor};">
                        ${getStatusLabel(expense.status)}
                    </span>
                </td>
                <td style="padding: 15px; text-align: center;">
                    <div style="font-size: 12px;">
                        ${approvalStage.html}
                    </div>
                </td>
                <td style="padding: 15px; text-align: center;">
                    <button onclick="viewExpense(${expense.id})" class="btn" style="padding: 5px 10px; font-size: 12px;">View</button>
                    ${expense.status === 'draft' || expense.status === 'rejected' ?
                        `<button onclick="editExpense(${expense.id})" class="btn" style="padding: 5px 10px; font-size: 12px; margin-left: 5px;">Edit</button>` :
                        ''}
                    ${expense.status === 'draft' ?
                        `<button onclick="submitExpense(${expense.id})" class="btn" style="padding: 5px 10px; font-size: 12px; margin-left: 5px; background: #28a745;">Submit</button>` :
                        ''}
                </td>
            </tr>
        `;
    });

    html += '</tbody></table>';
    container.innerHTML = html;
}

// Get approval stage information
function getApprovalStageInfo(expense) {
    if (!expense.approval_history || !expense.approval_history.chain) {
        return { html: '<span style="color: #666;">Not submitted</span>' };
    }

    const chain = expense.approval_history.chain;
    const currentStep = expense.approval_history.current_step || 0;
    const steps = expense.approval_history.steps || [];

    if (expense.status === 'approved') {
        return { html: '<span style="color: #28a745;">✓ Fully Approved</span>' };
    }

    if (expense.status === 'rejected') {
        const lastStep = steps[steps.length - 1];
        return {
            html: `<span style="color: #dc3545;">✗ Rejected by<br>${lastStep ? lastStep.approver_name : 'Unknown'}</span>`
        };
    }

    if (expense.status === 'paid') {
        return { html: '<span style="color: #17a2b8;">💰 Paid</span>' };
    }

    // Show current approval stage
    const currentApprover = chain[currentStep];
    if (currentApprover) {
        let stageInfo = `<strong>Stage ${currentStep + 1} of ${chain.length}</strong><br>`;
        stageInfo += `<span style="color: #ffc107;">⏳ ${currentApprover.approver_name}</span><br>`;
        stageInfo += `<small>${currentApprover.title}</small>`;

        // Show progress bar
        const progress = (currentStep / chain.length) * 100;
        stageInfo += `<div style="background: #e9ecef; height: 4px; border-radius: 2px; margin-top: 5px;">
            <div style="background: #007bff; height: 100%; width: ${progress}%; border-radius: 2px;"></div>
        </div>`;

        return { html: stageInfo };
    }

    return { html: '<span style="color: #666;">Pending</span>' };
}

// Get status color
function getStatusColor(status) {
    const colors = {
        'draft': '#6c757d',
        'submitted': '#007bff',
        'pending_manager': '#ffc107',
        'pending_finance': '#fd7e14',
        'approved': '#28a745',
        'rejected': '#dc3545',
        'paid': '#17a2b8',
        'partially_approved': '#6f42c1'
    };
    return colors[status] || '#6c757d';
}

// Get status label
function getStatusLabel(status) {
    const labels = {
        'draft': 'Draft',
        'submitted': 'Submitted',
        'pending_manager': 'Manager Review',
        'pending_finance': 'Finance Review',
        'approved': 'Approved',
        'rejected': 'Rejected',
        'paid': 'Paid',
        'partially_approved': 'Partial Approval'
    };
    return labels[status] || status;
}

// Format date
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
}

// Render pagination
function renderPagination(data) {
    const container = document.getElementById('paginationContainer');

    if (data.last_page <= 1) {
        container.innerHTML = '';
        return;
    }

    let html = '<div style="display: flex; justify-content: center; gap: 5px;">';

    // Previous button
    if (data.current_page > 1) {
        html += `<button onclick="loadExpenses(${data.current_page - 1})" class="btn" style="padding: 5px 10px;">Previous</button>`;
    }

    // Page numbers
    for (let i = Math.max(1, data.current_page - 2); i <= Math.min(data.last_page, data.current_page + 2); i++) {
        const active = i === data.current_page ? 'background: #007bff; color: white;' : '';
        html += `<button onclick="loadExpenses(${i})" class="btn" style="padding: 5px 10px; ${active}">${i}</button>`;
    }

    // Next button
    if (data.current_page < data.last_page) {
        html += `<button onclick="loadExpenses(${data.current_page + 1})" class="btn" style="padding: 5px 10px;">Next</button>`;
    }

    html += '</div>';
    container.innerHTML = html;
}

// Apply filters
function applyFilters() {
    filters = {};

    const status = document.getElementById('filterStatus').value;
    const type = document.getElementById('filterType').value;
    const fromDate = document.getElementById('filterFromDate').value;
    const toDate = document.getElementById('filterToDate').value;

    if (status) filters.status = status;
    if (type) filters.expense_type = type;
    if (fromDate) filters.from_date = fromDate;
    if (toDate) filters.to_date = toDate;

    loadExpenses(1);
    calculateSummary();
}

// Calculate summary
function calculateSummary() {
    if (!currentUser) return;

    // Get current month's data
    const now = new Date();
    const firstDay = new Date(now.getFullYear(), now.getMonth(), 1).toISOString().split('T')[0];
    const lastDay = new Date(now.getFullYear(), now.getMonth() + 1, 0).toISOString().split('T')[0];

    const params = new URLSearchParams({
        employee_id: currentUser.ID,
        from_date: firstDay,
        to_date: lastDay
    });

    fetch(`/api/expenses?${params}`)
    .then(response => response.json())
    .then(data => {
        let pendingCount = 0;
        let approvedCount = 0;
        let rejectedCount = 0;
        let totalAmount = 0;

        data.data.forEach(expense => {
            if (expense.status.includes('pending') || expense.status === 'submitted') {
                pendingCount++;
            } else if (expense.status === 'approved' || expense.status === 'paid') {
                approvedCount++;
                totalAmount += parseFloat(expense.amount);
            } else if (expense.status === 'rejected') {
                rejectedCount++;
            }
        });

        document.getElementById('pendingCount').textContent = pendingCount;
        document.getElementById('approvedCount').textContent = approvedCount;
        document.getElementById('rejectedCount').textContent = rejectedCount;
        document.getElementById('totalAmount').textContent = `₦${totalAmount.toLocaleString()}`;
    })
    .catch(error => console.error('Error calculating summary:', error));
}

// View expense details
function viewExpense(expenseId) {
    fetch(`/api/expenses/${expenseId}`)
    .then(response => response.json())
    .then(expense => {
        showExpenseModal(expense);
    })
    .catch(error => {
        console.error('Error loading expense details:', error);
        showNotification('Error loading expense details', 'error');
    });
}

// Show expense modal
function showExpenseModal(expense) {
    const modal = document.getElementById('expenseModal');
    const content = document.getElementById('expenseModalContent');

    const approvalHistory = expense.approval_history || {};
    const chain = approvalHistory.chain || [];
    const steps = approvalHistory.steps || [];

    let approvalHtml = '';
    if (chain.length > 0) {
        approvalHtml = '<h4>Approval Workflow</h4>';
        chain.forEach((approver, index) => {
            const completed = steps.find(step => step.approver_id === approver.approver_id);
            const isCurrent = index === (approvalHistory.current_step || 0) && !completed && expense.status.includes('pending');

            let statusIcon = '⏳';
            let statusColor = '#ffc107';

            if (completed) {
                statusIcon = completed.action === 'approve' ? '✅' : '❌';
                statusColor = completed.action === 'approve' ? '#28a745' : '#dc3545';
            } else if (index < (approvalHistory.current_step || 0)) {
                statusIcon = '⏭️';
                statusColor = '#6c757d';
            }

            approvalHtml += `
                <div style="display: flex; align-items: center; padding: 10px; border-left: 3px solid ${statusColor}; margin-bottom: 10px; background: ${isCurrent ? '#fff3cd' : '#f8f9fa'};">
                    <span style="font-size: 18px; margin-right: 10px;">${statusIcon}</span>
                    <div style="flex: 1;">
                        <strong>${approver.approver_name}</strong> - ${approver.title}<br>
                        <small style="color: #666;">Level: ${approver.level}</small>
                        ${completed ? `<br><small style="color: ${statusColor};">${completed.action}d on ${new Date(completed.timestamp).toLocaleString()}</small>` : ''}
                        ${completed && completed.comments ? `<br><em>"${completed.comments}"</em>` : ''}
                        ${isCurrent ? '<br><span style="color: #856404; font-weight: bold;">⏳ Current Approver</span>' : ''}
                    </div>
                </div>
            `;
        });
    }

    content.innerHTML = `
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <div>
                <h4>Expense Information</h4>
                <p><strong>Type:</strong> ${expense.expense_type}</p>
                <p><strong>Category:</strong> ${expense.category}</p>
                <p><strong>Amount:</strong> ${expense.currency} ${parseFloat(expense.amount).toLocaleString()}</p>
                <p><strong>Date:</strong> ${formatDate(expense.expense_date)}</p>
                <p><strong>Vendor:</strong> ${expense.vendor_name || 'N/A'}</p>
                <p><strong>Project Code:</strong> ${expense.project_code || 'N/A'}</p>
                <p><strong>Description:</strong></p>
                <p style="background: #f8f9fa; padding: 10px; border-radius: 4px;">${expense.description}</p>

                ${expense.receipt_files && expense.receipt_files.length > 0 ? `
                    <h4>Receipts</h4>
                    ${expense.receipt_files.map(file => `
                        <div style="margin-bottom: 5px;">
                            <a href="/storage/${file.path}" target="_blank">${file.original_name}</a>
                            <small style="color: #666;">(${(file.size / 1024).toFixed(1)} KB)</small>
                        </div>
                    `).join('')}
                ` : ''}
            </div>

            <div>
                ${approvalHtml}

                ${expense.rejection_reason ? `
                    <h4 style="color: #dc3545;">Rejection Reason</h4>
                    <p style="background: #f8d7da; padding: 10px; border-radius: 4px; color: #721c24;">
                        ${expense.rejection_reason}
                    </p>
                ` : ''}
            </div>
        </div>

        <div style="margin-top: 20px; text-align: right;">
            ${expense.status === 'draft' || expense.status === 'rejected' ?
                `<button onclick="editExpense(${expense.id}); closeExpenseModal();" class="btn">Edit Expense</button>` : ''}
            ${expense.status === 'draft' ?
                `<button onclick="submitExpense(${expense.id}); closeExpenseModal();" class="btn" style="background: #28a745; margin-left: 10px;">Submit for Approval</button>` : ''}
        </div>
    `;

    modal.style.display = 'block';
}

// Close expense modal
function closeExpenseModal() {
    document.getElementById('expenseModal').style.display = 'none';
}

// Edit expense
function editExpense(expenseId) {
    window.location.href = `/bitrix24/expenses/edit/${expenseId}`;
}

// Submit expense
function submitExpense(expenseId) {
    if (!confirm('Are you sure you want to submit this expense for approval?')) {
        return;
    }

    fetch(`/api/expenses/${expenseId}/submit`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('[name="_token"]').value,
            'Content-Type': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.expense) {
            showNotification('Expense submitted for approval!', 'success');
            loadExpenses(currentPage);
            calculateSummary();
        } else {
            showNotification('Error submitting expense: ' + (data.error || 'Unknown error'), 'error');
        }
    })
    .catch(error => {
        showNotification('Error submitting expense: ' + error.message, 'error');
    });
}

// Close modal when clicking outside
document.getElementById('expenseModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeExpenseModal();
    }
});

// Resize window for better display
resizeWindow(1200, 800);
</script>
@endsection