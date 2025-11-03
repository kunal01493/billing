<?php
// excel/export-profit-loss.php
include_once("../includes/dbconfig.php");

// Get parameters from URL
$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-m-01');
$to_date = isset($_GET['to_date']) ? $_GET['to_date'] : date('Y-m-t');
$format = isset($_GET['format']) ? $_GET['format'] : 'detailed';

// Validate dates
if (strtotime($from_date) > strtotime($to_date)) {
    $temp = $from_date;
    $from_date = $to_date;
    $to_date = $temp;
}

// Get company information
$company_query = "SELECT * FROM company_settings LIMIT 1";
$company_result = mysqli_query($con, $company_query);
$company = mysqli_fetch_assoc($company_result);

// Get income data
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

// Get expense data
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

// Get direct expenses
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

// Calculate profits
$gross_profit = $total_income - $direct_expenses;
$net_profit = $gross_profit - ($total_expenses - $direct_expenses);

// Group expenses
$expense_groups = [];
foreach ($expense_accounts as $expense) {
    $group_name = $expense['group_name'];
    if (!isset($expense_groups[$group_name])) {
        $expense_groups[$group_name] = [];
    }
    $expense_groups[$group_name][] = $expense;
}

// Group income
$income_groups = [];
foreach ($income_accounts as $income) {
    $group_name = $income['group_name'];
    if (!isset($income_groups[$group_name])) {
        $income_groups[$group_name] = [];
    }
    $income_groups[$group_name][] = $income;
}

// Set headers for Excel download
$filename = "Profit_Loss_Statement_" . date('Y-m-d', strtotime($from_date)) . "_to_" . date('Y-m-d', strtotime($to_date)) . ".xls";
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');

// Start Excel output
echo "\xEF\xBB\xBF"; // UTF-8 BOM
?>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #000; padding: 8px; text-align: left; }
        .header { background-color: #f0f0f0; font-weight: bold; text-align: center; }
        .section-header { background-color: #e0e0e0; font-weight: bold; }
        .group-header { background-color: #f5f5f5; font-weight: bold; }
        .total-row { background-color: #d0d0d0; font-weight: bold; }
        .amount { text-align: right; }
        .positive { color: green; }
        .negative { color: red; }
    </style>
</head>
<body>
    <table>
        <tr>
            <td colspan="2" class="header">
                <?php echo htmlspecialchars($company['company_name'] ?? 'Company Name'); ?>
            </td>
        </tr>
        <tr>
            <td colspan="2" class="header">Profit & Loss Statement</td>
        </tr>
        <tr>
            <td colspan="2" class="header">
                For the period from <?php echo date('d M Y', strtotime($from_date)); ?> to <?php echo date('d M Y', strtotime($to_date)); ?>
            </td>
        </tr>
        <tr><td colspan="2"></td></tr>
        
        <!-- INCOME SECTION -->
        <tr>
            <td colspan="2" class="section-header">INCOME</td>
        </tr>
        
        <?php if ($format == 'detailed'): ?>
            <?php foreach ($income_groups as $group_name => $accounts): ?>
                <tr class="group-header">
                    <td colspan="2"><?php echo htmlspecialchars($group_name); ?></td>
                </tr>
                <?php foreach ($accounts as $account): ?>
                    <?php if ($account['total_income'] > 0): ?>
                        <tr>
                            <td>&nbsp;&nbsp;&nbsp;<?php echo htmlspecialchars($account['ledger_name']); ?></td>
                            <td class="amount"><?php echo number_format($account['total_income'], 2); ?></td>
                        </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php endforeach; ?>
        <?php else: ?>
            <tr>
                <td>Sales Revenue</td>
                <td class="amount"><?php echo number_format($total_income, 2); ?></td>
            </tr>
        <?php endif; ?>
        
        <tr class="total-row">
            <td>Total Income</td>
            <td class="amount"><?php echo number_format($total_income, 2); ?></td>
        </tr>
        
        <tr><td colspan="2"></td></tr>
        
        <!-- EXPENSES SECTION -->
        <tr>
            <td colspan="2" class="section-header">EXPENSES</td>
        </tr>
        
        <tr class="group-header">
            <td colspan="2">Direct Expenses (Cost of Goods Sold)</td>
        </tr>
        <tr>
            <td>&nbsp;&nbsp;&nbsp;Purchases</td>
            <td class="amount"><?php echo number_format($direct_expenses, 2); ?></td>
        </tr>
        <tr class="total-row">
            <td>Total Direct Expenses</td>
            <td class="amount"><?php echo number_format($direct_expenses, 2); ?></td>
        </tr>
        <tr class="total-row <?php echo ($gross_profit < 0) ? 'negative' : 'positive'; ?>">
            <td>Gross Profit</td>
            <td class="amount"><?php echo number_format($gross_profit, 2); ?></td>
        </tr>
        
        <tr class="group-header">
            <td colspan="2">Operating Expenses</td>
        </tr>
        
        <?php if ($format == 'detailed'): ?>
            <?php foreach ($expense_groups as $group_name => $accounts): ?>
                <tr class="group-header">
                    <td colspan="2"><?php echo htmlspecialchars($group_name); ?></td>
                </tr>
                <?php foreach ($accounts as $account): ?>
                    <?php if ($account['total_expense'] > 0): ?>
                        <tr>
                            <td>&nbsp;&nbsp;&nbsp;<?php echo htmlspecialchars($account['ledger_name']); ?></td>
                            <td class="amount"><?php echo number_format($account['total_expense'], 2); ?></td>
                        </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php endforeach; ?>
        <?php else: ?>
            <tr>
                <td>&nbsp;&nbsp;&nbsp;Operating Expenses</td>
                <td class="amount"><?php echo number_format($total_expenses - $direct_expenses, 2); ?></td>
            </tr>
        <?php endif; ?>
        
        <tr class="total-row">
            <td>Total Operating Expenses</td>
            <td class="amount"><?php echo number_format($total_expenses - $direct_expenses, 2); ?></td>
        </tr>
        
        <tr class="total-row">
            <td>Total Expenses</td>
            <td class="amount"><?php echo number_format($total_expenses, 2); ?></td>
        </tr>
        
        <tr><td colspan="2"></td></tr>
        
        <!-- NET PROFIT SECTION -->
        <tr>
            <td colspan="2" class="section-header">
                <?php echo ($net_profit >= 0) ? 'NET PROFIT' : 'NET LOSS'; ?>
            </td>
        </tr>
        <tr class="total-row <?php echo ($net_profit < 0) ? 'negative' : 'positive'; ?>">
            <td><?php echo ($net_profit >= 0) ? 'Net Profit' : 'Net Loss'; ?></td>
            <td class="amount"><?php echo number_format(abs($net_profit), 2); ?></td>
        </tr>
        
        <tr><td colspan="2"></td></tr>
        <tr>
            <td colspan="2" class="header">
                Generated on: <?php echo date('d M Y H:i:s'); ?>
            </td>
        </tr>
    </table>
</body>
</html>