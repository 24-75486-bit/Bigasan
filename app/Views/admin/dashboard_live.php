<?php
$employeeCount = (int) ($dashboardEmployeeCount ?? 0);
$presentToday = (int) ($dashboardPresentToday ?? 0);
$attendanceTotal = (int) ($dashboardAttendanceTotal ?? 0);
$attendanceRate = $attendanceTotal > 0 ? (int) round(($presentToday / $attendanceTotal) * 100) : 0;
$encodeChart = static fn (array $series): string => json_encode($series, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<div class="stats-grid admin-stats">
  <article class="stat-card"><div class="stat-icon green">&#9811;</div><div><small>Active employees</small><strong><?= number_format($employeeCount) ?></strong><em>Current active staff</em></div></article>
  <article class="stat-card"><div class="stat-icon blue">&#9635;</div><div><small>Today's attendance</small><strong><?= number_format($presentToday) ?> / <?= number_format($attendanceTotal) ?></strong><em><?= $attendanceRate ?>% present today</em></div></article>
  <article class="stat-card"><div class="stat-icon orange">&#9819;</div><div><small>Pending applicants</small><strong><?= esc((string) ($pendingApplicantCount ?? 0)) ?></strong><em><a href="#" data-admin="applicants">Review applicants &#8594;</a></em></div></article>
  <article class="stat-card"><div class="stat-icon violet">&#8369;</div><div><small>Net computed pay</small><strong>&#8369;<?= number_format((float) ($dashboardPayrollNet ?? 0), 2) ?></strong><em>This month after advance deductions</em></div></article>
</div>

<div class="dashboard-charts-grid">
  <article class="panel dashboard-chart-panel">
    <div class="panel-title dashboard-chart-heading">
      <div><h2>Attendance Summary</h2><p id="attendance-chart-subtitle">Present and absent employee-days</p></div>
      <div class="dashboard-chart-filters" role="group" aria-label="Attendance chart range">
        <button class="active" type="button" data-dashboard-range="attendance-week">7 days</button>
        <button type="button" data-dashboard-range="attendance-month">This month</button>
      </div>
    </div>
    <div class="chart-legend"><i class="present-dot"></i> Present <i class="absent-dot"></i> Absent</div>
    <div class="interactive-chart" id="attendance-chart" role="img" aria-label="Attendance chart"></div>
    <p class="chart-point-detail" id="attendance-chart-detail" aria-live="polite">Select a bar to see the daily totals.</p>
    <script type="application/json" id="attendance-week-data"><?= $encodeChart($attendanceWeekSeries ?? []) ?></script>
    <script type="application/json" id="attendance-month-data"><?= $encodeChart($attendanceMonthSeries ?? []) ?></script>
  </article>

  <article class="panel dashboard-chart-panel">
    <div class="panel-title dashboard-chart-heading">
      <div><h2>Payroll Summary</h2><p id="payroll-chart-subtitle">Computed attendance pay, less recorded advance deductions</p></div>
      <div class="dashboard-chart-filters" role="group" aria-label="Payroll chart range">
        <button class="active" type="button" data-dashboard-range="payroll-month">This month</button>
        <button type="button" data-dashboard-range="payroll-six-months">6 months</button>
      </div>
    </div>
    <div class="chart-legend"><i class="pay-gross-dot"></i> Gross pay <i class="pay-net-dot"></i> Net pay</div>
    <div class="interactive-chart payroll-interactive-chart" id="payroll-chart" role="img" aria-label="Computed payroll chart"></div>
    <p class="chart-point-detail" id="payroll-chart-detail" aria-live="polite">Select a bar to see the pay breakdown.</p>
    <div class="payroll-month-totals"><span>Gross <b>&#8369;<?= number_format((float) ($dashboardPayrollGross ?? 0), 2) ?></b></span><span>Advance deductions <b>&#8369;<?= number_format((float) ($dashboardPayrollDeductions ?? 0), 2) ?></b></span><span>Net <b>&#8369;<?= number_format((float) ($dashboardPayrollNet ?? 0), 2) ?></b></span></div>
    <script type="application/json" id="payroll-month-data"><?= $encodeChart($payrollCurrentMonthSeries ?? []) ?></script>
    <script type="application/json" id="payroll-six-months-data"><?= $encodeChart($payrollSixMonthSeries ?? []) ?></script>
  </article>
</div>

<article class="panel dashboard-transactions-panel">
  <div class="panel-title"><div><h2>Recent Transactions</h2><p>Latest recorded payroll transactions and advance deductions</p></div></div>
  <div class="table-wrap"><table><thead><tr><th>Type</th><th>Employee / details</th><th>Amount</th><th>Date</th><th>Status</th></tr></thead><tbody>
    <?php foreach (($dashboardRecentTransactions ?? []) as $transaction): ?>
      <?php $amount = (float) $transaction['amount']; $status = strtolower((string) $transaction['status']); ?>
      <tr>
        <td><?= esc($transaction['type']) ?></td>
        <td><?= esc($transaction['description']) ?></td>
        <td class="<?= $amount < 0 ? 'dashboard-deduction-amount' : '' ?>"><?= $amount < 0 ? '&#8722;' : '' ?>&#8369;<?= number_format(abs($amount), 2) ?></td>
        <td><?= esc(date('M j, Y', strtotime($transaction['date']))) ?></td>
        <td><span class="dashboard-transaction-status status-<?= esc($status, 'attr') ?>"><?= esc(ucfirst($status)) ?></span></td>
      </tr>
    <?php endforeach; ?>
    <?php if (($dashboardRecentTransactions ?? []) === []): ?><tr><td colspan="5" class="applicant-empty">No payroll transactions recorded yet.</td></tr><?php endif; ?>
  </tbody></table></div>
</article>
