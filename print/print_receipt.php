<?php
include_once("../includes/dbconfig.php");


if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo "<script>alert('No receipt ID provided'); window.close();</script>";
    exit;
}

$receipt_id = mysqli_real_escape_string($con, $_GET['id']);


$query = "SELECT rv.*, 
          l.ledger_name as customer_name,
          bl.ledger_name as bank_name
          FROM receipt_vouchers rv
          LEFT JOIN ledgers l ON rv.ledger_id = l.id
          LEFT JOIN ledgers bl ON rv.bank_ledger_id = bl.id
          WHERE rv.id = '$receipt_id'";

$result = mysqli_query($con, $query);

if (!$result || mysqli_num_rows($result) == 0) {
    echo "<script>alert('Receipt not found'); window.close();</script>";
    exit;
}

$receipt = mysqli_fetch_assoc($result);


$company_query = "SELECT * FROM company_settings LIMIT 1";
$company_result = mysqli_query($con, $company_query);
$company = mysqli_fetch_assoc($company_result);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt Voucher - <?php echo htmlspecialchars($receipt['voucher_no']); ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background: white;
        }
        
        .receipt-container {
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
        
        .receipt-title {
            font-size: 20px;
            font-weight: bold;
            text-decoration: underline;
        }
        
        .receipt-details {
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
            .receipt-container {
                border: 2px solid #000;
                margin: 0;
                max-width: none;
            }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button class="print-btn" onclick="window.print()">Print Receipt</button>
        <button class="close-btn" onclick="window.close()">Close</button>
    </div>

    <div class="receipt-container">
        <div class="header">
            <div class="company-name">
                <?php echo $company ? htmlspecialchars($company['company_name']) : 'YOUR COMPANY NAME'; ?>
            </div>
            <div class="company-address">
                <?php echo $company ? htmlspecialchars($company['address']) : 'Company Address'; ?>
            </div>
            <div class="receipt-title">RECEIPT VOUCHER</div>
        </div>

        <div class="receipt-details">
            <div class="detail-row">
                <span class="label">Voucher No:</span>
                <span class="value"><?php echo htmlspecialchars($receipt['voucher_no']); ?></span>
            </div>
            
            <div class="detail-row">
                <span class="label">Date:</span>
                <span class="value"><?php echo date('d-m-Y', strtotime($receipt['voucher_date'])); ?></span>
            </div>
            
            <div class="detail-row">
                <span class="label">Received From:</span>
                <span class="value"><?php echo htmlspecialchars($receipt['customer_name']); ?></span>
            </div>
            
            <?php if ($receipt['bank_name']): ?>
            <div class="detail-row">
                <span class="label">Bank:</span>
                <span class="value"><?php echo htmlspecialchars($receipt['bank_name']); ?></span>
            </div>
            <?php endif; ?>
            
            <?php if ($receipt['cheque_no']): ?>
            <div class="detail-row">
                <span class="label">Cheque No:</span>
                <span class="value"><?php echo htmlspecialchars($receipt['cheque_no']); ?></span>
            </div>
            <?php endif; ?>
            
            <?php if ($receipt['instrument_date']): ?>
            <div class="detail-row">
                <span class="label">Cheque Date:</span>
                <span class="value"><?php echo date('d-m-Y', strtotime($receipt['instrument_date'])); ?></span>
            </div>
            <?php endif; ?>
            
            <?php if ($receipt['drawer_bank']): ?>
            <div class="detail-row">
                <span class="label">Drawn On:</span>
                <span class="value"><?php echo htmlspecialchars($receipt['drawer_bank']); ?></span>
            </div>
            <?php endif; ?>
            
            <?php if ($receipt['reference_no']): ?>
            <div class="detail-row">
                <span class="label">Reference No:</span>
                <span class="value"><?php echo htmlspecialchars($receipt['reference_no']); ?></span>
            </div>
            <?php endif; ?>
        </div>

        <div class="amount-section">
            <div class="amount-row">
                <span>Amount Received:</span>
                <span>₹ <?php echo number_format($receipt['amount'], 2); ?></span>
            </div>
            <div class="amount-words">
                <strong>In Words:</strong> <?php echo ucwords(convertNumberToWords($receipt['amount'])) . ' Only'; ?>
            </div>
        </div>

        <?php if ($receipt['narration']): ?>
        <div class="detail-row">
            <span class="label">Narration:</span>
            <span class="value"><?php echo htmlspecialchars($receipt['narration']); ?></span>
        </div>
        <?php endif; ?>

        <div class="signature-section">
            <div class="signature-box">
                <div class="signature-line">Received By</div>
            </div>
            <div class="signature-box">
                <div class="signature-line">Authorized Signature</div>
            </div>
        </div>
    </div>

    <script>
        
        
        
        
    </script>
</body>
</html>

<?php

function convertNumberToWords($number) {
    $number = number_format($number, 2, '.', '');
    list($integer, $fraction) = explode(".", $number);

    $output = "";

    if ($integer[0] == "-") {
        $output = "negative ";
        $integer = ltrim($integer, "-");
    } else if ($integer[0] == "+") {
        $output = "positive ";
        $integer = ltrim($integer, "+");
    }

    if ($integer < 0 || $integer > 999999999) {
        return false;
    }

    $integer = str_pad($integer, 9, "0", STR_PAD_LEFT);
    $words = array();
    
    $words[0] = '';
    $words[1] = 'one';
    $words[2] = 'two';
    $words[3] = 'three';
    $words[4] = 'four';
    $words[5] = 'five';
    $words[6] = 'six';
    $words[7] = 'seven';
    $words[8] = 'eight';
    $words[9] = 'nine';
    $words[10] = 'ten';
    $words[11] = 'eleven';
    $words[12] = 'twelve';
    $words[13] = 'thirteen';
    $words[14] = 'fourteen';
    $words[15] = 'fifteen';
    $words[16] = 'sixteen';
    $words[17] = 'seventeen';
    $words[18] = 'eighteen';
    $words[19] = 'nineteen';
    $words[20] = 'twenty';
    $words[30] = 'thirty';
    $words[40] = 'forty';
    $words[50] = 'fifty';
    $words[60] = 'sixty';
    $words[70] = 'seventy';
    $words[80] = 'eighty';
    $words[90] = 'ninety';

    $digits = array('', 'hundred', 'thousand', 'lakh', 'crore');

    $i = 0;
    $str = array();

    
    if (intval(substr($integer, $i, 2))) {
        $str[] = convertHundreds(substr($integer, $i, 2), $words) . " " . $digits[4];
    }
    $i += 2;

    
    if (intval(substr($integer, $i, 2))) {
        $str[] = convertHundreds(substr($integer, $i, 2), $words) . " " . $digits[3];
    }
    $i += 2;

    
    if (intval(substr($integer, $i, 2))) {
        $str[] = convertHundreds(substr($integer, $i, 2), $words) . " " . $digits[2];
    }
    $i += 2;

    
    if (intval(substr($integer, $i, 1))) {
        $str[] = $words[intval(substr($integer, $i, 1))] . " " . $digits[1];
    }
    $i++;

    
    if (intval(substr($integer, $i, 2))) {
        $str[] = convertHundreds(substr($integer, $i, 2), $words);
    }

    $rupees = implode(' ', $str);

    if ($fraction > 0) {
        $paise = convertHundreds($fraction, $words);
        return $output . $rupees . " rupees and " . $paise . " paise";
    } else {
        return $output . $rupees . " rupees";
    }
}

function convertHundreds($number, $words) {
    $output = "";
    if ($number > 19) {
        $output .= $words[intval($number / 10) * 10];
        if ($number % 10 != 0) {
            $output .= " " . $words[$number % 10];
        }
    } else {
        $output .= $words[intval($number)];
    }
    return $output;
}
?>
