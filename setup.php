<?php

use Glpi\Plugin\Hooks;

if (!defined('GLPI_ROOT')) {
    die("Sorry. You can't access this file directly");
}

define('PLUGIN_AUDITABLEASSETS_VERSION', '1.1.0');
define('PLUGIN_AUDITABLEASSETS_MIN_GLPI', '12.0.0');
define('PLUGIN_AUDITABLEASSETS_MAX_GLPI', '12.99.99');

require_once __DIR__ . '/inc/asset.class.php';
require_once __DIR__ . '/inc/notificationtargetasset.class.php';

function plugin_init_auditableassets(): void
{
    global $PLUGIN_HOOKS;

    $PLUGIN_HOOKS['csrf_compliant']['auditableassets'] = true;
    Plugin::registerClass(PluginAuditableassetsAsset::class, [
        'notificationtemplates_types' => true,
    ]);

    $PLUGIN_HOOKS[Hooks::MENU_TOADD]['auditableassets'] = [
        'assets' => PluginAuditableassetsAsset::class,
    ];
    $PLUGIN_HOOKS[Hooks::ADD_CSS]['auditableassets'][] = 'css/auditableassets.css';
    $PLUGIN_HOOKS[Hooks::PRE_ITEM_FORM]['auditableassets'] = [
        PluginAuditableassetsAsset::class,
        'showInItemForm',
    ];

    $assetTypes = PluginAuditableassetsAsset::getSupportedTypes();
    if ($assetTypes === []) {
        return;
    }

    $PLUGIN_HOOKS[Hooks::PRE_ITEM_ADD]['auditableassets'] = array_fill_keys(
        $assetTypes,
        [PluginAuditableassetsAsset::class, 'validateItemAdd']
    );
    $PLUGIN_HOOKS[Hooks::ITEM_ADD]['auditableassets'] = array_fill_keys(
        $assetTypes,
        [PluginAuditableassetsAsset::class, 'saveItemAdd']
    );
    $PLUGIN_HOOKS[Hooks::PRE_ITEM_UPDATE]['auditableassets'] = array_fill_keys(
        $assetTypes,
        [PluginAuditableassetsAsset::class, 'saveItemUpdate']
    );

    $PLUGIN_HOOKS[Hooks::ITEM_PURGE]['auditableassets'] = array_fill_keys(
        $assetTypes,
        [PluginAuditableassetsAsset::class, 'purgeItem']
    );
}

function plugin_version_auditableassets(): array
{
    return [
        'name'         => 'Auditable Assets',
        'version'      => PLUGIN_AUDITABLEASSETS_VERSION,
        'author'       => 'Miguel Rodriguez',
        'license'      => 'GPL-2.0-or-later',
        'homepage'     => 'https://github.com/mellamomoi/glpi-auditableassets-plugin',
        'requirements' => [
            'glpi' => [
                'min' => PLUGIN_AUDITABLEASSETS_MIN_GLPI,
                'max' => PLUGIN_AUDITABLEASSETS_MAX_GLPI,
            ],
        ],
    ];
}

function plugin_auditableassets_check_prerequisites(): bool
{
    return version_compare(GLPI_VERSION, PLUGIN_AUDITABLEASSETS_MIN_GLPI, '>=')
        && version_compare(GLPI_VERSION, PLUGIN_AUDITABLEASSETS_MAX_GLPI, '<=');
}

function plugin_auditableassets_check_config(bool $verbose = false): bool
{
    return true;
}
