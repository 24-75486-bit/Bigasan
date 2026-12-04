<?= view('admin/salary_management', get_defined_vars()) ?>
<?php return; ?>
<section class="panel">
  <div class="panel-title"><div><h2>Payroll &amp; Salary Requests</h2><p>Review requests for salary advances and computed salary payouts.</p></div></div>
  <div class="stats-grid">
    <article class="stat-card"><div><small>Pending requests</small><strong><?= (int) ($pendingSalaryRequests ?? 0) ?></strong></div></article>
    <article class="stat-card"><div><small>Total pending amount</small><strong>&#8369;<?= number_format((float) ($pendingSalaryRequestAmount ?? 0), 2) ?></strong></div></article>
  </div>
  <label class="admin-table-search">Search salary requests<input type="search" data-table-search placeholder="Employee, request type, or status" autocomplete="off"></label>
  <p class="admin-search-status" data-table-search-status role="status" aria-live="polite"></p>
  <div class="table-wrap"><table><thead><tr><th>Employee</th><th>Request type</th><th>Date</th><th>Amount requested</th><th>Still to repay</th><th>Status</th><th>Action</th></tr></thead><tbody>
    <?php foreach (($salaryRequests ?? []) as $request): ?>
      <?php $isAdvance = ($request['request_type'] ?? 'advance') === 'advance'; $outstanding = $isAdvance && in_array($request['status'], ['pending', 'approved'], true) ? max(0, (float) $request['amount'] - (float) ($request['repaid_amount'] ?? 0)) : 0; ?>
      <tr>
        <td><?= esc($request['full_name']) ?><small class="table-subtext"><?= esc($request['employee_code']) ?></small></td>
        <td><?= $isAdvance ? 'Salary advance' : 'Computed salary payout' ?></td>
        <td><?= esc(date('M j, Y g:i A', strtotime($request['requested_at']))) ?></td>
        <td>&#8369;<?= number_format((float) $request['amount'], 2) ?></td>
        <td><?= $isAdvance ? '&#8369;' . number_format($outstanding, 2) : '—' ?></td>
        <td><?= esc(ucfirst($request['status'])) ?></td>
        <td><?php if ($request['status'] === 'pending'): ?><div class="table-actions"><button class="button salary-request-action" type="button" data-request-id="<?= (int) $request['id'] ?>" data-request-type="<?= $isAdvance ? 'advance' : 'salary' ?>" data-salary-request-status="approved">Approve</button><button class="button button-secondary salary-request-action" type="button" data-request-id="<?= (int) $request['id'] ?>" data-request-type="<?= $isAdvance ? 'advance' : 'salary' ?>" data-salary-request-status="rejected">Reject</button></div><?php else: ?>—<?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (($salaryRequests ?? []) === []): ?><tr><td colspan="7">No salary requests have been submitted.</td></tr><?php endif; ?>
  </tbody></table></div>
</section>
