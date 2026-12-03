<?php
// Info boxes panel. login__dashboard.setari names the module whose boxes are shown: "box=<module>" or just "<module>"
// (default: utilizatori). The boxes ($boxData = [...]) come from settings/<module>/infobox.php,
// else settings_default/<module>/infobox.php; see template/<T>/dashboard-infoboxes.tpl.php for the keys.
foreach ($panelRows as $rk => $rv)
    foreach ($rv['panels'] as $k => $v)
        if ($v['fisier'] == 'infoboxes') {
            $setari = trim((string)($v['setari'] ?? ''));
            $opt = [];
            if (strpos($setari, '=') !== false) parse_str($setari, $opt);
            else $opt['box'] = $setari;
            $box = is_string($opt['box'] ?? null) ? basename(trim($opt['box'])) : '';
            if ($box === '') $box = 'utilizatori';
            $boxData = [];
            if (db_is_ident($box)) { // module names only: never a path from the database
                if (file_exists("settings/$box/infobox.php")) include("settings/$box/infobox.php");
                elseif (file_exists("settings_default/$box/infobox.php")) include("settings_default/$box/infobox.php");
            }
            $panelRows[$rk]['panels'][$k]['setari'] = $opt;
            $panelRows[$rk]['panels'][$k]['data'] = is_array($boxData) ? $boxData : [];
//            $panelRows[$rk]['panels'][$k]['no_box'] = 1;
        }
