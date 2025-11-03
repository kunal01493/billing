    <?php
    include_once("./includes/dbconfig.php");
    include_once("./section/hading.php");


    $category_filter = isset($_GET['category']) ? $_GET['category'] : 'all';
    $status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
    $stock_filter = isset($_GET['stock_filter']) ? $_GET['stock_filter'] : 'all';
    $search = isset($_GET['search']) ? $_GET['search'] : '';


    $page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
    $records_per_page = isset($_GET['per_page']) && is_numeric($_GET['per_page']) ? (int)$_GET['per_page'] : 10;
    $records_per_page = max(5, min(100, $records_per_page));
    $offset = ($page - 1) * $records_per_page;


    $count_query = "SELECT COUNT(*) as total_count FROM products p 
                    LEFT JOIN product_stock ps ON p.id = ps.product_id 
                    LEFT JOIN categories c ON p.category_id = c.id 
                    LEFT JOIN units u ON p.unit_id = u.id 
                    WHERE 1=1";

    $stock_query = "SELECT p.*, ps.current_stock, ps.reserved_stock, ps.available_stock, 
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

    $count_query .= $filter_conditions;
    $stock_query .= $filter_conditions;
    $stock_query .= " ORDER BY p.product_name LIMIT ? OFFSET ?";

    $pagination_params = $params;
    $pagination_params[] = $records_per_page;
    $pagination_params[] = $offset;
    $pagination_types = $types . "ii";


    $products = [];
    $total_records = 0;
    $total_pages = 0;


    $table_check = mysqli_query($con, "SHOW TABLES LIKE 'products'");
    $table_exists = mysqli_num_rows($table_check) > 0;

    if ($table_exists) {
        
        if (!empty($params)) {
            $count_stmt = mysqli_prepare($con, $count_query);
            if ($count_stmt) {
                mysqli_stmt_bind_param($count_stmt, $types, ...$params);
                mysqli_stmt_execute($count_stmt);
                $count_result = mysqli_stmt_get_result($count_stmt);
                if ($count_result) {
                    $count_row = mysqli_fetch_assoc($count_result);
                    $total_records = $count_row['total_count'];
                }
                mysqli_stmt_close($count_stmt);
            }
        } else {
            $count_result = mysqli_query($con, $count_query);
            if ($count_result) {
                $count_row = mysqli_fetch_assoc($count_result);
                $total_records = $count_row['total_count'];
            }
        }

        $total_pages = ceil($total_records / $records_per_page);
        $page = max(1, min($page, $total_pages));

        
        if (!empty($pagination_params)) {
            $stmt = mysqli_prepare($con, $stock_query);
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, $pagination_types, ...$pagination_params);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                
                if ($result) {
                    while ($row = mysqli_fetch_assoc($result)) {
                        $products[] = $row;
                    }
                }
                mysqli_stmt_close($stmt);
            }
        } else {
            $query_with_pagination = "SELECT p.*, ps.current_stock, ps.reserved_stock, ps.available_stock, 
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
                                    ORDER BY p.product_name LIMIT $records_per_page OFFSET $offset";
            $result = mysqli_query($con, $query_with_pagination);
            if ($result) {
                while ($row = mysqli_fetch_assoc($result)) {
                    $products[] = $row;
                }
            }
        }
    }


    $categories = [];
    $cat_query = "SELECT id, category_name FROM categories WHERE status = 'Enable' ORDER BY category_name";
    $cat_result = mysqli_query($con, $cat_query);
    if ($cat_result) {
        while ($row = mysqli_fetch_assoc($cat_result)) {
            $categories[] = $row;
        }
    }


    $stats_query = "SELECT 
        COUNT(*) as total_products,
        SUM(CASE WHEN COALESCE(ps.current_stock, p.opening_stock) > 0 THEN 1 ELSE 0 END) as in_stock_count,
        SUM(CASE WHEN COALESCE(ps.current_stock, p.opening_stock) <= 0 THEN 1 ELSE 0 END) as out_of_stock_count,
        SUM(CASE WHEN COALESCE(ps.current_stock, p.opening_stock) <= p.minimum_stock AND p.minimum_stock > 0 THEN 1 ELSE 0 END) as low_stock_count,
        SUM(COALESCE(ps.current_stock, p.opening_stock) * p.purchase_rate) as total_stock_value
        FROM products p 
        LEFT JOIN product_stock ps ON p.id = ps.product_id 
        WHERE p.status = 'Enable'" . $filter_conditions;

    $total_products = 0;
    $in_stock_count = 0;
    $out_of_stock_count = 0;
    $low_stock_count = 0;
    $total_stock_value = 0;

    if ($table_exists) {
        if (!empty($params)) {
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
    }

    $start_record = $total_records > 0 ? $offset + 1 : 0;
    $end_record = min($offset + $records_per_page, $total_records);
    ?>

    <div class="header-container">
        <div class="header">
            <div class="breadcrumb">Inventory → Stock Management</div>
            <div class="title">Stock Statement</div>
        </div>
        <button class="close-btn" onclick="window.location.href='index.php'" title="Close">×</button>
    </div>

    <div class="container">
        <?php if (!$table_exists): ?>
        <div class="setup-notice">
            <strong>⚠️ Notice:</strong> Products table not found. Please run the SQL setup script to create the required
            table structure.
        </div>
        <?php else: ?>

        <div class="summary-section">
            <div class="summary-card cash" onclick="filterByStock('in_stock')">
                <h4>📦 In Stock</h4>
                <div class="amount"><?php echo $in_stock_count; ?> Items</div>
            </div>
            <div class="summary-card bank" onclick="filterByStock('out_of_stock')">
                <h4>📭 Out of Stock</h4>
                <div class="amount"><?php echo $out_of_stock_count; ?> Items</div>
            </div>
            <div class="summary-card fd" onclick="filterByStock('low_stock')">
                <h4>⚠️ Low Stock</h4>
                <div class="amount"><?php echo $low_stock_count; ?> Items</div>
            </div>
            <div class="summary-card total">
                <h4>💰 Stock Value</h4>
                <div class="amount">₹<?php echo number_format($total_stock_value, 2); ?></div>
            </div>
        </div>

        <div class="filter-section">
            <form method="GET" action="" id="filterForm">
                <input type="hidden" name="page" value="1" id="hiddenPage">
                <div class="filter-row">
                    <div class="filter-group">
                        <label for="category">📂 Category:</label>
                        <select name="category" id="category" onchange="applyFilter()">
                            <option value="all" <?php echo ($category_filter == 'all') ? 'selected' : ''; ?>>All
                                Categories</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>"
                                <?php echo ($category_filter == $cat['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['category_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="stock_filter">📊 Stock Status:</label>
                        <select name="stock_filter" id="stock_filter" onchange="applyFilter()">
                            <option value="all" <?php echo ($stock_filter == 'all') ? 'selected' : ''; ?>>All Items
                            </option>
                            <option value="in_stock" <?php echo ($stock_filter == 'in_stock') ? 'selected' : ''; ?>>📦
                                In Stock</option>
                            <option value="out_of_stock"
                                <?php echo ($stock_filter == 'out_of_stock') ? 'selected' : ''; ?>>📭 Out of Stock
                            </option>
                            <option value="low_stock" <?php echo ($stock_filter == 'low_stock') ? 'selected' : ''; ?>>⚠️
                                Low Stock</option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="status">📊 Status:</label>
                        <select name="status" id="status" onchange="applyFilter()">
                            <option value="all" <?php echo ($status_filter == 'all') ? 'selected' : ''; ?>>All Status
                            </option>
                            <option value="Enable" <?php echo ($status_filter == 'Enable') ? 'selected' : ''; ?>>✅
                                Active</option>
                            <option value="Disable" <?php echo ($status_filter == 'Disable') ? 'selected' : ''; ?>>❌
                                Inactive</option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="search">🔍 Search:</label>
                        <input type="text" name="search" id="search" placeholder="Search products..."
                            value="<?php echo htmlspecialchars($search); ?>" oninput="debounceSearch()">
                    </div>

                    <div class="filter-group">
                        <label for="per_page">📄 Per Page:</label>
                        <select name="per_page" id="per_page" onchange="applyFilter()">
                            <option value="5" <?php echo ($records_per_page == 5) ? 'selected' : ''; ?>>5</option>
                            <option value="10" <?php echo ($records_per_page == 10) ? 'selected' : ''; ?>>10</option>
                            <option value="25" <?php echo ($records_per_page == 25) ? 'selected' : ''; ?>>25</option>
                            <option value="50" <?php echo ($records_per_page == 50) ? 'selected' : ''; ?>>50</option>
                            <option value="100" <?php echo ($records_per_page == 100) ? 'selected' : ''; ?>>100</option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <button type="submit" class="btn btn-primary" id="filterBtn">
                            <span class="btn-text">Filter</span>
                            <span class="loading" style="display: none;"></span>
                        </button>
                        <button type="button" class="btn" onclick="clearFilters()">Clear</button>
                    </div>
                </div>
            </form>
        </div>

        <?php if ($total_records > 0): ?>
        <div class="pagination-info">
            <div class="info-text">
                Showing <?php echo $start_record; ?> to <?php echo $end_record; ?> of <?php echo $total_records; ?>
                entries
                <?php if ($total_pages > 1): ?>
                (Page <?php echo $page; ?> of <?php echo $total_pages; ?>)
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="table-container">
            <?php if (empty($products)): ?>
            <div class="no-data">
                <p>📋 No products found matching your criteria.</p>
                <a href="product_add.php">➕ Click here to add a new product</a>
            </div>
            <?php else: ?>
            <div style="overflow-x: auto;">
                <table id="stockTable">
                    <thead>
                        <tr>
                            <th onclick="sortTable(0)">S.No ⇅</th>
                            <th onclick="sortTable(1)">Product Name ⇅</th>
                            <th onclick="sortTable(2)">Category ⇅</th>
                            <th onclick="sortTable(3)">Current Stock ⇅</th>
                            <th onclick="sortTable(4)">Reserved ⇅</th>
                            <th onclick="sortTable(5)">Available ⇅</th>
                            <th onclick="sortTable(6)">Unit ⇅</th>
                            <th onclick="sortTable(7)">Min Stock ⇅</th>
                            <th onclick="sortTable(8)">Purchase Rate ⇅</th>
                            <th onclick="sortTable(9)">Stock Value ⇅</th>
                            <th onclick="sortTable(10)">Status ⇅</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $sr_no = $start_record;
                        foreach ($products as $product):
                            $current_stock = $product['display_stock'] ?: 0;
                            $reserved_stock = $product['reserved_stock'] ?: 0;
                            $available_stock = $product['display_available'] ?: 0;
                            $min_stock = $product['minimum_stock'] ?: 0;
                            $purchase_rate = $product['purchase_rate'] ?: 0;
                            $stock_value = $current_stock * $purchase_rate;
                            
                            $row_class = 'interactive-row';
                            
                            
                            if ($available_stock <= 0) {
                                $row_class .= ' stock-out';
                                $stock_status = '📭 Out of Stock';
                                $stock_class = 'status-out';
                            } elseif ($available_stock <= $min_stock && $min_stock > 0) {
                                $row_class .= ' stock-low';
                                $stock_status = '⚠️ Low Stock';
                                $stock_class = 'status-low';
                            } else {
                                $row_class .= ' stock-good';
                                $stock_status = '📦 In Stock';
                                $stock_class = 'status-good';
                            }
                        ?>
                        <tr class="<?php echo trim($row_class); ?>" onclick="selectRow(this)">
                            <td class="center"><?php echo $sr_no++; ?></td>
                            <td>
                                <div>
                                    <strong><?php echo htmlspecialchars($product['product_name']); ?></strong>
                                    <?php if ($product['product_alias']): ?>
                                    <br><small
                                        style="color: #666;"><?php echo htmlspecialchars($product['product_alias']); ?></small>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($product['category_name'] ?: 'N/A'); ?></td>
                            <td class="center">
                                <span class="<?php echo $stock_class; ?>">
                                    <?php echo number_format($current_stock, 2); ?>
                                </span>
                            </td>
                            <td class="center"><?php echo number_format($reserved_stock, 2); ?></td>
                            <td class="center">
                                <span class="<?php echo $stock_class; ?>">
                                    <?php echo number_format($available_stock, 2); ?>
                                </span>
                            </td>
                            <td class="center">
                                <?php echo htmlspecialchars($product['unit_symbol'] ?: $product['unit_name'] ?: 'N/A'); ?>
                            </td>
                            <td class="center"><?php echo number_format($min_stock, 2); ?></td>
                            <td class="center">₹<?php echo number_format($purchase_rate, 2); ?></td>
                            <td class="center">₹<?php echo number_format($stock_value, 2); ?></td>
                            <td class="center">
                                <span class="status-<?php echo strtolower($product['status']); ?>">
                                    <?php echo htmlspecialchars($product['status']); ?>
                                </span>
                            </td>
                            <td class="center">
                                <div style="display: flex; gap: 0.25rem; justify-content: center; flex-wrap: wrap;">
                                    <button onclick="editProduct(<?php echo $product['id']; ?>)" class="btn btn-action"
                                        title="Edit Product" style="background: #f39c12; color: white;">✏️</button>
                                    <button onclick="adjustStock(<?php echo $product['id']; ?>)" class="btn btn-action"
                                        title="Adjust Stock" style="background: #9b59b6; color: white;">📊</button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

        <?php if ($total_pages > 1): ?>
        <div class="pagination-container">
            <div class="pagination-controls">
                <?php
                $start_page = max(1, $page - 2);
                $end_page = min($total_pages, $page + 2);
                
                if ($page <= 3) {
                    $end_page = min($total_pages, 5);
                }
                if ($page > $total_pages - 3) {
                    $start_page = max(1, $total_pages - 4);
                }
                ?>

                <?php if ($page > 1): ?>
                <button onclick="goToPage(1)" class="pagination-btn" title="First Page">⟪</button>
                <button onclick="goToPage(<?php echo $page - 1; ?>)" class="pagination-btn"
                    title="Previous Page">❮</button>
                <?php else: ?>
                <button class="pagination-btn disabled" disabled>⟪</button>
                <button class="pagination-btn disabled" disabled>❮</button>
                <?php endif; ?>

                <?php if ($start_page > 1): ?>
                <span class="pagination-ellipsis">...</span>
                <?php endif; ?>

                <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                <?php if ($i == $page): ?>
                <button class="pagination-btn active"><?php echo $i; ?></button>
                <?php else: ?>
                <button onclick="goToPage(<?php echo $i; ?>)" class="pagination-btn"><?php echo $i; ?></button>
                <?php endif; ?>
                <?php endfor; ?>

                <?php if ($end_page < $total_pages): ?>
                <span class="pagination-ellipsis">...</span>
                <?php endif; ?>

                <?php if ($page < $total_pages): ?>
                <button onclick="goToPage(<?php echo $page + 1; ?>)" class="pagination-btn" title="Next Page">❯</button>
                <button onclick="goToPage(<?php echo $total_pages; ?>)" class="pagination-btn"
                    title="Last Page">⟫</button>
                <?php else: ?>
                <button class="pagination-btn disabled" disabled>❯</button>
                <button class="pagination-btn disabled" disabled>⟫</button>
                <?php endif; ?>
            </div>

            <div class="page-jump">
                <label>Go to page:</label>
                <input type="number" id="pageJump" min="1" max="<?php echo $total_pages; ?>"
                    value="<?php echo $page; ?>" onchange="goToPage(this.value)" style="width: 60px;">
                <span>of <?php echo $total_pages; ?></span>
            </div>
        </div>
        <?php endif; ?>

        <div class="button-bar">
            <button onclick="window.location.href='product_add.php'" class="btn btn-primary">
                ➕ Add New Product
            </button>
            <button onclick="exportStock()" class="btn">
                📊 Export Stock
            </button>
            <button onclick="refreshData()" class="btn">
                🔄 Refresh
            </button>
        </div>

        <?php endif; ?>
    </div>

    <style>
.stock-out {
    background-color: #ffebee !important;
}

.stock-low {
    background-color: #fff3e0 !important;
}

.stock-good {
    background-color: #e8f5e8 !important;
}

.status-out {
    color: #d32f2f;
    font-weight: bold;
}

.status-low {
    color: #f57c00;
    font-weight: bold;
}

.status-good {
    color: #388e3c;
    font-weight: bold;
}

.summary-card {
    cursor: pointer;
    transition: transform 0.2s;
}

.summary-card:hover {
    transform: translateY(-2px);
}
    </style>

    <script>
function filterByStock(stockType) {
    document.getElementById('stock_filter').value = stockType;
    applyFilter();
}

function applyFilter() {
    document.getElementById('filterForm').submit();
}

function clearFilters() {
    window.location.href = 'stock-statement.php';
}

function refreshData() {
    location.reload();
}


function editProduct(id) {
    window.location.href = 'product_edit.php?id=' + id;
}

function adjustStock(id) {
    window.location.href = 'stock_adjustment.php?product_id=' + id;
}

function exportStock() {
    
    const currentUrl = new URL(window.location.href);
    const params = currentUrl.searchParams;

    
    let exportUrl = 'excel/export-stock-report.php?';

    
    if (params.get('category')) exportUrl += 'category=' + encodeURIComponent(params.get('category')) + '&';
    if (params.get('status')) exportUrl += 'status=' + encodeURIComponent(params.get('status')) + '&';
    if (params.get('stock_filter')) exportUrl += 'stock_filter=' + encodeURIComponent(params.get('stock_filter')) + '&';
    if (params.get('search')) exportUrl += 'search=' + encodeURIComponent(params.get('search')) + '&';

    
    exportUrl = exportUrl.replace(/&$/, '');

    
    window.location.href = exportUrl;
}

function goToPage(page) {
    const form = document.getElementById('filterForm');
    document.getElementById('hiddenPage').value = page;
    form.submit();
}

function selectRow(row) {
    document.querySelectorAll('tr').forEach(r => r.classList.remove('selected'));
    row.classList.add('selected');
}

let searchTimeout;

function debounceSearch() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(applyFilter, 500);
}


function sortTable(n) {
    var table, rows, switching, i, x, y, shouldSwitch, dir, switchcount = 0;
    table = document.getElementById("stockTable");
    switching = true;
    dir = "asc";

    while (switching) {
        switching = false;
        rows = table.rows;

        for (i = 1; i < (rows.length - 1); i++) {
            shouldSwitch = false;
            x = rows[i].getElementsByTagName("TD")[n];
            y = rows[i + 1].getElementsByTagName("TD")[n];

            let xValue = x.innerHTML.toLowerCase();
            let yValue = y.innerHTML.toLowerCase();


            if (!isNaN(parseFloat(xValue.replace(/[₹,]/g, ''))) && !isNaN(parseFloat(yValue.replace(/[₹,]/g, '')))) {
                xValue = parseFloat(xValue.replace(/[₹,]/g, ''));
                yValue = parseFloat(yValue.replace(/[₹,]/g, ''));
            }

            if (dir == "asc") {
                if (xValue > yValue) {
                    shouldSwitch = true;
                    break;
                }
            } else if (dir == "desc") {
                if (xValue < yValue) {
                    shouldSwitch = true;
                    break;
                }
            }
        }

        if (shouldSwitch) {
            rows[i].parentNode.insertBefore(rows[i + 1], rows[i]);
            switching = true;
            switchcount++;
        } else {
            if (switchcount == 0 && dir == "asc") {
                dir = "desc";
                switching = true;
            }
        }
    }
}
    </script>

    <?php include_once("./section/foot.php"); ?>