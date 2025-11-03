<?php
include_once("./includes/dbconfig.php");
include_once("./section/hading.php");

$ledgers_query = "SELECT * FROM ledgers WHERE status = 'Active' ORDER BY ledger_name";
$ledgers_result = mysqli_query($con, $ledgers_query);

$groups_query = "SELECT * FROM ledger_groups WHERE status = 'Active' ORDER BY group_name";
$groups_result = mysqli_query($con, $groups_query);

$receipt_no_query = "SELECT MAX(CAST(SUBSTRING(receipt_no, 3) AS UNSIGNED)) as max_no FROM receipt_vouchers WHERE receipt_no LIKE 'R-%'";
$receipt_no_result = mysqli_query($con, $receipt_no_query);
$receipt_no_row = mysqli_fetch_assoc($receipt_no_result);
$next_receipt_no = 'R-' . str_pad(($receipt_no_row['max_no'] ?? 0) + 1, 4, '0', STR_PAD_LEFT);
?>

<div class="header-container">
    <div class="header">
        <div class="breadcrumb">Vouchers → Receipt Entry</div>
        <div class="title">Add Receipt Voucher</div>
    </div>
    <button class="close-btn" onclick="window.location.href='view-received.php'" title="Close">×</button>
</div>

<div class="container">
    <form id="receiptForm" method="POST" action="action/process-receive.php">
        <input type="hidden" name="action" value="add">
        
        <div class="form-section">
            <div class="form-row">
                <div class="form-group">
                    <label for="receipt_no">Receipt No:</label>
                    <input type="text" id="receipt_no" name="receipt_no" value="<?php echo $next_receipt_no; ?>" required readonly>
                </div>
                <div class="form-group">
                    <label for="receipt_date">Date:</label>
                    <input type="date" id="receipt_date" name="receipt_date" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
            </div>
        </div>

        <div class="voucher-entry">
            <table id="voucherTable" class="voucher-table">
                <thead>
                    <tr>
                        <th style="width: 40%">Particulars</th>
                        <th style="width: 20%">Debit</th>
                        <th style="width: 20%">Credit</th>
                        <th style="width: 10%">Action</th>
                    </tr>
                </thead>
                <tbody id="voucherRows">
                    <tr class="voucher-row">
                        <td>
                            <select name="ledger_id[]" class="ledger-select" required onchange="handleLedgerChange(this)">
                                <option value="">Select Ledger</option>
                                <?php 
                                mysqli_data_seek($ledgers_result, 0);
                                while($ledger = mysqli_fetch_assoc($ledgers_result)): 
                                ?>
                                <option value="<?php echo $ledger['id']; ?>" data-group="<?php echo $ledger['group_id']; ?>">
                                    <?php echo htmlspecialchars($ledger['ledger_name']); ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                            <div class="bank-details" style="display: none;">
                                <div class="bank-info">
                                    <small>Bank Details:</small>
                                    <div class="bank-field">Account No: <span class="account-no"></span></div>
                                    <div class="bank-field">IFSC: <span class="ifsc-code"></span></div>
                                    <div class="bank-field">Branch: <span class="branch"></span></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <input type="number" name="debit_amount[]" class="debit-amount" step="0.01" min="0" onchange="calculateTotal()">
                        </td>
                        <td>
                            <input type="number" name="credit_amount[]" class="credit-amount" step="0.01" min="0" onchange="calculateTotal()">
                        </td>
                        <td class="center">
                            <button type="button" onclick="addRow()" class="btn-add" title="Add Row">+</button>
                        </td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr class="total-row">
                        <td><strong>Total:</strong></td>
                        <td><strong id="totalDebit">0.00</strong></td>
                        <td><strong id="totalCredit">0.00</strong></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="form-section">
            <div class="form-group full-width">
                <label for="narration">Narration:</label>
                <textarea id="narration" name="narration" rows="3" placeholder="Enter narration..."></textarea>
            </div>
        </div>

        <div class="button-bar">
            <button type="submit" class="btn btn-primary">💾 Save Receipt</button>
            <button type="button" onclick="resetForm()" class="btn">🔄 Reset</button>
            <button type="button" onclick="window.location.href='view-received.php'" class="btn">📋 View All</button>
        </div>
    </form>
</div>

<style>
.voucher-entry {
    margin: 20px 0;
    border: 1px solid #ddd;
    border-radius: 8px;
    overflow: hidden;
}

.voucher-table {
    width: 100%;
    border-collapse: collapse;
}

.voucher-table th {
    background: #f8f9fa;
    padding: 12px;
    text-align: left;
    border-bottom: 2px solid #dee2e6;
    font-weight: 600;
}

.voucher-table td {
    padding: 8px 12px;
    border-bottom: 1px solid #e9ecef;
    vertical-align: top;
}

.voucher-row td {
    position: relative;
}

.ledger-select {
    width: 100%;
    padding: 8px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
}

.debit-amount, .credit-amount {
    width: 100%;
    padding: 8px;
    border: 1px solid #ddd;
    border-radius: 4px;
    text-align: right;
    font-family: monospace;
}

.bank-details {
    margin-top: 10px;
    padding: 8px;
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 4px;
    font-size: 12px;
}

.bank-field {
    margin: 2px 0;
}

.btn-add {
    background: #28a745;
    color: white;
    border: none;
    border-radius: 50%;
    width: 30px;
    height: 30px;
    cursor: pointer;
    font-size: 16px;
    font-weight: bold;
}

.btn-remove {
    background: #dc3545;
    color: white;
    border: none;
    border-radius: 50%;
    width: 30px;
    height: 30px;
    cursor: pointer;
    font-size: 16px;
    font-weight: bold;
}

.total-row {
    background: #f8f9fa;
    font-weight: bold;
}

.total-row td {
    border-bottom: none;
    border-top: 2px solid #dee2e6;
    padding: 12px;
}

.error {
    color: #dc3545;
    font-size: 12px;
    margin-top: 4px;
}

.balance-error {
    background: #f8d7da;
    color: #721c24;
    padding: 10px;
    border: 1px solid #f5c6cb;
    border-radius: 4px;
    margin: 10px 0;
}
</style>

<script>
let rowCounter = 1;

function addRow() {
    const tbody = document.getElementById('voucherRows');
    const newRow = tbody.rows[0].cloneNode(true);
    
    newRow.querySelectorAll('input').forEach(input => input.value = '');
    newRow.querySelectorAll('select').forEach(select => select.selectedIndex = 0);
    newRow.querySelector('.bank-details').style.display = 'none';
    
    const actionCell = newRow.cells[3];
    actionCell.innerHTML = '<button type="button" onclick="removeRow(this)" class="btn-remove" title="Remove Row">−</button>';
    
    tbody.appendChild(newRow);
    rowCounter++;
}

function removeRow(button) {
    const row = button.closest('tr');
    row.remove();
    calculateTotal();
}

function handleLedgerChange(select) {
    const ledgerId = select.value;
    const bankDetails = select.parentNode.querySelector('.bank-details');
    
    if (ledgerId) {
        fetch('api/get-ledger-details.php?id=' + ledgerId)
            .then(response => response.json())
            .then(data => {
                if (data.group_name === 'Bank Accounts') {
                    bankDetails.querySelector('.account-no').textContent = data.bank_account_no || 'N/A';
                    bankDetails.querySelector('.ifsc-code').textContent = data.bank_ifsc_code || 'N/A';
                    bankDetails.querySelector('.branch').textContent = data.bank_branch || 'N/A';
                    bankDetails.style.display = 'block';
                } else {
                    bankDetails.style.display = 'none';
                }
            });
    } else {
        bankDetails.style.display = 'none';
    }
}

function calculateTotal() {
    let totalDebit = 0;
    let totalCredit = 0;
    
    document.querySelectorAll('.debit-amount').forEach(input => {
        totalDebit += parseFloat(input.value) || 0;
    });
    
    document.querySelectorAll('.credit-amount').forEach(input => {
        totalCredit += parseFloat(input.value) || 0;
    });
    
    document.getElementById('totalDebit').textContent = totalDebit.toFixed(2);
    document.getElementById('totalCredit').textContent = totalCredit.toFixed(2);
    
    const balanceError = document.querySelector('.balance-error');
    if (balanceError) {
        balanceError.remove();
    }
    
    if (Math.abs(totalDebit - totalCredit) > 0.01 && (totalDebit > 0 || totalCredit > 0)) {
        const errorDiv = document.createElement('div');
        errorDiv.className = 'balance-error';
        errorDiv.textContent = 'Warning: Debit and Credit amounts do not match!';
        document.querySelector('.voucher-entry').appendChild(errorDiv);
    }
}

function resetForm() {
    if (confirm('Are you sure you want to reset the form?')) {
        document.getElementById('receiptForm').reset();
        document.getElementById('voucherRows').innerHTML = document.getElementById('voucherRows').innerHTML.split('</tr>')[0] + '</tr>';
        calculateTotal();
    }
}

document.getElementById('receiptForm').addEventListener('submit', function(e) {
    const totalDebit = parseFloat(document.getElementById('totalDebit').textContent);
    const totalCredit = parseFloat(document.getElementById('totalCredit').textContent);
    
    if (Math.abs(totalDebit - totalCredit) > 0.01) {
        e.preventDefault();
        alert('Error: Debit and Credit amounts must be equal!');
        return false;
    }
    
    if (totalDebit === 0) {
        e.preventDefault();
        alert('Error: Please enter voucher amounts!');
        return false;
    }
});

calculateTotal();
</script>

<?php include_once("./section/foot.php"); ?>