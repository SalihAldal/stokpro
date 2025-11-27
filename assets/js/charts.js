/**
 * ================================================================
 * STOKPRO - Chart.js Grafik Yapılandırması
 * ================================================================
 */

'use strict';

const Charts = {
    instances: {},
    colors: {
        light: {
            primary: '#6366f1',
            success: '#22c55e',
            warning: '#f59e0b',
            danger: '#ef4444',
            info: '#06b6d4',
            text: '#1e293b',
            textMuted: '#94a3b8',
            border: '#e2e8f0',
            background: '#ffffff',
            grid: 'rgba(0, 0, 0, 0.05)'
        },
        dark: {
            primary: '#818cf8',
            success: '#4ade80',
            warning: '#fbbf24',
            danger: '#f87171',
            info: '#22d3ee',
            text: '#f1f5f9',
            textMuted: '#64748b',
            border: '#334155',
            background: '#1e293b',
            grid: 'rgba(255, 255, 255, 0.05)'
        }
    },

    /**
     * Tema renklerini al
     */
    getColors() {
        const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
        return isDark ? this.colors.dark : this.colors.light;
    },

    /**
     * Varsayılan Chart.js yapılandırması
     */
    getDefaultOptions() {
        const colors = this.getColors();
        
        return {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: colors.text,
                        usePointStyle: true,
                        padding: 20,
                        font: {
                            family: "'Inter', sans-serif",
                            size: 12
                        }
                    }
                },
                tooltip: {
                    backgroundColor: colors.background,
                    titleColor: colors.text,
                    bodyColor: colors.textMuted,
                    borderColor: colors.border,
                    borderWidth: 1,
                    cornerRadius: 8,
                    padding: 12,
                    titleFont: {
                        family: "'Inter', sans-serif",
                        size: 13,
                        weight: '600'
                    },
                    bodyFont: {
                        family: "'Inter', sans-serif",
                        size: 12
                    },
                    displayColors: true,
                    boxPadding: 4
                }
            },
            scales: {
                x: {
                    grid: {
                        color: colors.grid,
                        drawBorder: false
                    },
                    ticks: {
                        color: colors.textMuted,
                        font: {
                            family: "'Inter', sans-serif",
                            size: 11
                        }
                    }
                },
                y: {
                    grid: {
                        color: colors.grid,
                        drawBorder: false
                    },
                    ticks: {
                        color: colors.textMuted,
                        font: {
                            family: "'Inter', sans-serif",
                            size: 11
                        }
                    }
                }
            }
        };
    },

    /**
     * Pasta/Halka grafik yapılandırması
     */
    getPieOptions() {
        const colors = this.getColors();
        
        return {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right',
                    labels: {
                        color: colors.text,
                        usePointStyle: true,
                        padding: 16,
                        font: {
                            family: "'Inter', sans-serif",
                            size: 12
                        }
                    }
                },
                tooltip: {
                    backgroundColor: colors.background,
                    titleColor: colors.text,
                    bodyColor: colors.textMuted,
                    borderColor: colors.border,
                    borderWidth: 1,
                    cornerRadius: 8,
                    padding: 12,
                    callbacks: {
                        label: function(context) {
                            const label = context.label || '';
                            const value = context.parsed || 0;
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = ((value / total) * 100).toFixed(1);
                            return `${label}: ${value} (${percentage}%)`;
                        }
                    }
                }
            }
        };
    },

    /**
     * Grafik renk paleti
     */
    getColorPalette(count = 8) {
        const baseColors = [
            '#6366f1', // Primary (Indigo)
            '#22c55e', // Success (Green)
            '#f59e0b', // Warning (Amber)
            '#ef4444', // Danger (Red)
            '#06b6d4', // Info (Cyan)
            '#8b5cf6', // Purple
            '#ec4899', // Pink
            '#14b8a6', // Teal
            '#f97316', // Orange
            '#84cc16'  // Lime
        ];
        
        return baseColors.slice(0, count);
    },

    /**
     * Pasta/Halka Grafik Oluştur
     */
    createPieChart(elementId, data, options = {}) {
        const ctx = document.getElementById(elementId);
        if (!ctx) return null;

        // Mevcut grafiği yok et
        if (this.instances[elementId]) {
            this.instances[elementId].destroy();
        }

        const defaultOptions = this.getPieOptions();
        const chartConfig = {
            type: options.type || 'doughnut',
            data: {
                labels: data.labels || [],
                datasets: [{
                    data: data.values || [],
                    backgroundColor: data.colors || this.getColorPalette(data.labels?.length || 5),
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                ...defaultOptions,
                ...options,
                cutout: options.type === 'pie' ? 0 : '65%'
            }
        };

        this.instances[elementId] = new Chart(ctx, chartConfig);
        return this.instances[elementId];
    },

    /**
     * Çubuk Grafik Oluştur
     */
    createBarChart(elementId, data, options = {}) {
        const ctx = document.getElementById(elementId);
        if (!ctx) return null;

        if (this.instances[elementId]) {
            this.instances[elementId].destroy();
        }

        const colors = this.getColors();
        const defaultOptions = this.getDefaultOptions();

        const chartConfig = {
            type: 'bar',
            data: {
                labels: data.labels || [],
                datasets: data.datasets || [{
                    label: data.label || 'Veri',
                    data: data.values || [],
                    backgroundColor: data.color || colors.primary,
                    borderRadius: 6,
                    maxBarThickness: 50
                }]
            },
            options: {
                ...defaultOptions,
                ...options
            }
        };

        this.instances[elementId] = new Chart(ctx, chartConfig);
        return this.instances[elementId];
    },

    /**
     * Çizgi Grafik Oluştur
     */
    createLineChart(elementId, data, options = {}) {
        const ctx = document.getElementById(elementId);
        if (!ctx) return null;

        if (this.instances[elementId]) {
            this.instances[elementId].destroy();
        }

        const colors = this.getColors();
        const defaultOptions = this.getDefaultOptions();

        const chartConfig = {
            type: 'line',
            data: {
                labels: data.labels || [],
                datasets: data.datasets || [{
                    label: data.label || 'Veri',
                    data: data.values || [],
                    borderColor: data.color || colors.primary,
                    backgroundColor: `${data.color || colors.primary}20`,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    pointBackgroundColor: colors.background,
                    pointBorderWidth: 2
                }]
            },
            options: {
                ...defaultOptions,
                ...options
            }
        };

        this.instances[elementId] = new Chart(ctx, chartConfig);
        return this.instances[elementId];
    },

    /**
     * Tüm grafiklerin temasını güncelle
     */
    updateTheme() {
        const colors = this.getColors();
        
        Object.values(this.instances).forEach(chart => {
            if (!chart) return;

            // Tooltip renkleri
            if (chart.options.plugins?.tooltip) {
                chart.options.plugins.tooltip.backgroundColor = colors.background;
                chart.options.plugins.tooltip.titleColor = colors.text;
                chart.options.plugins.tooltip.bodyColor = colors.textMuted;
                chart.options.plugins.tooltip.borderColor = colors.border;
            }

            // Legend renkleri
            if (chart.options.plugins?.legend?.labels) {
                chart.options.plugins.legend.labels.color = colors.text;
            }

            // Eksen renkleri
            if (chart.options.scales) {
                ['x', 'y'].forEach(axis => {
                    if (chart.options.scales[axis]) {
                        if (chart.options.scales[axis].grid) {
                            chart.options.scales[axis].grid.color = colors.grid;
                        }
                        if (chart.options.scales[axis].ticks) {
                            chart.options.scales[axis].ticks.color = colors.textMuted;
                        }
                    }
                });
            }

            chart.update();
        });
    },

    /**
     * Grafik yok et
     */
    destroy(elementId) {
        if (this.instances[elementId]) {
            this.instances[elementId].destroy();
            delete this.instances[elementId];
        }
    },

    /**
     * Tüm grafikleri yok et
     */
    destroyAll() {
        Object.keys(this.instances).forEach(id => this.destroy(id));
    }
};

// Tema değişikliğinde grafikleri güncelle
window.updateChartsTheme = () => Charts.updateTheme();

// Global erişim
window.Charts = Charts;

