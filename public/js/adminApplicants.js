document.addEventListener('click', async event => {
  const viewButton = event.target.closest('[data-view-applicant]');
  if (viewButton) {
    const fields = {
      name: viewButton.dataset.name,
      birthday: viewButton.dataset.birthday || 'Not provided',
      age: viewButton.dataset.age ? `${viewButton.dataset.age} years old` : 'Not provided',
      email: viewButton.dataset.email,
      contact: viewButton.dataset.contact,
      address: viewButton.dataset.address || 'Not provided',
      position: viewButton.dataset.position,
      submitted: viewButton.dataset.submitted,
      status: viewButton.dataset.status === 'for_review' ? 'For review' : viewButton.dataset.status.charAt(0).toUpperCase() + viewButton.dataset.status.slice(1)
    };
    for (const [key, value] of Object.entries(fields)) {
      document.getElementById(`applicant-detail-${key}`).textContent = value;
    }
    const photo = document.getElementById('applicant-detail-photo');
    photo.src = viewButton.dataset.photo || '';
    photo.hidden = !viewButton.dataset.photo;
    document.getElementById('applicant-details-dialog').showModal();
    return;
  }

  if (event.target.closest('[data-close-applicant]')) {
    document.getElementById('applicant-details-dialog').close();
    return;
  }

  const action = event.target.closest('[data-review-applicant]');
  if (!action) return;
  const row = action.closest('[data-applicant-row]');
  const actions = row.querySelectorAll('[data-review-applicant]');
  actions.forEach(button => { button.disabled = true; });
  const message = document.getElementById('applicant-admin-message');
  message.textContent = '';

  try {
    const response = await fetch(`${window.applicantAdminUrl}/${action.dataset.id}/status`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ status: action.dataset.status })
    });
    const result = await readUserResponse(response, 'We could not update this application. Please try again.');
    if (!response.ok) throw new Error(result.message || 'Could not update applicant status.');

    const status = row.querySelector('[data-applicant-status-label]');
    status.textContent = result.status === 'accepted' ? 'Accepted' : 'Rejected';
    status.classList.remove('status-for_review');
    status.classList.add(`status-${result.status}`);
    actions.forEach(button => button.remove());
    message.textContent = userFacingError(result.message || `Applicant marked ${result.status}.`, 'The application decision was saved.');
  } catch (error) {
    actions.forEach(button => { button.disabled = false; });
    message.textContent = userFacingError(error, 'We could not update this application. Please try again.');
  }
});
