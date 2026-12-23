<?php

include('../../../inc/includes.php');

Session::checkLoginUser();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['save'])) {
    throw new BadRequestHttpException('Solicitud no válida.');
}

Session::checkCSRF($_POST);

$itemtype = (string) ($_POST['itemtype'] ?? '');
$itemsId = (int) ($_POST['items_id'] ?? 0);
$value = $_POST['is_auditable'] ?? null;

if (!in_array($itemtype, PluginAuditableassetsAsset::getSupportedTypes(), true)) {
    throw new BadRequestHttpException('Tipo de activo no válido.');
}

if (!is_string($value) || !in_array($value, ['', '0', '1'], true)) {
    throw new BadRequestHttpException('Valor de auditoría no válido.');
}

$item = new $itemtype();
if (!$item->getFromDB($itemsId)) {
    throw new NotFoundHttpException('Activo no encontrado.');
}

if (!$item->canUpdateItem()) {
    throw new AccessDeniedHttpException('No tienes permisos para modificar este activo.');
}

$isAuditable = $value === '' ? null : $value === '1';
if (!PluginAuditableassetsAsset::saveValue($itemtype, $itemsId, $isAuditable)) {
    throw new RuntimeException('No se pudo guardar la clasificación del activo.');
}

Session::addMessageAfterRedirect('Clasificación de auditoría actualizada.');
Html::redirect(
    $itemtype::getFormURLWithID($itemsId)
    . '&forcetab='
    . rawurlencode(PluginAuditableassetsAsset::class . '$1')
);
