/**
 * SiAspirasi - Interactive Components Library
 * Modern JavaScript utilities for enhanced UX
 */

// === TOAST NOTIFICATIONS === 
const Toast = {
    show(message, type = 'info', duration = 3000) {
        const container = this.getContainer();
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        
        const icon = {
            success: '✅',
            error: '❌',
            info: 'ℹ️',
            warning: '⚠️'
        }[type] || 'ℹ️';
        
        toast.innerHTML = `
            <span style="font-size: 1.2rem;">${icon}</span>
            <span>${message}</span>
        `;
        
        container.appendChild(toast);
        
        setTimeout(() => {
            toast.style.animation = 'slideOut 0.3s ease';
            setTimeout(() => toast.remove(), 300);
        }, duration);
    },
    
    getContainer() {
        let container = document.querySelector('.toast-container');
        if (!container) {
            container = document.createElement('div');
            container.className = 'toast-container';
            document.body.appendChild(container);
        }
        return container;
    }
};

// === MODAL UTILITIES ===
const Modal = {
    open(content, title = '') {
        const overlay = document.createElement('div');
        overlay.className = 'modal-overlay';
        overlay.innerHTML = `
            <div class="modal">
                <div class="modal-header">
                    <h3 class="modal-title">${title}</h3>
                    <button class="modal-close" onclick="Modal.close()">&times;</button>
                </div>
                <div class="modal-body">
                    ${content}
                </div>
            </div>
        `;
        
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) this.close();
        });
        
        document.body.appendChild(overlay);
        document.body.style.overflow = 'hidden';
    },
    
    close() {
        const overlay = document.querySelector('.modal-overlay');
        if (overlay) {
            overlay.remove();
            document.body.style.overflow = '';
        }
    }
};

// === FORM VALIDATION ===
const Validator = {
    validate(formId) {
        const form = document.getElementById(formId);
        if (!form) return false;
        
        let isValid = true;
        const inputs = form.querySelectorAll('input[required], textarea[required], select[required]');
        
        inputs.forEach(input => {
            if (!input.value.trim()) {
                this.showError(input, 'Field ini wajib diisi');
                isValid = false;
            } else {
                this.clearError(input);
            }
        });
        
        return isValid;
    },
    
    showError(input, message) {
        input.classList.add('error');
        input.style.borderColor = '#ef4444';
        
        let errorEl = input.nextElementSibling;
        if (!errorEl || !errorEl.classList.contains('form-error')) {
            errorEl = document.createElement('div');
            errorEl.className = 'form-error';
            input.parentNode.appendChild(errorEl);
        }
        errorEl.textContent = message;
    },
    
    clearError(input) {
        input.classList.remove('error');
        input.style.borderColor = '';
        
        const errorEl = input.nextElementSibling;
        if (errorEl && errorEl.classList.contains('form-error')) {
            errorEl.remove();
        }
    }
};

// === TABLE SEARCH/FILTER ===
const TableFilter = {
    search(tableId, searchInputId) {
        const table = document.getElementById(tableId);
        const input = document.getElementById(searchInputId);
        
        if (!table || !input) return;
        
        input.addEventListener('keyup', function() {
            const filter = this.value.toLowerCase();
            const rows = table.querySelectorAll('tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(filter) ? '' : 'none';
            });
        });
    },
    
    filterByStatus(tableId, selectId) {
        const table = document.getElementById(tableId);
        const select = document.getElementById(selectId);
        
        if (!table || !select) return;
        
        select.addEventListener('change', function() {
            const filter = this.value.toLowerCase();
            const rows = table.querySelectorAll('tbody tr');
            
            rows.forEach(row => {
                if (filter === '') {
                    row.style.display = '';
                } else {
                    const statusCell = row.querySelector('.badge');
                    if (statusCell) {
                        const status = statusCell.textContent.toLowerCase();
                        row.style.display = status.includes(filter) ? '' : 'none';
                    }
                }
            });
        });
    }
};

// === CONFIRMATION DIALOGS ===
function confirmAction(message, callback) {
    if (confirm(message)) {
        callback();
    }
}

// === LOCAL STORAGE UTILITIES ===
const Storage = {
    set(key, value) {
        localStorage.setItem(key, JSON.stringify(value));
    },
    
    get(key) {
        const item = localStorage.getItem(key);
        return item ? JSON.parse(item) : null;
    },
    
    remove(key) {
        localStorage.removeItem(key);
    }
};

// === ANIMATION ON SCROLL ===
function animateOnScroll() {
    const elements = document.querySelectorAll('.fade-in, .slide-up');
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, { threshold: 0.1 });
    
    elements.forEach(el => observer.observe(el));
}

// === CHARACTER COUNTER ===
function addCharCounter(textareaId, maxLength) {
    const textarea = document.getElementById(textareaId);
    if (!textarea) return;
    
    const counter = document.createElement('div');
    counter.className = 'form-helper text-right';
    counter.style.textAlign = 'right';
    textarea.parentNode.appendChild(counter);
    
    function updateCounter() {
        const current = textarea.value.length;
        counter.textContent = `${current}/${maxLength} karakter`;
        
        if (current > maxLength) {
            counter.style.color = '#ef4444';
        } else {
            counter.style.color = '#64748b';
        }
    }
    
    textarea.addEventListener('input', updateCounter);
    updateCounter();
}

// === SMOOTH SCROLL ===
function smoothScroll() {
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
}

// === INITIALIZE ON PAGE LOAD ===
document.addEventListener('DOMContentLoaded', function() {
    // Add fade-in animation to elements
    animateOnScroll();
    
    // Enable smooth scrolling
    smoothScroll();
    
    // Add loading class to buttons on submit
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function(e) {
            const submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn && !submitBtn.disabled) {
                submitBtn.innerHTML = '<span class="loading"></span> Memproses...';
                submitBtn.disabled = true;
            }
        });
    });
});

// === EXPORT TO WINDOW ===
window.Toast = Toast;
window.Modal = Modal;
window.Validator = Validator;
window.TableFilter = TableFilter;
window.confirmAction = confirmAction;
window.Storage = Storage;
window.addCharCounter = addCharCounter;
