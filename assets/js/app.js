// ============================================
// Cultural Preservation Platform
// Admin Dashboard - JavaScript Utilities
// ============================================

/**
 * Utility Functions
 */
const App = {
    baseUrl: '/lakbayy_siningg/admin/',

    /**
     * Format date to readable format
     */
    formatDate(date) {
        const options = { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' };
        return new Date(date).toLocaleDateString('en-US', options);
    },

    /**
     * Format currency
     */
    formatCurrency(amount) {
        return new Intl.NumberFormat('en-PH', {
            style: 'currency',
            currency: 'PHP'
        }).format(amount);
    },

    /**
     * Sanitize HTML
     */
    sanitizeHTML(text) {
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, m => map[m]);
    },

    /**
     * Show alert
     */
    showAlert(message, type = 'info') {
        const alert = document.createElement('div');
        alert.className = `alert alert-${type}`;
        alert.innerHTML = `
            <div class="alert-icon">📋</div>
            <div class="alert-content">
                <p>${this.sanitizeHTML(message)}</p>
            </div>
        `;

        const container = document.body;
        container.insertBefore(alert, container.firstChild);

        setTimeout(() => {
            alert.style.animation = 'fadeOut 0.3s ease';
            setTimeout(() => alert.remove(), 300);
        }, 4000);
    },

    /**
     * Show loading spinner
     */
    showLoading(element) {
        element.innerHTML = '<div class="spinner"></div>';
    },

    /**
     * Hide loading spinner
     */
    hideLoading(element) {
        element.innerHTML = '';
    },

    /**
     * Toggle sidebar on mobile
     */
    toggleSidebar() {
        const sidebar = document.querySelector('.sidebar');
        sidebar.classList.toggle('active');
    },

    /**
     * Close sidebar on mobile when clicking a link
     */
    closeSidebar() {
        const sidebar = document.querySelector('.sidebar');
        if (window.innerWidth <= 768) {
            sidebar.classList.remove('active');
        }
    },

    /**
     * Confirm delete action
     */
    confirmDelete(itemName = 'this item') {
        return confirm(`Are you sure you want to delete ${itemName}?`);
    },

    /**
     * Highlight active navigation link
     */
    highlightActiveNav() {
        const currentPage = window.location.pathname.split('/').pop() || 'dashboard.php';
        const navLinks = document.querySelectorAll('.nav-link');

        navLinks.forEach(link => {
            const href = link.getAttribute('href');
            if (href === currentPage) {
                link.classList.add('active');
            } else {
                link.classList.remove('active');
            }
        });
    },

    /**
     * Format table for responsive display
     */
    makeTableResponsive() {
        const tables = document.querySelectorAll('table');
        tables.forEach(table => {
            const thead = table.querySelector('thead');
            const rows = table.querySelectorAll('tbody tr');

            rows.forEach(row => {
                const cells = row.querySelectorAll('td');
                cells.forEach((cell, index) => {
                    const header = thead.querySelectorAll('th')[index];
                    const headerText = header ? header.textContent : '';
                    cell.setAttribute('data-label', headerText);
                });
            });
        });
    },

    /**
     * Initialize tooltips
     */
    initTooltips() {
        const tooltips = document.querySelectorAll('[data-tooltip]');
        tooltips.forEach(element => {
            element.addEventListener('mouseenter', function() {
                const tooltip = document.createElement('div');
                tooltip.className = 'tooltip';
                tooltip.textContent = this.getAttribute('data-tooltip');
                document.body.appendChild(tooltip);

                const rect = this.getBoundingClientRect();
                tooltip.style.top = (rect.top - tooltip.offsetHeight - 10) + 'px';
                tooltip.style.left = (rect.left + rect.width / 2 - tooltip.offsetWidth / 2) + 'px';
            });

            element.addEventListener('mouseleave', function() {
                const tooltip = document.querySelector('.tooltip');
                if (tooltip) tooltip.remove();
            });
        });
    },

    /**
     * Validate email
     */
    validateEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    },

    /**
     * Validate password strength
     */
    validatePassword(password) {
        return {
            length: password.length >= 8,
            hasUppercase: /[A-Z]/.test(password),
            hasLowercase: /[a-z]/.test(password),
            hasNumbers: /\d/.test(password),
            hasSpecial: /[!@#$%^&*]/.test(password)
        };
    },

    /**
     * Get password strength indicator
     */
    getPasswordStrength(password) {
        const validation = this.validatePassword(password);
        const points = Object.values(validation).filter(v => v === true).length;

        if (points <= 2) return 'Weak';
        if (points <= 3) return 'Fair';
        if (points <= 4) return 'Good';
        return 'Strong';
    },

    /**
     * Make AJAX request
     */
    async ajax(url, options = {}) {
        const defaultOptions = {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json'
            },
            ...options
        };

        try {
            const response = await fetch(url, defaultOptions);
            const data = await response.json();
            return data;
        } catch (error) {
            console.error('AJAX Error:', error);
            this.showAlert('An error occurred. Please try again.', 'danger');
            return null;
        }
    },

    /**
     * Export table to CSV
     */
    exportTableToCSV(filename = 'export.csv') {
        const table = document.querySelector('table');
        if (!table) {
            this.showAlert('No table found', 'warning');
            return;
        }

        let csv = [];
        const rows = table.querySelectorAll('tr');

        rows.forEach(row => {
            const cells = row.querySelectorAll('td, th');
            const rowData = [];
            cells.forEach(cell => {
                rowData.push('"' + cell.textContent.replace(/"/g, '""') + '"');
            });
            csv.push(rowData.join(','));
        });

        const csvContent = 'data:text/csv;charset=utf-8,' + csv.join('\n');
        const link = document.createElement('a');
        link.setAttribute('href', encodeURI(csvContent));
        link.setAttribute('download', filename);
        link.click();
    },

    /**
     * Print page
     */
    printPage(printAreaId = null) {
        const printArea = printAreaId ? document.getElementById(printAreaId) : document.body;
        const printWindow = window.open('', '', 'height=500,width=900');
        printWindow.document.write(printArea.innerHTML);
        printWindow.document.close();
        printWindow.print();
    },

    /**
     * Debounce function for search
     */
    debounce(func, delay = 300) {
        let timeoutId;
        return function(...args) {
            clearTimeout(timeoutId);
            timeoutId = setTimeout(() => func.apply(this, args), delay);
        };
    },

    /**
     * Format file size
     */
    formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
    },

    /**
     * Count words in text
     */
    countWords(text) {
        return text.trim().split(/\s+/).length;
    },

    /**
     * Generate random ID
     */
    generateId() {
        return '_' + Math.random().toString(36).substr(2, 9);
    },

    /**
     * Clone object
     */
    clone(obj) {
        return JSON.parse(JSON.stringify(obj));
    },

    /**
     * Capitalize string
     */
    capitalize(string) {
        return string.charAt(0).toUpperCase() + string.slice(1);
    },

    /**
     * Get URL parameter
     */
    getUrlParam(param) {
        const urlParams = new URLSearchParams(window.location.search);
        return urlParams.get(param);
    },

    /**
     * Set URL parameter
     */
    setUrlParam(param, value) {
        const url = new URL(window.location);
        url.searchParams.set(param, value);
        window.history.pushState({}, '', url);
    },

    /**
     * Initialize
     */
    init() {
        this.highlightActiveNav();
        this.makeTableResponsive();
        this.initTooltips();

        // Sidebar toggle on mobile
        const menuToggle = document.querySelector('.menu-toggle');
        if (menuToggle) {
            menuToggle.addEventListener('click', () => this.toggleSidebar());
        }

        // Close sidebar when clicking nav links
        const navLinks = document.querySelectorAll('.nav-link');
        navLinks.forEach(link => {
            link.addEventListener('click', () => this.closeSidebar());
        });
    }
};

// Initialize on page load
document.addEventListener('DOMContentLoaded', () => {
    App.init();
});

// ============================================
// Modal Management
// ============================================
class Modal {
    constructor(elementId) {
        this.modal = document.getElementById(elementId);
    }

    open() {
        if (this.modal) {
            this.modal.classList.add('active');
        }
    }

    close() {
        if (this.modal) {
            this.modal.classList.remove('active');
        }
    }

    toggle() {
        if (this.modal) {
            this.modal.classList.toggle('active');
        }
    }
}

// ============================================
// Form Validation
// ============================================
class FormValidator {
    constructor(formId) {
        this.form = document.getElementById(formId);
        this.errors = {};
    }

    validate() {
        this.errors = {};
        const inputs = this.form.querySelectorAll('[required]');

        inputs.forEach(input => {
            if (!input.value.trim()) {
                this.addError(input.name, `${this.getLabel(input.name)} is required`);
            }

            if (input.type === 'email' && !App.validateEmail(input.value)) {
                this.addError(input.name, 'Invalid email format');
            }

            if (input.name === 'password' && input.value.length < 8) {
                this.addError(input.name, 'Password must be at least 8 characters');
            }
        });

        return Object.keys(this.errors).length === 0;
    }

    addError(fieldName, message) {
        this.errors[fieldName] = message;
    }

    getLabel(fieldName) {
        const label = this.form.querySelector(`label[for="${fieldName}"]`);
        return label ? label.textContent : this.capitalize(fieldName);
    }

    capitalize(string) {
        return string.charAt(0).toUpperCase() + string.slice(1);
    }

    displayErrors() {
        Object.keys(this.errors).forEach(fieldName => {
            const field = this.form.querySelector(`[name="${fieldName}"]`);
            if (field) {
                field.classList.add('error');
                const errorDiv = document.createElement('div');
                errorDiv.className = 'error-message';
                errorDiv.textContent = this.errors[fieldName];
                field.parentNode.appendChild(errorDiv);
            }
        });
    }

    clearErrors() {
        const fields = this.form.querySelectorAll('.error');
        fields.forEach(field => {
            field.classList.remove('error');
            const errorMessage = field.parentNode.querySelector('.error-message');
            if (errorMessage) {
                errorMessage.remove();
            }
        });
    }
}

// ============================================
// Data Table
// ============================================
class DataTable {
    constructor(tableId, options = {}) {
        this.table = document.getElementById(tableId);
        this.options = {
            perPage: 10,
            searchable: true,
            sortable: true,
            ...options
        };
        this.currentPage = 1;
        this.init();
    }

    init() {
        if (this.options.searchable) {
            this.addSearch();
        }
        if (this.options.sortable) {
            this.makeSortable();
        }
        this.addPagination();
    }

    addSearch() {
        const searchInput = document.createElement('input');
        searchInput.type = 'text';
        searchInput.placeholder = 'Search...';
        searchInput.className = 'form-control mb-2';
        searchInput.addEventListener('input', (e) => this.search(e.target.value));

        this.table.parentNode.insertBefore(searchInput, this.table);
    }

    search(query) {
        const rows = this.table.querySelectorAll('tbody tr');
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(query.toLowerCase()) ? '' : 'none';
        });
    }

    makeSortable() {
        const headers = this.table.querySelectorAll('thead th');
        headers.forEach((header, index) => {
            header.style.cursor = 'pointer';
            header.addEventListener('click', () => this.sort(index));
        });
    }

    sort(columnIndex) {
        const tbody = this.table.querySelector('tbody');
        const rows = Array.from(tbody.querySelectorAll('tr'));

        rows.sort((a, b) => {
            const aValue = a.cells[columnIndex].textContent;
            const bValue = b.cells[columnIndex].textContent;

            if (!isNaN(aValue) && !isNaN(bValue)) {
                return parseFloat(aValue) - parseFloat(bValue);
            }

            return aValue.localeCompare(bValue);
        });

        tbody.innerHTML = '';
        rows.forEach(row => tbody.appendChild(row));
    }

    addPagination() {
        const rows = this.table.querySelectorAll('tbody tr');
        const pageCount = Math.ceil(rows.length / this.options.perPage);

        const paginationDiv = document.createElement('div');
        paginationDiv.className = 'pagination mt-3';

        for (let i = 1; i <= pageCount; i++) {
            const button = document.createElement('button');
            button.textContent = i;
            button.className = 'btn btn-sm ' + (i === 1 ? 'btn-primary' : 'btn-secondary');
            button.addEventListener('click', () => this.goToPage(i, pageCount));
            paginationDiv.appendChild(button);
        }

        this.table.parentNode.appendChild(paginationDiv);
        this.goToPage(1, pageCount);
    }

    goToPage(page, pageCount) {
        const rows = this.table.querySelectorAll('tbody tr');
        const start = (page - 1) * this.options.perPage;
        const end = start + this.options.perPage;

        rows.forEach((row, index) => {
            row.style.display = index >= start && index < end ? '' : 'none';
        });

        this.currentPage = page;
    }
}
