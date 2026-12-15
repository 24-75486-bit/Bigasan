<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Welcome to Jun &amp; Bebot's Rice Retailer</title></head>
<body style="margin:0;padding:28px 14px;background:#f3f8f1;font-family:Arial,Helvetica,sans-serif;color:#18372c">
  <div style="display:none;max-height:0;overflow:hidden;opacity:0">Your application was accepted. Find your staff sign-in details inside.</div>
  <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="max-width:620px;margin:0 auto;background:#fff;border:1px solid #dce9dc;border-radius:14px;overflow:hidden">
    <tr><td style="padding:23px 30px;background:#168452;color:#fff"><div style="font-size:18px;font-weight:700">Jun &amp; Bebot's Rice Retailer</div><div style="margin-top:5px;color:#e8f5e8;font-size:13px">Welcome to our team</div></td></tr>
    <tr><td style="padding:32px 30px">
      <p style="margin:0 0 8px;color:#237942;font-size:11px;font-weight:700;letter-spacing:1.2px;text-transform:uppercase">Your application was accepted</p>
      <h1 style="margin:0 0 14px;color:#183d2a;font-size:25px;line-height:1.25">Congratulations, <?= esc($name) ?>!</h1>
      <p style="margin:0;color:#53665b;font-size:15px;line-height:1.7">We are happy to welcome you as a <strong style="color:#18372c"><?= esc($position) ?></strong>. Your staff account is ready.</p>
      <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin:24px 0;background:#eff7ed;border:1px solid #dcebdd;border-radius:10px"><tr><td style="padding:20px 22px;color:#315440;font-size:14px;line-height:1.8">
        <div style="margin-bottom:10px;color:#183d2a;font-size:16px;font-weight:700">Your first sign-in details</div>
        <strong>Email address</strong><br><?= esc($email) ?><br>
        <strong style="display:inline-block;margin-top:9px">Temporary password</strong><br><code style="display:inline-block;margin-top:4px;padding:8px 11px;border:1px solid #d5e6d8;border-radius:6px;background:#fff;color:#087348;font-family:Consolas,monospace;font-size:16px;font-weight:700;letter-spacing:.4px"><?= esc($temporaryPassword) ?></code>
      </td></tr></table>
      <p style="margin:0 0 18px;color:#53665b;font-size:13px;line-height:1.7">For your security, the temporary password is only for your first sign-in. You will be asked to create and confirm a new password before entering the staff portal.</p>
      <p style="margin:22px 0 0"><a href="<?= esc($loginUrl, 'attr') ?>" style="display:inline-block;padding:13px 21px;border-radius:7px;background:#168452;color:#fff;text-decoration:none;font-size:14px;font-weight:700">Open staff sign in</a></p>
      <p style="margin:20px 0 0;color:#66766b;font-size:13px;line-height:1.65">If you did not apply for this position, please contact the store administrator.</p>
    </td></tr>
    <tr><td style="padding:16px 30px;background:#f7faf5;border-top:1px solid #e5eee4;color:#738178;font-size:12px;line-height:1.6">This message was sent by Jun &amp; Bebot's Rice Retailer about your job application.</td></tr>
  </table>
</body>
</html>
