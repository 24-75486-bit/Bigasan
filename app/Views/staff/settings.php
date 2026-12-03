<?php $employee = $employee ?? null; ?>
<section class="panel account-settings-panel">
  <div class="panel-title"><div><h2>Account settings</h2><p>Review your staff profile and account security.</p></div></div>
  <?php if ($employee !== null): ?>
    <div class="account-settings-grid">
      <article class="account-settings-card">
        <span class="settings-card-kicker">STAFF PROFILE</span>
        <h3><?= esc($employee['full_name']) ?></h3>
        <dl class="settings-details">
          <div><dt>Email address</dt><dd><?= esc($employee['email']) ?></dd></div>
          <div><dt>Position</dt><dd><?= esc($employee['position']) ?></dd></div>
          <div><dt>Address</dt><dd><?= esc((string) ($employee['address'] ?? 'Not provided')) ?></dd></div>
          <div><dt>Employee ID</dt><dd><?= esc($employee['employee_code']) ?></dd></div>
        </dl>
        <p class="settings-note">Your profile details are managed by your administrator.</p>
      </article>
      <article class="account-settings-card">
        <span class="settings-card-kicker">SECURITY</span>
        <h3>Password</h3>
        <p>Change your password by verifying a one-time code sent to your staff email.</p>
        <button class="button" type="button" data-settings-password-reset="<?= esc($employee['email'], 'attr') ?>">Change password</button>
      </article>
      <article class="account-settings-card settings-system-card">
        <span class="settings-card-kicker">STORE SETTINGS</span>
        <h3>Jun &amp; Bebot’s Rice Retailer</h3>
        <p>Currency: Philippine peso (₱) <span aria-hidden="true">·</span> Time zone: Asia/Manila</p>
      </article>
    </div>
  <?php else: ?>
    <p class="settings-note">Your staff profile could not be loaded. Please sign out and sign in again.</p>
  <?php endif; ?>
</section>
