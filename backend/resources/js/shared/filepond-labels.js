/** FilePond's built-in messages in the panel language (lang/{en,ar}/js.php → shared.upload.*). */
const tr = (key, fallback) => {
    const v = typeof window.t === 'function' ? window.t(`shared.upload.${key}`) : null;
    return v && v !== `shared.upload.${key}` ? v : fallback;
};

export default function filepondLabels() {
    return {
        labelIdle: tr('drop_files_label', 'Drag & drop files or <span class="filepond--label-action">Browse</span>'),
        labelInvalidField: tr('invalid_field', 'Field contains invalid files'),
        labelFileWaitingForSize: tr('waiting_for_size', 'Waiting for size'),
        labelFileSizeNotAvailable: tr('size_not_available', 'Size not available'),
        labelFileLoading: tr('loading', 'Loading'),
        labelFileLoadError: tr('load_error', 'Error during load'),
        labelFileProcessing: tr('uploading', 'Uploading'),
        labelFileProcessingComplete: tr('upload_complete', 'Upload complete'),
        labelFileProcessingAborted: tr('upload_cancelled', 'Upload cancelled'),
        labelFileProcessingError: tr('upload_failed', 'Upload failed'),
        labelFileProcessingRevertError: tr('revert_error', 'Error during revert'),
        labelFileRemoveError: tr('remove_error', 'Error during remove'),
        labelTapToCancel: tr('tap_to_cancel', 'tap to cancel'),
        labelTapToRetry: tr('tap_to_retry', 'tap to retry'),
        labelTapToUndo: tr('tap_to_undo', 'tap to undo'),
        labelButtonRemoveItem: tr('remove', 'Remove'),
        labelButtonAbortItemLoad: tr('abort', 'Abort'),
        labelButtonRetryItemLoad: tr('retry', 'Retry'),
        labelButtonAbortItemProcessing: tr('cancel', 'Cancel'),
        labelButtonUndoItemProcessing: tr('undo', 'Undo'),
        labelButtonRetryItemProcessing: tr('retry', 'Retry'),
        labelButtonProcessItem: tr('upload', 'Upload'),
        labelMaxFileSizeExceeded: tr('file_too_large', 'File is too large'),
        labelMaxFileSize: tr('max_file_size', 'Maximum file size is {filesize}'),
        labelFileTypeNotAllowed: tr('type_not_allowed', 'File of invalid type'),
        fileValidateTypeLabelExpectedTypes: tr('expected_types', 'Expects {allButLastType} or {lastType}'),
        credits: false,
    };
}
