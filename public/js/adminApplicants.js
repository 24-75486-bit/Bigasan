let pendingApplicantDecision = null;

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
      status: viewButton.dataset.status === 'for_review' ? 'Pending review' : viewButton.dataset.status === 'interview_scheduled' ? 'Interview scheduled' : viewButton.dataset.status.charAt(0).toUpperCase() + viewButton.dataset.status.slice(1),
      interview: viewButton.dataset.interviewDate
        ? `${new Date(`${viewButton.dataset.interviewDate}T00:00:00`).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' })}${viewButton.dataset.interviewTime ? ` at ${formatInterviewTime(viewButton.dataset.interviewTime)}` : ''}`
        : 'Not scheduled'
    };
    for (const [key, value] of Object.entries(fields)) {
      document.getElementById(`applicant-detail-${key}`).textContent = value;
    }
    document.getElementById('applicant-detail-email-status').textContent = ({
      sent: 'Invitation email sent',
      pending: 'Invitation email pending',
      failed: 'Invitation email failed',
      not_sent: 'Invitation email not sent'
    })[viewButton.dataset.emailStatus] || 'Invitation email not sent';
    const statusLabel = document.getElementById('applicant-detail-status');
    statusLabel.className = `applicant-status status-${viewButton.dataset.status}`;
    const detailActions = document.getElementById('applicant-detail-actions');
    const modalActions = document.querySelectorAll('#applicant-details-dialog [data-review-applicant]');
    const canSchedule = ['for_review', 'interview_scheduled'].includes(viewButton.dataset.status);
    const canDecide = viewButton.dataset.status === 'interview_scheduled';
    modalActions.forEach(button => {
      button.dataset.id = viewButton.dataset.id;
      button.dataset.interviewDate = viewButton.dataset.interviewDate || '';
      button.dataset.interviewTime = viewButton.dataset.interviewTime || '';
    });
    const editInterviewButton = document.querySelector('#applicant-details-dialog .applicant-detail-edit');
    editInterviewButton.hidden = !canSchedule;
    editInterviewButton.textContent = viewButton.dataset.status === 'interview_scheduled' ? 'Edit interview' : 'Set interview';
    detailActions.querySelector('.applicant-accept-button').hidden = !canDecide;
    detailActions.querySelector('.applicant-reject-button').hidden = !canDecide;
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

  if (event.target.closest('[data-cancel-applicant-decision]')) {
    document.getElementById('applicant-review-confirm-dialog').close();
    pendingApplicantDecision = null;
    return;
  }

  if (event.target.closest('#confirm-applicant-decision')) {
    const decision = pendingApplicantDecision;
    document.getElementById('applicant-review-confirm-dialog').close();
    pendingApplicantDecision = null;
    if (decision) await submitApplicantAction(decision.id, decision.status, {}, decision.trigger);
    return;
  }

  const action = event.target.closest('[data-review-applicant]');
  if (!action) return;
  if (action.dataset.status === 'interview_scheduled') {
    const dialog = document.getElementById('applicant-interview-dialog');
    const date = document.getElementById('applicant-interview-date');
    const time = document.getElementById('applicant-interview-time');
    date.min = new Date().toLocaleDateString('en-CA');
    date.value = action.dataset.interviewDate || '';
    time.value = (action.dataset.interviewTime || '').slice(0, 5);
    dialog.dataset.applicantId = action.dataset.id;
    const row = action.closest('[data-applicant-row]') || document.querySelector(`[data-applicant-row="${CSS.escape(action.dataset.id)}"]`);
    const applicantEmail = row?.querySelector('[data-view-applicant]')?.dataset.email || 'the email saved on the application';
    const recipient = dialog.querySelector('[data-interview-recipient]');
    if (recipient) recipient.textContent = applicantEmail;
    dialog.showModal();
    return;
  }
  const accepted = action.dataset.status === 'accepted';
  const applicantName = document.getElementById('applicant-detail-name').textContent.trim() || 'this applicant';
  const applicantEmail = document.getElementById('applicant-detail-email').textContent.trim();
  document.getElementById('applicant-review-confirm-description').textContent = accepted
    ? `Accept ${applicantName} as a staff member? A hiring email with first sign-in details will be sent${applicantEmail ? ` to ${applicantEmail}` : ''}.`
    : `Reject ${applicantName}'s application? A decision email will be sent${applicantEmail ? ` to ${applicantEmail}` : ''}.`;
  const confirmButton = document.getElementById('confirm-applicant-decision');
  confirmButton.textContent = accepted ? 'Yes, accept' : 'Yes, reject';
  confirmButton.classList.toggle('applicant-review-reject-button', !accepted);
  pendingApplicantDecision = { id: action.dataset.id, status: action.dataset.status, trigger: action };
  document.getElementById('applicant-review-confirm-dialog').showModal();
});

// Applicants is loaded into the admin module dynamically, after this script
// has loaded. Delegate submit from document so the injected interview form
// always reaches the API instead of performing a native page navigation.
document.addEventListener('submit', async event => {
  if (event.target?.id !== 'applicant-interview-form') return;
  event.preventDefault();
  const dialog = document.getElementById('applicant-interview-dialog');
  const date = document.getElementById('applicant-interview-date');
  const time = document.getElementById('applicant-interview-time');
  const button = event.target.querySelector('[type="submit"]');
  await submitApplicantAction(dialog.dataset.applicantId, 'interview_scheduled', { interviewDate: date.value, interviewTime: time.value }, button);
});

async function submitApplicantAction(applicantId, requestedStatus, extraData, trigger) {
  const row = document.querySelector(`[data-applicant-row="${CSS.escape(applicantId)}"]`);
  if (!row) return;
  const originalLabel = trigger?.textContent || '';
  const actions = document.querySelectorAll(`#applicant-details-dialog [data-review-applicant][data-id="${CSS.escape(applicantId)}"]`);
  actions.forEach(button => { button.disabled = true; });
  if (trigger) {
    trigger.disabled = true;
    trigger.textContent = 'Updating...';
  }
  const message = document.getElementById('applicant-admin-message');
  message.textContent = 'Updating this application...';

  try {
    const response = await fetch(`${window.applicantAdminUrl}/${applicantId}/status`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ status: requestedStatus, ...extraData })
    });
    const result = await readUserResponse(response, 'We could not update this application. Please try again.');
    if (!response.ok) throw new Error(result.message || 'Could not update applicant status.');

    const status = row.querySelector('[data-applicant-status-label]');
    const labels = { for_review: 'For review', interview_scheduled: 'Interview scheduled', accepted: 'Accepted', rejected: 'Rejected' };
    status.textContent = labels[result.status] || result.status;
    status.className = `applicant-status status-${result.status}`;
    if (result.status === 'interview_scheduled') {
      const interviewDateLabel = document.createElement('small');
      interviewDateLabel.className = 'applicant-interview-date';
      interviewDateLabel.textContent = `${result.interviewDate || ''}${result.interviewTime ? ` - ${result.interviewTime}` : ''}`;
      status.append(interviewDateLabel);
      const emailStatusLabel = { sent: 'Invitation email sent', failed: 'Invitation email failed', pending: 'Invitation email pending' }[result.emailStatus] || 'Invitation email not sent';
      let emailStatus = status.querySelector('[data-interview-email-status]');
      if (!emailStatus) {
        emailStatus = document.createElement('small');
        emailStatus.dataset.interviewEmailStatus = '';
        status.append(emailStatus);
      }
      emailStatus.className = `applicant-email-status email-${result.emailStatus || 'not_sent'}`;
      emailStatus.textContent = emailStatusLabel;
    }
    const detailButton = row.querySelector('[data-view-applicant]');
    if (detailButton) {
      detailButton.dataset.status = result.status;
      if (result.interviewDate) detailButton.dataset.interviewDate = extraData.interviewDate || '';
      if (result.interviewTime) detailButton.dataset.interviewTime = `${extraData.interviewTime}:00`;
      if (result.emailStatus) detailButton.dataset.emailStatus = result.emailStatus;
    }
    const detailStatus = document.getElementById('applicant-detail-status');
    detailStatus.textContent = labels[result.status] || result.status;
    detailStatus.className = `applicant-status status-${result.status}`;
    if (result.status === 'accepted' || result.status === 'rejected') actions.forEach(button => { button.hidden = true; });
    else {
      const updatedActions = document.querySelectorAll(`#applicant-details-dialog [data-review-applicant][data-id="${CSS.escape(applicantId)}"]`);
      updatedActions.forEach(button => {
        button.disabled = false;
        button.dataset.interviewDate = extraData.interviewDate || '';
        button.dataset.interviewTime = extraData.interviewTime ? `${extraData.interviewTime}:00` : '';
      });
      document.querySelector('#applicant-details-dialog .applicant-detail-edit').textContent = 'Edit interview';
      document.getElementById('applicant-detail-interview').textContent = result.interviewDate
        ? `${result.interviewDate}${result.interviewTime ? ` at ${result.interviewTime}` : ''}`
        : 'Not scheduled';
      document.getElementById('applicant-detail-email-status').textContent = ({
        sent: 'Invitation email sent',
        failed: 'Invitation email failed',
        pending: 'Invitation email pending'
      })[result.emailStatus] || (result.status === 'interview_scheduled' ? 'Invitation email not sent' : 'Not applicable');
      document.querySelector('#applicant-detail-actions .applicant-accept-button').hidden = result.status !== 'interview_scheduled';
      document.querySelector('#applicant-detail-actions .applicant-reject-button').hidden = result.status !== 'interview_scheduled';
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

function formatInterviewTime(time) {
  const parts = /^(\d{2}):(\d{2})/.exec(time);
  if (!parts) return time;
  const hour = Number(parts[1]);
  const minute = parts[2];
  return `${hour % 12 || 12}:${minute} ${hour >= 12 ? 'PM' : 'AM'}`;
}
