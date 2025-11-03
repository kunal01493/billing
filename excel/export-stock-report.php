<?php
// excel/export-stock-report.php
include_once("../includes/dbconfig.php");

// Get filter parameters from URL
$category_filter = isset($_GET['category']) ? $_GET['category'] : 'all';
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$stock_filter = isset($_GET['stock_filter']) ? $_GET['stock_filter'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build the same query structure as your main file
$export_query = "SELECT p.*, ps.current_stock, ps.reserved_stock, ps.available_stock, 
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

$params = [];
$types = "";
$filter_conditions = "";

// Apply the same filters as your main file
if ($category_filter != 'all') {
    $filter_conditions .= " AND p.category_id = ?";
    $params[] = $category_filter;
    $types .= "i";
}

if ($status_filter != 'all') {
    $filter_conditions .= " AND p.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if ($stock_filter != 'all') {
    switch ($stock_filter) {
        case 'in_stock':
            $filter_conditions .= " AND (COALESCE(ps.current_stock, p.opening_stock) > 0)";
            break;
        case 'out_of_stock':
            $filter_conditions .= " AND (COALESCE(ps.current_stock, p.opening_stock) <= 0)";
            break;
        case 'low_stock':
            $filter_conditions .= " AND (COALESCE(ps.current_stock, p.opening_stock) <= p.minimum_stock AND p.minimum_stock > 0)";
            break;
    }
}

if (!empty($search)) {
    $filter_conditions .= " AND (p.product_name LIKE ? OR p.product_alias LIKE ? OR c.category_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "sss";
}

$export_query .= $filter_conditions . " ORDER BY p.product_name";

// Get statistics for summary
$stats_query = "SELECT 
    COUNT(*) as total_products,
    SUM(CASE WHEN COALESCE(ps.current_stock, p.opening_stock) > 0 THEN 1 ELSE 0 END) as in_stock_count,
    SUM(CASE WHEN COALESCE(ps.current_stock, p.opening_stock) <= 0 THEN 1 ELSE 0 END) as out_of_stock_count,
    SUM(CASE WHEN COALESCE(ps.current_stock, p.opening_stock) <= p.minimum_stock AND p.minimum_stock > 0 THEN 1 ELSE 0 END) as low_stock_count,
    SUM(COALESCE(ps.current_stock, p.opening_stock) * p.purchase_rate) as total_stock_value
    FROM products p 
    LEFT JOIN product_stock ps ON p.id = ps.product_id 
    WHERE p.status = 'Enable'" . $filter_conditions;

// Execute queries
$export_products = [];
$total_products = 0;
$in_stock_count = 0;
$out_of_stock_count = 0;
$low_stock_count = 0;
$total_stock_value = 0;

// Check if products table exists
$table_check = mysqli_query($con, "SHOW TABLES LIKE 'products'");
$table_exists = mysqli_num_rows($table_check) > 0;

if (!$table_exists) {
    die("Error: Products table not found.");
}

// Get export data
if (!empty($params)) {
    $export_stmt = mysqli_prepare($con, $export_query);
    if ($export_stmt) {
        mysqli_stmt_bind_param($export_stmt, $types, ...$params);
        mysqli_stmt_execute($export_stmt);
        $export_result = mysqli_stmt_get_result($export_stmt);
        
        if ($export_result) {
            while ($row = mysqli_fetch_assoc($export_result)) {
                $export_products[] = $row;
            }
        }
        mysqli_stmt_close($export_stmt);
    }
    
    // Get statistics
    $stats_stmt = mysqli_prepare($con, $stats_query);
    if ($stats_stmt) {
        mysqli_stmt_bind_param($stats_stmt, $types, ...$params);
        mysqli_stmt_execute($stats_stmt);
        $stats_result = mysqli_stmt_get_result($stats_stmt);
        
        if ($stats_result) {
            $stats_row = mysqli_fetch_assoc($stats_result);
            $total_products = $stats_row['total_products'];
            $in_stock_count = $stats_row['in_stock_count'];
            $out_of_stock_count = $stats_row['out_of_stock_count'];
            $low_stock_count = $stats_row['low_stock_count'];
            $total_stock_value = $stats_row['total_stock_value'];
        }
        mysqli_stmt_close($stats_stmt);
    }
} else {
    $export_result = mysqli_query($con, $export_query);
    if ($export_result) {
        while ($row = mysqli_fetch_assoc($export_result)) {
            $export_products[] = $row;
        }
    }
    
    $stats_result = mysqli_query($con, $stats_query);
    if ($stats_result) {
        $stats_row = mysqli_fetch_assoc($stats_result);
        $total_products = $stats_row['total_products'];
        $in_stock_count = $stats_row['in_stock_count'];
        $out_of_stock_count = $stats_row['out_of_stock_count'];
        $low_stock_count = $stats_row['low_stock_count'];
        $total_stock_value = $stats_row['total_stock_value'];
    }
}

// Generate Excel file
$filename = "Stock_Statement_" . date('Y-m-d_H-i-s') . ".xls";

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

// Start Excel content
echo '<?xml version="1.0"?>';
echo '<?mso-application progid="Excel.Sheet"?>';
echo '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
     xmlns:o="urn:schemas-microsoft-com:office:office"
     xmlns:x="urn:schemas-microsoft-com:office:excel"
     xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"
     xmlns:html="http://www.w3.org/TR/REC-html40">';

// Define styles
echo '<Styles>
    <Style ss:ID="Header">
        <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
        <Borders>
            <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>
        </Borders>
        <Font ss:FontName="Arial" ss:Size="11" ss:Bold="1"/>
        <Interior ss:Color="#D3D3D3" ss:Pattern="Solid"/>
    </Style>
    <Style ss:ID="Data">
        <Alignment ss:Horizontal="Left" ss:Vertical="Center"/>
        <Borders>
            <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>
        </Borders>
        <Font ss:FontName="Arial" ss:Size="10"/>
    </Style>
    <Style ss:ID="Number">
        <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
        <Borders>
            <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>
        </Borders>
        <Font ss:FontName="Arial" ss:Size="10"/>
        <NumberFormat ss:Format="0.00"/>
    </Style>
    <Style ss:ID="Currency">
        <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
        <Borders>
            <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>
        </Borders>
        <Font ss:FontName="Arial" ss:Size="10"/>
        <NumberFormat ss:Format="₹#,##0.00"/>
    </Style>
    <Style ss:ID="Center">
        <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
        <Borders>
            <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>
        </Borders>
        <Font ss:FontName="Arial" ss:Size="10"/>
    </Style>
    <Style ss:ID="Title">
        <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
        <Font ss:FontName="Arial" ss:Size="16" ss:Bold="1"/>
    </Style>
    <Style ss:ID="SubTitle">
        <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
        <Font ss:FontName="Arial" ss:Size="12" ss:Bold="1"/>
    </Style>
</Styles>';

echo '<Worksheet ss:Name="Stock Statement">';
echo '<Table>';

// Title row
echo '<Row ss:Height="25">
    <Cell ss:MergeAcross="12" ss:StyleID="Title">
        <Data ss:Type="String">Stock Statement Report</Data>
    </Cell>
</Row>';

// Date row
echo '<Row ss:Height="20">
    <Cell ss:MergeAcross="12" ss:StyleID="SubTitle">
        <Data ss:Type="String">Generated on: ' . date('d-M-Y H:i:s') . '</Data>
    </Cell>
</Row>';

// Empty row
echo '<Row></Row>';

// Summary row
echo '<Row ss:Height="20">
    <Cell ss:MergeAcross="2" ss:StyleID="SubTitle">
        <Data ss:Type="String">Summary</Data>
    </Cell>
    <Cell ss:StyleID="SubTitle">
        <Data ss:Type="String">Total Products: ' . $total_products . '</Data>
    </Cell>
    <Cell ss:StyleID="SubTitle">
        <Data ss:Type="String">In Stock: ' . $in_stock_count . '</Data>
    </Cell>
    <Cell ss:StyleID="SubTitle">
        <Data ss:Type="String">Out of Stock: ' . $out_of_stock_count . '</Data>
    </Cell>
    <Cell ss:StyleID="SubTitle">
        <Data ss:Type="String">Low Stock: ' . $low_stock_count . '</Data>
    </Cell>
    <Cell ss:MergeAcross="2" ss:StyleID="SubTitle">
        <Data ss:Type="String">Stock Value: ₹' . number_format($total_stock_value, 2) . '</Data>
    </Cell>
</Row>';

// Empty row
echo '<Row></Row>';

// Header row
echo '<Row ss:Height="20">';
$headers = [
    'S.No', 'Product Name', 'Product Alias', 'Category', 'Current Stock', 
    'Reserved Stock', 'Available Stock', 'Unit', 'Minimum Stock', 
    'Purchase Rate', 'Stock Value', 'Status', 'Stock Status'
];

foreach ($headers as $header) {
    echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . htmlspecialchars($header) . '</Data></Cell>';
}
echo '</Row>';

// Data rows
$sr_no = 1;
foreach ($export_products as $product) {
    $current_stock = $product['display_stock'] ?: 0;
    $reserved_stock = $product['reserved_stock'] ?: 0;
    $available_stock = $product['display_available'] ?: 0;
    $min_stock = $product['minimum_stock'] ?: 0;
    $purchase_rate = $product['purchase_rate'] ?: 0;
    $stock_value = $current_stock * $purchase_rate;
    
    // Determine stock status
    if ($available_stock <= 0) {
        $stock_status = 'Out of Stock';
    } elseif ($available_stock <= $min_stock && $min_stock > 0) {
        $stock_status = 'Low Stock';
    } else {
        $stock_status = 'In Stock';
    }
    
    echo '<Row>';
    echo '<Cell ss:StyleID="Center"><Data ss:Type="Number">' . $sr_no++ . '</Data></Cell>';
    echo '<Cell ss:StyleID="Data"><Data ss:Type="String">' . htmlspecialchars($product['product_name']) . '</Data></Cell>';
    echo '<Cell ss:StyleID="Data"><Data ss:Type="String">' . htmlspecialchars($product['product_alias'] ?: '') . '</Data></Cell>';
    echo '<Cell ss:StyleID="Data"><Data ss:Type="String">' . htmlspecialchars($product['category_name'] ?: 'N/A') . '</Data></Cell>';
    echo '<Cell ss:StyleID="Number"><Data ss:Type="Number">' . $current_stock . '</Data></Cell>';
    echo '<Cell ss:StyleID="Number"><Data ss:Type="Number">' . $reserved_stock . '</Data></Cell>';
    echo '<Cell ss:StyleID="Number"><Data ss:Type="Number">' . $available_stock . '</Data></Cell>';
    echo '<Cell ss:StyleID="Center"><Data ss:Type="String">' . htmlspecialchars($product['unit_symbol'] ?: $product['unit_name'] ?: 'N/A') . '</Data></Cell>';
    echo '<Cell ss:StyleID="Number"><Data ss:Type="Number">' . $min_stock . '</Data></Cell>';
    echo '<Cell ss:StyleID="Currency"><Data ss:Type="Number">' . $purchase_rate . '</Data></Cell>';
    echo '<Cell ss:StyleID="Currency"><Data ss:Type="Number">' . $stock_value . '</Data></Cell>';
    echo '<Cell ss:StyleID="Center"><Data ss:Type="String">' . htmlspecialchars($product['status']) . '</Data></Cell>';
    echo '<Cell ss:StyleID="Center"><Data ss:Type="String">' . $stock_status . '</Data></Cell>';
    echo '</Row>';
}

echo '</Table>';
echo '</Worksheet>';
echo '</Workbook>';

// Close database connection
mysqli_close($con);
?>