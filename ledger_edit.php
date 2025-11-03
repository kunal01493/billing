<?php
include_once("./includes/dbconfig.php");
include_once("./section/hading.php");

$ledger_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($ledger_id == 0) {
    header("Location: view-ledgers.php");
    exit();
}

$ledger_query = "SELECT * FROM ledgers WHERE id = $ledger_id";
$ledger_result = mysqli_query($con, $ledger_query);

if (!$ledger_result || mysqli_num_rows($ledger_result) == 0) {
    header("Location: view-ledgers.php");
    exit();
}

$ledger_data = mysqli_fetch_assoc($ledger_result);

$groups_query = "SELECT id, group_name, group_type FROM groups WHERE status = 'Enable' ORDER BY group_type, group_name";
$groups_result = mysqli_query($con, $groups_query);
?>

<div class="header-container">
    <div class="header">
        <div class="breadcrumb">Masters → Ledger Management → Edit Ledger</div>
        <div class="title">Edit Ledger</div>
    </div>
    <button class="close-btn" onclick="window.location.href='view-ledgers.php'" title="Close">×</button>
</div>

<div class="container">
    <form method="POST" action="action/process-ledger.php" id="ledgerForm">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="ledger_id" value="<?php echo $ledger_data['id']; ?>">
        
        <div class="form-section">
            <h3>📊 Basic Information</h3>
            <div class="form-row">
                <div class="form-group">
                    <label for="ledger_name">Ledger Name <span class="required">*</span></label>
                    <input type="text" name="ledger_name" id="ledger_name" required maxlength="100" value="<?php echo htmlspecialchars($ledger_data['ledger_name']); ?>">
                </div>
                <div class="form-group">
                    <label for="ledger_alias">Ledger Alias</label>
                    <input type="text" name="ledger_alias" id="ledger_alias" maxlength="100" value="<?php echo htmlspecialchars($ledger_data['ledger_alias']); ?>">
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
                                $selected = ($group['id'] == $ledger_data['group_id']) ? 'selected' : '';
                                echo "<option value='{$group['id']}' data-type='{$group['group_type']}' data-name='{$group['group_name']}' $selected>{$group['group_name']}</option>";
                            }
                            if ($current_type != '') echo '</optgroup>';
                        }
                        ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="mailing_name">Mailing Name</label>
                    <input type="text" name="mailing_name" id="mailing_name" maxlength="100" value="<?php echo htmlspecialchars($ledger_data['mailing_name']); ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="opening_balance">Opening Balance</label>
                    <input type="number" name="opening_balance" id="opening_balance" step="0.01" value="<?php echo $ledger_data['opening_balance']; ?>">
                </div>
                <div class="form-group">
                    <label for="balance_type">Balance Type</label>
                    <select name="balance_type" id="balance_type">
                        <option value="Dr" <?php echo ($ledger_data['balance_type'] == 'Dr') ? 'selected' : ''; ?>>💳 Debit</option>
                        <option value="Cr" <?php echo ($ledger_data['balance_type'] == 'Cr') ? 'selected' : ''; ?>>💰 Credit</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="opening_date">Opening Date</label>
                    <input type="date" name="opening_date" id="opening_date" value="<?php echo $ledger_data['opening_date']; ?>">
                </div>
                <div class="form-group">
                    <label for="status">Status</label>
                    <select name="status" id="status">
                        <option value="Active" <?php echo ($ledger_data['status'] == 'Active') ? 'selected' : ''; ?>>✅ Active</option>
                        <option value="Inactive" <?php echo ($ledger_data['status'] == 'Inactive') ? 'selected' : ''; ?>>❌ Inactive</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="form-section">
            <h3>📧 Contact Information</h3>
            <div class="form-row">
                <div class="form-group">
                    <label for="address">Address</label>
                    <textarea name="address" id="address" rows="3"><?php echo htmlspecialchars($ledger_data['address']); ?></textarea>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="city">City</label>
                    <input type="text" name="city" id="city" maxlength="50" value="<?php echo htmlspecialchars($ledger_data['city']); ?>">
                </div>
                <div class="form-group">
                    <label for="state">State</label>
                    <input type="text" name="state" id="state" maxlength="50" value="<?php echo htmlspecialchars($ledger_data['state']); ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="country">Country</label>
                    <input type="text" name="country" id="country" maxlength="50" value="<?php echo htmlspecialchars($ledger_data['country']); ?>">
                </div>
                <div class="form-group">
                    <label for="pincode">Pincode</label>
                    <input type="text" name="pincode" id="pincode" maxlength="10" value="<?php echo htmlspecialchars($ledger_data['pincode']); ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="phone">Phone</label>
                    <input type="text" name="phone" id="phone" maxlength="20" value="<?php echo htmlspecialchars($ledger_data['phone']); ?>">
                </div>
                <div class="form-group">
                    <label for="mobile">Mobile</label>
                    <input type="text" name="mobile" id="mobile" maxlength="20" value="<?php echo htmlspecialchars($ledger_data['mobile']); ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" name="email" id="email" maxlength="100" value="<?php echo htmlspecialchars($ledger_data['email']); ?>">
                </div>
                <div class="form-group">
                    <label for="website">Website</label>
                    <input type="url" name="website" id="website" maxlength="100" value="<?php echo htmlspecialchars($ledger_data['website']); ?>">
                </div>
            </div>
        </div>

        <div class="form-section" id="gstSection" style="display: none;">
            <h3>📋 GST Information</h3>
            <div class="form-row">
                <div class="form-group">
                    <label for="pan_no">PAN Number</label>
                    <input type="text" name="pan_no" id="pan_no" maxlength="20" value="<?php echo htmlspecialchars($ledger_data['pan_no']); ?>">
                </div>
                <div class="form-group">
                    <label for="gstin_uin">GSTIN/UIN</label>
                    <input type="text" name="gstin_uin" id="gstin_uin" maxlength="20" value="<?php echo htmlspecialchars($ledger_data['gstin_uin']); ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="registration_type">Registration Type</label>
                    <select name="registration_type" id="registration_type">
                        <option value="Regular" <?php echo ($ledger_data['registration_type'] == 'Regular') ? 'selected' : ''; ?>>Regular</option>
                        <option value="Composition" <?php echo ($ledger_data['registration_type'] == 'Composition') ? 'selected' : ''; ?>>Composition</option>
                        <option value="Unregistered" <?php echo ($ledger_data['registration_type'] == 'Unregistered') ? 'selected' : ''; ?>>Unregistered</option>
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
                        <option value="GST" <?php echo ($ledger_data['tax_type'] == 'GST') ? 'selected' : ''; ?>>GST</option>
                        <option value="CGST" <?php echo ($ledger_data['tax_type'] == 'CGST') ? 'selected' : ''; ?>>CGST</option>
                        <option value="SGST" <?php echo ($ledger_data['tax_type'] == 'SGST') ? 'selected' : ''; ?>>SGST</option>
                        <option value="IGST" <?php echo ($ledger_data['tax_type'] == 'IGST') ? 'selected' : ''; ?>>IGST</option>
                        <option value="VAT" <?php echo ($ledger_data['tax_type'] == 'VAT') ? 'selected' : ''; ?>>VAT</option>
                        <option value="CST" <?php echo ($ledger_data['tax_type'] == 'CST') ? 'selected' : ''; ?>>CST</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="tax_percentage">Tax Percentage (%)</label>
                    <input type="number" name="tax_percentage" id="tax_percentage" step="0.01" min="0" max="100" value="<?php echo $ledger_data['tax_percentage']; ?>">
                </div>
            </div>
        </div>

        <div class="form-section" id="bankSection" style="display: none;">
            <h3>🏦 Bank Information</h3>
            <div class="form-row">
                <div class="form-group">
                    <label for="bank_account_holder">Account Holder Name</label>
                    <input type="text" name="bank_account_holder" id="bank_account_holder" maxlength="100" value="<?php echo htmlspecialchars($ledger_data['bank_account_holder']); ?>">
                </div>
                <div class="form-group">
                    <label for="bank_account_no">Account Number</label>
                    <input type="text" name="bank_account_no" id="bank_account_no" maxlength="50" value="<?php echo htmlspecialchars($ledger_data['bank_account_no']); ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="bank_ifsc_code">IFSC Code</label>
                    <input type="text" name="bank_ifsc_code" id="bank_ifsc_code" maxlength="20" value="<?php echo htmlspecialchars($ledger_data['bank_ifsc_code']); ?>">
                </div>
                <div class="form-group">
                    <label for="bank_swift_code">SWIFT Code</label>
                    <input type="text" name="bank_swift_code" id="bank_swift_code" maxlength="20" value="<?php echo htmlspecialchars($ledger_data['bank_swift_code']); ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="bank_name">Bank Name</label>
                    <input type="text" name="bank_name" id="bank_name" maxlength="100" value="<?php echo htmlspecialchars($ledger_data['bank_name']); ?>">
                </div>
                <div class="form-group">
                    <label for="bank_branch">Branch</label>
                    <input type="text" name="bank_branch" id="bank_branch" maxlength="100" value="<?php echo htmlspecialchars($ledger_data['bank_branch']); ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="enable_cheque_printing" value="Yes" <?php echo ($ledger_data['enable_cheque_printing'] == 'Yes') ? 'checked' : ''; ?>>
                        Enable Cheque Printing
                    </label>
                </div>
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="auto_reconciliation" value="Yes" <?php echo ($ledger_data['auto_reconciliation'] == 'Yes') ? 'checked' : ''; ?>>
                        Auto Reconciliation
                    </label>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="enable_epayments" value="Yes" <?php echo ($ledger_data['enable_epayments'] == 'Yes') ? 'checked' : ''; ?>>
                        Enable E-Payments
                    </label>
                </div>
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="notional_bank_postdated" value="Yes" <?php echo ($ledger_data['notional_bank_postdated'] == 'Yes') ? 'checked' : ''; ?>>
                        Notional Bank Post-dated
                    </label>
                </div>
            </div>
        </div>

        <div class="form-section" id="creditSection" style="display: none;">
            <h3>💳 Credit Information</h3>
            <div class="form-row">
                <div class="form-group">
                    <label for="credit_limit">Credit Limit</label>
                    <input type="number" name="credit_limit" id="credit_limit" step="0.01" value="<?php echo $ledger_data['credit_limit']; ?>">
                </div>
                <div class="form-group">
                    <label for="credit_days">Credit Days</label>
                    <input type="number" name="credit_days" id="credit_days" value="<?php echo $ledger_data['credit_days']; ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="default_credit_period">Default Credit Period</label>
                    <input type="number" name="default_credit_period" id="default_credit_period" value="<?php echo $ledger_data['default_credit_period']; ?>">
                </div>
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="maintain_bill_wise" value="Yes" <?php echo ($ledger_data['maintain_bill_wise'] == 'Yes') ? 'checked' : ''; ?>>
                        Maintain Bill Wise
                    </label>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="check_credit_days_voucher" value="Yes" <?php echo ($ledger_data['check_credit_days_voucher'] == 'Yes') ? 'checked' : ''; ?>>
                        Check Credit Days in Voucher
                    </label>
                </div>
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="cost_centres_applicable" value="Yes" <?php echo ($ledger_data['cost_centres_applicable'] == 'Yes') ? 'checked' : ''; ?>>
                        Cost Centres Applicable
                    </label>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="provide_bank_details" value="Yes" <?php echo ($ledger_data['provide_bank_details'] == 'Yes') ? 'checked' : ''; ?>>
                        Provide Bank Details
                    </label>
                </div>
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="set_alter_gst_details" value="Yes" <?php echo ($ledger_data['set_alter_gst_details'] == 'Yes') ? 'checked' : ''; ?>>
                        Set/Alter GST Details
                    </label>
                </div>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" name="updateledger" class="btn-primary">💾 Update Ledger</button>
            <button type="button" class="btn-secondary" onclick="window.location.href='view-ledgers.php'">❌ Cancel</button>
        </div>
    </form>
</div>

<script>
function handleGroupChange() {
    const groupSelect = document.getElementById('group_id');
    const selectedOption = groupSelect.options[groupSelect.selectedIndex];
    const groupName = selectedOption.getAttribute('data-name');
    const groupType = selectedOption.getAttribute('data-type');
    
    const gstSection = document.getElementById('gstSection');
    const taxSection = document.getElementById('taxSection');
    const bankSection = document.getElementById('bankSection');
    const creditSection = document.getElementById('creditSection');
    
    if (groupName && (groupName.toLowerCase().includes('creditor') || groupName.toLowerCase().includes('debtor'))) {
        gstSection.style.display = 'block';
    } else {
        gstSection.style.display = 'none';
    }
    
    if (groupType === 'Liability' || groupType === 'Asset') {
        taxSection.style.display = 'block';
    } else {
        taxSection.style.display = 'none';
    }
    
    if (groupName && groupName.toLowerCase().includes('bank')) {
        bankSection.style.display = 'block';
    } else {
        bankSection.style.display = 'none';
    }
    
    if (groupType === 'Liability' || (groupName && (groupName.toLowerCase().includes('creditor') || groupName.toLowerCase().includes('debtor')))) {
        creditSection.style.display = 'block';
    } else {
        creditSection.style.display = 'none';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    handleGroupChange();
});
</script>
<?php
include_once('./section/foot.php');
?>