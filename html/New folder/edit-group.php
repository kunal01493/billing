<?php
include_once("./section/header.php");
include_once("./section/sidebar.php");
include_once("./section/navbar.php");
include_once("./includes/dbconfig.php");

// Get the group ID
if (!isset($_GET['id'])) {
    echo "<script>alert('Group ID missing'); window.location.href='view-group.php';</script>";
    exit;
}

$id = intval($_GET['id']);
$stmt = $con->prepare("SELECT * FROM groups WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    echo "<script>alert('Group not found'); window.location.href='view-group.php';</script>";
    exit;
}

$group = $result->fetch_assoc();
?>

<div class="container-fluid py-4">
    <!-- Edit Group Form -->
    <div class="col-md-12">
        <div class="card-header bg-light">
            <h2>Edit Group</h2>
        </div>
        <div class="card-body">
            <form method="post" action="process_group.php">
                <input type="hidden" name="id" value="<?= $group['id'] ?>">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Group Name *</label>
                        <input type="text" class="form-control" name="group_name" value="<?= htmlspecialchars($group['group_name']) ?>" required>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label">Nature *</label>
                        <select class="form-select" name="nature" required>
                            <option value="">Select Nature</option>
                            <option value="Assets" <?= $group['nature'] == 'Assets' ? 'selected' : '' ?>>Assets</option>
                            <option value="Liabilities" <?= $group['nature'] == 'Liabilities' ? 'selected' : '' ?>>Liabilities</option>
                            <option value="Income" <?= $group['nature'] == 'Income' ? 'selected' : '' ?>>Income</option>
                            <option value="Expenses" <?= $group['nature'] == 'Expenses' ? 'selected' : '' ?>>Expenses</option>
                        </select>
                    </div>
                </div>
                <div class="text-center mt-4">
                    <button type="submit" name="update" class="btn btn-primary btn-lg px-5 me-3">Update</button>
                    <button type="button" class="btn btn-danger btn-lg px-5" onclick="window.location.href='view-groups.php'">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
include_once("./section/footer.php");
?>
