<?php
session_start();
include 'db_connect.php';

// Security: Admin only
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// SQL to group earnings by bike, ordered by revenue then deployments
$sql = "SELECT b.brand, b.model_name, b.plate_number, b.category, 
        COUNT(r.id) as rental_count, 
        SUM(r.total_price) as total_earned
        FROM bikes b
        LEFT JOIN rentals r ON b.id = r.bike_id AND r.status <> 'cancelled'
        GROUP BY b.id
        ORDER BY total_earned DESC, rental_count DESC";

$result = $conn->query($sql);

$bikes = [];
$max_revenue = 0;
$max_deployments = 0;

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $bikes[] = $row;
        
        // Track the highest revenue and the highest deployment count for that revenue
        if ($row['total_earned'] > $max_revenue) {
            $max_revenue = $row['total_earned'];
            $max_deployments = $row['rental_count'];
        } elseif ($row['total_earned'] == $max_revenue && $row['rental_count'] > $max_deployments) {
            $max_deployments = $row['rental_count'];
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="favicon.ico">
    <link rel="icon" type="image/jpeg" href="rk rental logo.jpg">
    <title>RK Rental | Performance Analytics</title>
    <link href="assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/vendor/fontawesome/all.min.css">
    <script src="assets/vendor/html2pdf/html2pdf.bundle.min.js"></script>
    <script src="assets/vendor/pdfjs/pdf.min.js"></script>
    
    <style>
        :root {
            --rk-dark: #0a0a0a;
            --rk-red: #ff4d4d;
            --glass: rgba(18, 18, 18, 0.84);
            --rk-border: rgba(255, 255, 255, 0.14);
            --rk-muted: #b8b8b8;
}

    body.bike-performance-page {
        /* This line handles the background */
        background: var(--rk-dark);
        color: #fff;
        margin: 0;
        min-height: 100vh;
        background-attachment: fixed; /* This keeps the pattern static while scrolling */
    }
        h1, h2, h3, h4, h5, h6 { font-family: var(--rk-font-head) !important; }
/* --- VISIBILITY FIXES --- */
        .text-muted { color: var(--rk-muted) !important; }
        .badge-category { background: rgba(255,255,255,0.1); color: #fff; padding: 4px 10px; border-radius: 6px; font-size: 0.7rem; text-transform: uppercase; border: 1px solid rgba(255,255,255,0.1); }

        /* --- SIDEBAR CONTAINER --- */
        #sidebar-container { width: 0; flex-shrink: 0; }

        /* --- CONTENT AREA --- */
        .main-content { margin-left: 0; width: 100%; padding: 32px 40px 48px; }
        .bike-performance-page .main-content { padding-top: 32px !important; }
        @media (max-width: 991px) {
            .main-content { margin-left: 0; width: 100%; padding: 24px; }
        }
        .glass-card { background: var(--glass); border: 1px solid var(--rk-border); border-radius: 20px; padding: 10px; overflow: hidden; backdrop-filter: blur(10px); }


        /* --- SCROLLABLE CONTAINER & STICKY HEADER --- */
        .table-responsive { max-height: 60vh; overflow-y: auto; scrollbar-width: thin; scrollbar-color: var(--rk-red) #1a1a1a; border-radius: 16px; }
        .table-responsive thead th { position: sticky; top: 0; background: #050505; z-index: 1; }

        /* --- LEADERBOARD TABLE --- */
        .custom-table { width: 100%; border-collapse: separate; border-spacing: 0; background: #111; }
        .custom-table th { padding: 24px 22px; font-family: 'Orbitron'; font-size: 0.7rem; color: var(--rk-red); border-bottom: 1px solid #2e2e2e; text-transform: uppercase; letter-spacing: 1px; background: #121212; }
        .custom-table td { padding: 24px 22px; border-bottom: 1px solid rgba(255,255,255,0.06); font-size: 0.85rem; color: #f2f2f2; }
        .custom-table tbody tr:nth-child(even) { background: rgba(255, 90, 90, 0.04); }
        .custom-table tbody tr:hover { background: rgba(255, 90, 90, 0.10); }
        
        .rank-circle { 
            width: 32px; height: 32px; border-radius: 8px; background: #1a1a1a; 
            display: flex; align-items: center; justify-content: center; 
            font-family: 'Orbitron'; font-size: 0.8rem; border: 1px solid #444; color: #fff;
        }

        .top-earner-row { background: rgba(255, 193, 7, 0.10) !important; }
        .top-earner-row .rank-circle {
            background: #ffc107;
            color: #111;
            border-color: #ffd54a;
            box-shadow: 0 0 14px rgba(255, 193, 7, 0.65);
            font-weight: 700;
        }
        
        .revenue-text { font-family: 'Orbitron'; color: #00ff88; font-weight: bold; }

@media print {
            @page { size: portrait; margin: 15mm; }
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            body { background: #fff !important; color: #000 !important; font-family: 'Arial', sans-serif !important; }
            
            /* Hide non-printable elements */
            #sidebar-container, .btn-print, .badge-live, .d-print-none { display: none !important; }
            
            /* Clean up container */
            .main-content { width: 100% !important; margin-left: 0 !important; padding: 0 !important; }
            .glass-card { background: #fff !important; border: 1px solid #000 !important; box-shadow: none !important; backdrop-filter: none !important; }
            
            /* Table Styling */
            .table-responsive { max-height: none !important; overflow: visible !important; display: block !important; }
            .custom-table { width: 100% !important; border-collapse: collapse !important; border: 2px solid #000 !important; }
            .custom-table th { color: #000 !important; border: 1px solid #000 !important; background: #eee !important; padding: 10px !important; position: static !important; }
            .custom-table td { color: #000 !important; border: 1px solid #000 !important; padding: 10px !important; }
            
            /* Elements cleanup */
            .text-white, .text-muted, h2, .revenue-text, .fw-bold { color: #000 !important; }
            .rank-circle { border: 1px solid #000 !important; color: #000 !important; background: #fff !important; }
            .badge-category { color: #000 !important; border: 1px solid #000 !important; background: #fff !important; }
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
        .preview-pdf { display: flex; gap: 8px; }
        .preview-body {
            flex: 1;
            background: #fff;
            color: #000;
            overflow: auto;
            padding: 20px;
        }
        .preview-doc { max-width: 980px; margin: 0 auto; }
        .preview-doc h3 { font-size: 16px; margin: 0 0 8px; }
        .preview-doc .preview-date { font-size: 12px; color: #444; margin-bottom: 12px; }
        .preview-doc table { width: 100%; border-collapse: collapse; border: 2px solid #000; }
        .preview-doc th, .preview-doc td { border: 1px solid #000; padding: 8px 10px; font-size: 12px; }
        .preview-doc th { background: #eee; text-transform: uppercase; letter-spacing: 0.5px; }

        @media print {
            @page { size: landscape; margin: 10mm; }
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
<body class="bike-performance-page">

<div id="sidebar-container">
    <?php include 'sidebar.php'; ?>
</div>

<main class="main-content">
    <div class="d-flex justify-content-between align-items-end mb-4">
        <div>
            <h2 class="fw-bold mb-0 text-white" style="font-family: 'Orbitron'; letter-spacing: 2px;">REVENUE <span class="text-danger">ANALYTICS</span></h2>
            <p class="text-muted small mb-0">Financial performance breakdown by unit</p>
        </div>
        <div class="text-end d-flex gap-2">
            <button type="button" class="btn btn-success btn-pdf" onclick="generatePDF()" style="font-family: 'Orbitron'; font-size: 0.8rem; padding: 0.5rem 1rem;">
                <i class="fa fa-download me-2"></i> DOWNLOAD PDF
            </button>
            <div class="badge bg-danger p-2 px-3 badge-live" style="font-family: 'Orbitron'; font-size: 0.7rem; display: flex; align-items: center;">LIVE REPORT</div>
        </div>
    </div>

    <div class="glass-card shadow-lg">
        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th class="text-center">Rank</th>
                        <th>Bike Configuration</th>
                        <th>Category</th>
                        <th class="text-center">Deployments</th>
                        <th class="text-end">Total Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $rank = 1;
                    if (!empty($bikes)):
                        foreach($bikes as $row): 
                            $is_top = ($row['total_earned'] == $max_revenue && $row['rental_count'] == $max_deployments && $max_revenue > 0);
                    ?>
                    <tr class="<?php echo $is_top ? 'top-earner-row' : ''; ?> align-middle">
                        <td class="text-center">
                            <div class="rank-circle mx-auto"><?php echo $rank++; ?></div>
                        </td>
                        <td>
                            <div class="fw-bold text-white"><?php echo htmlspecialchars($row['brand'] . " " . $row['model_name']); ?></div>
                            <div class="text-muted small" style="letter-spacing: 1px; color: #ccc !important; font-weight: 600;"><?php echo htmlspecialchars($row['plate_number']); ?></div>
                            <?php if($is_top): ?>
                                <span class="badge bg-warning text-dark mt-1 d-print-none" style="font-size: 0.6rem; font-family: 'Orbitron';">TOP PERFORMER</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge-category"><?php echo htmlspecialchars($row['category']); ?></span>
                        </td>
                        <td class="text-center">
                            <span class="fw-bold text-white"><?php echo $row['rental_count']; ?></span>
                        </td>
                        <td class="text-end">
                            <span class="revenue-text">&#8369;<?php echo number_format($row['total_earned'] ?? 0, 2); ?></span>
                        </td>
                    </tr>
                    <?php 
                        endforeach; 
                    else:
                    ?>
                    <tr>
                        <td colspan="5" class="text-center py-5 text-muted">No performance data found.</td>
                    </tr>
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

<script src="assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
<script>
function openPrintPreview() {
    if (window.electronPrintPreview) {
        window.electronPrintPreview();
        return;
    }
    try {
        const { ipcRenderer } = require('electron');
        ipcRenderer.invoke('print-preview');
        return;
    } catch (err) {
        // Non-Electron or no node integration
    }
    window.print();
}

function openNativePrint() {
    if (window.electronNativePrint) {
        window.electronNativePrint();
        return;
    }
    try {
        const { ipcRenderer } = require('electron');
        ipcRenderer.invoke('print-native');
        return;
    } catch (err) {
        // Non-Electron or no node integration
    }
    window.print();
}

function openPrintReport() {
    const table = document.querySelector('.custom-table');
    const previewDoc = document.getElementById('printPreviewDoc');
    const modal = document.getElementById('printPreviewModal');
    if (!table || !previewDoc || !modal) return;

    const reportDate = new Date().toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: '2-digit' });
    previewDoc.innerHTML = `
        <h3>RK Rental - Bike Performance Report</h3>
        <div class="preview-date">Generated: ${reportDate}</div>
        ${table.outerHTML}
    `;

    modal.classList.add('show');
    modal.setAttribute('aria-hidden', 'false');
}

function generatePDF() {
    const table = document.querySelector('.custom-table');
    if (!table) return;

    const reportDate = new Date().toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: '2-digit' });
    const rows = Array.from(document.querySelectorAll('.custom-table tbody tr')).map((row) => {
        const cells = row.querySelectorAll('td');
        if (cells.length < 5) return null;

        const rank = cells[0].innerText.trim().replace(/\s+/g, ' ');
        const bike = cells[1].innerText.trim().replace(/\s+/g, ' ');
        const category = cells[2].innerText.trim().replace(/\s+/g, ' ');
        const deployments = cells[3].innerText.trim().replace(/\s+/g, ' ');
        const revenue = cells[4].innerText.trim().replace(/\s+/g, ' ');

        return { rank, bike, category, deployments, revenue };
    }).filter(Boolean);

    const tableRowsHtml = rows.length > 0
        ? rows.map((row) => `
            <tr>
                <td>${row.rank}</td>
                <td>${row.bike}</td>
                <td>${row.category}</td>
                <td>${row.deployments}</td>
                <td>${row.revenue}</td>
            </tr>
        `).join('')
        : `<tr><td colspan="5">No performance data found.</td></tr>`;

    const element = document.createElement('div');
    element.innerHTML = `
        <div style="font-family: Arial, sans-serif; padding: 22px; background: #fff; color: #000; width: 980px;">
            <h3 style="margin-bottom: 10px; font-size: 24px; font-weight: 700;">RK Rental - Bike Performance Report</h3>
            <div style="margin-bottom: 18px; font-size: 14px; color: #444;">Generated: ${reportDate}</div>
            <table>
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Bike Configuration</th>
                        <th>Category</th>
                        <th>Deployments</th>
                        <th>Total Revenue</th>
                    </tr>
                </thead>
                <tbody>${tableRowsHtml}</tbody>
            </table>
        </div>
    `;

    element.querySelectorAll('table').forEach((el) => {
        el.style.width = '100%';
        el.style.tableLayout = 'fixed';
        el.style.borderCollapse = 'collapse';
        el.style.border = '2px solid #000';
    });

    element.querySelectorAll('th, td').forEach((el) => {
        el.style.border = '1px solid #000';
        el.style.padding = '10px 8px';
        el.style.fontSize = '12px';
        el.style.lineHeight = '1.3';
        el.style.wordBreak = 'break-word';
        el.style.overflowWrap = 'anywhere';
        el.style.whiteSpace = 'normal';
        el.style.color = '#000';
    });

    element.querySelectorAll('th').forEach((el) => {
        el.style.background = '#eee';
        el.style.fontSize = '12px';
        el.style.fontWeight = '700';
    });

    const rankCols = element.querySelectorAll('table th:nth-child(1), table td:nth-child(1)');
    rankCols.forEach((el) => el.style.width = '8%');
    const bikeCols = element.querySelectorAll('table th:nth-child(2), table td:nth-child(2)');
    bikeCols.forEach((el) => el.style.width = '44%');
    const categoryCols = element.querySelectorAll('table th:nth-child(3), table td:nth-child(3)');
    categoryCols.forEach((el) => el.style.width = '14%');
    const deployCols = element.querySelectorAll('table th:nth-child(4), table td:nth-child(4)');
    deployCols.forEach((el) => el.style.width = '14%');
    const revenueCols = element.querySelectorAll('table th:nth-child(5), table td:nth-child(5)');
    revenueCols.forEach((el) => el.style.width = '20%');

    const opt = {
        margin: [8, 8, 8, 8],
        filename: 'bike_performance_report.pdf',
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2 },
        jsPDF: { unit: 'mm', format: 'letter', orientation: 'landscape' }
    };

    html2pdf().set(opt).from(element).save();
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
</script>
</body>
</html>



