<?php 
include_once("./section/header.php");
 include_once("./section/sidebar.php"); 
 include_once("./section/navbar.php"); 
 ?>

<div class="container-fluid py-4">
    <div class="col-md-12">
        <div class="card-header bg-light">
            <h2>Add Bank Account</h2>
        </div>
        <div class="card-body">
            <form method="post" action="process_bank.php">
                <div class="mb-3">
                    <label class="form-label">Bank Name *</label>
                    <input type="text" class="form-control" name="bank_name" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Account Holder *</label>
                    <input type="text" class="form-control" name="account_holder" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Account Number *</label>
                    <input type="text" class="form-control" name="account_number" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">IFSC Code *</label>
                    <input type="text" class="form-control" name="ifsc_code" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Branch *</label>
                    <input type="text" class="form-control" name="branch" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Status *</label>
                    <select name="status" class="form-select" required>
                        <option value="Enable">Enable</option>
                        <option value="Disable">Disable</option>
                    </select>
                </div>
                <div class="text-center">
                    <button type="submit" name="submit" class="btn btn-success">Save</button>
                    <a href="view-banks.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
<?php include_once("./section/footer.php"); ?>
