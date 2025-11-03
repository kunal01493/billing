<?php
include_once("../includes/dbconfig.php");

function getAndReserveInvoiceNumber($con) {
    $currentYear = date('Y');
    $prefix = 'INV';
    
    mysqli_autocommit($con, FALSE);
    
    try {
        $lockQuery = "LOCK TABLES invoice_sequence WRITE";
        mysqli_query($con, $lockQuery);
        
        $query = "SELECT current_number FROM invoice_sequence WHERE year = '$currentYear' AND prefix = '$prefix'";
        $result = mysqli_query($con, $query);
        
        if (mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result);
            $nextNumber = $row['current_number'];
            $updateQuery = "UPDATE invoice_sequence SET current_number = current_number + 1 WHERE year = '$currentYear' AND prefix = '$prefix'";
            mysqli_query($con, $updateQuery);
        } else {
            $nextNumber = 1;
            $insertQuery = "INSERT INTO invoice_sequence (year, prefix, current_number) VALUES ('$currentYear', '$prefix', 2)";
            mysqli_query($con, $insertQuery);
        }
        
        $unlockQuery = "UNLOCK TABLES";
        mysqli_query($con, $unlockQuery);
        
        mysqli_commit($con);
        mysqli_autocommit($con, TRUE);
        
        return $prefix . sprintf('%04d', $nextNumber) . '/' . $currentYear;
        
    } catch (Exception $e) {
        mysqli_rollback($con);
        mysqli_autocommit($con, TRUE);
        $unlockQuery = "UNLOCK TABLES";
        mysqli_query($con, $unlockQuery);
        
        return $prefix . '0001/' . $currentYear;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : 'create';
    
    if ($action == 'edit') {
        $invoice_id = intval($_POST['invoice_id']);
        $customer_id = intval($_POST['customer_id']);
        $sales_account_id = intval($_POST['sales_account_id']);
        $invoice_date = mysqli_real_escape_string($con, $_POST['invoice_date']);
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
        
        // Calculate new totals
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
        $total_amount = $subtotal + $sgst_amount + $cgst_amount + $igst_amount;
        
        mysqli_autocommit($con, FALSE);
        
        try {
            // Get original invoice data
            $get_old_invoice = "SELECT * FROM sales_invoices WHERE id = '$invoice_id' AND status != 'CANCELLED'";
            $old_invoice_result = mysqli_query($con, $get_old_invoice);
            $old_invoice = mysqli_fetch_assoc($old_invoice_result);
            
            if (!$old_invoice) {
                throw new Exception("Invoice not found or already cancelled.");
            }
            
            $old_total = floatval($old_invoice['total_amount']);
            $old_customer_id = intval($old_invoice['customer_id']);
            $invoice_no = $old_invoice['invoice_no']; // Keep original invoice number
            
            // If customer is being changed, check for duplicate invoice numbers with new customer
            if ($customer_id != $old_customer_id) {
                $check_duplicate = "SELECT id FROM sales_invoices 
                                   WHERE customer_id = '$customer_id' 
                                   AND invoice_no = '$invoice_no' 
                                   AND id != '$invoice_id'
                                   AND status != 'CANCELLED'";
                $duplicate_result = mysqli_query($con, $check_duplicate);
                
                if ($duplicate_result && mysqli_num_rows($duplicate_result) > 0) {
                    throw new Exception("Invoice number '$invoice_no' already exists for the new customer. Cannot transfer this invoice.");
                }
            }
            
            // Get original invoice items with their IDs and stock movement IDs
            $get_old_items = "SELECT sii.*, sm.id as stock_movement_id 
                             FROM sales_invoice_items sii 
                             LEFT JOIN stock_movements sm ON (sm.reference_type = 'SALE' AND sm.reference_id = '$invoice_id' AND sm.product_id = sii.product_id AND sm.movement_type = 'OUT')
                             WHERE sii.sales_invoice_id = '$invoice_id' 
                             ORDER BY sii.id";
            $old_items_result = mysqli_query($con, $get_old_items);
            $old_items = [];
            while ($row = mysqli_fetch_assoc($old_items_result)) {
                $old_items[] = $row;
            }
            
            // Process existing items - UPDATE approach instead of DELETE/INSERT
            $processed_items = [];
            
            for ($i = 0; $i < count($products); $i++) {
                if (!empty($products[$i]) && $quantities[$i] > 0 && $rates[$i] > 0) {
                    $new_product_id = intval($products[$i]);
                    $new_quantity = floatval($quantities[$i]);
                    $new_rate = floatval($rates[$i]);
                    $new_amount = $new_quantity * $new_rate;
                    $new_gst_rate = floatval($gst_rates[$i]);
                    $new_gst_amount = ($new_amount * $new_gst_rate) / 100;
                    
                    if (isset($old_items[$i])) {
                        // Update existing item
                        $old_item = $old_items[$i];
                        $old_product_id = intval($old_item['product_id']);
                        $old_quantity = floatval($old_item['quantity']);
                        $old_rate = floatval($old_item['rate']);
                        
                        // Update the invoice item
                        $update_item = "UPDATE sales_invoice_items SET 
                            product_id = '$new_product_id',
                            quantity = '$new_quantity',
                            rate = '$new_rate',
                            amount = '$new_amount',
                            gst_rate = '$new_gst_rate',
                            gst_amount = '$new_gst_amount'
                            WHERE id = '{$old_item['id']}'";
                        
                        if (!mysqli_query($con, $update_item)) {
                            throw new Exception("Error updating invoice item: " . mysqli_error($con));
                        }
                        
                        // Update the stock movement if it exists
                        if ($old_item['stock_movement_id']) {
                            $update_stock_movement = "UPDATE stock_movements SET 
                                product_id = '$new_product_id',
                                quantity = '$new_quantity',
                                unit_cost = '$new_rate',
                                total_value = '$new_amount',
                                movement_date = '$invoice_date',
                                notes = 'Updated Sales Invoice: $invoice_no'
                                WHERE id = '{$old_item['stock_movement_id']}'";
                            
                            if (!mysqli_query($con, $update_stock_movement)) {
                                throw new Exception("Error updating stock movement: " . mysqli_error($con));
                            }
                        }
                        
                        // Handle stock adjustments
                        if ($old_product_id != $new_product_id) {
                            // Different products - restore old, deduct new
                            $restore_old_stock = "UPDATE products SET 
                                opening_stock = opening_stock + '$old_quantity'
                                WHERE id = '$old_product_id'";
                            mysqli_query($con, $restore_old_stock);
                            
                            $restore_old_stock_table = "UPDATE product_stock SET 
                                current_stock = current_stock + '$old_quantity'
                                WHERE product_id = '$old_product_id'";
                            mysqli_query($con, $restore_old_stock_table);
                            
                            $deduct_new_stock = "UPDATE products SET 
                                opening_stock = opening_stock - '$new_quantity'
                                WHERE id = '$new_product_id'";
                            mysqli_query($con, $deduct_new_stock);
                            
                            $deduct_new_stock_table = "UPDATE product_stock SET 
                                current_stock = current_stock - '$new_quantity'
                                WHERE product_id = '$new_product_id'";
                            mysqli_query($con, $deduct_new_stock_table);
                            
                        } else {
                            // Same product - adjust quantity difference
                            $quantity_difference = $new_quantity - $old_quantity;
                            
                            if ($quantity_difference != 0) {
                                $adjust_stock = "UPDATE products SET 
                                    opening_stock = opening_stock - '$quantity_difference'
                                    WHERE id = '$old_product_id'";
                                mysqli_query($con, $adjust_stock);
                                
                                $adjust_stock_table = "UPDATE product_stock SET 
                                    current_stock = current_stock - '$quantity_difference'
                                    WHERE product_id = '$old_product_id'";
                                mysqli_query($con, $adjust_stock_table);
                            }
                        }
                        
                        $processed_items[] = $old_item['id'];
                        
                    } else {
                        // New item - insert
                        $insert_new_item = "INSERT INTO sales_invoice_items (
                            sales_invoice_id, product_id, quantity, rate, amount, gst_rate, gst_amount, created_at
                        ) VALUES (
                            '$invoice_id', '$new_product_id', '$new_quantity', '$new_rate', '$new_amount', '$new_gst_rate', '$new_gst_amount', NOW()
                        )";
                        
                        if (!mysqli_query($con, $insert_new_item)) {
                            throw new Exception("Error inserting new invoice item: " . mysqli_error($con));
                        }
                        
                        // Insert new stock movement
                        $insert_new_stock_movement = "INSERT INTO stock_movements (
                            product_id, movement_type, reference_type, reference_id, quantity,
                            unit_cost, total_value, movement_date, notes, created_at
                        ) VALUES (
                            '$new_product_id', 'OUT', 'SALE', '$invoice_id', '$new_quantity',
                            '$new_rate', '$new_amount', '$invoice_date', 'Sales Invoice: $invoice_no', NOW()
                        )";
                        
                        if (!mysqli_query($con, $insert_new_stock_movement)) {
                            throw new Exception("Error inserting new stock movement: " . mysqli_error($con));
                        }
                        
                        // Deduct stock for new item
                        $deduct_stock = "UPDATE products SET 
                            opening_stock = opening_stock - '$new_quantity'
                            WHERE id = '$new_product_id'";
                        mysqli_query($con, $deduct_stock);
                        
                        $deduct_stock_table = "UPDATE product_stock SET 
                            current_stock = current_stock - '$new_quantity'
                            WHERE product_id = '$new_product_id'";
                        mysqli_query($con, $deduct_stock_table);
                    }
                }
            }
            
            // Remove items that are no longer needed
            foreach ($old_items as $old_item) {
                if (!in_array($old_item['id'], $processed_items)) {
                    $old_product_id = intval($old_item['product_id']);
                    $old_quantity = floatval($old_item['quantity']);
                    
                    // Delete the item
                    $delete_item = "DELETE FROM sales_invoice_items WHERE id = '{$old_item['id']}'";
                    mysqli_query($con, $delete_item);
                    
                    // Delete the stock movement
                    if ($old_item['stock_movement_id']) {
                        $delete_stock_movement = "DELETE FROM stock_movements WHERE id = '{$old_item['stock_movement_id']}'";
                        mysqli_query($con, $delete_stock_movement);
                    }
                    
                    // Restore stock
                    $restore_stock = "UPDATE products SET 
                        opening_stock = opening_stock + '$old_quantity'
                        WHERE id = '$old_product_id'";
                    mysqli_query($con, $restore_stock);
                    
                    $restore_stock_table = "UPDATE product_stock SET 
                        current_stock = current_stock + '$old_quantity'
                        WHERE product_id = '$old_product_id'";
                    mysqli_query($con, $restore_stock_table);
                }
            }
            
            // Update the main invoice record
            $update_invoice = "UPDATE sales_invoices SET 
                customer_id = '$customer_id',
                sales_account_id = '$sales_account_id',
                invoice_date = '$invoice_date',
                due_date = '$due_date',
                reference = '$reference',
                narration = '$narration',
                discount_amount = '$discount_amount',
                freight_amount = '$freight_amount',
                subtotal = '$subtotal',
                sgst_amount = '$sgst_amount',
                cgst_amount = '$cgst_amount',
                igst_amount = '$igst_amount',
                total_amount = '$total_amount',
                updated_at = NOW()
                WHERE id = '$invoice_id'";
            
            if (!mysqli_query($con, $update_invoice)) {
                throw new Exception("Error updating sales invoice: " . mysqli_error($con));
            }
            
            // Handle customer balance updates
            if ($old_customer_id == $customer_id) {
                // Same customer - update balance with difference
                $balance_difference = $total_amount - $old_total;
                
                if ($balance_difference != 0) {
                    $update_balance = "UPDATE customer_balances SET 
                        current_balance = current_balance + '$balance_difference',
                        last_transaction_date = '$invoice_date',
                        last_updated = NOW()
                        WHERE customer_id = '$customer_id'";
                    
                    if (!mysqli_query($con, $update_balance)) {
                        throw new Exception("Error updating customer balance: " . mysqli_error($con));
                    }
                }
                
                // Get the final balance
                $get_balance_query = "SELECT current_balance FROM customer_balances WHERE customer_id = '$customer_id'";
                $balance_result = mysqli_query($con, $get_balance_query);
                $balance_row = mysqli_fetch_assoc($balance_result);
                $final_balance = floatval($balance_row['current_balance']);
                
                // Update the existing customer transaction
                $update_customer_transaction = "UPDATE customer_transactions SET 
                    transaction_date = '$invoice_date',
                    debit_amount = '$total_amount',
                    balance_after = '$final_balance',
                    description = 'Updated Sales Invoice: $invoice_no'
                    WHERE reference_type = 'INVOICE' 
                    AND reference_id = '$invoice_id' 
                    AND customer_id = '$customer_id'
                    AND transaction_type = 'SALE'
                    LIMIT 1";
                
                if (!mysqli_query($con, $update_customer_transaction)) {
                    throw new Exception("Error updating customer transaction: " . mysqli_error($con));
                }
                
            } else {
                // Different customer - handle both customers
                // Remove from old customer
                $update_old_customer = "UPDATE customer_balances SET 
                    current_balance = current_balance - '$old_total',
                    last_updated = NOW()
                    WHERE customer_id = '$old_customer_id'";
                
                if (!mysqli_query($con, $update_old_customer)) {
                    throw new Exception("Error updating old customer balance: " . mysqli_error($con));
                }
                
                // Add to new customer
                $check_new_customer_balance = "SELECT id, current_balance FROM customer_balances WHERE customer_id = '$customer_id'";
                $new_balance_result = mysqli_query($con, $check_new_customer_balance);
                
                if ($new_balance_result && mysqli_num_rows($new_balance_result) > 0) {
                    $balance_row = mysqli_fetch_assoc($new_balance_result);
                    $current_balance = floatval($balance_row['current_balance']);
                    $final_balance = $current_balance + $total_amount;
                    
                    $update_new_customer = "UPDATE customer_balances SET 
                        current_balance = '$final_balance',
                        last_transaction_date = '$invoice_date',
                        last_updated = NOW()
                        WHERE customer_id = '$customer_id'";
                    
                    if (!mysqli_query($con, $update_new_customer)) {
                        throw new Exception("Error updating new customer balance: " . mysqli_error($con));
                    }
                } else {
                    $insert_new_balance = "INSERT INTO customer_balances (
                        customer_id, current_balance, credit_limit, last_transaction_date, last_updated
                    ) VALUES (
                        '$customer_id', '$total_amount', '0.00', '$invoice_date', NOW()
                    )";
                    
                    if (!mysqli_query($con, $insert_new_balance)) {
                        throw new Exception("Error inserting new customer balance: " . mysqli_error($con));
                    }
                    
                    $final_balance = $total_amount;
                }
                
                // Update the customer transaction to point to new customer
                $update_customer_transaction = "UPDATE customer_transactions SET 
                    customer_id = '$customer_id',
                    transaction_date = '$invoice_date',
                    debit_amount = '$total_amount',
                    balance_after = '$final_balance',
                    description = 'Transferred Sales Invoice: $invoice_no'
                    WHERE reference_type = 'INVOICE' 
                    AND reference_id = '$invoice_id' 
                    AND transaction_type = 'SALE'
                    LIMIT 1";
                
                if (!mysqli_query($con, $update_customer_transaction)) {
                    throw new Exception("Error updating customer transaction: " . mysqli_error($con));
                }
                
                // Insert transaction for old customer (credit back)
                $get_old_balance_query = "SELECT current_balance FROM customer_balances WHERE customer_id = '$old_customer_id'";
                $old_balance_result = mysqli_query($con, $get_old_balance_query);
                $old_balance_row = mysqli_fetch_assoc($old_balance_result);
                $old_final_balance = floatval($old_balance_row['current_balance']);
                
                $insert_old_customer_transaction = "INSERT INTO customer_transactions (
                    customer_id, transaction_type, reference_type, reference_id, 
                    transaction_date, debit_amount, credit_amount, balance_after, description, created_at
                ) VALUES (
                    '$old_customer_id', 'SALE_TRANSFER', 'INVOICE', '$invoice_id',
                    NOW(), '0.00', '$old_total', '$old_final_balance', 
                    'Invoice transferred: $invoice_no', NOW()
                )";
                
                mysqli_query($con, $insert_old_customer_transaction);
            }
            
            mysqli_commit($con);
            mysqli_autocommit($con, TRUE);
            
           echo "<script>
                    alert('Sales invoice updated successfully!\\nInvoice No: $invoice_no\\nSubtotal: " . number_format($subtotal, 2) . "\\nSGST: " . number_format($sgst_amount, 2) . "\\nCGST: " . number_format($cgst_amount, 2) . "\\nTotal: " . number_format($total_amount, 2) . "');
                    window.location.href = '../view_sales_invoice.php';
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
        // CREATE NEW INVOICE
        $customer_id = intval($_POST['customer_id']);
        $sales_account_id = intval($_POST['sales_account_id']);
        $invoice_no = getAndReserveInvoiceNumber($con);
        $invoice_date = mysqli_real_escape_string($con, $_POST['invoice_date']);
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
        
        // Calculate totals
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
        $total_amount = $subtotal + $sgst_amount + $cgst_amount + $igst_amount;
        
        mysqli_autocommit($con, FALSE);
        
        try {
            // Check for duplicate invoice number
            $check_duplicate = "SELECT id FROM sales_invoices 
                               WHERE customer_id = '$customer_id' 
                               AND invoice_no = '$invoice_no' 
                               AND status != 'CANCELLED'";
            $duplicate_result = mysqli_query($con, $check_duplicate);
            
            if ($duplicate_result && mysqli_num_rows($duplicate_result) > 0) {
                throw new Exception("Invoice number '$invoice_no' already exists for this customer. Please try again.");
            }
            
            // Insert new invoice
            $insert_invoice = "INSERT INTO sales_invoices (
                invoice_no, invoice_date, due_date, customer_id, sales_account_id, 
                reference, narration, subtotal, discount_amount, freight_amount, 
                sgst_amount, cgst_amount, igst_amount, total_amount, status, created_at
            ) VALUES (
                '$invoice_no', '$invoice_date', '$due_date', '$customer_id', '$sales_account_id',
                '$reference', '$narration', '$subtotal', '$discount_amount', '$freight_amount',
                '$sgst_amount', '$cgst_amount', '$igst_amount', '$total_amount', 'SENT', NOW()
            )";
            
            if (!mysqli_query($con, $insert_invoice)) {
                throw new Exception("Error inserting sales invoice: " . mysqli_error($con));
            }
            
            $invoice_id = mysqli_insert_id($con);
            
            // Insert invoice items and handle stock
            for ($i = 0; $i < count($products); $i++) {
                if (!empty($products[$i]) && $quantities[$i] > 0 && $rates[$i] > 0) {
                    $product_id = intval($products[$i]);
                    $quantity = floatval($quantities[$i]);
                    $rate = floatval($rates[$i]);
                    $item_amount = $quantity * $rate;
                    $gst_rate = floatval($gst_rates[$i]);
                    $gst_amount = ($item_amount * $gst_rate) / 100;
                    
                    $insert_item = "INSERT INTO sales_invoice_items (
                        sales_invoice_id, product_id, quantity, rate, amount, gst_rate, gst_amount, created_at
                    ) VALUES (
                        '$invoice_id', '$product_id', '$quantity', '$rate', '$item_amount', '$gst_rate', '$gst_amount', NOW()
                    )";
                    
                    if (!mysqli_query($con, $insert_item)) {
                        throw new Exception("Error inserting invoice item: " . mysqli_error($con));
                    }
                    
                    $stock_movement = "INSERT INTO stock_movements (
                        product_id, movement_type, reference_type, reference_id, quantity,
                        unit_cost, total_value, movement_date, notes, created_at
                    ) VALUES (
                        '$product_id', 'OUT', 'SALE', '$invoice_id', '$quantity',
                        '$rate', '$item_amount', '$invoice_date', 'Sales Invoice: $invoice_no', NOW()
                    )";
                    
                    if (!mysqli_query($con, $stock_movement)) {
                        throw new Exception("Error inserting stock movement: " . mysqli_error($con));
                    }
                    
                    $update_product_stock = "UPDATE products SET 
                        opening_stock = opening_stock - '$quantity',
                        updated_at = NOW()
                        WHERE id = '$product_id'";
                    
                    if (!mysqli_query($con, $update_product_stock)) {
                        throw new Exception("Error updating product stock: " . mysqli_error($con));
                    }
                    
                    $check_product_stock = "SELECT id FROM product_stock WHERE product_id = '$product_id'";
                    $stock_result = mysqli_query($con, $check_product_stock);
                    
                    if ($stock_result && mysqli_num_rows($stock_result) > 0) {
                        $update_stock = "UPDATE product_stock SET 
                            current_stock = current_stock - '$quantity',
                            last_updated = NOW()
                            WHERE product_id = '$product_id'";
                        
                        if (!mysqli_query($con, $update_stock)) {
                            throw new Exception("Error updating product stock table: " . mysqli_error($con));
                        }
                    } else {
                        $insert_stock = "INSERT INTO product_stock (
                            product_id, current_stock, reserved_stock, last_updated
                        ) VALUES (
                            '$product_id', '-$quantity', '0.00', NOW()
                        )";
                        
                        mysqli_query($con, $insert_stock);
                    }
                }
            }
            
            // Handle customer balance
            $check_customer_balance = "SELECT id, current_balance FROM customer_balances WHERE customer_id = '$customer_id'";
            $balance_result = mysqli_query($con, $check_customer_balance);
            
            if ($balance_result && mysqli_num_rows($balance_result) > 0) {
                $balance_row = mysqli_fetch_assoc($balance_result);
                $current_balance = floatval($balance_row['current_balance']);
                $new_balance = $current_balance + $total_amount;
                
                $update_balance = "UPDATE customer_balances SET 
                    current_balance = '$new_balance',
                    last_transaction_date = '$invoice_date',
                    last_updated = NOW()
                    WHERE customer_id = '$customer_id'";
                
                if (!mysqli_query($con, $update_balance)) {
                    throw new Exception("Error updating customer balance: " . mysqli_error($con));
                }
                
                $final_balance = $new_balance;
            } else {
                $insert_balance = "INSERT INTO customer_balances (
                    customer_id, current_balance, credit_limit, last_transaction_date, last_updated
                ) VALUES (
                    '$customer_id', '$total_amount', '0.00', '$invoice_date', NOW()
                )";
                
                if (!mysqli_query($con, $insert_balance)) {
                    throw new Exception("Error inserting customer balance: " . mysqli_error($con));
                }
                
                $final_balance = $total_amount;
            }
            
            // Insert customer transaction
            $insert_transaction = "INSERT INTO customer_transactions (
                customer_id, transaction_type, reference_type, reference_id, 
                transaction_date, debit_amount, credit_amount, balance_after, description, created_at
            ) VALUES (
                '$customer_id', 'SALE', 'INVOICE', '$invoice_id',
                '$invoice_date', '$total_amount', '0.00', '$final_balance', 
                'Sales Invoice: $invoice_no', NOW()
            )";
            
            if (!mysqli_query($con, $insert_transaction)) {
                throw new Exception("Error inserting customer transaction: " . mysqli_error($con));
            }
            mysqli_commit($con);
            mysqli_autocommit($con, TRUE);
            
            echo "<script>
            alert('Sales invoice created successfully!\\nInvoice No: $invoice_no\\nSubtotal: " . number_format($subtotal, 2) . "\\nSGST: " . number_format($sgst_amount, 2) . "\\nCGST: " . number_format($cgst_amount, 2) . "\\nTotal: " . number_format($total_amount, 2) . "');
            window.location.href = '../view_sales_invoice.php';
            </script>";
            
        } catch (Exception $e) {
            mysqli_rollback($con);
            mysqli_autocommit($con, TRUE);
            
            echo "<script>
            alert('Error: " . addslashes($e->getMessage()) . "');
            window.history.back();
            </script>";
        }
    }
} else {
    echo "<script>
    alert('Invalid request method.');
    window.location.href = '../view_sales_invoice.php';
    </script>";
}
?>