<?php 
include_once("./section/header.php"); 
include_once("./section/sidebar.php"); 
include_once("./section/navbar.php"); 
include_once("./includes/dbconfig.php"); 

// Pagination setup
$limit = 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// Search filter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$search_condition = "";
if (!empty($search)) {
    $search_safe = mysqli_real_escape_string($con, $search);
    $search_condition = "WHERE unit_name LIKE '%$search_safe%'";
}

// Total count
$total_query = "SELECT COUNT(*) as total FROM units $search_condition";
$total_result = mysqli_fetch_assoc(mysqli_query($con, $total_query));
$total_records = $total_result['total'];
$total_pages = ceil($total_records / $limit);

// Fetch paginated result
$query = "SELECT * FROM units $search_condition ORDER BY id DESC LIMIT $offset, $limit";
$result = mysqli_query($con, $query);
?>

<div class="container-fluid py-4">
    <div class="card-header bg-light d-flex justify-content-between align-items-center">
        <h2>Product Units</h2>
        <a href="add-unit.php" class="btn btn-primary">Add Unit</a>
    </div>

    <!-- Search Form -->
    <form method="GET" class="my-4">
        <div class="row g-2">
            <div class="col-md-4">
                <input type="text" name="search" class="form-control" placeholder="Search unit..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-dark px-4">Search</button>
            </div>
        </div>
    </form>

    <div class="card-body">
        <table class="table table-bordered">
            <thead class="table-dark text-center">
                <tr>
                    <th>#</th>
                    <th>Unit Name</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $i = $offset + 1;
                if (mysqli_num_rows($result) > 0):
                    while ($row = mysqli_fetch_assoc($result)):
                ?>
                <tr class="text-center">
                    <td><?= $i++ ?></td>
                    <td><?= htmlspecialchars($row['unit_name']) ?></td>
                    <td>
                        <?= $row['status'] == 'Enable' ? '<span class="badge bg-success">Enable</span>' : '<span class="badge bg-secondary">Disable</span>' ?>
                    </td>
                    <td>
                        <a href="edit-unit.php?id=<?= $row['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
                        <a href="process_unit.php?id=<?= $row['id'] ?>" onclick="return confirm('Are you sure you want to delete this unit?')" class="btn btn-danger btn-sm">Delete</a>
                    </td>
                </tr>
                <?php
                    endwhile;
                else:
                    echo '<tr><td colspan="4" class="text-center">No records found.</td></tr>';
                endif;
                ?>
            </tbody>
        </table>

        <!-- Pagination -->
        <nav class="mt-4">
            <ul class="pagination justify-content-center">
                <!-- Previous -->
                <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>">Previous</a>
                </li>

                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>

                <!-- Next -->
                <li class="page-item <?= ($page >= $total_pages) ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>">Next</a>
                </li>
            </ul>
        </nav>
    </div>
</div>

<?php include_once("./section/footer.php"); ?>
