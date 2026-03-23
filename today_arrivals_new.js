// Simple Two-Date-Picker Implementation
let pickupFp, returnFp;
let currentBusyRanges = [];

function recalculateEstimate() {
    const pickupDateStr = document.getElementById('pickup_date').value;
    const pickupTimeStr = document.getElementById('pickup_time').value;
    const returnDateStr = document.getElementById('return_date').value;
    const returnTimeStr = document.getElementById('return_time').value;
    const bikeSelect = document.getElementById('bike_id');
    
    if (!pickupDateStr || !pickupTimeStr || !returnDateStr || !returnTimeStr || bikeSelect.selectedIndex === 0) {
        document.getElementById('est_total').textContent = "₱ 0.00";
        document.getElementById('est_days').textContent = "0 Days";
        document.getElementById('hidden_total_amount').value = "0";
        document.getElementById('start_date_hidden').value = "";
        document.getElementById('end_date_hidden').value = "";
        return;
    }
    
    const startDate = new Date(pickupDateStr + 'T' + pickupTimeStr);
    const endDate = new Date(returnDateStr + 'T' + returnTimeStr);
    
    if (startDate >= endDate) {
        Swal.fire({
            title: 'Invalid Dates',
            text: 'Return date/time must be after pickup date/time',
            icon: 'error',
            background: '#161616',
            color: '#fff',
            confirmButtonColor: '#ffc107'
        });
        return;
    }
    
    const rate = parseFloat(bikeSelect.options[bikeSelect.selectedIndex].getAttribute('data-rate'));
    let diffHours = Math.abs(endDate - startDate) / 36e5;
    let diffDays = Math.ceil(diffHours / 24);
    if (diffDays < 1) diffDays = 1;
    
    const total = diffDays * rate;
    document.getElementById('est_total').textContent = "₱ " + total.toLocaleString(undefined, {minimumFractionDigits: 2});
    document.getElementById('est_days').textContent = diffDays + " Day(s)";
    document.getElementById('hidden_total_amount').value = total.toFixed(2);
    
    // Auto-set down payment to 50% of total
    const downPaymentAmount = total * 0.5;
    document.getElementById('down_payment').value = downPaymentAmount.toFixed(2);
    
    // Update hidden fields for form submission with time included
    const pickupDateTime = pickupDateStr + ' ' + pickupTimeStr + ':00';
    const returnDateTime = returnDateStr + ' ' + returnTimeStr + ':00';
    document.getElementById('start_date_hidden').value = pickupDateTime;
    document.getElementById('end_date_hidden').value = returnDateTime;
}

function initDatePickers(bookedRanges = []) {
    currentBusyRanges = Array.isArray(bookedRanges) ? bookedRanges : (bookedRanges.raw || []);

    const disableList = [];
    currentBusyRanges.forEach(range => {
        let start = new Date(range.start || range.from);
        let end = new Date(range.end || range.to);
        let middleStart = new Date(start); 
        middleStart.setDate(middleStart.getDate() + 1);
        let middleEnd = new Date(end); 
        middleEnd.setDate(middleEnd.getDate() - 1);
        if (middleStart <= middleEnd) {
            disableList.push({ 
                from: middleStart.toISOString().split('T')[0], 
                to: middleEnd.toISOString().split('T')[0] 
            });
        }
    });

    // Destroy existing pickers
    if (pickupFp) pickupFp.destroy();
    if (returnFp) returnFp.destroy();

    // Initialize Pickup Date Picker
    pickupFp = flatpickr("#pickup_date", {
        minDate: "today",
        dateFormat: "Y-m-d",
        disable: disableList,
        onChange: function(selectedDates) {
            if (selectedDates.length > 0) {
                recalculateEstimate();
            }
        }
    });

    // Initialize Return Date Picker
    returnFp = flatpickr("#return_date", {
        minDate: "today",
        dateFormat: "Y-m-d",
        disable: disableList,
        onChange: function(selectedDates) {
            if (selectedDates.length > 0) {
                recalculateEstimate();
            }
        }
    });
}

// Setup event listeners when document is ready
document.addEventListener('DOMContentLoaded', function() {
    // Bike selection
    document.getElementById('bike_id').addEventListener('change', function() {
        const bikeId = this.value;
        const rentalId = document.getElementById('rental_id').value || 0;
        
        document.getElementById('pickup_date').disabled = !bikeId;
        document.getElementById('return_date').disabled = !bikeId;
        
        if (bikeId) {
            fetch(`get_busy_dates.php?bike_id=${bikeId}&exclude_id=${rentalId}`)
                .then(res => {
                    if (!res.ok) throw new Error(`HTTP error! status: ${res.status}`);
                    return res.json();
                })
                .then(data => initDatePickers(data))
                .catch(err => {
                    console.error('Error loading busy dates:', err);
                    Swal.fire({
                        title: 'Calendar Error',
                        text: 'Failed to load available dates.',
                        icon: 'error',
                        background: '#161616',
                        color: '#fff',
                        confirmButtonColor: '#ffc107'
                    });
                    initDatePickers({ raw: [] });
                });
        }
    });

    // Time change listeners
    document.getElementById('pickup_time').addEventListener('change', recalculateEstimate);
    document.getElementById('return_time').addEventListener('change', recalculateEstimate);

    // Deposit type handler
    document.getElementById('deposit_type').addEventListener('change', function() {
        const depositDetails = document.getElementById('deposit_details');
        if (this.value === 'Cash') {
            depositDetails.placeholder = '₱2,000 minimum';
            depositDetails.value = '₱2,000';
        } else {
            depositDetails.placeholder = 'Plate No. (e.g., ABC-1234)';
            depositDetails.value = '';
        }
    });

    // Form submission validation
    document.getElementById('reservationForm').addEventListener('submit', function(e) {
        const pickupDate = document.getElementById('pickup_date').value;
        const pickupTime = document.getElementById('pickup_time').value;
        const returnDate = document.getElementById('return_date').value;
        const returnTime = document.getElementById('return_time').value;
        const depositType = document.getElementById('deposit_type').value;
        const depositDetails = document.getElementById('deposit_details').value;
        
        // Validate all dates/times are set
        if (!pickupDate || !pickupTime || !returnDate || !returnTime) {
            e.preventDefault();
            Swal.fire({
                title: 'INCOMPLETE SCHEDULE',
                text: 'Please fill in all pickup and return dates/times.',
                icon: 'error',
                background: '#161616',
                color: '#fff',
                confirmButtonColor: '#ffc107'
            });
            return;
        }
        
        // Validate cash deposit minimum
        if (depositType === 'Cash') {
            const numValue = parseInt(depositDetails.replace(/[^0-9]/g, ''));
            if (isNaN(numValue) || numValue < 2000) {
                e.preventDefault();
                Swal.fire({
                    title: 'Invalid Deposit',
                    text: 'Cash deposit must be at least ₱2,000',
                    icon: 'error',
                    background: '#161616',
                    color: '#fff',
                    confirmButtonColor: '#ffc107'
                });
                return;
            }
        }
    });
});

function prepareNew() {
    document.getElementById('reservationForm').reset();
    document.getElementById('rental_id').value = '';
    document.getElementById('modalTitle').textContent = 'NEW RESERVATION';
    document.getElementById('submitBtn').textContent = 'REGISTER RESERVATION';
    document.getElementById('pickup_date').value = '';
    document.getElementById('pickup_time').value = '10:00';
    document.getElementById('return_date').value = '';
    document.getElementById('return_time').value = '10:00';
    document.getElementById('est_total').textContent = "₱ 0.00";
    document.getElementById('est_days').textContent = "0 Days";
    document.getElementById('down_payment').value = '';
    document.getElementById('deposit_details').value = '';
    
    const previews = ['preview_primary_id_img', 'preview_secondary_id_img'];
    previews.forEach(id => {
        const elem = document.getElementById(id);
        if (elem) {
            elem.src = '';
            elem.classList.add('d-none');
        }
    });
    
    if (pickupFp) pickupFp.destroy();
    if (returnFp) returnFp.destroy();
}

function openEditModal(data) {
    prepareNew();
    document.getElementById('modalTitle').textContent = 'EDIT RESERVATION';
    document.getElementById('submitBtn').textContent = 'UPDATE RESERVATION';
    document.getElementById('rental_id').value = data.id;
    document.getElementById('bike_id').value = data.bike_id;
    document.getElementById('customer_name').value = data.customer_name;
    document.getElementById('contact_no').value = data.contact_no;
    document.getElementById('secondary_id_type').value = data.id_type_2;
    document.getElementById('down_payment').value = data.paid_amount;
    document.getElementById('deposit_type').value = data.deposit_type;
    document.getElementById('deposit_details').value = data.deposit_details;
    
    const sDate = new Date(data.start_date);
    const eDate = new Date(data.end_date);
    document.getElementById('pickup_date').value = sDate.toISOString().split('T')[0];
    document.getElementById('pickup_time').value = ('0' + sDate.getHours()).slice(-2) + ':' + ('0' + sDate.getMinutes()).slice(-2);
    document.getElementById('return_date').value = eDate.toISOString().split('T')[0];
    document.getElementById('return_time').value = ('0' + eDate.getHours()).slice(-2) + ':' + ('0' + eDate.getMinutes()).slice(-2);
    
    if (data.id_photo_1) {
        document.getElementById('preview_primary_id_img').src = 'uploads/' + data.id_photo_1;
        document.getElementById('preview_primary_id_img').classList.remove('d-none');
    }
    if (data.id_photo_2) {
        document.getElementById('preview_secondary_id_img').src = 'uploads/' + data.id_photo_2;
        document.getElementById('preview_secondary_id_img').classList.remove('d-none');
    }
    
    document.getElementById('existing_photo_1').value = data.id_photo_1;
    document.getElementById('existing_photo_2').value = data.id_photo_2;
    
    new bootstrap.Modal(document.getElementById('arrivalModal')).show();
    
    fetch(`get_busy_dates.php?bike_id=${data.bike_id}&exclude_id=${data.id}`)
        .then(res => res.json())
        .then(data => {
            initDatePickers(data);
            recalculateEstimate();
        })
        .catch(err => {
            console.error('Failed to load busy dates:', err);
            initDatePickers({ raw: [] });
            recalculateEstimate();
        });
}
