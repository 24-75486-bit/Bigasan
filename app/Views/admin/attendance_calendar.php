<?php
$calendarDays = $attendanceCalendarDays ?? [];
$selectedRows = $attendanceSelectedRows ?? [];
$selectedPresent = count(array_filter($selectedRows, static fn (array $row): bool => $row['status'] === 'present'));
$selectedAbsent = count(array_filter($selectedRows, static fn (array $row): bool => $row['status'] === 'absent'));
$selectedNoRecord = count(array_filter($selectedRows, static fn (array $row): bool => in_array($row['status'], ['no-record', 'not-recorded'], true)));
$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
<section class="panel admin-attendance-calendar-panel" data-attendance-month="<?= esc($attendanceMonth ?? '', 'attr') ?>">
  <div class="panel-title attendance-calendar-heading">
    <div><h2>Attendance Calendar</h2><p>Select a date to see who was present or absent, with their recorded hours.</p></div>
    <div class="attendance-month-nav" aria-label="Change calendar month">
      <button type="button" class="button button-secondary" data-attendance-month-shift="-1" aria-label="Previous month">&#8592;</button>
      <strong><?= esc($attendanceMonthLabel ?? '') ?></strong>
      <button type="button" class="button button-secondary" data-attendance-month-shift="1" aria-label="Next month">&#8594;</button>
    </div>
  </div>

  <p class="attendance-calendar-error" data-attendance-load-error role="alert" aria-live="polite"></p>
  <div class="attendance-calendar" role="grid" aria-label="Attendance for <?= esc($attendanceMonthLabel ?? '') ?>">
    <?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $weekday): ?><span class="attendance-weekday" role="columnheader"><?= esc($weekday) ?></span><?php endforeach; ?>
    <?php for ($blank = 1; $blank < (int) ($attendanceMonthStartWeekday ?? 1); $blank++): ?><span class="attendance-calendar-blank" role="presentation"></span><?php endfor; ?>
    <?php foreach ($calendarDays as $day): ?>
      <?php $isSelected = $day['date'] === ($attendanceSelectedDate ?? ''); ?>
      <button type="button" class="attendance-calendar-day <?= $isSelected ? 'selected' : '' ?> <?= $day['upcoming'] ? 'upcoming' : '' ?>" role="gridcell" aria-pressed="<?= $isSelected ? 'true' : 'false' ?>" data-attendance-date="<?= esc($day['date'], 'attr') ?>">
        <span class="attendance-day-number"><?= (int) $day['day'] ?></span>
        <?php if ($day['upcoming']): ?>
          <span class="attendance-day-summary">Upcoming</span>
        <?php else: ?>
          <?php foreach (['present' => 'Present', 'absent' => 'Absent'] as $statusKey => $statusLabel): ?>
            <?php $statusNames = array_column(array_filter($day['rows'], static fn (array $row): bool => $row['status'] === $statusKey), 'name'); ?>
            <?php if ($statusNames !== []): ?>
              <span class="attendance-calendar-staff attendance-calendar-staff-<?= esc($statusKey, 'attr') ?>" title="<?= esc(implode(', ', $statusNames), 'attr') ?>">
                <strong><?= esc($statusLabel) ?> (<?= count($statusNames) ?>)</strong>
                <span><?= esc(implode(', ', $statusNames)) ?></span>
              </span>
            <?php endif; ?>
          <?php endforeach; ?>
          <?php if ($day['present'] === 0 && $day['absent'] === 0): ?><span class="attendance-day-summary">No attendance record</span><?php endif; ?>
        <?php endif; ?>
      </button>
    <?php endforeach; ?>
  </div>

  <div class="attendance-day-detail">
    <div class="attendance-day-detail-heading">
      <div><h3 id="attendance-selected-date"><?= esc(date('l, F j, Y', strtotime((string) ($attendanceSelectedDate ?? 'now')))) ?></h3><p id="attendance-selected-summary"><?= $selectedPresent ?> present &middot; <?= $selectedAbsent ?> absent &middot; <?= $selectedNoRecord ?> no record</p></div>
      <label class="admin-table-search">Search staff<input type="search" data-table-search placeholder="Name, position, or status" autocomplete="off"></label>
    </div>
    <p class="admin-search-status" data-table-search-status role="status" aria-live="polite"></p>
    <div class="table-wrap"><table id="attendance-daily-table"><thead><tr><th>Employee</th><th>Position</th><th>Time in</th><th>Time out</th><th>Hours</th><th>Computed pay</th><th>Status</th></tr></thead><tbody>
      <?php foreach ($selectedRows as $row): ?>
        <?php $status = $row['status']; ?>
        <tr><td><?= esc($row['name']) ?></td><td><?= esc($row['position']) ?></td><td><?= esc($row['timeIn'] !== '' ? $row['timeIn'] : '—') ?></td><td><?= esc($row['timeOut'] !== '' ? $row['timeOut'] : '—') ?></td><td><?= number_format((float) $row['hours'], 2) ?> hrs</td><td>&#8369;<?= number_format((float) $row['pay'], 2) ?></td><td><span class="attendance-status status-<?= esc($status, 'attr') ?>"><?= esc($status === 'no-record' ? 'No record' : ($status === 'not-recorded' ? 'Not recorded' : ucfirst($status))) ?></span></td></tr>
      <?php endforeach; ?>
      <?php if ($selectedRows === []): ?><tr><td colspan="7" class="applicant-empty">No staff were scheduled or recorded for this date.</td></tr><?php endif; ?>
    </tbody></table></div>
  </div>
  <script type="application/json" id="attendance-calendar-data"><?= json_encode($calendarDays, $jsonFlags) ?></script>
</section>
