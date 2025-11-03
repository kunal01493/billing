<?php
include_once("../includes/dbconfig.php");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $action = isset($_POST['action']) ? $_POST['action'] : 'create';
    
    if ($action == 'edit') {
        $invoice_id = intval($_POST['invoice_id']);
        $supplier_id = intval($_POST['supplier_id']);
        $purchase_account_id = intval($_POST['purchase_account_id']);
        $bill_no = mysqli_real_escape_string($con, $_POST['bill_no']);
        $original_bill_no = mysqli_real_escape_string($con, $_POST['original_bill_no']);
        $bill_date = mysqli_real_escape_string($con, $_POST['bill_date']);
        $due_date = mysqli_real_escape_string($con, $_POST['due_date']);
        $reference = mysqli_real_escape_string($con, $_POST['reference']);
        $narration = mysqli_real_escape_string($con, $_POST['narration']);
        $discount_amount = floatval($_POST['discount_amount']);
        $freight_amount = floatval($_POST['freight_amount']);
        
        $products = $_POST['products'];
        $quantities = $_POST['quantities'];
        $rates = $_POST['rates'];
        $amounts = $_POST['amounts'];
        $gst_rates = $_POST['gst_rates'];
        
        
        $calculated_subtotal = 0;
        $calculated_sgst = 0;
        $calculated_cgst = 0;
        $calculated_igst = 0;
        
        
        for ($i = 0; $i < count($products); $i++) {
            if (!empty($products[$i]) && $quantities[$i] > 0 && $rates[$i] > 0) {
                $item_amount = floatval($quantities[$i]) * floatval($rates[$i]);
                $calculated_subtotal += $item_amount;
                
                
                $item_sgst = ($item_amount * 9) / 100;
                $item_cgst = ($item_amount * 9) / 100;
                $item_igst = 0; 
                
                $calculated_sgst += $item_sgst;
                $calculated_cgst += $item_cgst;
                $calculated_igst += $item_igst;
            }
        }
        
        
        $subtotal = $calculated_subtotal - $discount_amount + $freight_amount;
        $sgst_amount = $calculated_sgst;
        $cgst_amount = $calculated_cgst;
        $igst_amount = $calculated_igst;
        $tax_amount = $sgst_amount + $cgst_amount + $igst_amount;
        $total_amount = $subtotal + $tax_amount;
        
        mysqli_autocommit($con, FALSE);
        
        try {
            if ($bill_no != $original_bill_no) {
                $check_duplicate = "SELECT id FROM purchase_invoices 
                                   WHERE supplier_id = '$supplier_id' 
                                   AND bill_no = '$bill_no' 
                                   AND id != '$invoice_id'
                                   AND status = 'Active'";
                $duplicate_result = mysqli_query($con, $check_duplicate);
                
                if ($duplicate_result && mysqli_num_rows($duplicate_result) > 0) {
                    throw new Exception("Bill number '$bill_no' already exists for this supplier. Please use a different bill number.");
                }
            }
            
            $get_old_invoice = "SELECT * FROM purchase_invoices WHERE id = '$invoice_id' AND status = 'Active'";
            $old_invoice_result = mysqli_query($con, $get_old_invoice);
            $old_invoice = mysqli_fetch_assoc($old_invoice_result);
            
            if (!$old_invoice) {
                throw new Exception("Invoice not found or already deleted.");
            }
            
            $old_total = floatval($old_invoice['total_amount']);
            $old_supplier_id = intval($old_invoice['supplier_id']);
            
            $get_old_items = "SELECT * FROM purchase_invoice_items WHERE invoice_id = '$invoice_id'";
            $old_items_result = mysqli_query($con, $get_old_items);
            $old_items = [];
            while ($row = mysqli_fetch_assoc($old_items_result)) {
                $old_items[] = $row;
            }
            
            
            foreach ($old_items as $old_item) {
                $product_id = $old_item['product_id'];
                $old_quantity = floatval($old_item['quantity']);
                
                $reverse_stock = "INSERT INTO stock_movements (
                    product_id, movement_type, reference_type, reference_id, quantity,
                    unit_cost, total_value, movement_date, notes, created_at
                ) VALUES (
                    '$product_id', 'OUT', 'PURCHASE_EDIT', '$invoice_id', '$old_quantity',
                    '{$old_item['rate']}', '{$old_item['amount']}', NOW(), 'Reverse for edit: {$old_invoice['bill_no']}', NOW()
                )";
                
                if (!mysqli_query($con, $reverse_stock)) {
                    throw new Exception("Error reversing stock movement: " . mysqli_error($con));
                }
                
                $update_product_stock = "UPDATE products SET 
                    opening_stock = opening_stock - '$old_quantity',
                    updated_at = NOW()
                    WHERE id = '$product_id'";
                
                if (!mysqli_query($con, $update_product_stock)) {
                    throw new Exception("Error updating product stock: " . mysqli_error($con));
                }
                
                $update_stock_table = "UPDATE product_stock SET 
                    current_stock = current_stock - '$old_quantity',
                    last_updated = NOW()
                    WHERE product_id = '$product_id'";
                mysqli_query($con, $update_stock_table);
            }
            
            
            if ($old_supplier_id == $supplier_id) {
                $balance_adjustment = $total_amount - $old_total;
                
                $update_balance = "UPDATE supplier_balances SET 
                    current_balance = current_balance + '$balance_adjustment',
                    last_transaction_date = '$bill_date',
                    last_updated = NOW()
                    WHERE supplier_id = '$supplier_id'";
                
                if (!mysqli_query($con, $update_balance)) {
                    throw new Exception("Error updating supplier balance: " . mysqli_error($con));
                }
                
                $get_new_balance_query = "SELECT current_balance FROM supplier_balances WHERE supplier_id = '$supplier_id'";
                $new_balance_result = mysqli_query($con, $get_new_balance_query);
                $new_balance_row = mysqli_fetch_assoc($new_balance_result);
                $final_balance = floatval($new_balance_row['current_balance']);
                
            } else {
                
                $update_old_supplier = "UPDATE supplier_balances SET 
                    current_balance = current_balance - '$old_total',
                    last_updated = NOW()
                    WHERE supplier_id = '$old_supplier_id'";
                
                if (!mysqli_query($con, $update_old_supplier)) {
                    throw new Exception("Error updating old supplier balance: " . mysqli_error($con));
                }
                
                $check_new_supplier_balance = "SELECT id, current_balance FROM supplier_balances WHERE supplier_id = '$supplier_id'";
                $new_balance_result = mysqli_query($con, $check_new_supplier_balance);
                
                if ($new_balance_result && mysqli_num_rows($new_balance_result) > 0) {
                    $balance_row = mysqli_fetch_assoc($new_balance_result);
                    $current_balance = floatval($balance_row['current_balance']);
                    $final_balance = $current_balance + $total_amount;
                    
                    $update_new_supplier = "UPDATE supplier_balances SET 
                        current_balance = '$final_balance',
                        last_transaction_date = '$bill_date',
                        last_updated = NOW()
                        WHERE supplier_id = '$supplier_id'";
                    
                    if (!mysqli_query($con, $update_new_supplier)) {
                        throw new Exception("Error updating new supplier balance: " . mysqli_error($con));
                    }
                } else {
                    $insert_new_balance = "INSERT INTO supplier_balances (
                        supplier_id, current_balance, credit_limit, last_transaction_date, last_updated
                    ) VALUES (
                        '$supplier_id', '$total_amount', '0.00', '$bill_date', NOW()
                    )";
                    
                    if (!mysqli_query($con, $insert_new_balance)) {
                        throw new Exception("Error inserting new supplier balance: " . mysqli_error($con));
                    }
                    
                    $final_balance = $total_amount;
                }
                
                $insert_old_supplier_transaction = "INSERT INTO supplier_transactions (
                    supplier_id, transaction_type, reference_type, reference_id, 
                    transaction_date, debit_amount, credit_amount, balance_after, description, created_at
                ) VALUES (
                    '$old_supplier_id', 'PURCHASE_EDIT', 'INVOICE', '$invoice_id',
                    NOW(), '0.00', '$old_total', 
                    (SELECT current_balance FROM supplier_balances WHERE supplier_id = '$old_supplier_id'), 
                    'Invoice transferred: {$old_invoice['bill_no']}', NOW()
                )";
                
                mysqli_query($con, $insert_old_supplier_transaction);
            }
            
            
            $update_invoice = "UPDATE purchase_invoices SET 
                supplier_id = '$supplier_id',
                purchase_account_id = '$purchase_account_id',
                bill_no = '$bill_no',
                bill_date = '$bill_date',
                due_date = '$due_date',
                reference_no = '$reference',
                narration = '$narration',
                discount_amount = '$discount_amount',
                freight_amount = '$freight_amount',
                subtotal = '$subtotal',
                tax_amount = '$tax_amount',
                total_amount = '$total_amount',
                updated_at = NOW()
                WHERE id = '$invoice_id'";
            
            if (!mysqli_query($con, $update_invoice)) {
                throw new Exception("Error updating purchase invoice: " . mysqli_error($con));
            }
            
            
            $delete_old_items = "DELETE FROM purchase_invoice_items WHERE invoice_id = '$invoice_id'";
            if (!mysqli_query($con, $delete_old_items)) {
                throw new Exception("Error deleting old invoice items: " . mysqli_error($con));
            }
            
            
            for ($i = 0; $i < count($products); $i++) {
                if (!empty($products[$i]) && $quantities[$i] > 0 && $rates[$i] > 0) {
                    $product_id = intval($products[$i]);
                    $quantity = floatval($quantities[$i]);
                    $rate = floatval($rates[$i]);
                    $item_amount = $quantity * $rate; 
                    $gst_rate = floatval($gst_rates[$i]);
                    
                    
                    $taxable_amount = $item_amount;
                    $item_sgst = ($taxable_amount * 9) / 100;
                    $item_cgst = ($taxable_amount * 9) / 100;
                    $item_igst = 0;
                    $item_total = $taxable_amount + $item_sgst + $item_cgst + $item_igst;
                    
                    $insert_item = "INSERT INTO purchase_invoice_items (
                        invoice_id, product_id, quantity, rate, amount, gst_rate,
                        sgst_amount, cgst_amount, igst_amount, total_amount, created_at
                    ) VALUES (
                        '$invoice_id', '$product_id', '$quantity', '$rate', '$item_amount', '$gst_rate',
                        '$item_sgst', '$item_cgst', '$item_igst', '$item_total', NOW()
                    )";
                    
                    if (!mysqli_query($con, $insert_item)) {
                        throw new Exception("Error inserting updated invoice item: " . mysqli_error($con));
                    }
                    
                    
                    $stock_movement = "INSERT INTO stock_movements (
                        product_id, movement_type, reference_type, reference_id, quantity,
                        unit_cost, total_value, movement_date, notes, created_at
                    ) VALUES (
                        '$product_id', 'IN', 'PURCHASE_EDIT', '$invoice_id', '$quantity',
                        '$rate', '$item_amount', '$bill_date', 'Updated Purchase Invoice: $bill_no', NOW()
                    )";
                    
                    if (!mysqli_query($con, $stock_movement)) {
                        throw new Exception("Error inserting updated stock movement: " . mysqli_error($con));
                    }
                    
                    
                    $update_product_stock = "UPDATE products SET 
                        opening_stock = opening_stock + '$quantity',
                        updated_at = NOW()
                        WHERE id = '$product_id'";
                    
                    if (!mysqli_query($con, $update_product_stock)) {
                        throw new Exception("Error updating product stock: " . mysqli_error($con));
                    }
                    
                    
                    $check_product_stock = "SELECT id FROM product_stock WHERE product_id = '$product_id'";
                    $stock_result = mysqli_query($con, $check_product_stock);
                    
                    if ($stock_result && mysqli_num_rows($stock_result) > 0) {
                        $update_stock = "UPDATE product_stock SET 
                            current_stock = current_stock + '$quantity',
                            last_updated = NOW()
                            WHERE product_id = '$product_id'";
                        
                        mysqli_query($con, $update_stock);
                    } else {
                        $insert_stock = "INSERT INTO product_stock (
                            product_id, current_stock, reserved_stock, last_updated
                        ) VALUES (
                            '$product_id', '$quantity', '0.00', NOW()
                        )";
                        
                        mysqli_query($con, $insert_stock);
                    }
                }
            }
            
            
            $insert_transaction = "INSERT INTO supplier_transactions (
                supplier_id, transaction_type, reference_type, reference_id, 
                transaction_date, debit_amount, credit_amount, balance_after, description, created_at
            ) VALUES (
                '$supplier_id', 'PURCHASE_EDIT', 'INVOICE', '$invoice_id',
                '$bill_date', '$total_amount', '0.00', '$final_balance', 
                'Updated Purchase Invoice: $bill_no', NOW()
            )";
            
            if (!mysqli_query($con, $insert_transaction)) {
                throw new Exception("Error inserting supplier transaction: " . mysqli_error($con));
            }
            
            mysqli_commit($con);
            mysqli_autocommit($con, TRUE);
            
            echo "<script>
            alert('Purchase invoice updated successfully!\\nSubtotal: " . number_format($subtotal, 2) . "\\nSGST: " . number_format($sgst_amount, 2) . "\\nCGST: " . number_format($cgst_amount, 2) . "\\nTotal: " . number_format($total_amount, 2) . "');
            window.location.href = '../view_purchase_invoice.php';
            </script>";
            
        } catch (Exception $e) {
            mysqli_rollback($con);
            mysqli_autocommit($con, TRUE);
            
            echo "<script>
            alert('Error: " . addslashes($e->getMessage()) . "');
            window.history.back();
            </script>";
        }
        
    } else {
        
        $supplier_id = intval($_POST['supplier_id']);
        $purchase_account_id = intval($_POST['purchase_account_id']);
        $bill_no = mysqli_real_escape_string($con, $_POST['bill_no']);
        $bill_date = mysqli_real_escape_string($con, $_POST['bill_date']);
        $due_date = mysqli_real_escape_string($con, $_POST['due_date']);
        $reference = mysqli_real_escape_string($con, $_POST['reference']);
        $narration = mysqli_real_escape_string($con, $_POST['narration']);
        $discount_amount = floatval($_POST['discount_amount']);
        $freight_amount = floatval($_POST['freight_amount']);
        
        $products = $_POST['products'];
        $quantities = $_POST['quantities'];
        $rates = $_POST['rates'];
        $amounts = $_POST['amounts'];
        $gst_rates = $_POST['gst_rates'];
        
        
        $calculated_subtotal = 0;
        $calculated_sgst = 0;
        $calculated_cgst = 0;
        $calculated_igst = 0;
        
        for ($i = 0; $i < count($products); $i++) {
            if (!empty($products[$i]) && $quantities[$i] > 0 && $rates[$i] > 0) {
                $item_amount = floatval($quantities[$i]) * floatval($rates[$i]);
                $calculated_subtotal += $item_amount;
                
                $item_sgst = ($item_amount * 9) / 100;
                $item_cgst = ($item_amount * 9) / 100;
                $item_igst = 0;
                
                $calculated_sgst += $item_sgst;
                $calculated_cgst += $item_cgst;
                $calculated_igst += $item_igst;
            }
        }
        
        $subtotal = $calculated_subtotal - $discount_amount + $freight_amount;
        $sgst_amount = $calculated_sgst;
        $cgst_amount = $calculated_cgst;
        $igst_amount = $calculated_igst;
        $tax_amount = $sgst_amount + $cgst_amount + $igst_amount;
        $total_amount = $subtotal + $tax_amount;
        
        mysqli_autocommit($con, FALSE);
        
        try {
            $check_duplicate = "SELECT id FROM purchase_invoices 
                               WHERE supplier_id = '$supplier_id' 
                               AND bill_no = '$bill_no' 
                               AND status = 'Active'";
            $duplicate_result = mysqli_query($con, $check_duplicate);
            
            if ($duplicate_result && mysqli_num_rows($duplicate_result) > 0) {
                throw new Exception("Bill number '$bill_no' already exists for this supplier. Please use a different bill number.");
            }
            
            $insert_invoice = "INSERT INTO purchase_invoices (
                supplier_id, purchase_account_id, bill_no, bill_date, due_date, 
                reference_no, narration, discount_amount, freight_amount, subtotal, 
                tax_amount, total_amount, status, created_at
            ) VALUES (
                '$supplier_id', '$purchase_account_id', '$bill_no', '$bill_date', '$due_date',
                '$reference', '$narration', '$discount_amount', '$freight_amount', '$subtotal',
                '$tax_amount', '$total_amount', 'Active', NOW()
            )";
            
            if (!mysqli_query($con, $insert_invoice)) {
                throw new Exception("Error inserting purchase invoice: " . mysqli_error($con));
            }
            
            $invoice_id = mysqli_insert_id($con);
            
            for ($i = 0; $i < count($products); $i++) {
                if (!empty($products[$i]) && $quantities[$i] > 0 && $rates[$i] > 0) {
                    $product_id = intval($products[$i]);
                    $quantity = floatval($quantities[$i]);
                    $rate = floatval($rates[$i]);
                    $item_amount = $quantity * $rate; 
                    $gst_rate = floatval($gst_rates[$i]);
                    
                    $taxable_amount = $item_amount;
                    $item_sgst = ($taxable_amount * 9) / 100;
                    $item_cgst = ($taxable_amount * 9) / 100;
                    $item_igst = 0;
                    $item_total = $taxable_amount + $item_sgst + $item_cgst + $item_igst;
                    
                    $insert_item = "INSERT INTO purchase_invoice_items (
                        invoice_id, product_id, quantity, rate, amount, gst_rate,
                        sgst_amount, cgst_amount, igst_amount, total_amount, created_at
                    ) VALUES (
                        '$invoice_id', '$product_id', '$quantity', '$rate', '$item_amount', '$gst_rate',
                        '$item_sgst', '$item_cgst', '$item_igst', '$item_total', NOW()
                    )";
                    
                    if (!mysqli_query($con, $insert_item)) {
                        throw new Exception("Error inserting invoice item: " . mysqli_error($con));
                    }
                    
                    $stock_movement = "INSERT INTO stock_movements (
                        product_id, movement_type, reference_type, reference_id, quantity,
                        unit_cost, total_value, movement_date, notes, created_at
                    ) VALUES (
                        '$product_id', 'IN', 'PURCHASE', '$invoice_id', '$quantity',
                        '$rate', '$item_amount', '$bill_date', 'Purchase Invoice: $bill_no', NOW()
                    )";
                    
                    if (!mysqli_query($con, $stock_movement)) {
                        throw new Exception("Error inserting stock movement: " . mysqli_error($con));
                    }
                    
                    $update_product_stock = "UPDATE products SET 
                        opening_stock = opening_stock + '$quantity',
                        updated_at = NOW()
                        WHERE id = '$product_id'";
                    
                    if (!mysqli_query($con, $update_product_stock)) {
                        throw new Exception("Error updating product stock: " . mysqli_error($con));
                    }
                    
                    $check_product_stock = "SELECT id FROM product_stock WHERE product_id = '$product_id'";
                    $stock_result = mysqli_query($con, $check_product_stock);
                    
                    if ($stock_result && mysqli_num_rows($stock_result) > 0) {
                        $update_stock = "UPDATE product_stock SET 
                            current_stock = current_stock + '$quantity',
                            last_updated = NOW()
                            WHERE product_id = '$product_id'";
                        
                        if (!mysqli_query($con, $update_stock)) {
                            throw new Exception("Error updating product stock table: " . mysqli_error($con));
                        }
                    } else {
                        $insert_stock = "INSERT INTO product_stock (
                            product_id, current_stock, reserved_stock, last_updated
                        ) VALUES (
                            '$product_id', '$quantity', '0.00', NOW()
                        )";
                        
                        mysqli_query($con, $insert_stock);
                    }
                }
            }
            
            $check_supplier_balance = "SELECT id, current_balance FROM supplier_balances WHERE supplier_id = '$supplier_id'";
            $balance_result = mysqli_query($con, $check_supplier_balance);
            
            if ($balance_result && mysqli_num_rows($balance_result) > 0) {
                $balance_row = mysqli_fetch_assoc($balance_result);
                $current_balance = floatval($balance_row['current_balance']);
                $new_balance = $current_balance + $total_amount;
                
                $update_balance = "UPDATE supplier_balances SET 
                    current_balance = '$new_balance',
                    last_transaction_date = '$bill_date',
                    last_updated = NOW()
                    WHERE supplier_id = '$supplier_id'";
                
                if (!mysqli_query($con, $update_balance)) {
                    throw new Exception("Error updating supplier balance: " . mysqli_error($con));
                }
                
                $final_balance = $new_balance;
            } else {
                $insert_balance = "INSERT INTO supplier_balances (
                    supplier_id, current_balance, credit_limit, last_transaction_date, last_updated
                ) VALUES (
                    '$supplier_id', '$total_amount', '0.00', '$bill_date', NOW()
                )";
                
                if (!mysqli_query($con, $insert_balance)) {
                    throw new Exception("Error inserting supplier balance: " . mysqli_error($con));
                }
                
                $final_balance = $total_amount;
            }
            
            $insert_transaction = "INSERT INTO supplier_transactions (
                supplier_id, transaction_type, reference_type, reference_id, 
                transaction_date, debit_amount, credit_amount, balance_after, description, created_at
            ) VALUES (
                '$supplier_id', 'PURCHASE', 'INVOICE', '$invoice_id',
                '$bill_date', '$total_amount', '0.00', '$final_balance', 
                'Purchase Invoice: $bill_no', NOW()
            )";
            
            if (!mysqli_query($con, $insert_transaction)) {
                throw new Exception("Error inserting supplier transaction: " . mysqli_error($con));
            }
            
            mysqli_commit($con);
            mysqli_autocommit($con, TRUE);
            
            
            if (isset($_SERVER['HTTP_CONTENT_TYPE']) && strpos($_SERVER['HTTP_CONTENT_TYPE'], 'application/json') !== false) {
                
                header('Content-Type: application/json');
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Purchase invoice created successfully',
                    'invoice_id' => $invoice_id,
                    'bill_no' => $bill_no,
                    'supplier_balance' => number_format($final_balance, 2),
                    'calculated_totals' => [
                        'subtotal' => number_format($subtotal, 2),
                        'sgst' => number_format($sgst_amount, 2),
                        'cgst' => number_format($cgst_amount, 2),
                        'total' => number_format($total_amount, 2)
                    ]
                ]);
            } else {
                
                echo "<script>
                alert('Purchase invoice created successfully!\\nBill No: $bill_no\\nSubtotal: " . number_format($subtotal, 2) . "\\nSGST: " . number_format($sgst_amount, 2) . "\\nCGST: " . number_format($cgst_amount, 2) . "\\nTotal: " . number_format($total_amount, 2) . "');
                window.location.href = '../view_purchase_invoice.php';
                </script>";
            }
            
        } catch (Exception $e) {
            mysqli_rollback($con);
            mysqli_autocommit($con, TRUE);
            
            if (isset($_SERVER['HTTP_CONTENT_TYPE']) && strpos($_SERVER['HTTP_CONTENT_TYPE'], 'application/json') !== false) {
                header('Content-Type: application/json');
                echo json_encode([
                    'status' => 'error',
                    'message' => $e->getMessage()
                ]);
            } else {
                echo "<script>
                alert('Error: " . addslashes($e->getMessage()) . "');
                window.history.back();
                </script>";
            }
        }
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['action']) && $_GET['action'] == 'delete') {
    $invoice_id = intval($_GET['id']);
    
    mysqli_autocommit($con, FALSE);
    
    try {
        
        $get_invoice = "SELECT * FROM purchase_invoices WHERE id = '$invoice_id' AND status = 'Active'";
        $invoice_result = mysqli_query($con, $get_invoice);
        $invoice = mysqli_fetch_assoc($invoice_result);
        
        if (!$invoice) {
            throw new Exception("Invoice not found or already deleted.");
        }
        
        $supplier_id = $invoice['supplier_id'];
        $total_amount = floatval($invoice['total_amount']);
        $bill_no = $invoice['bill_no'];
        
        
        $get_items = "SELECT * FROM purchase_invoice_items WHERE invoice_id = '$invoice_id'";
        $items_result = mysqli_query($con, $get_items);
        
        
        while ($item = mysqli_fetch_assoc($items_result)) {
            $product_id = $item['product_id'];
            $quantity = floatval($item['quantity']);
            $rate = floatval($item['rate']);
            $amount = floatval($item['amount']);
            
            
            $reverse_stock = "INSERT INTO stock_movements (
                product_id, movement_type, reference_type, reference_id, quantity,
                unit_cost, total_value, movement_date, notes, created_at
            ) VALUES (
                '$product_id', 'OUT', 'PURCHASE_DELETE', '$invoice_id', '$quantity',
                '$rate', '$amount', NOW(), 'Delete Purchase Invoice: $bill_no', NOW()
            )";
            
            if (!mysqli_query($con, $reverse_stock)) {
                throw new Exception("Error inserting reverse stock movement: " . mysqli_error($con));
            }
            
            
            $update_product_stock = "UPDATE products SET 
                opening_stock = opening_stock - '$quantity',
                updated_at = NOW()
                WHERE id = '$product_id'";
            
            if (!mysqli_query($con, $update_product_stock)) {
                throw new Exception("Error updating product stock: " . mysqli_error($con));
            }
            
            
            $update_stock_table = "UPDATE product_stock SET 
                current_stock = current_stock - '$quantity',
                last_updated = NOW()
                WHERE product_id = '$product_id'";
            
            if (!mysqli_query($con, $update_stock_table)) {
                throw new Exception("Error updating product stock table: " . mysqli_error($con));
            }
        }
        
        
        $update_supplier_balance = "UPDATE supplier_balances SET 
            current_balance = current_balance - '$total_amount',
            last_updated = NOW()
            WHERE supplier_id = '$supplier_id'";
        
        if (!mysqli_query($con, $update_supplier_balance)) {
            throw new Exception("Error updating supplier balance: " . mysqli_error($con));
        }
        
        
        $get_balance_query = "SELECT current_balance FROM supplier_balances WHERE supplier_id = '$supplier_id'";
        $balance_result = mysqli_query($con, $get_balance_query);
        $balance_row = mysqli_fetch_assoc($balance_result);
        $final_balance = floatval($balance_row['current_balance']);
        
        
        $insert_transaction = "INSERT INTO supplier_transactions (
            supplier_id, transaction_type, reference_type, reference_id, 
            transaction_date, debit_amount, credit_amount, balance_after, description, created_at
        ) VALUES (
            '$supplier_id', 'PURCHASE_DELETE', 'INVOICE', '$invoice_id',
            NOW(), '0.00', '$total_amount', '$final_balance', 
            'Deleted Purchase Invoice: $bill_no', NOW()
        )";
        
        if (!mysqli_query($con, $insert_transaction)) {
            throw new Exception("Error inserting supplier transaction: " . mysqli_error($con));
        }
        
        
        $delete_items = "DELETE FROM purchase_invoice_items WHERE invoice_id = '$invoice_id'";
        if (!mysqli_query($con, $delete_items)) {
            throw new Exception("Error deleting invoice items: " . mysqli_error($con));
        }
        
        
        $delete_invoice = "DELETE FROM purchase_invoices WHERE id = '$invoice_id'";

if (!mysqli_query($con, $delete_invoice)) {
    throw new Exception("Error deleting purchase invoice: " . mysqli_error($con));
}
        
        mysqli_commit($con);
        mysqli_autocommit($con, TRUE);
        
        
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode([
                'status' => 'success',
                'message' => 'Purchase invoice deleted successfully',
                'invoice_id' => $invoice_id,
                'bill_no' => $bill_no
            ]);
        } else {
            echo "<script>
            alert('Purchase invoice deleted successfully!\\nBill No: $bill_no');
            window.location.href = '../view_purchase_invoice.php';
            </script>";
        }
        
    } catch (Exception $e) {
        mysqli_rollback($con);
        mysqli_autocommit($con, TRUE);
        
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode([
                'status' => 'error',
                'message' => $e->getMessage()
            ]);
        } else {
            echo "<script>
            alert('Error: " . addslashes($e->getMessage()) . "');
            window.location.href = '../view_purchase_invoice.php';
            </script>";
        }
    }
} else {
    
    echo "<script>
    alert('Invalid request!');
    window.location.href = '../view_purchase_invoice.php';
    </script>";
}
?>