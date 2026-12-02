<?php
// Options of the "formatDateTime" field type, edited in Menu > Configure (see docs/fieldtypes.md).
// option => 'text' | 'number' | 'bool' | 'list' (value=label lines) | 'table' (a database table) | [choices]
return [
    'format'        => 'text',
    'displayLocale' => 'text',
    'nodate'        => 'text',
    'locale'        => 'text',
    'sideBySide'    => ['true', 'false'],
    'calendar'      => ['true', 'false'],
    'clock'         => ['true', 'false'],
    'seconds'       => ['true', 'false'],
    'use24Hour'     => ['true', 'false'],
    'iconSelect'    => 'text',
];
