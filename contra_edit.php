<?php
include_once("./includes/dbconfig.php");
include_once("./section/hading.php");

$contra_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($contra_id <= 0) {
    header("Location: view_contra.php");
    exit();
}

$contra_query = "SELECT * FROM contra_vouchers WHERE id = ?";
$contra_stmt = mysqli_prepare($con, $contra_query);
mysqli_stmt_bind_param($contra_stmt, "i", $contra_id);
mysqli_stmt_execute($contra_stmt);
$contra_result = mysqli_stmt_get_result($contra_stmt);

if (!$contra_result || mysqli_num_rows($contra_result) == 0) {
    header("Location: view_contra.php");
    exit();
}

$contra = mysqli_fetch_assoc($contra_result);

$bank_cash_query = "SELECT l.id, l.ledger_name, l.opening_balance, l.balance_type,
                           l.bank_account_holder, l.bank_account_no, l.bank_name, l.bank_branch 
                    FROM ledgers l 
                    JOIN groups g ON l.group_id = g.id 
                    WHERE l.status = 'Active' 
                    AND (g.group_name LIKE '%Bank%' 
                         OR g.group_name LIKE '%Cash%'
                         OR g.group_name = 'Cash in Hand'
                         OR g.group_name = 'Bank Accounts') 
                    ORDER BY l.ledger_name";
$bank_cash_result = mysqli_query($con, $bank_cash_query);
$bank_cash_ledgers = [];
if ($bank_cash_result) {
    while ($row = mysqli_fetch_assoc($bank_cash_result)) {
        $bank_cash_ledgers[] = $row;
    }
}
?>

<div class="header-container">
    <div class="header">
        <div class="breadcrumb">Vouchers → Contra → Edit Contra</div>
        <div class="title">Edit Contra Voucher</div>
    </div>
    <button class="close-btn" onclick="window.location.href='view_contra.php'" title="Close">×</button>
</div>

<div class="container">
    <div class="form-container">
        <form id="contraForm" action="action/process_contra.php" method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" value="<?php echo $contra['id']; ?>">
            
            <div class="form-row">
                <div class="form-group">
                    <label for="voucher_no">📄 Voucher No:</label>
                    <input type="text" id="voucher_no" name="voucher_no" value="<?php echo htmlspecialchars($contra['voucher_no']); ?>" readonly>
                </div>
                <div class="form-group">
                    <label for="voucher_date">📅 Date:</label>
                    <input type="date" id="voucher_date" name="voucher_date" value="<?php echo $contra['voucher_date']; ?>" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="from_ledger_id">🏦 Transfer From:</label>
                    <select id="from_ledger_id" name="from_ledger_id" required onchange="showFromLedgerBalance()">
                        <option value="">Select Source Account</option>
                        <?php foreach($bank_cash_ledgers as $ledger): ?>
                        <option value="<?php echo $ledger['id']; ?>" 
                                data-balance="<?php echo $ledger['opening_balance']; ?>" 
                                data-type="<?php echo $ledger['balance_type']; ?>"
                                data-account="<?php echo htmlspecialchars($ledger['bank_account_no'] ?? ''); ?>"
                                data-bank="<?php echo htmlspecialchars($ledger['bank_name'] ?? ''); ?>"
                                <?php echo ($ledger['id'] == $contra['from_ledger_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($ledger['ledger_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <div id="from_ledger_balance" class="balance-info" style="display: none;">
                        <span id="from_balance_text"></span>
                    </div>
                </div>
                <div class="form-group">
                    <label for="to_ledger_id">🏦 Transfer To:</label>
                    <select id="to_ledger_id" name="to_ledger_id" required onchange="showToLedgerBalance()">
                        <option value="">Select Destination Account</option>
                        <?php foreach($bank_cash_ledgers as $ledger): ?>
                        <option value="<?php echo $ledger['id']; ?>" 
                                data-balance="<?php echo $ledger['opening_balance']; ?>" 
                                data-type="<?php echo $ledger['balance_type']; ?>"
                                data-account="<?php echo htmlspecialchars($ledger['bank_account_no'] ?? ''); ?>"
                                data-bank="<?php echo htmlspecialchars($ledger['bank_name'] ?? ''); ?>"
                                <?php echo ($ledger['id'] == $contra['to_ledger_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($ledger['ledger_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <div id="to_ledger_balance" class="balance-info" style="display: none;">
                        <span id="to_balance_text"></span>
                    </div>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="amount">💵 Amount:</label>
                    <input type="number" id="amount" name="amount" step="0.01" min="0" value="<?php echo $contra['amount']; ?>" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group full-width">
                    <label for="narration">📝 Narration:</label>
                    <textarea id="narration" name="narration" rows="3" placeholder="Description for this contra voucher"><?php echo htmlspecialchars($contra['narration'] ?? ''); ?></textarea>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary" id="saveBtn">
                    💾 Update Contra
                </button>
                <button type="button" class="btn btn-secondary" id="savePrintBtn" onclick="saveAndPrint()">
                    💾🖨️ Update & Print
                </button>
                <button type="button" class="btn" onclick="resetForm()">
                    🔄 Reset
                </button>
                <button type="button" class="btn" onclick="window.location.href='view_contra.php'">
                    ❌ Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
let isSubmitting = false;
let originalData = <?php echo json_encode($contra); ?>;

function showFromLedgerBalance() {
    const select = document.getElementById('from_ledger_id');
    const balanceDiv = document.getElementById('from_ledger_balance');
    const balanceText = document.getElementById('from_balance_text');
    
    if (select.value) {
        const option = select.options[select.selectedIndex];
        const balance = parseFloat(option.dataset.balance) || 0;
        const type = option.dataset.type || 'Dr';
        
        balanceDiv.style.display = 'block';
        balanceText.innerHTML = `Balance: ₹ ${balance.toLocaleString('en-IN', {minimumFractionDigits: 2})} ${type}`;
        balanceText.className = type === 'Dr' ? 'balance-dr' : 'balance-cr';
        
        validateLedgerSelection();
    } else {
        balanceDiv.style.display = 'none';
    }
}

function showToLedgerBalance() {
    const select = document.getElementById('to_ledger_id');
    const balanceDiv = document.getElementById('to_ledger_balance');
    const balanceText = document.getElementById('to_balance_text');
    
    if (select.value) {
        const option = select.options[select.selectedIndex];
        const balance = parseFloat(option.dataset.balance) || 0;
        const type = option.dataset.type || 'Dr';
        
        balanceDiv.style.display = 'block';
        balanceText.innerHTML = `Balance: ₹ ${balance.toLocaleString('en-IN', {minimumFractionDigits: 2})} ${type}`;
        balanceText.className = type === 'Dr' ? 'balance-dr' : 'balance-cr';
        
        validateLedgerSelection();
    } else {
        balanceDiv.style.display = 'none';
    }
}

function validateLedgerSelection() {
    const fromLedger = document.getElementById('from_ledger_id').value;
    const toLedger = document.getElementById('to_ledger_id').value;
    
    if (fromLedger && toLedger && fromLedger === toLedger) {
        alert('Source and destination accounts cannot be the same!');
        document.getElementById('to_ledger_id').value = '';
        document.getElementById('to_ledger_balance').style.display = 'none';
    }
}

function resetForm() {
    if (confirm('Are you sure you want to reset the form to original values?')) {
        document.getElementById('voucher_date').value = originalData.voucher_date;
        document.getElementById('from_ledger_id').value = originalData.from_ledger_id;
        document.getElementById('to_ledger_id').value = originalData.to_ledger_id;
        document.getElementById('amount').value = originalData.amount;
        document.getElementById('narration').value = originalData.narration || '';
        
        showFromLedgerBalance();
        showToLedgerBalance();
        
        isSubmitting = false;
        document.getElementById('saveBtn').disabled = false;
        document.getElementById('savePrintBtn').disabled = false;
        document.getElementById('saveBtn').innerHTML = '💾 Update Contra';
        document.getElementById('savePrintBtn').innerHTML = '💾🖨️ Update & Print';
    }
}

function saveAndPrint() {
    if (isSubmitting) return;
    
    const form = document.getElementById('contraForm');
    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }
    
    const fromLedger = document.getElementById('from_ledger_id').value;
    const toLedger = document.getElementById('to_ledger_id').value;
    const amount = parseFloat(document.getElementById('amount').value) || 0;
    
    if (fromLedger === toLedger) {
        alert('Source and destination accounts cannot be the same!');
        return;
    }
    
    if (amount <= 0) {
        alert('Please enter a valid amount');
        return;
    }
    
    isSubmitting = true;
    document.getElementById('saveBtn').disabled = true;
    document.getElementById('savePrintBtn').disabled = true;
    document.getElementById('savePrintBtn').innerHTML = '⏳ Updating & Printing...';
    
    const formData = new FormData(form);
    formData.append('save_and_print', '1');
    
    fetch('action/process_contra.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        const contentType = response.headers.get('content-type');
        if (contentType && contentType.includes('application/json')) {
            return response.json();
        } else {
            return response.text().then(text => {
                if (text.includes('updated successfully')) {
                    return {
                        success: true,
                        id: document.querySelector('input[name="id"]').value,
                        message: 'Contra voucher updated successfully!'
                    };
                } else if (text.includes('Error:')) {
                    const errorMatch = text.match(/alert\('Error: ([^']+)'\)/);
                    const errorMsg = errorMatch ? errorMatch[1].replace(/\\'/g, "'") : 'An error occurred';
                    return {
                        success: false,
                        message: errorMsg
                    };
                } else {
                    throw new Error('Unexpected response format');
                }
            });
        }
    })
    .then(data => {
        if (data.success) {
            alert('Contra voucher updated successfully!');
            const contraId = data.id || document.querySelector('input[name="id"]').value;
            window.open(`print/print_contra.php?id=${contraId}`, '_blank');
            setTimeout(() => {
                window.location.href = 'view_contra.php';
            }, 1000);
        } else {
            alert('Error: ' + data.message);
            isSubmitting = false;
            document.getElementById('saveBtn').disabled = false;
            document.getElementById('savePrintBtn').disabled = false;
            document.getElementById('savePrintBtn').innerHTML = '💾🖨️ Update & Print';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred while updating the contra voucher. Please try again.');
        isSubmitting = false;
        document.getElementById('saveBtn').disabled = false;
        document.getElementById('savePrintBtn').disabled = false;
        document.getElementById('savePrintBtn').innerHTML = '💾🖨️ Update & Print';
    });
}

document.getElementById('contraForm').addEventListener('submit', function(e) {
    if (isSubmitting) {
        e.preventDefault();
        return;
    }
    
    const fromLedger = document.getElementById('from_ledger_id').value;
    const toLedger = document.getElementById('to_ledger_id').value;
    
    if (fromLedger === toLedger) {
        e.preventDefault();
        alert('Source and destination accounts cannot be the same!');
        return;
    }
    
    isSubmitting = true;
    document.getElementById('saveBtn').disabled = true;
    document.getElementById('savePrintBtn').disabled = true;
    document.getElementById('saveBtn').innerHTML = '⏳ Updating...';
});

document.addEventListener('DOMContentLoaded', function() {
    showFromLedgerBalance();
    showToLedgerBalance();
    document.getElementById('from_ledger_id').focus();
});
</script>