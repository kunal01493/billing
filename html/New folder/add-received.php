<?php

include_once("./includes/dbconfig.php");
session_start();

// Generate unique voucher number
function generateVoucherNumber($con, $type = 'RCP') {
    $year = date('Y');
    $stmt = $con->prepare("SELECT COUNT(*) as count FROM vouchers v 
                          JOIN voucher_types vt ON v.voucher_type_id = vt.id 
                          WHERE vt.abbreviation = ? AND YEAR(v.created_at) = ?");
    $stmt->bind_param("si", $type, $year);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $number = str_pad($result['count'] + 1, 4, '0', STR_PAD_LEFT);
    return $type . '/' . $year . '/' . $number;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $con->begin_transaction();
        
        $voucher_date = $_POST['voucher_date'];
        $customer_id = $_POST['customer_id'];
        $payment_method_id = $_POST['payment_method_id'];
        $amount = floatval($_POST['amount']);
        $narration = $_POST['narration'];
        $reference_no = $_POST['reference_no'];
        $bank_id = isset($_POST['bank_id']) ? $_POST['bank_id'] : null;
        
        // Generate voucher number
        $voucher_no = generateVoucherNumber($con, 'RCP');
        
        // Get voucher type ID for Receipt
        $stmt = $con->prepare("SELECT id FROM voucher_types WHERE abbreviation = 'RCP'");
        $stmt->execute();
        $result = $stmt->get_result();
        $voucher_type_id = $result->fetch_assoc()['id'];
        
        // Insert voucher
        $stmt = $con->prepare("INSERT INTO vouchers (voucher_no, voucher_type_id, voucher_date, narration, reference_no, total_amount, status) 
                              VALUES (?, ?, ?, ?, ?, ?, 'Active')");
        $stmt->bind_param("sisssd", $voucher_no, $voucher_type_id, $voucher_date, $narration, $reference_no, $amount);
        $stmt->execute();
        $voucher_id = $con->insert_id;
        
        // Credit entry for customer (reducing customer balance)
        $customer_ledger_id = 13; // Sundry Debtors group
        $stmt = $con->prepare("INSERT INTO voucher_entries (voucher_id, ledger_id, customer_id, credit_amount, description) 
                              VALUES (?, ?, ?, ?, 'Payment received from customer')");
        $stmt->bind_param("iiid", $voucher_id, $customer_ledger_id, $customer_id, $amount);
        $stmt->execute();
        
        // Debit entry for payment method (increasing cash/bank)
        if ($payment_method_id == 1) { // Cash
            $ledger_id = 1; // Cash ledger
        } else { // Bank
            $ledger_id = $bank_id ? $bank_id : 2; // Use selected bank or default HDFC
        }
        
        $stmt = $con->prepare("INSERT INTO voucher_entries (voucher_id, ledger_id, debit_amount, description) 
                              VALUES (?, ?, ?, 'Payment received')");
        $stmt->bind_param("iid", $voucher_id, $ledger_id, $amount);
        $stmt->execute();
        
        $con->commit();
        $success_message = "Payment received successfully! Voucher No: " . $voucher_no;
        
    } catch (Exception $e) {
        $con->rollback();
        $error_message = "Error: " . $e->getMessage();
    }
}

// Fetch customers
$customers_result = $con->query("SELECT * FROM customers WHERE status = 'Enable' ORDER BY firstname");
$customers = $customers_result->fetch_all(MYSQLI_ASSOC);

// Fetch payment methods
$payment_methods_result = $con->query("SELECT * FROM payment_methods WHERE status = 'Enable'");
$payment_methods = $payment_methods_result->fetch_all(MYSQLI_ASSOC);

// Fetch banks
$banks_result = $con->query("SELECT l.*, g.group_name FROM ledgers l 
                            JOIN groups g ON l.group_id = g.id 
                            WHERE g.group_name = 'Bank Accounts' AND l.status = 'Enable'");
$banks = $banks_result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receive Payment - Billing System</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --accent-color: #e74c3c;
            --success-color: #27ae60;
            --warning-color: #f39c12;
            --light-bg: #f8f9fa;
            --dark-bg: #2c3e50;
        }

        body {
            background: linear-gradient(135deg, var(--light-bg) 0%, #e8f4fd 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
        }

        .navbar {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .main-container {
            margin-top: 2rem;
        }

        .form-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            padding: 2rem;
            margin-bottom: 2rem;
            border-left: 5px solid var(--secondary-color);
        }

        .form-card h4 {
            color: var(--primary-color);
            margin-bottom: 1.5rem;
            font-weight: 600;
            position: relative;
            padding-bottom: 10px;
        }

        .form-card h4:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 50px;
            height: 3px;
            background: var(--secondary-color);
            border-radius: 2px;
        }

        .form-control, .form-select {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 12px 15px;
            transition: all 0.3s ease;
            background-color: #fafafa;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 0.2rem rgba(52, 152, 219, 0.25);
            background-color: white;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--secondary-color) 0%, #2980b9 100%);
            border: none;
            border-radius: 10px;
            padding: 12px 30px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.4);
        }

        .btn-secondary {
            background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%);
            border: none;
            border-radius: 10px;
            padding: 12px 30px;
            font-weight: 600;
        }

        .alert {
            border-radius: 10px;
            border: none;
            padding: 15px 20px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: linear-gradient(135deg, var(--success-color) 0%, #229954 100%);
            color: white;
        }

        .alert-danger {
            background: linear-gradient(135deg, var(--accent-color) 0%, #c0392b 100%);
            color: white;
        }

        .form-label {
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 8px;
        }

        .input-group-text {
            background: var(--secondary-color);
            color: white;
            border: none;
            border-radius: 10px 0 0 10px;
        }

        .bank-section {
            display: none;
        }

        .animated {
            animation-duration: 0.5s;
            animation-fill-mode: both;
        }

        .fadeInUp {
            animation-name: fadeInUp;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translate3d(0, 40px, 0);
            }
            to {
                opacity: 1;
                transform: translate3d(0, 0, 0);
            }
        }

        .customer-balance {
            background: #e8f4fd;
            border: 1px solid #3498db;
            border-radius: 8px;
            padding: 10px;
            margin-top: 5px;
            font-size: 0.9rem;
        }

        .balance-positive {
            color: #27ae60;
        }

        .balance-negative {
            color: #e74c3c;
        }

        .loading {
            display: none;
        }

        .form-floating {
            position: relative;
        }

        .quick-amount-buttons {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
            margin-top: 5px;
        }

        .quick-amount-btn {
            padding: 5px 10px;
            font-size: 0.8rem;
            border-radius: 15px;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-receipt me-2"></i>Billing System
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link active" href="receive_payment.php">
                    <i class="fas fa-hand-holding-usd me-1"></i>Receive
                </a>
                <a class="nav-link" href="payment_history.php">
                    <i class="fas fa-history me-1"></i>Payment History
                </a>
                <a class="nav-link" href="dashboard.php">
                    <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                </a>
            </div>
        </div>
    </nav>

    <div class="container main-container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="form-card animated fadeInUp">
                    <h4><i class="fas fa-hand-holding-usd me-2"></i>Receive Payment</h4>
                    
                    <?php if (isset($success_message)): ?>
                        <div class="alert alert-success alert-dismissible fade show">
                            <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (isset($error_message)): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form method="POST" id="paymentForm">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="voucher_date" class="form-label">
                                    <i class="fas fa-calendar me-1"></i>Payment Date
                                </label>
                                <input type="date" class="form-control" id="voucher_date" name="voucher_date" 
                                       value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="reference_no" class="form-label">
                                    <i class="fas fa-hashtag me-1"></i>Reference No
                                </label>
                                <input type="text" class="form-control" id="reference_no" name="reference_no" 
                                       placeholder="Cheque/UPI/Reference Number">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="customer_id" class="form-label">
                                    <i class="fas fa-user me-1"></i>Customer <span class="text-danger">*</span>
                                </label>
                                <select class="form-select" id="customer_id" name="customer_id" required>
                                    <option value="">Choose Customer...</option>
                                    <?php foreach ($customers as $customer): ?>
                                        <option value="<?php echo $customer['id']; ?>" 
                                                data-customer="<?php echo htmlspecialchars($customer['firstname'] . ' ' . $customer['lastname']); ?>">
                                            <?php echo $customer['firstname'] . ' ' . $customer['lastname'] . ' (' . $customer['customer_code'] . ')'; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div id="customerBalance" class="customer-balance" style="display: none;">
                                    <i class="fas fa-wallet me-1"></i>
                                    <strong>Outstanding Balance:</strong> 
                                    <span id="balanceAmount">₹0.00</span>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="payment_method_id" class="form-label">
                                    <i class="fas fa-credit-card me-1"></i>Payment Method <span class="text-danger">*</span>
                                </label>
                                <select class="form-select" id="payment_method_id" name="payment_method_id" required>
                                    <option value="">Select Payment Method...</option>
                                    <?php foreach ($payment_methods as $method): ?>
                                        <option value="<?php echo $method['id']; ?>">
                                            <i class="fas fa-<?php echo $method['id'] == 1 ? 'money-bill-wave' : 'university'; ?>"></i>
                                            <?php echo $method['method_name']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="bank-section animated fadeInUp" id="bankSection">
                            <div class="mb-3">
                                <label for="bank_id" class="form-label">
                                    <i class="fas fa-university me-1"></i>Bank Account <span class="text-danger">*</span>
                                </label>
                                <select class="form-select" id="bank_id" name="bank_id">
                                    <option value="">Select Bank Account...</option>
                                    <?php foreach ($banks as $bank): ?>
                                        <option value="<?php echo $bank['id']; ?>">
                                            <?php echo $bank['ledger_name']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="amount" class="form-label">
                                <i class="fas fa-rupee-sign me-1"></i>Payment Amount <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-rupee-sign"></i>
                                </span>
                                <input type="number" class="form-control" id="amount" name="amount" 
                                       step="0.01" min="0.01" placeholder="0.00" required>
                            </div>
                            <div class="quick-amount-buttons">
                                <button type="button" class="btn btn-outline-secondary quick-amount-btn" onclick="setAmount(100)">₹100</button>
                                <button type="button" class="btn btn-outline-secondary quick-amount-btn" onclick="setAmount(500)">₹500</button>
                                <button type="button" class="btn btn-outline-secondary quick-amount-btn" onclick="setAmount(1000)">₹1000</button>
                                <button type="button" class="btn btn-outline-secondary quick-amount-btn" onclick="setAmount(5000)">₹5000</button>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="narration" class="form-label">
                                <i class="fas fa-sticky-note me-1"></i>Payment Description
                            </label>
                            <textarea class="form-control" id="narration" name="narration" rows="3" 
                                      placeholder="Enter payment details, purpose, or additional notes..."></textarea>
                        </div>

                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <button type="button" class="btn btn-secondary me-2" onclick="resetForm()">
                                    <i class="fas fa-undo me-1"></i>Reset Form
                                </button>
                            </div>
                            <div>
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-save me-1"></i>
                                    <span class="loading">
                                        <i class="fas fa-spinner fa-spin me-1"></i>Processing...
                                    </span>
                                    <span class="save-text">Record Payment</span>
                                </button>
                            </div>
                        </div>
                    </form>

                    <!-- Payment Summary Card -->
                    <div class="card mt-4" id="paymentSummary" style="display: none;">
                        <div class="card-header bg-info text-white">
                            <h6 class="mb-0"><i class="fas fa-receipt me-1"></i>Payment Summary</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <small class="text-muted">Customer:</small>
                                    <div id="summaryCustomer">-</div>
                                </div>
                                <div class="col-md-6">
                                    <small class="text-muted">Payment Method:</small>
                                    <div id="summaryMethod">-</div>
                                </div>
                                <div class="col-md-6 mt-2">
                                    <small class="text-muted">Amount:</small>
                                    <div class="h5 text-success" id="summaryAmount">₹0.00</div>
                                </div>
                                <div class="col-md-6 mt-2">
                                    <small class="text-muted">Date:</small>
                                    <div id="summaryDate">-</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        // Show/hide bank section based on payment method
        document.getElementById('payment_method_id').addEventListener('change', function() {
            const bankSection = document.getElementById('bankSection');
            const bankSelect = document.getElementById('bank_id');
            
            if (this.value == '1') { // Cash
                bankSection.style.display = 'none';
                bankSelect.required = false;
                bankSelect.value = '';
            } else if (this.value && this.value != '1') { // Bank methods
                bankSection.style.display = 'block';
                bankSelect.required = true;
            } else {
                bankSection.style.display = 'none';
                bankSelect.required = false;
                bankSelect.value = '';
            }
            updateSummary();
        });

        // Handle customer selection
        document.getElementById('customer_id').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            if (selectedOption.value) {
                const customerName = selectedOption.getAttribute('data-customer');
                document.getElementById('narration').value = `Payment received from ${customerName}`;
                
                // Show customer balance (you can fetch this via AJAX)
                showCustomerBalance(selectedOption.value);
            } else {
                document.getElementById('narration').value = '';
                hideCustomerBalance();
            }
            updateSummary();
        });

        // Show customer balance
        function showCustomerBalance(customerId) {
            // You can implement AJAX call here to fetch actual balance
            const balanceDiv = document.getElementById('customerBalance');
            const balanceAmount = document.getElementById('balanceAmount');
            
            // Sample balance - replace with actual AJAX call
            const sampleBalance = Math.random() * 10000;
            balanceAmount.textContent = '₹' + sampleBalance.toFixed(2);
            balanceAmount.className = sampleBalance > 0 ? 'balance-positive' : 'balance-negative';
            balanceDiv.style.display = 'block';
        }

        function hideCustomerBalance() {
            document.getElementById('customerBalance').style.display = 'none';
        }

        // Set quick amount
        function setAmount(amount) {
            document.getElementById('amount').value = amount.toFixed(2);
            updateSummary();
        }

        // Update payment summary
        function updateSummary() {
            const customer = document.getElementById('customer_id');
            const method = document.getElementById('payment_method_id');
            const amount = document.getElementById('amount');
            const date = document.getElementById('voucher_date');
            
            if (customer.value || method.value || amount.value || date.value) {
                document.getElementById('paymentSummary').style.display = 'block';
                
                document.getElementById('summaryCustomer').textContent = 
                    customer.options[customer.selectedIndex].text || '-';
                document.getElementById('summaryMethod').textContent = 
                    method.options[method.selectedIndex].text || '-';
                document.getElementById('summaryAmount').textContent = 
                    amount.value ? '₹' + parseFloat(amount.value).toFixed(2) : '₹0.00';
                document.getElementById('summaryDate').textContent = 
                    date.value || '-';
            } else {
                document.getElementById('paymentSummary').style.display = 'none';
            }
        }

        // Add event listeners for summary updates
        document.getElementById('amount').addEventListener('input', updateSummary);
        document.getElementById('voucher_date').addEventListener('change', updateSummary);

        // Reset form function
        function resetForm() {
            if (confirm('Are you sure you want to reset the form? All entered data will be lost.')) {
                document.getElementById('paymentForm').reset();
                document.getElementById('bankSection').style.display = 'none';
                document.getElementById('bank_id').required = false;
                document.getElementById('paymentSummary').style.display = 'none';
                hideCustomerBalance();
            }
        }

        // Format amount input
        document.getElementById('amount').addEventListener('blur', function() {
            const value = parseFloat(this.value);
            if (!isNaN(value) && value > 0) {
                this.value = value.toFixed(2);
            }
        });

        // Form submission with loading state
        document.getElementById('paymentForm').addEventListener('submit', function() {
            const submitBtn = this.querySelector('button[type="submit"]');
            const loading = submitBtn.querySelector('.loading');
            const saveText = submitBtn.querySelector('.save-text');
            
            loading.style.display = 'inline';
            saveText.style.display = 'none';
            submitBtn.disabled = true;
        });

        // Auto-focus on first input
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('customer_id').focus();
        });
    </script>
</body>
</html>