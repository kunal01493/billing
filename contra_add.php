<?php
include_once("./includes/dbconfig.php");
include_once("./section/hading.php");

$next_voucher_no = '';
$voucher_query = "SELECT voucher_no FROM contra_vouchers WHERE voucher_no LIKE 'CTR%' ORDER BY id DESC LIMIT 1";
$voucher_result = mysqli_query($con, $voucher_query);
if ($voucher_result && mysqli_num_rows($voucher_result) > 0) {
    $last_voucher = mysqli_fetch_assoc($voucher_result);
    $last_no = intval(substr($last_voucher['voucher_no'], 3));
    $next_voucher_no = 'CTR' . str_pad($last_no + 1, 4, '0', STR_PAD_LEFT);
} else {
    $next_voucher_no = 'CTR0001';
}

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
        <div class="breadcrumb">Vouchers → Contra → Add Contra</div>
        <div class="title">Add Contra Voucher</div>
    </div>
    <button class="close-btn" onclick="window.location.href='view_contra.php'" title="Close">×</button>
</div>

<div class="container">
    <div class="form-container">
        <form id="contraForm" action="action/process_contra.php" method="POST">
            <input type="hidden" name="action" value="add">
            
            <div class="form-row">
                <div class="form-group">
                    <label for="voucher_no">📄 Voucher No:</label>
                    <input type="text" id="voucher_no" name="voucher_no" value="<?php echo $next_voucher_no; ?>" readonly>
                </div>
                <div class="form-group">
                    <label for="voucher_date">📅 Date:</label>
                    <input type="date" id="voucher_date" name="voucher_date" value="<?php echo date('Y-m-d'); ?>" required>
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
                                data-bank="<?php echo htmlspecialchars($ledger['bank_name'] ?? ''); ?>">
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
                                data-bank="<?php echo htmlspecialchars($ledger['bank_name'] ?? ''); ?>">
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
                    <input type="number" id="amount" name="amount" step="0.01" min="0" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group full-width">
                    <label for="narration">📝 Narration:</label>
                    <textarea id="narration" name="narration" rows="3" placeholder="Description for this contra voucher"></textarea>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary" id="saveBtn">
                    💾 Save Contra
                </button>
                <button type="button" class="btn btn-secondary" id="savePrintBtn" onclick="saveAndPrint()">
                    💾🖨️ Save & Print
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
    if (confirm('Are you sure you want to reset the form? All data will be lost.')) {
        document.getElementById('contraForm').reset();
        document.getElementById('voucher_no').value = '<?php echo $next_voucher_no; ?>';
        document.getElementById('voucher_date').value = '<?php echo date('Y-m-d'); ?>';
        document.getElementById('from_ledger_balance').style.display = 'none';
        document.getElementById('to_ledger_balance').style.display = 'none';
        isSubmitting = false;
        document.getElementById('saveBtn').disabled = false;
        document.getElementById('savePrintBtn').disabled = false;
        document.getElementById('saveBtn').innerHTML = '💾 Save Contra';
        document.getElementById('savePrintBtn').innerHTML = '💾🖨️ Save & Print';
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
    document.getElementById('savePrintBtn').innerHTML = '⏳ Saving & Printing...';
    
    const formData = new FormData(form);
    formData.append('save_and_print', '1');
    
    fetch('action/process_contra.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.text();
    })
    .then(data => {
        console.log('Server response:', data); 
        
        try {
            
            const jsonData = JSON.parse(data);
            
            if (jsonData.success) {
                alert('Contra saved successfully!');
                window.open(`print/print_contra.php?id=${jsonData.id}`, '_blank');
                setTimeout(() => {
                    window.location.href = 'view_contra.php';
                }, 1000);
            } else {
                alert('Error: ' + (jsonData.message || 'Unknown error'));
            }
        } catch (jsonError) {
            
            console.log('JSON parse failed, checking text response');
            
            if (data.includes('success') || data.includes('saved') || data.includes('Success')) {
                alert('Contra saved successfully!');
                
                
                let contraId = null;
                
                
                let idMatch = data.match(/['"]?id['"]?\s*[:=]\s*['"]?(\d+)['"]?/i);
                if (idMatch) contraId = idMatch[1];
                
                
                if (!contraId) {
                    idMatch = data.match(/\bid\s*=\s*(\d+)/i);
                    if (idMatch) contraId = idMatch[1];
                }
                
                
                if (!contraId) {
                    idMatch = data.match(/contra[_-]?id['":\s]*(\d+)/i);
                    if (idMatch) contraId = idMatch[1];
                }
                
                
                if (!contraId) {
                    idMatch = data.match(/voucher[_-]?id['":\s]*(\d+)/i);
                    if (idMatch) contraId = idMatch[1];
                }
                
                
                if (!contraId) {
                    idMatch = data.match(/(?:inserted|saved).*?(\d+)/i);
                    if (idMatch) contraId = idMatch[1];
                }
                
                if (contraId) {
                    window.open(`print/print_contra.php?id=${contraId}`, '_blank');
                } else {
                    
                    console.log('Could not extract ID from response:', data);
                    alert('Contra saved but could not auto-print. Please print from the contra list.');
                }
                
                setTimeout(() => {
                    window.location.href = 'view_contra.php';
                }, 1000);
            } else {
                alert('Error: Please check the form data and try again.');
            }
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred while saving the contra voucher: ' + error.message);
    })
    .finally(() => {
        isSubmitting = false;
        document.getElementById('saveBtn').disabled = false;
        document.getElementById('savePrintBtn').disabled = false;
        document.getElementById('savePrintBtn').innerHTML = '💾🖨️ Save & Print';
    });
}
</script>