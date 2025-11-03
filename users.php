<?php
include_once("./section/header.php");
include_once("./section/sidebar.php");
include_once("./section/navbar.php");
include_once("./includes/dbconfig.php");


$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;


$search = isset($_GET['search']) ? $_GET['search'] : '';
$search_condition = '';
if (!empty($search)) {
    $search_condition = "WHERE firstname LIKE '%$search%' OR lastname LIKE '%$search%' OR username LIKE '%$search%' OR mobile LIKE '%$search%' OR email LIKE '%$search%'";
}


$total_query = "SELECT COUNT(*) as total FROM users $search_condition";
$total_result = mysqli_fetch_assoc(mysqli_query($con, $total_query));
$total_users = $total_result['total'];
$total_pages = ceil($total_users / $limit);

$query = "SELECT * FROM users $search_condition ORDER BY id DESC LIMIT $offset, $limit";
$result = mysqli_query($con, $query);
?>

<div class="container-fluid py-4">
    <div class="col-md-12">
        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center border-bottom border-dark p-3 mb-3">
            <h2 class="mb-0">View Users</h2>
            <a href="add-user.php" class="btn btn-primary">Add New User</a>
        </div>

        <!-- Search Section -->
        <div class="mb-4">
            <form method="GET" class="d-flex align-items-center" style="gap: 15px;">
                <input type="text" class="form-control" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search user..." style="max-width: 300px;">
                <button type="submit" class="btn btn-primary px-4">Search</button>
            </form>
        </div>

        <!-- Table Section -->
        <div class="table-responsive">
            <table class="table table-bordered" style="background-color: #f8f9fa;">
                <thead style="background-color: #343a40; color: white;">
                    <tr class="text-center">
                        <th>#</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Mobile</th>
              
                        <th>Status</th>
                        <th>User Level</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody style="color: black;">
                    <?php 
                    $counter = $offset + 1;
                    while ($row = mysqli_fetch_assoc($result)): 
                    ?>
                        <tr class="text-center">
                            <td><?= $counter ?></td>
                            <td><?= htmlspecialchars($row['firstname'] . ' ' . $row['lastname']) ?></td>
                            <td><?= htmlspecialchars($row['email']) ?></td>
                            <td><?= htmlspecialchars($row['mobile']) ?></td>
                            <td>
                                <?php if ($row['status'] == 'active' || $row['status'] == 'enable'): ?>
                                    <span class="badge bg-success">Enable</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Disable</span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars(ucfirst($row['level'])) ?></td>
                            <td>
                                <a href="edit-user.php?id=<?= $row['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
                               <a href="process_user.php?id=<?= $row['id'] ?>"
                                    onclick="return confirm('Are you sure you want to delete this user?')"
                                    class="btn btn-sm btn-danger">
                                    Delete
                                </a>
                            </td>
                        </tr>
                    <?php 
                    $counter++;
                    endwhile; 
                    ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination Section -->
        <div class="d-flex justify-content-center mt-4">
            <nav aria-label="Page navigation">
                <ul class="pagination">
                    <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?= $page - 1 ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>">Previous</a>
                        </li>
                    <?php else: ?>
                        <li class="page-item disabled">
                            <span class="page-link">Previous</span>
                        </li>
                    <?php endif; ?>

                    <?php
                    
                    $start_page = max(1, $page - 2);
                    $end_page = min($total_pages, $page + 2);
                    
                    for ($i = $start_page; $i <= $end_page; $i++):
                    ?>
                        <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                            <a class="page-link" href="?page=<?= $i ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>

                    <?php if ($page < $total_pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?= $page + 1 ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>">Next</a>
                        </li>
                    <?php else: ?>
                        <li class="page-item disabled">
                            <span class="page-link">Next</span>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </div>
</div>

<?php include_once("./section/footer.php"); ?>