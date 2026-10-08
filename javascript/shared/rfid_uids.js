(function () {
  var input = document.getElementById('rfid-user-search');
  var table = document.getElementById('rfid-uids-table');
  var tbody = table ? table.querySelector('tbody') : null;
  if (!tbody) return;

  function rows() {
    return Array.prototype.slice.call(tbody.querySelectorAll('tr')).filter(function (row) {
      return !row.getAttribute('data-empty');
    });
  }

  function applyFilter() {
    var query = input ? String(input.value || '').trim().toLowerCase() : '';
    var visible = 0;
    rows().forEach(function (row) {
      var haystack = row.getAttribute('data-search') || '';
      var show = !query || haystack.indexOf(query) !== -1;
      row.hidden = !show;
      if (show) visible += 1;
    });
    var empty = tbody.querySelector('tr[data-empty="1"]');
    if (empty && rows().length) {
      empty.hidden = visible > 0;
    }
  }

  if (input) input.addEventListener('input', applyFilter);
})();
