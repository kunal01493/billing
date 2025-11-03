<?php
include_once("../includes/dbconfig.php");

$date_filter = isset($_GET['date_filter']) ? $_GET['date_filter'] : 'all';
$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : '';
$to_date = isset($_GET['to_date']) ? $_GET['to_date'] : '';
$ledger_filter = isset($_GET['ledger_filter']) ? $_GET['ledger_filter'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';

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

if (!empty($search)) {
    $filter_conditions .= " AND (pv.voucher_no LIKE ? OR l.ledger_name LIKE ? OR pv.narration LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "sss";
}

$vouchers_query .= $filter_conditions;
$vouchers_query .= " ORDER BY pv.voucher_date DESC, pv.voucher_no DESC";

$vouchers = [];
$total_amount = 0;

if (!empty($params)) {
    $stmt = mysqli_prepare($con, $vouchers_query);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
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
    $vouchers_result = mysqli_query($con, $vouchers_query);
    if ($vouchers_result) {
        while ($row = mysqli_fetch_assoc($vouchers_result)) {
            $vouchers[] = $row;
            $total_amount += $row['amount'];
        }
    }
}

$company_query = "SELECT * FROM company_settings LIMIT 1";
$company_result = mysqli_query($con, $company_query);
$company = mysqli_fetch_assoc($company_result);

$filter_text = "";
if ($date_filter == 'today') {
    $filter_text = "Today (" . date('d/m/Y') . ")";
} elseif ($date_filter == 'this_month') {
    $filter_text = "This Month (" . date('F Y') . ")";
} elseif ($date_filter == 'custom' && !empty($from_date) && !empty($to_date)) {
    $filter_text = "From " . date('d/m/Y', strtotime($from_date)) . " to " . date('d/m/Y', strtotime($to_date));
} else {
    $filter_text = "All Records";
}

if ($ledger_filter != 'all') {
    $ledger_query = "SELECT ledger_name FROM ledgers WHERE id = ?";
    $ledger_stmt = mysqli_prepare($con, $ledger_query);
    mysqli_stmt_bind_param($ledger_stmt, "i", $ledger_filter);
    mysqli_stmt_execute($ledger_stmt);
    $ledger_result = mysqli_stmt_get_result($ledger_stmt);
    $ledger_data = mysqli_fetch_assoc($ledger_result);
    $filter_text .= " | Ledger: " . $ledger_data['ledger_name'];
}

if (!empty($search)) {
    $filter_text .= " | Search: " . $search;
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Payment Vouchers Report</title>
    <style>
        @media print {
            body { margin: 0; }
            .no-print { display: none; }
        }
        
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            margin: 20px;
        }
        
        .header {
            text-align: center;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        
        .company-name {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .company-details {
            font-size: 10px;
            margin-bottom: 10px;
        }
        
        .report-title {
            font-size: 16px;
            font-weight: bold;
            margin: 10px 0;
        }
        
        .filter-info {
            font-size: 10px;
            margin-bottom: 15px;
            text-align: center;
            background-color: #f5f5f5;
            padding: 5px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
        }
        
        th, td {
            border: 1px solid #000;
            padding: 4px;
            text-align: left;
        }
        
        th {
            background-color: #f0f0f0;
            font-weight: bold;
            text-align: center;
        }
        
        .center { text-align: center; }
        .right { text-align: right; }
        
        .total-row {
            font-weight: bold;
            background-color: #f0f0f0;
        }
        
        .footer {
            margin-top: 20px;
            text-align: center;
            font-size: 10px;
            border-top: 1px solid #000;
            padding-top: 10px;
        }
        
        .print-btn {
            position: fixed;
            top: 10px;
            right: 10px;
            padding: 10px 15px;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <button class="print-btn no-print" onclick="window.print()">🖨️ Print</button>
    
    <div class="header">
        <div class="company-name"><?php echo htmlspecialchars($company['company_name'] ?? 'Company Name'); ?></div>
        <div class="company-details">
            <?php echo htmlspecialchars($company['address'] ?? ''); ?><br>
            Phone: <?php echo htmlspecialchars($company['phone'] ?? ''); ?> | Email: <?php echo htmlspecialchars($company['email'] ?? ''); ?>
        </div>
        <div class="report-title">Payment Vouchers Report</div>
    </div>
    
    <div class="filter-info">
        <strong>Filter Applied:</strong> <?php echo htmlspecialchars($filter_text); ?> | 
        <strong>Generated On:</strong> <?php echo date('d/m/Y H:i:s'); ?> | 
        <strong>Total Records:</strong> <?php echo count($vouchers); ?>
    </div>
    
    <?php if (empty($vouchers)): ?>
        <div style="text-align: center; padding: 50px;">
            <p>No payment vouchers found matching your criteria.</p>
        </div>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th style="width: 5%;">S.No</th>
                    <th style="width: 12%;">Voucher No</th>
                    <th style="width: 10%;">Date</th>
                    <th style="width: 20%;">Ledger</th>
                    <th style="width: 12%;">Amount</th>
                    <th style="width: 10%;">Payment Mode</th>
                    <th style="width: 15%;">Bank/Cash</th>
                    <th style="width: 16%;">Narration</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $sr_no = 1;
                foreach ($vouchers as $voucher):
                ?>
                <tr>
                    <td class="center"><?php echo $sr_no++; ?></td>
                    <td class="center"><?php echo htmlspecialchars($voucher['voucher_no']); ?></td>
                    <td class="center"><?php echo date('d/m/Y', strtotime($voucher['voucher_date'])); ?></td>
                    <td><?php echo htmlspecialchars($voucher['ledger_name']); ?></td>
                    <td class="right">₹ <?php echo number_format($voucher['amount'], 2); ?></td>
                    <td class="center"><?php echo ucfirst($voucher['payment_mode']); ?></td>
                    <td><?php echo htmlspecialchars($voucher['bank_name'] ?? 'Cash'); ?></td>
                    <td><?php echo htmlspecialchars($voucher['narration'] ?? ''); ?></td>
                </tr>
                <?php endforeach; ?>
                
                <tr class="total-row">
                    <td colspan="4" class="center"><strong>TOTAL</strong></td>
                    <td class="right"><strong>₹ <?php echo number_format($total_amount, 2); ?></strong></td>
                    <td colspan="3"></td>
                </tr>
            </tbody>
        </table>
    <?php endif; ?>
    
    <div class="footer">
        <p>This is a computer-generated report. | Page 1 of 1</p>
    </div>
    
    <script>
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 100);
        }
    </script>
</body>
</html>