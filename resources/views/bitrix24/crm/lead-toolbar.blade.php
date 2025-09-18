@extends('bitrix24.layout')

@section('title', 'BTX Voucher - Lead Toolbar')

@section('content')
<h2>Voucher Management - Leads</h2>

<div class="voucher-form">
    <h3>Create Voucher for Lead</h3>

    <form id="voucherForm">
        <div class="form-group">
            <label for="voucherType">Voucher Type:</label>
            <select id="voucherType" name="voucher_type">
                <option value="discount">Discount Voucher</option>
                <option value="gift">Gift Voucher</option>
                <option value="cashback">Cashback Voucher</option>
            </select>
        </div>

        <div class="form-group">
            <label for="voucherValue">Value:</label>
            <input type="number" id="voucherValue" name="voucher_value" placeholder="Enter voucher value">
        </div>

        <div class="form-group">
            <label for="voucherCode">Voucher Code:</label>
            <input type="text" id="voucherCode" name="voucher_code" placeholder="Auto-generated or custom">
        </div>

        <div class="form-group">
            <label for="expiryDate">Expiry Date:</label>
            <input type="date" id="expiryDate" name="expiry_date">
        </div>

        <div class="form-group">
            <label for="description">Description:</label>
            <textarea id="description" name="description" rows="3" placeholder="Voucher description"></textarea>
        </div>

        <button type="submit" class="btn">Create Voucher</button>
        <button type="button" class="btn" onclick="attachToLead()">Attach to Lead</button>
    </form>
</div>

<div id="voucherList">
    <h3>Existing Vouchers</h3>
    <div id="voucherTable">
        <!-- Vouchers will be loaded here -->
    </div>
</div>
@endsection

@section('scripts-init')
// Get current lead data
let currentLead = null;

BX24.callMethod('crm.lead.get', {
    id: BX24.placement.info().options.ID || 1
}, function(result) {
    if (result.data()) {
        currentLead = result.data();
        document.querySelector('#leadInfo').innerHTML = `
            <strong>Lead:</strong> ${currentLead.TITLE || currentLead.NAME || 'Unknown'}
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
        description: formData.get('description'),
        lead_id: currentLead ? currentLead.ID : null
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

function attachToLead() {
    if (!currentLead) {
        showNotification('No lead selected', 'error');
        return;
    }

    const voucherCode = document.getElementById('voucherCode').value;
    if (!voucherCode) {
        showNotification('Please enter a voucher code', 'error');
        return;
    }

    // Update lead with voucher information
    BX24.callMethod('crm.lead.update', {
        id: currentLead.ID,
        fields: {
            'UF_VOUCHER_CODE': voucherCode,
            'UF_VOUCHER_STATUS': 'ATTACHED'
        }
    }, function(result) {
        if (result.error()) {
            showNotification('Error attaching voucher: ' + result.error(), 'error');
        } else {
            showNotification('Voucher attached to lead successfully!', 'success');
        }
    });
}

function loadExistingVouchers() {
    const leadId = currentLead ? currentLead.ID : null;

    fetch(`/api/vouchers?lead_id=${leadId}`)
    .then(response => response.json())
    .then(vouchers => {
        const table = document.getElementById('voucherTable');
        if (vouchers.length === 0) {
            table.innerHTML = '<p>No vouchers found for this lead.</p>';
            return;
        }

        let html = '<table border="1" cellpadding="10" style="width: 100%; border-collapse: collapse;">';
        html += '<tr><th>Code</th><th>Type</th><th>Value</th><th>Status</th><th>Expiry</th><th>Actions</th></tr>';

        vouchers.forEach(voucher => {
            html += `<tr>
                <td>${voucher.code}</td>
                <td>${voucher.type}</td>
                <td>${voucher.value}</td>
                <td>${voucher.status}</td>
                <td>${voucher.expiry_date}</td>
                <td>
                    <button onclick="editVoucher('${voucher.id}')" class="btn">Edit</button>
                    <button onclick="deleteVoucher('${voucher.id}')" class="btn">Delete</button>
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

function generateVoucherCode() {
    return 'VOU-' + Math.random().toString(36).substr(2, 9).toUpperCase();
}

function editVoucher(voucherId) {
    // Implementation for editing voucher
    showNotification('Edit voucher functionality coming soon!', 'info');
}

function deleteVoucher(voucherId) {
    if (confirm('Are you sure you want to delete this voucher?')) {
        fetch(`/api/vouchers/${voucherId}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        })
        .then(response => response.json())
        .then(data => {
            showNotification('Voucher deleted successfully!', 'success');
            loadExistingVouchers();
        })
        .catch(error => {
            showNotification('Error deleting voucher: ' + error.message, 'error');
        });
    }
}

// Resize window for better display
resizeWindow(800, 600);
</script>
@endsection