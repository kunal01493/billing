<?php 
include_once("./includes/dbconfig.php");

include_once("./section/header.php");
include_once("./section/sidebar.php");
include_once("./section/navbar.php");

// Pagination Setup
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $limit;

// Total Records
$total_query = "SELECT COUNT(*) as total FROM products";
$total_result = mysqli_query($con, $total_query);
$total_row = mysqli_fetch_assoc($total_result);
$total_records = $total_row['total'];
$total_pages = ceil($total_records / $limit);

// Main Query with LIMIT
$query = "SELECT p.*, 
                pg.group_name, 
                pc.category_name, 
                u.unit_name 
         FROM products p
         LEFT JOIN product_groups pg ON p.product_group_id = pg.id
         LEFT JOIN product_categories pc ON p.product_category_id = pc.id
         LEFT JOIN units u ON p.unit_id = u.id
         ORDER BY p.id DESC
         LIMIT $start, $limit";

$result = mysqli_query($con, $query);
?>

<div class="container-fluid py-4">
    <div class="col-md-12">
        <div class="card-header bg-light d-flex justify-content-between align-items-center">
            <h2>Products Management</h2>
            <a href="add-product.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Add New Product
            </a>
        </div>
        <div class="card-body">
            <!-- Search and Filter -->
            <div class="row mb-3">
                <div class="col-md-4">
                    <input type="text" class="form-control" id="searchProduct" placeholder="Search products...">
                </div>
                <div class="col-md-2">
                    <button class="btn btn-primary" onclick="filterTable()">Search</button>
                </div>
            </div>

            <!-- Products Table -->
            <div class="table-responsive">
                <table class="table table-striped table-hover" id="productsTable">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Product Code</th>
                            <th>Product Name</th>
                            <th>HSN Code</th>
                            <th>Purchase Price</th>
                            <th>Selling Price</th>
                            <th>GST %</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if (mysqli_num_rows($result) > 0) {
                            while ($row = mysqli_fetch_assoc($result)) {
                                echo "<tr>";
                                echo "<td>{$row['id']}</td>";
                                echo "<td>{$row['product_code']}</td>";
                                echo "<td>{$row['product_name']}</td>";
                                echo "<td>{$row['hsn_code']}</td>";
                                echo "<td>₹" . number_format($row['purchase_price'], 2) . "</td>";
                                echo "<td>₹" . number_format($row['selling_price'], 2) . "</td>";
                                echo "<td>{$row['gst_percentage']}%</td>";

                                $status_class = $row['status'] == 'Enable' ? 'badge bg-success' : 'badge bg-danger';
                                echo "<td><span class='$status_class'>{$row['status']}</span></td>";

                                echo "<td>";
                                echo "<div class='d-flex gap-2'>";
                                echo "<a href='edit-product.php?id={$row['id']}' class='btn btn-sm btn-warning' title='Edit'>Edit</a>";
                                echo "<form method='POST' action='process_product.php' onsubmit='return confirm(\"Are you sure you want to delete this product?\")'>
                                        <input type='hidden' name='delete_id' value='{$row['id']}'>
                                        <button type='submit' name='delete' class='btn btn-sm btn-danger' title='Delete'>Delete</button>
                                      </form>";
                                echo "</div>";
                                echo "</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='12' class='text-center'>No products found</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <nav>
                <ul class="pagination justify-content-center">
                    <?php if ($page > 1): ?>
                        <li class="page-item"><a class="page-link" href="?page=<?php echo $page - 1; ?>">Previous</a></li>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?php if ($i == $page) echo 'active'; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>

                    <?php if ($page < $total_pages): ?>
                        <li class="page-item"><a class="page-link" href="?page=<?php echo $page + 1; ?>">Next</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </div>
</div>

<script>
function filterTable() {
    const searchValue = document.getElementById('searchProduct').value.toLowerCase();
    const table = document.getElementById('productsTable');
    const rows = table.getElementsByTagName('tr');

    for (let i = 1; i < rows.length; i++) {
        const row = rows[i];
        const productName = row.cells[2]?.textContent.toLowerCase() || '';
        const productCode = row.cells[1]?.textContent.toLowerCase() || '';
        const match = productName.includes(searchValue) || productCode.includes(searchValue);
        row.style.display = match ? '' : 'none';
    }
}
</script>

<?php include_once("./section/footer.php"); ?>
