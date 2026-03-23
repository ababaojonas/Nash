<?php
session_start();
include 'db_connect.php';

date_default_timezone_set('Asia/Manila');

if (!isset($_GET['id'])) {
    die("Error: Receipt ID missing.");
}

$rental_id = intval($_GET['id']);
$fb_page_url = "https://www.facebook.com/profile.php?id=61577830746701"; 

$query = "SELECT r.*, b.brand, b.model_name, b.plate_number, u.full_name as staff_name 
          FROM rentals r 
          LEFT JOIN bikes b ON r.bike_id = b.id 
          LEFT JOIN users u ON r.processed_by = u.id 
          WHERE r.id = $rental_id";

$result = $conn->query($query);
if (!$result || $result->num_rows == 0) { die("Error: Receipt not found."); }
$data = $result->fetch_assoc();

// These objects capture both Date and Time from your database
$start = new DateTime($data['start_date']);
$end = new DateTime($data['end_date']);
$totalPrice = (float)$data['total_price'];
$paidAmount = isset($data['paid_amount']) ? (float)$data['paid_amount'] : 0.0;
$rentalStatus = strtolower(trim((string)($data['status'] ?? '')));
$isReservedNow = ($rentalStatus === 'reserved');
$isReservationFlow = $isReservedNow || ($paidAmount > 0 && $paidAmount < $totalPrice);
$walkInCollectedCash = $isReservationFlow ? 0.0 : $totalPrice;
$reservationDownPayment = $isReservationFlow ? min($paidAmount, $totalPrice) : 0.0;
$reservationBalance = $isReservationFlow ? max(0, $totalPrice - $reservationDownPayment) : 0.0;
$reservationBalancePaid = (!$isReservedNow && $isReservationFlow) ? $reservationBalance : 0.0;
$reservationBalanceRemaining = $isReservedNow ? $reservationBalance : 0.0;
$collateralText = trim(($data['deposit_type'] ?? '') . ' - ' . ($data['deposit_details'] ?? ''));
$collateralDisplay = $collateralText ?: 'No collateral recorded';
$backUrl = 'available_units.php';
if (!empty($_SERVER['HTTP_REFERER'])) {
    $parts = parse_url($_SERVER['HTTP_REFERER']);
    $path = $parts['path'] ?? '';
    if ($path) {
        $pos = stripos($path, '/rk_rental/');
        if ($pos !== false) {
            $path = substr($path, $pos + strlen('/rk_rental/'));
        }
        $path = ltrim($path, '/');
        $backUrl = $path ?: $backUrl;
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
    <title>Receipt #<?php echo $rental_id; ?> | RK Rental</title>
    <link href="assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/vendor/fontawesome/all.min.css">
    <style>
        body { background-color: #f4f7f6; font-family: 'Segoe UI', sans-serif; }
        .receipt-container { 
            width: 80mm;
            max-width: 100%;
            margin: 24px auto;
            background: white; 
            padding: 10mm 7mm;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }
        .brand-header { border-bottom: 2px solid #333; padding-bottom: 10px; margin-bottom: 30px; }
        .receipt-label { font-size: 0.7rem; font-weight: bold; color: #888; text-transform: uppercase; letter-spacing: 1px; }
        .receipt-value { font-size: 1rem; font-weight: 600; color: #222; margin-bottom: 15px; }
        .receipt-note { font-size: 0.8rem; color: #6c757d; margin-top: -10px; margin-bottom: 15px; }
        .total-box { border-top: 2px solid #333; border-bottom: 2px solid #333; padding: 20px 0; margin-top: 20px; }
        .qr-section { margin-top: 30px; padding-top: 20px; border-top: 1px dashed #ddd; text-align: center; }
        .qr-code { width: 120px; height: 120px; margin: 0 auto 10px; display: block; }
        .qr-code svg { width: 100%; height: 100%; display: block; background: #fff; }
        .qr-fallback { font-size: 0.78rem; color: #555; word-break: break-word; }

        .receipt-container .row {
            --bs-gutter-x: 0.75rem;
        }

        @media (max-width: 576px) {
            .receipt-container {
                width: 100%;
                padding: 24px 18px;
                margin: 12px auto;
            }
            .brand-header,
            .row.mt-4 {
                display: block !important;
            }
            .brand-header > div,
            .row.mt-4 > div,
            .row.mt-3 > div,
            .row > div {
                width: 100%;
                text-align: left !important;
            }
        }

        @media print {
            @page {
                size: portrait;
                margin: 8mm;
            }
            body { background-color: white !important; }
            .no-print { display: none !important; } 
            .container {
                width: auto !important;
                max-width: none !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .receipt-container {
                width: 72mm !important;
                max-width: 72mm !important;
                box-shadow: none !important;
                border: none !important;
                margin: 0 auto !important;
                padding: 0 !important;
                border-radius: 0 !important;
            }
            .receipt-label { font-size: 0.62rem; }
            .receipt-value { font-size: 0.92rem; }
            .receipt-note,
            .small { font-size: 0.72rem !important; }
            .h5 { font-size: 0.95rem !important; }
            .h3 { font-size: 1.15rem !important; }
            .qr-code { width: 90px; height: 90px; }
        }
            :root {
}
        body { font-family: "Inter", "Segoe UI", "Tahoma", "Verdana", "Arial", sans-serif !important; }
        h1, h2, h3, h4, h5, h6 { font-family: "Inter", "Segoe UI", "Tahoma", "Verdana", "Arial", sans-serif !important; }
        body, button, input, select, textarea, table, th, td, .btn, .form-control, .form-select, .nav-item-link {
            font-family: "Inter", "Segoe UI", "Tahoma", "Verdana", "Arial", sans-serif !important;
        }</style>
    <link rel="stylesheet" href="assets/css/offline-ui.css">
</head>
<body>

<div class="container">
    <div class="receipt-container">
        
        <div class="brand-header d-flex justify-content-between align-items-end">
            <div>
                <h2 class="fw-bold mb-0">RK RENTAL</h2>
                <p class="text-muted mb-0 small">Premium Motorcycle Rentals</p>
            </div>
            <div class="text-end">
                <h6 class="mb-0 text-uppercase">Official Receipt</h6>
                <span class="fw-bold text-danger">#<?php echo str_pad($rental_id, 5, '0', STR_PAD_LEFT); ?></span>
            </div>
        </div>

        <div class="row">
            <div class="col-6">
                <div class="receipt-label">Customer</div>
                <div class="receipt-value"><?php echo htmlspecialchars($data['customer_name']); ?></div>
            </div>
            <div class="col-6 text-end">
                <div class="receipt-label">Date Issued</div>
                <div class="receipt-value"><?php echo date('M d, Y'); ?></div>
            </div>
        </div>

        <div class="receipt-label">Motorcycle Unit</div>
        <div class="receipt-value"><?php echo $data['brand'] . " " . $data['model_name']; ?> (Plate: <?php echo $data['plate_number']; ?>)</div>

        <hr>

        <div class="row mt-3">
            <div class="col-6">
                <div class="receipt-label">Pick-up Date & Time</div>
                <div class="receipt-value small"><?php echo $start->format('M d, Y | h:i A'); ?></div>
            </div>
            <div class="col-6">
                <div class="receipt-label">Return Date & Time</div>
                <div class="receipt-value small"><?php echo $end->format('M d, Y | h:i A'); ?></div>
            </div>
        </div>

        <?php if ($isReservationFlow): ?>
        <div class="row mt-4">
            <div class="col-6">
                <div class="receipt-label">Down Payment (Reservation)</div>
                <div class="receipt-value">&#8369;<?php echo number_format($reservationDownPayment, 2); ?></div>
                <div class="receipt-note">Initial payment collected when the customer reserved the unit.</div>
            </div>
            <div class="col-6 text-end">
                <div class="receipt-label"><?php echo $isReservedNow ? 'Balance to Pay on Pick-up' : 'Balance Paid on Pick-up'; ?></div>
                <div class="receipt-value <?php echo $isReservedNow ? 'text-danger' : ''; ?>">&#8369;<?php echo number_format($isReservedNow ? $reservationBalanceRemaining : $reservationBalancePaid, 2); ?></div>
                <div class="receipt-note"><?php echo $isReservedNow ? 'This amount must be paid before the customer leaves with the unit.' : 'This amount was paid before the customer left with the unit.'; ?></div>
            </div>
        </div>
        <?php else: ?>
        <div class="row mt-4">
            <div class="col-6">
                <div class="receipt-label">Collected Cash</div>
                <div class="receipt-value">&#8369;<?php echo number_format($walkInCollectedCash, 2); ?></div>
            </div>
            <div class="col-6 text-end">
                <div class="receipt-label">Balance</div>
                <div class="receipt-value text-success">&#8369;0.00</div>
            </div>
        </div>
        <?php endif; ?>

        <div class="receipt-label">Collateral</div>
        <div class="receipt-value"><?php echo htmlspecialchars($collateralDisplay); ?></div>

        <div class="total-box d-flex justify-content-between align-items-center">
            <div class="h5 mb-0 fw-bold">TOTAL AMOUNT</div>
            <div class="h3 mb-0 fw-bold currency-safe">&#8369;<?php echo number_format($totalPrice, 2); ?></div>
        </div>

        <div class="qr-section">
            <p class="small fw-bold text-muted mb-2 text-uppercase">Scan to follow us on Facebook</p>
            <div id="qrCode" class="qr-code" aria-label="Facebook QR Code"></div>
            <div id="qrFallbackLink" class="qr-fallback">
                Facebook: <?php echo htmlspecialchars($fb_page_url, ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <p class="small text-muted mb-0">Processed by: <?php echo htmlspecialchars($data['staff_name']); ?></p>
        </div>

        <div class="no-print mt-5 d-flex gap-2">
            <button onclick="window.print()" class="btn btn-dark flex-grow-1 py-3 fw-bold">PRINT RECEIPT</button>
            <a href="<?php echo htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-outline-secondary px-4 py-3"><i class="fa fa-home"></i></a>
        </div>
    </div>
</div>

<script>
(function() {
    const target = document.getElementById('qrCode');
    const text = <?php echo json_encode($fb_page_url, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

    if (!target || !text) {
        return;
    }

    const VERSION = 3;
    const SIZE = 21 + ((VERSION - 1) * 4);
    const DATA_CODEWORDS = 55;
    const EC_CODEWORDS = 15;
    const PAD_BYTES = [0xEC, 0x11];
    const ALIGNMENT_CENTERS = [22];
    const FORMAT_BITS_L_MASK_0 = '111011111000100';

    function makeMatrix(size, fill) {
        return Array.from({ length: size }, () => Array(size).fill(fill));
    }

    function setModule(matrix, reserved, row, col, value, isReserved) {
        if (row < 0 || col < 0 || row >= SIZE || col >= SIZE) {
            return;
        }
        matrix[row][col] = value;
        if (isReserved) {
            reserved[row][col] = true;
        }
    }

    function addFinder(matrix, reserved, top, left) {
        for (let r = -1; r <= 7; r++) {
            for (let c = -1; c <= 7; c++) {
                const row = top + r;
                const col = left + c;
                const inCore = r >= 0 && r <= 6 && c >= 0 && c <= 6;
                const isDark = inCore && (
                    r === 0 || r === 6 || c === 0 || c === 6 ||
                    (r >= 2 && r <= 4 && c >= 2 && c <= 4)
                );
                setModule(matrix, reserved, row, col, isDark, true);
            }
        }
    }

    function addAlignment(matrix, reserved, centerRow, centerCol) {
        for (let r = -2; r <= 2; r++) {
            for (let c = -2; c <= 2; c++) {
                const row = centerRow + r;
                const col = centerCol + c;
                const dist = Math.max(Math.abs(r), Math.abs(c));
                setModule(matrix, reserved, row, col, dist !== 1, true);
            }
        }
    }

    function addTiming(matrix, reserved) {
        for (let i = 8; i < SIZE - 8; i++) {
            const value = i % 2 === 0;
            setModule(matrix, reserved, 6, i, value, true);
            setModule(matrix, reserved, i, 6, value, true);
        }
    }

    function reserveFormatAreas(reserved) {
        for (let i = 0; i <= 8; i++) {
            if (i !== 6) {
                reserved[8][i] = true;
                reserved[i][8] = true;
            }
        }
        for (let i = 0; i < 8; i++) {
            reserved[8][SIZE - 1 - i] = true;
        }
        for (let i = 0; i < 7; i++) {
            reserved[SIZE - 1 - i][8] = true;
        }
    }

    function initPatterns(matrix, reserved) {
        addFinder(matrix, reserved, 0, 0);
        addFinder(matrix, reserved, 0, SIZE - 7);
        addFinder(matrix, reserved, SIZE - 7, 0);
        addTiming(matrix, reserved);
        for (const center of ALIGNMENT_CENTERS) {
            addAlignment(matrix, reserved, center, center);
        }
        reserveFormatAreas(reserved);
        setModule(matrix, reserved, SIZE - 8, 8, true, true);
    }

    function toUtf8Bytes(str) {
        return Array.from(new TextEncoder().encode(str));
    }

    function bitsToBytes(bits) {
        const bytes = [];
        for (let i = 0; i < bits.length; i += 8) {
            bytes.push(parseInt(bits.slice(i, i + 8), 2));
        }
        return bytes;
    }

    function encodeData(str) {
        const dataBytes = toUtf8Bytes(str);
        let bits = '0100';
        bits += dataBytes.length.toString(2).padStart(8, '0');
        bits += dataBytes.map((byte) => byte.toString(2).padStart(8, '0')).join('');

        const maxBits = DATA_CODEWORDS * 8;
        bits += '0000'.slice(0, Math.min(4, maxBits - bits.length));
        while (bits.length % 8 !== 0) {
            bits += '0';
        }

        const bytes = bitsToBytes(bits);
        let padIndex = 0;
        while (bytes.length < DATA_CODEWORDS) {
            bytes.push(PAD_BYTES[padIndex % 2]);
            padIndex++;
        }
        return bytes;
    }

    function buildGfTables() {
        const exp = new Array(512);
        const log = new Array(256);
        let x = 1;
        for (let i = 0; i < 255; i++) {
            exp[i] = x;
            log[x] = i;
            x <<= 1;
            if (x & 0x100) {
                x ^= 0x11d;
            }
        }
        for (let i = 255; i < 512; i++) {
            exp[i] = exp[i - 255];
        }
        return { exp, log };
    }

    const GF = buildGfTables();

    function gfMul(a, b) {
        if (a === 0 || b === 0) {
            return 0;
        }
        return GF.exp[GF.log[a] + GF.log[b]];
    }

    function buildGenerator(degree) {
        let poly = [1];
        for (let i = 0; i < degree; i++) {
            const next = new Array(poly.length + 1).fill(0);
            for (let j = 0; j < poly.length; j++) {
                next[j] ^= gfMul(poly[j], GF.exp[i]);
                next[j + 1] ^= poly[j];
            }
            poly = next;
        }
        return poly;
    }

    function reedSolomon(data, ecLength) {
        const generator = buildGenerator(ecLength);
        const result = new Array(ecLength).fill(0);
        for (const byte of data) {
            const factor = byte ^ result[0];
            result.shift();
            result.push(0);
            for (let i = 0; i < ecLength; i++) {
                result[i] ^= gfMul(generator[i + 1], factor);
            }
        }
        return result;
    }

    function codewordsToBits(codewords) {
        let bits = '';
        for (const codeword of codewords) {
            bits += codeword.toString(2).padStart(8, '0');
        }
        return bits + '0000000';
    }

    function placeData(matrix, reserved, bits) {
        let bitIndex = 0;
        let direction = -1;

        for (let col = SIZE - 1; col > 0; col -= 2) {
            if (col === 6) {
                col--;
            }

            for (let rowStep = 0; rowStep < SIZE; rowStep++) {
                const row = direction === -1 ? SIZE - 1 - rowStep : rowStep;
                for (let offset = 0; offset < 2; offset++) {
                    const currentCol = col - offset;
                    if (reserved[row][currentCol]) {
                        continue;
                    }

                    const bit = bitIndex < bits.length ? bits[bitIndex] === '1' : false;
                    const maskedBit = ((row + currentCol) % 2 === 0) ? !bit : bit;
                    matrix[row][currentCol] = maskedBit;
                    bitIndex++;
                }
            }

            direction *= -1;
        }
    }

    function placeFormatBits(matrix, reserved) {
        const bits = FORMAT_BITS_L_MASK_0.split('').map((bit) => bit === '1');
        const first = [
            [8, 0], [8, 1], [8, 2], [8, 3], [8, 4], [8, 5], [8, 7], [8, 8],
            [7, 8], [5, 8], [4, 8], [3, 8], [2, 8], [1, 8], [0, 8]
        ];
        const second = [
            [8, SIZE - 1], [8, SIZE - 2], [8, SIZE - 3], [8, SIZE - 4],
            [8, SIZE - 5], [8, SIZE - 6], [8, SIZE - 7], [8, SIZE - 8],
            [SIZE - 7, 8], [SIZE - 6, 8], [SIZE - 5, 8], [SIZE - 4, 8],
            [SIZE - 3, 8], [SIZE - 2, 8], [SIZE - 1, 8]
        ];

        for (let i = 0; i < bits.length; i++) {
            const [r1, c1] = first[i];
            const [r2, c2] = second[i];
            setModule(matrix, reserved, r1, c1, bits[i], true);
            setModule(matrix, reserved, r2, c2, bits[i], true);
        }
    }

    function renderSvg(matrix) {
        const quiet = 4;
        const pixelSize = matrix.length + (quiet * 2);
        let paths = '';

        for (let row = 0; row < matrix.length; row++) {
            for (let col = 0; col < matrix.length; col++) {
                if (matrix[row][col]) {
                    paths += `<rect x="${col + quiet}" y="${row + quiet}" width="1" height="1"/>`;
                }
            }
        }

        target.innerHTML = `
            <svg viewBox="0 0 ${pixelSize} ${pixelSize}" role="img" aria-label="Facebook QR code">
                <rect width="${pixelSize}" height="${pixelSize}" fill="#ffffff"/>
                <g fill="#000000">${paths}</g>
            </svg>
        `;
    }

    try {
        const data = encodeData(text);
        const ec = reedSolomon(data, EC_CODEWORDS);
        const bits = codewordsToBits(data.concat(ec));
        const matrix = makeMatrix(SIZE, false);
        const reserved = makeMatrix(SIZE, false);

        initPatterns(matrix, reserved);
        placeData(matrix, reserved, bits);
        placeFormatBits(matrix, reserved);
        renderSvg(matrix);
    } catch (error) {
        target.style.display = 'none';
    }
})();
</script>
</body>
</html>












