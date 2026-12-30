<?php

/**
 * Default tab configuration of the "vector" DokuWiki template
 *
 *
 * LICENSE: This file is open source software (OSS) and may be copied under
 *          certain conditions. See COPYING file for details or try to contact
 *          the author(s) of this file in doubt.
 *
 * @license GPLv2 (http://www.gnu.org/licenses/gpl2.html)
 * @author ARSAVA <dokuwiki@dev.arsava.com>
 * @link https://www.dokuwiki.org/template:vector
 * @link https://www.dokuwiki.org/devel:configuration
 */



/******************************************************************************
 ********************************  ATTENTION  *********************************
         DO NOT MODIFY THIS FILE, IT WILL NOT BE PRESERVED ON UPDATES!
 ******************************************************************************
  If you want to add some own tabs, have a look at the README of this template
  and "/user/tabs.php". You have been warned!
 *****************************************************************************/


//check if we are running within the DokuWiki environment
if (!defined("DOKU_INC")){
    die();
}



/****************************** LEFT NAVIGATION ******************************/

//note: The tabs will be rendered in the order they were defined. Means: first
//      tab will be rendered first, last tab will be rendered at last.



//article tab
//ATTENTION: "ca-nstab-main" is used as css id selector!
if (substr(getID(), 0, strlen("wiki:user:")) !== "wiki:user:"){
    $_vector_tabs_left["ca-nstab-main"]["text"] = $lang["vector_article"];
}else{
    $_vector_tabs_left["ca-nstab-main"]["text"] = $lang["vector_userpage"];
}
$_vector_tabs_left["ca-nstab-main"]["accesskey"] = "V";
if ($vector_context !== "discuss"){ //$vector_context was defined within main.php
    $_vector_tabs_left["ca-nstab-main"]["wiki"]  = ":".getID();
    $_vector_tabs_left["ca-nstab-main"]["class"] = "selected";
}else{
    $_vector_tabs_left["ca-nstab-main"]["wiki"]  = ":".substr(getID(), strlen(tpl_getConf("vector_discuss_ns"))-1);
}


//hide some tabs for anonymous clients (closed wiki)?
if (empty($conf["useacl"]) || //are there any users?
    $loginname !== "" || //user is logged in?
    !tpl_getConf("vector_closedwiki")){

    //discussion tab
    //ATTENTION: "ca-talk" is used as css id selector!
    if (tpl_getConf("vector_discuss")){
        $_vector_tabs_left["ca-talk"]["text"] = $lang["vector_discussion"];
        if ($vector_context === "discuss"){ //$vector_context was defined within main.php
            $_vector_tabs_left["ca-talk"]["wiki"]  = ":".getID();
            $_vector_tabs_left["ca-talk"]["class"] = "selected";
        }else{
            $_vector_tabs_left["ca-talk"]["wiki"] = tpl_getConf("vector_discuss_ns").getID();
        }
    }

}



/****************************** RIGHT NAVIGATION ******************************/

//note: The tabs will be rendered in the order they were defined. Means: first
//      tab will be rendered first, last tab will be rendered at last.


//read tab
if(!empty($INFO["exists"])){
    //ATTENTION: "ca-view" is used as css id selector!
    $_vector_tabs_right["ca-view"]["text"] = $lang["vector_read"];
    if ($vector_context !== "discuss"){ //$vector_context was defined within main.php
        $_vector_tabs_right["ca-view"]["wiki"]  = ":".getID();
        if ($ACT === "show") { //$ACT comes from DokuWiki core
            $_vector_tabs_right["ca-view"]["class"] = "selected";
        }
    }else{
        $_vector_tabs_right["ca-view"]["wiki"]  = ":".substr(getID(), strlen(tpl_getConf("vector_discuss_ns"))-1);
    }
}


//hide some tabs for anonymous clients (closed wiki)?
if (empty($conf["useacl"]) || //are there any users?
    $loginname !== "" || //user is logged in?
    !tpl_getConf("vector_closedwiki")){

    // Keep the existing tab IDs so user/tabs.php can still override them.
    $tabIds = [
        'edit' => 'ca-edit', 'create' => 'ca-edit', 'source' => 'ca-edit',
        'draft' => 'ca-edit', 'show' => 'ca-edit', 'revs' => 'ca-history',
        'subscribe' => 'ca-watch',
    ];
    $pageItems = require DOKU_TPLINC . 'inc_pagemenu.php';
    foreach ($pageItems as $index => $item) {
        $type = $item->getType();
        if (in_array($type, ['backlink', 'top', 'export_pdf', 'export_odt'], true)) continue;

        $id = $tabIds[$type] ?? 'ca-tool-' . $index;
        // As in DokuWiki's getListItems(), the type belongs on the list item.
        // Plugins bind clicks there, so adding it to the link too can fire them twice.
        $attributes = $item->getLinkAttributes(false);
        // Librarian and Mort omit the revision when Edit becomes Show source.
        if ($type === 'source' && !empty($REV) && $item instanceof \dokuwiki\Menu\Item\Edit) {
            $attributes['href'] = wl($ID, $item->getParams() + ['rev' => $REV], false, '&');
        }
        $nofollow = ($attributes['rel'] ?? '') === 'nofollow';
        if ($nofollow) unset($attributes['rel']);
        $_vector_tabs_right[$id] = [
            'menuType' => $type,
            'text' => $item->getLabel(),
            'href' => $attributes['href'],
            'accesskey' => $attributes['accesskey'] ?? '',
            'nofollow' => $nofollow,
            'attributes' => array_diff_key($attributes, ['href' => true, 'accesskey' => true]),
        ];
        if ($ACT === ($item->getParams()['do'] ?? null) || ($type === 'show' && $ACT === 'edit')) {
            $_vector_tabs_right[$id]['class'] = 'selected';
        }
    }

}

/******************************************************************************
 ********************************  ATTENTION  *********************************
         DO NOT MODIFY THIS FILE, IT WILL NOT BE PRESERVED ON UPDATES!
 ******************************************************************************
  If you want to add some own tabs, have a look at the README of this template
  and "/user/tabs.php". You have been warned!
 *****************************************************************************/

