(function () {
  'use strict';

  function clean(value) {
    return (value || '').replace(/\s+/g, ' ').trim();
  }

  function cellValue(cell) {
    var selectors;
    if (cell.querySelector('.user-cell')) {
      selectors = ['.user-name', '.user-username', '.user-role', '.req-reason'];
    } else if (cell.querySelector('.device-cell')) {
      selectors = ['.dev-name', '.dev-detail'];
    } else if (cell.querySelector('.dt-top')) {
      selectors = ['.dt-top', '.dt-sub'];
    }
    if (selectors) {
      var parts = [];
      selectors.forEach(function (selector) {
        cell.querySelectorAll(selector).forEach(function (element) {
          var value = clean(element.textContent);
          if (value) parts.push(value);
        });
      });
      return parts.join(' | ');
    }
    return clean(cell.textContent);
  }

  function csvField(value) {
    var text = String(value == null ? '' : value);
    // Keep spreadsheet programs from evaluating user-controlled values as formulas.
    if (/^[\s\u0000-\u001f]*[=+@-]/.test(text)) text = "'" + text;
    return '"' + text.replace(/"/g, '""') + '"';
  }

  window.UiAttendTableExport = function (table, rows, filename) {
    if (!table || !rows.length) {
      window.alert('There are no matching records to export.');
      return;
    }

    var columns = [];
    table.querySelectorAll('thead th').forEach(function (heading, index) {
      if (clean(heading.textContent).toLowerCase() !== 'action') {
        columns.push({ index: index, title: clean(heading.textContent) });
      }
    });

    var lines = [columns.map(function (column) { return csvField(column.title); }).join(',')];
    rows.forEach(function (row) {
      lines.push(columns.map(function (column) {
        return csvField(row.cells[column.index] ? cellValue(row.cells[column.index]) : '');
      }).join(','));
    });

    var blob = new Blob(['\ufeff', lines.join('\r\n'), '\r\n'], { type: 'text/csv;charset=utf-8' });
    var url = URL.createObjectURL(blob);
    var link = document.createElement('a');
    link.href = url;
    link.download = filename + '-' + new Date().toISOString().slice(0, 10) + '.csv';
    document.body.appendChild(link);
    link.click();
    link.remove();
    setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
  };
})();
