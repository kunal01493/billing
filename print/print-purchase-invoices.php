<?php

include_once("../includes/dbconfig.php");


$date_filter = isset($_GET['date_filter']) ? $_GET['date_filter'] : 'all';
$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : '';
$to_date = isset($_GET['to_date']) ? $_GET['to_date'] : '';
$supplier_filter = isset($_GET['supplier_filter']) ? $_GET['supplier_filter'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';


$invoices_query = "SELECT pi.*, l.ledger_name as supplier_name, l.gstin_uin 
                   FROM purchase_invoices pi 
                   JOIN ledgers l ON pi.supplier_id = l.id 
                   WHERE pi.status = 'Active'";

$params = [];
$types = "";
$filter_conditions = "";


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
    $filter_conditions .= " AND (pi.bill_no LIKE ? OR l.ledger_name LIKE ? OR pi.narration LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "sss";
}

$invoices_query .= $filter_conditions;
$invoices_query .= " ORDER BY pi.bill_date DESC, pi.bill_no DESC";


$invoices = [];
$total_amount = 0;

if (!empty($params)) {
    $stmt = mysqli_prepare($con, $invoices_query);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $invoices[] = $row;
                $total_amount += $row['total_amount'];
            }
        }
        mysqli_stmt_close($stmt);
    }
} else {
    $result = mysqli_query($con, $invoices_query);
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $invoices[] = $row;
            $total_amount += $row['total_amount'];
        }
    }
}


$filter_description = '';
if ($date_filter == 'today') {
    $filter_description = 'Today (' . date('d/m/Y') . ')';
} elseif ($date_filter == 'this_month') {
    $filter_description = 'This Month (' . date('F Y') . ')';
} elseif ($date_filter == 'custom' && !empty($from_date) && !empty($to_date)) {
    $filter_description = 'From ' . date('d/m/Y', strtotime($from_date)) . ' to ' . date('d/m/Y', strtotime($to_date));
} else {
    $filter_description = 'All Dates';
}


$supplier_name = 'All Suppliers';
if ($supplier_filter != 'all') {
    $supplier_query = "SELECT ledger_name FROM ledgers WHERE id = ?";
    $supplier_stmt = mysqli_prepare($con, $supplier_query);
    if ($supplier_stmt) {
        mysqli_stmt_bind_param($supplier_stmt, "i", $supplier_filter);
        mysqli_stmt_execute($supplier_stmt);
        $supplier_result = mysqli_stmt_get_result($supplier_stmt);
        if ($supplier_result) {
            $supplier_row = mysqli_fetch_assoc($supplier_result);
            $supplier_name = $supplier_row['ledger_name'];
        }
        mysqli_stmt_close($supplier_stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Invoices Report</title>
    <style>
        @media print {
            body { margin: 0; font-size: 12px; }
            .no-print { display: none; }
            .page-break { page-break-before: always; }
        }
        
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            color: #333;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 15px;
        }
        
        .company-name {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .report-title {
            font-size: 18px;
            margin-bottom: 10px;
        }
        
        .filter-info {
            background: #f5f5f5;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        
        .filter-info h4 {
            margin: 0 0 10px 0;
            color: #666;
        }
        
        .filter-row {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .filter-item {
            flex: 1;
            min-width: 200px;
        }
        
        .filter-item strong {
            color: #333;
        }
        
        .summary {
            display: flex;
            justify-content: space-around;
            margin-bottom: 20px;
            background: #f9f9f9;
            padding: 15px;
            border-radius: 5px;
        }
        
        .summary-item {
            text-align: center;
        }
        
        .summary-item h4 {
            margin: 0 0 5px 0;
            color: #666;
            font-size: 14px;
        }
        
        .summary-item .value {
            font-size: 18px;
            font-weight: bold;
            color: #333;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        
        th {
            background-color: #f2f2f2;
            font-weight: bold;
            text-align: center;
        }
        
        .center { text-align: center; }
        .right { text-align: right; }
        
        .total-row {
            background-color: #f0f0f0;
            font-weight: bold;
        }
        
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 11px;
            color: #666;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }
        
        .print-button {
            background: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            margin-bottom: 20px;
        }
        
        .print-button:hover {
            background: #0056b3;
        }
        
        @media screen {
            .container {
                max-width: 1200px;
                margin: 0 auto;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <button class="print-button no-print" onclick="window.print()">🖨️ Print Report</button>
        
        <div class="header">
            <div class="company-name">Your Company Name</div>
            <div class="report-title">Purchase Invoices Report</div>
            <div>Generated on: <?php echo date('d/m/Y H:i:s'); ?></div>
        </div>

        <div class="filter-info">
            <h4>Applied Filters:</h4>
            <div class="filter-row">
                <div class="filter-item">
                    <strong>Date Range:</strong> <?php echo $filter_description; ?>
                </div>
                <div class="filter-item">
                    <strong>Supplier:</strong> <?php echo htmlspecialchars($supplier_name); ?>
                </div>
                <?php if (!empty($search)): ?>
                <div class="filter-item">
                    <strong>Search:</strong> <?php echo htmlspecialchars($search); ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="summary">
            <div class="summary-item">
                <h4>Total Records</h4>
                <div class="value"><?php echo count($invoices); ?></div>
            </div>
            <div class="summary-item">
                <h4>Total Amount</h4>
                <div class="value">₹ <?php echo number_format($total_amount, 2); ?></div>
            </div>
            <div class="summary-item">
                <h4>Average Amount</h4>
                <div class="value">₹ <?php echo count($invoices) > 0 ? number_format($total_amount / count($invoices), 2) : '0.00'; ?></div>
            </div>
        </div>

        <?php if (empty($invoices)): ?>
        <div style="text-align: center; padding: 50px; color: #666;">
            <h3>No purchase invoices found matching the selected criteria.</h3>
        </div>
        <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>S.No</th>
                    <th>Supplier Name</th>
                    <th>Bill No</th>
                    <th>Bill Date</th>
                    <th>Amount (₹)</th>
                    <th>Due Date</th>
                    <th>GSTIN/UIN</th>
                    <th>Narration</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $sr_no = 1;
                foreach ($invoices as $invoice):
                ?>
                <tr>
                    <td class="center"><?php echo $sr_no++; ?></td>
                    <td><?php echo htmlspecialchars($invoice['supplier_name']); ?></td>
                    <td class="center"><?php echo htmlspecialchars($invoice['bill_no']); ?></td>
                    <td class="center"><?php echo date('d/m/Y', strtotime($invoice['bill_date'])); ?></td>
                    <td class="right">₹ <?php echo number_format($invoice['total_amount'], 2); ?></td>
                    <td class="center"><?php echo $invoice['due_date'] ? date('d/m/Y', strtotime($invoice['due_date'])) : '-'; ?></td>
                    <td class="center"><?php echo htmlspecialchars($invoice['gstin_uin'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($invoice['narration'] ?? '-'); ?></td>
                </tr>
                <?php endforeach; ?>
                
                <tr class="total-row">
                    <td colspan="4" class="right"><strong>TOTAL:</strong></td>
                    <td class="right"><strong>₹ <?php echo number_format($total_amount, 2); ?></strong></td>
                    <td colspan="3"></td>
                </tr>
            </tbody>
        </table>
        <?php endif; ?>

        <div class="footer">
            <p>This is a computer-generated report. Generated on <?php echo date('d/m/Y H:i:s'); ?></p>
            <p>Total Records: <?php echo count($invoices); ?> | Total Amount: ₹ <?php echo number_format($total_amount, 2); ?></p>
        </div>
    </div>

    <script>
        
        window.addEventListener('load', function() {
            
            setTimeout(function() {
                if (window.location.search.includes('auto_print=1')) {
                    window.print();
                }
            }, 500);
        });
    </script>
</body>
</html>