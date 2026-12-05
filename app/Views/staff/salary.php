<?php $employee = $employee ?? null; $advanceRequests = $advanceRequests ?? []; ?>
<?php $salaryRequests = $salaryRequests ?? []; $advanceEligible = (bool) ($advanceEligible ?? false); $presentDays = (int) ($presentDays ?? 0); ?>
<div class="stats-grid">
  <article class="stat-card"><div><small>Today's hours</small><strong><?= number_format((float) ($todayHours ?? 0), 2) ?></strong><em><?= esc($todayLabel ?? '') ?></em></div></article>
  <article class="stat-card"><div><small>Today's earned pay</small><strong>&#8369;<?= number_format((float) ($todayEarnings ?? 0), 2) ?></strong><em>&#8369;<?= number_format((float) ($hourlyRate ?? 60), 2) ?> per hour</em></div></article>
  <article class="stat-card"><div><small>Net after advance deductions</small><strong>&#8369;<?= number_format((float) ($monthNetEarnings ?? $monthEarnings ?? 0), 2) ?></strong><em>Gross &#8369;<?= number_format((float) ($monthEarnings ?? 0), 2) ?> · <?= number_format((float) ($monthDeductions ?? 0), 2) ?> deducted</em></div></article>
</div>
<div class="staff-columns staff-page-panels">
  <article class="panel">
    <div class="panel-title"><div><h2>Pay summary</h2><p>Calculated from recorded attendance at &#8369;<?= number_format((float) ($hourlyRate ?? 60), 2) ?> per hour.</p></div></div>
    <div class="salary-details staff-salary-details">
      <p><span>Hours worked today</span><b><?= number_format((float) ($todayHours ?? 0), 2) ?> hrs</b></p>
      <p><span>Today's pay</span><b>&#8369;<?= number_format((float) ($todayEarnings ?? 0), 2) ?></b></p>
      <p><span>Hours worked this month</span><b><?= number_format((float) ($monthHours ?? 0), 2) ?> hrs</b></p>
      <p><span>Advance repayments deducted</span><b>&#8369;<?= number_format((float) ($monthDeductions ?? 0), 2) ?></b></p>
      <p class="net"><span>Net pay this month</span><b>&#8369;<?= number_format((float) ($monthNetEarnings ?? $monthEarnings ?? 0), 2) ?></b></p>
      <p><span>Available to request</span><b>&#8369;<?= number_format((float) ($salaryClaimable ?? 0), 2) ?></b></p>
    </div>
    <button class="button full salary-claim-open" type="button" data-amount="<?= esc(number_format((float) ($salaryClaimable ?? 0), 2, '.', ''), 'attr') ?>" <?= (float) ($salaryClaimable ?? 0) <= 0 ? 'disabled' : '' ?>>Request computed salary</button>
    <?php if ((float) ($salaryClaimable ?? 0) <= 0): ?><p class="advance-help">There is no unrequested computed salary available right now.</p><?php endif; ?>
  </article>
  <article class="panel request-panel">
    <div class="panel-title"><div><h2>Salary advance request</h2><p>Advance requests require 5 present days and computed pay.</p></div></div>
    <div class="salary-details staff-salary-details advance-balance">
      <p><span>Present days this month</span><b><?= $presentDays ?> / 5</b></p>
      <p><span>Still to repay (including pending)</span><b>&#8369;<?= number_format((float) ($advanceOutstanding ?? 0), 2) ?></b></p>
      <p><span>Available under the limit</span><b>&#8369;<?= number_format((float) ($advanceAvailable ?? 0), 2) ?></b></p>
    </div>
    <?php if (($advanceAvailable ?? 0) > 0): ?>
      <form id="advance-request-form" class="advance-request-form" data-eligible="<?= $advanceEligible ? 'true' : 'false' ?>" data-available="<?= esc(number_format((float) $advanceAvailable, 2, '.', ''), 'attr') ?>">
        <label class="advance-amount-label" for="advance-amount">Amount requested <small>Maximum &#8369;<?= number_format((float) $advanceAvailable, 2) ?></small></label>
        <div class="advance-input-row"><span aria-hidden="true">&#8369;</span><input id="advance-amount" name="amount" type="number" min="0.01" max="<?= esc(number_format((float) $advanceAvailable, 2, '.', ''), 'attr') ?>" step="0.01" inputmode="decimal" placeholder="Enter amount" required></div>
        <button class="button full advance-submit" type="submit" disabled>Request an advance</button>
        <small class="advance-help"><?= $advanceEligible ? 'Your 5 present days and computed pay meet the advance requirement.' : 'The request stays disabled until you have 5 present days this month and computed pay.' ?></small>
        <p class="advance-form-message" id="advance-form-message" role="status" aria-live="polite"></p>
      </form>
    <?php else: ?>
      <p class="advance-limit-message" role="status">You have reached the &#8369;8,000 advance limit. Pay part of your current advance before requesting again.</p>
    <?php endif; ?>
  </article>
</div>
<article class="panel staff-detail-panel">
  <div class="panel-title"><div><h2>Daily computed pay</h2><p>Saved attendance hours and pay for this month.</p></div></div>
  <div class="table-wrap"><table><thead><tr><th>Date</th><th>Time in</th><th>Time out</th><th>Hours worked</th><th>Computed pay</th></tr></thead><tbody>
    <?php foreach (($monthAttendanceRecords ?? []) as $record): ?>
      <tr><td><?= esc(date('M j, Y', strtotime($record['attendance_date']))) ?></td><td><?= esc(! empty($record['time_in']) ? date('g:i A', strtotime($record['time_in'])) : '—') ?></td><td><?= esc(! empty($record['time_out']) ? date('g:i A', strtotime($record['time_out'])) : '—') ?></td><td><?= number_format((float) $record['hours_worked'], 2) ?> hrs</td><td>&#8369;<?= number_format((float) $record['daily_earnings'], 2) ?></td></tr>
    <?php endforeach; ?>
    <?php if (($monthAttendanceRecords ?? []) === []): ?><tr><td colspan="5">No attendance pay has been calculated this month yet.</td></tr><?php endif; ?>
  </tbody></table></div>
</article>
<dialog id="salary-claim-confirm-dialog" class="applicant-details-dialog" aria-labelledby="salary-claim-title">
  <article class="panel">
    <div class="panel-title"><div><h2 id="salary-claim-title">Request computed salary?</h2><p>Confirm that you want to request <strong id="salary-claim-amount"></strong>.</p></div></div>
    <p id="salary-claim-message" class="advance-form-message" role="status" aria-live="polite"></p>
    <div class="product-edit-actions"><button class="button button-secondary salary-claim-cancel" type="button">No, go back</button><button id="salary-claim-confirm" class="button" type="button">Yes, request salary</button></div>
  </article>
</dialog>
<article class="panel staff-detail-panel">
  <div class="panel-title"><div><h2>Salary requests</h2><p>Track advances and requests to receive computed pay.</p></div></div>
  <div class="table-wrap"><table><thead><tr><th>Date</th><th>Request type</th><th>Amount</th><th>Status</th><th>Still to repay</th></tr></thead><tbody>
    <?php foreach ($salaryRequests as $request): ?>
      <?php $isAdvance = ($request['request_type'] ?? 'advance') === 'advance'; $isOutstanding = $isAdvance && in_array($request['status'], ['pending', 'approved'], true); $remaining = $isOutstanding ? max(0, (float) $request['amount'] - (float) ($request['repaid_amount'] ?? 0)) : 0; ?>
      <tr><td><?= esc(date('M j, Y g:i A', strtotime($request['requested_at']))) ?></td><td><?= $isAdvance ? 'Salary advance' : 'Computed salary payout' ?></td><td>&#8369;<?= number_format((float) $request['amount'], 2) ?></td><td><?= esc(ucfirst($request['status'])) ?></td><td><?= $isAdvance ? '&#8369;' . number_format($remaining, 2) : '—' ?></td></tr>
    <?php endforeach; ?>
    <?php if ($salaryRequests === []): ?><tr><td colspan="5">No salary requests yet.</td></tr><?php endif; ?>
  </tbody></table></div>
</article>
