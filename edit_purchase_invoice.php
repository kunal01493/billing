<?php
include_once("./includes/dbconfig.php");
include_once("./section/hading.php");

$invoice_id = intval($_GET['id']);

$invoice_query = "SELECT pi.*, l.ledger_name as supplier_name, pa.ledger_name as purchase_account_name 
                  FROM purchase_invoices pi
                  LEFT JOIN ledgers l ON pi.supplier_id = l.id
                  LEFT JOIN ledgers pa ON pi.purchase_account_id = pa.id
                  WHERE pi.id = '$invoice_id' AND pi.status = 'Active'";
$invoice_result = mysqli_query($con, $invoice_query);
$invoice = mysqli_fetch_assoc($invoice_result);

if (!$invoice) {
    echo "<script>alert('Invoice not found'); window.location.href = 'view_purchase_invoice.php';</script>";
    exit;
}

$items_query = "SELECT pii.*, p.product_name 
                FROM purchase_invoice_items pii
                LEFT JOIN products p ON pii.product_id = p.id
                WHERE pii.invoice_id = '$invoice_id'
                ORDER BY pii.id";
$items_result = mysqli_query($con, $items_query);
$invoice_items = [];
if ($items_result) {
    while ($row = mysqli_fetch_assoc($items_result)) {
        $invoice_items[] = $row;
    }
}

$suppliers_query = "SELECT l.id, l.ledger_name, l.gstin_uin, l.address, l.city, l.state 
                    FROM ledgers l
                    LEFT JOIN groups g ON l.group_id = g.id 
                    WHERE l.status = 'Active' 
                    AND (g.group_name LIKE '%Sundry Creditors%' 
                         OR g.group_name LIKE '%Creditor%'
                         OR l.ledger_name LIKE '%Supplier%' 
                         OR l.ledger_name LIKE '%Sundry Creditor%' 
                         OR l.ledger_name LIKE '%Vendor%'
                         OR l.ledger_name LIKE '%Purchase%'
                         OR l.ledger_name LIKE '%Dealer%'
                         OR l.ledger_name LIKE '%Wholesaler%'
                         OR l.ledger_name LIKE '%Trader%') 
                    ORDER BY l.ledger_name";
$suppliers_result = mysqli_query($con, $suppliers_query);
$suppliers = [];
if ($suppliers_result) {
    while ($row = mysqli_fetch_assoc($suppliers_result)) {
        $suppliers[] = $row;
    }
}

if (empty($suppliers)) {
    $suppliers_query = "SELECT l.id, l.ledger_name, l.gstin_uin, l.address, l.city, l.state 
                        FROM ledgers l
                        LEFT JOIN groups g ON l.group_id = g.id 
                        WHERE l.status = 'Active' 
                        AND g.group_type = 'Liability'
                        ORDER BY l.ledger_name";
    $suppliers_result = mysqli_query($con, $suppliers_query);
    if ($suppliers_result) {
        while ($row = mysqli_fetch_assoc($suppliers_result)) {
            $suppliers[] = $row;
        }
    }
}

$products_query = "SELECT id, product_name, hsn_sac_code, gst_rate, purchase_rate, unit_id 
                   FROM products 
                   WHERE status = 'Enable' 
                   ORDER BY product_name";
$products_result = mysqli_query($con, $products_query);
$products = [];
if ($products_result) {
    while ($row = mysqli_fetch_assoc($products_result)) {
        $products[] = $row;
    }
}

$purchase_accounts_query = "SELECT l.id, l.ledger_name 
                           FROM ledgers l
                           LEFT JOIN groups g ON l.group_id = g.id 
                           WHERE l.status = 'Active' 
                           AND (g.group_name LIKE '%Purchase%' 
                                OR l.ledger_name LIKE '%Purchase%'
                                OR g.group_type = 'Expense') 
                           ORDER BY l.ledger_name";
$purchase_accounts_result = mysqli_query($con, $purchase_accounts_query);
$purchase_accounts = [];
if ($purchase_accounts_result) {
    while ($row = mysqli_fetch_assoc($purchase_accounts_result)) {
        $purchase_accounts[] = $row;
    }
}
?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
<body class="bg-light">
    <div class="container-fluid py-4">
        <div class="row justify-content-center">
            <div class="col-12 col-xl-10">
                <div class="card">
                    <div class="invoice-header">
                        <div class="row align-items-center">
                            <div class="col">
                                <h3 class="mb-1"><i class="fas fa-edit me-2"></i>Edit Purchase Invoice</h3>
                                <p class="mb-0 opacity-75">Kc Enterprises</p>
                            </div>
                            <div class="col-auto">
                                <span class="badge bg-light text-dark fs-6"><?php echo date('d-M-Y'); ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="card-body p-4">
                        <form method="POST" id="purchaseInvoiceForm" action="action/process-invoice-purchase.php">
                            <input type="hidden" name="action" value="edit">
                            <input type="hidden" name="invoice_id" value="<?php echo $invoice_id; ?>">
                            
                            <div class="row mb-4">
                                <div class="col-md-4">
                                    <label class="form-label">Bill No.</label>
                                    <input type="text" class="form-control" name="bill_no" placeholder="Supplier Bill No." value="<?php echo htmlspecialchars($invoice['bill_no']); ?>" required>
                                    <input type="hidden" name="original_bill_no" value="<?php echo htmlspecialchars($invoice['bill_no']); ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Bill Date</label>
                                    <input type="date" class="form-control" name="bill_date" value="<?php echo $invoice['bill_date']; ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Due Date</label>
                                    <input type="date" class="form-control" name="due_date" value="<?php echo $invoice['due_date']; ?>" required>
                                </div>
                            </div>

                            <div class="row mb-4">
                                <div class="col-md-4">
                                    <label class="form-label">Supplier</label>
                                    <select class="form-select" name="supplier_id" required id="supplierSelect">
                                        <option value="">Select Supplier</option>
                                        <?php if (!empty($suppliers)): ?>
                                        <?php foreach ($suppliers as $supplier): ?>
                                        <option value="<?php echo $supplier['id']; ?>" 
                                            data-gstin="<?php echo htmlspecialchars($supplier['gstin_uin']); ?>"
                                            data-address="<?php echo htmlspecialchars($supplier['address']); ?>"
                                            data-city="<?php echo htmlspecialchars($supplier['city']); ?>"
                                            data-state="<?php echo htmlspecialchars($supplier['state']); ?>"
                                            <?php echo ($supplier['id'] == $invoice['supplier_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($supplier['ledger_name']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                        <?php else: ?>
                                        <option value="" disabled>No suppliers found - Please add suppliers first</option>
                                        <?php endif; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Purchase Account</label>
                                    <select class="form-select" name="purchase_account_id" required>
                                        <option value="">Select Purchase Account</option>
                                        <?php if (!empty($purchase_accounts)): ?>
                                        <?php foreach ($purchase_accounts as $account): ?>
                                        <option value="<?php echo $account['id']; ?>" <?php echo ($account['id'] == $invoice['purchase_account_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($account['ledger_name']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                        <?php else: ?>
                                        <option value="" disabled>No purchase accounts found</option>
                                        <?php endif; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Reference</label>
                                    <input type="text" class="form-control" name="reference" placeholder="Reference No." value="<?php echo htmlspecialchars($invoice['reference_no']); ?>">
                                </div>
                            </div>

                            <div class="row mb-4">
                                <div class="col-md-12">
                                    <label class="form-label">Narration</label>
                                    <input type="text" class="form-control" name="narration" placeholder="Purchase details" value="<?php echo htmlspecialchars($invoice['narration']); ?>">
                                </div>
                            </div>

                            <div class="card mb-4">
                                <div class="card-header bg-light">
                                    <h5 class="mb-0"><i class="fas fa-box me-2"></i>Invoice Items</h5>
                                </div>
                                <div class="card-body">
                                    <div id="itemsContainer">
                                        <?php foreach ($invoice_items as $index => $item): ?>
                                        <div class="item-row" data-index="<?php echo $index; ?>">
                                            <div class="row">
                                                <div class="col-md-4">
                                                    <label class="form-label">Product</label>
                                                    <select class="form-select product-select" name="products[]" required>
                                                        <option value="">Select Product</option>
                                                        <?php foreach ($products as $product): ?>
                                                        <option value="<?php echo $product['id']; ?>"
                                                            data-rate="<?php echo $product['purchase_rate']; ?>"
                                                            data-gst-rate="<?php echo $product['gst_rate']; ?>"
                                                            data-hsn="<?php echo $product['hsn_sac_code']; ?>"
                                                            <?php echo ($product['id'] == $item['product_id']) ? 'selected' : ''; ?>>
                                                            <?php echo htmlspecialchars($product['product_name']); ?>
                                                        </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="col-md-2">
                                                    <label class="form-label">Quantity</label>
                                                    <input type="number" class="form-control quantity-input" name="quantities[]" step="0.01" min="0" value="<?php echo $item['quantity']; ?>" required>
                                                </div>
                                                <div class="col-md-2">
                                                    <label class="form-label">Rate</label>
                                                    <input type="number" class="form-control rate-input" name="rates[]" step="0.01" min="0" value="<?php echo $item['rate']; ?>" required>
                                                </div>
                                                <div class="col-md-2">
                                                    <label class="form-label">Amount</label>
                                                    <input type="number" class="form-control amount-input" name="amounts[]" step="0.01" value="<?php echo $item['amount']; ?>" readonly>
                                                </div>
                                                <div class="col-md-1">
                                                    <label class="form-label">GST%</label>
                                                    <input type="number" class="form-control gst-rate-input" name="gst_rates[]" step="0.01" value="<?php echo $item['gst_rate']; ?>" readonly>
                                                </div>
                                                <div class="col-md-1">
                                                    <label class="form-label">&nbsp;</label>
                                                    <button type="button" class="btn btn-danger w-100 remove-item">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                    <input type="hidden" class="item-gst-amount" name="item_gst_amounts[]" value="<?php echo ($item['amount'] * $item['gst_rate']) / 100; ?>">
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <button type="button" class="btn btn-success mt-3" id="addItem">
                                        <i class="fas fa-plus me-2"></i>Add Item
                                    </button>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-8"></div>
                                <div class="col-md-4">
                                    <div class="card">
                                        <div class="card-body">
                                            <div class="row mb-2">
                                                <div class="col-6">Subtotal:</div>
                                                <div class="col-6 text-end">
                                                    <span id="subtotalDisplay"><?php echo number_format($invoice['subtotal'], 2); ?></span>
                                                    <input type="hidden" name="subtotal" id="subtotalInput" value="<?php echo $invoice['subtotal']; ?>">
                                                </div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-6">
                                                    <label class="form-label mb-0">Discount:</label>
                                                </div>
                                                <div class="col-6">
                                                    <input type="number" class="form-control form-control-sm" name="discount_amount" id="discountInput" step="0.01" min="0" value="<?php echo $invoice['discount_amount']; ?>">
                                                </div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-6">
                                                    <label class="form-label mb-0">Freight:</label>
                                                </div>
                                                <div class="col-6">
                                                    <input type="number" class="form-control form-control-sm" name="freight_amount" id="freightInput" step="0.01" min="0" value="<?php echo $invoice['freight_amount']; ?>">
                                                </div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-6">SGST (9%):</div>
                                                <div class="col-6 text-end">
                                                    <span id="sgstDisplay"><?php echo number_format(($invoice['subtotal'] - $invoice['discount_amount'] + $invoice['freight_amount']) * 0.09, 2); ?></span>
                                                    <input type="hidden" name="sgst_amount" id="sgstInput" value="<?php echo ($invoice['subtotal'] - $invoice['discount_amount'] + $invoice['freight_amount']) * 0.09; ?>">
                                                </div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-6">CGST (9%):</div>
                                                <div class="col-6 text-end">
                                                    <span id="cgstDisplay"><?php echo number_format(($invoice['subtotal'] - $invoice['discount_amount'] + $invoice['freight_amount']) * 0.09, 2); ?></span>
                                                    <input type="hidden" name="cgst_amount" id="cgstInput" value="<?php echo ($invoice['subtotal'] - $invoice['discount_amount'] + $invoice['freight_amount']) * 0.09; ?>">
                                                </div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-6">IGST:</div>
                                                <div class="col-6 text-end">
                                                    <span id="igstDisplay">0.00</span>
                                                    <input type="hidden" name="igst_amount" id="igstInput" value="0">
                                                </div>
                                            </div>
                                            <hr>
                                            <div class="row">
                                                <div class="col-6"><strong>Total:</strong></div>
                                                <div class="col-6 text-end">
                                                    <strong><span id="totalDisplay"><?php echo number_format($invoice['total_amount'], 2); ?></span></strong>
                                                    <input type="hidden" name="total_amount" id="totalInput" value="<?php echo $invoice['total_amount']; ?>">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="text-end mt-4">
                                <a href="view_purchase_invoice.php" class="btn btn-secondary me-2">
                                    <i class="fas fa-arrow-left me-2"></i>Back
                                  </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Update Invoice
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Fixed JavaScript code for purchase invoice calculations
// Replace the existing script section in your PHP file with this improved version

let itemIndex = <?php echo count($invoice_items); ?>;

// FIXED: Duplicate bill number validation
function checkDuplicateBillNo() {
    const supplierSelect = document.getElementById('supplierSelect');
    const billNoInput = document.querySelector('input[name="bill_no"]');
    const originalBillNo = document.querySelector('input[name="original_bill_no"]').value;
    
    if (!supplierSelect.value || !billNoInput.value.trim()) {
        return;
    }
    
    // If bill number is same as original, no need to check
    if (billNoInput.value.trim() === originalBillNo) {
        billNoInput.style.borderColor = '';
        billNoInput.style.backgroundColor = '';
        const errorMsg = billNoInput.parentNode.querySelector('.duplicate-error');
        if (errorMsg) {
            errorMsg.remove();
        }
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'check_duplicate_bill');
    formData.append('supplier_id', supplierSelect.value);
    formData.append('bill_no', billNoInput.value.trim());
    formData.append('exclude_invoice_id', <?php echo $invoice_id; ?>);
    
    fetch('action/check_duplicate_bill.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        const billNoInput = document.querySelector('input[name="bill_no"]');
        
        if (data.exists) {
            billNoInput.style.borderColor = '#dc3545';
            billNoInput.style.backgroundColor = '#f8d7da';
            
            let errorMsg = billNoInput.parentNode.querySelector('.duplicate-error');
            if (!errorMsg) {
                errorMsg = document.createElement('div');
                errorMsg.className = 'duplicate-error text-danger small mt-1';
                billNoInput.parentNode.appendChild(errorMsg);
            }
            errorMsg.textContent = 'This bill number already exists for this supplier';
            
        } else {
            billNoInput.style.borderColor = '#28a745';
            billNoInput.style.backgroundColor = '#d4edda';
            
            const errorMsg = billNoInput.parentNode.querySelector('.duplicate-error');
            if (errorMsg) {
                errorMsg.remove();
            }
        }
    })
    .catch(error => {
        console.error('Error checking duplicate bill:', error);
    });
}

// Enhanced form validation
function validateFormEnhanced() {
    const supplierSelect = document.getElementById('supplierSelect');
    if (!supplierSelect || !supplierSelect.value) {
        alert('Please select a supplier.');
        if (supplierSelect) supplierSelect.focus();
        return false;
    }

    const purchaseAccountSelect = document.querySelector('select[name="purchase_account_id"]');
    if (!purchaseAccountSelect || !purchaseAccountSelect.value) {
        alert('Please select a purchase account.');
        if (purchaseAccountSelect) purchaseAccountSelect.focus();
        return false;
    }

    const billNoInput = document.querySelector('input[name="bill_no"]');
    if (!billNoInput || !billNoInput.value.trim()) {
        alert('Please enter a bill number.');
        if (billNoInput) billNoInput.focus();
        return false;
    }

    // Check for duplicate bill number error
    const duplicateError = billNoInput.parentNode.querySelector('.duplicate-error');
    if (duplicateError) {
        alert('Please resolve the duplicate bill number issue before submitting.');
        billNoInput.focus();
        return false;
    }

    const billDateInput = document.querySelector('input[name="bill_date"]');
    if (!billDateInput || !billDateInput.value) {
        alert('Please select a bill date.');
        if (billDateInput) billDateInput.focus();
        return false;
    }

    const dueDateInput = document.querySelector('input[name="due_date"]');
    if (!dueDateInput || !dueDateInput.value) {
        alert('Please select a due date.');
        if (dueDateInput) dueDateInput.focus();
        return false;
    }

    // Validate due date is not before bill date
    if (new Date(dueDateInput.value) < new Date(billDateInput.value)) {
        alert('Due date cannot be before bill date.');
        dueDateInput.focus();
        return false;
    }

    // Validate at least one item exists with valid data
    const itemRows = document.querySelectorAll('.item-row');
    let hasValidItems = false;

    for (let i = 0; i < itemRows.length; i++) {
        const row = itemRows[i];
        const productSelect = row.querySelector('.product-select');
        const quantityInput = row.querySelector('.quantity-input');
        const rateInput = row.querySelector('.rate-input');

        if (productSelect && productSelect.value) {
            const quantity = parseFloat(quantityInput.value) || 0;
            const rate = parseFloat(rateInput.value) || 0;

            if (quantity <= 0) {
                alert(`Please enter a valid quantity for item ${i + 1}.`);
                quantityInput.focus();
                return false;
            }

            if (rate <= 0) {
                alert(`Please enter a valid rate for item ${i + 1}.`);
                rateInput.focus();
                return false;
            }

            hasValidItems = true;
        }
    }

    if (!hasValidItems) {
        alert('Please add at least one item with valid product, quantity, and rate.');
        return false;
    }

    const totalInput = document.getElementById('totalInput');
    const totalAmount = parseFloat(totalInput.value) || 0;
    if (totalAmount <= 0) {
        alert('Total amount must be greater than 0.');
        return false;
    }

    return true;
}

// FIXED: Add new item functionality
document.getElementById('addItem').addEventListener('click', function() {
    itemIndex++;
    const container = document.getElementById('itemsContainer');
    const firstRow = container.querySelector('.item-row');
    const newRow = firstRow.cloneNode(true);

    // Update the row index
    newRow.setAttribute('data-index', itemIndex);
    
    // Reset all input values in the new row
    newRow.querySelectorAll('input, select').forEach(input => {
        if (input.type === 'number') {
            input.value = input.classList.contains('quantity-input') ? '1' : '0';
        } else if (input.tagName === 'SELECT') {
            input.selectedIndex = 0; // Reset to first option (usually "Select Product")
        } else {
            input.value = '';
        }
        
        // Ensure readonly fields stay readonly
        if (input.classList.contains('amount-input') || 
            input.classList.contains('gst-rate-input') ||
            input.classList.contains('item-gst-amount')) {
            input.readOnly = true;
        }
    });

    container.appendChild(newRow);
    attachEventListeners(newRow); // FIXED: Attach events to new row
    calculateTotals(); // FIXED: Recalculate totals after adding item
});

// FIXED: Remove item functionality
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('remove-item') || e.target.closest('.remove-item')) {
        const rows = document.querySelectorAll('.item-row');
        if (rows.length > 1) {
            if (confirm('Are you sure you want to remove this item?')) {
                e.target.closest('.item-row').remove();
                calculateTotals(); // FIXED: Recalculate after removal
            }
        } else {
            alert('At least one item row is required.');
        }
    }
});

// FIXED: Attach event listeners to item rows
function attachEventListeners(row) {
    const productSelect = row.querySelector('.product-select');
    const quantityInput = row.querySelector('.quantity-input');
    const rateInput = row.querySelector('.rate-input');

    // FIXED: Product selection event
    productSelect.addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        if (selectedOption.value) {
            const rate = parseFloat(selectedOption.dataset.rate) || 0;
            const gstRate = parseFloat(selectedOption.dataset.gstRate) || 0;
            
            rateInput.value = rate.toFixed(2);
            row.querySelector('.gst-rate-input').value = gstRate.toFixed(2);
            
            calculateItemAmount(row); // FIXED: Calculate amount when product changes
        } else {
            // Reset values when no product selected
            rateInput.value = '0.00';
            row.querySelector('.gst-rate-input').value = '0.00';
            row.querySelector('.amount-input').value = '0.00';
            row.querySelector('.item-gst-amount').value = '0.00';
            calculateTotals(); // FIXED: Recalculate totals
        }
    });

    // FIXED: Quantity input event with proper validation
    quantityInput.addEventListener('input', function() {
        let value = parseFloat(this.value);
        if (isNaN(value) || value < 0) {
            value = 0;
        }
        // REMOVED: Don't force 2 decimal places on input, let user type freely
        calculateItemAmount(row); // FIXED: Calculate on every input
    });
    
    // FIXED: Rate input event with proper validation
    rateInput.addEventListener('input', function() {
        let value = parseFloat(this.value);
        if (isNaN(value) || value < 0) {
            value = 0;
        }
        // REMOVED: Don't force 2 decimal places on input, let user type freely
        calculateItemAmount(row); // FIXED: Calculate on every input
    });
}

// FIXED: Calculate individual item amount and GST
function calculateItemAmount(row) {
    const quantity = parseFloat(row.querySelector('.quantity-input').value) || 0;
    const rate = parseFloat(row.querySelector('.rate-input').value) || 0;
    const gstRate = parseFloat(row.querySelector('.gst-rate-input').value) || 0;
    
    // Calculate base amount
    const amount = quantity * rate;
    
    // Calculate GST on the amount (not included in amount, separate calculation)
    const gstAmount = (amount * gstRate) / 100;

    // Update the display fields
    row.querySelector('.amount-input').value = amount.toFixed(2);
    row.querySelector('.item-gst-amount').value = gstAmount.toFixed(2);

    // FIXED: Always recalculate totals when item amount changes
    calculateTotals();
}

// FIXED: Calculate all totals including discount and freight
function calculateTotals() {
    let subtotal = 0;
    let totalItemGst = 0; // This is item-wise GST (may be different from final GST calculation)

    // Sum up all item amounts
    document.querySelectorAll('.item-row').forEach(row => {
        const amount = parseFloat(row.querySelector('.amount-input').value) || 0;
        const itemGst = parseFloat(row.querySelector('.item-gst-amount').value) || 0;
        
        subtotal += amount;
        totalItemGst += itemGst;
    });

    // Get discount and freight values
    const discount = parseFloat(document.getElementById('discountInput').value) || 0;
    const freight = parseFloat(document.getElementById('freightInput').value) || 0;

    // Calculate taxable amount (subtotal - discount + freight)
    const taxableAmount = subtotal - discount + freight;
    
    // Calculate GST on taxable amount (fixed 18% split as SGST 9% + CGST 9%)
    const sgst = taxableAmount * 0.09;
    const cgst = taxableAmount * 0.09;
    const igst = 0; // Currently set to 0, can be modified based on state logic
    
    // Calculate final total
    const totalTax = sgst + cgst + igst;
    const total = taxableAmount + totalTax;

    // FIXED: Update all display elements
    document.getElementById('subtotalDisplay').textContent = formatCurrency(subtotal);
    document.getElementById('sgstDisplay').textContent = formatCurrency(sgst);
    document.getElementById('cgstDisplay').textContent = formatCurrency(cgst);
    document.getElementById('igstDisplay').textContent = formatCurrency(igst);
    document.getElementById('totalDisplay').textContent = formatCurrency(total);

    // FIXED: Update all hidden input fields for form submission
    document.getElementById('subtotalInput').value = subtotal.toFixed(2);
    document.getElementById('sgstInput').value = sgst.toFixed(2);
    document.getElementById('cgstInput').value = cgst.toFixed(2);
    document.getElementById('igstInput').value = igst.toFixed(2);
    document.getElementById('totalInput').value = total.toFixed(2);
}

// FIXED: Format currency for display
function formatCurrency(amount) {
    return new Intl.NumberFormat('en-IN', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    }).format(amount);
}

// FIXED: Discount input event listener
document.getElementById('discountInput').addEventListener('input', function() {
    let value = parseFloat(this.value);
    if (isNaN(value) || value < 0) {
        value = 0;
        this.value = '0.00';
    }
    calculateTotals(); // FIXED: Recalculate when discount changes
});

// FIXED: Freight input event listener  
document.getElementById('freightInput').addEventListener('input', function() {
    let value = parseFloat(this.value);
    if (isNaN(value) || value < 0) {
        value = 0;
        this.value = '0.00';
    }
    calculateTotals(); // FIXED: Recalculate when freight changes
});

// FIXED: Document ready event with proper initialization
document.addEventListener('DOMContentLoaded', function() {
    const supplierSelect = document.getElementById('supplierSelect');
    const billNoInput = document.querySelector('input[name="bill_no"]');
    
    let billNoTimeout;
    
    // Debounced bill number check to avoid too many API calls
    function debouncedBillCheck() {
        clearTimeout(billNoTimeout);
        billNoTimeout = setTimeout(checkDuplicateBillNo, 500);
    }
    
    // FIXED: Supplier selection event
    if (supplierSelect) {
        supplierSelect.addEventListener('change', function() {
            const billNoInput = document.querySelector('input[name="bill_no"]');
            if (billNoInput) {
                // Reset bill number validation styling
                billNoInput.style.borderColor = '';
                billNoInput.style.backgroundColor = '';
                const errorMsg = billNoInput.parentNode.querySelector('.duplicate-error');
                if (errorMsg) {
                    errorMsg.remove();
                }
            }
            debouncedBillCheck();
        });
    }
    
    // FIXED: Bill number input event
    if (billNoInput) {
        billNoInput.addEventListener('input', debouncedBillCheck);
    }

    // FIXED: Initialize event listeners for all existing item rows
    document.querySelectorAll('.item-row').forEach(row => {
        attachEventListeners(row);
    });

    // FIXED: Calculate initial totals on page load
    calculateTotals();

    // FIXED: Form submission validation
    document.getElementById('purchaseInvoiceForm').addEventListener('submit', function(e) {
        if (!validateFormEnhanced()) {
            e.preventDefault();
            return false;
        }
    });
    
    console.log('Purchase Invoice Edit Form initialized successfully');
});
    </script>

<?php 
include_once('./section/foot.php');
?>
