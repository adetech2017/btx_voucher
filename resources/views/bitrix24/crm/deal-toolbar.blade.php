@extends('bitrix24.layout')

@section('title', 'BTX Voucher - Deal Toolbar')

@section('content')
<h2>Voucher Management - Deals</h2>

<div id="dealInfo" style="background: #e3f2fd; padding: 10px; margin-bottom: 20px; border-radius: 4px;">
    Loading deal information...
</div>

<div class="voucher-form">
    <h3>Create Voucher for Deal</h3>

    <form id="voucherForm">
        <div class="form-group">
            <label for="voucherType">Voucher Type:</label>
            <select id="voucherType" name="voucher_type">
                <option value="discount">Discount Voucher</option>
                <option value="gift">Gift Voucher</option>
                <option value="cashback">Cashback Voucher</option>
                <option value="loyalty">Loyalty Points</option>
            </select>
        </div>

        <div class="form-group">
            <label for="voucherValue">Value:</label>
            <input type="number" id="voucherValue" name="voucher_value" placeholder="Enter voucher value" step="0.01">
        </div>

        <div class="form-group">
            <label for="voucherCode">Voucher Code:</label>
            <input type="text" id="voucherCode" name="voucher_code" placeholder="Auto-generated or custom">
            <button type="button" onclick="generateCode()" class="btn" style="margin-top: 5px;">Generate Code</button>
        </div>

        <div class="form-group">
            <label for="expiryDate">Expiry Date:</label>
            <input type="date" id="expiryDate" name="expiry_date">
        </div>

        <div class="form-group">
            <label for="minOrderValue">Minimum Order Value:</label>
            <input type="number" id="minOrderValue" name="min_order_value" placeholder="Optional minimum order value" step="0.01">
        </div>

        <div class="form-group">
            <label for="description">Description:</label>
            <textarea id="description" name="description" rows="3" placeholder="Voucher description"></textarea>
        </div>

        <button type="submit" class="btn">Create Voucher</button>
        <button type="button" class="btn" onclick="attachToDeal()">Attach to Deal</button>
        <button type="button" class="btn" onclick="sendToClient()">Send to Client</button>
    </form>
</div>

<div id="voucherList">
    <h3>Deal Vouchers</h3>
    <div id="voucherTable">
        <!-- Vouchers will be loaded here -->
    </div>
</div>
@endsection

@section('scripts-init')
// Get current deal data
let currentDeal = null;

BX24.callMethod('crm.deal.get', {
    id: BX24.placement.info().options.ID || 1
}, function(result) {
    if (result.data()) {
        currentDeal = result.data();
        document.querySelector('#dealInfo').innerHTML = `
            <strong>Deal:</strong> ${currentDeal.TITLE}<br>
            <strong>Stage:</strong> ${currentDeal.STAGE_ID}<br>
            <strong>Opportunity:</strong> ${currentDeal.OPPORTUNITY} ${currentDeal.CURRENCY_ID}<br>
            <strong>Contact:</strong> ${currentDeal.CONTACT_ID}
        `;
    }
});

loadExistingVouchers();
@endsection

@section('scripts')
<script>
document.getElementById('voucherForm').addEventListener('submit', function(e) {
    e.preventDefault();
    createVoucher();
});

function createVoucher() {
    const formData = new FormData(document.getElementById('voucherForm'));
    const voucherData = {
        type: formData.get('voucher_type'),
        value: formData.get('voucher_value'),
        code: formData.get('voucher_code') || generateVoucherCode(),
        expiry_date: formData.get('expiry_date'),
        min_order_value: formData.get('min_order_value'),
        description: formData.get('description'),
        deal_id: currentDeal ? currentDeal.ID : null,
        deal_amount: currentDeal ? currentDeal.OPPORTUNITY : 0
    };

    // Call Laravel backend to create voucher
    fetch('/api/vouchers', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify(voucherData)
    })
    .then(response => response.json())
    .then(data => {
        showNotification('Voucher created successfully!', 'success');
        loadExistingVouchers();
        document.getElementById('voucherForm').reset();
    })
    .catch(error => {
        showNotification('Error creating voucher: ' + error.message, 'error');
    });
}

function attachToDeal() {
    if (!currentDeal) {
        showNotification('No deal selected', 'error');
        return;
    }

    const voucherCode = document.getElementById('voucherCode').value;
    if (!voucherCode) {
        showNotification('Please enter a voucher code', 'error');
        return;
    }

    // Update deal with voucher information
    BX24.callMethod('crm.deal.update', {
        id: currentDeal.ID,
        fields: {
            'UF_VOUCHER_CODE': voucherCode,
            'UF_VOUCHER_STATUS': 'ATTACHED',
            'UF_VOUCHER_VALUE': document.getElementById('voucherValue').value
        }
    }, function(result) {
        if (result.error()) {
            showNotification('Error attaching voucher: ' + result.error(), 'error');
        } else {
            showNotification('Voucher attached to deal successfully!', 'success');
        }
    });
}

function sendToClient() {
    if (!currentDeal) {
        showNotification('No deal selected', 'error');
        return;
    }

    const voucherCode = document.getElementById('voucherCode').value;
    const voucherValue = document.getElementById('voucherValue').value;

    if (!voucherCode || !voucherValue) {
        showNotification('Please create a voucher first', 'error');
        return;
    }

    // Get contact information
    if (currentDeal.CONTACT_ID) {
        BX24.callMethod('crm.contact.get', {
            id: currentDeal.CONTACT_ID
        }, function(result) {
            if (result.data()) {
                const contact = result.data();
                const email = contact.EMAIL && contact.EMAIL[0] ? contact.EMAIL[0].VALUE : null;

                if (email) {
                    sendVoucherEmail(email, voucherCode, voucherValue);
                } else {
                    showNotification('No email found for contact', 'error');
                }
            }
        });
    } else {
        showNotification('No contact associated with this deal', 'error');
    }
}

function sendVoucherEmail(email, voucherCode, voucherValue) {
    const emailData = {
        to: email,
        subject: 'Your Voucher Code from BTX Voucher',
        voucher_code: voucherCode,
        voucher_value: voucherValue,
        deal_id: currentDeal.ID
    };

    fetch('/api/vouchers/send-email', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify(emailData)
    })
    .then(response => response.json())
    .then(data => {
        showNotification('Voucher email sent successfully!', 'success');
    })
    .catch(error => {
        showNotification('Error sending email: ' + error.message, 'error');
    });
}

function loadExistingVouchers() {
    const dealId = currentDeal ? currentDeal.ID : null;

    fetch(`/api/vouchers?deal_id=${dealId}`)
    .then(response => response.json())
    .then(vouchers => {
        const table = document.getElementById('voucherTable');
        if (vouchers.length === 0) {
            table.innerHTML = '<p>No vouchers found for this deal.</p>';
            return;
        }

        let html = '<table border="1" cellpadding="10" style="width: 100%; border-collapse: collapse;">';
        html += '<tr><th>Code</th><th>Type</th><th>Value</th><th>Status</th><th>Expiry</th><th>Used</th><th>Actions</th></tr>';

        vouchers.forEach(voucher => {
            html += `<tr>
                <td>${voucher.code}</td>
                <td>${voucher.type}</td>
                <td>${voucher.value}</td>
                <td>${voucher.status}</td>
                <td>${voucher.expiry_date}</td>
                <td>${voucher.used_at || 'Not used'}</td>
                <td>
                    <button onclick="markAsUsed('${voucher.id}')" class="btn">Mark Used</button>
                    <button onclick="duplicateVoucher('${voucher.id}')" class="btn">Duplicate</button>
                </td>
            </tr>`;
        });

        html += '</table>';
        table.innerHTML = html;
    })
    .catch(error => {
        console.error('Error loading vouchers:', error);
    });
}

function generateCode() {
    document.getElementById('voucherCode').value = generateVoucherCode();
}

function generateVoucherCode() {
    const prefix = currentDeal ? 'DEAL' : 'VOU';
    const dealId = currentDeal ? currentDeal.ID : Math.floor(Math.random() * 1000);
    return `${prefix}-${dealId}-${Math.random().toString(36).substr(2, 6).toUpperCase()}`;
}

function markAsUsed(voucherId) {
    fetch(`/api/vouchers/${voucherId}/use`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
    })
    .then(response => response.json())
    .then(data => {
        showNotification('Voucher marked as used!', 'success');
        loadExistingVouchers();
    })
    .catch(error => {
        showNotification('Error marking voucher as used: ' + error.message, 'error');
    });
}

function duplicateVoucher(voucherId) {
    fetch(`/api/vouchers/${voucherId}/duplicate`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
    })
    .then(response => response.json())
    .then(data => {
        showNotification('Voucher duplicated successfully!', 'success');
        loadExistingVouchers();
    })
    .catch(error => {
        showNotification('Error duplicating voucher: ' + error.message, 'error');
    });
}

// Resize window for better display
resizeWindow(900, 700);
</script>
@endsection