<?php
// Options of the "byteslength" field type, edited in Menu > Configure (see docs/fieldtypes.md).
// option => 'text' | 'number' | 'bool' | 'list' (value=label lines) | 'table' (a database table) | [choices]
return [
    'mesaureUnit'    => 'text',
    'unitSize'       => 'number',
    'maxDepth'       => ['0', '1', '2', '3', '4'],
    'prefix'         => 'text',
    'suffix'         => 'text',
    'modalEdit'      => 'bool',
    'modalSize'      => ['sm', 'lg', 'xl'],
    'richText'       => 'bool',
    'textareaheight' => 'number',
    'fullpage'       => 'bool',
];
