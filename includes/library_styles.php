<?php foreach (['admin-actions.css', 'library-theme.css'] as $libraryStyle): ?>
    <?php $libraryStyleVersion = substr(hash_file('sha256', __DIR__ . '/../assets/' . $libraryStyle), 0, 12); ?>
    <link rel="stylesheet" href="<?= $libraryAssetPath ?? '../assets/' ?><?= $libraryStyle ?>?v=<?= $libraryStyleVersion ?>">
<?php endforeach; ?>
<?php if (!isset($libraryAssetPath) && ($_SESSION['role'] ?? '') === 'Student'): ?>
    <?php $studentNotificationsVersion = substr(hash_file('sha256', __DIR__ . '/../assets/student-notifications.css'), 0, 12); ?>
    <link rel="stylesheet" href="../assets/student-notifications.css?v=<?= $studentNotificationsVersion ?>">
<?php endif; ?>
<?php $libraryInterfaceVersion = substr(hash_file('sha256', __DIR__ . '/../assets/library-interface.css'), 0, 12); ?>
<link rel="stylesheet" href="<?= $libraryAssetPath ?? '../assets/' ?>library-interface.css?v=<?= $libraryInterfaceVersion ?>">
<?php
$libraryBackgroundImage = 'images/vsu-bg.png';
$libraryBackgroundVersion = filemtime(__DIR__ . '/../assets/' . $libraryBackgroundImage);
?>
<style>
    :root {
        --library-background-image: url("<?= htmlspecialchars(($libraryAssetPath ?? '../assets/') . $libraryBackgroundImage, ENT_QUOTES, 'UTF-8') ?>?v=<?= $libraryBackgroundVersion ?>");
    }
</style>
