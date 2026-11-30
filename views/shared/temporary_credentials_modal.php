<?php if (is_array($newAccountCredentials ?? null)): ?>
<?php
$credentialUsername = htmlspecialchars((string)$newAccountCredentials['username'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$credentialPassword = htmlspecialchars((string)$newAccountCredentials['password'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$credentialIsSuperAdmin = ($newAccountCredentials['role'] ?? '') === 'SuperAdmin';
$credentialEmail = htmlspecialchars((string)($newAccountCredentials['email'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$credentialEmailAccepted = !empty($newAccountCredentials['email_sent']);
?>
<div class="temporary-credentials-overlay open" id="temporary-credentials-modal">
    <div class="temporary-credentials-card" role="dialog" aria-modal="true" aria-labelledby="temporary-credentials-title" aria-describedby="temporary-credentials-description">
        <div class="temporary-credentials-icon" aria-hidden="true">✓</div>
        <h2 id="temporary-credentials-title"><?php echo $credentialIsSuperAdmin ? 'Super Admin' : 'Admin'; ?> Account Created</h2>
        <p id="temporary-credentials-description">
            <?php if ($credentialEmailAccepted): ?>
                The email server accepted the credentials for <strong><?php echo $credentialEmail; ?></strong>, but inbox delivery is not confirmed.
            <?php else: ?>
                The credential email could not be sent to <strong><?php echo $credentialEmail; ?></strong>.
            <?php endif; ?>
            Copy the credentials if the account holder needs them. The temporary password is shown only once.
        </p>
        <div class="temporary-credentials-field">
            <label for="temporary-credentials-username">Username</label>
            <input id="temporary-credentials-username" type="text" readonly autocomplete="off" value="<?php echo $credentialUsername; ?>">
        </div>
        <div class="temporary-credentials-field">
            <label for="temporary-credentials-password">Temporary password</label>
            <input id="temporary-credentials-password" type="text" readonly autocomplete="off" value="<?php echo $credentialPassword; ?>">
        </div>
        <?php if ($credentialIsSuperAdmin): ?>
        <p class="temporary-credentials-notice">This Super Admin can use the portal after setup when no other Super Admin is signed in.</p>
        <?php endif; ?>
        <p class="temporary-credentials-steps">Sign in with the temporary password, verify the email OTP, create a new password, and complete personal information and security questions.</p>
        <div class="temporary-credentials-actions">
            <button type="button" id="temporary-credentials-copy">Copy credentials</button>
            <button type="button" id="temporary-credentials-close">Done</button>
        </div>
        <a class="temporary-credentials-login" href="../../server/logout.php">Sign out and go to Login</a>
    </div>
</div>
<?php endif; ?>
