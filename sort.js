// sort a table by clicking a heading

const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

// time to minutes
function minutes(hour, minute, half) {
  return (hour % 12 + (half === 'PM' ? 12 : 0)) * 60 + Number(minute);
}

// value of a cell
function cellValue(cell) {
  const field = cell.querySelector('input:not([type=hidden])');
  let text = cell.dataset.sort ?? (field ? field.value : cell.querySelector('select') ? '' : cell.textContent);
  text = text.trim();
  if (text === '' || text === '-' || text === 'Never') return null;

  if (/^(Tk )?-?[\d,]+(\.\d+)?$/.test(text)) return Number(text.replace(/Tk |,/g, ''));      // money

  let m = text.match(/^(\d{4})-(\d\d)(?:-(\d\d))?/);                                         // date
  if (m) return Date.UTC(m[1], m[2] - 1, m[3] ?? 1);

  m = text.match(/^(\d\d):(\d\d) ([AP]M)$/);                                                 // time
  if (m) return minutes(m[1], m[2], m[3]);

  m = text.match(/(?:(\d\d) )?([A-Z][a-z]{2})[a-z]* (\d{4})(?:, (\d\d):(\d\d) ([AP]M))?$/);  // date with month name
  if (m && MONTHS.includes(m[2])) {
    return Date.UTC(m[3], MONTHS.indexOf(m[2]), m[1] ?? 1) + (m[4] ? minutes(m[4], m[5], m[6]) * 60000 : 0);
  }
  return text;
}

function compare(a, b) {
  if (typeof a === 'number' && typeof b === 'number') return a - b;
  return String(a).localeCompare(String(b), 'en', { numeric: true, sensitivity: 'base' });
}

function sortTable(table, heading) {
  const column = heading.cellIndex;
  const down = heading.getAttribute('aria-sort') === 'ascending';
  for (const th of table.rows[0].cells) th.removeAttribute('aria-sort');
  heading.setAttribute('aria-sort', down ? 'descending' : 'ascending');

  const rows = [...table.rows].slice(1).filter(row => !row.classList.contains('total'));
  const total = table.querySelector('tr.total');                    // keep total last
  rows.map(row => ({ row, value: cellValue(row.cells[column]) }))
      .sort((a, b) => {
        if (a.value === null || b.value === null) return (a.value === null) - (b.value === null);   // empty cells last
        return down ? compare(b.value, a.value) : compare(a.value, b.value);
      })
      .forEach(item => table.tBodies[0].insertBefore(item.row, total));
}

// add buttons to the headings
for (const table of document.querySelectorAll('main table')) {
  const headings = [...table.rows[0].cells];
  const rows = [...table.rows].slice(1).filter(row => !row.classList.contains('total'));
  if (rows.length < 2 || headings.some(cell => cell.tagName !== 'TH')) continue;

  for (const heading of headings) {
    const name = heading.textContent.trim();
    if (name === '' || rows.every(row => cellValue(row.cells[heading.cellIndex]) === null)) continue;
    const button = document.createElement('button');
    button.type = 'button';
    button.textContent = name;
    button.title = 'Sort by ' + name;
    button.addEventListener('click', () => sortTable(table, heading));
    heading.replaceChildren(button);
  }
}
