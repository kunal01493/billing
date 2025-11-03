<?php
include_once("../includes/dbconfig.php");


if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id = mysqli_real_escape_string($con, $_GET['id']);
    
    try {
        mysqli_autocommit($con, false);
        
        
        $receipt_query = "SELECT * FROM receipt_vouchers WHERE id = '$id'";
        $receipt_result = mysqli_query($con, $receipt_query);
        
        if (!$receipt_result || mysqli_num_rows($receipt_result) == 0) {
            throw new Exception('Receipt voucher not found');
        }
        
        $receipt_data = mysqli_fetch_assoc($receipt_result);
        
        
        $ledger_query = "SELECT opening_balance, balance_type FROM ledgers WHERE id = '{$receipt_data['ledger_id']}'";
        $ledger_result = mysqli_query($con, $ledger_query);
        
        if (!$ledger_result || mysqli_num_rows($ledger_result) == 0) {
            throw new Exception('Ledger not found');
        }
        
        $ledger_data = mysqli_fetch_assoc($ledger_result);
        
        $current_balance = floatval($ledger_data['opening_balance']);
        $balance_type = $ledger_data['balance_type'];
        $amount = floatval($receipt_data['amount']);
        
        
        if ($balance_type == 'Dr') {
            $new_balance = $current_balance + $amount;
            $new_type = 'Dr';
        } else {
            $new_balance = $current_balance - $amount;
            $new_type = $new_balance >= 0 ? 'Cr' : 'Dr';
            $new_balance = abs($new_balance);
        }
        
        $update_ledger = "UPDATE ledgers SET opening_balance = '$new_balance', balance_type = '$new_type' WHERE id = '{$receipt_data['ledger_id']}'";
        if (!mysqli_query($con, $update_ledger)) {
            throw new Exception('Failed to restore ledger balance');
        }
        
        
        if ($receipt_data['bank_ledger_id']) {
            $bank_ledger_query = "SELECT opening_balance, balance_type FROM ledgers WHERE id = '{$receipt_data['bank_ledger_id']}'";
            $bank_ledger_result = mysqli_query($con, $bank_ledger_query);
            
            if ($bank_ledger_result && mysqli_num_rows($bank_ledger_result) > 0) {
                $bank_ledger_data = mysqli_fetch_assoc($bank_ledger_result);
                
                $bank_current_balance = floatval($bank_ledger_data['opening_balance']);
                $bank_balance_type = $bank_ledger_data['balance_type'];
                
                
                if ($bank_balance_type == 'Dr') {
                    $bank_new_balance = $bank_current_balance - $amount;
                    $bank_new_type = $bank_new_balance >= 0 ? 'Dr' : 'Cr';
                    $bank_new_balance = abs($bank_new_balance);
                } else {
                    $bank_new_balance = $bank_current_balance + $amount;
                    $bank_new_type = 'Cr';
                }
                
                $update_bank_ledger = "UPDATE ledgers SET opening_balance = '$bank_new_balance', balance_type = '$bank_new_type' WHERE id = '{$receipt_data['bank_ledger_id']}'";
                if (!mysqli_query($con, $update_bank_ledger)) {
                    throw new Exception('Failed to restore bank ledger balance');
                }
            }
        }
        
        
        $delete_query = "DELETE FROM receipt_vouchers WHERE id = '$id'";
        $delete_result = mysqli_query($con, $delete_query);
        
        if (!$delete_result) {
            throw new Exception('Failed to delete receipt voucher: ' . mysqli_error($con));
        }
        
        mysqli_commit($con);
        
        echo "<script>
            alert('Receipt voucher deleted successfully!');
            window.location.href = '../view_received.php';
        </script>";
        
    } catch (Exception $e) {
        mysqli_rollback($con);
        
        echo "<script>
            alert('Error: " . addslashes($e->getMessage()) . "');
            window.location.href = '../view_received.php';
        </script>";
    }
    
    exit;
}


if ($_POST['action'] == 'add') {
    try {
        mysqli_autocommit($con, false);
        
        $voucher_no = mysqli_real_escape_string($con, $_POST['voucher_no']);
        $voucher_date = mysqli_real_escape_string($con, $_POST['voucher_date']);
        $ledger_id = mysqli_real_escape_string($con, $_POST['ledger_id']);
        $amount = floatval($_POST['amount']);
        $bank_ledger_id = !empty($_POST['bank_ledger_id']) ? mysqli_real_escape_string($con, $_POST['bank_ledger_id']) : NULL;
        $cheque_no = mysqli_real_escape_string($con, $_POST['cheque_no']);
        $instrument_date = !empty($_POST['instrument_date']) ? mysqli_real_escape_string($con, $_POST['instrument_date']) : NULL;
        $drawer_bank = mysqli_real_escape_string($con, $_POST['drawer_bank']);
        $is_post_dated = isset($_POST['is_post_dated']) ? 'Yes' : 'No';
        $post_date = !empty($_POST['post_date']) ? mysqli_real_escape_string($con, $_POST['post_date']) : NULL;
        $narration = mysqli_real_escape_string($con, $_POST['narration']);
        $reference_no = isset($_POST['reference_no']) ? mysqli_real_escape_string($con, $_POST['reference_no']) : '';
        
        if ($amount <= 0) {
            throw new Exception('Invalid amount');
        }
        
        $check_voucher = "SELECT id FROM receipt_vouchers WHERE voucher_no = '$voucher_no'";
        $check_result = mysqli_query($con, $check_voucher);
        if (mysqli_num_rows($check_result) > 0) {
            throw new Exception('Voucher number already exists');
        }
        
        $insert_query = "INSERT INTO receipt_vouchers (voucher_no, voucher_date, ledger_id, amount, bank_ledger_id, cheque_no, instrument_date, drawer_bank, is_post_dated, post_date, narration, reference_no) VALUES ('$voucher_no', '$voucher_date', '$ledger_id', '$amount', " . ($bank_ledger_id ? "'$bank_ledger_id'" : "NULL") . ", '$cheque_no', " . ($instrument_date ? "'$instrument_date'" : "NULL") . ", '$drawer_bank', '$is_post_dated', " . ($post_date ? "'$post_date'" : "NULL") . ", '$narration', '$reference_no')";
        
        $result = mysqli_query($con, $insert_query);
        
        if (!$result) {
            throw new Exception('Database error: ' . mysqli_error($con));
        }
        
        $receipt_id = mysqli_insert_id($con);
        
        $ledger_query = "SELECT opening_balance, balance_type FROM ledgers WHERE id = '$ledger_id'";
        $ledger_result = mysqli_query($con, $ledger_query);
        
        if (!$ledger_result || mysqli_num_rows($ledger_result) == 0) {
            throw new Exception('Ledger not found');
        }
        
        $ledger_data = mysqli_fetch_assoc($ledger_result);
        
        $current_balance = floatval($ledger_data['opening_balance']);
        $balance_type = $ledger_data['balance_type'];
        
        if ($balance_type == 'Dr') {
            $new_balance = $current_balance - $amount;
            $new_type = $new_balance >= 0 ? 'Dr' : 'Cr';
            $new_balance = abs($new_balance);
        } else {
            $new_balance = $current_balance + $amount;
            $new_type = 'Cr';
        }
        
        $update_ledger = "UPDATE ledgers SET opening_balance = '$new_balance', balance_type = '$new_type' WHERE id = '$ledger_id'";
        if (!mysqli_query($con, $update_ledger)) {
            throw new Exception('Failed to update ledger balance');
        }
        
        if ($bank_ledger_id) {
            $bank_ledger_query = "SELECT opening_balance, balance_type FROM ledgers WHERE id = '$bank_ledger_id'";
            $bank_ledger_result = mysqli_query($con, $bank_ledger_query);
            
            if (!$bank_ledger_result || mysqli_num_rows($bank_ledger_result) == 0) {
                throw new Exception('Bank ledger not found');
            }
            
            $bank_ledger_data = mysqli_fetch_assoc($bank_ledger_result);
            
            $bank_current_balance = floatval($bank_ledger_data['opening_balance']);
            $bank_balance_type = $bank_ledger_data['balance_type'];
            
            if ($bank_balance_type == 'Dr') {
                $bank_new_balance = $bank_current_balance + $amount;
                $bank_new_type = 'Dr';
            } else {
                $bank_new_balance = $bank_current_balance - $amount;
                $bank_new_type = $bank_new_balance >= 0 ? 'Cr' : 'Dr';
                $bank_new_balance = abs($bank_new_balance);
            }
            
            $update_bank_ledger = "UPDATE ledgers SET opening_balance = '$bank_new_balance', balance_type = '$bank_new_type' WHERE id = '$bank_ledger_id'";
            if (!mysqli_query($con, $update_bank_ledger)) {
                throw new Exception('Failed to update bank ledger balance');
            }
        }
        
        mysqli_commit($con);
        
        if (isset($_POST['save_and_print'])) {
            
            echo "<script>
                alert('Receipt voucher saved successfully!');
                window.open('../print_receipt.php?id=$receipt_id', '_blank');
                window.location.href = '../view_received.php';
            </script>";
            exit;
        } else {
            echo "<script>
                alert('Receipt voucher saved successfully!');
                window.location.href = '../view_received.php';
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
        $ledger_id = mysqli_real_escape_string($con, $_POST['ledger_id']);
        $amount = floatval($_POST['amount']);
        $bank_ledger_id = !empty($_POST['bank_ledger_id']) ? mysqli_real_escape_string($con, $_POST['bank_ledger_id']) : NULL;
        $cheque_no = mysqli_real_escape_string($con, $_POST['cheque_no']);
        $instrument_date = !empty($_POST['instrument_date']) ? mysqli_real_escape_string($con, $_POST['instrument_date']) : NULL;
        $drawer_bank = mysqli_real_escape_string($con, $_POST['drawer_bank']);
        $is_post_dated = isset($_POST['is_post_dated']) ? 'Yes' : 'No';
        $post_date = !empty($_POST['post_date']) ? mysqli_real_escape_string($con, $_POST['post_date']) : NULL;
        $narration = mysqli_real_escape_string($con, $_POST['narration']);
        $reference_no = isset($_POST['reference_no']) ? mysqli_real_escape_string($con, $_POST['reference_no']) : '';
        
        if ($amount <= 0) {
            throw new Exception('Invalid amount');
        }
        
        
        $check_voucher = "SELECT id FROM receipt_vouchers WHERE voucher_no = '$voucher_no' AND id != '$id'";
        $check_result = mysqli_query($con, $check_voucher);
        if (mysqli_num_rows($check_result) > 0) {
            throw new Exception('Voucher number already exists');
        }
        
        
        $original_query = "SELECT * FROM receipt_vouchers WHERE id = '$id'";
        $original_result = mysqli_query($con, $original_query);
        
        if (!$original_result || mysqli_num_rows($original_result) == 0) {
            throw new Exception('Receipt voucher not found');
        }
        
        $original_data = mysqli_fetch_assoc($original_result);
        
        
        $original_ledger_query = "SELECT opening_balance, balance_type FROM ledgers WHERE id = '{$original_data['ledger_id']}'";
        $original_ledger_result = mysqli_query($con, $original_ledger_query);
        
        if (!$original_ledger_result || mysqli_num_rows($original_ledger_result) == 0) {
            throw new Exception('Original ledger not found');
        }
        
        $original_ledger_data = mysqli_fetch_assoc($original_ledger_result);
        $original_current_balance = floatval($original_ledger_data['opening_balance']);
        $original_balance_type = $original_ledger_data['balance_type'];
        $original_amount = floatval($original_data['amount']);
        
        
        if ($original_balance_type == 'Dr') {
            $reversed_balance = $original_current_balance + $original_amount;
            $reversed_type = 'Dr';
        } else {
            $reversed_balance = $original_current_balance - $original_amount;
            $reversed_type = $reversed_balance >= 0 ? 'Cr' : 'Dr';
            $reversed_balance = abs($reversed_balance);
        }
        
        $update_original_ledger = "UPDATE ledgers SET opening_balance = '$reversed_balance', balance_type = '$reversed_type' WHERE id = '{$original_data['ledger_id']}'";
        if (!mysqli_query($con, $update_original_ledger)) {
            throw new Exception('Failed to reverse original ledger balance');
        }
        
        
        if ($original_data['bank_ledger_id']) {
            $original_bank_ledger_query = "SELECT opening_balance, balance_type FROM ledgers WHERE id = '{$original_data['bank_ledger_id']}'";
            $original_bank_ledger_result = mysqli_query($con, $original_bank_ledger_query);
            
            if ($original_bank_ledger_result && mysqli_num_rows($original_bank_ledger_result) > 0) {
                $original_bank_ledger_data = mysqli_fetch_assoc($original_bank_ledger_result);
                
                $original_bank_current_balance = floatval($original_bank_ledger_data['opening_balance']);
                $original_bank_balance_type = $original_bank_ledger_data['balance_type'];
                
                
                if ($original_bank_balance_type == 'Dr') {
                    $reversed_bank_balance = $original_bank_current_balance - $original_amount;
                    $reversed_bank_type = $reversed_bank_balance >= 0 ? 'Dr' : 'Cr';
                    $reversed_bank_balance = abs($reversed_bank_balance);
                } else {
                    $reversed_bank_balance = $original_bank_current_balance + $original_amount;
                    $reversed_bank_type = 'Cr';
                }
                
                $update_original_bank_ledger = "UPDATE ledgers SET opening_balance = '$reversed_bank_balance', balance_type = '$reversed_bank_type' WHERE id = '{$original_data['bank_ledger_id']}'";
                if (!mysqli_query($con, $update_original_bank_ledger)) {
                    throw new Exception('Failed to reverse original bank ledger balance');
                }
            }
        }
        
        
        $update_query = "UPDATE receipt_vouchers SET 
                        voucher_no = '$voucher_no', 
                        voucher_date = '$voucher_date', 
                        ledger_id = '$ledger_id', 
                        amount = '$amount', 
                        bank_ledger_id = " . ($bank_ledger_id ? "'$bank_ledger_id'" : "NULL") . ", 
                        cheque_no = '$cheque_no', 
                        instrument_date = " . ($instrument_date ? "'$instrument_date'" : "NULL") . ", 
                        drawer_bank = '$drawer_bank', 
                        is_post_dated = '$is_post_dated', 
                        post_date = " . ($post_date ? "'$post_date'" : "NULL") . ", 
                        narration = '$narration', 
                        reference_no = '$reference_no' 
                        WHERE id = '$id'";
        
        if (!mysqli_query($con, $update_query)) {
            throw new Exception('Failed to update receipt voucher: ' . mysqli_error($con));
        }
        
        
        $new_ledger_query = "SELECT opening_balance, balance_type FROM ledgers WHERE id = '$ledger_id'";
        $new_ledger_result = mysqli_query($con, $new_ledger_query);
        
        if (!$new_ledger_result || mysqli_num_rows($new_ledger_result) == 0) {
            throw new Exception('New ledger not found');
        }
        
        $new_ledger_data = mysqli_fetch_assoc($new_ledger_result);
        $new_current_balance = floatval($new_ledger_data['opening_balance']);
        $new_balance_type = $new_ledger_data['balance_type'];
        
        
        if ($new_balance_type == 'Dr') {
            $new_balance = $new_current_balance - $amount;
            $new_type = $new_balance >= 0 ? 'Dr' : 'Cr';
            $new_balance = abs($new_balance);
        } else {
            $new_balance = $new_current_balance + $amount;
            $new_type = 'Cr';
        }
        
        $update_new_ledger = "UPDATE ledgers SET opening_balance = '$new_balance', balance_type = '$new_type' WHERE id = '$ledger_id'";
        if (!mysqli_query($con, $update_new_ledger)) {
            throw new Exception('Failed to update new ledger balance');
        }
        
        
        if ($bank_ledger_id) {
            $new_bank_ledger_query = "SELECT opening_balance, balance_type FROM ledgers WHERE id = '$bank_ledger_id'";
            $new_bank_ledger_result = mysqli_query($con, $new_bank_ledger_query);
            
            if (!$new_bank_ledger_result || mysqli_num_rows($new_bank_ledger_result) == 0) {
                throw new Exception('New bank ledger not found');
            }
            
            $new_bank_ledger_data = mysqli_fetch_assoc($new_bank_ledger_result);
            $new_bank_current_balance = floatval($new_bank_ledger_data['opening_balance']);
            $new_bank_balance_type = $new_bank_ledger_data['balance_type'];
            
            
            if ($new_bank_balance_type == 'Dr') {
                $new_bank_balance = $new_bank_current_balance + $amount;
                $new_bank_type = 'Dr';
            } else {
                $new_bank_balance = $new_bank_current_balance - $amount;
                $new_bank_type = $new_bank_balance >= 0 ? 'Cr' : 'Dr';
                $new_bank_balance = abs($new_bank_balance);
            }
            
            $update_new_bank_ledger = "UPDATE ledgers SET opening_balance = '$new_bank_balance', balance_type = '$new_bank_type' WHERE id = '$bank_ledger_id'";
            if (!mysqli_query($con, $update_new_bank_ledger)) {
                throw new Exception('Failed to update new bank ledger balance');
            }
        }
        
        mysqli_commit($con);
        
        
        if (isset($_POST['save_and_print'])) {
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => 'Receipt voucher updated successfully!',
                'id' => $id
            ]);
            exit;
        } else {
            
            echo "<script>
                alert('Receipt voucher updated successfully!');
                window.location.href = '../view_received.php';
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