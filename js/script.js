// Internet Cafe System JavaScript

// Timer functionality for active sessions
let timerInterval;
let startTime;

/**
 * Start the session timer
 */
function startTimer(startDateTime) {
    startTime = new Date(startDateTime).getTime();
    
    timerInterval = setInterval(updateTimer, 1000);
    updateTimer(); // Initial call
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
 * Theme Toggle Functionality
 */
function toggleTheme() {
    const currentTheme = localStorage.getItem('theme') || 'cyberpunk';
    const newTheme = currentTheme === 'cyberpunk' ? 'dark' : 'cyberpunk';
    
    // Update stylesheet
    const stylesheet = document.getElementById('theme-stylesheet');
    if (stylesheet) {
        if (newTheme === 'dark') {
            stylesheet.href = stylesheet.href.replace('cyberpunk-theme.css', 'dark-theme.css');
        } else {
            stylesheet.href = stylesheet.href.replace('dark-theme.css', 'cyberpunk-theme.css');
        }
    }
    
    // Update icon
    const themeIcon = document.getElementById('theme-icon');
    if (themeIcon) {
        themeIcon.textContent = newTheme === 'cyberpunk' ? '🌙' : '⚡';
    }
    
    // Save preference
    localStorage.setItem('theme', newTheme);
    
    // Show notification
    showThemeNotification(newTheme);
}

function showThemeNotification(theme) {
    const themeName = theme === 'cyberpunk' ? 'Cyberpunk Neon' : 'Dark Matte';
    const notification = document.createElement('div');
    notification.textContent = `🎨 Theme changed to ${themeName}`;
    notification.style.cssText = `
        position: fixed;
        top: 80px;
        right: 20px;
        background: rgba(0, 255, 255, 0.9);
        color: #000;
        padding: 15px 25px;
        border-radius: 10px;
        font-weight: bold;
        z-index: 10000;
        animation: slideIn 0.3s ease;
    `;
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => notification.remove(), 300);
    }, 2000);
}

/**
 * Load saved theme on page load
 */
function loadSavedTheme() {
    const savedTheme = localStorage.getItem('theme') || 'cyberpunk';
    const stylesheet = document.getElementById('theme-stylesheet');
    
    if (stylesheet && savedTheme === 'dark') {
        stylesheet.href = stylesheet.href.replace('cyberpunk-theme.css', 'dark-theme.css');
    }
    
    // Set correct icon on load
    const themeIcon = document.getElementById('theme-icon');
    if (themeIcon) {
        themeIcon.textContent = savedTheme === 'cyberpunk' ? '🌙' : '⚡';
    }
}

/**
 * Initialize tooltips and interactive elements
 */
document.addEventListener('DOMContentLoaded', function() {
    // Load saved theme
    loadSavedTheme();
    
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