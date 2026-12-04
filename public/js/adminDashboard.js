function readDashboardSeries(id) {
  const node = document.getElementById(id);
  if (!node) return [];
  try { return JSON.parse(node.textContent) || []; } catch { return []; }
}

function formatDashboardPeso(value) {
  return `₱${Number(value || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}

function drawDashboardChart(container, series, kind) {
  if (!container) return;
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
  const maxValue = Math.max(1, ...series.map(item => isPayroll ? Number(item.gross) : Math.max(Number(item.present), Number(item.absent))));
  let columnIndex = 0;
  for (const item of series) {
    const group = document.createElement('button');
    group.type = 'button';
    group.className = 'dashboard-chart-column';
    group.dataset.chartPoint = JSON.stringify(item);
    group.dataset.chartKind = kind;
    group.setAttribute('aria-label', isPayroll
      ? `${item.label}: gross ${formatDashboardPeso(item.gross)}, deductions ${formatDashboardPeso(item.deductions)}, net ${formatDashboardPeso(item.net)}`
      : `${item.date}: ${item.present} present and ${item.absent} absent`);
    group.title = group.getAttribute('aria-label');

    const bars = document.createElement('span');
    bars.className = 'dashboard-chart-bars';
    const values = isPayroll
      ? [{ value: Number(item.gross), className: 'gross-bar' }, { value: Number(item.net), className: 'net-bar' }]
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
    const detail = document.getElementById(`${kind}-chart-detail`);
    if (!detail) return;
    detail.textContent = isPayroll
      ? `${item.label}: gross ${formatDashboardPeso(item.gross)} − advance deductions ${formatDashboardPeso(item.deductions)} = net ${formatDashboardPeso(item.net)}.`
      : `${item.date}: ${item.present} present, ${item.absent} absent.`;
    container.querySelectorAll('.dashboard-chart-column').forEach(column => column.classList.toggle('selected', column === group));
  };
}

function renderAdminDashboardCharts(root = document) {
  const attendanceData = {
    week: readDashboardSeries('attendance-week-data'),
    month: readDashboardSeries('attendance-month-data')
  };
  const payrollData = {
    month: readDashboardSeries('payroll-month-data'),
    'six-months': readDashboardSeries('payroll-six-months-data')
  };
  drawDashboardChart(root.querySelector('#attendance-chart'), attendanceData.week, 'attendance');
  drawDashboardChart(root.querySelector('#payroll-chart'), payrollData.month, 'payroll');

  root.querySelectorAll('[data-dashboard-range]').forEach(button => {
    button.addEventListener('click', () => {
      const [chartName, ...rangeParts] = button.dataset.dashboardRange.split('-');
      const range = rangeParts.join('-');
      const group = button.closest('.dashboard-chart-filters');
      group?.querySelectorAll('[data-dashboard-range]').forEach(option => option.classList.toggle('active', option === button));
      if (chartName === 'attendance') {
        const selected = range === 'month' ? attendanceData.month : attendanceData.week;
        drawDashboardChart(root.querySelector('#attendance-chart'), selected, 'attendance');
        const subtitle = root.querySelector('#attendance-chart-subtitle');
        if (subtitle) subtitle.textContent = range === 'month' ? 'Attendance grouped by week this month' : 'Present and absent employee-days over the last 7 days';
      } else if (chartName === 'payroll') {
        const selected = range === 'six-months' ? payrollData['six-months'] : payrollData.month;
        drawDashboardChart(root.querySelector('#payroll-chart'), selected, 'payroll');
        const subtitle = root.querySelector('#payroll-chart-subtitle');
        if (subtitle) subtitle.textContent = range === 'six-months' ? 'Monthly computed pay for the last 6 months' : 'Computed pay grouped by week this month';
      }
    });
  });
}
