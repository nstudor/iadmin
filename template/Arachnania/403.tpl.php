<div class="ar-status">
    <div class="card"><div class="card-body">
        <div class="ar-status-icon bg-danger-subtle text-danger"><i class="fa-solid fa-lock"></i></div>
        <h3 class="mb-2"><?= t('access_denied') ?></h3>
        <p class="text-body-secondary mb-4"><?= t('access_denied_text') ?></p>
        <a href="./" class="btn btn-primary"><i class="fa-solid fa-house me-1"></i> <?= t('dashboard') ?></a>
        <?php if (!empty($rightsUrl)) { // the user may change the rights: Roles > Rights, at this module ?>
            <a href="<?= htmlspecialchars($rightsUrl) ?>" class="btn btn-outline-secondary ms-1"><i class="fa-solid fa-user-shield me-1"></i> <?= t('special_rights') ?></a>
        <?php } ?>
    </div></div>
</div>
