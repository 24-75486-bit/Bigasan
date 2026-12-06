let pendingArchiveButton = null;

document.addEventListener('click', async event => {
  if (event.target.closest('[data-cancel-archive]')) {
    document.getElementById('admin-archive-confirm-dialog')?.close();
    pendingArchiveButton = null;
    return;
  }

  const archiveButton = event.target.closest('[data-archive-record]');
  if (archiveButton) {
    pendingArchiveButton = archiveButton;
    document.getElementById('admin-archive-confirm-name').textContent = archiveButton.dataset.recordName || 'Selected record';
    document.getElementById('admin-archive-confirm-title').textContent = archiveButton.dataset.archiveKind === 'employee' ? 'Archive this employee?' : 'Archive this product?';
    document.getElementById('admin-archive-confirm-copy').textContent = archiveButton.dataset.archiveKind === 'employee'
      ? 'Their profile, linked login, attendance, and payroll history will be kept. You can restore the employee later.'
      : 'The product picture, description, and prices will be kept. The product will be hidden from the homepage until restored.';
    document.getElementById('admin-archive-confirm-yes').textContent = 'Yes, archive';
    document.getElementById('admin-archive-confirm-dialog').showModal();
    return;
  }

  const restoreButton = event.target.closest('[data-restore-record]');
  if (restoreButton) await changeArchiveState(restoreButton, 'restore');

  if (event.target.closest('#admin-archive-confirm-yes') && pendingArchiveButton) {
    const button = pendingArchiveButton;
    pendingArchiveButton = null;
    await changeArchiveState(button, 'archive');
  }
});

async function changeArchiveState(button, operation) {
  const kind = button.dataset.archiveKind;
  const id = button.dataset.recordId;
  const baseUrl = kind === 'employee' ? window.employeeArchiveUrl : window.productArchiveUrl;
  const message = document.getElementById(kind === 'employee' ? 'employee-clock-message' : 'product-admin-message');
  const buttonLabel = button.textContent;
  button.disabled = true;
  button.textContent = 'Please wait...';
  const confirmButton = document.getElementById('admin-archive-confirm-yes');
  if (operation === 'archive' && confirmButton) {
    confirmButton.disabled = true;
    confirmButton.textContent = 'Please wait...';
  }
  try {
    const response = await fetch(`${baseUrl}/${id}/${operation}`, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: '{}' });
    const result = await readUserResponse(response, `We could not ${operation} this ${kind}. Please try again.`);
    if (!response.ok) throw new Error(result.message || `We could not ${operation} this ${kind}.`);
    document.getElementById('admin-archive-confirm-dialog')?.close();
    pendingArchiveButton = null;
    if (typeof loadAdminModule === 'function') await loadAdminModule(kind === 'employee' ? 'employees' : 'products');
    if (kind === 'product' && typeof loadProducts === 'function') await loadProducts();
    const updatedMessage = document.getElementById(kind === 'employee' ? 'employee-clock-message' : 'product-admin-message');
    if (updatedMessage) updatedMessage.textContent = userFacingError(result.message, `The ${kind} was ${operation === 'archive' ? 'archived' : 'restored'}.`);
  } catch (error) {
    button.disabled = false;
    button.textContent = buttonLabel;
    if (confirmButton) {
      confirmButton.disabled = false;
      confirmButton.textContent = 'Yes, archive';
    }
    document.getElementById('admin-archive-confirm-dialog')?.close();
    pendingArchiveButton = null;
    if (message) message.textContent = userFacingError(error, `We could not ${operation} this ${kind}. Please try again.`);
  }
}
