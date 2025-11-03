<?php
include_once("./section/header.php");
include_once("./section/sidebar.php");
include_once("./section/navbar.php");
include("./includes/dbconfig.php");

if (!isset($_GET['id'])) {
    echo "<script>alert('Ledger ID missing'); window.location.href='view-ledgers.php';</script>";
    exit;
}

$id = intval($_GET['id']);
$stmt = $con->prepare("SELECT * FROM ledgers WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    echo "<script>alert('Ledger not found'); window.location.href='view-ledgers.php';</script>";
    exit;
}

$ledger = $result->fetch_assoc();
$groups = mysqli_query($con, "SELECT * FROM groups ORDER BY group_name");
?>

<div class="container-fluid py-4">
    <div class="col-md-12">
        <div class="card-header bg-light">
            <h4><i class="fa fa-edit"></i> Edit Ledger</h4>
        </div>
        <div class="card-body">
            <form action="process_ledger.php" method="post">
                <input type="hidden" name="id" value="<?= $ledger['id'] ?>">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Ledger Name *</label>
                        <input type="text" name="ledger_name" class="form-control" value="<?= htmlspecialchars($ledger['ledger_name']) ?>" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Select Group *</label>
                        <select name="group_id" class="form-select" required>
                            <option value="">-- Select Group --</option>
                            <?php while ($row = mysqli_fetch_assoc($groups)) { ?>
                                <option value="<?= $row['id'] ?>" <?= $row['id'] == $ledger['group_id'] ? 'selected' : '' ?>>
                                    <?= $row['group_name'] ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Opening Balance</label>
                        <input type="number" step="0.01" name="opening_balance" class="form-control" value="<?= $ledger['opening_balance'] ?>">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label">Type *</label>
                        <select name="type" class="form-select" required>
                            <option value="Dr" <?= $ledger['type'] == 'Dr' ? 'selected' : '' ?>>Debit (Dr)</option>
                            <option value="Cr" <?= $ledger['type'] == 'Cr' ? 'selected' : '' ?>>Credit (Cr)</option>
                        </select>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="Enable" <?= $ledger['status'] == 'Enable' ? 'selected' : '' ?>>Enable</option>
                            <option value="Disable" <?= $ledger['status'] == 'Disable' ? 'selected' : '' ?>>Disable</option>
                        </select>
                    </div>
                </div>
                <div class="text-center mt-4">
                    <button type="submit" name="update" class="btn btn-primary btn-lg px-5 me-3">Update</button>
                    <a href="view-ledgers.php" class="btn btn-danger btn-lg px-5">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include_once("./section/footer.php"); ?>
