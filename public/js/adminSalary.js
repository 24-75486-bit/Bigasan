let pendingSalaryReview = null;
let pendingRepaymentForm = null;
let pendingRepaymentReceipt = null;

const formatPeso = amount => `₱${Number(amount).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

document.addEventListener('click', event => {
  const manageRepayments = event.target.closest('[data-manage-employee-advances]');
  if (manageRepayments) {
    loadAdminModule('salary').then(() => {
      const search = document.querySelector('#admin-module-content [data-table-search]');
      if (!search) return;
      search.value = manageRepayments.dataset.employeeName;
      search.dispatchEvent(new Event('input', { bubbles: true }));
    });
    return;
  }

  const reviewButton = event.target.closest('[data-salary-request-status]');
  if (reviewButton) {
    event.preventDefault();
    pendingSalaryReview = reviewButton;
    const status = reviewButton.dataset.salaryRequestStatus;
    const type = reviewButton.dataset.requestType === 'salary' ? 'computed salary payout' : 'salary advance';
    const action = status === 'approved' ? 'approve' : 'reject';
    document.getElementById('salary-request-confirm-title').textContent = `${action[0].toUpperCase()}${action.slice(1)} request?`;
    document.getElementById('salary-request-confirm-description').textContent = `Are you sure you want to ${action} ${reviewButton.dataset.employeeName}'s ${type} request for ${formatPeso(reviewButton.dataset.requestAmount)}?`;
    document.getElementById('salary-request-confirm-error').textContent = '';
    document.getElementById('salary-request-confirm-yes').disabled = false;
    document.getElementById('salary-request-confirm-dialog').showModal();
    return;
  }

  if (event.target.closest('[data-salary-status-cancel]')) {
    pendingSalaryReview = null;
    document.getElementById('salary-request-confirm-dialog')?.close();
    return;
  }
  if (event.target.closest('#salary-request-confirm-yes')) submitSalaryReview();

  if (event.target.closest('[data-repayment-cancel]')) {
    pendingRepaymentForm = null;
    document.getElementById('repayment-confirm-dialog')?.close();
    return;
  }
  if (event.target.closest('#repayment-confirm-yes')) saveAdvanceRepayment();

  if (event.target.closest('#repayment-email-no')) {
    pendingRepaymentReceipt = null;
    document.getElementById('repayment-email-dialog').close();
    loadAdminModule('salary', false);
    return;
  }
  if (event.target.closest('#repayment-email-yes')) emailAdvanceReceipt();
});

document.addEventListener('submit', event => {
  const form = event.target.closest('[data-repayment-form]');
  if (!form) return;
  event.preventDefault();
  if (!form.reportValidity()) return;
  const input = form.elements.amount;
  const amount = Number(input.value);
  const balance = Number(form.dataset.balance);
  if (!Number.isFinite(amount) || amount <= 0 || amount > balance) {
    input.setCustomValidity(`Enter an amount up to ${formatPeso(balance)}.`);
    input.reportValidity();
    input.setCustomValidity('');
    return;
  }
  pendingRepaymentForm = form;
  document.getElementById('repayment-confirm-description').textContent = `Deduct ${formatPeso(amount)} from ${form.dataset.employeeName}'s computed pay? Their advance balance will go from ${formatPeso(balance)} to ${formatPeso(balance - amount)}.`;
  document.getElementById('repayment-confirm-error').textContent = '';
  document.getElementById('repayment-confirm-yes').disabled = false;
  document.getElementById('repayment-confirm-dialog').showModal();
});

async function submitSalaryReview() {
  if (!pendingSalaryReview) return;
  const button = document.getElementById('salary-request-confirm-yes');
  const error = document.getElementById('salary-request-confirm-error');
  const label = button.textContent;
  button.disabled = true;
  button.textContent = 'Please wait...';
  error.textContent = 'Please wait while we save this decision...';
  try {
    const response = await fetch(`${window.adminSalaryRequestsUrl}/${pendingSalaryReview.dataset.requestId}/status`, {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ status: pendingSalaryReview.dataset.salaryRequestStatus })
    });
    const result = await readUserResponse(response, 'We could not update this salary request. Please try again.');
    if (!response.ok) throw new Error(result.message || 'Could not update salary request.');
    pendingSalaryReview = null;
    document.getElementById('salary-request-confirm-dialog').close();
    toast(result.message);
    await loadAdminModule('salary', false);
  } catch (requestError) {
    error.textContent = userFacingError(requestError, 'We could not update this salary request. Please try again.');
    button.disabled = false;
    button.textContent = label;
  }
}

async function saveAdvanceRepayment() {
  if (!pendingRepaymentForm) return;
  const form = pendingRepaymentForm;
  const button = document.getElementById('repayment-confirm-yes');
  const error = document.getElementById('repayment-confirm-error');
  const label = button.textContent;
  button.disabled = true;
  button.textContent = 'Please wait...';
  error.textContent = 'Please wait while we save the deduction and prepare the receipt...';
  try {
    const response = await fetch(`${window.adminSalaryRequestsUrl}/${form.dataset.requestId}/repay`, {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ amount: Number(form.elements.amount.value) })
    });
    const result = await readUserResponse(response, 'We could not save this deduction. Please try again.');
    if (!response.ok) throw new Error(result.message || 'Could not save the salary deduction.');
    pendingRepaymentForm = null;
    pendingRepaymentReceipt = result.receipt;
    document.getElementById('repayment-confirm-dialog').close();
    const receipt = result.receipt;
    document.getElementById('repayment-email-description').textContent = `The deduction was saved for ${receipt.employeeName}. Would you like to email a copy to ${receipt.employeeEmail}?`;
    document.getElementById('repayment-email-number').textContent = receipt.number;
    document.getElementById('repayment-email-amount').textContent = formatPeso(receipt.amount);
    document.getElementById('repayment-email-balance').textContent = formatPeso(receipt.balanceAfter);
    document.getElementById('repayment-email-message').textContent = '';
    document.getElementById('repayment-email-yes').disabled = false;
    document.getElementById('repayment-email-dialog').showModal();
  } catch (requestError) {
    error.textContent = userFacingError(requestError, 'We could not save this deduction. Please try again.');
    button.disabled = false;
    button.textContent = label;
  }
}

async function emailAdvanceReceipt() {
  if (!pendingRepaymentReceipt) return;
  const button = document.getElementById('repayment-email-yes');
  const message = document.getElementById('repayment-email-message');
  const label = button.textContent;
  button.disabled = true;
  button.textContent = 'Please wait...';
  message.textContent = 'Please wait while we email the receipt...';
  try {
    const response = await fetch(`${window.adminSalaryRepaymentsUrl}/${pendingRepaymentReceipt.id}/email`, {
      method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({})
    });
    const result = await readUserResponse(response, 'We could not email this receipt. Please try again.');
    if (!response.ok) throw new Error(result.message || 'Could not email the receipt.');
    pendingRepaymentReceipt = null;
    document.getElementById('repayment-email-dialog').close();
    toast(result.message);
    await loadAdminModule('salary', false);
  } catch (requestError) {
    message.textContent = userFacingError(requestError, 'We could not email this receipt. Please try again.');
    button.disabled = false;
    button.textContent = label;
  }
}
