<?php
// Options of the "awesomecase" field type, edited in Menu > Configure (see docs/fieldtypes.md).
// option => 'text' | 'number' | 'bool' | 'list' (value=label lines) | 'table' (a database table) | [choices]
return [
    'template'      => array_map(fn($f) => basename($f, '.tpl.type.php'), glob(__DIR__ . '/awesomecase/*.tpl.type.php')),
    'values'        => 'text',
    'chars'         => 'text',
    'colors'        => 'text',
    'classes'       => 'text',
    'fatype'        => 'text',
    'toggle'        => 'bool',
    'onclickchange' => 'text',
];
