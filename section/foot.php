
<style>
    .footer {
        display: flex;
        justify-content: center;
        align-items: center;
        height: 60px;
        text-align: center;
    }
</style>
<div class="container-fluid">
    <div class="footer">
        <p>Copyright © 2025 Designed by Mahi Billing Software. All rights reserved.
        </p>
    </div>
</div>

<script>
 function goToPage(pageNum) {
    if (pageNum >= 1 && pageNum <= <?php echo $total_pages; ?>) {
        document.getElementById('hiddenPage').value = pageNum;
        document.getElementById('filterForm').submit();
    }
}

// Jump to specific page
function jumpToPage() {
    const pageInput = document.getElementById('pageJump');
    const pageNum = parseInt(pageInput.value);
    if (pageNum >= 1 && pageNum <= <?php echo $total_pages; ?>) {
        goToPage(pageNum);
    } else {
        alert('Please enter a valid page number between 1 and <?php echo $total_pages; ?>');
        pageInput.focus();
    }
}

</script>

<script src="js/transcation.js"></script>
<script src="js/account/groups.js"></script>
<script src="js/account/ledgers.js"></script>
</body>

</html>