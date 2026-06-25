/**
 * ANII Admin Dashboard — Charts Configuration (Chart.js)
 * Royal Blue + Gold theme on dark navy backgrounds
 */

// ─── Global Chart Defaults ─────────────────────────────────────────────────────
if (typeof Chart !== 'undefined') {
  Chart.defaults.color = '#B0BEC5';
  Chart.defaults.font.family = "'Inter', sans-serif";
  Chart.defaults.font.size = 12;

  Chart.defaults.plugins.legend.labels.usePointStyle = true;
  Chart.defaults.plugins.legend.labels.padding = 16;
  Chart.defaults.plugins.tooltip.backgroundColor = 'rgba(28,37,84,0.95)';
  Chart.defaults.plugins.tooltip.borderColor = '#2E3C8A';
  Chart.defaults.plugins.tooltip.borderWidth = 1;
  Chart.defaults.plugins.tooltip.padding = 12;
  Chart.defaults.plugins.tooltip.cornerRadius = 8;
  Chart.defaults.plugins.tooltip.titleColor = '#FFD700';
  Chart.defaults.plugins.tooltip.bodyColor = '#FFFFFF';
}

// ─── Revenue Line Chart ────────────────────────────────────────────────────────
function initRevenueChart(data = {}) {
  const ctx = document.getElementById('revenueChart');
  if (!ctx) return;

  const labels = data.labels || [];
  const values = data.values || [];

  // Destroy existing instance
  if (window._revenueChart) window._revenueChart.destroy();

  window._revenueChart = new Chart(ctx, {
    type: 'line',
    data: {
      labels,
      datasets: [{
        label: 'Revenue (₹)',
        data: values,
        borderColor: '#FFD700',
        backgroundColor: function(context) {
          const chart  = context.chart;
          const { ctx: c, chartArea } = chart;
          if (!chartArea) return 'transparent';
          const gradient = c.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
          gradient.addColorStop(0,   'rgba(255,215,0,0.25)');
          gradient.addColorStop(0.5, 'rgba(255,215,0,0.08)');
          gradient.addColorStop(1,   'rgba(255,215,0,0.00)');
          return gradient;
        },
        borderWidth: 2.5,
        pointBackgroundColor: '#FFD700',
        pointBorderColor: '#1A237E',
        pointBorderWidth: 2,
        pointRadius: 4,
        pointHoverRadius: 7,
        pointHoverBackgroundColor: '#FFF176',
        tension: 0.45,
        fill: true,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      interaction: { mode: 'index', intersect: false },
      plugins: {
        legend: { display: false },
        tooltip: {
          callbacks: {
            label: ctx => ' ₹' + ctx.parsed.y.toLocaleString('en-IN', { minimumFractionDigits: 2 }),
          }
        }
      },
      scales: {
        x: {
          grid: {
            color: 'rgba(46,60,138,0.4)',
            drawBorder: false,
          },
          ticks: { color: '#B0BEC5' },
        },
        y: {
          grid: {
            color: 'rgba(46,60,138,0.4)',
            drawBorder: false,
          },
          ticks: {
            color: '#B0BEC5',
            callback: val => '₹' + (val >= 100000 ? (val/100000).toFixed(1)+'L' : val >= 1000 ? (val/1000).toFixed(0)+'K' : val),
          },
          beginAtZero: true,
        }
      }
    }
  });
}

// ─── Subscription Status Doughnut Chart ────────────────────────────────────────
function initSubscriptionChart(data = {}) {
  const ctx = document.getElementById('subscriptionChart');
  if (!ctx) return;

  if (window._subscriptionChart) window._subscriptionChart.destroy();

  const labels = ['Active', 'Completed', 'Cancelled', 'Paused'];
  const values = [
    data.active    || 0,
    data.completed || 0,
    data.cancelled || 0,
    data.paused    || 0,
  ];

  window._subscriptionChart = new Chart(ctx, {
    type: 'doughnut',
    data: {
      labels,
      datasets: [{
        data: values,
        backgroundColor: [
          'rgba(0,230,118,0.8)',
          'rgba(41,182,246,0.8)',
          'rgba(255,23,68,0.8)',
          'rgba(255,179,0,0.8)',
        ],
        borderColor: [
          '#00E676', '#29B6F6', '#FF1744', '#FFB300'
        ],
        borderWidth: 2,
        hoverOffset: 6,
        spacing: 2,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '68%',
      plugins: {
        legend: {
          position: 'bottom',
          labels: {
            color: '#B0BEC5',
            padding: 12,
            font: { size: 12 },
          }
        },
        tooltip: {
          callbacks: {
            label: ctx => ` ${ctx.label}: ${ctx.parsed} subscriptions`,
          }
        }
      }
    }
  });
}

// ─── Revenue Bar Chart (for Reports page) ─────────────────────────────────────
function initRevenueBarChart(canvasId, labels, values) {
  const ctx = document.getElementById(canvasId);
  if (!ctx) return;

  if (window._revenueBarChart) window._revenueBarChart.destroy();

  window._revenueBarChart = new Chart(ctx, {
    type: 'bar',
    data: {
      labels,
      datasets: [{
        label: 'Revenue (₹)',
        data: values,
        backgroundColor: function(context) {
          const chart  = context.chart;
          const { ctx: c, chartArea } = chart;
          if (!chartArea) return 'rgba(255,215,0,0.6)';
          const gradient = c.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
          gradient.addColorStop(0, 'rgba(255,215,0,0.8)');
          gradient.addColorStop(1, 'rgba(249,168,37,0.3)');
          return gradient;
        },
        borderColor: '#FFD700',
        borderWidth: 1,
        borderRadius: 6,
        borderSkipped: false,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: {
          callbacks: {
            label: ctx => ' ₹' + ctx.parsed.y.toLocaleString('en-IN', { minimumFractionDigits: 2 }),
          }
        }
      },
      scales: {
        x: {
          grid: { color: 'rgba(46,60,138,0.4)', drawBorder: false },
          ticks: { color: '#B0BEC5' },
        },
        y: {
          grid: { color: 'rgba(46,60,138,0.4)', drawBorder: false },
          ticks: {
            color: '#B0BEC5',
            callback: val => '₹' + (val >= 100000 ? (val/100000).toFixed(1)+'L' : val.toLocaleString('en-IN')),
          },
          beginAtZero: true,
        }
      }
    }
  });
}

// ─── Customer Growth Line Chart (Reports) ─────────────────────────────────────
function initGrowthChart(canvasId, labels, values) {
  const ctx = document.getElementById(canvasId);
  if (!ctx) return;

  if (window._growthChart) window._growthChart.destroy();

  window._growthChart = new Chart(ctx, {
    type: 'line',
    data: {
      labels,
      datasets: [{
        label: 'New Customers',
        data: values,
        borderColor: '#29B6F6',
        backgroundColor: 'rgba(41,182,246,0.1)',
        fill: true,
        tension: 0.4,
        pointBackgroundColor: '#29B6F6',
        pointRadius: 4,
        pointHoverRadius: 6,
        borderWidth: 2,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        x: { grid: { color: 'rgba(46,60,138,0.4)' }, ticks: { color: '#B0BEC5' } },
        y: { grid: { color: 'rgba(46,60,138,0.4)' }, ticks: { color: '#B0BEC5' }, beginAtZero: true },
      }
    }
  });
}

// ─── KYC Pie Chart (Reports) ──────────────────────────────────────────────────
function initKycChart(canvasId, verified, pending, rejected) {
  const ctx = document.getElementById(canvasId);
  if (!ctx) return;

  if (window._kycChart) window._kycChart.destroy();

  window._kycChart = new Chart(ctx, {
    type: 'pie',
    data: {
      labels: ['Verified', 'Pending', 'Rejected'],
      datasets: [{
        data: [verified, pending, rejected],
        backgroundColor: ['rgba(0,230,118,0.8)', 'rgba(255,179,0,0.8)', 'rgba(255,23,68,0.8)'],
        borderColor: ['#00E676', '#FFB300', '#FF1744'],
        borderWidth: 2,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { position: 'bottom', labels: { color: '#B0BEC5', padding: 12 } }
      }
    }
  });
}
