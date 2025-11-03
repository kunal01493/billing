 
        // JavaScript functions for button actions
        function viewReceipt(voucherNo) {
            // Redirect to receipt detail view
            window.location.href = 'receipt_detail.php?voucher_no=' + voucherNo;
        }

        function addReceipt() {
            window.location.href = 'add_receipt_voucher.php';
        }

        function editReceipt() {
            // Get selected receipt (you'll need to implement row selection)
            alert('Please select a receipt voucher to edit');
        }

        function deleteReceipt() {
            if (confirm('Are you sure you want to delete the selected receipt voucher?')) {
                // Implement delete functionality
                alert('Delete functionality to be implemented');
            }
        }

        function cancelVoucher() {
            if (confirm('Are you sure you want to cancel the selected voucher?')) {
                // Implement cancel functionality
                alert('Cancel voucher functionality to be implemented');
            }
        }

        function detailView() {
            // Show detailed view
            alert('Detail view functionality to be implemented');
        }

        function printReport() {
            window.print();
        }

        function exportData() {
            // Export to Excel/CSV
            alert('Export functionality to be implemented');
        }

        // Add row selection functionality
        let selectedRow = null;
        
        document.addEventListener('DOMContentLoaded', function() {
            const rows = document.querySelectorAll('tbody tr');
            rows.forEach(row => {
                if (row.cells.length > 1) { // Not the "no data" row
                    row.addEventListener('click', function(e) {
                        if (e.detail === 1) { // Single click for selection
                            // Remove previous selection
                            if (selectedRow) {
                                selectedRow.style.backgroundColor = '';
                            }
                            // Add selection to current row
                            selectedRow = this;
                            this.style.backgroundColor = '#cce5ff';
                        }
                    });
                    
                    row.addEventListener('dblclick', function(e) {
                        // Double click for view
                        const voucherNo = this.cells[1].textContent;
                        viewReceipt(voucherNo);
                    });
                }
            });
        });

        // Update edit and delete functions to work with selection
        function editReceipt() {
            if (selectedRow) {
                const voucherNo = selectedRow.cells[1].textContent;
                window.location.href = 'edit_receipt_voucher.php?voucher_no=' + voucherNo;
            } else {
                alert('Please select a receipt voucher to edit');
            }
        }

        function deleteReceipt() {
            if (selectedRow) {
                const voucherNo = selectedRow.cells[1].textContent;
                if (confirm('Are you sure you want to delete receipt voucher: ' + voucherNo + '?')) {
                    // Implement delete functionality
                    window.location.href = 'delete_receipt_voucher.php?voucher_no=' + voucherNo;
                }
            } else {
                alert('Please select a receipt voucher to delete');
            }
        }

        function cancelVoucher() {
            if (selectedRow) {
                const voucherNo = selectedRow.cells[1].textContent;
                const status = selectedRow.cells[6].textContent.trim();
                
                if (status === 'Cancelled') {
                    alert('This voucher is already cancelled.');
                    return;
                }
                
                if (confirm('Are you sure you want to cancel voucher: ' + voucherNo + '?')) {
                    window.location.href = 'cancel_receipt_voucher.php?voucher_no=' + voucherNo;
                }
            } else {
                alert('Please select a receipt voucher to cancel');
            }
        }

        // Auto-submit form when date changes (optional)
        document.querySelector('input[name="from_date"]').addEventListener('change', function() {
            // Uncomment below line if you want auto-submit on date change
            // this.form.submit();
        });

        document.querySelector('input[name="to_date"]').addEventListener('change', function() {
            // Uncomment below line if you want auto-submit on date change
            // this.form.submit();
        });
 
// Bank

let searchTimeout;
let sortDirection = {};

function applyFilter() {
    const filterBtn = document.getElementById('filterBtn');
    const btnText = filterBtn.querySelector('.btn-text');
    const loading = filterBtn.querySelector('.loading');
    
    btnText.style.display = 'none';
    loading.style.display = 'inline-block';
    
    setTimeout(() => {
        document.getElementById('filterForm').submit();
    }, 300);
}

function debounceSearch() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        applyFilter();
    }, 500);
}

function clearFilters() {
    document.getElementById('bank').value = 'all';
    document.getElementById('account_type').value = 'all';
    document.getElementById('status').value = 'all';
    document.getElementById('search').value = '';
    applyFilter();
}

function filterByType(type) {
    const typeMapping = {
        'Cash': 'Cash',
        'Bank': 'all',
        'Fixed Deposit': 'Fixed Deposit'
    };
    
    document.getElementById('account_type').value = typeMapping[type] || 'all';
    applyFilter();
}

function sortTable(columnIndex) {
    const table = document.getElementById('accountsTable');
    const tbody = table.getElementsByTagName('tbody')[0];
    const rows = Array.from(tbody.rows);
    
    const currentDirection = sortDirection[columnIndex] || 'asc';
    const newDirection = currentDirection === 'asc' ? 'desc' : 'asc';
    sortDirection[columnIndex] = newDirection;
    
    rows.sort((a, b) => {
        const aValue = a.cells[columnIndex].textContent.trim();
        const bValue = b.cells[columnIndex].textContent.trim();
        
        // Handle numeric columns
        if (columnIndex === 7 || columnIndex === 9) { // Balance or Transaction count
            const aNum = parseFloat(aValue.replace(/[₹,]/g, '')) || 0;
            const bNum = parseFloat(bValue.replace(/[₹,]/g, '')) || 0;
            return newDirection === 'asc' ? aNum - bNum : bNum - aNum;
        }
        
        // Handle text columns
        return newDirection === 'asc' 
            ? aValue.localeCompare(bValue)
            : bValue.localeCompare(aValue);
    });
    
    // Clear tbody and re-add sorted rows
    tbody.innerHTML = '';
    rows.forEach((row, index) => {
        row.cells[0].textContent = index + 1; // Update serial number
        tbody.appendChild(row);
    });
    
    // Update sort indicators
    document.querySelectorAll('th').forEach((th, index) => {
        if (index === columnIndex) {
            th.textContent = th.textContent.replace(/[⇅↑↓]/g, '') + (newDirection === 'asc' ? '↑' : '↓');
        } else {
            th.textContent = th.textContent.replace(/[↑↓]/g, '') + '⇅';
        }
    });
}

function selectRow(row) {
    // Remove previous selection
    document.querySelectorAll('tbody tr').forEach(tr => {
        tr.style.backgroundColor = '';
        tr.classList.remove('selected');
    });
    
    // Add selection to current row
    row.style.backgroundColor = 'rgba(52, 152, 219, 0.1)';
    row.classList.add('selected');
}

function viewAccount(accountId) {
    window.location.href = `bank_account_view.php?id=${accountId}`;
}

function editAccount(accountId) {
    window.location.href = `bank_account_edit.php?id=${accountId}`;
}

function viewTransactions(accountId) {
    window.location.href = `bank_transactions.php?ledger_id=${accountId}`;
}

function toggleStatus(accountId, currentStatus) {
    const newStatus = currentStatus === 'Enable' ? 'Disable' : 'Enable';
    const action = newStatus === 'Enable' ? 'activate' : 'deactivate';
    
    if (confirm(`Are you sure you want to ${action} this account?`)) {
        fetch('ajax/toggle_account_status.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                account_id: accountId,
                status: newStatus
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + (data.message || 'Failed to update status'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to update account status');
        });
    }
}

function exportAccounts() {
    const params = new URLSearchParams(window.location.search);
    params.set('export', 'excel');
    window.location.href = `${window.location.pathname}?${params.toString()}`;
}

function printReport() {
    window.print();
}

function refreshData() {
    const refreshBtn = event.target;
    const originalText = refreshBtn.textContent;
    refreshBtn.textContent = '🔄 Refreshing...';
    refreshBtn.disabled = true;
    
    setTimeout(() => {
        location.reload();
    }, 500);
}

// Initialize page
document.addEventListener('DOMContentLoaded', function() {
    // Add loading states
    const filterForm = document.getElementById('filterForm');
    if (filterForm) {
        filterForm.addEventListener('submit', function() {
            const submitBtn = document.querySelector('.btn-primary');
            submitBtn.style.opacity = '0.7';
            submitBtn.disabled = true;
        });
    }
    
    // Auto-focus search field if empty
    const searchField = document.getElementById('search');
    if (searchField && !searchField.value) {
        searchField.focus();
    }
    
    // Add keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        // Ctrl+F for search focus
        if (e.ctrlKey && e.key === 'f') {
            e.preventDefault();
            document.getElementById('search').focus();
        }
        
        // Ctrl+N for new account
        if (e.ctrlKey && e.key === 'n') {
            e.preventDefault();
            window.location.href = 'bank_account_add.php';
        }
        
        // Escape to clear search
        if (e.key === 'Escape') {
            document.getElementById('search').value = '';
            clearFilters();
        }
    });
});

// Print styles
window.addEventListener('beforeprint', function() {
    document.body.classList.add('printing');
});

window.addEventListener('afterprint', function() {
    document.body.classList.remove('printing');
});
