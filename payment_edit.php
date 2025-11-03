<?php
include_once("./includes/dbconfig.php");
include_once("./section/hading.php");

$payment_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($payment_id <= 0) {
    header("Location: view_payments.php");
    exit();
}

$payment_query = "SELECT * FROM payment_vouchers WHERE id = ?";
$payment_stmt = mysqli_prepare($con, $payment_query);
mysqli_stmt_bind_param($payment_stmt, "i", $payment_id);
mysqli_stmt_execute($payment_stmt);
$payment_result = mysqli_stmt_get_result($payment_stmt);

if (!$payment_result || mysqli_num_rows($payment_result) == 0) {
    header("Location: view_payments.php");
    exit();
}

$payment = mysqli_fetch_assoc($payment_result);

$ledgers_query = "SELECT l.id, l.ledger_name, l.opening_balance, l.balance_type 
                  FROM ledgers l 
                  JOIN groups g ON l.group_id = g.id 
                  WHERE l.status = 'Active' 
                  AND (g.group_name IN ('Sundry Creditors', 'Creditors') 
                       OR g.group_name LIKE '%Creditor%' 
                       OR g.group_name LIKE '%Supplier%'
                       OR g.group_name LIKE '%Payable%'
                       OR g.group_type = 'Expense') 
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
        <div class="breadcrumb">Vouchers → Payment → Edit Payment</div>
        <div class="title">Edit Payment Voucher</div>
    </div>
    <button class="close-btn" onclick="window.location.href='view_payments.php'" title="Close">×</button>
</div>

<div class="container">
    <div class="form-container">
        <form id="paymentForm" action="action/process_payment.php" method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" value="<?php echo $payment['id']; ?>">
            
            <div class="form-row">
                <div class="form-group">
                    <label for="voucher_no">📄 Voucher No:</label>
                    <input type="text" id="voucher_no" name="voucher_no" value="<?php echo htmlspecialchars($payment['voucher_no']); ?>" readonly>
                </div>
                <div class="form-group">
                    <label for="voucher_date">📅 Date:</label>
                    <input type="date" id="voucher_date" name="voucher_date" value="<?php echo $payment['voucher_date']; ?>" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group full-width">
                    <label for="ledger_id">💰 Pay To (Party):</label>
                    <select id="ledger_id" name="ledger_id" required onchange="showLedgerBalance()">
                        <option value="">Select Payable Ledger</option>
                        <?php foreach($ledgers as $ledger): ?>
                        <option value="<?php echo $ledger['id']; ?>" 
                                data-balance="<?php echo $ledger['opening_balance']; ?>" 
                                data-type="<?php echo $ledger['balance_type']; ?>"
                                <?php echo ($ledger['id'] == $payment['ledger_id']) ? 'selected' : ''; ?>>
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
                    <input type="number" id="amount" name="amount" step="0.01" min="0" value="<?php echo $payment['amount']; ?>" required onchange="updateAmountInWords()">
                </div>
                <div class="form-group">
                    <label for="bank_ledger_id">🏦 Pay From (Bank/Cash):</label>
                    <select id="bank_ledger_id" name="bank_ledger_id" onchange="showBankDetails()">
                        <option value="" <?php echo empty($payment['bank_ledger_id']) ? 'selected' : ''; ?>>Cash</option>
                        <?php foreach($bank_ledgers as $bank): ?>
                        <option value="<?php echo $bank['id']; ?>" 
                                data-account="<?php echo htmlspecialchars($bank['bank_account_no']); ?>"
                                data-bank="<?php echo htmlspecialchars($bank['bank_name']); ?>"
                                data-branch="<?php echo htmlspecialchars($bank['bank_branch']); ?>"
                                data-holder="<?php echo htmlspecialchars($bank['bank_account_holder']); ?>"
                                <?php echo ($bank['id'] == $payment['bank_ledger_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($bank['ledger_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div id="bank_details" class="bank-details" style="display: <?php echo !empty($payment['bank_ledger_id']) ? 'block' : 'none'; ?>;">
                <div class="form-row">
                    <div class="form-group">
                        <label for="cheque_no">📝 Cheque/Ref No:</label>
                        <input type="text" id="cheque_no" name="cheque_no" value="<?php echo htmlspecialchars($payment['cheque_no'] ?? ''); ?>" placeholder="Cheque/Reference Number">
                    </div>
                    <div class="form-group">
                        <label for="cheque_date">📅 Cheque Date:</label>
                        <input type="date" id="cheque_date" name="cheque_date" value="<?php echo $payment['cheque_date'] ?? ''; ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="reference_no">🔗 Reference No:</label>
                        <input type="text" id="reference_no" name="reference_no" value="<?php echo htmlspecialchars($payment['reference_no'] ?? ''); ?>" placeholder="Reference Number">
                    </div>
                    <div class="form-group">
                        <label for="payment_mode">💳 Payment Mode:</label>
                        <select id="payment_mode" name="payment_mode">
                            <option value="cash" <?php echo ($payment['payment_mode'] == 'cash') ? 'selected' : ''; ?>>Cash</option>
                            <option value="bank" <?php echo ($payment['payment_mode'] == 'bank') ? 'selected' : ''; ?>>Bank Transfer</option>
                            <option value="cheque" <?php echo ($payment['payment_mode'] == 'cheque') ? 'selected' : ''; ?>>Cheque</option>
                        </select>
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
                    <textarea id="narration" name="narration" rows="3" placeholder="Description or narration for this payment"><?php echo htmlspecialchars($payment['narration'] ?? ''); ?></textarea>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary" id="saveBtn">
                    💾 Update Payment
                </button>
                <button type="button" class="btn btn-secondary" id="savePrintBtn" onclick="saveAndPrint()">
                    💾🖨️ Update & Print
                </button>
                <button type="button" class="btn" onclick="resetForm()">
                    🔄 Reset
                </button>
                <button type="button" class="btn" onclick="window.location.href='view_payments.php'">
                    ❌ Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
let isSubmitting = false;
let originalData = <?php echo json_encode($payment); ?>;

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
        result += convertGroup
        (crores) + ' Crore ';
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
    
    result = result.trim() + ' Rupees';
    
    if (paise > 0) {
        result += ' and ' + convertGroup(paise) + ' Paise';
    }
    
    return result + ' Only';
}

function saveAndPrint() {
    const form = document.getElementById('paymentForm');
    const formData = new FormData(form);
    formData.append('save_and_print', '1');
    
    if (isSubmitting) return;
    isSubmitting = true;
    
    
    document.getElementById('saveBtn').disabled = true;
    document.getElementById('savePrintBtn').disabled = true;
    document.getElementById('savePrintBtn').innerHTML = '⏳ Updating & Printing...';
    
    fetch('action/process_payment.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            alert('Payment updated successfully!');
            
            window.open('print/print_payment.php?id=' + data.id, '_blank');
            setTimeout(() => {
                window.location.href = 'view_payment.php';
            }, 1000);
        } else {
            alert('Error: ' + (data.message || 'Something went wrong'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred while updating the payment');
    })
    .finally(() => {
        isSubmitting = false;
        document.getElementById('saveBtn').disabled = false;
        document.getElementById('savePrintBtn').disabled = false;
        document.getElementById('savePrintBtn').innerHTML = '💾🖨️ Update & Print';
    });
}


document.getElementById('paymentForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    if (isSubmitting) return;
    
    const ledgerId = document.getElementById('ledger_id').value;
    const amount = parseFloat(document.getElementById('amount').value);
    
    if (!ledgerId) {
        alert('Please select a payable ledger');
        return;
    }
    
    if (!amount || amount <= 0) {
        alert('Please enter a valid amount');
        return;
    }
    
    isSubmitting = true;
    document.getElementById('saveBtn').disabled = true;
    document.getElementById('saveBtn').innerHTML = '⏳ Updating...';
    
    const formData = new FormData(this);
    
    fetch('action/process_payment.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        
        const contentType = response.headers.get("content-type");
        if (contentType && contentType.indexOf("application/json") !== -1) {
            return response.json();
        } else {
            
            return { success: true, redirect: true };
        }
    })
    .then(data => {
        if (data.success) {
            if (data.redirect) {
                
                alert('Payment updated successfully!');
                window.location.href = 'view_payment.php';
            } else {
                alert('Payment updated successfully!');
                window.location.href = 'view_payment.php';
            }
        } else {
            alert('Error: ' + (data.message || 'Something went wrong'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred while updating the payment');
    })
    .finally(() => {
        isSubmitting = false;
        document.getElementById('saveBtn').disabled = false;
        document.getElementById('saveBtn').innerHTML = '💾 Update Payment';
    });
});

function resetForm() {
    if (confirm('Are you sure you want to reset the form? All changes will be lost.')) {
        
        document.getElementById('voucher_date').value = originalData.voucher_date;
        document.getElementById('ledger_id').value = originalData.ledger_id;
        document.getElementById('amount').value = originalData.amount;
        document.getElementById('bank_ledger_id').value = originalData.bank_ledger_id || '';
        document.getElementById('cheque_no').value = originalData.cheque_no || '';
        document.getElementById('cheque_date').value = originalData.cheque_date || '';
        document.getElementById('reference_no').value = originalData.reference_no || '';
        document.getElementById('payment_mode').value = originalData.payment_mode || 'cash';
        document.getElementById('narration').value = originalData.narration || '';
        
        
        showLedgerBalance();
        showBankDetails();
        updateAmountInWords();
    }
}


document.getElementById('paymentForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    if (isSubmitting) return;
    
    const ledgerId = document.getElementById('ledger_id').value;
    const amount = parseFloat(document.getElementById('amount').value);
    
    if (!ledgerId) {
        alert('Please select a payable ledger');
        return;
    }
    
    if (!amount || amount <= 0) {
        alert('Please enter a valid amount');
        return;
    }
    
    isSubmitting = true;
    document.getElementById('saveBtn').disabled = true;
    document.getElementById('saveBtn').innerHTML = '⏳ Updating...';
    
    const formData = new FormData(this);
    
    fetch('action/process_payment.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Payment updated successfully!');
            window.location.href = 'view_payments.php';
        } else {
            alert('Error: ' + (data.message || 'Something went wrong'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred while updating the payment');
    })
    .finally(() => {
        isSubmitting = false;
        document.getElementById('saveBtn').disabled = false;
        document.getElementById('saveBtn').innerHTML = '💾 Update Payment';
    });
});


document.addEventListener('DOMContentLoaded', function() {
    showLedgerBalance();
    showBankDetails();
    updateAmountInWords();
});
</script>