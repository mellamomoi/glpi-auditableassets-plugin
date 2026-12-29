<?php

require_once dirname(__DIR__, 3) . '/inc/includes.php';
require_once dirname(__DIR__) . '/inc/asset.class.php';

$qualityOverview = PluginAuditableassetsAsset::getQualityOverview();
$title = 'Calidad de activos';

Html::header($title, '', 'assets', PluginAuditableassetsAsset::class);

echo '<div class="container-fluid">';
echo '<h1>' . htmlescape($title) . '</h1>';
echo '<p class="text-secondary">Un activo puede aparecer en más de una categoría; cada indicador cuenta un problema distinto.</p>';

$metrics = [
    'Pendientes de clasificación' => $qualityOverview['pending'],
    'Sin usuario asignado'        => $qualityOverview['unassigned'],
    'Datos incompletos'           => $qualityOverview['incomplete'],
];

echo '<div class="row row-cards mb-4">';
foreach ($metrics as $label => $assets) {
    echo '<div class="col-sm-6 col-xl-4">';
    echo '<div class="card"><div class="card-body">';
    echo '<div class="subheader">' . htmlescape($label) . '</div>';
    echo '<div class="h1 mb-0">' . count($assets) . '</div>';
    echo '</div></div></div>';
}
echo '</div>';

$renderAssetTable = static function (string $heading, array $assets, bool $showMissingFields = false): void {
    echo '<section class="mb-4">';
    echo '<h2 class="h3">' . htmlescape($heading) . '</h2>';

    if ($assets === []) {
        echo '<div class="alert alert-success" role="status">No hay activos en esta categoría.</div>';
        echo '</section>';
        return;
    }

    echo '<div class="table-responsive">';
    echo '<table class="table table-hover">';
    echo '<thead><tr>';
    echo '<th scope="col">Tipo</th>';
    echo '<th scope="col">Activo</th>';
    echo '<th scope="col">ID</th>';
    if ($showMissingFields) {
        echo '<th scope="col">Datos faltantes</th>';
    }
    echo '</tr></thead><tbody>';

    foreach ($assets as $asset) {
        echo '<tr>';
        echo '<td>' . htmlescape($asset['type_name']) . '</td>';
        echo '<td><a href="' . htmlescape($asset['url']) . '">'
            . htmlescape($asset['name']) . '</a></td>';
        echo '<td>' . $asset['id'] . '</td>';
        if ($showMissingFields) {
            echo '<td>' . htmlescape(implode(', ', $asset['missing_fields'])) . '</td>';
        }
        echo '</tr>';
    }

    echo '</tbody></table></div></section>';
};

$renderAssetTable('Pendientes de clasificación', $qualityOverview['pending']);
$renderAssetTable('Sin usuario asignado', $qualityOverview['unassigned']);
$renderAssetTable('Datos incompletos', $qualityOverview['incomplete'], true);

echo '</div>';
Html::footer();
