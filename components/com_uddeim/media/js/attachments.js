/* uddeIM - GNU/GPLv3, see LICENSES folder.
 * Upload field for attachments.
 * - Without FilePond: checks the chosen files in the browser before the
 *   message is sent (number and size).
 * - With FilePond (input with data-uploader="filepond"): a drop area with
 *   previews of images. The files are still sent with the form, as with the
 *   normal field (storeAsFile), so nothing is stored before the message is
 *   sent. Without JavaScript, or in a browser that cannot do this, the normal
 *   field stays.
 * The server checks everything again. */
((window, document, Joomla) => {
  'use strict';

  const text = (key, fallback) => {
    const value = Joomla.Text._(key, '');
    return value && value !== key ? value : fallback;
  };

  const check = (input) => {
    const max = parseInt(input.dataset.maxFiles, 10) || 1;
    const maxSize = parseInt(input.dataset.maxSize, 10) || 0;
    const files = Array.from(input.files || []);
    let message = '';

    if (files.length > max) {
      message = text('COM_UDDEIM_ATTACHMENT_TOO_MANY', '').replace('%d', max);
    } else {
      const big = files.find((file) => maxSize && file.size > maxSize);
      if (big) {
        message = text('COM_UDDEIM_ATTACHMENT_TOO_LARGE', '').replace('%s', big.name);
      }
    }

    input.setCustomValidity(message);
    if (message) {
      input.reportValidity();
    }
  };

  document.addEventListener('change', (event) => {
    if (event.target.matches && event.target.matches('input.uddeim-attachment[data-max-files]')) {
      check(event.target);
    }
  });

  // FilePond can only send the files with the form when the browser can fill a file field.
  const canStoreAsFile = () => {
    try {
      return typeof DataTransfer === 'function' && new DataTransfer().items !== undefined;
    } catch (e) {
      return false;
    }
  };

  const extension = (name) => {
    const dot = name.lastIndexOf('.');
    return dot > 0 ? name.slice(dot).toLowerCase() : '';
  };

  // Tile size in pixels; the same value is in attachments.css.
  const TILE = 120;

  const enhance = (input) => {
    const FilePond = window.FilePond;
    if (!FilePond || !FilePond.supported() || !canStoreAsFile()) {
      return;
    }

    ['FilePondPluginFileValidateType', 'FilePondPluginFileValidateSize',
      'FilePondPluginImageExifOrientation', 'FilePondPluginImagePreview'].forEach((name) => {
      if (window[name]) {
        FilePond.registerPlugin(window[name]);
      }
    });

    const max = parseInt(input.dataset.maxFiles, 10) || 1;
    const maxSize = parseInt(input.dataset.maxSize, 10) || 0;
    const accept = (input.getAttribute('accept') || '').split(',').map((type) => type.trim().toLowerCase()).filter(Boolean);
    const box = input.closest('.uddeim-attachmentbox') || input.parentNode;
    const warning = document.createElement('div');
    warning.className = 'uddeim-attachment-warning';
    warning.setAttribute('role', 'alert');
    warning.hidden = true;

    const pond = FilePond.create(input, {
      storeAsFile: true,
      allowMultiple: max > 1,
      maxFiles: max,
      maxFileSize: maxSize || null,
      // The allowed types are file extensions (".pdf"); compare those, not MIME types.
      acceptedFileTypes: accept,
      fileValidateTypeDetectType: (file) => Promise.resolve(extension(file.name)),
      allowImagePreview: true,
      // Square tiles of one size (see attachments.css); images fill the tile.
      imagePreviewHeight: TILE,
      beforeAddFile: (item) => {
        if (/^image\//.test(item.fileType || '')) {
          item.setMetadata('crop', { center: { x: 0.5, y: 0.5 }, flip: { horizontal: false, vertical: false }, zoom: 1, rotation: 0, aspectRatio: 1 }, true);
        }
        return true;
      },
      imagePreviewMaxFileSize: '10MB',
      credits: false,
      labelIdle: text('COM_UDDEIM_FILEPOND_IDLE', 'Drag & drop your files or <span class="filepond--label-action">Browse</span>'),
      labelFileSizeBytes: text('COM_UDDEIM_FILEPOND_BYTES', 'bytes'),
      labelInvalidField: text('COM_UDDEIM_FILEPOND_INVALID_FIELD', 'Field contains invalid files'),
      labelFileLoading: text('COM_UDDEIM_FILEPOND_LOADING', 'Loading'),
      labelFileLoadError: text('COM_UDDEIM_FILEPOND_LOAD_ERROR', 'Error during load'),
      labelFileAdded: text('COM_UDDEIM_FILEPOND_ADDED', 'Added'),
      labelFileRemoved: text('COM_UDDEIM_FILEPOND_REMOVED', 'Removed'),
      labelFileCountSingular: text('COM_UDDEIM_FILEPOND_COUNT_SINGULAR', 'file in list'),
      labelFileCountPlural: text('COM_UDDEIM_FILEPOND_COUNT_PLURAL', 'files in list'),
      labelFileWaitingForSize: text('COM_UDDEIM_FILEPOND_WAITING_FOR_SIZE', 'Waiting for size'),
      labelFileSizeNotAvailable: text('COM_UDDEIM_FILEPOND_SIZE_NOT_AVAILABLE', 'Size not available'),
      labelTapToCancel: text('COM_UDDEIM_FILEPOND_TAP_TO_CANCEL', 'tap to cancel'),
      labelTapToRetry: text('COM_UDDEIM_FILEPOND_TAP_TO_RETRY', 'tap to retry'),
      labelButtonRemoveItem: text('COM_UDDEIM_FILEPOND_REMOVE', 'Remove'),
      labelButtonAbortItemLoad: text('COM_UDDEIM_FILEPOND_ABORT', 'Abort'),
      labelButtonRetryItemLoad: text('COM_UDDEIM_FILEPOND_RETRY', 'Retry'),
      labelFileTypeNotAllowed: text('COM_UDDEIM_FILEPOND_TYPE_NOT_ALLOWED', 'File type not allowed'),
      fileValidateTypeLabelExpectedTypes: text('COM_UDDEIM_FILEPOND_EXPECTED_TYPES', 'Allowed: {allTypes}'),
      labelMaxFileSizeExceeded: text('COM_UDDEIM_FILEPOND_TOO_LARGE', 'File is too large'),
      labelMaxFileSize: text('COM_UDDEIM_FILEPOND_MAX_SIZE', 'Maximum file size is {filesize}'),
      onwarning: (error) => {
        if (error && error.body === 'Max files') {
          warning.textContent = text('COM_UDDEIM_ATTACHMENT_TOO_MANY', '').replace('%d', max);
          warning.hidden = false;
        }
      },
      // Called after files were added or removed; a refused batch does not call it.
      onupdatefiles: () => {
        warning.hidden = true;
      },
    });

    // A file that FilePond refused (type or size) must not block or slip into the message.
    const form = box.closest('form');
    if (form) {
      form.addEventListener('submit', () => {
        pond.getFiles().filter((item) => item.status === FilePond.FileStatus.LOAD_ERROR).forEach((item) => pond.removeFile(item.id));
      }, true);
    }

    box.classList.add('uddeim-attachmentbox-filepond');
    (pond.element || box).after(warning);
  };

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('input.uddeim-attachment[data-uploader="filepond"]').forEach(enhance);
  });
})(window, document, Joomla);
