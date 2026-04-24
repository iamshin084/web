/* ============================================================
   File Browser – client-side logic
   All PHP-generated values are injected by browse.blade.php
   into window.FILE_BROWSER_* before this file is loaded.
   ============================================================ */

document.addEventListener('DOMContentLoaded', function () {

    /* ── Sort dropdown ──────────────────────────────────────── */
    const sortSelect = document.getElementById('sortSelect');
    if (sortSelect) {
        sortSelect.addEventListener('change', function () {
            const url = new URL(window.FILE_BROWSER_BROWSE_URL, window.location.origin);
            url.searchParams.set('program_id', window.FILE_BROWSER_PROGRAM_ID);
            if (window.FILE_BROWSER_FOLDER_ID !== null) {
                url.searchParams.set('folder_id', window.FILE_BROWSER_FOLDER_ID);
            }
            url.searchParams.set('sort', this.value);
            url.searchParams.set('view', window.FILE_BROWSER_VIEW_MODE);
            if (window.FILE_BROWSER_SEARCH) {
                url.searchParams.set('search', window.FILE_BROWSER_SEARCH);
            }
            if (window.FILE_BROWSER_UPLOADER) {
                url.searchParams.set('uploader', window.FILE_BROWSER_UPLOADER);
            }
            window.location.href = url.toString();
        });
    }

    /* ── Create folder modal: populate parent_folder_id ──────── */
    const createFolderModal = document.getElementById('createFolderModal');
    if (createFolderModal) {
        createFolderModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const parent = button && button.getAttribute('data-parent') ? button.getAttribute('data-parent') : '';
            const input = document.getElementById('parent_folder_id');
            if (input) input.value = parent;
        });
    }

    /* ── Upload form ────────────────────────────────────────── */
    const uploadForm = document.getElementById('uploadForm');
    if (uploadForm) {
        uploadForm.addEventListener('submit', function (e) {
            e.preventDefault();

            const submit   = document.getElementById('uploadSubmit');
            const alertBox = document.getElementById('uploadAlert');
            const formData = new FormData(this);

            // Inject CSRF token for Laravel
            formData.set('_token', window.CSRF_TOKEN);
            // Ensure folder_id matches current browse context (same program folder view)
            if (window.FILE_BROWSER_FOLDER_ID !== null && window.FILE_BROWSER_FOLDER_ID !== undefined && window.FILE_BROWSER_FOLDER_ID !== '') {
                formData.set('folder_id', String(window.FILE_BROWSER_FOLDER_ID));
            }

            submit.disabled    = true;
            submit.textContent = 'Uploading…';
            alertBox.classList.add('d-none');

            fetch(window.FILE_BROWSER_UPLOAD_URL, {
                method: 'POST',
                body:   formData,
                headers: { 'X-CSRF-TOKEN': window.CSRF_TOKEN }
            })
            .then(res => res.json())
            .then(json => {
                if (json.success) {
                    alertBox.className   = 'alert alert-success';
                    alertBox.textContent = json.message || 'Upload successful';
                    alertBox.classList.remove('d-none');
                    setTimeout(() => {
                        const modal = bootstrap.Modal.getInstance(document.getElementById('uploadFileModal'));
                        if (modal) modal.hide();
                        window.location.reload();
                    }, 1500);
                } else {
                    alertBox.className   = 'alert alert-danger';
                    alertBox.textContent = json.message || 'Upload failed';
                    alertBox.classList.remove('d-none');
                }
            })
            .catch(err => {
                alertBox.className   = 'alert alert-danger';
                alertBox.textContent = 'Upload error: ' + err.message;
                alertBox.classList.remove('d-none');
            })
            .finally(() => {
                submit.disabled    = false;
                submit.textContent = 'Upload';
            });
        });
    }

    /* ── File archive confirmation ───────────────────────────── */
    let pendingArchiveFileId = null;
    const archiveModalEl = document.getElementById('archiveModal');
    const confirmArchiveBtn = document.getElementById('confirmArchive');

    document.querySelectorAll('.archive-btn').forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            pendingArchiveFileId = this.getAttribute('data-file-id');
            const fileName = this.getAttribute('data-file-name');
            const bodyEl   = document.getElementById('archiveModalBody');
            if (bodyEl) bodyEl.textContent = `Are you sure you want to archive "${fileName}"?`;
            const modal = new bootstrap.Modal(archiveModalEl);
            modal.show();
        });
    });

    if (confirmArchiveBtn) {
        confirmArchiveBtn.addEventListener('click', function () {
            if (!pendingArchiveFileId) return;
            const fileId = pendingArchiveFileId;
            pendingArchiveFileId = null;

            // Dismiss modal
            const modal = bootstrap.Modal.getInstance(archiveModalEl);
            if (modal) modal.hide();

            const formData = new FormData();
            formData.append('file_id',  fileId);
            formData.append('_token',   window.CSRF_TOKEN);

            fetch(window.FILE_BROWSER_ARCHIVE_URL, {
                method:  'POST',
                body:    formData,
                headers: { 'X-CSRF-TOKEN': window.CSRF_TOKEN }
            })
            .then(res => res.json())
            .then(json => {
                if (json.success) {
                    window.location.reload();
                } else {
                    alert('Could not archive: ' + (json.message || 'Unknown error'));
                }
            })
            .catch(() => alert('Network error while archiving.'));
        });
    }

    /* ── Folder archive confirmation ─────────────────────────── */
    let pendingArchiveFolderId = null;
    const archiveFolderModalEl  = document.getElementById('archiveFolderModal');
    const confirmArchiveFolderBtn = document.getElementById('confirmArchiveFolder');

    document.querySelectorAll('.archive-folder-btn').forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation(); // prevent folder card navigation
            pendingArchiveFolderId = this.getAttribute('data-folder-id');
            const folderName = this.getAttribute('data-folder-name');
            const bodyEl = document.getElementById('archiveFolderBody');
            if (bodyEl) bodyEl.textContent = `Are you sure you want to archive "${folderName}"?`;

            // Move modal to body to avoid z-index/clipping issues
            if (archiveFolderModalEl && archiveFolderModalEl.parentNode !== document.body) {
                document.body.appendChild(archiveFolderModalEl);
            }

            const modal = new bootstrap.Modal(archiveFolderModalEl);
            modal.show();
        });
    });

    if (confirmArchiveFolderBtn) {
        confirmArchiveFolderBtn.addEventListener('click', function () {
            if (!pendingArchiveFolderId) return;
            const folderId = pendingArchiveFolderId;
            pendingArchiveFolderId = null;

            const modal = bootstrap.Modal.getInstance(archiveFolderModalEl);
            if (modal) modal.hide();

            const formData = new FormData();
            formData.append('folder_id', folderId);
            formData.append('_token',    window.CSRF_TOKEN);

            fetch(window.FILE_BROWSER_ARCHIVE_URL, {
                method:  'POST',
                body:    formData,
                headers: { 'X-CSRF-TOKEN': window.CSRF_TOKEN }
            })
            .then(res => res.json())
            .then(json => {
                if (json.success) {
                    window.location.reload();
                } else {
                    alert('Could not archive folder: ' + (json.message || 'Unknown error'));
                }
            })
            .catch(() => alert('Network error while archiving folder.'));
        });
    }

}); // end DOMContentLoaded
