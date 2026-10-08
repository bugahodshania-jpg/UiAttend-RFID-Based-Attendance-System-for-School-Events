<?php
$allowPendingRegistration = true;
$allowAuthenticatedSetup = false;
$securityQuestionsPageTitle = 'Registration Security Questions | UiAttend';
$securityQuestionsHeading = 'Create Your Security Questions';
$securityQuestionsSubtitle = 'Choose security questions only you can answer to finish registration.';
$securityQuestionsSubmitLabel = 'Create Account';
$securityQuestionsBackUrl = './register.php';

include __DIR__ . '/set_security_questions.php';
?>
