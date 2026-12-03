document.addEventListener('input', event => {
  const input = event.target.closest('[data-table-search]');
  if (!input) return;

  const panel = input.closest('.panel');
  const table = panel?.querySelector('table');
  const status = panel?.querySelector('[data-table-search-status]');
  if (!table || !status) return;

  const normalize = value => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase().trim();
  const query = normalize(input.value);
  let visibleCount = 0;

  table.querySelectorAll('tbody tr').forEach(row => {
    if (row.classList.contains('applicant-empty')) return;
    const matches = !query || normalize(row.textContent).includes(query);
    row.hidden = !matches;
    if (matches) visibleCount += 1;
  });

  status.textContent = query
    ? visibleCount === 0 ? 'No matching records found.' : `${visibleCount} matching ${visibleCount === 1 ? 'record' : 'records'}.`
    : '';
});
