(function () {
  'use strict';

  const page = document.getElementById('dashboard-page');
  if (!page) return;

  const config = page.dataset.config ? JSON.parse(page.dataset.config) : {};
  if (typeof Chart === 'undefined') {
    return;
  }

  const currency = config.currency || 'EUR';
  const currencyFmt = function (value) {
    return new Intl.NumberFormat(undefined, { style: 'currency', currency: currency }).format(value);
  };

  const monthlyCtx = document.getElementById('chartMonthlyTrend');
  if (monthlyCtx) {
    new Chart(monthlyCtx, {
      type: 'line',
      data: {
        labels: config.monthlyLabels || [],
        datasets: [
          {
            label: config.labels ? config.labels.income : 'Income',
            data: config.monthlyIncome || [],
            borderColor: '#22c55e',
            backgroundColor: 'rgba(34,197,94,0.18)',
            tension: 0.28,
            fill: false
          },
          {
            label: config.labels ? config.labels.expense : 'Expense',
            data: config.monthlyExpense || [],
            borderColor: '#ef4444',
            backgroundColor: 'rgba(239,68,68,0.18)',
            tension: 0.28,
            fill: false
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          tooltip: {
            callbacks: {
              label: function (ctx) {
                return ctx.dataset.label + ': ' + currencyFmt(ctx.parsed.y);
              }
            }
          }
        },
        scales: {
          y: {
            ticks: {
              callback: function (value) {
                return currencyFmt(value);
              }
            }
          }
        }
      }
    });
  }

  const categoryCtx = document.getElementById('chartExpenseByCategory');
  if (categoryCtx) {
    new Chart(categoryCtx, {
      type: 'bar',
      data: {
        labels: config.categoryLabels || [],
        datasets: [{
          label: config.labels ? config.labels.expense : 'Expense',
          data: config.categoryValues || [],
          backgroundColor: '#f97316'
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              label: function (ctx) {
                return currencyFmt(ctx.parsed.y);
              }
            }
          }
        },
        scales: {
          y: {
            ticks: {
              callback: function (value) {
                return currencyFmt(value);
              }
            }
          }
        }
      }
    });
  }
})();
