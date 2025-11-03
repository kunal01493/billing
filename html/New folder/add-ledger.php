<?php
include_once("./section/header.php");
include_once("./section/sidebar.php");
include_once("./section/navbar.php");
include("./includes/dbconfig.php");

$groups = mysqli_query($con, "SELECT * FROM groups ORDER BY group_name");
?>

<div class="container-fluid py-4">
    <div class="col-md-12">
        <div class="card-header bg-light">
            <h2>Add New Ledger</h2>
        </div>
        <div class="card-body">
            <form action="process_ledger.php" method="post">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Ledger Name *</label>
                        <input type="text" name="ledger_name" class="form-control" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Select Group *</label>
                        <select name="group_id" class="form-select" required>
                            <option value="">-- Select Group --</option>
                            <?php while ($row = mysqli_fetch_assoc($groups)) { ?>
                                <option value="<?= $row['id'] ?>"><?= $row['group_name'] ?></option>
                            <?php } ?>
                        </select>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Opening Balance</label>
                        <input type="number" step="0.01" name="opening_balance" class="form-control" value="0">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Dr/Cr *</label>
                        <select name="type" class="form-select" required>
                            <option value="">-- Select Type --</option>
                            <option value="Dr">Debit (Dr)</option>
                            <option value="Cr">Credit (Cr)</option>
                        </select>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-2 mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="Enable" selected>Enable</option>
                            <option value="Disable">Disable</option>
                        </select>
                    </div>
                </div>
                <div class="text-center mt-4">
                    <button type="submit" name="submit" class="btn btn-primary btn-lg px-5 me-3">Submit</button>
                    <a href="view-ledgers.php" class="btn btn-danger btn-lg px-5">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include_once("./section/footer.php"); ?>
