<?php
declare(strict_types=1);

final class TreeModel
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::connection();
    }

    public function getCurrent(): array
    {
        $statement = $this->pdo->prepare(
            'SELECT trees.id, trees.title, trees.root_json, trees.settings_json, trees.updated_at
             FROM trees
             JOIN app_settings ON app_settings.setting_key = :setting_key
             WHERE trees.id = CAST(app_settings.setting_value AS INTEGER)'
        );
        $statement->execute(['setting_key' => 'current_tree_id']);
        $row = $statement->fetch();

        if (!$row) {
            return $this->create('Mon arbre interactif');
        }

        return $this->formatRow($row);
    }

    public function getAll(): array
    {
        $statement = $this->pdo->prepare('SELECT id, title FROM trees ORDER BY id');
        $statement->execute();

        return $statement->fetchAll();
    }

    public function getAppearance(): array
    {
        $statement = $this->pdo->prepare(
            'SELECT setting_value FROM app_settings WHERE setting_key = :key'
        );
        $statement->execute(['key' => 'global_appearance']);
        $appearance = json_decode((string) $statement->fetchColumn(), true);

        return is_array($appearance) ? $appearance : $this->defaultAppearance();
    }

    public function saveAppearance(array $appearance): array
    {
        $theme = $appearance['theme'] ?? 'light';
        $allowedThemes = ['light', 'dark', 'vintage', 'custom'];

        if (!in_array($theme, $allowedThemes, true)) {
            throw new InvalidArgumentException('Le thème sélectionné est invalide.');
        }

        $settings = [
            'theme' => $theme,
            'customBg' => $this->normalizeColor($appearance['customBg'] ?? '#f4f8f6'),
            'customBorder' => $this->normalizeColor($appearance['customBorder'] ?? '#53a18d'),
        ];

        $statement = $this->pdo->prepare(
            'INSERT INTO app_settings (setting_key, setting_value)
             VALUES (:key, :value)
             ON CONFLICT(setting_key) DO UPDATE SET setting_value = excluded.setting_value'
        );
        $statement->execute([
            'key' => 'global_appearance',
            'value' => json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);

        return $settings;
    }

    public function select(int $id): array
    {
        $statement = $this->pdo->prepare('SELECT id FROM trees WHERE id = :id');
        $statement->execute(['id' => $id]);

        if (!$statement->fetch()) {
            throw new InvalidArgumentException('Ce tableau n’existe pas.');
        }

        $statement = $this->pdo->prepare(
            'INSERT INTO app_settings (setting_key, setting_value)
             VALUES (:key, :value)
             ON CONFLICT(setting_key) DO UPDATE SET setting_value = excluded.setting_value'
        );
        $statement->execute(['key' => 'current_tree_id', 'value' => (string) $id]);

        return $this->getCurrent();
    }

    public function create(string $title = 'Nouvel arbre'): array
    {
        $title = trim($title) ?: 'Nouvel arbre';
        $root = [
            'id' => 'root-' . bin2hex(random_bytes(5)),
            'text' => $title,
            'hours' => '',
            'children' => [],
        ];
        $settings = [
            'theme' => 'light',
            'customBg' => '#f4f8f6',
            'customBorder' => '#53a18d',
        ];

        $statement = $this->pdo->prepare(
            'INSERT INTO trees (title, root_json, settings_json)
             VALUES (:title, :root, :settings) RETURNING id'
        );
        $statement->execute([
            'title' => $title,
            'root' => json_encode($root, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'settings' => json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);

        $id = (int) $statement->fetchColumn();
        $this->setCurrentId($id);

        return $this->getCurrent();
    }

    public function save(array $data): array
    {
        $treeId = (int) ($data['id'] ?? 0);
        $title = trim((string) ($data['title'] ?? 'Mon arbre interactif')) ?: 'Mon arbre interactif';
        $root = $data['root'] ?? null;

        if ($treeId < 1 || !$this->isValidNode($root)) {
            throw new InvalidArgumentException('Les données du tableau sont invalides.');
        }

        $statement = $this->pdo->prepare(
            'UPDATE trees
             SET title = :title, root_json = :root, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id'
        );
        $statement->execute([
            'title' => $title,
            'root' => json_encode($root, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'id' => $treeId,
        ]);

        return $this->getById($treeId);
    }

    private function getById(int $id): array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, title, root_json, settings_json, updated_at FROM trees WHERE id = :id'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        if (!$row) {
            throw new InvalidArgumentException('Ce tableau n’existe pas.');
        }

        return $this->formatRow($row);
    }

    private function setCurrentId(int $id): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO app_settings (setting_key, setting_value)
             VALUES (:key, :value)
             ON CONFLICT(setting_key) DO UPDATE SET setting_value = excluded.setting_value'
        );
        $statement->execute(['key' => 'current_tree_id', 'value' => (string) $id]);
    }

    private function formatRow(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'title' => $row['title'],
            'root' => json_decode($row['root_json'], true, 512, JSON_THROW_ON_ERROR),
            'settings' => json_decode($row['settings_json'], true, 512, JSON_THROW_ON_ERROR),
            'updatedAt' => $row['updated_at'],
        ];
    }

    private function isValidNode(mixed $node): bool
    {
        if (!is_array($node)
            || !isset($node['id'], $node['text'])
            || !is_array($node['children'] ?? null)
            || !is_string($node['text'])
        ) {
            return false;
        }

        foreach ($node['children'] as $child) {
            if (!$this->isValidNode($child)) {
                return false;
            }
        }

        return true;
    }

    private function defaultAppearance(): array
    {
        return [
            'theme' => 'light',
            'customBg' => '#f4f8f6',
            'customBorder' => '#53a18d',
        ];
    }

    private function normalizeColor(mixed $color): string
    {
        if (!is_string($color) || !preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            throw new InvalidArgumentException('Une couleur personnalisée est invalide.');
        }

        return strtolower($color);
    }
}
