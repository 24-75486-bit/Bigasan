<div class="stats-grid">
  <article class="stat-card"><div><small>Hours worked today</small><strong><?= number_format((float) ($todayHours ?? 0), 2) ?> hrs</strong><em><?= esc($todayLabel ?? '') ?></em></div></article>
  <article class="stat-card"><div><small>Today's pay</small><strong>&#8369;<?= number_format((float) ($todayEarnings ?? 0), 2) ?></strong><em>At &#8369;<?= number_format((float) ($hourlyRate ?? 60), 2) ?> per hour</em></div></article>
  <article class="stat-card"><div><small>Hours this month</small><strong><?= number_format((float) ($monthHours ?? 0), 2) ?> hrs</strong><em>Current month</em></div></article>
</div>
<div class="staff-columns staff-page-panels">
  <article class="panel">
    <div class="panel-title"><div><h2>Today's attendance</h2><p><?= esc($todayLabel ?? '') ?></p></div></div>
    <div class="salary-details staff-salary-details">
      <p><span>Time in</span><b><?= esc(! empty($todayRecord['time_in']) ? date('g:i A', strtotime($todayRecord['time_in'])) : 'Not recorded') ?></b></p>
      <p><span>Time out</span><b><?= esc(! empty($todayRecord['time_out']) ? date('g:i A', strtotime($todayRecord['time_out'])) : 'Not recorded') ?></b></p>
      <p><span>Hours so far</span><b><?= number_format((float) ($todayHours ?? 0), 2) ?> hrs</b></p>
      <p class="net"><span>Pay so far</span><b>&#8369;<?= number_format((float) ($todayEarnings ?? 0), 2) ?></b></p>
    </div>
  </article>
  <article class="panel">
    <div class="panel-title"><div><h2>Current month summary</h2><p>Hours and pay from saved time records.</p></div></div>
    <div class="salary-details staff-salary-details">
      <p><span>Hours worked</span><b><?= number_format((float) ($monthHours ?? 0), 2) ?> hrs</b></p>
      <p class="net"><span>Computed pay</span><b>&#8369;<?= number_format((float) ($monthEarnings ?? 0), 2) ?></b></p>
    </div>
  </article>
</div>
<article class="panel staff-detail-panel">
  <div class="panel-title"><div><h2>Daily attendance records</h2><p>All saved attendance dates are shown, newest first. Hours and pay use your recorded time in/out at &#8369;<?= number_format((float) ($hourlyRate ?? 60), 2) ?> per hour.</p></div></div>
  <div class="table-wrap"><table><thead><tr><th>Date</th><th>Time in</th><th>Time out</th><th>Hours worked</th><th>Computed pay</th><th>Status</th></tr></thead><tbody>
    <?php foreach (($attendanceRecords ?? []) as $record): ?>
      <tr><td><?= esc(date('M j, Y', strtotime($record['attendance_date']))) ?><?= $record['attendance_date'] === ($todayDate ?? '') ? ' (Today)' : '' ?></td><td><?= esc(! empty($record['time_in']) ? date('g:i A', strtotime($record['time_in'])) : '—') ?></td><td><?= esc(! empty($record['time_out']) ? date('g:i A', strtotime($record['time_out'])) : '—') ?></td><td><?= number_format((float) ($record['hours_worked'] ?? 0), 2) ?></td><td>&#8369;<?= number_format((float) ($record['daily_earnings'] ?? 0), 2) ?></td><td><?= esc(ucfirst($record['status'])) ?></td></tr>
    <?php endforeach; ?>
    <?php if (($attendanceRecords ?? []) === []): ?><tr><td colspan="6">No attendance records this month yet.</td></tr><?php endif; ?>
  </tbody></table></div>
</article>
