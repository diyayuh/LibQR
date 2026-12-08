<?php
require_once __DIR__ . '/functions.php';

function renderManagementRowActions(string $id, string $name, array $actions): void
{
    ?>
    <button type="button" class="management-actions-trigger" popovertarget="<?= escape($id) ?>"
            aria-label="Actions for <?= escape($name) ?>">
        <svg class="library-icon" viewBox="0 0 24 24" aria-hidden="true">
            <circle cx="12" cy="5" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="12" cy="19" r="1.6"/>
        </svg>
    </button>
    <div id="<?= escape($id) ?>" class="management-row-actions" popover="auto">
        <?php foreach ($actions as $action): ?>
            <?php
            $label = $action['label'];
            $class = $action['icon'] === 'delete' ? 'management-action-delete' : '';
            $href = $action['href'] ?? null;
            $disabled = !empty($action['disabled']);
            ?>
            <?php if ($href !== null): ?>
                <a class="<?= $class ?>" href="<?= escape($href) ?>" data-student-dialog="<?= escape($action['dialogTitle'] ?? $label) ?>">
            <?php else: ?>
                <button type="button" class="<?= $class ?>"
                    <?php if ($disabled): ?>
                        disabled title="Reassign associated books before deleting"
                    <?php elseif ($action['icon'] === 'qr-code'): ?>
                        <use href="../assets/lucide.svg#qr-code"></use>
                    <?php else: ?>
                        data-bs-toggle="modal" data-bs-target="<?= escape($action['target']) ?>"
                    <?php endif; ?>>
            <?php endif; ?>
                <svg class="library-icon" viewBox="0 0 24 24" aria-hidden="true">
                    <?php if ($action['icon'] === 'edit'): ?>
                        <path d="m16 4 4 4M4 20l4.5-1 12-12a2.8 2.8 0 0 0-4-4l-12 12L4 20Z"/>
                    <?php elseif ($action['icon'] === 'delete'): ?>
                        <path d="M3 6h18M8 6V4h8v2m3 0-1 14H6L5 6m5 4v6m4-6v6"/>
                    <?php else: ?>
                        <use href="../assets/lucide.svg#lock"></use>
                    <?php endif; ?>
                </svg>
                <?= escape($label) ?>
            <?php if ($href !== null): ?></a><?php else: ?></button><?php endif; ?>
        <?php endforeach; ?>
    </div>
    <?php
}
