<?php
include_once("../includes/dbconfig.php");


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

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profit & Loss Statement - Print</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Arial', sans-serif;
            font-size: 12px;
            line-height: 1.4;
            color: #333;
            background: white;
        }

        .print-container {
            max-width: 210mm;
            margin: 0 auto;
            padding: 15mm;
            background: white;
        }

        .print-header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 15px;
        }

        .company-logo {
            max-height: 60px;
            margin-bottom: 10px;
        }

        .company-name {
            font-size: 20px;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .company-details {
            font-size: 11px;
            color: #666;
            margin-bottom: 15px;
        }

        .report-title {
            font-size: 18px;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 8px;
        }

        .report-period {
            font-size: 12px;
            color: #666;
            font-style: italic;
        }

        .print-date {
            text-align: right;
            font-size: 10px;
            color: #888;
            margin-bottom: 20px;
        }

        .pl-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        .pl-table th,
        .pl-table td {
            padding: 6px 10px;
            text-align: left;
            border-bottom: 1px solid #ddd;
            vertical-align: top;
        }

        .section-header {
            background: #f8f9fa;
            font-weight: bold;
            font-size: 14px;
            padding: 10px;
            text-align: center;
            border-top: 2px solid #333;
            border-bottom: 2px solid #333;
        }

        .income-header {
            background: #e8f5e8;
            color: #2d5a2d;
        }

        .expense-header {
            background: #f8e8e8;
            color: #5a2d2d;
        }

        .net-profit-header {
            background: #e8f4f8;
            color: #2d455a;
        }

        .group-header td {
            background: #f5f5f5;
            font-weight: bold;
            font-size: 11px;
            border-top: 1px solid #ccc;
            padding-left: 8px;
        }

        .sub-header td {
            background: #f0f0f0;
            font-weight: bold;
            font-size: 12px;
            padding: 8px 10px;
            border-top: 1px solid #999;
        }

        .account-name {
            width: 70%;
            padding-left: 20px;
        }

        .amount {
            width: 30%;
            text-align: right;
            font-family: 'Courier New', monospace;
            font-size: 11px;
        }

        .total-row {
            border-top: 2px solid #333;
            border-bottom: 2px solid #333;
            background: #f8f9fa;
            font-weight: bold;
            font-size: 12px;
        }

        .subtotal-row {
            border-top: 1px solid #666;
            background: #f5f5f5;
            font-weight: bold;
            font-style: italic;
        }

        .gross-profit-row {
            background: #e8f5e8;
            border-top: 2px solid #4a7c59;
            border-bottom: 2px solid #4a7c59;
            font-weight: bold;
            font-size: 13px;
        }

        .net-profit-row {
            background: #e8f4f8;
            border-top: 3px solid #2d455a;
            border-bottom: 3px solid #2d455a;
            font-weight: bold;
            font-size: 14px;
        }

        .positive {
            color: #28a745;
        }

        .negative {
            color: #dc3545;
        }

        .summary-box {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            padding: 15px;
            margin: 20px 0;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            padding: 5px 0;
            border-bottom: 1px dotted #ccc;
        }

        .summary-item:last-child {
            border-bottom: none;
            font-weight: bold;
            font-size: 13px;
        }

        .footer {
            margin-top: 30px;
            padding-top: 15px;
            border-top: 1px solid #ddd;
            font-size: 10px;
            color: #666;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 20px;
            text-align: center;
        }

        .signature-line {
            border-top: 1px solid #333;
            margin-top: 40px;
            padding-top: 5px;
        }

       
        @media print {
            body {
                margin: 0;
                font-size: 11px;
            }
            
            .print-container {
                max-width: none;
                margin: 0;
                padding: 0;
            }
            
            .page-break {
                page-break-before: always;
            }
            
            .no-print {
                display: none;
            }
        }

        @page {
            size: A4;
            margin: 15mm;
        }
    </style>
</head>
<body>
    <div class="print-container">
        <!-- Print Header -->
        <div class="print-header">
            <?php if (!empty($company['logo_path'])): ?>
                <img src="../<?php echo htmlspecialchars($company['logo_path']); ?>" alt="Company Logo" class="company-logo">
            <?php endif; ?>
            
            <div class="company-name"><?php echo htmlspecialchars($company['company_name'] ?? 'Company Name'); ?></div>
            
            <div class="company-details">
                <?php if (!empty($company['address'])): ?>
                    <?php echo htmlspecialchars($company['address']); ?><br>
                <?php endif; ?>
                <?php if (!empty($company['city']) || !empty($company['state'])): ?>
                    <?php echo htmlspecialchars($company['city'] ?? ''); ?><?php echo (!empty($company['city']) && !empty($company['state'])) ? ', ' : ''; ?><?php echo htmlspecialchars($company['state'] ?? ''); ?>
                    <?php if (!empty($company['pincode'])): ?> - <?php echo htmlspecialchars($company['pincode']); ?><?php endif; ?><br>
                <?php endif; ?>
                <?php if (!empty($company['phone']) || !empty($company['email'])): ?>
                    <?php if (!empty($company['phone'])): ?>Phone: <?php echo htmlspecialchars($company['phone']); ?><?php endif; ?>
                    <?php if (!empty($company['phone']) && !empty($company['email'])): ?> | <?php endif; ?>
                    <?php if (!empty($company['email'])): ?>Email: <?php echo htmlspecialchars($company['email']); ?><?php endif; ?>
                <?php endif; ?>
                <?php if (!empty($company['gstin_uin'])): ?><br>GSTIN: <?php echo htmlspecialchars($company['gstin_uin']); ?><?php endif; ?>
            </div>
            
            <div class="report-title">PROFIT & LOSS STATEMENT</div>
            <div class="report-period">
                For the period from <?php echo date('d M Y', strtotime($from_date)); ?> to <?php echo date('d M Y', strtotime($to_date)); ?>
            </div>
        </div>

        <div class="print-date">
            Generated on: <?php echo date('d M Y H:i:s'); ?>
        </div>

        <!-- Summary Box -->
        <div class="summary-box">
            <div class="summary-grid">
                <div>
                    <div class="summary-item">
                        <span>Total Income:</span>
                        <span>₹<?php echo number_format($total_income, 2); ?></span>
                    </div>
                    <div class="summary-item">
                        <span>Total Expenses:</span>
                        <span>₹<?php echo number_format($total_expenses, 2); ?></span>
                    </div>
                </div>
                <div>
                    <div class="summary-item">
                        <span>Gross Profit:</span>
                        <span class="<?php echo ($gross_profit < 0) ? 'negative' : 'positive'; ?>">
                            ₹<?php echo number_format($gross_profit, 2); ?>
                        </span>
                    </div>
                    <div class="summary-item">
                        <span><?php echo ($net_profit >= 0) ? 'Net Profit:' : 'Net Loss:'; ?></span>
                        <span class="<?php echo ($net_profit < 0) ? 'negative' : 'positive'; ?>">
                            ₹<?php echo number_format(abs($net_profit), 2); ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Income Section -->
        <table class="pl-table">
            <thead>
                <tr>
                    <th colspan="2" class="section-header income-header">INCOME</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($format == 'detailed'): ?>
                    <?php foreach ($income_groups as $group_name => $accounts): ?>
                        <tr class="group-header">
                            <td colspan="2"><?php echo htmlspecialchars($group_name); ?></td>
                        </tr>
                        <?php foreach ($accounts as $account): ?>
                            <?php if ($account['total_income'] > 0): ?>
                            <tr>
                                <td class="account-name"><?php echo htmlspecialchars($account['ledger_name']); ?></td>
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
                    <td>Total Income</td>
                    <td class="amount">₹<?php echo number_format($total_income, 2); ?></td>
                </tr>
            </tbody>
        </table>

        <!-- Expenses Section -->
        <table class="pl-table">
            <thead>
                <tr>
                    <th colspan="2" class="section-header expense-header">EXPENSES</th>
                </tr>
            </thead>
            <tbody>
                <tr class="sub-header">
                    <td colspan="2">Direct Expenses (Cost of Goods Sold)</td>
                </tr>
                <tr>
                    <td class="account-name">Purchases</td>
                    <td class="amount">₹<?php echo number_format($direct_expenses, 2); ?></td>
                </tr>
                <tr class="subtotal-row">
                    <td>Total Direct Expenses</td>
                    <td class="amount">₹<?php echo number_format($direct_expenses, 2); ?></td>
                </tr>
                <tr class="gross-profit-row">
                    <td>Gross Profit</td>
                    <td class="amount <?php echo ($gross_profit < 0) ? 'negative' : 'positive'; ?>">
                        ₹<?php echo number_format($gross_profit, 2); ?>
                    </td>
                </tr>
                
                <tr class="sub-header">
                    <td colspan="2">Operating Expenses</td>
                </tr>
                <?php if ($format == 'detailed'): ?>
                    <?php 
                    $operating_expenses = $total_expenses - $direct_expenses;
                    foreach ($expense_groups as $group_name => $accounts): 
                    ?>
                        <tr class="group-header">
                            <td colspan="2"><?php echo htmlspecialchars($group_name); ?></td>
                        </tr>
                        <?php foreach ($accounts as $account): ?>
                            <?php if ($account['total_expense'] > 0): ?>
                            <tr>
                                <td class="account-name"><?php echo htmlspecialchars($account['ledger_name']); ?></td>
                                <td class="amount">₹<?php echo number_format($account['total_expense'], 2); ?></td>
                            </tr>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td class="account-name">Operating Expenses</td>
                        <td class="amount">₹<?php echo number_format($total_expenses - $direct_expenses, 2); ?></td>
                    </tr>
                <?php endif; ?>
                
                <tr class="subtotal-row">
                    <td>Total Operating Expenses</td>
                    <td class="amount">₹<?php echo number_format($total_expenses - $direct_expenses, 2); ?></td>
                </tr>
                
                <tr class="total-row">
                    <td>Total Expenses</td>
                    <td class="amount">₹<?php echo number_format($total_expenses, 2); ?></td>
                </tr>
            </tbody>
        </table>

        <!-- Net Profit/Loss Section -->
        <table class="pl-table">
            <thead>
                <tr>
                    <th colspan="2" class="section-header net-profit-header">
                        <?php echo ($net_profit >= 0) ? 'NET PROFIT' : 'NET LOSS'; ?>
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr class="net-profit-row">
                    <td><?php echo ($net_profit >= 0) ? 'Net Profit' : 'Net Loss'; ?></td>
                    <td class="amount <?php echo ($net_profit < 0) ? 'negative' : 'positive'; ?>">
                        ₹<?php echo number_format(abs($net_profit), 2); ?>
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Footer -->
        <div class="footer">
            <div class="footer-grid">
                <div>
                    <div class="signature-line">Prepared By</div>
                </div>
                <div>
                    <div class="signature-line">Reviewed By</div>
                </div>
                <div>
                    <div class="signature-line">Authorized By</div>
                </div>
            </div>
            <div style="text-align: center; margin-top: 20px; font-size: 9px; color: #888;">
                This is a computer generated report. Generated on <?php echo date('d M Y H:i:s'); ?>
            </div>
        </div>
    </div>

    <!-- Print Controls (hidden in print) -->
    <div class="no-print" style="position: fixed; top: 10px; right: 10px; background: white; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-shadow: 0 2px 5px rgba(0,0,0,0.2);">
        <button onclick="window.print()" style="padding: 8px 12px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; margin-right: 5px;">🖨️ Print</button>
        <button onclick="window.close()" style="padding: 8px 12px; background: #6c757d; color: white; border: none; border-radius: 4px; cursor: pointer;">❌ Close</button>
    </div>

    <script>
        
        
        
        

        
        function printReport() {
            window.print();
        }

        
        function closeWindow() {
            window.close();
        }

        
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'p') {
                e.preventDefault();
                window.print();
            }
            if (e.key === 'Escape') {
                window.close();
            }
        });
    </script>
</body>
</html>