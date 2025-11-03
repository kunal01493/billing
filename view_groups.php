<?php
include_once("./includes/dbconfig.php");
include_once("./section/hading.php");


$group_type_filter = isset($_GET['group_type']) ? $_GET['group_type'] : 'all';
$parent_group_filter = isset($_GET['parent_group']) ? $_GET['parent_group'] : 'all';
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';


$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = isset($_GET['per_page']) && is_numeric($_GET['per_page']) ? (int)$_GET['per_page'] : 10;
$records_per_page = max(5, min(100, $records_per_page)); 
$offset = ($page - 1) * $records_per_page;


$parent_groups_query = "SELECT id, group_name FROM groups WHERE parent_group_id IS NULL AND status = 'Enable' ORDER BY group_name";
$parent_groups_result = mysqli_query($con, $parent_groups_query);


$count_query = "SELECT COUNT(*) as total_count
    FROM groups g1
    LEFT JOIN groups g2 ON g1.parent_group_id = g2.id
    WHERE 1=1";


$groups_query = "SELECT 
    g1.id,
    g1.group_name,
    g1.group_code,
    g1.parent_group_id,
    g1.group_type,
    g1.status,
    g1.created_at,
    g1.updated_at,
    g2.group_name as parent_group_name,
    (SELECT COUNT(*) FROM groups g3 WHERE g3.parent_group_id = g1.id) as child_count,
    (SELECT COUNT(*) FROM ledgers l WHERE l.group_id = g1.id) as ledger_count
    FROM groups g1
    LEFT JOIN groups g2 ON g1.parent_group_id = g2.id
    WHERE 1=1";

$params = [];
$types = "";


$filter_conditions = "";
if ($group_type_filter != 'all') {
    $filter_conditions .= " AND g1.group_type = ?";
    $params[] = $group_type_filter;
    $types .= "s";
}

if ($parent_group_filter != 'all') {
    if ($parent_group_filter == 'none') {
        $filter_conditions .= " AND g1.parent_group_id IS NULL";
    } else {
        $filter_conditions .= " AND g1.parent_group_id = ?";
        $params[] = $parent_group_filter;
        $types .= "i";
    }
}

if ($status_filter != 'all') {
    $filter_conditions .= " AND g1.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if (!empty($search)) {
    $filter_conditions .= " AND (g1.group_name LIKE ? OR g1.group_code LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "ss";
}


$count_query .= $filter_conditions;
$groups_query .= $filter_conditions;


$groups_query .= " ORDER BY g1.group_type, g2.group_name, g1.group_name LIMIT ? OFFSET ?";
$pagination_params = $params;
$pagination_params[] = $records_per_page;
$pagination_params[] = $offset;
$pagination_types = $types . "ii";


$groups = [];
$total_records = 0;
$total_pages = 0;


$table_check = mysqli_query($con, "SHOW TABLES LIKE 'groups'");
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
        
        $groups_query_with_pagination = "SELECT 
            g1.id,
            g1.group_name,
            g1.group_code,
            g1.parent_group_id,
            g1.group_type,
            g1.status,
            g1.created_at,
            g1.updated_at,
            g2.group_name as parent_group_name,
            (SELECT COUNT(*) FROM groups g3 WHERE g3.parent_group_id = g1.id) as child_count,
            (SELECT COUNT(*) FROM ledgers l WHERE l.group_id = g1.id) as ledger_count
            FROM groups g1
            LEFT JOIN groups g2 ON g1.parent_group_id = g2.id
            ORDER BY g1.group_type, g2.group_name, g1.group_name 
            LIMIT $records_per_page OFFSET $offset";
        
        $groups_result = mysqli_query($con, $groups_query_with_pagination);
        if ($groups_result) {
            while ($row = mysqli_fetch_assoc($groups_result)) {
                $groups[] = $row;
            }
        }
    }
}


$stats_query = "SELECT 
    group_type, 
    COUNT(*) as count 
    FROM groups g1 
    WHERE 1=1" . $filter_conditions . "
    GROUP BY group_type";

$asset_count = 0;
$liability_count = 0;
$income_count = 0;
$expense_count = 0;

if ($table_exists) {
    if (!empty($params)) {
        $stats_stmt = mysqli_prepare($con, $stats_query);
        if ($stats_stmt) {
            mysqli_stmt_bind_param($stats_stmt, $types, ...$params);
            mysqli_stmt_execute($stats_stmt);
            $stats_result = mysqli_stmt_get_result($stats_stmt);
            
            if ($stats_result) {
                while ($row = mysqli_fetch_assoc($stats_result)) {
                    switch ($row['group_type']) {
                        case 'Asset':
                            $asset_count = $row['count'];
                            break;
                        case 'Liability':
                            $liability_count = $row['count'];
                            break;
                        case 'Income':
                            $income_count = $row['count'];
                            break;
                        case 'Expense':
                            $expense_count = $row['count'];
                            break;
                    }
                }
            }
            mysqli_stmt_close($stats_stmt);
        }
    } else {
        $stats_result = mysqli_query($con, $stats_query);
        if ($stats_result) {
            while ($row = mysqli_fetch_assoc($stats_result)) {
                switch ($row['group_type']) {
                    case 'Asset':
                        $asset_count = $row['count'];
                        break;
                    case 'Liability':
                        $liability_count = $row['count'];
                        break;
                    case 'Income':
                        $income_count = $row['count'];
                        break;
                    case 'Expense':
                        $expense_count = $row['count'];
                        break;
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
        <div class="breadcrumb">Masters → Group Management</div>
        <div class="title">Account Groups Dashboard</div>
    </div>
    <button class="close-btn" onclick="window.location.href='index.php'" title="Close">×</button>
</div>

<div class="container">
    <?php if (!$table_exists): ?>
    <div class="setup-notice">
        <strong>⚠️ Notice:</strong> Groups table not found. Please run the SQL setup script to create the required table structure.
    </div>
    <?php else: ?>
    
    <!-- Enhanced Compact Summary Cards -->
    <div class="summary-section">
        <div class="summary-card cash" onclick="filterByType('Asset')">
            <h4>🏢 Assets</h4>
            <div class="amount"><?php echo $asset_count; ?> Groups</div>
        </div>
        <div class="summary-card bank" onclick="filterByType('Liability')">
            <h4>💳 Liabilities</h4>
            <div class="amount"><?php echo $liability_count; ?> Groups</div>
        </div>
        <div class="summary-card fd" onclick="filterByType('Income')">
            <h4>📈 Income</h4>
            <div class="amount"><?php echo $income_count; ?> Groups</div>
        </div>
        <div class="summary-card total" onclick="filterByType('Expense')">
            <h4>📉 Expenses</h4>
            <div class="amount"><?php echo $expense_count; ?> Groups</div>
        </div>
    </div>

    <!-- Enhanced Compact Filter Section -->
    <div class="filter-section">
        <form method="GET" action="" id="filterForm">
            <input type="hidden" name="page" value="1" id="hiddenPage">
            <div class="filter-row">
                <div class="filter-group">
                    <label for="group_type">📊 Type:</label>
                    <select name="group_type" id="group_type" onchange="applyFilter()">
                        <option value="all" <?php echo ($group_type_filter == 'all') ? 'selected' : ''; ?>>All Types</option>
                        <option value="Asset" <?php echo ($group_type_filter == 'Asset') ? 'selected' : ''; ?>>🏢 Asset</option>
                        <option value="Liability" <?php echo ($group_type_filter == 'Liability') ? 'selected' : ''; ?>>💳 Liability</option>
                        <option value="Income" <?php echo ($group_type_filter == 'Income') ? 'selected' : ''; ?>>📈 Income</option>
                        <option value="Expense" <?php echo ($group_type_filter == 'Expense') ? 'selected' : ''; ?>>📉 Expense</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="parent_group">🌳 Parent:</label>
                    <select name="parent_group" id="parent_group" onchange="applyFilter()">
                        <option value="all" <?php echo ($parent_group_filter == 'all') ? 'selected' : ''; ?>>All Groups</option>
                        <option value="none" <?php echo ($parent_group_filter == 'none') ? 'selected' : ''; ?>>Root Groups</option>
                        <?php
                        if ($parent_groups_result && mysqli_num_rows($parent_groups_result) > 0) {
                            mysqli_data_seek($parent_groups_result, 0);
                            while ($parent_group = mysqli_fetch_assoc($parent_groups_result)) {
                                $selected = ($parent_group_filter == $parent_group['id']) ? 'selected' : '';
                                echo "<option value='{$parent_group['id']}' $selected>{$parent_group['group_name']}</option>";
                            }
                        }
                        ?>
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

    <!-- Pagination Info -->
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

    <!-- Enhanced Compact Groups Table -->
    <div class="table-container">
        <?php if (empty($groups)): ?>
        <div class="no-data">
            <p>📋 No groups found matching your criteria.</p>
            <a href="group_add.php">➕ Click here to add a new group</a>
        </div>
        <?php else: ?>
        <div style="overflow-x: auto;">
            <table id="groupsTable">
                <thead>
                    <tr>
                        <th onclick="sortTable(0)">S.No ⇅</th>
                        <th onclick="sortTable(1)">Group Name ⇅</th>
                        <th onclick="sortTable(2)">Code ⇅</th>
                        <th onclick="sortTable(3)">Parent Group ⇅</th>
                        <th onclick="sortTable(4)">Type ⇅</th>
                        <th onclick="sortTable(5)">Status ⇅</th>
                        <th onclick="sortTable(6)">Sub-Groups ⇅</th>
                        <th onclick="sortTable(7)">Ledgers ⇅</th>
                        <th onclick="sortTable(8)">Created ⇅</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sr_no = $start_record;
                    foreach ($groups as $group):
                        $row_class = 'interactive-row';
                        
                        switch (strtolower($group['group_type'])) {
                            case 'asset':
                                $row_class .= ' account-type-savings';
                                $type_icon = '🏢';
                                break;
                            case 'liability':
                                $row_class .= ' account-type-current';
                                $type_icon = '💳';
                                break;
                            case 'income':
                                $row_class .= ' account-type-fd';
                                $type_icon = '📈';
                                break;
                            case 'expense':
                                $row_class .= ' account-type-cc';
                                $type_icon = '📉';
                                break;
                            default:
                                $type_icon = '📊';
                        }
                    ?>
                    <tr class="<?php echo trim($row_class); ?>" onclick="selectRow(this)">
                        <td class="center"><?php echo $sr_no++; ?></td>
                        <td>
                            <?php 
                            if ($group['parent_group_id']) {
                                echo '<span style="margin-left: 20px;">└─ </span>';
                            }
                            echo htmlspecialchars($group['group_name']);
                            ?>
                        </td>
                        <td class="center"><?php echo htmlspecialchars($group['group_code'] ?: 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($group['parent_group_name'] ?: 'Root Group'); ?></td>
                        <td class="center"><?php echo $type_icon . ' ' . htmlspecialchars($group['group_type']); ?></td>
                        <td class="center">
                            <span class="status-<?php echo strtolower($group['status']); ?>">
                                <?php echo htmlspecialchars($group['status']); ?>
                            </span>
                        </td>
                        <td class="center">
                            <?php 
                            if ($group['child_count'] > 0) {
                                echo '<span style="color: #3498db; font-weight: bold;">' . $group['child_count'] . '</span>';
                            } else {
                                echo '<span style="opacity: 0.5;">0</span>';
                            }
                            ?>
                        </td>
                        <td class="center">
                            <?php 
                            if ($group['ledger_count'] > 0) {
                                echo '<span style="color: #27ae60; font-weight: bold;">' . $group['ledger_count'] . '</span>';
                            } else {
                                echo '<span style="opacity: 0.5;">0</span>';
                            }
                            ?>
                        </td>
                        <td class="center"><?php echo date('d/m/Y', strtotime($group['created_at'])); ?></td>
                        <td class="center">
                            <div style="display: flex; gap: 0.25rem; justify-content: center; flex-wrap: wrap;">
                                <button onclick="editGroup(<?php echo $group['id']; ?>)" class="btn btn-action" title="Edit Group" style="background: #f39c12; color: white;">✏️</button>
                                <?php if ($group['child_count'] == 0 && $group['ledger_count'] == 0): ?>
                                <button onclick="deleteGroup(<?php echo $group['id']; ?>)" class="btn btn-action" title="Delete Group" style="background: #e74c3c; color: white;">🗑️</button>
                                <?php else: ?>
                                <button onclick="toggleStatus(<?php echo $group['id']; ?>, '<?php echo $group['status']; ?>')" class="btn btn-action" title="Toggle Status" style="background: #9b59b6; color: white;">🔄</button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- Pagination Controls -->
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
            
            <!-- First page and Previous buttons -->
            <?php if ($page > 1): ?>
                <button onclick="goToPage(1)" class="pagination-btn" title="First Page">⟪</button>
                <button onclick="goToPage(<?php echo $page - 1; ?>)" class="pagination-btn" title="Previous Page">❮</button>
            <?php else: ?>
                <button class="pagination-btn disabled" disabled>⟪</button>
                <button class="pagination-btn disabled" disabled>❮</button>
            <?php endif; ?>

            <!-- Show ellipsis if start_page > 1 -->
            <?php if ($start_page > 1): ?>
                <span class="pagination-ellipsis">...</span>
            <?php endif; ?>

            <!-- Page number buttons -->
            <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                <?php if ($i == $page): ?>
                    <button class="pagination-btn active"><?php echo $i; ?></button>
                <?php else: ?>
                    <button onclick="goToPage(<?php echo $i; ?>)" class="pagination-btn"><?php echo $i; ?></button>
                <?php endif; ?>
            <?php endfor; ?>

            <!-- Show ellipsis if end_page < total_pages -->
            <?php if ($end_page < $total_pages): ?>
                <span class="pagination-ellipsis">...</span>
            <?php endif; ?>

            <!-- Next and Last page buttons -->
            <?php if ($page < $total_pages): ?>
                <button onclick="goToPage(<?php echo $page + 1; ?>)" class="pagination-btn" title="Next Page">❯</button>
                <button onclick="goToPage(<?php echo $total_pages; ?>)" class="pagination-btn" title="Last Page">⟫</button>
            <?php else: ?>
                <button class="pagination-btn disabled" disabled>❯</button>
                <button class="pagination-btn disabled" disabled>⟫</button>
            <?php endif; ?>
        </div>
        
        <!-- Quick page jump -->
        <div class="page-jump">
            <label>Go to page:</label>
            <input type="number" id="pageJump" min="1" max="<?php echo $total_pages; ?>" 
                   value="<?php echo $page; ?>" onchange="goToPage(this.value)" style="width: 60px;">
            <span>of <?php echo $total_pages; ?></span>
        </div>
    </div>
    <?php endif; ?>

    <!-- Enhanced Compact Action Buttons -->
    <div class="button-bar">
        <button onclick="window.location.href='group_add.php'" class="btn btn-primary">
            ➕ Add New Group
        </button>
        <button onclick="refreshData()" class="btn">
            🔄 Refresh
        </button>
    </div>

    <?php endif; ?>
</div>
<script>
function editGroup(groupId) {
    window.location.href = 'group_edit.php?id=' + groupId;
}

function deleteGroup(groupId) {
    if (confirm('Are you sure you want to delete this group? This action cannot be undone.')) {
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = 'action/process-group.php';
        
        var actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'delete';
        
        var groupIdInput = document.createElement('input');
        groupIdInput.type = 'hidden';
        groupIdInput.name = 'group_id';
        groupIdInput.value = groupId;
        
        form.appendChild(actionInput);
        form.appendChild(groupIdInput);
        document.body.appendChild(form);
        form.submit();
    }
}

function toggleStatus(groupId, currentStatus) {
    var statusText = (currentStatus === 'Enable') ? 'Disable' : 'Enable';
    var message = 'Are you sure you want to change this group status to ' + statusText + '?';
    
    if (confirm(message)) {
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = 'action/process-group.php';
        
        var actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'toggle_status';
        
        var groupIdInput = document.createElement('input');
        groupIdInput.type = 'hidden';
        groupIdInput.name = 'group_id';
        groupIdInput.value = groupId;
        
        var statusInput = document.createElement('input');
        statusInput.type = 'hidden';
        statusInput.name = 'current_status';
        statusInput.value = currentStatus;
        
        form.appendChild(actionInput);
        form.appendChild(groupIdInput);
        form.appendChild(statusInput);
        document.body.appendChild(form);
        form.submit();
    }
}
  
</script>

<?php include_once("./section/foot.php"); ?>