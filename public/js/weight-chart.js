/**
 * FitTrack Weight Progress Chart (Chart.js) — Phần Nguyễn Minh Khoa
 * Đọc dữ liệu JSON từ <canvas id="weightProgressChart" data-points="..." data-target="...">
 * Có fallback thân thiện nếu Chart.js tải lỗi (bảng lịch sử bên dưới vẫn hoạt động bình thường).
 */
(function () {
  'use strict';

  function initWeightChart() {
    const canvas = document.getElementById('weightProgressChart');
    const fallback = document.getElementById('weightChartFallback');
    if (!canvas) return;

    let points = [];
    try {
      points = JSON.parse(canvas.getAttribute('data-points') || '[]');
    } catch (_) {
      points = [];
    }

    const targetWeightAttr = canvas.getAttribute('data-target');
    const targetWeight = targetWeightAttr !== null && targetWeightAttr !== '' ? parseFloat(targetWeightAttr) : null;

    if (!points.length) return;

    if (typeof window.Chart === 'undefined') {
      canvas.classList.add('d-none');
      if (fallback) fallback.classList.remove('d-none');
      return;
    }

    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const labels = points.map((p) => p.label);
    const values = points.map((p) => Number(p.weight));
    const isSinglePoint = points.length === 1;

    const ctx = canvas.getContext('2d');
    const gradient = ctx.createLinearGradient(0, 0, 0, 260);
    gradient.addColorStop(0, 'rgba(22, 138, 91, 0.22)');
    gradient.addColorStop(1, 'rgba(22, 138, 91, 0.01)');

    const datasets = [
      {
        label: 'Cân nặng thực tế (kg)',
        data: values,
        borderColor: '#168a5b',
        backgroundColor: gradient,
        borderWidth: 3,
        fill: !isSinglePoint,
        tension: 0.32,
        pointRadius: isSinglePoint ? 7 : 4.5,
        pointHoverRadius: 7,
        pointBackgroundColor: '#ffffff',
        pointBorderColor: '#168a5b',
        pointBorderWidth: 2.5
      }
    ];

    if (targetWeight !== null && !Number.isNaN(targetWeight)) {
      datasets.push({
        label: 'Cân nặng mục tiêu (kg)',
        data: labels.map(() => targetWeight),
        borderColor: '#c96f0b',
        borderWidth: 2,
        borderDash: [7, 5],
        fill: false,
        pointRadius: 0,
        pointHoverRadius: 0
      });
    }

    const allNumbers = targetWeight !== null && !Number.isNaN(targetWeight) ? values.concat([targetWeight]) : values;
    const minVal = Math.floor(Math.min(...allNumbers) - 1.5);
    const maxVal = Math.ceil(Math.max(...allNumbers) + 1.5);

    new window.Chart(ctx, {
      type: 'line',
      data: { labels, datasets },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        animation: prefersReducedMotion ? false : { duration: 650, easing: 'easeOutQuart' },
        interaction: { mode: 'index', intersect: false },
        plugins: {
          legend: {
            display: true,
            position: 'top',
            align: 'start',
            fullSize: true,
            labels: {
              usePointStyle: true,
              boxWidth: 9,
              padding: 14,
              color: '#334654',
              font: { family: "'Be Vietnam Pro', sans-serif", size: 12, weight: '500' }
            }
          },
          tooltip: {
            backgroundColor: '#16242e',
            titleColor: '#ffffff',
            bodyColor: '#eef3f0',
            padding: 12,
            cornerRadius: 10,
            callbacks: {
              title: (items) => {
                const idx = items[0]?.dataIndex ?? 0;
                return `Ngày ${points[idx]?.fullDate || items[0]?.label}`;
              },
              label: (item) => `${item.dataset.label}: ${Number(item.parsed.y).toFixed(1)} kg`
            }
          }
        },
        scales: {
          x: {
            grid: { display: false },
            ticks: { color: '#5b6d79', font: { family: "'Be Vietnam Pro', sans-serif", size: 12 } }
          },
          y: {
            suggestedMin: Math.max(0, minVal),
            suggestedMax: maxVal,
            grid: { color: '#edf1ed' },
            ticks: {
              color: '#5b6d79',
              font: { family: "'Be Vietnam Pro', sans-serif", size: 12 },
              callback: (v) => `${v} kg`
            }
          }
        }
      }
    });
  }

  document.addEventListener('DOMContentLoaded', initWeightChart);
})();
