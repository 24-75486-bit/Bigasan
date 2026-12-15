<?php
$reportJsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
$reportSeries = static fn (array $series): string => json_encode($series, $reportJsonFlags);
$reportSignature = hash('sha256', json_encode([
  $reportMonthLabel ?? '', $reportAttendanceRows ?? [], $reportStaffSummaries ?? [],
  $reportAttendanceWeekSeries ?? [], $reportAttendanceMonthSeries ?? [], $reportPayrollMonthSeries ?? [],
], JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR));
?>
<section class="reports-center" data-report-signature="<?= esc($reportSignature, 'attr') ?>" aria-labelledby="reports-heading">
  <header class="panel reports-heading-panel">
    <div><span class="report-option-kicker">MONTHLY OVERVIEW</span><h2 id="reports-heading">Attendance &amp; Payroll Reports</h2><p>Staff attendance records, work hours, and computed pay for <?= esc($reportMonthLabel ?? '') ?>.</p></div>
    <span class="report-period-badge"><?= esc($reportMonthLabel ?? '') ?></span>
  </header>

  <div class="stats-grid reports-stat-grid" aria-label="Monthly report totals">
    <article class="stat-card"><div class="stat-icon blue" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4.5h6M8.5 10h7m-7 4h7m-7 4h4"/></svg></div><div><small>Saved attendance records</small><strong><?= number_format((int) ($reportAttendanceRecordCount ?? 0)) ?></strong><em>Attendance rows this month</em></div></article>
    <article class="stat-card"><div class="stat-icon green" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16.5 9"/></svg></div><div><small>Present employee-days</small><strong><?= number_format((int) ($reportPresentCount ?? 0)) ?></strong><em>Recorded as present</em></div></article>
    <article class="stat-card"><div class="stat-icon orange" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3.5" y="5" width="17" height="16" rx="2"/><path d="M7.5 3v4m9-4v4M4 9.5h16m-5 3 4 4m0-4-4 4"/></svg></div><div><small>Absent employee-days</small><strong><?= number_format((int) ($reportAbsentCount ?? 0)) ?></strong><em>Past scheduled days counted as absent</em></div></article>
    <article class="stat-card"><div class="stat-icon violet" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/></svg></div><div><small>Total hours worked</small><strong><?= number_format((float) ($reportHoursTotal ?? 0), 2) ?></strong><em>From saved staff attendance</em></div></article>
    <article class="stat-card"><div class="stat-icon green" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="6" width="18" height="14" rx="2"/><path d="M3 10h18m-13 5h4m5-11H7a2 2 0 0 0-2 2"/><circle cx="16.5" cy="15" r="1.5"/></svg></div><div><small>Gross computed pay</small><strong>&#8369;<?= number_format((float) ($reportGrossTotal ?? 0), 2) ?></strong><em>Recorded hours and hourly rates</em></div></article>
    <article class="stat-card"><div class="stat-icon orange" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="6" width="18" height="14" rx="2"/><path d="M3 10h18m-13 5h4m7-10H7a2 2 0 0 0-2 2m11 6v4m-2-2 2 2 2-2"/></svg></div><div><small>Advance repayments</small><strong>&#8369;<?= number_format((float) ($reportDeductionTotal ?? 0), 2) ?></strong><em>Recorded for this pay period</em></div></article>
  </div>

  <div class="dashboard-charts-grid reports-charts-grid">
    <article class="panel dashboard-chart-panel">
      <div class="panel-title dashboard-chart-heading"><div><h2>Attendance trend</h2><p id="attendance-chart-subtitle">Present and absent employee-days</p></div><div class="dashboard-chart-filters" role="group" aria-label="Attendance report range"><button class="active" type="button" data-dashboard-range="attendance-week">7 days</button><button type="button" data-dashboard-range="attendance-month">This month</button></div></div>
      <div class="chart-legend"><i class="present-dot"></i> Present <i class="absent-dot"></i> Absent</div>
      <div class="interactive-chart" id="attendance-chart" role="img" aria-label="Attendance report chart"></div>
      <p class="chart-point-detail" id="attendance-chart-detail" aria-live="polite">Select a bar to see attendance totals.</p>
      <button class="button button-secondary dashboard-interpret-toggle" type="button" data-toggle-chart-interpretation="attendance" aria-expanded="false" aria-controls="attendance-chart-insight">Show interpretation</button>
      <section class="dashboard-chart-insight" id="attendance-chart-insight" aria-labelledby="attendance-insight-title" hidden><div class="dashboard-chart-insight-heading"><h3 id="attendance-insight-title">Attendance interpretation</h3><p id="attendance-insight-range">Last 7 days</p></div><div class="dashboard-interpretation-metrics" id="attendance-chart-interpretation" aria-live="polite"></div><p class="dashboard-interpretation-note" id="attendance-chart-interpretation-note"></p></section>
      <script type="application/json" id="attendance-week-data"><?= $reportSeries($reportAttendanceWeekSeries ?? []) ?></script>
      <script type="application/json" id="attendance-month-data"><?= $reportSeries($reportAttendanceMonthSeries ?? []) ?></script>
    </article>

    <article class="panel dashboard-chart-panel">
      <div class="panel-title dashboard-chart-heading"><div><h2>Computed payroll trend</h2><p id="payroll-chart-subtitle">Computed pay grouped by week this month</p></div></div>
      <div class="chart-legend"><i class="pay-gross-dot"></i> Gross pay <i class="pay-net-dot"></i> Net after repayments</div>
      <div class="interactive-chart payroll-interactive-chart" id="payroll-chart" role="img" aria-label="Computed payroll report chart"></div>
      <p class="chart-point-detail" id="payroll-chart-detail" aria-live="polite">Select a bar to see computed pay.</p>
      <button class="button button-secondary dashboard-interpret-toggle" type="button" data-toggle-chart-interpretation="payroll" aria-expanded="false" aria-controls="payroll-chart-insight">Show interpretation</button>
      <section class="dashboard-chart-insight" id="payroll-chart-insight" aria-labelledby="payroll-insight-title" hidden><div class="dashboard-chart-insight-heading"><h3 id="payroll-insight-title">Payroll interpretation</h3><p id="payroll-insight-range">This month, grouped by week</p></div><div class="dashboard-interpretation-metrics" id="payroll-chart-interpretation" aria-live="polite"></div><p class="dashboard-interpretation-note" id="payroll-chart-interpretation-note"></p></section>
      <div class="payroll-month-totals"><span>Gross <b>&#8369;<?= number_format((float) ($reportGrossTotal ?? 0), 2) ?></b></span><span>Advance repayments <b>&#8369;<?= number_format((float) ($reportDeductionTotal ?? 0), 2) ?></b></span><span>Net <b>&#8369;<?= number_format((float) ($reportNetTotal ?? 0), 2) ?></b></span></div>
      <script type="application/json" id="payroll-month-data"><?= $reportSeries($reportPayrollMonthSeries ?? []) ?></script>
      <script type="application/json" id="payroll-six-months-data">[]</script>
    </article>
  </div>

  <article class="panel reports-table-panel">
    <div class="panel-title"><div><h2>Attendance by staff</h2><p>Monthly attendance totals and hours for each employee.</p></div><label class="admin-table-search">Search staff<input type="search" data-table-search placeholder="Name or position" autocomplete="off"></label></div>
    <p class="table-search-status" data-table-search-status aria-live="polite"></p>
    <div class="table-wrap"><table><thead><tr><th>Staff</th><th>Position</th><th>Saved records</th><th>Present days</th><th>Absent days</th><th>Hours</th><th>Gross computed pay</th></tr></thead><tbody>
      <?php foreach (($reportStaffSummaries ?? []) as $staff): ?><tr><td data-label="Staff"><?= esc($staff['name']) ?></td><td data-label="Position"><?= esc($staff['position']) ?></td><td data-label="Saved records"><?= number_format((int) $staff['records']) ?></td><td data-label="Present days"><?= number_format((int) $staff['present']) ?></td><td data-label="Absent days"><?= number_format((int) $staff['absent']) ?></td><td data-label="Hours"><?= number_format((float) $staff['hours'], 2) ?></td><td data-label="Gross pay">&#8369;<?= number_format((float) $staff['gross'], 2) ?></td></tr><?php endforeach; ?>
      <?php if (($reportStaffSummaries ?? []) === []): ?><tr><td colspan="7" class="applicant-empty">No staff attendance is available for this month.</td></tr><?php endif; ?>
    </tbody></table></div>
  </article>

  <article class="panel reports-table-panel">
    <div class="panel-title"><div><h2>Daily attendance records</h2><p>Clock-in and clock-out times, status, hours, and computed pay.</p></div><label class="admin-table-search">Search attendance<input type="search" data-table-search placeholder="Staff, date, or status" autocomplete="off"></label></div>
    <p class="table-search-status" data-table-search-status aria-live="polite"></p>
    <div class="table-wrap"><table><thead><tr><th>Staff</th><th>Position</th><th>Date</th><th>Status</th><th>Clock in</th><th>Clock out</th><th>Hours</th><th>Computed pay</th></tr></thead><tbody>
      <?php foreach (($reportAttendanceRows ?? []) as $row): ?><tr><td data-label="Staff"><?= esc($row['name']) ?></td><td data-label="Position"><?= esc($row['position']) ?></td><td data-label="Date"><?= esc(date('M j, Y', strtotime($row['date']))) ?></td><td data-label="Status"><span class="attendance-status status-<?= esc($row['status'], 'attr') ?>"><?= esc($row['status'] === 'not-recorded' ? 'Not recorded' : ucfirst($row['status'])) ?></span></td><td data-label="Clock in"><?= esc($row['timeIn']) ?></td><td data-label="Clock out"><?= esc($row['timeOut']) ?></td><td data-label="Hours"><?= number_format((float) $row['hours'], 2) ?></td><td data-label="Computed pay">&#8369;<?= number_format((float) $row['pay'], 2) ?></td></tr><?php endforeach; ?>
      <?php if (($reportAttendanceRows ?? []) === []): ?><tr><td colspan="8" class="applicant-empty">No attendance records are available for this month.</td></tr><?php endif; ?>
    </tbody></table></div>
  </article>

  <article class="panel reports-table-panel">
    <div class="panel-title"><div><h2>Salary summary by staff</h2><p>Gross computed pay less advance repayments recorded for this salary period.</p></div><label class="admin-table-search">Search salary<input type="search" data-table-search placeholder="Staff or position" autocomplete="off"></label></div>
    <p class="table-search-status" data-table-search-status aria-live="polite"></p>
    <div class="table-wrap"><table><thead><tr><th>Staff</th><th>Position</th><th>Gross computed pay</th><th>Advance repayments</th><th>Net computed pay</th></tr></thead><tbody>
      <?php foreach (($reportStaffSummaries ?? []) as $staff): ?><tr><td data-label="Staff"><?= esc($staff['name']) ?></td><td data-label="Position"><?= esc($staff['position']) ?></td><td data-label="Gross pay">&#8369;<?= number_format((float) $staff['gross'], 2) ?></td><td data-label="Advance repayments">&#8369;<?= number_format((float) $staff['deductions'], 2) ?></td><td data-label="Net pay">&#8369;<?= number_format((float) $staff['net'], 2) ?></td></tr><?php endforeach; ?>
      <?php if (($reportStaffSummaries ?? []) === []): ?><tr><td colspan="5" class="applicant-empty">No salary data is available for this month.</td></tr><?php endif; ?>
    </tbody></table></div>
  </article>
</section>
