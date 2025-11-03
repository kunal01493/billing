<?php
// pdf/export-profit-loss.php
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

// Get income data (same as Excel export)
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

// Get expense data (same as Excel export)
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

// Group data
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

// Set headers for PDF
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="Profit_Loss_Statement_' . date('Y-m-d', strtotime($from_date)) . '_to_' . date('Y-m-d', strtotime($to_date)) . '.pdf"');

// If you have a PDF library like TCPDF or mPDF, use it here
// For now, we'll create an HTML version that browsers can print as PDF
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Profit & Loss Statement</title>
    <style>
        @page {
            margin: 20mm;
            size: A4;
        }
        
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #000;
            padding-bottom: 20px;
        }
        
        .header h1 {
            margin: 0 0 10px 0;
            font-size: 20px;
            color: #2c3e50;
        }
        
        .header h2 {
            margin: 0 0 10px 0;
            font-size: 16px;
            color: #34495e;
        }
        
        .header p {
            margin: 0;
            color: #7f8c8d;
        }
        
        .section {
            margin-bottom: 20px;
        }
        
        .section-title {
            background: #f8f9fa;
            padding: 10px;
            font-weight: bold;
            font-size: 14px;
            text-align: center;
            border: 1px solid #ddd;
            margin-bottom: 0;
        }
        
        .income-title { background: #d4edda; color: #155724; }
        .expense-title { background: #f8d7da; color: #721c24; }
        .profit-title { background: #d1ecf1; color: #0c5460; }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        
        td {
            padding: 6px 10px;
            border-bottom: 1px solid #eee;
        }
        
        .group-header {
            background: #f8f9fa;
            font-weight: bold;
            border-top: 1px solid #dee2e6;
        }
        
        .sub-header {
            background: #e9ecef;
            font-weight: bold;
            padding: 8px 10px;
        }
        
        .account-name { width: 70%; }
        .amount { 
            width: 30%; 
            text-align: right; 
            font-family: 'Courier New', monospace;
        }
        
        .total-row {
            border-top: 2px solid #dee2e6;
            border-bottom: 2px solid #dee2e6;
            background: #f8f9fa;
            font-weight: bold;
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
            font-weight: bold;
        }
        
        .net-profit-row {
            background: #d1ecf1;
            border-top: 2px solid #bee5eb;
            font-size: 14px;
            font-weight: bold;
        }
        
        .positive { color: #28a745; }
        .negative { color: #dc3545; }
        
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 10px;
            color: #666;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><?php echo htmlspecialchars($company['company_name'] ?? 'Company Name'); ?></h1>
        <h2>Profit & Loss Statement</h2>
        <p>For the period from <?php echo date('d M Y', strtotime($from_date)); ?> to <?php echo date('d M Y', strtotime($to_date)); ?></p>
    </div>

    <!-- INCOME SECTION -->
    <div class="section">
        <div class="section-title income-title">💰 INCOME</div>
        <table>
            <?php if ($format == 'detailed'): ?>
                <?php foreach ($income_groups as $group_name => $accounts): ?>
                    <tr class="group-header">
                        <td colspan="2"><?php echo htmlspecialchars($group_name); ?></td>
                    </tr>
                    <?php foreach ($accounts as $account): ?>
                        <?php if ($account['total_income'] > 0): ?>
                            <tr>
                                <td class="account-name">&nbsp;&nbsp;&nbsp;<?php echo htmlspecialchars($account['ledger_name']); ?></td>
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
                <td class="account-name">Total Income</td>
                <td class="amount">₹<?php echo number_format($total_income, 2); ?></td>
            </tr>
        </table>
    </div>

    <!-- EXPENSES SECTION -->
    <div class="section">
        <div class="section-title expense-title">💸 EXPENSES</div>
        <table>
            <tr class="sub-header">
                <td colspan="2">Direct Expenses (Cost of Goods Sold)</td>
            </tr>
            <tr>
                <td class="account-name">&nbsp;&nbsp;&nbsp;Purchases</td>
                <td class="amount">₹<?php echo number_format($direct_expenses, 2); ?></td>
            </tr>
            <tr class="subtotal-row">
                <td class="account-name">Total Direct Expenses</td>
                <td class="amount">₹<?php echo number_format($direct_expenses, 2); ?></td>
            </tr>
            <tr class="gross-profit-row">
                <td class="account-name">Gross Profit</td>
                <td class="amount <?php echo ($gross_profit < 0) ? 'negative' : 'positive'; ?>">
                    ₹<?php echo number_format($gross_profit, 2); ?>
                </td>
            </tr>

            <tr class="sub-header">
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
                                <td class="account-name">&nbsp;&nbsp;&nbsp;<?php echo htmlspecialchars($account['ledger_name']); ?></td>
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
                <td class="account-name">Total Operating Expenses</td>
                <td class="amount">₹<?php echo number_format($total_expenses - $direct_expenses, 2); ?></td>
            </tr>

            <tr class="total-row">
                <td class="account-name">Total Expenses</td>
                <td class="amount">₹<?php echo number_format($total_expenses, 2); ?></td>
            </tr>
        </table>
    </div>

    <!-- NET PROFIT SECTION -->
    <div class="section">
        <div class="section-title profit-title">
            <?php echo ($net_profit >= 0) ? '✅ NET PROFIT' : '❌ NET LOSS'; ?>
        </div>
        <table>
            <tr class="net-profit-row">
                <td class="account-name"><?php echo ($net_profit >= 0) ? 'Net Profit' : 'Net Loss'; ?></td>
                <td class="amount <?php echo ($net_profit < 0) ? 'negative' : 'positive'; ?>">
                    ₹<?php echo number_format(abs($net_profit), 2); ?>
                </td>
            </tr>
        </table>
    </div>

    <div class="footer">
        Generated on: <?php echo date('d M Y H:i:s'); ?>
    </div>

    <script>
        // Auto-print the PDF when page loads
        window.onload = function() {
            window.print();
        }
    </script>
</body>
</html>