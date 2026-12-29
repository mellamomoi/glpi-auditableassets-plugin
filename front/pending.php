<?php

require_once dirname(__DIR__, 3) . '/inc/includes.php';
require_once dirname(__DIR__) . '/inc/asset.class.php';

$qualityOverview = PluginAuditableassetsAsset::getQualityOverview();
$title = 'Calidad de activos';
$category = $_GET['category'] ?? 'all';
if (!is_string($category) || !in_array($category, ['all', 'pending', 'unassigned', 'incomplete'], true)) {
    throw new BadRequestHttpException('Filtro de calidad no válido.');
}

Html::header($title, '', 'assets', PluginAuditableassetsAsset::class);

echo '<div class="container-fluid">';
echo '<h1>' . htmlescape($title) . '</h1>';
echo '<p class="text-secondary">Un activo puede aparecer en más de una categoría; cada indicador cuenta un problema distinto.</p>';

$categories = [
    'pending' => [
        'label'             => 'Pendientes de clasificación',
        'assets'            => $qualityOverview['pending'],
        'show_missing_data' => false,
    ],
    'unassigned' => [
        'label'             => 'Sin usuario asignado',
        'assets'            => $qualityOverview['unassigned'],
        'show_missing_data' => false,
    ],
    'incomplete' => [
        'label'             => 'Datos incompletos',
        'assets'            => $qualityOverview['incomplete'],
        'show_missing_data' => true,
    ],
];

echo '<div class="row row-cards mb-4">';
foreach ($categories as $key => $details) {
    $isActive = $category === $key;
    echo '<div class="col-sm-6 col-xl-4">';
    echo '<a class="d-block h-100 text-reset text-decoration-none" href="?category=' . htmlescape($key) . '"';
    if ($isActive) {
        echo ' aria-current="page"';
    }
    echo '>';
    echo '<div class="card h-100' . ($isActive ? ' border-primary' : '') . '"><div class="card-body">';
    echo '<div class="subheader">' . htmlescape($details['label']) . '</div>';
    echo '<div class="h1 mb-0">' . count($details['assets']) . '</div>';
    echo '<span class="btn btn-outline-primary mt-3">Filtrar resultados</span>';
    echo '</div></div></a></div>';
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

if ($category !== 'all') {
    echo '<p><a class="btn btn-outline-secondary mb-3" href="?category=all">Mostrar todas las categorías</a></p>';
}

$visibleCategories = $category === 'all'
    ? $categories
    : [$category => $categories[$category]];
foreach ($visibleCategories as $details) {
    $renderAssetTable($details['label'], $details['assets'], $details['show_missing_data']);
}

echo '</div>';
Html::footer();
