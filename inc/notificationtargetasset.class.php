<?php

class PluginAuditableassetsNotificationTargetAsset extends NotificationTarget
{
    public function getEvents(): array
    {
        return [
            PluginAuditableassetsAsset::REMINDER_EVENT => 'Recordatorio semanal de activos pendientes',
        ];
    }

    public function addDataForTemplate($event, $options = []): void
    {
        $pendingCount = $options['pending_count'] ?? null;
        if (!is_int($pendingCount) || $pendingCount < 0) {
            throw new InvalidArgumentException('Invalid pending asset count.');
        }

        $events = $this->getAllEvents();
        if (!isset($events[$event])) {
            throw new InvalidArgumentException('Invalid pending asset reminder event.');
        }

        $this->data['##auditableassets.pending_count##'] = $pendingCount;
        $this->data['##auditableassets.dashboard_url##'] = $this->formatURL(
            $options['additionnaloption']['usertype'] ?? NotificationTarget::GLPI_USER,
            'plugins/auditableassets/front/pending.php?category=pending'
        );

        $this->getTags();
        foreach ($this->tag_descriptions[NotificationTarget::TAG_LANGUAGE] as $tag => $values) {
            if (!isset($this->data[$tag])) {
                $this->data[$tag] = $values['label'];
            }
        }
    }

    public function getTags(): void
    {
        $this->addTagToList([
            'tag'   => 'auditableassets.pending_count',
            'label' => 'Cantidad de activos pendientes de clasificación',
            'value' => true,
        ]);
        $this->addTagToList([
            'tag'   => 'auditableassets.dashboard_url',
            'label' => 'Enlace al panel de activos pendientes',
            'value' => true,
        ]);
    }
}
