<?php
include_once("./includes/dbconfig.php");
include_once("./section/hading.php");

$groups_query = "SELECT id, group_name, group_type FROM groups WHERE status = 'Enable' ORDER BY group_type, group_name";
$groups_result = mysqli_query($con, $groups_query);
?>

<div class="header-container">
    <div class="header">
        <div class="breadcrumb">Masters → Ledger Management → Add New Ledger</div>
        <div class="title">Add New Ledger</div>
    </div>
    <button class="close-btn" onclick="window.location.href='view-ledgers.php'" title="Close">×</button>
</div>

<div class="container">
    <form method="POST" action="action/process-ledger.php" id="ledgerForm">
        <input type="hidden" name="action" value="add">
        
        <div class="form-section">
            <h3>📊 Basic Information</h3>
            <div class="form-row">
                <div class="form-group">
                    <label for="ledger_name">Ledger Name <span class="required">*</span></label>
                    <input type="text" name="ledger_name" id="ledger_name" required maxlength="100">
                </div>
                <div class="form-group">
                    <label for="ledger_alias">Ledger Alias</label>
                    <input type="text" name="ledger_alias" id="ledger_alias" maxlength="100">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="group_id">Group <span class="required">*</span></label>
                    <select name="group_id" id="group_id" required onchange="handleGroupChange()">
                        <option value="">Select Group</option>
                        <?php
                        if ($groups_result && mysqli_num_rows($groups_result) > 0) {
                            $current_type = '';
                            while ($group = mysqli_fetch_assoc($groups_result)) {
                                if ($current_type != $group['group_type']) {
                                    if ($current_type != '') echo '</optgroup>';
                                    $type_icons = ['Asset' => '🏢', 'Liability' => '💳', 'Income' => '📈', 'Expense' => '📉'];
                                    echo '<optgroup label="' . $type_icons[$group['group_type']] . ' ' . $group['group_type'] . '">';
                                    $current_type = $group['group_type'];
                                }
                                echo "<option value='{$group['id']}' data-type='{$group['group_type']}' data-name='{$group['group_name']}'>{$group['group_name']}</option>";
                            }
                            if ($current_type != '') echo '</optgroup>';
                        }
                        ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="mailing_name">Mailing Name</label>
                    <input type="text" name="mailing_name" id="mailing_name" maxlength="100">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="opening_balance">Opening Balance</label>
                    <input type="number" name="opening_balance" id="opening_balance" step="0.01" value="0.00">
                </div>
                <div class="form-group">
                    <label for="balance_type">Balance Type</label>
                    <select name="balance_type" id="balance_type">
                        <option value="Dr">💳 Debit</option>
                        <option value="Cr">💰 Credit</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="opening_date">Opening Date</label>
                    <input type="date" name="opening_date" id="opening_date" value="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="form-group">
                    <label for="status">Status</label>
                    <select name="status" id="status">
                        <option value="Active">✅ Active</option>
                        <option value="Inactive">❌ Inactive</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="form-section">
            <h3>📧 Contact Information</h3>
            <div class="form-row">
                <div class="form-group">
                    <label for="address">Address</label>
                    <textarea name="address" id="address" rows="3"></textarea>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="city">City</label>
                    <input type="text" name="city" id="city" maxlength="50">
                </div>
                <div class="form-group">
                    <label for="state">State</label>
                    <input type="text" name="state" id="state" maxlength="50">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="country">Country</label>
                    <input type="text" name="country" id="country" maxlength="50" value="India">
                </div>
                <div class="form-group">
                    <label for="pincode">Pincode</label>
                    <input type="text" name="pincode" id="pincode" maxlength="10">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="phone">Phone</label>
                    <input type="text" name="phone" id="phone" maxlength="20">
                </div>
                <div class="form-group">
                    <label for="mobile">Mobile</label>
                    <input type="text" name="mobile" id="mobile" maxlength="20">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" name="email" id="email" maxlength="100">
                </div>
                <div class="form-group">
                    <label for="website">Website</label>
                    <input type="url" name="website" id="website" maxlength="100">
                </div>
            </div>
        </div>

        <div class="form-section" id="gstSection" style="display: none;">
            <h3>📋 GST Information</h3>
            <div class="form-row">
                <div class="form-group">
                    <label for="pan_no">PAN Number</label>
                    <input type="text" name="pan_no" id="pan_no" maxlength="20">
                </div>
                <div class="form-group">
                    <label for="gstin_uin">GSTIN/UIN</label>
                    <input type="text" name="gstin_uin" id="gstin_uin" maxlength="20">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="registration_type">Registration Type</label>
                    <select name="registration_type" id="registration_type">
                        <option value="Regular">Regular</option>
                        <option value="Composition">Composition</option>
                        <option value="Unregistered">Unregistered</option>
                    </select>
                </div>
                <div class="form-group"></div>
            </div>
        </div>

        <div class="form-section" id="taxSection" style="display: none;">
            <h3>📋 Tax Information</h3>
            <div class="form-row">
                <div class="form-group">
                    <label for="tax_type">Tax Type</label>
                    <select name="tax_type" id="tax_type">
                        <option value="">Select Tax Type</option>
                        <option value="GST">GST</option>
                        <option value="CGST">CGST</option>
                        <option value="SGST">SGST</option>
                        <option value="IGST">IGST</option>
                        <option value="VAT">VAT</option>
                        <option value="CST">CST</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="tax_percentage">Tax Percentage (%)</label>
                    <input type="number" name="tax_percentage" id="tax_percentage" step="0.01" min="0" max="100" value="0.00">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="set_alter_gst_details">Set/Alter GST Details</label>
                    <select name="set_alter_gst_details" id="set_alter_gst_details">
                        <option value="No">No</option>
                        <option value="Yes">Yes</option>
                    </select>
                </div>
                <div class="form-group"></div>
            </div>
        </div>

        <div class="form-section" id="bankSection" style="display: none;">
            <h3>🏦 Bank Information</h3>
            <div class="form-row">
                <div class="form-group">
                    <label for="bank_account_holder">Account Holder Name</label>
                    <input type="text" name="bank_account_holder" id="bank_account_holder" maxlength="100">
                </div>
                <div class="form-group">
                    <label for="bank_account_no">Account Number</label>
                    <input type="text" name="bank_account_no" id="bank_account_no" maxlength="30">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="bank_ifsc_code">IFSC Code</label>
                    <input type="text" name="bank_ifsc_code" id="bank_ifsc_code" maxlength="15">
                </div>
                <div class="form-group">
                    <label for="bank_swift_code">SWIFT Code</label>
                    <input type="text" name="bank_swift_code" id="bank_swift_code" maxlength="15">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="bank_name">Bank Name</label>
                    <input type="text" name="bank_name" id="bank_name" maxlength="100">
                </div>
                <div class="form-group">
                    <label for="bank_branch">Bank Branch</label>
                    <input type="text" name="bank_branch" id="bank_branch" maxlength="100">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="enable_cheque_printing">Enable Cheque Printing</label>
                    <select name="enable_cheque_printing" id="enable_cheque_printing">
                        <option value="No">No</option>
                        <option value="Yes">Yes</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="auto_reconciliation">Auto Reconciliation</label>
                    <select name="auto_reconciliation" id="auto_reconciliation">
                        <option value="No">No</option>
                        <option value="Yes">Yes</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="enable_epayments">Enable E-Payments</label>
                    <select name="enable_epayments" id="enable_epayments">
                        <option value="No">No</option>
                        <option value="Yes">Yes</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="notional_bank_postdated">Notional Bank Postdated</label>
                    <select name="notional_bank_postdated" id="notional_bank_postdated">
                        <option value="No">No</option>
                        <option value="Yes">Yes</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="form-section" id="creditSection" style="display: none;">
            <h3>💰 Credit Information</h3>
            <div class="form-row">
                <div class="form-group">
                    <label for="credit_limit">Credit Limit</label>
                    <input type="number" name="credit_limit" id="credit_limit" step="0.01" min="0">
                </div>
                <div class="form-group">
                    <label for="credit_days">Credit Days</label>
                    <input type="number" name="credit_days" id="credit_days" min="0">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="maintain_bill_wise">Maintain Bill Wise</label>
                    <select name="maintain_bill_wise" id="maintain_bill_wise">
                        <option value="No">No</option>
                        <option value="Yes">Yes</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="default_credit_period">Default Credit Period</label>
                    <input type="number" name="default_credit_period" id="default_credit_period" min="0">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="check_credit_days_voucher">Check Credit Days in Voucher</label>
                    <select name="check_credit_days_voucher" id="check_credit_days_voucher">
                        <option value="No">No</option>
                        <option value="Yes">Yes</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="cost_centres_applicable">Cost Centres Applicable</label>
                    <select name="cost_centres_applicable" id="cost_centres_applicable">
                        <option value="No">No</option>
                        <option value="Yes">Yes</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="provide_bank_details">Provide Bank Details</label>
                    <select name="provide_bank_details" id="provide_bank_details">
                        <option value="No">No</option>
                        <option value="Yes">Yes</option>
                    </select>
                </div>
                <div class="form-group"></div>
            </div>
        </div>

        <div class="action-buttons">
            <button type="submit" class="btn btn-primary" name="addledger">
                ➕ Add Ledger
            </button>
            <button type="button" class="btn" onclick="window.location.href='ledgers.php'">
                Cancel
            </button>
        </div>
    </form>
</div>

<script>
function handleGroupChange() {
    const groupSelect = document.getElementById('group_id');
    const selectedOption = groupSelect.options[groupSelect.selectedIndex];
    const groupName = selectedOption.getAttribute('data-name');
    
    const gstSection = document.getElementById('gstSection');
    const taxSection = document.getElementById('taxSection');
    const bankSection = document.getElementById('bankSection');
    const creditSection = document.getElementById('creditSection');
    
    gstSection.style.display = 'none';
    taxSection.style.display = 'none';
    bankSection.style.display = 'none';
    creditSection.style.display = 'none';
    
    if (groupName) {
        const groupNameLower = groupName.toLowerCase();
        
        if (groupNameLower.includes('bank') || groupNameLower.includes('cash')) {
            bankSection.style.display = 'block';
        }
        
        if (groupNameLower.includes('duties') || groupNameLower.includes('tax') || groupNameLower.includes('gst') || groupNameLower.includes('vat')) {
            taxSection.style.display = 'block';
        }
        
        if (groupNameLower.includes('creditor') || groupNameLower.includes('debtor') || groupNameLower.includes('sundry')) {
            gstSection.style.display = 'block';
            creditSection.style.display = 'block';
        }
    }
}

document.getElementById('ledgerForm').addEventListener('submit', function(e) {
    const ledgerName = document.getElementById('ledger_name').value.trim();
    const groupId = document.getElementById('group_id').value;
    
    if (!ledgerName) {
        alert('Please enter ledger name');
        e.preventDefault();
        return;
    }
    
    if (!groupId) {
        alert('Please select a group');
        e.preventDefault();
        return;
    }
});
</script>

<?php
include_once("./section/foot.php");
?>