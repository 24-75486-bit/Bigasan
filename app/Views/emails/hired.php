<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;padding:28px;background:#f4f8f4;font-family:Arial,sans-serif;color:#24382c">
  <main style="max-width:620px;margin:auto;padding:32px;background:#fff;border:1px solid #dce6dd;border-radius:12px">
    <p style="color:#237942;font-weight:bold;letter-spacing:.08em;text-transform:uppercase">Jun &amp; Bebot's Rice Retailer</p>
    <h1 style="color:#183d2a">Congratulations, <?= esc($name) ?>!</h1>
    <p>We are happy to let you know that you have been hired as <strong><?= esc($position) ?></strong>. Your staff account is ready.</p>
    <h2 style="font-size:18px">Your first sign-in details</h2>
    <p><strong>Email:</strong> <?= esc($email) ?><br><strong>Temporary password:</strong> <code style="font-size:16px"><?= esc($temporaryPassword) ?></code></p>
    <p>For your security, this temporary password works only to start your first sign-in. You will be asked to create and confirm a new password before opening the staff portal.</p>
    <p><a href="<?= esc($loginUrl, 'attr') ?>" style="display:inline-block;padding:12px 20px;border-radius:7px;background:#237942;color:#fff;text-decoration:none;font-weight:bold">Open staff sign in</a></p>
    <p>If you did not apply for this position, contact the store administrator.</p>
  </main>
</body>
</html>
