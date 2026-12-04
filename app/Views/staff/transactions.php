<?= view('staff/transactions_history', get_defined_vars()) ?>
<?php return; ?>
<div class="stats-grid">
  <article class="stat-card"><div><small>Payments this month</small><strong>&#8369;24,000</strong><em>2 salary payments</em></div></article>
  <article class="stat-card"><div><small>Other earnings</small><strong>&#8369;1,000</strong><em>Bonus and allowance</em></div></article>
  <article class="stat-card"><div><small>Deductions</small><strong>&#8369;500</strong><em>This month</em></div></article>
</div>
<article class="panel staff-detail-panel">
  <div class="panel-title"><div><h2>Transaction history</h2><p>Your salary payments, bonuses, and deductions</p></div></div>
  <div class="table-wrap"><table><thead><tr><th>Transaction</th><th>Description</th><th>Date</th><th>Amount</th><th>Status</th></tr></thead>
    <tbody>
      <tr><td>Salary</td><td>September payroll</td><td>Sep 30, 2026</td><td>&#8369;12,000</td><td><span class="staff-status paid">Paid</span></td></tr>
      <tr><td>Bonus</td><td>Attendance bonus</td><td>Sep 20, 2026</td><td>&#8369;1,000</td><td><span class="staff-status paid">Paid</span></td></tr>
      <tr><td>Deduction</td><td>Uniform installment</td><td>Sep 15, 2026</td><td>&minus;&#8369;500</td><td><span class="staff-status processed">Processed</span></td></tr>
      <tr><td>Salary</td><td>August payroll</td><td>Aug 31, 2026</td><td>&#8369;12,000</td><td><span class="staff-status paid">Paid</span></td></tr>
    </tbody>
  </table></div>
</article>
