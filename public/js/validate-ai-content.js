function openModify(contentId, originalText) {
    document.getElementById('modify_content_id').value = contentId;
    document.getElementById('modified_content').value  = originalText;
    new bootstrap.Modal(document.getElementById('modifyModal')).show();
}
