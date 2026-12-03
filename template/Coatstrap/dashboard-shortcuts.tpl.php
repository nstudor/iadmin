<?php
// Shortcuts panel. Works with both login__shortcuts layouts:
//  - stacked icons: fa1, fa2, fa1type, fa2type, fa1color, fa2color, fa1shadow, fa2shadow, extraclass, colors as names
//    (names come from the shortcut settings and are styled by css/colors.css)
//  - single icon:   fontawesome, textcolor / backcolor / bordercolor as CSS colors
//    (free CSS color values from the database, so they stay inline: Bootstrap has no class for them)
$h = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES);
// tiles per row from the PANEL's width (login__dashboard marimesm / marimelg, in 12ths), not the screen's:
// about 2 page columns per tile, so a col-4 panel keeps big tiles (2 per row) and a full-width one shows 6
$lg = (int)($r2['marimelg'] ?? 12) ?: 12;
$sm = (int)($r2['marimesm'] ?? 12) ?: 12;
$perLg = max(2, min(6, (int)round($lg / 2)));
$perSm = max(2, min(4, (int)round($sm / 3)));
?>
<div class="row g-3 row-cols-2 row-cols-sm-<?= $perSm ?> row-cols-lg-<?= $perLg ?>">
    <?php foreach (($panelData ?? []) as $r) {
        $newTab = (($r['newtab'] ?? 'N') == 'Y') ? ' target="_blank" rel="noopener"' : '';
        $stacked = !empty($r['fa1']) || !empty($r['fa2']);
    ?>
        <div class="col">
            <div class="ratio ratio-1x1">
                <?php if ($stacked) { ?>
                    <a href="<?= $h($r['link'] ?? '') ?>"<?= $newTab ?> class="d-flex flex-column align-items-center justify-content-center gap-2 rounded-3 border shadow-sm p-2 text-center text-decoration-none fw-medium text-<?= $h($r['textcolor'] ?? 'body') ?> bg-<?= $h($r['backcolor'] ?? 'body') ?> border-<?= $h($r['bordercolor'] ?? '') ?> <?= $h($r['extraclass'] ?? '') ?>">
                        <span class="fa-stack fa-2x">
                            <?php if (!empty($r['fa1'])) { ?><i class="fa<?= $h($r['fa1type'] ?? 's') ?> fa-<?= $h($r['fa1']) ?> text-<?= $h($r['fa1color'] ?? '') ?> shadow-<?= $h($r['fa1shadow'] ?? '') ?> fa-stack-1x"></i><?php } ?>
                            <?php if (!empty($r['fa2'])) { ?><i class="fa<?= $h($r['fa2type'] ?? 's') ?> fa-<?= $h($r['fa2']) ?> text-<?= $h($r['fa2color'] ?? '') ?> shadow-<?= $h($r['fa2shadow'] ?? ($r['fa1shadow'] ?? '')) ?> fa-stack-1x"></i><?php } ?>
                        </span>
                        <span class="small"><?= $h($r['denumire'] ?? '') ?></span>
                    </a>
                <?php } else { ?>
                    <a href="<?= $h($r['link'] ?? '') ?>"<?= $newTab ?> class="d-flex flex-column align-items-center justify-content-center gap-2 rounded-3 border shadow-sm p-2 text-center text-decoration-none fw-medium" style="background-color:<?= $h($r['backcolor'] ?? '') ?>; border-color:<?= $h($r['bordercolor'] ?? '') ?>; color:<?= $h($r['textcolor'] ?? '') ?>;">
                        <i class="fa fa-<?= $h(($r['fontawesome'] ?? '') ?: 'link') ?> fa-2x" aria-hidden="true"></i>
                        <span class="small"><?= $h($r['denumire'] ?? '') ?></span>
                    </a>
                <?php } ?>
            </div>
        </div>
    <?php } ?>
    <?php if (count($panelData ?? []) == 0) { ?>
        <div class="w-100 text-body-secondary small"><?= t('no_shortcuts') ?></div>
    <?php } ?>
</div>
