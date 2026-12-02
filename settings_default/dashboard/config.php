<?php 
$tabel="login__dashboard";
$fields=array( 
    'denumire'=>t('fld_name'),
    'fisier'=>t('fld_addon'),
    'setari'=>t('fld_panel_settings'), // panel options, e.g. infoboxes: "box=utilizatori"
    'rand'=>t('fld_row'),
    'marimesm'=>t('fld_size_mobile'),
    'marimelg'=>t('fld_size_desktop'),
    'ordine'=>t('fld_order'),
    'deschis'=>array(
        'name'=>t('fld_open'),
        'type'=>'awesomecase',
        'template'=>'YesNoSquareCheck',
        'fatype'=>'r,r'      
    ),
    'vizibil'=>array(
        'name'=>t('fld_visible'),
        'type'=>'awesomecase',
        'template'=>'YesNoSquareCheck',
        'fatype'=>'r,r'      
    ),
);
$title=t('title_dashboard');
//$_SESSION['filter']['id_user']=$_SESSION['userid'];
//$_SESSION['filtertype']['id_user']=1;
//$defaults=array( 'id_user'=>$_SESSION['userid'] );
?>