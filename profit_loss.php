<?php
include_once("./includes/dbconfig.php");
include_once("./section/hading.php");


$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-m-01');
$to_date = isset($_GET['to_date']) ? $_GET['to_date'] : date('Y-m-t');
$format = isset($_GET['format']) ? $_GET['format'] : 'detailed';


if (strtotime($from_date) > strtotime($to_date)) {
    $temp = $from_date;
    $from_date = $to_date;
    $to_date = $temp;
}


$company_query = "SELECT * FROM company_settings LIMIT 1";
$company_result = mysqli_query($con, $company_query);
$company = mysqli_fetch_assoc($company_result);


$income_query = "
    SELECT l.*, g.group_name, g.group_type,
           COALESCE(SUM(CASE 
               WHEN si.invoice_date BETWEEN ? AND ? THEN si.total_amount 
               ELSE 0 
           END), 0) as total_income
    FROM ledgers l
    INNER JOIN groups g ON l.group_id = g.id
    LEFT JOIN sales_invoices si ON l.id = si.sales_account_id AND si.status != 'CANCELLED'
    WHERE g.group_type = 'Income' AND l.status = 'Active'
    GROUP BY l.id
    ORDER BY g.group_name, l.ledger_name
";

$income_stmt = mysqli_prepare($con, $income_query);
mysqli_stmt_bind_param($income_stmt, "ss", $from_date, $to_date);
mysqli_stmt_execute($income_stmt);
$income_result = mysqli_stmt_get_result($income_stmt);
$income_accounts = [];
$total_income = 0;

while ($row = mysqli_fetch_assoc($income_result)) {
    $income_accounts[] = $row;
    $total_income += $row['total_income'];
}


$expense_query = "
    SELECT l.*, g.group_name, g.group_type,
           COALESCE(SUM(CASE 
               WHEN pv.voucher_date BETWEEN ? AND ? THEN pv.amount 
               ELSE 0 
           END), 0) +
           COALESCE(SUM(CASE 
               WHEN pi.bill_date BETWEEN ? AND ? THEN pi.total_amount 
               ELSE 0 
           END), 0) as total_expense
    FROM ledgers l
    INNER JOIN groups g ON l.group_id = g.id
    LEFT JOIN payment_vouchers pv ON l.id = pv.ledger_id AND pv.status = 'Active'
    LEFT JOIN purchase_invoices pi ON l.id = pi.purchase_account_id AND pi.status = 'Active'
    WHERE g.group_type = 'Expense' AND l.status = 'Active'
    GROUP BY l.id
    ORDER BY g.group_name, l.ledger_name
";

$expense_stmt = mysqli_prepare($con, $expense_query);
mysqli_stmt_bind_param($expense_stmt, "ssss", $from_date, $to_date, $from_date, $to_date);
mysqli_stmt_execute($expense_stmt);
$expense_result = mysqli_stmt_get_result($expense_stmt);
$expense_accounts = [];
$total_expenses = 0;

while ($row = mysqli_fetch_assoc($expense_result)) {
    $expense_accounts[] = $row;
    $total_expenses += $row['total_expense'];
}


$direct_expense_query = "
    SELECT COALESCE(SUM(pi.total_amount), 0) as direct_expenses
    FROM purchase_invoices pi
    WHERE pi.bill_date BETWEEN ? AND ? AND pi.status = 'Active'
";

$direct_expense_stmt = mysqli_prepare($con, $direct_expense_query);
mysqli_stmt_bind_param($direct_expense_stmt, "ss", $from_date, $to_date);
mysqli_stmt_execute($direct_expense_stmt);
$direct_expense_result = mysqli_stmt_get_result($direct_expense_stmt);
$direct_expense_row = mysqli_fetch_assoc($direct_expense_result);
$direct_expenses = $direct_expense_row['direct_expenses'];

$gross_profit = $total_income - $direct_expenses;
$net_profit = $gross_profit - ($total_expenses - $direct_expenses);


$expense_groups = [];
foreach ($expense_accounts as $expense) {
    $group_name = $expense['group_name'];
    if (!isset($expense_groups[$group_name])) {
        $expense_groups[$group_name] = [];
    }
    $expense_groups[$group_name][] = $expense;
}


$income_groups = [];
foreach ($income_accounts as $income) {
    $group_name = $income['group_name'];
    if (!isset($income_groups[$group_name])) {
        $income_groups[$group_name] = [];
    }
    $income_groups[$group_name][] = $income;
}
?>

<div class="header-container">
    <div class="header">
        <div class="breadcrumb">Reports → Financial Reports</div>
        <div class="title">Profit & Loss Statement</div>
    </div>
    <button class="close-btn" onclick="window.location.href='index.php'" title="Close">×</button>
</div>

<div class="container">
    <div class="filter-section">
        <form method="GET" action="" id="filterForm">
            <div class="filter-row">
                <div class="filter-group">
                    <label for="from_date">📅 From Date:</label>
                    <input type="date" name="from_date" id="from_date" value="<?php echo $from_date; ?>"
                        onchange="applyFilter()">
                </div>

                <div class="filter-group">
                    <label for="to_date">📅 To Date:</label>
                    <input type="date" name="to_date" id="to_date" value="<?php echo $to_date; ?>"
                        onchange="applyFilter()">
                </div>

                <div class="filter-group">
                    <label for="format">📊 Format:</label>
                    <select name="format" id="format" onchange="applyFilter()">
                        <option value="detailed" <?php echo ($format == 'detailed') ? 'selected' : ''; ?>>Detailed
                        </option>
                        <option value="summary" <?php echo ($format == 'summary') ? 'selected' : ''; ?>>Summary</option>
                    </select>
                </div>

                <div class="filter-group">
                    <button type="submit" class="btn btn-primary">
                        📊 Generate Report
                    </button>
                    <button type="button" class="btn" onclick="printReport()">
                        🖨️ Print Report
                    </button>
                </div>
            </div>
        </form>
    </div>

    <div class="summary-section">
        <div class="summary-card cash">
            <h4>💰 Total Income</h4>
            <div class="amount">₹<?php echo number_format($total_income, 2); ?></div>
        </div>
        <div class="summary-card bank">
            <h4>💸 Total Expenses</h4>
            <div class="amount">₹<?php echo number_format($total_expenses, 2); ?></div>
        </div>
        <div class="summary-card fd">
            <h4>📈 Gross Profit</h4>
            <div class="amount <?php echo ($gross_profit < 0) ? 'negative' : 'positive'; ?>">
                ₹<?php echo number_format($gross_profit, 2); ?>
            </div>
        </div>
        <div class="summary-card total">
            <h4><?php echo ($net_profit >= 0) ? '✅ Net Profit' : '❌ Net Loss'; ?></h4>
            <div class="amount <?php echo ($net_profit < 0) ? 'negative' : 'positive'; ?>">
                ₹<?php echo number_format(abs($net_profit), 2); ?>
            </div>
        </div>
    </div>

    <div class="profit-loss-container">
        <div class="pl-header">
            <h2><?php echo htmlspecialchars($company['company_name'] ?? 'Company Name'); ?></h2>
            <h3>Profit & Loss Statement</h3>
            <p>For the period from <?php echo date('d M Y', strtotime($from_date)); ?> to
                <?php echo date('d M Y', strtotime($to_date)); ?></p>
        </div>

        <div class="pl-content">
            <div class="pl-section">
                <table class="pl-table">
                    <thead>
                        <tr>
                            <th colspan="2" class="section-header income-header">💰 INCOME</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($format == 'detailed'): ?>
                        <?php foreach ($income_groups as $group_name => $accounts): ?>
                        <tr class="group-header">
                            <td colspan="2"><strong><?php echo htmlspecialchars($group_name); ?></strong></td>
                        </tr>
                        <?php foreach ($accounts as $account): ?>
                        <?php if ($account['total_income'] > 0): ?>
                        <tr>
                            <td class="account-name">
                                &nbsp;&nbsp;&nbsp;<?php echo htmlspecialchars($account['ledger_name']); ?>
                            </td>
                            <td class="amount">₹<?php echo number_format($account['total_income'], 2); ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php endforeach; ?>
                        <?php endforeach; ?>
                        <?php else: ?>
                        <tr>
                            <td class="account-name">Sales Revenue</td>
                            <td class="amount">₹<?php echo number_format($total_income, 2); ?></td>
                        </tr>
                        <?php endif; ?>
                        <tr class="total-row">
                            <td><strong>Total Income</strong></td>
                            <td class="amount"><strong>₹<?php echo number_format($total_income, 2); ?></strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="pl-section">
                <table class="pl-table">
                    <thead>
                        <tr>
                            <th colspan="2" class="section-header expense-header">💸 EXPENSES</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="sub-header">
                            <td colspan="2"><strong>Direct Expenses (Cost of Goods Sold)</strong></td>
                        </tr>
                        <tr>
                            <td class="account-name">&nbsp;&nbsp;&nbsp;Purchases</td>
                            <td class="amount">₹<?php echo number_format($direct_expenses, 2); ?></td>
                        </tr>
                        <tr class="subtotal-row">
                            <td><strong>Total Direct Expenses</strong></td>
                            <td class="amount"><strong>₹<?php echo number_format($direct_expenses, 2); ?></strong></td>
                        </tr>
                        <tr class="gross-profit-row">
                            <td><strong>Gross Profit</strong></td>
                            <td class="amount <?php echo ($gross_profit < 0) ? 'negative' : 'positive'; ?>">
                                <strong>₹<?php echo number_format($gross_profit, 2); ?></strong>
                            </td>
                        </tr>

                        <tr class="sub-header">
                            <td colspan="2"><strong>Operating Expenses</strong></td>
                        </tr>
                        <?php if ($format == 'detailed'): ?>
                        <?php 
                            $operating_expenses = $total_expenses - $direct_expenses;
                            foreach ($expense_groups as $group_name => $accounts): 
                            ?>
                        <tr class="group-header">
                            <td colspan="2"><strong><?php echo htmlspecialchars($group_name); ?></strong></td>
                        </tr>
                        <?php foreach ($accounts as $account): ?>
                        <?php if ($account['total_expense'] > 0): ?>
                        <tr>
                            <td class="account-name">
                                &nbsp;&nbsp;&nbsp;<?php echo htmlspecialchars($account['ledger_name']); ?>
                            </td>
                            <td class="amount">₹<?php echo number_format($account['total_expense'], 2); ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php endforeach; ?>
                        <?php endforeach; ?>
                        <?php else: ?>
                        <tr>
                            <td class="account-name">&nbsp;&nbsp;&nbsp;Operating Expenses</td>
                            <td class="amount">₹<?php echo number_format($total_expenses - $direct_expenses, 2); ?></td>
                        </tr>
                        <?php endif; ?>

                        <tr class="subtotal-row">
                            <td><strong>Total Operating Expenses</strong></td>
                            <td class="amount">
                                <strong>₹<?php echo number_format($total_expenses - $direct_expenses, 2); ?></strong>
                            </td>
                        </tr>

                        <tr class="total-row">
                            <td><strong>Total Expenses</strong></td>
                            <td class="amount"><strong>₹<?php echo number_format($total_expenses, 2); ?></strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="pl-section">
                <table class="pl-table">
                    <thead>
                        <tr>
                            <th colspan="2" class="section-header net-profit-header">
                                <?php echo ($net_profit >= 0) ? '✅ NET PROFIT' : '❌ NET LOSS'; ?>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="net-profit-row">
                            <td><strong><?php echo ($net_profit >= 0) ? 'Net Profit' : 'Net Loss'; ?></strong></td>
                            <td class="amount <?php echo ($net_profit < 0) ? 'negative' : 'positive'; ?>">
                                <strong>₹<?php echo number_format(abs($net_profit), 2); ?></strong>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="button-bar">
        <button onclick="exportToExcel()" class="btn btn-primary">
            📊 Export to Excel
        </button>
        <button onclick="exportToPDF()" class="btn">
            📄 Export to PDF
        </button>
        <button onclick="emailReport()" class="btn">
            📧 Email Report
        </button>
        <button onclick="window.location.href='index.php'" class="btn">
            ↩️ Back to Dashboard
        </button>
    </div>
</div>

<style>
.profit-loss-container {
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    margin: 20px 0;
    padding: 30px;
}

.pl-header {
    text-align: center;
    margin-bottom: 30px;
    border-bottom: 2px solid #eee;
    padding-bottom: 20px;
}

.pl-header h2 {
    color: #2c3e50;
    margin: 0 0 10px 0;
    font-size: 24px;
}

.pl-header h3 {
    color: #34495e;
    margin: 0 0 10px 0;
    font-size: 20px;
}

.pl-header p {
    color: #7f8c8d;
    margin: 0;
    font-size: 14px;
}

.pl-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 20px;
}

.pl-table th,
.pl-table td {
    padding: 8px 12px;
    text-align: left;
    border-bottom: 1px solid #eee;
}

.section-header {
    background: #f8f9fa;
    font-weight: bold;
    font-size: 16px;
    padding: 12px;
    text-align: center;
}

.income-header {
    background: #d4edda;
    color: #155724;
}

.expense-header {
    background: #f8d7da;
    color: #721c24;
}

.net-profit-header {
    background: #d1ecf1;
    color: #0c5460;
}

.group-header td {
    background: #f8f9fa;
    font-weight: bold;
    border-top: 1px solid #dee2e6;
}

.sub-header td {
    background: #e9ecef;
    font-weight: bold;
    padding: 10px 12px;
}

.account-name {
    width: 70%;
}

.amount {
    width: 30%;
    text-align: right;
    font-family: 'Courier New', monospace;
}

.total-row {
    border-top: 2px solid #dee2e6;
    border-bottom: 2px solid #dee2e6;
    background: #f8f9fa;
}

.subtotal-row {
    border-top: 1px solid #dee2e6;
    background: #f8f9fa;
    font-style: italic;
}

.gross-profit-row {
    background: #d4edda;
    border-top: 2px solid #c3e6cb;
    border-bottom: 2px solid #c3e6cb;
}

.net-profit-row {
    background: #d1ecf1;
    border-top: 2px solid #bee5eb;
    font-size: 16px;
}

.positive {
    color: #28a745;
    font-weight: bold;
}

.negative {
    color: #dc3545;
    font-weight: bold;
}

.summary-card .amount.positive {
    color: #28a745;
}

.summary-card .amount.negative {
    color: #dc3545;
}

@media print {

    .header-container,
    .filter-section,
    .summary-section,
    .button-bar {
        display: none !important;
    }

    .profit-loss-container {
        box-shadow: none;
        margin: 0;
        padding: 0;
    }
}

@media (max-width: 768px) {
    .pl-table {
        font-size: 12px;
    }

    .pl-table th,
    .pl-table td {
        padding: 6px 8px;
    }

    .account-name {
        width: 65%;
    }

    .amount {
        width: 35%;
    }
}
</style>

<script>
function applyFilter() {
    document.getElementById('filterForm').submit();
}

function printReport() {
    const params = new URLSearchParams(window.location.search);
    const printUrl = `print/print-profit-loss.php?${params.toString()}`;
    window.open(printUrl, '_blank');
}


function exportToExcel() {

    const params = new URLSearchParams(window.location.search);


    const exportUrl = `excel/export-profit-loss.php?${params.toString()}`;
    window.location.href = exportUrl;
}

function exportToPDF() {

    const params = new URLSearchParams(window.location.search);


    const pdfUrl = `excel/pdf_export.php?${params.toString()}`;
    window.open(pdfUrl, '_blank');
}

function emailReport() {

    const params = new URLSearchParams(window.location.search);


    const emailUrl = `email/send-profit-loss.php?${params.toString()}`;
    window.location.href = emailUrl;
}
</script>

<?php include_once("./section/foot.php"); ?>