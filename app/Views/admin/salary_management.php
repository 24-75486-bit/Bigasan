<section class="panel admin-salary-panel">
  <div class="panel-title"><div><h2>Payroll &amp; Salary Requests</h2><p>Review staff requests and apply salary advance repayments in installments.</p></div></div>
  <div class="stats-grid">
    <article class="stat-card"><div><small>Pending requests</small><strong><?= (int) ($pendingSalaryRequests ?? 0) ?></strong></div></article>
    <article class="stat-card"><div><small>Total pending amount</small><strong>&#8369;<?= number_format((float) ($pendingSalaryRequestAmount ?? 0), 2) ?></strong></div></article>
  </div>
  <label class="admin-table-search">Search salary requests<input type="search" data-table-search placeholder="Employee, request type, or status" autocomplete="off"></label>
  <p class="admin-search-status" data-table-search-status role="status" aria-live="polite"></p>
  <div class="table-wrap"><table><thead><tr><th>Employee</th><th>Request type</th><th>Date</th><th>Amount requested</th><th>Still to repay</th><th>Status</th><th>Action / Repayment</th></tr></thead><tbody>
    <?php foreach (($salaryRequests ?? []) as $request): ?>
      <?php $isAdvance = ($request['request_type'] ?? 'advance') === 'advance'; $active = in_array($request['status'], ['pending', 'approved'], true); $outstanding = $isAdvance && $active ? max(0, (float) $request['amount'] - (float) ($request['repaid_amount'] ?? 0)) : 0; ?>
      <tr data-salary-request-row="<?= (int) $request['id'] ?>">
        <td><?= esc($request['full_name']) ?><small class="table-subtext"><?= esc($request['employee_code']) ?></small></td>
        <td><?= $isAdvance ? 'Salary advance' : 'Computed salary payout' ?></td>
        <td><?= esc(date('M j, Y g:i A', strtotime($request['requested_at']))) ?></td>
        <td>&#8369;<?= number_format((float) $request['amount'], 2) ?></td>
        <td><?= $isAdvance ? '&#8369;' . number_format($outstanding, 2) : '&#8212;' ?></td>
        <td><?= esc(ucfirst($request['status'])) ?></td>
        <td class="salary-request-tools">
          <?php if ($request['status'] === 'pending'): ?>
            <div class="table-actions">
              <button class="button salary-request-action" type="button" data-salary-request-status="approved" data-request-id="<?= (int) $request['id'] ?>" data-request-type="<?= $isAdvance ? 'advance' : 'salary' ?>" data-employee-name="<?= esc($request['full_name'], 'attr') ?>" data-request-amount="<?= esc(number_format((float) $request['amount'], 2, '.', ''), 'attr') ?>">Approve</button>
              <button class="button button-secondary salary-request-action" type="button" data-salary-request-status="rejected" data-request-id="<?= (int) $request['id'] ?>" data-request-type="<?= $isAdvance ? 'advance' : 'salary' ?>" data-employee-name="<?= esc($request['full_name'], 'attr') ?>" data-request-amount="<?= esc(number_format((float) $request['amount'], 2, '.', ''), 'attr') ?>">Reject</button>
            </div>
          <?php elseif ($isAdvance && $request['status'] === 'approved' && $outstanding > 0): ?>
            <form class="advance-repayment-form" data-repayment-form data-request-id="<?= (int) $request['id'] ?>" data-employee-name="<?= esc($request['full_name'], 'attr') ?>" data-balance="<?= esc(number_format($outstanding, 2, '.', ''), 'attr') ?>">
              <label>Deduct from this month's pay
                <span class="repayment-input-row"><span aria-hidden="true">&#8369;</span><input type="number" name="amount" min="0.01" max="<?= esc(number_format($outstanding, 2, '.', ''), 'attr') ?>" step="0.01" inputmode="decimal" placeholder="Amount" required></span>
              </label>
              <button class="button repayment-save-button" type="submit">Save deduction</button>
            </form>
          <?php else: ?>&#8212;<?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (($salaryRequests ?? []) === []): ?><tr><td colspan="7" class="applicant-empty">No salary requests have been submitted.</td></tr><?php endif; ?>
  </tbody></table></div>
  <p class="admin-salary-message" id="admin-salary-message" role="status" aria-live="polite"></p>
</section>

<dialog class="product-edit-dialog salary-confirm-dialog" id="salary-request-confirm-dialog" aria-labelledby="salary-request-confirm-title">
  <div class="product-edit-form"><div class="panel-title"><div><h2 id="salary-request-confirm-title">Confirm request decision</h2><p id="salary-request-confirm-description"></p></div></div>
    <p id="salary-request-confirm-error" class="salary-dialog-message" role="alert" aria-live="polite"></p>
    <div class="product-edit-actions"><button class="button button-secondary" type="button" data-salary-status-cancel>No, go back</button><button class="button" type="button" id="salary-request-confirm-yes">Yes, continue</button></div>
  </div>
</dialog>

<dialog class="product-edit-dialog salary-confirm-dialog" id="repayment-confirm-dialog" aria-labelledby="repayment-confirm-title">
  <div class="product-edit-form"><div class="panel-title"><div><h2 id="repayment-confirm-title">Confirm salary deduction</h2><p id="repayment-confirm-description"></p></div></div>
    <p id="repayment-confirm-error" class="salary-dialog-message" role="alert" aria-live="polite"></p>
    <div class="product-edit-actions"><button class="button button-secondary" type="button" data-repayment-cancel>No, review</button><button class="button" type="button" id="repayment-confirm-yes">Yes, save deduction</button></div>
  </div>
</dialog>

<dialog class="product-edit-dialog salary-confirm-dialog" id="repayment-email-dialog" aria-labelledby="repayment-email-title">
  <div class="product-edit-form"><div class="panel-title"><div><h2 id="repayment-email-title">Repayment receipt generated</h2><p id="repayment-email-description"></p></div></div>
    <dl class="repayment-receipt-summary"><div><dt>Receipt</dt><dd id="repayment-email-number"></dd></div><div><dt>Deduction</dt><dd id="repayment-email-amount"></dd></div><div><dt>Remaining advance</dt><dd id="repayment-email-balance"></dd></div></dl>
    <p id="repayment-email-message" class="salary-dialog-message" role="status" aria-live="polite"></p>
    <div class="product-edit-actions"><button class="button button-secondary" type="button" id="repayment-email-no">No, don't email</button><button class="button" type="button" id="repayment-email-yes">Yes, email receipt</button></div>
  </div>
</dialog>
