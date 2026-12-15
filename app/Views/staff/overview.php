<?php $todayRecord = $todayRecord ?? null; $advanceRequests = $advanceRequests ?? []; $pendingAdvanceCount = count(array_filter($advanceRequests, static fn (array $request): bool => $request['status'] === 'pending')); ?>
<div class="stats-grid">
  <article class="stat-card"><div class="stat-icon green"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><use href="#icon-clock" /></svg></div><div><small>Attendance today</small><strong><?= ! empty($todayRecord['time_in']) ? 'Present' : 'Not clocked in' ?></strong><em><?= ! empty($todayRecord['time_in']) ? 'Time in at ' . esc(date('g:i A', strtotime($todayRecord['time_in']))) : esc($todayLabel ?? '') ?></em></div></article>
  <article class="stat-card"><div class="stat-icon blue"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><use href="#icon-wallet" /></svg></div><div><small>Net pay this month</small><strong>&#8369;<?= number_format((float) ($monthNetEarnings ?? $monthEarnings ?? 0), 2) ?></strong><em><?= number_format((float) ($monthDeductions ?? 0), 2) ?> advance repayment deducted</em></div></article>
  <article class="stat-card"><div class="stat-icon orange"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><use href="#icon-transactions" /></svg></div><div><small>Pending advances</small><strong><?= $pendingAdvanceCount ?></strong><em><a href="#" data-staff="salary">View salary details &#8594;</a></em></div></article>
</div>
<?php $encodeStaffChart = static fn (array $series): string => json_encode($series, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
<div class="dashboard-charts-grid staff-dashboard-charts">
  <article class="panel dashboard-chart-panel">
    <div class="panel-title dashboard-chart-heading"><div><h2>My attendance trend</h2><p>Daily attendance for <?= esc($staffAttendanceMonthLabel ?? '') ?>.</p></div></div>
    <div class="chart-legend"><i class="present-dot"></i> Present <i class="absent-dot"></i> Absent</div>
    <div class="interactive-chart" id="staff-attendance-chart" role="img" aria-label="Your daily attendance chart"></div>
    <p class="chart-point-detail" id="staff-attendance-chart-detail" aria-live="polite">Select a date to see your attendance status.</p>
    <button class="button button-secondary dashboard-interpret-toggle" type="button" data-toggle-chart-interpretation="staff-attendance" aria-expanded="false" aria-controls="staff-attendance-chart-insight">Show interpretation</button>
    <section class="dashboard-chart-insight" id="staff-attendance-chart-insight" aria-labelledby="staff-attendance-insight-title" hidden>
      <div class="dashboard-chart-insight-heading"><h3 id="staff-attendance-insight-title">Your attendance interpretation</h3><p><?= esc($staffAttendanceMonthLabel ?? '') ?></p></div>
      <div class="dashboard-interpretation-metrics" id="staff-attendance-chart-interpretation" aria-live="polite"></div>
      <p class="dashboard-interpretation-note" id="staff-attendance-chart-interpretation-note"></p>
    </section>
    <script type="application/json" id="staff-attendance-series"><?= $encodeStaffChart($staffAttendanceSeries ?? []) ?></script>
  </article>

  <article class="panel dashboard-chart-panel">
    <div class="panel-title dashboard-chart-heading">
      <div><h2>My salary summary</h2><p id="staff-salary-chart-subtitle">Daily computed pay for <?= esc($staffAttendanceMonthLabel ?? '') ?>.</p></div>
      <div class="dashboard-chart-filters" role="group" aria-label="Salary chart range">
        <button class="active" type="button" data-staff-pay-range="daily">Daily</button>
        <button type="button" data-staff-pay-range="monthly">Monthly</button>
      </div>
    </div>
    <div class="chart-legend" id="staff-salary-chart-legend"><i class="pay-net-dot"></i> Computed pay per day</div>
    <div class="interactive-chart" id="staff-salary-chart" role="img" aria-label="Your computed pay chart"></div>
    <p class="chart-point-detail" id="staff-salary-chart-detail" aria-live="polite">Select a day to see your computed pay.</p>
    <button class="button button-secondary dashboard-interpret-toggle" type="button" data-toggle-chart-interpretation="staff-salary" aria-expanded="false" aria-controls="staff-salary-chart-insight">Show interpretation</button>
    <section class="dashboard-chart-insight" id="staff-salary-chart-insight" aria-labelledby="staff-salary-insight-title" hidden>
      <div class="dashboard-chart-insight-heading"><h3 id="staff-salary-insight-title">Daily pay interpretation</h3><p><?= esc($staffAttendanceMonthLabel ?? '') ?></p></div>
      <div class="dashboard-interpretation-metrics" id="staff-salary-chart-interpretation" aria-live="polite"></div>
      <p class="dashboard-interpretation-note" id="staff-salary-chart-interpretation-note"></p>
    </section>
    <script type="application/json" id="staff-daily-pay-series"><?= $encodeStaffChart($staffDailyPaySeries ?? []) ?></script>
    <script type="application/json" id="staff-monthly-pay-series"><?= $encodeStaffChart($staffMonthlyPaySeries ?? []) ?></script>
  </article>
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
