// ═══════════════════════════════════════════════════════════════
// BAT CAVE CAFE - BOOKING.JS - COMPLETE WITH ANIMATIONS
// Enhanced number controls and smooth cost animations
// ═══════════════════════════════════════════════════════════════

document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('bookingForm');
    const dateInput = document.getElementById('date');
    const startTimeInput = document.getElementById('start_time');
    const hoursInput = document.getElementById('hours');
    const purposeInput = document.getElementById('purpose');
    const numPeopleInput = document.getElementById('num_people');
    const equipmentCheckboxes = document.querySelectorAll('input[name="equipment[]"]');
    const studentIdGroup = document.getElementById('student_id_group');
    const studentIdInput = document.getElementById('student_id');
    
    // Number input buttons
    const increaseHours = document.getElementById('increaseHours');
    const decreaseHours = document.getElementById('decreaseHours');
    const increasePeople = document.getElementById('increasePeople');
    const decreasePeople = document.getElementById('decreasePeople');
    
    // Animated number changes
    function animateNumber(input) {
        input.classList.add('pulse');
        setTimeout(() => input.classList.remove('pulse'), 400);
    }
    
    // Hours control
    if (increaseHours) {
        increaseHours.addEventListener('click', function() {
            let value = parseInt(hoursInput.value) || 1;
            hoursInput.value = value + 1;
            animateNumber(hoursInput);
            calculateCost();
            
            // Re-initialize Lucide icons after DOM change
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });
    }
    
    if (decreaseHours) {
        decreaseHours.addEventListener('click', function() {
            let value = parseInt(hoursInput.value) || 1;
            if (value > 1) {
                hoursInput.value = value - 1;
                animateNumber(hoursInput);
                calculateCost();
            }
            
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });
    }
    
    // People control
    if (increasePeople) {
        increasePeople.addEventListener('click', function() {
            let value = parseInt(numPeopleInput.value) || 1;
            if (value < 20) {
                numPeopleInput.value = value + 1;
                animateNumber(numPeopleInput);
                calculateCost();
            }
            
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });
    }
    
    if (decreasePeople) {
        decreasePeople.addEventListener('click', function() {
            let value = parseInt(numPeopleInput.value) || 1;
            if (value > 1) {
                numPeopleInput.value = value - 1;
                animateNumber(numPeopleInput);
                calculateCost();
            }
            
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });
    }
    
    // Show/hide Student ID based on purpose
    purposeInput.addEventListener('change', function() {
        if (this.value === 'Study') {
            studentIdGroup.style.display = 'block';
            studentIdInput.required = true;
        } else {
            studentIdGroup.style.display = 'none';
            studentIdInput.required = false;
        }
        calculateCost();
    });
    
    // Calculate cost on any input change
    const calcTriggers = [hoursInput, purposeInput, numPeopleInput, ...equipmentCheckboxes];
    calcTriggers.forEach(el => {
        el.addEventListener('change', calculateCost);
        el.addEventListener('input', calculateCost);
    });
    
    // Initial calculation
    calculateCost();
    
    // Animate cost values when they change
    function animateCostValue(element) {
        element.classList.add('updating');
        setTimeout(() => element.classList.remove('updating'), 500);
    }
    
    function calculateCost() {
        const hours = parseInt(hoursInput.value) || 0;
        const purpose = purposeInput.value;
        
        // Count selected equipment
        let equipmentCount = 0;
        equipmentCheckboxes.forEach(cb => {
            if (cb.checked) equipmentCount++;
        });
        
        let baseRate = 0;
        let equipmentFees = 0;
        let minFeeApplied = false;
        let totalCost = 0;
        
        // Calculate based on purpose
        if (purpose === 'Event' || purpose === 'Gathering') {
            baseRate = hours * RATES.event;
        } else {
            baseRate = hours * RATES.base;
            if (hours < 2 && baseRate < RATES.minimum) {
                baseRate = RATES.minimum;
                minFeeApplied = true;
            }
        }
        
        equipmentFees = equipmentCount * RATES.equipment * hours;
        totalCost = baseRate + equipmentFees;
        
        // Animate and update values
        const baseRateEl = document.getElementById('baseRate');
        const equipmentFeesEl = document.getElementById('equipmentFees');
        const totalCostEl = document.getElementById('totalCost');
        
        if (baseRateEl) {
            baseRateEl.textContent = '₱' + baseRate.toFixed(2);
            animateCostValue(baseRateEl);
        }
        
        if (equipmentFeesEl) {
            equipmentFeesEl.textContent = '₱' + equipmentFees.toFixed(2);
            animateCostValue(equipmentFeesEl);
        }
        
        if (totalCostEl) {
            totalCostEl.textContent = '₱' + totalCost.toFixed(2);
            animateCostValue(totalCostEl);
        }
        
        const minFeeRow = document.getElementById('minFeeRow');
        if (minFeeRow) {
            if (minFeeApplied) {
                minFeeRow.style.display = 'flex';
                const minFeeEl = document.getElementById('minFee');
                if (minFeeEl) {
                    minFeeEl.textContent = '₱' + RATES.minimum.toFixed(2);
                }
            } else {
                minFeeRow.style.display = 'none';
            }
        }
    }
    
    // Form validation before submit
    if (form) {
        form.addEventListener('submit', function(e) {
            // Date validation
            const date = new Date(dateInput.value);
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            
            if (date < today) {
                e.preventDefault();
                alert('Reservation date cannot be in the past.');
                return false;
            }
            
            // Time validation
            const time = startTimeInput.value;
            if (!time) {
                e.preventDefault();
                alert('Please select a start time.');
                return false;
            }
            
            const hour = parseInt(time.split(':')[0]);
            
            // Operating hours: 13:00 (1 PM) to 01:00 (1 AM next day)
            // Allow times from 13:00 to 00:59
            if (hour < 13 && hour > 1) {
                e.preventDefault();
                alert('Start time must be between 1:00 PM and 1:00 AM.');
                return false;
            }
            
            // Hours validation
            const hours = parseInt(hoursInput.value);
            if (hours < 1) {
                e.preventDefault();
                alert('Number of hours must be at least 1.');
                return false;
            }
            
            // People validation
            const numPeople = parseInt(numPeopleInput.value);
            if (numPeople < 1 || numPeople > 20) {
                e.preventDefault();
                alert('Number of people must be between 1 and 20.');
                return false;
            }
            
            // Student ID validation for study bookings
            if (purposeInput.value === 'Study' && !studentIdInput.value.trim()) {
                e.preventDefault();
                alert('Student ID is required for study reservations.');
                return false;
            }
            
            // If all validations pass, show loading state
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i data-lucide="loader" class="btn-icon animate-spin"></i><span>Submitting...</span>';
                if (typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }
            }
        });
    }
    
    // Add CSS for spin animation
    const style = document.createElement('style');
    style.textContent = `
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        .animate-spin {
            animation: spin 1s linear infinite;
        }
    `;
    document.head.appendChild(style);
});



// Password toggle functionality
const passwordInput = document.getElementById('password');
const toggleButton = document.getElementById('togglePassword');
const eyeIcon = document.getElementById('eyeIcon');

toggleButton.addEventListener('click', function() {
    // Toggle password visibility
    const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
    passwordInput.setAttribute('type', type);
    
    // Change icon
    if (type === 'text') {
        eyeIcon.setAttribute('data-lucide', 'eye-off');
    } else {
        eyeIcon.setAttribute('data-lucide', 'eye');
    }
    
    // Re-initialize Lucide icons to update the icon
    lucide.createIcons();
});