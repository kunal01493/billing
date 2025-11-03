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
    $filter_text = "Today (" . date('d-m-Y') . ")";
} elseif ($date_filter == 'this_month') {
    $filter_text = "This Month (" . date('F Y') . ")";
} elseif ($date_filter == 'custom' && !empty($from_date) && !empty($to_date)) {
    $filter_text = "From " . date('d-m-Y', strtotime($from_date)) . " to " . date('d-m-Y', strtotime($to_date));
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

$filename = "Payment_Vouchers_" . date('Y-m-d_H-i-s') . ".xls";

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");
?>

<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta name="ProgId" content="Excel.Sheet">
    <style>
        .header { font-weight: bold; text-align: center; background-color: #cccccc; }
        .company-name { font-size: 16px; font-weight: bold; }
        .report-title { font-size: 14px; font-weight: bold; }
        .filter-info { font-size: 10px; background-color: #f0f0f0; }
        .number { mso-number-format: "0.00"; }
        .date { mso-number-format: "dd/mm/yyyy"; }
        .text { mso-number-format: "\@"; }
        .total-row { font-weight: bold; background-color: #ffffcc; }
    </style>
</head>
<body>
    <table border="1">
        <tr class="header">
            <td colspan="8" class="company-name"><?php echo htmlspecialchars($company['company_name'] ?? 'Company Name'); ?></td>
        </tr>
        <tr>
            <td colspan="8" style="text-align: center; font-size: 10px;">
                <?php echo htmlspecialchars($company['address'] ?? ''); ?>
            </td>
        </tr>
        <tr>
            <td colspan="8" style="text-align: center; font-size: 10px;">
                Phone: <?php echo htmlspecialchars($company['phone'] ?? ''); ?> | Email: <?php echo htmlspecialchars($company['email'] ?? ''); ?>
            </td>
        </tr>
        <tr class="header">
            <td colspan="8" class="report-title">Payment Vouchers Report</td>
        </tr>
        <tr class="filter-info">
            <td colspan="8">
                Filter: <?php echo htmlspecialchars($filter_text); ?> | Generated On: <?php echo date('d/m/Y H:i:s'); ?> | Total Records: <?php echo count($vouchers); ?>
            </td>
        </tr>
        <tr></tr>
        
        <tr class="header">
            <td>S.No</td>
            <td>Voucher No</td>
            <td>Date</td>
            <td>Ledger</td>
            <td>Amount</td>
            <td>Payment Mode</td>
            <td>Bank/Cash</td>
            <td>Narration</td>
        </tr>
        
        <?php if (empty($vouchers)): ?>
            <tr>
                <td colspan="8" style="text-align: center; padding: 20px;">No payment vouchers found matching your criteria.</td>
            </tr>
        <?php else: ?>
            <?php
            $sr_no = 1;
            foreach ($vouchers as $voucher):
            ?>
            <tr>
                <td class="text" style="text-align: center;"><?php echo $sr_no++; ?></td>
                <td class="text" style="text-align: center;"><?php echo htmlspecialchars($voucher['voucher_no']); ?></td>
                <td class="date" style="text-align: center;"><?php echo date('d/m/Y', strtotime($voucher['voucher_date'])); ?></td>
                <td class="text"><?php echo htmlspecialchars($voucher['ledger_name']); ?></td>
                <td class="number" style="text-align: right;"><?php echo number_format($voucher['amount'], 2, '.', ''); ?></td>
                <td class="text" style="text-align: center;"><?php echo ucfirst($voucher['payment_mode']); ?></td>
                <td class="text"><?php echo htmlspecialchars($voucher['bank_name'] ?? 'Cash'); ?></td>
                <td class="text"><?php echo htmlspecialchars($voucher['narration'] ?? ''); ?></td>
            </tr>
            <?php endforeach; ?>
            
            <tr class="total-row">
                <td colspan="4" style="text-align: center;"><strong>TOTAL</strong></td>
                <td class="number" style="text-align: right;"><strong><?php echo number_format($total_amount, 2, '.', ''); ?></strong></td>
                <td colspan="3"></td>
            </tr>
        <?php endif; ?>
        
        <tr></tr>
        <tr>
            <td colspan="8" style="text-align: center; font-size: 10px;">
                This is a computer-generated report exported on <?php echo date('d/m/Y H:i:s'); ?>
            </td>
        </tr>
    </table>
</body>
</html>