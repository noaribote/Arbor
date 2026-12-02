<?php
declare(strict_types=1);

final class TreeController
{
    private TreeModel $model;

    public function __construct()
    {
        $this->model = new TreeModel();
    }

    public function show(): void
    {
        $this->jsonResponse($this->model->getCurrent());
    }

    public function create(): void
    {
        $this->jsonResponse($this->model->create());
    }

    public function select(): void
    {
        try {
            $data = $this->readRequest();
            $tree = $this->model->select((int) ($data['id'] ?? 0));
            $this->jsonResponse($tree);
        } catch (Throwable $error) {
            $this->errorResponse($error);
        }
    }

    public function save(): void
    {
        try {
            $tree = $this->model->save($this->readRequest());
            $this->jsonResponse(['ok' => true, 'tree' => $tree]);
        } catch (Throwable $error) {
            $this->errorResponse($error);
        }
    }

    public function saveAppearance(): void
    {
        try {
            $appearance = $this->model->saveAppearance($this->readRequest());
            $this->jsonResponse(['ok' => true, 'appearance' => $appearance]);
        } catch (Throwable $error) {
            $this->errorResponse($error);
        }
    }

    private function readRequest(): array
    {
        $data = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);

        if (!is_array($data)) {
            throw new InvalidArgumentException('Le contenu envoyé est invalide.');
        }

        return $data;
    }

    private function jsonResponse(array $data): void
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    private function errorResponse(Throwable $error): void
    {
        http_response_code(400);
        $this->jsonResponse(['ok' => false, 'error' => $error->getMessage()]);
    }
}
