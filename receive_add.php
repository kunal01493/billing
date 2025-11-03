<?php
include_once("./includes/dbconfig.php");
include_once("./section/hading.php");

$next_voucher_no = '';
$voucher_query = "SELECT voucher_no FROM receipt_vouchers WHERE voucher_no LIKE 'RCP%' ORDER BY id DESC LIMIT 1";
$voucher_result = mysqli_query($con, $voucher_query);
if ($voucher_result && mysqli_num_rows($voucher_result) > 0) {
    $last_voucher = mysqli_fetch_assoc($voucher_result);
    $last_no = intval(substr($last_voucher['voucher_no'], 3));
    $next_voucher_no = 'RCP' . str_pad($last_no + 1, 4, '0', STR_PAD_LEFT);
} else {
    $next_voucher_no = 'RCP0001';
}

$ledgers_query = "SELECT l.id, l.ledger_name, l.opening_balance, l.balance_type 
                  FROM ledgers l 
                  JOIN groups g ON l.group_id = g.id 
                  WHERE l.status = 'Active' 
                  AND (g.group_name IN ('Sundry Debtors', 'Debtors') 
                       OR g.group_name LIKE '%Debtor%' 
                       OR g.group_name LIKE '%Customer%'
                       OR g.group_name LIKE '%Receivable%') 
                  ORDER BY l.ledger_name";
$ledgers_result = mysqli_query($con, $ledgers_query);
$ledgers = [];
if ($ledgers_result) {
    while ($row = mysqli_fetch_assoc($ledgers_result)) {
        $ledgers[] = $row;
    }
}

$bank_ledgers_query = "SELECT l.id, l.ledger_name, l.bank_account_holder, l.bank_account_no, l.bank_name, l.bank_branch 
                       FROM ledgers l 
                       JOIN groups g ON l.group_id = g.id 
                       WHERE g.group_name LIKE '%Bank%' AND l.status = 'Active' 
                       ORDER BY l.ledger_name";
$bank_ledgers_result = mysqli_query($con, $bank_ledgers_query);
$bank_ledgers = [];
if ($bank_ledgers_result) {
    while ($row = mysqli_fetch_assoc($bank_ledgers_result)) {
        $bank_ledgers[] = $row;
    }
}
?>

<div class="header-container">
    <div class="header">
        <div class="breadcrumb">Vouchers → Receipt → Add Receipt</div>
        <div class="title">Add Receipt Voucher</div>
    </div>
    <button class="close-btn" onclick="window.location.href='view_received.php'" title="Close">×</button>
</div>

<div class="container">
    <div class="form-container">
        <form id="receiptForm" action="action/process_receive.php" method="POST">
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
                <div class="form-group full-width">
                    <label for="ledger_id">💰 Receive From (Party):</label>
                    <select id="ledger_id" name="ledger_id" required onchange="showLedgerBalance()">
                        <option value="">Select Receivable Ledger</option>
                        <?php foreach($ledgers as $ledger): ?>
                        <option value="<?php echo $ledger['id']; ?>" data-balance="<?php echo $ledger['opening_balance']; ?>" data-type="<?php echo $ledger['balance_type']; ?>">
                            <?php echo htmlspecialchars($ledger['ledger_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <div id="ledger_balance" class="balance-info" style="display: none;">
                        <span id="balance_text"></span>
                    </div>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="amount">💵 Amount:</label>
                    <input type="number" id="amount" name="amount" step="0.01" min="0" required onchange="updateAmountInWords()">
                </div>
                <div class="form-group">
                    <label for="bank_ledger_id">🏦 Receive In (Bank/Cash):</label>
                    <select id="bank_ledger_id" name="bank_ledger_id" onchange="showBankDetails()">
                        <option value="">Cash</option>
                        <?php foreach($bank_ledgers as $bank): ?>
                        <option value="<?php echo $bank['id']; ?>" 
                                data-account="<?php echo htmlspecialchars($bank['bank_account_no']); ?>"
                                data-bank="<?php echo htmlspecialchars($bank['bank_name']); ?>"
                                data-branch="<?php echo htmlspecialchars($bank['bank_branch']); ?>"
                                data-holder="<?php echo htmlspecialchars($bank['bank_account_holder']); ?>">
                            <?php echo htmlspecialchars($bank['ledger_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div id="bank_details" class="bank-details" style="display: none;">
                <div class="form-row">
                    <div class="form-group">
                        <label for="cheque_no">📝 Cheque/Ref No:</label>
                        <input type="text" id="cheque_no" name="cheque_no" placeholder="Cheque/Reference Number">
                    </div>
                    <div class="form-group">
                        <label for="instrument_date">📅 Instrument Date:</label>
                        <input type="date" id="instrument_date" name="instrument_date">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="drawer_bank">🏦 Drawer Bank:</label>
                        <input type="text" id="drawer_bank" name="drawer_bank" placeholder="Drawer Bank Name">
                    </div>
                    <div class="form-group">
                        <label>
                            <input type="checkbox" id="is_post_dated" name="is_post_dated" value="Yes" onchange="togglePostDate()">
                            📅 Post Dated
                        </label>
                        <input type="date" id="post_date" name="post_date" style="display: none; margin-top: 5px;">
                    </div>
                </div>
                <div class="bank-info" id="selected_bank_info">
                    <p><strong>Bank Details:</strong></p>
                    <div id="bank_info_content"></div>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group full-width">
                    <label for="narration">📝 Narration:</label>
                    <textarea id="narration" name="narration" rows="3" placeholder="Description or narration for this receipt"></textarea>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary" id="saveBtn">
                    💾 Save Receipt
                </button>
                <button type="button" class="btn btn-secondary" id="savePrintBtn" onclick="saveAndPrint()">
                    💾🖨️ Save & Print
                </button>
                <button type="button" class="btn" onclick="resetForm()">
                    🔄 Reset
                </button>
                <button type="button" class="btn" onclick="window.location.href='view_received.php'">
                    ❌ Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
let isSubmitting = false;

function showLedgerBalance() {
    const select = document.getElementById('ledger_id');
    const balanceDiv = document.getElementById('ledger_balance');
    const balanceText = document.getElementById('balance_text');
    
    if (select.value) {
        const option = select.options[select.selectedIndex];
        const balance = parseFloat(option.dataset.balance) || 0;
        const type = option.dataset.type || 'Dr';
        
        balanceDiv.style.display = 'block';
        balanceText.innerHTML = `Current Balance: ₹ ${balance.toLocaleString('en-IN', {minimumFractionDigits: 2})} ${type}`;
        balanceText.className = type === 'Dr' ? 'balance-dr' : 'balance-cr';
    } else {
        balanceDiv.style.display = 'none';
    }
}

function showBankDetails() {
    const select = document.getElementById('bank_ledger_id');
    const bankDetails = document.getElementById('bank_details');
    const bankInfoContent = document.getElementById('bank_info_content');
    
    if (select.value) {
        const option = select.options[select.selectedIndex];
        const account = option.dataset.account || '';
        const bank = option.dataset.bank || '';
        const branch = option.dataset.branch || '';
        const holder = option.dataset.holder || '';
        
        bankDetails.style.display = 'block';
        bankInfoContent.innerHTML = `
            <div><strong>Account Holder:</strong> ${holder}</div>
            <div><strong>Account No:</strong> ${account}</div>
            <div><strong>Bank:</strong> ${bank}</div>
            <div><strong>Branch:</strong> ${branch}</div>
        `;
    } else {
        bankDetails.style.display = 'none';
    }
}

function togglePostDate() {
    const checkbox = document.getElementById('is_post_dated');
    const postDate = document.getElementById('post_date');
    postDate.style.display = checkbox.checked ? 'block' : 'none';
    if (checkbox.checked) {
        postDate.required = true;
    } else {
        postDate.required = false;
        postDate.value = '';
    }
}

function updateAmountInWords() {
    const amount = parseFloat(document.getElementById('amount').value) || 0;
    const words = numberToWords(amount);
    const amountWordsEl = document.getElementById('amount_words');
    if (amountWordsEl) {
        amountWordsEl.textContent = words;
    }
}

function numberToWords(amount) {
    if (amount === 0) return 'Zero Rupees Only';
    
    const ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
    const tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
    
    function convertGroup(num) {
        let result = '';
        const hundred = Math.floor(num / 100);
        const remainder = num % 100;
        
        if (hundred > 0) {
            result += ones[hundred] + ' Hundred ';
        }
        
        if (remainder >= 20) {
            result += tens[Math.floor(remainder / 10)];
            if (remainder % 10 > 0) {
                result += ' ' + ones[remainder % 10];
            }
        } else if (remainder > 0) {
            result += ones[remainder];
        }
        
        return result.trim();
    }
    
    let rupees = Math.floor(amount);
    const paise = Math.round((amount - rupees) * 100);
    
    let result = '';
    
    if (rupees >= 10000000) {
        const crores = Math.floor(rupees / 10000000);
        result += convertGroup(crores) + ' Crore ';
        rupees %= 10000000;
    }
    
    if (rupees >= 100000) {
        const lakhs = Math.floor(rupees / 100000);
        result += convertGroup(lakhs) + ' Lakh ';
        rupees %= 100000;
    }
    
    if (rupees >= 1000) {
        const thousands = Math.floor(rupees / 1000);
        result += convertGroup(thousands) + ' Thousand ';
        rupees %= 1000;
    }
    
    if (rupees > 0) {
        result += convertGroup(rupees) + ' ';
    }
    
    result += 'Rupees';
    
    if (paise > 0) {
        result += ' and ' + convertGroup(paise) + ' Paise';
    }
    
    result += ' Only';
    return result.trim();
}

function resetForm() {
    if (confirm('Are you sure you want to reset the form? All data will be lost.')) {
        document.getElementById('receiptForm').reset();
        document.getElementById('voucher_no').value = '<?php echo $next_voucher_no; ?>';
        document.getElementById('voucher_date').value = '<?php echo date('Y-m-d'); ?>';
        document.getElementById('ledger_balance').style.display = 'none';
        document.getElementById('bank_details').style.display = 'none';
        document.getElementById('post_date').style.display = 'none';
        isSubmitting = false;
        document.getElementById('saveBtn').disabled = false;
        document.getElementById('savePrintBtn').disabled = false;
        document.getElementById('saveBtn').innerHTML = '💾 Save Receipt';
        document.getElementById('savePrintBtn').innerHTML = '💾🖨️ Save & Print';
    }
}

function saveAndPrint() {
    if (isSubmitting) return;
    
    const form = document.getElementById('receiptForm');
    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }
    
    
    isSubmitting = true;
    document.getElementById('saveBtn').disabled = true;
    document.getElementById('savePrintBtn').disabled = true;
    document.getElementById('savePrintBtn').innerHTML = '⏳ Saving & Printing...';
    
    
    const formData = new FormData(form);
    formData.append('save_and_print', '1');
    
    
    fetch('action/process_receive.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Receipt saved successfully!');
            
            window.open(`print/print_receipt.php?id=${data.id}`, '_blank');
            
            setTimeout(() => {
                window.location.href = 'view_received.php';
            }, 1000);
        } else {
            alert('Error: ' + data.message);
            isSubmitting = false;
            document.getElementById('saveBtn').disabled = false;
            document.getElementById('savePrintBtn').disabled = false;
            document.getElementById('savePrintBtn').innerHTML = '💾🖨️ Save & Print';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred while saving the receipt.');
        isSubmitting = false;
        document.getElementById('saveBtn').disabled = false;
        document.getElementById('savePrintBtn').disabled = false;
        document.getElementById('savePrintBtn').innerHTML = '💾🖨️ Save & Print';
    });
}

function deleteReceipt(id) {
    if (confirm('Are you sure you want to delete this receipt voucher?')) {
        window.location.href = 'action/process_receive.php?action=delete&id=' + id;
    }
}


document.getElementById('receiptForm').addEventListener('submit', function(e) {
    if (isSubmitting) {
        e.preventDefault();
        return;
    }
    
    isSubmitting = true;
    document.getElementById('saveBtn').disabled = true;
    document.getElementById('savePrintBtn').disabled = true;
    document.getElementById('saveBtn').innerHTML = '⏳ Saving...';
});


document.addEventListener('DOMContentLoaded', function() {
    
    document.getElementById('ledger_id').focus();
    
    
    document.getElementById('amount').addEventListener('input', updateAmountInWords);
});
</script>