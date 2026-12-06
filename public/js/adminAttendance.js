document.addEventListener('click', async event => {
  const button = event.target.closest('[data-employee-clock]');
  if (!button || button.disabled) return;
  const employeeId = button.dataset.id;
  const action = button.dataset.action;
  const message = document.getElementById('employee-clock-message');
  const row = button.closest('[data-employee-row]');
  const buttonLabel = button.textContent;
  button.disabled = true;
  button.textContent = 'Please wait...';
  button.dataset.saving = 'true';
  if (message) message.textContent = 'Saving attendance record…';
  try {
    const response = await fetch(`${window.employeeAttendanceUrl}/${employeeId}/attendance`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action })
    });
    const result = await readUserResponse(response, 'We could not save this attendance record. Please try again.');
    if (!response.ok) throw new Error(result.message || 'Could not save attendance.');
    if (message) message.textContent = userFacingError(result.message, 'The attendance record was saved.');
    if (row) {
      const cell = row.querySelector(action === 'time_in' ? '[data-time-in]' : '[data-time-out]');
      if (cell) cell.textContent = result.time;
    }
    if (typeof loadAdminModule === 'function') loadAdminModule('employees');
  } catch (error) {
    if (message) message.textContent = userFacingError(error, 'We could not save this attendance record. Please try again.');
    delete button.dataset.saving;
    button.disabled = false;
    button.textContent = buttonLabel;
  } finally {
    delete button.dataset.saving;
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
    if (button.dataset.saving === 'true') return;
    if (button.dataset.action === 'time_in') {
      button.disabled = Boolean(timeIn && timeIn !== '—') || clock < '07:00' || clock >= '19:00';
    }
    if (button.dataset.action === 'time_out') {
      button.disabled = !timeIn || timeIn === '—' || Boolean(timeOut && timeOut !== '—') || clock >= '19:00';
    }
  });
}
updateClockButtonWindows();
setInterval(updateClockButtonWindows, 1000);
