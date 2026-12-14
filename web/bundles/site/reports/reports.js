(function () {
  'use strict';

  const parseConfig = function (page) {
    return page && page.dataset.config ? JSON.parse(page.dataset.config) : {};
  };

  const filterPage = document.getElementById('range-report-page');
  if (filterPage && window.CategoryDeps) {
    const filters = parseConfig(filterPage);
    window.CategoryDeps.init({
      categoryByType: filters.categoryByType,
      subcategoryByParent: filters.subcategoryByParent,
      catSel: document.getElementById('report-category'),
      subSel: document.getElementById('report-subcategory')
    });
  }

  if (typeof Chart === 'undefined') return;

  const buildCurrencyFormatter = function (currency, locale) {
    return function (value) {
      return new Intl.NumberFormat(locale || undefined, { style: 'currency', currency: currency || 'EUR' }).format(value || 0);
    };
  };

  const buildChartOptions = function (currencyFmt) {
    return {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        tooltip: {
          callbacks: {
            label: function (ctx) {
              const value = ctx.parsed.y !== undefined ? ctx.parsed.y : ctx.parsed.x;
              return ctx.dataset.label + ': ' + currencyFmt(value);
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
    };
  };

  const renderAnnualPage = function () {
    const page = document.getElementById('annual-report-page');
    if (!page) return;

    const config = parseConfig(page);
    const currencyFmt = buildCurrencyFormatter(config.currency, config.locale);
    const sharedOptions = buildChartOptions(currencyFmt);

    const lineCtx = document.getElementById('chartAnnualLine');
    if (lineCtx) {
      new Chart(lineCtx, {
        type: 'line',
        data: {
          labels: config.monthLabels || [],
          datasets: [
            {
              label: (config.labels && config.labels.income) || 'Income',
              data: config.monthIncome || [],
              borderColor: '#22c55e',
              backgroundColor: 'rgba(34,197,94,0.18)',
              fill: false,
              tension: 0.25
            },
            {
              label: (config.labels && config.labels.expense) || 'Expense',
              data: config.monthExpense || [],
              borderColor: '#ef4444',
              backgroundColor: 'rgba(239,68,68,0.18)',
              fill: false,
              tension: 0.25
            },
            {
              label: (config.labels && config.labels.net) || 'Net',
              data: config.monthNet || [],
              borderColor: '#2563eb',
              backgroundColor: 'rgba(37,99,235,0.18)',
              fill: false,
              tension: 0.25
            }
          ]
        },
        options: sharedOptions
      });
    }

    const expenseBarCtx = document.getElementById('chartExpenseCategories');
    if (expenseBarCtx) {
      new Chart(expenseBarCtx, {
        type: 'bar',
        data: {
          labels: config.expenseCategoryLabels || [],
          datasets: [{
            label: (config.labels && config.labels.expense) || 'Expense',
            data: config.expenseCategoryValues || [],
            backgroundColor: '#f97316'
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: { display: false },
            tooltip: sharedOptions.plugins.tooltip
          },
          scales: sharedOptions.scales
        }
      });
    }

    const select = document.getElementById('subcategory-chart-select');
    const subcategoryCtx = document.getElementById('chartSubcategories');
    if (!select || !subcategoryCtx) return;

    const map = config.expenseSubcategoryMap || {};
    let chart = null;

    const renderSubcategoryChart = function (categoryId) {
      const payload = map[String(categoryId)] || map[categoryId] || { labels: [], values: [] };
      if (chart) {
        chart.destroy();
      }
      chart = new Chart(subcategoryCtx, {
        type: 'bar',
        data: {
          labels: payload.labels || [],
          datasets: [{
            label: payload.categoryName || ((config.labels && config.labels.subcategories) || 'Subcategories'),
            data: payload.values || [],
            backgroundColor: '#0ea5e9'
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: { display: false },
            tooltip: sharedOptions.plugins.tooltip
          },
          scales: sharedOptions.scales
        }
      });
    };

    select.addEventListener('change', function () {
      renderSubcategoryChart(select.value);
    });

    renderSubcategoryChart(select.value);
  };

  const renderRangePage = function () {
    const page = document.getElementById('range-report-page');
    if (!page) return;

    const config = parseConfig(page);
    const currencyFmt = buildCurrencyFormatter(config.currency, config.locale);
    const sharedOptions = buildChartOptions(currencyFmt);

    const lineCtx = document.getElementById('chartRangeLine');
    if (lineCtx) {
      new Chart(lineCtx, {
        type: 'line',
        data: {
          labels: config.yearLabels || [],
          datasets: [
            {
              label: (config.labels && config.labels.income) || 'Income',
              data: config.yearIncome || [],
              borderColor: '#22c55e',
              backgroundColor: 'rgba(34,197,94,0.18)',
              fill: false,
              tension: 0.25
            },
            {
              label: (config.labels && config.labels.expense) || 'Expense',
              data: config.yearExpense || [],
              borderColor: '#ef4444',
              backgroundColor: 'rgba(239,68,68,0.18)',
              fill: false,
              tension: 0.25
            },
            {
              label: (config.labels && config.labels.net) || 'Net',
              data: config.yearNet || [],
              borderColor: '#2563eb',
              backgroundColor: 'rgba(37,99,235,0.18)',
              fill: false,
              tension: 0.25
            }
          ]
        },
        options: sharedOptions
      });
    }

    const barsCtx = document.getElementById('chartRangeBars');
    if (barsCtx) {
      new Chart(barsCtx, {
        type: 'bar',
        data: {
          labels: config.yearLabels || [],
          datasets: [
            {
              label: (config.labels && config.labels.income) || 'Income',
              data: config.yearIncome || [],
              backgroundColor: 'rgba(34,197,94,0.75)'
            },
            {
              label: (config.labels && config.labels.expense) || 'Expense',
              data: config.yearExpense || [],
              backgroundColor: 'rgba(239,68,68,0.75)'
            }
          ]
        },
        options: sharedOptions
      });
    }

    const expenseCategoryCtx = document.getElementById('chartRangeExpenseCategories');
    if (expenseCategoryCtx) {
      new Chart(expenseCategoryCtx, {
        type: 'bar',
        data: {
          labels: config.expenseCategoryLabels || [],
          datasets: [{
            label: (config.labels && config.labels.expense) || 'Expense',
            data: config.expenseCategoryValues || [],
            backgroundColor: '#f97316'
          }]
        },
        options: {
          indexAxis: 'y',
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: { display: false },
            tooltip: {
              callbacks: {
                label: function (ctx) {
                  return currencyFmt(ctx.parsed.x);
                }
              }
            }
          },
          scales: {
            x: {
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
  };

  renderAnnualPage();
  renderRangePage();
})();
