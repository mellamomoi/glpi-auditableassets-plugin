# Auditable Assets

GLPI 12 plugin to classify asset records as auditable, non-auditable, or not yet reviewed.

## Data model

The plugin stores the classification in its own table, `glpi_plugin_auditableassets_assets`, keyed by asset type and ID. It does not add columns to GLPI's core asset tables.

`is_auditable` is nullable:

- `NULL`: not reviewed yet
- `1`: auditable company asset
- `0`: non-auditable or personal asset

Missing classification records are treated as `NULL`. Consumers such as Delivery Notes should include only assets explicitly marked `1`.

## Interface

The plugin adds a centered **Clasificación de auditoría** selector to the main form of each supported asset. While an asset has no saved classification, a red warning asks users to indicate whether it belongs to the company. The warning disappears after either classification is saved. Users with update rights on the asset can set its classification; other users can view the current value.

## Installation

Copy this directory into GLPI's `plugins` directory, install **Auditable Assets** under **Setup > Plugins**, and activate it.

Uninstalling the plugin removes its classification table and stored values.
