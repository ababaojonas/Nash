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
    <title>RK Rental | Available Units</title>
    <link href="assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/vendor/fontawesome/all.min.css">
    <link rel="stylesheet" href="assets/vendor/flatpickr/flatpickr.min.css">
    <link rel="stylesheet" type="text/css" href="assets/vendor/flatpickr/dark.css">
    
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
        body { background-color: var(--rk-dark); background-image: var(--rk-bg-layer); background-attachment: fixed; font-family: 'Inter', sans-serif; color: #ffffff; margin: 0; }
        .main-wrapper { display: flex; min-height: 100vh; }
        .content-area { flex-grow: 1; padding: 30px 40px 40px; }
        @media (max-width: 991px) {
            .content-area { padding: 24px; }
        }
        .search-container { background: var(--glass); padding: 15px; border-radius: 20px; border: 1px solid var(--rk-border); margin-bottom: 25px; backdrop-filter: blur(10px); }
        .form-control-search { background-color: #1a1a1a !important; border: 1px solid #444 !important; color: #ffffff !important; height: 45px; }
        .card-table { border: 1px solid var(--rk-border); border-radius: 20px; background: var(--glass); overflow: hidden; backdrop-filter: blur(10px); }
        .table thead th { background-color: #121212; color: var(--rk-red); padding: 15px; font-family: 'Orbitron'; font-size: 0.85rem; border-bottom: 1px solid #2e2e2e; text-transform: uppercase; }
        .table tbody td { padding: 15px; color: #ffffff !important; background-color: #111 !important; border-bottom: 1px solid rgba(255,255,255,0.08); }
        .page-title { font-family: 'Orbitron'; letter-spacing: 2px; font-size: 2rem; }
        
        /* Status styles for the table (Maintenance Visibility) */
        .status-pill { font-size: 0.75rem; font-weight: 700; text-transform: uppercase; }
        .text-maintenance { color: #ffbb00; }
        .maintenance-note { font-size: 0.65rem; color: #ffbb00; display: block; font-style: italic; margin-top: 2px; }

        .btn-rent {
            background: linear-gradient(45deg, #ff4d4d, #b30000);
            border: none; color: white !important; border-radius: 6px; padding: 8px 18px; 
            font-family: 'Orbitron', sans-serif; font-size: 0.75rem; font-weight: 700; 
            text-transform: uppercase; transition: 0.3s; box-shadow: 0 0 10px rgba(255, 77, 77, 0.4);
            text-decoration: none; display: inline-block; cursor: pointer;
        }
        .btn-rent:hover { transform: scale(1.05); box-shadow: 0 0 20px rgba(255, 77, 77, 0.6); }
        .modal-content { background: #161616; border: 1px solid var(--rk-red); color: #fff; }
        .compact-label { font-size: 0.65rem; text-transform: uppercase; color: #bbb; font-weight: 700; display: block; margin-bottom: 2px; }
        .form-control-sm, .form-select-sm { background: #222 !important; border: 1px solid #444 !important; color: #fff !important; font-size: 0.8rem; }
        .form-control-sm::placeholder,
        .form-control-search::placeholder {
            color: #d6d6d6 !important;
            opacity: 1 !important;
        }
        .id-box-compact { background: #1a1a1a; border: 1px solid #333; border-radius: 6px; padding: 8px; }
        .id-preview-wrap { margin-top: 8px; min-height: 38px; }
        .id-preview-thumb {
            width: 54px;
            height: 54px;
            object-fit: cover;
            border-radius: 6px;
            border: 1px solid #555;
            box-shadow: 0 0 8px rgba(0,0,0,0.35);
            cursor: pointer;
        }
        .id-format-note { font-size: 0.62rem; color: #9b9b9b; text-align: right; margin-top: 4px; }
        .price-display-compact { background: #000; border: 1px solid var(--rk-red); border-radius: 8px; padding: 8px; margin-top: 10px; }
        .btn-save-final { background: linear-gradient(45deg, #ff4d4d, #b30000); color: #fff !important; font-family: 'Orbitron'; font-weight: 800; border: none; }
        
        .btn-print-contract { background: #333; color: #fff; border: 1px solid #555; font-family: 'Orbitron'; font-size: 0.7rem; }
        .btn-print-contract:hover { background: #444; color: #fff; }

        .marker-dot-container { position: absolute; bottom: 2px; left: 0; right: 0; display: flex; justify-content: center; gap: 2px; pointer-events: none; }
        .marker-dot { height: 5px; width: 5px; border-radius: 50%; display: inline-block; }
        .dot-start { background-color: #00ff00; box-shadow: 0 0 5px #00ff00; } 
        .dot-end { background-color: #ff4d4d; box-shadow: 0 0 5px #ff4d4d; }
        .flatpickr-day.flatpickr-disabled { color: rgba(255,255,255,0.1) !important; text-decoration: line-through; cursor: not-allowed !important; }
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
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold mb-0 page-title">AVAILABLE <span class="text-danger">FLEET</span></h2>
            <div class="text-secondary small">Today: <span class="text-white"><?php echo date('F d, Y'); ?></span></div>
        </div>

        <div class="search-container">
            <div class="input-group">
                <span class="input-group-text bg-dark border-secondary text-white"><i class="fa fa-search"></i></span>
                <input type="text" id="live-search" class="form-control form-control-search" placeholder="Search Brand, Model, or Plate Number..." autocomplete="off">
            </div>
        </div>

        <div class="card-table">
            <div class="table-responsive">
                <table class="table align-middle m-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Big Bike Details</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th>Daily Rate</th>
                            <th class="text-center">Quick Action</th>
                        </tr>
                    </thead>
                    <tbody id="bike-table-body"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="rentModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered"> 
        <form id="rentalForm" action="process_rental.php" method="POST" enctype="multipart/form-data" class="modal-content">
            <div class="modal-header border-secondary">
                <h6 class="modal-title fw-bold" style="font-family: 'Orbitron'; font-size: 0.8rem;"><i class="fa fa-bolt me-2 text-danger"></i>WALK-IN RENTAL</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body"> 
                <input type="hidden" name="bike_id" id="m_id">
                <input type="hidden" id="m_rate">
                <input type="hidden" name="total_amount" id="hidden_total_amount">
                <input type="hidden" name="start_date" id="hidden_start">
                <input type="hidden" name="end_date" id="hidden_end">
                
                <div class="mb-3">
                    <label class="compact-label">Customer Name</label>
                    <input type="text" name="customer_name" id="c_name" class="form-control form-control-sm" required placeholder="Juan Dela Cruz">
                </div>

                <div class="row g-2 mb-3">
                   <div class="col-12">
                        <label class="compact-label">Contact Number</label>
                        <input type="text" name="contact_no" id="contact_no" class="form-control form-control-sm" required placeholder="09123456789" maxlength="11" inputmode="numeric" pattern="09[0-9]{9}" title="Enter an 11-digit mobile number starting with 09.">
                    </div>
                </div>

                <div class="row g-2 mb-3"> 
                    <div class="col-6">
                        <div class="id-box-compact">
                            <label class="compact-label text-danger text-center">Primary ID</label>
                            <input type="text" name="id_type_1" value="Driver's License" class="form-control form-control-sm mb-2" readonly>
                            <input type="file" name="id_photo_1" id="id_photo_1" class="form-control form-control-sm" required accept=".jpg,.jpeg,image/jpeg">
                            <div class="id-preview-wrap">
                                <img id="preview_id_photo_1" class="id-preview-thumb d-none mt-1" alt="Primary ID preview">
                            </div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="id-box-compact">
                            <label class="compact-label text-danger text-center">Secondary ID</label>
                            <select name="id_type_2" class="form-select form-select-sm mb-2" required>
                                <option value="" disabled selected>Select ID</option>
                                <option value="National ID">National ID</option>
                                <option value="Passport">Passport</option>
                                <option value="Postal ID">Postal ID</option>
                            </select>
                            <input type="file" name="id_photo_2" id="id_photo_2" class="form-control form-control-sm" required accept=".jpg,.jpeg,image/jpeg">
                            <div class="id-preview-wrap">
                                <img id="preview_id_photo_2" class="id-preview-thumb d-none mt-1" alt="Secondary ID preview">
                            </div>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="id-format-note">Accepted format: JPG/JPEG only</div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="compact-label">Return Schedule (Pickup is Now)</label>
                    <div class="input-group">
                        <span class="input-group-text bg-dark border-secondary text-white"><i class="fa fa-calendar-alt"></i></span>
                        <input type="text" id="rental_date_picker" class="form-control form-control-sm" required placeholder="Select Return Date">
                    </div>
                    <div class="mt-2 small d-flex justify-content-between">
                         <div>
                            <span class="marker-dot dot-start"></span> <span style="font-size:0.6rem; color: #bbb;">Pickup Day</span>
                            <span class="marker-dot dot-end ms-1"></span> <span style="font-size:0.6rem; color: #bbb;">Return Day</span>
                        </div>
                        <div id="pickup_hint" class="text-info" style="font-size:0.65rem"></div>
                    </div>
                </div>

                <div class="price-display-compact text-center">
                    <div class="h4 fw-bold text-danger mb-0" id="live_total">&#8369; 0.00</div>
                    <span class="badge bg-danger mt-1" id="live_days">0 Days / 0 Hours</span>
                </div>
            </div>
            <div class="modal-footer bg-black border-0 d-flex gap-2">
                <button type="button" onclick="printContract()" class="btn btn-print-contract btn-sm flex-grow-1 py-2">
                    <i class="fa fa-file-pdf me-2"></i>PRINT CONTRACT
                </button>
                <button type="button" onclick="validateAndSubmit()" class="btn btn-save-final btn-sm flex-grow-1 py-2">
                    CONFIRM & SAVE
                </button>
            </div>
        </form>
    </div>
</div>

<script src="assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
<script src="assets/vendor/sweetalert2/sweetalert2.all.min.js"></script>
<script src="assets/vendor/flatpickr/flatpickr.js"></script>

<script>
let rentalPicker;
let rawBusyData = []; 
let reservedDates = { starts: [], ends: [], full: [] };
let frozenPickupTime = null; 
let rentModalObj = null;
let rentModalEl = null;
let rentModalBackdrop = null;

function resetRentForm() {
    const form = document.getElementById('rentalForm');
    if (form) form.reset();

    ['m_id', 'm_rate', 'hidden_total_amount', 'hidden_start', 'hidden_end'].forEach((id) => {
        const el = document.getElementById(id);
        if (el) el.value = '';
    });

    const pickupHint = document.getElementById('pickup_hint');
    if (pickupHint) pickupHint.innerText = '';

    const liveTotal = document.getElementById('live_total');
    if (liveTotal) liveTotal.innerHTML = "&#8369; 0.00";

    const liveDays = document.getElementById('live_days');
    if (liveDays) liveDays.innerText = "0 Days / 0 Hours";

    ['preview_id_photo_1', 'preview_id_photo_2'].forEach((id) => {
        const preview = document.getElementById(id);
        if (preview) {
            preview.src = '';
            preview.classList.add('d-none');
        }
    });

    if (rentalPicker) {
        rentalPicker.clear();
        rentalPicker.set('disable', []);
        rentalPicker.set('maxDate', null);
    }

    rawBusyData = [];
    reservedDates = { starts: [], ends: [], full: [] };
    frozenPickupTime = null;
}

function showRentModal() {
    if (rentModalObj) {
        rentModalObj.show();
        return;
    }
    if (!rentModalEl) return;
    rentModalEl.classList.add('show');
    rentModalEl.style.display = 'block';
    rentModalEl.removeAttribute('aria-hidden');
    rentModalEl.setAttribute('aria-modal', 'true');
    rentModalEl.setAttribute('role', 'dialog');
    document.body.classList.add('modal-open');

    rentModalBackdrop = document.createElement('div');
    rentModalBackdrop.className = 'modal-backdrop fade show';
    document.body.appendChild(rentModalBackdrop);
}

function hideRentModal() {
    if (rentModalObj) {
        rentModalObj.hide();
        resetRentForm();
        return;
    }
    if (!rentModalEl) return;
    rentModalEl.classList.remove('show');
    rentModalEl.style.display = 'none';
    rentModalEl.setAttribute('aria-hidden', 'true');
    rentModalEl.removeAttribute('aria-modal');
    rentModalEl.removeAttribute('role');
    document.body.classList.remove('modal-open');
    if (rentModalBackdrop) {
        rentModalBackdrop.remove();
        rentModalBackdrop = null;
    }
    resetRentForm();
}

document.addEventListener('DOMContentLoaded', function() {
    rentModalEl = document.getElementById('rentModal');
    if (window.bootstrap && window.bootstrap.Modal) {
        rentModalObj = new bootstrap.Modal(rentModalEl);
    }

    rentalPicker = flatpickr("#rental_date_picker", {
        enableTime: true,
        dateFormat: "Y-m-d H:i",
        time_24hr: false,
        disableMobile: "true",
        disable: [],
        onValueUpdate: function(selectedDates, dateStr, instance) {
            if (selectedDates.length === 1 && frozenPickupTime) {
                let returnDate = new Date(selectedDates[0]);

                returnDate.setHours(frozenPickupTime.getHours(), frozenPickupTime.getMinutes(), 0, 0);
                instance.setDate(returnDate, false);

                const conflict = checkTimeConflict(frozenPickupTime, returnDate);
                if(conflict) {
                    Swal.fire({
                        title: 'TIME CONFLICT!',
                        html: `This time slot is unavailable.<br>Reserved starting at <b class="text-danger">${conflict.time}</b>.`,
                        icon: 'error', background: '#161616', color: '#fff'
                    });
                    instance.clear();
                    document.getElementById('live_total').innerHTML = "&#8369; 0.00";
                    document.getElementById('live_days').innerText = "0 Days / 0 Hours";
                    return;
                }
                calculateRentalPrice(frozenPickupTime, returnDate);
            }
        },
        onDayCreate: function(dObj, dStr, fp, dayElem) {
            const dateStr = flatpickr.formatDate(dayElem.dateObj, "Y-m-d");
            let dotsHtml = '<div class="marker-dot-container">';
            if (reservedDates.starts.includes(dateStr)) dotsHtml += '<span class="marker-dot dot-start"></span>';
            if (reservedDates.ends.includes(dateStr)) dotsHtml += '<span class="marker-dot dot-end"></span>';
            dotsHtml += '</div>';
            dayElem.innerHTML += dotsHtml;
        }
    });
    fetchBikes();

    document.querySelectorAll('[data-bs-dismiss="modal"]').forEach((btn) => {
        btn.addEventListener('click', hideRentModal);
    });
    if (rentModalEl) {
        rentModalEl.addEventListener('hidden.bs.modal', resetRentForm);
        rentModalEl.addEventListener('click', (e) => {
            if (e.target === rentModalEl) hideRentModal();
        });
    }
});

function checkTimeConflict(start, end) {
    const buffer = 15 * 60000; 
    let conflict = null;
    rawBusyData.forEach(p => {
        let resStart = new Date(p.start.replace(/-/g, "/")).getTime();
        let resEnd = new Date(p.end.replace(/-/g, "/")).getTime();
        if (start.getTime() < resEnd && end.getTime() > (resStart - buffer)) {
            conflict = { time: flatpickr.formatDate(new Date(resStart), "h:i K") };
        }
    });
    return conflict;
}

function openRentModal(id, name, rate) {
    showRentModal();
    const now = new Date();
    now.setSeconds(0, 0);
    frozenPickupTime = now;

    const minReturnDate = new Date(now);
    minReturnDate.setDate(minReturnDate.getDate() + 1);

    fetch(`get_busy_dates.php?bike_id=${id}`)
        .then(res => res.json())
        .then(data => {
            rawBusyData = data.raw || [];
            
            if (rentalPicker) {
                rentalPicker.set("minDate", minReturnDate);
            }
            
            let nextRes = rawBusyData.map(p => new Date(p.start.replace(/-/g, "/"))).filter(s => s > now).sort((a,b)=>a-b)[0];
            if (rentalPicker) {
                rentalPicker.set("maxDate", nextRes || null);
            }

            reservedDates = { starts: data.starts || [], ends: data.ends || [], full: data.full || [] };
            if (rentalPicker) {
                const disabledDates = []
                    .concat(reservedDates.full || [])
                    .concat(reservedDates.starts || [])
                    .concat(reservedDates.ends || []);
                const uniqueDisabled = Array.from(new Set(disabledDates));
                rentalPicker.set("disable", uniqueDisabled);
            }
            
            document.getElementById('rentalForm').reset();
            document.getElementById('m_id').value = id;
            document.getElementById('m_rate').value = rate;
            
            const startStr = now.getFullYear() + "-" + ("0"+(now.getMonth()+1)).slice(-2) + "-" + ("0"+now.getDate()).slice(-2) + " " + ("0"+now.getHours()).slice(-2) + ":" + ("0"+now.getMinutes()).slice(-2) + ":00";
            document.getElementById('hidden_start').value = startStr;
            document.getElementById('pickup_hint').innerText = "Pickup: " + flatpickr.formatDate(now, "M d, h:i K");
            
            if (rentalPicker) {
                rentalPicker.clear();
            }
        })
        .catch(() => {
            document.getElementById('rentalForm').reset();
            document.getElementById('m_id').value = id;
            document.getElementById('m_rate').value = rate;
            const startStr = now.getFullYear() + "-" + ("0"+(now.getMonth()+1)).slice(-2) + "-" + ("0"+now.getDate()).slice(-2) + " " + ("0"+now.getHours()).slice(-2) + ":" + ("0"+now.getMinutes()).slice(-2) + ":00";
            document.getElementById('hidden_start').value = startStr;
            document.getElementById('pickup_hint').innerText = "Pickup: " + (window.flatpickr ? flatpickr.formatDate(now, "M d, h:i K") : startStr);
        });
}

function calculateRentalPrice(startDate, endDate) {
    const rate = parseFloat(document.getElementById('m_rate').value);
    const endStr = endDate.getFullYear() + "-" + ("0"+(endDate.getMonth()+1)).slice(-2) + "-" + ("0"+endDate.getDate()).slice(-2) + " " + ("0"+endDate.getHours()).slice(-2) + ":" + ("0"+endDate.getMinutes()).slice(-2) + ":00";
    document.getElementById('hidden_end').value = endStr;

    let diffInMs = endDate.getTime() - startDate.getTime();
    let diffInHrs = diffInMs / (1000 * 60 * 60);
    
    let days = Math.ceil(diffInHrs / 24);
    if (days < 1) days = 1; 

    let total = days * rate;
    
    document.getElementById('live_total').innerHTML = "&#8369; " + total.toLocaleString(undefined, {minimumFractionDigits: 2});
    document.getElementById('live_days').innerText = days + (days === 1 ? " Day" : " Days") + " (" + Math.round(diffInHrs) + " Hours)";
    document.getElementById('hidden_total_amount').value = total.toFixed(2);
}

function printContract() {
    window.open('RK-BIG-BIKE-RENTAL-CONTRACT.pdf', '_blank');
}

function fetchBikes(query = '') {
    fetch('fetch_search_results.php?search=' + encodeURIComponent(query))
        .then(res => res.text())
        .then(data => { document.getElementById('bike-table-body').innerHTML = data; });
}

document.getElementById('live-search').addEventListener('input', (e) => fetchBikes(e.target.value));

const contactInput = document.getElementById('contact_no');
if (contactInput) {
    contactInput.addEventListener('input', function() {
        this.value = this.value.replace(/\D/g, '').slice(0, 11);
    });
}

function validateAndSubmit() {
    const form = document.getElementById('rentalForm');
    if(!form.checkValidity()) { form.reportValidity(); return; }
    const contactNo = contactInput ? contactInput.value.trim() : '';
    if (!/^09\d{9}$/.test(contactNo)) {
        Swal.fire({
            title: 'INVALID CONTACT NUMBER',
            text: 'Please enter an 11-digit mobile number starting with 09.',
            icon: 'warning',
            background: '#161616',
            color: '#fff'
        });
        if (contactInput) contactInput.focus();
        return;
    }
    if(!document.getElementById('hidden_end').value) {
        Swal.fire({ title: 'REQUIRED', text: 'Please select a Return Date.', icon: 'warning', background: '#161616', color: '#fff' });
        return;
    }
    form.submit();
}

document.getElementById('bike-table-body').addEventListener('click', (e) => {
    const btn = e.target.closest('.js-rent-btn');
    if (!btn) return;
    const id = btn.getAttribute('data-id');
    const name = btn.getAttribute('data-name') || '';
    const rate = btn.getAttribute('data-rate');
    openRentModal(id, name, rate);
});

function bindImagePreview(inputId, previewId) {
    const input = document.getElementById(inputId);
    const preview = document.getElementById(previewId);

    input.addEventListener('change', function() {
        const file = this.files && this.files[0];
        if (!file) {
            preview.src = '';
            preview.classList.add('d-none');
            return;
        }

        const lowerName = file.name.toLowerCase();
        const isJpgOrJpeg = (file.type === 'image/jpeg') || lowerName.endsWith('.jpg') || lowerName.endsWith('.jpeg');
        if (!isJpgOrJpeg) {
            Swal.fire({
                title: 'INVALID FILE',
                text: 'Please upload JPG or JPEG files only.',
                icon: 'warning',
                background: '#161616',
                color: '#fff'
            });
            this.value = '';
            preview.src = '';
            preview.classList.add('d-none');
            return;
        }

        const objectUrl = URL.createObjectURL(file);
        preview.src = objectUrl;
        preview.classList.remove('d-none');
    });

    preview.addEventListener('click', function() {
        if (this.src) {
            window.open(this.src, '_blank');
        }
    });
}

bindImagePreview('id_photo_1', 'preview_id_photo_1');
bindImagePreview('id_photo_2', 'preview_id_photo_2');
</script>
</body>
</html>




