<?php

/**
 * Default box configuration of the "vector" DokuWiki template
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
  If you want to add some own boxes, have a look at the README of this
  template and "/user/boxes.php". You have been warned!
 *****************************************************************************/


//check if we are running within the DokuWiki environment
if (!defined("DOKU_INC")){
    die();
}


//note: The boxes will be rendered in the order they were defined. Means:
//      first box will be rendered first, last box will be rendered at last.


//hide boxes for anonymous clients (closed wiki)?
if (empty($conf["useacl"]) || //are there any users?
    $loginname !== "" || //user is logged in?
    !tpl_getConf("vector_closedwiki")){

    $transplugin = plugin_load('helper', 'translation');

    //navigation
    if (tpl_getConf("vector_navigation")){
        //headline
        $_vector_boxes["p-navigation"]["headline"] = $lang["vector_navigation"];

        $nav_location = tpl_getConf("vector_navigation_location");
        if (!empty($transplugin) && tpl_getConf("vector_navigation_translate")) {
            $language = $transplugin->getLangPart($ID);
            if ($language !== '') {
                $nav_location .= '_' . $language;
            }
        }
        $nav_location = cleanID($nav_location);

        //content
        if (empty($conf["useacl"]) ||
            auth_quickaclcheck($nav_location) >= AUTH_READ){ //current user got access?
            //get the rendered content of the defined wiki article to use as custom navigation
            $interim = tpl_include_page($nav_location, false);
            if ($interim === "" ||
                $interim === false){
                //creation/edit link if the defined page got no content
                $_vector_boxes["p-navigation"]["xhtml"] = "[&#160;".html_wikilink($nav_location, hsc($lang["vector_fillplaceholder"]." (".$nav_location.")"))."&#160;]<br />";
            }else{
                //the rendered page content
                $_vector_boxes["p-navigation"]["xhtml"] = $interim;
            }
        }
        unset($nav_location);
    }

    //table of contents (TOC) - show outside the article? (this is a dirty hack but often requested)
    if (tpl_getConf("vector_toc_position") === "sidebar"){
        //check if the current page got a TOC
        $toc = tpl_toc(true);
        if (!empty($toc)) {
            //headline
            $_vector_boxes["p-toc"]["headline"] = $lang["toc"]; //language comes from DokuWiki core

            //content
            $_vector_boxes["p-toc"]["xhtml"] = //get rid of some styles and the embedded headline
                                               str_replace(//search
                                                           array(//old TOC, until 2012-01-25
                                                                 "<div class=\"tocheader toctoggle\" id=\"toc__header\">".$lang["toc"]."</div>", //language comes from DokuWiki core
                                                                 " class=\"toc\"",
                                                                 " id=\"toc__inside\"",
                                                                 //new TOC, since 2012-09-10
                                                                 " id=\"dw__toc\"",
                                                                 "<h3 class=\"toggle\">".$lang["toc"]."</h3>"), //language comes from DokuWiki core
                                                           //replace
                                                           "",
                                                           //haystack
                                                           $toc);
        }
        unset($toc);
    }

    //exportbox ("print/export")
    if (tpl_getConf("vector_exportbox")){
        //headline
        $_vector_boxes["p-coll-print_export"]["headline"] = $lang["vector_exportbox"];

        //content
        if (tpl_getConf("vector_exportbox_default")){
            //define default, predefined exportbox
            $_vector_boxes["p-coll-print_export"]["xhtml"] =  "      <ul>\n";
            $exports = ['export_odt' => 'coll-download-as-odt', 'export_pdf' => 'coll-download-as-rl'];
            $exportLinks = [];
            foreach ($pageItems as $item) {
                $type = $item->getType();
                if (isset($exports[$type])) {
                    $exportLinks[$type] = $item->asHtmlLink(false, false);
                }
            }
            // ODT and dw2pdf control their own visibility. Only legacy html2pdf needs a fallback.
            $plugins = plugin_list();
            if (!isset($exportLinks['export_pdf']) && !empty($INFO['exists']) && actionOK('export_pdf') &&
                in_array('html2pdf', $plugins, true) && !in_array('dw2pdf', $plugins, true)) {
                $pdfParams = ['do' => 'export_pdf'];
                if (!empty($DATE_AT)) {
                    $pdfParams['at'] = $DATE_AT;
                } elseif (!empty($REV)) {
                    $pdfParams['rev'] = $REV;
                }
                $exportLinks['export_pdf'] = '<a rel="nofollow" href="' .
                    wl($ID, $pdfParams) . '">' .
                    hsc($lang['vector_exportbxdef_downloadpdf']) . '</a>';
            }
            foreach ($exportLinks as $type => $link) {
                $_vector_boxes["p-coll-print_export"]["xhtml"] .= '<li id="' . $exports[$type] .
                    '" class="' . hsc($type) . '">' . $link . '</li>';
            }
            $_vector_boxes["p-coll-print_export"]["xhtml"] .=  "        <li id=\"t-print\"><a href=\"".wl(cleanID(getId()), array("rev" =>(int)$rev, "vecdo" => "print"))."\" rel=\"nofollow\">".hsc($lang["vector_exportbxdef_print"])."</a></li>\n"
                                                              ."      </ul>";
        }else{
            //we have to use a custom exportbox
            $exportbox_location = cleanID(tpl_getConf("vector_exportbox_location"));
            if (empty($conf["useacl"]) ||
                auth_quickaclcheck($exportbox_location) >= AUTH_READ){ //current user got access?
                //get the rendered content of the defined wiki article to use as
                //custom exportbox
                $interim = tpl_include_page($exportbox_location, false);
                if ($interim === "" ||
                    $interim === false){
                    //add creation/edit link if the defined page got no content
                    $_vector_boxes["p-coll-print_export"]["xhtml"] =  "<li>[&#160;".html_wikilink($exportbox_location, hsc($lang["vector_fillplaceholder"]." (".$exportbox_location.")"), null)."&#160;]<br /></li>";
                }else{
                    //add the rendered page content
                    $_vector_boxes["p-coll-print_export"]["xhtml"] =  $interim;
                }
            }else{
                //we are not allowed to show the content of the defined wiki
                //article to use as custom sitenotice.
                //$_vector_boxes["p-tb"]["xhtml"] = hsc($lang["vector_accessdenied"])." (".$exportbox_location.")";
            }
        }
    }

    //toolbox
    if (tpl_getConf("vector_toolbox")){
        //headline
        $_vector_boxes["p-tb"]["headline"] = $lang["vector_toolbox"];

        //content
        if (tpl_getConf("vector_toolbox_default")){
            //define default, predefined toolbox
            $_vector_boxes["p-tb"]["xhtml"] = "      <ul>\n";
            foreach ($pageItems as $item) {
                if ($item->getType() === 'backlink') {
                    $_vector_boxes["p-tb"]["xhtml"] .= '<li id="t-whatlinkshere" class="backlink">' . $item->asHtmlLink(false, false) . '</li>';
                }
            }
            $siteIds = ['recent' => 't-recentchanges', 'media' => 't-upload', 'index' => 't-special'];
            foreach ((new \dokuwiki\Menu\SiteMenu())->getItems() as $item) {
                $type = $item->getType();
                $id = $siteIds[$type] ?? 'tool-' . $type;
                $_vector_boxes["p-tb"]["xhtml"] .= '<li id="' . hsc($id) . '" class="' . hsc($type) . '">' .
                    $item->asHtmlLink(false, false) . '</li>';
            }
            $_vector_boxes["p-tb"]["xhtml"] .=  "        <li id=\"t-permanent\"><a href=\"".wl(cleanID(getId()), array("rev" =>(int)$rev))."\" rel=\"nofollow\">".hsc($lang["vector_toolboxdef_permanent"])."</a></li>\n"
                                               ."        <li id=\"t-cite\"><a href=\"".wl(cleanID(getId()), array("rev" =>(int)$rev, "vecdo" => "cite"))."\" rel=\"nofollow\">".hsc($lang["vector_toolboxdef_cite"])."</a></li>\n"
                                               ."      </ul>";
        }else{
            //we have to use a custom toolbox
            $toolbox_location = cleanID(tpl_getConf("vector_toolbox_location"));
            if (empty($conf["useacl"]) ||
                auth_quickaclcheck($toolbox_location) >= AUTH_READ){ //current user got access?
                //get the rendered content of the defined wiki article to use as
                //custom toolbox
                $interim = tpl_include_page($toolbox_location, false);
                if ($interim === "" ||
                    $interim === false){
                    //add creation/edit link if the defined page got no content
                    $_vector_boxes["p-tb"]["xhtml"] =  "<li>[&#160;".html_wikilink($toolbox_location, hsc($lang["vector_fillplaceholder"]." (".$toolbox_location.")"), null)."&#160;]<br /></li>";
                }else{
                    //add the rendered page content
                    $_vector_boxes["p-tb"]["xhtml"] =  $interim;
                }
            }else{
                //we are not allowed to show the content of the defined wiki
                //article to use as custom sitenotice.
                //$_vector_boxes["p-tb"]["xhtml"] = hsc($lang["vector_accessdenied"])." (".$toolbox_location.")";
            }
        }
    }

    //QR Code of current page's URL (powered by <https://goqr.me/api/>)
    if (tpl_getConf("vector_qrcodebox")){
        //headline
        $_vector_boxes["p-qrcode"]["headline"] = $lang["vector_qrcodebox"];

        //content
        $_vector_boxes["p-qrcode"]["xhtml"] = "        <span id=\"t-qrcode\">".((cleanID(getID()) === "start") ? "<a href=\"https://".(($conf["lang"] !== "de") ? "goqr.me" : "goqr.me/de")."/\" target=\"_blank\" rel=\"nofollow\">" : "")."<img src=\"https://api.qrserver.com/v1/create-qr-code/?data=".urlencode(wl(cleanID(getId()), false, true, "&"))."&#38;size=130x130&#38;margin=0&#38;bgcolor=f3f3f3\" alt=\"".hsc($lang["vector_qrcodebox_qrcode"])." ".hsc(tpl_pagetitle(null, true))." (".hsc($lang["vector_qrcodebox_genforcurrentpage"]).")\" title=\"".hsc($lang["vector_qrcodebox_urlofcurrentpage"])."\" />".((cleanID(getID()) === "start") ? "</a>" : "")."</span>";
    }

}else{

    //headline
    $_vector_boxes["p-login"]["headline"] = $lang["btn_login"];
    $_vector_boxes["p-login"]["xhtml"] =  "      <ul>\n"
                                         ."        <li id=\"t-login\"><a href=\"".wl(cleanID(getId()), array("do" => "login"))."\" rel=\"nofollow\">".hsc($lang["btn_login"])."</a></li>\n" //language comes from DokuWiki core
                                         ."      </ul>";

}


//Languages/translations provided by Andreas Gohr's translation plugin,
//see <https://www.dokuwiki.org/plugin:translation>
if (!empty($transplugin) &&
    is_object($transplugin)){
    $_vector_boxes["p-lang"]["headline"] = $lang["vector_translations"];
    $_vector_boxes["p-lang"]["xhtml"]    = $transplugin->showTranslations();
}



/******************************************************************************
 ********************************  ATTENTION  *********************************
         DO NOT MODIFY THIS FILE, IT WILL NOT BE PRESERVED ON UPDATES!
 ******************************************************************************
  If you want to add some own boxes, have a look at the README of this
  template and "/user/boxes.php". You have been warned!
 *****************************************************************************/

