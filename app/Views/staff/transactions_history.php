<?php $transactions = $transactions ?? []; ?>
<div class="stats-grid">
  <article class="stat-card"><div><small>Salary received this month</small><strong>&#8369;<?= number_format((float) ($transactionSalaryPaidThisMonth ?? 0), 2) ?></strong><em>Approved salary payouts</em></div></article>
  <article class="stat-card"><div><small>Advance deductions this month</small><strong>&#8369;<?= number_format((float) ($transactionDeductionsThisMonth ?? 0), 2) ?></strong><em>Installments deducted from computed pay</em></div></article>
  <article class="stat-card"><div><small>Advance balance remaining</small><strong>&#8369;<?= number_format((float) ($transactionAdvanceOutstanding ?? 0), 2) ?></strong><em>Pending and approved advances</em></div></article>
</div>
<article class="panel staff-detail-panel">
  <div class="panel-title"><div><h2>Transaction history</h2><p>Salary activity, deductions, and receipts recorded for your account.</p></div></div>
  <div class="table-wrap"><table><thead><tr><th>Transaction</th><th>Description</th><th>Date</th><th>Amount</th><th>Status</th><th>Receipt</th></tr></thead>
    <tbody>
      <?php foreach ($transactions as $transaction): ?>
        <?php $isDeduction = $transaction['type'] === 'deduction'; $receipt = $transaction['receipt'] ?? null; ?>
        <tr>
          <td><?= esc(ucfirst(str_replace('_', ' ', $transaction['type']))) ?></td>
          <td><?= esc($transaction['description']) ?></td>
          <td><?= esc(date('M j, Y', strtotime($transaction['date']))) ?></td>
          <td><?= $isDeduction ? '&#8722;' : '' ?>&#8369;<?= number_format((float) $transaction['amount'], 2) ?></td>
          <td><span class="staff-status <?= esc(strtolower($transaction['status']), 'attr') ?>"><?= esc(ucfirst($transaction['status'])) ?></span></td>
          <td><?php if ($receipt !== null): ?><button class="button button-secondary staff-receipt-button" type="button" data-view-repayment-receipt data-number="<?= esc($receipt['number'], 'attr') ?>" data-amount="<?= esc(number_format((float) $receipt['amount'], 2, '.', ''), 'attr') ?>" data-before="<?= esc(number_format((float) $receipt['balanceBefore'], 2, '.', ''), 'attr') ?>" data-after="<?= esc(number_format((float) $receipt['balanceAfter'], 2, '.', ''), 'attr') ?>" data-period="<?= esc($receipt['salaryPeriod'], 'attr') ?>" data-date="<?= esc($receipt['date'], 'attr') ?>">View receipt</button><?php else: ?>&#8212;<?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if ($transactions === []): ?><tr><td colspan="6" class="applicant-empty">No transactions have been recorded yet.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</article>

<dialog class="product-edit-dialog staff-receipt-dialog" id="staff-repayment-receipt-dialog" aria-labelledby="staff-receipt-title">
  <div class="product-edit-form">
    <div class="panel-title"><div><h2 id="staff-receipt-title">Salary advance repayment receipt</h2><p id="staff-receipt-number"></p></div><button class="icon-button" type="button" data-close-staff-receipt aria-label="Close">&#215;</button></div>
    <p class="receipt-store-name">Jun &amp; Bebot's Rice Retailer</p>
    <dl class="repayment-receipt-summary">
      <div><dt>Deducted from salary</dt><dd id="staff-receipt-amount"></dd></div>
      <div><dt>Advance balance before</dt><dd id="staff-receipt-before"></dd></div>
      <div><dt>Advance balance after</dt><dd id="staff-receipt-after"></dd></div>
      <div><dt>Salary period</dt><dd id="staff-receipt-period"></dd></div>
      <div><dt>Date processed</dt><dd id="staff-receipt-date"></dd></div>
    </dl>
    <p class="receipt-thank-you">This receipt confirms the salary deduction recorded for your advance repayment.</p>
  </div>
</dialog>
