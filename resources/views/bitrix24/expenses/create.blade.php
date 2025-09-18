@extends('bitrix24.layout')

@section('title', 'Submit Expense Reimbursement')

@section('content')
<h2>Submit Expense Reimbursement</h2>

<div id="employeeInfo" style="background: #e8f5e8; padding: 15px; margin-bottom: 20px; border-radius: 4px;">
    Loading employee information...
</div>

<form id="expenseForm" enctype="multipart/form-data">
    @csrf

    <div class="form-group">
        <label for="expenseType">Expense Type *</label>
        <select id="expenseType" name="expense_type" required>
            <option value="">Select expense type...</option>
        </select>
        <small style="color: #666;">
            <span id="expenseTypeDescription"></span>
        </small>
    </div>

    <div class="form-group">
        <label for="category">Category *</label>
        <select id="category" name="category" required>
            <option value="">First select an expense type...</option>
        </select>
        <small style="color: #666;">
            <span id="categoryDescription"></span>
        </small>
    </div>

    <div class="form-group">
        <label for="amount">Amount *</label>
        <div style="display: flex; gap: 10px;">
            <input type="number" id="amount" name="amount" placeholder="0.00" step="0.01" min="0.01" required style="flex: 1;">
            <select id="currency" name="currency" style="width: 100px;">
                <option value="">Loading...</option>
            </select>
        </div>
    </div>

    <div class="form-group">
        <label for="expenseDate">Expense Date *</label>
        <input type="date" id="expenseDate" name="expense_date" required max="{{ date('Y-m-d') }}">
    </div>

    <div class="form-group">
        <label for="vendorName">Vendor/Merchant</label>
        <input type="text" id="vendorName" name="vendor_name" placeholder="Where was this expense incurred?">
    </div>

    <div class="form-group">
        <label for="description">Description *</label>
        <textarea id="description" name="description" rows="3" placeholder="Detailed description of the expense..." required maxlength="1000"></textarea>
        <small style="color: #666;">Characters remaining: <span id="descriptionCount">1000</span></small>
    </div>

    <div class="form-group">
        <label for="projectCode">Project Code</label>
        <input type="text" id="projectCode" name="project_code" placeholder="Project or client code (if applicable)">
    </div>

    <div class="form-group">
        <label for="costCenter">Cost Center</label>
        <input type="text" id="costCenter" name="cost_center" placeholder="Department cost center">
    </div>

    <div class="form-group">
        <label for="receiptFiles">Receipt Upload</label>
        <input type="file" id="receiptFiles" name="receipt_files[]" multiple accept=".jpg,.jpeg,.png,.pdf">
        <small style="color: #666;">
            Upload receipts (JPG, PNG, PDF max 5MB each).
            <span id="receiptRequirement">Receipt may be required based on expense type and amount.</span>
        </small>
        <div id="receiptPreview" style="margin-top: 10px;"></div>
    </div>

    <div id="policyValidation" style="margin: 20px 0; padding: 15px; background: #fff3cd; border-radius: 4px; display: none;">
        <h4 style="margin-top: 0; color: #856404;">Policy Validation</h4>
        <div id="validationMessages"></div>
    </div>

    <div id="approvalChainPreview" style="margin: 20px 0; padding: 15px; background: #f8f9fa; border-radius: 4px; display: none;">
        <h4 style="margin-top: 0;">Approval Chain</h4>
        <div id="approvalChainList"></div>
    </div>

    <div style="margin-top: 30px;">
        <button type="button" onclick="saveDraft()" class="btn" style="background: #6c757d;">Save as Draft</button>
        <button type="submit" class="btn">Submit for Approval</button>
        <button type="button" onclick="validateExpense()" class="btn" style="background: #17a2b8;">Validate & Preview</button>
    </div>
</form>

<div id="submissionStatus" style="margin-top: 20px; display: none;"></div>
@endsection

@section('scripts-init')
// Get current user info from Bitrix24
let currentUser = null;
let currentManager = null;

BX24.callMethod('user.current', {}, function(result) {
    if (result.data()) {
        currentUser = result.data();
        document.getElementById('employeeInfo').innerHTML = `
            <strong>Employee:</strong> ${currentUser.NAME} ${currentUser.LAST_NAME}<br>
            <strong>Email:</strong> ${currentUser.EMAIL}<br>
            <strong>Department:</strong> ${currentUser.UF_DEPARTMENT || 'Not specified'}
        `;
    }
});
@endsection

@section('scripts')
<script>
// Global variables to store data
let expenseTypesData = [];
let currentExpenseType = null;
let currentCategory = null;
let currenciesData = [];

// Form submission
document.getElementById('expenseForm').addEventListener('submit', function(e) {
    e.preventDefault();
    submitExpense();
});

// Dynamic category update
document.getElementById('expenseType').addEventListener('change', function() {
    loadCategoriesForType(this.value);
    updateExpenseTypeInfo();
    checkReceiptRequirement();
});

// Category change
document.getElementById('category').addEventListener('change', function() {
    updateCategoryInfo();
    checkReceiptRequirement();
});

// Amount change validation
document.getElementById('amount').addEventListener('change', function() {
    checkReceiptRequirement();
    validatePolicyCompliance();
});

// Description character counter
document.getElementById('description').addEventListener('input', function() {
    const remaining = 1000 - this.value.length;
    document.getElementById('descriptionCount').textContent = remaining;
    document.getElementById('descriptionCount').style.color = remaining < 100 ? 'red' : '#666';
});

// File upload preview
document.getElementById('receiptFiles').addEventListener('change', function(e) {
    showReceiptPreview(e.target.files);
});

// Load expense types from API
function loadExpenseTypes() {
    console.log('Loading expense types...');
    fetch('{{ url("/api/expense-types") }}')
    .then(response => {
        console.log('Expense types response:', response.status);
        return response.json();
    })
    .then(data => {
        console.log('Expense types data:', data);
        expenseTypesData = data.expense_types;
        const expenseTypeSelect = document.getElementById('expenseType');

        if (!expenseTypeSelect) {
            console.error('Expense type select element not found');
            return;
        }

        expenseTypeSelect.innerHTML = '<option value="">Select expense type...</option>';

        expenseTypesData.forEach(type => {
            const option = document.createElement('option');
            option.value = type.code;
            option.textContent = type.name;
            option.dataset.typeId = type.id;
            expenseTypeSelect.appendChild(option);
        });

        console.log('Loaded', expenseTypesData.length, 'expense types');
    })
    .catch(error => {
        console.error('Error loading expense types:', error);
        showNotification('Error loading expense types', 'error');
    });
}

// Load currencies from API
function loadCurrencies() {
    fetch('{{ url("/api/currencies") }}')
    .then(response => response.json())
    .then(data => {
        currenciesData = data.currencies;
        const currencySelect = document.getElementById('currency');

        currencySelect.innerHTML = '';

        currenciesData.forEach(currency => {
            const option = document.createElement('option');
            option.value = currency.code;
            option.textContent = `${currency.code} (${currency.symbol})`;
            currencySelect.appendChild(option);
        });

        // Set default to NGN if available, otherwise USD
        const defaultCurrency = currenciesData.find(c => c.code === 'NGN') || currenciesData.find(c => c.code === 'USD');
        if (defaultCurrency) {
            currencySelect.value = defaultCurrency.code;
        }
    })
    .catch(error => {
        console.error('Error loading currencies:', error);
        showNotification('Error loading currencies', 'error');
    });
}

// Load categories for selected expense type
function loadCategoriesForType(expenseTypeCode) {
    const categorySelect = document.getElementById('category');

    if (!expenseTypeCode) {
        categorySelect.innerHTML = '<option value="">First select an expense type...</option>';
        return;
    }

    const expenseType = expenseTypesData.find(type => type.code === expenseTypeCode);
    if (!expenseType) {
        categorySelect.innerHTML = '<option value="">Invalid expense type</option>';
        return;
    }

    currentExpenseType = expenseType;
    categorySelect.innerHTML = '<option value="">Select category...</option>';

    if (expenseType.categories && expenseType.categories.length > 0) {
        expenseType.categories.forEach(category => {
            const option = document.createElement('option');
            option.value = category.code;
            option.textContent = category.name;
            option.dataset.categoryId = category.id;
            categorySelect.appendChild(option);
        });
    } else {
        categorySelect.innerHTML = '<option value="">No categories available</option>';
    }
}

// Update expense type info display
function updateExpenseTypeInfo() {
    const expenseTypeDescription = document.getElementById('expenseTypeDescription');

    if (currentExpenseType) {
        expenseTypeDescription.textContent = currentExpenseType.description || '';
    } else {
        expenseTypeDescription.textContent = '';
    }
}

// Update category info display
function updateCategoryInfo() {
    const categoryCode = document.getElementById('category').value;
    const categoryDescription = document.getElementById('categoryDescription');

    if (categoryCode && currentExpenseType) {
        currentCategory = currentExpenseType.categories.find(cat => cat.code === categoryCode);
        if (currentCategory && currentCategory.description) {
            categoryDescription.textContent = currentCategory.description;
        } else {
            categoryDescription.textContent = '';
        }
    } else {
        currentCategory = null;
        categoryDescription.textContent = '';
    }
}

function checkReceiptRequirement() {
    const amount = parseFloat(document.getElementById('amount').value) || 0;
    const currency = document.getElementById('currency').value;

    let required = false;
    let message = '';
    let threshold = 25.00; // Default threshold

    // Check category-specific requirements first
    if (currentCategory) {
        if (currentCategory.receipt_always_required !== null) {
            required = currentCategory.receipt_always_required;
            if (required) {
                message = 'Receipt always required for this category';
            }
        }

        if (!required && currentCategory.receipt_threshold !== null) {
            threshold = currentCategory.receipt_threshold;
            required = amount > threshold;
            message = required ?
                `Receipt required for ${currentCategory.name} over ${currency} ${threshold}` :
                'Receipt recommended';
        }
    }

    // Fall back to expense type requirements
    if (!required && currentExpenseType && currentCategory?.receipt_threshold === null) {
        if (currentExpenseType.receipt_always_required) {
            required = true;
            message = 'Receipt always required for this expense type';
        } else {
            threshold = currentExpenseType.receipt_threshold;
            required = amount > threshold;
            message = required ?
                `Receipt required for ${currentExpenseType.name} over ${currency} ${threshold}` :
                'Receipt recommended';
        }
    }

    // Default fallback
    if (!currentExpenseType && !currentCategory) {
        required = amount > threshold;
        message = required ? `Receipt required for expenses over ${currency} ${threshold}` : 'Receipt recommended';
    }

    document.getElementById('receiptRequirement').textContent = message;
    document.getElementById('receiptRequirement').style.color = required ? '#dc3545' : '#666';

    // Make file input required if receipt is required
    document.getElementById('receiptFiles').required = required;
}

function validatePolicyCompliance() {
    const amount = parseFloat(document.getElementById('amount').value) || 0;
    const expenseType = document.getElementById('expenseType').value;

    const violations = [];

    // Check amount limits based on type
    const limits = {
        'meals': { daily: 75, single: 50 },
        'entertainment': { single: 200 },
        'communication': { monthly: 150 },
        'travel': { single: 2000 }
    };

    if (limits[expenseType]) {
        if (limits[expenseType].single && amount > limits[expenseType].single) {
            violations.push(`Amount exceeds single expense limit of $${limits[expenseType].single} for ${expenseType}`);
        }
    }

    // General high amount warning
    if (amount > 1000) {
        violations.push('High amount expense - additional approval may be required');
    }

    const validationDiv = document.getElementById('policyValidation');
    const messagesDiv = document.getElementById('validationMessages');

    if (violations.length > 0) {
        messagesDiv.innerHTML = violations.map(v => `• ${v}`).join('<br>');
        validationDiv.style.display = 'block';
    } else {
        validationDiv.style.display = 'none';
    }
}

function showReceiptPreview(files) {
    const preview = document.getElementById('receiptPreview');
    preview.innerHTML = '';

    if (files.length === 0) return;

    Array.from(files).forEach((file, index) => {
        const fileDiv = document.createElement('div');
        fileDiv.style.cssText = 'display: inline-block; margin: 5px; padding: 10px; background: #f8f9fa; border-radius: 4px;';

        const fileName = file.name.length > 20 ? file.name.substring(0, 20) + '...' : file.name;
        const fileSize = (file.size / 1024 / 1024).toFixed(2);

        fileDiv.innerHTML = `
            <strong>${fileName}</strong><br>
            <small>Size: ${fileSize} MB</small>
        `;

        preview.appendChild(fileDiv);
    });
}

function validateExpense() {
    const formData = new FormData(document.getElementById('expenseForm'));

    // Show validation
    validatePolicyCompliance();

    // Get approval chain preview
    fetch('/api/expenses/approval-chain-preview', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('[name="_token"]').value
        },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.approval_chain) {
            showApprovalChainPreview(data.approval_chain);
        }
    })
    .catch(error => {
        console.error('Error getting approval chain:', error);
    });
}

function showApprovalChainPreview(chain) {
    const preview = document.getElementById('approvalChainPreview');
    const list = document.getElementById('approvalChainList');

    let html = '<ol>';
    chain.forEach(approver => {
        const required = approver.required ? '(Required)' : '(Optional)';
        html += `<li><strong>${approver.approver_name}</strong> - ${approver.title} ${required}</li>`;
    });
    html += '</ol>';

    list.innerHTML = html;
    preview.style.display = 'block';
}

function saveDraft() {
    const formData = new FormData(document.getElementById('expenseForm'));

    fetch('/api/expenses', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('[name="_token"]').value
        },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.expense) {
            showNotification('Expense saved as draft successfully!', 'success');
            // Optionally redirect to expenses list
        } else {
            showNotification('Error saving draft: ' + (data.error || 'Unknown error'), 'error');
        }
    })
    .catch(error => {
        showNotification('Error saving draft: ' + error.message, 'error');
    });
}

function submitExpense() {
    const form = document.getElementById('expenseForm');

    // Basic validation
    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }

    const formData = new FormData(form);

    // Show loading status
    document.getElementById('submissionStatus').innerHTML =
        '<div style="padding: 15px; background: #cfe2ff; border-radius: 4px;">Submitting expense for approval...</div>';
    document.getElementById('submissionStatus').style.display = 'block';

    fetch('/api/expenses', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('[name="_token"]').value
        },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.expense) {
            // Now submit for approval
            return fetch(`/api/expenses/${data.expense.id}/submit`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('[name="_token"]').value,
                    'Content-Type': 'application/json'
                }
            });
        } else {
            throw new Error(data.error || 'Failed to create expense');
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.expense) {
            document.getElementById('submissionStatus').innerHTML =
                '<div style="padding: 15px; background: #d1edff; border-radius: 4px; color: #0f5132;">' +
                '<strong>✓ Expense submitted successfully!</strong><br>' +
                `Expense ID: ${data.expense.id}<br>` +
                `Status: ${data.expense.status}<br>` +
                'Your manager will be notified for approval.' +
                '</div>';

            showNotification('Expense submitted for approval successfully!', 'success');

            // Reset form
            form.reset();
            document.getElementById('receiptPreview').innerHTML = '';
            document.getElementById('approvalChainPreview').style.display = 'none';
            document.getElementById('policyValidation').style.display = 'none';

        } else {
            throw new Error(data.error || 'Failed to submit expense');
        }
    })
    .catch(error => {
        document.getElementById('submissionStatus').innerHTML =
            '<div style="padding: 15px; background: #f8d7da; border-radius: 4px; color: #721c24;">' +
            '<strong>✗ Submission failed:</strong><br>' + error.message +
            '</div>';

        showNotification('Error submitting expense: ' + error.message, 'error');
    });
}

// Wait for DOM to be ready and initialize
document.addEventListener('DOMContentLoaded', function() {
    // Set default date to today
    document.getElementById('expenseDate').value = new Date().toISOString().split('T')[0];

    // Load initial data
    loadExpenseTypes();
    loadCurrencies();
});

// Resize window for better display
resizeWindow(900, 800);
</script>
@endsection