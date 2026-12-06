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
      status: viewButton.dataset.status === 'for_review' ? 'For review' : viewButton.dataset.status === 'interview_scheduled' ? 'Interview scheduled' : viewButton.dataset.status.charAt(0).toUpperCase() + viewButton.dataset.status.slice(1),
      interview: viewButton.dataset.interviewDate ? new Date(`${viewButton.dataset.interviewDate}T00:00:00`).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' }) : 'Not scheduled'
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

  if (event.target.closest('[data-close-interview]')) {
    document.getElementById('applicant-interview-dialog').close();
    return;
  }

  const action = event.target.closest('[data-review-applicant]');
  if (!action) return;
  if (action.dataset.status === 'interview_scheduled') {
    const dialog = document.getElementById('applicant-interview-dialog');
    const date = document.getElementById('applicant-interview-date');
    date.min = new Date().toLocaleDateString('en-CA');
    date.value = action.dataset.interviewDate || '';
    dialog.dataset.applicantId = action.dataset.id;
    dialog.showModal();
    return;
  }
  if (!window.confirm(action.dataset.status === 'accepted'
    ? 'Confirm that the interview is complete and accept this applicant?'
    : 'Confirm that the interview is complete and reject this applicant?')) return;

  await submitApplicantAction(action.dataset.id, action.dataset.status, {}, action);
});

document.getElementById('applicant-interview-form')?.addEventListener('submit', async event => {
  event.preventDefault();
  const dialog = document.getElementById('applicant-interview-dialog');
  const date = document.getElementById('applicant-interview-date');
  const button = event.currentTarget.querySelector('[type="submit"]');
  await submitApplicantAction(dialog.dataset.applicantId, 'interview_scheduled', { interviewDate: date.value }, button);
});

async function submitApplicantAction(applicantId, requestedStatus, extraData, trigger) {
  const row = document.querySelector(`[data-applicant-row="${CSS.escape(applicantId)}"]`);
  if (!row) return;
  const originalLabel = trigger?.textContent || '';
  const actions = row.querySelectorAll('[data-review-applicant]');
  actions.forEach(button => { button.disabled = true; });
  if (trigger) {
    trigger.disabled = true;
    trigger.textContent = 'Please wait...';
  }
  const message = document.getElementById('applicant-admin-message');
  message.textContent = 'Please wait while we update this application...';

  try {
    const response = await fetch(`${window.applicantAdminUrl}/${applicantId}/status`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ status: requestedStatus, ...extraData })
    });
    const result = await readUserResponse(response, 'We could not update this application. Please try again.');
    if (!response.ok) throw new Error(result.message || 'Could not update applicant status.');

    const status = row.querySelector('[data-applicant-status-label]');
    const labels = { for_review: 'For review', interview_scheduled: `Interview scheduled${result.interviewDate ? ` - ${result.interviewDate}` : ''}`, accepted: 'Accepted', rejected: 'Rejected' };
    status.textContent = labels[result.status] || result.status;
    status.className = `applicant-status status-${result.status}`;
    if (result.status === 'accepted' || result.status === 'rejected') actions.forEach(button => button.remove());
    else {
      actions.forEach(button => { button.disabled = false; });
      const schedule = row.querySelector('[data-status="interview_scheduled"]');
      if (schedule) {
        schedule.textContent = 'Reschedule';
        schedule.dataset.interviewDate = extraData.interviewDate || '';
      }
      if (!row.querySelector('[data-status="accepted"]')) {
        const accept = document.createElement('button');
        accept.className = 'button applicant-accept-button'; accept.type = 'button'; accept.dataset.reviewApplicant = ''; accept.dataset.id = applicantId; accept.dataset.status = 'accepted'; accept.textContent = 'Accept';
        const reject = document.createElement('button');
        reject.className = 'button applicant-reject-button'; reject.type = 'button'; reject.dataset.reviewApplicant = ''; reject.dataset.id = applicantId; reject.dataset.status = 'rejected'; reject.textContent = 'Reject';
        row.querySelector('.applicant-actions').append(accept, reject);
      }
    }
    if (requestedStatus === 'interview_scheduled') document.getElementById('applicant-interview-dialog').close();
    message.textContent = userFacingError(result.message || 'The application was updated.', 'The application was updated.');
  } catch (error) {
    actions.forEach(button => { button.disabled = false; });
    message.textContent = userFacingError(error, 'We could not update this application. Please try again.');
  } finally {
    if (trigger?.isConnected) {
      trigger.disabled = false;
      trigger.textContent = originalLabel;
    }
  }
}
