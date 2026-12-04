<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Salary advance repayment receipt</title></head>
<body style="margin:0;padding:32px 16px;background:#f5f8f3;font-family:Arial,Helvetica,sans-serif;color:#18372c">
  <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="max-width:620px;margin:0 auto;background:#fff;border:1px solid #e3ebe3;border-radius:14px;overflow:hidden">
    <tr><td style="padding:24px 32px;background:#07583b;color:#fff"><p style="margin:0;color:#e7c66f;font-size:11px;font-weight:bold;letter-spacing:2px;text-transform:uppercase">Jun &amp; Bebot’s</p><p style="margin:5px 0 0;font-size:13px;letter-spacing:1px">RICE RETAILER</p></td></tr>
    <tr><td style="padding:30px 32px">
      <p style="margin:0 0 8px;color:#138455;font-size:11px;font-weight:bold;letter-spacing:1px;text-transform:uppercase">Salary deduction receipt</p>
      <h1 style="margin:0;color:#18372c;font-size:24px">Repayment recorded</h1>
      <p style="margin:10px 0 20px;color:#53665b;font-size:14px;line-height:1.6">Hello <?= esc($name) ?>, this email confirms an installment deducted from your computed pay and applied to your salary advance.</p>
      <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="border:1px solid #dceadf;border-radius:9px;background:#f5f9f3">
        <tr><td style="padding:12px 15px;color:#708078;font-size:12px">Receipt number</td><td style="padding:12px 15px;color:#18372c;font-size:12px;font-weight:bold;text-align:right"><?= esc($receiptNumber) ?></td></tr>
        <tr><td style="padding:12px 15px;border-top:1px solid #e5eee5;color:#708078;font-size:12px">Employee ID</td><td style="padding:12px 15px;border-top:1px solid #e5eee5;color:#18372c;font-size:12px;font-weight:bold;text-align:right"><?= esc($employeeCode) ?></td></tr>
        <tr><td style="padding:12px 15px;border-top:1px solid #e5eee5;color:#708078;font-size:12px">Email</td><td style="padding:12px 15px;border-top:1px solid #e5eee5;color:#18372c;font-size:12px;font-weight:bold;text-align:right"><?= esc($email) ?></td></tr>
        <tr><td style="padding:12px 15px;border-top:1px solid #e5eee5;color:#708078;font-size:12px">Salary period</td><td style="padding:12px 15px;border-top:1px solid #e5eee5;color:#18372c;font-size:12px;font-weight:bold;text-align:right"><?= esc($salaryPeriod) ?></td></tr>
        <tr><td style="padding:12px 15px;border-top:1px solid #e5eee5;color:#708078;font-size:12px">Deduction amount</td><td style="padding:12px 15px;border-top:1px solid #e5eee5;color:#07583b;font-size:16px;font-weight:bold;text-align:right">&#8369;<?= number_format((float) $amount, 2) ?></td></tr>
        <tr><td style="padding:12px 15px;border-top:1px solid #e5eee5;color:#708078;font-size:12px">Advance balance before</td><td style="padding:12px 15px;border-top:1px solid #e5eee5;color:#18372c;font-size:12px;font-weight:bold;text-align:right">&#8369;<?= number_format((float) $balanceBefore, 2) ?></td></tr>
        <tr><td style="padding:12px 15px;border-top:1px solid #e5eee5;color:#708078;font-size:12px">Advance balance after</td><td style="padding:12px 15px;border-top:1px solid #e5eee5;color:#18372c;font-size:12px;font-weight:bold;text-align:right">&#8369;<?= number_format((float) $balanceAfter, 2) ?></td></tr>
        <tr><td style="padding:12px 15px;border-top:1px solid #e5eee5;color:#708078;font-size:12px">Processed on</td><td style="padding:12px 15px;border-top:1px solid #e5eee5;color:#18372c;font-size:12px;font-weight:bold;text-align:right"><?= esc($date) ?></td></tr>
      </table>
      <p style="margin:20px 0 0;color:#53665b;font-size:13px;line-height:1.6">You can also view this receipt in your Staff Portal under <strong>Transactions</strong>. Please contact your administrator if you have questions about this deduction.</p>
    </td></tr>
    <tr><td style="padding:15px 32px;background:#f8faf6;border-top:1px solid #e6ece7;color:#85928a;font-size:11px">Keep this email for your records.</td></tr>
  </table>
</body>
</html>
