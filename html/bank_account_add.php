<?php
include_once("./includes/dbconfig.php");
include_once("./section/hading.php");

// Handle form submission
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get form data
    $ledger_name = trim($_POST['ledger_name']);
    $ledger_code = trim($_POST['ledger_code']);
    $group_id = intval($_POST['group_id']);
    $bank_id = ($_POST['bank_id'] != '') ? intval($_POST['bank_id']) : NULL;
    $account_number = trim($_POST['account_number']);
    $account_type = $_POST['account_type'];
    $opening_balance = floatval($_POST['opening_balance']);
    $credit_limit = floatval($_POST['credit_limit']);
    $interest_rate = floatval($_POST['interest_rate']);
    $minimum_balance = floatval($_POST['minimum_balance']);
    $account_holder_name = trim($_POST['account_holder_name']);
    $joint_holder_name = trim($_POST['joint_holder_name']);
    $nominee_name = trim($_POST['nominee_name']);
    $nominee_relation = trim($_POST['nominee_relation']);
    $opening_date = $_POST['opening_date'];
    $maturity_date = ($_POST['maturity_date'] != '') ? $_POST['maturity_date'] : NULL;
    $status = $_POST['status'];
    $is_default = isset($_POST['is_default']) ? 1 : 0;
    $notes = trim($_POST['notes']);

    // Validation
    $errors = [];
    
    if (empty($ledger_name)) {
        $errors[] = "Account name is required";
    }
    
    if (empty($account_type)) {
        $errors[] = "Account type is required";
    }
    
    if ($account_type != 'Cash' && empty($bank_id)) {
        $errors[] = "Bank selection is required for non-cash accounts";
    }
    
    if ($account_type != 'Cash' && empty($account_number)) {
        $errors[] = "Account number is required for bank accounts";
    }
    
    if (empty($opening_date)) {
        $errors[] = "Opening date is required";
    }

    // Check for duplicate account number
    if (!empty($account_number) && $bank_id) {
        $check_query = "SELECT id FROM ledgers WHERE account_number = ? AND bank_id = ?";
        $check_stmt = mysqli_prepare($con, $check_query);
        mysqli_stmt_bind_param($check_stmt, "si", $account_number, $bank_id);
        mysqli_stmt_execute($check_stmt);
        $check_result = mysqli_stmt_get_result($check_stmt);
        
        if (mysqli_num_rows($check_result) > 0) {
            $errors[] = "Account number already exists for this bank";
        }
        mysqli_stmt_close($check_stmt);
    }

    // Check for duplicate ledger name
    $check_name_query = "SELECT id FROM ledgers WHERE ledger_name = ?";
    $check_name_stmt = mysqli_prepare($con, $check_name_query);
    mysqli_stmt_bind_param($check_name_stmt, "s", $ledger_name);
    mysqli_stmt_execute($check_name_stmt);
    $check_name_result = mysqli_stmt_get_result($check_name_stmt);
    
    if (mysqli_num_rows($check_name_result) > 0) {
        $errors[] = "Account name already exists";
    }
    mysqli_stmt_close($check_name_stmt);

    // If setting as default, remove default from other accounts
    if ($is_default) {
        $update_default_query = "UPDATE ledgers SET is_default = 0";
        mysqli_query($con, $update_default_query);
    }

    // Insert if no errors
    if (empty($errors)) {
        $insert_query = "INSERT INTO ledgers (
            ledger_name, ledger_code, group_id, bank_id, account_number, account_type,
            opening_balance, current_balance, credit_limit, interest_rate, minimum_balance,
            account_holder_name, joint_holder_name, nominee_name, nominee_relation,
            opening_date, maturity_date, status, is_default, notes
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = mysqli_prepare($con, $insert_query);
        mysqli_stmt_bind_param($stmt, "ssiissddddsssssssis", 
            $ledger_name, $ledger_code, $group_id, $bank_id, $account_number, $account_type,
            $opening_balance, $opening_balance, $credit_limit, $interest_rate, $minimum_balance,
            $account_holder_name, $joint_holder_name, $nominee_name, $nominee_relation,
            $opening_date, $maturity_date, $status, $is_default, $notes
        );
        
        if (mysqli_stmt_execute($stmt)) {
            $ledger_id = mysqli_insert_id($con);
            
            // Insert opening balance transaction if amount > 0
            if ($opening_balance > 0) {
                $trans_query = "INSERT INTO bank_transactions (
                    transaction_date, ledger_id, transaction_type, reference_type,
                    credit_amount, balance_after, narration
                ) VALUES (?, ?, 'Opening Balance', 'Manual Entry', ?, ?, ?)";
                
                $trans_stmt = mysqli_prepare($con, $trans_query);
                $narration = "Opening balance for " . $ledger_name;
                mysqli_stmt_bind_param($trans_stmt, "sidds", 
                    $opening_date, $ledger_id, $opening_balance, $opening_balance, $narration
                );
                mysqli_stmt_execute($trans_stmt);
                mysqli_stmt_close($trans_stmt);
            }
            
            $message = "Bank account created successfully!";
            $message_type = "success";
            
            // Redirect after 2 seconds
            echo "<script>
                setTimeout(function() {
                    window.location.href = 'bank_accounts_list.php';
                }, 2000);
            </script>";
            
        } else {
            $message = "Error creating account: " . mysqli_error($con);
            $message_type = "error";
        }
        
        mysqli_stmt_close($stmt);
    } else {
        $message = implode(", ", $errors);
        $message_type = "error";
    }
}

// Fetch banks for dropdown
$banks_query = "SELECT id, bank_name, branch_name FROM banks WHERE status = 'Enable' ORDER BY bank_name";
$banks_result = mysqli_query($con, $banks_query);

// Fetch groups for dropdown
$groups_query = "SELECT id, group_name FROM groups WHERE group_name IN ('Cash-in-Hand', 'Bank Accounts', 'Savings Bank', 'Current Bank', 'Fixed Deposits', 'Credit Cards') AND status = 'Enable' ORDER BY group_name";
$groups_result = mysqli_query($con, $groups_query);

// Generate automatic ledger code
$ledger_code_query = "SELECT MAX(CAST(SUBSTRING(ledger_code, 4) AS UNSIGNED)) as max_code FROM ledgers WHERE ledger_code LIKE 'LED%'";
$ledger_code_result = mysqli_query($con, $ledger_code_query);
$ledger_code_row = mysqli_fetch_assoc($ledger_code_result);
$next_code = ($ledger_code_row['max_code'] ?? 0) + 1;
$auto_ledger_code = 'LED' . str_pad($next_code, 3, '0', STR_PAD_LEFT);
?>

<style>
    .form-container {
        max-width: 1200px;
        margin: 0 auto;
        background: white;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        overflow: hidden;
    }
    
    .form-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 20px 30px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    
    .form-header h2 {
        margin: 0;
        font-size: 24px;
        font-weight: 600;
    }
    
    .form-content {
        padding: 30px;
    }
    
    .form-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 20px;
        margin-bottom: 20px;
    }
    
    .form-section {
        background: #f8f9fc;
        border-radius: 8px;
        padding: 20px;
        border-left: 4px solid #667eea;
    }
    
    .form-section h3 {
        margin: 0 0 15px 0;
        color: #333;
        font-size: 16px;
        font-weight: 600;
    }
    
    .form-group {
        margin-bottom: 15px;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 5px;
        font-weight: 500;
        color: #555;
    }
    
    .form-group input,
    .form-group select,
    .form-group textarea {
        width: 100%;
        padding: 10px 12px;
        border: 2px solid #e1e5f2;
        border-radius: 6px;
        font-size: 14px;
        transition: all 0.3s ease;
    }
    
    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus {
        outline: none;
        border-color: #667eea;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }
    
    .form-group.required label::after {
        content: ' *';
        color: #e74c3c;
    }
    
    .checkbox-group {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-top: 10px;
    }
    
    .checkbox-group input[type="checkbox"] {
        width: auto;
        margin: 0;
    }
    
    .btn-group {
        display: flex;
        gap: 15px;
        justify-content: center;
        margin-top: 30px;
        padding-top: 20px;
        border-top: 1px solid #e1e5f2;
    }
    
    .btn {
        padding: 12px 24px;
        border: none;
        border-radius: 6px;
        font-size: 14px;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.3s ease;
        text-decoration: none;
        display: inline-block;
        text-align: center;
    }
    
    .btn-primary {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
    }
    
    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
    }
    
    .btn-secondary {
        background: #6c757d;
        color: white;
    }
    
    .btn-secondary:hover {
        background: #545b62;
    }
    
    .alert {
        padding: 15px;
        border-radius: 6px;
        margin-bottom: 20px;
        font-weight: 500;
    }
    
    .alert.success {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }
    
    .alert.error {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }
    
    .field-dependent {
        opacity: 0.5;
        pointer-events: none;
        transition: all 0.3s ease;
    }
    
    .field-dependent.active {
        opacity: 1;
        pointer-events: auto;
    }
    
    .info-text {
        font-size: 12px;
        color: #6c757d;
        margin-top: 5px;
    }
    
    @media (max-width: 768px) {
        .form-grid {
            grid-template-columns: 1fr;
        }
        
        .btn-group {
            flex-direction: column;
        }
        
        .form-content {
            padding: 20px;
        }
    }
</style>

<div class="header-container">
    <div class="header">
        <div class="breadcrumb">Masters → Accounts Management → Add New Account</div>
        <div class="title">Add New Bank Account</div>
    </div>
    <button class="close-btn" onclick="window.location.href='bank_accounts_list.php'" title="Close">×</button>
</div>

<div class="container">
    <div class="form-container">
        <div class="form-header">
            <h2>🏦 Create New Bank Account</h2>
            <span>Fill in the details below</span>
        </div>
        
        <div class="form-content">
            <?php if (!empty($message)): ?>
                <div class="alert <?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" id="accountForm">
                <div class="form-grid">
                    <!-- Basic Information Section -->
                    <div class="form-section">
                        <h3>📋 Basic Information</h3>
                        
                        <div class="form-group required">
                            <label for="ledger_name">Account Name</label>
                            <input type="text" id="ledger_name" name="ledger_name" 
                                   value="<?php echo isset($_POST['ledger_name']) ? htmlspecialchars($_POST['ledger_name']) : ''; ?>" 
                                   placeholder="e.g., SBI Main Account" required>
                            <div class="info-text">Unique name to identify this account</div>
                        </div>
                        
                        <div class="form-group">
                            <label for="ledger_code">Account Code</label>
                            <input type="text" id="ledger_code" name="ledger_code" 
                                   value="<?php echo isset($_POST['ledger_code']) ? htmlspecialchars($_POST['ledger_code']) : $auto_ledger_code; ?>" 
                                   placeholder="<?php echo $auto_ledger_code; ?>">
                            <div class="info-text">Auto-generated code for internal reference</div>
                        </div>
                        
                        <div class="form-group required">
                            <label for="account_type">Account Type</label>
                            <select id="account_type" name="account_type" required onchange="handleAccountTypeChange()">
                                <option value="">Select Account Type</option>
                                <option value="Cash" <?php echo (isset($_POST['account_type']) && $_POST['account_type'] == 'Cash') ? 'selected' : ''; ?>>💰 Cash</option>
                                <option value="Savings" <?php echo (isset($_POST['account_type']) && $_POST['account_type'] == 'Savings') ? 'selected' : ''; ?>>💳 Savings</option>
                                <option value="Current" <?php echo (isset($_POST['account_type']) && $_POST['account_type'] == 'Current') ? 'selected' : ''; ?>>🏢 Current</option>
                                <option value="Fixed Deposit" <?php echo (isset($_POST['account_type']) && $_POST['account_type'] == 'Fixed Deposit') ? 'selected' : ''; ?>>📈 Fixed Deposit</option>
                                <option value="Credit Card" <?php echo (isset($_POST['account_type']) && $_POST['account_type'] == 'Credit Card') ? 'selected' : ''; ?>>💎 Credit Card</option>
                            </select>
                        </div>
                        
                        <div class="form-group required">
                            <label for="group_id">Account Group</label>
                            <select id="group_id" name="group_id" required>
                                <option value="">Select Group</option>
                                <?php
                                if ($groups_result && mysqli_num_rows($groups_result) > 0) {
                                    while ($group = mysqli_fetch_assoc($groups_result)) {
                                        $selected = (isset($_POST['group_id']) && $_POST['group_id'] == $group['id']) ? 'selected' : '';
                                        echo "<option value='{$group['id']}' $selected>{$group['group_name']}</option>";
                                    }
                                }
                                ?>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Bank Information Section -->
                    <div class="form-section">
                        <h3>🏦 Bank Information</h3>
                        
                        <div class="form-group bank-field">
                            <label for="bank_id">Bank</label>
                            <select id="bank_id" name="bank_id" onchange="handleBankChange()">
                                <option value="">Select Bank</option>
                                <?php
                                if ($banks_result && mysqli_num_rows($banks_result) > 0) {
                                    while ($bank = mysqli_fetch_assoc($banks_result)) {
                                        $selected = (isset($_POST['bank_id']) && $_POST['bank_id'] == $bank['id']) ? 'selected' : '';
                                        echo "<option value='{$bank['id']}' $selected>{$bank['bank_name']} - {$bank['branch_name']}</option>";
                                    }
                                }
                                ?>
                            </select>
                            <div class="info-text">Required for bank accounts</div>
                        </div>
                        
                        <div class="form-group bank-field">
                            <label for="account_number">Account Number</label>
                            <input type="text" id="account_number" name="account_number" 
                                   value="<?php echo isset($_POST['account_number']) ? htmlspecialchars($_POST['account_number']) : ''; ?>" 
                                   placeholder="Enter account number">
                            <div class="info-text">Bank account number</div>
                        </div>
                        
                        <div class="form-group">
                            <label for="account_holder_name">Account Holder Name</label>
                            <input type="text" id="account_holder_name" name="account_holder_name" 
                                   value="<?php echo isset($_POST['account_holder_name']) ? htmlspecialchars($_POST['account_holder_name']) : ''; ?>" 
                                   placeholder="Primary account holder">
                        </div>
                        
                        <div class="form-group">
                            <label for="joint_holder_name">Joint Holder Name</label>
                            <input type="text" id="joint_holder_name" name="joint_holder_name" 
                                   value="<?php echo isset($_POST['joint_holder_name']) ? htmlspecialchars($_POST['joint_holder_name']) : ''; ?>" 
                                   placeholder="Joint account holder (if any)">
                        </div>
                    </div>
                    
                    <!-- Financial Information Section -->
                    <div class="form-section">
                        <h3>💰 Financial Information</h3>
                        
                        <div class="form-group">
                            <label for="opening_balance">Opening Balance</label>
                            <input type="number" id="opening_balance" name="opening_balance" step="0.01" 
                                   value="<?php echo isset($_POST['opening_balance']) ? $_POST['opening_balance'] : '0.00'; ?>" 
                                   placeholder="0.00">
                            <div class="info-text">Initial account balance</div>
                        </div>
                        
                        <div class="form-group">
                            <label for="minimum_balance">Minimum Balance</label>
                            <input type="number" id="minimum_balance" name="minimum_balance" step="0.01" 
                                   value="<?php echo isset($_POST['minimum_balance']) ? $_POST['minimum_balance'] : '0.00'; ?>" 
                                   placeholder="0.00">
                        </div>
                        
                        <div class="form-group credit-field">
                            <label for="credit_limit">Credit Limit</label>
                            <input type="number" id="credit_limit" name="credit_limit" step="0.01" 
                                   value="<?php echo isset($_POST['credit_limit']) ? $_POST['credit_limit'] : '0.00'; ?>" 
                                   placeholder="0.00">
                            <div class="info-text">For credit cards and overdraft accounts</div>
                        </div>
                        
                        <div class="form-group fd-field">
                            <label for="interest_rate">Interest Rate (%)</label>
                            <input type="number" id="interest_rate" name="interest_rate" step="0.01" 
                                   value="<?php echo isset($_POST['interest_rate']) ? $_POST['interest_rate'] : '0.00'; ?>" 
                                   placeholder="0.00">
                            <div class="info-text">Annual interest rate</div>
                        </div>
                    </div>
                    
                    <!-- Additional Information Section -->
                    <div class="form-section">
                        <h3>📅 Additional Information</h3>
                        
                        <div class="form-group required">
                            <label for="opening_date">Opening Date</label>
                            <input type="date" id="opening_date" name="opening_date" 
                                   value="<?php echo isset($_POST['opening_date']) ? $_POST['opening_date'] : date('Y-m-d'); ?>" 
                                   required>
                        </div>
                        
                        <div class="form-group fd-field">
                            <label for="maturity_date">Maturity Date</label>
                            <input type="date" id="maturity_date" name="maturity_date" 
                                   value="<?php echo isset($_POST['maturity_date']) ? $_POST['maturity_date'] : ''; ?>">
                            <div class="info-text">For fixed deposits</div>
                        </div>
                        
                        <div class="form-group">
                            <label for="nominee_name">Nominee Name</label>
                            <input type="text" id="nominee_name" name="nominee_name" 
                                   value="<?php echo isset($_POST['nominee_name']) ? htmlspecialchars($_POST['nominee_name']) : ''; ?>" 
                                   placeholder="Nominee name">
                        </div>
                        
                        <div class="form-group">
                            <label for="nominee_relation">Nominee Relation</label>
                            <input type="text" id="nominee_relation" name="nominee_relation" 
                                   value="<?php echo isset($_POST['nominee_relation']) ? htmlspecialchars($_POST['nominee_relation']) : ''; ?>" 
                                   placeholder="e.g., Spouse, Child">
                        </div>
                    </div>
                    
                    <!-- Status and Settings Section -->
                    <div class="form-section">
                        <h3>⚙️ Status & Settings</h3>
                        
                        <div class="form-group">
                            <label for="status">Account Status</label>
                            <select id="status" name="status">
                                <option value="Enable" <?php echo (isset($_POST['status']) && $_POST['status'] == 'Enable') ? 'selected' : 'selected'; ?>>✅ Active</option>
                                <option value="Disable" <?php echo (isset($_POST['status']) && $_POST['status'] == 'Disable') ? 'selected' : ''; ?>>❌ Inactive</option>
                                <option value="Frozen" <?php echo (isset($_POST['status']) && $_POST['status'] == 'Frozen') ? 'selected' : ''; ?>>🧊 Frozen</option>
                            </select>
                        </div>
                        
                        <div class="checkbox-group">
                            <input type="checkbox" id="is_default" name="is_default" 
                                   <?php echo (isset($_POST['is_default'])) ? 'checked' : ''; ?>>
                            <label for="is_default">Set as Default Account ⭐</label>
                        </div>
                        
                        <div class="form-group">
                            <label for="notes">Notes</label>
                            <textarea id="notes" name="notes" rows="3" 
                                      placeholder="Additional notes or comments"><?php echo isset($_POST['notes']) ? htmlspecialchars($_POST['notes']) : ''; ?></textarea>
                        </div>
                    </div>
                </div>
                
                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">
                        💾 Create Account
                    </button>
                    <button type="reset" class="btn btn-secondary" onclick="resetForm()">
                        🔄 Reset Form
                    </button>
                    <a href="bank_accounts_list.php" class="btn btn-secondary">
                        ❌ Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Handle account type changes
function handleAccountTypeChange() {
    const accountType = document.getElementById('account_type').value;
    const bankFields = document.querySelectorAll('.bank-field');
    const creditFields = document.querySelectorAll('.credit-field');
    const fdFields = document.querySelectorAll('.fd-field');
    const groupSelect = document.getElementById('group_id');
    const bankSelect = document.getElementById('bank_id');
    const accountNumber = document.getElementById('account_number');
    
    // Reset all fields
    bankFields.forEach(field => {
        field.classList.remove('field-dependent');
        field.querySelector('input, select').removeAttribute('required');
    });
    creditFields.forEach(field => field.classList.add('field-dependent'));
    fdFields.forEach(field => field.classList.add('field-dependent'));
    
    // Configure based on account type
    switch(accountType) {
        case 'Cash':
            bankFields.forEach(field => {
                field.classList.add('field-dependent');
            });
            bankSelect.value = '';
            accountNumber.value = '';
            // Auto-select cash group
            for(let option of groupSelect.options) {
                if(option.text.includes('Cash')) {
                    option.selected = true;
                    break;
                }
            }
            break;
            
        case 'Credit Card':
            bankFields.forEach(field => {
                field.classList.remove('field-dependent');
                if(field.querySelector('select, input[name="account_number"]')) {
                    field.querySelector('input, select').setAttribute('required', 'required');
                }
            });
            creditFields.forEach(field => field.classList.remove('field-dependent'));
            // Auto-select credit card group
            for(let option of groupSelect.options) {
                if(option.text.includes('Credit')) {
                    option.selected = true;
                    break;
                }
            }
            break;
            
        case 'Fixed Deposit':
            bankFields.forEach(field => {
                field.classList.remove('field-dependent');
                if(field.querySelector('select, input[name="account_number"]')) {
                    field.querySelector('input, select').setAttribute('required', 'required');
                }
            });
            fdFields.forEach(field => field.classList.remove('field-dependent'));
            // Auto-select FD group
            for(let option of groupSelect.options) {
                if(option.text.includes('Fixed')) {
                    option.selected = true;
                    break;
                }
            }
            break;
            
        case 'Savings':
        case 'Current':
            bankFields.forEach(field => {
                field.classList.remove('field-dependent');
                if(field.querySelector('select, input[name="account_number"]')) {
                    field.querySelector('input, select').setAttribute('required', 'required');
                }
            });
            // Auto-select appropriate group
            for(let option of groupSelect.options) {
                if((accountType === 'Savings' && option.text.includes('Savings')) ||
                   (accountType === 'Current' && option.text.includes('Current'))) {
                    option.selected = true;
                    break;
                }
            }
            break;
    }
}

// Handle bank selection
function handleBankChange() {
    // Can add logic here for bank-specific features
}

// Reset form
function resetForm() {
    document.getElementById('accountForm').reset();
    // Reset to default values
    document.getElementById('ledger_code').value = '<?php echo $auto_ledger_code; ?>';
    document.getElementById('opening_date').value = '<?php echo date('Y-m-d'); ?>';
    document.getElementById('opening_balance').value = '0.00';
    document.getElementById('minimum_balance').value = '0.00';
    document.getElementById('credit_limit').value = '0.00';
    document.getElementById('interest_rate').value = '0.00';
    handleAccountTypeChange();
}

// Form validation
document.getElementById('accountForm').addEventListener('submit', function(e) {
    const accountType = document.getElementById('account_type').value;
    const bankId = document.getElementById('bank_id').value;
    const accountNumber = document.getElementById('account_number').value;
    
    if (accountType !== 'Cash') {
        if (!bankId) {
            alert('Please select a bank for non-cash accounts');
            e.preventDefault();
            return false;
        }
        
        if (!accountNumber.trim()) {
            alert('Account number is required for bank accounts');
            e.preventDefault();
            return false;
        }
    }
    
    // Show loading state
    const submitBtn = document.querySelector('button[type="submit"]');
    submitBtn.innerHTML = '⏳ Creating Account...';
    submitBtn.disabled = true;return true;
});

// Initialize form on page load
document.addEventListener('DOMContentLoaded', function() {
    // Set initial state based on account type
    handleAccountTypeChange();
    
    // Auto-focus on first input
    document.getElementById('ledger_name').focus();
    
    // Format number inputs on blur
    const numberInputs = document.querySelectorAll('input[type="number"]');
    numberInputs.forEach(input => {
        input.addEventListener('blur', function() {
            if (this.value && !isNaN(this.value)) {
                this.value = parseFloat(this.value).toFixed(2);
            }
        });
    });
    
    // Real-time validation for account name
    document.getElementById('ledger_name').addEventListener('input', function() {
        const value = this.value.trim();
        const feedback = this.parentNode.querySelector('.validation-feedback');
        
        if (feedback) feedback.remove();
        
        if (value.length < 3) {
            const div = document.createElement('div');
            div.className = 'validation-feedback';
            div.style.color = '#e74c3c';
            div.style.fontSize = '12px';
            div.style.marginTop = '5px';
            div.textContent = 'Account name should be at least 3 characters';
            this.parentNode.appendChild(div);
        }
    });
    
    // Account number formatting
    document.getElementById('account_number').addEventListener('input', function() {
        // Remove any non-alphanumeric characters and convert to uppercase
        this.value = this.value.replace(/[^a-zA-Z0-9]/g, '').toUpperCase();
    });
});

// Auto-save form data to prevent data loss (using sessionStorage for local development)
function autoSaveForm() {
    const formData = new FormData(document.getElementById('accountForm'));
    const data = {};
    
    for (let [key, value] of formData.entries()) {
        data[key] = value;
    }
    
    // Note: This will only work in local development, not in Claude.ai artifacts
    try {
        sessionStorage.setItem('bankAccountForm', JSON.stringify(data));
    } catch (e) {
        // Silently fail if sessionStorage is not available
    }
}

// Restore form data on page load
function restoreFormData() {
    try {
        const savedData = sessionStorage.getItem('bankAccountForm');
        if (savedData) {
            const data = JSON.parse(savedData);
            Object.keys(data).forEach(key => {
                const element = document.querySelector(`[name="${key}"]`);
                if (element) {
                    if (element.type === 'checkbox') {
                        element.checked = data[key] === 'on';
                    } else {
                        element.value = data[key];
                    }
                }
            });
        }
    } catch (e) {
        // Silently fail if sessionStorage is not available
    }
}

// Clear saved form data after successful submission
function clearSavedFormData() {
    try {
        sessionStorage.removeItem('bankAccountForm');
    } catch (e) {
        // Silently fail
    }
}

// Add auto-save on form changes
document.getElementById('accountForm').addEventListener('input', autoSaveForm);
document.getElementById('accountForm').addEventListener('change', autoSaveForm);
</script>

<?php
// Close database connection
if (isset($con)) {
    mysqli_close($con);
}

// Include footer if exists
if (file_exists("./section/foot.php")) {
    include_once("./section/foot.php");
}
?>
