<?php
include_once("../includes/dbconfig.php");

// Check if ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo "<script>alert('No contra voucher ID provided'); window.close();</script>";
    exit;
}

$contra_id = mysqli_real_escape_string($con, $_GET['id']);

// Get contra voucher details with ledger information
$query = "SELECT cv.*, 
          fl.ledger_name as from_ledger_name,
          tl.ledger_name as to_ledger_name,
          fg.group_type as from_group_type,
          tg.group_type as to_group_type
          FROM contra_vouchers cv
          LEFT JOIN ledgers fl ON cv.from_ledger_id = fl.id
          LEFT JOIN ledgers tl ON cv.to_ledger_id = tl.id
          LEFT JOIN groups fg ON fl.group_id = fg.id
          LEFT JOIN groups tg ON tl.group_id = tg.id
          WHERE cv.id = '$contra_id'";

$result = mysqli_query($con, $query);

if (!$result || mysqli_num_rows($result) == 0) {
    echo "<script>alert('Contra voucher not found'); window.close();</script>";
    exit;
}

$contra = mysqli_fetch_assoc($result);

// Get company details
$company_query = "SELECT * FROM company_settings LIMIT 1";
$company_result = mysqli_query($con, $company_query);
$company = mysqli_fetch_assoc($company_result);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contra Voucher - <?php echo htmlspecialchars($contra['voucher_no']); ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background: white;
        }
        
        .contra-container {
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
        
        .contra-title {
            font-size: 20px;
            font-weight: bold;
            text-decoration: underline;
            color: #d9534f;
        }
        
        .contra-details {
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
        
        .transfer-section {
            border: 2px solid #000;
            padding: 15px;
            margin: 20px 0;
            background-color: #f8f9fa;
        }
        
        .transfer-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding: 8px;
            border-bottom: 1px solid #ddd;
        }
        
        .transfer-row:last-child {
            border-bottom: none;
        }
        
        .transfer-label {
            font-weight: bold;
            color: #495057;
        }
        
        .transfer-value {
            color: #212529;
        }
        
        .amount-section {
            border: 2px solid #000;
            padding: 15px;
            margin: 20px 0;
            background-color: #e8f4f8;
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
        
        .transfer-direction {
            text-align: center;
            margin: 15px 0;
            font-size: 16px;
            font-weight: bold;
            color: #28a745;
        }
        
        .arrow {
            font-size: 24px;
            color: #28a745;
        }
        
        @media print {
            .no-print {
                display: none;
            }
            body {
                margin: 0;
                padding: 0;
            }
            .contra-container {
                border: 2px solid #000;
                margin: 0;
                max-width: none;
            }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button class="print-btn" onclick="window.print()">Print Contra Voucher</button>
        <button class="close-btn" onclick="window.close()">Close</button>
    </div>

    <div class="contra-container">
        <div class="header">
            <div class="company-name">
                <?php echo $company ? htmlspecialchars($company['company_name']) : 'YOUR COMPANY NAME'; ?>
            </div>
            <div class="company-address">
                <?php echo $company ? htmlspecialchars($company['address']) : 'Company Address'; ?>
            </div>
            <div class="contra-title">CONTRA VOUCHER</div>
        </div>

        <div class="contra-details">
            <div class="detail-row">
                <span class="label">Voucher No:</span>
                <span class="value"><?php echo htmlspecialchars($contra['voucher_no']); ?></span>
            </div>
            
            <div class="detail-row">
                <span class="label">Date:</span>
                <span class="value"><?php echo date('d-m-Y', strtotime($contra['voucher_date'])); ?></span>
            </div>
            
            <div class="detail-row">
                <span class="label">Status:</span>
                <span class="value"><?php echo htmlspecialchars($contra['status']); ?></span>
            </div>
        </div>

        <div class="transfer-section">
            <div class="transfer-row">
                <span class="transfer-label">From Account:</span>
                <span class="transfer-value"><?php echo htmlspecialchars($contra['from_ledger_name']); ?></span>
            </div>
            
            <div class="transfer-direction">
                <span class="arrow">↓</span> TRANSFER <span class="arrow">↓</span>
            </div>
            
            <div class="transfer-row">
                <span class="transfer-label">To Account:</span>
                <span class="transfer-value"><?php echo htmlspecialchars($contra['to_ledger_name']); ?></span>
            </div>
        </div>

        <div class="amount-section">
            <div class="amount-row">
                <span>Transfer Amount:</span>
                <span>₹ <?php echo number_format($contra['amount'], 2); ?></span>
            </div>
            <div class="amount-words">
                <strong>In Words:</strong> <?php echo ucwords(convertNumberToWords($contra['amount'])) . ' Only'; ?>
            </div>
        </div>

        <?php if ($contra['narration']): ?>
        <div class="detail-row">
            <span class="label">Narration:</span>
            <span class="value"><?php echo htmlspecialchars($contra['narration']); ?></span>
        </div>
        <?php endif; ?>

        <div class="signature-section">
            <div class="signature-box">
                <div class="signature-line">Prepared By</div>
            </div>
            <div class="signature-box">
                <div class="signature-line">Checked By</div>
            </div>
            <div class="signature-box">
                <div class="signature-line">Authorized Signature</div>
            </div>
        </div>
    </div>

    <script>
        // Auto print when page loads (optional)
        // window.onload = function() {
        //     window.print();
        // }
    </script>
</body>
</html>

<?php
// Function to convert number to words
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

    // Crores
    if (intval(substr($integer, $i, 2))) {
        $str[] = convertHundreds(substr($integer, $i, 2), $words) . " " . $digits[4];
    }
    $i += 2;

    // Lakhs
    if (intval(substr($integer, $i, 2))) {
        $str[] = convertHundreds(substr($integer, $i, 2), $words) . " " . $digits[3];
    }
    $i += 2;

    // Thousands
    if (intval(substr($integer, $i, 2))) {
        $str[] = convertHundreds(substr($integer, $i, 2), $words) . " " . $digits[2];
    }
    $i += 2;

    // Hundreds
    if (intval(substr($integer, $i, 1))) {
        $str[] = $words[intval(substr($integer, $i, 1))] . " " . $digits[1];
    }
    $i++;

    // Tens and units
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
