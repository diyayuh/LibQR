<?php foreach ($policySections as $id => [$heading, $paragraphs]): ?>
    <section class="library-policy-section" id="<?= escape(($policySectionPrefix ?? '') . $id) ?>" tabindex="-1">
        <h2 class="h4"><?= escape($heading) ?></h2>
        <?php foreach ($paragraphs as $paragraph): ?>
            <p><?= escape($paragraph) ?></p>
        <?php endforeach; ?>
        <?php foreach ($policyReferences[$id] ?? [] as $label => $href): ?>
            <p><a href="<?= escape($href) ?>"<?= !empty($policySectionPrefix) ? ' target="_blank" rel="noopener"' : '' ?>><?= escape($label) ?></a></p>
        <?php endforeach; ?>
    </section>
<?php endforeach; ?>
