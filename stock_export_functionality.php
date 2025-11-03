<?php
// Add this code at the top of your stock-statement.php file, after the database connection
// and before the HTML output starts

// Check if export is requested
if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    // Get the same filters that are applied to the main query
    $category_filter = isset($_GET['category']) ? $_GET['category'] : 'all';
    $status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
    $stock_filter = isset($_GET['stock_filter']) ? $_GET['stock_filter'] : 'all';
    $search = isset($_GET['search']) ? $_GET['search'] : '';

    // Build the export query with same filters
    $export_query = "SELECT p.id, p.product_name, p.product_alias, p.opening_stock, p.minimum_stock, 
                     p.purchase_rate, p.selling_rate, p.status, p.created_date,
                     ps.current_stock, ps.reserved_stock, ps.available_stock,
                     c.category_name, u.unit_name, u.unit_symbol,
                     CASE 
                         WHEN ps.current_stock IS NULL THEN p.opening_stock
                         ELSE ps.current_stock 
                     END as display_stock,
                     CASE 
                         WHEN ps.available_stock IS NULL THEN p.opening_stock
                         ELSE ps.available_stock 
                     END as display_available
                     FROM products p 
                     LEFT JOIN product_stock ps ON p.id = ps.product_id 
                     LEFT JOIN categories c ON p.category_id = c.id 
                     LEFT JOIN units u ON p.unit_id = u.id 
                     WHERE 1=1";

    $export_params = [];
    $export_types = "";
    $export_conditions = "";

    // Apply same filters as main query
    if ($category_filter != 'all') {
        $export_conditions .= " AND p.category_id = ?";
        $export_params[] = $category_filter;
        $export_types .= "i";
    }

    if ($status_filter != 'all') {
        $export_conditions .= " AND p.status = ?";
        $export_params[] = $status_filter;
        $export_types .= "s";
    }

    if ($stock_filter != 'all') {
        switch ($stock_filter) {
            case 'in_stock':
                $export_conditions .= " AND (COALESCE(ps.current_stock, p.opening_stock) > 0)";
                break;
            case 'out_of_stock':
                $export_conditions .= " AND (COALESCE(ps.current_stock, p.opening_stock) <= 0)";
                break;
            case 'low_stock':
                $export_conditions .= " AND (COALESCE(ps.current_stock, p.opening_stock) <= p.minimum_stock AND p.minimum_stock > 0)";
                break;
        }
    }

    if (!empty($search)) {
        $export_conditions .= " AND (p.product_name LIKE ? OR p.product_alias LIKE ? OR c.category_name LIKE ?)";
        $export_params[] = "%$search%";
        $export_params[] = "%$search%";
        $export_params[] = "%$search%";
        $export_types .= "sss";
    }

    $export_query .= $export_conditions . " ORDER BY p.product_name";

    // Execute export query
    $export_data = [];
    if (!empty($export_params)) {
        $stmt = mysqli_prepare($con, $export_query);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, $export_types, ...$export_params);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            
            if ($result) {
                while ($row = mysqli_fetch_assoc($result)) {
                    $export_data[] = $row;
                }
            }
            mysqli_stmt_close($stmt);
        }
    } else {
        $result = mysqli_query($con, $export_query);
        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $export_data[] = $row;
            }
        }
    }

    // Generate filename with timestamp
    $filename = 'stock_statement_' . date('Y-m-d_H-i-s') . '.csv';

    // Set headers for CSV download
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    // Create file pointer
    $output = fopen('php://output', 'w');

    // Add BOM for UTF-8 (helps with Excel compatibility)
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

    // CSV Headers
    $headers = [
        'S.No',
        'Product Name',
        'Product Alias',
        'Category',
        'Unit',
        'Current Stock',
        'Reserved Stock',
        'Available Stock',
        'Minimum Stock',
        'Purchase Rate (₹)',
        'Selling Rate (₹)',
        'Stock Value (₹)',
        'Stock Status',
        'Product Status',
        'Created Date'
    ];

    fputcsv($output, $headers);

    // Add data rows
    $sr_no = 1;
    foreach ($export_data as $row) {
        $current_stock = $row['display_stock'] ?: 0;
        $reserved_stock = $row['reserved_stock'] ?: 0;
        $available_stock = $row['display_available'] ?: 0;
        $min_stock = $row['minimum_stock'] ?: 0;
        $purchase_rate = $row['purchase_rate'] ?: 0;
        $selling_rate = $row['selling_rate'] ?: 0;
        $stock_value = $current_stock * $purchase_rate;
        
        // Determine stock status
        if ($available_stock <= 0) {
            $stock_status = 'Out of Stock';
        } elseif ($available_stock <= $min_stock && $min_stock > 0) {
            $stock_status = 'Low Stock';
        } else {
            $stock_status = 'In Stock';
        }

        $csv_row = [
            $sr_no++,
            $row['product_name'],
            $row['product_alias'] ?: '',
            $row['category_name'] ?: 'N/A',
            $row['unit_symbol'] ?: $row['unit_name'] ?: 'N/A',
            number_format($current_stock, 2),
            number_format($reserved_stock, 2),
            number_format($available_stock, 2),
            number_format($min_stock, 2),
            number_format($purchase_rate, 2),
            number_format($selling_rate, 2),
            number_format($stock_value, 2),
            $stock_status,
            $row['status'],
            date('d-m-Y', strtotime($row['created_date']))
        ];

        fputcsv($output, $csv_row);
    }

    // Add summary row
    fputcsv($output, []); // Empty row
    fputcsv($output, ['SUMMARY']);
    fputcsv($output, ['Total Products', count($export_data)]);
    
    $summary_stats = [
        'in_stock' => 0,
        'out_of_stock' => 0,
        'low_stock' => 0,
        'total_value' => 0
    ];
    
    foreach ($export_data as $row) {
        $current_stock = $row['display_stock'] ?: 0;
        $available_stock = $row['display_available'] ?: 0;
        $min_stock = $row['minimum_stock'] ?: 0;
        $purchase_rate = $row['purchase_rate'] ?: 0;
        
        $summary_stats['total_value'] += ($current_stock * $purchase_rate);
        
        if ($available_stock <= 0) {
            $summary_stats['out_of_stock']++;
        } elseif ($available_stock <= $min_stock && $min_stock > 0) {
            $summary_stats['low_stock']++;
        } else {
            $summary_stats['in_stock']++;
        }
    }
    
    fputcsv($output, ['In Stock Items', $summary_stats['in_stock']]);
    fputcsv($output, ['Out of Stock Items', $summary_stats['out_of_stock']]);
    fputcsv($output, ['Low Stock Items', $summary_stats['low_stock']]);
    fputcsv($output, ['Total Stock Value (₹)', number_format($summary_stats['total_value'], 2)]);
    fputcsv($output, []);
    fputcsv($output, ['Export Date', date('d-m-Y H:i:s')]);
    fputcsv($output, ['Exported By', 'Stock Management System']);

    fclose($output);
    exit();
}

// Continue with the rest of your stock-statement.php code...
?>

<!-- Alternative Excel Export with HTML Table (if you prefer Excel format over CSV) -->
<?php
/*
// Alternative method for Excel export using HTML table
// Replace the CSV export code above with this if you want proper Excel format

if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    // ... same filter logic as above ...
    
    $filename = 'stock_statement_' . date('Y-m-d_H-i-s') . '.xls';
    
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    echo '<html>';
    echo '<head><meta charset="UTF-8"><title>Stock Statement</title></head>';
    echo '<body>';
    echo '<h2>Stock Statement - ' . date('d-m-Y H:i:s') . '</h2>';
    echo '<table border="1" cellpadding="5" cellspacing="0">';
    echo '<thead>';
    echo '<tr style="background-color: #f0f0f0; font-weight: bold;">';
    echo '<th>S.No</th>';
    echo '<th>Product Name</th>';
    echo '<th>Product Alias</th>';
    echo '<th>Category</th>';
    echo '<th>Unit</th>';
    echo '<th>Current Stock</th>';
    echo '<th>Reserved Stock</th>';
    echo '<th>Available Stock</th>';
    echo '<th>Minimum Stock</th>';
    echo '<th>Purchase Rate (₹)</th>';
    echo '<th>Selling Rate (₹)</th>';
    echo '<th>Stock Value (₹)</th>';
    echo '<th>Stock Status</th>';
    echo '<th>Product Status</th>';
    echo '<th>Created Date</th>';
    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';
    
    $sr_no = 1;
    foreach ($export_data as $row) {
        // ... same calculation logic as CSV export ...
        
        echo '<tr>';
        echo '<td>' . $sr_no++ . '</td>';
        echo '<td>' . htmlspecialchars($row['product_name']) . '</td>';
        echo '<td>' . htmlspecialchars($row['product_alias'] ?: '') . '</td>';
        echo '<td>' . htmlspecialchars($row['category_name'] ?: 'N/A') . '</td>';
        echo '<td>' . htmlspecialchars($row['unit_symbol'] ?: $row['unit_name'] ?: 'N/A') . '</td>';
        echo '<td style="text-align: right;">' . number_format($current_stock, 2) . '</td>';
        echo '<td style="text-align: right;">' . number_format($reserved_stock, 2) . '</td>';
        echo '<td style="text-align: right;">' . number_format($available_stock, 2) . '</td>';
        echo '<td style="text-align: right;">' . number_format($min_stock, 2) . '</td>';
        echo '<td style="text-align: right;">' . number_format($purchase_rate, 2) . '</td>';
        echo '<td style="text-align: right;">' . number_format($selling_rate, 2) . '</td>';
        echo '<td style="text-align: right;">' . number_format($stock_value, 2) . '</td>';
        echo '<td>' . $stock_status . '</td>';
        echo '<td>' . htmlspecialchars($row['status']) . '</td>';
        echo '<td>' . date('d-m-Y', strtotime($row['created_date'])) . '</td>';
        echo '</tr>';
    }
    
    echo '</tbody>';
    echo '</table>';
    echo '</body>';
    echo '</html>';
    
    exit();
}
*/
?>