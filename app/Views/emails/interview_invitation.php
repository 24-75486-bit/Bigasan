<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Interview invitation</title></head>
<body style="margin:0;padding:32px 16px;background:#f3f8f1;font-family:Arial,Helvetica,sans-serif;color:#18372c">
  <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="max-width:620px;margin:0 auto;background:#fff;border:1px solid #dce9dc;border-radius:14px;overflow:hidden">
    <tr><td style="padding:24px 32px;background:#168452;color:#fff"><strong style="font-size:19px"><?= esc($storeName) ?></strong><div style="margin-top:5px;font-size:13px;color:#e8f5e8">Interview invitation</div></td></tr>
    <tr><td style="padding:32px">
      <h1 style="margin:0 0 16px;font-size:24px">Hello, <?= esc($name) ?>!</h1>
      <p style="color:#53665b;line-height:1.7">Thank you for applying for the <strong><?= esc($position) ?></strong> position. We would like to invite you for an interview.</p>
      <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="margin:22px 0;background:#eff7ed;border-radius:9px"><tr><td style="padding:18px 20px;line-height:1.8;color:#315440">
        <strong>Interview date:</strong> <?= esc($interviewDate) ?><br>
        <strong>Interview time:</strong> <?= esc($interviewTime) ?><br>
        <strong>Store:</strong> <?= esc($storeName) ?><br>
        <strong>Address:</strong> <?= esc($storeAddress) ?><br>
        <strong>Map coordinates:</strong> 14&deg;02&#39;19.4&quot;N 120&deg;39&#39;01.8&quot;E
        <p style="margin:15px 0 0"><a href="https://www.google.com/maps/search/?api=1&amp;query=14.0387222%2C120.6505000" target="_blank" rel="noopener noreferrer" style="display:inline-block;padding:11px 16px;border-radius:7px;background:#168452;color:#fff;text-decoration:none;font-size:13px;font-weight:700">Open exact location in Google Maps</a></p>
      </td></tr></table>
      <p style="color:#53665b;line-height:1.7">Please arrive on time and bring any information or documents relevant to your application. If you need to ask about this schedule, reply to this email.</p>
      <p style="margin-top:24px;color:#53665b;line-height:1.7">We look forward to meeting you.<br><strong style="color:#18372c"><?= esc($storeName) ?></strong></p>
    </td></tr>
    <tr><td style="padding:15px 32px;background:#f7faf5;border-top:1px solid #e5eee4;color:#738178;font-size:12px">This email was sent because you applied to <?= esc($storeName) ?>.</td></tr>
  </table>
</body>
</html>
