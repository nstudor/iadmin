<?php
// Options of the "imageUpload" field type, edited in Menu > Configure (see docs/fieldtypes.md).
// option => 'text' | 'number' | 'bool' | 'list' (value=label lines) | 'table' (a database table) | [choices]
return [
    'path'       => 'text',
    'buttonText' => 'text',
    'filetype'   => ['jpg', 'png', 'gif', 'webp', 'wbmp'],
    'cropRatio'  => 'number',
    'max'        => 'number',
    'min'        => 'number',
];
