<?php
// Public pages (login__pages), shown by the "page" module while logged out:
//  public 'Y' = page opened as ./<slug>.htm ('login' is the sign-in page, 'recover' the password recovery)
//  public 'B' = building block: 'index' wraps every public page ([[content]]), 'loginform' replaces [LOGINFORM]
// Content is edited as plain HTML (no CKEditor): it holds forms and [placeholders] the editor would change.
$tabel = "login__pages";
$fields = array(
    'id' => array(
        'name' => t('fld_id'),
        'noAdd' => 1,
        'noEdit' => 1,
    ),
    'slug' => t('fld_slug'),
    'title' => t('fld_title'),
    'content' => array(
        'name' => t('fld_content'),
        'type' => 'byteslength',
        'richText' => 0,
        'textareaheight' => 400,
        'mesaureUnit' => 'b',
        'unitSize' => 1024,
        'maxDepth' => 4,
        'prefix' => "<i class='fas fa-pen'></i> ",
        'modalEdit' => true,
        'modalSize' => 'xl',
    ),
    'ordine' => t('fld_order'),
    'public' => array(
        'name' => t('fld_public'),
        'type' => 'enumSelect',
        'selectFrom' => array(
            'Y' => t('fld_public'),
            'N' => t('page_hidden'),
            'B' => t('page_block'),
        ),
    ),
);
$order = "";
$title = t('title_pages');
