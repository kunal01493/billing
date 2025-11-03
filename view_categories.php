<?php
include_once("./includes/dbconfig.php");
include_once("./section/hading.php");

$under_category_filter = isset($_GET['under_category']) ? $_GET['under_category'] : 'all';
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';

$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = isset($_GET['per_page']) && is_numeric($_GET['per_page']) ? (int)$_GET['per_page'] : 10;
$records_per_page = max(5, min(100, $records_per_page));
$offset = ($page - 1) * $records_per_page;

$count_query = "SELECT COUNT(*) as total_count FROM categories WHERE 1=1";
$categories_query = "SELECT * FROM categories WHERE 1=1";

$params = [];
$types = "";
$filter_conditions = "";

if ($under_category_filter != 'all') {
    $filter_conditions .= " AND under_category = ?";
    $params[] = $under_category_filter;
    $types .= "s";
}

if ($status_filter != 'all') {
    $filter_conditions .= " AND status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if (!empty($search)) {
    $filter_conditions .= " AND category_name LIKE ?";
    $params[] = "%$search%";
    $types .= "s";
}

$count_query .= $filter_conditions;
$categories_query .= $filter_conditions;
$categories_query .= " ORDER BY category_name LIMIT ? OFFSET ?";

$pagination_params = $params;
$pagination_params[] = $records_per_page;
$pagination_params[] = $offset;
$pagination_types = $types . "ii";

$categories = [];
$total_records = 0;
$total_pages = 0;

$table_check = mysqli_query($con, "SHOW TABLES LIKE 'categories'");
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
        $stmt = mysqli_prepare($con, $categories_query);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, $pagination_types, ...$pagination_params);
            mysqli_stmt_execute($stmt);
            $categories_result = mysqli_stmt_get_result($stmt);
            
            if ($categories_result) {
                while ($row = mysqli_fetch_assoc($categories_result)) {
                    $categories[] = $row;
                }
            }
            mysqli_stmt_close($stmt);
        }
    } else {
        $categories_query_with_pagination = "SELECT * FROM categories ORDER BY category_name LIMIT $records_per_page OFFSET $offset";
        $categories_result = mysqli_query($con, $categories_query_with_pagination);
        if ($categories_result) {
            while ($row = mysqli_fetch_assoc($categories_result)) {
                $categories[] = $row;
            }
        }
    }
}

$stats_query = "SELECT under_category, COUNT(*) as count FROM categories WHERE 1=1" . $filter_conditions . " GROUP BY under_category";
$primary_count = 0;
$secondary_count = 0;

if ($table_exists) {
    if (!empty($params)) {
        $stats_stmt = mysqli_prepare($con, $stats_query);
        if ($stats_stmt) {
            mysqli_stmt_bind_param($stats_stmt, $types, ...$params);
            mysqli_stmt_execute($stats_stmt);
            $stats_result = mysqli_stmt_get_result($stats_stmt);
            
            if ($stats_result) {
                while ($row = mysqli_fetch_assoc($stats_result)) {
                    if ($row['under_category'] == 'Primary') {
                        $primary_count = $row['count'];
                    } else {
                        $secondary_count = $row['count'];
                    }
                }
            }
            mysqli_stmt_close($stats_stmt);
        }
    } else {
        $stats_result = mysqli_query($con, $stats_query);
        if ($stats_result) {
            while ($row = mysqli_fetch_assoc($stats_result)) {
                if ($row['under_category'] == 'Primary') {
                    $primary_count = $row['count'];
                } else {
                    $secondary_count = $row['count'];
                }
            }
        }
    }
}

$start_record = $total_records > 0 ? $offset + 1 : 0;
$end_record = min($offset + $records_per_page, $total_records);
?>

<div class="header-container">
    <div class="header">
        <div class="breadcrumb">Masters → Category Management</div>
        <div class="title">Categories Dashboard</div>
    </div>
    <button class="close-btn" onclick="window.location.href='index.php'" title="Close">×</button>
</div>

<div class="container">
    <?php if (!$table_exists): ?>
    <div class="setup-notice">
        <strong>⚠️ Notice:</strong> Categories table not found. Please run the SQL setup script to create the required table structure.
    </div>
    <?php else: ?>
    
    <div class="summary-section">
        <div class="summary-card cash" onclick="filterByType('Primary')">
            <h4>🥤 Primary Categories</h4>
            <div class="amount"><?php echo $primary_count; ?> Categories</div>
        </div>
        <div class="summary-card bank" onclick="filterByType('Secondary')">
            <h4>🍎 Secondary Categories</h4>
            <div class="amount"><?php echo $secondary_count; ?> Categories</div>
        </div>
        <div class="summary-card fd">
            <h4>📊 Total Categories</h4>
            <div class="amount"><?php echo ($primary_count + $secondary_count); ?> Categories</div>
        </div>
        <div class="summary-card total">
            <h4>✅ Active</h4>
            <div class="amount"><?php echo $total_records; ?> Categories</div>
        </div>
    </div>

    <div class="filter-section">
        <form method="GET" action="" id="filterForm">
            <input type="hidden" name="page" value="1" id="hiddenPage">
            <div class="filter-row">
                <div class="filter-group">
                    <label for="under_category">📊 Type:</label>
                    <select name="under_category" id="under_category" onchange="applyFilter()">
                        <option value="all" <?php echo ($under_category_filter == 'all') ? 'selected' : ''; ?>>All Types</option>
                        <option value="Primary" <?php echo ($under_category_filter == 'Primary') ? 'selected' : ''; ?>>🥤 Primary</option>
                        <option value="Secondary" <?php echo ($under_category_filter == 'Secondary') ? 'selected' : ''; ?>>🍎 Secondary</option>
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
                    <input type="text" name="search" id="search" placeholder="Search categories..." 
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
        <?php if (empty($categories)): ?>
        <div class="no-data">
            <p>📋 No categories found matching your criteria.</p>
            <a href="category_add.php">➕ Click here to add a new category</a>
        </div>
        <?php else: ?>
        <div style="overflow-x: auto;">
            <table id="categoriesTable">
                <thead>
                    <tr>
                        <th onclick="sortTable(0)">S.No ⇅</th>
                        <th onclick="sortTable(1)">Category Name ⇅</th>
                        <th onclick="sortTable(2)">Under Category ⇅</th>
                        <th onclick="sortTable(3)">Status ⇅</th>
                        <th onclick="sortTable(4)">Created ⇅</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sr_no = $start_record;
                    foreach ($categories as $category):
                        $row_class = 'interactive-row';
                        
                        if (strtolower($category['under_category']) == 'primary') {
                            $row_class .= ' account-type-savings';
                            $type_icon = '🥤';
                        } else {
                            $row_class .= ' account-type-current';
                            $type_icon = '🍎';
                        }
                    ?>
                    <tr class="<?php echo trim($row_class); ?>" onclick="selectRow(this)">
                        <td class="center"><?php echo $sr_no++; ?></td>
                        <td><?php echo htmlspecialchars($category['category_name']); ?></td>
                        <td class="center"><?php echo $type_icon . ' ' . htmlspecialchars($category['under_category']); ?></td>
                        <td class="center">
                            <span class="status-<?php echo strtolower($category['status']); ?>">
                                <?php echo htmlspecialchars($category['status']); ?>
                            </span>
                        </td>
                        <td class="center"><?php echo date('d/m/Y', strtotime($category['created_at'])); ?></td>
                        <td class="center">
                            <div style="display: flex; gap: 0.25rem; justify-content: center; flex-wrap: wrap;">
                                <button onclick="editCategory(<?php echo $category['id']; ?>)" class="btn btn-action" title="Edit Category" style="background: #f39c12; color: white;">✏️</button>
                                <button onclick="deleteCategory(<?php echo $category['id']; ?>)" class="btn btn-action" title="Delete Category" style="background: #e74c3c; color: white;">🗑️</button>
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
        <button onclick="window.location.href='category_add.php'" class="btn btn-primary">
            ➕ Add Category
        </button>
        <button onclick="refreshData()" class="btn">
            🔄 Refresh
        </button>
    </div>

    <?php endif; ?>
</div>

<script>
function filterByType(type) {
    document.getElementById('under_category').value = type;
    applyFilter();
}

function applyFilter() {
    document.getElementById('filterForm').submit();
}

function clearFilters() {
    window.location.href = 'view_categories.php';
}

function refreshData() {
    location.reload();
}

function editCategory(id) {
    window.location.href = 'category_edit.php?id=' + id;
}

function deleteCategory(id) {
    if (confirm('Are you sure you want to delete this category?')) {
        window.location.href = 'action/process_category.php?action=delete&id=' + id;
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