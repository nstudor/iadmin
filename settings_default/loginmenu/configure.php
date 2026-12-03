<?php
// Menu > Configure: builds settings/<link>/config.php for the module of a menu item. A config.php has two parts:
//   /* auto part start */ ... /* auto part end */  $tabel, $title, $order, $fields, special pages:
//                                                 written by this page (literal values);
//   the rest of the file                          your code, never changed here; it runs after the automated part,
//                                                 so it can change $fields and set $multiOper, ...
// Choose the table, set $title / $order, then for every column: use it, name, type, noAdd / noEdit / noShow.
// Save replaces only the automated part (the previous file is kept as config.php.bak) and keeps the other options
// of a field (selectFrom, table, ...). Literal top-level "$title = ...;", "$order = ...;" (and the other edited variables) statements of the code part
// move to the automated part; other ones (e.g. $title = t('...')) stay in the code, their input is read-only.
// A config.php without the markers gets them on the first save: its top-level "$tabel = ...;" and "$fields = ...;"
// statements are moved between them (they must be literal values), the rest of the file stays as it is.
// No config.php: "Not connected to a table" writes $hasNoTable = 1 and $scriptPage (a template page or a file).
// config.php exists: "Edit config.php" shows the whole file in a textarea (saved only if it is valid PHP).
// List tools: $exportTo (formats) and $extraButtons (['name' => 'text'], buttons between Export and Add that open
// the module's page <link>-<name>.htm; specials are pages of a row: <link>-<name>-id-<id>.htm).
// Special pages: $specials (names), $stitles (titles), $fontawesome (icons), $inlineSpecials (buttons in the list),
// edited together (read-only if one of them is set by code); a new one gets settings/<link>/<name>.php on save.

if (!defined('CFG_SPECIALS')) {
    define('CFG_SPECIALS', ['specials', 'stitles', 'fontawesome', 'inlineSpecials']);
    // variables of the automated part that literal top-level statements of the code part are moved to
    define('CFG_MOVABLE', array_merge(['title', 'order', 'exportTo', 'extraButtons'], CFG_SPECIALS));
    // $exportTo formats (script/export.php)
    define('CFG_EXPORTS', ['xlsx', 'xls', 'ods', 'csv', 'pdf']);
    // button classes of $inlineSpecials (btn-<class>)
    define('CFG_BUTTONS', ['light', 'primary', 'secondary', 'success', 'danger', 'warning', 'info', 'dark',
        'outline-primary', 'outline-secondary', 'outline-success', 'outline-danger', 'outline-warning', 'outline-info', 'outline-dark']);
}

if (!function_exists('cfg_split')) {
    /** True if the PHP source only assigns literal values (strings, numbers, true / false / null, arrays of those) */
    function cfg_is_plain($src)
    {
        $ok = [T_VARIABLE, T_CONSTANT_ENCAPSED_STRING, T_LNUMBER, T_DNUMBER, T_DOUBLE_ARROW, T_ARRAY];
        $prev = null; // previous significant token: "(" is allowed only in array(...)
        foreach (token_get_all($src) as $n => $tk) {
            $id = is_array($tk) ? $tk[0] : $tk;
            if (in_array($id, [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true) || ($n == 0 && $id === T_OPEN_TAG)) continue;
            $plain = in_array($id, $ok, true)
                || ($id === T_STRING && in_array(strtolower($tk[1]), ['true', 'false', 'null'], true))
                || (is_string($id) && strpos('=,;[])-', $id) !== false)
                || ($id === '(' && $prev === T_ARRAY);
            if (!$plain) return false;
            $prev = $id;
        }
        return true;
    }

    /**
     * Moves the top-level "$<name> = ...;" statements ($names) out of PHP code (without "<?php").
     * $plainOnly: move only literal values, other statements stay (their names are returned in "kept").
     * Returns [moved statements, the code without them, kept names]; null if a statement does not end.
     */
    function cfg_move($code, $names, $plainOnly)
    {
        $tk = token_get_all('<?php ' . $code);
        $moved = '';
        $rest = '';
        $kept = [];
        $stmt = null;  // text of the statement being moved
        $depth = 0;    // ( [ depth inside that statement
        $brace = 0;    // { } depth: only top-level statements are moved
        $start = true; // the next significant token starts a statement
        for ($n = 1, $c = count($tk); $n < $c; $n++) {
            $id = is_array($tk[$n]) ? $tk[$n][0] : $tk[$n];
            $txt = is_array($tk[$n]) ? $tk[$n][1] : $tk[$n];
            if ($stmt !== null) {
                $stmt .= $txt;
                if ($id === '(' || $id === '[') $depth++;
                elseif ($id === ')' || $id === ']') $depth--;
                elseif ($id === ';' && $depth == 0) {
                    $start = true;
                    if ($plainOnly && !cfg_is_plain("<?php\n" . $stmt)) {
                        $rest .= $stmt;
                        $kept[] = substr(strtok($stmt, " \t\r\n="), 1);
                    } else {
                        $moved .= $stmt . "\n";
                        // drop the end of the statement's line
                        if (($tk[$n + 1][0] ?? null) === T_WHITESPACE && ($p = strpos($tk[$n + 1][1], "\n")) !== false) {
                            $rest .= substr($tk[$n + 1][1], $p + 1);
                            $n++;
                        }
                    }
                    $stmt = null;
                }
                continue;
            }
            if ($start && $brace == 0 && $id === T_VARIABLE && in_array(substr($txt, 1), $names, true)) {
                $m = $n + 1;
                while (($tk[$m][0] ?? null) === T_WHITESPACE) $m++;
                if (($tk[$m] ?? null) === '=') {
                    $stmt = $txt;
                    $depth = 0;
                    continue;
                }
            }
            $rest .= $txt;
            if (in_array($id, [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) continue;
            if ($id === '{' || $id === T_CURLY_OPEN || $id === T_DOLLAR_OPEN_CURLY_BRACES) $brace++;
            elseif ($id === '}') $brace--;
            $start = in_array($id, [';', '{', '}'], true);
        }
        return $stmt === null ? [$moved, $rest, $kept] : null;
    }

    /**
     * Splits a config.php into [before, automated part, after, names kept in the code]; null if it cannot be read.
     * Literal top-level "$order = ...;" / "$title = ...;" statements of the code part move to the automated part.
     * Without markers: the top-level "$tabel = ...;" / "$fields = ...;" statements move there too.
     */
    function cfg_split($src)
    {
        $a = '/* auto part start */';
        $b = '/* auto part end */';
        $i = strpos($src, $a);
        $j = strpos($src, $b);
        if ($i !== false || $j !== false) {
            if (substr_count($src, $a) != 1 || substr_count($src, $b) != 1 || $j < $i) return null;
            $mv = cfg_move(substr($src, $j + strlen($b)), CFG_MOVABLE, true);
            return $mv ? [substr($src, 0, $i), substr($src, $i + strlen($a), $j - $i - strlen($a)) . "\n" . $mv[0], $mv[1], $mv[2]] : null;
        }
        $bom = strncmp($src, "\xEF\xBB\xBF", 3) == 0 ? "\xEF\xBB\xBF" : ''; // a UTF-8 BOM stays where it is
        $src = substr($src, strlen($bom));
        if (!preg_match('/^<\?php\s/i', $src . "\n")) return null;
        $open = substr($src, 0, 5) . (strpos($src, "\r\n") !== false ? "\r\n" : "\n"); // "<?php" + new line
        $mv1 = cfg_move(substr($src, 5), ['tabel', 'fields'], false);
        $mv2 = $mv1 ? cfg_move($mv1[1], CFG_MOVABLE, true) : null;
        return $mv2 ? [$bom . $open, $mv1[0] . $mv2[0], $mv2[1], $mv2[2]] : null;
    }

    /** Variables set by an automated part (checked with cfg_is_plain first: literal assignments only) */
    function cfg_eval($cfgAuto)
    {
        eval($cfgAuto);
        return array_diff_key(get_defined_vars(), ['cfgAuto' => 1]);
    }

    /**
     * Runs the whole config.php as the module would (the request's variables are visible, its changes stay inside)
     * and returns what Configure shows: tabel, fields, title, order, hasNoTable, scriptPage ([] if it fails).
     */
    function cfg_include($cfgFile)
    {
        extract($GLOBALS, EXTR_SKIP);
        unset($tabel, $fields, $title, $order, $hasNoTable, $scriptPage); // the menu editor's own values
        ob_start();
        try {
            include $cfgFile;
        } catch (Throwable $e) {
            ob_end_clean();
            return [];
        }
        ob_end_clean();
        $ret = [];
        foreach (array_merge(['tabel', 'fields', 'title', 'order', 'hasNoTable', 'scriptPage', 'exportTo', 'extraButtons'], CFG_SPECIALS) as $n)
            if (isset($$n)) $ret[$n] = $$n;
        return $ret;
    }

    /** PHP source of a value: short arrays, 4-space indent; scalars through var_export() (safe quoting) */
    function cfg_export($v, $ind = '')
    {
        if (is_object($v) || is_resource($v)) throw new Exception('not exportable');
        if (!is_array($v)) return var_export($v, true);
        if (!$v) return '[]';
        $list = array_values($v) === $v; // [0 => a, 1 => b] is written as [a, b]
        if ($list && count(array_filter($v, 'is_scalar')) == count($v)) return '[' . implode(', ', array_map(fn($x) => var_export($x, true), $v)) . ']';
        $s = "[\n";
        foreach ($v as $k => $x) $s .= "$ind    " . ($list ? '' : var_export($k, true) . ' => ') . cfg_export($x, "$ind    ") . ",\n";
        return "$s$ind]";
    }

    /** Options of a field type: fieldtypes/<type>.options.php (option => kind, see that file); '' = text */
    function cfg_type_options($type)
    {
        $type = $type === '' ? 'text' : $type;
        $f = "fieldtypes/$type.options.php";
        return preg_match('/^[A-Za-z0-9_]+$/', $type) && is_file($f) ? (array)(include $f) : [];
    }

    /** Text of an option in its input; null if the value cannot be edited here (e.g. a nested array) */
    function cfg_opt_text($kind, $v)
    {
        if ($v === null) return '';
        if (is_bool($v)) return $v ? 'true' : 'false';
        if (is_scalar($v)) return (string)$v;
        if (!is_array($v)) return null;
        $s = [];
        foreach ($v as $k => $x) {
            if (!is_scalar($x)) return null;
            $s[] = $kind === 'list' && (string)$k !== (string)$x ? "$k=$x" : (string)$x;
        }
        if ($kind !== 'list' && array_values($v) !== $v) return null; // value => label array in a text option
        return implode($kind === 'list' ? "\n" : ',', $s);
    }

    /** Posted option => value to save (null: remove the option); an unchanged value keeps its PHP type */
    function cfg_opt_value($kind, $raw, $old)
    {
        if ($kind === 'bool') return empty($raw) ? null : (empty($old) ? 1 : $old);
        $raw = is_string($raw) ? trim(str_replace("\r\n", "\n", $raw)) : '';
        if ($raw === '') return null;
        if ($raw === cfg_opt_text($kind, $old)) return $old;
        if ($kind === 'list') {
            $ret = [];
            foreach (explode("\n", $raw) as $line) {
                if (trim($line) === '') continue;
                $kv = explode('=', $line, 2);
                $ret[trim($kv[0])] = trim($kv[1] ?? $kv[0]);
            }
            return $ret;
        }
        return $kind === 'number' && is_numeric($raw) ? $raw + 0 : $raw;
    }

    /** Special pages of the config's variables: [['name', 'title', 'icon', 'inline' => button class or ''], ...] */
    function cfg_specials_rows($vars)
    {
        $ret = [];
        $add = function ($n, $title = '') use (&$ret, $vars) {
            if ($n === '' || isset($ret[$n])) return;
            $btn = $vars['inlineSpecials'][$n] ?? null;
            $ret[$n] = [
                'name' => $n,
                'title' => is_scalar($vars['stitles'][$n] ?? null) ? (string)$vars['stitles'][$n] : $title,
                'icon' => is_scalar($vars['fontawesome'][$n] ?? null) ? (string)$vars['fontawesome'][$n] : '',
                'inline' => $btn === null ? '' : ((string)$btn === '' ? 'light' : (string)$btn),
            ];
        };
        foreach ((array)($vars['specials'] ?? []) as $k => $v) // a list of names (also accepted: name => title)
            if (is_string($k)) $add($k, is_scalar($v) ? (string)$v : '');
            elseif (is_scalar($v)) $add((string)$v);
        foreach ((array)($vars['inlineSpecials'] ?? []) as $k => $v) $add((string)$k);
        return array_values($ret);
    }

    /** Field types: fieldtypes/<type>.type.php */
    function cfg_fieldtypes()
    {
        $ret = [];
        foreach (glob('fieldtypes/*.type.php') as $f) {
            $n = basename($f, '.type.php');
            if (!preg_match('/_(add|edit|filter)$/', $n)) $ret[] = $n;
        }
        sort($ret, SORT_STRING | SORT_FLAG_CASE);
        return $ret;
    }
}

$cfgMenu = db_select('*', 'login__menu', 'id=' . (int)($get['id'] ?? 0))[0] ?? [];
$cfgLink = (string)($cfgMenu['link'] ?? '');
$cfgOkLink = preg_match('/^[a-z0-9_]+$/', $cfgLink) === 1; // a module name, as index.php accepts it
$cfgFile = "settings/$cfgLink/config.php";
$cfgTables = db_tables();
$cfgTypes = cfg_fieldtypes();
$cfgMsg = '';
$cfgInCode = [];
$cfgNewFile = true;
$cfgVars = [];
$cfgLive = [];

// reads config.php: $cfgParts = [before, automated part, after, names kept in the code],
// $cfgVars = variables of the automated part (a config Configure cannot edit: what the whole file sets, shown read-only),
// $cfgInCode = $title / $order set by non-literal code, $cfgLive = what the whole file sets
$cfgRead = function () use (&$cfgSrc, &$cfgNewFile, &$cfgParts, &$cfgMarkers, &$cfgProblem, &$cfgVars, &$cfgInCode, &$cfgLive, $cfgOkLink, $cfgFile, $cfgMenu, $cfgLink) {
    $cfgSrc = $cfgOkLink && file_exists($cfgFile) ? (string)file_get_contents($cfgFile) : null;
    // missing, empty or only "<?php": handled as a new file
    $cfgNewFile = $cfgSrc === null || preg_match('/^(\xEF\xBB\xBF)?\s*(<\?php)?\s*$/i', $cfgSrc) === 1;
    $cfgMarkers = !$cfgNewFile && strpos($cfgSrc, '/* auto part start */') !== false;
    // a new file: the title is the name of the menu item
    $cfgParts = $cfgNewFile
        ? ["<?php\n", "\$title = " . var_export((string)($cfgMenu['denum'] ?? $cfgLink), true) . ";\n\$order = '';\n", '', []]
        : cfg_split($cfgSrc);
    $cfgInCode = $cfgParts[3] ?? [];
    $cfgProblem = '';
    if ($cfgParts === null)
        $cfgProblem = sprintf(t(strpos($cfgSrc, '/* auto part') !== false ? 'cfg_bad_markers' : 'cfg_not_php'), $cfgFile);
    elseif (!cfg_is_plain("<?php\n" . $cfgParts[1])) $cfgProblem = sprintf(t('cfg_has_code'), $cfgFile);
    $cfgLive = $cfgNewFile ? [] : cfg_include($cfgFile);
    $cfgVars = $cfgProblem === '' ? cfg_eval($cfgParts[1]) : array_diff_key($cfgLive, ['hasNoTable' => 1, 'scriptPage' => 1]);
};
$cfgRead();

// the table: the one of config.php; a new config: the one chosen in the combo (posted, not saved yet)
$cfgTableFixed = !$cfgNewFile && is_string($cfgVars['tabel'] ?? null) && $cfgVars['tabel'] !== '';
$cfgTable = $cfgTableFixed ? $cfgVars['tabel'] : (in_array($_POST['tabel'] ?? null, $cfgTables, true) ? $_POST['tabel'] : '');

// rows: the fields of config.php (if it uses this table, in its order), then the other columns of the table
$cfgLoadRows = function () use (&$cfgVars, &$cfgFields, &$cfgRows, &$cfgCols, &$cfgTable) {
    $cfgFields = ($cfgTable === ($cfgVars['tabel'] ?? null) && is_array($cfgVars['fields'] ?? null)) ? $cfgVars['fields'] : [];
    $cfgCols = db_columns($cfgTable);
    $cfgRows = array_values(array_unique(array_merge(array_map('strval', array_keys($cfgFields)), $cfgCols)));
};
$cfgLoadRows();

$cfgH = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES);
$cfgDenied = !$cfgOkLink ? t('cfg_bad_link') : (has_right($rcr, 'modify_right') ? '' : t('no_rights'));

// writes config.php (valid PHP only; the previous file is kept as config.php.bak), then reads it again
$cfgWrite = function ($code) use (&$cfgSrc, &$cfgMsg, $cfgFile, $cfgLink, $cfgRead, $cfgLoadRows, $cfgH) {
    try {
        token_get_all($code, TOKEN_PARSE); // throws ParseError
        if (!is_dir("settings/$cfgLink")) @mkdir("settings/$cfgLink", 0755, true);
        if ($cfgSrc !== null && !@copy($cfgFile, "$cfgFile.bak")) throw new Exception('backup');
        if (@file_put_contents($cfgFile, $code, LOCK_EX) === false) throw new Exception('write');
        if (function_exists('opcache_invalidate')) opcache_invalidate($cfgFile, true);
        $cfgMsg = showMessage(sprintf(t('cfg_saved'), $cfgFile) . ($cfgSrc !== null ? ' ' . sprintf(t('cfg_backup'), "$cfgFile.bak") : ''));
        $cfgRead();
        $cfgLoadRows();
        return true;
    } catch (ParseError $e) {
        $cfgMsg = showMessage($cfgH(sprintf(t('cfg_parse_error'), $e->getMessage(), $e->getLine())), 'danger');
    } catch (Throwable $e) {
        $cfgMsg = showMessage(sprintf(t('cfg_not_saved'), $cfgFile), 'danger');
    }
    return false;
};

// no config.php: a page not connected to a table ($hasNoTable, $scriptPage = template page or file to show)
$cfgScript = trim((string)($_POST['cfg_script'] ?? ''));
if (isset($_POST['cfg_unlinked'])) {
    if ($cfgDenied !== '') $cfgMsg = showMessage($cfgDenied, 'danger');
    elseif (!$cfgNewFile) $cfgMsg = showMessage(sprintf(t('cfg_not_saved'), $cfgFile), 'danger');
    elseif (!preg_match('#^[A-Za-z0-9_][A-Za-z0-9_./-]*$#', $cfgScript) || strpos($cfgScript, '..') !== false)
        $cfgMsg = showMessage($cfgH(t('cfg_bad_script')), 'danger');
    else $cfgWrite("<?php\n\$hasNoTable = 1;\n\$scriptPage = " . var_export($cfgScript, true) . ";\n");
}

// the whole file edited in the textarea; $cfgRawText keeps the text when it is not saved
$cfgRawText = null;
if (isset($_POST['cfg_save_raw'])) {
    $cfgRawText = str_replace("\r\n", "\n", (string)($_POST['cfg_raw'] ?? ''));
    if ($cfgDenied !== '') $cfgMsg = showMessage($cfgDenied, 'danger');
    elseif ($cfgSrc === null) $cfgMsg = showMessage(sprintf(t('cfg_not_saved'), $cfgFile), 'danger');
    elseif ($cfgWrite(strpos($cfgSrc, "\r\n") !== false ? str_replace("\n", "\r\n", $cfgRawText) : $cfgRawText))
        $cfgRawText = null; // keeps the file's line endings
}

// special pages: edited here only if none of their variables is set by code (they belong together)
$cfgSpInCode = (bool)array_intersect(CFG_SPECIALS, $cfgInCode);
$cfgSp = null;        // posted: [specials => names, stitles, fontawesome, inlineSpecials => name => value]
$cfgSpPosted = null;  // posted rows, shown again when they are not valid
$cfgSpErr = '';
if (isset($_POST['cfg_save']) && !empty($_POST['sp_posted']) && !$cfgSpInCode) {
    $cfgSp = array_fill_keys(CFG_SPECIALS, []);
    $cfgSpPosted = [];
    foreach ((is_array($_POST['sp'] ?? null) ? $_POST['sp'] : []) as $cfgP) {
        if (!is_array($cfgP) || !empty($cfgP['del'])) continue;
        $cfgRow = [];
        foreach (['name', 'title', 'icon', 'inline'] as $cfgO) $cfgRow[$cfgO] = trim((string)($cfgP[$cfgO] ?? ''));
        if ($cfgRow['name'] === '' && $cfgRow['title'] === '' && $cfgRow['icon'] === '') continue; // an empty new row
        $cfgSpPosted[] = $cfgRow;
        $cfgN = $cfgRow['name'];
        // the name is used in URLs (<link>-<name>-id-<id>.htm) and file names; add / edit / drop are list operations
        if (!preg_match('/^[A-Za-z0-9_]+$/', $cfgN) || is_numeric($cfgN) || is_file("script/toper.$cfgN.scr.php")
            || in_array($cfgN, $cfgSp['specials'], true) || !preg_match('/^[A-Za-z0-9 _-]*$/', $cfgRow['icon'])
            || ($cfgRow['inline'] !== '' && !in_array($cfgRow['inline'], CFG_BUTTONS, true))) {
            if ($cfgSpErr === '') $cfgSpErr = sprintf(t('cfg_sp_bad'), $cfgN);
            continue;
        }
        $cfgSp['specials'][] = $cfgN;
        if ($cfgRow['title'] !== '') $cfgSp['stitles'][$cfgN] = $cfgRow['title'];
        if ($cfgRow['icon'] !== '') $cfgSp['fontawesome'][$cfgN] = $cfgRow['icon'];
        if ($cfgRow['inline'] !== '') $cfgSp['inlineSpecials'][$cfgN] = $cfgRow['inline'];
    }
}

// list tools: $exportTo (formats) and $extraButtons (['name' => 'text'], buttons between Export and Add: <link>-<name>.htm);
// each one is edited here only if the code part does not set it
$cfgList = [];          // posted: exportTo / extraButtons => value to save
$cfgExpPosted = null;   // posted values, shown again when the config is not saved
$cfgEbPosted = null;
$cfgEbErr = '';
if (isset($_POST['cfg_save']) && !empty($_POST['ls_posted'])) {
    if (!in_array('exportTo', $cfgInCode, true))
        $cfgList['exportTo'] = $cfgExpPosted = array_values(array_intersect(CFG_EXPORTS, array_filter((array)($_POST['cfg_export'] ?? []), 'is_string')));
    if (!in_array('extraButtons', $cfgInCode, true)) {
        $cfgList['extraButtons'] = [];
        $cfgEbPosted = [];
        foreach ((is_array($_POST['eb'] ?? null) ? $_POST['eb'] : []) as $cfgP) {
            if (!is_array($cfgP) || !empty($cfgP['del'])) continue;
            $cfgL = trim((string)($cfgP['name'] ?? ''));
            $cfgT = trim((string)($cfgP['text'] ?? ''));
            if ($cfgL === '' && $cfgT === '') continue; // an empty new row
            $cfgEbPosted[] = ['name' => $cfgL, 'text' => $cfgT];
            // a page of the module (<link>-<name>.htm): a name as for the specials, once each
            if (!preg_match('/^[A-Za-z0-9_]+$/', $cfgL) || is_numeric($cfgL) || is_file("script/toper.$cfgL.scr.php")
                || isset($cfgList['extraButtons'][$cfgL])) {
                if ($cfgEbErr === '') $cfgEbErr = sprintf(t('cfg_eb_bad'), $cfgL);
                continue;
            }
            $cfgList['extraButtons'][$cfgL] = $cfgT === '' ? $cfgL : $cfgT;
        }
    }
}

if (isset($_POST['cfg_save'])) {
    if ($cfgDenied !== '') $cfgMsg = showMessage($cfgDenied, 'danger');
    elseif ($cfgProblem !== '') $cfgMsg = ''; // not saved: the form shows why
    elseif ($cfgTable === '') $cfgMsg = showMessage(t('cfg_table') . ': ' . t('select'), 'danger');
    elseif ($cfgSpErr !== '') $cfgMsg = showMessage($cfgH($cfgSpErr), 'danger');
    elseif ($cfgEbErr !== '') $cfgMsg = showMessage($cfgH($cfgEbErr), 'danger');
    else {
        $cfgNew = [];
        foreach ((is_array($_POST['f'] ?? null) ? $_POST['f'] : []) as $cfgK => $cfgP) {
            $cfgK = (string)$cfgK;
            if (!in_array($cfgK, $cfgRows, true) || !is_array($cfgP) || empty($cfgP['use'])) continue;
            $cfgDef = $cfgFields[$cfgK] ?? [];
            if (!is_array($cfgDef)) $cfgDef = ['name' => (string)$cfgDef];
            $cfgSavedType = (string)($cfgDef['type'] ?? '');
            $cfgName = trim((string)($cfgP['name'] ?? ''));
            $cfgType = (string)($cfgP['type'] ?? '');
            $cfgDef = ['name' => $cfgName === '' ? $cfgK : $cfgName] + $cfgDef;
            if ($cfgType === '') unset($cfgDef['type']);
            elseif (in_array($cfgType, $cfgTypes, true) || $cfgType === ($cfgDef['type'] ?? null)) $cfgDef = ['name' => $cfgDef['name'], 'type' => $cfgType] + $cfgDef;
            foreach (['noAdd', 'noEdit', 'noShow'] as $cfgO)
                if (!empty($cfgP[$cfgO])) $cfgDef[$cfgO] = 1;
                else unset($cfgDef[$cfgO]);
            // options of the saved type (the form shows them only for it; "__" = they were posted)
            if ($cfgType === $cfgSavedType && isset($cfgP['opt']['__']) && is_array($cfgP['opt']))
                foreach (cfg_type_options($cfgSavedType) as $cfgO => $cfgKind) {
                    if (in_array($cfgO, ['name', 'type', 'noAdd', 'noEdit', 'noShow'], true)) continue;
                    if ($cfgKind !== 'bool' && cfg_opt_text($cfgKind, $cfgDef[$cfgO] ?? null) === null) continue; // kept as it is
                    $cfgV = cfg_opt_value($cfgKind, $cfgP['opt'][$cfgO] ?? null, $cfgDef[$cfgO] ?? null);
                    if ($cfgV === null) unset($cfgDef[$cfgO]);
                    else $cfgDef[$cfgO] = $cfgV;
                }
            $cfgNew[$cfgK] = array_keys($cfgDef) === ['name'] ? $cfgDef['name'] : $cfgDef;
        }
        $cfgCode = null;
        try {
            $cfgNl = strpos((string)$cfgSrc, "\r\n") !== false ? "\r\n" : "\n";
            $cfgAuto = "\n// generated by Menu > Configure: change it there, edits made here are replaced on save\n";
            $cfgSet = ['tabel' => $cfgTable];
            foreach (['title', 'order'] as $cfgO) // not if the code part sets it
                if (!in_array($cfgO, $cfgInCode, true)) $cfgSet[$cfgO] = trim((string)($_POST["cfg_$cfgO"] ?? ''));
            $cfgSet['fields'] = $cfgNew;
            if ($cfgSp !== null) { // the special pages as posted (empty ones are left out)
                $cfgVars = array_diff_key($cfgVars, $cfgSp);
                $cfgSet += array_filter($cfgSp);
            }
            foreach ($cfgList as $cfgN => $cfgV) { // export formats, extra buttons (left out when empty)
                unset($cfgVars[$cfgN]);
                if ($cfgV) $cfgSet[$cfgN] = $cfgV;
            }
            foreach ($cfgSet + $cfgVars as $cfgN => $cfgV)
                if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $cfgN)) $cfgAuto .= "\$$cfgN = " . cfg_export($cfgV) . ";\n";
            $cfgCode = $cfgParts[0] . '/* auto part start */' . str_replace("\n", $cfgNl, $cfgAuto) . '/* auto part end */'
                . ($cfgMarkers ? '' : $cfgNl . $cfgNl) // first save: one empty line between the parts
                . str_replace("\n", $cfgNl, str_replace("\r\n", "\n", $cfgMarkers ? $cfgParts[2] : ltrim($cfgParts[2], "\r\n")));
        } catch (Throwable $cfgE) { // a value that cannot be written as PHP
            $cfgMsg = showMessage(sprintf(t('cfg_not_saved'), $cfgFile), 'danger');
        }
        if ($cfgCode !== null && $cfgWrite($cfgCode)) {
            $cfgSpPosted = $cfgExpPosted = $cfgEbPosted = null;
            // a new special page gets its file: settings/<link>/<name>.php (an existing one is never changed)
            foreach ($cfgSp['specials'] ?? [] as $cfgN) {
                $cfgPage = "settings/$cfgLink/$cfgN.php";
                if (file_exists($cfgPage)) continue;
                $cfgStub = "<?php\n"
                    . "// Special page \"$cfgN\" of $cfgLink: ./$cfgLink-$cfgN-id-<id>.htm (a button / menu entry of every row in the list).\n"
                    . "// \$item = that row of \$tabel, \$get = the URL parameters, \$fields = the fields of config.php.\n"
                    . "// Opened by the roles that have \"$cfgN\" in Roles > Rights (view; a POST needs modify).\n"
                    . "?>\n"
                    . "<h3><?= htmlspecialchars(ucfirst(\$stitles['$cfgN'] ?? '$cfgN')) ?></h3>\n"
                    . "<table class=\"table table-sm\">\n"
                    . "    <?php foreach (\$fields as \$k => \$f) { ?>\n"
                    . "        <tr>\n"
                    . "            <th><?= htmlspecialchars(is_array(\$f) ? (\$f['name'] ?? \$k) : \$f) ?></th>\n"
                    . "            <td><?= htmlspecialchars((string)(\$item[\$k] ?? '')) ?></td>\n"
                    . "        </tr>\n"
                    . "    <?php } ?>\n"
                    . "</table>\n"
                    . "<a href=\"./$cfgLink.htm\" class=\"btn btn-secondary\"><?= t('back') ?></a>\n";
                if (@file_put_contents($cfgPage, $cfgStub, LOCK_EX) !== false)
                    $cfgMsg .= showMessage(sprintf(t('cfg_sp_created'), $cfgPage, $cfgN), 'info');
            }
            // a new extra button gets its page too: settings/<link>/<name>.php, opened as <link>-<name>.htm (no row)
            foreach (array_keys($cfgList['extraButtons'] ?? []) as $cfgN) {
                $cfgPage = "settings/$cfgLink/$cfgN.php";
                if (file_exists($cfgPage)) continue;
                $cfgStub = "<?php\n"
                    . "// Page \"$cfgN\" of $cfgLink: ./$cfgLink-$cfgN.htm (a button above the list, \$extraButtons).\n"
                    . "// \$tabel / \$fields = the module's table and fields, \$get = the URL parameters (<link>-<name>-key-value.htm).\n"
                    . "// Opened by the roles that have \"$cfgN\" in Roles > Rights (view; a POST needs modify).\n"
                    . "?>\n"
                    . "<h3><?= htmlspecialchars(\$extraButtons['$cfgN'] ?? '$cfgN') ?></h3>\n"
                    . "<a href=\"./$cfgLink.htm\" class=\"btn btn-secondary\"><?= t('back') ?></a>\n";
                if (@file_put_contents($cfgPage, $cfgStub, LOCK_EX) !== false)
                    $cfgMsg .= showMessage(sprintf(t('cfg_sp_created'), $cfgPage, $cfgN), 'info');
            }
        }
    }
}

// state after a save: the table of config.php cannot be changed here any more (only in "Edit config.php")
$cfgUnlinked = !empty($cfgLive['hasNoTable']); // a page not connected to a table: no table / fields to set
$cfgTableFixed = !$cfgNewFile && is_string($cfgVars['tabel'] ?? null) && $cfgVars['tabel'] !== '';
$cfgSpInCode = (bool)array_intersect(CFG_SPECIALS, $cfgInCode); // set by code: shown read-only (what the file sets)
$cfgSpRows = $cfgSpPosted ?? cfg_specials_rows($cfgSpInCode ? $cfgLive : $cfgVars);

// list tools: read-only (what the file sets) when the code part sets them
$cfgExpRo = in_array('exportTo', $cfgInCode, true);
$cfgExp = $cfgExpPosted ?? array_map('strval', array_filter((array)(($cfgExpRo ? $cfgLive : $cfgVars)['exportTo'] ?? []), 'is_scalar'));
$cfgEbRo = in_array('extraButtons', $cfgInCode, true);
$cfgEbRows = $cfgEbPosted;
if ($cfgEbRows === null) {
    $cfgEbRows = [];
    foreach ((array)(($cfgEbRo ? $cfgLive : $cfgVars)['extraButtons'] ?? []) as $cfgL => $cfgT)
        if (is_scalar($cfgT)) $cfgEbRows[] = ['name' => (string)$cfgL, 'text' => (string)$cfgT];
}
// a row of the extra buttons table ($i = '__i__' in the template of a new row)
$cfgEbRow = function ($i, $row, $ro) use ($cfgH) {
    $n = "eb[$i]";
    $dis = $ro ? ' disabled' : '';
    return '<tr>'
        . '<td><input type="text" class="form-control form-control-sm font-monospace" name="' . $n . '[name]" value="' . $cfgH($row['name']) . '" pattern="[A-Za-z0-9_]+" placeholder="import"' . $dis . '></td>'
        . '<td><input type="text" class="form-control form-control-sm" name="' . $n . '[text]" value="' . $cfgH($row['text']) . '"' . $dis . '></td>'
        . '<td class="text-center"><input type="checkbox" class="form-check-input" name="' . $n . '[del]" value="1" title="' . t('delete') . '" aria-label="' . t('delete') . '"' . $dis . '></td>'
        . '</tr>';
};

// a row of the special pages table ($i = '__i__' in the template of a new row)
$cfgSpRow = function ($i, $row, $ro) use ($cfgH) {
    $n = "sp[$i]";
    $dis = $ro ? ' disabled' : '';
    $s = '<tr class="cfg-sp">'
        . '<td><input type="text" class="form-control form-control-sm font-monospace" name="' . $n . '[name]" value="' . $cfgH($row['name']) . '" pattern="[A-Za-z0-9_]+" placeholder="details"' . $dis . '></td>'
        . '<td><input type="text" class="form-control form-control-sm" name="' . $n . '[title]" value="' . $cfgH($row['title']) . '"' . $dis . '></td>'
        . '<td><div class="input-group input-group-sm"><span class="input-group-text" style="min-width: 2.5em"><i class="fa fa-' . $cfgH($row['icon'] === '' ? $row['name'] : $row['icon']) . '"></i></span>'
        . '<input type="text" class="form-control cfg-sp-icon" name="' . $n . '[icon]" value="' . $cfgH($row['icon']) . '" placeholder="eye text-blue"' . $dis . '></div></td>'
        . '<td><select class="form-select form-select-sm" name="' . $n . '[inline]"' . $dis . '><option value="">- ' . t('cfg_sp_menu_only') . ' -</option>';
    foreach (CFG_BUTTONS as $b)
        $s .= '<option value="' . $b . '"' . ($row['inline'] === $b ? ' selected' : '') . '>btn-' . $b . '</option>';
    if ($row['inline'] !== '' && !in_array($row['inline'], CFG_BUTTONS, true)) // set in the file, not in the list
        $s .= '<option value="' . $cfgH($row['inline']) . '" selected>btn-' . $cfgH($row['inline']) . '</option>';
    return $s . '</select></td>'
        . '<td class="text-center"><input type="checkbox" class="form-check-input" name="' . $n . '[del]" value="1" title="' . t('delete') . '" aria-label="' . t('delete') . '"' . $dis . '></td>'
        . '</tr>';
};
?>
<?= $cfgMsg ?>
<?php if (!$cfgOkLink) {
    echo showMessage(t('cfg_bad_link'), 'warning');
    return;
} ?>
<?php if ($cfgUnlinked) echo showMessage($cfgH(sprintf(t('cfg_is_unlinked'), is_scalar($cfgLive['scriptPage'] ?? null) ? $cfgLive['scriptPage'] : '-')), 'info'); ?>
<?php if (!$cfgUnlinked) { ?>
    <form method="post" id="cfgMain">
        <table class="table table-striped">
            <tr>
                <td><?= t('cfg_table') ?></td>
                <td>
                    <?php if ($cfgTableFixed) { ?>
                        <code><?= $cfgH($cfgTable) ?></code>
                        <input type="hidden" name="tabel" value="<?= $cfgH($cfgTable) ?>">
                    <?php } else { // a new config: choosing a table shows its columns (posted, nothing is saved) 
                    ?>
                        <select name="tabel" class="form-select" onchange="this.form.submit()">
                            <option value="">- <?= t('select') ?> -</option>
                            <?php foreach ($cfgTables as $cfgTb) { ?>
                                <option value="<?= $cfgH($cfgTb) ?>" <?= $cfgTable === $cfgTb ? ' selected' : '' ?>><?= $cfgH($cfgTb) ?></option>
                            <?php } ?>
                        </select>
                    <?php } ?>
                </td>
            </tr>
        </table>
        <?php if ($cfgProblem !== '') echo showMessage($cfgH($cfgProblem), 'warning'); ?>
        <?php if ($cfgTable != '') { ?>
            <fieldset<?= $cfgProblem === '' ? '' : ' disabled' ?>>
                <div class="row g-3 mb-3">
                    <?php foreach (['title' => [t('fld_title'), ''], 'order' => [t('fld_order'), '`id` DESC']] as $cfgN => [$cfgLabel, $cfgHint]) {
                        $cfgV = $cfgVars[$cfgN] ?? '';
                        $cfgRo = in_array($cfgN, $cfgInCode, true); ?>
                        <div class="col-md-6">
                            <label class="form-label" for="cfg_<?= $cfgN ?>"><?= $cfgLabel ?> <code>$<?= $cfgN ?></code></label>
                            <input type="text" class="form-control" id="cfg_<?= $cfgN ?>" name="cfg_<?= $cfgN ?>" value="<?= $cfgH(is_scalar($cfgV) ? $cfgV : '') ?>" <?= $cfgHint ? ' placeholder="' . $cfgH($cfgHint) . '"' : '' ?><?= $cfgRo ? ' readonly' : '' ?>>
                            <?php if ($cfgRo) { ?><div class="form-text"><?= t('cfg_in_code') ?></div><?php } ?>
                        </div>
                    <?php } ?>
                </div>
                <!-- one <tbody> per field (its row + its options row): dragged by the grip, saved in this order -->
                <table class="table table-sm align-middle" id="cfgFields">
                    <thead>
                        <tr>
                            <th></th>
                            <th><?= t('cfg_column') ?></th>
                            <th class="text-center"><?= t('cfg_use') ?></th>
                            <th><?= t('fld_name') ?></th>
                            <th><?= t('cfg_type') ?></th>
                            <th class="text-center"><?= t('cfg_no_add') ?></th>
                            <th class="text-center"><?= t('cfg_no_edit') ?></th>
                            <th class="text-center"><?= t('cfg_no_show') ?></th>
                        </tr>
                    </thead>
                    <?php foreach ($cfgRows as $cfgK) {
                        $cfgDef = $cfgFields[$cfgK] ?? null;
                        $cfgUse = $cfgDef !== null || !$cfgFields; // a new config uses every column
                        $cfgName = is_array($cfgDef) ? ($cfgDef['name'] ?? $cfgK) : ($cfgDef ?? $cfgK);
                        $cfgType = is_array($cfgDef) ? (string)($cfgDef['type'] ?? '') : '';
                        $cfgTypeList = ($cfgType === '' || in_array($cfgType, $cfgTypes, true)) ? $cfgTypes : array_merge([$cfgType], $cfgTypes);
                        $cfgOpts = array_diff_key(cfg_type_options($cfgType), array_flip(['name', 'type', 'noAdd', 'noEdit', 'noShow']));
                        $cfgF = 'f[' . $cfgH($cfgK) . ']'; ?>
                        <tbody class="cfg-row border-bottom">
                            <tr>
                                <td class="text-center"><span class="cfg-grip px-1 text-body-secondary" draggable="true" style="cursor: move" title="<?= t('cfg_drag') ?>"><i class="fa fa-grip-vertical"></i></span></td>
                                <td>
                                    <code><?= $cfgH($cfgK) ?></code>
                                    <?php if (!in_array($cfgK, $cfgCols, true)) { ?><span class="badge text-bg-warning"><?= t('cfg_not_column') ?></span><?php } ?>
                                </td>
                                <td class="text-center"><input type="checkbox" class="form-check-input" name="<?= $cfgF ?>[use]" value="1" <?= $cfgUse ? ' checked' : '' ?>></td>
                                <td><input type="text" class="form-control form-control-sm" name="<?= $cfgF ?>[name]" value="<?= $cfgH($cfgName) ?>"></td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <select class="form-select form-select-sm cfg-type" name="<?= $cfgF ?>[type]" data-saved="<?= $cfgH($cfgType) ?>">
                                            <option value="">-</option>
                                            <?php foreach ($cfgTypeList as $cfgTp) { ?>
                                                <option value="<?= $cfgH($cfgTp) ?>" <?= $cfgType === $cfgTp ? ' selected' : '' ?>><?= $cfgH($cfgTp) ?></option>
                                            <?php } ?>
                                        </select>
                                        <?php if ($cfgOpts) { ?>
                                            <button type="button" class="btn btn-sm btn-outline-secondary cfg-opt-btn" title="<?= t('cfg_options') ?>" aria-label="<?= t('cfg_options') ?>"><i class="fa fa-sliders"></i></button>
                                        <?php } ?>
                                    </div>
                                </td>
                                <td class="text-center"><input type="checkbox" class="form-check-input" name="<?= $cfgF ?>[noAdd]" value="1" <?= is_array($cfgDef) && !empty($cfgDef['noAdd']) ? ' checked' : '' ?>></td>
                                <td class="text-center"><input type="checkbox" class="form-check-input" name="<?= $cfgF ?>[noEdit]" value="1" <?= is_array($cfgDef) && !empty($cfgDef['noEdit']) ? ' checked' : '' ?>></td>
                                <td class="text-center"><input type="checkbox" class="form-check-input" name="<?= $cfgF ?>[noShow]" value="1" <?= is_array($cfgDef) && !empty($cfgDef['noShow']) ? ' checked' : '' ?>></td>
                            </tr>
                            <?php if ($cfgOpts) { ?>
                                <tr class="cfg-opt d-none">
                                    <td></td>
                                    <td colspan="7" class="bg-body-tertiary">
                                        <div class="small text-body-secondary mb-2 d-none cfg-opt-note"><?= t('cfg_options_after_save') ?></div>
                                        <fieldset class="cfg-opt-inputs"><div class="row g-2">
                                            <input type="hidden" name="<?= $cfgF ?>[opt][__]" value="1">
                                            <?php foreach ($cfgOpts as $cfgO => $cfgKind) {
                                                $cfgV = is_array($cfgDef) ? ($cfgDef[$cfgO] ?? null) : null;
                                                $cfgTxt = cfg_opt_text($cfgKind, $cfgV);
                                                $cfgIn = $cfgF . '[opt][' . $cfgH($cfgO) . ']';
                                                $cfgChoices = $cfgKind === 'table' ? $cfgTables : (is_array($cfgKind) ? array_map('strval', $cfgKind) : null); ?>
                                                <div class="<?= $cfgKind === 'list' ? 'col-12 col-lg-8' : 'col-sm-6 col-lg-4' ?>">
                                                    <label class="form-label small mb-0"><code><?= $cfgH($cfgO) ?></code></label>
                                                    <?php if ($cfgKind === 'bool') { ?>
                                                        <div class="form-check"><input type="checkbox" class="form-check-input" name="<?= $cfgIn ?>" value="1" <?= empty($cfgV) ? '' : ' checked' ?>></div>
                                                    <?php } elseif ($cfgTxt === null) { // e.g. a nested array: only in config.php ?>
                                                        <div class="small text-body-secondary"><?= t('cfg_option_in_file') ?></div>
                                                    <?php } elseif ($cfgChoices !== null) { ?>
                                                        <select class="form-select form-select-sm" name="<?= $cfgIn ?>">
                                                            <option value="">-</option>
                                                            <?php foreach (($cfgTxt === '' || in_array($cfgTxt, $cfgChoices, true)) ? $cfgChoices : array_merge([$cfgTxt], $cfgChoices) as $cfgC) { ?>
                                                                <option value="<?= $cfgH($cfgC) ?>" <?= $cfgTxt === $cfgC ? ' selected' : '' ?>><?= $cfgH($cfgC) ?></option>
                                                            <?php } ?>
                                                        </select>
                                                    <?php } elseif ($cfgKind === 'list') { ?>
                                                        <textarea class="form-control form-control-sm font-monospace" name="<?= $cfgIn ?>" rows="3" placeholder="value=label"><?= $cfgH($cfgTxt) ?></textarea>
                                                    <?php } else { ?>
                                                        <input type="text" class="form-control form-control-sm" name="<?= $cfgIn ?>" value="<?= $cfgH($cfgTxt) ?>" <?= $cfgKind === 'number' ? ' inputmode="decimal"' : '' ?>>
                                                    <?php } ?>
                                                </div>
                                            <?php } ?>
                                        </div></fieldset>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    <?php } ?>
                </table>
                <script>
                    (function () {
                        var table = document.getElementById('cfgFields'), drag = null;
                        // drag & drop by the grip: moves the whole <tbody> (field row + options row)
                        table.addEventListener('dragstart', function (e) {
                            drag = e.target.closest ? e.target.closest('tbody.cfg-row') : null;
                            if (!drag) return;
                            e.dataTransfer.effectAllowed = 'move';
                            e.dataTransfer.setData('text/plain', '');
                            drag.classList.add('opacity-50');
                        });
                        table.addEventListener('dragover', function (e) {
                            var over = drag && e.target.closest ? e.target.closest('tbody.cfg-row') : null;
                            if (!over) return;
                            e.preventDefault();
                            if (over === drag) return;
                            var r = over.getBoundingClientRect();
                            table.insertBefore(drag, e.clientY > r.top + r.height / 2 ? over.nextSibling : over);
                        });
                        table.addEventListener('drop', function (e) { if (drag) e.preventDefault(); });
                        table.addEventListener('dragend', function () {
                            if (drag) drag.classList.remove('opacity-50');
                            drag = null;
                        });
                        // options: shown for the saved type only; another type needs a save first
                        table.addEventListener('click', function (e) {
                            var b = e.target.closest ? e.target.closest('.cfg-opt-btn') : null;
                            if (b) b.closest('tbody').querySelector('.cfg-opt').classList.toggle('d-none');
                        });
                        table.addEventListener('change', function (e) {
                            if (!e.target.classList.contains('cfg-type')) return;
                            var body = e.target.closest('tbody'), opt = body.querySelector('.cfg-opt');
                            if (!opt) return;
                            var saved = e.target.value === e.target.getAttribute('data-saved');
                            opt.querySelector('.cfg-opt-inputs').disabled = !saved; // not posted
                            opt.querySelector('.cfg-opt-inputs').classList.toggle('d-none', !saved);
                            opt.querySelector('.cfg-opt-note').classList.toggle('d-none', saved);
                        });
                    })();
                </script>
                <!-- list tools: $exportTo, $extraButtons (buttons above the list, between Export and Add) -->
                <input type="hidden" name="ls_posted" value="1">
                <h5 class="mt-4"><?= t('cfg_list_tools') ?></h5>
                <div class="mb-3">
                    <label class="form-label d-block"><?= t('export') ?> <code>$exportTo</code></label>
                    <?php foreach (array_unique(array_merge(CFG_EXPORTS, $cfgExp)) as $cfgX) { ?>
                        <div class="form-check form-check-inline">
                            <input type="checkbox" class="form-check-input" id="cfg_exp_<?= $cfgH($cfgX) ?>" name="cfg_export[]" value="<?= $cfgH($cfgX) ?>" <?= in_array($cfgX, $cfgExp, true) ? ' checked' : '' ?><?= $cfgExpRo ? ' disabled' : '' ?>>
                            <label class="form-check-label" for="cfg_exp_<?= $cfgH($cfgX) ?>"><?= $cfgH($cfgX) ?></label>
                        </div>
                    <?php } ?>
                    <?php if ($cfgExpRo) { ?><div class="form-text"><?= t('cfg_in_code') ?></div><?php } ?>
                </div>
                <label class="form-label"><?= t('cfg_extra_buttons') ?> <code>$extraButtons</code></label>
                <div class="form-text mb-2"><?= sprintf(t('cfg_eb_help'), '<code>settings/' . $cfgH($cfgLink) . '/&lt;' . t('fld_name') . '&gt;.php</code>', '<code>' . $cfgH($cfgLink) . '-&lt;' . t('fld_name') . '&gt;.htm</code>') ?></div>
                <?php if ($cfgEbRo) { ?><div class="form-text mb-2"><?= t('cfg_in_code') ?></div><?php } ?>
                <table class="table table-sm align-middle" id="cfgButtons">
                    <thead>
                        <tr>
                            <th><?= t('fld_name') ?></th>
                            <th><?= t('cfg_eb_text') ?></th>
                            <th class="text-center"><?= t('delete') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cfgEbRows as $cfgI => $cfgRow) echo $cfgEbRow($cfgI, $cfgRow, $cfgEbRo); ?>
                    </tbody>
                </table>
                <?php if (!$cfgEbRo) { ?>
                    <template id="cfgEbNew"><?= $cfgEbRow('__i__', ['name' => '', 'text' => ''], false) ?></template>
                    <button type="button" class="btn btn-sm btn-outline-secondary mb-3" id="cfgEbAdd"><i class="fa fa-plus"></i> <?= t('cfg_eb_add') ?></button>
                    <script>
                        (function () {
                            var table = document.getElementById('cfgButtons'), next = <?= count($cfgEbRows) ?>;
                            document.getElementById('cfgEbAdd').addEventListener('click', function () {
                                table.tBodies[0].insertAdjacentHTML('beforeend', document.getElementById('cfgEbNew').innerHTML.replace(/__i__/g, 'n' + next++));
                                table.tBodies[0].lastElementChild.querySelector('input').focus();
                            });
                        })();
                    </script>
                <?php } ?>
                <!-- special pages: $specials (names, in this order), $stitles, $fontawesome, $inlineSpecials -->
                <h5 class="mt-4"><?= t('cfg_specials') ?> <code>$specials</code></h5>
                <div class="form-text mb-2"><?= sprintf(t('cfg_sp_help'), '<code>settings/' . $cfgH($cfgLink) . '/&lt;' . t('fld_name') . '&gt;.php</code>', '<code>' . $cfgH($cfgLink) . '-&lt;' . t('fld_name') . '&gt;-id-&lt;id&gt;.htm</code>') ?></div>
                <?php if ($cfgSpInCode) { ?><div class="form-text mb-2"><?= t('cfg_in_code') ?></div><?php } ?>
                <table class="table table-sm align-middle" id="cfgSpecials">
                    <thead>
                        <tr>
                            <th><?= t('fld_name') ?></th>
                            <th><?= t('fld_title') ?> <code>$stitles</code></th>
                            <th><?= t('fld_icon') ?> <code>$fontawesome</code></th>
                            <th><?= t('cfg_sp_inline') ?> <code>$inlineSpecials</code></th>
                            <th class="text-center"><?= t('delete') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cfgSpRows as $cfgI => $cfgRow) echo $cfgSpRow($cfgI, $cfgRow, $cfgSpInCode); ?>
                    </tbody>
                </table>
                <?php if (!$cfgSpInCode) { ?>
                    <input type="hidden" name="sp_posted" value="1">
                    <template id="cfgSpNew"><?= $cfgSpRow('__i__', ['name' => '', 'title' => '', 'icon' => '', 'inline' => ''], false) ?></template>
                    <button type="button" class="btn btn-sm btn-outline-secondary mb-3" id="cfgSpAdd"><i class="fa fa-plus"></i> <?= t('cfg_sp_add') ?></button>
                    <script>
                        (function () {
                            var table = document.getElementById('cfgSpecials'), next = <?= count($cfgSpRows) ?>;
                            document.getElementById('cfgSpAdd').addEventListener('click', function () {
                                var tpl = document.getElementById('cfgSpNew').innerHTML.replace(/__i__/g, 'n' + next++);
                                table.tBodies[0].insertAdjacentHTML('beforeend', tpl);
                                table.tBodies[0].lastElementChild.querySelector('input').focus();
                            });
                            // icon preview: fa-<icon>, else fa-<name> (as the list shows it)
                            table.addEventListener('input', function (e) {
                                var tr = e.target.closest('tr.cfg-sp');
                                if (!tr) return;
                                var icon = tr.querySelector('.cfg-sp-icon').value.trim() || tr.querySelector('input').value.trim();
                                tr.querySelector('.input-group-text i').className = 'fa fa-' + icon;
                            });
                        })();
                    </script>
                <?php } ?>
                </fieldset>
            <?php } ?>
    </form>
<?php } ?>
<?php if ($cfgNewFile) { // no config.php yet: a page not connected to a table 
?>
    <form method="post" class="card card-body mt-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-8">
                <label class="form-label" for="cfg_script"><?= t('cfg_script_page') ?> <code>$scriptPage</code></label>
                <input type="text" class="form-control" id="cfg_script" name="cfg_script" value="<?= $cfgH($cfgScript) ?>" placeholder="settings/<?= $cfgH($cfgLink) ?>/page.php" required>
            </div>
            <div class="col-md-4">
                <button type="submit" name="cfg_unlinked" value="1" class="btn btn-outline-secondary w-100"><i class="fa fa-unlink"></i> <?= t('cfg_unlinked') ?></button>
            </div>
        </div>
    </form>
<?php } ?>
<div class="mt-3">
    <?php if (!$cfgUnlinked && $cfgTable !== '') { // saves the form above (form="cfgMain"); disabled like its fieldset ?>
        <button type="submit" form="cfgMain" name="cfg_save" value="1" class="btn btn-primary"<?= $cfgProblem === '' ? '' : ' disabled' ?>><i class="fa fa-floppy-disk"></i> <?= t('save') ?></button>
    <?php } ?>
    <?php if ($cfgSrc !== null) { // config.php exists: edit the whole file ?>
        <button type="button" class="btn btn-outline-secondary" onclick="document.getElementById('cfgRaw').classList.toggle('d-none')"><i class="fa fa-file-code"></i> <?= t('cfg_edit_file') ?></button>
    <?php } ?>
    <a href="./<?= $cfgH($cfgLink) ?>.htm" class="btn btn-outline-secondary"><i class="fa fa-external-link-alt"></i> <?= t('cfg_open_page') ?> <code><?= $cfgH($cfgLink) ?>.htm</code></a>
    <?php if ($cfgSrc !== null) { ?>
        <form method="post" id="cfgRaw" class="mt-2<?= $cfgRawText === null ? ' d-none' : '' ?>">
            <textarea name="cfg_raw" class="form-control font-monospace" rows="20" spellcheck="false" wrap="off" aria-label="config.php">
<?= $cfgH($cfgRawText ?? str_replace("\r\n", "\n", $cfgSrc)) ?></textarea>
            <button type="submit" name="cfg_save_raw" value="1" class="btn btn-primary mt-2"><i class="fa fa-floppy-disk"></i> <?= t('save') ?></button>
        </form>
    <?php } ?>
</div>