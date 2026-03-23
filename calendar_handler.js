// Calendar Handler - Dual Date Pickers with Shared Time
let currentBusyRanges = [];
let pickupFp;
let returnFp;
let selectedPickupDate = null;
let selectedReturnDate = null;

function normalizeDateOnly(date) {
    return new Date(date.getFullYear(), date.getMonth(), date.getDate());
}

function isDateInBusyRanges(date) {
    const target = normalizeDateOnly(date);
    for (const range of currentBusyRanges) {
        const startRaw = new Date(range.start || range.from);
        const endRaw = new Date(range.end || range.to);
        const start = normalizeDateOnly(startRaw);
        const end = normalizeDateOnly(endRaw);
        if (target >= start && target <= end) return true;
    }
    return false;
}

function initPickupCalendar(bookedRanges = []) {
    currentBusyRanges = Array.isArray(bookedRanges) ? bookedRanges : (bookedRanges.raw || []);

    if (pickupFp) pickupFp.destroy();
    
    pickupFp = flatpickr("#pickup_date", {
        minDate: "today",
        dateFormat: "M d, Y",
        disable: [
            function(date) {
                return isDateInBusyRanges(date);
            }
        ],
        onDayCreate: function(dObj, dStr, fp, dayElem) {
            const isDisabled = isDateInBusyRanges(dayElem.dateObj);
            
            // Mark booked dates with visual indicator
            currentBusyRanges.forEach(range => {
                const rangeStart = new Date(range.start || range.from);
                const rangeEnd = new Date(range.end || range.to);
                rangeStart.setHours(0, 0, 0, 0);
                rangeEnd.setHours(0, 0, 0, 0);
                
                if (normalizeDateOnly(dayElem.dateObj).getTime() === normalizeDateOnly(rangeStart).getTime()) {
                    dayElem.innerHTML += '<span class="day-mark mark-start" title="Reservation Start"></span>';
                }
                if (normalizeDateOnly(dayElem.dateObj).getTime() === normalizeDateOnly(rangeEnd).getTime()) {
                    dayElem.innerHTML += '<span class="day-mark mark-end" title="Reservation End"></span>';
                }
            });
            
            // Visual indicator for disabled dates
            if (isDisabled) {
                dayElem.style.opacity = '0.5';
                dayElem.style.cursor = 'not-allowed';
                dayElem.title = 'This date is reserved for this unit';
            }
            
        },
        onChange: function(selectedDates, dateStr, instance) {
            if (selectedDates.length > 0) {
                selectedPickupDate = new Date(selectedDates[0]);
                selectedReturnDate = null;
                document.getElementById('return_date').value = '';
                
                // Initialize return calendar when pickup is selected
                setTimeout(() => {
                    initReturnCalendar();
                }, 100);
            }
        }
    });
}

function initReturnCalendar() {
    if (!selectedPickupDate) {
        Swal.fire({ 
            title: 'Select Pickup Date First', 
            text: 'Please select a pickup date before choosing return date.', 
            icon: 'info', 
            background: '#161616', 
            color: '#fff', 
            confirmButtonColor: '#ffc107' 
        });
        return;
    }

    // Return date must be at least 1 day after pickup
    const minReturnDate = new Date(selectedPickupDate);
    minReturnDate.setDate(minReturnDate.getDate() + 1);

    // Find the next reservation after pickup date to set maxDate
    let maxReturnDate = null;
    currentBusyRanges.forEach(range => {
        let rangeStart = new Date(range.start || range.from);
        rangeStart.setHours(0, 0, 0, 0);
        
        // If reservation starts after selected pickup, it limits our return date
        if (rangeStart > selectedPickupDate) {
            if (!maxReturnDate || rangeStart < maxReturnDate) {
                maxReturnDate = new Date(rangeStart);
                maxReturnDate.setDate(maxReturnDate.getDate() - 1); // Return must be before next reservation
            }
        }
    });

    if (returnFp) returnFp.destroy();
    
    returnFp = flatpickr("#return_date", {
        minDate: minReturnDate,
        maxDate: maxReturnDate,
        dateFormat: "M d, Y",
        disable: [
            function(date) {
                return isDateInBusyRanges(date);
            }
        ],
        onDayCreate: function(dObj, dStr, fp, dayElem) {
            const isDisabled = isDateInBusyRanges(dayElem.dateObj);
            
            // Mark booked start and end dates
            currentBusyRanges.forEach(range => {
                const rangeStart = new Date(range.start || range.from);
                const rangeEnd = new Date(range.end || range.to);
                rangeStart.setHours(0, 0, 0, 0);
                rangeEnd.setHours(0, 0, 0, 0);
                
                if (normalizeDateOnly(dayElem.dateObj).getTime() === normalizeDateOnly(rangeStart).getTime()) {
                    dayElem.innerHTML += '<span class="day-mark mark-start" title="Reservation Start"></span>';
                }
                if (normalizeDateOnly(dayElem.dateObj).getTime() === normalizeDateOnly(rangeEnd).getTime()) {
                    dayElem.innerHTML += '<span class="day-mark mark-end" title="Reservation End"></span>';
                }
            });
            
            // Visual indicator for disabled dates
            if (isDisabled) {
                dayElem.style.opacity = '0.5';
                dayElem.style.cursor = 'not-allowed';
                dayElem.title = 'This date is reserved for this unit';
            }
            
        },
        onChange: function(selectedDates, dateStr, instance) {
            if (selectedDates.length > 0) {
                selectedReturnDate = new Date(selectedDates[0]);
                updateDateDisplay();
            }
        }
    });
}

function updateReturnCalendar() {
    if (returnFp) returnFp.destroy();
    if (selectedPickupDate) {
        initReturnCalendar();
    }
}

function updateDateDisplay() {
    if (!selectedPickupDate || !selectedReturnDate) return;
    
    const timeInput = document.getElementById('pickup_time').value;
    if (!timeInput) return;
    
    const [hours, minutes] = timeInput.split(':');
    
    // Create dates explicitly using local date components to avoid timezone issues
    const pickupDate = new Date(selectedPickupDate.getFullYear(), selectedPickupDate.getMonth(), selectedPickupDate.getDate(), parseInt(hours), parseInt(minutes), 0);
    const returnDate = new Date(selectedReturnDate.getFullYear(), selectedReturnDate.getMonth(), selectedReturnDate.getDate(), parseInt(hours), parseInt(minutes), 0);
    
    const startDateStr = formatDateTimeForDB(pickupDate);
    const endDateStr = formatDateTimeForDB(returnDate);
    
    document.getElementById('start_date_hidden').value = startDateStr;
    document.getElementById('end_date_hidden').value = endDateStr;
    
    calculateEstimate();
}

function formatDateTimeForDB(date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');
    return `${year}-${month}-${day} ${hours}:${minutes}`;
}

function calculateEstimate() {
    if (!selectedPickupDate || !selectedReturnDate) {
        document.getElementById('est_total').textContent = "₱ 0.00";
        document.getElementById('est_days').textContent = "0 Days";
        document.getElementById('hidden_total_amount').value = "0";
        document.getElementById('down_payment').value = "";
        return;
    }

    const bikeId = document.getElementById('bike_id').value;
    const selectedOption = document.querySelector(`#bike_id option[value="${bikeId}"]`);
    if (!selectedOption) return;

    const rate = parseFloat(selectedOption.getAttribute('data-rate')) || 0;
    if (rate <= 0) return;

    // Calculate days - minimum 1 day (24 hours)
    const start = new Date(selectedPickupDate);
    start.setHours(0, 0, 0, 0);
    
    const end = new Date(selectedReturnDate);
    end.setHours(0, 0, 0, 0);
    
    const diffTime = end - start;
    const days = Math.max(1, Math.ceil(diffTime / (1000 * 60 * 60 * 24))); // Minimum 1 day

    const total = rate * days;
    const downPayment = total * 0.5; // 50% down payment

    document.getElementById('est_total').textContent = "₱ " + total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    document.getElementById('est_days').textContent = days + " Day" + (days > 1 ? "s" : "");
    document.getElementById('hidden_total_amount').value = total;
    document.getElementById('down_payment').value = downPayment.toFixed(2);
}

$(document).ready(function() {
    // Bike selection: enable calendars
    $('#bike_id').on('change', function() {
        const bikeId = $(this).val();
        if (!bikeId) {
            if (pickupFp) pickupFp.destroy();
            if (returnFp) returnFp.destroy();
            selectedPickupDate = null;
            selectedReturnDate = null;
            document.getElementById('pickup_date').value = '';
            document.getElementById('return_date').value = '';
            return;
        }

        const rentalId = $('#rental_id').val() || '0';
        fetch(`get_busy_dates.php?bike_id=${bikeId}&exclude_id=${rentalId}`)
            .then(res => res.json())
            .then(bookingData => {
                initPickupCalendar(bookingData);
                selectedPickupDate = null;
                selectedReturnDate = null;
                document.getElementById('pickup_date').value = '';
                document.getElementById('return_date').value = '';
            })
            .catch(err => {
                console.error('Failed to load busy dates:', err);
                initPickupCalendar({ raw: [] });
            });
    });

    // Time change: update display
    $('#pickup_time').on('change input', function() {
        updateDateDisplay();
    });

    // Form submission validation
    $('#reservationForm').on('submit', function(e) {
        if (!selectedPickupDate || !selectedReturnDate) {
            e.preventDefault();
            Swal.fire({
                title: 'Incomplete Selection',
                text: 'Please select both pickup and return dates.',
                icon: 'warning',
                background: '#161616',
                color: '#fff',
                confirmButtonColor: '#ffc107'
            });
            return false;
        }

        const timeInput = $('#pickup_time').val();
        if (!timeInput) {
            e.preventDefault();
            Swal.fire({
                title: 'Time Required',
                text: 'Please set the time for pickup.',
                icon: 'warning',
                background: '#161616',
                color: '#fff',
                confirmButtonColor: '#ffc107'
            });
            return false;
        }

        // Ensure hidden fields are populated before submission
        updateDateDisplay();

        const deposit = document.getElementById('deposit_details').value.trim();
        if (document.getElementById('deposit_type').value === 'Cash') {
            const depositAmount = parseFloat(deposit.replace(/[₱,\s]/g, '')) || 0;
            if (depositAmount < 2000) {
                e.preventDefault();
                Swal.fire({
                    title: 'Deposit Too Low',
                    text: 'Cash deposit must be at least ₱2,000.',
                    icon: 'warning',
                    background: '#161616',
                    color: '#fff',
                    confirmButtonColor: '#ffc107'
                });
                return false;
            }
        }
    });

    // Preset cash deposit
    $('#deposit_type').on('change', function() {
        if ($(this).val() === 'Cash') {
            document.getElementById('deposit_details').placeholder = '₱2,000 (minimum)';
            if (!document.getElementById('deposit_details').value) {
                document.getElementById('deposit_details').value = '₱2,000';
            }
        } else {
            document.getElementById('deposit_details').placeholder = 'Plate Number';
            document.getElementById('deposit_details').value = '';
        }
    });
});
