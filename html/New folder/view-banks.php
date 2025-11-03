<?php 
include_once("./section/header.php"); 
include_once("./section/sidebar.php"); 
include_once("./section/navbar.php"); 
include_once("./includes/dbconfig.php"); 

// Pagination setup
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Search filter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$search_query = "";
if (!empty($search)) {
    $search = mysqli_real_escape_string($con, $search);
    $search_query = "WHERE bank_name LIKE '%$search%' OR account_holder LIKE '%$search%' OR account_number LIKE '%$search%' OR branch LIKE '%$search%'";
}

// Total record count
$total_result = mysqli_query($con, "SELECT COUNT(*) as total FROM banks $search_query");
$total_row = mysqli_fetch_assoc($total_result);
$total_records = $total_row['total'];
$total_pages = ceil($total_records / $limit);

// Fetch paginated results
$query = "SELECT * FROM banks $search_query ORDER BY id DESC LIMIT $offset, $limit";
$result = mysqli_query($con, $query);
?>

<div class="container-fluid py-4">
    <div class="card-header bg-light d-flex justify-content-between align-items-center">
        <h2>Bank List</h2>
        <a href="add-bank.php" class="btn btn-primary">Add Bank</a>
    </div>

    <!-- Search Form -->
    <form method="GET" class="my-4">
        <div class="row g-2">
            <div class="col-md-4">
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" class="form-control"
                    placeholder="Search bank...">
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-dark px-5">Search</button>
            </div>
        </div>
    </form>

    <div class="card-body">
        <table class="table table-bordered">
            <thead class="table-dark text-center">
                <tr>
                    <th>#</th>
                    <th>Bank Name</th>
                    <th>Holder</th>
                    <th>Account Number</th>
                    <th>IFSC</th>
                    <th>Branch</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $i = $offset + 1;
                if (mysqli_num_rows($result) > 0) {
                    while ($row = mysqli_fetch_assoc($result)) {
                ?>
                <tr class="text-center">
                    <td><?= $i++ ?></td>
                    <td><?= htmlspecialchars($row['bank_name']) ?></td>
                    <td><?= htmlspecialchars($row['account_holder']) ?></td>
                    <td><?= htmlspecialchars($row['account_number']) ?></td>
                    <td><?= htmlspecialchars($row['ifsc_code']) ?></td>
                    <td><?= htmlspecialchars($row['branch']) ?></td>
                    <td>
                        <?= $row['status'] == 'Enable' ? '<span class="badge bg-success">Enable</span>' : '<span class="badge bg-secondary">Disable</span>' ?>
                    </td>
                    <td>
                        <a href="edit-bank.php?id=<?= $row['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
                        <a href="process_bank.php?id=<?= $row['id'] ?>"
                            onclick="return confirm('Are you sure you want to delete this bank?')"
                            class="btn btn-danger btn-sm">Delete</a>
                    </td>
                </tr>
                <?php 
                    }
                } else {
                    echo '<tr><td colspan="8" class="text-center">No records found.</td></tr>';
                }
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

                <?php
                for ($i = 1; $i <= $total_pages; $i++):
                ?>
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