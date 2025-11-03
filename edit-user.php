<?php
include_once("./section/header.php");
include_once("./section/sidebar.php");
include_once("./section/navbar.php");
include_once("./includes/dbconfig.php");

if (!isset($_GET['id'])) {
    die("User ID is missing.");
}

$id = $_GET['id'];
$query = mysqli_query($con, "SELECT * FROM users WHERE id = '$id'");
$user = mysqli_fetch_assoc($query);

if (!$user) {
    die("User not found.");
}
?>

<div class="container-fluid py-4">
    <div class="col-md-12">
        <div class="card-header bg-light">
            <h2>Update User</h2>
        </div>
        <div class="card-body">
            <form id="updateUserForm" method="POST" action="process_user.php" enctype="multipart/form-data">
                <input type="hidden" name="id" value="<?= $user['id'] ?>">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">First Name *</label>
                        <input type="text" class="form-control" name="firstname" value="<?= $user['firstname'] ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Last Name *</label>
                        <input type="text" class="form-control" name="lastname" value="<?= $user['lastname'] ?>" required>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Username *</label>
                        <input type="text" class="form-control" name="username" value="<?= $user['username'] ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Email *</label>
                        <input type="email" class="form-control" name="email" value="<?= $user['email'] ?>" required>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Mobile *</label>
                        <input type="text" class="form-control" name="mobile" value="<?= $user['mobile'] ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" class="form-control" name="password" placeholder="Leave blank to keep current">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Address *</label>
                    <textarea class="form-control" name="address" rows="3" required><?= $user['address'] ?></textarea>
                </div>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">State *</label>
                        <input type="text" class="form-control" name="state_name" value="<?= $user['state_name'] ?>" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">City *</label>
                        <input type="text" class="form-control" name="city_name" value="<?= $user['city_name'] ?>" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Pincode *</label>
                        <input type="text" class="form-control" name="pincode" value="<?= $user['pincode'] ?>" required>
                    </div>
                </div><br>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Level *</label>
                        <select class="form-select" name="level" required>
                            <option value="">Select Level</option>
                            <option value="admin" <?= $user['level'] == 'admin' ? 'selected' : '' ?>>Admin</option>
                            <option value="editor" <?= $user['level'] == 'editor' ? 'selected' : '' ?>>Editor</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Status *</label>
                        <select class="form-select" name="status" required>
                            <option value="">Select Status</option>
                            <option value="Enable" <?= $user['status'] == 'Enable' ? 'selected' : '' ?>>Enable</option>
                            <option value="Disable" <?= $user['status'] == 'Disable' ? 'selected' : '' ?>>Disable</option>
                        </select>
                    </div>
                </div><br>
                <div class="row">
                    <div class="col-md-6 mb-4">
                        <label class="form-label">Profile Image</label>
                        <input type="file" class="form-control" name="image" accept="image/*">
                        <?php if ($user['image']) : ?>
                            <img src="uploads/users/<?= $user['image'] ?>" alt="Profile Image" height="80" class="mt-2">
                        <?php endif; ?>
                    </div>
                </div>
                <div class="text-center mt-4">
                    <button type="submit" name="update" class="btn btn-success btn-lg px-5 me-3">Update</button>
                    <button type="button" class="btn btn-danger btn-lg px-5" onclick="window.location.href='users.php'">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include_once("./section/footer.php"); ?>
