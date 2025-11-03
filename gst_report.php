<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GST Report Dashboard</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            backdrop-filter: blur(10px);
        }

        .header {
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            color: white;
            padding: 25px 30px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: rotate 20s linear infinite;
        }

        @keyframes rotate {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .header h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
            position: relative;
            z-index: 1;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .header p {
            font-size: 1.1rem;
            opacity: 0.9;
            position: relative;
            z-index: 1;
        }

        .filters {
            background: #f8f9fa;
            padding: 25px 30px;
            border-bottom: 3px solid #e9ecef;
        }

        .filter-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 8px;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-control {
            padding: 12px 16px;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
        }

        .form-control:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 20px rgba(52, 152, 219, 0.2);
            transform: translateY(-2px);
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(52, 152, 219, 0.4);
        }

        .btn-success {
            background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
            color: white;
        }

        .btn-success:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(46, 204, 113, 0.4);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            padding: 30px;
            background: #f8f9fa;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            border-left: 5px solid;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, rgba(255,255,255,0.1) 0%, transparent 100%);
            border-radius: 50%;
            transform: translate(30px, -30px);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }

        .stat-card.sales { border-left-color: #3498db; }
        .stat-card.purchases { border-left-color: #e74c3c; }
        .stat-card.sgst { border-left-color: #f39c12; }
        .stat-card.cgst { border-left-color: #9b59b6; }
        .stat-card.igst { border-left-color: #1abc9c; }

        .stat-title {
            font-size: 0.9rem;
            color: #7f8c8d;
            margin-bottom: 10px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .stat-trend {
            font-size: 0.8rem;
            color: #27ae60;
            font-weight: 500;
        }

        .content {
            padding: 30px;
        }

        .section {
            background: white;
            margin-bottom: 30px;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .section-header {
            background: linear-gradient(135deg, #34495e 0%, #2c3e50 100%);
            color: white;
            padding: 20px 25px;
            font-size: 1.3rem;
            font-weight: 600;
            position: relative;
        }

        .section-header::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 3px;
            background: linear-gradient(90deg, #3498db, #e74c3c, #f39c12, #9b59b6, #1abc9c);
        }

        .table-container {
            overflow-x: auto;
            max-height: 500px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }

        th {
            background: linear-gradient(135deg, #ecf0f1 0%, #bdc3c7 100%);
            padding: 15px 12px;
            text-align: left;
            font-weight: 600;
            color: #2c3e50;
            border-bottom: 2px solid #3498db;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        td {
            padding: 12px;
            border-bottom: 1px solid #ecf0f1;
            transition: background-color 0.2s ease;
        }

        tr:hover td {
            background-color: #f8f9fa;
        }

        .amount {
            text-align: right;
            font-weight: 600;
            font-family: 'Courier New', monospace;
        }

        .amount.positive {
            color: #27ae60;
        }

        .amount.negative {
            color: #e74c3c;
        }

        .no-data {
            text-align: center;
            padding: 40px;
            color: #7f8c8d;
            font-style: italic;
            font-size: 1.1rem;
        }

        .loading {
            display: none;
            text-align: center;
            padding: 40px;
        }

        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #3498db;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .export-section {
            background: #f8f9fa;
            padding: 20px 30px;
            border-top: 3px solid #e9ecef;
            text-align: center;
        }

        .export-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }

        @media (max-width: 768px) {
            .header h1 {
                font-size: 1.8rem;
            }
            
            .filter-row {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
                padding: 20px;
            }
            
            .content {
                padding: 20px;
            }
            
            .export-buttons {
                flex-direction: column;
                align-items: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📊 GST Report Dashboard</h1>
            <p>Comprehensive GST Analysis & Reporting System</p>
            <p>online Dummy Report</p>
        </div>

        <div class="filters">
            <div class="filter-row">
                <div class="form-group">
                    <label for="fromDate">From Date</label>
                    <input type="date" id="fromDate" class="form-control" value="2024-04-01">
                </div>
                <div class="form-group">
                    <label for="toDate">To Date</label>
                    <input type="date" id="toDate" class="form-control" value="2025-03-31">
                </div>
                <div class="form-group">
                    <label for="reportType">Report Type</label>
                    <select id="reportType" class="form-control">
                        <option value="all">All Transactions</option>
                        <option value="sales">Sales Only</option>
                        <option value="purchases">Purchases Only</option>
                        <option value="gst_summary">GST Summary</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="gstRate">GST Rate Filter</label>
                    <select id="gstRate" class="form-control">
                        <option value="">All Rates</option>
                        <option value="0">0%</option>
                        <option value="5">5%</option>
                        <option value="12">12%</option>
                        <option value="18">18%</option>
                        <option value="28">28%</option>
                    </select>
                </div>
            </div>
            <div class="filter-row">
                <button class="btn btn-primary" onclick="generateReport()">🔍 Generate Report</button>
                <button class="btn btn-success" onclick="exportToExcel()">📥 Export to Excel</button>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card sales">
                <div class="stat-title">Total Sales (Taxable)</div>
                <div class="stat-value" id="totalSales">₹0.00</div>
                <div class="stat-trend">+12.5% from last month</div>
            </div>
            <div class="stat-card purchases">
                <div class="stat-title">Total Purchases (Taxable)</div>
                <div class="stat-value" id="totalPurchases">₹0.00</div>
                <div class="stat-trend">+8.3% from last month</div>
            </div>
            <div class="stat-card sgst">
                <div class="stat-title">Total SGST</div>
                <div class="stat-value" id="totalSGST">₹0.00</div>
                <div class="stat-trend">State GST collected</div>
            </div>
            <div class="stat-card cgst">
                <div class="stat-title">Total CGST</div>
                <div class="stat-value" id="totalCGST">₹0.00</div>
                <div class="stat-trend">Central GST collected</div>
            </div>
            <div class="stat-card igst">
                <div class="stat-title">Total IGST</div>
                <div class="stat-value" id="totalIGST">₹0.00</div>
                <div class="stat-trend">Interstate GST</div>
            </div>
        </div>

        <div class="content">
            <div class="loading" id="loading">
                <div class="spinner"></div>
                <p>Generating GST Report...</p>
            </div>

            <!-- Sales GST Report -->
            <div class="section">
                <div class="section-header">🛒 Sales GST Report</div>
                <div class="table-container">
                    <table id="salesTable">
                        <thead>
                            <tr>
                                <th>Invoice No</th>
                                <th>Date</th>
                                <th>Customer</th>
                                <th>GSTIN</th>
                                <th>Taxable Amount</th>
                                <th>SGST</th>
                                <th>CGST</th>
                                <th>IGST</th>
                                <th>Total Amount</th>
                            </tr>
                        </thead>
                        <tbody id="salesTableBody">
                            <tr>
                                <td colspan="9" class="no-data">Click "Generate Report" to load data</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Purchase GST Report -->
            <div class="section">
                <div class="section-header">🛍️ Purchase GST Report</div>
                <div class="table-container">
                    <table id="purchaseTable">
                        <thead>
                            <tr>
                                <th>Bill No</th>
                                <th>Date</th>
                                <th>Supplier</th>
                                <th>GSTIN</th>
                                <th>Taxable Amount</th>
                                <th>SGST</th>
                                <th>CGST</th>
                                <th>IGST</th>
                                <th>Total Amount</th>
                            </tr>
                        </thead>
                        <tbody id="purchaseTableBody">
                            <tr>
                                <td colspan="9" class="no-data">Click "Generate Report" to load data</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- GST Summary by Rate -->
            <div class="section">
                <div class="section-header">📈 GST Summary by Tax Rate</div>
                <div class="table-container">
                    <table id="gstSummaryTable">
                        <thead>
                            <tr>
                                <th>GST Rate</th>
                                <th>Sales Taxable</th>
                                <th>Sales Tax</th>
                                <th>Purchase Taxable</th>
                                <th>Purchase Tax</th>
                                <th>Net Tax Liability</th>
                            </tr>
                        </thead>
                        <tbody id="gstSummaryTableBody">
                            <tr>
                                <td colspan="6" class="no-data">Click "Generate Report" to load data</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="export-section">
            <h3>Export Options</h3>
            <div class="export-buttons">
                <button class="btn btn-primary" onclick="exportToPDF()">📄 Export to PDF</button>
                <button class="btn btn-success" onclick="exportToCSV()">📊 Export to CSV</button>
                <button class="btn btn-primary" onclick="printReport()">🖨️ Print Report</button>
            </div>
        </div>
    </div>

    <script>
        // Sample data structure - In real implementation, this would come from your database
        let reportData = {
            sales: [],
            purchases: [],
            gstSummary: []
        };

        // Simulate data loading
        function generateReport() {
            document.getElementById('loading').style.display = 'block';
            
            // Hide all sections temporarily
            document.querySelectorAll('.section').forEach(section => {
                section.style.display = 'none';
            });

            setTimeout(() => {
                loadSampleData();
                updateStatistics();
                populateTables();
                document.getElementById('loading').style.display = 'none';
                
                // Show sections based on report type
                const reportType = document.getElementById('reportType').value;
                showRelevantSections(reportType);
            }, 1500);
        }

        function loadSampleData() {
            // Sample sales data
            reportData.sales = [
                {
                    invoice_no: 'INV-2024-001',
                    date: '2024-12-15',
                    customer: 'ABC Industries Ltd',
                    gstin: '24ABCDE1234F1Z5',
                    taxable_amount: 100000.00,
                    sgst: 9000.00,
                    cgst: 9000.00,
                    igst: 0.00,
                    total: 118000.00,
                    gst_rate: 18
                },
                {
                    invoice_no: 'INV-2024-002',
                    date: '2024-12-16',
                    customer: 'XYZ Trading Co',
                    gstin: '27XYZAB5678G2H3',
                    taxable_amount: 50000.00,
                    sgst: 0.00,
                    cgst: 0.00,
                    igst: 6000.00,
                    total: 56000.00,
                    gst_rate: 12
                },
                {
                    invoice_no: 'INV-2024-003',
                    date: '2024-12-17',
                    customer: 'PQR Enterprises',
                    gstin: '24PQRST9876K4L7',
                    taxable_amount: 75000.00,
                    sgst: 1875.00,
                    cgst: 1875.00,
                    igst: 0.00,
                    total: 78750.00,
                    gst_rate: 5
                }
            ];

            // Sample purchase data
            reportData.purchases = [
                {
                    bill_no: 'PUR-2024-001',
                    date: '2024-12-10',
                    supplier: 'Supplier A Ltd',
                    gstin: '24SUPPA1234F1Z5',
                    taxable_amount: 80000.00,
                    sgst: 7200.00,
                    cgst: 7200.00,
                    igst: 0.00,
                    total: 94400.00,
                    gst_rate: 18
                },
                {
                    bill_no: 'PUR-2024-002',
                    date: '2024-12-12',
                    supplier: 'Supplier B Co',
                    gstin: '27SUPPB5678G2H3',
                    taxable_amount: 30000.00,
                    sgst: 0.00,
                    cgst: 0.00,
                    igst: 3600.00,
                    total: 33600.00,
                    gst_rate: 12
                }
            ];

            // Calculate GST summary
            calculateGSTSummary();
        }

        function calculateGSTSummary() {
            const summary = {};
            
            // Process sales
            reportData.sales.forEach(sale => {
                if (!summary[sale.gst_rate]) {
                    summary[sale.gst_rate] = {
                        rate: sale.gst_rate,
                        sales_taxable: 0,
                        sales_tax: 0,
                        purchase_taxable: 0,
                        purchase_tax: 0
                    };
                }
                summary[sale.gst_rate].sales_taxable += sale.taxable_amount;
                summary[sale.gst_rate].sales_tax += (sale.sgst + sale.cgst + sale.igst);
            });

            // Process purchases
            reportData.purchases.forEach(purchase => {
                if (!summary[purchase.gst_rate]) {
                    summary[purchase.gst_rate] = {
                        rate: purchase.gst_rate,
                        sales_taxable: 0,
                        sales_tax: 0,
                        purchase_taxable: 0,
                        purchase_tax: 0
                    };
                }
                summary[purchase.gst_rate].purchase_taxable += purchase.taxable_amount;
                summary[purchase.gst_rate].purchase_tax += (purchase.sgst + purchase.cgst + purchase.igst);
            });

            reportData.gstSummary = Object.values(summary);
        }

        function updateStatistics() {
            const totalSales = reportData.sales.reduce((sum, sale) => sum + sale.taxable_amount, 0);
            const totalPurchases = reportData.purchases.reduce((sum, purchase) => sum + purchase.taxable_amount, 0);
            const totalSGST = [...reportData.sales, ...reportData.purchases].reduce((sum, item) => sum + item.sgst, 0);
            const totalCGST = [...reportData.sales, ...reportData.purchases].reduce((sum, item) => sum + item.cgst, 0);
            const totalIGST = [...reportData.sales, ...reportData.purchases].reduce((sum, item) => sum + item.igst, 0);

            document.getElementById('totalSales').textContent = formatCurrency(totalSales);
            document.getElementById('totalPurchases').textContent = formatCurrency(totalPurchases);
            document.getElementById('totalSGST').textContent = formatCurrency(totalSGST);
            document.getElementById('totalCGST').textContent = formatCurrency(totalCGST);
            document.getElementById('totalIGST').textContent = formatCurrency(totalIGST);
        }

        function populateTables() {
            populateSalesTable();
            populatePurchaseTable();
            populateGSTSummaryTable();
        }

        function populateSalesTable() {
            const tbody = document.getElementById('salesTableBody');
            tbody.innerHTML = '';

            if (reportData.sales.length === 0) {
                tbody.innerHTML = '<tr><td colspan="9" class="no-data">No sales data found for the selected period</td></tr>';
                return;
            }

            reportData.sales.forEach(sale => {
                const row = tbody.insertRow();
                row.innerHTML = `
                    <td>${sale.invoice_no}</td>
                    <td>${formatDate(sale.date)}</td>
                    <td>${sale.customer}</td>
                    <td>${sale.gstin}</td>
                    <td class="amount positive">${formatCurrency(sale.taxable_amount)}</td>
                    <td class="amount">${formatCurrency(sale.sgst)}</td>
                    <td class="amount">${formatCurrency(sale.cgst)}</td>
                    <td class="amount">${formatCurrency(sale.igst)}</td>
                    <td class="amount positive">${formatCurrency(sale.total)}</td>
                `;
            });
        }

        function populatePurchaseTable() {
            const tbody = document.getElementById('purchaseTableBody');
            tbody.innerHTML = '';

            if (reportData.purchases.length === 0) {
                tbody.innerHTML = '<tr><td colspan="9" class="no-data">No purchase data found for the selected period</td></tr>';
                return;
            }

            reportData.purchases.forEach(purchase => {
                const row = tbody.insertRow();
                row.innerHTML = `
                    <td>${purchase.bill_no}</td>
                    <td>${formatDate(purchase.date)}</td>
                    <td>${purchase.supplier}</td>
                    <td>${purchase.gstin}</td>
                    <td class="amount negative">${formatCurrency(purchase.taxable_amount)}</td>
                    <td class="amount">${formatCurrency(purchase.sgst)}</td>
                    <td class="amount">${formatCurrency(purchase.cgst)}</td>
                    <td class="amount">${formatCurrency(purchase.igst)}</td>
                    <td class="amount negative">${formatCurrency(purchase.total)}</td>
                `;
            });
        }

        function populateGSTSummaryTable() {
            const tbody = document.getElementById('gstSummaryTableBody');
            tbody.innerHTML = '';

            if (reportData.gstSummary.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="no-data">No GST summary data available</td></tr>';
                return;
            }

            reportData.gstSummary.forEach(summary => {
                const netTaxLiability = summary.sales_tax - summary.purchase_tax;
                const row = tbody.insertRow();
                row.innerHTML = `
                    <td>${summary.rate}%</td>
                    <td class="amount">${formatCurrency(summary.sales_taxable)}</td>
                    <td class="amount">${formatCurrency(summary.sales_tax)}</td>
                    <td class="amount">${formatCurrency(summary.purchase_taxable)}</td>
                    <td class="amount">${formatCurrency(summary.purchase_tax)}</td>
                    <td class="amount ${netTaxLiability >= 0 ? 'positive' : 'negative'}">${formatCurrency(netTaxLiability)}</td>
                `;
            });
        }

        function showRelevantSections(reportType) {
            const sections = document.querySelectorAll('.section');
            
            sections.forEach(section => {
                section.style.display = 'block';
            });

            switch(reportType) {
                case 'sales':
                    sections[1].style.display = 'none'; // Hide purchases
                    sections[2].style.display = 'none'; // Hide GST summary
                    break;
                case 'purchases':
                    sections[0].style.display = 'none'; // Hide sales
                    sections[2].style.display = 'none'; // Hide GST summary
                    break;
                case 'gst_summary':
                    sections[0].style.display = 'none'; // Hide sales
                    sections[1].style.display = 'none'; // Hide purchases
                    break;
            }
        }

        function formatCurrency(amount) {
            return new Intl.NumberFormat('en-IN', {
                style: 'currency',
                currency: 'INR',
                minimumFractionDigits: 2
            }).format(amount);
        }

        function formatDate(dateString) {
            return new Date(dateString).toLocaleDateString('en-IN', {
                day: '2-digit',
                month: '2-digit',
                year: 'numeric'
            });
        }

        function exportToExcel() {
            alert('Excel export functionality would be implemented here.\n\nThis would generate an Excel file with all GST data including:\n- Sales Report\n- Purchase Report\n- GST Summary\n- Tax calculations');
        }

        function exportToPDF() {
            alert('PDF export functionality would be implemented here.\n\nThis would generate a formatted PDF report with company letterhead and all GST details.');
        }

        function exportToCSV() {
            alert('CSV export functionality would be implemented here.\n\nThis would generate CSV files for each report section.');
        }

        function printReport() {
            window.print();
        }

        // Initialize with current financial year dates
        document.addEventListener('DOMContentLoaded', function() {
            const today = new Date();
            const currentYear = today.getFullYear();
            const financialYearStart = new Date(currentYear, 3, 1); // April 1st
            const financialYearEnd = new Date(currentYear + 1, 2, 31); // March 31st next year
            
            if (today < financialYearStart) {
                financialYearStart.setFullYear(currentYear - 1);
                financialYearEnd.setFullYear(currentYear);
            }
            
            document.getElementById('fromDate').value = financialYearStart.toISOString().split('T')[0];
            document.getElementById('toDate').value = financialYearEnd.toISOString().split('T')[0];
        });
    </script>
</body>
</html>