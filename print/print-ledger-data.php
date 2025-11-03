<?php
include_once("../includes/dbconfig.php");

$group_filter = isset($_GET['group_id']) ? $_GET['group_id'] : 'all';
$balance_type_filter = isset($_GET['balance_type']) ? $_GET['balance_type'] : 'all';
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';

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

if ($group_filter != 'all') {
    $ledgers_query .= " AND l.group_id = ?";
    $params[] = $group_filter;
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
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "ssssssss";
}

$ledgers_query .= " ORDER BY g.group_type, g.group_name, l.ledger_name";

$ledgers = [];
if (!empty($params)) {
    $stmt = mysqli_prepare($con, $ledgers_query);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $ledgers_result = mysqli_stmt_get_result($stmt);
        
        if ($ledgers_result) {
            while ($row = mysqli_fetch_assoc($ledgers_result)) {
                $ledgers[] = $row;
            }
        }
        mysqli_stmt_close($stmt);
    }
} else {
    $ledgers_result = mysqli_query($con, $ledgers_query);
    if ($ledgers_result) {
        while ($row = mysqli_fetch_assoc($ledgers_result)) {
            $ledgers[] = $row;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ledgers Report</title>
    <style>
        @media print {
            * {
                -webkit-print-color-adjust: exact !important;
                color-adjust: exact !important;
            }
            
            body {
                margin: 0;
                padding: 10px;
                font-family: Arial, sans-serif;
                font-size: 12px;
                line-height: 1.3;
            }
            
            .no-print {
                display: none !important;
            }
        }
        
        body {
            margin: 0;
            padding: 20px;
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
        }
        
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }
        
        .header h1 {
            margin: 0;
            font-size: 24px;
            color: #333;
        }
        
        .header p {
            margin: 5px 0;
            color: #666;
        }
        
        .filter-info {
            background: #f5f5f5;
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 4px;
        }
        
        .filter-info h3 {
            margin: 0 0 10px 0;
            font-size: 14px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        
        th, td {
            border: 1px solid #ddd;
            padding: 6px;
            text-align: left;
            vertical-align: top;
        }
        
        th {
            background-color: #f8f9fa;
            font-weight: bold;
            font-size: 11px;
        }
        
        td {
            font-size: 10px;
        }
        
        .text-center {
            text-align: center;
        }
        
        .text-right {
            text-align: right;
        }
        
        .balance-dr {
            color: #e74c3c;
        }
        
        .balance-cr {
            color: #27ae60;
        }
        
        .status-active {
            color: #27ae60;
            font-weight: bold;
        }
        
        .status-inactive {
            color: #e74c3c;
            font-weight: bold;
        }
        
        .footer {
            position: fixed;
            bottom: 0;
            width: 100%;
            text-align: center;
            font-size: 10px;
            color: #666;
            border-top: 1px solid #ddd;
            padding-top: 5px;
        }
        
        .print-btn {
            background: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            margin-bottom: 20px;
        }
        
        .print-btn:hover {
            background: #0056b3;
        }
    </style>
</head>
<body>
    <button class="print-btn no-print" onclick="window.print()">🖨️ Print Report</button>
    
    <div class="header">
        <h1>Ledgers Report</h1>
        <p>Generated on: <?php echo date('d/m/Y H:i:s'); ?></p>
    </div>
    
    <?php if ($group_filter != 'all' || $balance_type_filter != 'all' || $status_filter != 'all' || !empty($search)): ?>
    <div class="filter-info">
        <h3>Applied Filters:</h3>
        <?php if ($group_filter != 'all'): ?>
            <p><strong>Group:</strong> <?php echo htmlspecialchars($group_filter); ?></p>
        <?php endif; ?>
        <?php if ($balance_type_filter != 'all'): ?>
            <p><strong>Balance Type:</strong> <?php echo htmlspecialchars($balance_type_filter); ?></p>
        <?php endif; ?>
        <?php if ($status_filter != 'all'): ?>
            <p><strong>Status:</strong> <?php echo htmlspecialchars($status_filter); ?></p>
        <?php endif; ?>
        <?php if (!empty($search)): ?>
            <p><strong>Search:</strong> <?php echo htmlspecialchars($search); ?></p>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    
    <?php if (empty($ledgers)): ?>
        <p>No ledgers found matching the criteria.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>S.No</th>
                    <th>Ledger Name</th>
                    <th>Alias</th>
                    <th>Group</th>
                    <th>Type</th>
                    <th>Opening Balance</th>
                    <th>Balance Type</th>
                    <th>Contact</th>
                    <th>Bank Details</th>
                    <th>Tax Details</th>
                    <th>Status</th>
                    <th>Created</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $sr_no = 1;
                foreach ($ledgers as $ledger):
                ?>
                <tr>
                    <td class="text-center"><?php echo $sr_no++; ?></td>
                    <td>
                        <strong><?php echo htmlspecialchars($ledger['ledger_name']); ?></strong>
                        <?php if ($ledger['mailing_name'] && $ledger['mailing_name'] != $ledger['ledger_name']): ?>
                        <br><small><?php echo htmlspecialchars($ledger['mailing_name']); ?></small>
                        <?php endif; ?>
                        <?php if ($ledger['city'] || $ledger['state']): ?>
                        <br><small>
                            <?php echo implode(', ', array_filter([htmlspecialchars($ledger['city']), htmlspecialchars($ledger['state'])])); ?>
                        </small>
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($ledger['ledger_alias'] ?: 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($ledger['group_name']); ?></td>
                    <td class="text-center"><?php echo htmlspecialchars($ledger['group_type']); ?></td>
                    <td class="text-right">₹<?php echo number_format($ledger['opening_balance'], 2); ?></td>
                    <td class="text-center">
                        <span class="balance-<?php echo strtolower($ledger['balance_type']); ?>">
                            <?php echo $ledger['balance_type']; ?>
                        </span>
                    </td>
                    <td>
                        <?php 
                        $contact_info = [];
                        if ($ledger['email']) $contact_info[] = htmlspecialchars($ledger['email']);
                        if ($ledger['phone']) $contact_info[] = htmlspecialchars($ledger['phone']);
                        if ($ledger['mobile']) $contact_info[] = htmlspecialchars($ledger['mobile']);
                        echo !empty($contact_info) ? implode('<br>', $contact_info) : 'N/A';
                        ?>
                    </td>
                    <td>
                        <?php 
                        $bank_info = [];
                        if ($ledger['bank_account_no']) $bank_info[] = htmlspecialchars($ledger['bank_account_no']);
                        if ($ledger['bank_name']) $bank_info[] = htmlspecialchars($ledger['bank_name']);
                        if ($ledger['bank_ifsc_code']) $bank_info[] = htmlspecialchars($ledger['bank_ifsc_code']);
                        echo !empty($bank_info) ? implode('<br>', $bank_info) : 'N/A';
                        ?>
                    </td>
                    <td>
                        <?php 
                        $tax_info = [];
                        if ($ledger['pan_no']) $tax_info[] = htmlspecialchars($ledger['pan_no']);
                        if ($ledger['gstin_uin']) $tax_info[] = htmlspecialchars($ledger['gstin_uin']);
                        echo !empty($tax_info) ? implode('<br>', $tax_info) : 'N/A';
                        ?>
                    </td>
                    <td class="text-center">
                        <span class="status-<?php echo strtolower($ledger['status']); ?>">
                            <?php echo htmlspecialchars($ledger['status']); ?>
                        </span>
                    </td>
                    <td class="text-center"><?php echo date('d/m/Y', strtotime($ledger['created_at'])); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div class="footer">
            <p>Total Records: <?php echo count($ledgers); ?> | Page 1 of 1</p>
        </div>
    <?php endif; ?>
</body>
</html>