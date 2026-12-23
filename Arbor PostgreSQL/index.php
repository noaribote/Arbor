<?php
declare(strict_types=1);

require __DIR__ . '/app/Core/Database.php';
require __DIR__ . '/app/Models/TreeModel.php';
require __DIR__ . '/app/Controllers/TreeController.php';
require __DIR__ . '/app/Controllers/PageController.php';

$route = $_GET['route'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];
$controller = new TreeController();

if ($route === 'api/tree' && $method === 'GET') {
    $controller->show();
    exit;
}

if ($route === 'api/tree' && $method === 'PUT') {
    $controller->save();
    exit;
}

if ($route === 'api/appearance' && $method === 'PUT') {
    $controller->saveAppearance();
    exit;
}

if ($route === 'api/trees' && $method === 'POST') {
    $controller->create();
    exit;
}

if ($route === 'api/tree/select' && $method === 'POST') {
    $controller->select();
    exit;
}

(new PageController())->index();
