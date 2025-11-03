<?php

include_once("../includes/dbconfig.php");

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
            
            
            $final_balance = $ledger_balance + $transactions_balance;
            
            if ($group_type == 'Asset' || $group_type == 'Expense') {
                $calculated_balance = ($ledger['balance_type'] == 'Dr') ? $final_balance : -$final_balance;
                $calculated_balance += ($payment_data['total'] ?? 0) - ($receipt_data['total'] ?? 0);
            } else { 
                $calculated_balance = ($ledger['balance_type'] == 'Cr') ? $final_balance : -$final_balance;
                $calculated_balance += ($receipt_data['total'] ?? 0) - ($payment_data['total'] ?? 0);
            }
            
            
            if ($calculated_balance != 0) {
                $ledgers_data[] = [
                    'id' => $ledger['id'],
                    'name' => $ledger['ledger_name'],
                    'balance' => $calculated_balance,
                    'opening_balance' => $ledger['opening_balance'],
                    'balance_type' => $ledger['balance_type']
                ];
                
                $group_balance += $calculated_balance;
            }
        }
        
        
        if ($group_balance != 0 || !empty($ledgers_data)) {
            $groups_data[] = [
                'id' => $group['id'],
                'name' => $group['group_name'],
                'balance' => $group_balance,
                'ledgers' => $ledgers_data
            ];
        }
    }
    
    return $groups_data;
}


$assets_balance = getGroupBalance($con, 'Asset', $as_on_date);
$liabilities_balance = getGroupBalance($con, 'Liability', $as_on_date);
$income_balance = getGroupBalance($con, 'Income', $as_on_date);
$expense_balance = getGroupBalance($con, 'Expense', $as_on_date);


$net_profit_loss = $income_balance - $expense_balance;


$detailed_assets = getDetailedGroupData($con, 'Asset', $as_on_date);
$detailed_liabilities = getDetailedGroupData($con, 'Liability', $as_on_date);
$detailed_income = getDetailedGroupData($con, 'Income', $as_on_date);
$detailed_expenses = getDetailedGroupData($con, 'Expense', $as_on_date);


$comparison_assets = 0;
$comparison_liabilities = 0;
$comparison_income = 0;
$comparison_expenses = 0;
$comparison_net_profit_loss = 0;

if ($comparison_date && $comparison_date != $as_on_date) {
    $comparison_assets = getGroupBalance($con, 'Asset', $comparison_date);
    $comparison_liabilities = getGroupBalance($con, 'Liability', $comparison_date);
    $comparison_income = getGroupBalance($con, 'Income', $comparison_date);
    $comparison_expenses = getGroupBalance($con, 'Expense', $comparison_date);
    $comparison_net_profit_loss = $comparison_income - $comparison_expenses;
}


function formatCurrency($amount) {
    return '₹ ' . number_format(abs($amount), 2);
}


function getBalanceDisplay($amount) {
    return $amount >= 0 ? 'Dr' : 'Cr';
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Balance Sheet Report</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .header { text-align: center; margin-bottom: 30px; }
        .date-info { text-align: center; margin-bottom: 20px; color: #666; }
        .balance-sheet { width: 100%; border-collapse: collapse; }
        .balance-sheet th, .balance-sheet td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        .balance-sheet th { background-color: #f5f5f5; font-weight: bold; }
        .group-header { background-color: #e9ecef; font-weight: bold; }
        .ledger-row { padding-left: 20px; }
        .amount { text-align: right; }
        .total-row { background-color: #f8f9fa; font-weight: bold; }
        .net-profit { color: green; }
        .net-loss { color: red; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Balance Sheet</h1>
        <div class="date-info">
            As on: <?php echo date('d-m-Y', strtotime($as_on_date)); ?>
            <?php if ($comparison_date): ?>
                | Comparison Date: <?php echo date('d-m-Y', strtotime($comparison_date)); ?>
            <?php endif; ?>
        </div>
    </div>

    <table class="balance-sheet">
        <thead>
            <tr>
                <th>Particulars</th>
                <th>Amount (<?php echo date('d-m-Y', strtotime($as_on_date)); ?>)</th>
                <?php if ($comparison_date): ?>
                <th>Amount (<?php echo date('d-m-Y', strtotime($comparison_date)); ?>)</th>
                <th>Variance</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <!-- Assets Section -->
            <tr class="group-header">
                <td colspan="<?php echo $comparison_date ? 4 : 2; ?>"><strong>ASSETS</strong></td>
            </tr>
            <?php foreach ($detailed_assets as $asset_group): ?>
            <tr class="group-header">
                <td><?php echo htmlspecialchars($asset_group['name']); ?></td>
                <td class="amount"><?php echo formatCurrency($asset_group['balance']); ?></td>
                <?php if ($comparison_date): ?>
                <td class="amount">-</td>
                <td class="amount">-</td>
                <?php endif; ?>
            </tr>
            <?php foreach ($asset_group['ledgers'] as $ledger): ?>
            <tr class="ledger-row">
                <td style="padding-left: 30px;"><?php echo htmlspecialchars($ledger['name']); ?></td>
                <td class="amount"><?php echo formatCurrency($ledger['balance']); ?></td>
                <?php if ($comparison_date): ?>
                <td class="amount">-</td>
                <td class="amount">-</td>
                <?php endif; ?>
            </tr>
            <?php endforeach; ?>
            <?php endforeach; ?>
            
            <tr class="total-row">
                <td><strong>Total Assets</strong></td>
                <td class="amount"><strong><?php echo formatCurrency($assets_balance); ?></strong></td>
                <?php if ($comparison_date): ?>
                <td class="amount"><strong><?php echo formatCurrency($comparison_assets); ?></strong></td>
                <td class="amount"><strong><?php echo formatCurrency($assets_balance - $comparison_assets); ?></strong></td>
                <?php endif; ?>
            </tr>

            <!-- Liabilities Section -->
            <tr class="group-header">
                <td colspan="<?php echo $comparison_date ? 4 : 2; ?>"><strong>LIABILITIES</strong></td>
            </tr>
            <?php foreach ($detailed_liabilities as $liability_group): ?>
            <tr class="group-header">
                <td><?php echo htmlspecialchars($liability_group['name']); ?></td>
                <td class="amount"><?php echo formatCurrency($liability_group['balance']); ?></td>
                <?php if ($comparison_date): ?>
                <td class="amount">-</td>
                <td class="amount">-</td>
                <?php endif; ?>
            </tr>
            <?php foreach ($liability_group['ledgers'] as $ledger): ?>
            <tr class="ledger-row">
                <td style="padding-left: 30px;"><?php echo htmlspecialchars($ledger['name']); ?></td>
                <td class="amount"><?php echo formatCurrency($ledger['balance']); ?></td>
                <?php if ($comparison_date): ?>
                <td class="amount">-</td>
                <td class="amount">-</td>
                <?php endif; ?>
            </tr>
            <?php endforeach; ?>
            <?php endforeach; ?>

            <!-- Net Profit/Loss -->
            <tr class="<?php echo $net_profit_loss >= 0 ? 'net-profit' : 'net-loss'; ?>">
                <td><strong><?php echo $net_profit_loss >= 0 ? 'Net Profit' : 'Net Loss'; ?></strong></td>
                <td class="amount"><strong><?php echo formatCurrency($net_profit_loss); ?></strong></td>
                <?php if ($comparison_date): ?>
                <td class="amount"><strong><?php echo formatCurrency($comparison_net_profit_loss); ?></strong></td>
                <td class="amount"><strong><?php echo formatCurrency($net_profit_loss - $comparison_net_profit_loss); ?></strong></td>
                <?php endif; ?>
            </tr>
            
            <tr class="total-row">
                <td><strong>Total Liabilities & Capital</strong></td>
                <td class="amount"><strong><?php echo formatCurrency($liabilities_balance + $net_profit_loss); ?></strong></td>
                <?php if ($comparison_date): ?>
                <td class="amount"><strong><?php echo formatCurrency($comparison_liabilities + $comparison_net_profit_loss); ?></strong></td>
                <td class="amount"><strong><?php echo formatCurrency(($liabilities_balance + $net_profit_loss) - ($comparison_liabilities + $comparison_net_profit_loss)); ?></strong></td>
                <?php endif; ?>
            </tr>
        </tbody>
    </table>

    <div style="margin-top: 30px; font-size: 12px; color: #666;">
        <p><strong>Note:</strong> This balance sheet is generated based on the accounting data as of the specified date.</p>
        <p>Financial Year: <?php echo date('d-m-Y', strtotime($fy_start)) . ' to ' . date('d-m-Y', strtotime($fy_end)); ?></p>
    </div>
</body>
</html>