<div class="col">
    <?php if (isset($exportTo)) if (count($exportTo) > 0) { ?>
        <button type="button" class="btn btn-secondary float-end" data-bs-toggle="modal" data-bs-target="#filterModal" onclick="goModal('export-<?= $pag ?>', '<?= t('export') ?>')">
            <i class="fas fa-download"></i>
        </button>
    <?php } ?>
    <?php
    // $extraButtons = ['name' => 'text']: the module's pages <module>-<name>.htm the role has in its rights, left of Export
    $extraBtns = [];
    foreach ((array)($extraButtons ?? []) as $ebName => $ebText)
        if (preg_match('/^[A-Za-z0-9_]+$/', (string)$ebName) && is_scalar($ebText) && in_array((string)$ebName, $rcr['details_v'] ?? []))
            $extraBtns[$ebName] = $ebText;
    if ($extraBtns) { ?>
        <div class="float-end d-flex gap-1 me-1">
            <?php foreach ($extraBtns as $ebName => $ebText) { ?>
                <a href="./<?= $param[0] ?>-<?= $ebName ?>.htm" class="btn btn-outline-secondary"><?= htmlspecialchars((string)$ebText) ?></a>
            <?php } ?>
        </div>
    <?php } ?>
    <?php
    if (file_exists("settings/$pag/header.php")) {
        include("settings/$pag/header.php");
    } else {
        echo "<h5>" . ($title ?? $pag) . "</h5>";
    }
    $iSpecials = [];
    foreach ($inlineSpecials ?? [] as $sp => $btn)
        if (in_array($sp, $rcr['details_v']))
            $iSpecials[$sp] = $btn;
    ?>
    <table class="table table-striped table-bordered table-sm">
        <thead class="bg-gray text-white">
            <tr class="text-center">
                <th width="3%">
                    <a href="<?php echo $param[0] ?>-add.htm" class="btn btn-light text-white"><i class="fas fa-plus"></i></a>
                </th>
                <?php foreach ($fields as $f) { ?>
                    <th>
                        <?= is_array($f) ? $f['name'] : $f ?>
                    </th>
                <?php } ?>
                <?php if (count($iSpecials) > 0) { ?>
                    <th>&nbsp;</th>
                <?php } ?>
                <th width="2%">&nbsp;</th>
            </tr>
            <tr class="text-center bg-gray">
                <th>
                    <?php if (($filtersExists != 0) && (($showFilter ?? '') != 'no')) { ?>
                        <form action="<?php echo $_SERVER['REQUEST_URI'] ?>" method="post" name="clearfilters">
                            <input type="hidden" name="fv" value="999" />
                        </form>
                        <span class="fa-stack" onclick="document.clearfilters.submit()" style="cursor:pointer">
                            <i class="fas fa-filter text-orange fa-stack-1x"></i>
                            <i class="fas fa-ban fa-stack-1x fa-lg text-danger"></i>
                        </span>
                        <?php } else { ?>&nbsp;<?php } ?>
                </th>
                <?php foreach ($fields as $k => $f) { ?>
                    <th>
                        <form action="" method="post" id="ord_<?php echo $k ?>">
                            <?php if (($showFilter ?? '') != 'no') { ?>
                                <i class="fa fa-filter float-start text-<?php echo (isset($_SESSION['filter'][$k]) ? 'orange' : 'white'); ?>" data-bs-toggle="modal" data-bs-target="#filterModal" onclick="goModal('filter-<?php echo $pag ?>-<?php echo $k ?>', '<?= t('filter') ?>')"></i>
                            <?php } ?>
                            <input name="order" type="hidden" value="<?php echo $k ?>" />
                            <?php if (($showOrder ?? '') != 'no') {
                                if (!isset($_SESSION['order'][$k])) {
                            ?>
                                    <input name="ordertype" type="hidden" value="up" />
                                    <i class="fa fa-sort float-end text-white" onclick="$('#ord_<?php echo $k ?>').submit()" style="cursor:pointer"></i>
                                <?php } else { ?>
                                    <input id="ord_<?php echo $k ?>_type" name="ordertype" type="hidden" value="<?php echo ($_SESSION['order'][$k] == 'up' ? 'dn' : 'up') ?>" />
                                    <i class="fa float-end text-orange shadow-white fa-sort-<?php echo $_SESSION['order'][$k] == "up" ? "up" : "down" ?>" onclick="$('#ord_<?php echo $k ?>').submit()" oncontextmenu="$('#ord_<?php echo $k ?>_type').val('');$('#ord_<?php echo $k ?>').submit(); return false;" style="cursor:pointer"></i>
                            <?php }
                            }
                            ?>
                        </form>
                    </th>
                <?php } ?>
                <?php if (count($iSpecials) > 0) { ?>
                    <th>&nbsp;</th>
                <?php } ?>
                <th>
                    <input type="checkbox" id="ba" onchange="checkAll($(this).is(':checked'))">
                    <label class="form-check-label text-light" for="ba"></label>
                </th>
            </tr>
        </thead>
        <form action="" method="post" id="multiForm" name="multiForm">
            <tbody>
                <input name="multi" type="hidden" value="yes" />
                <?php if (isset($rows)) if (count($rows) == 0) { ?>
                    <tr>
                        <td class="text-center" colspan="<?= 2 + count($fields) ?>">
                            <?= showMessage($MESSAGE, 'danger'); ?>
                        </td>
                    </tr>
                    <?php
                } else {
                    foreach ($rows as $r) {
                        $rowClass = '';
                        $cellClass = [];
                        if (file_exists("settings/$pag/line.php"))
                            include("settings/$pag/line.php");
                    ?>
                        <tr class="<?= $rowClass ?>">
                            <td class="text-center">
                                <div class="btn-group dropend">
                                    <button type="button" class="btn btn-light dropdown-toggle" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"></button>
                                    <div class="dropdown-menu">
                                        <?php
                                        foreach ($specials as $sp)
                                            if (in_array($sp, $rcr['details_v'])) {
                                                $spd = $sp;
                                                if (isset($stitles[$sp]))
                                                    $spd = $stitles[$sp];
                                        ?>
                                            <a class="dropdown-item" href="./<?= $param[0] ?>-<?= $sp ?>-id-<?= $r[$id] ?>.htm"><i class="fa fa-<?= (isset($fontawesome[$sp]) ? $fontawesome[$sp] : $sp) ?>"></i> <?php echo ucfirst($spd) ?></a>
                                        <?php } ?>
                                        <?php if (($rcr['modify_right'] ?? '') == 'Y') { ?>
                                            <a class="dropdown-item" href="./<?php echo $param[0] ?>-edit-id-<?php echo $r[$id] ?>.htm"><i class="fa fa-pencil-alt text-blue shadow-maroon"></i> <?= t('edit') ?></a>
                                        <?php } ?>
                                        <?php if (($rcr['delete_right'] ?? '') == 'Y') { ?>
                                            <a class="dropdown-item" href="./<?php echo $param[0] ?>-drop-id-<?php echo $r[$id] ?>.htm"><i class="fa fa-times text-red shadow-maroon"></i> <?= t('delete') ?></a>
                                        <?php } ?>
                                    </div>
                                </div>
                            </td>
                            <?php foreach ($fields as $k => $v) { ?>
                                <td<?php if (($rcr["modify_right"] ?? '') == 'Y') { ?> class="cell <?= $cellClass[$k] ?? '' ?>" alt="<?php echo $k . '-' . $r[$id] ?>" title="<?= is_array($v) ? $v['name'] : $v ?>" <?php } else { ?> class="<?= $cellClass[$k] ?? '' ?>" <?php } ?>>
                                    <?php
                                    if (file_exists("settings/$pag/{$k}_show.php")) {
                                        include("settings/$pag/{$k}_show.php");
                                    } else {
                                        fieldFormat($k, $v, $r[$k], '', '', $r[$id], $pag);
                                    }
                                    ?></td>
                                <?php } ?>
                                <?php if (count($iSpecials) > 0) { ?>
                                    <td class="text-center">
                                        <?php foreach ($iSpecials as $sp => $btn) { ?>
                                            <a href="./<?= $param[0] ?>-<?= $sp ?>-id-<?= $r[$id] ?>.htm" <?= empty($btn) ? '' : ' class="btn btn-' . $btn . '"' ?>><i class="fa fa-<?= (isset($fontawesome[$sp]) ? $fontawesome[$sp] : $sp) ?>"></i></a>
                                        <?php } ?>
                                    </td>
                                <?php } ?>
                                <td class="text-center">
                                    <input type="checkbox" class="chboxoper" id="b<?= $r[$id] ?>" name="ids[]" value="<?= $r[$id] ?>">
                                    <label class="form-check-label" for="b<?= $r[$id] ?>"></label>
                                </td>
                        </tr>
                <?php }
                }
                ?>
                <tr>
                    <td>&nbsp;</td>
                    <td colspan="<?php echo count($fields) + (($rcr['delete_right'] ?? '') == 'Y' ? 1 : 0) ?>" style="text-align:right">
                        <?php if (is_array($multiOper ?? null)) foreach ($multiOper as $k => $v) { ?>
                            <button class="btn btn-secondary" type="button" data-bs-toggle="modal" data-bs-target="#filterModal" onclick="postModal('multi-<?= $pag ?>-<?php echo $k ?>-<?= $id ?>', '<?php echo $v ?>', $('#multiForm').serialize())"><?php echo $v ?></button>
                        <?php } ?>
                        <?php if (($rcr['delete_right'] ?? '') == 'Y') { ?>
                            <button class="btn bg-gray text-white" type="button" data-bs-toggle="modal" data-bs-target="#filterModal" onclick="postModal('multi-<?= $pag ?>-delete-<?= $id ?>', '<?= t('delete') ?>', $('#multiForm').serialize())"><?= t('delete') ?></button>
                        <?php };
                        if ((($rcr['delete_right'] ?? '') == 'Y') || (is_array($multiOper ?? null))) {
                        ?>
                            <i class="fas fa-reply fa-rotate-90"></i>
                        <?php } ?>
                    </td>
                </tr>
            </tbody>
        </form>
    </table>
</div>
<?php if (!isset($dontshowpages)) { ?>
    <ul class="pagination justify-content-center">
        <li class="page-item">
            <a class="page-link" href="./<?= $param[0] . "-0" . (isset($param[2]) ? "-" . implode("-", array_slice($param, 2)) : '') ?>.htm">
                <i class="fas fa-angle-double-left pb-1 text-maroon"></i>
            </a>
        </li>
        <li class="page-item">
            <a class="page-link" href="./<?= $param[0] . ($st == 0 ? '-0' : '-' . ($st - 1)) . (isset($param[2]) ? "-" . implode("-", array_slice($param, 2)) : '') ?>.htm">
                <i class="fas fa-angle-left pb-1 text-maroon"></i>
            </a>
        </li>
        <li class="page-item">
            <span class="page-link">&nbsp;</span>
        </li>
        <?php
        foreach (pagination_pages($st, $np) as $i)
            if ($i === null) {
        ?>
            <li class="page-item disabled">
                <span class="page-link text-maroon">&hellip;</span>
            </li>
        <?php } else { ?>
            <li class="page-item">
                <a class="page-link<?= $i == $st ? ' bg-gray text-white' : ' text-maroon' ?>" href="./<?= $param[0] . '-' . $i . (isset($param[2]) ? "-" . implode("-", array_slice($param, 2)) : '') ?>.htm">
                    <?= $i + 1 ?>
                </a>
            </li>
        <?php } ?>
        <li class="page-item">
            <span class="page-link">&nbsp;</span>
        </li>
        <li class="page-item">
            <a class="page-link" href="./<?= $param[0] . ($st == $np ? '-' . $np : '-' . ($st + 1)) . (isset($param[2]) ? "-" . implode("-", array_slice($param, 2)) : '') ?>.htm">
                <i class="fas fa-angle-right pb-1 text-maroon"></i>
            </a>
        </li>
        <li class="page-item">
            <a class="page-link" href="./<?= $param[0] . '-' . $np . (isset($param[2]) ? "-" . implode("-", array_slice($param, 2)) : '') ?>.htm">
                <i class="fas fa-angle-double-right pb-1 text-maroon"></i>
            </a>
        </li>
    </ul>
<?php } ?>
<?php if (file_exists("settings/$pag/bottom.php")) include("settings/$pag/bottom.php"); ?>
<div class="modal fade" id="filterModal" tabindex="-1" role="dialog" aria-labelledby="filterModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-gray text-white">
                <h5 class="modal-title" id="filterModalTitle">&nbsp;</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= t('close') ?>"></button>
            </div>
            <div class="modal-body">
            </div>
        </div>
    </div>
</div>
<div id="contextMenu" class="card clearfix" style="display:none">
    <div class="card-header bg-secondary text-white">
        <span class="panel-info"></span>
        <i class="fa fa-times float-end" style="cursor:pointer"></i>
    </div>
    <div class="card-body">
        <div class="row panel-data"></div>
        <div class="row panel-submit" style="margin-top:10px">
            <div class="col">&nbsp;</div>
            <div class="col"><button type="button" class="btn btn-primary spc" onclick="salveaza()" style="width: 100%"><?= t('ok') ?></button></div>
            <div class="col"><button type="button" class="btn btn-primary spc" onclick="$('#contextMenu').hide();" style="width: 100%"><?= t('cancel') ?></button></div>
        </div>
    </div>
</div>
<script type="text/javascript">
    $(function() {
        $("body").on("contextmenu", ".cell", function(e) {
            $("#contextMenu .panel-info").html(<?= json_encode(t('editing_field') . ' ') ?> + $(this).attr("title"));
            $("#contextMenu .panel-data").html('<i class="fa fa-spinner fa-pulse fa-2x"></i>');
            $("#contextMenu .panel-submit").slideUp('fast');
            mx = e.clientX;
            wx = $(window).width();
            if (mx > wx * 0.7) mx = wx * 0.7 - 5;
            $("#contextMenu").css({
                display: "block",
                left: mx,
                top: e.clientY,
                width: '30%'
            });
            $.ajax({
                url: "ajax/modal.php?p=medit-<?php echo $pag ?>-" + $(this).attr("alt")
            }).done(function(msg) {
                $("#contextMenu .panel-submit").slideDown();
                $("#contextMenu .panel-data").html(msg);
            });
            return false;
        });
        $("#contextMenu").on("click", ".fa-times", function() {
            $("#contextMenu").hide();
        });
    });

    function salveaza() {
        sid = $('#ajaxid').val();
        sfld = $('#ajaxfield').val();
        $.post("ajax/modal.php?p=mdoedit-<?php echo $pag ?>", {
            id: sid,
            field: sfld,
            item: $('#ajaxitem').val()
        }, function(msg) {
            $('.cell[alt="' + sfld + '-' + sid + '"]').html(msg);
            $('#contextMenu').hide();
        });
    }

    function checkAll(x) {
        $(".chboxoper").prop("checked", x == 1);
    }

    function goModal(l, t, s = '') {
        $('#filterModalTitle').html(t);
        $('#filterModal .modal-dialog').removeClass('modal-lg').removeClass('modal-sm');
        if (s != '')
            $('#filterModal .modal-dialog').addClass('modal-' + s);
        $('#filterModal .modal-body').html('<i class="fa fa-spinner fa-pulse fa-2x"></i>');
        $.ajax({
            url: "ajax/modal.php?p=" + l,
        }).done(function(msg) {
            $('#filterModal .modal-body').html(msg);
        });
    }

    function postModal(l, t, p, s = '') {
        $('#filterModalTitle').html(t);
        $('#filterModal .modal-body').html('<i class="fa fa-spinner fa-pulse fa-2x"></i>');
        $('#filterModal .modal-dialog').removeClass('modal-lg').removeClass('modal-sm');
        if (s != '')
            $('#filterModal .modal-dialog').addClass('modal-' + s);
        $.post("ajax/modal.php?p=" + l, p)
            .done(function(msg) {
                $('#filterModal .modal-body').html(msg);
            });
    }
</script>