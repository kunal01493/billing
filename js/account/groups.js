
// Pagination JavaScript functions
function goToPage(pageNumber) {
    if (pageNumber < 1 || pageNumber > <?php echo $total_pages; ?>) {
        return;
    }
    
    // Get current URL parameters
    const url = new URL(window.location);
    url.searchParams.set('page', pageNumber);
    
    // Navigate to new page
    window.location.href = url.toString();
}

// Update existing filter functions to reset page to 1
function applyFilter() {
    document.getElementById('hiddenPage').value = '1';
    document.getElementById('filterForm').submit();
}

function filterByType(type) {
    const url = new URL(window.location);
    url.searchParams.set('group_type', type);
    url.searchParams.set('page', '1');
    window.location.href = url.toString();
}

function clearFilters() {
    window.location.href = window.location.pathname;
}

function refreshData() {
    window.location.reload();
}

// Debounced search function
let searchTimeout;
function debounceSearch() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(function() {
        document.getElementById('hiddenPage').value// Complete the debounced search function
let searchTimeout;
function debounceSearch() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(function() {
        document.getElementById('hiddenPage').value = '1';
        document.getElementById('filterForm').submit();
    }, 500); // 500ms delay
}

// Table sorting function
function sortTable(columnIndex) {
    const table = document.getElementById('groupsTable');
    const tbody = table.tBodies[0];
    const rows = Array.from(tbody.rows);
    const isNumeric = columnIndex === 0 || columnIndex === 6 || columnIndex === 7; // S.No, Sub-Groups, Ledgers
    const isDate = columnIndex === 8; // Created column
    
    // Determine sort direction
    const currentDirection = table.getAttribute('data-sort-direction') || 'asc';
    const currentColumn = table.getAttribute('data-sort-column');
    const newDirection = (currentColumn == columnIndex && currentDirection === 'asc') ? 'desc' : 'asc';
    
    // Sort rows
    rows.sort((a, b) => {
        let aValue = a.cells[columnIndex].textContent.trim();
        let bValue = b.cells[columnIndex].textContent.trim();
        
        // Handle different data types
        if (isNumeric) {
            aValue = parseInt(aValue) || 0;
            bValue = parseInt(bValue) || 0;
            return newDirection === 'asc' ? aValue - bValue : bValue - aValue;
        } else if (isDate) {
            aValue = new Date(aValue.split('/').reverse().join('-'));
            bValue = new Date(bValue.split('/').reverse().join('-'));
            return newDirection === 'asc' ? aValue - bValue : bValue - aValue;
        } else {
            // String comparison
            aValue = aValue.toLowerCase();
            bValue = bValue.toLowerCase();
            if (newDirection === 'asc') {
                return aValue.localeCompare(bValue);
            } else {
                return bValue.localeCompare(aValue);
            }
        }
    });
    
    // Update table attributes
    table.setAttribute('data-sort-column', columnIndex);
    table.setAttribute('data-sort-direction', newDirection);
    
    // Re-append sorted rows
    rows.forEach(row => tbody.appendChild(row));
    
    // Update row numbers
    updateRowNumbers();
}

// Update row numbers after sorting
function updateRowNumbers() {
    const rows = document.querySelectorAll('#groupsTable tbody tr');
    const startRecord = <?php echo $start_record; ?>;
    rows.forEach((row, index) => {
        row.cells[0].textContent = startRecord + index;
    });
}

// Row selection function
function selectRow(row) {
    // Remove previous selection
    document.querySelectorAll('#groupsTable tbody tr').forEach(r => {
        r.classList.remove('selected-row');
    });
    
    // Add selection to current row
    row.classList.add('selected-row');
}

// Group management functions
function editGroup(groupId) {
    window.location.href = `group_edit.php?id=${groupId}`;
}

function deleteGroup(groupId) {
    if (confirm('Are you sure you want to delete this group? This action cannot be undone.')) {
        // You can implement AJAX delete or redirect to delete script
        window.location.href = `group_delete.php?id=${groupId}`;
    }
}

function toggleStatus(groupId, currentStatus) {
    const newStatus = currentStatus === 'Enable' ? 'Disable' : 'Enable';
    const action = newStatus === 'Enable' ? 'activate' : 'deactivate';
    
    if (confirm(`Are you sure you want to ${action} this group?`)) {
        // You can implement AJAX status toggle or redirect to toggle script
        window.location.href = `group_toggle_status.php?id=${groupId}&status=${newStatus}`;
    }
}

// Loading state for filter button
document.getElementById('filterForm').addEventListener('submit', function() {
    const filterBtn = document.getElementById('filterBtn');
    const btnText = filterBtn.querySelector('.btn-text');
    const loading = filterBtn.querySelector('.loading');
    
    btnText.style.display = 'none';
    loading.style.display = 'inline-block';
    filterBtn.disabled = true;
});

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Ctrl/Cmd + F for search focus
    if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
        e.preventDefault();
        document.getElementById('search').focus();
    }
    
    // Ctrl/Cmd + N for new group
    if ((e.ctrlKey || e.metaKey) && e.key === 'n') {
        e.preventDefault();
        window.location.href = 'group_add.php';
    }
    
    // F5 for refresh (allow default but also trigger our refresh)
    if (e.key === 'F5') {
        setTimeout(() => refreshData(), 100);
    }
});

// Auto-focus search input if there's a search term
if (document.getElementById('search').value.trim() !== '') {
    document.getElementById('search').focus();
}

// Initialize tooltips and other UI enhancements
document.addEventListener('DOMContentLoaded', function() {
    // Add hover effects to summary cards
    document.querySelectorAll('.summary-card').forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-2px)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
    
    // Add loading animation class
    const style = document.createElement('style');
    style.textContent = `
        .loading {
            display: inline-block;
            width: 12px;
            height: 12px;
            border: 2px solid #ffffff;
            border-radius: 50%;
            border-top-color: transparent;
            animation: spin 1s ease-in-out infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        .selected-row {
            background-color: #e3f2fd !important;
            border-left: 3px solid #2196f3;
        }
        
        .btn-action:hover {
            transform: scale(1.1);
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }
        
        .interactive-row:hover {
            background-color: #f8f9fa;
            cursor: pointer;
        }
        
        .status-enable {
            color: #28a745;
            font-weight: bold;
        }
        
        .status-disable {
            color: #dc3545;
            font-weight: bold;
        }
    `;
    document.head.appendChild(style);
});

// Performance optimization: Use event delegation for large tables
document.getElementById('groupsTable')?.addEventListener('click', function(e) {
    if (e.target.closest('tr') && e.target.closest('tbody')) {
        const row = e.target.closest('tr');
        if (!e.target.closest('button')) {
            selectRow(row);
        }
    }
});

// Export/Print functionality (optional)
function exportTable() {
    // Simple CSV export
    const table = document.getElementById('groupsTable');
    let csv = [];
    
    // Get headers
    const headers = Array.from(table.querySelectorAll('thead th')).map(th => 
        th.textContent.replace(' ⇅', '').trim()
    );
    csv.push(headers.join(','));
    
    // Get data rows
    const rows = Array.from(table.querySelectorAll('tbody tr'));
    rows.forEach(row => {
        const cells = Array.from(row.cells).map(cell => {
            let text = cell.textContent.trim();
            // Remove emoji icons for cleaner export
            text = text.replace(/[📊🏢💳📈📉✅❌✏️🗑️🔄]/g, '').trim();
            return `"${text}"`;
        });
        csv.push(cells.join(','));
    });
    
    // Download CSV
    const csvContent = csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.setAttribute('hidden', '');
    a.setAttribute('href', url);
    a.setAttribute('download', 'groups_export.csv');
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
}

// Print table
function printTable() {
    const printWindow = window.open('', '', 'height=600,width=800');
    const tableHTML = document.querySelector('.table-container').innerHTML;
    
    printWindow.document.write(`
        <html>
        <head>
            <title>Groups Report</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                table { width: 100%; border-collapse: collapse; }
                th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                th { background-color: #f2f2f2; font-weight: bold; }
                .center { text-align: center; }
                button { display: none; }
            </style>
        </head>
        <body>
            <h2>Account Groups Report</h2>
            <p>Generated on: ${new Date().toLocaleString()}</p>
            ${tableHTML}
        </body>
        </html>
    `);
    
    printWindow.document.close();
    printWindow.focus();
    printWindow.print();
}
