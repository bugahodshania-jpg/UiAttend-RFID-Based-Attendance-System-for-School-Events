<?php
session_set_save_handler(
    function () { return true; },
    function () { return true; },
    function () { return ''; },
    function () { return true; },
    function () { return true; },
    function () { return true; }
);
session_start();
require_once __DIR__ . '/../server/actor_password_proof.php';

function checkProof($condition, $message) {
    if (!$condition) throw new RuntimeException($message);
}

checkProof(!consumeActorPasswordProof('', 11, 'cancel_event_request', 42), 'Cancellation accepted a missing password proof.');
$token = issueActorPasswordProof(11, 'cancel_event_request', 42);
checkProof(is_string($token) && strlen($token) === 64, 'Could not issue a password proof.');
checkProof(!consumeActorPasswordProof($token, 11, 'cancel_event_request', 43), 'Proof accepted a different request.');
checkProof(!consumeActorPasswordProof($token, 11, 'cancel_event_request', 42), 'Mismatched proof was reusable.');

$token = issueActorPasswordProof(11, 'cancel_event_request', 42);
checkProof(!consumeActorPasswordProof($token, 12, 'cancel_event_request', 42), 'Proof accepted a different account.');
$token = issueActorPasswordProof(11, 'cancel_event_request', 42);
checkProof(consumeActorPasswordProof($token, 11, 'cancel_event_request', 42), 'Matching proof was rejected.');
checkProof(!consumeActorPasswordProof($token, 11, 'cancel_event_request', 42), 'Proof was reusable.');

$token = issueActorPasswordProof(11, 'cancel_event_request', 42);
$_SESSION['actor_password_proofs'][$token]['expires'] = time() - 1;
checkProof(!consumeActorPasswordProof($token, 11, 'cancel_event_request', 42), 'Expired proof was accepted.');
checkProof(issueActorPasswordProof(11, 'unknown_action', 42) === null, 'Unknown action received a proof.');

checkProof(!consumeActorPasswordProof('', 11, 'delete_account', 42), 'Deletion accepted a missing password proof.');
$token = issueActorPasswordProof(11, 'delete_account', 42);
checkProof(is_string($token) && strlen($token) === 64, 'Could not issue a deletion proof.');
checkProof(!consumeActorPasswordProof($token, 11, 'delete_account', 43), 'Deletion proof accepted a different target.');
checkProof(!consumeActorPasswordProof($token, 11, 'delete_account', 42), 'Mismatched deletion proof was reusable.');
$token = issueActorPasswordProof(11, 'delete_account', 42);
checkProof(!consumeActorPasswordProof($token, 12, 'delete_account', 42), 'Deletion proof accepted a different actor.');
$token = issueActorPasswordProof(11, 'delete_account', 42);
checkProof(!consumeActorPasswordProof($token, 11, 'cancel_event_request', 42), 'Deletion proof accepted a different action.');
$token = issueActorPasswordProof(11, 'delete_account', 42);
checkProof(consumeActorPasswordProof($token, 11, 'delete_account', 42), 'Matching deletion proof was rejected.');
checkProof(!consumeActorPasswordProof($token, 11, 'delete_account', 42), 'Deletion proof was reusable.');

echo "Password proof checks passed.\n";
