function readAttendanceCalendar(root) {
  const source = root.querySelector('#attendance-calendar-data');
  if (!source) return {};
  try { return JSON.parse(source.textContent) || {}; } catch { return {}; }
}

function showAttendanceDate(root, date, focusCalendarButton = false) {
  const records = readAttendanceCalendar(root);
  const day = records[date];
  if (!day) return;

  root.querySelectorAll('[data-attendance-date]').forEach(button => {
    const selected = button.dataset.attendanceDate === date;
    button.classList.toggle('selected', selected);
    button.setAttribute('aria-pressed', String(selected));
    if (selected && focusCalendarButton) button.focus();
  });

  const dateHeading = root.querySelector('#attendance-selected-date');
  const summary = root.querySelector('#attendance-selected-summary');
  if (dateHeading) {
    const parsedDate = new Date(`${date}T12:00:00`);
    dateHeading.textContent = new Intl.DateTimeFormat('en-PH', {
      weekday: 'long', month: 'long', day: 'numeric', year: 'numeric', timeZone: 'Asia/Manila'
    }).format(parsedDate);
  }
  const present = day.rows.filter(row => row.status === 'present').length;
  const absent = day.rows.filter(row => row.status === 'absent').length;
  const noRecord = day.rows.filter(row => ['no-record', 'not-recorded'].includes(row.status)).length;
  if (summary) summary.textContent = `${present} present | ${absent} absent | ${noRecord} no record`;

  const body = root.querySelector('#attendance-daily-table tbody');
  if (!body) return;
  body.replaceChildren();
  if (!day.rows.length) {
    const row = document.createElement('tr');
    const cell = document.createElement('td');
    cell.colSpan = 7;
    cell.className = 'applicant-empty';
    cell.textContent = 'No staff were scheduled or recorded for this date.';
    row.append(cell);
    body.append(row);
  } else {
    for (const record of day.rows) {
      const row = document.createElement('tr');
      const values = [
        record.name,
        record.position,
        record.timeIn || '\u2014',
        record.timeOut || '\u2014',
        `${Number(record.hours).toFixed(2)} hrs`,
        `\u20b1${Number(record.pay).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`
      ];
      for (const value of values) {
        const cell = document.createElement('td');
        cell.textContent = value;
        row.append(cell);
      }
      const statusCell = document.createElement('td');
      const status = document.createElement('span');
      status.className = `attendance-status status-${record.status}`;
      status.textContent = record.status === 'no-record' ? 'No record' : (record.status === 'not-recorded' ? 'Not recorded' : record.status[0].toUpperCase() + record.status.slice(1));
      statusCell.append(status);
      row.append(statusCell);
      body.append(row);
    }
  }

  const search = root.querySelector('[data-table-search]');
  if (search) search.dispatchEvent(new Event('input', { bubbles: true }));
}

document.addEventListener('click', async event => {
  const dateButton = event.target.closest('[data-attendance-date]');
  if (dateButton) {
    const module = dateButton.closest('.admin-attendance-calendar-panel');
    if (module) showAttendanceDate(module, dateButton.dataset.attendanceDate);
    return;
  }

  const monthButton = event.target.closest('[data-attendance-month-shift]');
  if (!monthButton) return;
  const module = monthButton.closest('.admin-attendance-calendar-panel');
  const target = document.getElementById('admin-module-content');
  const month = module?.dataset.attendanceMonth;
  if (!month || !target) return;

  const [year, monthNumber] = month.split('-').map(Number);
  const shiftedMonth = new Date(Date.UTC(year, monthNumber - 1 + Number(monthButton.dataset.attendanceMonthShift), 1));
  const nextMonth = shiftedMonth.toISOString().slice(0, 7);
  target.setAttribute('aria-busy', 'true');
  try {
    const response = await fetch(`${window.adminViewsUrl}/attendance?month=${encodeURIComponent(nextMonth)}`);
    if (!response.ok) throw new Error('Could not load attendance for that month.');
    target.innerHTML = await response.text();
  } catch (error) {
    const message = module.querySelector('[data-attendance-load-error]');
    if (message) message.textContent = userFacingError(error, 'We could not load that month. Please try again.');
  } finally {
    target.removeAttribute('aria-busy');
  }
});
