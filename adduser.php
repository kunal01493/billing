<?php
include_once("./section/header.php");
include_once("./section/sidebar.php");
include_once("./section/navbar.php");
?>

<div class="container-fluid py-4">
    <div class="col-md-12">
        <div class="card-header bg-light">
            <h2>Add New User</h2>
        </div>
        <div class="card-body">
            <form id="addUserForm" method="POST" action="process_user.php" enctype="multipart/form-data">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">First Name *</label>
                        <input type="text" class="form-control" name="firstname" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Last Name *</label>
                        <input type="text" class="form-control" name="lastname" required>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Username *</label>
                        <input type="text" class="form-control" name="username" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Email *</label>
                        <input type="email" class="form-control" name="email" required>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Mobile *</label>
                        <input type="text" class="form-control" name="mobile" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Password *</label>
                        <input type="password" class="form-control" name="password" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Address *</label>
                    <textarea class="form-control" name="address" rows="3" required></textarea>
                </div>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">State *</label>
                        <input type="text" class="form-control" name="state_name" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">City *</label>
                        <input type="text" class="form-control" name="city_name" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Pincode *</label>
                        <input type="text" class="form-control" name="pincode" required>
                    </div>
                </div><br>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Level *</label>
                        <select class="form-select" name="level" required>
                            <option value="">Select Level</option>
                            <option value="admin">Admin</option>
                            <option value="editor">Editor</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Status *</label>
                        <select class="form-select" name="status" required>
                            <option value="">Select Status</option>
                            <option value="Enable">Enable</option>
                            <option value="Disable">Disable</option>
                        </select>
                    </div>
                </div><br>
                <div class="row">
                    <div class="col-md-6 mb-4">
                        <label class="form-label">Profile Image</label>
                        <input type="file" class="form-control" name="image" accept="image/*">
                    </div>
                </div>
                <div class="text-center mt-4">
                    <button type="submit" name="submit" class="btn btn-primary btn-lg px-5 me-3">Submit</button>
                    <button type="button" class="btn btn-danger btn-lg px-5" onclick="window.location.href='users.php'">Cancel</button>
                </div>
            </form>
        </div>
    </div>

</div>

<?php
include_once("./section/footer.php");
?>