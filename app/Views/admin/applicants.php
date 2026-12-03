<section class="panel applicant-admin-panel">
  <div class="panel-title"><div><h2>Applicants</h2><p>Applications submitted from the homepage</p></div></div>
  <label class="admin-table-search">Search applicants<input type="search" data-table-search placeholder="Name, address, position, or status" autocomplete="off"></label>
  <p class="admin-search-status" data-table-search-status role="status" aria-live="polite"></p>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Picture</th><th>Applicant</th><th>Address</th><th>Position</th><th>Date applied</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($applicants as $applicant): ?>
          <tr data-applicant-row="<?= esc((string) $applicant['id'], 'attr') ?>">
            <td><?php if ($applicant['photo_url']): ?><img class="applicant-thumb" src="<?= esc($applicant['photo_url'], 'attr') ?>" alt="Applicant photo"><?php else: ?><span class="applicant-no-photo">No photo</span><?php endif; ?></td>
            <td><?= esc($applicant['full_name']) ?></td>
            <td><span class="applicant-address-cell" title="<?= esc((string) ($applicant['address'] ?? ''), 'attr') ?>"><?= esc((string) ($applicant['address'] ?? '—')) ?></span></td>
            <td><?= esc($applicant['position']) ?></td>
            <td><?= esc(date('M j, Y', strtotime($applicant['submitted_at']))) ?></td>
            <td><span class="applicant-status status-<?= esc($applicant['status'], 'attr') ?>" data-applicant-status-label><?= esc($applicant['status'] === 'for_review' ? 'For review' : ucfirst($applicant['status'])) ?></span></td>
            <td class="applicant-actions">
              <button class="button applicant-view-button" type="button" data-view-applicant
                data-name="<?= esc($applicant['full_name'], 'attr') ?>"
                data-birthday="<?= esc((string) $applicant['birthday'], 'attr') ?>"
                data-age="<?= esc((string) $applicant['age'], 'attr') ?>"
                data-email="<?= esc($applicant['email'], 'attr') ?>"
                data-contact="<?= esc($applicant['contact_number'], 'attr') ?>"
                data-address="<?= esc((string) ($applicant['address'] ?? ''), 'attr') ?>"
                data-position="<?= esc($applicant['position'], 'attr') ?>"
                data-submitted="<?= esc(date('M j, Y', strtotime($applicant['submitted_at'])), 'attr') ?>"
                data-status="<?= esc($applicant['status'], 'attr') ?>"
                data-photo="<?= esc((string) $applicant['photo_url'], 'attr') ?>">View</button>
              <?php if ($applicant['status'] === 'for_review'): ?>
                <button class="button applicant-accept-button" type="button" data-review-applicant data-id="<?= esc((string) $applicant['id'], 'attr') ?>" data-status="accepted">Accept</button>
                <button class="button applicant-reject-button" type="button" data-review-applicant data-id="<?= esc((string) $applicant['id'], 'attr') ?>" data-status="rejected">Reject</button>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if ($applicants === []): ?><tr><td colspan="7" class="applicant-empty">No applications yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <p class="applicant-admin-message" id="applicant-admin-message" role="status" aria-live="polite"></p>
</section>

<dialog class="applicant-details-dialog" id="applicant-details-dialog" aria-labelledby="applicant-details-title">
  <div class="applicant-details-content">
    <div class="panel-title"><div><h2 id="applicant-details-title">Applicant details</h2><p>Application information</p></div><button class="icon-button" type="button" data-close-applicant aria-label="Close">&#215;</button></div>
    <img id="applicant-detail-photo" class="applicant-detail-photo" src="" alt="Applicant photo">
    <dl class="applicant-detail-list">
      <div><dt>Full name</dt><dd id="applicant-detail-name"></dd></div>
      <div><dt>Birthday</dt><dd id="applicant-detail-birthday"></dd></div>
      <div><dt>Age</dt><dd id="applicant-detail-age"></dd></div>
      <div><dt>Email address</dt><dd id="applicant-detail-email"></dd></div>
      <div><dt>Contact number</dt><dd id="applicant-detail-contact"></dd></div>
      <div><dt>Address</dt><dd id="applicant-detail-address"></dd></div>
      <div><dt>Position</dt><dd id="applicant-detail-position"></dd></div>
      <div><dt>Date applied</dt><dd id="applicant-detail-submitted"></dd></div>
      <div><dt>Status</dt><dd id="applicant-detail-status"></dd></div>
    </dl>
  </div>
</dialog>
