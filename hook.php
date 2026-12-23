<?php

if (!defined('GLPI_ROOT')) {
    die("Sorry. You can't access this file directly");
}

function plugin_auditableassets_install(): bool
{
    return PluginAuditableassetsAsset::install();
}

function plugin_auditableassets_uninstall(): bool
{
    return PluginAuditableassetsAsset::uninstall();
}
