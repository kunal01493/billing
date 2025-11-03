<?php
include_once("../includes/dbconfig.php");
$invoice_no = $_GET['invoice_no'] ?? '';
$invoice_date = $_GET['invoice_date'] ?? '';
$due_date = $_GET['due_date'] ?? '';
$customer_id = $_GET['customer_id'] ?? '';
$sales_account_id = $_GET['sales_account_id'] ?? '';
$reference = $_GET['reference'] ?? '';
$narration = $_GET['narration'] ?? '';
$discount_amount = $_GET['discount_amount'] ?? 0;
$freight_amount = $_GET['freight_amount'] ?? 0;
$subtotal = $_GET['subtotal'] ?? 0;
$sgst_amount = $_GET['sgst_amount'] ?? 0;
$cgst_amount = $_GET['cgst_amount'] ?? 0;
$igst_amount = $_GET['igst_amount'] ?? 0;
$total_amount = $_GET['total_amount'] ?? 0;
$products = $_GET['products'] ?? [];
$quantities = $_GET['quantities'] ?? [];
$rates = $_GET['rates'] ?? [];
$amounts = $_GET['amounts'] ?? [];
$gst_rates = $_GET['gst_rates'] ?? [];

$customer_query = "SELECT l.ledger_name, l.gstin_uin, l.address, l.city, l.state 
                   FROM ledgers l WHERE l.id = '$customer_id'";
$customer_result = mysqli_query($con, $customer_query);
$customer = mysqli_fetch_assoc($customer_result);

$sales_account_query = "SELECT ledger_name FROM ledgers WHERE id = '$sales_account_id'";
$sales_account_result = mysqli_query($con, $sales_account_query);
$sales_account = mysqli_fetch_assoc($sales_account_result);

$company_query = "SELECT * FROM company_settings LIMIT 1";
$company_result = mysqli_query($con, $company_query);
$company = mysqli_fetch_assoc($company_result);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Invoice - <?php echo $invoice_no; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
            color: #333;
        }
        
        .invoice-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            background: white;
        }
        
        .header {
            border-bottom: 2px solid #333;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        
        .company-info {
            text-align: center;
            margin-bottom: 10px;
        }
        
        .company-name {
            font-size: 24px;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        
        .company-details {
            font-size: 11px;
            color: #666;
        }
        
        .invoice-title {
            text-align: center;
            font-size: 18px;
            font-weight: bold;
            background: #f8f9fa;
            padding: 8px;
            border: 1px solid #ddd;
            margin: 15px 0;
        }
        
        .invoice-details {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
        }
        
        .invoice-info, .customer-info {
            width: 48%;
        }
        
        .section-title {
            font-weight: bold;
            background: #e9ecef;
            padding: 5px 10px;
            border: 1px solid #ddd;
            margin-bottom: 10px;
        }
        
        .info-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .info-table td {
            padding: 4px 8px;
            border: 1px solid #ddd;
            font-size: 11px;
        }
        
        .info-table td:first-child {
            background: #f8f9fa;
            font-weight: bold;
            width: 35%;
        }
        
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        
        .items-table th {
            background: #343a40;
            color: white;
            padding: 8px 5px;
            text-align: center;
            font-size: 11px;
            border: 1px solid #333;
        }
        
        .items-table td {
            padding: 6px 5px;
            border: 1px solid #ddd;
            text-align: center;
            font-size: 11px;
        }
        
        .items-table td:first-child {
            text-align: left;
        }
        
        .items-table td:last-child {
            text-align: right;
        }
        
        .totals-section {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 20px;
        }
        
        .totals-table {
            width: 300px;
            border-collapse: collapse;
        }
        
        .totals-table td {
            padding: 5px 10px;
            border: 1px solid #ddd;
            font-size: 11px;
        }
        
        .totals-table td:first-child {
            background: #f8f9fa;
            font-weight: bold;
            text-align: right;
        }
        
        .totals-table td:last-child {
            text-align: right;
        }
        
        .total-row {
            background: #e9ecef !important;
            font-weight: bold;
        }
        
        .footer-section {
            margin-top: 30px;
            border-top: 1px solid #ddd;
            padding-top: 15px;
        }
        
        .terms {
            font-size: 10px;
            margin-bottom: 15px;
        }
        
        .signature-section {
            display: flex;
            justify-content: space-between;
            margin-top: 40px;
        }
        
        .signature-box {
            width: 200px;
            text-align: center;
        }
        
        .signature-line {
            border-bottom: 1px solid #333;
            margin-bottom: 5px;
            height: 50px;
        }
        
        @media print {
            body {
                margin: 0;
                font-size: 11px;
            }
            
            .invoice-container {
                max-width: none;
                padding: 10px;
            }
            
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="invoice-container">
        <!-- Header Section -->
        <div class="header">
            <div class="company-info">
                <div class="company-name"><?php echo $company['company_name'] ?? 'Company Name'; ?></div>
                <div class="company-details">
                    <?php echo $company['address'] ?? 'Company Address'; ?><br>
                    <?php echo $company['city'] ?? 'City'; ?>, <?php echo $company['state'] ?? 'State'; ?> - <?php echo $company['pincode'] ?? 'Pincode'; ?><br>
                    Phone: <?php echo $company['phone'] ?? 'Phone Number'; ?> | Email: <?php echo $company['email'] ?? 'Email'; ?><br>
                    GSTIN: <?php echo $company['gstin'] ?? 'GSTIN Number'; ?>
                </div>
            </div>
        </div>
        
        <div class="invoice-title">SALES INVOICE</div>
        
        <!-- Invoice and Customer Details -->
        <div class="invoice-details">
            <div class="invoice-info">
                <div class="section-title">Invoice Details</div>
                <table class="info-table">
                    <tr>
                        <td>Invoice No:</td>
                        <td><?php echo $invoice_no; ?></td>
                    </tr>
                    <tr>
                        <td>Invoice Date:</td>
                        <td><?php echo date('d-m-Y', strtotime($invoice_date)); ?></td>
                    </tr>
                    <tr>
                        <td>Due Date:</td>
                        <td><?php echo date('d-m-Y', strtotime($due_date)); ?></td>
                    </tr>
                    <tr>
                        <td>Reference:</td>
                        <td><?php echo $reference; ?></td>
                    </tr>
                    <tr>
                        <td>Sales Account:</td>
                        <td><?php echo $sales_account['ledger_name'] ?? ''; ?></td>
                    </tr>
                </table>
            </div>
            
            <div class="customer-info">
                <div class="section-title">Bill To</div>
                <table class="info-table">
                    <tr>
                        <td>Customer:</td>
                        <td><?php echo $customer['ledger_name'] ?? ''; ?></td>
                    </tr>
                    <tr>
                        <td>Address:</td>
                        <td><?php echo $customer['address'] ?? ''; ?></td>
                    </tr>
                    <tr>
                        <td>City, State:</td>
                        <td><?php echo ($customer['city'] ?? '') . ', ' . ($customer['state'] ?? ''); ?></td>
                    </tr>
                    <tr>
                        <td>GSTIN:</td>
                        <td><?php echo $customer['gstin_uin'] ?? ''; ?></td>
                    </tr>
                </table>
            </div>
        </div>
        
        <!-- Items Table -->
        <table class="items-table">
            <thead>
                <tr>
                    <th>S.No</th>
                    <th>Product/Service</th>
                    <th>Quantity</th>
                    <th>Rate</th>
                    <th>GST Rate</th>
                    <th>Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                if(is_array($products) && count($products) > 0) {
                    for($i = 0; $i < count($products); $i++) {
                        echo "<tr>";
                        echo "<td>" . ($i + 1) . "</td>";
                        echo "<td>" . ($products[$i] ?? '') . "</td>";
                        echo "<td>" . ($quantities[$i] ?? '') . "</td>";
                        echo "<td>₹ " . number_format($rates[$i] ?? 0, 2) . "</td>";
                        echo "<td>" . ($gst_rates[$i] ?? 0) . "%</td>";
                        echo "<td>₹ " . number_format($amounts[$i] ?? 0, 2) . "</td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='6'>No items found</td></tr>";
                }
                ?>
            </tbody>
        </table>
        
        <!-- Totals Section -->
        <div class="totals-section">
            <table class="totals-table">
                <tr>
                    <td>Subtotal:</td>
                    <td>₹ <?php echo number_format($subtotal, 2); ?></td>
                </tr>
                <?php if($discount_amount > 0) { ?>
                <tr>
                    <td>Discount:</td>
                    <td>₹ <?php echo number_format($discount_amount, 2); ?></td>
                </tr>
                <?php } ?>
                <?php if($freight_amount > 0) { ?>
                <tr>
                    <td>Freight:</td>
                    <td>₹ <?php echo number_format($freight_amount, 2); ?></td>
                </tr>
                <?php } ?>
                <?php if($sgst_amount > 0) { ?>
                <tr>
                    <td>SGST:</td>
                    <td>₹ <?php echo number_format($sgst_amount, 2); ?></td>
                </tr>
                <?php } ?>
                <?php if($cgst_amount > 0) { ?>
                <tr>
                    <td>CGST:</td>
                    <td>₹ <?php echo number_format($cgst_amount, 2); ?></td>
                </tr>
                <?php } ?>
                <?php if($igst_amount > 0) { ?>
                <tr>
                    <td>IGST:</td>
                    <td>₹ <?php echo number_format($igst_amount, 2); ?></td>
                </tr>
                <?php } ?>
                <tr class="total-row">
                    <td>Total Amount:</td>
                    <td>₹ <?php echo number_format($total_amount, 2); ?></td>
                </tr>
            </table>
        </div>
        
        <!-- Narration -->
        <?php if(!empty($narration)) { ?>
        <div class="terms">
            <strong>Narration:</strong> <?php echo $narration; ?>
        </div>
        <?php } ?>
        
        <!-- Footer Section -->
        <div class="footer-section">
            <div class="terms">
                <strong>Terms & Conditions:</strong><br>
                1. Payment is due within 30 days of invoice date.<br>
                2. Interest @ 18% per annum will be charged on overdue amounts.<br>
                3. All disputes subject to local jurisdiction only.
            </div>
            
            <div class="signature-section">
                <div class="signature-box">
                    <div class="signature-line"></div>
                    <div>Customer Signature</div>
                </div>
                <div class="signature-box">
                    <div class="signature-line"></div>
                    <div>Authorized Signatory</div>
                </div>
            </div>
        </div>
        
        <!-- Print Button -->
        <div class="no-print" style="text-align: center; margin-top: 20px;">
            <button onclick="window.print()" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer;">Print Invoice</button>
        </div>
    </div>
</body>
</html>