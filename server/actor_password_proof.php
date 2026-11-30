<?php

function issueActorPasswordProof($actorId, $intent, $targetId) {
    $actorId = (int)$actorId;
    $targetId = (int)$targetId;
    if (session_status() !== PHP_SESSION_ACTIVE || $actorId <= 0 || $targetId <= 0
        || !in_array($intent, ['cancel_event_request', 'delete_account'], true)) {
        return null;
    }
    if (!isset($_SESSION['actor_password_proofs']) || !is_array($_SESSION['actor_password_proofs'])) {
        $_SESSION['actor_password_proofs'] = [];
    }
    foreach ($_SESSION['actor_password_proofs'] as $oldToken => $oldProof) {
        if (!is_array($oldProof) || (int)($oldProof['expires'] ?? 0) < time()) {
            unset($_SESSION['actor_password_proofs'][$oldToken]);
        }
    }
    $token = bin2hex(random_bytes(32));
    $_SESSION['actor_password_proofs'][$token] = [
        'actor_id' => $actorId,
        'intent' => $intent,
        'target_id' => $targetId,
        'expires' => time() + 120,
    ];
    return $token;
}

function consumeActorPasswordProof($token, $actorId, $intent, $targetId) {
    $token = (string)$token;
    if (session_status() !== PHP_SESSION_ACTIVE || $token === '' || !isset($_SESSION['actor_password_proofs'][$token])) {
        return false;
    }
    $proof = $_SESSION['actor_password_proofs'][$token];
    unset($_SESSION['actor_password_proofs'][$token]);
    return is_array($proof)
        && (int)($proof['expires'] ?? 0) >= time()
        && (int)($proof['actor_id'] ?? 0) === (int)$actorId
        && ($proof['intent'] ?? '') === $intent
        && (int)($proof['target_id'] ?? 0) === (int)$targetId;
}
