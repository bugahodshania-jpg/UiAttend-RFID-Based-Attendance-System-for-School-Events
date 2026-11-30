<?php
$reasonInputId = (string)($reasonInputId ?? 'superadmin-delete-reason');
$reasonFormId = (string)($reasonFormId ?? '');
?>
<div class="deletion-reason-field superadmin-deletion-reason">
    <label for="<?php echo htmlspecialchars($reasonInputId, ENT_QUOTES, 'UTF-8'); ?>">Reason for deletion <span aria-hidden="true">*</span></label>
    <textarea id="<?php echo htmlspecialchars($reasonInputId, ENT_QUOTES, 'UTF-8'); ?>" name="reason"<?php echo $reasonFormId !== '' ? ' form="' . htmlspecialchars($reasonFormId, ENT_QUOTES, 'UTF-8') . '"' : ''; ?> data-deletion-reason minlength="20" maxlength="255" required placeholder="Explain why this data should be deleted" aria-describedby="<?php echo htmlspecialchars($reasonInputId, ENT_QUOTES, 'UTF-8'); ?>-guidance <?php echo htmlspecialchars($reasonInputId, ENT_QUOTES, 'UTF-8'); ?>-error"><?php echo htmlspecialchars((string)($reasonValue ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
    <div class="deletion-reason-guidance"><span id="<?php echo htmlspecialchars($reasonInputId, ENT_QUOTES, 'UTF-8'); ?>-guidance">At least 20 characters and 3 words.</span><span class="deletion-reason-count">0 / 255</span></div>
    <p class="deletion-reason-error" id="<?php echo htmlspecialchars($reasonInputId, ENT_QUOTES, 'UTF-8'); ?>-error" role="alert" hidden></p>
</div>
