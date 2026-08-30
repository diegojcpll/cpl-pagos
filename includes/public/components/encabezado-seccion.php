<?php
$sectionHeaderClass = $sectionHeaderClass ?? 'home-section__header';
$sectionTitleClass = $sectionTitleClass ?? 'home-section__title';
$sectionSubtitleClass = $sectionSubtitleClass ?? 'home-section__subtitle';
$sectionTitle = $sectionTitle ?? '';
$sectionSubtitle = $sectionSubtitle ?? '';
?>

<div class="<?= htmlspecialchars((string) $sectionHeaderClass, ENT_QUOTES, 'UTF-8'); ?>">
    <h2 class="<?= htmlspecialchars((string) $sectionTitleClass, ENT_QUOTES, 'UTF-8'); ?>">
        <?= htmlspecialchars((string) $sectionTitle, ENT_QUOTES, 'UTF-8'); ?>
    </h2>

    <?php if (trim((string) $sectionSubtitle) !== ''): ?>
        <p class="<?= htmlspecialchars((string) $sectionSubtitleClass, ENT_QUOTES, 'UTF-8'); ?>">
            <?= htmlspecialchars((string) $sectionSubtitle, ENT_QUOTES, 'UTF-8'); ?>
        </p>
    <?php endif; ?>
</div>
