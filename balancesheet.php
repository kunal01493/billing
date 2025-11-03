<?php
include_once("./includes/dbconfig.php");
include_once("./section/hading.php");


$financial_year_query = "SELECT financial_year_start, financial_year_end FROM company_settings WHERE id = 1";
$financial_year_result = mysqli_query($con, $financial_year_query);
$financial_year = mysqli_fetch_assoc($financial_year_result);

$current_year = date('Y');
$fy_start = $financial_year['financial_year_start'] ?? ($current_year . '-04-01');
$fy_end = $financial_year['financial_year_end'] ?? (($current_year + 1) . '-03-31');


$as_on_date = isset($_GET['as_on_date']) ? $_GET['as_on_date'] : date('Y-m-d');
$comparison_date = isset($_GET['comparison_date']) ? $_GET['comparison_date'] : date('Y-m-d', strtotime('-1 year'));


function getGroupBalance($con, $group_type, $as_on_date) {
    $balance = 0;
    
    
    $groups_query = "SELECT id FROM groups WHERE group_type = ? AND status = 'Enable'";
    $stmt = mysqli_prepare($con, $groups_query);
    mysqli_stmt_bind_param($stmt, "s", $group_type);
    mysqli_stmt_execute($stmt);
    $groups_result = mysqli_stmt_get_result($stmt);
    
    while ($group = mysqli_fetch_assoc($groups_result)) {
        
        $ledgers_query = "SELECT id, opening_balance, balance_type FROM ledgers WHERE group_id = ? AND status = 'Active'";
        $ledger_stmt = mysqli_prepare($con, $ledgers_query);
        mysqli_stmt_bind_param($ledger_stmt, "i", $group['id']);
        mysqli_stmt_execute($ledger_stmt);
        $ledgers_result = mysqli_stmt_get_result($ledger_stmt);
        
        while ($ledger = mysqli_fetch_assoc($ledgers_result)) {
            $ledger_balance = $ledger['opening_balance'];
            
            
            $transactions_balance = 0;
            
            
            if ($group_type == 'Income') {
                $sales_query = "SELECT SUM(total_amount) as total FROM sales_invoices WHERE sales_account_id = ? AND invoice_date <= ? AND status != 'CANCELLED'";
                $sales_stmt = mysqli_prepare($con, $sales_query);
                mysqli_stmt_bind_param($sales_stmt, "is", $ledger['id'], $as_on_date);
                mysqli_stmt_execute($sales_stmt);
                $sales_result = mysqli_stmt_get_result($sales_stmt);
                $sales_data = mysqli_fetch_assoc($sales_result);
                $transactions_balance += $sales_data['total'] ?? 0;
            }
            
            
            if ($group_type == 'Expense') {
                $purchase_query = "SELECT SUM(total_amount) as total FROM purchase_invoices WHERE purchase_account_id = ? AND bill_date <= ? AND status != 'Cancelled'";
                $purchase_stmt = mysqli_prepare($con, $purchase_query);
                mysqli_stmt_bind_param($purchase_stmt, "is", $ledger['id'], $as_on_date);
                mysqli_stmt_execute($purchase_stmt);
                $purchase_result = mysqli_stmt_get_result($purchase_stmt);
                $purchase_data = mysqli_fetch_assoc($purchase_result);
                $transactions_balance += $purchase_data['total'] ?? 0;
            }
            
            
            $payment_query = "SELECT SUM(amount) as total FROM payment_vouchers WHERE ledger_id = ? AND voucher_date <= ? AND status = 'Active'";
            $payment_stmt = mysqli_prepare($con, $payment_query);
            mysqli_stmt_bind_param($payment_stmt, "is", $ledger['id'], $as_on_date);
            mysqli_stmt_execute($payment_stmt);
            $payment_result = mysqli_stmt_get_result($payment_stmt);
            $payment_data = mysqli_fetch_assoc($payment_result);
            
            
            $receipt_query = "SELECT SUM(amount) as total FROM receipt_vouchers WHERE ledger_id = ? AND voucher_date <= ? AND status = 'Active'";
            $receipt_stmt = mysqli_prepare($con, $receipt_query);
            mysqli_stmt_bind_param($receipt_stmt, "is", $ledger['id'], $as_on_date);
            mysqli_stmt_execute($receipt_stmt);
            $receipt_result = mysqli_stmt_get_result($receipt_stmt);
            $receipt_data = mysqli_fetch_assoc($receipt_result);
            
            
            $final_balance = $ledger_balance + $transactions_balance;
            
            if ($group_type == 'Asset' || $group_type == 'Expense') {
                $balance += ($ledger['balance_type'] == 'Dr') ? $final_balance : -$final_balance;
                $balance += ($payment_data['total'] ?? 0) - ($receipt_data['total'] ?? 0);
            } else { 
                $balance += ($ledger['balance_type'] == 'Cr') ? $final_balance : -$final_balance;
                $balance += ($receipt_data['total'] ?? 0) - ($payment_data['total'] ?? 0);
            }
        }
    }
    
    return $balance;
}


$assets_current = getGroupBalance($con, 'Asset', $as_on_date);
$liabilities_current = getGroupBalance($con, 'Liability', $as_on_date);
$assets_comparison = getGroupBalance($con, 'Asset', $comparison_date);
$liabilities_comparison = getGroupBalance($con, 'Liability', $comparison_date);


function getDetailedGroupData($con, $group_type, $as_on_date) {
    $groups_data = [];
    
    $groups_query = "SELECT id, group_name FROM groups WHERE group_type = ? AND status = 'Enable' ORDER BY group_name";
    $stmt = mysqli_prepare($con, $groups_query);
    mysqli_stmt_bind_param($stmt, "s", $group_type);
    mysqli_stmt_execute($stmt);
    $groups_result = mysqli_stmt_get_result($stmt);
    
    while ($group = mysqli_fetch_assoc($groups_result)) {
        $group_balance = 0;
        $ledgers_data = [];
        
        
        $ledgers_query = "SELECT id, ledger_name, opening_balance, balance_type FROM ledgers WHERE group_id = ? AND status = 'Active' ORDER BY ledger_name";
        $ledger_stmt = mysqli_prepare($con, $ledgers_query);
        mysqli_stmt_bind_param($ledger_stmt, "i", $group['id']);
        mysqli_stmt_execute($ledger_stmt);
        $ledgers_result = mysqli_stmt_get_result($ledger_stmt);
        
        while ($ledger = mysqli_fetch_assoc($ledgers_result)) {
            $ledger_balance = $ledger['opening_balance'];
            $transactions_balance = 0;
            
            
            $payment_query = "SELECT SUM(amount) as total FROM payment_vouchers WHERE ledger_id = ? AND voucher_date <= ? AND status = 'Active'";
            $payment_stmt = mysqli_prepare($con, $payment_query);
            mysqli_stmt_bind_param($payment_stmt, "is", $ledger['id'], $as_on_date);
            mysqli_stmt_execute($payment_stmt);
            $payment_result = mysqli_stmt_get_result($payment_stmt);
            $payment_data = mysqli_fetch_assoc($payment_result);
            
            $receipt_query = "SELECT SUM(amount) as total FROM receipt_vouchers WHERE ledger_id = ? AND voucher_date <= ? AND status = 'Active'";
            $receipt_stmt = mysqli_prepare($con, $receipt_query);
            mysqli_stmt_bind_param($receipt_stmt, "is", $ledger['id'], $as_on_date);
            mysqli_stmt_execute($receipt_stmt);
            $receipt_result = mysqli_stmt_get_result($receipt_stmt);
            $receipt_data = mysqli_fetch_assoc($receipt_result);
            
            $final_balance = $ledger_balance;
            if ($group_type == 'Asset') {
                $final_balance += ($payment_data['total'] ?? 0) - ($receipt_data['total'] ?? 0);
            } else {
                $final_balance += ($receipt_data['total'] ?? 0) - ($payment_data['total'] ?? 0);
            }
            
            if (abs($final_balance) > 0.01) { 
                $ledgers_data[] = [
                    'name' => $ledger['ledger_name'],
                    'balance' => $final_balance
                ];
                $group_balance += $final_balance;
            }
        }
        
        if (!empty($ledgers_data) || abs($group_balance) > 0.01) {
            $groups_data[] = [
                'group_name' => $group['group_name'],
                'group_balance' => $group_balance,
                'ledgers' => $ledgers_data
            ];
        }
    }
    
    return $groups_data;
}

$assets_detailed = getDetailedGroupData($con, 'Asset', $as_on_date);
$liabilities_detailed = getDetailedGroupData($con, 'Liability', $as_on_date);


$company_query = "SELECT * FROM company_settings WHERE id = 1";
$company_result = mysqli_query($con, $company_query);
$company = mysqli_fetch_assoc($company_result);
?>

<div class="header-container">
    <div class="header">
        <div class="breadcrumb">Reports → Balance Sheet</div>
        <div class="title">Balance Sheet</div>
    </div>
    <button class="close-btn" onclick="window.location.href='index.php'" title="Close">×</button>
</div>

<div class="container">
    <div class="filter-section">
        <form method="GET" action="">
            <div class="filter-row">
                <div class="filter-group">
                    <label for="as_on_date">📅 As on Date:</label>
                    <input type="date" name="as_on_date" id="as_on_date" 
                           value="<?php echo $as_on_date; ?>" onchange="this.form.submit()">
                </div>
                
                <div class="filter-group">
                    <label for="comparison_date">📊 Comparison Date:</label>
                    <input type="date" name="comparison_date" id="comparison_date" 
                           value="<?php echo $comparison_date; ?>" onchange="this.form.submit()">
                </div>
                
                <div class="filter-group">
                    <button type="submit" class="btn btn-primary">🔍 Generate Report</button>
                    <button type="button" class="btn" onclick="printBalanceSheet()">🖨️ Print</button>
                    <button type="button" class="btn" onclick="exportToPDF()">📄 Export PDF</button>
                </div>
            </div>
        </form>
    </div>

    <div class="balance-sheet-container" id="balanceSheetContent">
        <div class="report-header">
            <h2><?php echo htmlspecialchars($company['company_name'] ?? 'Your Company Name'); ?></h2>
            <h3>Balance Sheet</h3>
            <p>As on <?php echo date('d F Y', strtotime($as_on_date)); ?></p>
        </div>

        <div class="balance-sheet-table">
            <table class="financial-statement">
                <thead>
                    <tr>
                        <th style="width: 50%;">LIABILITIES</th>
                        <th style="width: 15%;">Current Year<br>(<?php echo date('d/m/Y', strtotime($as_on_date)); ?>)</th>
                        <th style="width: 15%;">Previous Year<br>(<?php echo date('d/m/Y', strtotime($comparison_date)); ?>)</th>
                        <th style="width: 20%;">ASSETS</th>
                        <th style="width: 15%;">Current Year<br>(<?php echo date('d/m/Y', strtotime($as_on_date)); ?>)</th>
                        <th style="width: 15%;">Previous Year<br>(<?php echo date('d/m/Y', strtotime($comparison_date)); ?>)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $max_rows = max(count($liabilities_detailed), count($assets_detailed));
                    $liability_total = 0;
                    $asset_total = 0;
                    
                    for ($i = 0; $i < $max_rows; $i++):
                        $liability_group = $liabilities_detailed[$i] ?? null;
                        $asset_group = $assets_detailed[$i] ?? null;
                        
                        if ($liability_group) $liability_total += $liability_group['group_balance'];
                        if ($asset_group) $asset_total += $asset_group['group_balance'];
                    ?>
                    <tr>
                        <!-- Liabilities Side -->
                        <td class="group-header">
                            <?php if ($liability_group): ?>
                                <strong><?php echo htmlspecialchars($liability_group['group_name']); ?></strong>
                                <?php if (!empty($liability_group['ledgers'])): ?>
                                    <div class="ledger-details">
                                        <?php foreach ($liability_group['ledgers'] as $ledger): ?>
                                            <div class="ledger-item">
                                                <?php echo htmlspecialchars($ledger['name']); ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td class="amount">
                            <?php if ($liability_group): ?>
                                <?php echo number_format(abs($liability_group['group_balance']), 2); ?>
                            <?php endif; ?>
                        </td>
                        <td class="amount">
                            <?php if ($liability_group): ?>
                                <?php echo number_format(abs(getGroupBalance($con, 'Liability', $comparison_date) / max(count($liabilities_detailed), 1)), 2); ?>
                            <?php endif; ?>
                        </td>
                        
                        <!-- Assets Side -->
                        <td class="group-header">
                            <?php if ($asset_group): ?>
                                <strong><?php echo htmlspecialchars($asset_group['group_name']); ?></strong>
                                <?php if (!empty($asset_group['ledgers'])): ?>
                                    <div class="ledger-details">
                                        <?php foreach ($asset_group['ledgers'] as $ledger): ?>
                                            <div class="ledger-item">
                                                <?php echo htmlspecialchars($ledger['name']); ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td class="amount">
                            <?php if ($asset_group): ?>
                                <?php echo number_format(abs($asset_group['group_balance']), 2); ?>
                            <?php endif; ?>
                        </td>
                        <td class="amount">
                            <?php if ($asset_group): ?>
                                <?php echo number_format(abs(getGroupBalance($con, 'Asset', $comparison_date) / max(count($assets_detailed), 1)), 2); ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endfor; ?>
                    
                    <!-- Totals Row -->
                    <tr class="total-row">
                        <td><strong>TOTAL LIABILITIES</strong></td>
                        <td class="amount"><strong><?php echo number_format(abs($liabilities_current), 2); ?></strong></td>
                        <td class="amount"><strong><?php echo number_format(abs($liabilities_comparison), 2); ?></strong></td>
                        <td><strong>TOTAL ASSETS</strong></td>
                        <td class="amount"><strong><?php echo number_format(abs($assets_current), 2); ?></strong></td>
                        <td class="amount"><strong><?php echo number_format(abs($assets_comparison), 2); ?></strong></td>
                    </tr>
                    
                    <!-- Difference Row (if any) -->
                    <?php 
                    $current_diff = abs($assets_current) - abs($liabilities_current);
                    $previous_diff = abs($assets_comparison) - abs($liabilities_comparison);
                    if (abs($current_diff) > 0.01 || abs($previous_diff) > 0.01): 
                    ?>
                    <tr class="difference-row">
                        <td><strong>Difference</strong></td>
                        <td class="amount"><strong><?php echo number_format($current_diff, 2); ?></strong></td>
                        <td class="amount"><strong><?php echo number_format($previous_diff, 2); ?></strong></td>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- <div class="report-footer">
            <div class="signature-section">
                <div class="signature-box">
                    <p>_____________________</p>
                    <p>Accountant</p>
                </div>
                <div class="signature-box">
                    <p>_____________________</p>
                    <p>Authorized Signatory</p>
                </div>
            </div>
            <div class="print-info">
                <p>Generated on: <?php echo date('d/m/Y H:i:s'); ?></p>
            </div>
        </div> -->
    </div>
</div>

<style>
.balance-sheet-container {
    background: white;
    padding: 20px;
    margin: 20px 0;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.report-header {
    text-align: center;
    margin-bottom: 30px;
    border-bottom: 2px solid #333;
    padding-bottom: 15px;
}

.report-header h2 {
    margin: 0 0 10px 0;
    font-size: 24px;
    color: #333;
}

.report-header h3 {
    margin: 0 0 10px 0;
    font-size: 20px;
    color: #666;
}

.financial-statement {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 30px;
    font-size: 14px;
}

.financial-statement th {
    background: #f8f9fa;
    padding: 12px 8px;
    text-align: center;
    border: 1px solid #ddd;
    font-weight: bold;
    color: #333;
}

.financial-statement td {
    padding: 8px;
    border: 1px solid #ddd;
    vertical-align: top;
}

.group-header {
    font-weight: bold;
    background: #f9f9f9;
}

.ledger-details {
    margin-top: 5px;
    padding-left: 15px;
}

.ledger-item {
    font-size: 12px;
    color: #666;
    margin: 2px 0;
    font-weight: normal;
}

.amount {
    text-align: right;
    font-family: 'Courier New', monospace;
    white-space: nowrap;
}

.total-row {
    background: #e9ecef;
    font-weight: bold;
}

.total-row td {
    border-top: 2px solid #333;
    border-bottom: 2px solid #333;
}

.difference-row {
    background: #fff3cd;
    font-style: italic;
}

.signature-section {
    display: flex;
    justify-content: space-between;
    margin-top: 40px;
    padding: 20px 0;
}

.signature-box {
    text-align: center;
    width: 200px;
}

.signature-box p {
    margin: 5px 0;
}

.print-info {
    text-align: center;
    font-size: 12px;
    color: #666;
    margin-top: 20px;
}

@media print {
    .header-container, .filter-section, .container > :not(.balance-sheet-container) {
        display: none;
    }
    
    .balance-sheet-container {
        box-shadow: none;
        margin: 0;
        padding: 0;
    }
    
    .financial-statement {
        font-size: 12px;
    }
    
    .financial-statement th,
    .financial-statement td {
        padding: 6px 4px;
    }
}
</style>

<script>
function printBalanceSheet() {
    
    const params = new URLSearchParams(window.location.search);
    const printUrl = 'print/financial_balance_sheet.php?' + params.toString();
    window.open(printUrl, '_blank');
}

function exportToPDF() {
    alert('PDF export functionality will be implemented with a PDF library like TCPDF or DomPDF');
}


document.getElementById('as_on_date').addEventListener('change', function() {
    this.form.submit();
});

document.getElementById('comparison_date').addEventListener('change', function() {
    this.form.submit();
});
</script>

<?php include_once("./section/foot.php"); ?>