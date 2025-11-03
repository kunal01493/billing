<?php
include_once("../includes/dbconfig.php");

if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo "<script>alert('No payment ID provided'); window.close();</script>";
    exit;
}

$payment_id = mysqli_real_escape_string($con, $_GET['id']);

$query = "SELECT pv.*, 
          l.ledger_name as payee_name,
          bl.ledger_name as bank_name
          FROM payment_vouchers pv
          LEFT JOIN ledgers l ON pv.ledger_id = l.id
          LEFT JOIN ledgers bl ON pv.bank_ledger_id = bl.id
          WHERE pv.id = '$payment_id'";

$result = mysqli_query($con, $query);

if (!$result || mysqli_num_rows($result) == 0) {
    echo "<script>alert('Payment not found'); window.close();</script>";
    exit;
}

$payment = mysqli_fetch_assoc($result);

$company_query = "SELECT * FROM company_settings LIMIT 1";
$company_result = mysqli_query($con, $company_query);
$company = mysqli_fetch_assoc($company_result);

function convertNumberToWords($number) {
    $number = number_format($number, 2, '.', '');
    list($integer, $fraction) = explode('.', $number);

    $output = "";
    
    if ($integer == 0) {
        $output = "Zero";
    } else {
        $output = convertIntegerToWords($integer);
    }
    
    if ($fraction > 0) {
        $output .= " and " . convertIntegerToWords($fraction) . " Paise";
    } else {
        $output .= " Rupees";
    }
    
    return $output;
}

function convertIntegerToWords($integer) {
    $dictionary = array(
        0 => 'Zero',
        1 => 'One',
        2 => 'Two',
        3 => 'Three',
        4 => 'Four',
        5 => 'Five',
        6 => 'Six',
        7 => 'Seven',
        8 => 'Eight',
        9 => 'Nine',
        10 => 'Ten',
        11 => 'Eleven',
        12 => 'Twelve',
        13 => 'Thirteen',
        14 => 'Fourteen',
        15 => 'Fifteen',
        16 => 'Sixteen',
        17 => 'Seventeen',
        18 => 'Eighteen',
        19 => 'Nineteen',
        20 => 'Twenty',
        30 => 'Thirty',
        40 => 'Forty',
        50 => 'Fifty',
        60 => 'Sixty',
        70 => 'Seventy',
        80 => 'Eighty',
        90 => 'Ninety',
        100 => 'Hundred',
        1000 => 'Thousand',
        100000 => 'Lakh',
        10000000 => 'Crore'
    );

    if (!is_numeric($integer)) {
        return false;
    }

    if (($integer >= 0) && ($integer <= 20)) {
        return $dictionary[$integer];
    }

    if ($integer < 100) {
        $tens = ((int) ($integer / 10)) * 10;
        $units = $integer % 10;
        return $dictionary[$tens] . ($units ? ' ' . $dictionary[$units] : '');
    }

    if ($integer < 1000) {
        $hundreds = (int) ($integer / 100);
        $remainder = $integer % 100;
        return $dictionary[$hundreds] . ' ' . $dictionary[100] . ($remainder ? ' ' . convertIntegerToWords($remainder) : '');
    }

    if ($integer < 100000) {
        $thousands = (int) ($integer / 1000);
        $remainder = $integer % 1000;
        return convertIntegerToWords($thousands) . ' ' . $dictionary[1000] . ($remainder ? ' ' . convertIntegerToWords($remainder) : '');
    }

    if ($integer < 10000000) {
        $lakhs = (int) ($integer / 100000);
        $remainder = $integer % 100000;
        return convertIntegerToWords($lakhs) . ' ' . $dictionary[100000] . ($remainder ? ' ' . convertIntegerToWords($remainder) : '');
    }

    if ($integer >= 10000000) {
        $crores = (int) ($integer / 10000000);
        $remainder = $integer % 10000000;
        return convertIntegerToWords($crores) . ' ' . $dictionary[10000000] . ($remainder ? ' ' . convertIntegerToWords($remainder) : '');
    }

    return false;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Voucher - <?php echo htmlspecialchars($payment['voucher_no']); ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background: white;
        }
        
        .payment-container {
            max-width: 800px;
            margin: 0 auto;
            border: 2px solid #000;
            padding: 20px;
        }
        
        .header {
            text-align: center;
            border-bottom: 2px solid #000;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        
        .company-name {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .company-address {
            font-size: 14px;
            margin-bottom: 10px;
        }
        
        .payment-title {
            font-size: 20px;
            font-weight: bold;
            text-decoration: underline;
        }
        
        .payment-details {
            margin-bottom: 20px;
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            padding: 5px 0;
        }
        
        .detail-row:nth-child(even) {
            background-color: #f9f9f9;
        }
        
        .label {
            font-weight: bold;
            min-width: 150px;
        }
        
        .value {
            flex: 1;
            text-align: right;
        }
        
        .amount-section {
            border: 2px solid #000;
            padding: 15px;
            margin: 20px 0;
            background-color: #f5f5f5;
        }
        
        .amount-row {
            display: flex;
            justify-content: space-between;
            font-size: 18px;
            font-weight: bold;
        }
        
        .amount-words {
            margin-top: 10px;
            font-style: italic;
        }
        
        .signature-section {
            display: flex;
            justify-content: space-between;
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #ccc;
        }
        
        .signature-box {
            width: 200px;
            text-align: center;
        }
        
        .signature-line {
            border-top: 1px solid #000;
            margin-top: 60px;
            padding-top: 5px;
        }
        
        .no-print {
            text-align: center;
            margin-bottom: 20px;
        }
        
        .print-btn {
            background-color: #007bff;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            margin-right: 10px;
        }
        
        .close-btn {
            background-color: #6c757d;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }
        
        @media print {
            .no-print {
                display: none;
            }
            body {
                margin: 0;
                padding: 0;
            }
            .payment-container {
                border: 2px solid #000;
                margin: 0;
                max-width: none;
            }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button class="print-btn" onclick="window.print()">Print Payment</button>
        <button class="close-btn" onclick="window.close()">Close</button>
    </div>

    <div class="payment-container">
        <div class="header">
            <div class="company-name">
                <?php echo $company ? htmlspecialchars($company['company_name']) : 'YOUR COMPANY NAME'; ?>
            </div>
            <div class="company-address">
                <?php echo $company ? htmlspecialchars($company['address']) : 'Company Address'; ?>
            </div>
            <div class="payment-title">PAYMENT VOUCHER</div>
        </div>

        <div class="payment-details">
            <div class="detail-row">
                <span class="label">Voucher No:</span>
                <span class="value"><?php echo htmlspecialchars($payment['voucher_no']); ?></span>
            </div>
            
            <div class="detail-row">
                <span class="label">Date:</span>
                <span class="value"><?php echo date('d-m-Y', strtotime($payment['voucher_date'])); ?></span>
            </div>
            
            <div class="detail-row">
                <span class="label">Paid To:</span>
                <span class="value"><?php echo htmlspecialchars($payment['payee_name']); ?></span>
            </div>
            
            <div class="detail-row">
                <span class="label">Payment Mode:</span>
                <span class="value"><?php echo ucfirst(htmlspecialchars($payment['payment_mode'])); ?></span>
            </div>
            
            <?php if ($payment['bank_name']): ?>
            <div class="detail-row">
                <span class="label">Bank:</span>
                <span class="value"><?php echo htmlspecialchars($payment['bank_name']); ?></span>
            </div>
            <?php endif; ?>
            
            <?php if ($payment['cheque_no']): ?>
            <div class="detail-row">
                <span class="label">Cheque No:</span>
                <span class="value"><?php echo htmlspecialchars($payment['cheque_no']); ?></span>
            </div>
            <?php endif; ?>
            
            <?php if ($payment['cheque_date']): ?>
            <div class="detail-row">
                <span class="label">Cheque Date:</span>
                <span class="value"><?php echo date('d-m-Y', strtotime($payment['cheque_date'])); ?></span>
            </div>
            <?php endif; ?>
            
            <?php if ($payment['reference_no']): ?>
            <div class="detail-row">
                <span class="label">Reference No:</span>
                <span class="value"><?php echo htmlspecialchars($payment['reference_no']); ?></span>
            </div>
            <?php endif; ?>
        </div>

        <div class="amount-section">
            <div class="amount-row">
                <span>Amount Paid:</span>
                <span>₹ <?php echo number_format($payment['amount'], 2); ?></span>
            </div>
            <div class="amount-words">
                <strong>In Words:</strong> <?php echo ucwords(convertNumberToWords($payment['amount'])) . ' Only'; ?>
            </div>
        </div>

        <?php if ($payment['narration']): ?>
        <div class="detail-row">
            <span class="label">Narration:</span>
            <span class="value"><?php echo htmlspecialchars($payment['narration']); ?></span>
        </div>
        <?php endif; ?>

        <div class="signature-section">
            <div class="signature-box">
                <div class="signature-line">Paid By</div>
            </div>
            <div class="signature-box">
                <div class="signature-line">Authorized Signature</div>
            </div>
        </div>
    </div>

    <script>
        // Auto print option - uncomment if needed
        // window.onload = function() {
        //     window.print();
        // }
    </script>
</body>
</html>