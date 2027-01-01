<?php

if (!defined('DOKU_INC')) die();

// dw2pdf and ODT construct disabled menu items in their event handlers.
// Core throws before the template can filter them. Hide only those buttons
// while building the menu so other plugins can still add their actions.
return (static function (): array {
    global $conf;
    $buttons = [
        'export_pdf' => ['dw2pdf', 'showexportbutton'],
        'export_odt' => ['odt_export', 'showexportbutton'],
        'export_odt_pdf' => ['odt_export', 'showpdfexportbutton'],
    ];
    $restore = [];
    try {
        foreach ($buttons as $action => [$component, $setting]) {
            if (actionOK($action)) continue;
            $plugin = plugin_load('action', $component);
            if (!$plugin) continue;
            $value = $plugin->getConf($setting);
            if (!$value) continue;

            $name = $plugin->getPluginName();
            $restore[] = [$name, $setting, $value];
            $conf['plugin'][$name][$setting] = 0;
        }
        return (new \dokuwiki\Menu\PageMenu())->getItems();
    } finally {
        foreach ($restore as [$name, $setting, $value]) {
            $conf['plugin'][$name][$setting] = $value;
        }
    }
})();
