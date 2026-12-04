document.addEventListener('input', event => {
  const input = event.target.closest('[data-table-search]');
  if (!input) return;

  const panel = input.closest('.panel');
  const table = panel?.querySelector('table');
  const status = panel?.querySelector('[data-table-search-status]');
  if (!table || !status) return;

  const normalize = value => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase().trim();
  const query = normalize(input.value);
  const searchColumns = input.dataset.searchColumns
    ?.split(',')
    .map(column => Number.parseInt(column, 10))
    .filter(Number.isInteger);
  let visibleCount = 0;

  table.querySelectorAll('tbody tr').forEach(row => {
    if (row.querySelector('.applicant-empty')) {
      row.hidden = Boolean(query);
      return;
    }
    const searchableText = searchColumns?.length
      ? searchColumns.map(index => row.cells[index]?.textContent || '').join(' ')
      : row.textContent;
    const matches = !query || normalize(searchableText).includes(query);
    row.hidden = !matches;
    if (matches) visibleCount += 1;
  });

  status.textContent = query
    ? visibleCount === 0 ? 'No record.' : `${visibleCount} matching ${visibleCount === 1 ? 'record' : 'records'}.`
    : '';
});
