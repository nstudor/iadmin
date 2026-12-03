<?php
if (!isset($fieldDef['defaultValue'])) $fieldDef['defaultValue'] = '';
if (!isset($fieldDef['defaultResult'])) $fieldDef['defaultResult'] = t('not_available');
if (!isset($fieldDef['field'])) $fieldDef['field'] = '*';

if ($fieldValue == $fieldDef['defaultValue']) {
    echo $fieldDef['defaultResult'];
} else {
    // no related row (deleted, or a value like 0) or table / relatedField not set: defaultResult
    $rr = empty($fieldDef['table']) || empty($fieldDef['relatedField']) ? null
        : (db_select($fieldDef['field'], $fieldDef['table'], "$fieldDef[relatedField] = '" . db_esc($fieldValue) . "'")[0] ?? null);
    echo $rr[$fieldDef['field']] ?? $fieldDef['defaultResult'];
}
