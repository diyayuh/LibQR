<?php
$policyTitle = 'Terms of Use';
$fromRegistration = ($_GET['from'] ?? '') === 'register';
$relatedPolicyTitle = 'Privacy Policy';
$relatedPolicyPath = 'privacy_policy.php' . ($fromRegistration ? '?from=register' : '');
$policySections = [
    'purpose' => ['Purpose of VSU QRLibrary', [
        'VSU QRLibrary helps Visayas State University Isabel manage the library catalog, track individual book copies, and record borrowing and returns. Students can browse the catalog and review their own borrowing history. Authorized library staff process circulation transactions.',
    ]],
    'acceptable-use' => ['Acceptable use', [
        'Use VSU QRLibrary for library activities available to your account. Follow staff instructions when borrowing or returning materials, and report errors in your account or transaction history to the library.',
    ]],
    'account' => ['Student account responsibilities', [
        'Use your own account and provide accurate student identification, name, email address, course, and year level during registration. Use an email address you can access to complete verification. Ask library staff for help if your account details need correction.',
    ]],
    'security' => ['Account security', [
        'Keep your password and verification code private. Complete password setup when prompted, sign out after using a shared device, and contact the library if you suspect someone else has used your account.',
    ]],
    'catalog' => ['Using the library catalog', [
        'Use the catalog to find library materials and check their recorded availability. Ask library staff to confirm availability and process a checkout before taking a book.',
    ]],
    'loans' => ['Borrowing and returning books', [
        'Have library staff record when you borrow and return a book. Check your borrowing history for the correct item and due date. Take care of materials while they are in your possession, and tell staff promptly if there is a problem with a book or a transaction.',
    ]],
    'due-dates' => ['Due dates and overdue books', [
        'Return each book by the due date on its borrowing record. The system identifies outstanding borrowings as overdue after their due date. Review your borrowing history and contact staff if a due date or return status appears incorrect.',
    ]],
    'scanning' => ['QR scanning and transaction confirmation', [
        'Keep book-copy QR labels intact. Library staff use the label to look up the specific copy and confirm the transaction in the system. Ask staff to check the copy if its label is missing or unreadable.',
        'Present your own Student QR when staff use QR identification for borrowing. Keep downloaded or printed copies private. Scanning identifies your account. Library staff confirm the borrowing separately.',
    ]],
    'prohibited-use' => ['Prohibited activities', [
        'Do not impersonate another user, use another person’s credentials, access records outside your assigned role, bypass access controls, interfere with service, or alter catalog, account, or circulation records without authorization. Do not replace, tamper with, or use a QR label to misidentify a book copy.',
    ]],
    'availability' => ['Availability and maintenance', [
        'Maintenance or service interruptions may affect access to the catalog, notifications, or account records. If the system is unavailable or a transaction appears incomplete, contact library staff to confirm its status.',
    ]],
    'restrictions' => ['Account restrictions', [
        'Sign-in requires an active account. Self-registered accounts must complete email verification before they can sign in. If staff need to restrict access for a security or misuse concern, contact the library to ask about the reason and how access can be restored under applicable university procedures.',
    ]],
    'changes' => ['Changes to these terms', [
        'These terms may be updated as the system or applicable library procedures change. Refer to this page for the current terms.',
    ]],
    'contact' => ['Contact the library', [
        'Visit the VSU Isabel campus library desk for help with VSU QRLibrary, account access, catalog entries, due dates, or borrowing and return records.',
    ]],
];
require __DIR__ . '/includes/library_policy_page.php';
