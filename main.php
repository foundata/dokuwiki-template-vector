<?php

/**
 * Main file of the "vector" template for DokuWiki
 *
 *
 * LICENSE: This file is open source software (OSS) and may be copied under
 *          certain conditions. See COPYING file for details or try to contact
 *          the author(s) of this file in doubt.
 *
 * @license GPLv2 (http://www.gnu.org/licenses/gpl2.html)
 * @author foundata <office@foundata.com>
 * @link https://www.dokuwiki.org/template:vector
 * @link https://www.dokuwiki.org/devel:templates
 * @link https://www.dokuwiki.org/devel:coding_style
 * @link https://www.dokuwiki.org/devel:environment
 * @link https://www.dokuwiki.org/devel:action_modes
 */


//check if we are running within the DokuWiki environment
if (!defined("DOKU_INC")){
    die();
}


// Detail pages enter through DokuWiki's media controller. On wiki pages,
// the core action takes precedence over the template's print and citation views.
$vector_action = "article";
if (defined("DOKU_MEDIADETAIL")) {
    $vector_action = "detail";
} elseif ($ACT === "show" && auth_quickaclcheck($ID) >= AUTH_READ) {
    $view = $INPUT->str("vecdo");
    if (in_array($view, ["print", "cite"], true)) {
        $vector_action = $view;
    }
}

/**
 * Stores the template wide context
 *
 * This template offers discussion pages via common articles, which should be
 * marked as "special". DokuWiki does not know any "special" articles, therefore
 * we have to take care about detecting if the current page is a discussion
 * page or not.
 *
 * @var string
 * @author foundata <office@foundata.com>
 */
$vector_context = "article";
if (preg_match("/^".tpl_getConf("vector_discuss_ns")."?$|^".tpl_getConf("vector_discuss_ns").".*?$/i", ":".getNS(getID()))){
    $vector_context = "discuss";
}


/**
 * Stores the name the current client used to login
 *
 * @var string
 * @author foundata <office@foundata.com>
 */
$loginname = "";
if (!empty($conf["useacl"])){
    if (isset($_SERVER["REMOTE_USER"]) && //no empty() but isset(): "0" may be a valid username...
        $_SERVER["REMOTE_USER"] !== ""){
        $loginname = $_SERVER["REMOTE_USER"]; //$INFO["client"] would not work here (-> e.g. if
                                              //current IP differs from the one used to login)
    }
}


// Keep template keys in $lang for user overrides, following tpl_getLang()'s lookup order.
global $config_cascade;
foreach (array_unique(['en', $conf['lang']]) as $templateLocale) {
    $templateLangFile = tpl_incdir() . 'lang/' . $templateLocale . '/lang.php';
    if (is_file($templateLangFile)) {
        include $templateLangFile;
    }
    foreach ($config_cascade['lang']['template'] as $templateLangDir) {
        $templateLangFile = $templateLangDir . $conf['template'] . '/' . $templateLocale . '/lang.php';
        if (is_file($templateLangFile)) {
            include $templateLangFile;
        }
    }
}
unset($templateLocale, $templateLangDir, $templateLangFile);


//detect revision
$rev = (int)$INFO["rev"]; //$INFO comes from the DokuWiki core
if ($rev < 1){
    $rev = (int)$INFO["lastmod"];
}


//get tab config
include DOKU_TPLINC."/conf/tabs.php";  //default
if (file_exists(DOKU_TPLINC."/user/tabs.php")){
    include DOKU_TPLINC."/user/tabs.php"; //add user defined
}


//get boxes config
include DOKU_TPLINC."/conf/boxes.php"; //default
if (file_exists(DOKU_TPLINC."/user/boxes.php")){
    include DOKU_TPLINC."/user/boxes.php"; //add user defined
}


//get button config
include DOKU_TPLINC."/conf/buttons.php"; //default
if (file_exists(DOKU_TPLINC."/user/buttons.php")){
    include DOKU_TPLINC."/user/buttons.php"; //add user defined
}


/**
 * Resolve an opt-in namespace pattern before rendering the navigation box.
 * Keep the root candidate as the creation target if no readable page exists.
 */
function _vector_navigationPage($location, $id)
{
    if (strpos($location, '.:') === 0) {
        $location = '@NS@:' . substr($location, 2);
    }
    if (strpos($location, '@NS@') === false) {
        return cleanID($location);
    }

    $namespace = getNS($id);
    while ($namespace !== false) {
        $page = cleanID(str_replace('@NS@', $namespace, $location));
        if (page_exists($page) && auth_quickaclcheck($page) >= AUTH_READ) {
            return $page;
        }
        $namespace = getNS($namespace);
    }

    return cleanID(str_replace('@NS@', '', $location));
}

/**
 * Look for an exact namespace match before trying the site-wide logo.
 */
function _vector_logoUrl($id)
{
    $namespace = getNS($id);
    $names = ['logo'];
    if ($namespace !== false && $namespace !== '') {
        // Keep nested namespaces in one filename, including on Windows.
        array_unshift($names, 'logo-' . str_replace(':', '+', $namespace));
    }

    foreach ($names as $name) {
        foreach (['png', 'gif', 'jpg'] as $extension) {
            $file = $name . '.' . $extension;
            if (is_file(DOKU_TPLINC . 'user/' . $file)) {
                return DOKU_TPL . 'user/' . rawurlencode($file);
            }
        }
    }

    return DOKU_TPL . 'static/3rd/dokuwiki/logo.png';
}

/** Resolve site-supplied labels before rendering tabs or mobile shortcuts. */
function _vector_localizedTab(array $tab): array
{
    static $language = null;
    if (empty($tab['translations'])) return $tab;
    if ($language === null) {
        $translation = plugin_load('helper', 'translation');
        $language = $translation ? $translation->getLangPart(getID()) : '';
    }
    $translated = $tab['translations'][$language] ?? null;
    if ($language !== '' && is_array($translated)) {
        $tab['text'] = $translated['text'] ?? $tab['text'];
        $tab['wiki'] = $translated['wiki'] ?? $tab['wiki'] ?? null;
    }
    return $tab;
}

/**
 * Helper to render the tabs (like a dynamic XHTML snippet)
 *
 * @param array The tab data to render within the snippet. Each element is
 *        represented by a subarray:
 *        $array = array("tab1" => array("text"     => "hello world!",
 *                                       "href"     => "http://www.example.com"
 *                                       "nofollow" => true),
 *                       "tab2" => array("text"  => "I did it again",
 *                                       "href"  => DOKU_BASE."doku.php?id=foobar",
 *                                       "class" => "foobar-css"),
 *                       "tab3" => array("text"  => "I did it again and again",
 *                                       "href"  => wl("start", false, false, "&"),
 *                                       "class" => "foobar-css"),
 *                       "tab4" => array("text"      => "Home",
 *                                       "wiki"      => ":start"
 *                                       "accesskey" => "H"));
 *        Available keys within the subarrays:
 *        - "text" (mandatory)
 *          The text/label of the element.
 *        - "href" (optional)
 *          URL the element should point to (as link). Please submit raw,
 *          unencoded URLs, the encoding will be done by this function for
 *          security reasons. If the URL is not relative
 *          (= starts with http(s)://), the URL will be treated as external
 *          (=a special style will be used if "class" is not set).
 *        - "wiki" (optional)
 *          ID of a WikiPage to link (like ":start" or ":wiki:foobar").
 *        - "class" (optional)
 *          Name of an additional CSS class to use for the element content.
 *          Works only in combination with "text" or "href", NOT with "wiki"
 *          (will be ignored in this case).
 *        - "nofollow" (optional)
 *          If set to TRUE, rel="nofollow" will be added to the link if "href"
 *          is set (otherwise this flag will do nothing).
 *        - "accesskey" (optional)
 *          accesskey="<value>" will be added to the link if "href" is set
 *          (otherwise this option will do nothing).
 * @author foundata <office@foundata.com>
 * @return bool
 * @see _vector_renderButtons()
 * @see _vector_renderBoxes()
 * @link http://www.wikipedia.org/wiki/Nofollow
 * @link http://de.selfhtml.org/html/verweise/tastatur.htm#kuerzel
 * @link https://www.dokuwiki.org/devel:environment
 * @link https://www.dokuwiki.org/devel:coding_style
 */
function _vector_renderTabs($arr)
{
    //is there something useful?
    if (empty($arr) ||
        !is_array($arr)){
        return false; //nope, break operation
    }

    //array to store the created tabs into
    $elements = array();

    //handle the tab data
    foreach($arr as $li_id => $element){
        //basic check
        if (empty($element) ||
            !is_array($element) ||
            !isset($element["text"]) ||
            (empty($element["href"]) &&
             empty($element["wiki"]))){
            continue; //ignore invalid stuff and go on
        }
        $element = _vector_localizedTab($element);
        $li_created = true; //flag to control if we created any list element
        $interim = "";
        //do we have an external link?
        if (!empty($element["href"])){
            $attrs = $element['attributes'] ?? [];
            $attrs['href'] = $element['href'];
            if (!empty($element['nofollow'])) $attrs['rel'] = 'nofollow';
            if (!empty($element['accesskey'])) {
                $attrs['accesskey'] = $element['accesskey'];
                $attrs['title'] ??= '[ALT+' . strtoupper($element['accesskey']) . ']';
            }
            if (preg_match('~^(?:https?|ftp):~i', $element['href'])) {
                $attrs['class'] = trim(($attrs['class'] ?? '') . ' urlextern');
            }
            $interim = '<a ' . buildAttributes($attrs);
            $interim .= "><span>".hsc($element["text"])."</span></a>";
        //internal wiki link
        }else if (!empty($element["wiki"])){
            $interim = "<a href=\"".hsc(wl(cleanID($element["wiki"])))."\"><span>".hsc($element["text"])."</span></a>";
        }
        $class = trim(($element['menuType'] ?? '') . ' ' . ($element['class'] ?? ''));
        $li = buildAttributes(['id' => $li_id, 'class' => $class], true);
        $elements[] = "\n        <li $li>$interim</li>";
    }

    //show everything created
    if (!empty($elements)){
        foreach ($elements as $element){
            echo $element;
        }
    }
    return true;
}


/**
 * Helper to render the boxes (like a dynamic XHTML snippet)
 *
 * @param array The box data to render within the snippet. Each box is
 *        represented by a subarray:
 *        $array = array("box-id1" => array("headline" => "hello world!",
 *                                          "xhtml"    => "I am <i>here</i>."));
 *        Available keys within the subarrays:
 *        - "xhtml" (mandatory)
 *          The content of the Box you want to show as XHTML. Attention: YOU
 *          HAVE TO TAKE CARE ABOUT FILTER EVENTUALLY USED INPUT/SECURITY. Be
 *          aware of XSS and stuff.
 *        - "headline" (optional)
 *          Headline to show above the box. Leave empty/do not set for none.
 * @author foundata <office@foundata.com>
 * @return bool
 * @see _vector_renderButtons()
 * @see _vector_renderTabs()
 * @link http://www.wikipedia.org/wiki/Nofollow
 * @link http://www.wikipedia.org/wiki/Cross-site_scripting
 * @link https://www.dokuwiki.org/devel:coding_style
 */
function _vector_renderBoxes($arr)
{
    //is there something useful?
    if (empty($arr) ||
        !is_array($arr)){
        return false; //nope, break operation
    }

    //array to store the created boxes into
    $boxes = array();

    //handle the box data
    foreach($arr as $div_id => $contents){
        //basic check
        if (empty($contents) ||
            !is_array($contents) ||
            !isset($contents["xhtml"])){
            continue; //ignore invalid stuff and go on
        }
        $interim  = "  <div id=\"".hsc($div_id)."\" class=\"portal\">\n";
        if (isset($contents["headline"])
            && $contents["headline"] !== ""){
            $interim .= "    <h5>".hsc($contents["headline"])."</h5>\n";
        }
        $interim .= "    <div class=\"body\">\n"
                   ."      <div class=\"dokuwiki\">\n" //dokuwiki CSS class needed cause we might have to show rendered page content
                   .$contents["xhtml"]."\n"
                   ."      </div>\n"
                   ."    </div>\n"
                   ."  </div>\n";
        //store it
        $boxes[] = $interim;
    }
    //show everything created
    if (!empty($boxes)){
        echo  "\n";
        foreach ($boxes as $box){
            echo $box;
        }
        echo  "\n";
    }

    return true;
}


/**
 * Helper to render the footer buttons (like a dynamic XHTML snippet)
 *
 * @param array The button data to render within the snippet. Each element is
 *        represented by a subarray:
 *        $array = array("btn1" => array("img"      => DOKU_TPL."static/img/button-vector.png",
 *                                       "href"     => "https://andreashaerter.com/",
 *                                       "width"    => 80,
 *                                       "height"   => 15,
 *                                       "title"    => "Andreas Haerter's website",
 *                                       "nofollow" => true),
 *                       "btn2" => array("img"   => DOKU_TPL."user/mybutton1.png",
 *                                       "href"  => wl("start", false, false, "&")),
 *                       "btn3" => array("img"   => DOKU_TPL."user/mybutton2.png",
 *                                       "href"  => "http://www.example.com");
 *        Available keys within the subarrays:
 *        - "img" (mandatory)
 *          The relative or full path of an image/button to show. Users may
 *          place own images within the /user/ dir of this template.
 *        - "href" (mandatory)
 *          URL the element should point to (as link). Please submit raw,
 *          unencoded URLs, the encoding will be done by this function for
 *          security reasons.
 *        - "width" (optional)
 *          width="<value>" will be added to the image tag if both "width" and
 *          "height" are set (otherwise, this will be ignored).
 *        - "height" (optional)
 *          height="<value>" will be added to the image tag if both "height" and
 *          "width" are set (otherwise, this will be ignored).
 *        - "nofollow" (optional)
 *          If set to TRUE, rel="nofollow" will be added to the link.
 *        - "title" (optional)
 *          title="<value>"  will be added to the link and image if "title"
 *          is set + alt="<value>".
 * @author foundata <office@foundata.com>
 * @return bool
 * @see _vector_renderButtons()
 * @see _vector_renderBoxes()
 * @link http://www.wikipedia.org/wiki/Nofollow
 * @link https://www.dokuwiki.org/devel:coding_style
 */
function _vector_renderButtons($arr)
{
    //array to store the created buttons into
    $elements = array();

    //handle the button data
    foreach($arr as $li_id => $element){
        //basic check
        if (empty($element) ||
            !is_array($element) ||
            !isset($element["img"]) ||
            !isset($element["href"])){
            continue; //ignore invalid stuff and go on
        }
        $interim = "";

        //add URL
        $interim = "<a href=\"".hsc($element["href"])."\""; //@TODO: real URL encoding
        //add rel="nofollow" attribute to the link?
        if (!empty($element["nofollow"])){
            $interim .= " rel=\"nofollow\"";
        }
        //add title attribute to the link?
        if (!empty($element["title"])){
            $interim .= " title=\"".hsc($element["title"])."\"";
        }
        $interim .= " target=\"_blank\"><img src=\"".hsc($element["img"])."\"";
        //add width and height attribute to the image?
        if (!empty($element["width"]) &&
            !empty($element["height"])){
            $interim .= " width=\"".(int)$element["width"]."\" height=\"".(int)$element["height"]."\"";
        }
        //add title and alt attribute to the image?
        if (!empty($element["title"])){
            $interim .= " title=\"".hsc($element["title"])."\" alt=\"".hsc($element["title"])."\"";
        } else {
            $interim .= " alt=\"\""; //alt is a mandatory attribute for images
        }
        $interim .= " border=\"0\" /></a>";

        //store it
        $elements[] = "      ".$interim."\n";
    }

    //show everything created
    if (!empty($elements)){
        echo  "\n";
        foreach ($elements as $element){
            echo $element;
        }
    }
    return true;
}

?><!DOCTYPE html>
<html lang="<?php echo hsc($conf["lang"]); ?>" dir="<?php echo hsc($lang["direction"]); ?>">
<head>
<meta charset="utf-8">
<title><?php tpl_pagetitle(); echo " - ".hsc($conf["title"]); ?></title>
<?php
//show meta-tags
tpl_metaheaders();
echo "<meta name=\"viewport\" content=\"width=device-width,initial-scale=1\" />";

//include default or userdefined favicon
//
//note: since 2011-04-22 "Rincewind RC1", there is a core function named
//      "tpl_getFavicon()". But its functionality is not really fitting the
//      behaviour of this template, therefore I don't use it here.
if (file_exists(DOKU_TPLINC."user/favicon.ico")){
    //user defined - you might find http://tools.dynamicdrive.com/favicon/
    //useful to generate one
    echo "\n<link rel=\"shortcut icon\" href=\"".DOKU_TPL."user/favicon.ico\" />\n";
}elseif (file_exists(DOKU_TPLINC."user/favicon.png")){
    //note: I do NOT recommend PNG for favicons (cause it is not supported by
    //all browsers), but some users requested this feature.
    echo "\n<link rel=\"shortcut icon\" href=\"".DOKU_TPL."user/favicon.png\" />\n";
}else{
    //default
    echo "\n<link rel=\"shortcut icon\" href=\"".DOKU_TPL."static/3rd/dokuwiki/favicon.ico\" />\n";
}

//include default or userdefined Apple Touch Icon (see <http://j.mp/sx3NMT> for
//details)
if (file_exists(DOKU_TPLINC."user/apple-touch-icon.png")){
    echo "<link rel=\"apple-touch-icon\" href=\"".DOKU_TPL."user/apple-touch-icon.png\" />\n";
}else{
    //default
    echo "<link rel=\"apple-touch-icon\" href=\"".DOKU_TPL."static/3rd/dokuwiki/apple-touch-icon.png\" />\n";
}

//load userdefined js?
if (tpl_getConf("vector_loaduserjs") && file_exists(DOKU_TPLINC."user/user.js")){
    echo "<script type=\"text/javascript\" charset=\"utf-8\" defer src=\"".DOKU_TPL."user/user.js\"></script>\n";
}

//show printable version?
if ($vector_action === "print"){
  //note: this is just a workaround for people searching for a print version.
  //      don't forget to update the styles.ini, this is the really important
  //      thing! BTW: good text about this: http://is.gd/5MyG5
  echo  "<link rel=\"stylesheet\" media=\"all\" type=\"text/css\" href=\"".DOKU_TPL."static/3rd/dokuwiki/print.css\" />\n"
       ."<link rel=\"stylesheet\" media=\"all\" type=\"text/css\" href=\"".DOKU_TPL."static/css/print.css\" />\n";
  if (is_file(tpl_incdir()."user/print.css")){
      echo "<link rel=\"stylesheet\" media=\"all\" type=\"text/css\" href=\"".tpl_basedir()."user/print.css\" />\n";
  }
}

// Load the site's RTL override only on right-to-left pages.
if ($lang['direction'] === 'rtl' && is_file(tpl_incdir() . 'user/rtl.css')) {
    echo '<link rel="stylesheet" media="screen" href="' . hsc(tpl_basedir() . 'user/rtl.css') . '" />';
}

//load language specific css hacks?
if (file_exists(DOKU_TPLINC."lang/".$conf["lang"]."/style.css")){
  $interim = trim(file_get_contents(DOKU_TPLINC."lang/".$conf["lang"]."/style.css"));
  if (!empty($interim)){
      echo "<style type=\"text/css\" media=\"all\">\n".hsc($interim)."\n</style>\n";
  }
}
?>
</head>
<body class="<?php
             //different styles/backgrounds for different page types
             switch (true){
                  //special: tech
                  case ($vector_action === "detail"):
                  case ($vector_action === "cite"):
                  case ($ACT === "media"): //var comes from DokuWiki
                  case ($ACT === "search"): //var comes from DokuWiki
                    echo "mediawiki ns-1 ns-special ";
                    break;
                  //special: wiki
                  case (preg_match("/^wiki$|^wiki:.*?$/i", getNS(getID()))):
                    echo "mediawiki capitalize-all-nouns ns-4 ns-subject ";
                    break;
                  //discussion
                  case ($vector_context === "discuss"):
                    echo "mediawiki capitalize-all-nouns ns-1 ns-talk ";
                    break;
                  //"normal" content
                  case ($ACT === "edit"): //var comes from DokuWiki
                  case ($ACT === "draft"): //var comes from DokuWiki
                  case ($ACT === "revisions"): //var comes from DokuWiki
                  case ($vector_action === "print"):
                  default:
                    echo "mediawiki capitalize-all-nouns ns-0 ns-subject ";
                    break;
              } echo hsc($lang["direction"]); ?> skin-vector">
<a class="vector-skip noprint" href="#dokuwiki__content"><?php echo hsc($lang['skip_to_content']); ?></a>
<a class="vector-skip vector-skip-nav noprint" href="#vector-navigation"><?php echo hsc($lang['vector_navigation']); ?></a>
<div id="page-container">
<div id="vector-mobile-header" class="noprint">
  <a href="#vector-navigation"><?php echo hsc($lang['vector_navigation']); ?></a>
  <?php
  // The same tab also serves Show source and Read. Only expose editing actions.
  $editTab = $_vector_tabs_right['ca-edit'] ?? [];
  if (in_array($editTab['menuType'] ?? '', ['edit', 'create', 'draft'], true)
      && !empty($editTab['href']) && !empty($editTab['text'])) {
      $editTab = _vector_localizedTab($editTab);
  ?>
  <a class="mobile-edit" href="<?php echo hsc($editTab['href']); ?>" rel="nofollow"
     aria-label="<?php echo hsc($editTab['text']); ?>" title="<?php echo hsc($editTab['text']); ?>">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 16 16 4l4 4L8 20H4z M14 6l4 4"/></svg>
  </a>
  <?php } ?>
  <?php if (actionOK('search')) { ?>
  <button type="button" class="mobile-search" hidden aria-controls="qsearch__in"
          aria-label="<?php echo hsc($lang['vector_search']); ?>">
    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg>
  </button>
  <?php } ?>
  <button type="button" class="mobile-hamburger" hidden aria-expanded="false" aria-controls="vector-navigation"
          aria-label="<?php echo hsc($lang['vector_navigation']); ?>">
    <svg viewBox="0 0 24 24" aria-hidden="true">
      <path d="M3 5h18M3 12h18M3 19h18"/><path d="m5 5 14 14M5 19 19 5"/>
    </svg>
  </button>
</div>
<div id="page-base" class="noprint"></div>
<div id="head-base" class="noprint"></div>

<!-- start div id=content -->
<div id="content" class="dokuwiki">
  <a name="top" id="top"></a>
  <a name="dokuwiki__top" id="dokuwiki__top"></a>

  <!-- start main content area -->
  <?php
  //show messages (if there are any)
  html_msgarea();
  //show site notice
  if (tpl_getConf("vector_sitenotice")){
      $sitenotice_location = tpl_getConf("vector_sitenotice_location");
      if (!empty($transplugin) && tpl_getConf("vector_sitenotice_translate")) {
          $language = $transplugin->getLangPart($ID);
          if ($language !== '') {
              $sitenotice_location .= '_' . $language;
          }
      }
      $sitenotice_location = cleanID($sitenotice_location);

      //we have to show a custom site notice
      if (empty($conf["useacl"]) ||
          auth_quickaclcheck($sitenotice_location) >= AUTH_READ){ //current user got access?
          echo "\n  <div id=\"siteNotice\" class=\"noprint\">\n";
          //get the rendered content of the defined wiki article to use as
          //custom site notice.
          $interim = tpl_include_page($sitenotice_location, false);
          if ($interim === "" ||
              $interim === false){
              //show creation/edit link if the defined page got no content
              echo "[&#160;";
              tpl_pagelink(':' . $sitenotice_location, $lang['vector_fillplaceholder'] . " ($sitenotice_location)");
              echo "&#160;]<br />";
          }else{
              //show the rendered page content
              echo  "    <div class=\"dokuwiki\">\n" //dokuwiki CSS class needed cause we are showing rendered page content
                   .$interim."\n    "
                   ."</div>";
          }
          echo "\n  </div>\n";
      }
  }
  //show breadcrumps if enabled and position = top
  if ($conf["breadcrumbs"] == true &&
      $ACT !== "media" && //var comes from DokuWiki
      (empty($conf["useacl"]) || //are there any users?
       $loginname !== "" || //user is logged in?
       !tpl_getConf("vector_closedwiki")) &&
      tpl_getConf("vector_breadcrumbs_position") === "top"){
      echo "\n  <div class=\"catlinks noprint\"><p>\n    ";
      tpl_breadcrumbs();
      echo "\n  </p></div>\n";
  }
  //show hierarchical breadcrumps if enabled and position = top
  if ($conf["youarehere"] == true &&
      $ACT !== "media" && //var comes from DokuWiki
      (empty($conf["useacl"]) || //are there any users?
       $loginname !== "" || //user is logged in?
       !tpl_getConf("vector_closedwiki")) &&
      tpl_getConf("vector_youarehere_position") === "top"){
      echo "\n  <div class=\"catlinks noprint\"><p>\n    ";
      tpl_youarehere();
      echo "\n  </p></div>\n";
  }
  ?>

  <!-- start div id bodyContent -->
  <div id="bodyContent" class="dokuwiki">
    <main id="dokuwiki__content" tabindex="-1" class="<?php echo hsc(tpl_classes()); ?>">
    <?php
    //flush the buffer for faster page rendering, heaviest content follows
    if (function_exists("tpl_flush")) {
        tpl_flush(); //exists since 2010-11-07 "Anteater"...
    } else {
        flush(); //...but I won't loose compatibility to 2009-12-25 "Lemming" right now.
    }
    //decide which type of pagecontent we have to show
    switch ($vector_action){
        //"image details"
        case "detail":
            include DOKU_TPLINC."inc_detail.php";
            break;
        //"cite this article"
        case "cite":
            include DOKU_TPLINC."inc_cite.php";
            break;
        //show "normal" content
        default:
            tpl_content(((tpl_getConf("vector_toc_position") === "article") ? true : false));
            break;
    }
    ?>
    </main>
    <div class="clearer"></div>
  </div>
  <!-- end div id bodyContent -->

  <?php
  //show breadcrumps if enabled and position = bottom
  if ($conf["breadcrumbs"] == true &&
      $ACT !== "media" && //var comes from DokuWiki
      (empty($conf["useacl"]) || //are there any users?
       $loginname !== "" || //user is logged in?
       !tpl_getConf("vector_closedwiki")) &&
      tpl_getConf("vector_breadcrumbs_position") === "bottom"){
      echo "\n  <div class=\"catlinks noprint\"><p>\n    ";
      tpl_breadcrumbs();
      echo "\n  </p></div>\n";
  }
  //show hierarchical breadcrumps if enabled and position = bottom
  if ($conf["youarehere"] == true &&
      $ACT !== "media" && //var comes from DokuWiki
      (empty($conf["useacl"]) || //are there any users?
       $loginname !== "" || //user is logged in?
       !tpl_getConf("vector_closedwiki")) &&
      tpl_getConf("vector_youarehere_position") === "bottom"){
      echo "\n  <div class=\"catlinks noprint\"><p>\n    ";
      tpl_youarehere();
      echo "\n  </p></div>\n";
  }
  ?>

</div>
<!-- end div id=content -->


<nav id="vector-navigation" tabindex="-1" aria-label="<?php echo hsc($lang['vector_navigation']); ?>">
<!-- start div id=head -->
<div id="head" class="noprint">
  <?php
  //show personal tools
  if (!empty($conf["useacl"])){ //...makes only sense if there are users
      echo  "\n"
           ."  <div id=\"p-personal\">\n"
           ."    <ul>\n";
      if ($loginname !== "") {
          //username and userpage
          echo "      <li id=\"pt-userpage\">".(tpl_getConf("vector_userpage")
                                                ? html_wikilink(tpl_getConf("vector_userpage_ns").$loginname, $loginname)
                                                : hsc($loginname))."</li>";
          //personal discussion
          if (tpl_getConf("vector_discuss") &&
              tpl_getConf("vector_userpage")){
              echo "      <li id=\"pt-mytalk\">".html_wikilink(tpl_getConf("vector_discuss_ns").ltrim(tpl_getConf("vector_userpage_ns"), ":").$loginname, $lang["vector_mytalk"])."</li>";
          }
      }
      foreach ((new \dokuwiki\Menu\UserMenu())->getItems() as $item) {
          $type = $item->getType();
          $id = $type === 'profile' ? 'preferences' : $type;
          echo '<li id="pt-' . hsc($id) . '" class="' . hsc($type) . '">' .
              $item->asHtmlLink(false, false) . '</li>';
      }
      echo  "    </ul>\n"
           ."  </div>\n";
  }
  ?>

  <!-- start div id=left-navigation -->
  <div id="left-navigation">
    <div id="p-namespaces" class="vectorTabs">
      <ul><?php
          //show tabs: left. see vector/user/tabs.php to configure them
          if (!empty($_vector_tabs_left) &&
              is_array($_vector_tabs_left)){
              _vector_renderTabs($_vector_tabs_left);
          }
          ?>

      </ul>
    </div>
  </div>
  <!-- end div id=left-navigation -->

  <!-- start div id=right-navigation -->
  <div id="right-navigation">
    <div id="p-views" class="vectorTabs">
      <ul><?php
          //show tabs: right. see vector/user/tabs.php to configure them
          if (!empty($_vector_tabs_right) &&
              is_array($_vector_tabs_right)){
              _vector_renderTabs($_vector_tabs_right);
          }
          ?>

      </ul>
    </div>
<?php if (actionOK("search")){ ?>
    <div id="p-search">
      <h5>
        <label for="qsearch__in"><?php echo hsc($lang["vector_search"]); ?></label>
      </h5>
      <?php
      // Keep the skin's search controls while allowing plugins to extend the form.
      $searchForm = new \dokuwiki\Form\Form([
          'action' => wl(), 'method' => 'get', 'role' => 'search',
          'id' => 'dw__search', 'name' => 'dw__search', 'class' => 'search',
      ], true);
      $searchForm->setHiddenField('do', 'search');
      $searchForm->setHiddenField('id', $ID);
      $searchForm->addTagOpen('div')->attr('id', 'simpleSearch');
      $searchForm->addTextInput('q')
          ->id('qsearch__in')
          ->attrs(['accesskey' => 'f', 'aria-label' => $lang['vector_search']])
          ->val($ACT === 'search' ? $QUERY : '')
          ->useInput(false);
      $searchForm->addButtonHTML('button', '&nbsp;')->attrs([
          'id' => 'searchButton', 'type' => 'submit',
          'aria-label' => $lang['vector_search'], 'title' => $lang['vector_btn_search_title'],
      ]);
      $searchForm->addTagClose('div');
      $searchForm->addTagOpen('div')->id('qsearch__out')->addClass('ajax_qsearch JSpopup');
      $searchForm->addTagClose('div');
      echo $searchForm->toHTML('QuickSearch');
      ?>
    </div>
<?php } ?>
  </div>
  <!-- end div id=right-navigation -->

</div>
<!-- end div id=head -->

<!-- start panel/sidebar -->
<div id="panel" class="noprint">
  <!-- start logo -->
  <div id="p-logo">
      <?php
      echo '<a href="' . wl() . '" ';
      echo 'style="background-image:url(' . hsc(_vector_logoUrl($ID)) . ');"';
      echo ' accesskey="h" aria-label="' . hsc($conf['title']) . '" title="[ALT+H]"></a>' . "\n";
      ?>
  </div>
  <!-- end logo -->

  <?php
  //show boxes, see vector/user/boxes.php to configure them
  if (!empty($_vector_boxes) &&
      is_array($_vector_boxes)){
      _vector_renderBoxes($_vector_boxes);
  }
  ?>

</div>
<!-- end panel/sidebar -->
</nav>
</div>
<!-- end page-container -->

<!-- start footer -->
<div id="footer" class="noprint">
  <ul id="footer-info">
    <li id="footer-info-lastmod">
      <?php tpl_pageinfo()?><br />
    </li>
    <?php
    //copyright notice
    if (tpl_getConf("vector_copyright")){
        //show dokuwiki's default notice?
        if (tpl_getConf("vector_copyright_default")){
            echo "<li id=\"footer-info-copyright\">\n      <div class=\"dokuwiki\">";  //dokuwiki CSS class needed cause we have to show DokuWiki content
            tpl_license(false);
            echo "</div>\n    </li>\n";
        //show custom notice.
        }else{
            $copyright_location = tpl_getConf("vector_copyright_location");
            if (!empty($transplugin) && tpl_getConf("vector_copyright_translate")) {
                $language = $transplugin->getLangPart($ID);
                if ($language !== '') {
                    $copyright_location .= '_' . $language;
                }
            }
            $copyright_location = cleanID($copyright_location);

            if (empty($conf["useacl"]) ||
                auth_quickaclcheck($copyright_location) >= AUTH_READ){ //current user got access?
                echo "<li id=\"footer-info-copyright\">\n        ";
                //get the rendered content of the defined wiki article to use as custom notice
                $interim = tpl_include_page($copyright_location, false);
                if ($interim === "" ||
                    $interim === false){
                    //show creation/edit link if the defined page got no content
                    echo "[&#160;";
                    tpl_pagelink(':' . $copyright_location, $lang['vector_fillplaceholder'] . " ($copyright_location)");
                    echo "&#160;]<br />";
                }else{
                    //show the rendered page content
                    echo  "<div class=\"dokuwiki\">\n" //dokuwiki CSS class needed cause we are showing rendered page content
                         .$interim."\n        "
                         ."</div>";
                }
                echo "\n    </li>\n";
            }
        }
    }
    ?>
  </ul>
  <ul id="footer-places">
    <li><?php
        //show buttons, see vector/user/buttons.php to configure them
        if (!empty($_vector_btns) &&
            is_array($_vector_btns)){
            _vector_renderButtons($_vector_btns);
        }
        ?>
    </li>
  </ul>
  <div class="clearer"></div>
  <?php tpl_includeFile('footer.html'); ?>
</div>
<!-- end footer -->
<?php
//provide DokuWiki housekeeping, required in all templates
tpl_indexerWebBug();

//include web analytics software
if (file_exists(DOKU_TPLINC."/user/tracker.php")){
    include DOKU_TPLINC."/user/tracker.php";
}
?>

</body>
</html>
