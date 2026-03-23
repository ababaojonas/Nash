<?php
session_start();
include 'db_connect.php';
date_default_timezone_set('Asia/Manila');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="favicon.ico">
<link rel="icon" type="image/jpeg" href="rk rental logo.jpg">
    <title>RK Rental | Fleet Calendar</title>
    <link href="assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    
    <script src="assets/vendor/fullcalendar/index.global.min.js"></script>
    
    <script src="assets/vendor/sweetalert2/sweetalert2.all.min.js"></script>
    <link rel="stylesheet" href="assets/vendor/fontawesome/all.min.css">
    <style>
        :root {
            --rk-dark: #0a0a0a;
            --rk-red: #ff4d4d;
            --rk-yellow: #ffc107;
            --glass: rgba(18, 18, 18, 0.84);
            --rk-border: rgba(255, 255, 255, 0.14);
            --rk-muted: #b8b8b8;
            --rk-bg-layer:
                radial-gradient(circle at 25% 25%, rgba(255, 255, 255, 0.03) 0 1px, transparent 1.3px) 0 0 / 18px 18px,
                radial-gradient(circle at 75% 75%, rgba(255, 255, 255, 0.018) 0 1px, transparent 1.3px) 9px 9px / 18px 18px,
                linear-gradient(180deg, #111111 0%, #090909 56%, #050505 100%);
        }
        body { background-color: var(--rk-dark); background-image: var(--rk-bg-layer); background-attachment: fixed; color: #fff; font-family: 'Inter', sans-serif; margin: 0; }
        .main-wrapper { display: flex; min-height: 100vh; }
        .content-area { flex-grow: 1; padding: 0 40px 40px; background: transparent; }
        @media (max-width: 991px) {
            .content-area { padding: 24px; }
        }
        .header-card { background: var(--glass); border: 1px solid var(--rk-border); border-left: 4px solid var(--rk-red); padding: 20px; border-radius: 20px; margin-bottom: 30px; backdrop-filter: blur(10px); }
        .calendar-container { background: var(--glass); padding: 25px; border-radius: 20px; border: 1px solid var(--rk-border); backdrop-filter: blur(10px); }
        
        /* FullCalendar Dark Theme Overrides */
        .fc { color: #fff; max-width: 100%; }
        .fc-col-header-cell { font-family: 'Orbitron'; color: var(--rk-red); padding: 10px 0 !important; background: #121212; }
        .fc-daygrid-day-number { color: #aaa; text-decoration: none; padding: 5px !important; }
        .fc-day-today { background: rgba(217, 83, 79, 0.1) !important; }
        .fc-theme-standard td, .fc-theme-standard th { border: 1px solid #222 !important; }
        .fc-button-primary { background-color: #1d1d1d !important; border-color: #444 !important; font-family: 'Orbitron'; font-size: 0.7rem !important; text-transform: uppercase; }
        .fc-button-primary:hover { background-color: var(--rk-red) !important; }
        .fc-button-active { background-color: var(--rk-red) !important; }
        .fc-toolbar-title { font-family: 'Orbitron'; font-size: 1.2rem !important; }
        .fc-event { cursor: pointer; border-radius: 4px !important; padding: 2px 5px; border: none !important; }
        .fc-list-day-cushion { background: #222 !important; }
        .fc-list-event:hover td { background: #1a1a1a !important; }
        body { font-family: \"Inter\", sans-serif; }
        h1, h2, h3, h4, h5, h6 { font-family: var(--rk-font-head) !important; }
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

<div class="main-wrapper">
    <?php include 'sidebar.php'; ?>
    <div class="content-area">
        <div class="header-card d-flex justify-content-between align-items-center">
            <h4 style="font-family: 'Orbitron'; margin: 0;">FLEET <span class="text-danger">CALENDAR</span></h4>
            <div class="text-end">
                <div class="fw-bold" style="font-family: 'Orbitron'; color: #fff;"><?php echo date('M d, Y'); ?></div>
                <div class="text-secondary small" style="letter-spacing: 1px; text-transform: uppercase;"><?php echo date('l'); ?></div>
            </div>
        </div>

        <div class="calendar-container">
            <div id="calendar"></div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var calendarEl = document.getElementById('calendar');
    
    // Safety check: ensure the element exists before initializing
    if (!calendarEl) return;

    var calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        headerToolbar: { 
            left: 'prev,next today', 
            center: 'title', 
            right: 'dayGridMonth,listMonth' 
        },
        events: 'fetch_rentals.php',
        height: 'auto',
        
        eventClick: function(info) {
            const props = info.event.extendedProps;
            const statusColor = (props.status === 'reserved') ? '#ffc107' : '#d9534f';
            const formatPHP = (num) => (parseFloat(num) || 0).toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            const totalAmount = parseFloat(props.total_amount) || 0;
            const paidAmount = parseFloat(props.paid_amount) || 0;
            const isReservedNow = props.status === 'reserved';
            const isReservationFlow = isReservedNow || (paidAmount > 0 && paidAmount < totalAmount);
            const downPayment = isReservationFlow ? Math.min(paidAmount, totalAmount) : 0;
            const reservationBalance = isReservationFlow ? Math.max(0, totalAmount - downPayment) : 0;
            const walkInCollectedCash = isReservationFlow ? 0 : totalAmount;
            const paymentSummaryHtml = isReservationFlow
                ? `
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <div class="p-2 text-center rounded" style="background:#000; border: 1px solid #333">
                                <small class="text-secondary d-block" style="font-size:0.6rem;">DOWN PAYMENT</small>
                                <strong class="text-white currency-safe">&#8369;${formatPHP(downPayment)}</strong>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-2 text-center rounded" style="background:#000; border: 1px solid #333">
                                <small class="text-secondary d-block" style="font-size:0.6rem;">${isReservedNow ? 'BALANCE TO PAY' : 'BALANCE PAID'}</small>
                                <strong class="text-white currency-safe">&#8369;${formatPHP(reservationBalance)}</strong>
                            </div>
                        </div>
                    </div>
                    <div class="p-2 text-center rounded" style="background: rgba(255,255,255,0.05); border: 1px dashed ${statusColor}">
                        <small class="text-secondary d-block" style="font-size:0.6rem;">PAYMENT STATUS</small> 
                        <span class="fw-bold" style="color:${statusColor}; font-size: 1rem;">${isReservedNow ? 'Reserved with 50% down payment' : 'Reservation fully settled on pick-up'}</span>
                    </div>
                `
                : `
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <div class="p-2 text-center rounded" style="background:#000; border: 1px solid #333">
                                <small class="text-secondary d-block" style="font-size:0.6rem;">COLLECTED CASH</small>
                                <strong class="text-white currency-safe">&#8369;${formatPHP(walkInCollectedCash)}</strong>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-2 text-center rounded" style="background:#000; border: 1px solid #333">
                                <small class="text-secondary d-block" style="font-size:0.6rem;">BALANCE</small>
                                <strong class="text-success currency-safe">&#8369;0.00</strong>
                            </div>
                        </div>
                    </div>
                    <div class="p-2 text-center rounded" style="background: rgba(255,255,255,0.05); border: 1px dashed ${statusColor}">
                        <small class="text-secondary d-block" style="font-size:0.6rem;">PAYMENT STATUS</small> 
                        <span class="fw-bold" style="color:${statusColor}; font-size: 1rem;">Walk-in fully paid before release</span>
                    </div>
                `;

            // Format Pickup Date
            const pickupDate = info.event.start.toLocaleDateString('en-PH', {month:'long', day:'numeric', year:'numeric'});
            
            // Format Return Date Safely
            let returnDate = 'N/A';
            if (props.actual_return) {
                const dateObj = new Date(props.actual_return);
                if (!isNaN(dateObj)) {
                    returnDate = dateObj.toLocaleDateString('en-PH', {month:'long', day:'numeric', year:'numeric'});
                }
            }

            Swal.fire({
                title: `<span style="font-family:Orbitron; font-size:1.1rem; color:${statusColor}">${info.event.title}</span>`,
                html: `
                    <div class="text-start small" style="color:#eee; line-height: 1.6; font-family:'Inter', sans-serif;">
                        <p class="mb-1"><strong>RIDER:</strong> <span class="text-white">${props.customer_name}</span></p>
                        <p class="mb-1"><strong>CONTACT:</strong> <span class="text-white">${props.contact_no || 'N/A'}</span></p>
                        <hr style="border-color:#333; margin: 10px 0;">
                        <p class="mb-1"><strong>PICKUP:</strong> ${pickupDate}</p>
                        <p class="mb-1"><strong>RETURN:</strong> ${returnDate}</p>
                        <p class="mb-3"><strong>DURATION:</strong> ${props.days_count} Day(s)</p>
                        
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <div class="p-2 text-center rounded" style="background:#000; border: 1px solid #333">
                                    <small class="text-secondary d-block" style="font-size:0.6rem;">TOTAL</small>
                                    <strong class="text-white currency-safe">&#8369;${formatPHP(totalAmount)}</strong>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-2 text-center rounded" style="background:#000; border: 1px solid #333">
                                    <small class="text-secondary d-block" style="font-size:0.6rem;">BOOKING TYPE</small>
                                    <strong class="text-white">${isReservationFlow ? 'Reservation' : 'Walk-in'}</strong>
                                </div>
                            </div>
                        </div>
                        
                        ${paymentSummaryHtml}
                    </div>
                `,
                background: '#111',
                confirmButtonColor: statusColor,
                confirmButtonText: 'CLOSE',
                customClass: {
                    popup: 'border-1 border-secondary'
                }
            });
        }
    });
    calendar.render();
});
</script>
</body>
</html>















