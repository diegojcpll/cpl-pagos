<?php
$quickHref = $quickHref ?? '#';
$quickIcon = $quickIcon ?? 'fa-solid fa-circle';
$quickText = $quickText ?? '';
$quickClass = $quickClass ?? 'home-action-card';
$quickInnerClass = $quickInnerClass ?? $quickClass . '__inner';
$quickIconClass = $quickIconClass ?? $quickClass . '__icon';
$quickTextClass = $quickTextClass ?? $quickClass . '__text';
$quickAriaLabel = $quickAriaLabel ?? trim(strip_tags(str_replace('<br>', ' ', (string) $quickText)));
$quickIconIsImage = preg_match('/\.(png|jpe?g|gif|webp|svg)(\?.*)?$/i', (string) $quickIcon) === 1;
?>

<a class="<?= htmlspecialchars((string) $quickClass, ENT_QUOTES, 'UTF-8'); ?>" href="<?= htmlspecialchars((string) $quickHref, ENT_QUOTES, 'UTF-8'); ?>" aria-label="<?= htmlspecialchars((string) $quickAriaLabel, ENT_QUOTES, 'UTF-8'); ?>">
    <div class="<?= htmlspecialchars((string) $quickInnerClass, ENT_QUOTES, 'UTF-8'); ?>">
        <span class="<?= htmlspecialchars((string) $quickIconClass, ENT_QUOTES, 'UTF-8'); ?>">
            <?php if ($quickIconIsImage): ?>
                <img src="<?= htmlspecialchars((string) $quickIcon, ENT_QUOTES, 'UTF-8'); ?>" alt="" aria-hidden="true">
            <?php else: ?>
                <i class="<?= htmlspecialchars((string) $quickIcon, ENT_QUOTES, 'UTF-8'); ?>"></i>
            <?php endif; ?>
        </span>
        <span class="<?= htmlspecialchars((string) $quickTextClass, ENT_QUOTES, 'UTF-8'); ?>">
            <?= $quickText; ?>
        </span>
    </div>
</a>
