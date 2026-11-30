<?php
$proofInputId = (string)($proofInputId ?? 'delete-proof');
$proofFormId = (string)($proofFormId ?? '');
?>
<div class="proof-upload" data-proof-upload>
    <span class="proof-upload-heading">Proof of evidence <span aria-hidden="true">*</span></span>
    <input class="proof-upload-input" type="file" id="<?php echo htmlspecialchars($proofInputId); ?>" name="proof"<?php echo $proofFormId !== '' ? ' form="' . htmlspecialchars($proofFormId) . '"' : ''; ?> accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required aria-describedby="<?php echo htmlspecialchars($proofInputId); ?>-hint <?php echo htmlspecialchars($proofInputId); ?>-error">
    <label class="proof-upload-target" for="<?php echo htmlspecialchars($proofInputId); ?>">
        <span class="proof-upload-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V4"></path><path d="m7 9 5-5 5 5"></path><path d="M4 16v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"></path></svg>
        </span>
        <span class="proof-upload-copy"><strong>Choose a file <span>or drag it here</span></strong><small id="<?php echo htmlspecialchars($proofInputId); ?>-hint">PDF, JPG or PNG · Up to 5 MB</small></span>
    </label>
    <div class="proof-upload-selected" hidden>
        <button type="button" class="proof-upload-preview" aria-label="Expand proof image" disabled>
            <img alt="" hidden><span class="proof-upload-file-label">FILE</span>
            <span class="proof-upload-zoom" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="10.5" cy="10.5" r="6.5"></circle><path d="m16 16 5 5M10.5 8v5M8 10.5h5"></path></svg></span>
        </button>
        <span class="proof-upload-details"><strong class="proof-upload-name"></strong><small class="proof-upload-meta"></small></span>
        <span class="proof-upload-actions">
            <button type="button" class="proof-upload-change">Change</button>
            <button type="button" class="proof-upload-remove" aria-label="Remove proof file"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M5 5l14 14M19 5 5 19"></path></svg></button>
        </span>
    </div>
    <p class="proof-upload-error" id="<?php echo htmlspecialchars($proofInputId); ?>-error" role="alert" hidden></p>
</div>
