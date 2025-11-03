<?php
include_once("./includes/dbconfig.php");
include_once("./section/hading.php");


$group_filter = isset($_GET['group_id']) ? $_GET['group_id'] : 'all';
$balance_type_filter = isset($_GET['balance_type']) ? $_GET['balance_type'] : 'all';
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';


$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = isset($_GET['per_page']) && is_numeric($_GET['per_page']) ? (int)$_GET['per_page'] : 10;
$records_per_page = max(5, min(100, $records_per_page)); 
$offset = ($page - 1) * $records_per_page;


$groups_query = "SELECT id, group_name, group_type FROM groups WHERE status = 'Enable' ORDER BY group_type, group_name";
$groups_result = mysqli_query($con, $groups_query);


$count_query = "SELECT COUNT(*) as total_count
    FROM ledgers l
    LEFT JOIN groups g ON l.group_id = g.id
    WHERE 1=1";


$ledgers_query = "SELECT 
    l.id,
    l.ledger_name,
    l.ledger_alias,
    l.group_id,
    l.opening_balance,
    l.balance_type,
    l.opening_date,
    l.mailing_name,
    l.address,
    l.city,
    l.state,
    l.country,
    l.pincode,
    l.phone,
    l.mobile,
    l.email,
    l.website,
    l.pan_no,
    l.gstin_uin,
    l.registration_type,
    l.tax_type,
    l.tax_percentage,
    l.set_alter_gst_details,
    l.bank_account_holder,
    l.bank_account_no,
    l.bank_ifsc_code,
    l.bank_swift_code,
    l.bank_name,
    l.bank_branch,
    l.enable_cheque_printing,
    l.auto_reconciliation,
    l.enable_epayments,
    l.notional_bank_postdated,
    l.credit_limit,
    l.credit_days,
    l.maintain_bill_wise,
    l.default_credit_period,
    l.check_credit_days_voucher,
    l.cost_centres_applicable,
    l.provide_bank_details,
    l.status,
    l.created_at,
    l.updated_at,
    g.group_name,
    g.group_type
    FROM ledgers l
    LEFT JOIN groups g ON l.group_id = g.id
    WHERE 1=1";

$params = [];
$types = "";


$filter_conditions = "";
if ($group_filter != 'all') {
    $filter_conditions .= " AND l.group_id = ?";
    $params[] = $group_filter;
    $types .= "i";
}

if ($balance_type_filter != 'all') {
    $filter_conditions .= " AND l.balance_type = ?";
    $params[] = $balance_type_filter;
    $types .= "s";
}

if ($status_filter != 'all') {
    $filter_conditions .= " AND l.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if (!empty($search)) {
    $filter_conditions .= " AND (l.ledger_name LIKE ? OR l.ledger_alias LIKE ? OR l.bank_account_no LIKE ? OR l.pan_no LIKE ? OR l.gstin_uin LIKE ? OR l.email LIKE ? OR l.phone LIKE ? OR l.mobile LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "ssssssss";
}


$count_query .= $filter_conditions;
$ledgers_query .= $filter_conditions;


$ledgers_query .= " ORDER BY g.group_type, g.group_name, l.ledger_name LIMIT ? OFFSET ?";
$pagination_params = $params;
$pagination_params[] = $records_per_page;
$pagination_params[] = $offset;
$pagination_types = $types . "ii";


$ledgers = [];
$total_records = 0;
$total_pages = 0;


$table_check = mysqli_query($con, "SHOW TABLES LIKE 'ledgers'");
$table_exists = mysqli_num_rows($table_check) > 0;

if ($table_exists) {
    
    if (!empty($params)) {
        $count_stmt = mysqli_prepare($con, $count_query);
        if ($count_stmt) {
            mysqli_stmt_bind_param($count_stmt, $types, ...$params);
            mysqli_stmt_execute($count_stmt);
            $count_result = mysqli_stmt_get_result($count_stmt);
            if ($count_result) {
                $count_row = mysqli_fetch_assoc($count_result);
                $total_records = $count_row['total_count'];
            }
            mysqli_stmt_close($count_stmt);
        }
    } else {
        $count_result = mysqli_query($con, $count_query);
        if ($count_result) {
            $count_row = mysqli_fetch_assoc($count_result);
            $total_records = $count_row['total_count'];
        }
    }

    
    $total_pages = ceil($total_records / $records_per_page);
    
    
    $page = max(1, min($page, $total_pages));

    
    if (!empty($pagination_params)) {
        $stmt = mysqli_prepare($con, $ledgers_query);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, $pagination_types, ...$pagination_params);
            mysqli_stmt_execute($stmt);
            $ledgers_result = mysqli_stmt_get_result($stmt);
            
            if ($ledgers_result) {
                while ($row = mysqli_fetch_assoc($ledgers_result)) {
                    $ledgers[] = $row;
                }
            }
            mysqli_stmt_close($stmt);
        }
    } else {
        
        $ledgers_query_with_pagination = "SELECT 
            l.id,
            l.ledger_name,
            l.ledger_alias,
            l.group_id,
            l.opening_balance,
            l.balance_type,
            l.opening_date,
            l.mailing_name,
            l.address,
            l.city,
            l.state,
            l.country,
            l.pincode,
            l.phone,
            l.mobile,
            l.email,
            l.website,
            l.pan_no,
            l.gstin_uin,
            l.registration_type,
            l.tax_type,
            l.tax_percentage,
            l.set_alter_gst_details,
            l.bank_account_holder,
            l.bank_account_no,
            l.bank_ifsc_code,
            l.bank_swift_code,
            l.bank_name,
            l.bank_branch,
            l.enable_cheque_printing,
            l.auto_reconciliation,
            l.enable_epayments,
            l.notional_bank_postdated,
            l.credit_limit,
            l.credit_days,
            l.maintain_bill_wise,
            l.default_credit_period,
            l.check_credit_days_voucher,
            l.cost_centres_applicable,
            l.provide_bank_details,
            l.status,
            l.created_at,
            l.updated_at,
            g.group_name,
            g.group_type
            FROM ledgers l
            LEFT JOIN groups g ON l.group_id = g.id
            ORDER BY g.group_type, g.group_name, l.ledger_name 
            LIMIT $records_per_page OFFSET $offset";
        
        $ledgers_result = mysqli_query($con, $ledgers_query_with_pagination);
        if ($ledgers_result) {
            while ($row = mysqli_fetch_assoc($ledgers_result)) {
                $ledgers[] = $row;
            }
        }
    }
}


$stats_query = "SELECT 
    g.group_type, 
    COUNT(*) as count,
    SUM(CASE WHEN l.balance_type = 'Dr' THEN l.opening_balance ELSE -l.opening_balance END) as total_balance
    FROM ledgers l 
    LEFT JOIN groups g ON l.group_id = g.id
    WHERE 1=1" . $filter_conditions . "
    GROUP BY g.group_type";

$asset_count = 0;
$liability_count = 0;
$income_count = 0;
$expense_count = 0;
$asset_balance = 0;
$liability_balance = 0;
$income_balance = 0;
$expense_balance = 0;

if ($table_exists) {
    if (!empty($params)) {
        $stats_stmt = mysqli_prepare($con, $stats_query);
        if ($stats_stmt) {
            mysqli_stmt_bind_param($stats_stmt, $types, ...$params);
            mysqli_stmt_execute($stats_stmt);
            $stats_result = mysqli_stmt_get_result($stats_stmt);
            
            if ($stats_result) {
                while ($row = mysqli_fetch_assoc($stats_result)) {
                    switch ($row['group_type']) {
                        case 'Asset':
                            $asset_count = $row['count'];
                            $asset_balance = $row['total_balance'];
                            break;
                        case 'Liability':
                            $liability_count = $row['count'];
                            $liability_balance = $row['total_balance'];
                            break;
                        case 'Income':
                            $income_count = $row['count'];
                            $income_balance = $row['total_balance'];
                            break;
                        case 'Expense':
                            $expense_count = $row['count'];
                            $expense_balance = $row['total_balance'];
                            break;
                    }
                }
            }
            mysqli_stmt_close($stats_stmt);
        }
    } else {
        $stats_result = mysqli_query($con, $stats_query);
        if ($stats_result) {
            while ($row = mysqli_fetch_assoc($stats_result)) {
                switch ($row['group_type']) {
                    case 'Asset':
                        $asset_count = $row['count'];
                        $asset_balance = $row['total_balance'];
                        break;
                    case 'Liability':
                        $liability_count = $row['count'];
                        $liability_balance = $row['total_balance'];
                        break;
                    case 'Income':
                        $income_count = $row['count'];
                        $income_balance = $row['total_balance'];
                        break;
                    case 'Expense':
                        $expense_count = $row['count'];
                        $expense_balance = $row['total_balance'];
                        break;
                }
            }
        }
    }
}


$start_record = $total_records > 0 ? $offset + 1 : 0;
$end_record = min($offset + $records_per_page, $total_records);
?>

<div class="header-container">
    <div class="header">
        <div class="breadcrumb">Masters → Ledger Management</div>
        <div class="title">Ledgers Dashboard</div>
    </div>
    <button class="close-btn" onclick="window.location.href='index.php'" title="Close">×</button>
</div>

<div class="container">
    <?php if (!$table_exists): ?>
    <div class="setup-notice">
        <strong>⚠️ Notice:</strong> Ledgers table not found. Please run the SQL setup script to create the required
        table structure.
    </div>
    <?php else: ?>

    <!-- Enhanced Compact Summary Cards -->
    <div class="summary-section">
        <div class="summary-card cash" onclick="filterByType('Asset')">
            <h4>🏢 Assets</h4>
            <div class="amount"><?php echo $asset_count; ?> Ledgers</div>
            <div class="balance">₹<?php echo number_format($asset_balance, 2); ?></div>
        </div>
        <div class="summary-card bank" onclick="filterByType('Liability')">
            <h4>💳 Liabilities</h4>
            <div class="amount"><?php echo $liability_count; ?> Ledgers</div>
            <div class="balance">₹<?php echo number_format($liability_balance, 2); ?></div>
        </div>
        <div class="summary-card fd" onclick="filterByType('Income')">
            <h4>📈 Income</h4>
            <div class="amount"><?php echo $income_count; ?> Ledgers</div>
            <div class="balance">₹<?php echo number_format($income_balance, 2); ?></div>
        </div>
        <div class="summary-card total" onclick="filterByType('Expense')">
            <h4>📉 Expenses</h4>
            <div class="amount"><?php echo $expense_count; ?> Ledgers</div>
            <div class="balance">₹<?php echo number_format($expense_balance, 2); ?></div>
        </div>
    </div>

    <!-- Enhanced Compact Filter Section -->
    <div class="filter-section">
        <form method="GET" action="" id="filterForm">
            <input type="hidden" name="page" value="1" id="hiddenPage">
            <div class="filter-row">
                <div class="filter-group">
                    <label for="group_id">📊 Group:</label>
                    <select name="group_id" id="group_id" onchange="applyFilter()">
                        <option value="all" <?php echo ($group_filter == 'all') ? 'selected' : ''; ?>>All Groups
                        </option>
                        <?php
                        if ($groups_result && mysqli_num_rows($groups_result) > 0) {
                            mysqli_data_seek($groups_result, 0);
                            $current_type = '';
                            while ($group = mysqli_fetch_assoc($groups_result)) {
                                if ($current_type != $group['group_type']) {
                                    if ($current_type != '') echo '</optgroup>';
                                    $type_icons = ['Asset' => '🏢', 'Liability' => '💳', 'Income' => '📈', 'Expense' => '📉'];
                                    echo '<optgroup label="' . $type_icons[$group['group_type']] . ' ' . $group['group_type'] . '">';
                                    $current_type = $group['group_type'];
                                }
                                $selected = ($group_filter == $group['id']) ? 'selected' : '';
                                echo "<option value='{$group['id']}' $selected>{$group['group_name']}</option>";
                            }
                            if ($current_type != '') echo '</optgroup>';
                        }
                        ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="balance_type">💰 Balance:</label>
                    <select name="balance_type" id="balance_type" onchange="applyFilter()">
                        <option value="all" <?php echo ($balance_type_filter == 'all') ? 'selected' : ''; ?>>All Types
                        </option>
                        <option value="Dr" <?php echo ($balance_type_filter == 'Dr') ? 'selected' : ''; ?>>💳 Debit
                        </option>
                        <option value="Cr" <?php echo ($balance_type_filter == 'Cr') ? 'selected' : ''; ?>>💰 Credit
                        </option>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="status">📊 Status:</label>
                    <select name="status" id="status" onchange="applyFilter()">
                        <option value="all" <?php echo ($status_filter == 'all') ? 'selected' : ''; ?>>All Status
                        </option>
                        <option value="Active" <?php echo ($status_filter == 'Active') ? 'selected' : ''; ?>>✅ Active
                        </option>
                        <option value="Inactive" <?php echo ($status_filter == 'Inactive') ? 'selected' : ''; ?>>❌
                            Inactive</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="search">🔍 Search:</label>
                    <input type="text" name="search" id="search" placeholder="Search ledgers..."
                        value="<?php echo htmlspecialchars($search); ?>" oninput="debounceSearch()">
                </div>

                <div class="filter-group">
                    <label for="per_page">📄 Per Page:</label>
                    <select name="per_page" id="per_page" onchange="applyFilter()">
                        <option value="5" <?php echo ($records_per_page == 5) ? 'selected' : ''; ?>>5</option>
                        <option value="10" <?php echo ($records_per_page == 10) ? 'selected' : ''; ?>>10</option>
                        <option value="25" <?php echo ($records_per_page == 25) ? 'selected' : ''; ?>>25</option>
                        <option value="50" <?php echo ($records_per_page == 50) ? 'selected' : ''; ?>>50</option>
                        <option value="100" <?php echo ($records_per_page == 100) ? 'selected' : ''; ?>>100</option>
                    </select>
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

    <!-- Pagination Info -->
    <?php if ($total_records > 0): ?>
    <div class="pagination-info">
        <div class="info-text">
            Showing <?php echo $start_record; ?> to <?php echo $end_record; ?> of <?php echo $total_records; ?> entries
            <?php if ($total_pages > 1): ?>
            (Page <?php echo $page; ?> of <?php echo $total_pages; ?>)
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Enhanced Compact Ledgers Table -->
    <div class="table-container">
        <?php if (empty($ledgers)): ?>
        <div class="no-data">
            <p>📋 No ledgers found matching your criteria.</p>
            <a href="ledger_add.php">➕ Click here to add a new ledger</a>
        </div>
        <?php else: ?>
        <div style="overflow-x: auto;">
            <table id="ledgersTable">
                <thead>
                    <tr>
                        <th onclick="sortTable(0)">S.No ⇅</th>
                        <th onclick="sortTable(1)">Ledger Name ⇅</th>
                        <th onclick="sortTable(2)">Alias ⇅</th>
                        <th onclick="sortTable(3)">Group ⇅</th>
                        <th onclick="sortTable(4)">Type ⇅</th>
                        <th onclick="sortTable(5)">Opening Balance ⇅</th>
                        <th onclick="sortTable(6)">Balance Type ⇅</th>
                        <th onclick="sortTable(7)">Contact ⇅</th>
                        <th onclick="sortTable(8)">Bank Details ⇅</th>
                        <th onclick="sortTable(9)">Tax Details ⇅</th>
                        <th onclick="sortTable(10)">Status ⇅</th>
                        <th onclick="sortTable(11)">Created ⇅</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sr_no = $start_record;
                    foreach ($ledgers as $ledger):
                        $row_class = 'interactive-row';
                        
                        switch (strtolower($ledger['group_type'])) {
                            case 'asset':
                                $row_class .= ' account-type-savings';
                                $type_icon = '🏢';
                                break;
                            case 'liability':
                                $row_class .= ' account-type-current';
                                $type_icon = '💳';
                                break;
                            case 'income':
                                $row_class .= ' account-type-fd';
                                $type_icon = '📈';
                                break;
                            case 'expense':
                                $row_class .= ' account-type-cc';
                                $type_icon = '📉';
                                break;
                            default:
                                $type_icon = '📊';
                        }
                    ?>
                    <tr class="<?php echo trim($row_class); ?>" onclick="selectRow(this)">
                        <td class="center"><?php echo $sr_no++; ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars($ledger['ledger_name']); ?></strong>
                            <?php if ($ledger['mailing_name'] && $ledger['mailing_name'] != $ledger['ledger_name']): ?>
                            <br><small
                                style="opacity: 0.7;"><?php echo htmlspecialchars($ledger['mailing_name']); ?></small>
                            <?php endif; ?>
                            <?php if ($ledger['city'] || $ledger['state']): ?>
                            <br><small style="opacity: 0.6;">
                                <?php echo implode(', ', array_filter([htmlspecialchars($ledger['city']), htmlspecialchars($ledger['state'])])); ?>
                            </small>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($ledger['ledger_alias'] ?: 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($ledger['group_name']); ?></td>
                        <td class="center"><?php echo $type_icon . ' ' . htmlspecialchars($ledger['group_type']); ?>
                        </td>
                        <td class="right">
                            <strong>₹<?php echo number_format($ledger['opening_balance'], 2); ?></strong>
                        </td>
                        <td class="center">
                            <span class="balance-<?php echo strtolower($ledger['balance_type']); ?>">
                                <?php echo $ledger['balance_type'] == 'Dr' ? '💳 Dr' : '💰 Cr'; ?>
                            </span>
                        </td>
                        <td class="center" style="font-size: 0.9em;">
                            <?php 
                            $contact_info = [];
                            if ($ledger['email']) $contact_info[] = '<span title="Email">📧 ' . htmlspecialchars($ledger['email']) . '</span>';
                            if ($ledger['phone']) $contact_info[] = '<span title="Phone">📞 ' . htmlspecialchars($ledger['phone']) . '</span>';
                            if ($ledger['mobile']) $contact_info[] = '<span title="Mobile">📱 ' . htmlspecialchars($ledger['mobile']) . '</span>';
                            if ($ledger['website']) $contact_info[] = '<span title="Website">🌐 ' . htmlspecialchars($ledger['website']) . '</span>';
                            
                            if (!empty($contact_info)) {
                                echo implode('<br>', $contact_info);
                            } else {
                                echo '<span style="opacity: 0.5;">N/A</span>';
                            }
                            ?>
                        </td>
                        <td class="center" style="font-size: 0.9em;">
                            <?php 
                            $bank_info = [];
                            if ($ledger['bank_account_no']) {
                                $bank_info[] = '<span style="font-family: monospace;" title="Account No">🏦 ' . htmlspecialchars($ledger['bank_account_no']) . '</span>';
                            }
                            if ($ledger['bank_name']) {
                                $bank_info[] = '<span title="Bank">' . htmlspecialchars($ledger['bank_name']) . '</span>';
                            }
                            if ($ledger['bank_ifsc_code']) {
                                $bank_info[] = '<span style="font-family: monospace;" title="IFSC">🔑 ' . htmlspecialchars($ledger['bank_ifsc_code']) . '</span>';
                            }
                            
                            if (!empty($bank_info)) {
                                echo implode('<br>', $bank_info);
                            } else {
                                echo '<span style="opacity: 0.5;">N/A</span>';
                            }
                            ?>
                        </td>
                        <td class="center" style="font-size: 0.9em;">
                            <?php 
                            $tax_info = [];
                            if ($ledger['pan_no']) {
                                $tax_info[] = '<span style="font-family: monospace;" title="PAN">🆔 ' . htmlspecialchars($ledger['pan_no']) . '</span>';
                            }
                            if ($ledger['gstin_uin']) {
                                $tax_info[] = '<span style="font-family: monospace;" title="GSTIN">📄 ' . htmlspecialchars($ledger['gstin_uin']) . '</span>';
                            }
                            if ($ledger['registration_type']) {
                                $tax_info[] = '<span title="Registration Type">📋 ' . htmlspecialchars($ledger['registration_type']) . '</span>';
                            }
                            
                            if (!empty($tax_info)) {
                                echo implode('<br>', $tax_info);
                            } else {
                                echo '<span style="opacity: 0.5;">N/A</span>';
                            }
                            ?>
                        </td>
                        <td class="center">
                            <span class="status-<?php echo strtolower($ledger['status']); ?>">
                                <?php echo htmlspecialchars($ledger['status']); ?>
                            </span>
                        </td>
                        <td class="center"><?php echo date('d/m/Y', strtotime($ledger['created_at'])); ?></td>
                        <td class="center">
                            <div style="display: flex; gap: 0.25rem; justify-content: center; flex-wrap: wrap;">
                                <button onclick="editLedgerById(<?php echo $ledger['id']; ?>)" class="btn btn-action"
                                    title="Edit Ledger" style="background: #f39c12; color: white;">✏️</button>
                                <button onclick="deleteLedger(<?php echo $ledger['id']; ?>)" class="btn btn-action"
                                    title="Delete Ledger" style="background: #e74c3c; color: white;">🗑️</button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- Pagination Controls -->
    <?php if ($total_pages > 1): ?>
    <div class="pagination-container">
        <div class="pagination-controls">
            <?php
            
            $start_page = max(1, $page - 2);
            $end_page = min($total_pages, $page + 2);
            
            
            if ($page <= 3) {
                $end_page = min($total_pages, 5);
            }
            if ($page > $total_pages - 3) {
                $start_page = max(1, $total_pages - 4);
            }
            ?>

            <!-- First page and Previous buttons -->
            <?php if ($page > 1): ?>
            <button onclick="goToPage(1)" class="pagination-btn" title="First Page">⟪</button>
            <button onclick="goToPage(<?php echo $page - 1; ?>)" class="pagination-btn" title="Previous Page">❮</button>
            <?php else: ?>
            <button class="pagination-btn disabled" disabled title="First Page">⟪</button>
            <button class="pagination-btn disabled" disabled title="Previous Page">❮</button>
            <?php endif; ?>

            <!-- Show first page if not in range -->
            <?php if ($start_page > 1): ?>
            <button onclick="goToPage(1)" class="pagination-btn">1</button>
            <?php if ($start_page > 2): ?>
            <span class="pagination-dots">...</span>
            <?php endif; ?>
            <?php endif; ?>

            <!-- Page number buttons -->
            <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
            <?php if ($i == $page): ?>
            <button class="pagination-btn current" disabled><?php echo $i; ?></button>
            <?php else: ?>
            <button onclick="goToPage(<?php echo $i; ?>)" class="pagination-btn"><?php echo $i; ?></button>
            <?php endif; ?>
            <?php endfor; ?>

            <!-- Show last page if not in range -->
            <?php if ($end_page < $total_pages): ?>
            <?php if ($end_page < $total_pages - 1): ?>
            <span class="pagination-dots">...</span>
            <?php endif; ?>
            <button onclick="goToPage(<?php echo $total_pages; ?>)" class="pagination-btn"><?php echo $total_pages; ?></button>
            <?php endif; ?>

            <!-- Next and Last page buttons -->
            <?php if ($page < $total_pages): ?>
            <button onclick="goToPage(<?php echo $page + 1; ?>)" class="pagination-btn" title="Next Page">❯</button>
            <button onclick="goToPage(<?php echo $total_pages; ?>)" class="pagination-btn" title="Last Page">⟫</button>
            <?php else: ?>
            <button class="pagination-btn disabled" disabled title="Next Page">❯</button>
            <button class="pagination-btn disabled" disabled title="Last Page">⟫</button>
            <?php endif; ?>
        </div>
        
        <!-- Page input for direct navigation -->
        <div class="page-input-container">
            <label for="pageInput">Go to page:</label>
            <input type="number" id="pageInput" min="1" max="<?php echo $total_pages; ?>" value="<?php echo $page; ?>" onchange="goToInputPage()">
            <span>of <?php echo $total_pages; ?></span>
        </div>
    </div>
    <?php endif; ?>

    <!-- Action Buttons -->
    <div class="action-buttons">
        <button onclick="window.location.href='ledger_add.php'" class="btn btn-primary">➕ Add New Ledger</button>
        <button onclick="exportData()" class="btn btn-secondary">📤 Export Data</button>
       <button onclick="printLedgerData()" class="btn btn-secondary">🖨️ Print Report</button>
    </div>

    <?php endif; ?>
</div>

<!-- Loading Overlay -->
<div id="loadingOverlay" class="loading-overlay" style="display: none;">
    <div class="loading-spinner">
        <div class="spinner"></div>
        <p>Loading...</p>
    </div>
</div>

<!-- Confirmation Modal -->
<div id="confirmModal" class="modal" style="display: none;">
    <div class="modal-content">
        <h3>Confirm Action</h3>
        <p id="confirmMessage">Are you sure you want to perform this action?</p>
        <div class="modal-actions">
            <button onclick="confirmAction()" class="btn btn-primary">Yes, Proceed</button>
            <button onclick="closeModal()" class="btn btn-secondary">Cancel</button>
        </div>
    </div>
</div>
<script>

let searchTimeout;
let currentAction = null;
let currentLedgerId = null;
let sortDirection = {};


function applyFilter() {
    showLoading();
    document.getElementById('hiddenPage').value = '1';
    document.getElementById('filterForm').submit();
}

function clearFilters() {
    const url = new URL(window.location);
    url.searchParams.delete('group_id');
    url.searchParams.delete('balance_type');
    url.searchParams.delete('status');
    url.searchParams.delete('search');
    url.searchParams.delete('page');
    url.searchParams.set('per_page', '10');
    window.location.href = url.toString();
}

function filterByType(type) {
    const groupSelect = document.getElementById('group_id');
    const options = groupSelect.options;
    
    
    for (let i = 0; i < options.length; i++) {
        const optgroup = options[i].parentNode;
        if (optgroup.tagName === 'OPTGROUP' && optgroup.label.includes(type)) {
            if (options[i].value !== 'all') {
                groupSelect.value = options[i].value;
                applyFilter();
                break;
            }
        }
    }
}

function debounceSearch() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        applyFilter();
    }, 500);
}


function goToPage(pageNum) {
    if (pageNum < 1 || pageNum > <?php echo $total_pages; ?>) return;
    
    const url = new URL(window.location);
    url.searchParams.set('page', pageNum);
    showLoading();
    window.location.href = url.toString();
}

function goToInputPage() {
    const pageInput = document.getElementById('pageInput');
    const pageNum = parseInt(pageInput.value);
    
    if (pageNum >= 1 && pageNum <= <?php echo $total_pages; ?>) {
        goToPage(pageNum);
    } else {
        pageInput.value = <?php echo $page; ?>;
        alert('Please enter a valid page number between 1 and <?php echo $total_pages; ?>');
    }
}


function sortTable(columnIndex) {
    const table = document.getElementById('ledgersTable');
    const tbody = table.querySelector('tbody');
    const rows = Array.from(tbody.querySelectorAll('tr'));
    
    
    const currentDirection = sortDirection[columnIndex] || 'asc';
    const newDirection = currentDirection === 'asc' ? 'desc' : 'asc';
    sortDirection[columnIndex] = newDirection;
    
    
    rows.sort((a, b) => {
        const aValue = a.cells[columnIndex].textContent.trim();
        const bValue = b.cells[columnIndex].textContent.trim();
        
        
        if (columnIndex === 0 || columnIndex === 5) { 
            const aNum = parseFloat(aValue.replace(/[^\d.-]/g, ''));
            const bNum = parseFloat(bValue.replace(/[^\d.-]/g, ''));
            return newDirection === 'asc' ? aNum - bNum : bNum - aNum;
        }
        
        
        if (columnIndex === 11) { 
            const aDate = new Date(aValue.split('/').reverse().join('-'));
            const bDate = new Date(bValue.split('/').reverse().join('-'));
            return newDirection === 'asc' ? aDate - bDate : bDate - aDate;
        }
        
        
        const comparison = aValue.localeCompare(bValue);
        return newDirection === 'asc' ? comparison : -comparison;
    });
    
    
    tbody.innerHTML = '';
    rows.forEach(row => tbody.appendChild(row));
    
    
    updateSortIndicators(columnIndex, newDirection);
}

function updateSortIndicators(sortedColumn, direction) {
    const headers = document.querySelectorAll('#ledgersTable th[onclick]');
    headers.forEach((th, index) => {
        const text = th.textContent.replace(/\s*[⇅↑↓]\s*$/, '');
        if (index === sortedColumn) {
            th.textContent = text + (direction === 'asc' ? ' ↑' : ' ↓');
        } else {
            th.textContent = text + ' ⇅';
        }
    });
}


let selectedRows = [];

function selectRow(row) {
    const isSelected = row.classList.contains('selected');
    
    if (!isSelected) {
        
        document.querySelectorAll('.selected').forEach(r => r.classList.remove('selected'));
        selectedRows = [];
        
        row.classList.add('selected');
        selectedRows.push(row);
    } else {
        row.classList.remove('selected');
        selectedRows = selectedRows.filter(r => r !== row);
    }
    
    updateActionButtons();
}

function updateActionButtons() {
    const hasSelection = selectedRows.length > 0;
    
    console.log(`Selected ${selectedRows.length} rows`);
}


function editLedgerById(ledgerId) {
    window.location.href = `ledger_edit.php?id=${ledgerId}`;
}

function deleteLedger(ledgerId) {
    currentAction = 'delete';
    currentLedgerId = ledgerId;
    
    document.getElementById('confirmMessage').textContent = 
        'Are you sure you want to delete this ledger? This action cannot be undone.';
    document.getElementById('confirmModal').style.display = 'block';
}

function confirmAction() {
    if (currentAction === 'delete' && currentLedgerId) {
        showLoading();
        
        
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'ledger_delete.php';
        
        const idInput = document.createElement('input');
        idInput.type = 'hidden';
        idInput.name = 'id';
        idInput.value = currentLedgerId;
        
        form.appendChild(idInput);
        document.body.appendChild(form);
        form.submit();
    }
    
    closeModal();
}

function closeModal() {
    document.getElementById('confirmModal').style.display = 'none';
    currentAction = null;
    currentLedgerId = null;
}


function showLoading() {
    document.getElementById('loadingOverlay').style.display = 'flex';
    document.getElementById('filterBtn').disabled = true;
    const btnText = document.querySelector('#filterBtn .btn-text');
    const loading = document.querySelector('#filterBtn .loading');
    if (btnText && loading) {
        btnText.style.display = 'none';
        loading.style.display = 'inline-block';
    }
}

function hideLoading() {
    document.getElementById('loadingOverlay').style.display = 'none';
    document.getElementById('filterBtn').disabled = false;
    const btnText = document.querySelector('#filterBtn .btn-text');
    const loading = document.querySelector('#filterBtn .loading');
    if (btnText && loading) {
        btnText.style.display = 'inline';
        loading.style.display = 'none';
    }
}


document.addEventListener('keydown', function(e) {
    
    if (e.ctrlKey && e.key === 'f') {
        e.preventDefault();
        document.getElementById('search').focus();
    }
    
    
    if (e.ctrlKey && e.key === 'n') {
        e.preventDefault();
        window.location.href = 'ledger_add.php';
    }
    
    
    if (e.key === 'Escape') {
        closeModal();
    }
    
    
    if (e.ctrlKey && e.key === 'ArrowLeft' && <?php echo $page; ?> > 1) {
        goToPage(<?php echo $page - 1; ?>);
    }
    if (e.ctrlKey && e.key === 'ArrowRight' && <?php echo $page; ?> < <?php echo $total_pages; ?>) {
        goToPage(<?php echo $page + 1; ?>);
    }
});


document.addEventListener('DOMContentLoaded', function() {
    
    const searchInput = document.getElementById('search');
    if (searchInput && searchInput.value.trim() !== '') {
        searchInput.focus();
        searchInput.setSelectionRange(searchInput.value.length, searchInput.value.length);
    }
    
    
    addTooltips();
    
    
    setupAutoRefresh();
});

function addTooltips() {
    
    const tooltips = {
        '✏️': 'Edit Ledger (Ctrl+E)',
        '🗑️': 'Delete Ledger (Delete)',
        '➕': 'Add New Ledger (Ctrl+N)',
        '📤': 'Export Data (Ctrl+E)',
        '📥': 'Import Data (Ctrl+I)',
        '🖨️': 'Print Report (Ctrl+P)'
    };
    
    Object.entries(tooltips).forEach(([icon, tooltip]) => {
        document.querySelectorAll(`button:contains('${icon}')`).forEach(btn => {
            if (!btn.title) btn.title = tooltip;
        });
    });
}

function setupAutoRefresh() {
    
    if (localStorage.getItem('ledger_auto_refresh') === 'enabled') {
        setInterval(() => {
            if (document.visibilityState === 'visible') {
                location.reload();
            }
        }, 300000); 
    }
}


window.addEventListener('error', function(e) {
    console.error('JavaScript Error:', e.error);
    hideLoading();
});


window.addEventListener('popstate', function(e) {
    
    location.reload();
});


function exportData() {
    try {
        console.log('Export function called'); 
        
        
        const currentUrl = new URL(window.location.href);
        const searchParams = new URLSearchParams(currentUrl.search);
        
        
        const exportUrl = new URL('excel/excel-export.php', window.location.origin + window.location.pathname.replace(/\/[^\/]*$/, '/'));
        
        
        searchParams.forEach((value, key) => {
            if (key !== 'page') {
                exportUrl.searchParams.set(key, value);
            }
        });
        
        console.log('Export URL:', exportUrl.toString()); 
        
        
        showLoading();
        
        
        const form = document.createElement('form');
        form.method = 'GET';
        form.action = exportUrl.toString();
        form.target = '_blank'; 
        form.style.display = 'none';
        
        document.body.appendChild(form);
        form.submit();
        document.body.removeChild(form);
        
        
        setTimeout(() => {
            hideLoading();
        }, 2000);
        
    } catch (error) {
        console.error('Export error:', error);
        alert('Error occurred while exporting data. Please try again.');
        hideLoading();
    }
}


function printLedgerData() {
    try {
        console.log('Print function called'); 
        
        
        const form = document.getElementById('filterForm');
        if (!form) {
            console.error('Filter form not found');
            alert('Filter form not found. Please refresh the page and try again.');
            return;
        }
        
        const formData = new FormData(form);
        const params = new URLSearchParams();
        
        
        for (const [key, value] of formData.entries()) {
            params.append(key, value);
        }
        
        
        const printUrl = new URL('print/print-ledger-data.php', window.location.origin + window.location.pathname.replace(/\/[^\/]*$/, '/'));
        printUrl.search = params.toString();
        
        console.log('Print URL:', printUrl.toString()); 
        
        
        const printWindow = window.open(printUrl.toString(), '_blank', 'width=1200,height=800,scrollbars=yes,resizable=yes');
        
        if (!printWindow) {
            alert('Pop-up blocked! Please allow pop-ups for this site and try again.');
            return;
        }
        
        
        printWindow.onload = function() {
            setTimeout(() => {
                printWindow.print();
            }, 1000);
        };
        
    } catch (error) {
        console.error('Print error:', error);
        alert('Error occurred while printing. Please try again.');
    }
}


function exportDataAlternative() {
    try {
        console.log('Alternative export function called');
        
        
        const urlParams = new URLSearchParams(window.location.search);
        const exportParams = new URLSearchParams();
        
        
        for (const [key, value] of urlParams.entries()) {
            if (key !== 'page') {
                exportParams.set(key, value);
            }
        }
        
        
        const baseUrl = window.location.origin + window.location.pathname.replace(/\/[^\/]*$/, '/');
        const exportUrl = baseUrl + 'excel/excel-export.php?' + exportParams.toString();
        
        console.log('Export URL (alternative):', exportUrl);
        
        
        showLoading();
        
        
        window.location.href = exportUrl;
        
        
        setTimeout(hideLoading, 3000);
        
    } catch (error) {
        console.error('Alternative export error:', error);
        alert('Error occurred while exporting data. Please try again.');
        hideLoading();
    }
}


function showLoading() {
    try {
        const overlay = document.getElementById('loadingOverlay');
        const filterBtn = document.getElementById('filterBtn');
        
        if (overlay) {
            overlay.style.display = 'flex';
        }
        
        if (filterBtn) {
            filterBtn.disabled = true;
            const btnText = filterBtn.querySelector('.btn-text');
            const loading = filterBtn.querySelector('.loading');
            
            if (btnText) btnText.style.display = 'none';
            if (loading) loading.style.display = 'inline-block';
        }
    } catch (error) {
        console.error('Error showing loading:', error);
    }
}

function hideLoading() {
    try {
        const overlay = document.getElementById('loadingOverlay');
        const filterBtn = document.getElementById('filterBtn');
        
        if (overlay) {
            overlay.style.display = 'none';
        }
        
        if (filterBtn) {
            filterBtn.disabled = false;
            const btnText = filterBtn.querySelector('.btn-text');
            const loading = filterBtn.querySelector('.loading');
            
            if (btnText) btnText.style.display = 'inline';
            if (loading) loading.style.display = 'none';
        }
    } catch (error) {
        console.error('Error hiding loading:', error);
    }
}


function debugFileLocations() {
    console.log('Current location:', window.location.href);
    console.log('Origin:', window.location.origin);
    console.log('Pathname:', window.location.pathname);
    console.log('Search params:', window.location.search);
    
    
    const exportUrl = 'excel/excel-export.php';
    const printUrl = 'print/print-ledger-data.php';
    
    console.log('Expected export URL:', new URL(exportUrl, window.location.href).href);
    console.log('Expected print URL:', new URL(printUrl, window.location.href).href);
}


document.addEventListener('DOMContentLoaded', function() {
    debugFileLocations();
    
    
    const filterForm = document.getElementById('filterForm');
    const loadingOverlay = document.getElementById('loadingOverlay');
    
    if (!filterForm) {
        console.error('Filter form not found - this will cause print function to fail');
    }
    
    if (!loadingOverlay) {
        console.error('Loading overlay not found - loading indicators will not work');
    }
    
    console.log('Debug information logged. Check console for details.');
});

</script>


<?php include_once("./section/foot.php"); ?>