<?php
$allowPendingRegistration = false;
$allowAuthenticatedSetup = true;
$isOnboardingSetup = true;
$securityQuestionsHideBack = false;
$securityQuestionsPageTitle = 'Security Questions | UiAttend';
$securityQuestionsHeading = 'Set Up Your Security Questions';
$securityQuestionsSubtitle = 'Add recovery questions so you can regain access if you forget your password.';
$securityQuestionsSubmitLabel = 'Save and Finish';
$securityQuestionsBackUrl = !empty($_SESSION['setup_link_flow']) ? './login.php' : './account_setup_prompt.php';

include __DIR__ . '/set_security_questions.php';
?>
