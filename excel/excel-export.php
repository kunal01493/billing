<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);


include_once("../includes/dbconfig.php");


if (!isset($con) || !$con) {
    die("Database connection failed. Please check your database configuration.");
}

try {
    
    $group_filter = isset($_GET['group_id']) && $_GET['group_id'] !== '' ? $_GET['group_id'] : 'all';
    $balance_type_filter = isset($_GET['balance_type']) && $_GET['balance_type'] !== '' ? $_GET['balance_type'] : 'all';
    $status_filter = isset($_GET['status']) && $_GET['status'] !== '' ? $_GET['status'] : 'all';
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    
    
    error_log("Export parameters - Group: $group_filter, Balance Type: $balance_type_filter, Status: $status_filter, Search: $search");
    
    
    $ledgers_query = "SELECT 
        l.id,
        l.ledger_name,
        l.ledger_alias,
        l.group_id,
        l.opening_balance,
        l.balance_type,
        l.opening_date,
        l.mailing_name,
        l.address,
        l.city,
        l.state,
        l.country,
        l.pincode,
        l.phone,
        l.mobile,
        l.email,
        l.website,
        l.pan_no,
        l.gstin_uin,
        l.registration_type,
        l.tax_type,
        l.tax_percentage,
        l.set_alter_gst_details,
        l.bank_account_holder,
        l.bank_account_no,
        l.bank_ifsc_code,
        l.bank_swift_code,
        l.bank_name,
        l.bank_branch,
        l.enable_cheque_printing,
        l.auto_reconciliation,
        l.enable_epayments,
        l.notional_bank_postdated,
        l.credit_limit,
        l.credit_days,
        l.maintain_bill_wise,
        l.default_credit_period,
        l.check_credit_days_voucher,
        l.cost_centres_applicable,
        l.provide_bank_details,
        l.status,
        l.created_at,
        l.updated_at,
        g.group_name,
        g.group_type
        FROM ledgers l
        LEFT JOIN groups g ON l.group_id = g.id
        WHERE 1=1";
    
    $params = [];
    $types = "";
    
    
    if ($group_filter != 'all' && is_numeric($group_filter)) {
        $ledgers_query .= " AND l.group_id = ?";
        $params[] = intval($group_filter);
        $types .= "i";
    }
    
    if ($balance_type_filter != 'all') {
        $ledgers_query .= " AND l.balance_type = ?";
        $params[] = $balance_type_filter;
        $types .= "s";
    }
    
    if ($status_filter != 'all') {
        $ledgers_query .= " AND l.status = ?";
        $params[] = $status_filter;
        $types .= "s";
    }
    
    if (!empty($search)) {
        $ledgers_query .= " AND (l.ledger_name LIKE ? OR l.ledger_alias LIKE ? OR l.bank_account_no LIKE ? OR l.pan_no LIKE ? OR l.gstin_uin LIKE ? OR l.email LIKE ? OR l.phone LIKE ? OR l.mobile LIKE ?)";
        $search_param = "%$search%";
        for ($i = 0; $i < 8; $i++) {
            $params[] = $search_param;
            $types .= "s";
        }
    }
    
    $ledgers_query .= " ORDER BY g.group_type, g.group_name, l.ledger_name";
    
    
    $ledgers = [];
    if (!empty($params)) {
        $stmt = mysqli_prepare($con, $ledgers_query);
        if ($stmt === false) {
            throw new Exception("Prepare failed: " . mysqli_error($con));
        }
        
        if (!mysqli_stmt_bind_param($stmt, $types, ...$params)) {
            throw new Exception("Bind param failed: " . mysqli_stmt_error($stmt));
        }
        
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Execute failed: " . mysqli_stmt_error($stmt));
        }
        
        $ledgers_result = mysqli_stmt_get_result($stmt);
        if ($ledgers_result === false) {
            throw new Exception("Get result failed: " . mysqli_stmt_error($stmt));
        }
        
        while ($row = mysqli_fetch_assoc($ledgers_result)) {
            $ledgers[] = $row;
        }
        mysqli_stmt_close($stmt);
    } else {
        $ledgers_result = mysqli_query($con, $ledgers_query);
        if ($ledgers_result === false) {
            throw new Exception("Query failed: " . mysqli_error($con));
        }
        
        while ($row = mysqli_fetch_assoc($ledgers_result)) {
            $ledgers[] = $row;
        }
    }
    
    
    error_log("Found " . count($ledgers) . " ledgers for export");
    
    
    $filename = 'ledgers_export_' . date('Y-m-d_H-i-s') . '.xls';
    
    
    ob_clean();
    
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-cache, must-revalidate');
    header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
    header('Pragma: no-cache');
    
    
    ?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Ledgers Export</title>
    <style>
        table {
            border-collapse: collapse;
            width: 100%;
        }
        th, td {
            border: 1px solid #000;
            padding: 5px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
            font-weight: bold;
        }
        .number {
            mso-number-format: "0.00";
        }
        .text {
            mso-number-format: "@";
        }
    </style>
</head>
<body>
    <h2>Ledgers Export Report</h2>
    <p>Generated on: <?php echo date('d/m/Y H:i:s'); ?></p>
    <p>Total Records: <?php echo count($ledgers); ?></p>
    
    <?php if ($group_filter != 'all' || $balance_type_filter != 'all' || $status_filter != 'all' || !empty($search)): ?>
    <h3>Applied Filters:</h3>
    <ul>
        <?php if ($group_filter != 'all'): ?>
            <li>Group ID: <?php echo htmlspecialchars($group_filter); ?></li>
        <?php endif; ?>
        <?php if ($balance_type_filter != 'all'): ?>
            <li>Balance Type: <?php echo htmlspecialchars($balance_type_filter); ?></li>
        <?php endif; ?>
        <?php if ($status_filter != 'all'): ?>
            <li>Status: <?php echo htmlspecialchars($status_filter); ?></li>
        <?php endif; ?>
        <?php if (!empty($search)): ?>
            <li>Search: <?php echo htmlspecialchars($search); ?></li>
        <?php endif; ?>
    </ul>
    <?php endif; ?>

    <?php if (empty($ledgers)): ?>
        <p><strong>No ledgers found matching the specified criteria.</strong></p>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>S.No</th>
                <th>Ledger ID</th>
                <th>Ledger Name</th>
                <th>Ledger Alias</th>
                <th>Group Name</th>
                <th>Group Type</th>
                <th>Opening Balance</th>
                <th>Balance Type</th>
                <th>Opening Date</th>
                <th>Mailing Name</th>
                <th>Address</th>
                <th>City</th>
                <th>State</th>
                <th>Country</th>
                <th>Pincode</th>
                <th>Phone</th>
                <th>Mobile</th>
                <th>Email</th>
                <th>Website</th>
                <th>PAN No</th>
                <th>GSTIN/UIN</th>
                <th>Registration Type</th>
                <th>Tax Type</th>
                <th>Tax Percentage</th>
                <th>Bank Account Holder</th>
                <th>Bank Account No</th>
                <th>Bank IFSC Code</th>
                <th>Bank SWIFT Code</th>
                <th>Bank Name</th>
                <th>Bank Branch</th>
                <th>Credit Limit</th>
                <th>Credit Days</th>
                <th>Status</th>
                <th>Created At</th>
                <th>Updated At</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $sr_no = 1;
            foreach ($ledgers as $ledger):
            ?>
            <tr>
                <td><?php echo $sr_no++; ?></td>
                <td class="text"><?php echo htmlspecialchars($ledger['id'] ?? ''); ?></td>
                <td class="text"><?php echo htmlspecialchars($ledger['ledger_name'] ?? ''); ?></td>
                <td class="text"><?php echo htmlspecialchars($ledger['ledger_alias'] ?? ''); ?></td>
                <td class="text"><?php echo htmlspecialchars($ledger['group_name'] ?? ''); ?></td>
                <td class="text"><?php echo htmlspecialchars($ledger['group_type'] ?? ''); ?></td>
                <td class="number"><?php echo number_format($ledger['opening_balance'] ?? 0, 2, '.', ''); ?></td>
                <td class="text"><?php echo htmlspecialchars($ledger['balance_type'] ?? ''); ?></td>
                <td class="text"><?php echo $ledger['opening_date'] ? date('d/m/Y', strtotime($ledger['opening_date'])) : ''; ?></td>
                <td class="text"><?php echo htmlspecialchars($ledger['mailing_name'] ?? ''); ?></td>
                <td class="text"><?php echo htmlspecialchars($ledger['address'] ?? ''); ?></td>
                <td class="text"><?php echo htmlspecialchars($ledger['city'] ?? ''); ?></td>
                <td class="text"><?php echo htmlspecialchars($ledger['state'] ?? ''); ?></td>
                <td class="text"><?php echo htmlspecialchars($ledger['country'] ?? ''); ?></td>
                <td class="text"><?php echo htmlspecialchars($ledger['pincode'] ?? ''); ?></td>
                <td class="text"><?php echo htmlspecialchars($ledger['phone'] ?? ''); ?></td>
                <td class="text"><?php echo htmlspecialchars($ledger['mobile'] ?? ''); ?></td>
                <td class="text"><?php echo htmlspecialchars($ledger['email'] ?? ''); ?></td>
                <td class="text"><?php echo htmlspecialchars($ledger['website'] ?? ''); ?></td>
                <td class="text"><?php echo htmlspecialchars($ledger['pan_no'] ?? ''); ?></td>
                <td class="text"><?php echo htmlspecialchars($ledger['gstin_uin'] ?? ''); ?></td>
                <td class="text"><?php echo htmlspecialchars($ledger['registration_type'] ?? ''); ?></td>
                <td class="text"><?php echo htmlspecialchars($ledger['tax_type'] ?? ''); ?></td>
                <td class="number"><?php echo $ledger['tax_percentage'] ? number_format($ledger['tax_percentage'], 2, '.', '') : '0.00'; ?></td>
                <td class="text"><?php echo htmlspecialchars($ledger['bank_account_holder'] ?? ''); ?></td>
                <td class="text"><?php echo htmlspecialchars($ledger['bank_account_no'] ?? ''); ?></td>
                <td class="text"><?php echo htmlspecialchars($ledger['bank_ifsc_code'] ?? ''); ?></td>
                <td class="text"><?php echo htmlspecialchars($ledger['bank_swift_code'] ?? ''); ?></td>
                <td class="text"><?php echo htmlspecialchars($ledger['bank_name'] ?? ''); ?></td>
                <td class="text"><?php echo htmlspecialchars($ledger['bank_branch'] ?? ''); ?></td>
                <td class="number"><?php echo $ledger['credit_limit'] ? number_format($ledger['credit_limit'], 2, '.', '') : '0.00'; ?></td>
                <td><?php echo htmlspecialchars($ledger['credit_days'] ?? '0'); ?></td>
                <td class="text"><?php echo htmlspecialchars($ledger['status'] ?? ''); ?></td>
                <td class="text"><?php echo $ledger['created_at'] ? date('d/m/Y H:i:s', strtotime($ledger['created_at'])) : ''; ?></td>
                <td class="text"><?php echo $ledger['updated_at'] ? date('d/m/Y H:i:s', strtotime($ledger['updated_at'])) : ''; ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</body>
</html>
<?php

} catch (Exception $e) {
    
    if (!headers_sent()) {
        header('Content-Type: text/html');
    }
    
    echo "<!DOCTYPE html><html><head><title>Export Error</title></head><body>";
    echo "<h2>Export Error</h2>";
    echo "<p>An error occurred while generating the export:</p>";
    echo "<p><strong>" . htmlspecialchars($e->getMessage()) . "</strong></p>";
    echo "<p>Please check your database connection and try again.</p>";
    echo "<p><a href='javascript:history.back()'>Go Back</a></p>";
    echo "</body></html>";
    
    
    error_log("Export error: " . $e->getMessage());
}
?>