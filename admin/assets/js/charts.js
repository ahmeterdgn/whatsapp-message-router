/**
 * WhatsApp Router - Chart.js Yapılandırması
 * Dark theme için özelleştirilmiş grafik ayarları
 */

// WhatsApp renk paleti
const chartColors = {
    primary: '#00a884',
    primaryLight: '#25D366',
    info: '#34B7F1',
    warning: '#FFA500',
    danger: '#FF4444',
    secondary: '#8696a0',
    text: '#e9edef',
    textMuted: '#8696a0',
    border: '#2f3b43',
    background: '#202c33',
    cardBg: '#2a3942'
};

// Renk paleti (grafikler için)
const colorPalette = [
    chartColors.primary,
    chartColors.info,
    chartColors.warning,
    chartColors.danger,
    '#9b59b6',
    '#3498db',
    '#1abc9c',
    '#e74c3c'
];

// Chart.js varsayılan ayarları (dark theme)
Chart.defaults.color = chartColors.textMuted;
Chart.defaults.borderColor = chartColors.border;
Chart.defaults.font.family = "'Inter', -apple-system, BlinkMacSystemFont, sans-serif";

// Varsayılan plugin ayarları
Chart.defaults.plugins.legend.labels.usePointStyle = true;
Chart.defaults.plugins.legend.labels.padding = 20;
Chart.defaults.plugins.tooltip.backgroundColor = chartColors.cardBg;
Chart.defaults.plugins.tooltip.titleColor = chartColors.text;
Chart.defaults.plugins.tooltip.bodyColor = chartColors.textMuted;
Chart.defaults.plugins.tooltip.borderColor = chartColors.border;
Chart.defaults.plugins.tooltip.borderWidth = 1;
Chart.defaults.plugins.tooltip.padding = 12;
Chart.defaults.plugins.tooltip.cornerRadius = 8;

/**
 * Çizgi grafik oluştur
 */
function createLineChart(ctx, data, options = {}) {
    const defaultOptions = {
        responsive: true,
        maintainAspectRatio: false,
        interaction: {
            mode: 'index',
            intersect: false
        },
        plugins: {
            legend: {
                position: 'top'
            }
        },
        scales: {
            x: {
                grid: {
                    color: chartColors.border,
                    drawBorder: false
                },
                ticks: {
                    color: chartColors.textMuted
                }
            },
            y: {
                beginAtZero: true,
                grid: {
                    color: chartColors.border,
                    drawBorder: false
                },
                ticks: {
                    color: chartColors.textMuted,
                    precision: 0
                }
            }
        }
    };

    return new Chart(ctx, {
        type: 'line',
        data: data,
        options: { ...defaultOptions, ...options }
    });
}

/**
 * Pasta/Doughnut grafik oluştur
 */
function createDoughnutChart(ctx, data, options = {}) {
    const defaultOptions = {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '60%',
        plugins: {
            legend: {
                position: 'right',
                labels: {
                    padding: 15,
                    usePointStyle: true
                }
            }
        }
    };

    return new Chart(ctx, {
        type: 'doughnut',
        data: data,
        options: { ...defaultOptions, ...options }
    });
}

/**
 * Bar grafik oluştur
 */
function createBarChart(ctx, data, options = {}) {
    const defaultOptions = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            x: {
                grid: {
                    display: false
                },
                ticks: {
                    color: chartColors.textMuted
                }
            },
            y: {
                beginAtZero: true,
                grid: {
                    color: chartColors.border,
                    drawBorder: false
                },
                ticks: {
                    color: chartColors.textMuted,
                    precision: 0
                }
            }
        }
    };

    return new Chart(ctx, {
        type: 'bar',
        data: data,
        options: { ...defaultOptions, ...options }
    });
}

/**
 * Yatay bar grafik oluştur
 */
function createHorizontalBarChart(ctx, data, options = {}) {
    const defaultOptions = {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            x: {
                beginAtZero: true,
                grid: {
                    color: chartColors.border,
                    drawBorder: false
                },
                ticks: {
                    color: chartColors.textMuted,
                    precision: 0
                }
            },
            y: {
                grid: {
                    display: false
                },
                ticks: {
                    color: chartColors.textMuted
                }
            }
        }
    };

    return new Chart(ctx, {
        type: 'bar',
        data: data,
        options: { ...defaultOptions, ...options }
    });
}

/**
 * Zaman serisi verilerini grafik formatına dönüştür
 */
function formatTimeSeriesData(data, labelKey = 'period', valueKeys = ['total']) {
    const labels = data.map(item => item[labelKey]);
    const datasets = valueKeys.map((key, index) => ({
        label: key.charAt(0).toUpperCase() + key.slice(1),
        data: data.map(item => parseInt(item[key]) || 0),
        borderColor: colorPalette[index % colorPalette.length],
        backgroundColor: colorPalette[index % colorPalette.length] + '20',
        fill: true,
        tension: 0.4
    }));

    return { labels, datasets };
}

/**
 * Departman verilerini pasta grafik formatına dönüştür
 */
function formatDepartmentData(data) {
    return {
        labels: data.map(item => item.name),
        datasets: [{
            data: data.map(item => parseInt(item.total_messages) || 0),
            backgroundColor: colorPalette,
            borderWidth: 0
        }]
    };
}

/**
 * Saatlik dağılım için bar grafik verisi
 */
function formatHourlyData(data) {
    const hours = Array.from({ length: 24 }, (_, i) => `${i.toString().padStart(2, '0')}:00`);
    return {
        labels: hours,
        datasets: [{
            label: 'Mesaj Sayısı',
            data: data,
            backgroundColor: chartColors.primary,
            borderRadius: 4
        }]
    };
}

/**
 * Hafta günleri için bar grafik verisi
 */
function formatWeekdayData(data) {
    const days = ['Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi'];
    return {
        labels: days,
        datasets: [{
            label: 'Mesaj Sayısı',
            data: data,
            backgroundColor: chartColors.info,
            borderRadius: 4
        }]
    };
}

/**
 * Mesaj tipi dağılımı için pasta grafik verisi
 */
function formatMessageTypeData(data) {
    const typeLabels = {
        'text': 'Metin',
        'image': 'Görsel',
        'document': 'Dosya',
        'audio': 'Ses',
        'video': 'Video',
        'location': 'Konum',
        'sticker': 'Sticker'
    };

    return {
        labels: data.map(item => typeLabels[item.type] || item.type),
        datasets: [{
            data: data.map(item => parseInt(item.count) || 0),
            backgroundColor: colorPalette,
            borderWidth: 0
        }]
    };
}

/**
 * API'den veri çek
 */
async function fetchStats(type, params = {}) {
    const queryString = new URLSearchParams({
        type,
        ...params
    }).toString();

    try {
        const response = await fetch(`/admin/api/stats.php?${queryString}`);
        if (!response.ok) {
            throw new Error('API yanıt hatası');
        }
        return await response.json();
    } catch (error) {
        console.error('Veri çekme hatası:', error);
        return null;
    }
}

/**
 * Tarihi formatlı string'e dönüştür
 */
function formatDate(date) {
    return date.toISOString().split('T')[0];
}

/**
 * Tarih aralığı hesapla
 */
function getDateRange(period) {
    const today = new Date();
    let startDate;

    switch (period) {
        case 'today':
            startDate = today;
            break;
        case 'yesterday':
            startDate = new Date(today);
            startDate.setDate(startDate.getDate() - 1);
            break;
        case 'week':
            startDate = new Date(today);
            startDate.setDate(startDate.getDate() - 7);
            break;
        case 'month':
            startDate = new Date(today);
            startDate.setDate(startDate.getDate() - 30);
            break;
        case 'quarter':
            startDate = new Date(today);
            startDate.setDate(startDate.getDate() - 90);
            break;
        case 'year':
            startDate = new Date(today);
            startDate.setFullYear(startDate.getFullYear() - 1);
            break;
        default:
            startDate = new Date(today);
            startDate.setDate(startDate.getDate() - 7);
    }

    return {
        start: formatDate(startDate),
        end: formatDate(today)
    };
}

/**
 * Sayı formatlama (1000 -> 1K, 1000000 -> 1M)
 */
function formatNumber(num) {
    if (num >= 1000000) {
        return (num / 1000000).toFixed(1) + 'M';
    }
    if (num >= 1000) {
        return (num / 1000).toFixed(1) + 'K';
    }
    return num.toString();
}

/**
 * Süre formatlama (saniye -> okunabilir format)
 */
function formatDuration(seconds) {
    if (!seconds) return '-';
    if (seconds < 60) return seconds + ' sn';
    if (seconds < 3600) return Math.round(seconds / 60) + ' dk';
    return Math.round(seconds / 3600) + ' sa';
}

/**
 * Yüzde değişim rozeti oluştur
 */
function createChangeBadge(change) {
    if (change === 0) return '<span class="badge bg-secondary">-</span>';
    const isPositive = change > 0;
    const icon = isPositive ? 'arrow-up' : 'arrow-down';
    const color = isPositive ? 'success' : 'danger';
    return `<span class="badge bg-${color}"><i class="bi bi-${icon}"></i> ${Math.abs(change)}%</span>`;
}
