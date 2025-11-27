/**
 * ================================================================
 * STOKPRO - Ana JavaScript Dosyası
 * Modern SaaS Dashboard İşlevselliği
 * ================================================================
 */

'use strict';

// ================================================================
// GLOBAL NAMESPACE
// ================================================================
const StokPro = {
    // Uygulama durumu
    state: {
        sidebarOpen: window.innerWidth > 1024,
        currentModal: null,
        toasts: []
    },

    // Yapılandırma
    config: {
        toastDuration: 4000,
        debounceDelay: 300
    }
};

// ================================================================
// UTILITY FONKSİYONLARI
// ================================================================

/**
 * DOM element seçici
 */
const $ = (selector, context = document) => context.querySelector(selector);
const $$ = (selector, context = document) => [...context.querySelectorAll(selector)];

/**
 * Event listener ekleme helper
 */
const on = (element, event, handler, options = {}) => {
    if (typeof element === 'string') {
        element = $(element);
    }
    if (element) {
        element.addEventListener(event, handler, options);
    }
};

/**
 * Delegated event listener
 */
const delegate = (parent, selector, event, handler) => {
    on(parent, event, (e) => {
        const target = e.target.closest(selector);
        if (target) {
            handler.call(target, e);
        }
    });
};

/**
 * Debounce fonksiyonu
 */
const debounce = (func, wait = StokPro.config.debounceDelay) => {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
};

/**
 * Para formatla
 */
const formatMoney = (amount, currency = '₺') => {
    return currency + new Intl.NumberFormat('tr-TR', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    }).format(amount);
};

/**
 * Tarih formatla
 */
const formatDate = (date, format = 'short') => {
    const d = new Date(date);
    if (format === 'short') {
        return d.toLocaleDateString('tr-TR');
    }
    return d.toLocaleString('tr-TR');
};

// ================================================================
// SIDEBAR YÖNETİMİ
// ================================================================

const Sidebar = {
    element: null,
    overlay: null,
    toggleBtn: null,

    init() {
        this.element = $('.sidebar');
        this.overlay = $('.mobile-overlay');
        this.toggleBtn = $('.topbar-toggle');

        if (!this.element) return;

        // Toggle butonu
        on(this.toggleBtn, 'click', () => this.toggle());

        // Overlay tıklama
        if (this.overlay) {
            on(this.overlay, 'click', () => this.close());
        }

        // ESC tuşu ile kapat
        on(document, 'keydown', (e) => {
            if (e.key === 'Escape' && this.element.classList.contains('open')) {
                this.close();
            }
        });

        // Responsive kontrol
        this.handleResize();
        window.addEventListener('resize', debounce(() => this.handleResize(), 200));
    },

    toggle() {
        if (window.innerWidth <= 1024) {
            this.element.classList.toggle('open');
        } else {
            document.body.classList.toggle('sidebar-collapsed');
            localStorage.setItem('sidebarCollapsed', document.body.classList.contains('sidebar-collapsed'));
        }
    },

    open() {
        this.element.classList.add('open');
    },

    close() {
        this.element.classList.remove('open');
    },

    handleResize() {
        if (window.innerWidth > 1024) {
            this.element.classList.remove('open');
            // Kaydedilmiş durumu kontrol et
            if (localStorage.getItem('sidebarCollapsed') === 'true') {
                document.body.classList.add('sidebar-collapsed');
            }
        }
    }
};

// ================================================================
// DROPDOWN YÖNETİMİ
// ================================================================

const Dropdown = {
    activeDropdown: null,

    init() {
        // Dropdown toggle
        delegate(document, '[data-dropdown-toggle]', 'click', function(e) {
            e.stopPropagation();
            const dropdown = this.closest('.dropdown');
            Dropdown.toggle(dropdown);
        });

        // Dışarı tıklama ile kapat
        on(document, 'click', () => this.closeAll());

        // ESC tuşu
        on(document, 'keydown', (e) => {
            if (e.key === 'Escape') this.closeAll();
        });
    },

    toggle(dropdown) {
        const isOpen = dropdown.classList.contains('open');
        this.closeAll();
        if (!isOpen) {
            dropdown.classList.add('open');
            this.activeDropdown = dropdown;
        }
    },

    closeAll() {
        $$('.dropdown.open').forEach(d => d.classList.remove('open'));
        this.activeDropdown = null;
    }
};

// ================================================================
// MODAL YÖNETİMİ
// ================================================================

const Modal = {
    init() {
        // Modal aç
        delegate(document, '[data-modal-open]', 'click', function(e) {
            e.preventDefault();
            const modalId = this.dataset.modalOpen;
            Modal.open(modalId);
        });

        // Modal kapat
        delegate(document, '[data-modal-close]', 'click', function() {
            Modal.close();
        });

        // Overlay tıklama ile kapat
        delegate(document, '.modal-overlay', 'click', function(e) {
            if (e.target === this) {
                Modal.close();
            }
        });

        // ESC tuşu
        on(document, 'keydown', (e) => {
            if (e.key === 'Escape' && StokPro.state.currentModal) {
                Modal.close();
            }
        });
    },

    open(modalId) {
        const modal = $(`#${modalId}`);
        if (!modal) return;

        modal.classList.add('open');
        document.body.style.overflow = 'hidden';
        StokPro.state.currentModal = modal;

        // Autofocus
        const focusable = modal.querySelector('input:not([type="hidden"]), select, textarea');
        if (focusable) {
            setTimeout(() => focusable.focus(), 100);
        }
    },

    close() {
        if (StokPro.state.currentModal) {
            StokPro.state.currentModal.classList.remove('open');
            document.body.style.overflow = '';
            StokPro.state.currentModal = null;
        }
    },

    // Programatik modal oluşturma
    confirm(options = {}) {
        const {
            title = 'Onay',
            message = 'Bu işlemi gerçekleştirmek istediğinize emin misiniz?',
            confirmText = 'Onayla',
            cancelText = 'İptal',
            type = 'danger',
            onConfirm = () => {},
            onCancel = () => {}
        } = options;

        // Mevcut confirm modal'ı kaldır
        const existing = $('#confirm-modal');
        if (existing) existing.remove();

        const modal = document.createElement('div');
        modal.id = 'confirm-modal';
        modal.className = 'modal-overlay';
        modal.innerHTML = `
            <div class="modal" style="max-width: 400px;">
                <div class="modal-header">
                    <h3 class="modal-title">${title}</h3>
                    <button class="modal-close" data-modal-close>
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                    </button>
                </div>
                <div class="modal-body">
                    <p>${message}</p>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" data-modal-close>${cancelText}</button>
                    <button class="btn btn-${type}" id="confirm-btn">${confirmText}</button>
                </div>
            </div>
        `;

        document.body.appendChild(modal);

        // Animasyon için gecikme
        requestAnimationFrame(() => {
            modal.classList.add('open');
            StokPro.state.currentModal = modal;
            document.body.style.overflow = 'hidden';
        });

        // Event listeners
        const confirmBtn = modal.querySelector('#confirm-btn');
        confirmBtn.addEventListener('click', () => {
            onConfirm();
            this.close();
            modal.remove();
        });

        modal.querySelectorAll('[data-modal-close]').forEach(btn => {
            btn.addEventListener('click', () => {
                onCancel();
                this.close();
                modal.remove();
            });
        });
    }
};

// ================================================================
// TOAST BİLDİRİMLERİ
// ================================================================

const Toast = {
    container: null,

    init() {
        // Container oluştur
        this.container = document.createElement('div');
        this.container.className = 'toast-container';
        document.body.appendChild(this.container);
    },

    show(options = {}) {
        const {
            title = '',
            message = '',
            type = 'info',
            duration = StokPro.config.toastDuration
        } = options;

        const icons = {
            success: '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>',
            error: '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>',
            warning: '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>',
            info: '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>'
        };

        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.innerHTML = `
            <span class="toast-icon">${icons[type]}</span>
            <div class="toast-content">
                ${title ? `<div class="toast-title">${title}</div>` : ''}
                ${message ? `<div class="toast-message">${message}</div>` : ''}
            </div>
            <button class="toast-close">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        `;

        this.container.appendChild(toast);

        // Kapatma butonu
        toast.querySelector('.toast-close').addEventListener('click', () => {
            this.dismiss(toast);
        });

        // Otomatik kapat
        if (duration > 0) {
            setTimeout(() => this.dismiss(toast), duration);
        }

        return toast;
    },

    dismiss(toast) {
        toast.style.animation = 'slideOut 0.3s ease forwards';
        setTimeout(() => toast.remove(), 300);
    },

    success(message, title = 'Başarılı') {
        return this.show({ type: 'success', title, message });
    },

    error(message, title = 'Hata') {
        return this.show({ type: 'error', title, message });
    },

    warning(message, title = 'Uyarı') {
        return this.show({ type: 'warning', title, message });
    },

    info(message, title = 'Bilgi') {
        return this.show({ type: 'info', title, message });
    }
};

// Toast animasyonu için CSS ekleme
const toastStyles = document.createElement('style');
toastStyles.textContent = `
    @keyframes slideOut {
        to {
            opacity: 0;
            transform: translateX(100%);
        }
    }
`;
document.head.appendChild(toastStyles);

// ================================================================
// FORM VALİDASYON
// ================================================================

const FormValidator = {
    rules: {
        required: (value) => value.trim() !== '',
        email: (value) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value),
        minLength: (value, min) => value.length >= parseInt(min),
        maxLength: (value, max) => value.length <= parseInt(max),
        number: (value) => !isNaN(value) && value !== '',
        phone: (value) => /^[0-9\s\-\+\(\)]+$/.test(value)
    },

    messages: {
        required: 'Bu alan zorunludur',
        email: 'Geçerli bir e-posta adresi girin',
        minLength: 'En az {min} karakter olmalıdır',
        maxLength: 'En fazla {max} karakter olmalıdır',
        number: 'Geçerli bir sayı girin',
        phone: 'Geçerli bir telefon numarası girin'
    },

    init() {
        // Form submit olaylarını yakala
        delegate(document, 'form[data-validate]', 'submit', function(e) {
            if (!FormValidator.validateForm(this)) {
                e.preventDefault();
            }
        });

        // Input blur olayında validasyon
        delegate(document, '[data-validate] input, [data-validate] select, [data-validate] textarea', 'blur', function() {
            FormValidator.validateField(this);
        });

        // Input sırasında hataları temizle
        delegate(document, '[data-validate] input, [data-validate] select, [data-validate] textarea', 'input', function() {
            FormValidator.clearError(this);
        });
    },

    validateForm(form) {
        const fields = form.querySelectorAll('[data-rules]');
        let isValid = true;

        fields.forEach(field => {
            if (!this.validateField(field)) {
                isValid = false;
            }
        });

        return isValid;
    },

    validateField(field) {
        const rules = field.dataset.rules?.split('|') || [];
        const value = field.value;
        let isValid = true;

        this.clearError(field);

        for (const rule of rules) {
            const [ruleName, ruleValue] = rule.split(':');
            
            if (this.rules[ruleName]) {
                const valid = this.rules[ruleName](value, ruleValue);
                
                if (!valid) {
                    isValid = false;
                    let message = this.messages[ruleName] || 'Geçersiz değer';
                    message = message.replace(`{${ruleName.replace('min', '').replace('max', '')}}`, ruleValue || '');
                    this.showError(field, message);
                    break;
                }
            }
        }

        return isValid;
    },

    showError(field, message) {
        field.classList.add('error');
        
        // Mevcut hata mesajını kaldır
        const existingError = field.parentNode.querySelector('.form-error');
        if (existingError) existingError.remove();

        // Yeni hata mesajı ekle
        const errorEl = document.createElement('div');
        errorEl.className = 'form-error';
        errorEl.innerHTML = `
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
            ${message}
        `;
        field.parentNode.appendChild(errorEl);
    },

    clearError(field) {
        field.classList.remove('error');
        const error = field.parentNode.querySelector('.form-error');
        if (error) error.remove();
    }
};

// ================================================================
// AJAX İSTEKLERİ
// ================================================================

const Ajax = {
    async request(url, options = {}) {
        const defaultOptions = {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        };

        // CSRF token ekle
        const csrfToken = $('meta[name="csrf-token"]')?.content;
        if (csrfToken) {
            defaultOptions.headers['X-CSRF-Token'] = csrfToken;
        }

        const config = { ...defaultOptions, ...options };

        // FormData için Content-Type kaldır
        if (config.body instanceof FormData) {
            delete config.headers['Content-Type'];
        }

        try {
            const response = await fetch(url, config);
            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || 'Bir hata oluştu');
            }

            return data;
        } catch (error) {
            console.error('Ajax Error:', error);
            throw error;
        }
    },

    get(url) {
        return this.request(url);
    },

    post(url, data) {
        return this.request(url, {
            method: 'POST',
            body: data instanceof FormData ? data : JSON.stringify(data)
        });
    },

    put(url, data) {
        return this.request(url, {
            method: 'PUT',
            body: JSON.stringify(data)
        });
    },

    delete(url) {
        return this.request(url, { method: 'DELETE' });
    }
};

// ================================================================
// SEARCH & FİLTER
// ================================================================

const Search = {
    init() {
        // Arama inputları
        const searchInputs = $$('[data-search]');
        searchInputs.forEach(input => {
            on(input, 'input', debounce((e) => {
                const target = input.dataset.search;
                const value = e.target.value.toLowerCase();
                this.filter(target, value);
            }));
        });
    },

    filter(target, query) {
        const items = $$(target);
        items.forEach(item => {
            const text = item.textContent.toLowerCase();
            item.style.display = text.includes(query) ? '' : 'none';
        });
    }
};

// ================================================================
// TABLESİSTEMLERİ
// ================================================================

const Tables = {
    init() {
        // Checkbox seçimi
        delegate(document, '.table-select-all', 'change', function() {
            const table = this.closest('table');
            const checkboxes = table.querySelectorAll('.table-select-row');
            checkboxes.forEach(cb => cb.checked = this.checked);
        });

        // Sıralama
        delegate(document, '[data-sort]', 'click', function() {
            const column = this.dataset.sort;
            const table = this.closest('table');
            Tables.sortTable(table, column, this);
        });
    },

    sortTable(table, column, header) {
        const tbody = table.querySelector('tbody');
        const rows = Array.from(tbody.querySelectorAll('tr'));
        const headers = table.querySelectorAll('[data-sort]');
        
        // Sıralama yönünü belirle
        const isAsc = header.classList.contains('sort-asc');
        headers.forEach(h => h.classList.remove('sort-asc', 'sort-desc'));
        header.classList.add(isAsc ? 'sort-desc' : 'sort-asc');

        // Sırala
        rows.sort((a, b) => {
            const aVal = a.querySelector(`[data-column="${column}"]`)?.textContent || '';
            const bVal = b.querySelector(`[data-column="${column}"]`)?.textContent || '';
            
            return isAsc 
                ? bVal.localeCompare(aVal, 'tr', { numeric: true })
                : aVal.localeCompare(bVal, 'tr', { numeric: true });
        });

        // Yeniden ekle
        rows.forEach(row => tbody.appendChild(row));
    }
};

// ================================================================
// ŞİFRE GÖSTERİMİ
// ================================================================

const PasswordToggle = {
    init() {
        delegate(document, '[data-toggle-password]', 'click', function() {
            const input = document.querySelector(this.dataset.togglePassword);
            if (input) {
                const type = input.type === 'password' ? 'text' : 'password';
                input.type = type;
                
                // İkon değiştir
                const icon = this.querySelector('svg');
                if (icon) {
                    icon.innerHTML = type === 'password' 
                        ? '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle>'
                        : '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line>';
                }
            }
        });
    }
};

// ================================================================
// SKU GENERATOR
// ================================================================

const SKUGenerator = {
    init() {
        delegate(document, '[data-generate-sku]', 'click', function() {
            const targetId = this.dataset.generateSku;
            const input = document.getElementById(targetId);
            if (input) {
                input.value = SKUGenerator.generate();
            }
        });
    },

    generate(prefix = 'PRD') {
        const timestamp = new Date().toISOString().slice(2, 10).replace(/-/g, '');
        const random = Math.random().toString(36).substring(2, 6).toUpperCase();
        return `${prefix}-${timestamp}-${random}`;
    }
};

// ================================================================
// CHIP FİLTRE
// ================================================================

const ChipFilter = {
    init() {
        delegate(document, '.chip[data-filter]', 'click', function() {
            const group = this.closest('.chip-group');
            const filterKey = this.dataset.filter;
            const filterValue = this.dataset.value;

            // Aynı gruptaki diğer chipleri deaktif et
            group?.querySelectorAll('.chip').forEach(c => c.classList.remove('active'));
            this.classList.add('active');

            // Custom event tetikle
            document.dispatchEvent(new CustomEvent('filterChange', {
                detail: { key: filterKey, value: filterValue }
            }));
        });
    }
};

// ================================================================
// INITIALIZE
// ================================================================

document.addEventListener('DOMContentLoaded', () => {
    // Modülleri başlat
    Sidebar.init();
    Dropdown.init();
    Modal.init();
    Toast.init();
    FormValidator.init();
    Search.init();
    Tables.init();
    PasswordToggle.init();
    SKUGenerator.init();
    ChipFilter.init();

    // Flash mesajları göster
    const flashData = document.querySelector('[data-flash]');
    if (flashData) {
        const { type, message } = JSON.parse(flashData.dataset.flash);
        Toast.show({ type, message });
    }

    console.log('StokPro initialized successfully');
});

// Global erişim için export
window.StokPro = StokPro;
window.Modal = Modal;
window.Toast = Toast;
window.Ajax = Ajax;

