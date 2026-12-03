<div role="main" class="container theme-showcase" style="margin-top:100px;">
    <div class="alert alert-danger" role="alert">
        <i class="fas fa-lock float-start" style="font-size: 3rem; padding: 15px;"></i>
        <h3><?= t('access_denied') ?></h3>
        <h5><?= t('access_denied_text') ?></h5>
        <?php if (!empty($rightsUrl)) { // the user may change the rights: Roles > Rights, at this module ?>
            <a href="<?= htmlspecialchars($rightsUrl) ?>" class="btn btn-outline-danger mt-2"><i class="fas fa-user-shield"></i> <?= t('special_rights') ?></a>
        <?php } ?>
    </div>
</div>
