// File: js/script.js

class ParkingApp {
    constructor() {
        this.init();
    }
    
    init() {
        this.initializeModals();
        this.initializeForms();
        this.initializeTables();
        this.initializeSearch();
        this.initializeCharts();
    }
    
    // Initialize modals
    initializeModals() {
        // Open modal
        document.querySelectorAll('[data-modal-target]').forEach(trigger => {
            trigger.addEventListener('click', () => {
                const modalId = trigger.getAttribute('data-modal-target');
                const modal = document.getElementById(modalId);
                if (modal) {
                    modal.classList.add('active');
                    document.body.style.overflow = 'hidden';
                }
            });
        });
        
        // Close modal
        document.querySelectorAll('.modal-close, .modal').forEach(element => {
            element.addEventListener('click', (e) => {
                if (e.target.classList.contains('modal') || 
                    e.target.classList.contains('modal-close') ||
                    e.target.classList.contains('btn-cancel')) {
                    const modal = e.target.closest('.modal');
                    if (modal) {
                        modal.classList.remove('active');
                        document.body.style.overflow = 'auto';
                    }
                }
            });
        });
        
        // Prevent modal content click from closing modal
        document.querySelectorAll('.modal-content').forEach(content => {
            content.addEventListener('click', (e) => {
                e.stopPropagation();
            });
        });
    }
    
    // Initialize forms
    initializeForms() {
        // Form validation
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', (e) => {
                let isValid = true;
                
                // Validate required fields
                form.querySelectorAll('[required]').forEach(input => {
                    if (!input.value.trim()) {
                        isValid = false;
                        this.showInputError(input, 'Field ini wajib diisi');
                    } else {
                        this.removeInputError(input);
                    }
                });
                
                // Validate email
                form.querySelectorAll('input[type="email"]').forEach(input => {
                    if (input.value && !this.isValidEmail(input.value)) {
                        isValid = false;
                        this.showInputError(input, 'Format email tidak valid');
                    }
                });
                
                // Validate number
                form.querySelectorAll('input[type="number"]').forEach(input => {
                    if (input.value && input.min && parseInt(input.value) < parseInt(input.min)) {
                        isValid = false;
                        this.showInputError(input, `Nilai minimal adalah ${input.min}`);
                    }
                    
                    if (input.value && input.max && parseInt(input.value) > parseInt(input.max)) {
                        isValid = false;
                        this.showInputError(input, `Nilai maksimal adalah ${input.max}`);
                    }
                });
                
                if (!isValid) {
                    e.preventDefault();
                    e.stopPropagation();
                }
            });
        });
        
        // Real-time validation
        document.querySelectorAll('input, select, textarea').forEach(input => {
            input.addEventListener('blur', () => {
                this.validateInput(input);
            });
            
            input.addEventListener('input', () => {
                this.removeInputError(input);
            });
        });
    }
    
    // Validate individual input
    validateInput(input) {
        if (input.hasAttribute('required') && !input.value.trim()) {
            this.showInputError(input, 'Field ini wajib diisi');
            return false;
        }
        
        if (input.type === 'email' && input.value && !this.isValidEmail(input.value)) {
            this.showInputError(input, 'Format email tidak valid');
            return false;
        }
        
        this.removeInputError(input);
        return true;
    }
    
    // Show input error
    showInputError(input, message) {
        input.classList.add('error');
        
        let errorElement = input.parentElement.querySelector('.error-message');
        if (!errorElement) {
            errorElement = document.createElement('div');
            errorElement.className = 'error-message';
            input.parentElement.appendChild(errorElement);
        }
        
        errorElement.textContent = message;
        errorElement.style.color = 'var(--danger-color)';
        errorElement.style.fontSize = 'var(--font-size-sm)';
        errorElement.style.marginTop = '4px';
    }
    
    // Remove input error
    removeInputError(input) {
        input.classList.remove('error');
        
        const errorElement = input.parentElement.querySelector('.error-message');
        if (errorElement) {
            errorElement.remove();
        }
    }
    
    // Validate email
    isValidEmail(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    }
    
    // Initialize tables
    initializeTables() {
        // Add zebra striping
        document.querySelectorAll('.table tbody tr:nth-child(even)').forEach(row => {
            row.style.backgroundColor = 'var(--gray-1)';
        });
        
        // Make rows clickable
        document.querySelectorAll('.table tbody tr[data-href]').forEach(row => {
            row.style.cursor = 'pointer';
            row.addEventListener('click', () => {
                window.location.href = row.getAttribute('data-href');
            });
        });
    }
    
    // Initialize search
    initializeSearch() {
        document.querySelectorAll('.search-input').forEach(input => {
            input.addEventListener('input', (e) => {
                const searchTerm = e.target.value.toLowerCase();
                const table = document.querySelector('.table');
                
                if (table) {
                    const rows = table.querySelectorAll('tbody tr');
                    
                    rows.forEach(row => {
                        const text = row.textContent.toLowerCase();
                        row.style.display = text.includes(searchTerm) ? '' : 'none';
                    });
                }
            });
        });
    }
    
    // Initialize charts (placeholder for chart integration)
    initializeCharts() {
        // This would integrate with a charting library like Chart.js
        // For now, it's a placeholder
    }
    
    // Show notification
    showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = `alert alert-${type}`;
        notification.innerHTML = `
            <svg width="20" height="20" viewBox="0 0 20 20" fill="currentColor">
                ${type === 'success' ? 
                    '<path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>' :
                    '<path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>'
                }
            </svg>
            <span>${message}</span>
        `;
        
        notification.style.position = 'fixed';
        notification.style.top = '20px';
        notification.style.right = '20px';
        notification.style.zIndex = '9999';
        notification.style.maxWidth = '400px';
        notification.style.boxShadow = 'var(--shadow-lg)';
        
        document.body.appendChild(notification);
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            notification.remove();
        }, 5000);
    }
    
    // Confirm dialog
    confirmDialog(message, callback) {
        const modal = document.createElement('div');
        modal.className = 'modal active';
        modal.innerHTML = `
            <div class="modal-content" style="max-width: 400px;">
                <div class="modal-header">
                    <h3>Konfirmasi</h3>
                    <button class="modal-close" style="background: none; border: none; font-size: 24px; cursor: pointer;">&times;</button>
                </div>
                <div class="modal-body">
                    <p>${message}</p>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-outline btn-cancel">Batal</button>
                    <button class="btn btn-danger btn-confirm">Ya, Lanjutkan</button>
                </div>
            </div>
        `;
        
        document.body.appendChild(modal);
        document.body.style.overflow = 'hidden';
        
        modal.querySelector('.btn-confirm').addEventListener('click', () => {
            modal.remove();
            document.body.style.overflow = 'auto';
            if (callback) callback(true);
        });
        
        modal.querySelector('.btn-cancel').addEventListener('click', () => {
            modal.remove();
            document.body.style.overflow = 'auto';
            if (callback) callback(false);
        });
        
        modal.querySelector('.modal-close').addEventListener('click', () => {
            modal.remove();
            document.body.style.overflow = 'auto';
        });
        
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.remove();
                document.body.style.overflow = 'auto';
            }
        });
    }
}

// Initialize app when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.parkingApp = new ParkingApp();
    
    // Auto-hide alerts after 5 seconds
    setTimeout(() => {
        document.querySelectorAll('.alert').forEach(alert => {
            alert.style.opacity = '0';
            alert.style.transition = 'opacity 0.5s ease';
            setTimeout(() => alert.remove(), 500);
        });
    }, 5000);
});

// Utility function for API calls
class ApiService {
    static async post(url, data) {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(data)
        });
        return response.json();
    }
    
    static async get(url) {
        const response = await fetch(url);
        return response.json();
    }
    
    static async delete(url) {
        const response = await fetch(url, {
            method: 'DELETE'
        });
        return response.json();
    }
}