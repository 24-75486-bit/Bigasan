(() => {
  const nativeFetch = window.fetch.bind(window);
  let pendingActions = 0;
  let showTimer = null;
  let hideTimer = null;
  let popupShownAt = 0;

  const revealPopup = (messageText) => {
    const popup = document.getElementById('request-loading');
    if (!popup) return;
    if (!popup.classList.contains('is-visible')) popupShownAt = Date.now();
    if (messageText) {
      const message = document.getElementById('request-loading-message');
      if (message) message.textContent = messageText;
    }
    popup.setAttribute('aria-hidden', 'false');
    popup.classList.add('is-visible');
  };
  window.showRequestLoading = revealPopup;

  window.fetch = (...args) => {
    const request = args[0];
    const method = String(args[1]?.method || request?.method || 'GET').toUpperCase();
    if (['GET', 'HEAD', 'OPTIONS'].includes(method)) return nativeFetch(...args);

    const url = typeof request === 'string' ? request : request?.url || '';
    const message = document.getElementById('request-loading-message');
    if (message) {
      if (url.includes('/auth/login')) message.textContent = 'Signing you in...';
      else if (url.includes('/password-reset/request')) message.textContent = 'Sending the reset code...';
      else if (url.includes('/password-reset/verify')) message.textContent = 'Checking the reset code...';
      else if (url.includes('/password-reset/complete')) message.textContent = 'Updating your password...';
      else if (url.includes('/auth/logout')) message.textContent = 'Signing you out...';
      else message.textContent = 'Processing your request...';
    }

    pendingActions += 1;
    window.clearTimeout(hideTimer);
    if (pendingActions === 1) {
      showTimer = window.setTimeout(() => {
        if (!pendingActions) return;
        revealPopup();
      }, 180);
    }

    return nativeFetch(...args).finally(() => {
      pendingActions = Math.max(0, pendingActions - 1);
      if (pendingActions) return;
      window.clearTimeout(showTimer);
      const popup = document.getElementById('request-loading');
      if (!popup?.classList.contains('is-visible')) return;
      const remaining = Math.max(0, 5000 - (Date.now() - popupShownAt));
      hideTimer = window.setTimeout(() => {
        if (pendingActions) return;
        popup.classList.remove('is-visible');
        popup.setAttribute('aria-hidden', 'true');
        popupShownAt = 0;
      }, remaining);
    });
  };
})();

const staffModuleLabels = {
  overview: ['Dashboard', 'Your personal overview and latest activity.'],
  transactions: ['Transactions', 'Review your salary payments, bonuses, and deductions.'],
  attendance: ['My Attendance', 'Review your attendance calendar and recent time records.'],
  salary: ['Salary & Requests', 'Review your salary details and request status.'],
  settings: ['Settings', 'View your account details and security options.']
};
let staffModuleLoadId = 0;
let currentStaffModule = 'overview';

function canRefreshStaffModule(target) {
  if (!target || target.querySelector('dialog[open]')) return false;
  if (Number(target.dataset.refreshHoldUntil || 0) > Date.now()) return false;
  const active = document.activeElement;
  return !(active && target.contains(active) && active.matches('input, textarea, select, [contenteditable="true"]'));
}

document.addEventListener('input', event => {
  const target = event.target.closest('#staff-module-content');
  if (target) target.dataset.refreshHoldUntil = String(Date.now() + 30000);
});
document.addEventListener('change', event => {
  const target = event.target.closest('#staff-module-content');
  if (target) target.dataset.refreshHoldUntil = String(Date.now() + 30000);
});

function showLoginWelcome(role, name) {
  const dialog = document.getElementById('welcome-dialog');
  if (!dialog || dialog.open) return;
  document.getElementById('welcome-role').textContent = role === 'admin' ? 'ADMIN PORTAL' : 'STAFF PORTAL';
  document.getElementById('welcome-name').textContent = name || (role === 'admin' ? 'Admin' : 'Staff member');
  dialog.showModal();
}

async function loadStaffModule(name, updateRoute = true, { silent = false } = {}) {
  const moduleName = Object.prototype.hasOwnProperty.call(staffModuleLabels, name) ? name : 'overview';
  const target = document.getElementById('staff-module-content');
  if (!target) return;
  currentStaffModule = moduleName;
  if (updateRoute && typeof setViewRoute === 'function') setViewRoute(`staff/${moduleName}`);
  if (silent && (!canRefreshStaffModule(target) || target.dataset.autoRefreshBusy === 'true')) return;
  const [title, description] = staffModuleLabels[moduleName];
  const staffName = window.activeStaffProfile?.name;
  document.getElementById('staff-heading').textContent = moduleName === 'overview' && staffName ? `Welcome, ${staffName}` : title;
  document.getElementById('staff-description').textContent = description;
  const loadId = ++staffModuleLoadId;
  if (silent) target.dataset.autoRefreshBusy = 'true';
  else {
    delete target.dataset.autoRefreshBusy;
    target.setAttribute('aria-busy', 'true');
    target.innerHTML = `<div class="module-loading" role="status"><span class="module-loading-spinner" aria-hidden="true"></span><span>Loading ${title}...</span></div>`;
  }
  try {
    const response = await fetch(`${window.staffViewsUrl}/${moduleName}`, { cache: 'no-store' });
    if (!response.ok) throw new Error('Unable to load this section.');
    const html = await response.text();
    if (loadId !== staffModuleLoadId) return;
    target.innerHTML = html;
    if (moduleName === 'overview' || moduleName === 'attendance') drawCalendar();
    if (moduleName === 'overview') window.renderStaffDashboardCharts?.(target);
  } catch (error) {
    if (loadId === staffModuleLoadId) target.innerHTML = '<section class="panel"><p>We could not load this section. Please refresh the page and try again.</p></section>';
  } finally {
    if (loadId === staffModuleLoadId) target.removeAttribute('aria-busy');
    if (loadId === staffModuleLoadId) delete target.dataset.autoRefreshBusy;
  }
}

setInterval(() => {
  if (document.visibilityState !== 'visible' || !document.querySelector('#staff-page.page.active')) return;
  loadStaffModule(currentStaffModule, false, { silent: true });
}, 10000);

function setViewRoute(route, replace = false) {
  const hash = `#${route}`;
  if (window.location.hash === hash) return;
  const method = replace ? 'replaceState' : 'pushState';
  history[method](null, '', hash);
}

function showPage(name, updateRoute = true, loadDefaultModule = true) {
  const view = document.querySelector(`[data-view="${name}"]`); if (!view) return;
  if (updateRoute) {
    const routes = { home: 'home', login: 'login', products: 'products', admin: 'admin/dashboard', staff: 'staff/overview', 'password-setup': 'password-setup' };
    if (routes[name]) setViewRoute(routes[name]);
  }
  document.body.classList.toggle('portal-view', name === 'staff' || name === 'admin');
  document.body.classList.toggle('home-view', name === 'home');
  if (name !== 'home' && document.body.classList.contains('chat-open')) closeChat();
  document.body.classList.remove('sidebar-collapsed');
  document.querySelectorAll('.sidebar-toggle').forEach(button => {
    button.setAttribute('aria-expanded', 'true');
    button.setAttribute('aria-label', 'Hide sidebar');
    button.textContent = '‹';
  });
  document.querySelectorAll('.page').forEach(p => p.classList.toggle('active', p === view));
  document.documentElement.classList.remove('route-restoring');
  document.querySelectorAll('.nav-link').forEach(a => a.classList.toggle('active', a.dataset.page === name));
  document.querySelector('.top-nav').classList.remove('open'); document.querySelector('.menu-toggle').setAttribute('aria-expanded', 'false');
  if (name === 'home') window.refreshHomepageStats?.();
  if (name === 'admin' && loadDefaultModule) loadAdminModule('overview', updateRoute);
  if (name === 'staff' && loadDefaultModule) loadStaffModule('overview', updateRoute);
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

async function restoreViewFromLocation() {
  const route = window.location.hash.replace(/^#/, '');
  if (!route || route === 'home') { showPage('home', false); return; }
  if (route === 'apply') {
    showPage('home', false);
    document.getElementById('apply')?.scrollIntoView({ behavior: 'auto' });
    return;
  }
  if (route === 'products') { showPage('products', false); return; }
  if (route === 'login') { showPage('login', false); return; }

  const adminMatch = route.match(/^admin\/(dashboard|employees|attendance|products|applicants|salary|reports|settings)$/);
  const staffMatch = route.match(/^staff\/(overview|transactions|attendance|salary|settings)$/);
  const wantsPasswordSetup = route === 'password-setup';
  if (!adminMatch && !staffMatch && !wantsPasswordSetup) { showPage('home', false); return; }

  try {
    const response = await fetch(window.authSessionUrl, { headers: { 'Accept': 'application/json' } });
    const sessionData = await readUserResponse(response, 'Your session has expired. Please sign in again.');
    if (!response.ok) throw new Error(sessionData.message || 'Your session has expired. Sign in again.');
    if (sessionData.role === 'staff' && sessionData.profile) {
      window.activeStaffProfile = sessionData.profile;
      const avatar = document.querySelector('#staff-page .portal-heading .avatar');
      if (avatar) avatar.textContent = sessionData.profile.name.trim().split(/\s+/).slice(0, 2).map(part => part[0]).join('').toUpperCase();
    }
    if (sessionData.needsPasswordSetup) {
      if (!sessionData.profile) throw new Error('Staff profile is not available. Contact the administrator.');
      window.onboardingProfile = sessionData.profile;
      document.getElementById('onboarding-name').textContent = sessionData.profile.name;
      document.getElementById('onboarding-email').textContent = sessionData.profile.email;
      document.getElementById('onboarding-address').textContent = sessionData.profile.address || 'Not provided';
      document.getElementById('onboarding-position').textContent = sessionData.profile.position;
      const photo = document.getElementById('onboarding-photo');
      photo.hidden = !sessionData.profile.photo;
      if (sessionData.profile.photo) photo.src = sessionData.profile.photo;
      showPage('password-setup', route !== 'password-setup');
      return;
    }
    if (wantsPasswordSetup) { showPage(sessionData.role, true); return; }
    if (adminMatch && sessionData.role === 'admin') {
      showPage('admin', false, false);
      await loadAdminModule(adminMatch[1], false);
      const selectedAdmin = adminMatch[1] === 'dashboard' ? 'overview' : adminMatch[1];
      document.querySelectorAll('[data-admin].side-link').forEach(button => button.classList.toggle('selected', button.dataset.admin === selectedAdmin));
      return;
    }
    if (staffMatch && sessionData.role === 'staff') {
      showPage('staff', false, false);
      await loadStaffModule(staffMatch[1], false);
      document.querySelectorAll('[data-staff].side-link').forEach(button => button.classList.toggle('selected', button.dataset.staff === staffMatch[1]));
      return;
    }
    throw new Error('You do not have access to that section. Sign in with the correct account.');
  } catch (error) {
    showPage('login', true);
    document.getElementById('login-error').textContent = userFacingError(error, 'Your session has expired. Please sign in again.');
  }
}
function openLogin() { document.getElementById('login-error').textContent = ''; document.getElementById('login-form').reset(); showPage('login'); }
document.addEventListener('click', e => {
  if (e.target.closest('[data-close-welcome]')) {
    document.getElementById('welcome-dialog')?.close();
    return;
  }
  const repaymentReceipt = e.target.closest('[data-view-repayment-receipt]');
  if (repaymentReceipt) {
    document.getElementById('staff-receipt-number').textContent = repaymentReceipt.dataset.number;
    document.getElementById('staff-receipt-amount').textContent = `₱${Number(repaymentReceipt.dataset.amount).toLocaleString('en-PH', { minimumFractionDigits: 2 })}`;
    document.getElementById('staff-receipt-before').textContent = `₱${Number(repaymentReceipt.dataset.before).toLocaleString('en-PH', { minimumFractionDigits: 2 })}`;
    document.getElementById('staff-receipt-after').textContent = `₱${Number(repaymentReceipt.dataset.after).toLocaleString('en-PH', { minimumFractionDigits: 2 })}`;
    document.getElementById('staff-receipt-period').textContent = repaymentReceipt.dataset.period;
    document.getElementById('staff-receipt-date').textContent = repaymentReceipt.dataset.date;
    document.getElementById('staff-repayment-receipt-dialog').showModal();
    return;
  }
  if (e.target.closest('[data-close-staff-receipt]')) {
    document.getElementById('staff-repayment-receipt-dialog')?.close();
    return;
  }
  const calendarButton = e.target.closest('[data-calendar-month]'); if (calendarButton) { shownMonth += Number(calendarButton.dataset.calendarMonth); if (shownMonth < 0) { shownMonth = 11; shownYear--; } if (shownMonth > 11) { shownMonth = 0; shownYear++; } drawCalendar(); return; }
  const sidebarToggle = e.target.closest('.sidebar-toggle'); if (sidebarToggle) {
    const collapsed = document.body.classList.toggle('sidebar-collapsed');
    document.querySelectorAll('.sidebar-toggle').forEach(button => {
      button.setAttribute('aria-expanded', String(!collapsed));
      button.setAttribute('aria-label', collapsed ? 'Show sidebar' : 'Hide sidebar');
      button.textContent = collapsed ? '›' : '‹';
    });
    return;
  }
  const login = e.target.closest('[data-login]'); if (login) { openLogin(); return; }
  const applyLink = e.target.closest('a[href="#apply"]'); if (applyLink) { e.preventDefault(); showPage('home'); history.replaceState(null, '', '#apply'); setTimeout(() => document.getElementById('apply').scrollIntoView({ behavior: 'smooth' }), 0); return; }
  const apply = e.target.closest('[data-apply-start]'); if (apply) { e.preventDefault(); startJobApplication(); return; }
  const logout = e.target.closest('[data-logout]'); if (logout) {
    e.preventDefault();
    document.getElementById('logout-confirm-message').textContent = '';
    document.getElementById('logout-confirm-dialog').showModal();
    return;
  }
  if (e.target.closest('#logout-confirm-no')) { document.getElementById('logout-confirm-dialog').close(); return; }
  if (e.target.closest('#logout-confirm-yes')) {
    const button = document.getElementById('logout-confirm-yes');
    const message = document.getElementById('logout-confirm-message');
    const dialog = document.getElementById('logout-confirm-dialog');
    const buttonLabel = button.textContent;
    button.disabled = true;
    button.textContent = 'Signing out...';
    message.textContent = 'Signing you out...';
    dialog.close();
    window.showRequestLoading?.('Signing you out...');
    fetch(window.authLogoutUrl, { method: 'POST' }).then(response => {
      if (!response.ok) throw new Error('Could not log out. Please try again.');
      showPage('home');
    }).catch(error => {
      message.textContent = userFacingError(error, 'We could not sign you out. Please try again.');
      dialog.showModal();
    }).finally(() => { button.disabled = false; button.textContent = buttonLabel; });
    return;
  }
  const settingsPassword = e.target.closest('[data-settings-password-reset]');
  if (settingsPassword) {
    document.getElementById('forgot-password-open').click();
    const emailInput = document.getElementById('reset-email');
    emailInput.value = settingsPassword.dataset.settingsPasswordReset;
    emailInput.readOnly = true;
    return;
  }
  const page = e.target.closest('[data-page]'); if (page) { e.preventDefault(); showPage(page.dataset.page); return; }
  const filter = e.target.closest('[data-filter]'); if (filter) { document.querySelectorAll('.filter').forEach(f => f.classList.toggle('active', f === filter)); renderProducts('all-products', filter.dataset.filter === 'All' ? products : products.filter(p => (p.category || p.type) === filter.dataset.filter)); return; }
  const staff = e.target.closest('[data-staff]'); if (staff) { e.preventDefault(); document.querySelectorAll('[data-staff].side-link').forEach(x => x.classList.toggle('selected', x.dataset.staff === staff.dataset.staff)); loadStaffModule(staff.dataset.staff); return; }
  const admin = e.target.closest('[data-admin]'); if (admin) { e.preventDefault(); document.querySelectorAll('[data-admin].side-link').forEach(x => x.classList.toggle('selected', x === admin)); loadAdminModule(admin.dataset.admin); return; }
  const quick = e.target.closest('.quick-question'); if (quick) { sendChat(quick.textContent); return; }
});
const menu = document.querySelector('.menu-toggle'); menu.addEventListener('click', () => { const nav = document.querySelector('.top-nav'), open = nav.classList.toggle('open'); menu.setAttribute('aria-expanded', String(open)); });
document.getElementById('login-form').addEventListener('submit', async e => {
  e.preventDefault();
  const email = document.getElementById('login-email').value.trim().toLowerCase();
  const password = document.getElementById('login-password').value;
  if (!email || !password) return;
  const submitButton = e.currentTarget.querySelector('[type="submit"]');
  const submitLabel = submitButton.textContent;
  submitButton.disabled = true;
  submitButton.textContent = 'Signing in...';
  window.showRequestLoading?.('Signing you in...');
  const loginStartedAt = Date.now();

  try {
    const response = await fetch(window.authLoginUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ email, password })
    });
    const responseText = await response.text();
    let result;
    try {
      result = responseText ? JSON.parse(responseText) : null;
    } catch {
      result = null;
    }
    if (!result || typeof result !== 'object') throw new Error('We could not sign you in right now. Please try again.');
    if (!response.ok) throw new Error(result.message || 'We could not sign you in. Check your email and password.');
    if (!result.role) throw new Error('We could not verify your account. Please refresh the page and try again.');
    if (result.role === 'admin') {
      const remainingLoadingTime = Math.max(0, 5000 - (Date.now() - loginStartedAt));
      if (remainingLoadingTime) await new Promise(resolve => window.setTimeout(resolve, remainingLoadingTime));
    }
    document.getElementById('login-error').textContent = '';
    if (result.role === 'staff' && result.profile) {
      window.activeStaffProfile = result.profile;
      const initials = result.profile.name.trim().split(/\s+/).slice(0, 2).map(part => part[0]).join('').toUpperCase();
      document.querySelector('#staff-page .portal-heading .avatar').textContent = initials;
    }
    if (result.needsPasswordSetup) {
      window.onboardingProfile = result.profile;
      document.getElementById('onboarding-name').textContent = result.profile.name;
      document.getElementById('onboarding-email').textContent = result.profile.email;
      document.getElementById('onboarding-address').textContent = result.profile.address || 'Not provided';
      document.getElementById('onboarding-position').textContent = result.profile.position;
      const photo = document.getElementById('onboarding-photo');
      photo.hidden = !result.profile.photo;
      if (result.profile.photo) photo.src = result.profile.photo;
      window.activeStaffProfile = result.profile;
      document.getElementById('password-setup-form').reset();
      document.getElementById('password-setup-message').textContent = '';
      showPage('password-setup');
    } else {
      showPage(result.role);
      showLoginWelcome(result.role, result.profile?.name || result.name || email);
    }
  } catch (error) {
    document.getElementById('login-error').textContent = userFacingError(error, 'We could not sign you in. Please check your connection and try again.');
  } finally {
    submitButton.disabled = false;
    submitButton.textContent = submitLabel;
  }
});

const resetDialog = document.getElementById('forgot-password-dialog');
const resetMessage = document.getElementById('reset-flow-message');
let passwordResetEmail = '';
let passwordResetCode = '';

function showResetStep(step) {
  document.querySelectorAll('[id^="reset-step-"]').forEach(section => {
    section.hidden = section.id !== `reset-step-${step}`;
  });
}

function resetForgotPasswordFlow() {
  document.getElementById('reset-email-form').reset();
  document.getElementById('reset-code-form').reset();
  document.getElementById('reset-password-form').reset();
  resetDialog.querySelectorAll('.password-visibility-toggle').forEach(toggle => {
    const input = document.getElementById(toggle.dataset.target);
    input.type = 'password';
    toggle.setAttribute('aria-pressed', 'false');
    toggle.setAttribute('aria-label', input.id === 'reset-confirm-password' ? 'Show confirmation password' : 'Show new password');
    toggle.title = 'Show password';
  });
  document.getElementById('reset-email').readOnly = false;
  passwordResetEmail = '';
  passwordResetCode = '';
  resetMessage.textContent = '';
  showResetStep('email');
}

document.getElementById('forgot-password-open').addEventListener('click', () => {
  resetForgotPasswordFlow();
  const loginEmail = document.getElementById('login-email').value.trim();
  if (loginEmail) document.getElementById('reset-email').value = loginEmail;
  resetDialog.showModal();
});

resetDialog.addEventListener('click', event => {
  if (event.target.closest('[data-close-password-reset]')) resetDialog.close();
});
resetDialog.addEventListener('close', resetForgotPasswordFlow);

document.getElementById('reset-email-form').addEventListener('submit', event => {
  event.preventDefault();
  if (!event.currentTarget.reportValidity()) return;
  passwordResetEmail = document.getElementById('reset-email').value.trim().toLowerCase();
  document.getElementById('reset-confirm-email').textContent = passwordResetEmail;
  resetMessage.textContent = '';
  showResetStep('confirm');
});

document.getElementById('reset-confirm-no').addEventListener('click', () => {
  resetMessage.textContent = '';
  showResetStep('email');
  document.getElementById('reset-email').focus();
});

document.getElementById('reset-request-new-code').addEventListener('click', () => {
  resetMessage.textContent = '';
  showResetStep('email');
  document.getElementById('reset-email').focus();
});

document.getElementById('reset-confirm-yes').addEventListener('click', async event => {
  const button = event.currentTarget;
  const buttonLabel = button.textContent;
  button.disabled = true;
  button.textContent = 'Sending...';
  resetMessage.textContent = 'Sending the verification code...';
  resetMessage.textContent = 'Sending the code…';
  try {
    const response = await fetch(window.passwordResetRequestUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ email: passwordResetEmail })
    });
    const result = await readUserResponse(response, 'We could not send a reset code. Please try again.');
    if (!response.ok) throw new Error(result.message || 'Could not send the reset code.');
    showResetStep('code');
    resetMessage.textContent = 'If this email has an account, a reset code has been sent. Check your inbox and spam folder.';
    document.getElementById('reset-code').focus();
  } catch (error) {
    resetMessage.textContent = userFacingError(error, 'We could not send a reset code. Please try again.');
  } finally {
    button.disabled = false;
    button.textContent = buttonLabel;
  }
});

document.getElementById('reset-code-form').addEventListener('submit', async event => {
  event.preventDefault();
  const form = event.currentTarget;
  if (!form.reportValidity()) return;
  const code = document.getElementById('reset-code').value.trim();
  const button = form.querySelector('[type="submit"]');
  const buttonLabel = button.textContent;
  button.disabled = true;
  button.textContent = 'Checking...';
  resetMessage.textContent = 'Checking your code...';
  resetMessage.textContent = 'Checking your code…';
  try {
    const response = await fetch(window.passwordResetVerifyUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ email: passwordResetEmail, code })
    });
    const result = await readUserResponse(response, 'We could not verify that code. Please request a new one and try again.');
    if (!response.ok) throw new Error(result.message || 'Wrong code. Try again.');
    passwordResetCode = code;
    resetMessage.textContent = '';
    showResetStep('password');
    document.getElementById('reset-new-password').focus();
  } catch (error) {
    resetMessage.textContent = userFacingError(error, 'We could not verify that code. Please request a new one and try again.');
    document.getElementById('reset-code').focus();
  } finally {
    button.disabled = false;
    button.textContent = buttonLabel;
  }
});

document.getElementById('reset-password-form').addEventListener('submit', async event => {
  event.preventDefault();
  const form = event.currentTarget;
  if (!form.reportValidity()) return;
  const password = document.getElementById('reset-new-password').value;
  const confirmation = document.getElementById('reset-confirm-password').value;
  if (password !== confirmation) {
    resetMessage.textContent = 'The passwords do not match.';
    return;
  }
  const button = form.querySelector('[type="submit"]');
  const buttonLabel = button.textContent;
  button.disabled = true;
  button.textContent = 'Updating...';
  resetMessage.textContent = 'Updating your password...';
  resetMessage.textContent = 'Updating your password…';
  try {
    const response = await fetch(window.passwordResetCompleteUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ email: passwordResetEmail, code: passwordResetCode, password, confirmation })
    });
    const result = await readUserResponse(response, 'We could not change your password. Please try again.');
    if (!response.ok) {
      if (String(result.message || '').toLowerCase().includes('code')) showResetStep('code');
      throw new Error(result.message || 'Could not change your password.');
    }
    const changedEmail = passwordResetEmail;
    resetDialog.close();
    document.getElementById('login-email').value = changedEmail;
    document.getElementById('login-password').value = '';
    document.getElementById('login-error').textContent = '';
    showPage('login');
    toast('Password changed. Sign in with your new password.');
  } catch (error) {
    resetMessage.textContent = userFacingError(error, 'We could not change your password. Please try again.');
  } finally {
    button.disabled = false;
    button.textContent = buttonLabel;
  }
});

document.querySelectorAll('.password-visibility-toggle').forEach(toggle => {
  toggle.addEventListener('click', () => {
    const input = document.getElementById(toggle.dataset.target);
    const visible = input.type === 'password';
    const label = ['new-staff-password', 'reset-new-password'].includes(input.id) ? 'new password'
      : ['confirm-staff-password', 'reset-confirm-password'].includes(input.id) ? 'confirmation password' : 'password';
    input.type = visible ? 'text' : 'password';
    toggle.setAttribute('aria-pressed', String(visible));
    toggle.setAttribute('aria-label', `${visible ? 'Hide' : 'Show'} ${label}`);
    toggle.title = `${visible ? 'Hide' : 'Show'} password`;
    input.focus();
  });
});
let shownMonth = 8, shownYear = 2026;
function drawCalendar() {
  const el = document.getElementById('calendar');
  const label = document.getElementById('month-label');
  if (!el || !label) return;
  const first = new Date(shownYear, shownMonth, 1).getDay();
  const count = new Date(shownYear, shownMonth + 1, 0).getDate();
  label.textContent = new Date(shownYear, shownMonth, 1).toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
  el.innerHTML = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'].map(x => `<span class="weekday">${x}</span>`).join('') +
    Array.from({ length: first }, () => '<span></span>').join('') +
    Array.from({ length: count }, (_, i) => {
      const day = i + 1;
      const presentDays = [2, 3, 4, 5, 8, 9, 10, 11, 12, 15, 16, 17, 18, 19, 22, 23, 24, 25, 26, 29, 30];
      return `<span class="${presentDays.includes(day) ? 'marked ' : ''}${day === 12 ? 'today' : ''}">${day}</span>`;
    }).join('');
}
function toast(message) { const el = document.getElementById('toast'); el.textContent = message; el.classList.add('show'); clearTimeout(window.toastTimer); window.toastTimer = setTimeout(() => el.classList.remove('show'), 2600) }

document.addEventListener('input', event => {
  const amount = event.target.closest('#advance-amount');
  if (!amount) return;
  const form = amount.closest('#advance-request-form');
  const submit = form.querySelector('.advance-submit');
  submit.disabled = form.dataset.eligible !== 'true' || !amount.value || !amount.checkValidity();
  form.querySelector('.advance-form-message').textContent = '';
});

document.addEventListener('submit', event => {
  const form = event.target.closest('#advance-request-form');
  if (!form) return;
  event.preventDefault();
  if (!form.reportValidity()) return;
  const submit = form.querySelector('.advance-submit');
  const message = form.querySelector('.advance-form-message');
  if (form.dataset.eligible !== 'true') {
    message.textContent = 'You need 5 present days this month and computed pay before requesting an advance.';
    return;
  }
  const submitLabel = submit.textContent;
  submit.disabled = true;
  submit.textContent = 'Submitting...';
  message.textContent = 'Saving your request…';
  fetch(window.salaryAdvanceUrl, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ amount: Number(form.elements.amount.value) })
  }).then(async response => {
    const result = await readUserResponse(response, 'We could not save your advance request. Please try again.');
    if (!response.ok) throw new Error(result.message || 'Could not save your request.');
    message.textContent = userFacingError(result.message, 'Your advance request was saved.');
    toast(result.message);
    if (typeof loadStaffModule === 'function') loadStaffModule('salary');
  }).catch(error => {
    message.textContent = userFacingError(error, 'We could not save your advance request. Please try again.');
    submit.disabled = false;
    submit.textContent = submitLabel;
  });
});

document.addEventListener('click', event => {
  const openClaim = event.target.closest('.salary-claim-open');
  if (openClaim) {
    const dialog = document.getElementById('salary-claim-confirm-dialog');
    if (!dialog) return;
    document.getElementById('salary-claim-amount').textContent = `₱${Number(openClaim.dataset.amount).toLocaleString('en-PH', { minimumFractionDigits: 2 })}`;
    document.getElementById('salary-claim-message').textContent = '';
    document.getElementById('salary-claim-confirm').disabled = false;
    dialog.showModal();
    return;
  }
  if (event.target.closest('.salary-claim-cancel')) {
    document.getElementById('salary-claim-confirm-dialog')?.close();
    return;
  }
  if (event.target.closest('#salary-claim-confirm')) {
    submitSalaryClaim(event.target.closest('#salary-claim-confirm'));
  }
});

async function submitSalaryClaim(button) {
  const dialog = document.getElementById('salary-claim-confirm-dialog');
  const message = document.getElementById('salary-claim-message');
  const buttonLabel = button.textContent;
  button.disabled = true;
  button.textContent = 'Saving...';
  message.textContent = 'Sending your request…';
  try {
    const response = await fetch(window.salaryClaimUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({})
    });
    const result = await readUserResponse(response, 'We could not send your salary request. Please try again.');
    if (!response.ok) throw new Error(result.message || 'Could not send the salary request.');
    dialog.close();
    toast(result.message);
    if (typeof loadStaffModule === 'function') loadStaffModule('salary');
  } catch (error) {
    message.textContent = userFacingError(error, 'We could not send your salary request. Please try again.');
    button.disabled = false;
    button.textContent = buttonLabel;
  }
}

document.getElementById('password-setup-form').addEventListener('submit', event => {
  event.preventDefault();
  const form = event.currentTarget;
  const message = document.getElementById('password-setup-message');
  if (!form.reportValidity()) return;
  const password = document.getElementById('new-staff-password').value;
  const confirmation = document.getElementById('confirm-staff-password').value;
  if (password !== confirmation) {
    message.textContent = 'The passwords do not match.';
    return;
  }
  if (password.length < 10) {
    message.textContent = 'Use at least 10 characters.';
    return;
  }
  message.textContent = '';
  const profile = window.onboardingProfile;
  document.getElementById('confirm-profile-name').textContent = profile.name;
  document.getElementById('confirm-profile-email').textContent = profile.email;
  document.getElementById('confirm-profile-address').textContent = profile.address || 'Not provided';
  document.getElementById('confirm-profile-position').textContent = profile.position;
  const profilePhoto = document.getElementById('confirm-profile-photo');
  profilePhoto.hidden = !profile.photo;
  if (profile.photo) profilePhoto.src = profile.photo;
  document.getElementById('password-confirm-dialog').showModal();
});

document.getElementById('edit-password-setup').addEventListener('click', () => {
  document.getElementById('password-confirm-dialog').close();
  document.getElementById('new-staff-password').focus();
});

document.getElementById('confirm-password-setup').addEventListener('click', async event => {
  const button = event.currentTarget;
  const message = document.getElementById('password-setup-message');
  const buttonLabel = button.textContent;
  button.disabled = true;
  button.textContent = 'Saving...';
  try {
    const response = await fetch(window.passwordSetupUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        password: document.getElementById('new-staff-password').value,
        confirmation: document.getElementById('confirm-staff-password').value
      })
    });
    const result = await readUserResponse(response, 'We could not save your password. Please try again.');
    if (!response.ok) throw new Error(result.message || 'Could not save your password.');
    document.getElementById('password-confirm-dialog').close();
    toast('Password saved. Welcome to the staff portal.');
    const profile = window.activeStaffProfile;
    if (profile) document.querySelector('#staff-page .portal-heading .avatar').textContent = profile.name.trim().split(/\s+/).slice(0, 2).map(part => part[0]).join('').toUpperCase();
    showPage('staff');
    showLoginWelcome('staff', profile?.name || 'Staff member');
  } catch (error) {
    document.getElementById('password-confirm-dialog').close();
    message.textContent = userFacingError(error, 'We could not save your password. Please try again.');
  } finally {
    button.disabled = false;
    button.textContent = buttonLabel;
  }
});



const birthdayInput = document.getElementById('applicant-birthday');
const ageInput = document.getElementById('applicant-age');
const applicationForm = document.getElementById('job-application-form');
document.addEventListener('click', event => {
  const policyLink = event.target.closest('[data-open-application-legal]');
  if (!policyLink) return;
  event.preventDefault();
  const policy = document.getElementById(policyLink.dataset.openApplicationLegal);
  if (!policy) return;
  policy.open = true;
  policy.scrollIntoView({ behavior: 'smooth', block: 'center' });
});

if (birthdayInput && ageInput && applicationForm) {
  const today = new Date();
  birthdayInput.max = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;
  birthdayInput.addEventListener('input', () => {
    if (!birthdayInput.value) { ageInput.value = ''; return; }
    const birthDate = new Date(`${birthdayInput.value}T00:00:00`);
    const today = new Date();
    let age = today.getFullYear() - birthDate.getFullYear();
    const birthdayNotReached = today.getMonth() < birthDate.getMonth() ||
      (today.getMonth() === birthDate.getMonth() && today.getDate() < birthDate.getDate());
    if (birthdayNotReached) age--;
    ageInput.value = age >= 0 ? age : '';
  });
  const photoInput = document.getElementById('applicant-photo');
  const photoPreview = document.getElementById('applicant-photo-preview');
  photoInput.addEventListener('change', () => {
    if (!photoInput.files[0]) {
      photoPreview.removeAttribute('src');
      photoPreview.hidden = true;
      return;
    }
    photoPreview.src = URL.createObjectURL(photoInput.files[0]);
    photoPreview.hidden = false;
  });
  applicationForm.addEventListener('submit', async event => {
    event.preventDefault();
    if (!applicationForm.reportValidity()) return;
    const submitButton = applicationForm.querySelector('[type="submit"]');
    const message = document.getElementById('application-message');
    const submitLabel = submitButton.textContent;
    submitButton.disabled = true;
    submitButton.textContent = 'Submitting...';
    message.textContent = 'Submitting your application...';
    try {
      const response = await fetch(window.applicantsUrl, {
        method: 'POST',
        body: new FormData(applicationForm)
      });
      const result = await readUserResponse(response, 'We could not submit your application. Please check your connection and try again.');
      if (!response.ok) throw new Error(result.message || 'Unable to submit your application.');
      message.textContent = 'Thank you! Your application and photo were sent for review.';
      applicationForm.reset();
      ageInput.value = '';
      photoPreview.removeAttribute('src');
      photoPreview.hidden = true;
    } catch (error) {
      message.textContent = userFacingError(error, 'We could not submit your application. Please check your connection and try again.');
    } finally {
      submitButton.disabled = false;
      submitButton.textContent = submitLabel;
    }
  });
}

function initializeTeamReveal() {
  const cards = [...document.querySelectorAll('[data-team-reveal]')];
  if (cards.length === 0) return;

  if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    cards.forEach(card => card.classList.add('is-visible'));
    return;
  }

  document.documentElement.classList.add('team-reveal-ready');
  const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (!entry.isIntersecting) return;
      entry.target.classList.add('is-visible');
      observer.unobserve(entry.target);
    });
  }, { threshold: 0.14, rootMargin: '0px 0px -36px 0px' });
  cards.forEach(card => observer.observe(card));
}

initializeTeamReveal();
window.addEventListener('popstate', restoreViewFromLocation);
window.addEventListener('hashchange', restoreViewFromLocation);
restoreViewFromLocation();
