<?php
include_once("./includes/dbconfig.php");

// Generate next voucher number
function getNextVoucherNo($con) {
    $query = "SELECT voucher_no FROM receipt_vouchers WHERE voucher_no LIKE 'RV-" . date('Y') . "-%' ORDER BY id DESC LIMIT 1";
    $result = mysqli_query($con, $query);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        $lastNo = $row['voucher_no'];
        $parts = explode('-', $lastNo);
        $nextNo = intval($parts[2]) + 1;
        return 'RV-' . date('Y') . '-' . str_pad($nextNo, 3, '0', STR_PAD_LEFT);
    } else {
        return 'RV-' . date('Y') . '-001';
    }
}

$voucher_no = getNextVoucherNo($con);
$message = '';
$error = '';

// Handle form submission
if ($_POST) {
    $voucher_date = mysqli_real_escape_string($con, $_POST['voucher_date']);
    $customer_id = !empty($_POST['customer_id']) ? intval($_POST['customer_id']) : NULL;
    $cash_bank_ledger_id = intval($_POST['cash_bank_ledger_id']);
    $reference_no = mysqli_real_escape_string($con, $_POST['reference_no']);
    $narration = mysqli_real_escape_string($con, $_POST['narration']);
    $detail_ledgers = $_POST['detail_ledger'] ?? [];
    $detail_amounts = $_POST['detail_amount'] ?? [];
    $detail_descriptions = $_POST['detail_description'] ?? [];
    
    // Calculate total amount
    $total_amount = 0;
    for ($i = 0; $i < count($detail_amounts); $i++) {
        if (!empty($detail_amounts[$i])) {
            $total_amount += floatval($detail_amounts[$i]);
        }
    }
    
    if ($total_amount > 0) {
        mysqli_begin_transaction($con);
        
        try {
            // Insert main voucher
            $voucher_query = "INSERT INTO receipt_vouchers (voucher_no, voucher_date, customer_id, cash_bank_ledger_id, reference_no, total_amount, narration) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($con, $voucher_query);
            mysqli_stmt_bind_param($stmt, "ssiisds", $voucher_no, $voucher_date, $customer_id, $cash_bank_ledger_id, $reference_no, $total_amount, $narration);
            
            if (mysqli_stmt_execute($stmt)) {
                $voucher_id = mysqli_insert_id($con);
                
                // Insert detail lines
                for ($i = 0; $i < count($detail_amounts); $i++) {
                    if (!empty($detail_amounts[$i]) && !empty($detail_ledgers[$i])) {
                        $detail_query = "INSERT INTO receipt_voucher_details (receipt_voucher_id, ledger_id, description, amount, type) VALUES (?, ?, ?, ?, 'Cr')";
                        $detail_stmt = mysqli_prepare($con, $detail_query);
                        mysqli_stmt_bind_param($detail_stmt, "iisd", $voucher_id, $detail_ledgers[$i], $detail_descriptions[$i], $detail_amounts[$i]);
                        mysqli_stmt_execute($detail_stmt);
                        mysqli_stmt_close($detail_stmt);
                    }
                }
                
                mysqli_commit($con);
                $message = "Receipt voucher created successfully!";
                $voucher_no = getNextVoucherNo($con); // Get next voucher number for new entry
            } else {
                mysqli_rollback($con);
                $error = "Error creating voucher: " . mysqli_error($con);
            }
            
            mysqli_stmt_close($stmt);
        } catch (Exception $e) {
            mysqli_rollback($con);
            $error = "Transaction failed: " . $e->getMessage();
        }
    } else {
        $error = "Please add at least one detail line with amount.";
    }
}

// Fetch customers for dropdown
$customers_query = "SELECT id, customer_code, CONCAT(firstname, ' ', lastname) as customer_name FROM customers WHERE status = 'Enable' ORDER BY firstname";
$customers_result = mysqli_query($con, $customers_query);

// Fetch only cash/bank accounts from ledgers
$cash_bank_query = "SELECT l.id, l.ledger_name FROM ledgers l 
                    JOIN groups g ON l.group_id = g.id 
                    WHERE g.group_name IN ('Cash-in-Hand', 'Bank Accounts') 
                    AND l.status = 'Enable' 
                    ORDER BY l.ledger_name";
$cash_bank_result = mysqli_query($con, $cash_bank_query);

// Fetch all ledgers for detail lines (excluding cash/bank accounts)
$ledgers_query = "SELECT l.id, l.ledger_name, g.group_name FROM ledgers l 
                  JOIN groups g ON l.group_id = g.id 
                  WHERE l.status = 'Enable' 
                  AND g.group_name NOT IN ('Cash-in-Hand', 'Bank Accounts')
                  ORDER BY g.group_name, l.ledger_name";
$ledgers_result = mysqli_query($con, $ledgers_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Receipt Voucher</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f5f5f5;
        }
        
        .header {
            background: linear-gradient(to right, #4a90e2, #357abd);
            color: white;
            padding: 8px 15px;
            font-size: 12px;
            border-bottom: 1px solid #ccc;
        }
        
        .breadcrumb {
            font-size: 11px;
            margin-bottom: 5px;
        }
        
        .title {
            font-size: 14px;
            font-weight: bold;
        }
        
        .container {
            background: white;
            margin: 0;
            padding: 15px;
            border: 1px solid #ccc;
        }
        
        .form-section {
            border: 1px solid #ddd;
            margin-bottom: 15px;
            background: #fafafa;
        }
        
        .section-header {
            background: #e8e8e8;
            padding: 8px 12px;
            border-bottom: 1px solid #ddd;
            font-weight: bold;
            font-size: 12px;
        }
        
        .section-content {
            padding: 12px;
        }
        
        .form-row {
            display: flex;
            gap: 15px;
            margin-bottom: 10px;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .form-group {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .form-group label {
            font-size: 11px;
            font-weight: bold;
            min-width: 80px;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            font-size: 11px;
            padding: 4px 6px;
            border: 1px solid #ccc;
            border-radius: 2px;
        }
        
        .form-group input[type="date"] {
            width: 120px;
        }
        
        .form-group select {
            min-width: 180px;
        }
        
        .form-group input[type="text"] {
            width: 150px;
        }
        
        .form-group input.amount {
            width: 100px;
            text-align: right;
        }
        
        .form-group textarea {
            width: 300px;
            height: 60px;
            resize: vertical;
        }
        
        .details-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
        }
        
        .details-table th,
        .details-table td {
            border: 1px solid #ccc;
            padding: 6px 8px;
            text-align: left;
        }
        
        .details-table th {
            background: #e8e8e8;
            font-weight: bold;
        }
        
        .details-table select {
            width: 100%;
            font-size: 11px;
            padding: 2px;
            border: 1px solid #ccc;
        }
        
        .details-table input[type="text"] {
            width: 100%;
            font-size: 11px;
            padding: 2px 4px;
            border: 1px solid #ccc;
        }
        
        .details-table input.amount {
            text-align: right;
        }
        
        .btn {
            padding: 6px 15px;
            margin: 5px 5px 5px 0;
            border: 1px solid #999;
            background: #f0f0f0;
            cursor: pointer;
            font-size: 11px;
            border-radius: 2px;
        }
        
        .btn:hover {
            background: #e0e0e0;
        }
        
        .btn-primary {
            background: #4a90e2;
            color: white;
            border-color: #357abd;
        }
        
        .btn-primary:hover {
            background: #357abd;
        }
        
        .btn-success {
            background: #28a745;
            color: white;
            border-color: #1e7e34;
        }
        
        .btn-success:hover {
            background: #1e7e34;
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
            border-color: #c82333;
        }
        
        .btn-danger:hover {
            background: #c82333;
        }
        
        .message {
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 3px;
        }
        
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .close-btn {
            position: absolute;
            top: 5px;
            right: 10px;
            background: none;
            border: none;
            color: white;
            font-size: 16px;
            cursor: pointer;
            padding: 2px 6px;
        }
        
        .close-btn:hover {
            background: rgba(255,255,255,0.2);
            border-radius: 2px;
        }
        
        .header-container {
            position: relative;
        }
        
        .total-display {
            font-weight: bold;
            color: #2c5282;
            font-size: 12px;
            margin-top: 5px;
        }
        
        .required {
            color: red;
        }
    </style>
</head>
<body>
    <div class="header-container">
        <div class="header">
            <div class="breadcrumb">Transaction -> Cash/Bank Receipt -> Add Voucher</div>
            <div class="title">Add Receipt Voucher</div>
        </div>
        <button class="close-btn" onclick="window.location.href='receipt_vouchers.php'" title="Close">×</button>
    </div>

    <div class="container">
        <?php if ($message): ?>
            <div class="message success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="message error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="" id="voucherForm">
            <div class="form-section">
                <div class="section-header">Voucher Information</div>
                <div class="section-content">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Voucher No: <span class="required">*</span></label>
                            <input type="text" name="voucher_no" value="<?php echo htmlspecialchars($voucher_no); ?>" readonly>
                        </div>
                        
                        <div class="form-group">
                            <label>Date: <span class="required">*</span></label>
                            <input type="date" name="voucher_date" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Cash/Bank A/c: <span class="required">*</span></label>
                            <select name="cash_bank_ledger_id" required>
                                <option value="">Select Cash/Bank Account</option>
                                <?php 
                                if ($cash_bank_result && mysqli_num_rows($cash_bank_result) > 0) {
                                    mysqli_data_seek($cash_bank_result, 0);
                                    while ($account = mysqli_fetch_assoc($cash_bank_result)): ?>
                                        <option value="<?php echo $account['id']; ?>">
                                            <?php echo htmlspecialchars($account['ledger_name']); ?>
                                        </option>
                                    <?php endwhile;
                                } ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Customer/Party:</label>
                            <select name="customer_id">
                                <option value="">Walk-in Customer</option>
                                <?php 
                                if ($customers_result && mysqli_num_rows($customers_result) > 0) {
                                    mysqli_data_seek($customers_result, 0);
                                    while ($customer = mysqli_fetch_assoc($customers_result)): ?>
                                        <option value="<?php echo $customer['id']; ?>">
                                            <?php echo htmlspecialchars($customer['customer_name']); ?>
                                        </option>
                                    <?php endwhile;
                                } ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Reference No:</label>
                            <input type="text" name="reference_no" placeholder="Cheque/UPI/NEFT Reference">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Narration:</label>
                            <textarea name="narration" placeholder="Description of the transaction"></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <div class="section-header">
                    Receipt Details
                    <button type="button" class="btn btn-success" onclick="addDetailRow()" style="float: right; margin-top: -3px;">Add Line</button>
                </div>
                <div class="section-content">
                    <table class="details-table" id="detailsTable">
                        <thead>
                            <tr>
                                <th style="width: 35%;">Ledger Account <span class="required">*</span></th>
                                <th style="width: 35%;">Description</th>
                                <th style="width: 20%;">Amount <span class="required">*</span></th>
                                <th style="width: 10%;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>
                                    <select name="detail_ledger[]" required>
                                        <option value="">Select Ledger</option>
                                        <?php 
                                        if ($ledgers_result && mysqli_num_rows($ledgers_result) > 0) {
                                            $current_group = '';
                                            mysqli_data_seek($ledgers_result, 0);
                                            while ($ledger = mysqli_fetch_assoc($ledgers_result)): 
                                                if ($current_group != $ledger['group_name']) {
                                                    if ($current_group != '') echo '</optgroup>';
                                                    echo '<optgroup label="' . htmlspecialchars($ledger['group_name']) . '">';
                                                    $current_group = $ledger['group_name'];
                                                }
                                                ?>
                                                <option value="<?php echo $ledger['id']; ?>">
                                                    <?php echo htmlspecialchars($ledger['ledger_name']); ?>
                                                </option>
                                            <?php endwhile; 
                                            if ($current_group != '') echo '</optgroup>';
                                        } ?>
                                    </select>
                                </td>
                                <td>
                                    <input type="text" name="detail_description[]" placeholder="Description">
                                </td>
                                <td>
                                    <input type="number" name="detail_amount[]" class="amount" step="0.01" placeholder="0.00" oninput="calculateTotal()" required>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-danger" onclick="removeDetailRow(this)">Remove</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="total-display" id="totalDisplay">Total Amount: ₹0.00</div>
                </div>
            </div>

            <div style="text-align: center; padding: 10px;">
                <button type="submit" class="btn btn-primary">Save Receipt Voucher</button>
                <button type="button" class="btn" onclick="window.location.href='receipt_vouchers.php'">Cancel</button>
                <button type="reset" class="btn" onclick="resetForm()">Reset</button>
            </div>
        </form>
    </div>

    <script>
        // Ledger options HTML for dynamic rows
        let ledgerOptionsHTML = '';
        <?php 
        if ($ledgers_result && mysqli_num_rows($ledgers_result) > 0) {
            mysqli_data_seek($ledgers_result, 0);
            $current_group = '';
            echo "ledgerOptionsHTML = '<option value=\"\">Select Ledger</option>';";
            while ($ledger = mysqli_fetch_assoc($ledgers_result)): 
                if ($current_group != $ledger['group_name']) {
                    if ($current_group != '') echo "ledgerOptionsHTML += '</optgroup>';";
                    echo "ledgerOptionsHTML += '<optgroup label=\"" . addslashes($ledger['group_name']) . "\">';";
                    $current_group = $ledger['group_name'];
                }
                echo "ledgerOptionsHTML += '<option value=\"" . $ledger['id'] . "\">" . addslashes($ledger['ledger_name']) . "</option>';";
            endwhile; 
            if ($current_group != '') echo "ledgerOptionsHTML += '</optgroup>';";
        } ?>

        function addDetailRow() {
            const tbody = document.querySelector('#detailsTable tbody');
            const newRow = document.createElement('tr');
            
            newRow.innerHTML = `
                <td>
                    <select name="detail_ledger[]" required>
                        ${ledgerOptionsHTML}
                    </select>
                </td>
                <td>
                    <input type="text" name="detail_description[]" placeholder="Description">
                </td>
                <td>
                    <input type="number" name="detail_amount[]" class="amount" step="0.01" placeholder="0.00" oninput="calculateTotal()" required>
                </td>
                <td>
                    <button type="button" class="btn btn-danger" onclick="removeDetailRow(this)">Remove</button>
                </td>
            `;
            
            tbody.appendChild(newRow);
        }

        function removeDetailRow(button) {
            const row = button.closest('tr');
            const tbody = row.parentNode;
            
            // Don't remove if it's the only row
            if (tbody.children.length > 1) {
                row.remove();
                calculateTotal();
            } else {
                alert('At least one detail line is required.');
            }
        }

        function calculateTotal() {
            const amounts = document.querySelectorAll('input[name="detail_amount[]"]');
            let total = 0;
            
            amounts.forEach(input => {
                const value = parseFloat(input.value) || 0;
                total += value;
            });
            
            document.getElementById('totalDisplay').textContent = 'Total Amount: ₹' + total.toFixed(2);
        }

        function resetForm() {
            document.getElementById('voucherForm').reset();
            
            // Keep only one detail row
            const tbody = document.querySelector('#detailsTable tbody');
            while (tbody.children.length > 1) {
                tbody.removeChild(tbody.lastChild);
            }
            
            calculateTotal();
        }

        // Validate form before submission
        document.getElementById('voucherForm').addEventListener('submit', function(e) {
            const amounts = document.querySelectorAll('input[name="detail_amount[]"]');
            let total = 0;
            let hasValidAmount = false;
            
            amounts.forEach(input => {
                const value = parseFloat(input.value) || 0;
                if (value > 0) {
                    hasValidAmount = true;
                    total += value;
                }
            });
            
            if (!hasValidAmount) {
                e.preventDefault();
                alert('Please enter at least one amount greater than 0.');
                return false;
            }
            
            // Confirm submission
            if (!confirm('Are you sure you want to save this receipt voucher for ₹' + total.toFixed(2) + '?')) {
                e.preventDefault();
                return false;
            }
        });

        // Calculate total on page load
        document.addEventListener('DOMContentLoaded', function() {
            calculateTotal();
        });
    </script>
</body>
</html>