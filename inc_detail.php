<?php

/**
 * Image detail page
 *
 * See "detail.php" if you don't know how this is getting included within the
 * "main.php".
 *
 * NOTE: Based on the detail.php out of the "starter" template by Anika Henke.
 *
 *
 * LICENSE: This file is open source software (OSS) and may be copied under
 *          certain conditions. See COPYING file for details or try to contact
 *          the author(s) of this file in doubt.
 *
 * @license GPLv2 (http://www.gnu.org/licenses/gpl2.html)
 * @author ARSAVA <dokuwiki@dev.arsava.com>
 * @link https://www.dokuwiki.org/template:vector
 * @link https://www.dokuwiki.org/devel:templates
 */

//check if we are running within the DokuWiki environment
if (!defined("DOKU_INC")){
    die();
}
?>

    <div id="dokuwiki__detail" class="dokuwiki">
        <?php html_msgarea() ?>

        <?php if($ERROR){ print $ERROR; }else{ ?>

            <?php if ($REV) echo p_locale_xhtml('showrev'); ?>
            <h1><?php echo hsc(tpl_img_getTag('IPTC.Headline',$IMG))?></h1>

            <div class="content">
                <?php tpl_img(900,700); /* parameters: maximum width, maximum height (and more) */ ?>

                <div class="img_detail">
                    <h2><?php print nl2br(hsc(tpl_img_getTag('simple.title'))); ?></h2>

                    <?php
                    tpl_img_meta();
                    if (class_exists(\dokuwiki\Search\MetadataSearch::class)) {
                        $references = (new \dokuwiki\Search\MetadataSearch())->mediause($IMG);
                    } else {
                        // Librarian provides the permission-filtered lookup as a function.
                        $references = ft_mediause($IMG);
                    }
                    ?>
                    <dl>
                        <dt><?php echo hsc($lang['reference']); ?>:</dt>
                        <?php if ($references) { ?>
                            <?php foreach ($references as $page) { ?>
                                <dd><?php echo html_wikilink($page); ?></dd>
                            <?php } ?>
                        <?php } else { ?>
                            <dd><?php echo hsc($lang['nothingfound']); ?></dd>
                        <?php } ?>
                    </dl>
                    <p><?php echo hsc($lang['media_acl_warning']); ?></p>
                </div>
                <div class="clearer"></div>
            </div><!-- /.content -->

            <nav class="back" aria-label="<?php echo hsc($lang['page_tools']); ?>">
                <ul><?php echo (new \dokuwiki\Menu\DetailMenu())->getListItems('action ', false); ?></ul>
            </nav>

        <?php } ?>
    </div>

