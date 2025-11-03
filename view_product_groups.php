<?php
include_once("./includes/dbconfig.php");
include_once("./section/hading.php");

$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';

$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = isset($_GET['per_page']) && is_numeric($_GET['per_page']) ? (int)$_GET['per_page'] : 10;
$records_per_page = max(5, min(100, $records_per_page));
$offset = ($page - 1) * $records_per_page;

$count_query = "SELECT COUNT(*) as total_count FROM product_groups WHERE 1=1";
$groups_query = "SELECT * FROM product_groups WHERE 1=1";

$params = [];
$types = "";

$filter_conditions = "";
if ($status_filter != 'all') {
    $filter_conditions .= " AND status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if (!empty($search)) {
    $filter_conditions .= " AND group_name LIKE ?";
    $params[] = "%$search%";
    $types .= "s";
}

$count_query .= $filter_conditions;
$groups_query .= $filter_conditions;

$groups_query .= " ORDER BY group_name LIMIT ? OFFSET ?";
$pagination_params = $params;
$pagination_params[] = $records_per_page;
$pagination_params[] = $offset;
$pagination_types = $types . "ii";

$groups = [];
$total_records = 0;
$total_pages = 0;

$table_check = mysqli_query($con, "SHOW TABLES LIKE 'product_groups'");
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
        $stmt = mysqli_prepare($con, $groups_query);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, $pagination_types, ...$pagination_params);
            mysqli_stmt_execute($stmt);
            $groups_result = mysqli_stmt_get_result($stmt);
            
            if ($groups_result) {
                while ($row = mysqli_fetch_assoc($groups_result)) {
                    $groups[] = $row;
                }
            }
            mysqli_stmt_close($stmt);
        }
    } else {
        $groups_query_with_pagination = "SELECT * FROM product_groups ORDER BY group_name LIMIT $records_per_page OFFSET $offset";
        $groups_result = mysqli_query($con, $groups_query_with_pagination);
        if ($groups_result) {
            while ($row = mysqli_fetch_assoc($groups_result)) {
                $groups[] = $row;
            }
        }
    }
}

$stats_query = "SELECT COUNT(*) as total_groups FROM product_groups WHERE 1=1" . $filter_conditions;
$total_groups = 0;

if ($table_exists) {
    if (!empty($params)) {
        $stats_stmt = mysqli_prepare($con, $stats_query);
        if ($stats_stmt) {
            mysqli_stmt_bind_param($stats_stmt, $types, ...$params);
            mysqli_stmt_execute($stats_stmt);
            $stats_result = mysqli_stmt_get_result($stats_stmt);
            if ($stats_result) {
                $stats_row = mysqli_fetch_assoc($stats_result);
                $total_groups = $stats_row['total_groups'];
            }
            mysqli_stmt_close($stats_stmt);
        }
    } else {
        $stats_result = mysqli_query($con, $stats_query);
        if ($stats_result) {
            $stats_row = mysqli_fetch_assoc($stats_result);
            $total_groups = $stats_row['total_groups'];
        }
    }
}

$start_record = $total_records > 0 ? $offset + 1 : 0;
$end_record = min($offset + $records_per_page, $total_records);
?>

<div class="header-container">
    <div class="header">
        <div class="breadcrumb">Masters → Product Group Management</div>
        <div class="title">Product Groups Dashboard</div>
    </div>
    <button class="close-btn" onclick="window.location.href='index.php'" title="Close">×</button>
</div>

<div class="container">
    <?php if (!$table_exists): ?>
    <div class="setup-notice">
        <strong>⚠️ Notice:</strong> Product Groups table not found. Please run the SQL setup script to create the required table structure.
    </div>
    <?php else: ?>
    
    <div class="summary-section">
        <div class="summary-card total">
            <h4>📦 Total Groups</h4>
            <div class="amount"><?php echo $total_groups; ?> Groups</div>
        </div>
    </div>

    <div class="filter-section">
        <form method="GET" action="" id="filterForm">
            <input type="hidden" name="page" value="1" id="hiddenPage">
            <div class="filter-row">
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
                    <input type="text" name="search" id="search" placeholder="Search groups..." 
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
        <?php if (empty($groups)): ?>
        <div class="no-data">
            <p>📋 No product groups found matching your criteria.</p>
            <a href="add-p-groups.php">➕ Click here to add a new product group</a>
        </div>
        <?php else: ?>
        <div style="overflow-x: auto;">
            <table id="groupsTable">
                <thead>
                    <tr>
                        <th onclick="sortTable(0)">S.No ⇅</th>
                        <th onclick="sortTable(1)">Group Name ⇅</th>
                        <th onclick="sortTable(2)">Status ⇅</th>
                        <th onclick="sortTable(3)">Created ⇅</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sr_no = $start_record;
                    foreach ($groups as $group):
                    ?>
                    <tr class="interactive-row" onclick="selectRow(this)">
                        <td class="center"><?php echo $sr_no++; ?></td>
                        <td><?php echo htmlspecialchars($group['group_name']); ?></td>
                        <td class="center">
                            <span class="status-<?php echo strtolower($group['status']); ?>">
                                <?php echo htmlspecialchars($group['status']); ?>
                            </span>
                        </td>
                        <td class="center"><?php echo date('d/m/Y', strtotime($group['created_at'])); ?></td>
                        <td class="center">
                            <div style="display: flex; gap: 0.25rem; justify-content: center; flex-wrap: wrap;">
                                <button onclick="editGroup(<?php echo $group['id']; ?>)" class="btn btn-action" title="Edit Group" style="background: #f39c12; color: white;">✏️</button>
                                <button onclick="deleteGroup(<?php echo $group['id']; ?>)" class="btn btn-action" title="Delete Group" style="background: #e74c3c; color: white;">🗑️</button>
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
        <button onclick="window.location.href='add_product_groups.php'" class="btn btn-primary" name="addpgroup">
            ➕ Add New Product Group
        </button>
        <button onclick="refreshData()" class="btn">
            🔄 Refresh
        </button>
    </div>

    <?php endif; ?>
</div>

<script>
function applyFilter() {
    document.getElementById('filterForm').submit();
}

function clearFilters() {
    window.location.href = 'edit_product_groups.php';
}

let searchTimeout;
function debounceSearch() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(function() {
        document.getElementById('filterForm').submit();
    }, 500);
}

function goToPage(pageNum) {
    document.getElementById('hiddenPage').value = pageNum;
    document.getElementById('filterForm').submit();
}

function refreshData() {
    window.location.reload();
}

function editGroup(id) {
    window.location.href = 'edit_product_groups.php?id=' + id;
}

function deleteGroup(id) {
    if (confirm('Are you sure you want to delete this product group?')) {
        window.location.href = 'action/process_product_groups.php?action=delete&id=' + id;
    }
}

function selectRow(row) {
    document.querySelectorAll('tr').forEach(r => r.classList.remove('selected'));
    row.classList.add('selected');
}

function sortTable(n) {
    var table, rows, switching, i, x, y, shouldSwitch, dir, switchcount = 0;
    table = document.getElementById("groupsTable");
    switching = true;
    dir = "asc";
    
    while (switching) {
        switching = false;
        rows = table.rows;
        
        for (i = 1; i < (rows.length - 1); i++) {
            shouldSwitch = false;
            x = rows[i].getElementsByTagName("TD")[n];
            y = rows[i + 1].getElementsByTagName("TD")[n];
            
            if (dir == "asc") {
                if (x.innerHTML.toLowerCase() > y.innerHTML.toLowerCase()) {
                    shouldSwitch = true;
                    break;
                }
            } else if (dir == "desc") {
                if (x.innerHTML.toLowerCase() < y.innerHTML.toLowerCase()) {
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