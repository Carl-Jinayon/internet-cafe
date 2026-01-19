// Internet Cafe System JavaScript

// Timer functionality for active sessions
let timerInterval;
let startTime;

/**
 * Start the session timer
 */
function startTimer(startTimestamp) {
    startTime = startTimestamp;
    timerInterval = setInterval(updateTimer, 1000);
    updateTimer();
}

/**
 * Update timer display
 */
function updateTimer() {
    const now = new Date().getTime();
    const elapsed = now - startTime;
    
    const hours = Math.floor(elapsed / (1000 * 60 * 60));
    const minutes = Math.floor((elapsed % (1000 * 60 * 60)) / (1000 * 60));
    const seconds = Math.floor((elapsed % (1000 * 60)) / 1000);
    
    const display = 
        String(hours).padStart(2, '0') + ':' +
        String(minutes).padStart(2, '0') + ':' +
        String(seconds).padStart(2, '0');
    
    const timerElement = document.getElementById('timer-value');
    if (timerElement) {
        timerElement.textContent = display;
    }
    
    // Update duration in minutes
    const durationElement = document.getElementById('duration-minutes');
    if (durationElement) {
        const totalMinutes = Math.floor(elapsed / (1000 * 60));
        durationElement.textContent = totalMinutes;
    }
}

/**
 * Stop the timer
 */
function stopTimer() {
    if (timerInterval) {
        clearInterval(timerInterval);
    }
}

/**
 * Confirm action with user
 */
function confirmAction(message) {
    return confirm(message);
}

/**
 * Show modal
 */
function showModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('show');
    }
}

/**
 * Hide modal
 */
function hideModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('show');
    }
}

/**
 * Format currency
 */
function formatCurrency(amount) {
    return '₱' + parseFloat(amount).toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,');
}

/**
 * Calculate session cost
 */
function calculateCost(minutes, hourlyRate) {
    return (minutes / 60) * hourlyRate;
}

/**
 * Auto-refresh page every 30 seconds (for dashboard updates)
 */
function enableAutoRefresh(seconds = 30) {
    setInterval(function() {
        location.reload();
    }, seconds * 1000);
}

/**
 * Form validation
 */
function validateForm(formId) {
    const form = document.getElementById(formId);
    if (!form) return false;
    
    const inputs = form.querySelectorAll('input[required]');
    let isValid = true;
    
    inputs.forEach(input => {
        if (!input.value.trim()) {
            input.style.borderColor = 'red';
            isValid = false;
        } else {
            input.style.borderColor = '';
        }
    });
    
    return isValid;
}

/**
 * Show loading spinner
 */
function showLoading() {
    const spinner = document.createElement('div');
    spinner.className = 'spinner';
    spinner.id = 'loading-spinner';
    document.body.appendChild(spinner);
}

/**
 * Hide loading spinner
 */
function hideLoading() {
    const spinner = document.getElementById('loading-spinner');
    if (spinner) {
        spinner.remove();
    }
}

/**
 * Initialize tooltips and interactive elements
 */
document.addEventListener('DOMContentLoaded', function() {
    // Close modals when clicking outside
    window.onclick = function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.classList.remove('show');
        }
    }
    
    // Add confirmation to delete buttons
    const deleteButtons = document.querySelectorAll('.btn-danger');
    deleteButtons.forEach(button => {
        if (button.textContent.includes('Delete') || button.textContent.includes('End')) {
            button.addEventListener('click', function(e) {
                if (!confirmAction('Are you sure you want to proceed?')) {
                    e.preventDefault();
                }
            });
        }
    });
    
    // Auto-hide success/error messages after 5 seconds
    const messages = document.querySelectorAll('.success-message, .error-message');
    messages.forEach(message => {
        setTimeout(() => {
            message.style.opacity = '0';
            setTimeout(() => message.remove(), 500);
        }, 5000);
    });
});