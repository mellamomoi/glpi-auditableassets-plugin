<?php

require_once dirname(__DIR__, 3) . '/inc/includes.php';
require_once dirname(__DIR__) . '/inc/asset.class.php';

$pendingAssets = PluginAuditableassetsAsset::getPendingAssets();
$title = 'Activos pendientes de clasificación';

Html::header($title, '', 'assets', PluginAuditableassetsAsset::class);

echo '<div class="container-fluid">';
echo '<h1>' . htmlescape($title) . '</h1>';
echo '<div class="alert alert-info" role="status">';
echo 'Activos pendientes: <strong>' . count($pendingAssets) . '</strong>';
echo '</div>';

if ($pendingAssets === []) {
    echo '<div class="alert alert-success" role="status">';
    echo 'No hay activos pendientes de clasificación que puedas consultar.';
    echo '</div>';
} else {
    echo '<div class="table-responsive">';
    echo '<table class="table table-hover">';
    echo '<thead><tr>';
    echo '<th scope="col">Tipo</th>';
    echo '<th scope="col">Activo</th>';
    echo '<th scope="col">ID</th>';
    echo '</tr></thead><tbody>';

    foreach ($pendingAssets as $asset) {
        echo '<tr>';
        echo '<td>' . htmlescape($asset['type_name']) . '</td>';
        echo '<td><a href="' . htmlescape($asset['url']) . '">'
            . htmlescape($asset['name']) . '</a></td>';
        echo '<td>' . $asset['id'] . '</td>';
        echo '</tr>';
    }

    echo '</tbody></table></div>';
}

echo '</div>';
Html::footer();
