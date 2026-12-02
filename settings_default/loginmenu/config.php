<?php
$tabel = "login__menu";
$fields = array(
    'id' => array(
        'name' => t('fld_id'),
        "noAdd" => 1,
        "noEdit" => 1,
    ),
    'id_tata' => array(
        'name' => t('fld_parent'),
        'type' => 'dbSelect',
        'field' => 'denum',
        'table' => 'login__menu',
        'relatedField' => 'id',
        'defaultValue' => 0,
        'defaultResult' => t('menu_main'),
    ),
    'denum' => t('fld_name'),
    'link' => t('fld_link'),
    'ordine' => t('fld_order'),
    'right' => array(
        'name' => t('fld_right'),
        'type' => 'awesomecase',
        'template' => 'YesNoCheck',
    ),
    'icon' => t('fld_icon'),
);
$order = "";
$title = t('title_menu');
$specials = array('configure');
$stitles = array(
    'configure' => t('menu_configure'),
);

$fontawesome = array(
    'configure' => 'gear text-blue',
);

$inlineSpecials = array(
    'configure' => 'outline-secondary',
);
