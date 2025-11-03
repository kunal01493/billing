<?php
include_once("./section/header.php");
include_once("./section/sidebar.php");
include_once("./section/navbar.php");
?>

<div class="container-fluid py-4">
    <div class="col-md-12">
        <div class="card-header bg-light">
            <h2><i class="fa fa-user-plus"></i> Add New Customer</h2>
        </div>
        <div class="card-body">
            <form id="addCustomerForm" method="POST" action="process_customer.php" enctype="multipart/form-data">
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
                        <label class="form-label">Email *</label>
                        <input type="email" class="form-control" name="email" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Mobile *</label>
                        <input type="text" class="form-control" name="mobile" required maxlength="15">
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
                        <input type="text" class="form-control" name="pincode" required maxlength="10">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Company Name</label>
                        <input type="text" class="form-control" name="company_name">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">GST Number</label>
                        <input type="text" class="form-control" name="gst_number" maxlength="20" placeholder="e.g., 24AAAAA0000A1Z5">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Status *</label>
                        <select class="form-select" name="status" required>
                            <option value="">Select Status</option>
                            <option value="Enable" selected>Enable</option>
                            <option value="Disable">Disable</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Profile Image</label>
                        <input type="file" class="form-control" name="profile_image" accept="image/*">
                    </div>
                </div>
                <div class="text-center mt-4">
                    <button type="submit" name="submit" class="btn btn-primary btn-lg px-5 me-3">
                        <i class="fa fa-save"></i> Submit
                    </button>
                    <button type="button" class="btn btn-danger btn-lg px-5" onclick="window.location.href='view-customer.php'">
                        <i class="fa fa-times"></i> Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Form validation
document.getElementById('addCustomerForm').addEventListener('submit', function(e) {
    const mobile = document.querySelector('input[name="mobile"]').value;
    const gstNumber = document.querySelector('input[name="gst_number"]').value;
    
    // Mobile number validation
    if (!/^\d{10}$/.test(mobile)) {
        alert('Please enter a valid 10-digit mobile number');
        e.preventDefault();
        return false;
    }
    
    // GST number validation (if provided)
    if (gstNumber && !/^\d{2}[A-Z]{5}\d{4}[A-Z]{1}[A-Z\d]{1}[Z]{1}[A-Z\d]{1}$/.test(gstNumber)) {
        alert('Please enter a valid GST number format');
        e.preventDefault();
        return false;
    }
});
</script>

<?php
include_once("./section/footer.php");
?>