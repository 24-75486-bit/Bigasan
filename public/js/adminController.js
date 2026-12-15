const adminModuleNames = {
  overview: 'dashboard',
  employees: 'employees',
  attendance: 'attendance',
  products: 'products',
  applicants: 'applicants',
  salary: 'salary',
  reports: 'reports',
  settings: 'settings'
};

let adminModuleLoadId = 0;
let currentAdminModule = 'dashboard';

function canRefreshAdminModule(target) {
  if (!target || target.querySelector('dialog[open]')) return false;
  if (Number(target.dataset.refreshHoldUntil || 0) > Date.now()) return false;
  const active = document.activeElement;
  return !(active && target.contains(active) && active.matches('input, textarea, select, [contenteditable="true"]'));
}

function syncPendingApplicantBadge(target, moduleName) {
  let count = null;
  if (moduleName === 'applicants') {
    count = target.querySelectorAll('[data-applicant-status-label].status-for_review').length;
  } else if (moduleName === 'dashboard') {
    const label = [...target.querySelectorAll('.stat-card small')].find(item => item.textContent.toLowerCase().includes('pending applicants'));
    const value = label?.closest('.stat-card')?.querySelector('strong')?.textContent;
    if (value !== undefined) count = Number.parseInt(value.replace(/[^0-9]/g, ''), 10) || 0;
  }
  if (count !== null) {
    const badge = document.querySelector('[data-admin="applicants"] .badge');
    if (badge) badge.textContent = String(count);
  }
}

document.addEventListener('input', event => {
  const target = event.target.closest('#admin-module-content');
  if (target) target.dataset.refreshHoldUntil = String(Date.now() + 30000);
});
document.addEventListener('change', event => {
  const target = event.target.closest('#admin-module-content');
  if (target) target.dataset.refreshHoldUntil = String(Date.now() + 30000);
});
document.addEventListener('click', event => {
  const target = event.target.closest('#admin-module-content');
  if (!target) return;
  if (event.target.closest('[data-attendance-date], [data-attendance-month-shift]')) {
    target.dataset.refreshHoldUntil = String(Date.now() + 15000);
  }
  if (event.target.closest('[data-dashboard-range], [data-toggle-chart-interpretation]')) {
    target.dataset.refreshHoldUntil = String(Date.now() + 20000);
    target.dataset.interactionRevision = String(Number(target.dataset.interactionRevision || 0) + 1);
  }
});

async function loadAdminModule(name, updateRoute = true, { silent = false } = {}) {
  const moduleName = adminModuleNames[name] || 'dashboard';
  const target = document.getElementById('admin-module-content');
  const heading = document.getElementById('admin-heading');
  if (!target || !heading) return;
  currentAdminModule = moduleName;
  if (silent && (!canRefreshAdminModule(target) || target.dataset.autoRefreshBusy === 'true')) return;

  if (updateRoute && typeof setViewRoute === 'function') setViewRoute(`admin/${moduleName}`);

  heading.textContent = moduleName === 'salary' ? 'Payroll & Salary' : moduleName[0].toUpperCase() + moduleName.slice(1);
  const loadId = ++adminModuleLoadId;
  const interactionRevision = target.dataset.interactionRevision || '0';
  const searchValues = silent ? [...target.querySelectorAll('[data-table-search]')].map(input => input.value) : [];
  const tableScrollPositions = silent
    ? [...target.querySelectorAll('.table-wrap')].map(table => ({ left: table.scrollLeft, top: table.scrollTop }))
    : [];
  const attendancePanel = silent && moduleName === 'attendance' ? target.querySelector('.admin-attendance-calendar-panel') : null;
  const dashboardRanges = silent && ['dashboard', 'reports'].includes(moduleName)
    ? [...target.querySelectorAll('[data-dashboard-range].active')].map(button => button.dataset.dashboardRange)
    : [];
  const openDashboardInterpretations = silent && ['dashboard', 'reports'].includes(moduleName)
    ? [...target.querySelectorAll('[data-toggle-chart-interpretation][data-interpretation-open="true"]')].map(button => button.dataset.toggleChartInterpretation)
    : [];
  const attendanceMonth = attendancePanel?.dataset.attendanceMonth || '';
  const selectedDate = attendancePanel?.querySelector('[data-attendance-date].selected')?.dataset.attendanceDate || '';
  if (silent) target.dataset.autoRefreshBusy = 'true';
  else {
    delete target.dataset.autoRefreshBusy;
    target.setAttribute('aria-busy', 'true');
    target.innerHTML = `<div class="module-loading" role="status"><span class="module-loading-spinner" aria-hidden="true"></span><span>Loading ${heading.textContent}...</span></div>`;
  }

  try {
    const query = moduleName === 'attendance' && attendanceMonth ? `?month=${encodeURIComponent(attendanceMonth)}` : '';
    const response = await fetch(`${window.adminViewsUrl}/${moduleName}${query}`, { cache: 'no-store' });
    if (!response.ok) throw new Error('Unable to load this section.');
    const html = await response.text();
    if (loadId !== adminModuleLoadId) return;
    if (silent && interactionRevision !== (target.dataset.interactionRevision || '0')) return;
    let shouldReplace = !silent || html !== target.innerHTML;
    if (silent && ['dashboard', 'reports'].includes(moduleName)) {
      const incoming = document.createElement('div');
      incoming.innerHTML = html;
      const currentSignature = target.querySelector('[data-dashboard-signature], [data-report-signature]')?.getAttribute('data-dashboard-signature')
        || target.querySelector('[data-report-signature]')?.getAttribute('data-report-signature');
      const incomingSignature = incoming.querySelector('[data-dashboard-signature], [data-report-signature]')?.getAttribute('data-dashboard-signature')
        || incoming.querySelector('[data-report-signature]')?.getAttribute('data-report-signature');
      if (currentSignature && incomingSignature) shouldReplace = currentSignature !== incomingSignature;
    }
    let contentReplaced = false;
    // Avoid replacing identical markup on the 10-second live refresh; when
    // data did change, preserve each table's current scroll position.
    if (shouldReplace) {
      if (silent && ['dashboard', 'reports'].includes(moduleName)) {
        dashboardRanges.splice(0, dashboardRanges.length, ...[...target.querySelectorAll('[data-dashboard-range].active')].map(button => button.dataset.dashboardRange));
        openDashboardInterpretations.splice(0, openDashboardInterpretations.length, ...[...target.querySelectorAll('[data-toggle-chart-interpretation][data-interpretation-open="true"]')].map(button => button.dataset.toggleChartInterpretation));
      }
      target.innerHTML = html;
      contentReplaced = true;
      if (silent) {
        target.querySelectorAll('.table-wrap').forEach((table, index) => {
          const position = tableScrollPositions[index];
          if (position) {
            table.scrollLeft = position.left;
            table.scrollTop = position.top;
          }
        });
      }
    }
    syncPendingApplicantBadge(target, moduleName);
    if (silent) {
      target.querySelectorAll('[data-table-search]').forEach((input, index) => {
        input.value = searchValues[index] || '';
        if (input.value) input.dispatchEvent(new Event('input', { bubbles: true }));
      });
      if (moduleName === 'attendance' && selectedDate && typeof showAttendanceDate === 'function') {
        const panel = target.querySelector('.admin-attendance-calendar-panel');
        if (panel?.querySelector(`[data-attendance-date="${CSS.escape(selectedDate)}"]`)) showAttendanceDate(panel, selectedDate);
      }
    }
    if (contentReplaced && ['dashboard', 'reports'].includes(moduleName) && typeof renderAdminDashboardCharts === 'function') renderAdminDashboardCharts(target, dashboardRanges, openDashboardInterpretations);
  } catch (error) {
    if (loadId === adminModuleLoadId) target.innerHTML = '<section class="panel"><p>We could not load this section. Please refresh the page and try again.</p></section>';
  } finally {
    if (loadId === adminModuleLoadId) target.removeAttribute('aria-busy');
    if (loadId === adminModuleLoadId) delete target.dataset.autoRefreshBusy;
  }
}

setInterval(() => {
  if (document.visibilityState !== 'visible' || !document.querySelector('#admin-page.page.active')) return;
  loadAdminModule(currentAdminModule, false, { silent: true });
}, 10000);


