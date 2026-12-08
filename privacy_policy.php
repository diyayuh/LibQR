<?php
$policyTitle = 'Privacy Policy';
$fromRegistration = ($_GET['from'] ?? '') === 'register';
$relatedPolicyTitle = 'Terms of Use';
$relatedPolicyPath = 'terms_of_use.php' . ($fromRegistration ? '?from=register' : '');
require __DIR__ . '/includes/privacy_policy_content.php';
require __DIR__ . '/includes/library_policy_page.php';
