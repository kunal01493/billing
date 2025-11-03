<?php
include_once("./includes/dbconfig.php");
include_once("./section/hading.php");


$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-m-01');
$to_date = isset($_GET['to_date']) ? $_GET['to_date'] : date('Y-m-d');
$customer_filter = isset($_GET['customer']) ? $_GET['customer'] : 'all';
$account_filter = isset($_GET['account']) ? $_GET['account'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';




$accounts_query = "SELECT l.id, l.ledger_name FROM ledgers l 
                   JOIN groups g ON l.group_id = g.id 
                   WHERE g.group_name IN ('Cash-in-Hand', 'Bank Accounts') 
                   AND l.status = 'Enable' 
                   ORDER BY l.ledger_name";
$accounts_result = mysqli_query($con, $accounts_query);


$receipt_query = "SELECT 
    rv.id,
    rv.voucher_no,
    rv.voucher_date,
    rv.reference_no,
    rv.total_amount,
    rv.status,
    rv.narration,
    l.ledger_name as cash_bank_account,
    CASE 
        WHEN c.id IS NOT NULL THEN CONCAT(c.firstname, ' ', c.lastname)
        ELSE 'Walk-in Customer'
    END as customer_name
    FROM receipt_vouchers rv 
    LEFT JOIN ledgers l ON rv.cash_bank_ledger_id = l.id
    LEFT JOIN customers c ON rv.customer_id = c.id
    WHERE rv.voucher_date BETWEEN ? AND ?";

$params = [$from_date, $to_date];
$types = "ss";


if ($customer_filter != 'all') {
    $receipt_query .= " AND rv.customer_id = ?";
    $params[] = $customer_filter;
    $types .= "i";
}

if ($account_filter != 'all') {
    $receipt_query .= " AND rv.cash_bank_ledger_id = ?";
    $params[] = $account_filter;
    $types .= "i";
}

if (!empty($search)) {
    $receipt_query .= " AND (rv.voucher_no LIKE ? OR rv.reference_no LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "ss";
}

$receipt_query .= " ORDER BY rv.voucher_date DESC, rv.id DESC";


$receipt_result = false;
$receipts = [];


$table_check = mysqli_query($con, "SHOW TABLES LIKE 'receipt_vouchers'");
$table_exists = mysqli_num_rows($table_check) > 0;

if ($table_exists) {
    $stmt = mysqli_prepare($con, $receipt_query);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $receipt_result = mysqli_stmt_get_result($stmt);
        
        if ($receipt_result) {
            while ($row = mysqli_fetch_assoc($receipt_result)) {
                $receipts[] = $row;
            }
        }
        mysqli_stmt_close($stmt);
    }
}
?>

    <div class="header-container">
        <div class="header">
            <div class="breadcrumb">Transaction -> Cash/Bank Receipt -> Voucher List</div>
            <div class="title">Receipt Vouchers</div>
        </div>
        <button class="close-btn" onclick="window.location.href='index.php'" title="Close">×</button>
    </div>

    <div class="container">
        <?php if (!$table_exists): ?>
            <div class="setup-notice">
                <strong>Notice:</strong> Receipt vouchers table not found. Please run the SQL setup script to create the required table structure.
            </div>
        <?php endif; ?>

        <form method="GET" action="">
            <div class="filter-section">
                <div class="filter-row">
                    <div class="filter-group">
                        <label>From:</label>
                        <input type="date" name="from_date" value="<?php echo htmlspecialchars($from_date); ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label>To:</label>
                        <input type="date" name="to_date" value="<?php echo htmlspecialchars($to_date); ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label>Customer:</label>
                        <select name="customer">
                            <option value="all">All Customers</option>
                            <?php 
                            if ($customers_result && mysqli_num_rows($customers_result) > 0) {
                                mysqli_data_seek($customers_result, 0);
                                while ($customer = mysqli_fetch_assoc($customers_result)): ?>
                                    <option value="<?php echo $customer['id']; ?>" 
                                        <?php echo ($customer_filter == $customer['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($customer['customer_name']); ?>
                                    </option>
                                <?php endwhile;
                            } ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label>Cash/Bank:</label>
                        <select name="account">
                            <option value="all">All Accounts</option>
                            <?php 
                            if ($accounts_result && mysqli_num_rows($accounts_result) > 0) {
                                mysqli_data_seek($accounts_result, 0);
                                while ($account = mysqli_fetch_assoc($accounts_result)): ?>
                                    <option value="<?php echo $account['id']; ?>" 
                                        <?php echo ($account_filter == $account['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($account['ledger_name']); ?>
                                    </option>
                                <?php endwhile;
                            } ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label>Search:</label>
                        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                               placeholder="Voucher No, Reference...">
                    </div>
                    
                    <div class="filter-group">
                        <button type="submit" class="btn btn-primary">Filter</button>
                        <button type="button" class="btn" onclick="window.location.href='?'">Reset</button>
                    </div>
                </div>
            </div>
        </form>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Voucher No</th>
                        <th>Cash/Bank Account</th>
                        <th>Customer/Party</th>
                        <th>Total Amount</th>
                        <th>Reference</th>
                        <th>Status</th>
                        <th>Narration</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($table_exists && !empty($receipts)): ?>
                        <?php foreach ($receipts as $receipt): ?>
                            <tr onclick="viewReceipt('<?php echo $receipt['voucher_no']; ?>')" style="cursor: pointer;" title="Click to view details">
                                <td><?php echo date('d-m-Y', strtotime($receipt['voucher_date'])); ?></td>
                                <td><?php echo htmlspecialchars($receipt['voucher_no']); ?></td>
                                <td><?php echo htmlspecialchars($receipt['cash_bank_account']); ?></td>
                                <td><?php echo htmlspecialchars($receipt['customer_name']); ?></td>
                                <td class="amount">₹<?php echo number_format($receipt['total_amount'], 2); ?></td>
                                <td><?php echo htmlspecialchars($receipt['reference_no']); ?></td>
                                <td class="center">
                                    <span class="<?php echo ($receipt['status'] == 'Active') ? 'status-active' : 'status-cancelled'; ?>">
                                        <?php echo htmlspecialchars($receipt['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars(substr($receipt['narration'], 0, 50)); ?>
                                    <?php if (strlen($receipt['narration']) > 50) echo '...'; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="no-data">
                                <?php if (!$table_exists): ?>
                                    Receipt vouchers table not found. Please create the table first.
                                <?php else: ?>
                                    No receipt vouchers found for the selected criteria.
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($table_exists && !empty($receipts)): ?>
            <div style="margin-top: 10px; font-size: 11px; color: #666;">
                Total Records: <?php echo count($receipts); ?>
                | Total Amount: ₹<?php echo number_format(array_sum(array_column($receipts, 'total_amount')), 2); ?>
            </div>
        <?php endif; ?>

        <div class="button-bar">
            <button type="button" class="btn" onclick="addReceipt()">Add</button>
            <button type="button" class="btn" onclick="editReceipt()">Edit</button>
            <button type="button" class="btn" onclick="deleteReceipt()">Delete</button>
            <button type="button" class="btn" onclick="cancelVoucher()">Cancel Voucher</button>
            <button type="button" class="btn" onclick="detailView()">Detail View</button>
            <button type="button" class="btn" onclick="printReport()">Print</button>
            <button type="button" class="btn" onclick="exportData()">Export</button>
        </div>
    </div>
  
<?php include_once("./section/foot.php");?>