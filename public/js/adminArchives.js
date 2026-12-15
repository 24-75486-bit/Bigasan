let pendingArchiveButton = null;
let pendingArchiveOperation = 'archive';

document.addEventListener('click', async event => {
  if (event.target.closest('[data-cancel-archive]')) {
    document.getElementById('admin-archive-confirm-dialog')?.close();
    pendingArchiveButton = null;
    pendingArchiveOperation = 'archive';
    resetArchiveConfirmButton();
    return;
  }

  const archiveButton = event.target.closest('[data-archive-record], [data-permanent-delete]');
  if (archiveButton) {
    pendingArchiveButton = archiveButton;
    pendingArchiveOperation = archiveButton.hasAttribute('data-permanent-delete') ? 'permanent-delete' : 'archive';
    document.getElementById('admin-archive-confirm-name').textContent = archiveButton.dataset.recordName || 'Selected record';
    const kind = archiveButton.dataset.archiveKind;
    const permanent = pendingArchiveOperation === 'permanent-delete';
    const titles = permanent
      ? { employee: 'Permanently delete this employee?', product: 'Permanently delete this product?', applicant: 'Permanently delete this applicant?' }
      : { employee: 'Archive this employee?', product: 'Archive this product?', applicant: 'Delete this applicant?' };
    const descriptions = {
      employee: permanent
        ? 'This permanently removes the employee, linked login, attendance, payroll, and advance history. This cannot be undone.'
        : 'Their profile, linked login, attendance, and payroll history will be kept. You can restore the employee from Settings later.',
      product: permanent
        ? 'This permanently removes the product, picture, description, and prices. This cannot be undone.'
        : 'The product picture, description, and prices will be kept. The product will be hidden from the homepage until restored from Settings.',
      applicant: permanent
        ? 'This permanently removes the application and its uploaded photo. This cannot be undone.'
        : 'This removes the applicant from the Applicants list and moves the full application to Settings > Archive. You can restore it later.'
    };
    document.getElementById('admin-archive-confirm-title').textContent = titles[kind] || (permanent ? 'Permanently delete this record?' : 'Archive this record?');
    document.getElementById('admin-archive-confirm-copy').textContent = descriptions[kind] || (permanent ? 'This record will be permanently removed and cannot be restored.' : 'This record will be kept in Settings > Archive and can be restored later.');
    const confirmButton = document.getElementById('admin-archive-confirm-yes');
    confirmButton.disabled = false;
    confirmButton.textContent = permanent ? 'Yes, delete permanently' : kind === 'applicant' ? 'Yes, delete' : 'Yes, archive';
    document.getElementById('admin-archive-confirm-dialog').showModal();
    return;
  }

  const restoreButton = event.target.closest('[data-restore-record]');
  if (restoreButton) await changeArchiveState(restoreButton, 'restore');

  if (event.target.closest('#admin-archive-confirm-yes') && pendingArchiveButton) {
    const button = pendingArchiveButton;
    const operation = pendingArchiveOperation;
    pendingArchiveButton = null;
    pendingArchiveOperation = 'archive';
    await changeArchiveState(button, operation);
  }
});

async function changeArchiveState(button, operation) {
  const kind = button.dataset.archiveKind;
  const id = button.dataset.recordId;
  const baseUrl = kind === 'employee' ? window.employeeArchiveUrl : kind === 'applicant' ? window.applicantArchiveUrl : window.productArchiveUrl;
  const messageId = ['restore', 'permanent-delete'].includes(operation) ? 'admin-archive-message' : kind === 'employee' ? 'employee-clock-message' : kind === 'applicant' ? 'applicant-admin-message' : 'product-admin-message';
  const message = document.getElementById(messageId);
  const buttonContent = button.innerHTML;
  button.disabled = true;
  button.textContent = 'Deleting...';
  const confirmButton = document.getElementById('admin-archive-confirm-yes');
  if (operation === 'archive' && confirmButton) {
    confirmButton.disabled = true;
    confirmButton.textContent = 'Deleting...';
  }
  try {
    const response = await fetch(`${baseUrl}/${id}/${operation}`, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: '{}' });
    const result = await readUserResponse(response, `We could not ${operation} this ${kind}. Please try again.`);
    if (!response.ok) throw new Error(result.message || `We could not ${operation} this ${kind}.`);
    document.getElementById('admin-archive-confirm-dialog')?.close();
    pendingArchiveButton = null;
    const moduleToReload = ['restore', 'permanent-delete'].includes(operation) ? 'settings' : kind === 'employee' ? 'employees' : kind === 'applicant' ? 'applicants' : 'products';
    if (typeof loadAdminModule === 'function') await loadAdminModule(moduleToReload);
    if (kind === 'product' && typeof loadProducts === 'function') await loadProducts();
    const updatedMessage = document.getElementById(['restore', 'permanent-delete'].includes(operation) ? 'admin-archive-message' : kind === 'employee' ? 'employee-clock-message' : kind === 'applicant' ? 'applicant-admin-message' : 'product-admin-message');
    const resultAction = operation === 'archive' ? 'archived' : operation === 'restore' ? 'restored' : 'permanently deleted';
    if (updatedMessage) updatedMessage.textContent = userFacingError(result.message, `The ${kind} was ${resultAction}.`);
  } catch (error) {
    button.disabled = false;
    button.innerHTML = buttonContent;
    if (confirmButton) {
      confirmButton.disabled = false;
      confirmButton.textContent = operation === 'permanent-delete' ? 'Yes, delete permanently' : kind === 'applicant' ? 'Yes, delete' : 'Yes, archive';
    }
    document.getElementById('admin-archive-confirm-dialog')?.close();
    pendingArchiveButton = null;
    if (message) message.textContent = userFacingError(error, `We could not ${operation} this ${kind}. Please try again.`);
  } finally {
    // The dialog lives outside the reloaded module, so restore its button state
    // after every request. Otherwise later deletes stay disabled after success.
    resetArchiveConfirmButton(kind, operation);
  }
}

function resetArchiveConfirmButton(kind = '', operation = 'archive') {
  const confirmButton = document.getElementById('admin-archive-confirm-yes');
  if (!confirmButton) return;
  confirmButton.disabled = false;
  const activeKind = kind || pendingArchiveButton?.dataset.archiveKind || '';
  confirmButton.textContent = operation === 'permanent-delete' ? 'Yes, delete permanently' : activeKind === 'applicant' ? 'Yes, delete' : 'Yes, archive';
}
