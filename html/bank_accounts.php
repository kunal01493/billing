<?php
include_once("./includes/dbconfig.php");
include_once("./section/hading.php");

// Get filter parameters
$bank_filter = isset($_GET['bank']) ? $_GET['bank'] : 'all';
$account_type_filter = isset($_GET['account_type']) ? $_GET['account_type'] : 'all';
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Fetch banks for dropdown
$banks_query = "SELECT id, bank_name, branch_name FROM banks WHERE status = 'Enable' ORDER BY bank_name";
$banks_result = mysqli_query($con, $banks_query);

// Build the main query for bank accounts using the view
$accounts_query = "SELECT 
    l.id,
    l.ledger_name,
    l.ledger_code,
    l.account_number,
    l.account_type,
    l.current_balance,
    l.credit_limit,
    l.minimum_balance,
    l.opening_date,
    l.status,
    l.is_default,
    l.account_holder_name,
    b.bank_name,
    b.branch_name,
    b.ifsc_code,
    g.group_name,
    (SELECT COUNT(*) FROM bank_transactions bt WHERE bt.ledger_id = l.id) as transaction_count,
    (SELECT MAX(bt.transaction_date) FROM bank_transactions bt WHERE bt.ledger_id = l.id) as last_transaction_date
    FROM ledgers l
    LEFT JOIN banks b ON l.bank_id = b.id
    LEFT JOIN groups g ON l.group_id = g.id
    WHERE g.group_name IN ('Cash-in-Hand', 'Bank Accounts', 'Savings Bank', 'Current Bank', 'Fixed Deposits', 'Credit Cards')";

$params = [];
$types = "";

// Add filters
if ($bank_filter != 'all') {
    $accounts_query .= " AND l.bank_id = ?";
    $params[] = $bank_filter;
    $types .= "i";
}

if ($account_type_filter != 'all') {
    $accounts_query .= " AND l.account_type = ?";
    $params[] = $account_type_filter;
    $types .= "s";
}

if ($status_filter != 'all') {
    $accounts_query .= " AND l.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if (!empty($search)) {
    $accounts_query .= " AND (l.ledger_name LIKE ? OR l.account_number LIKE ? OR l.account_holder_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "sss";
}

$accounts_query .= " ORDER BY l.is_default DESC, b.bank_name, l.ledger_name";

// Execute the prepared statement
$accounts = [];

// Check if required tables exist
$table_check = mysqli_query($con, "SHOW TABLES LIKE 'ledgers'");
$table_exists = mysqli_num_rows($table_check) > 0;

if ($table_exists) {
    if (!empty($params)) {
        $stmt = mysqli_prepare($con, $accounts_query);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, $types, ...$params);
            mysqli_stmt_execute($stmt);
            $accounts_result = mysqli_stmt_get_result($stmt);
            
            if ($accounts_result) {
                while ($row = mysqli_fetch_assoc($accounts_result)) {
                    $accounts[] = $row;
                }
            }
            mysqli_stmt_close($stmt);
        }
    } else {
        $accounts_result = mysqli_query($con, $accounts_query);
        if ($accounts_result) {
            while ($row = mysqli_fetch_assoc($accounts_result)) {
                $accounts[] = $row;
            }
        }
    }
}

// Calculate totals
$total_balance = 0;
$cash_balance = 0;
$bank_balance = 0;
$fd_balance = 0;

foreach ($accounts as $account) {
    $total_balance += $account['current_balance'];
    
    switch ($account['group_name']) {
        case 'Cash-in-Hand':
            $cash_balance += $account['current_balance'];
            break;
        case 'Fixed Deposits':
            $fd_balance += $account['current_balance'];
            break;
        default:
            $bank_balance += $account['current_balance'];
            break;
    }
}
?>

<div class="header-container">
    <div class="header">
        <div class="breadcrumb">Masters → Bank Management</div>
        <div class="title">Bank Accounts Dashboard</div>
    </div>
    <button class="close-btn" onclick="window.location.href='index.php'" title="Close">×</button>
</div>

<div class="container">
    <?php if (!$table_exists): ?>
    <div class="setup-notice">
        <strong>⚠️ Notice:</strong> Bank accounts tables not found. Please run the SQL setup script to create the required table structure.
    </div>
    <?php else: ?>
    
    <!-- Enhanced Compact Summary Cards -->
    <div class="summary-section">
        <div class="summary-card cash" onclick="filterByType('Cash')">
            <h4>💰 Cash in Hand</h4>
            <div class="amount">₹<?php echo number_format($cash_balance, 2); ?></div>
        </div>
        <div class="summary-card bank" onclick="filterByType('Bank')">
            <h4>🏦 Bank Balance</h4>
            <div class="amount">₹<?php echo number_format($bank_balance, 2); ?></div>
        </div>
        <div class="summary-card fd" onclick="filterByType('Fixed Deposit')">
            <h4>📈 Fixed Deposits</h4>
            <div class="amount">₹<?php echo number_format($fd_balance, 2); ?></div>
        </div>
        <div class="summary-card total">
            <h4>💎 Total Balance</h4>
            <div class="amount">₹<?php echo number_format($total_balance, 2); ?></div>
        </div>
    </div>

    <!-- Enhanced Compact Filter Section -->
    <div class="filter-section">
        <form method="GET" action="" id="filterForm">
            <div class="filter-row">
                <div class="filter-group">
                    <label for="bank">🏦 Bank:</label>
                    <select name="bank" id="bank" onchange="applyFilter()">
                        <option value="all" <?php echo ($bank_filter == 'all') ? 'selected' : ''; ?>>All Banks</option>
                        <?php
                        if ($banks_result && mysqli_num_rows($banks_result) > 0) {
                            mysqli_data_seek($banks_result, 0);
                            while ($bank = mysqli_fetch_assoc($banks_result)) {
                                $selected = ($bank_filter == $bank['id']) ? 'selected' : '';
                                echo "<option value='{$bank['id']}' $selected>{$bank['bank_name']} - {$bank['branch_name']}</option>";
                            }
                        }
                        ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="account_type">📊 Type:</label>
                    <select name="account_type" id="account_type" onchange="applyFilter()">
                        <option value="all" <?php echo ($account_type_filter == 'all') ? 'selected' : ''; ?>>All Types</option>
                        <option value="Cash" <?php echo ($account_type_filter == 'Cash') ? 'selected' : ''; ?>>💰 Cash</option>
                        <option value="Savings" <?php echo ($account_type_filter == 'Savings') ? 'selected' : ''; ?>>💳 Savings</option>
                        <option value="Current" <?php echo ($account_type_filter == 'Current') ? 'selected' : ''; ?>>🏢 Current</option>
                        <option value="Fixed Deposit" <?php echo ($account_type_filter == 'Fixed Deposit') ? 'selected' : ''; ?>>📈 Fixed Deposit</option>
                        <option value="Credit Card" <?php echo ($account_type_filter == 'Credit Card') ? 'selected' : ''; ?>>💎 Credit Card</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="status">📊 Status:</label>
                    <select name="status" id="status" onchange="applyFilter()">
                        <option value="all" <?php echo ($status_filter == 'all') ? 'selected' : ''; ?>>All Status</option>
                        <option value="Enable" <?php echo ($status_filter == 'Enable') ? 'selected' : ''; ?>>✅ Active</option>
                        <option value="Disable" <?php echo ($status_filter == 'Disable') ? 'selected' : ''; ?>>❌ Inactive</option>
                        <option value="Closed" <?php echo ($status_filter == 'Closed') ? 'selected' : ''; ?>>🔒 Closed</option>
                        <option value="Frozen" <?php echo ($status_filter == 'Frozen') ? 'selected' : ''; ?>>🧊 Frozen</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="search">🔍 Search:</label>
                    <input type="text" name="search" id="search" placeholder="Search..." 
                           value="<?php echo htmlspecialchars($search); ?>" oninput="debounceSearch()">
                </div>

                <div class="filter-group">
                    <button type="submit" class="btn btn-primary" id="filterBtn">
                        <span class="btn-text">Filter</span>
                        <span class="loading" style="display: none;"></span>
                    </button>
                    <button type="button" class="btn" onclick="clearFilters()">Clear</button>
                </div>
            </div>
        </form>
    </div>

    <!-- Enhanced Compact Accounts Table -->
    <div class="table-container">
        <?php if (empty($accounts)): ?>
        <div class="no-data">
            <p>📋 No bank accounts found matching your criteria.</p>
            <a href="bank_account_add.php">➕ Click here to add a new account</a>
        </div>
        <?php else: ?>
        <div style="overflow-x: auto;">
            <table id="accountsTable">
                <thead>
                    <tr>
                        <th onclick="sortTable(0)">S.No ⇅</th>
                        <th onclick="sortTable(1)">Account Name ⇅</th>
                        <th onclick="sortTable(2)">Account No ⇅</th>
                        <th onclick="sortTable(3)">Holder ⇅</th>
                        <th onclick="sortTable(4)">Bank ⇅</th>
                        <th onclick="sortTable(5)">IFSC ⇅</th>
                        <th onclick="sortTable(6)">Type ⇅</th>
                        <th onclick="sortTable(7)">Balance ⇅</th>
                        <th onclick="sortTable(8)">Status ⇅</th>
                        <th onclick="sortTable(9)">Transactions ⇅</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sr_no = 1;
                    foreach ($accounts as $account):
                        $row_class = 'interactive-row';
                        if ($account['is_default'] == 1) {
                            $row_class .= ' default-account';
                        }
                        
                        switch (strtolower($account['account_type'])) {
                            case 'cash':
                                $row_class .= ' account-type-cash';
                                $type_icon = '💰';
                                break;
                            case 'savings':
                                $row_class .= ' account-type-savings';
                                $type_icon = '💳';
                                break;
                            case 'current':
                                $row_class .= ' account-type-current';
                                $type_icon = '🏢';
                                break;
                            case 'fixed deposit':
                                $row_class .= ' account-type-fd';
                                $type_icon = '📈';
                                break;
                            case 'credit card':
                                $row_class .= ' account-type-cc';
                                $type_icon = '💎';
                                break;
                            default:
                                $type_icon = '📊';
                        }
                    ?>
                    <tr class="<?php echo trim($row_class); ?>" onclick="selectRow(this)">
                        <td class="center"><?php echo $sr_no++; ?></td>
                        <td>
                            <?php 
                            echo htmlspecialchars($account['ledger_name']);
                            if ($account['is_default'] == 1) {
                                echo ' <span style="color: #ff8c00; font-weight: bold;">⭐</span>';}
                            ?>
                        </td>
                        <td class="center"><?php echo htmlspecialchars($account['account_number'] ?: 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($account['account_holder_name'] ?: 'N/A'); ?></td>
                        <td>
                            <?php 
                            if ($account['bank_name']) {
                                echo htmlspecialchars($account['bank_name']);
                                if ($account['branch_name']) {
                                    echo '<br><small style="opacity: 0.7;">' . htmlspecialchars($account['branch_name']) . '</small>';
                                }
                            } else {
                                echo 'Cash Account';
                            }
                            ?>
                        </td>
                        <td class="center"><?php echo htmlspecialchars($account['ifsc_code'] ?: '-'); ?></td>
                        <td class="center"><?php echo $type_icon . ' ' . htmlspecialchars($account['account_type']); ?></td>
                        <td class="amount <?php echo ($account['current_balance'] >= 0) ? 'balance-positive' : 'balance-negative'; ?>">
                            ₹<?php echo number_format($account['current_balance'], 2); ?>
                        </td>
                        <td class="center">
                            <span class="status-<?php echo strtolower($account['status']); ?>">
                                <?php echo htmlspecialchars($account['status']); ?>
                            </span>
                        </td>
                        <td class="center">
                            <?php 
                            echo $account['transaction_count']; 
                            if ($account['last_transaction_date']) {
                                echo '<br><small style="opacity: 0.7;">' . date('d/m/Y', strtotime($account['last_transaction_date'])) . '</small>';
                            }
                            ?>
                        </td>
                        <td class="center">
                            <div style="display: flex; gap: 0.25rem; justify-content: center; flex-wrap: wrap;">
                                <button onclick="viewAccount(<?php echo $account['id']; ?>)" class="btn btn-action" title="View Details" style="background: #3498db; color: white;">👁️</button>
                                <button onclick="editAccount(<?php echo $account['id']; ?>)" class="btn btn-action" title="Edit Account" style="background: #f39c12; color: white;">✏️</button>
                                <button onclick="viewTransactions(<?php echo $account['id']; ?>)" class="btn btn-action" title="Transactions" style="background: #27ae60; color: white;">💰</button>
                                <?php if ($account['status'] != 'Closed'): ?>
                                <button onclick="toggleStatus(<?php echo $account['id']; ?>, '<?php echo $account['status']; ?>')" class="btn btn-action" title="Toggle Status" style="background: #e74c3c; color: white;">🔄</button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- Enhanced Compact Action Buttons -->
    <div class="button-bar">
        <button onclick="window.location.href='bank_account_add.php'" class="btn btn-primary">
            ➕ Add New Account
        </button>
        <button onclick="window.location.href='banks_list.php'" class="btn">
            🏦 Manage Banks
        </button>
        <button onclick="exportAccounts()" class="btn">
            📊 Export Data
        </button>
        <button onclick="printReport()" class="btn">
            🖨️ Print Report
        </button>
        <button onclick="refreshData()" class="btn">
            🔄 Refresh
        </button>
    </div>

    <?php endif; ?>
</div>
<script src="js/transcation.js"></script>
<style media="print">
    @media print {
        .header-container, .filter-section, .button-bar {
            display: none !important;
        }
        
        .container {
            max-width: none !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        
        .table-container {
            box-shadow: none !important;
            border: 1px solid #000 !important;
        }
        
        table {
            font-size: 10px !important;
        }
        
        .btn-action {
            display: none !important;
        }
        
        .summary-section {
            display: block !important;
            margin-bottom: 20px !important;
        }
        
        .summary-card {
            display: inline-block !important;
            width: 23% !important;
            margin-right: 2% !important;
            box-shadow: none !important;
            border: 1px solid #000 !important;
        }
    }
</style>
<?php
include_once("./section/foot.php");
?>