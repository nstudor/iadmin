<div class="row justify-content-center my-5">
    <div class="col-md-10 col-lg-7 col-xl-6">
        <div class="card border-0 shadow-sm text-center">
            <div class="card-body p-4 p-md-5">
                <span class="fa-stack fa-2x mb-3">
                    <i class="fa-solid fa-circle fa-stack-2x text-danger opacity-25"></i>
                    <i class="fa-solid fa-lock fa-stack-1x text-danger"></i>
                </span>
                <h3 class="mb-2"><?= t('access_denied') ?></h3>
                <p class="text-body-secondary mb-4"><?= t('access_denied_text') ?></p>
                <a href="./" class="btn btn-primary"><i class="fa-solid fa-house me-1"></i> <?= t('dashboard') ?></a>
                <?php if (!empty($rightsUrl)) { // the user may change the rights: Roles > Rights, at this module ?>
                    <a href="<?= htmlspecialchars($rightsUrl) ?>" class="btn btn-outline-secondary ms-1"><i class="fa-solid fa-user-shield me-1"></i> <?= t('special_rights') ?></a>
                <?php } ?>
            </div>
        </div>
    </div>
</div>
