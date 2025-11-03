<?php
include_once("./includes/dbconfig.php");
include_once("./section/hading.php");


$invoice_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($invoice_id <= 0) {
    header("Location: view_sales_invoice.php");
    exit();
}


function getInvoiceData($con, $invoice_id) {
    $query = "SELECT si.*, l.ledger_name as customer_name, l.gstin_uin, l.address, l.city, l.state,
                     sa.ledger_name as sales_account_name
              FROM sales_invoices si
              LEFT JOIN ledgers l ON si.customer_id = l.id
              LEFT JOIN ledgers sa ON si.sales_account_id = sa.id
              WHERE si.id = ?";
    
    $stmt = mysqli_prepare($con, $query);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $invoice_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($result && mysqli_num_rows($result) > 0) {
            $data = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);
            return $data;
        }
        mysqli_stmt_close($stmt);
    }
    
    return null;
}


function getInvoiceItems($con, $invoice_id) {
    
    $possible_queries = [
        "SELECT sii.*, p.product_name, p.hsn_sac_code
         FROM sales_invoice_items sii
         LEFT JOIN products p ON sii.product_id = p.id
         WHERE sii.sales_invoice_id = ?
         ORDER BY sii.id",
        
        "SELECT sii.*, p.product_name, p.hsn_sac_code
         FROM sales_invoice_items sii
         LEFT JOIN products p ON sii.product_id = p.id
         WHERE sii.invoice_id = ?
         ORDER BY sii.id",
        
        "SELECT sii.*, p.product_name, p.hsn_sac_code
         FROM sales_invoice_items sii
         LEFT JOIN products p ON sii.product_id = p.id
         WHERE sii.invoice_no = ?
         ORDER BY sii.id"
    ];
    
    foreach ($possible_queries as $query) {
        $stmt = mysqli_prepare($con, $query);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $invoice_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            
            if ($result && mysqli_num_rows($result) > 0) {
                $items = [];
                while ($row = mysqli_fetch_assoc($result)) {
                    $items[] = $row;
                }
                mysqli_stmt_close($stmt);
                return $items;
            }
            mysqli_stmt_close($stmt);
        }
    }
    
    
    return [];
}


$invoice_data = getInvoiceData($con, $invoice_id);
if (!$invoice_data) {
    header("Location: view_sales_invoice.php");
    exit();
}


$invoice_items = getInvoiceItems($con, $invoice_id);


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
<link href="https:

<body class="bg-light">
    <div class="container-fluid py-4">
        <div class="row justify-content-center">
            <div class="col-12 col-xl-10">
                <div class="card">
                    <div class="invoice-header">
                        <div class="row align-items-center">
                            <div class="col">
                                <h3 class="mb-1"><i class="fas fa-edit me-2"></i>Edit Sales Invoice</h3>
                                <p class="mb-0 opacity-75">Kc Enterprises</p>
                            </div>
                            <div class="col-auto">
                                <span class="badge bg-light text-dark fs-6"><?php echo date('d-M-Y'); ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="card-body p-4">
                        <form method="POST" id="salesInvoiceForm" action="action/process_invoice_sales.php">
                        
                            <input type="hidden" name="action" value="edit">
                            <input type="hidden" name="invoice_id" value="<?php echo $invoice_id; ?>">

                            <div class="row mb-4">
                                <div class="col-md-4">
                                    <label class="form-label">Invoice No.</label>
                                    <input type="text" class="form-control" name="invoice_no"
                                        value="<?php echo htmlspecialchars($invoice_data['invoice_no']); ?>" readonly>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Invoice Date</label>
                                    <input type="date" class="form-control" name="invoice_date"
                                        value="<?php echo $invoice_data['invoice_date']; ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Due Date</label>
                                    <input type="date" class="form-control" name="due_date"
                                        value="<?php echo $invoice_data['due_date']; ?>" required>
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
                                            data-state="<?php echo htmlspecialchars($customer['state']); ?>"
                                            <?php echo ($customer['id'] == $invoice_data['customer_id']) ? 'selected' : ''; ?>>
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
                                        <option value="<?php echo $account['id']; ?>"
                                            <?php echo ($account['id'] == $invoice_data['sales_account_id']) ? 'selected' : ''; ?>>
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
                                        value="<?php echo htmlspecialchars($invoice_data['reference']); ?>"
                                        placeholder="Reference No.">
                                </div>
                            </div>

                            <div class="row mb-4">
                                <div class="col-md-12">
                                    <label class="form-label">Narration</label>
                                    <input type="text" class="form-control" name="narration"
                                        value="<?php echo htmlspecialchars($invoice_data['narration']); ?>"
                                        placeholder="Sales details">
                                </div>
                            </div>

                            <div class="card mb-4">
                                <div class="card-header bg-light">
                                    <h5 class="mb-0"><i class="fas fa-box me-2"></i>Invoice Items</h5>
                                </div>
                                <div class="card-body">
                                    <div id="itemsContainer">
                                        <?php if (!empty($invoice_items)): ?>
                                        <?php foreach ($invoice_items as $index => $item): ?>
                                        <div class="item-row" data-index="<?php echo $index; ?>">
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
                                                            data-hsn="<?php echo $product['hsn_sac_code']; ?>"
                                                            <?php echo ($product['id'] == $item['product_id']) ? 'selected' : ''; ?>>
                                                            <?php echo htmlspecialchars($product['product_name']); ?>
                                                        </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="col-md-2">
                                                    <label class="form-label">Quantity</label>
                                                    <input type="number" class="form-control quantity-input"
                                                        name="quantities[]" step="0.01" min="0"
                                                        value="<?php echo $item['quantity']; ?>" required>
                                                </div>
                                                <div class="col-md-2">
                                                    <label class="form-label">Rate</label>
                                                    <input type="number" class="form-control rate-input" name="rates[]"
                                                        step="0.01" min="0" value="<?php echo $item['rate']; ?>"
                                                        required>
                                                </div>
                                                <div class="col-md-2">
                                                    <label class="form-label">Amount</label>
                                                    <input type="number" class="form-control amount-input"
                                                        name="amounts[]" step="0.01"
                                                        value="<?php echo $item['amount']; ?>" readonly>
                                                </div>
                                                <div class="col-md-1">
                                                    <label class="form-label">GST%</label>
                                                    <input type="number" class="form-control gst-rate-input"
                                                        name="gst_rates[]" step="0.01"
                                                        value="<?php echo $item['gst_rate']; ?>" readonly>
                                                </div>
                                                <div class="col-md-1">
                                                    <label class="form-label">&nbsp;</label>
                                                    <button type="button" class="btn btn-danger w-100 remove-item">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                    <input type="hidden" class="item-gst-amount"
                                                        name="item_gst_amounts[]"
                                                        value="<?php echo $item['gst_amount']; ?>">
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                        <?php else: ?>
                                        <!-- Default empty row if no items exist -->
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
                                        <?php endif; ?>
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
                                                    <span
                                                        id="subtotalDisplay"><?php echo number_format($invoice_data['subtotal'], 2); ?></span>
                                                    <input type="hidden" name="subtotal" id="subtotalInput"
                                                        value="<?php echo $invoice_data['subtotal']; ?>">
                                                </div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-6">
                                                    <label class="form-label mb-0">Discount:</label>
                                                </div>
                                                <div class="col-6">
                                                    <input type="number" class="form-control form-control-sm"
                                                        name="discount_amount" id="discountInput" step="0.01" min="0"
                                                        value="<?php echo $invoice_data['discount_amount']; ?>">
                                                </div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-6">
                                                    <label class="form-label mb-0">Freight:</label>
                                                </div>
                                                <div class="col-6">
                                                    <input type="number" class="form-control form-control-sm"
                                                        name="freight_amount" id="freightInput" step="0.01" min="0"
                                                        value="<?php echo $invoice_data['freight_amount']; ?>">
                                                </div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-6">SGST (9%):</div>
                                                <div class="col-6 text-end">
                                                    <span
                                                        id="sgstDisplay"><?php echo number_format($invoice_data['sgst_amount'], 2); ?></span>
                                                    <input type="hidden" name="sgst_amount" id="sgstInput"
                                                        value="<?php echo $invoice_data['sgst_amount']; ?>">
                                                </div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-6">CGST (9%):</div>
                                                <div class="col-6 text-end">
                                                    <span
                                                        id="cgstDisplay"><?php echo number_format($invoice_data['cgst_amount'], 2); ?></span>
                                                    <input type="hidden" name="cgst_amount" id="cgstInput"
                                                        value="<?php echo $invoice_data['cgst_amount']; ?>">
                                                </div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-6">IGST:</div>
                                                <div class="col-6 text-end">
                                                    <span
                                                        id="igstDisplay"><?php echo number_format($invoice_data['igst_amount'], 2); ?></span>
                                                    <input type="hidden" name="igst_amount" id="igstInput"
                                                        value="<?php echo $invoice_data['igst_amount']; ?>">
                                                </div>
                                            </div>
                                            <hr>
                                            <div class="row">
                                                <div class="col-6"><strong>Total:</strong></div>
                                                <div class="col-6 text-end">
                                                    <strong><span
                                                            id="totalDisplay"><?php echo number_format($invoice_data['total_amount'], 2); ?></span></strong>
                                                    <input type="hidden" name="total_amount" id="totalInput"
                                                        value="<?php echo $invoice_data['total_amount']; ?>">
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
                                    <i class="fas fa-save me-2"></i>Update Invoice
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>x
    </div>

    <script src="https:
    <script>
    let itemIndex = <?php echo count($invoice_items) > 0 ? count($invoice_items) - 1 : 0; ?>;

    document.getElementById('addItem').addEventListener('click', function() {
        itemIndex++;
        const container = document.getElementById('itemsContainer');
        const firstRow = container.querySelector('.item-row');
        const newRow = firstRow.cloneNode(true);

        newRow.setAttribute('data-index', itemIndex);

        
        newRow.querySelectorAll('input, select').forEach(input => {
            if (input.type === 'number') {
                input.value = '0';
            } else if (input.tagName === 'SELECT') {
                input.selectedIndex = 0;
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

        
        const gstAmountElement = row.querySelector('.item-gst-amount');
        if (gstAmountElement) {
            gstAmountElement.value = gstAmount.toFixed(2);
        }

        calculateTotals();
    }

    function calculateTotals() {
        let subtotal = 0;

        
        document.querySelectorAll('.item-row').forEach(row => {
            const amount = parseFloat(row.querySelector('.amount-input').value) || 0;
            subtotal += amount;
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

        
        document.getElementById('subtotalInput').value = taxableAmount.toFixed(
        2); 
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

    
    document.querySelectorAll('.item-row').forEach(row => {
        attachEventListeners(row);
    });

    
    calculateTotals();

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
        let hasValidItem = false;

        for (let row of itemRows) {
            const productSelect = row.querySelector('.product-select');
            const quantityInput = row.querySelector('.quantity-input');
            const rateInput = row.querySelector('.rate-input');

            if (productSelect && productSelect.value &&
                quantityInput && parseFloat(quantityInput.value) > 0 &&
                rateInput && parseFloat(rateInput.value) > 0) {
                hasValidItem = true;
                break;
            }
        }

        if (!hasValidItem) {
            alert('Please add at least one valid item with product, quantity, and rate.');
            return false;
        }

        
        for (let row of itemRows) {
            const productSelect = row.querySelector('.product-select');
            const quantityInput = row.querySelector('.quantity-input');
            const rateInput = row.querySelector('.rate-input');

            if (productSelect && productSelect.value) {
                if (!quantityInput || !quantityInput.value || parseFloat(quantityInput.value) <= 0) {
                    alert('Please enter a valid quantity for all selected products.');
                    if (quantityInput) quantityInput.focus();
                    return false;
                }
                if (!rateInput || !rateInput.value || parseFloat(rateInput.value) <= 0) {
                    alert('Please enter a valid rate for all selected products.');
                    if (rateInput) rateInput.focus();
                    return false;
                }
            }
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
        const invoiceId = document.querySelector('input[name="invoice_id"]').value;
        if (invoiceId) {
            
            window.open('print/sales-bill-invoice.php?id=' + invoiceId, '_blank');
        } else {
            alert('Please save the invoice first before printing.');
        }
    });

    
    document.getElementById('customerSelect').addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];

        if (selectedOption.value) {
            const gstin = selectedOption.dataset.gstin || '';
            const address = selectedOption.dataset.address || '';
            const city = selectedOption.dataset.city || '';
            const state = selectedOption.dataset.state || '';
 
        }
    });

    
    document.addEventListener('blur', function(e) {
        if (e.target.type === 'number' && e.target.step === '0.01') {
            let value = parseFloat(e.target.value);
            if (!isNaN(value)) {
                e.target.value = value.toFixed(2);
            }
        }
    }, true);

    
    document.addEventListener('input', function(e) {
        if (e.target.type === 'number' && e.target.min === '0') {
            let value = parseFloat(e.target.value);
            if (value < 0) {
                e.target.value = 0;
            }
        }
    });

    
    document.addEventListener('DOMContentLoaded', function() {
        
        setTimeout(function() {
            calculateTotals();
        }, 100);
    });
    </script>
    <?php
include_once('./section/foot.php');
?>