<?php

class PluginAuditableassetsAsset extends CommonGLPI
{
    public const TABLE = 'glpi_plugin_auditableassets_assets';

    public const REMINDER_EVENT = 'pending_assets_reminder';
    private const REMINDER_TASK = 'PendingReminder';
    private const INPUT_FIELD = '_plugin_auditableassets_is_auditable';
    private const VALUE_UNREVIEWED = 'unreviewed';
    private const QUALITY_TEXT_FIELDS = [
        'name'   => 'Nombre',
        'serial' => 'Número de serie',
    ];
    private const QUALITY_ID_FIELDS = [
        'manufacturers_id' => 'Fabricante',
    ];

    public static function getTypeName($nb = 0): string
    {
        return 'Calidad de activos';
    }

    public static function getMenuContent(): array
    {
        return [
            'title' => self::getMenuName(),
            'page'  => '/plugins/auditableassets/front/pending.php',
            'icon'  => 'ti ti-list-check',
        ];
    }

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

    /**
     * @return array{
     *     pending: list<array{itemtype: string, type_name: string, id: int, name: string, url: string}>,
     *     unassigned: list<array{itemtype: string, type_name: string, id: int, name: string, url: string}>,
     *     incomplete: list<array{itemtype: string, type_name: string, id: int, name: string, url: string, missing_fields: list<string>}>
     * }
     */
    public static function getQualityOverview(): array
    {
        global $DB;

        self::assertTableExists();
        $overview = [
            'pending'    => [],
            'unassigned' => [],
            'incomplete' => [],
        ];

        foreach (self::getSupportedTypes() as $itemtype) {
            $table = $itemtype::getTable();
            if (!preg_match('/\A[a-zA-Z0-9_]+\z/', $table)) {
                throw new UnexpectedValueException('Invalid asset table name.');
            }

            $conditions = [
                [self::TABLE . '.is_auditable' => null],
            ];
            $hasAssignedUser = $DB->fieldExists($table, 'users_id');
            if ($hasAssignedUser) {
                $conditions[] = [$table . '.users_id' => 0];
                $conditions[] = [$table . '.users_id' => null];
            }

            $qualityFields = [];
            $qualityIdFields = [];
            foreach (self::QUALITY_TEXT_FIELDS as $field => $label) {
                if ($DB->fieldExists($table, $field)) {
                    $qualityFields[$field] = $label;
                    $conditions[] = [$table . '.' . $field => ''];
                    $conditions[] = [$table . '.' . $field => null];
                }
            }
            foreach (self::QUALITY_ID_FIELDS as $field => $label) {
                if ($DB->fieldExists($table, $field)) {
                    $qualityFields[$field] = $label;
                    $qualityIdFields[$field] = true;
                    $conditions[] = [$table . '.' . $field => 0];
                    $conditions[] = [$table . '.' . $field => null];
                }
            }
            $modelField = getForeignKeyFieldForItemType($itemtype . 'Model');
            if (is_string($modelField) && $modelField !== '' && $DB->fieldExists($table, $modelField)) {
                $qualityFields[$modelField] = 'Modelo';
                $qualityIdFields[$modelField] = true;
                $conditions[] = [$table . '.' . $modelField => 0];
                $conditions[] = [$table . '.' . $modelField => null];
            }

            $query = $DB->request([
                'SELECT' => [$table . '.*', self::TABLE . '.is_auditable'],
                'FROM'   => $table,
                'LEFT JOIN' => [
                    self::TABLE => [
                        'ON' => [
                            $table        => 'id',
                            self::TABLE   => 'items_id',
                            [
                                'AND' => [
                                    self::TABLE . '.itemtype' => $itemtype,
                                ],
                            ],
                        ],
                    ],
                ],
                'WHERE' => ['OR' => $conditions],
            ]);

            foreach ($query as $row) {
                $asset = new $itemtype();
                $asset->fields = $row;
                $itemsId = $asset->getID();
                if (!$asset->can($itemsId, READ)) {
                    continue;
                }

                if (self::isDeletedOrTemplate($asset)) {
                    continue;
                }

                $name = $asset->getField('name');
                $entry = [
                    'itemtype'  => $itemtype,
                    'type_name' => $itemtype::getTypeName(1),
                    'id'        => $itemsId,
                    'name'      => is_string($name) && $name !== ''
                        ? $name
                        : $itemtype::getTypeName(1) . ' #' . $itemsId,
                    'url'       => $itemtype::getFormURLWithID($itemsId),
                ];

                if ($row['is_auditable'] === null) {
                    $overview['pending'][] = $entry;
                }

                if ($hasAssignedUser) {
                    $userId = $asset->getField('users_id');
                    if ($userId !== NOT_AVAILABLE && ($userId === null || (int) $userId === 0)) {
                        $overview['unassigned'][] = $entry;
                    }
                }

                $missingFields = [];
                foreach ($qualityFields as $field => $label) {
                    $value = $asset->getField($field);
                    if (
                        $value !== NOT_AVAILABLE
                        && self::isMissingQualityValue($value, isset($qualityIdFields[$field]))
                    ) {
                        $missingFields[] = $label;
                    }
                }
                if ($missingFields !== []) {
                    $entry['missing_fields'] = $missingFields;
                    $overview['incomplete'][] = $entry;
                }
            }
        }

        foreach ($overview as &$assets) {
            usort(
                $assets,
                static fn(array $a, array $b): int => strnatcasecmp($a['type_name'] . $a['name'], $b['type_name'] . $b['name'])
            );
        }
        unset($assets);

        return $overview;
    }

    /**
     * @return list<array{itemtype: string, type_name: string, id: int, name: string, url: string}>
     */
    public static function getPendingAssets(): array
    {
        return self::getQualityOverview()['pending'];
    }

    public static function getPendingAssetCount(): int
    {
        global $DB;

        self::assertTableExists();
        $count = 0;

        foreach (self::getSupportedTypes() as $itemtype) {
            $table = $itemtype::getTable();
            if (!preg_match('/\A[a-zA-Z0-9_]+\z/', $table)) {
                throw new UnexpectedValueException('Invalid asset table name.');
            }

            $where = [
                self::TABLE . '.is_auditable' => null,
            ];
            foreach (['is_deleted', 'is_template'] as $field) {
                if ($DB->fieldExists($table, $field)) {
                    $where[$table . '.' . $field] = 0;
                }
            }

            $query = $DB->request([
                'SELECT' => [
                    new \Glpi\Database\QueryExpression('COUNT(' . $table . '.id) AS pending_count'),
                ],
                'FROM' => $table,
                'LEFT JOIN' => [
                    self::TABLE => [
                        'ON' => [
                            $table      => 'id',
                            self::TABLE => 'items_id',
                            [
                                'AND' => [
                                    self::TABLE . '.itemtype' => $itemtype,
                                ],
                            ],
                        ],
                    ],
                ],
                'WHERE' => $where,
            ]);

            foreach ($query as $row) {
                $count += (int) $row['pending_count'];
            }
        }

        return $count;
    }

    public static function cronPendingReminder(CronTask $task): int
    {
        global $CFG_GLPI;

        $pendingCount = self::getPendingAssetCount();
        if ($pendingCount === 0) {
            $task->log('No hay activos pendientes de clasificación.');
            return 0;
        }

        if (
            empty($CFG_GLPI['use_notifications'])
            || !Notification_NotificationTemplate::hasActiveMode()
        ) {
            $task->log('Las notificaciones por correo de GLPI no están activas.');
            return 0;
        }

        $hasActiveNotification = false;
        foreach (
            Notification::getNotificationsByEventAndType(self::REMINDER_EVENT, self::class, 0) as $_notification
        ) {
            $hasActiveNotification = true;
            break;
        }
        if (!$hasActiveNotification) {
            $task->log('No hay una notificación activa configurada para los activos pendientes.');
            return 0;
        }

        if (!NotificationEvent::raiseEvent(self::REMINDER_EVENT, new self(), [
            'entities_id'   => 0,
            'pending_count' => $pendingCount,
        ])) {
            $task->log('GLPI no pudo procesar la notificación de activos pendientes.');
            return 0;
        }

        $task->addVolume(1);
        $task->log(sprintf('Se generó el recordatorio para %d activos pendientes.', $pendingCount));
        return 1;
    }

    public static function showInItemForm(array $params): void
    {
        if (!isset($params['item']) || !($params['item'] instanceof CommonDBTM)) {
            return;
        }

        $item = $params['item'];
        $itemtype = $item->getType();
        global $CFG_GLPI;
        if (
            !in_array($itemtype, $CFG_GLPI['asset_types'] ?? [], true)
            || !in_array($itemtype, self::getSupportedTypes(), true)
        ) {
            return;
        }

        $itemsId = (int) $item->getID();
        if ($itemsId > 0 && !$item->can($itemsId, READ)) {
            return;
        }

        $isAuditable = $itemsId > 0 ? self::getValue($itemtype, $itemsId) : null;
        $selectedValue = self::getFormValue($item, $isAuditable);
        $canEdit = $itemsId > 0
            ? $item->can($itemsId, UPDATE)
            : ($item::canCreate() && $item->canCreateItem());

        echo '<div class="mb-3 text-center">';
        if ($isAuditable === null) {
            echo '<div class="alert alert-danger d-inline-block text-start auditableassets-unreviewed-alert" role="alert">';
            echo 'Por favor, indique si este activo pertenece a la empresa o no. GLPI no reconoce este activo hasta que se registre su clasificación.';
            echo '</div>';
        }

        if (!$canEdit) {
            echo '<span class="form-label d-block">Clasificación de auditoría</span>';
            echo '<span>' . htmlescape(self::getValueLabel($isAuditable)) . '</span>';
            echo '</div>';
            return;
        }

        $rand = mt_rand();
        $fieldId = Html::cleanId('dropdown_' . self::INPUT_FIELD . $rand);
        echo '<label class="form-label" for="' . htmlescape($fieldId) . '">Clasificación de auditoría</label>';
        echo '<div class="d-flex justify-content-center">';
        Dropdown::showFromArray(
            self::INPUT_FIELD,
            [
                self::VALUE_UNREVIEWED => 'Sin revisar',
                '1'                   => 'Sí, es auditable',
                '0'                   => 'No, es personal o no auditable',
            ],
            [
                'value'      => $selectedValue,
                'rand'       => $rand,
                'aria_label' => 'Clasificación de auditoría',
            ]
        );
        echo '</div>';
        echo '</div>';
    }

    public static function validateItemAdd(CommonDBTM $item): void
    {
        if (!array_key_exists(self::INPUT_FIELD, $item->input)) {
            return;
        }

        self::parseInputValue($item);
        if (!$item::canCreate() || !$item->canCreateItem()) {
            throw new AccessDeniedHttpException('No tienes permisos para clasificar este activo.');
        }
    }

    public static function saveItemAdd(CommonDBTM $item): void
    {
        self::saveInputValue($item);
    }

    public static function saveItemUpdate(CommonDBTM $item): void
    {
        if (!array_key_exists(self::INPUT_FIELD, $item->input)) {
            return;
        }

        if (!$item->can((int) $item->getID(), UPDATE)) {
            throw new AccessDeniedHttpException('No tienes permisos para modificar esta clasificación.');
        }

        self::saveInputValue($item);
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
            $DB->doQuery(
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

        $cronTask = new CronTask();
        if (
            !$cronTask->getFromDBbyName(self::class, self::REMINDER_TASK)
            && !CronTask::register(
                self::class,
                self::REMINDER_TASK,
                WEEK_TIMESTAMP,
                [
                    'state'   => CronTask::STATE_WAITING,
                    'comment' => 'Envía un recordatorio semanal de activos pendientes de clasificación.',
                ]
            )
        ) {
            return false;
        }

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

    private static function isDeletedOrTemplate(CommonDBTM $item): bool
    {
        foreach (['is_deleted', 'is_template'] as $field) {
            $value = $item->getField($field);
            if ($value !== NOT_AVAILABLE && (int) $value === 1) {
                return true;
            }
        }

        return false;
    }

    private static function isMissingQualityValue($value, bool $isId): bool
    {
        if ($value === null) {
            return true;
        }

        if ($isId) {
            return (int) $value === 0;
        }

        return (string) $value === '';
    }

    private static function getValueLabel(?bool $value): string
    {
        if ($value === null) {
            return 'Sin revisar';
        }

        return $value ? 'Sí, es auditable' : 'No, es personal o no auditable';
    }

    private static function getFormValue(CommonDBTM $item, ?bool $currentValue): string
    {
        if (array_key_exists(self::INPUT_FIELD, $item->input)) {
            $value = $item->input[self::INPUT_FIELD];
            if (
                (is_string($value) || is_int($value))
                && in_array((string) $value, [self::VALUE_UNREVIEWED, '0', '1'], true)
            ) {
                return (string) $value;
            }
        }

        if ($currentValue === null) {
            return self::VALUE_UNREVIEWED;
        }

        return $currentValue ? '1' : '0';
    }

    private static function parseInputValue(CommonDBTM $item): ?bool
    {
        $value = $item->input[self::INPUT_FIELD];
        if (
            (!is_string($value) && !is_int($value))
            || !in_array((string) $value, [self::VALUE_UNREVIEWED, '0', '1'], true)
        ) {
            throw new BadRequestHttpException('Valor de clasificación de auditoría no válido.');
        }

        if ((string) $value === self::VALUE_UNREVIEWED) {
            return null;
        }

        return (string) $value === '1';
    }

    private static function saveInputValue(CommonDBTM $item): void
    {
        if (!array_key_exists(self::INPUT_FIELD, $item->input)) {
            return;
        }

        $itemsId = (int) $item->getID();
        if ($itemsId <= 0) {
            throw new RuntimeException('No se pudo determinar el ID del activo para guardar su clasificación.');
        }

        if (!self::saveValue($item->getType(), $itemsId, self::parseInputValue($item))) {
            throw new RuntimeException('No se pudo guardar la clasificación del activo.');
        }
    }
}
