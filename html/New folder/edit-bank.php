<?php
include_once("./includes/dbconfig.php");
$id = intval($_GET['id']);
$data = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM banks WHERE id = $id"));
?>

<?php include_once("./section/header.php"); include_once("./section/sidebar.php"); include_once("./section/navbar.php"); ?>

<div class="container-fluid py-4">
    <div class="col-md-12">
        <div class="card-header bg-light">
            <h2>Edit Bank</h2>
        </div>
        <div class="card-body">
            <form method="post" action="process_bank.php">
                <input type="hidden" name="id" value="<?= $data['id'] ?>">
                <div class="mb-3">
                    <label class="form-label">Bank Name</label>
                    <input type="text" name="bank_name" class="form-control" value="<?= $data['bank_name'] ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Account Holder</label>
                    <input type="text" name="account_holder" class="form-control" value="<?= $data['account_holder'] ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Account Number</label>
                    <input type="text" name="account_number" class="form-control" value="<?= $data['account_number'] ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">IFSC Code</label>
                    <input type="text" name="ifsc_code" class="form-control" value="<?= $data['ifsc_code'] ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Branch</label>
                    <input type="text" name="branch" class="form-control" value="<?= $data['branch'] ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="Enable" <?= $data['status'] == 'Enable' ? 'selected' : '' ?>>Enable</option>
                        <option value="Disable" <?= $data['status'] == 'Disable' ? 'selected' : '' ?>>Disable</option>
                    </select>
                </div>
                <div class="text-center">
                    <button type="submit" name="update" class="btn btn-success">Update</button>
                    <a href="view-banks.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
<?php include_once("./section/footer.php"); ?>
