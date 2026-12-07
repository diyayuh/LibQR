<?php
$policyTitle = 'Privacy Policy';
$fromRegistration = ($_GET['from'] ?? '') === 'register';
$relatedPolicyTitle = 'Terms of Use';
$relatedPolicyPath = 'terms_of_use.php' . ($fromRegistration ? '?from=register' : '');
$policySections = [
    'purpose' => ['Introduction and purpose', [
        'VSU QRLibrary is the library management system for Visayas State University Isabel. This notice describes the personal information the system handles when students register, use their accounts, or borrow and return library materials.',
    ]],
    'registration' => ['Student registration', [
        'Self-registration collects your student ID, first and last names, email address, course, year level, and chosen username. The system checks for duplicate student IDs, email addresses, and usernames during registration.',
    ]],
    'account' => ['Student accounts and profiles', [
        'The student profile holds your student ID, name, email address, course, and year level. It is linked to a login account that holds your username, role, account status, and password hash. The system uses a session cookie to keep you signed in as you navigate.',
    ]],
    'email' => ['Email and verification', [
        'Self-registration creates an inactive account and sends a six-digit code to your email address. The system stores a hashed copy of the code with its expiry time and tracks verification attempts. The code expires after five minutes. Successful verification opens a restricted student session so you can set your password and activate the account.',
        'Your email address can also be used for library due-date and overdue notices when staff send those notices through the system.',
    ]],
    'passwords' => ['Password storage and security', [
        'VSU QRLibrary stores password hashes and checks your password against its hash during sign-in. Keep your password private and sign out when you finish using a shared device.',
    ]],
    'circulation' => ['Borrowing and return records', [
        'The system links each borrowing record to a student, a specific book copy, and the account that processed the borrowing. It records the borrowing date, due date, return date when applicable, and transaction status. Students can review their own history. Staff use these records to process returns, identify overdue items, and prepare library reports.',
    ]],
    'qr-codes' => ['QR codes', [
        'A QR label represents a book copy. Staff scan the label to look up the copy and confirm the relevant borrowing or return in VSU QRLibrary. The system links the copy to the student in the circulation record when staff record the borrowing.',
        'Each student account also has a separate identification QR code. It contains a random identifier linked to the account. The system stores its lookup hash and an encrypted copy so you can display, download, or print the same QR. Library staff can use it to identify your account when borrowing. Returning a book requires the book copy QR.',
    ]],
    'activity' => ['Activity and notification records', [
        'In-system notifications record events such as borrowing, returns, upcoming due dates, and overdue borrowings, along with when a notification was created and marked as read. Borrowing email delivery records can include the recipient address, student name, book title, send status, timestamps, and error details. Application error logs can also record technical details when an operation fails.',
    ]],
    'processing' => ['How information is used', [
        'The system uses this information to create and verify student accounts, manage sign-in, identify borrowers, track book copies and borrowing history, send library notices, support reporting, and diagnose operational errors.',
    ]],
    'storage' => ['Data storage and protection', [
        'Account, verification, circulation, and notification records are stored in the system database. The application uses password and verification-code hashing, session controls, role checks, and request validation where implemented to protect account and transaction operations.',
    ]],
    'access' => ['Authorized access', [
        'Students can view account and circulation information associated with their own account. Staff using authorized administrator accounts can access student profiles, borrowing and return records, reports, and notification tools for library operations.',
    ]],
    'services' => ['Third-party email delivery', [
        'VSU QRLibrary uses PHPMailer to send email through the Brevo SMTP relay. Brevo receives the address, recipient name, and message contents needed for delivery. Verification messages contain the verification code. Borrowing notices can contain book and due-date details.',
    ]],
    'retention' => ['Retention and deletion', [
        'Verification codes expire after five minutes, and the application removes verification records on successful verification. Verification expiry controls whether a code can be used. The student-management workflow preserves student profiles and their linked accounts when borrowing history exists. Contact the library about retention periods and how to request deletion or restriction of your records.',
    ]],
    'rights' => ['Your data subject rights', [
        'Under the Philippine Data Privacy Act of 2012 (Republic Act No. 10173), you may have rights to be informed, access and correct your personal data, object to processing, request erasure or blocking, obtain data portability, seek damages, and file a complaint with the National Privacy Commission. The applicable conditions depend on the request and the law.',
    ]],
    'contact' => ['Privacy questions and requests', [
        'Visit the VSU Isabel campus library desk for questions about your VSU QRLibrary records. For privacy concerns or requests to exercise your rights, contact the VSU Data Protection Office using the contact details in the university’s General Privacy Notice. Keep your password and verification code private when requesting assistance.',
    ]],
];
$policyReferences = [
    'rights' => [
        'Republic Act No. 10173' => 'https://privacy.gov.ph/data-privacy-act/',
        'National Privacy Commission data subject rights' => 'https://privacy.gov.ph/data-subject-rights/',
    ],
    'contact' => [
        'VSU Data Protection Office contact details' => 'https://www.vsu.edu.ph/about/privacy',
    ],
];
require __DIR__ . '/includes/library_policy_page.php';
