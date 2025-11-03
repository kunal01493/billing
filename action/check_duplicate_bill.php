<?php
// File: action/check_duplicate_bill.php
include_once("../includes/dbconfig.php");

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'check_duplicate_bill') {
    
    $supplier_id = intval($_POST['supplier_id']);
    $bill_no = mysqli_real_escape_string($con, trim($_POST['bill_no']));
    
    if (empty($supplier_id) || empty($bill_no)) {
        echo json_encode(['exists' => false]);
        exit;
    }
    
    try {
        $check_query = "SELECT id FROM purchase_invoices 
                       WHERE supplier_id = '$supplier_id' 
                       AND bill_no = '$bill_no' 
                       AND status = 'Active'";
        
        $result = mysqli_query($con, $check_query);
        
        if ($result) {
            $exists = mysqli_num_rows($result) > 0;
            echo json_encode(['exists' => $exists]);
        } else {
            echo json_encode(['exists' => false, 'error' => mysqli_error($con)]);
        }
        
    } catch (Exception $e) {
        echo json_encode(['exists' => false, 'error' => $e->getMessage()]);
    }
    
} else {
    echo json_encode(['exists' => false, 'error' => 'Invalid request']);
}
?>