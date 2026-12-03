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
