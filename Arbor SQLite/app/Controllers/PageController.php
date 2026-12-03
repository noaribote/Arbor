<?php
declare(strict_types=1);

final class PageController
{
    public function index(): void
    {
        $model = new TreeModel();
        $tree = $model->getCurrent();
        $treeList = $model->getAll();
        $appearance = $model->getAppearance();
        $json = json_encode(
            [
                'tree' => $tree,
                'trees' => $treeList,
                'appearance' => $appearance,
            ],
            JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
        );

        require dirname(__DIR__) . '/Views/tree.php';
    }
}
