<?php
include_once("./section/header.php");
include_once("./section/sidebar.php");
include_once("./section/navbar.php");
?>

<div class="container-fluid py-4">
    <!-- Add New Group Form -->
    <div class="col-md-12">
        <div class="card-header bg-light">
            <h2>Add New Group</h2>
        </div>
        <div class="card-body">
            <form method="post" action="process_group.php">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Group Name *</label>
                        <input type="text" class="form-control" name="group_name" required>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label">Nature *</label>
                        <select class="form-select" name="nature" required>
                            <option value="">Select Nature</option>
                            <option value="Assets">Assets</option>
                            <option value="Liabilities">Liabilities</option>
                            <option value="Income">Income</option>
                            <option value="Expenses">Expenses</option>
                        </select>
                    </div>
                </div>
                <div class="text-center mt-4">
                    <button type="submit" name="submit" class="btn btn-primary btn-lg px-5 me-3">Submit</button>
                    <button type="button" class="btn btn-danger btn-lg px-5" onclick="window.location.href='view-group.php'">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
include_once("./section/footer.php");
?>