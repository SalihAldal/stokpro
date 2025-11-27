/**
 * ================================================================
 * STOKPRO - Tema Yönetimi (Light / Dark Mode)
 * ================================================================
 */

'use strict';

const ThemeManager = {
    STORAGE_KEY: 'stokpro-theme',
    currentTheme: 'light',

    /**
     * Tema yöneticisini başlat
     */
    init() {
        // Kaydedilmiş tema veya sistem tercihini al
        this.currentTheme = this.getSavedTheme() || this.getSystemTheme();
        this.applyTheme(this.currentTheme);

        // Tema değiştirme butonlarını dinle
        document.addEventListener('click', (e) => {
            const toggleBtn = e.target.closest('[data-theme-toggle]');
            if (toggleBtn) {
                this.toggle();
            }
        });

        // Sistem teması değişikliklerini dinle
        if (window.matchMedia) {
            window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
                if (!this.getSavedTheme()) {
                    this.applyTheme(e.matches ? 'dark' : 'light');
                }
            });
        }
    },

    /**
     * Temayı değiştir
     */
    toggle() {
        const newTheme = this.currentTheme === 'light' ? 'dark' : 'light';
        this.applyTheme(newTheme);
        this.saveTheme(newTheme);
        this.updateToggleButton(newTheme);
    },

    /**
     * Belirli bir temayı uygula
     */
    applyTheme(theme) {
        this.currentTheme = theme;
        document.documentElement.setAttribute('data-theme', theme);
        
        // Meta theme-color güncelle
        const metaThemeColor = document.querySelector('meta[name="theme-color"]');
        if (metaThemeColor) {
            metaThemeColor.content = theme === 'dark' ? '#0f172a' : '#ffffff';
        }

        this.updateToggleButton(theme);
        
        // Chart.js temalarını güncelle
        if (window.updateChartsTheme) {
            window.updateChartsTheme(theme);
        }
    },

    /**
     * Toggle butonunun ikonunu güncelle
     */
    updateToggleButton(theme) {
        const buttons = document.querySelectorAll('[data-theme-toggle]');
        buttons.forEach(btn => {
            const icon = btn.querySelector('svg');
            if (icon) {
                if (theme === 'dark') {
                    // Güneş ikonu
                    icon.innerHTML = `
                        <circle cx="12" cy="12" r="5"></circle>
                        <line x1="12" y1="1" x2="12" y2="3"></line>
                        <line x1="12" y1="21" x2="12" y2="23"></line>
                        <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                        <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                        <line x1="1" y1="12" x2="3" y2="12"></line>
                        <line x1="21" y1="12" x2="23" y2="12"></line>
                        <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                        <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
                    `;
                } else {
                    // Ay ikonu
                    icon.innerHTML = `
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                    `;
                }
            }
        });
    },

    /**
     * Kaydedilmiş temayı al
     */
    getSavedTheme() {
        return localStorage.getItem(this.STORAGE_KEY);
    },

    /**
     * Temayı kaydet
     */
    saveTheme(theme) {
        localStorage.setItem(this.STORAGE_KEY, theme);
    },

    /**
     * Sistem temasını al
     */
    getSystemTheme() {
        if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
            return 'dark';
        }
        return 'light';
    },

    /**
     * Mevcut temayı döndür
     */
    getCurrentTheme() {
        return this.currentTheme;
    },

    /**
     * Karanlık mod aktif mi?
     */
    isDark() {
        return this.currentTheme === 'dark';
    }
};

// Sayfa yüklenmeden önce temayı uygula (FOUC önleme)
(function() {
    const savedTheme = localStorage.getItem('stokpro-theme');
    if (savedTheme) {
        document.documentElement.setAttribute('data-theme', savedTheme);
    } else if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
        document.documentElement.setAttribute('data-theme', 'dark');
    }
})();

// DOM hazır olduğunda başlat
document.addEventListener('DOMContentLoaded', () => {
    ThemeManager.init();
});

// Global erişim
window.ThemeManager = ThemeManager;

