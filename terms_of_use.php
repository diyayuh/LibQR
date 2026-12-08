<?php
$policyTitle = 'Terms of Use';
$fromRegistration = ($_GET['from'] ?? '') === 'register';
$relatedPolicyTitle = 'Privacy Policy';
$relatedPolicyPath = 'privacy_policy.php' . ($fromRegistration ? '?from=register' : '');
require __DIR__ . '/includes/terms_of_use_content.php';
require __DIR__ . '/includes/library_policy_page.php';
