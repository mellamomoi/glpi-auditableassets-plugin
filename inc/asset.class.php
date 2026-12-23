<?php

class PluginAuditableassetsAsset extends CommonGLPI
{
    public const TABLE = 'glpi_plugin_auditableassets_assets';

    public static function getSupportedTypes(): array
    {
        global $CFG_GLPI, $DB;

        $supportedTypes = [];
        foreach (($CFG_GLPI['asset_types'] ?? []) as $itemtype) {
            if (
                !is_string($itemtype)
                || !class_exists($itemtype)
                || !is_subclass_of($itemtype, CommonDBTM::class)
            ) {
                continue;
            }

            $table = $itemtype::getTable();
            if ($DB->tableExists($table)) {
                $supportedTypes[] = $itemtype;
            }
        }

        return array_values(array_unique($supportedTypes));
    }

    public static function getTypeName($nb = 1)
    {
        return 'Auditoría';
    }

    public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0)
    {
        if (
            $item instanceof CommonDBTM
            && $item->getID() > 0
            && in_array($item->getType(), self::getSupportedTypes(), true)
        ) {
            return self::createTabEntry(self::getTypeName(), 0, null, 'ti ti-shield-check');
        }

        return '';
    }

    public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0)
    {
        if (
            !($item instanceof CommonDBTM)
            || $item->getID() <= 0
            || !in_array($item->getType(), self::getSupportedTypes(), true)
            || !$item->canViewItem()
        ) {
            return false;
        }

        global $CFG_GLPI;

        $itemtype = $item->getType();
        $itemsId = (int) $item->getID();
        $isAuditable = self::getValue($itemtype, $itemsId);
        $selectedValue = $isAuditable === null ? '' : ($isAuditable ? '1' : '0');
        $canUpdate = $item->canUpdateItem();
        $pluginPath = Plugin::getPhpDir('auditableassets', false);

        if ($pluginPath === false) {
            throw new RuntimeException('Auditable Assets plugin directory is unavailable.');
        }

        $action = rtrim((string) ($CFG_GLPI['root_doc'] ?? ''), '/')
            . '/'
            . trim($pluginPath, '/')
            . '/front/asset.php';

        echo '<div class="card">';
        echo '<div class="card-header"><h3>Clasificación de auditoría</h3></div>';
        echo '<div class="card-body">';

        if (!$canUpdate) {
            echo '<p><strong>Activo auditable:</strong> '
                . self::getValueLabel($isAuditable)
                . '</p>';
            echo '<p class="text-muted">No tienes permisos para modificar esta clasificación.</p>';
            echo '</div></div>';
            return true;
        }

        echo '<form method="post" action="' . htmlescape($action) . '">';
        echo Html::hidden('itemtype', ['value' => $itemtype]);
        echo Html::hidden('items_id', ['value' => $itemsId]);
        echo Html::hidden('_glpi_csrf_token', ['value' => Session::getNewCSRFToken()]);
        echo '<div class="mb-3">';
        echo '<label class="form-label" for="is_auditable">¿Es propiedad de la empresa?</label>';
        echo '<select class="form-select" id="is_auditable" name="is_auditable">';
        echo '<option value=""' . ($selectedValue === '' ? ' selected' : '') . '>Sin revisar</option>';
        echo '<option value="1"' . ($selectedValue === '1' ? ' selected' : '') . '>Sí, es auditable</option>';
        echo '<option value="0"' . ($selectedValue === '0' ? ' selected' : '') . '>No, es personal o no auditable</option>';
        echo '</select>';
        echo '</div>';
        echo Html::submit('Guardar clasificación', ['name' => 'save', 'class' => 'btn btn-primary']);
        echo '</form>';
        echo '</div></div>';

        return true;
    }

    public static function getValue(string $itemtype, int $itemsId): ?bool
    {
        global $DB;

        self::assertValidItem($itemtype, $itemsId);
        self::assertTableExists();

        foreach ($DB->request([
            'SELECT' => ['is_auditable'],
            'FROM'   => self::TABLE,
            'WHERE'  => [
                'itemtype' => $itemtype,
                'items_id' => $itemsId,
            ],
            'LIMIT' => 1,
        ]) as $row) {
            if ($row['is_auditable'] === null) {
                return null;
            }

            return (int) $row['is_auditable'] === 1;
        }

        return null;
    }

    public static function saveValue(string $itemtype, int $itemsId, ?bool $isAuditable): bool
    {
        global $DB;

        self::assertValidItem($itemtype, $itemsId);
        self::assertTableExists();

        foreach ($DB->request([
            'SELECT' => ['id'],
            'FROM'   => self::TABLE,
            'WHERE'  => [
                'itemtype' => $itemtype,
                'items_id' => $itemsId,
            ],
            'LIMIT' => 1,
        ]) as $row) {
            return $DB->update(
                self::TABLE,
                ['is_auditable' => $isAuditable],
                ['id' => (int) $row['id']]
            );
        }

        return $DB->insert(self::TABLE, [
            'itemtype'     => $itemtype,
            'items_id'     => $itemsId,
            'is_auditable' => $isAuditable,
        ]);
    }

    public static function purgeItem(CommonDBTM $item): CommonDBTM
    {
        global $DB;

        if (
            $item->getID() > 0
            && in_array($item->getType(), self::getSupportedTypes(), true)
        ) {
            $DB->delete(self::TABLE, [
                'itemtype' => $item->getType(),
                'items_id' => (int) $item->getID(),
            ]);
        }

        return $item;
    }

    public static function install(): bool
    {
        global $DB;

        $defaultCharset = DBConnection::getDefaultCharset();
        $defaultCollation = DBConnection::getDefaultCollation();
        $defaultKeySign = DBConnection::getDefaultPrimaryKeySignOption();

        if (!$DB->tableExists(self::TABLE)) {
            $DB->doQueryOrDie(
                "CREATE TABLE `" . self::TABLE . "` (
                    `id` int {$defaultKeySign} NOT NULL AUTO_INCREMENT,
                    `itemtype` varchar(100) NOT NULL,
                    `items_id` int {$defaultKeySign} NOT NULL,
                    `is_auditable` tinyint NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `unicity` (`itemtype`, `items_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET={$defaultCharset} COLLATE={$defaultCollation} ROW_FORMAT=DYNAMIC;"
            );
        }

        $migration = new Migration(PLUGIN_AUDITABLEASSETS_VERSION);
        $migration->addField(
            self::TABLE,
            'is_auditable',
            'bool',
            ['null' => true, 'nodefault' => true]
        );
        $migration->addKey(self::TABLE, ['itemtype', 'items_id'], 'unicity', 'UNIQUE');
        $migration->migrationOneTable(self::TABLE);

        return true;
    }

    public static function uninstall(): bool
    {
        global $DB;

        $DB->dropTable(self::TABLE, true);
        return true;
    }

    private static function assertValidItem(string $itemtype, int $itemsId): void
    {
        if ($itemsId <= 0 || !in_array($itemtype, self::getSupportedTypes(), true)) {
            throw new InvalidArgumentException('Invalid asset type or identifier.');
        }
    }

    private static function assertTableExists(): void
    {
        global $DB;

        if (!$DB->tableExists(self::TABLE)) {
            throw new RuntimeException('Auditable Assets table is not installed.');
        }
    }

    private static function getValueLabel(?bool $value): string
    {
        if ($value === null) {
            return 'Sin revisar';
        }

        return $value ? 'Sí, es auditable' : 'No, es personal o no auditable';
    }
}
