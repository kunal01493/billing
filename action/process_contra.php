<?php
include_once("../includes/dbconfig.php");


if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id = mysqli_real_escape_string($con, $_GET['id']);
    
    try {
        mysqli_autocommit($con, false);
        
        
        $contra_query = "SELECT * FROM contra_vouchers WHERE id = '$id'";
        $contra_result = mysqli_query($con, $contra_query);
        
        if (!$contra_result || mysqli_num_rows($contra_result) == 0) {
            throw new Exception('Contra voucher not found');
        }
        
        $contra_data = mysqli_fetch_assoc($contra_result);
        
        
        $from_ledger_query = "SELECT opening_balance, balance_type FROM ledgers WHERE id = '{$contra_data['from_ledger_id']}'";
        $from_ledger_result = mysqli_query($con, $from_ledger_query);
        
        if (!$from_ledger_result || mysqli_num_rows($from_ledger_result) == 0) {
            throw new Exception('From ledger not found');
        }
        
        $from_ledger_data = mysqli_fetch_assoc($from_ledger_result);
        
        $from_current_balance = floatval($from_ledger_data['opening_balance']);
        $from_balance_type = $from_ledger_data['balance_type'];
        $amount = floatval($contra_data['amount']);
        
        
        if ($from_balance_type == 'Dr') {
            $from_new_balance = $from_current_balance + $amount;
            $from_new_type = 'Dr';
        } else {
            $from_new_balance = $from_current_balance - $amount;
            $from_new_type = $from_new_balance >= 0 ? 'Cr' : 'Dr';
            $from_new_balance = abs($from_new_balance);
        }
        
        $update_from_ledger = "UPDATE ledgers SET opening_balance = '$from_new_balance', balance_type = '$from_new_type' WHERE id = '{$contra_data['from_ledger_id']}'";
        if (!mysqli_query($con, $update_from_ledger)) {
            throw new Exception('Failed to restore from ledger balance');
        }
        
        
        $to_ledger_query = "SELECT opening_balance, balance_type FROM ledgers WHERE id = '{$contra_data['to_ledger_id']}'";
        $to_ledger_result = mysqli_query($con, $to_ledger_query);
        
        if (!$to_ledger_result || mysqli_num_rows($to_ledger_result) == 0) {
            throw new Exception('To ledger not found');
        }
        
        $to_ledger_data = mysqli_fetch_assoc($to_ledger_result);
        
        $to_current_balance = floatval($to_ledger_data['opening_balance']);
        $to_balance_type = $to_ledger_data['balance_type'];
        
        
        if ($to_balance_type == 'Dr') {
            $to_new_balance = $to_current_balance - $amount;
            $to_new_type = $to_new_balance >= 0 ? 'Dr' : 'Cr';
            $to_new_balance = abs($to_new_balance);
        } else {
            $to_new_balance = $to_current_balance + $amount;
            $to_new_type = 'Cr';
        }
        
        $update_to_ledger = "UPDATE ledgers SET opening_balance = '$to_new_balance', balance_type = '$to_new_type' WHERE id = '{$contra_data['to_ledger_id']}'";
        if (!mysqli_query($con, $update_to_ledger)) {
            throw new Exception('Failed to restore to ledger balance');
        }
        
        
        $delete_query = "DELETE FROM contra_vouchers WHERE id = '$id'";
        $delete_result = mysqli_query($con, $delete_query);
        
        if (!$delete_result) {
            throw new Exception('Failed to delete contra voucher: ' . mysqli_error($con));
        }
        
        mysqli_commit($con);
        
        echo "<script>
            alert('Contra voucher deleted successfully!');
            window.location.href = '../view_contra.php';
        </script>";
        
    } catch (Exception $e) {
        mysqli_rollback($con);
        
        echo "<script>
            alert('Error: " . addslashes($e->getMessage()) . "');
            window.location.href = '../view_contra.php';
        </script>";
    }
    
    exit;
}


if ($_POST['action'] == 'add') {
    try {
        mysqli_autocommit($con, false);
        
        $voucher_no = mysqli_real_escape_string($con, $_POST['voucher_no']);
        $voucher_date = mysqli_real_escape_string($con, $_POST['voucher_date']);
        $from_ledger_id = mysqli_real_escape_string($con, $_POST['from_ledger_id']);
        $to_ledger_id = mysqli_real_escape_string($con, $_POST['to_ledger_id']);
        $amount = floatval($_POST['amount']);
        $narration = mysqli_real_escape_string($con, $_POST['narration']);
        
        if ($amount <= 0) {
            throw new Exception('Invalid amount');
        }
        
        if ($from_ledger_id == $to_ledger_id) {
            throw new Exception('From and To ledgers cannot be the same');
        }
        
        
        $check_voucher = "SELECT id FROM contra_vouchers WHERE voucher_no = '$voucher_no'";
        $check_result = mysqli_query($con, $check_voucher);
        if (mysqli_num_rows($check_result) > 0) {
            throw new Exception('Voucher number already exists');
        }
        
        
        $verify_ledgers = "SELECT l.id, l.ledger_name, g.group_name 
                          FROM ledgers l 
                          JOIN groups g ON l.group_id = g.id 
                          WHERE l.id IN ('$from_ledger_id', '$to_ledger_id') 
                          AND l.status = 'Active'";
        $verify_result = mysqli_query($con, $verify_ledgers);
        
        if (!$verify_result || mysqli_num_rows($verify_result) != 2) {
            throw new Exception('One or both ledgers not found or inactive');
        }
        
        
        $insert_query = "INSERT INTO contra_vouchers (voucher_no, voucher_date, from_ledger_id, to_ledger_id, amount, narration) 
                        VALUES ('$voucher_no', '$voucher_date', '$from_ledger_id', '$to_ledger_id', '$amount', '$narration')";
        
        $result = mysqli_query($con, $insert_query);
        
        if (!$result) {
            throw new Exception('Database error: ' . mysqli_error($con));
        }
        
        $contra_id = mysqli_insert_id($con);
        
        
        $from_ledger_query = "SELECT opening_balance, balance_type FROM ledgers WHERE id = '$from_ledger_id'";
        $from_ledger_result = mysqli_query($con, $from_ledger_query);
        
        if (!$from_ledger_result || mysqli_num_rows($from_ledger_result) == 0) {
            throw new Exception('From ledger not found');
        }
        
        $from_ledger_data = mysqli_fetch_assoc($from_ledger_result);
        
        $from_current_balance = floatval($from_ledger_data['opening_balance']);
        $from_balance_type = $from_ledger_data['balance_type'];
        
        
        if ($from_balance_type == 'Dr') {
            $from_new_balance = $from_current_balance - $amount;
            $from_new_type = $from_new_balance >= 0 ? 'Dr' : 'Cr';
            $from_new_balance = abs($from_new_balance);
        } else {
            $from_new_balance = $from_current_balance + $amount;
            $from_new_type = 'Cr';
        }
        
        $update_from_ledger = "UPDATE ledgers SET opening_balance = '$from_new_balance', balance_type = '$from_new_type' WHERE id = '$from_ledger_id'";
        if (!mysqli_query($con, $update_from_ledger)) {
            throw new Exception('Failed to update from ledger balance');
        }
        
        
        $to_ledger_query = "SELECT opening_balance, balance_type FROM ledgers WHERE id = '$to_ledger_id'";
        $to_ledger_result = mysqli_query($con, $to_ledger_query);
        
        if (!$to_ledger_result || mysqli_num_rows($to_ledger_result) == 0) {
            throw new Exception('To ledger not found');
        }
        
        $to_ledger_data = mysqli_fetch_assoc($to_ledger_result);
        
        $to_current_balance = floatval($to_ledger_data['opening_balance']);
        $to_balance_type = $to_ledger_data['balance_type'];
        
        
        if ($to_balance_type == 'Dr') {
            $to_new_balance = $to_current_balance + $amount;
            $to_new_type = 'Dr';
        } else {
            $to_new_balance = $to_current_balance - $amount;
            $to_new_type = $to_new_balance >= 0 ? 'Cr' : 'Dr';
            $to_new_balance = abs($to_new_balance);
        }
        
        $update_to_ledger = "UPDATE ledgers SET opening_balance = '$to_new_balance', balance_type = '$to_new_type' WHERE id = '$to_ledger_id'";
        if (!mysqli_query($con, $update_to_ledger)) {
            throw new Exception('Failed to update to ledger balance');
        }
        
        mysqli_commit($con);
        
        if (isset($_POST['save_and_print'])) {
            
            echo "<script>
                alert('Contra voucher saved successfully!');
                window.open('../print_contra.php?id=$contra_id', '_blank');
                window.location.href = '../view_contra.php';
            </script>";
            exit;
        } else {
            echo "<script>
                alert('Contra voucher saved successfully!');
                window.location.href = '../view_contra.php';
            </script>";
        }
        
    } catch (Exception $e) {
        mysqli_rollback($con);
        
        echo "<script>
            alert('Error: " . addslashes($e->getMessage()) . "');
            window.history.back();
        </script>";
    }
}

if ($_POST['action'] == 'edit') {
    try {
        mysqli_autocommit($con, false);
        
        $id = mysqli_real_escape_string($con, $_POST['id']);
        $voucher_no = mysqli_real_escape_string($con, $_POST['voucher_no']);
        $voucher_date = mysqli_real_escape_string($con, $_POST['voucher_date']);
        $from_ledger_id = mysqli_real_escape_string($con, $_POST['from_ledger_id']);
        $to_ledger_id = mysqli_real_escape_string($con, $_POST['to_ledger_id']);
        $amount = floatval($_POST['amount']);
        $narration = mysqli_real_escape_string($con, $_POST['narration']);
        
        if ($amount <= 0) {
            throw new Exception('Invalid amount');
        }
        
        if ($from_ledger_id == $to_ledger_id) {
            throw new Exception('From and To ledgers cannot be the same');
        }
        
        
        $check_voucher = "SELECT id FROM contra_vouchers WHERE voucher_no = '$voucher_no' AND id != '$id'";
        $check_result = mysqli_query($con, $check_voucher);
        if (mysqli_num_rows($check_result) > 0) {
            throw new Exception('Voucher number already exists');
        }
        
        
        $original_query = "SELECT * FROM contra_vouchers WHERE id = '$id'";
        $original_result = mysqli_query($con, $original_query);
        
        if (!$original_result || mysqli_num_rows($original_result) == 0) {
            throw new Exception('Contra voucher not found');
        }
        
        $original_data = mysqli_fetch_assoc($original_result);
        
        
        $original_from_ledger_query = "SELECT opening_balance, balance_type FROM ledgers WHERE id = '{$original_data['from_ledger_id']}'";
        $original_from_ledger_result = mysqli_query($con, $original_from_ledger_query);
        
        if (!$original_from_ledger_result || mysqli_num_rows($original_from_ledger_result) == 0) {
            throw new Exception('Original from ledger not found');
        }
        
        $original_from_ledger_data = mysqli_fetch_assoc($original_from_ledger_result);
        $original_from_current_balance = floatval($original_from_ledger_data['opening_balance']);
        $original_from_balance_type = $original_from_ledger_data['balance_type'];
        $original_amount = floatval($original_data['amount']);
        
        
        if ($original_from_balance_type == 'Dr') {
            $reversed_from_balance = $original_from_current_balance + $original_amount;
            $reversed_from_type = 'Dr';
        } else {
            $reversed_from_balance = $original_from_current_balance - $original_amount;
            $reversed_from_type = $reversed_from_balance >= 0 ? 'Cr' : 'Dr';
            $reversed_from_balance = abs($reversed_from_balance);
        }
        
        $update_original_from_ledger = "UPDATE ledgers SET opening_balance = '$reversed_from_balance', balance_type = '$reversed_from_type' WHERE id = '{$original_data['from_ledger_id']}'";
        if (!mysqli_query($con, $update_original_from_ledger)) {
            throw new Exception('Failed to reverse original from ledger balance');
        }
        
        
        $original_to_ledger_query = "SELECT opening_balance, balance_type FROM ledgers WHERE id = '{$original_data['to_ledger_id']}'";
        $original_to_ledger_result = mysqli_query($con, $original_to_ledger_query);
        
        if (!$original_to_ledger_result || mysqli_num_rows($original_to_ledger_result) == 0) {
            throw new Exception('Original to ledger not found');
        }
        
        $original_to_ledger_data = mysqli_fetch_assoc($original_to_ledger_result);
        $original_to_current_balance = floatval($original_to_ledger_data['opening_balance']);
        $original_to_balance_type = $original_to_ledger_data['balance_type'];
        
        
        if ($original_to_balance_type == 'Dr') {
            $reversed_to_balance = $original_to_current_balance - $original_amount;
            $reversed_to_type = $reversed_to_balance >= 0 ? 'Dr' : 'Cr';
            $reversed_to_balance = abs($reversed_to_balance);
        } else {
            $reversed_to_balance = $original_to_current_balance + $original_amount;
            $reversed_to_type = 'Cr';
        }
        
        $update_original_to_ledger = "UPDATE ledgers SET opening_balance = '$reversed_to_balance', balance_type = '$reversed_to_type' WHERE id = '{$original_data['to_ledger_id']}'";
        if (!mysqli_query($con, $update_original_to_ledger)) {
            throw new Exception('Failed to reverse original to ledger balance');
        }
        
        
        $update_query = "UPDATE contra_vouchers SET 
                        voucher_no = '$voucher_no', 
                        voucher_date = '$voucher_date', 
                        from_ledger_id = '$from_ledger_id', 
                        to_ledger_id = '$to_ledger_id', 
                        amount = '$amount', 
                        narration = '$narration' 
                        WHERE id = '$id'";
        
        if (!mysqli_query($con, $update_query)) {
            throw new Exception('Failed to update contra voucher: ' . mysqli_error($con));
        }
        
        
        $new_from_ledger_query = "SELECT opening_balance, balance_type FROM ledgers WHERE id = '$from_ledger_id'";
        $new_from_ledger_result = mysqli_query($con, $new_from_ledger_query);
        
        if (!$new_from_ledger_result || mysqli_num_rows($new_from_ledger_result) == 0) {
            throw new Exception('New from ledger not found');
        }
        
        $new_from_ledger_data = mysqli_fetch_assoc($new_from_ledger_result);
        $new_from_current_balance = floatval($new_from_ledger_data['opening_balance']);
        $new_from_balance_type = $new_from_ledger_data['balance_type'];
        
        
        if ($new_from_balance_type == 'Dr') {
            $new_from_balance = $new_from_current_balance - $amount;
            $new_from_type = $new_from_balance >= 0 ? 'Dr' : 'Cr';
            $new_from_balance = abs($new_from_balance);
        } else {
            $new_from_balance = $new_from_current_balance + $amount;
            $new_from_type = 'Cr';
        }
        
        $update_new_from_ledger = "UPDATE ledgers SET opening_balance = '$new_from_balance', balance_type = '$new_from_type' WHERE id = '$from_ledger_id'";
        if (!mysqli_query($con, $update_new_from_ledger)) {
            throw new Exception('Failed to update new from ledger balance');
        }
        
        
        $new_to_ledger_query = "SELECT opening_balance, balance_type FROM ledgers WHERE id = '$to_ledger_id'";
        $new_to_ledger_result = mysqli_query($con, $new_to_ledger_query);
        
        if (!$new_to_ledger_result || mysqli_num_rows($new_to_ledger_result) == 0) {
            throw new Exception('New to ledger not found');
        }
        
        $new_to_ledger_data = mysqli_fetch_assoc($new_to_ledger_result);
        $new_to_current_balance = floatval($new_to_ledger_data['opening_balance']);
        $new_to_balance_type = $new_to_ledger_data['balance_type'];
        
        
        if ($new_to_balance_type == 'Dr') {
            $new_to_balance = $new_to_current_balance + $amount;
            $new_to_type = 'Dr';
        } else {
            $new_to_balance = $new_to_current_balance - $amount;
            $new_to_type = $new_to_balance >= 0 ? 'Cr' : 'Dr';
            $new_to_balance = abs($new_to_balance);
        }
        
        $update_new_to_ledger = "UPDATE ledgers SET opening_balance = '$new_to_balance', balance_type = '$new_to_type' WHERE id = '$to_ledger_id'";
        if (!mysqli_query($con, $update_new_to_ledger)) {
            throw new Exception('Failed to update new to ledger balance');
        }
        
        mysqli_commit($con);
        
        
        if (isset($_POST['save_and_print'])) {
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => 'Contra voucher updated successfully!',
                'id' => $id
            ]);
            exit;
        } else {
            
            echo "<script>
                alert('Contra voucher updated successfully!');
                window.location.href = '../view_contra.php';
            </script>";
        }
        
    } catch (Exception $e) {
        mysqli_rollback($con);
        
        
        if (isset($_POST['save_and_print'])) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
            exit;
        } else {
            echo "<script>
                alert('Error: " . addslashes($e->getMessage()) . "');
                window.history.back();
            </script>";
        }
    }
}
?>