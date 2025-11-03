<?php
include_once("./includes/dbconfig.php");
include_once("./section/hading.php");

$bank_ledger_filter = isset($_GET['bank_ledger']) ? $_GET['bank_ledger'] : 'all';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-01');
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-d');
$transaction_type = isset($_GET['transaction_type']) ? $_GET['transaction_type'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';

$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = isset($_GET['per_page']) && is_numeric($_GET['per_page']) ? (int)$_GET['per_page'] : 25;
$records_per_page = max(10, min(100, $records_per_page));
$offset = ($page - 1) * $records_per_page;

$bank_ledgers_query = "SELECT id, ledger_name FROM ledgers WHERE group_id IN (SELECT id FROM groups WHERE group_name LIKE '%bank%' OR group_name LIKE '%cash%') AND status = 'Active' ORDER BY ledger_name";
$bank_ledgers_result = mysqli_query($con, $bank_ledgers_query);
$bank_ledgers = [];
if ($bank_ledgers_result) {
    while ($row = mysqli_fetch_assoc($bank_ledgers_result)) {
        $bank_ledgers[] = $row;
    }
}

// Build the base query
$base_query = "
    SELECT 
        'Receipt' as transaction_type,
        r.voucher_no as voucher_no,
        r.voucher_date as transaction_date,
        r.amount as amount,
        'Credit' as debit_credit,
        l.ledger_name as party_name,
        bl.ledger_name as bank_name,
        r.narration as narration,
        r.reference_no as reference_no,
        r.cheque_no as cheque_no
    FROM receipt_vouchers r 
    LEFT JOIN ledgers l ON r.ledger_id = l.id 
    LEFT JOIN ledgers bl ON r.bank_ledger_id = bl.id 
    WHERE r.status = 'Active'";

// Add bank filter for receipt vouchers
if ($bank_ledger_filter != 'all') {
    $base_query .= " AND r.bank_ledger_id = ?";
}

$base_query .= "
    UNION ALL
    
    SELECT 
        'Payment' as transaction_type,
        p.voucher_no as voucher_no,
        p.voucher_date as transaction_date,
        p.amount as amount,
        'Debit' as debit_credit,
        l.ledger_name as party_name,
        bl.ledger_name as bank_name,
        p.narration as narration,
        p.reference_no as reference_no,
        p.cheque_no as cheque_no
    FROM payment_vouchers p 
    LEFT JOIN ledgers l ON p.ledger_id = l.id 
    LEFT JOIN ledgers bl ON p.bank_ledger_id = bl.id 
    WHERE p.status = 'Active'";

// Add bank filter for payment vouchers
if ($bank_ledger_filter != 'all') {
    $base_query .= " AND p.bank_ledger_id = ?";
}

$base_query .= "
    UNION ALL
    
    SELECT 
        'Contra' as transaction_type,
        c.voucher_no as voucher_no,
        c.voucher_date as transaction_date,
        c.amount as amount,
        CASE 
            WHEN fl.id = ? THEN 'Debit'
            WHEN tl.id = ? THEN 'Credit'
            ELSE 'Transfer'
        END as debit_credit,
        CASE 
            WHEN fl.id = ? THEN tl.ledger_name
            WHEN tl.id = ? THEN fl.ledger_name
            ELSE CONCAT(fl.ledger_name, ' → ', tl.ledger_name)
        END as party_name,
        CASE 
            WHEN fl.id = ? THEN fl.ledger_name
            WHEN tl.id = ? THEN tl.ledger_name
            ELSE 'Transfer'
        END as bank_name,
        c.narration as narration,
        '' as reference_no,
        '' as cheque_no
    FROM contra_vouchers c 
    LEFT JOIN ledgers fl ON c.from_ledger_id = fl.id 
    LEFT JOIN ledgers tl ON c.to_ledger_id = tl.id 
    WHERE c.status = 'Active'";

// Add bank filter for contra vouchers
if ($bank_ledger_filter != 'all') {
    $base_query .= " AND (fl.id = ? OR tl.id = ?)";
}

// Initialize parameters array
$params = [];
$types = "";

// Add bank filter parameters
if ($bank_ledger_filter != 'all') {
    // For Receipt vouchers (1 parameter)
    $params[] = $bank_ledger_filter;
    $types .= "i";
    
    // For Payment vouchers (1 parameter)
    $params[] = $bank_ledger_filter;
    $types .= "i";
    
    // For Contra vouchers (6 parameters for CASE statements + 2 for WHERE clause)
    for ($i = 0; $i < 8; $i++) {
        $params[] = $bank_ledger_filter;
        $types .= "i";
    }
}

// Build HAVING conditions for filtering the combined results
$having_conditions = "";
if (!empty($date_from)) {
    $having_conditions .= " AND transaction_date >= ?";
    $params[] = $date_from;
    $types .= "s";
}

if (!empty($date_to)) {
    $having_conditions .= " AND transaction_date <= ?";
    $params[] = $date_to;
    $types .= "s";
}

if ($transaction_type != 'all') {
    $having_conditions .= " AND transaction_type = ?";
    $params[] = $transaction_type;
    $types .= "s";
}

if (!empty($search)) {
    $having_conditions .= " AND (voucher_no LIKE ? OR party_name LIKE ? OR narration LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "sss";
}

// Build final queries
$count_query = "SELECT COUNT(*) as total_count FROM (" . $base_query . ") as combined_data WHERE 1=1" . $having_conditions;
$main_query = "SELECT * FROM (" . $base_query . ") as combined_data WHERE 1=1" . $having_conditions . " ORDER BY transaction_date DESC, voucher_no DESC LIMIT ? OFFSET ?";

// Prepare pagination parameters
$pagination_params = $params;
$pagination_params[] = $records_per_page;
$pagination_params[] = $offset;
$pagination_types = $types . "ii";

$statements = [];
$total_records = 0;
$total_pages = 0;

// Execute count query
if ($bank_ledger_filter != 'all') {
    if (!empty($params)) {
        $count_stmt = mysqli_prepare($con, $count_query);
        if ($count_stmt) {
            if (!empty($types)) {
                mysqli_stmt_bind_param($count_stmt, $types, ...$params);
            }
            mysqli_stmt_execute($count_stmt);
            $count_result = mysqli_stmt_get_result($count_stmt);
            if ($count_result) {
                $count_row = mysqli_fetch_assoc($count_result);
                $total_records = $count_row['total_count'];
            }
            mysqli_stmt_close($count_stmt);
        }
    }

    $total_pages = ceil($total_records / $records_per_page);
    $page = max(1, min($page, $total_pages));

    // Execute main query
    if (!empty($pagination_params)) {
        $stmt = mysqli_prepare($con, $main_query);
        if ($stmt) {
            if (!empty($pagination_types)) {
                mysqli_stmt_bind_param($stmt, $pagination_types, ...$pagination_params);
            }
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            
            if ($result) {
                while ($row = mysqli_fetch_assoc($result)) {
                    $statements[] = $row;
                }
            }
            mysqli_stmt_close($stmt);
        }
    }
}

// Execute summary query
$summary_query = "
    SELECT 
        SUM(CASE WHEN debit_credit = 'Debit' THEN amount ELSE 0 END) as total_debit,
        SUM(CASE WHEN debit_credit = 'Credit' THEN amount ELSE 0 END) as total_credit,
        COUNT(*) as total_transactions
    FROM (" . $base_query . ") as combined_data WHERE 1=1" . $having_conditions;

$total_debit = 0;
$total_credit = 0;
$total_transactions = 0;

if ($bank_ledger_filter != 'all' && !empty($params)) {
    $summary_stmt = mysqli_prepare($con, $summary_query);
    if ($summary_stmt) {
        if (!empty($types)) {
            mysqli_stmt_bind_param($summary_stmt, $types, ...$params);
        }
        mysqli_stmt_execute($summary_stmt);
        $summary_result = mysqli_stmt_get_result($summary_stmt);
        if ($summary_result) {
            $summary_row = mysqli_fetch_assoc($summary_result);
            $total_debit = $summary_row['total_debit'] ?? 0;
            $total_credit = $summary_row['total_credit'] ?? 0;
            $total_transactions = $summary_row['total_transactions'] ?? 0;
        }
        mysqli_stmt_close($summary_stmt);
    }
}

$balance = $total_credit - $total_debit;
$start_record = $total_records > 0 ? $offset + 1 : 0;
$end_record = min($offset + $records_per_page, $total_records);

$selected_bank_name = "All Banks";
if ($bank_ledger_filter != 'all') {
    foreach ($bank_ledgers as $bank) {
        if ($bank['id'] == $bank_ledger_filter) {
            $selected_bank_name = $bank['ledger_name'];
            break;
        }
    }
}
?>

<div class="header-container">
    <div class="header">
        <div class="breadcrumb">Reports → Bank Statement</div>
        <div class="title">Bank Statement</div>
    </div>
    <button class="close-btn" onclick="window.location.href='index.php'" title="Close">×</button>
</div>

<div class="container">
    <div class="summary-section">
        <div class="summary-card bank">
            <h4>💰 Total Credit</h4>
            <div class="amount">₹ <?php echo number_format($total_credit, 2); ?></div>
        </div>
        <div class="summary-card cash">
            <h4>💸 Total Debit</h4>
            <div class="amount">₹ <?php echo number_format($total_debit, 2); ?></div>
        </div>
        <div class="summary-card <?php echo ($balance >= 0) ? 'fd' : 'total'; ?>">
            <h4>⚖️ Balance</h4>
            <div class="amount">₹ <?php echo number_format(abs($balance), 2); ?> <?php echo ($balance >= 0) ? 'Cr' : 'Dr'; ?></div>
        </div>
        <div class="summary-card total">
            <h4>📊 Transactions</h4>
            <div class="amount"><?php echo $total_transactions; ?> Records</div>
        </div>
    </div>

    <div class="filter-section">
        <form method="GET" action="" id="filterForm">
            <input type="hidden" name="page" value="1" id="hiddenPage">
            <div class="filter-row">
                <div class="filter-group">
                    <label for="bank_ledger">🏦 Bank Account:</label>
                    <select name="bank_ledger" id="bank_ledger" onchange="applyFilter()" required>
                        <option value="all" <?php echo ($bank_ledger_filter == 'all') ? 'selected' : ''; ?>>Select Bank Account</option>
                        <?php foreach ($bank_ledgers as $bank): ?>
                            <option value="<?php echo $bank['id']; ?>" <?php echo ($bank_ledger_filter == $bank['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($bank['ledger_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="date_from">📅 From Date:</label>
                    <input type="date" name="date_from" id="date_from" value="<?php echo $date_from; ?>" onchange="applyFilter()">
                </div>

                <div class="filter-group">
                    <label for="date_to">📅 To Date:</label>
                    <input type="date" name="date_to" id="date_to" value="<?php echo $date_to; ?>" onchange="applyFilter()">
                </div>

                <div class="filter-group">
                    <label for="transaction_type">📊 Type:</label>
                    <select name="transaction_type" id="transaction_type" onchange="applyFilter()">
                        <option value="all" <?php echo ($transaction_type == 'all') ? 'selected' : ''; ?>>All Types</option>
                        <option value="Receipt" <?php echo ($transaction_type == 'Receipt') ? 'selected' : ''; ?>>💰 Receipt</option>
                        <option value="Payment" <?php echo ($transaction_type == 'Payment') ? 'selected' : ''; ?>>💸 Payment</option>
                        <option value="Contra" <?php echo ($transaction_type == 'Contra') ? 'selected' : ''; ?>>🔄 Contra</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="search">🔍 Search:</label>
                    <input type="text" name="search" id="search" placeholder="Search voucher, party, narration..." 
                           value="<?php echo htmlspecialchars($search); ?>" oninput="debounceSearch()">
                </div>

                <div class="filter-group">
                    <label for="per_page">📄 Per Page:</label>
                    <select name="per_page" id="per_page" onchange="applyFilter()">
                        <option value="10" <?php echo ($records_per_page == 10) ? 'selected' : ''; ?>>10</option>
                        <option value="25" <?php echo ($records_per_page == 25) ? 'selected' : ''; ?>>25</option>
                        <option value="50" <?php echo ($records_per_page == 50) ? 'selected' : ''; ?>>50</option>
                        <option value="100" <?php echo ($records_per_page == 100) ? 'selected' : ''; ?>>100</option>
                    </select>
                </div>

                <div class="filter-group">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <button type="button" class="btn" onclick="clearFilters()">Clear</button>
                </div>
            </div>
        </form>
    </div>

    <?php if ($bank_ledger_filter == 'all'): ?>
    <div class="no-data">
        <p>🏦 Please select a bank account to view statement.</p>
    </div>
    <?php elseif ($total_records > 0): ?>
    <div class="pagination-info">
        <div class="info-text">
            Showing <?php echo $start_record; ?> to <?php echo $end_record; ?> of <?php echo $total_records; ?> entries
            <?php if ($total_pages > 1): ?>
                (Page <?php echo $page; ?> of <?php echo $total_pages; ?>)
            <?php endif; ?>
        </div>
    </div>

    <div class="table-container" id="printArea">
        <div class="print-header" style="display: none;">
            <h2>Bank Statement</h2>
            <p><strong>Bank Account:</strong> <?php echo htmlspecialchars($selected_bank_name); ?></p>
            <p><strong>Period:</strong> <?php echo date('d/m/Y', strtotime($date_from)); ?> to <?php echo date('d/m/Y', strtotime($date_to)); ?></p>
            <p><strong>Generated on:</strong> <?php echo date('d/m/Y H:i:s'); ?></p>
            <hr>
        </div>
        
        <div style="overflow-x: auto;">
            <table id="statementTable">
                <thead>
                    <tr>
                        <th>S.No</th>
                        <th>Date</th>
                        <th>Voucher No</th>
                        <th>Type</th>
                        <th>Party Name</th>
                        <th>Narration</th>
                        <th>Reference/Cheque</th>
                        <th>Debit (₹)</th>
                        <th>Credit (₹)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sr_no = $start_record;
                    foreach ($statements as $statement):
                        $row_class = 'interactive-row';
                        if ($statement['debit_credit'] == 'Credit') {
                            $row_class .= ' account-type-savings';
                        } else {
                            $row_class .= ' account-type-current';
                        }
                        
                        $type_icon = '';
                        switch($statement['transaction_type']) {
                            case 'Receipt': $type_icon = '💰'; break;
                            case 'Payment': $type_icon = '💸'; break;
                            case 'Contra': $type_icon = '🔄'; break;
                        }
                    ?>
                    <tr class="<?php echo trim($row_class); ?>" onclick="selectRow(this)">
                        <td class="center"><?php echo $sr_no++; ?></td>
                        <td class="center"><?php echo date('d/m/Y', strtotime($statement['transaction_date'])); ?></td>
                        <td class="center"><?php echo htmlspecialchars($statement['voucher_no']); ?></td>
                        <td class="center"><?php echo $type_icon . ' ' . htmlspecialchars($statement['transaction_type']); ?></td>
                        <td><?php echo htmlspecialchars($statement['party_name']); ?></td>
                        <td><?php echo htmlspecialchars($statement['narration']); ?></td>
                        <td class="center">
                            <?php 
                            $ref_text = '';
                            if (!empty($statement['reference_no'])) {
                                $ref_text .= 'Ref: ' . htmlspecialchars($statement['reference_no']);
                            }
                            if (!empty($statement['cheque_no'])) {
                                if (!empty($ref_text)) $ref_text .= '<br>';
                                $ref_text .= 'Chq: ' . htmlspecialchars($statement['cheque_no']);
                            }
                            echo $ref_text ?: '-';
                            ?>
                        </td>
                        <td class="right">
                            <?php echo ($statement['debit_credit'] == 'Debit') ? number_format($statement['amount'], 2) : '-'; ?>
                        </td>
                        <td class="right">
                            <?php echo ($statement['debit_credit'] == 'Credit') ? number_format($statement['amount'], 2) : '-'; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="print-footer">
                    <tr style="background-color: #f8f9fa; font-weight: bold;">
                        <td colspan="7" class="right"><strong>Total:</strong></td>
                        <td class="right"><strong>₹ <?php echo number_format($total_debit, 2); ?></strong></td>
                        <td class="right"><strong>₹ <?php echo number_format($total_credit, 2); ?></strong></td>
                    </tr>
                    <tr style="background-color: #e9ecef; font-weight: bold;">
                        <td colspan="7" class="right"><strong>Balance:</strong></td>
                        <td colspan="2" class="right">
                            <strong>₹ <?php echo number_format(abs($balance), 2); ?> <?php echo ($balance >= 0) ? 'Cr' : 'Dr'; ?></strong>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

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
            
            <?php if ($page > 1): ?>
                <button onclick="goToPage(1)" class="pagination-btn" title="First Page">⟪</button>
                <button onclick="goToPage(<?php echo $page - 1; ?>)" class="pagination-btn" title="Previous Page">❮</button>
            <?php else: ?>
                <button class="pagination-btn disabled" disabled>⟪</button>
                <button class="pagination-btn disabled" disabled>❮</button>
            <?php endif; ?>

            <?php if ($start_page > 1): ?>
                <span class="pagination-ellipsis">...</span>
            <?php endif; ?>

            <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                <?php if ($i == $page): ?>
                    <button class="pagination-btn active"><?php echo $i; ?></button>
                <?php else: ?>
                    <button onclick="goToPage(<?php echo $i; ?>)" class="pagination-btn"><?php echo $i; ?></button>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($end_page < $total_pages): ?>
                <span class="pagination-ellipsis">...</span>
            <?php endif; ?>

            <?php if ($page < $total_pages): ?>
                <button onclick="goToPage(<?php echo $page + 1; ?>)" class="pagination-btn" title="Next Page">❯</button>
                <button onclick="goToPage(<?php echo $total_pages; ?>)" class="pagination-btn" title="Last Page">⟫</button>
            <?php else: ?>
                <button class="pagination-btn disabled" disabled>❯</button>
                <button class="pagination-btn disabled" disabled>⟫</button>
            <?php endif; ?>
        </div>
        
        <div class="page-jump">
            <label>Go to page:</label>
            <input type="number" id="pageJump" min="1" max="<?php echo $total_pages; ?>" 
                   value="<?php echo $page; ?>" onchange="goToPage(this.value)" style="width: 60px;">
            <span>of <?php echo $total_pages; ?></span>
        </div>
    </div>
    <?php endif; ?>

    <?php else: ?>
    <div class="no-data">
        <p>📋 No bank transactions found for the selected criteria.</p>
    </div>
    <?php endif; ?>

    <div class="button-bar">
        <?php if ($bank_ledger_filter != 'all' && $total_records > 0): ?>
        <button onclick="printStatement()" class="btn btn-primary">
            🖨️ Print Statement
        </button>
        <button onclick="exportToExcel()" class="btn">
            📊 Export Excel
        </button>
        <?php endif; ?>
        <button onclick="refreshData()" class="btn">
            🔄 Refresh
        </button>
    </div>
</div>

<style>
@media print {
    body * {
        visibility: hidden;
    }
    
    #printArea, #printArea * {
        visibility: visible;
    }
    
    #printArea {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
    }
    
    .print-header {
        display: block !important;
        text-align: center;
        margin-bottom: 20px;
    }
    
    .print-header h2 {
        margin: 0;
        font-size: 24px;
        color: #333;
    }
    
    .print-header p {
        margin: 5px 0;
        font-size: 14px;
    }
    
    table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12px;
    }
    
    th, td {
        border: 1px solid #000;
        padding: 8px;
        text-align: left;
    }
    
    th {
        background-color: #f0f0f0 !important;
        font-weight: bold;
    }
    
    .right {
        text-align: right;
    }
    
    .center {
        text-align: center;
    }
    
    .print-footer {
        border-top: 2px solid #000;
    }
    
    .pagination-container,
    .button-bar,
    .filter-section,
    .summary-section,
    .header-container,
    .pagination-info {
        display: none !important;
    }
}

.right {
    text-align: right;
}

.center {
    text-align: center;
}
</style>

<script>
function applyFilter() {
    document.getElementById('filterForm').submit();
}

function clearFilters() {
    window.location.href = 'bank_statement.php';
}

function refreshData() {
    location.reload();
}

function goToPage(page) {
    const form = document.getElementById('filterForm');
    document.getElementById('hiddenPage').value = page;
    form.submit();
}

function selectRow(row) {
    document.querySelectorAll('tr').forEach(r => r.classList.remove('selected'));
    row.classList.add('selected');
}

let searchTimeout;
function debounceSearch() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(applyFilter, 500);
}

function printStatement() {
    window.print();
}

function exportToExcel() {
    const table = document.getElementById('statementTable');
    const wb = XLSX.utils.table_to_book(table, {sheet: "Bank Statement"});
    const bankName = "<?php echo str_replace(' ', '_', $selected_bank_name); ?>";
    const dateRange = "<?php echo date('d-m-Y', strtotime($date_from)) . '_to_' . date('d-m-Y', strtotime($date_to)); ?>";
    const filename = `Bank_Statement_${bankName}_${dateRange}.xlsx`;
    XLSX.writeFile(wb, filename);
}
</script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

<?php include_once("./section/foot.php"); ?>