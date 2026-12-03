<section class="panel admin-employees-panel">
  <div class="panel-title"><div><h2>Employees</h2><p>Time records for <?= esc($todayLabel ?? '') ?>. Time in is available from 7:00 AM to 7:00 PM; time out from 7:00 PM.</p></div></div>
  <label class="admin-table-search">Search employees<input type="search" data-table-search placeholder="Name or position" autocomplete="off"></label>
  <p class="admin-search-status" data-table-search-status role="status" aria-live="polite"></p>
  <div class="table-wrap"><table><thead><tr><th>Name</th><th>Position</th><th>Today's time in</th><th>Today's time out</th><th>Hourly rate</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach (($employees ?? []) as $employee): ?>
        <?php $attendance = $attendanceByEmployee[(int) $employee['id']] ?? null; ?>
        <tr data-employee-row="<?= esc((string) $employee['id'], 'attr') ?>">
          <td><?= esc($employee['full_name']) ?></td>
          <td><?= esc($employee['position']) ?></td>
          <td data-time-in><?= esc(! empty($attendance['time_in']) ? date('g:i A', strtotime($attendance['time_in'])) : '—') ?></td>
          <td data-time-out><?= esc(! empty($attendance['time_out']) ? date('g:i A', strtotime($attendance['time_out'])) : '—') ?></td>
          <td>&#8369;<?= esc(number_format((float) ($employee['hourly_rate'] ?? 60), 2)) ?>/hr</td>
          <td class="employee-time-actions">
            <button class="button employee-clock-button" type="button" data-employee-clock data-action="time_in" data-id="<?= esc((string) $employee['id'], 'attr') ?>" <?= ! empty($attendance['time_in']) || empty($canTimeIn) ? 'disabled' : '' ?>>Time in</button>
            <button class="button employee-clock-button button-secondary" type="button" data-employee-clock data-action="time_out" data-id="<?= esc((string) $employee['id'], 'attr') ?>" <?= empty($attendance['time_in']) || ! empty($attendance['time_out']) || empty($canTimeOut) ? 'disabled' : '' ?>>Time out</button>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (($employees ?? []) === []): ?><tr><td colspan="6" class="applicant-empty">No active employees found.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
  <p class="employee-clock-message" id="employee-clock-message" role="status" aria-live="polite"></p>
</section>
