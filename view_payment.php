<?php
include_once("./includes/dbconfig.php");
include_once("./section/hading.php");

$date_filter = isset($_GET['date_filter']) ? $_GET['date_filter'] : 'all';
$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : '';
$to_date = isset($_GET['to_date']) ? $_GET['to_date'] : '';
$ledger_filter = isset($_GET['ledger_filter']) ? $_GET['ledger_filter'] : 'all';
$payment_mode_filter = isset($_GET['payment_mode_filter']) ? $_GET['payment_mode_filter'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';

$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = isset($_GET['per_page']) && is_numeric($_GET['per_page']) ? (int)$_GET['per_page'] : 10;
$records_per_page = max(5, min(100, $records_per_page));
$offset = ($page - 1) * $records_per_page;

$count_query = "SELECT COUNT(*) as total_count FROM payment_vouchers pv 
                JOIN ledgers l ON pv.ledger_id = l.id 
                WHERE pv.status = 'Active'";

$vouchers_query = "SELECT pv.*, l.ledger_name, bl.ledger_name as bank_name 
                   FROM payment_vouchers pv 
                   JOIN ledgers l ON pv.ledger_id = l.id 
                   LEFT JOIN ledgers bl ON pv.bank_ledger_id = bl.id 
                   WHERE pv.status = 'Active'";

$params = [];
$types = "";
$filter_conditions = "";

if ($date_filter == 'today') {
    $filter_conditions .= " AND pv.voucher_date = CURDATE()";
} elseif ($date_filter == 'this_month') {
    $filter_conditions .= " AND MONTH(pv.voucher_date) = MONTH(CURDATE()) AND YEAR(pv.voucher_date) = YEAR(CURDATE())";
} elseif ($date_filter == 'custom' && !empty($from_date) && !empty($to_date)) {
    $filter_conditions .= " AND pv.voucher_date BETWEEN ? AND ?";
    $params[] = $from_date;
    $params[] = $to_date;
    $types .= "ss";
}

if ($ledger_filter != 'all') {
    $filter_conditions .= " AND pv.ledger_id = ?";
    $params[] = $ledger_filter;
    $types .= "i";
}

if ($payment_mode_filter != 'all') {
    $filter_conditions .= " AND pv.payment_mode = ?";
    $params[] = $payment_mode_filter;
    $types .= "s";
}

if (!empty($search)) {
    $filter_conditions .= " AND (pv.voucher_no LIKE ? OR l.ledger_name LIKE ? OR pv.narration LIKE ? OR pv.cheque_no LIKE ? OR pv.reference_no LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "sssss";
}

$count_query .= $filter_conditions;
$vouchers_query .= $filter_conditions;
$vouchers_query .= " ORDER BY pv.voucher_date DESC, pv.voucher_no DESC LIMIT ? OFFSET ?";

$pagination_params = $params;
$pagination_params[] = $records_per_page;
$pagination_params[] = $offset;
$pagination_types = $types . "ii";

$vouchers = [];
$total_records = 0;
$total_pages = 0;
$total_amount = 0;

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
    $stmt = mysqli_prepare($con, $vouchers_query);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, $pagination_types, ...$pagination_params);
        mysqli_stmt_execute($stmt);
        $vouchers_result = mysqli_stmt_get_result($stmt);
        
        if ($vouchers_result) {
            while ($row = mysqli_fetch_assoc($vouchers_result)) {
                $vouchers[] = $row;
                $total_amount += $row['amount'];
            }
        }
        mysqli_stmt_close($stmt);
    }
} else {
    $vouchers_query_with_pagination = "SELECT pv.*, l.ledger_name, bl.ledger_name as bank_name 
                                       FROM payment_vouchers pv 
                                       JOIN ledgers l ON pv.ledger_id = l.id 
                                       LEFT JOIN ledgers bl ON pv.bank_ledger_id = bl.id 
                                       WHERE pv.status = 'Active' 
                                       ORDER BY pv.voucher_date DESC, pv.voucher_no DESC 
                                       LIMIT $records_per_page OFFSET $offset";
    $vouchers_result = mysqli_query($con, $vouchers_query_with_pagination);
    if ($vouchers_result) {
        while ($row = mysqli_fetch_assoc($vouchers_result)) {
            $vouchers[] = $row;
            $total_amount += $row['amount'];
        }
    }
}

$ledgers_query = "SELECT id, ledger_name FROM ledgers WHERE status = 'Active' ORDER BY ledger_name";
$ledgers_result = mysqli_query($con, $ledgers_query);
$ledgers = [];
if ($ledgers_result) {
    while ($row = mysqli_fetch_assoc($ledgers_result)) {
        $ledgers[] = $row;
    }
}

$start_record = $total_records > 0 ? $offset + 1 : 0;
$end_record = min($offset + $records_per_page, $total_records);
?>

<div class="header-container">
    <div class="header">
        <div class="breadcrumb">Vouchers → Payment Management</div>
        <div class="title">Payment Vouchers</div>
    </div>
    <button class="close-btn" onclick="window.location.href='index.php'" title="Close">×</button>
</div>

<div class="container">
    <div class="summary-section">
        <div class="summary-card cash">
            <h4>💸 Total Payments</h4>
            <div class="amount">₹ <?php echo number_format($total_amount, 2); ?></div>
        </div>
        <div class="summary-card bank">
            <h4>📄 Total Vouchers</h4>
            <div class="amount"><?php echo $total_records; ?> Entries</div>
        </div>
        <div class="summary-card fd">
            <h4>📅 Today</h4>
            <div class="amount"><?php 
                $today_query = "SELECT COUNT(*) as count FROM payment_vouchers WHERE voucher_date = CURDATE() AND status = 'Active'";
                $today_result = mysqli_query($con, $today_query);
                $today_count = mysqli_fetch_assoc($today_result)['count'] ?? 0;
                echo $today_count; 
            ?> Entries</div>
        </div>
        <div class="summary-card total">
            <h4>📊 This Month</h4>
            <div class="amount"><?php 
                $month_query = "SELECT COUNT(*) as count FROM payment_vouchers WHERE MONTH(voucher_date) = MONTH(CURDATE()) AND YEAR(voucher_date) = YEAR(CURDATE()) AND status = 'Active'";
                $month_result = mysqli_query($con, $month_query);
                $month_count = mysqli_fetch_assoc($month_result)['count'] ?? 0;
                echo $month_count; 
            ?> Entries</div>
        </div>
    </div>

    <div class="filter-section">
        <form method="GET" action="" id="filterForm">
            <input type="hidden" name="page" value="1" id="hiddenPage">
            <div class="filter-row">
                <div class="filter-group">
                    <label for="date_filter">📅 Date:</label>
                    <select name="date_filter" id="date_filter" onchange="toggleDateInputs(); applyFilter();">
                        <option value="all" <?php echo ($date_filter == 'all') ? 'selected' : ''; ?>>All Dates</option>
                        <option value="today" <?php echo ($date_filter == 'today') ? 'selected' : ''; ?>>Today</option>
                        <option value="this_month" <?php echo ($date_filter == 'this_month') ? 'selected' : ''; ?>>This Month</option>
                        <option value="custom" <?php echo ($date_filter == 'custom') ? 'selected' : ''; ?>>Custom Range</option>
                    </select>
                </div>

                <div class="filter-group" id="date_inputs" style="display: <?php echo ($date_filter == 'custom') ? 'block' : 'none'; ?>;">
                    <label for="from_date">From:</label>
                    <input type="date" name="from_date" id="from_date" value="<?php echo $from_date; ?>" onchange="applyFilter()">
                    <label for="to_date">To:</label>
                    <input type="date" name="to_date" id="to_date" value="<?php echo $to_date; ?>" onchange="applyFilter()">
                </div>

                <div class="filter-group">
                    <label for="ledger_filter">📊 Ledger:</label>
                    <select name="ledger_filter" id="ledger_filter" onchange="applyFilter()">
                        <option value="all">All Ledgers</option>
                        <?php foreach($ledgers as $ledger): ?>
                        <option value="<?php echo $ledger['id']; ?>" <?php echo ($ledger_filter == $ledger['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($ledger['ledger_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="payment_mode_filter">💳 Payment Mode:</label>
                    <select name="payment_mode_filter" id="payment_mode_filter" onchange="applyFilter()">
                        <option value="all">All Modes</option>
                        <option value="cash" <?php echo ($payment_mode_filter == 'cash') ? 'selected' : ''; ?>>Cash</option>
                        <option value="bank" <?php echo ($payment_mode_filter == 'bank') ? 'selected' : ''; ?>>Bank</option>
                        <option value="cheque" <?php echo ($payment_mode_filter == 'cheque') ? 'selected' : ''; ?>>Cheque</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="search">🔍 Search:</label>
                    <input type="text" name="search" id="search" placeholder="Search payments..." 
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

    <div class="table-container">
        <?php if (empty($vouchers)): ?>
        <div class="no-data">
            <p>📋 No payment vouchers found matching your criteria.</p>
            <a href="payment_add.php">➕ Click here to add a new payment</a>
        </div>
        <?php else: ?>
        <div style="overflow-x: auto;">
            <table id="vouchersTable">
                <thead>
                    <tr>
                        <th onclick="sortTable(0)">S.No ⇅</th>
                        <th onclick="sortTable(1)">Voucher No ⇅</th>
                        <th onclick="sortTable(2)">Date ⇅</th>
                        <th onclick="sortTable(3)">Ledger ⇅</th>
                        <th onclick="sortTable(4)">Amount ⇅</th>
                        <th onclick="sortTable(5)">Mode ⇅</th>
                        <th onclick="sortTable(6)">Bank/Cash ⇅</th>
                        <th onclick="sortTable(7)">Cheque No ⇅</th>
                        <th onclick="sortTable(8)">Narration ⇅</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sr_no = $start_record;
                    foreach ($vouchers as $voucher):
                    ?>
                    <tr class="interactive-row" onclick="selectRow(this)">
                        <td class="center"><?php echo $sr_no++; ?></td>
                        <td class="center"><?php echo htmlspecialchars($voucher['voucher_no']); ?></td>
                        <td class="center"><?php echo date('d/m/Y', strtotime($voucher['voucher_date'])); ?></td>
                        <td><?php echo htmlspecialchars($voucher['ledger_name']); ?></td>
                        <td class="right">₹ <?php echo number_format($voucher['amount'], 2); ?></td>
                        <td class="center">
                            <span class="payment-mode <?php echo $voucher['payment_mode']; ?>">
                                <?php echo ucfirst($voucher['payment_mode']); ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($voucher['bank_name'] ?? 'Cash'); ?></td>
                        <td class="center"><?php echo htmlspecialchars($voucher['cheque_no'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars(substr($voucher['narration'] ?? '', 0, 40)) . (strlen($voucher['narration'] ?? '') > 40 ? '...' : ''); ?></td>
                        <td class="center">
                            <div style="display: flex; gap: 0.25rem; justify-content: center; flex-wrap: wrap;">
                                <button onclick="editPayment(<?php echo $voucher['id']; ?>)" class="btn btn-action" title="Edit Payment" style="background: #f39c12; color: white;">✏️</button>
                                <button onclick="deletePayment(<?php echo $voucher['id']; ?>)" class="btn btn-action" title="Delete Payment" style="background: #e74c3c; color: white;">🗑️</button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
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

    <div class="button-bar">
        <button onclick="window.location.href='payment_add.php'" class="btn btn-primary">
            ➕ Add Payment
        </button>
        <button onclick="exportData()" class="btn">
            📤 Export
        </button>
        <button onclick="printData()" class="btn">
            🖨️ Print
        </button>
        <button onclick="refreshData()" class="btn">
            🔄 Refresh
        </button>
    </div>
</div>

<style>
.payment-mode {
    padding: 2px 8px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: bold;
    text-transform: uppercase;
}

.payment-mode.cash {
    background-color: #e8f5e8;
    color: #2e7d2e;
    border: 1px solid #4caf50;
}

.payment-mode.bank {
    background-color: #e3f2fd;
    color: #1565c0;
    border: 1px solid #2196f3;
}

.payment-mode.cheque {
    background-color: #fff3e0;
    color: #ef6c00;
    border: 1px solid #ff9800;
}
</style>

<script>
function toggleDateInputs() {
    const dateFilter = document.getElementById('date_filter').value;
    const dateInputs = document.getElementById('date_inputs');
    dateInputs.style.display = dateFilter === 'custom' ? 'block' : 'none';
}

function applyFilter() {
    document.getElementById('filterForm').submit();
}

function clearFilters() {
    window.location.href = 'view_payment.php';
}

function refreshData() {
    location.reload();
}

function editPayment(id) {
    window.location.href = 'payment_edit.php?id=' + id;
}

function deletePayment(id) {
    if (confirm('Are you sure you want to delete this payment voucher?')) {
        window.location.href = 'action/process_payment.php?action=delete&id=' + id;
    }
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

function exportData() {
    const form = document.getElementById('filterForm');
    const formData = new FormData(form);
    const params = new URLSearchParams();
    
    for (let [key, value] of formData.entries()) {
        if (key !== 'page') {
            params.append(key, value);
        }
    }
    
    const exportUrl = 'excel/export-payment.php?' + params.toString();
    window.location.href = exportUrl;
}

function printData() {
    const form = document.getElementById('filterForm');
    const formData = new FormData(form);
    const params = new URLSearchParams();
    
    for (let [key, value] of formData.entries()) {
        if (key !== 'page') {
            params.append(key, value);
        }
    }
    
    const printUrl = 'print/print-payment-data.php?' + params.toString();
    window.open(printUrl, '_blank', 'width=1024,height=768');
}

let searchTimeout;
function debounceSearch() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(applyFilter, 500);
}

document.addEventListener('keydown', function(event) {
    if (event.key === 'F2') {
        event.preventDefault();
        if (event.altKey) {
            alert('Period Change: Alt+F2 pressed');
        } else {
            const selectedRow = document.querySelector('tr.selected');
            if (selectedRow) {
                const cells = selectedRow.querySelectorAll('td');
                if (cells.length > 1) {
                    const voucherNo = cells[1].textContent.trim();
                    window.location.href = 'payment_edit.php?voucher_no=' + encodeURIComponent(voucherNo);
                }
            } else {
                alert('Please select a voucher to edit (F2)');
            }
        }
    }
});
</script>

<?php include_once("./section/foot.php"); ?>