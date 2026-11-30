(function () {
  document.addEventListener('DOMContentLoaded', function () {
    var modal = document.getElementById('activity-details-modal');
    var close = document.getElementById('activity-details-close');
    var done = document.getElementById('activity-details-done');
    var description = document.getElementById('activity-details-description');
    var reasonSection = document.getElementById('activity-details-reason-section');
    var reason = document.getElementById('activity-details-reason');
    var proofSection = document.getElementById('activity-details-proof-section');
    var proofName = document.getElementById('activity-details-proof-name');
    var proofImage = document.getElementById('activity-details-proof-image');
    var proofPdf = document.getElementById('activity-details-proof-pdf');
    var proofLink = document.getElementById('activity-details-proof-link');
    if (!modal || !close || !done) return;
    var opener = null;

    function dismiss() {
      modal.hidden = true;
      proofImage.hidden = true;
      proofImage.removeAttribute('src');
      proofPdf.hidden = true;
      proofPdf.removeAttribute('src');
      proofLink.removeAttribute('href');
      if (opener) opener.focus();
    }

    document.addEventListener('click', function (event) {
      var button = event.target.closest('.activity-details-trigger');
      if (!button) return;
      opener = button;
      description.textContent = button.dataset.activityDescription || '—';
      var reasonText = button.dataset.activityReason || '';
      reasonSection.hidden = !reasonText;
      reason.textContent = reasonText;
      var proofUrl = button.dataset.proofUrl || '';
      var mime = button.dataset.proofMime || '';
      proofSection.hidden = !proofUrl;
      proofName.textContent = button.dataset.proofName || 'Attached file';
      if (proofUrl) {
        proofLink.href = proofUrl;
        if (mime === 'image/jpeg' || mime === 'image/png') {
          proofImage.src = proofUrl;
          proofImage.hidden = false;
        } else if (mime === 'application/pdf') {
          proofPdf.src = proofUrl;
          proofPdf.hidden = false;
        }
      }
      modal.hidden = false;
      close.focus();
    });
    close.addEventListener('click', dismiss);
    done.addEventListener('click', dismiss);
    modal.addEventListener('click', function (event) { if (event.target === modal) dismiss(); });
    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && !modal.hidden) dismiss();
    });
  });
}());
