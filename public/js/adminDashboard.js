function readDashboardSeries(id) {
  const node = document.getElementById(id);
  if (!node) return [];
  try { return JSON.parse(node.textContent) || []; } catch { return []; }
}

function formatDashboardPeso(value) {
  return `₱${Number(value || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}

function drawDashboardChart(container, series, kind, rangeLabel = '', detailId = `${kind}-chart-detail`, detailFormatter = null) {
  if (!container) return;
  container.dataset.currentSeries = JSON.stringify(series);
  container.dataset.rangeLabel = rangeLabel;
  container.classList.remove('chart-animated');
  container.replaceChildren();
  if (!series.length) {
    const empty = document.createElement('p');
    empty.className = 'chart-empty-state';
    empty.textContent = 'No records are available for this period.';
    container.append(empty);
    return;
  }

  const isPayroll = kind === 'payroll';
  const isDailyPay = kind === 'daily-pay';
  const maxValue = Math.max(1, ...series.map(item => isPayroll ? Number(item.gross) : isDailyPay ? Number(item.amount) : Math.max(Number(item.present), Number(item.absent))));
  let columnIndex = 0;
  for (const item of series) {
    const group = document.createElement('button');
    group.type = 'button';
    group.className = 'dashboard-chart-column';
    group.dataset.chartPoint = JSON.stringify(item);
    group.dataset.chartKind = kind;
    group.setAttribute('aria-label', isPayroll
      ? `${item.date || item.label}: gross ${formatDashboardPeso(item.gross)}, deductions ${formatDashboardPeso(item.deductions)}, net ${formatDashboardPeso(item.net)}`
      : isDailyPay
        ? `${item.date}: computed pay ${formatDashboardPeso(item.amount)}`
        : `${item.date}: ${item.present} present and ${item.absent} absent`);
    group.title = group.getAttribute('aria-label');

    const bars = document.createElement('span');
    bars.className = 'dashboard-chart-bars';
    const values = isPayroll
      ? [{ value: Number(item.gross), className: 'gross-bar' }, { value: Number(item.net), className: 'net-bar' }]
      : isDailyPay
        ? [{ value: Number(item.amount), className: 'net-bar' }]
        : [{ value: Number(item.present), className: 'present-bar' }, { value: Number(item.absent), className: 'absent-bar' }];

    values.forEach((entry, index) => {
      const slot = document.createElement('span');
      slot.className = 'dashboard-chart-slot';
      const bar = document.createElement('span');
      bar.className = `dashboard-chart-bar ${entry.className}`;
      bar.style.setProperty('--chart-bar-scale', String(Math.max(0, entry.value) / maxValue));
      bar.style.setProperty('--chart-bar-delay', `${columnIndex * 55 + index * 90}ms`);
      slot.append(bar);
      bars.append(slot);
    });
    const label = document.createElement('span');
    label.className = 'dashboard-chart-label';
    label.textContent = item.label;
    group.append(bars, label);
    container.append(group);
    columnIndex += 1;
  }

  requestAnimationFrame(() => {
    requestAnimationFrame(() => container.classList.add('chart-animated'));
  });

  container.onclick = event => {
    const group = event.target.closest('[data-chart-point]');
    if (!group) return;
    let item;
    try { item = JSON.parse(group.dataset.chartPoint); } catch { return; }
    const detail = document.getElementById(detailId);
    if (!detail) return;
    detail.textContent = detailFormatter ? detailFormatter(item) : isPayroll
      ? `${item.label}: gross ${formatDashboardPeso(item.gross)} − advance deductions ${formatDashboardPeso(item.deductions)} = net ${formatDashboardPeso(item.net)}.`
      : `${item.date}: ${item.present} present, ${item.absent} absent.`;
    container.querySelectorAll('.dashboard-chart-column').forEach(column => column.classList.toggle('selected', column === group));
  };
}

window.renderStaffDashboardCharts = function (root) {
  if (!root) return;
  let series = [];
  try {
    series = JSON.parse(root.querySelector('#staff-attendance-series')?.textContent || '[]');
  } catch {
    series = [];
  }
  drawDashboardChart(
    root.querySelector('#staff-attendance-chart'),
    series,
    'attendance',
    'Current month',
    'staff-attendance-chart-detail',
    item => `${item.date}: ${Number(item.present) > 0 ? 'Present' : 'Absent'} according to your attendance record.`
  );

  const metricsContainer = root.querySelector('#staff-attendance-chart-interpretation');
  const note = root.querySelector('#staff-attendance-chart-interpretation-note');
  if (!metricsContainer || !note) return;
  metricsContainer.replaceChildren();
  const presentDays = series.reduce((total, item) => total + dashboardNumber(item.present), 0);
  const absentDays = series.reduce((total, item) => total + dashboardNumber(item.absent), 0);
  const totalDays = presentDays + absentDays;
  const latestAbsence = [...series].reverse().find(item => dashboardNumber(item.absent) > 0);
  const metrics = totalDays === 0 ? [] : [
    { label: 'Present days', value: presentDays.toLocaleString('en-PH'), detail: 'Days with a recorded time in' },
    { label: 'Days without attendance', value: absentDays.toLocaleString('en-PH'), detail: 'Dates with no present time-in record' },
    { label: 'Attendance rate', value: `${((presentDays / totalDays) * 100).toFixed(1)}%`, detail: 'Present days divided by displayed dates' },
    { label: 'Latest attendance gap', value: latestAbsence ? latestAbsence.date : 'None', detail: latestAbsence ? 'Most recent date without a present record' : 'No gaps in the displayed dates' }
  ];
  metrics.forEach(metric => {
    const card = document.createElement('article');
    card.className = 'dashboard-interpretation-metric';
    const label = document.createElement('span');
    label.className = 'dashboard-interpretation-metric-label';
    label.textContent = metric.label;
    const value = document.createElement('strong');
    value.className = 'dashboard-interpretation-metric-value';
    value.textContent = metric.value;
    const detail = document.createElement('small');
    detail.textContent = metric.detail;
    card.append(label, value, detail);
    metricsContainer.append(card);
  });
  note.textContent = totalDays
    ? 'This summary uses only your attendance. Dates without a recorded present time in are counted as days without attendance.'
    : 'There are no attendance dates available for this month.';
  renderStaffPayChart(root);
};

function staffSeries(root, id) {
  try {
    return JSON.parse(root.querySelector(`#${id}`)?.textContent || '[]');
  } catch {
    return [];
  }
}

function renderStaffInterpretationCards(root, metricsId, noteId, metrics, noteText) {
  const container = root.querySelector(`#${metricsId}`);
  const note = root.querySelector(`#${noteId}`);
  if (!container || !note) return;
  container.replaceChildren();
  metrics.forEach(metric => {
    const card = document.createElement('article');
    card.className = 'dashboard-interpretation-metric';
    const label = document.createElement('span');
    label.className = 'dashboard-interpretation-metric-label';
    label.textContent = metric.label;
    const value = document.createElement('strong');
    value.className = 'dashboard-interpretation-metric-value';
    value.textContent = metric.value;
    const detail = document.createElement('small');
    detail.textContent = metric.detail;
    card.append(label, value, detail);
    container.append(card);
  });
  note.textContent = noteText;
}

let staffSalaryRange = 'daily';

function renderStaffPayChart(root, selectedRange = staffSalaryRange) {
  const dailySeries = staffSeries(root, 'staff-daily-pay-series');
  const monthlySeries = staffSeries(root, 'staff-monthly-pay-series');
  const peso = value => `\u20b1${Number(value || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
  const daily = selectedRange !== 'monthly';
  const series = daily ? dailySeries : monthlySeries;
  const chart = root.querySelector('#staff-salary-chart');
  const legend = root.querySelector('#staff-salary-chart-legend');
  const subtitle = root.querySelector('#staff-salary-chart-subtitle');
  const insightTitle = root.querySelector('#staff-salary-insight-title');
  const insightRange = root.querySelector('#staff-salary-insight-range');
  root.querySelectorAll('[data-staff-pay-range]').forEach(button => {
    button.classList.toggle('active', button.dataset.staffPayRange === (daily ? 'daily' : 'monthly'));
  });
  if (subtitle) subtitle.textContent = daily ? 'Daily computed pay for the current month.' : 'Gross pay, advance deductions, and net pay for recent months.';
  if (insightTitle) insightTitle.textContent = daily ? 'Daily pay interpretation' : 'Monthly pay interpretation';
  if (insightRange) insightRange.textContent = daily ? 'Current month' : 'Recent months';
  if (legend) legend.innerHTML = daily
    ? '<i class="pay-net-dot"></i> Computed pay per day'
    : '<i class="pay-gross-dot"></i> Gross pay <i class="pay-net-dot"></i> Net pay';

  drawDashboardChart(
    chart,
    series,
    daily ? 'daily-pay' : 'payroll',
    daily ? 'Current month' : 'Recent months',
    'staff-salary-chart-detail',
    daily
      ? item => `${item.date}: computed pay ${peso(item.amount)} from your attendance.`
      : item => `${item.date}: gross ${peso(item.gross)}, advance deductions ${peso(item.deductions)}, net ${peso(item.net)}.`
  );

  if (daily) {
    const paidDays = dailySeries.filter(item => dashboardNumber(item.amount) > 0);
    const total = dailySeries.reduce((sum, item) => sum + dashboardNumber(item.amount), 0);
    const highest = paidDays.reduce((best, item) => dashboardNumber(item.amount) > dashboardNumber(best?.amount) ? item : best, null);
    renderStaffInterpretationCards(root, 'staff-salary-chart-interpretation', 'staff-salary-chart-interpretation-note', [
      { label: 'Computed pay', value: peso(total), detail: 'Total daily pay this month' },
      { label: 'Days with pay', value: String(paidDays.length), detail: 'Dates with positive computed earnings' },
      { label: 'Average per paid day', value: peso(paidDays.length ? total / paidDays.length : 0), detail: 'Computed pay divided by days with pay' },
      { label: 'Highest day', value: highest ? highest.date : 'None', detail: highest ? peso(highest.amount) : 'No computed pay recorded yet' }
    ], dailySeries.length
      ? 'Daily amounts use your recorded hours and hourly rate. Today’s amount can update while your shift is open.'
      : 'No daily computed-pay records are available for this month.');
    return;
  }

  const gross = monthlySeries.reduce((sum, item) => sum + dashboardNumber(item.gross), 0);
  const deductions = monthlySeries.reduce((sum, item) => sum + dashboardNumber(item.deductions), 0);
  const net = monthlySeries.reduce((sum, item) => sum + dashboardNumber(item.net), 0);
  const highest = monthlySeries.reduce((best, item) => dashboardNumber(item.gross) > dashboardNumber(best?.gross) ? item : best, null);
  renderStaffInterpretationCards(root, 'staff-salary-chart-interpretation', 'staff-salary-chart-interpretation-note', [
    { label: 'Gross computed pay', value: peso(gross), detail: 'Attendance pay for the displayed months' },
    { label: 'Advance deductions', value: peso(deductions), detail: 'Recorded repayments for those months' },
    { label: 'Net computed pay', value: peso(net), detail: 'Gross pay less advance deductions' },
    { label: 'Highest month', value: highest ? highest.label : 'None', detail: highest ? peso(highest.gross) : 'No computed pay recorded yet' }
  ], monthlySeries.length
    ? 'Amounts use your saved attendance, personal hourly rate, and recorded advance repayments.'
    : 'No monthly computed-pay records are available yet.');
}

document.addEventListener('click', event => {
  const button = event.target.closest('[data-staff-pay-range]');
  if (!button) return;
  staffSalaryRange = button.dataset.staffPayRange === 'monthly' ? 'monthly' : 'daily';
  renderStaffPayChart(button.closest('#staff-module-content'), staffSalaryRange);
});

function dashboardNumber(value) {
  const number = Number(value);
  return Number.isFinite(number) ? number : 0;
}

function interpretDashboardSeries(kind, series, rangeLabel) {
  if (!Array.isArray(series) || series.length === 0) {
    return { metrics: [], note: 'No chart records are available for this range.' };
  }

  if (kind === 'attendance') {
    const present = series.reduce((total, item) => total + dashboardNumber(item.present), 0);
    const absent = series.reduce((total, item) => total + dashboardNumber(item.absent), 0);
    const employeeDays = present + absent;
    if (employeeDays === 0) return { metrics: [], note: 'No present or absent employee-days were recorded for this range.' };

    const attendanceRate = (present / employeeDays) * 100;
    const highestPresent = series.reduce((highest, item) => dashboardNumber(item.present) > dashboardNumber(highest.present) ? item : highest, series[0]);
    const highestAbsent = series.reduce((highest, item) => dashboardNumber(item.absent) > dashboardNumber(highest.absent) ? item : highest, series[0]);
    const dateLabel = item => (rangeLabel.includes('grouped by week') ? item.label : item.date || item.label) || 'Period';
    return {
      metrics: [
        { label: 'Present employee-days', value: present.toLocaleString('en-PH'), detail: 'Total present counts across the displayed dates' },
        { label: 'Absent employee-days', value: absent.toLocaleString('en-PH'), detail: 'Total absent counts across the displayed dates' },
        { label: 'Attendance rate', value: `${attendanceRate.toFixed(1)}%`, detail: 'Present employee-days ÷ all displayed employee-days' },
        { label: 'Highest presence', value: dateLabel(highestPresent), detail: `${dashboardNumber(highestPresent.present)} present employee-days` },
        { label: 'Highest absence', value: dateLabel(highestAbsent), detail: `${dashboardNumber(highestAbsent.absent)} absent employee-days` }
      ],
      note: 'Employee-day totals count each employee once for each date represented in the chart.'
    };
  }

  const gross = series.reduce((total, item) => total + dashboardNumber(item.gross), 0);
  const deductions = series.reduce((total, item) => total + dashboardNumber(item.deductions), 0);
  const net = series.reduce((total, item) => total + dashboardNumber(item.net), 0);
  if (gross === 0 && deductions === 0 && net === 0) {
    return { metrics: [], note: 'No computed pay or advance deductions are recorded for this range.' };
  }

  const highestGross = series.reduce((highest, item) => dashboardNumber(item.gross) > dashboardNumber(highest.gross) ? item : highest, series[0]);
  return {
    metrics: [
      { label: 'Gross computed pay', value: formatDashboardPeso(gross), detail: 'Sum of gross pay shown for this range' },
      { label: 'Advance deductions', value: formatDashboardPeso(deductions), detail: 'Recorded repayment deductions shown for this range' },
      { label: 'Displayed net pay', value: formatDashboardPeso(net), detail: 'Sum of the net-pay values shown in the chart' },
      { label: 'Highest gross-pay period', value: highestGross.label || 'Selected period', detail: formatDashboardPeso(highestGross.gross) }
    ],
    note: 'Each chart period’s net pay is floored at ₱0.00; totals are calculated from the displayed chart values.'
  };
}

function updateDashboardInterpretation(root, kind, series, rangeLabel) {
  const metricsContainer = root.querySelector(`#${kind}-chart-interpretation`);
  const range = root.querySelector(`#${kind}-insight-range`);
  const note = root.querySelector(`#${kind}-chart-interpretation-note`);
  if (!metricsContainer || !range || !note) return;

  const interpretation = interpretDashboardSeries(kind, series, rangeLabel);
  range.textContent = rangeLabel;
  metricsContainer.replaceChildren();
  interpretation.metrics.forEach(metric => {
    const card = document.createElement('article');
    card.className = 'dashboard-interpretation-metric';
    const label = document.createElement('span');
    label.className = 'dashboard-interpretation-metric-label';
    label.textContent = metric.label;
    const value = document.createElement('strong');
    value.className = 'dashboard-interpretation-metric-value';
    value.textContent = metric.value;
    const detail = document.createElement('small');
    detail.textContent = metric.detail;
    card.append(label, value, detail);
    metricsContainer.append(card);
  });
  note.textContent = interpretation.note;
  note.hidden = !interpretation.note;
}

document.addEventListener('click', event => {
  const button = event.target.closest('[data-toggle-chart-interpretation]');
  if (!button) return;

  const kind = button.dataset.toggleChartInterpretation;
  const insight = document.getElementById(`${kind}-chart-insight`);
  if (!insight) return;
  insight.hidden = !insight.hidden;
  button.dataset.interpretationOpen = String(!insight.hidden);
  button.setAttribute('aria-expanded', String(!insight.hidden));
  button.textContent = insight.hidden ? 'Show interpretation' : 'Hide interpretation';
});

function applyDashboardRange(root, chartName, range, attendanceData, payrollData) {
  const prefix = chartName === 'attendance' ? 'attendance-' : 'payroll-';
  const group = root.querySelector(`.dashboard-chart-filters [data-dashboard-range^="${prefix}"]`)?.closest('.dashboard-chart-filters');
  group?.querySelectorAll('[data-dashboard-range]').forEach(option => option.classList.toggle('active', option.dataset.dashboardRange === `${prefix}${range}`));

  if (chartName === 'attendance') {
    const isMonth = range === 'month';
    const selected = isMonth ? attendanceData.month : attendanceData.week;
    drawDashboardChart(root.querySelector('#attendance-chart'), selected, 'attendance', isMonth ? 'This month, grouped by week' : 'Last 7 days');
    updateDashboardInterpretation(root, 'attendance', selected, isMonth ? 'This month, grouped by week' : 'Last 7 days');
    const subtitle = root.querySelector('#attendance-chart-subtitle');
    if (subtitle) subtitle.textContent = isMonth ? 'Attendance grouped by week this month' : 'Present and absent employee-days over the last 7 days';
  } else {
    const isSixMonths = range === 'six-months';
    const selected = isSixMonths ? payrollData['six-months'] : payrollData.month;
    drawDashboardChart(root.querySelector('#payroll-chart'), selected, 'payroll', isSixMonths ? 'Last 6 months' : 'This month, grouped by week');
    updateDashboardInterpretation(root, 'payroll', selected, isSixMonths ? 'Last 6 months' : 'This month, grouped by week');
    const subtitle = root.querySelector('#payroll-chart-subtitle');
    if (subtitle) subtitle.textContent = isSixMonths ? 'Monthly computed pay for the last 6 months' : 'Computed pay grouped by week this month';
  }
}

function renderAdminDashboardCharts(root = document, selectedRanges = [], openInterpretations = []) {
  const attendanceData = {
    week: readDashboardSeries('attendance-week-data'),
    month: readDashboardSeries('attendance-month-data')
  };
  const payrollData = {
    month: readDashboardSeries('payroll-month-data'),
    'six-months': readDashboardSeries('payroll-six-months-data')
  };
  const attendanceRange = selectedRanges.find(range => range.startsWith('attendance-'))?.slice('attendance-'.length) || 'week';
  const payrollRange = selectedRanges.find(range => range.startsWith('payroll-'))?.slice('payroll-'.length) || 'month';
  applyDashboardRange(root, 'attendance', attendanceRange, attendanceData, payrollData);
  applyDashboardRange(root, 'payroll', payrollRange, attendanceData, payrollData);
  ['attendance', 'payroll'].forEach(kind => {
    const isOpen = openInterpretations.includes(kind);
    const insight = root.querySelector(`#${kind}-chart-insight`);
    const button = root.querySelector(`[data-toggle-chart-interpretation="${kind}"]`);
    if (insight) insight.hidden = !isOpen;
    if (button) {
      button.dataset.interpretationOpen = String(isOpen);
      button.setAttribute('aria-expanded', String(isOpen));
      button.textContent = isOpen ? 'Hide interpretation' : 'Show interpretation';
    }
  });

  root.querySelectorAll('[data-dashboard-range]').forEach(button => {
    button.onclick = () => {
      const [chartName, ...rangeParts] = button.dataset.dashboardRange.split('-');
      const range = rangeParts.join('-');
      applyDashboardRange(root, chartName, range, attendanceData, payrollData);
    };
  });
}
