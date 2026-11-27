/**
 * Bản nguồn JS biểu đồ cân nặng theo quy ước README (resources/js/weight-chart.js).
 * Bản phục vụ trực tiếp trên Laragon không cần Vite nằm tại public/js/weight-chart.js.
 */
export function renderWeightChart(canvasId = 'weightProgressChart') {
  const canvas = document.getElementById(canvasId);
  if (!canvas || typeof window.Chart === 'undefined') return null;

  const points = JSON.parse(canvas.getAttribute('data-points') || '[]');
  const targetAttr = canvas.getAttribute('data-target');
  const targetWeight = targetAttr ? parseFloat(targetAttr) : null;
  if (!points.length) return null;

  const labels = points.map((p) => p.label);
  const values = points.map((p) => Number(p.weight));
  const datasets = [
    {
      label: 'Cân nặng thực tế (kg)',
      data: values,
      borderColor: '#168a5b',
      borderWidth: 3,
      tension: 0.32,
      pointRadius: points.length === 1 ? 7 : 4.5
    }
  ];

  if (targetWeight !== null && !Number.isNaN(targetWeight)) {
    datasets.push({
      label: 'Cân nặng mục tiêu (kg)',
      data: labels.map(() => targetWeight),
      borderColor: '#c96f0b',
      borderDash: [7, 5],
      borderWidth: 2,
      pointRadius: 0
    });
  }

  return new window.Chart(canvas.getContext('2d'), {
    type: 'line',
    data: { labels, datasets },
    options: { responsive: true, maintainAspectRatio: false }
  });
}
