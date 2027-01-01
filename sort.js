// Click a column heading to sort a table, click again to turn the order around.
// It only moves rows that are already on the page. Nothing is sent to the server.

const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

// 05:25 PM -> minutes since midnight
function minutes(hour, minute, half) {
  return (hour % 12 + (half === 'PM' ? 12 : 0)) * 60 + Number(minute);
}

// Turn what a cell shows into something that can be compared: a number, a text, or null when it is empty.
function cellValue(cell) {
  const field = cell.querySelector('input:not([type=hidden])');     // a cell with a form: use what is in the field
  let text = cell.dataset.sort ?? (field ? field.value : cell.querySelector('select') ? '' : cell.textContent);
  text = text.trim();
  if (text === '' || text === '-' || text === 'Never') return null;

  if (/^(Tk )?-?[\d,]+(\.\d+)?$/.test(text)) return Number(text.replace(/Tk |,/g, ''));      // Tk 1,200.00

  let m = text.match(/^(\d{4})-(\d\d)(?:-(\d\d))?/);                                         // 2026-12-31 or 2026-12
  if (m) return Date.UTC(m[1], m[2] - 1, m[3] ?? 1);

  m = text.match(/^(\d\d):(\d\d) ([AP]M)$/);                                                 // 05:25 PM
  if (m) return minutes(m[1], m[2], m[3]);

  m = text.match(/(?:(\d\d) )?([A-Z][a-z]{2})[a-z]* (\d{4})(?:, (\d\d):(\d\d) ([AP]M))?$/);  // 08 Feb 2027, 07:45 PM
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
  const down = heading.getAttribute('aria-sort') === 'ascending';   // already going up, so now go down
  for (const th of table.rows[0].cells) th.removeAttribute('aria-sort');
  heading.setAttribute('aria-sort', down ? 'descending' : 'ascending');

  const rows = [...table.rows].slice(1).filter(row => !row.classList.contains('total'));
  const total = table.querySelector('tr.total');                    // the total always stays last
  rows.map(row => ({ row, value: cellValue(row.cells[column]) }))
      .sort((a, b) => {
        if (a.value === null || b.value === null) return (a.value === null) - (b.value === null);   // empty cells go last
        return down ? compare(b.value, a.value) : compare(a.value, b.value);
      })
      .forEach(item => table.tBodies[0].insertBefore(item.row, total));
}

// Give every heading a button, except on tables with fewer than two rows and on headings without a name.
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
