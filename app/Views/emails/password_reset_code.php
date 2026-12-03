<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Password reset code</title></head>
<body style="margin:0;background:#f3f7f4;font-family:Arial,sans-serif;color:#17372b">
  <main style="max-width:520px;margin:32px auto;padding:28px;background:#fff;border:1px solid #dce8df;border-radius:12px">
    <p style="margin:0 0 8px;color:#087348;font-weight:700">Jun &amp; Bebot's Rice Retailer</p>
    <h1 style="margin:0 0 16px;font-size:24px">Reset your password</h1>
    <p>Hello <?= esc($name) ?>,</p>
    <p>Use this one-time code to reset your account password:</p>
    <p style="margin:24px 0;padding:16px;text-align:center;background:#eef7f1;border-radius:8px;font-size:30px;letter-spacing:8px;font-weight:700;color:#087348"><?= esc($code) ?></p>
    <p>This code expires in 10 minutes. If you did not request a password reset, you can ignore this email.</p>
  </main>
</body>
</html>
