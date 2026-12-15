<?php
$employeeCount = (int) ($dashboardEmployeeCount ?? 0);
$presentToday = (int) ($dashboardPresentToday ?? 0);
$attendanceTotal = (int) ($dashboardAttendanceTotal ?? 0);
$attendanceRate = $attendanceTotal > 0 ? (int) round(($presentToday / $attendanceTotal) * 100) : 0;
$encodeChart = static fn (array $series): string => json_encode($series, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$dashboardSignature = hash('sha256', json_encode([
  $employeeCount, $presentToday, $attendanceTotal, $pendingApplicantCount ?? 0,
  $dashboardPayrollGross ?? 0, $dashboardPayrollDeductions ?? 0, $dashboardPayrollNet ?? 0,
  $attendanceWeekSeries ?? [], $attendanceMonthSeries ?? [], $payrollCurrentMonthSeries ?? [],
  $payrollSixMonthSeries ?? [], $dashboardRecentTransactions ?? [],
], JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR));
?>
<span class="dashboard-refresh-signature" data-dashboard-signature="<?= esc($dashboardSignature, 'attr') ?>" hidden></span>
<div class="stats-grid admin-stats">
  <article class="stat-card"><div class="stat-icon green" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0m2-12a3 3 0 1 1 0 6m1.5 2a5 5 0 0 1 3 4"/></svg></div><div><small>Active employees</small><strong><?= number_format($employeeCount) ?></strong><em>Current active staff</em></div></article>
  <article class="stat-card"><div class="stat-icon blue" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3.5" y="5" width="17" height="16" rx="2"/><path d="M7.5 3v4m9-4v4M4 9.5h16m-11 4 2 2 4-4"/></svg></div><div><small>Today's attendance</small><strong><?= number_format($presentToday) ?> / <?= number_format($attendanceTotal) ?></strong><em><?= $attendanceRate ?>% present today</em></div></article>
  <article class="stat-card"><div class="stat-icon orange" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0m2-14v6m-3-3h6"/></svg></div><div><small>Pending applicants</small><strong><?= esc((string) ($pendingApplicantCount ?? 0)) ?></strong><em><a href="#" data-admin="applicants">Review applicants &#8594;</a></em></div></article>
  <article class="stat-card"><div class="stat-icon violet" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="6" width="18" height="14" rx="2"/><path d="M3 10h18m-13 5h4m5-10H7a2 2 0 0 0-2 2"/><circle cx="16.5" cy="15" r="1.5"/></svg></div><div><small>Net computed pay</small><strong>&#8369;<?= number_format((float) ($dashboardPayrollNet ?? 0), 2) ?></strong><em>This month after advance deductions</em></div></article>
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
    <button class="button button-secondary dashboard-interpret-toggle" type="button" data-toggle-chart-interpretation="attendance" aria-expanded="false" aria-controls="attendance-chart-insight">Show interpretation</button>
    <section class="dashboard-chart-insight" id="attendance-chart-insight" aria-labelledby="attendance-insight-title" hidden>
      <div class="dashboard-chart-insight-heading"><h3 id="attendance-insight-title">Chart interpretation</h3><p id="attendance-insight-range">Last 7 days</p></div>
      <div class="dashboard-interpretation-metrics" id="attendance-chart-interpretation" aria-live="polite"></div>
      <p class="dashboard-interpretation-note" id="attendance-chart-interpretation-note"></p>
    </section>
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
    <button class="button button-secondary dashboard-interpret-toggle" type="button" data-toggle-chart-interpretation="payroll" aria-expanded="false" aria-controls="payroll-chart-insight">Show interpretation</button>
    <section class="dashboard-chart-insight" id="payroll-chart-insight" aria-labelledby="payroll-insight-title" hidden>
      <div class="dashboard-chart-insight-heading"><h3 id="payroll-insight-title">Chart interpretation</h3><p id="payroll-insight-range">This month</p></div>
      <div class="dashboard-interpretation-metrics" id="payroll-chart-interpretation" aria-live="polite"></div>
      <p class="dashboard-interpretation-note" id="payroll-chart-interpretation-note"></p>
    </section>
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
