<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Check for search and date filters
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : '';

$where_clauses = ["1=1"];

if ($search !== '') {
    $where_clauses[] = "(r.customer_name LIKE '%$search%' OR b.model_name LIKE '%$search%' OR b.plate_number LIKE '%$search%')";
}
if ($start_date !== '') {
    $where_clauses[] = "r.start_date >= '$start_date 00:00:00'";
}
if ($end_date !== '') {
    $where_clauses[] = "r.start_date <= '$end_date 23:59:59'";
}

$where_sql = implode(" AND ", $where_clauses);

// Fetch Records
$sql = "SELECT r.*, b.model_name, b.brand, b.plate_number, u.full_name as staff_name 
        FROM rentals r 
        JOIN bikes b ON r.bike_id = b.id 
        JOIN users u ON r.processed_by = u.id 
        WHERE $where_sql 
        ORDER BY r.id DESC";
$history = $conn->query($sql);

// Calculate Revenue
$total_sql = "SELECT 
                SUM(r.total_price) as base_total, 
                SUM(r.late_fee) as penalty_total 
              FROM rentals r 
              JOIN bikes b ON r.bike_id = b.id 
              WHERE $where_sql AND r.status != 'cancelled'";
$revenue_data = $conn->query($total_sql)->fetch_assoc();

$base_revenue = $revenue_data['base_total'] ?? 0;
$penalty_revenue = $revenue_data['penalty_total'] ?? 0;
$grand_total = $base_revenue + $penalty_revenue;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="favicon.ico">
    <link rel="icon" type="image/jpeg" href="rk rental logo.jpg">
    <title>RK Rental | Rental Records</title>
    <link href="assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/vendor/fontawesome/all.min.css">
    <script src="assets/vendor/html2pdf/html2pdf.bundle.min.js"></script>
    <script src="assets/vendor/sweetalert2/sweetalert2.all.min.js"></script>
    
    <style>
        :root {
            --rk-dark: #0a0a0a;
            --rk-red: #ff4d4d;
            --glass: rgba(18, 18, 18, 0.84);
            --rk-border: rgba(255, 255, 255, 0.14);
            --rk-muted: #b8b8b8;
            --rk-bg-layer:
                radial-gradient(circle at 25% 25%, rgba(255, 255, 255, 0.03) 0 1px, transparent 1.3px) 0 0 / 18px 18px,
                radial-gradient(circle at 75% 75%, rgba(255, 255, 255, 0.018) 0 1px, transparent 1.3px) 9px 9px / 18px 18px,
                linear-gradient(180deg, #111111 0%, #090909 56%, #050505 100%);
}

    body {
        background-color: var(--rk-dark);
        background-image: var(--rk-bg-layer);
        color: #fff;
        margin: 0;
        display: flex;
        min-height: 100vh;
        background-attachment: fixed; /* This keeps the pattern static while scrolling */
    }
        h1, h2, h3, h4, h5, h6 { font-family: var(--rk-font-head) !important; }
/* --- MAIN CONTENT --- */
        
        .main-content { margin-left: 0; width: 100%; padding: 40px; }
        .glass-card { background: var(--glass); border: 1px solid var(--rk-border); border-radius: 20px; padding: 25px; backdrop-filter: blur(10px); }
        
        .table-scroll-container { max-height: calc(100vh - 360px); overflow-y: auto; border-radius: 15px; }

        .custom-table { width: 100%; border-collapse: separate; border-spacing: 0; }
        .custom-table thead { position: sticky; top: 0; background: #111; z-index: 2; }
        .custom-table th { padding: 15px 20px; font-family: 'Orbitron'; font-size: 0.7rem; color: var(--rk-red); border-bottom: 1px solid #2e2e2e; text-transform: uppercase; }
        .custom-table td { padding: 15px 20px; border-bottom: 1px solid rgba(255,255,255,0.08); font-size: 0.85rem; color: #ffffff; }

        .text-muted { color: var(--rk-muted) !important; }
        .badge-status { font-size: 0.6rem; font-family: 'Orbitron'; padding: 5px 10px; border-radius: 4px; text-transform: uppercase; }
        .badge-returned { background: rgba(0, 255, 136, 0.1); color: #00ff88; border: 1px solid rgba(0, 255, 136, 0.2); }
        .badge-active { background: rgba(255, 77, 77, 0.1); color: var(--rk-red); border: 1px solid rgba(255, 77, 77, 0.2); }
        .badge-reserved { background: rgba(255, 193, 7, 0.12); color: #ffc107; border: 1px solid rgba(255, 193, 7, 0.25); }
        .badge-cancelled { background: rgba(108, 117, 125, 0.2); color: #adb5bd; border: 1px solid rgba(108, 117, 125, 0.4); }
        .currency-safe {
            font-family: "Segoe UI Symbol", "Arial Unicode MS", "Noto Sans", "DejaVu Sans", "Segoe UI", Arial, sans-serif !important;
        }
        .orbitron-number {
            font-family: "Orbitron", "Segoe UI", "Tahoma", "Verdana", "Arial", sans-serif !important;
            letter-spacing: 0.4px;
        }

        /* Ensure all form inputs have a light text color and clear border */
.form-control { 
    background: #1a1a1a !important; 
    border: 1px solid #444 !important; 
    color: #ffffff !important; /* Forces the text you type to be white */
}

/* This targets the placeholder text specifically to make it visible */
.form-control::placeholder { 
    color: #aaaaaa !important; /* A light grey that stands out against the dark background */
    opacity: 1 !important;     /* Ensures browsers don't make it transparent */
}

/* Ensure the labels above the inputs are also visible */
.col-md-3 label { 
    color: #cccccc !important; 
}
        /* --- BLACK & WHITE PRINT OVERRIDES --- */
        @media print {
            @page { size: portrait; margin: 10mm; }

            * { 
                -webkit-print-color-adjust: exact !important; 
                print-color-adjust: exact !important;
                text-shadow: none !important;
                box-shadow: none !important;
            }

            body { background: white !important; color: black !important; display: block !important; }

            /* Hide Sidebar Container and UI */
            #sidebar-container, .filter-section, .btn, .nav-section-label, .sidebar-header { 
                display: none !important; 
            }

            /* Remove Sidebar Spacing */
            /* Expand Table Container */
            .table-scroll-container { max-height: none !important; overflow: visible !important; display: block !important; }

            .glass-card { background: transparent !important; border: none !important; backdrop-filter: none !important; padding: 0 !important; }

            /* Force B&W Table Style */
            .custom-table { width: 100% !important; border-collapse: collapse !important; border: 1px solid black !important; }
            .custom-table thead { position: static !important; }
            .custom-table th { background: #f0f0f0 !important; color: black !important; border: 1px solid black !important; font-size: 9pt !important; }
            .custom-table td { color: black !important; border: 1px solid #ddd !important; font-size: 8.5pt !important; }

            /* Force Text to Black */
            .text-white, .text-muted, .text-danger, .text-warning, .text-success, h2, h3, div, span { color: black !important; }
            
            .revenue-banner { background: #f9f9f9 !important; border: 2px solid black !important; border-radius: 0 !important; }
        }
        .preview-modal {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.85);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 99999;
        }
        .preview-modal.show { display: flex; }
        .preview-shell {
            width: min(1100px, 92vw);
            height: min(80vh, 820px);
            background: #0f1114;
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 20px 50px rgba(0,0,0,0.6);
            display: flex;
            flex-direction: column;
        }
        .preview-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 16px;
            background: #14181f;
            border-bottom: 1px solid rgba(255,255,255,0.08);
        }
        .preview-title { font-size: 0.85rem; letter-spacing: 1px; text-transform: uppercase; color: #fff; }
        .preview-actions { display: flex; gap: 8px; }
        .preview-body {
            flex: 1;
            background: #fff;
            color: #000;
            overflow: auto;
            padding: 20px;
        }
        .preview-doc { max-width: 980px; margin: 0 auto; color: #000; }
        .preview-doc h3 { font-size: 16px; margin: 0 0 8px; color: #000; }
        .preview-doc .preview-date { font-size: 12px; color: #444; margin-bottom: 12px; }
        .preview-doc table { width: 100%; border-collapse: collapse; border: 2px solid #000; }
        .preview-doc th, .preview-doc td { border: 1px solid #000; padding: 8px 10px; font-size: 12px; color: #000; }
        .preview-doc th { background: #eee; text-transform: uppercase; letter-spacing: 0.5px; }
        .preview-doc .text-danger,
        .preview-doc .text-warning,
        .preview-doc .text-success,
        .preview-doc .text-muted,
        .preview-doc .text-white {
            color: #000 !important;
        }
        .preview-doc .revenue-banner {
            background: #fff !important;
            border: 1px solid #000 !important;
        }

        @media print {
            body.print-preview-mode * { visibility: hidden !important; }
            #printArea, #printArea * { visibility: visible !important; }
            body { margin: 0 !important; }
            #printArea {
                position: relative;
                inset: auto;
                background: #fff !important;
                color: #000 !important;
                padding: 10mm !important;
                display: block !important;
                width: 100% !important;
            }
            .preview-modal { display: none !important; }
            #printArea .text-danger,
            #printArea .text-warning,
            #printArea .text-success,
            #printArea .text-muted,
            #printArea .text-white { color: #000 !important; }
            #printArea table { border: 2px solid #000 !important; }
            #printArea th { background: #eee !important; color: #000 !important; }
            #printArea td { color: #000 !important; }
        }
                    @font-face {
            font-family: "Orbitron";
            src: url("assets/fonts/Orbitron-Regular.woff2") format("woff2"),
                 url("assets/fonts/Orbitron-Regular.ttf") format("truetype");
            font-weight: 400;
            font-style: normal;
            font-display: swap;
        }
        @font-face {
            font-family: "Orbitron";
            src: url("assets/fonts/Orbitron-Bold.woff2") format("woff2"),
                 url("assets/fonts/Orbitron-Bold.ttf") format("truetype");
            font-weight: 700;
            font-style: normal;
            font-display: swap;
        }
        body, button, input, select, textarea, table, th, td, .btn, .form-control, .form-select, .nav-item-link {
            font-family: "Orbitron", "Segoe UI", "Tahoma", "Verdana", "Arial", sans-serif !important;
        }</style>
    <link rel="stylesheet" href="assets/css/offline-ui.css">
</head>
<body>

<div id="sidebar-container">
    <?php include 'sidebar.php'; ?>
</div>

<main class="main-content">
    <div class="d-flex justify-content-between align-items-end mb-4">
        <div>
            <h2 class="fw-bold mb-0 text-white" style="font-family: 'Orbitron'; letter-spacing: 2px;">RENTAL <span class="text-danger">HISTORY</span></h2>
            <p class="text-muted small">Financial tracking and deployment logs</p>
        </div>
        <button onclick="downloadRentalPdf()" class="btn btn-outline-light btn-sm px-4">
            <i class="fa fa-file-pdf me-2"></i> DOWNLOAD PDF
        </button>
    </div>

    <div class="glass-card mb-4 filter-section">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="small text-muted mb-1 text-uppercase fw-bold" style="font-size: 0.6rem;">Search Records</label>
                <input type="text" name="search" class="form-control" style="background: #111; border: 1px solid #333; color: #fff;" placeholder="Customer or Plate..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-3">
                <label class="small text-muted mb-1 text-uppercase fw-bold" style="font-size: 0.6rem;">Date From</label>
                <input type="date" name="start_date" class="form-control" style="background: #111; border: 1px solid #333; color: #fff;" value="<?php echo $start_date; ?>">
            </div>
            <div class="col-md-3">
                <label class="small text-muted mb-1 text-uppercase fw-bold" style="font-size: 0.6rem;">Date To</label>
                <input type="date" name="end_date" class="form-control" style="background: #111; border: 1px solid #333; color: #fff;" value="<?php echo $end_date; ?>">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-danger w-100 fw-bold py-2" style="font-family: 'Orbitron'; font-size: 0.7rem;">FILTER</button>
                <a href="rental_history.php" class="btn btn-outline-secondary w-100 fw-bold py-2 d-flex align-items-center justify-content-center" style="font-family: 'Orbitron'; font-size: 0.7rem;">CLEAR</a>
            </div>
        </form>
    </div>

    <div class="revenue-banner" style="background: linear-gradient(90deg, rgba(255,77,77,0.05), transparent); border-left: 4px solid var(--rk-red); padding: 20px; border-radius: 15px; margin-bottom: 30px;">
        <div class="row align-items-center">
            <div class="col-md-4 border-end border-secondary">
                <span class="text-muted small text-uppercase fw-bold">Rental Revenue</span>
                <h3 class="fw-bold mb-0 text-white currency-safe orbitron-number" style="font-family: 'Orbitron';">&#8369;<?php echo number_format($base_revenue, 2); ?></h3>
            </div>
            <div class="col-md-4 border-end border-secondary ps-md-4">
                <span class="text-warning small text-uppercase fw-bold">Penalty Revenue</span>
                <h3 class="fw-bold mb-0 text-warning currency-safe orbitron-number" style="font-family: 'Orbitron';">&#8369;<?php echo number_format($penalty_revenue, 2); ?></h3>
            </div>
            <div class="col-md-4 ps-md-4">
                <span class="text-muted small text-uppercase fw-bold">Grand Total</span>
                <h2 class="fw-bold mb-0 text-success currency-safe orbitron-number" style="font-family: 'Orbitron';">&#8369;<?php echo number_format($grand_total, 2); ?></h2>
            </div>
        </div>
    </div>

    <div class="glass-card p-0 overflow-hidden">
        <div class="table-scroll-container">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th class="status-col">Status</th>
                        <th>Customer & IDs</th>
                        <th>Unit</th>
                        <th>Rental Period</th>
                        <th>Rate</th>
                        <th>Penalty</th>
                        <th>Total</th>
                        <th>Staff</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($history->num_rows > 0): ?>
                        <?php while($row = $history->fetch_assoc()): 
                            $status = strtolower($row['status']); ?>
                        <tr>
                            <td class="status-col">
                                <span class="badge-status badge-<?php echo $status; ?>"><?php echo $status; ?></span>
                            </td>
                            <td>
                                <div class="fw-bold text-white"><?php echo htmlspecialchars($row['customer_name']); ?></div>
                                <div class="text-muted" style="font-size: 0.7rem;">
                                    ID 1: <?php echo htmlspecialchars($row['id_type_1']); ?><br>
                                    ID 2: <?php echo htmlspecialchars($row['id_type_2']); ?>
                                </div>
                            </td>
                            <td>
                                <div class="text-white small fw-bold"><?php echo htmlspecialchars($row['brand'] . " " . $row['model_name']); ?></div>
                                <div class="text-danger orbitron-number" style="font-family: 'Orbitron'; font-size: 0.65rem;"><?php echo htmlspecialchars($row['plate_number']); ?></div>
                            </td>
                            <td>
                                <div class="small text-muted orbitron-number"><i class="fa fa-calendar-alt me-1"></i> <?php echo date('M d', strtotime($row['start_date'])); ?> - <?php echo date('M d', strtotime($row['end_date'])); ?></div>
                            </td>
                            <td class="currency-safe orbitron-number">&#8369;<?php echo number_format($row['total_price'], 2); ?></td>
                            <td class="currency-safe orbitron-number <?php echo ($row['late_fee'] > 0) ? 'text-warning' : 'text-muted'; ?>">
                                &#8369;<?php echo number_format($row['late_fee'], 2); ?>
                            </td>
                            <td class="fw-bold text-success currency-safe orbitron-number">&#8369;<?php echo number_format($row['total_price'] + $row['late_fee'], 2); ?></td>
                            <td><span class="text-muted small"><?php echo htmlspecialchars($row['staff_name']); ?></span></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="8" class="text-center py-5 text-muted">No operational logs found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<div class="preview-modal" id="printPreviewModal" aria-hidden="true">
    <div class="preview-shell">
        <div class="preview-toolbar">
            <div class="preview-title">Print Preview</div>
            <div class="preview-actions">
                <button type="button" class="btn btn-outline-light btn-sm" onclick="closePrintPreview()">Close</button>
                <button type="button" class="btn btn-danger btn-sm" onclick="printFromPreview()">Print</button>
            </div>
        </div>
        <div class="preview-body" id="printPreviewContent">
            <div class="preview-doc" id="printPreviewDoc"></div>
        </div>
    </div>
</div>

<div id="printArea" style="display:none;"></div>

<script>
function buildRentalReportHtml() {
    const table = document.querySelector('.custom-table');
    if (!table) return '';

    const reportDate = new Date().toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: '2-digit' });
    const revenueBanner = document.querySelector('.revenue-banner');

    return `
        <div class="d-flex justify-content-between align-items-end mb-3">
            <div>
                <h2 class="fw-bold mb-0 text-white" style="letter-spacing: 2px;">RENTAL <span class="text-danger">HISTORY</span></h2>
                <p class="text-muted small mb-0">Financial tracking and deployment logs</p>
            </div>
            <div class="small text-muted">Generated: ${reportDate}</div>
        </div>
        ${revenueBanner ? revenueBanner.outerHTML : ''}
        ${table.outerHTML}
    `;
}

function openRentalPrintPreview() {
    const previewDoc = document.getElementById('printPreviewDoc');
    const modal = document.getElementById('printPreviewModal');
    if (!previewDoc || !modal) return;

    previewDoc.innerHTML = buildRentalReportHtml();

    const printArea = document.getElementById('printArea');
    if (printArea) printArea.innerHTML = previewDoc.innerHTML;

    modal.classList.add('show');
    modal.setAttribute('aria-hidden', 'false');
}

function closePrintPreview() {
    const modal = document.getElementById('printPreviewModal');
    if (!modal) return;
    modal.classList.remove('show');
    modal.setAttribute('aria-hidden', 'true');
}

function printFromPreview() {
    document.body.classList.add('print-preview-mode');
    window.print();
}

function downloadRentalPdf() {
    const reportHtml = buildRentalReportHtml();
    if (!reportHtml) return;

    const pdfContainer = document.createElement('div');
    pdfContainer.style.background = '#ffffff';
    pdfContainer.style.color = '#000000';
    pdfContainer.style.padding = '22px';
    pdfContainer.style.fontFamily = 'Arial, sans-serif';
    pdfContainer.style.width = '980px';
    pdfContainer.innerHTML = reportHtml;

    const forceBlack = (elements) => {
        elements.forEach((el) => {
            el.style.setProperty('color', '#000000', 'important');
            el.style.setProperty('-webkit-text-fill-color', '#000000', 'important');
            el.style.setProperty('opacity', '1', 'important');
        });
    };

    pdfContainer.querySelectorAll('*').forEach((el) => {
        el.style.textShadow = 'none';
        el.style.boxShadow = 'none';
        el.style.filter = 'none';
    });

    pdfContainer.querySelectorAll('.badge-status').forEach((el) => {
        el.style.background = '#ffffff';
        el.style.color = '#000000';
        el.style.border = '1px solid #000000';
        el.style.borderRadius = '0';
    });

    pdfContainer.querySelectorAll('.revenue-banner').forEach((el) => {
        el.style.background = '#ffffff';
        el.style.border = '2px solid #000000';
        el.style.borderLeft = '2px solid #000000';
        el.style.borderRadius = '0';
        el.style.boxShadow = 'none';
    });

    pdfContainer.querySelectorAll('.border-secondary').forEach((el) => {
        el.style.borderColor = '#000000';
    });

    forceBlack(pdfContainer.querySelectorAll('.text-muted, .text-white, .small'));
    forceBlack(pdfContainer.querySelectorAll('td, th, div, span, p, small, strong'));

    pdfContainer.querySelectorAll('table').forEach((el) => {
        el.style.width = '100%';
        el.style.tableLayout = 'fixed';
        el.style.borderCollapse = 'collapse';
        el.style.border = '2px solid #000';
    });

    pdfContainer.querySelectorAll('th, td').forEach((el) => {
        el.style.border = '1px solid #000';
        el.style.padding = '9px 7px';
        el.style.fontSize = '11px';
        el.style.lineHeight = '1.3';
        el.style.wordBreak = 'break-word';
        el.style.overflowWrap = 'anywhere';
        el.style.whiteSpace = 'normal';
    });

    pdfContainer.querySelectorAll('th').forEach((el) => {
        el.style.background = '#eeeeee';
        el.style.fontSize = '11px';
        el.style.fontWeight = '700';
    });

    pdfContainer.querySelectorAll('span, div, p, h2, h3, strong, small').forEach((el) => {
        el.style.setProperty('color', '#000000', 'important');
        el.style.setProperty('-webkit-text-fill-color', '#000000', 'important');
    });

    pdfContainer.querySelectorAll('h2').forEach((el) => {
        el.style.fontSize = '24px';
        el.style.fontWeight = '700';
        el.style.marginBottom = '8px';
    });

    pdfContainer.querySelectorAll('.small').forEach((el) => {
        el.style.fontSize = '13px';
    });

    const statusCols = pdfContainer.querySelectorAll('table th:nth-child(1), table td:nth-child(1)');
    statusCols.forEach((el) => el.style.width = '8%');
    const customerCols = pdfContainer.querySelectorAll('table th:nth-child(2), table td:nth-child(2)');
    customerCols.forEach((el) => el.style.width = '20%');
    const unitCols = pdfContainer.querySelectorAll('table th:nth-child(3), table td:nth-child(3)');
    unitCols.forEach((el) => el.style.width = '15%');
    const periodCols = pdfContainer.querySelectorAll('table th:nth-child(4), table td:nth-child(4)');
    periodCols.forEach((el) => el.style.width = '12%');
    const rateCols = pdfContainer.querySelectorAll('table th:nth-child(5), table td:nth-child(5)');
    rateCols.forEach((el) => el.style.width = '10%');
    const penaltyCols = pdfContainer.querySelectorAll('table th:nth-child(6), table td:nth-child(6)');
    penaltyCols.forEach((el) => el.style.width = '10%');
    const totalCols = pdfContainer.querySelectorAll('table th:nth-child(7), table td:nth-child(7)');
    totalCols.forEach((el) => el.style.width = '12%');
    const staffCols = pdfContainer.querySelectorAll('table th:nth-child(8), table td:nth-child(8)');
    staffCols.forEach((el) => el.style.width = '13%');

    html2pdf().set({
        margin: [8, 8, 8, 8],
        filename: 'rental-history-report.pdf',
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2, useCORS: true },
        jsPDF: { unit: 'mm', format: 'letter', orientation: 'landscape' }
    }).from(pdfContainer).save();
}

window.onbeforeprint = () => {
    const previewDoc = document.getElementById('printPreviewDoc');
    const printArea = document.getElementById('printArea');
    if (previewDoc && printArea) {
        printArea.innerHTML = previewDoc.innerHTML;
    }
    document.body.classList.add('print-preview-mode');
};

window.onafterprint = () => {
    document.body.classList.remove('print-preview-mode');
};

window.onafterprint = () => {
    document.body.classList.remove('print-preview-mode');
};

window.onbeforeprint = () => {
    document.body.classList.add('print-preview-mode');
};
</script>

</body>
</html>

















