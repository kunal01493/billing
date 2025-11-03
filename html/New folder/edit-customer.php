<?php
include_once("./section/header.php");
include_once("./section/sidebar.php");
include_once("./section/navbar.php");
include("./includes/dbconfig.php");

if (!isset($_GET['id'])) {
    echo "No customer ID provided.";
    exit;
}

$customer_id = intval($_GET['id']);
$query = "SELECT * FROM customers WHERE id = $customer_id";
$result = mysqli_query($con, $query);

if (!$result || mysqli_num_rows($result) == 0) {
    echo "Customer not found.";
    exit;
}

$row = mysqli_fetch_assoc($result);
?>

<div class="container-fluid py-4">
    <div class="col-md-12">
        <div class="card-header bg-light">
            <h2><i class="fa fa-edit"></i> Update Customer</h2>
        </div>
        <div class="card-body">
            <form id="updateCustomerForm" method="post" action="process_customer.php" enctype="multipart/form-data">
                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">First Name *</label>
                        <input type="text" class="form-control" name="firstname" required value="<?php echo $row['firstname']; ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Last Name *</label>
                        <input type="text" class="form-control" name="lastname" required value="<?php echo $row['lastname']; ?>">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Email *</label>
                        <input type="email" class="form-control" name="email" required value="<?php echo $row['email']; ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Mobile *</label>
                        <input type="text" class="form-control" name="mobile" required maxlength="15" value="<?php echo $row['mobile']; ?>">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Address *</label>
                    <textarea class="form-control" name="address" rows="3" required><?php echo $row['address']; ?></textarea>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">State *</label>
                        <input type="text" class="form-control" name="state_name" required value="<?php echo $row['state_name']; ?>">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">City *</label>
                        <input type="text" class="form-control" name="city_name" required value="<?php echo $row['city_name']; ?>">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Pincode *</label>
                        <input type="text" class="form-control" name="pincode" required maxlength="10" value="<?php echo $row['pincode']; ?>">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Company Name</label>
                        <input type="text" class="form-control" name="company_name" value="<?php echo $row['company_name']; ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">GST Number</label>
                        <input type="text" class="form-control" name="gst_number" maxlength="20" value="<?php echo $row['gst_number']; ?>">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Status *</label>
                        <select class="form-select" name="status" required>
                            <option value="Enable" <?php if($row['status'] == 'Enable') echo 'selected'; ?>>Enable</option>
                            <option value="Disable" <?php if($row['status'] == 'Disable') echo 'selected'; ?>>Disable</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Profile Image</label>
                        <input type="file" class="form-control" name="profile_image" accept="image/*">
                        <?php if ($row['profile_image']) : ?>
                            <img src="<?php echo $row['profile_image']; ?>" width="100" class="mt-2">
                        <?php endif; ?>
                    </div>
                </div>

                <div class="text-center mt-4">
                    <button type="submit" name="update" class="btn btn-success btn-lg px-5 me-3">
                        <i class="fa fa-save"></i> Update
                    </button>
                    <a href="view-customer.php" class="btn btn-danger btn-lg px-5">
                        <i class="fa fa-times"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include_once("./section/footer.php"); ?>
