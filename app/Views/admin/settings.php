<?php $account = $account ?? []; ?>
<section class="panel account-settings-panel">
  <div class="panel-title"><div><h2>Account settings</h2><p>Review your administrator account and security options.</p></div></div>
  <div class="account-settings-grid">
    <article class="account-settings-card">
      <span class="settings-card-kicker">PROFILE</span>
      <h3>Administrator account</h3>
      <dl class="settings-details">
        <div><dt>Name</dt><dd><?= esc((string) ($account['full_name'] ?? 'Administrator')) ?></dd></div>
        <div><dt>Email address</dt><dd><?= esc((string) ($account['email'] ?? '')) ?></dd></div>
        <div><dt>Account type</dt><dd>Administrator</dd></div>
      </dl>
    </article>
    <article class="account-settings-card">
      <span class="settings-card-kicker">SECURITY</span>
      <h3>Password</h3>
      <p>Change your password by verifying a one-time code sent to your administrator email.</p>
      <?php if (! empty($account['email'])): ?><button class="button" type="button" data-settings-password-reset="<?= esc((string) $account['email'], 'attr') ?>">Change password</button><?php endif; ?>
    </article>
    <article class="account-settings-card settings-system-card">
      <span class="settings-card-kicker">STORE SETTINGS</span>
      <h3>Jun &amp; Bebot’s Rice Retailer</h3>
      <p>Currency: Philippine peso (₱) <span aria-hidden="true">·</span> Time zone: Asia/Manila</p>
    </article>
  </div>
</section>

<section class="panel admin-archives-panel">
  <div class="panel-title"><div><h2>Archive</h2><p>Archived employees, products, and applicants stay here until restored.</p></div></div>

  <div class="panel-title archive-section-title"><div><h3>Employees</h3><p>Restoring reactivates the original profile and linked login; attendance and payroll history remain connected.</p></div></div>
  <div class="table-wrap"><table><thead><tr><th>Name</th><th>Position</th><th>Email</th><th>Address</th><th>Employee code</th><th>Archived</th><th>Action</th></tr></thead><tbody>
    <?php foreach (($archivedEmployees ?? []) as $employee): ?>
      <tr><td><?= esc($employee['full_name']) ?></td><td><?= esc($employee['position']) ?></td><td><?= esc($employee['email'] ?? '—') ?></td><td><?= esc($employee['address'] ?? '—') ?></td><td><?= esc($employee['employee_code']) ?></td><td><?= esc(! empty($employee['archived_at']) ? date('M j, Y', strtotime($employee['archived_at'])) : '—') ?></td><td class="archive-row-actions"><button class="button" type="button" data-restore-record data-archive-kind="employee" data-record-id="<?= (int) $employee['id'] ?>" data-record-name="<?= esc($employee['full_name'], 'attr') ?>">Restore</button><button class="button button-danger" type="button" data-permanent-delete data-archive-kind="employee" data-record-id="<?= (int) $employee['id'] ?>" data-record-name="<?= esc($employee['full_name'], 'attr') ?>">Delete permanently</button></td></tr>
    <?php endforeach; ?>
    <?php if (($archivedEmployees ?? []) === []): ?><tr><td colspan="7" class="applicant-empty">No archived employees.</td></tr><?php endif; ?>
  </tbody></table></div>

  <div class="panel-title archive-section-title"><div><h3>Products</h3><p>Restoring makes the product visible on the homepage with its saved picture, description, and prices.</p></div></div>
  <div class="table-wrap"><table><thead><tr><th>Picture</th><th>Product</th><th>Description</th><th>Category</th><th>Price per kilo</th><th>25 kg sack</th><th>Archived</th><th>Action</th></tr></thead><tbody>
    <?php foreach (($archivedProducts ?? []) as $product): ?>
      <?php $photo = (string) ($product['photo'] ?? ''); $photoUrl = str_starts_with($photo, 'uploads/products/') ? base_url($photo) : 'https://images.unsplash.com/' . rawurlencode($photo ?: 'photo-1586201375761-83865001e31c') . '?auto=format&fit=crop&w=160&q=70'; ?>
      <tr><td><img class="product-admin-thumb" src="<?= esc($photoUrl, 'attr') ?>" alt="<?= esc($product['name'], 'attr') ?>"></td><td><?= esc($product['name']) ?></td><td><?= esc($product['description'] ?? '') ?></td><td><?= esc($product['category']) ?></td><td>&#8369;<?= esc(number_format((float) $product['price'], 2)) ?></td><td>&#8369;<?= esc(number_format((float) $product['price'] * 25, 2)) ?></td><td><?= esc(date('M j, Y', strtotime($product['archived_at']))) ?></td><td class="archive-row-actions"><button class="button" type="button" data-restore-record data-archive-kind="product" data-record-id="<?= (int) $product['id'] ?>" data-record-name="<?= esc($product['name'], 'attr') ?>">Restore</button><button class="button button-danger" type="button" data-permanent-delete data-archive-kind="product" data-record-id="<?= (int) $product['id'] ?>" data-record-name="<?= esc($product['name'], 'attr') ?>">Delete permanently</button></td></tr>
    <?php endforeach; ?>
    <?php if (($archivedProducts ?? []) === []): ?><tr><td colspan="8" class="applicant-empty">No archived products.</td></tr><?php endif; ?>
  </tbody></table></div>

  <div class="panel-title archive-section-title"><div><h3>Applicants</h3><p>Restoring returns the complete application and its review status to Applicants.</p></div></div>
  <div class="table-wrap"><table><thead><tr><th>Picture</th><th>Applicant</th><th>Email</th><th>Address</th><th>Position</th><th>Application status</th><th>Interview</th><th>Archived</th><th>Action</th></tr></thead><tbody>
    <?php foreach (($archivedApplicants ?? []) as $applicant): ?>
      <tr><td><?php if (! empty($applicant['photo_url'])): ?><img class="applicant-thumb" src="<?= esc($applicant['photo_url'], 'attr') ?>" alt="Applicant photo"><?php else: ?>No photo<?php endif; ?></td><td><?= esc($applicant['full_name']) ?></td><td><?= esc($applicant['email']) ?></td><td><?= esc($applicant['address'] ?? '—') ?></td><td><?= esc($applicant['position']) ?></td><td><?= esc(match ($applicant['status']) { 'for_review' => 'For review', 'interview_scheduled' => 'Interview scheduled', default => ucfirst($applicant['status']) }) ?></td><td><?= ! empty($applicant['interview_date']) ? esc(date('M j, Y', strtotime($applicant['interview_date'])) . (! empty($applicant['interview_time']) ? ' at ' . date('g:i A', strtotime($applicant['interview_time'])) : '')) : '—' ?></td><td><?= esc(date('M j, Y', strtotime($applicant['archived_at']))) ?></td><td class="archive-row-actions"><button class="button" type="button" data-restore-record data-archive-kind="applicant" data-record-id="<?= (int) $applicant['id'] ?>" data-record-name="<?= esc($applicant['full_name'], 'attr') ?>">Restore</button><button class="button button-danger" type="button" data-permanent-delete data-archive-kind="applicant" data-record-id="<?= (int) $applicant['id'] ?>" data-record-name="<?= esc($applicant['full_name'], 'attr') ?>">Delete permanently</button></td></tr>
    <?php endforeach; ?>
    <?php if (($archivedApplicants ?? []) === []): ?><tr><td colspan="9" class="applicant-empty">No archived applicants.</td></tr><?php endif; ?>
  </tbody></table></div>
  <p class="applicant-admin-message" id="admin-archive-message" role="status" aria-live="polite"></p>
</section>
