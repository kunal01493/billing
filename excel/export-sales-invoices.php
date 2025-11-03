<?php

include_once("../includes/dbconfig.php");


$date_filter = isset($_GET['date_filter']) ? $_GET['date_filter'] : 'all';
$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : '';
$to_date = isset($_GET['to_date']) ? $_GET['to_date'] : '';
$customer_filter = isset($_GET['customer_filter']) ? $_GET['customer_filter'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';
$export_format = isset($_GET['format']) ? $_GET['format'] : 'csv';


$invoices_query = "SELECT si.*, l.ledger_name as customer_name, l.gstin_uin,
                          l.phone, l.email, l.city, l.state 
                   FROM sales_invoices si 
                   JOIN ledgers l ON si.customer_id = l.id 
                   WHERE si.status != 'CANCELLED'";

$params = [];
$types = "";
$filter_conditions = "";


if ($date_filter == 'today') {
    $filter_conditions .= " AND si.invoice_date = CURDATE()";
} elseif ($date_filter == 'this_month') {
    $filter_conditions .= " AND MONTH(si.invoice_date) = MONTH(CURDATE()) AND YEAR(si.invoice_date) = YEAR(CURDATE())";
} elseif ($date_filter == 'custom' && !empty($from_date) && !empty($to_date)) {
    $filter_conditions .= " AND si.invoice_date BETWEEN ? AND ?";
    $params[] = $from_date;
    $params[] = $to_date;
    $types .= "ss";
}

if ($customer_filter != 'all') {
    $filter_conditions .= " AND si.customer_id = ?";
    $params[] = $customer_filter;
    $types .= "i";
}

if (!empty($search)) {
    $filter_conditions .= " AND (si.invoice_no LIKE ? OR l.ledger_name LIKE ? OR si.narration LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "sss";
}

$invoices_query .= $filter_conditions;
$invoices_query .= " ORDER BY si.invoice_date DESC, si.invoice_no DESC";


$invoices = [];

if (!empty($params)) {
    $stmt = mysqli_prepare($con, $invoices_query);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $invoices[] = $row;
            }
        }
        mysqli_stmt_close($stmt);
    }
} else {
    $result = mysqli_query($con, $invoices_query);
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $invoices[] = $row;
        }
    }
}


$filename = 'sales_invoices_' . date('Y-m-d_H-i-s');
if ($date_filter == 'today') {
    $filename .= '_today';
} elseif ($date_filter == 'this_month') {
    $filename .= '_' . date('Y-m');
} elseif ($date_filter == 'custom') {
    $filename .= '_' . $from_date . '_to_' . $to_date;
}

if ($export_format == 'excel') {
    
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
    header('Cache-Control: max-age=0');
    
    echo '<table border="1">';
    echo '<tr style="background-color: #f2f2f2; font-weight: bold;">';
    echo '<th>S.No</th>';
    echo '<th>Customer Name</th>';
    echo '<th>Invoice No</th>';
    echo '<th>Invoice Date</th>';
    echo '<th>Due Date</th>';
    echo '<th>Subtotal (₹)</th>';
    echo '<th>Discount (₹)</th>';
    echo '<th>Freight (₹)</th>';
    echo '<th>SGST (₹)</th>';
    echo '<th>CGST (₹)</th>';
    echo '<th>IGST (₹)</th>';
    echo '<th>Total Amount (₹)</th>';
    echo '<th>Payment Status</th>';
    echo '<th>Status</th>';
    echo '<th>GSTIN/UIN</th>';
    echo '<th>Phone</th>';
    echo '<th>Email</th>';
    echo '<th>City</th>';
    echo '<th>State</th>';
    echo '<th>Reference</th>';
    echo '<th>Narration</th>';
    echo '</tr>';
    
    $sr_no = 1;
    $total_amount = 0;
    
    foreach ($invoices as $invoice) {
        $total_amount += $invoice['total_amount'];
        
        echo '<tr>';
        echo '<td>' . $sr_no++ . '</td>';
        echo '<td>' . htmlspecialchars($invoice['customer_name']) . '</td>';
        echo '<td>' . htmlspecialchars($invoice['invoice_no']) . '</td>';
        echo '<td>' . date('d/m/Y', strtotime($invoice['invoice_date'])) . '</td>';
        echo '<td>' . date('d/m/Y', strtotime($invoice['due_date'])) . '</td>';
        echo '<td>' . number_format($invoice['subtotal'], 2) . '</td>';
        echo '<td>' . number_format($invoice['discount_amount'], 2) . '</td>';
        echo '<td>' . number_format($invoice['freight_amount'], 2) . '</td>';
        echo '<td>' . number_format($invoice['sgst_amount'], 2) . '</td>';
        echo '<td>' . number_format($invoice['cgst_amount'], 2) . '</td>';
        echo '<td>' . number_format($invoice['igst_amount'], 2) . '</td>';
        echo '<td>' . number_format($invoice['total_amount'], 2) . '</td>';
        echo '<td>' . htmlspecialchars($invoice['payment_status']) . '</td>';
        echo '<td>' . htmlspecialchars($invoice['status']) . '</td>';
        echo '<td>' . htmlspecialchars($invoice['gstin_uin'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($invoice['phone'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($invoice['email'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($invoice['city'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($invoice['state'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($invoice['reference'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($invoice['narration'] ?? '') . '</td>';
        echo '</tr>';
    }
    
    
    echo '<tr style="background-color: #f0f0f0; font-weight: bold;">';
    echo '<td colspan="11">TOTAL:</td>';
    echo '<td>' . number_format($total_amount, 2) . '</td>';
    echo '<td colspan="9"></td>';
    echo '</tr>';
    
    echo '</table>';
    
} else {
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
    header('Cache-Control: max-age=0');
    
    $output = fopen('php:
    
    
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    
    fputcsv($output, [
        'S.No',
        'Customer Name',
        'Invoice No',
        'Invoice Date',
        'Due Date',
        'Subtotal (₹)',
        'Discount (₹)',
        'Freight (₹)',
        'SGST (₹)',
        'CGST (₹)',
        'IGST (₹)',
        'Total Amount (₹)',
        'Payment Status',
        'Status',
        'GSTIN/UIN',
        'Phone',
        'Email',
        'City',
        'State',
        'Reference',
        'Narration'
    ]);
    
    $sr_no = 1;
    $total_amount = 0;
    
    foreach ($invoices as $invoice) {
        $total_amount += $invoice['total_amount'];
        
        fputcsv($output, [
            $sr_no++,
            $invoice['customer_name'],
            $invoice['invoice_no'],
            date('d/m/Y', strtotime($invoice['invoice_date'])),
            date('d/m/Y', strtotime($invoice['due_date'])),
            number_format($invoice['subtotal'], 2),
            number_format($invoice['discount_amount'], 2),
            number_format($invoice['freight_amount'], 2),
            number_format($invoice['sgst_amount'], 2),
            number_format($invoice['cgst_amount'], 2),
            number_format($invoice['igst_amount'], 2),
            number_format($invoice['total_amount'], 2),
            $invoice['payment_status'],
            $invoice['status'],
            $invoice['gstin_uin'] ?? '',
            $invoice['phone'] ?? '',
            $invoice['email'] ?? '',
            $invoice['city'] ?? '',
            $invoice['state'] ?? '',
            $invoice['reference'] ?? '',
            $invoice['narration'] ?? ''
        ]);
    }
    
    
    fputcsv($output, [
        '',
        '',
        '',
        '',
        '',
        '',
        '',
        '',
        '',
        '',
        'TOTAL:',
        number_format($total_amount, 2),
        '',
        '',
        '',
        '',
        '',
        '',
        '',
        '',
        ''
    ]);
    
    fclose($output);
}

exit();
?>