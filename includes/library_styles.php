<?php $libraryThemeVersion = substr(hash_file('sha256', __DIR__ . '/../assets/library-theme.css'), 0, 12); ?>
<link rel="stylesheet" href="<?= $libraryAssetPath ?? '../assets/' ?>library-theme.css?v=<?= $libraryThemeVersion ?>">
<?php if (!isset($libraryAssetPath) && ($_SESSION['role'] ?? '') === 'Student'): ?>
    <?php $studentNotificationsVersion = substr(hash_file('sha256', __DIR__ . '/../assets/student-notifications.css'), 0, 12); ?>
    <link rel="stylesheet" href="../assets/student-notifications.css?v=<?= $studentNotificationsVersion ?>">
<?php endif; ?>
