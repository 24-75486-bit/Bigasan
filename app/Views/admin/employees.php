<section class="panel admin-employees-panel">
  <div class="panel-title"><div><h2>Employees</h2><p>Time records for <?= esc($todayLabel ?? '') ?>. Time in is available from 7:00 AM to 7:00 PM. Time out is enabled after time in and closes at 7:00 PM.</p></div></div>
  <label class="admin-table-search">Search employees<input type="search" data-table-search placeholder="Name or position" autocomplete="off"></label>
  <p class="admin-search-status" data-table-search-status role="status" aria-live="polite"></p>
  <div class="table-wrap"><table><thead><tr><th>Name</th><th>Position</th><th>Today's time in</th><th>Today's time out</th><th>Today’s hours</th><th>Today’s pay</th><th>Month hours</th><th>Month pay (net)</th><th>Approved advance balance</th><th>Hourly rate</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach (($employees ?? []) as $employee): ?>
        <?php $attendance = $attendanceByEmployee[(int) $employee['id']] ?? null; ?>
        <?php $summary = $attendanceSummary[(int) $employee['id']] ?? ['todayHours' => 0, 'todayPay' => 0, 'monthHours' => 0, 'monthPay' => 0, 'monthNetPay' => 0, 'monthDeduction' => 0, 'advanceBalance' => 0]; ?>
        <tr data-employee-row="<?= esc((string) $employee['id'], 'attr') ?>">
          <td data-label="Name"><?= esc($employee['full_name']) ?></td>
          <td data-label="Position"><?= esc($employee['position']) ?></td>
          <td data-label="Today's time in" data-time-in><?= esc(! empty($attendance['time_in']) ? date('g:i A', strtotime($attendance['time_in'])) : '—') ?></td>
          <td data-label="Today's time out" data-time-out><?= esc(! empty($attendance['time_out']) ? date('g:i A', strtotime($attendance['time_out'])) : '—') ?></td>
          <td data-label="Today's hours"><?= number_format((float) $summary['todayHours'], 2) ?> hrs</td>
          <td data-label="Today's pay">&#8369;<?= number_format((float) $summary['todayPay'], 2) ?></td>
          <td data-label="Month hours"><?= number_format((float) $summary['monthHours'], 2) ?> hrs</td>
          <td data-label="Month pay (net)">&#8369;<?= number_format((float) $summary['monthNetPay'], 2) ?><small class="table-subtext">Gross &#8369;<?= number_format((float) $summary['monthPay'], 2) ?> · deductions &#8369;<?= number_format((float) $summary['monthDeduction'], 2) ?></small></td>
          <td data-label="Approved advance balance">&#8369;<?= number_format((float) $summary['advanceBalance'], 2) ?><button class="button button-secondary employee-advance-manage" type="button" data-manage-employee-advances data-employee-name="<?= esc($employee['full_name'], 'attr') ?>">Manage repayments</button></td>
          <td data-label="Hourly rate">&#8369;<?= esc(number_format((float) ($employee['hourly_rate'] ?? 60), 2)) ?>/hr</td>
          <td class="employee-time-actions" data-label="Actions">
            <?php if (empty($attendance['time_in'])): ?>
              <button class="button employee-clock-button" type="button" data-employee-clock data-action="time_in" data-id="<?= esc((string) $employee['id'], 'attr') ?>" <?= empty($canTimeIn) ? 'disabled' : '' ?>>Time in</button>
            <?php elseif (empty($attendance['time_out'])): ?>
              <button class="button employee-clock-button button-secondary" type="button" data-employee-clock data-action="time_out" data-id="<?= esc((string) $employee['id'], 'attr') ?>" <?= empty($canTimeOut) ? 'disabled' : '' ?>>Time out</button>
            <?php endif; ?>
            <button class="button button-secondary admin-delete-icon-button" type="button" aria-label="Delete employee" title="Delete employee" data-archive-record data-archive-kind="employee" data-record-id="<?= (int) $employee['id'] ?>" data-record-name="<?= esc($employee['full_name'], 'attr') ?>"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 7h16M10 11v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3" /></svg></button>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (($employees ?? []) === []): ?><tr><td colspan="11" class="applicant-empty">No active employees found.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
  <p class="employee-clock-message" id="employee-clock-message" role="status" aria-live="polite"></p>
</section>
