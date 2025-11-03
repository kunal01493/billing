<?php
include_once("./section/header.php");
include_once("./section/sidebar.php");
include_once("./section/navbar.php");
include_once('./includes/dbconfig.php');

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Search functionality
$search = isset($_GET['search']) ? mysqli_real_escape_string($con, $_GET['search']) : '';
$search_query = '';
if (!empty($search)) {
    $search_query = "WHERE (firstname LIKE '%$search%' OR lastname LIKE '%$search%' OR email LIKE '%$search%' OR mobile LIKE '%$search%' OR customer_code LIKE '%$search%' OR company_name LIKE '%$search%')";
}

// Get total records
$count_sql = "SELECT COUNT(*) as total FROM customers $search_query";
$count_result = mysqli_query($con, $count_sql);
$total_records = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_records / $limit);

// Get customers
$sql = "SELECT * FROM customers $search_query ORDER BY created_at DESC LIMIT $limit OFFSET $offset";
$result = mysqli_query($con, $sql);
?>

<div class="container-fluid py-4">
    <div class="col-md-12">
        <div class="card-header bg-light d-flex justify-content-between align-items-center">
            <h2><i class="fa fa-users"></i> Manage Customers</h2>
            <a href="add-customer.php" class="btn btn-primary">
                <i class="fa fa-plus"></i> Add New Customer
            </a>
        </div>
        
        <!-- Search Bar -->
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-6">
                    <form method="GET" class="d-flex">
                        <input type="text" class="form-control me-2" name="search" placeholder="Search customers..." value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit" class="btn btn-outline-primary">
                            <i class="fa fa-search"></i> Search
                        </button>
                        <?php if (!empty($search)): ?>
                            <a href="view_customers.php" class="btn btn-outline-secondary ms-2">
                                <i class="fa fa-times"></i> Clear
                            </a>
                        <?php endif; ?>
                    </form>
                </div>
                <div class="col-md-6 text-end">
                    <span class="text-muted">Total Customers: <?php echo $total_records; ?></span>
                </div>
            </div>

            <!-- Customers Table -->
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Sr#</th>
                            <th>Customer Code</th>
                            <th>Profile</th>
                            <th>Name</th>
                            <th>Mobile</th>
                            <th>Company</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if (mysqli_num_rows($result) > 0) {
                            $sr = $offset + 1;
                            while ($row = mysqli_fetch_assoc($result)) {
                                $status_class = $row['status'] == 'Enable' ? 'badge bg-success' : 'badge bg-danger';
                                ?>
                                <tr>
                                    <td><?php echo $sr++; ?></td>
                                    <td><strong><?php echo htmlspecialchars($row['customer_code']); ?></strong></td>
                                    <td>
                                        <?php if ($row['profile_image']): ?>
                                            <img src="uploads/customers/<?php echo htmlspecialchars($row['profile_image']); ?>" 
                                                 alt="Profile" class="rounded-circle" width="40" height="40">
                                        <?php else: ?>
                                            <div class="bg-secondary rounded-circle text-white d-flex align-items-center justify-content-center" 
                                                 style="width: 40px; height: 40px; font-size: 14px;">
                                                <?php echo strtoupper(substr($row['firstname'], 0, 1) . substr($row['lastname'], 0, 1)); ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($row['firstname'] . ' ' . $row['lastname']); ?></strong>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['mobile']); ?></td>
                                    <td><?php echo htmlspecialchars($row['company_name'] ?: 'N/A'); ?></td>
                                    <td><span class="<?php echo $status_class; ?>"><?php echo $row['status']; ?></span></td>
                                    <td>
                                        <small><?php echo date('d/m/Y', strtotime($row['created_at'])); ?></small>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="edit-customer.php?id=<?php echo $row['id']; ?>" 
                                               class="btn btn-warning btn-sm" title="Edit">
                                                <i class="fa fa-edit"></i>
                                            </a>
                                            <a href="process_customer.php?delete=1&id=<?php echo $row['id']; ?>" 
                                               class="btn btn-danger btn-sm" title="Delete"
                                               onclick="return confirm('Are you sure you want to delete this customer?')">
                                                <i class="fa fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php
                            }
                        } else {
                            ?>
                            <tr>
                                <td colspan="11" class="text-center">
                                    <div class="py-4">
                                        <i class="fa fa-users fa-3x text-muted mb-3"></i>
                                        <h5 class="text-muted">No customers found</h5>
                                        <?php if (!empty($search)): ?>
                                            <p class="text-muted">Try adjusting your search criteria</p>
                                        <?php else: ?>
                                            <a href="add-customer.php" class="btn btn-primary">
                                                <i class="fa fa-plus"></i> Add First Customer
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php
                        }
                        ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <nav aria-label="Page navigation">
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo ($page - 1); ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">
                                    <i class="fa fa-chevron-left"></i> Previous
                                </a>
                            </li>
                        <?php endif; ?>

                        <?php
                        $start = max(1, $page - 2);
                        $end = min($total_pages, $page + 2);
                        
                        for ($i = $start; $i <= $end; $i++):
                        ?>
                            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                        <?php endfor; ?>

                        <?php if ($page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo ($page + 1); ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">
                                    Next <i class="fa fa-chevron-right"></i>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
include_once("./section/footer.php");
?>