<?php
include_once("./includes/dbconfig.php");
include_once("./section/hading.php");

$category_filter = isset($_GET['category']) ? $_GET['category'] : 'all';
$product_type_filter = isset($_GET['product_type']) ? $_GET['product_type'] : 'all';
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';

$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = isset($_GET['per_page']) && is_numeric($_GET['per_page']) ? (int)$_GET['per_page'] : 10;
$records_per_page = max(5, min(100, $records_per_page));
$offset = ($page - 1) * $records_per_page;

$count_query = "SELECT COUNT(*) as total_count FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                LEFT JOIN product_groups pg ON p.product_group_id = pg.id 
                LEFT JOIN units u ON p.unit_id = u.id 
                WHERE 1=1";

$products_query = "SELECT p.*, c.category_name, pg.group_name, u.unit_name, u.unit_symbol 
                   FROM products p 
                   LEFT JOIN categories c ON p.category_id = c.id 
                   LEFT JOIN product_groups pg ON p.product_group_id = pg.id 
                   LEFT JOIN units u ON p.unit_id = u.id 
                   WHERE 1=1";

$filter_conditions = "";
$where_conditions = array();

if ($category_filter != 'all') {
    $filter_conditions .= " AND p.category_id = '" . mysqli_real_escape_string($con, $category_filter) . "'";
}

if ($product_type_filter != 'all') {
    $filter_conditions .= " AND p.product_type = '" . mysqli_real_escape_string($con, $product_type_filter) . "'";
}

if ($status_filter != 'all') {
    $filter_conditions .= " AND p.status = '" . mysqli_real_escape_string($con, $status_filter) . "'";
}

if (!empty($search)) {
    $search_escaped = mysqli_real_escape_string($con, $search);
    $filter_conditions .= " AND (p.product_name LIKE '%$search_escaped%' OR p.product_alias LIKE '%$search_escaped%' OR p.hsn_sac_code LIKE '%$search_escaped%')";
}

$count_query .= $filter_conditions;
$products_query .= $filter_conditions;
$products_query .= " ORDER BY p.product_name LIMIT $records_per_page OFFSET $offset";

$products = array();
$total_records = 0;
$total_pages = 0;

$table_check = mysqli_query($con, "SHOW TABLES LIKE 'products'");
$table_exists = mysqli_num_rows($table_check) > 0;

if ($table_exists) {
    $count_result = mysqli_query($con, $count_query);
    if ($count_result) {
        $count_row = mysqli_fetch_assoc($count_result);
        $total_records = $count_row['total_count'];
    }

    $total_pages = ceil($total_records / $records_per_page);
    $page = max(1, min($page, $total_pages));

    $products_result = mysqli_query($con, $products_query);
    if ($products_result) {
        while ($row = mysqli_fetch_assoc($products_result)) {
            $products[] = $row;
        }
    }
}

$categories_query = "SELECT id, category_name FROM categories WHERE status = 'Enable'";
$categories_result = mysqli_query($con, $categories_query);
$categories = array();
if ($categories_result) {
    while ($row = mysqli_fetch_assoc($categories_result)) {
        $categories[] = $row;
    }
}

$stats_query = "SELECT product_type, COUNT(*) as count FROM products WHERE 1=1" . $filter_conditions . " GROUP BY product_type";
$goods_count = 0;
$services_count = 0;

if ($table_exists) {
    $stats_result = mysqli_query($con, $stats_query);
    if ($stats_result) {
        while ($row = mysqli_fetch_assoc($stats_result)) {
            if ($row['product_type'] == 'Goods') {
                $goods_count = $row['count'];
            } else {
                $services_count = $row['count'];
            }
        }
    }
}

$start_record = $total_records > 0 ? $offset + 1 : 0;
$end_record = min($offset + $records_per_page, $total_records);
?>

<div class="header-container">
    <div class="header">
        <div class="breadcrumb">Masters → Product Management</div>
        <div class="title">Products Dashboard</div>
    </div>
    <button class="close-btn" onclick="window.location.href='index.php'" title="Close">×</button>
</div>

<div class="container">
    <?php if (!$table_exists): ?>
    <div class="setup-notice">
        <strong>⚠️ Notice:</strong> Products table not found. Please run the SQL setup script to create the required table structure.
    </div>
    <?php else: ?>
    
    <div class="summary-section">
        <div class="summary-card cash" onclick="filterByType('Goods')">
            <h4>📦 Goods</h4>
            <div class="amount"><?php echo $goods_count; ?> Products</div>
        </div>
        <div class="summary-card bank" onclick="filterByType('Services')">
            <h4>🔧 Services</h4>
            <div class="amount"><?php echo $services_count; ?> Products</div>
        </div>
        <div class="summary-card fd">
            <h4>📊 Total Products</h4>
            <div class="amount"><?php echo ($goods_count + $services_count); ?> Products</div>
        </div>
        <div class="summary-card total">
            <h4>✅ Active</h4>
            <div class="amount"><?php echo $total_records; ?> Products</div>
        </div>
    </div>

    <div class="filter-section">
        <form method="GET" action="" id="filterForm">
            <input type="hidden" name="page" value="1" id="hiddenPage">
            <div class="filter-row">
                <div class="filter-group">
                    <label for="category">📂 Category:</label>
                    <select name="category" id="category" onchange="applyFilter()">
                        <option value="all" <?php echo ($category_filter == 'all') ? 'selected' : ''; ?>>All Categories</option>
                        <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>" <?php echo ($category_filter == $category['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($category['category_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="product_type">📦 Type:</label>
                    <select name="product_type" id="product_type" onchange="applyFilter()">
                        <option value="all" <?php echo ($product_type_filter == 'all') ? 'selected' : ''; ?>>All Types</option>
                        <option value="Goods" <?php echo ($product_type_filter == 'Goods') ? 'selected' : ''; ?>>📦 Goods</option>
                        <option value="Services" <?php echo ($product_type_filter == 'Services') ? 'selected' : ''; ?>>🔧 Services</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="status">📊 Status:</label>
                    <select name="status" id="status" onchange="applyFilter()">
                        <option value="all" <?php echo ($status_filter == 'all') ? 'selected' : ''; ?>>All Status</option>
                        <option value="Enable" <?php echo ($status_filter == 'Enable') ? 'selected' : ''; ?>>✅ Active</option>
                        <option value="Disable" <?php echo ($status_filter == 'Disable') ? 'selected' : ''; ?>>❌ Inactive</option>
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
            Showing <?php echo $start_record; ?> to <?php echo $end_record; ?> of <?php echo $total_records; ?> entries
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
            <table id="productsTable">
                <thead>
                    <tr>
                        <th onclick="sortTable(0)">S.No ⇅</th>
                        <th>Image</th>
                        <th onclick="sortTable(2)">Product Name ⇅</th>
                        <th onclick="sortTable(3)">Category ⇅</th>
                        <th onclick="sortTable(4)">Type ⇅</th>
                        <th onclick="sortTable(5)">Unit ⇅</th>
                        <th onclick="sortTable(6)">Sale Rate ⇅</th>
                        <th onclick="sortTable(7)">Stock ⇅</th>
                        <th onclick="sortTable(8)">Status ⇅</th>
                        <th onclick="sortTable(9)">Created ⇅</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sr_no = $start_record;
                    foreach ($products as $product):
                        $row_class = 'interactive-row';
                        
                        if (strtolower($product['product_type']) == 'goods') {
                            $row_class .= ' account-type-savings';
                            $type_icon = '📦';
                        } else {
                            $row_class .= ' account-type-current';
                            $type_icon = '🔧';
                        }
                    ?>
                    <tr class="<?php echo trim($row_class); ?>" onclick="selectRow(this)">
                        <td class="center"><?php echo $sr_no++; ?></td>
                        <td class="center">
                            <?php if (!empty($product['product_image']) && file_exists('uploads/products/' . $product['product_image'])): ?>
                                <img src="uploads/products/<?php echo htmlspecialchars($product['product_image']); ?>" 
                                     alt="Product Image" style="width: 40px; height: 40px; border-radius: 4px; object-fit: cover;">
                            <?php else: ?>
                                <div style="width: 40px; height: 40px; background: #f0f0f0; border-radius: 4px; display: flex; align-items: center; justify-content: center; font-size: 18px;">📦</div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?php echo htmlspecialchars($product['product_name']); ?></strong>
                            <?php if (!empty($product['product_alias'])): ?>
                                <br><small style="color: #666;"><?php echo htmlspecialchars($product['product_alias']); ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($product['category_name'] ?: 'N/A'); ?></td>
                        <td class="center"><?php echo $type_icon . ' ' . htmlspecialchars($product['product_type']); ?></td>
                        <td class="center"><?php echo htmlspecialchars($product['unit_name'] . ' (' . $product['unit_symbol'] . ')' ?: 'N/A'); ?></td>
                        <td class="center">₹<?php echo number_format($product['sale_rate'], 2); ?></td>
                        <td class="center"><?php echo number_format($product['opening_stock'], 2); ?></td>
                        <td class="center">
                            <span class="status-<?php echo strtolower($product['status']); ?>">
                                <?php echo htmlspecialchars($product['status']); ?>
                            </span>
                        </td>
                        <td class="center"><?php echo date('d/m/Y', strtotime($product['created_at'])); ?></td>
                        <td class="center">
                            <div style="display: flex; gap: 0.25rem; justify-content: center; flex-wrap: wrap;">
                                <button onclick="editProduct(<?php echo $product['id']; ?>)" class="btn btn-action" title="Edit Product" style="background: #f39c12; color: white;">✏️</button>
                                <button onclick="deleteProduct(<?php echo $product['id']; ?>)" class="btn btn-action" title="Delete Product" style="background: #e74c3c; color: white;">🗑️</button>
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
                <button onclick="goToPage(<?php echo $page - 1; ?>)" class="pagination-btn" title="Previous Page">❮</button>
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
                <button onclick="goToPage(<?php echo $total_pages; ?>)" class="pagination-btn" title="Last Page">⟫</button>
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
            ➕ Add Product
        </button>
        <button onclick="refreshData()" class="btn">
            🔄 Refresh
        </button>
    </div>

    <?php endif; ?>
</div>

<script>
function filterByType(type) {
    document.getElementById('product_type').value = type;
    applyFilter();
}

function applyFilter() {
    document.getElementById('filterForm').submit();
}

function clearFilters() {
    window.location.href = 'view-products.php';
}

function refreshData() {
    location.reload();
}

function editProduct(id) {
    window.location.href = 'product_edit.php?id=' + id;
}

function deleteProduct(id) {
    if (confirm('Are you sure you want to delete this product?')) {
        window.location.href = 'action/product_process.php?action=delete&id=' + id;
    }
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
</script>

<?php include_once("./section/foot.php"); ?>