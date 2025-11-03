    <?php
include_once("./includes/dbconfig.php");
include_once("./section/hading.php");

// Function to get the next invoice number without reserving it
function getNextInvoiceNumber($con) {
    $currentYear = date('Y');
    $prefix = 'INV';
    
    $query = "SELECT current_number FROM invoice_sequence WHERE year = '$currentYear' AND prefix = '$prefix'";
    $result = mysqli_query($con, $query);
    
    if (mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        $nextNumber = $row['current_number'];
    } else {
        $nextNumber = 1;
    }
    
    return $prefix . sprintf('%04d', $nextNumber) . '/' . $currentYear;
}

// Function to reserve and get the actual invoice number (only called when saving)
function getAndReserveInvoiceNumber($con) {
    $currentYear = date('Y');
    $prefix = 'INV';
    
    mysqli_autocommit($con, FALSE);
    
    try {
        $lockQuery = "LOCK TABLES invoice_sequence WRITE";
        mysqli_query($con, $lockQuery);
        
        $query = "SELECT current_number FROM invoice_sequence WHERE year = '$currentYear' AND prefix = '$prefix'";
        $result = mysqli_query($con, $query);
        
        if (mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result);
            $nextNumber = $row['current_number'];
            $updateQuery = "UPDATE invoice_sequence SET current_number = current_number + 1 WHERE year = '$currentYear' AND prefix = '$prefix'";
            mysqli_query($con, $updateQuery);
        } else {
            $nextNumber = 1;
            $insertQuery = "INSERT INTO invoice_sequence (year, prefix, current_number) VALUES ('$currentYear', '$prefix', 2)";
            mysqli_query($con, $insertQuery);
        }
        
        $unlockQuery = "UNLOCK TABLES";
        mysqli_query($con, $unlockQuery);
        
        mysqli_commit($con);
        mysqli_autocommit($con, TRUE);
        
        return $prefix . sprintf('%04d', $nextNumber) . '/' . $currentYear;
        
    } catch (Exception $e) {
        mysqli_rollback($con);
        mysqli_autocommit($con, TRUE);
        $unlockQuery = "UNLOCK TABLES";
        mysqli_query($con, $unlockQuery);
        
        return $prefix . '0001/' . $currentYear;
    }
}

// Only get the next number for display (don't reserve it)
$invoiceNumber = getNextInvoiceNumber($con);

// Rest of your existing code remains the same...
$customers_query = "SELECT l.id, l.ledger_name, l.gstin_uin, l.address, l.city, l.state 
                    FROM ledgers l
                    LEFT JOIN groups g ON l.group_id = g.id 
                    WHERE l.status = 'Active' 
                    AND (g.group_name LIKE '%Sundry Debtors%' 
                        OR g.group_name LIKE '%Debtor%'
                        OR l.ledger_name LIKE '%Customer%' 
                        OR l.ledger_name LIKE '%Sundry Debtor%' 
                        OR l.ledger_name LIKE '%Client%'
                        OR l.ledger_name LIKE '%Sale%'
                        OR l.ledger_name LIKE '%Buyer%') 
                    ORDER BY l.ledger_name";
$customers_result = mysqli_query($con, $customers_query);
$customers = [];
if ($customers_result) {
    while ($row = mysqli_fetch_assoc($customers_result)) {
        $customers[] = $row;
    }
}

if (empty($customers)) {
    $customers_query = "SELECT l.id, l.ledger_name, l.gstin_uin, l.address, l.city, l.state 
                        FROM ledgers l
                        LEFT JOIN groups g ON l.group_id = g.id 
                        WHERE l.status = 'Active' 
                        AND g.group_type = 'Asset'
                        ORDER BY l.ledger_name";
    $customers_result = mysqli_query($con, $customers_query);
    if ($customers_result) {
        while ($row = mysqli_fetch_assoc($customers_result)) {
            $customers[] = $row;
        }
    }
}

$products_query = "SELECT id, product_name, hsn_sac_code, gst_rate, sale_rate, unit_id 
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

$sales_accounts_query = "SELECT l.id, l.ledger_name, g.group_name 
                        FROM ledgers l
                        LEFT JOIN groups g ON l.group_id = g.id 
                        WHERE l.status = 'Active' 
                        AND (g.group_name LIKE '%Sales%' 
                            OR g.group_name LIKE '%Income%'
                            OR g.group_name LIKE '%Revenue%'
                            OR g.group_name = 'Sales Account'
                            OR g.group_name = 'Sales Income'
                            OR g.group_name = 'Trading Account'
                            OR l.ledger_name LIKE '%Sales%'
                            OR l.ledger_name LIKE '%Income%'
                            OR l.ledger_name LIKE '%Revenue%')
                        ORDER BY l.ledger_name";

$sales_accounts_result = mysqli_query($con, $sales_accounts_query);
$sales_accounts = [];
if ($sales_accounts_result) {
    while ($row = mysqli_fetch_assoc($sales_accounts_result)) {
        $sales_accounts[] = $row;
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
                                    <h3 class="mb-1"><i class="fas fa-file-invoice-dollar me-2"></i>Sales Invoice</h3>
                                    <p class="mb-0 opacity-75">Kc Enterprises</p>
                                </div>
                                <div class="col-auto">
                                    <span class="badge bg-light text-dark fs-6"><?php echo date('d-M-Y'); ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="card-body p-4">
                            <form method="POST" id="salesInvoiceForm" action="action/process_invoice_sales.php">
                                <div class="row mb-4">
                                    <div class="col-md-4">
                                        <label class="form-label">Invoice No.</label>
                                        <input type="text" class="form-control" name="invoice_no"
                                            value="<?php echo $invoiceNumber; ?>" readonly>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Invoice Date</label>
                                        <input type="date" class="form-control" name="invoice_date"
                                            value="<?php echo date('Y-m-d'); ?>" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Due Date</label>
                                        <input type="date" class="form-control" name="due_date" required>
                                    </div>
                                </div>

                                <div class="row mb-4">
                                    <div class="col-md-4">
                                        <label class="form-label">Customer</label>
                                        <select class="form-select" name="customer_id" required id="customerSelect">
                                            <option value="">Select Customer</option>
                                            <?php if (!empty($customers)): ?>
                                            <?php foreach ($customers as $customer): ?>
                                            <option value="<?php echo $customer['id']; ?>"
                                                data-gstin="<?php echo htmlspecialchars($customer['gstin_uin']); ?>"
                                                data-address="<?php echo htmlspecialchars($customer['address']); ?>"
                                                data-city="<?php echo htmlspecialchars($customer['city']); ?>"
                                                data-state="<?php echo htmlspecialchars($customer['state']); ?>">
                                                <?php echo htmlspecialchars($customer['ledger_name']); ?>
                                            </option>
                                            <?php endforeach; ?>
                                            <?php else: ?>
                                            <option value="" disabled>No customers found - Please add customers first
                                            </option>
                                            <?php endif; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Sales Account</label>
                                        <select class="form-select" name="sales_account_id" required>
                                            <option value="">Select Sales Account</option>
                                            <?php if (!empty($sales_accounts)): ?>
                                            <?php foreach ($sales_accounts as $account): ?>
                                            <option value="<?php echo $account['id']; ?>">
                                                <?php echo htmlspecialchars($account['ledger_name']); ?>
                                                <?php if (!empty($account['group_name'])): ?>
                                                - <?php echo htmlspecialchars($account['group_name']); ?>
                                                <?php endif; ?>
                                            </option>
                                            <?php endforeach; ?>
                                            <?php else: ?>
                                            <option value="" disabled>No ledgers found - Please add ledgers first</option>
                                            <?php endif; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Reference</label>
                                        <input type="text" class="form-control" name="reference"
                                            placeholder="Reference No.">
                                    </div>
                                </div>

                                <div class="row mb-4">
                                    <div class="col-md-12">
                                        <label class="form-label">Narration</label>
                                        <input type="text" class="form-control" name="narration" placeholder="Sales details"
                                            value="Local sales">
                                    </div>
                                </div>

                                <div class="card mb-4">
                                    <div class="card-header bg-light">
                                        <h5 class="mb-0"><i class="fas fa-box me-2"></i>Invoice Items</h5>
                                    </div>
                                    <div class="card-body">
                                        <div id="itemsContainer">
                                            <div class="item-row" data-index="0">
                                                <div class="row">
                                                    <div class="col-md-4">
                                                        <label class="form-label">Product</label>
                                                        <select class="form-select product-select" name="products[]"
                                                            required>
                                                            <option value="">Select Product</option>
                                                            <?php foreach ($products as $product): ?>
                                                            <option value="<?php echo $product['id']; ?>"
                                                                data-rate="<?php echo $product['sale_rate']; ?>"
                                                                data-gst-rate="<?php echo $product['gst_rate']; ?>"
                                                                data-hsn="<?php echo $product['hsn_sac_code']; ?>">
                                                                <?php echo htmlspecialchars($product['product_name']); ?>
                                                            </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-2">
                                                        <label class="form-label">Quantity</label>
                                                        <input type="number" class="form-control quantity-input"
                                                            name="quantities[]" step="0.01" min="0" required>
                                                    </div>
                                                    <div class="col-md-2">
                                                        <label class="form-label">Rate</label>
                                                        <input type="number" class="form-control rate-input" name="rates[]"
                                                            step="0.01" min="0" required>
                                                    </div>
                                                    <div class="col-md-2">
                                                        <label class="form-label">Amount</label>
                                                        <input type="number" class="form-control amount-input"
                                                            name="amounts[]" step="0.01" readonly>
                                                    </div>
                                                    <div class="col-md-1">
                                                        <label class="form-label">GST%</label>
                                                        <input type="number" class="form-control gst-rate-input"
                                                            name="gst_rates[]" step="0.01" readonly>
                                                    </div>
                                                    <div class="col-md-1">
                                                        <label class="form-label">&nbsp;</label>
                                                        <button type="button" class="btn btn-danger w-100 remove-item">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                        <input type="hidden" class="item-gst-amount"
                                                            name="item_gst_amounts[]">
                                                    </div>
                                                </div>
                                            </div>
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
                                                        <span id="subtotalDisplay">0.00</span>
                                                        <input type="hidden" name="subtotal" id="subtotalInput">
                                                    </div>
                                                </div>
                                                <div class="row mb-2">
                                                    <div class="col-6">
                                                        <label class="form-label mb-0">Discount:</label>
                                                    </div>
                                                    <div class="col-6">
                                                        <input type="number" class="form-control form-control-sm"
                                                            name="discount_amount" id="discountInput" step="0.01" min="0"
                                                            value="0">
                                                    </div>
                                                </div>
                                                <div class="row mb-2">
                                                    <div class="col-6">
                                                        <label class="form-label mb-0">Freight:</label>
                                                    </div>
                                                    <div class="col-6">
                                                        <input type="number" class="form-control form-control-sm"
                                                            name="freight_amount" id="freightInput" step="0.01" min="0"
                                                            value="0">
                                                    </div>
                                                </div>
                                                <div class="row mb-2">
                                                    <div class="col-6">SGST (9%):</div>
                                                    <div class="col-6 text-end">
                                                        <span id="sgstDisplay">0.00</span>
                                                        <input type="hidden" name="sgst_amount" id="sgstInput">
                                                    </div>
                                                </div>
                                                <div class="row mb-2">
                                                    <div class="col-6">CGST (9%):</div>
                                                    <div class="col-6 text-end">
                                                        <span id="cgstDisplay">0.00</span>
                                                        <input type="hidden" name="cgst_amount" id="cgstInput">
                                                    </div>
                                                </div>
                                                <div class="row mb-2">
                                                    <div class="col-6">IGST:</div>
                                                    <div class="col-6 text-end">
                                                        <span id="igstDisplay">0.00</span>
                                                        <input type="hidden" name="igst_amount" id="igstInput">
                                                    </div>
                                                </div>
                                                <hr>
                                                <div class="row">
                                                    <div class="col-6"><strong>Total:</strong></div>
                                                    <div class="col-6 text-end">
                                                        <strong><span id="totalDisplay">0.00</span></strong>
                                                        <input type="hidden" name="total_amount" id="totalInput">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="text-end mt-4">
                                    <a href="view_sales_invoice.php" class="btn btn-secondary me-2">
                                        <i class="fas fa-arrow-left me-2"></i>Back
                                    </a>
                                    <button type="button" class="btn btn-info me-2" id="printBill">
                                        <i class="fas fa-print me-2"></i>Print Bill
                                    </button>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Save Invoice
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
        let itemIndex = 0;

        document.getElementById('addItem').addEventListener('click', function() {
            itemIndex++;
            const container = document.getElementById('itemsContainer');
            const firstRow = container.querySelector('.item-row');
            const newRow = firstRow.cloneNode(true);

            newRow.setAttribute('data-index', itemIndex);

            newRow.querySelectorAll('input, select').forEach(input => {
                if (input.type === 'number') {
                    input.value = '0';
                } else {
                    input.value = '';
                }

                if (input.classList.contains('amount-input') ||
                    input.classList.contains('gst-rate-input')) {
                    input.readOnly = true;
                }
            });

            container.appendChild(newRow);
            attachEventListeners(newRow);
        });

        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('remove-item') || e.target.closest('.remove-item')) {
                const rows = document.querySelectorAll('.item-row');
                if (rows.length > 1) {
                    if (confirm('Are you sure you want to remove this item?')) {
                        e.target.closest('.item-row').remove();
                        calculateTotals();
                    }
                } else {
                    alert('At least one item row is required.');
                }
            }
        });

        function attachEventListeners(row) {
            const productSelect = row.querySelector('.product-select');
            const quantityInput = row.querySelector('.quantity-input');
            const rateInput = row.querySelector('.rate-input');

            productSelect.addEventListener('change', function() {
                const selectedOption = this.options[this.selectedIndex];
                if (selectedOption.value) {
                    const rate = parseFloat(selectedOption.dataset.rate) || 0;
                    const gstRate = parseFloat(selectedOption.dataset.gstRate) || 0;

                    rateInput.value = rate.toFixed(2);
                    row.querySelector('.gst-rate-input').value = gstRate.toFixed(2);

                    calculateItemAmount(row);
                } else {
                    rateInput.value = '0.00';
                    row.querySelector('.gst-rate-input').value = '0.00';
                    calculateItemAmount(row);
                }
            });

            quantityInput.addEventListener('input', function() {
                let value = parseFloat(this.value);
                if (isNaN(value) || value < 0) {
                    value = 0;
                }
                this.value = value.toFixed(2);
                calculateItemAmount(row);
            });

            rateInput.addEventListener('input', function() {
                let value = parseFloat(this.value);
                if (isNaN(value) || value < 0) {
                    value = 0;
                }
                this.value = value.toFixed(2);
                calculateItemAmount(row);
            });
        }

        function calculateItemAmount(row) {
            const quantity = parseFloat(row.querySelector('.quantity-input').value) || 0;
            const rate = parseFloat(row.querySelector('.rate-input').value) || 0;
            const gstRate = parseFloat(row.querySelector('.gst-rate-input').value) || 0;

            const amount = quantity * rate;
            const gstAmount = (amount * gstRate) / 100;

            row.querySelector('.amount-input').value = amount.toFixed(2);
            row.querySelector('.item-gst-amount').value = gstAmount.toFixed(2);

            calculateTotals();
        }

        function calculateTotals() {
            let subtotal = 0;
            let totalGstAmount = 0;

            document.querySelectorAll('.item-row').forEach(row => {
                const amount = parseFloat(row.querySelector('.amount-input').value) || 0;
                const itemGst = parseFloat(row.querySelector('.item-gst-amount').value) || 0;

                subtotal += amount;
                totalGstAmount += itemGst;
            });

            const discount = parseFloat(document.getElementById('discountInput').value) || 0;
            const freight = parseFloat(document.getElementById('freightInput').value) || 0;

            const taxableAmount = subtotal - discount + freight;

            const sgst = taxableAmount * 0.09;
            const cgst = taxableAmount * 0.09;
            const igst = 0;

            const totalTax = sgst + cgst + igst;
            const total = taxableAmount + totalTax;

            document.getElementById('subtotalDisplay').textContent = formatCurrency(subtotal);
            document.getElementById('sgstDisplay').textContent = formatCurrency(sgst);
            document.getElementById('cgstDisplay').textContent = formatCurrency(cgst);
            document.getElementById('igstDisplay').textContent = formatCurrency(igst);
            document.getElementById('totalDisplay').textContent = formatCurrency(total);

            document.getElementById('subtotalInput').value = subtotal.toFixed(2);
            document.getElementById('sgstInput').value = sgst.toFixed(2);
            document.getElementById('cgstInput').value = cgst.toFixed(2);
            document.getElementById('igstInput').value = igst.toFixed(2);
            document.getElementById('totalInput').value = total.toFixed(2);
        }

        function formatCurrency(amount) {
            return new Intl.NumberFormat('en-IN', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }).format(amount);
        }

        document.getElementById('discountInput').addEventListener('input', function() {
            let value = parseFloat(this.value);
            if (isNaN(value) || value < 0) {
                value = 0;
            }
            this.value = value.toFixed(2);
            calculateTotals();
        });

        document.getElementById('freightInput').addEventListener('input', function() {
            let value = parseFloat(this.value);
            if (isNaN(value) || value < 0) {
                value = 0;
            }
            this.value = value.toFixed(2);
            calculateTotals();
        });

        attachEventListeners(document.querySelector('.item-row'));

        function validateForm() {
            const customerSelect = document.getElementById('customerSelect');
            if (!customerSelect || !customerSelect.value) {
                alert('Please select a customer.');
                if (customerSelect) customerSelect.focus();
                return false;
            }

            const salesAccountSelect = document.querySelector('select[name="sales_account_id"]');
            if (!salesAccountSelect || !salesAccountSelect.value) {
                alert('Please select a sales account.');
                if (salesAccountSelect) salesAccountSelect.focus();
                return false;
            }

            const invoiceDateInput = document.querySelector('input[name="invoice_date"]');
            if (!invoiceDateInput || !invoiceDateInput.value) {
                alert('Please select an invoice date.');
                if (invoiceDateInput) invoiceDateInput.focus();
                return false;
            }

            const dueDateInput = document.querySelector('input[name="due_date"]');
            if (!dueDateInput || !dueDateInput.value) {
                alert('Please select a due date.');
                if (dueDateInput) dueDateInput.focus();
                return false;
            }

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

        document.getElementById('salesInvoiceForm').addEventListener('submit', function(e) {
            if (!validateForm()) {
                e.preventDefault();
                return false;
            }
        });

        document.getElementById('printBill').addEventListener('click', function() {
            if (!validateForm()) {
                return false;
            }

            const formData = new FormData(document.getElementById('salesInvoiceForm'));
            const urlParams = new URLSearchParams();

            for (let [key, value] of formData.entries()) {
                urlParams.append(key, value);
            }

            const printUrl = 'print/sales-bill-invoice.php?' + urlParams.toString();
            window.open(printUrl, '_blank', 'width=800,height=600');
        });
        </script>
        <?php include_once('./section/foot.php'); ?>