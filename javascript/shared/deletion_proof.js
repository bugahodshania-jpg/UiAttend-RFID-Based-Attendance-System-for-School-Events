(function () {
  var maxBytes = 5 * 1024 * 1024;
  var allowedTypes = ['application/pdf', 'image/jpeg', 'image/png'];

  function fileType(file) {
    if (file.type) return file.type;
    if (/\.pdf$/i.test(file.name)) return 'application/pdf';
    if (/\.jpe?g$/i.test(file.name)) return 'image/jpeg';
    if (/\.png$/i.test(file.name)) return 'image/png';
    return '';
  }

  function initializeProofUpload(wrapper) {
    var input = wrapper.querySelector('.proof-upload-input');
    var target = wrapper.querySelector('.proof-upload-target');
    var selected = wrapper.querySelector('.proof-upload-selected');
    var error = wrapper.querySelector('.proof-upload-error');
    var previewButton = wrapper.querySelector('.proof-upload-preview');
    var preview = previewButton.querySelector('img');
    var fileLabel = previewButton.querySelector('.proof-upload-file-label');
    var name = wrapper.querySelector('.proof-upload-name');
    var meta = wrapper.querySelector('.proof-upload-meta');
    var imageUrl = null;
    var lightbox = null;
    if (!input || !target || !selected) return;

    function clearPreview() {
      if (lightbox && lightbox.open) lightbox.close();
      if (imageUrl) URL.revokeObjectURL(imageUrl);
      imageUrl = null;
      previewButton.disabled = true;
      preview.removeAttribute('src');
      preview.hidden = true;
      fileLabel.hidden = false;
    }

    function render() {
      var file = input.files[0];
      var type = file ? fileType(file) : '';
      var message = '';
      clearPreview();
      if (file && !allowedTypes.includes(type)) message = 'Choose a PDF, JPG, or PNG file.';
      else if (file && file.size > maxBytes) message = 'Choose a file smaller than 5 MB.';
      else if (file && file.size < 1) message = 'Choose a file that is not empty.';
      input.setCustomValidity(message);
      input.dataset.valid = message ? 'false' : 'true';
      error.textContent = message;
      error.hidden = !message;
      wrapper.classList.toggle('has-error', Boolean(message));
      wrapper.classList.toggle('has-file', Boolean(file && !message));
      wrapper.classList.toggle('is-image', Boolean(file && !message && type !== 'application/pdf'));
      selected.hidden = !file || Boolean(message);
      if (file && !message) {
        name.textContent = file.name;
        var size = file.size < 1024 * 1024 ? Math.max(1, Math.round(file.size / 1024)) + ' KB' : (file.size / 1024 / 1024).toFixed(2) + ' MB';
        meta.textContent = (type === 'application/pdf' ? 'PDF document' : 'Image') + ' · ' + size + ' · Ready to submit';
        fileLabel.textContent = type === 'application/pdf' ? 'PDF' : 'IMG';
        if (type !== 'application/pdf') {
          try {
            imageUrl = URL.createObjectURL(file);
            preview.src = imageUrl;
            preview.hidden = false;
            fileLabel.hidden = true;
            previewButton.disabled = false;
          } catch (error) {
            clearPreview();
          }
        }
      }
    }

    previewButton.addEventListener('click', function () {
      if (!imageUrl || !input.files[0]) return;
      var dialog = document.createElement('dialog');
      lightbox = dialog;
      dialog.className = 'proof-image-dialog';
      dialog.setAttribute('aria-label', 'Proof image preview');
      var header = document.createElement('div');
      header.className = 'proof-image-dialog-header';
      var title = document.createElement('strong');
      title.textContent = input.files[0].name;
      var closeButton = document.createElement('button');
      closeButton.type = 'button';
      closeButton.className = 'proof-image-dialog-close';
      closeButton.setAttribute('aria-label', 'Close image preview');
      closeButton.textContent = '×';
      closeButton.addEventListener('click', function () { dialog.close(); });
      header.appendChild(title);
      header.appendChild(closeButton);
      var body = document.createElement('div');
      body.className = 'proof-image-dialog-body';
      var image = document.createElement('img');
      image.src = imageUrl;
      image.alt = 'Full-size proof image';
      body.appendChild(image);
      dialog.appendChild(header);
      dialog.appendChild(body);
      dialog.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') event.stopPropagation();
      });
      dialog.addEventListener('click', function (event) {
        if (event.target !== dialog) return;
        var bounds = dialog.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) dialog.close();
      });
      dialog.addEventListener('close', function () {
        dialog.remove();
        if (lightbox === dialog) lightbox = null;
        if (!previewButton.disabled) previewButton.focus();
      });
      document.body.appendChild(dialog);
      dialog.showModal();
    });

    input.addEventListener('change', render);
    wrapper.querySelector('.proof-upload-change').addEventListener('click', function () { input.click(); });
    wrapper.querySelector('.proof-upload-remove').addEventListener('click', function () {
      input.value = '';
      input.dispatchEvent(new Event('change', { bubbles: true }));
      input.focus();
    });
    ['dragenter', 'dragover'].forEach(function (eventName) {
      target.addEventListener(eventName, function (event) {
        event.preventDefault();
        wrapper.classList.add('is-dragging');
      });
    });
    ['dragleave', 'drop'].forEach(function (eventName) {
      target.addEventListener(eventName, function (event) {
        event.preventDefault();
        wrapper.classList.remove('is-dragging');
      });
    });
    target.addEventListener('drop', function (event) {
      if (!event.dataTransfer || !event.dataTransfer.files.length) return;
      try {
        var transfer = new DataTransfer();
        transfer.items.add(event.dataTransfer.files[0]);
        input.files = transfer.files;
        input.dispatchEvent(new Event('change', { bubbles: true }));
      } catch (error) {
        input.click();
      }
    });
    wrapper.addEventListener('proof:reset', function () {
      input.value = '';
      render();
    });
    render();
  }

  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-proof-upload]').forEach(initializeProofUpload);
  });
})();
