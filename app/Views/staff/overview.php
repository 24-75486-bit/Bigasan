<?php $todayRecord = $todayRecord ?? null; $advanceRequests = $advanceRequests ?? []; $pendingAdvanceCount = count(array_filter($advanceRequests, static fn (array $request): bool => $request['status'] === 'pending')); ?>
<div class="stats-grid">
  <article class="stat-card"><div class="stat-icon green">&#10003;</div><div><small>Attendance today</small><strong><?= ! empty($todayRecord['time_in']) ? 'Present' : 'Not clocked in' ?></strong><em><?= ! empty($todayRecord['time_in']) ? 'Time in at ' . esc(date('g:i A', strtotime($todayRecord['time_in']))) : esc($todayLabel ?? '') ?></em></div></article>
  <article class="stat-card"><div class="stat-icon blue">&#8369;</div><div><small>Net pay this month</small><strong>&#8369;<?= number_format((float) ($monthNetEarnings ?? $monthEarnings ?? 0), 2) ?></strong><em><?= number_format((float) ($monthDeductions ?? 0), 2) ?> advance repayment deducted</em></div></article>
  <article class="stat-card"><div class="stat-icon orange">&#9633;</div><div><small>Pending advances</small><strong><?= $pendingAdvanceCount ?></strong><em><a href="#" data-staff="salary">View salary details &#8594;</a></em></div></article>
</div>
<div class="staff-columns">
  <article class="panel">
    <div class="panel-title"><div><h2>Today's attendance</h2><p><?= esc($todayLabel ?? '') ?></p></div></div>
    <div class="salary-details staff-salary-details">
      <p><span>Time in</span><b><?= esc(! empty($todayRecord['time_in']) ? date('g:i A', strtotime($todayRecord['time_in'])) : 'Not recorded') ?></b></p>
      <p><span>Time out</span><b><?= esc(! empty($todayRecord['time_out']) ? date('g:i A', strtotime($todayRecord['time_out'])) : 'Not recorded') ?></b></p>
      <p><span>Hours worked</span><b><?= number_format((float) ($todayHours ?? 0), 2) ?> hrs</b></p>
      <p class="net"><span>Today's computed pay</span><b>&#8369;<?= number_format((float) ($todayEarnings ?? 0), 2) ?></b></p>
    </div>
  </article>
  <article class="panel">
    <div class="panel-title"><div><h2>Month to date</h2><p>Pay calculated from attendance at &#8369;<?= number_format((float) ($hourlyRate ?? 60), 2) ?> per hour.</p></div></div>
    <div class="salary-details staff-salary-details"><p><span>Total hours</span><b><?= number_format((float) ($monthHours ?? 0), 2) ?> hrs</b></p><p><span>Gross computed pay</span><b>&#8369;<?= number_format((float) ($monthEarnings ?? 0), 2) ?></b></p><p><span>Advance repayments</span><b>&#8369;<?= number_format((float) ($monthDeductions ?? 0), 2) ?></b></p><p class="net"><span>Net pay</span><b>&#8369;<?= number_format((float) ($monthNetEarnings ?? $monthEarnings ?? 0), 2) ?></b></p></div>
    <button class="button button-secondary" type="button" data-staff="attendance">View attendance</button>
  </article>
</div>
