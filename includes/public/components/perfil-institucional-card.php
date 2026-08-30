<?php
$profileClassPrefix = $profileClassPrefix ?? 'profile-card';
$profilePhoto = trim((string) ($profilePhoto ?? ''));
$profileName = trim((string) ($profileName ?? ''));
$profileRole = trim((string) ($profileRole ?? ''));
$profilePeriods = $profilePeriods ?? [];
$profilePeriodIcon = $profilePeriodIcon ?? 'fa-solid fa-award';
$profilePlaceholderIcon = $profilePlaceholderIcon ?? 'fa-solid fa-user';
$profilePhotoAlt = $profilePhotoAlt ?? $profileName;

if (!is_array($profilePeriods)) {
    $profilePeriods = [$profilePeriods];
}

$renderSplitName = static function (string $name): string {
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    if (count($parts) <= 1) {
        return htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    }

    $middle = (int) ceil(count($parts) / 2);
    $firstLine = implode(' ', array_slice($parts, 0, $middle));
    $secondLine = implode(' ', array_slice($parts, $middle));

    return htmlspecialchars($firstLine, ENT_QUOTES, 'UTF-8') . '<br>' . htmlspecialchars($secondLine, ENT_QUOTES, 'UTF-8');
};
?>

<article class="<?= htmlspecialchars((string) $profileClassPrefix, ENT_QUOTES, 'UTF-8'); ?>">
    <div class="<?= htmlspecialchars((string) $profileClassPrefix, ENT_QUOTES, 'UTF-8'); ?>__photo">
        <?php if ($profilePhoto !== ''): ?>
            <img src="<?= htmlspecialchars($profilePhoto, ENT_QUOTES, 'UTF-8'); ?>" alt="<?= htmlspecialchars((string) $profilePhotoAlt, ENT_QUOTES, 'UTF-8'); ?>">
        <?php else: ?>
            <div class="<?= htmlspecialchars((string) $profileClassPrefix, ENT_QUOTES, 'UTF-8'); ?>__photo-placeholder">
                <i class="<?= htmlspecialchars((string) $profilePlaceholderIcon, ENT_QUOTES, 'UTF-8'); ?>"></i>
            </div>
        <?php endif; ?>
    </div>

    <div class="<?= htmlspecialchars((string) $profileClassPrefix, ENT_QUOTES, 'UTF-8'); ?>__body">
        <?php if ($profileRole !== ''): ?>
            <p class="<?= htmlspecialchars((string) $profileClassPrefix, ENT_QUOTES, 'UTF-8'); ?>__role">
                <?= htmlspecialchars($profileRole, ENT_QUOTES, 'UTF-8'); ?>
            </p>
        <?php endif; ?>

        <p class="<?= htmlspecialchars((string) $profileClassPrefix, ENT_QUOTES, 'UTF-8'); ?>__name">
            <?= $renderSplitName($profileName); ?>
        </p>
    </div>

    <?php foreach ($profilePeriods as $period): ?>
        <?php if (trim((string) $period) === '') {
            continue;
        } ?>
        <div class="<?= htmlspecialchars((string) $profileClassPrefix, ENT_QUOTES, 'UTF-8'); ?>__period">
            <i class="<?= htmlspecialchars((string) $profilePeriodIcon, ENT_QUOTES, 'UTF-8'); ?>"></i>
            <?= htmlspecialchars((string) $period, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endforeach; ?>
</article>
