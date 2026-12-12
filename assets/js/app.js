// assets/js/app.js - small extras on top of the PHP pages.
// Every page still works without JavaScript, and the PHP code still checks
// every value: these extras only make the pages quicker and safer to use.

document.addEventListener('DOMContentLoaded', function () {

  // 1. Ask before a form that deletes or cancels something is sent.
  //    Use: <form method="post" data-confirm="Delete this expense?">
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!window.confirm(form.dataset.confirm)) {
        event.preventDefault();
      }
    });
  });

  // 2. Stop a double click from sending the same form twice.
  //    The buttons are disabled just after the form has been sent.
  document.querySelectorAll('form[method="post"]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (event.defaultPrevented) {
        return;                       // the confirm box above said Cancel
      }
      var buttons = form.querySelectorAll('button[type="submit"], button:not([type])');
      setTimeout(function () {
        buttons.forEach(function (b) {
          b.disabled = true;
          b.dataset.sent = 'yes';     // remembered for the Back button, below
        });
      }, 0);
    });
  });

  // 3. Print buttons (receipts, statements, the report).
  //    Use: <button type="button" data-print>Print</button>
  document.querySelectorAll('[data-print]').forEach(function (button) {
    button.addEventListener('click', function () {
      window.print();
    });
  });

  // 4. Filter a long table as you type.
  //    Use: <input type="search" data-filter="#staff-table" placeholder="Filter">
  document.querySelectorAll('input[data-filter]').forEach(function (input) {
    var table = document.querySelector(input.dataset.filter);
    if (!table) {
      return;
    }
    input.addEventListener('input', function () {
      var words = input.value.toLowerCase().trim();
      table.querySelectorAll('tbody tr').forEach(function (row) {
        row.hidden = words !== '' && !row.textContent.toLowerCase().includes(words);
      });
    });
  });

  // 5. A close button on every message box.
  document.querySelectorAll('.flash').forEach(function (box) {
    var close = document.createElement('button');
    close.type = 'button';
    close.className = 'flash-close';
    close.setAttribute('aria-label', 'Close message');
    close.textContent = '×';
    close.addEventListener('click', function () { box.remove(); });
    box.appendChild(close);
  });
});

// If the Back button brings a page back from the browser's memory,
// turn on again the buttons that part 2 turned off.
window.addEventListener('pageshow', function (event) {
  if (event.persisted) {
    document.querySelectorAll('button[data-sent]').forEach(function (b) {
      b.disabled = false;
      delete b.dataset.sent;
    });
  }
});
