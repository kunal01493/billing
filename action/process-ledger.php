<?php
include_once("../includes/dbconfig.php");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add' && isset($_POST['addledger'])) {
        
        $ledger_name = mysqli_real_escape_string($con, $_POST['ledger_name']);
        $ledger_alias = mysqli_real_escape_string($con, $_POST['ledger_alias'] ?? '');
        $group_id = (int)$_POST['group_id'];
        $opening_balance = (float)($_POST['opening_balance'] ?? 0.00);
        $balance_type = mysqli_real_escape_string($con, $_POST['balance_type'] ?? 'Dr');
        $opening_date = mysqli_real_escape_string($con, $_POST['opening_date'] ?? date('Y-m-d'));
        $mailing_name = mysqli_real_escape_string($con, $_POST['mailing_name'] ?? '');
        $address = mysqli_real_escape_string($con, $_POST['address'] ?? '');
        $city = mysqli_real_escape_string($con, $_POST['city'] ?? '');
        $state = mysqli_real_escape_string($con, $_POST['state'] ?? '');
        $country = mysqli_real_escape_string($con, $_POST['country'] ?? 'India');
        $pincode = mysqli_real_escape_string($con, $_POST['pincode'] ?? '');
        $phone = mysqli_real_escape_string($con, $_POST['phone'] ?? '');
        $mobile = mysqli_real_escape_string($con, $_POST['mobile'] ?? '');
        $email = mysqli_real_escape_string($con, $_POST['email'] ?? '');
        $website = mysqli_real_escape_string($con, $_POST['website'] ?? '');
        $pan_no = mysqli_real_escape_string($con, $_POST['pan_no'] ?? '');
        $gstin_uin = mysqli_real_escape_string($con, $_POST['gstin_uin'] ?? '');
        $registration_type = mysqli_real_escape_string($con, $_POST['registration_type'] ?? 'Regular');
        $tax_type = mysqli_real_escape_string($con, $_POST['tax_type'] ?? '');
        $tax_percentage = (float)($_POST['tax_percentage'] ?? 0.00);
        $set_alter_gst_details = mysqli_real_escape_string($con, $_POST['set_alter_gst_details'] ?? 'No');
        $bank_account_holder = mysqli_real_escape_string($con, $_POST['bank_account_holder'] ?? '');
        $bank_account_no = mysqli_real_escape_string($con, $_POST['bank_account_no'] ?? '');
        $bank_ifsc_code = mysqli_real_escape_string($con, $_POST['bank_ifsc_code'] ?? '');
        $bank_swift_code = mysqli_real_escape_string($con, $_POST['bank_swift_code'] ?? '');
        $bank_name = mysqli_real_escape_string($con, $_POST['bank_name'] ?? '');
        $bank_branch = mysqli_real_escape_string($con, $_POST['bank_branch'] ?? '');
        $enable_cheque_printing = mysqli_real_escape_string($con, $_POST['enable_cheque_printing'] ?? 'No');
        $auto_reconciliation = mysqli_real_escape_string($con, $_POST['auto_reconciliation'] ?? 'No');
        $enable_epayments = mysqli_real_escape_string($con, $_POST['enable_epayments'] ?? 'No');
        $notional_bank_postdated = mysqli_real_escape_string($con, $_POST['notional_bank_postdated'] ?? 'No');
        $credit_limit = !empty($_POST['credit_limit']) ? (float)$_POST['credit_limit'] : NULL;
        $credit_days = !empty($_POST['credit_days']) ? (int)$_POST['credit_days'] : NULL;
        $maintain_bill_wise = mysqli_real_escape_string($con, $_POST['maintain_bill_wise'] ?? 'No');
        $default_credit_period = !empty($_POST['default_credit_period']) ? (int)$_POST['default_credit_period'] : NULL;
        $check_credit_days_voucher = mysqli_real_escape_string($con, $_POST['check_credit_days_voucher'] ?? 'No');
        $cost_centres_applicable = mysqli_real_escape_string($con, $_POST['cost_centres_applicable'] ?? 'No');
        $provide_bank_details = mysqli_real_escape_string($con, $_POST['provide_bank_details'] ?? 'No');
        $status = mysqli_real_escape_string($con, $_POST['status'] ?? 'Active');

        $check_query = "SELECT id FROM ledgers WHERE ledger_name = '$ledger_name' AND group_id = $group_id";
        $check_result = mysqli_query($con, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            echo "<script>alert('Ledger with this name already exists in selected group'); window.location.href='../ledger_add.php';</script>";
            exit;
        }

        $insert_query = "INSERT INTO ledgers (
            ledger_name, ledger_alias, group_id, opening_balance, balance_type, opening_date,
            mailing_name, address, city, state, country, pincode, phone, mobile, email, website,
            pan_no, gstin_uin, registration_type, tax_type, tax_percentage, set_alter_gst_details,
            bank_account_holder, bank_account_no, bank_ifsc_code, bank_swift_code, bank_name, bank_branch,
            enable_cheque_printing, auto_reconciliation, enable_epayments, notional_bank_postdated,
            credit_limit, credit_days, maintain_bill_wise, default_credit_period, 
            check_credit_days_voucher, cost_centres_applicable, provide_bank_details, status
        ) VALUES (
            '$ledger_name', '$ledger_alias', $group_id, $opening_balance, '$balance_type', '$opening_date',
            '$mailing_name', '$address', '$city', '$state', '$country', '$pincode', '$phone', '$mobile', '$email', '$website',
            '$pan_no', '$gstin_uin', '$registration_type', '$tax_type', $tax_percentage, '$set_alter_gst_details',
            '$bank_account_holder', '$bank_account_no', '$bank_ifsc_code', '$bank_swift_code', '$bank_name', '$bank_branch',
            '$enable_cheque_printing', '$auto_reconciliation', '$enable_epayments', '$notional_bank_postdated',
            " . ($credit_limit !== NULL ? $credit_limit : 'NULL') . ", 
            " . ($credit_days !== NULL ? $credit_days : 'NULL') . ",
            '$maintain_bill_wise', " . ($default_credit_period !== NULL ? $default_credit_period : 'NULL') . ",
            '$check_credit_days_voucher', '$cost_centres_applicable', '$provide_bank_details', '$status'
        )";

        if (mysqli_query($con, $insert_query)) {
            echo "<script>alert('Ledger added successfully'); window.location.href='../ledger_add.php';</script>";
        } else {
            echo "<script>alert('Error adding ledger: " . mysqli_error($con) . "'); window.location.href='../ledger_add.php';</script>";
        }

    } elseif ($action == 'edit' && isset($_POST['updateledger'])) {
        
        $ledger_id = (int)$_POST['ledger_id'];
        $ledger_name = mysqli_real_escape_string($con, $_POST['ledger_name']);
        $ledger_alias = mysqli_real_escape_string($con, $_POST['ledger_alias']);
        $group_id = (int)$_POST['group_id'];
        $mailing_name = mysqli_real_escape_string($con, $_POST['mailing_name']);
        $opening_balance = (float)$_POST['opening_balance'];
        $balance_type = mysqli_real_escape_string($con, $_POST['balance_type']);
        $opening_date = mysqli_real_escape_string($con, $_POST['opening_date']);
        $status = mysqli_real_escape_string($con, $_POST['status']);
        
        // Contact Information
        $address = mysqli_real_escape_string($con, $_POST['address']);
        $city = mysqli_real_escape_string($con, $_POST['city']);
        $state = mysqli_real_escape_string($con, $_POST['state']);
        $country = mysqli_real_escape_string($con, $_POST['country']);
        $pincode = mysqli_real_escape_string($con, $_POST['pincode']);
        $phone = mysqli_real_escape_string($con, $_POST['phone']);
        $mobile = mysqli_real_escape_string($con, $_POST['mobile']);
        $email = mysqli_real_escape_string($con, $_POST['email']);
        $website = mysqli_real_escape_string($con, $_POST['website']);
        
        // Tax Information
        $pan_no = mysqli_real_escape_string($con, $_POST['pan_no']);
        $gstin_uin = mysqli_real_escape_string($con, $_POST['gstin_uin']);
        $registration_type = mysqli_real_escape_string($con, $_POST['registration_type']);
        $tax_type = mysqli_real_escape_string($con, $_POST['tax_type']);
        $tax_percentage = (float)$_POST['tax_percentage'];
        $set_alter_gst_details = mysqli_real_escape_string($con, $_POST['set_alter_gst_details']);
        
        // Bank Information
        $bank_account_holder = mysqli_real_escape_string($con, $_POST['bank_account_holder']);
        $bank_account_no = mysqli_real_escape_string($con, $_POST['bank_account_no']);
        $bank_ifsc_code = mysqli_real_escape_string($con, $_POST['bank_ifsc_code']);
        $bank_swift_code = mysqli_real_escape_string($con, $_POST['bank_swift_code']);
        $bank_name = mysqli_real_escape_string($con, $_POST['bank_name']);
        $bank_branch = mysqli_real_escape_string($con, $_POST['bank_branch']);
        $enable_cheque_printing = mysqli_real_escape_string($con, $_POST['enable_cheque_printing']);
        $auto_reconciliation = mysqli_real_escape_string($con, $_POST['auto_reconciliation']);
        $enable_epayments = mysqli_real_escape_string($con, $_POST['enable_epayments']);
        $notional_bank_postdated = mysqli_real_escape_string($con, $_POST['notional_bank_postdated']);
        
        // Credit Information
        $credit_limit = (float)$_POST['credit_limit'];
        $credit_days = (int)$_POST['credit_days'];
        $maintain_bill_wise = mysqli_real_escape_string($con, $_POST['maintain_bill_wise']);
        $default_credit_period = (int)$_POST['default_credit_period'];
        $check_credit_days_voucher = mysqli_real_escape_string($con, $_POST['check_credit_days_voucher']);
        $cost_centres_applicable = mysqli_real_escape_string($con, $_POST['cost_centres_applicable']);
        $provide_bank_details = mysqli_real_escape_string($con, $_POST['provide_bank_details']);
        
        // Check if ledger name already exists (excluding current ledger)
        $check_query = "SELECT id FROM ledgers WHERE ledger_name = '$ledger_name' AND id != $ledger_id";
        $check_result = mysqli_query($con, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            $_SESSION['error'] = "Ledger name already exists!";
            header("Location: ../ledger_edit.php?id=$ledger_id");
            exit();
        }
        
        // Update ledger
        $update_query = "UPDATE ledgers SET 
            ledger_name = '$ledger_name',
            ledger_alias = '$ledger_alias',
            group_id = $group_id,
            mailing_name = '$mailing_name',
            opening_balance = $opening_balance,
            balance_type = '$balance_type',
            opening_date = '$opening_date',
            status = '$status',
            address = '$address',
            city = '$city',
            state = '$state',
            country = '$country',
            pincode = '$pincode',
            phone = '$phone',
            mobile = '$mobile',
            email = '$email',
            website = '$website',
            pan_no = '$pan_no',
            gstin_uin = '$gstin_uin',
            registration_type = '$registration_type',
            tax_type = '$tax_type',
            tax_percentage = $tax_percentage,
            set_alter_gst_details = '$set_alter_gst_details',
            bank_account_holder = '$bank_account_holder',
            bank_account_no = '$bank_account_no',
            bank_ifsc_code = '$bank_ifsc_code',
            bank_swift_code = '$bank_swift_code',
            bank_name = '$bank_name',
            bank_branch = '$bank_branch',
            enable_cheque_printing = '$enable_cheque_printing',
            auto_reconciliation = '$auto_reconciliation',
            enable_epayments = '$enable_epayments',
            notional_bank_postdated = '$notional_bank_postdated',
            credit_limit = $credit_limit,
            credit_days = $credit_days,
            maintain_bill_wise = '$maintain_bill_wise',
            default_credit_period = $default_credit_period,
            check_credit_days_voucher = '$check_credit_days_voucher',
            cost_centres_applicable = '$cost_centres_applicable',
            provide_bank_details = '$provide_bank_details',
            updated_at = NOW()
        WHERE id = $ledger_id";
        
        if (mysqli_query($con, $update_query)) {
            $_SESSION['success'] = "Ledger updated successfully!";
            header("Location: ../view-ledgers.php");
            exit();
        } else {
            $_SESSION['error'] = "Error updating ledger: " . mysqli_error($con);
            header("Location: ../ledger_edit.php?id=$ledger_id");
            exit();
        }
    }
} else {
    header("Location: ../view-ledgers.php");
    exit();
}
?>
