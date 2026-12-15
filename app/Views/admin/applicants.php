<section class="panel applicant-admin-panel">
  <div class="panel-title"><div><h2>Applicants</h2><p>Applications submitted from the homepage</p></div></div>
  <label class="admin-table-search">Search applicants<input type="search" data-table-search placeholder="Name, email, address, position, or status" autocomplete="off"></label>
  <p class="admin-search-status" data-table-search-status role="status" aria-live="polite"></p>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Applicant</th><th>Position</th><th>Date applied</th><th>Application status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($applicants as $applicant): ?>
          <tr data-applicant-row="<?= esc((string) $applicant['id'], 'attr') ?>">
            <td data-label="Applicant" class="applicant-identity-cell"><div class="applicant-identity"><?php if ($applicant['photo_url']): ?><img class="applicant-thumb" src="<?= esc($applicant['photo_url'], 'attr') ?>" alt=""><?php else: ?><span class="applicant-thumb applicant-thumb-placeholder" aria-hidden="true"><?= esc(mb_strtoupper(mb_substr($applicant['full_name'], 0, 1, 'UTF-8'), 'UTF-8')) ?></span><?php endif; ?><strong><?= esc($applicant['full_name']) ?></strong></div><span class="applicant-search-only"><?= esc((string) ($applicant['email'] . ' ' . ($applicant['address'] ?? '') . ' ' . $applicant['position'] . ' ' . $applicant['status'])) ?></span></td>
            <td data-label="Position"><?= esc($applicant['position']) ?></td>
            <td data-label="Date applied"><?= esc(date('M j, Y', strtotime($applicant['submitted_at']))) ?></td>
            <td data-label="Application status"><span class="applicant-status status-<?= esc($applicant['status'], 'attr') ?>" data-applicant-status-label><?= esc(match ($applicant['status']) { 'for_review' => 'Pending review', 'interview_scheduled' => 'Interview scheduled', default => ucfirst($applicant['status']) }) ?></span></td>
            <td class="applicant-actions" data-label="Actions">
              <button class="button applicant-view-button" type="button" data-view-applicant
                data-id="<?= esc((string) $applicant['id'], 'attr') ?>"
                data-name="<?= esc($applicant['full_name'], 'attr') ?>"
                data-birthday="<?= esc((string) $applicant['birthday'], 'attr') ?>"
                data-age="<?= esc((string) $applicant['age'], 'attr') ?>"
                data-email="<?= esc($applicant['email'], 'attr') ?>"
                data-contact="<?= esc($applicant['contact_number'], 'attr') ?>"
                data-address="<?= esc((string) ($applicant['address'] ?? ''), 'attr') ?>"
                data-position="<?= esc($applicant['position'], 'attr') ?>"
                data-submitted="<?= esc(date('M j, Y', strtotime($applicant['submitted_at'])), 'attr') ?>"
                data-status="<?= esc($applicant['status'], 'attr') ?>"
                data-interview-date="<?= esc((string) ($applicant['interview_date'] ?? ''), 'attr') ?>"
                data-interview-time="<?= esc((string) ($applicant['interview_time'] ?? ''), 'attr') ?>"
                data-email-status="<?= esc((string) ($applicant['interview_email_status'] ?? 'not_sent'), 'attr') ?>"
                data-photo="<?= esc((string) $applicant['photo_url'], 'attr') ?>">View</button>
              <button class="button button-secondary applicant-delete-button" type="button" aria-label="Delete applicant" title="Delete applicant" data-archive-record data-archive-kind="applicant" data-record-id="<?= (int) $applicant['id'] ?>" data-record-name="<?= esc($applicant['full_name'], 'attr') ?>"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 7h16M10 11v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3" /></svg></button>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if ($applicants === []): ?><tr><td colspan="5" class="applicant-empty">No applications yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <p class="applicant-admin-message" id="applicant-admin-message" role="status" aria-live="polite"></p>
</section>

<dialog class="applicant-details-dialog" id="applicant-details-dialog" aria-labelledby="applicant-details-title">
  <div class="applicant-details-content">
    <div class="panel-title"><div><h2 id="applicant-details-title">Applicant details</h2><p>Application information</p></div><button class="icon-button" type="button" data-close-applicant aria-label="Close">&#215;</button></div>
    <img id="applicant-detail-photo" class="applicant-detail-photo" src="" alt="Applicant photo">
    <section class="applicant-detail-group"><h3>Applicant information</h3><dl class="applicant-detail-list">
      <div><dt>Full name</dt><dd id="applicant-detail-name"></dd></div>
      <div><dt>Birthday and age</dt><dd><span id="applicant-detail-birthday"></span><span class="applicant-detail-secondary" id="applicant-detail-age"></span></dd></div>
      <div><dt>Email address</dt><dd id="applicant-detail-email"></dd></div>
      <div><dt>Contact number</dt><dd id="applicant-detail-contact"></dd></div>
      <div class="applicant-detail-wide"><dt>Address</dt><dd id="applicant-detail-address"></dd></div>
      <div><dt>Position applied for</dt><dd id="applicant-detail-position"></dd></div>
      <div><dt>Date applied</dt><dd id="applicant-detail-submitted"></dd></div>
    </dl>
    <div class="applicant-detail-actions" id="applicant-detail-actions">
      <button class="button applicant-accept-button" type="button" data-review-applicant data-status="accepted">Accept</button>
      <button class="button applicant-reject-button" type="button" data-review-applicant data-status="rejected">Reject</button>
    </div></section>
    <section class="applicant-detail-group applicant-progress-group"><h3>Application progress</h3><dl class="applicant-detail-list">
      <div><dt>Current status</dt><dd><span class="applicant-status" id="applicant-detail-status"></span></dd></div>
      <div><dt>Interview schedule</dt><dd id="applicant-detail-interview"></dd></div>
      <div class="applicant-detail-wide"><dt>Invitation email</dt><dd id="applicant-detail-email-status"></dd></div>
    </dl>
    <div class="applicant-detail-actions applicant-progress-actions">
      <button class="button button-secondary applicant-detail-edit" type="button" data-review-applicant data-status="interview_scheduled">Edit interview</button>
    </div></section>
  </div>
</dialog>

<dialog class="applicant-details-dialog applicant-review-confirm-dialog" id="applicant-review-confirm-dialog" aria-labelledby="applicant-review-confirm-title">
  <div class="applicant-details-content">
    <div class="panel-title"><div><h2 id="applicant-review-confirm-title">Confirm applicant decision</h2><p id="applicant-review-confirm-description"></p></div><button class="icon-button" type="button" data-cancel-applicant-decision aria-label="Close">&#215;</button></div>
    <div class="applicant-interview-actions"><button class="button button-secondary" type="button" data-cancel-applicant-decision>No, go back</button><button class="button" id="confirm-applicant-decision" type="button">Yes, continue</button></div>
  </div>
</dialog>

<dialog class="applicant-details-dialog applicant-interview-dialog" id="applicant-interview-dialog" aria-labelledby="applicant-interview-title">
  <form class="applicant-details-content" id="applicant-interview-form">
    <div class="panel-title"><div><h2 id="applicant-interview-title">Schedule an interview</h2><p>The invitation will be sent to <strong data-interview-recipient>the email saved on the application</strong>.</p></div><button class="icon-button" type="button" data-close-interview aria-label="Close">&#215;</button></div>
    <label class="applicant-interview-field" for="applicant-interview-date">Interview date</label>
    <input id="applicant-interview-date" name="interviewDate" type="date" required>
    <label class="applicant-interview-field" for="applicant-interview-time">Interview time</label>
    <input id="applicant-interview-time" name="interviewTime" type="time" required>
    <p class="applicant-interview-help">Address: Jun Ignacio, Brgy 2, Lian, Batangas</p>
    <div class="applicant-interview-actions"><button class="button button-secondary" type="button" data-close-interview>Cancel</button><button class="button" type="submit">Save and email</button></div>
  </form>
</dialog>
