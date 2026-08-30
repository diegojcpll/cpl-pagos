<?php

// /includes/public/components/card-enlace-publico.php

$linkCardClass = $linkCardClass ?? 'public-link-card';
$linkCardModifier = trim((string) ($linkCardModifier ?? ''));
$linkCardFullClass = trim((string) $linkCardClass . ' ' . $linkCardModifier);
$linkCardTitle = $linkCardTitle ?? '';
$linkCardResponsable = $linkCardResponsable ?? '';
$linkCardText = $linkCardText ?? '';
$linkCardIcon = $linkCardIcon ?? '';  // Ruta imagen o clase Font Awesome
$linkCardHref = $linkCardHref ?? '#';
$linkCardPostData = (isset($linkCardPostData) && is_array($linkCardPostData)) ? $linkCardPostData : [];
$linkCardButtonText = $linkCardButtonText ?? 'Ver más';

$linkCardHeaderClass = $linkCardHeaderClass ?? $linkCardClass . '__header';
$linkCardIconClass = $linkCardIconClass ?? $linkCardClass . '__icon';
$linkCardBodyClass = $linkCardBodyClass ?? $linkCardClass . '__body';
$linkCardTitleClass = $linkCardTitleClass ?? $linkCardClass . '__title';
$linkCardResponsableClass = $linkCardResponsableClass ?? $linkCardClass . '__responsable';
$linkCardTextClass = $linkCardTextClass ?? $linkCardClass . '__text';
$linkCardActionsClass = $linkCardActionsClass ?? $linkCardClass . '__actions';
$linkCardButtonClass = $linkCardButtonClass ?? 'public-link-card__button';
$linkCardHeaderLayout = $linkCardHeaderLayout ?? false;

// Detectar si es imagen
$esImagenIcon = !empty($linkCardIcon) && preg_match('/\.(png|jpg|jpeg|svg|webp|gif)(\/|\?|$)/i', $linkCardIcon);
$iconoDefault = 'fa-solid fa-layer-group';
?>

<article class="<?= htmlspecialchars($linkCardFullClass, ENT_QUOTES, 'UTF-8'); ?>">
    <?php if ($linkCardHeaderLayout): ?>
        <div class="<?= htmlspecialchars((string) $linkCardHeaderClass, ENT_QUOTES, 'UTF-8'); ?>">
            <div class="<?= htmlspecialchars((string) $linkCardIconClass, ENT_QUOTES, 'UTF-8'); ?>">
                <?php if ($esImagenIcon): ?>
                    <img src="<?= htmlspecialchars($basePath . '/' . ltrim((string) $linkCardIcon, '/'), ENT_QUOTES, 'UTF-8'); ?>"
                         alt="<?= htmlspecialchars((string) $linkCardTitle, ENT_QUOTES, 'UTF-8'); ?>"
                         loading="lazy">
                <?php else: ?>
                    <i class="<?= htmlspecialchars(!empty($linkCardIcon) ? (string) $linkCardIcon : $iconoDefault, ENT_QUOTES, 'UTF-8'); ?>"></i>
                <?php endif; ?>
            </div>

            <h2 class="<?= htmlspecialchars((string) $linkCardTitleClass, ENT_QUOTES, 'UTF-8'); ?>">
                <?= htmlspecialchars((string) $linkCardTitle, ENT_QUOTES, 'UTF-8'); ?>
            </h2>
        </div>
        <p class="<?= htmlspecialchars((string) $linkCardResponsableClass, ENT_QUOTES, 'UTF-8'); ?>">
            <strong>Presidente:</strong>
            <?= htmlspecialchars((string) $linkCardResponsable, ENT_QUOTES, 'UTF-8'); ?>
        </p>
        <p class="<?= htmlspecialchars((string) $linkCardTextClass, ENT_QUOTES, 'UTF-8'); ?>">
            <?= htmlspecialchars((string) $linkCardText, ENT_QUOTES, 'UTF-8'); ?>
        </p>
    <?php else: ?>
        <div class="<?= htmlspecialchars((string) $linkCardIconClass, ENT_QUOTES, 'UTF-8'); ?>">
            <?php if ($esImagenIcon): ?>
                <img src="<?= htmlspecialchars($basePath . '/' . ltrim((string) $linkCardIcon, '/'), ENT_QUOTES, 'UTF-8'); ?>"
                     alt="<?= htmlspecialchars((string) $linkCardTitle, ENT_QUOTES, 'UTF-8'); ?>"
                     loading="lazy">
            <?php else: ?>
                <i class="<?= htmlspecialchars(!empty($linkCardIcon) ? (string) $linkCardIcon : $iconoDefault, ENT_QUOTES, 'UTF-8'); ?>"></i>
            <?php endif; ?>
        </div>

        <div class="<?= htmlspecialchars((string) $linkCardBodyClass, ENT_QUOTES, 'UTF-8'); ?>">
            <h2 class="<?= htmlspecialchars((string) $linkCardTitleClass, ENT_QUOTES, 'UTF-8'); ?>">
                <?= htmlspecialchars((string) $linkCardTitle, ENT_QUOTES, 'UTF-8'); ?>
            </h2>
            <p class="<?= htmlspecialchars((string) $linkCardResponsableClass, ENT_QUOTES, 'UTF-8'); ?>">
                <?= htmlspecialchars((string) $linkCardResponsable, ENT_QUOTES, 'UTF-8'); ?>
            </p>
            <p class="<?= htmlspecialchars((string) $linkCardResponsableClass, ENT_QUOTES, 'UTF-8'); ?>">
                <?= htmlspecialchars((string) $linkCardResponsable, ENT_QUOTES, 'UTF-8'); ?>
            </p>
        </div>
    <?php endif; ?>

    <div class="<?= htmlspecialchars((string) $linkCardActionsClass, ENT_QUOTES, 'UTF-8'); ?>">
        <?php if (!empty($linkCardPostData)): ?>
            <form method="post" action="<?= htmlspecialchars((string) $linkCardHref, ENT_QUOTES, 'UTF-8'); ?>" style="margin:0;">
                <?php foreach ($linkCardPostData as $postName => $postValue): ?>
                    <input type="hidden" name="<?= htmlspecialchars((string) $postName, ENT_QUOTES, 'UTF-8'); ?>" value="<?= htmlspecialchars((string) $postValue, ENT_QUOTES, 'UTF-8'); ?>">
                <?php endforeach; ?>
                <?php
                $icon = $basePath . '/assets/img/eye.svg';
                $slot = $linkCardButtonText;
                $tag = 'button';
                $type = 'submit';
                $href = '#';
                $extraClass = $linkCardButtonClass;
                $bgColor = $linkCardButtonBgColor ?? '#858585';
                $textColor = $linkCardButtonTextColor ?? '#FFFFFF';
                $iconColor =  '#FFFFFF';
                $borderColor = $linkCardButtonBorderColor ?? $bgColor;
                $hoverBgColor = $linkCardButtonHoverBgColor ?? '#FFFFFF';
                $hoverTextColor = $linkCardButtonHoverTextColor ?? $bgColor;
                include __DIR__ . '/boton-secundario.php';
                ?>
            </form>
        <?php else: ?>
        <?php
        $icon = $basePath . '/assets/img/eye.svg';;
        $slot = $linkCardButtonText;
        $tag = 'a';
        $href = $linkCardHref;
        $extraClass = $linkCardButtonClass;
        $bgColor = $linkCardButtonBgColor ?? '#858585';
        $textColor = $linkCardButtonTextColor ?? '#FFFFFF';
        $iconColor =  '#FFFFFF';
        $borderColor = $linkCardButtonBorderColor ?? $bgColor;
        $hoverBgColor = $linkCardButtonHoverBgColor ?? '#FFFFFF';
        $hoverTextColor = $linkCardButtonHoverTextColor ?? $bgColor;
        include __DIR__ . '/boton-secundario.php';
        ?>
        <?php endif; ?>
    </div>
</article>
<?php unset($linkCardPostData); ?>
