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

async function loadAdminModule(name, updateRoute = true) {
  const moduleName = adminModuleNames[name] || 'dashboard';
  const target = document.getElementById('admin-module-content');
  const heading = document.getElementById('admin-heading');
  if (!target || !heading) return;

  if (updateRoute && typeof setViewRoute === 'function') setViewRoute(`admin/${moduleName}`);

  heading.textContent = moduleName === 'salary' ? 'Payroll & Salary' : moduleName[0].toUpperCase() + moduleName.slice(1);
  target.setAttribute('aria-busy', 'true');

  try {
    const response = await fetch(`${window.adminViewsUrl}/${moduleName}`);
    if (!response.ok) throw new Error('Unable to load this section.');
    target.innerHTML = await response.text();
  } catch (error) {
    target.innerHTML = '<section class="panel"><p>Hindi ma-load ang section. Tiyaking tumatakbo ang backend.</p></section>';
  } finally {
    target.removeAttribute('aria-busy');
  }
}


