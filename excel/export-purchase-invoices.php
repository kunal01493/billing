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


$filename = "Purchase_Invoices_" . date('Y-m-d_H-i-s') . ".csv";
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');


$output = fopen('php:


fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));


$headers = [
    'S.No',
    'Supplier Name',
    'Bill No',
    'Bill Date',
    'Amount (₹)',
    'Due Date',
    'GSTIN/UIN',
    'Narration',
    'Created Date'
];
fputcsv($output, $headers);


$sr_no = 1;
foreach ($invoices as $invoice) {
    $row = [
        $sr_no++,
        $invoice['supplier_name'],
        $invoice['bill_no'],
        date('d/m/Y', strtotime($invoice['bill_date'])),
        number_format($invoice['total_amount'], 2),
        $invoice['due_date'] ? date('d/m/Y', strtotime($invoice['due_date'])) : '-',
        $invoice['gstin_uin'] ?? '-',
        $invoice['narration'] ?? '-',
        date('d/m/Y H:i:s', strtotime($invoice['created_at']))
    ];
    fputcsv($output, $row);
}


fputcsv($output, ['']); 
fputcsv($output, ['Total Records:', count($invoices)]);
fputcsv($output, ['Total Amount:', '₹ ' . number_format($total_amount, 2)]);
fputcsv($output, ['Export Date:', date('d/m/Y H:i:s')]);


fclose($output);
exit();
?>