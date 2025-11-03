<?php
include_once("./includes/dbconfig.php");
include_once("./section/hading.php");

// Filter parameters
$date_filter = isset($_GET['date_filter']) ? $_GET['date_filter'] : 'all';
$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : '';
$to_date = isset($_GET['to_date']) ? $_GET['to_date'] : '';
$supplier_filter = isset($_GET['supplier_filter']) ? $_GET['supplier_filter'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Pagination parameters
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = isset($_GET['per_page']) && is_numeric($_GET['per_page']) ? (int)$_GET['per_page'] : 10;
$records_per_page = max(5, min(100, $records_per_page));
$offset = ($page - 1) * $records_per_page;

// Base queries - removed pi.invoice_date and pi.invoice_no references
$count_query = "SELECT COUNT(*) as total_count FROM purchase_invoices pi 
                JOIN ledgers l ON pi.supplier_id = l.id 
                WHERE pi.status = 'Active'";

$invoices_query = "SELECT pi.*, l.ledger_name as supplier_name, l.gstin_uin 
                   FROM purchase_invoices pi 
                   JOIN ledgers l ON pi.supplier_id = l.id 
                   WHERE pi.status = 'Active'";

$params = [];
$types = "";
$filter_conditions = "";

// Apply filters - updated to use bill_date instead of invoice_date
if ($date_filter == 'today') {
    $filter_conditions .= " AND pi.bill_date = CURDATE()";
} elseif ($date_filter == 'this_month') {
    $filter_conditions .= " AND MONTH(pi.bill_date) = MONTH(CURDATE()) AND YEAR(pi.bill_date) = YEAR(CURDATE())";
} elseif ($date_filter == 'custom' && !empty($from_date) && !empty($to_date)) {
    $filter_conditions .= " AND pi.bill_date BETWEEN ? AND ?";
    $params[] = $from_date;
    $params[] = $to_date;
    $types .= "ss";
}

if ($supplier_filter != 'all') {
    $filter_conditions .= " AND pi.supplier_id = ?";
    $params[] = $supplier_filter;
    $types .= "i";
}

if (!empty($search)) {
    // Removed pi.invoice_no from search, keeping only bill_no
    $filter_conditions .= " AND (pi.bill_no LIKE ? OR l.ledger_name LIKE ? OR pi.narration LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "sss";
}

// Finalize queries - updated ORDER BY to use bill_date and bill_no
$count_query .= $filter_conditions;
$invoices_query .= $filter_conditions;
$invoices_query .= " ORDER BY pi.bill_date DESC, pi.bill_no DESC LIMIT ? OFFSET ?";

$pagination_params = $params;
$pagination_params[] = $records_per_page;
$pagination_params[] = $offset;
$pagination_types = $types . "ii";

// Execute queries
$invoices = [];
$total_records = 0;
$total_pages = 0;
$total_amount = 0;

// Get total count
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

// Get invoice data
if (!empty($pagination_params)) {
    $stmt = mysqli_prepare($con, $invoices_query);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, $pagination_types, ...$pagination_params);
        mysqli_stmt_execute($stmt);
        $invoices_result = mysqli_stmt_get_result($stmt);
        
        if ($invoices_result) {
            while ($row = mysqli_fetch_assoc($invoices_result)) {
                $invoices[] = $row;
                $total_amount += $row['total_amount'];
            }
        }
        mysqli_stmt_close($stmt);
    }
} else {
    // Updated query to use bill_date instead of invoice_date
    $invoices_query_with_pagination = "SELECT pi.*, l.ledger_name as supplier_name, l.gstin_uin 
                                       FROM purchase_invoices pi 
                                       JOIN ledgers l ON pi.supplier_id = l.id 
                                       WHERE pi.status = 'Active' 
                                       ORDER BY pi.bill_date DESC, pi.bill_no DESC 
                                       LIMIT $records_per_page OFFSET $offset";
    $invoices_result = mysqli_query($con, $invoices_query_with_pagination);
    if ($invoices_result) {
        while ($row = mysqli_fetch_assoc($invoices_result)) {
            $invoices[] = $row;
            $total_amount += $row['total_amount'];
        }
    }
}

// Get suppliers for filter dropdown
$suppliers_query = "SELECT id, ledger_name FROM ledgers 
                    WHERE status = 'Active' 
                    AND (ledger_name LIKE '%Supplier%' 
                         OR ledger_name LIKE '%Creditor%' 
                         OR ledger_name LIKE '%Vendor%'
                         OR ledger_name LIKE '%Purchase%') 
                    ORDER BY ledger_name";
$suppliers_result = mysqli_query($con, $suppliers_query);
$suppliers = [];
if ($suppliers_result) {
    while ($row = mysqli_fetch_assoc($suppliers_result)) {
        $suppliers[] = $row;
    }
}

$start_record = $total_records > 0 ? $offset + 1 : 0;
$end_record = min($offset + $records_per_page, $total_records);
?>

<div class="header-container">
    <div class="header">
        <div class="breadcrumb">Transactions → Purchase Management</div>
        <div class="title">Purchase Invoices</div>
    </div>
    <button class="close-btn" onclick="window.location.href='index.php'" title="Close">×</button>
</div>

<div class="container">
    <!-- Summary Section -->
    <div class="summary-section">
        <div class="summary-card cash">
            <h4>💰 Total Purchase</h4>
            <div class="amount">₹ <?php echo number_format($total_amount, 2); ?></div>
        </div>
        <div class="summary-card bank">
            <h4>📄 Total Invoices</h4>
            <div class="amount"><?php echo $total_records; ?> Entries</div>
        </div>
        <div class="summary-card fd">
            <h4>📅 Today</h4>
            <div class="amount"><?php 
                // Updated to use bill_date instead of invoice_date
                $today_query = "SELECT COUNT(*) as count FROM purchase_invoices WHERE bill_date = CURDATE() AND status = 'Active'";
                $today_result = mysqli_query($con, $today_query);
                $today_count = mysqli_fetch_assoc($today_result)['count'] ?? 0;
                echo $today_count; 
            ?> Entries</div>
        </div>
        <div class="summary-card total">
            <h4>📊 This Month</h4>
            <div class="amount"><?php 
                // Updated to use bill_date instead of invoice_date
                $month_query = "SELECT COUNT(*) as count FROM purchase_invoices 
                               WHERE MONTH(bill_date) = MONTH(CURDATE()) 
                               AND YEAR(bill_date) = YEAR(CURDATE()) AND status = 'Active'";
                $month_result = mysqli_query($con, $month_query);
                $month_count = mysqli_fetch_assoc($month_result)['count'] ?? 0;
                echo $month_count; 
            ?> Entries</div>
        </div>
    </div>

    <!-- Filter Section -->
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
                    <label for="supplier_filter">🏢 Supplier:</label>
                    <select name="supplier_filter" id="supplier_filter" onchange="applyFilter()">
                        <option value="all">All Suppliers</option>
                        <?php foreach($suppliers as $supplier): ?>
                        <option value="<?php echo $supplier['id']; ?>" <?php echo ($supplier_filter == $supplier['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($supplier['ledger_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="search">🔍 Search:</label>
                    <input type="text" name="search" id="search" placeholder="Search invoices..." 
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

    <!-- Table Section -->
    <div class="table-container">
        <?php if (empty($invoices)): ?>
        <div class="no-data">
            <p>📋 No purchase invoices found matching your criteria.</p>
            <a href="add_purchase_invoice.php">➕ Click here to add a new purchase invoice</a>
        </div>
        <?php else: ?>
        <div style="overflow-x: auto;">
            <table id="invoicesTable">
                <thead>
                    <tr>
                        <th onclick="sortTable(0)">S.No ⇅</th>
                        <th onclick="sortTable(1)">Supplier ⇅</th>
                        <th onclick="sortTable(2)">Bill No ⇅</th>
                        <th onclick="sortTable(3)">Bill Date ⇅</th>
                        <th onclick="sortTable(4)">Amount ⇅</th>
                        <th onclick="sortTable(5)">Due Date ⇅</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sr_no = $start_record;
                    foreach ($invoices as $invoice):
                    ?>
                    <tr class="interactive-row" onclick="selectRow(this)">
                        <td class="center"><?php echo $sr_no++; ?></td>
                        <td><?php echo htmlspecialchars($invoice['supplier_name']); ?></td>
                        <td class="center"><?php echo htmlspecialchars($invoice['bill_no']); ?></td>
                        <td class="center"><?php echo date('d/m/Y', strtotime($invoice['bill_date'])); ?></td>
                        <td class="right">₹ <?php echo number_format($invoice['total_amount'], 2); ?></td>
                        <td class="center"><?php echo $invoice['due_date'] ? date('d/m/Y', strtotime($invoice['due_date'])) : '-'; ?></td>
                        <td class="center">
                            <div style="display: flex; gap: 0.25rem; justify-content: center; flex-wrap: wrap;">
                                <button onclick="editInvoice(<?php echo $invoice['id']; ?>)" class="btn btn-action" title="Edit Invoice" style="background: #f39c12; color: white;">✏️</button>
                                <button onclick="deleteInvoice(<?php echo $invoice['id']; ?>)" class="btn btn-action" title="Delete Invoice" style="background: #e74c3c; color: white;">🗑️</button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- Pagination -->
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

    <!-- Action Buttons -->
    <div class="button-bar">
        <button onclick="window.location.href='add_purchase_invoice.php'" class="btn btn-primary">
            ➕ Add Purchase Invoice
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

<script>
// Filter and navigation functions
function toggleDateInputs() {
    const dateFilter = document.getElementById('date_filter').value;
    const dateInputs = document.getElementById('date_inputs');
    dateInputs.style.display = dateFilter === 'custom' ? 'block' : 'none';
}

function applyFilter() {
    document.getElementById('filterForm').submit();
}

function clearFilters() {
    window.location.href = 'view_purchase_invoice.php';
}

function refreshData() {
    location.reload();
}
function editInvoice(id) {
    window.location.href = 'edit_purchase_invoice.php?id=' + id;
}

function deleteInvoice(id) {
    if (confirm('Are you sure you want to delete this purchase invoice?')) {
        window.location.href = 'action/process-invoice-purchase.php?action=delete&id=' + id;
    }
}

// Pagination
function goToPage(page) {
    const form = document.getElementById('filterForm');
    document.getElementById('hiddenPage').value = page;
    form.submit();
}

// Row selection    
function selectRow(row) {
    document.querySelectorAll('tr').forEach(r => r.classList.remove('selected'));
    row.classList.add('selected');
}

// Export and print functions
function exportData() {
    const form = document.getElementById('filterForm');
    const formData = new FormData(form);
    const params = new URLSearchParams();
    
    for (let [key, value] of formData.entries()) {
        if (key !== 'page') {
            params.append(key, value);
        }
    }
    
    const exportUrl = 'excel/export-purchase-invoices.php?' + params.toString();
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
    
    const printUrl = 'print/print-purchase-invoices.php?' + params.toString();
    window.open(printUrl, '_blank', 'width=1024,height=768');
}

// Search debouncing
let searchTimeout;
function debounceSearch() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(applyFilter, 500);
}

// Keyboard shortcuts - Updated to use bill_no instead of invoice_no
document.addEventListener('keydown', function(event) {
    if (event.key === 'F2') {
        event.preventDefault();
        if (event.altKey) {
            alert('Period Change: Alt+F2 pressed');
        } else {
            const selectedRow = document.querySelector('tr.selected');
            if (selectedRow) {
                const cells = selectedRow.querySelectorAll('td');
                if (cells.length > 2) {
                    const billNo = cells[2].textContent.trim(); // Bill No is now in column 2
                    window.location.href = 'edit_purchase_invoice.php?bill_no=' + encodeURIComponent(billNo);
                }
            } else {
                alert('Please select an invoice to edit (F2)');
            }
        }
    }
});

// Table sorting function
function sortTable(columnIndex) {
    const table = document.getElementById('invoicesTable');
    const tbody = table.querySelector('tbody');
    const rows = Array.from(tbody.querySelectorAll('tr'));
    
    const isNumeric = (str) => !isNaN(str) && !isNaN(parseFloat(str));
    const isDate = (str) => !isNaN(Date.parse(str.replace(/(\d{2})\/(\d{2})\/(\d{4})/, '$3-$2-$1')));
    
    rows.sort((a, b) => {
        const aText = a.cells[columnIndex].textContent.trim();
        const bText = b.cells[columnIndex].textContent.trim();
        
        if (isDate(aText) && isDate(bText)) {
            const aDate = new Date(aText.replace(/(\d{2})\/(\d{2})\/(\d{4})/, '$3-$2-$1'));
            const bDate = new Date(bText.replace(/(\d{2})\/(\d{2})\/(\d{4})/, '$3-$2-$1'));
            return aDate - bDate;
        } else if (isNumeric(aText) && isNumeric(bText)) {
            return parseFloat(aText.replace(/[₹,]/g, '')) - parseFloat(bText.replace(/[₹,]/g, ''));
        } else {
            return aText.localeCompare(bText);
        }
    });
    
    rows.forEach(row => tbody.appendChild(row));
}
</script>

<?php include_once("./section/foot.php"); ?>