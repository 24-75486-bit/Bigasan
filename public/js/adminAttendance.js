document.addEventListener('click', async event => {
  const button = event.target.closest('[data-employee-clock]');
  if (!button || button.disabled) return;
  const employeeId = button.dataset.id;
  const action = button.dataset.action;
  const message = document.getElementById('employee-clock-message');
  const row = button.closest('[data-employee-row]');
  button.disabled = true;
  if (message) message.textContent = 'Saving attendance record…';
  try {
    const response = await fetch(`${window.employeeAttendanceUrl}/${employeeId}/attendance`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action })
    });
    const result = await response.json();
    if (!response.ok) throw new Error(result.message || 'Could not save attendance.');
    if (message) message.textContent = result.message;
    if (row) {
      const cell = row.querySelector(action === 'time_in' ? '[data-time-in]' : '[data-time-out]');
      if (cell) cell.textContent = result.time;
    }
    if (typeof loadAdminModule === 'function') loadAdminModule('employees');
  } catch (error) {
    if (message) message.textContent = error.message;
    button.disabled = false;
  }
});

function updateClockButtonWindows() {
  const parts = new Intl.DateTimeFormat('en-GB', {
    timeZone: 'Asia/Manila', hour: '2-digit', minute: '2-digit', hourCycle: 'h23'
  }).formatToParts(new Date());
  const clock = `${parts.find(part => part.type === 'hour').value}:${parts.find(part => part.type === 'minute').value}`;
  document.querySelectorAll('[data-employee-clock]').forEach(button => {
    const row = button.closest('[data-employee-row]');
    const timeIn = row?.querySelector('[data-time-in]')?.textContent.trim();
    const timeOut = row?.querySelector('[data-time-out]')?.textContent.trim();
    if (button.dataset.action === 'time_in' && (timeIn === '—' || !timeIn)) {
      button.disabled = clock < '07:00' || clock >= '19:00';
    }
    if (button.dataset.action === 'time_out' && timeIn && timeIn !== '—' && (!timeOut || timeOut === '—')) {
      button.disabled = clock < '19:00';
    }
  });
}
setInterval(updateClockButtonWindows, 30000);
