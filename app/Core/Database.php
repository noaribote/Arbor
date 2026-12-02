<?php
declare(strict_types=1);

final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $storageDirectory = dirname(__DIR__, 2) . '/storage';

        if (!is_dir($storageDirectory)) {
            mkdir($storageDirectory, 0775, true);
        }

        self::$pdo = new PDO('sqlite:' . $storageDirectory . '/trees.sqlite');
        self::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        self::$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        self::createTables();

        return self::$pdo;
    }

    private static function createTables(): void
    {
        $pdo = self::$pdo;

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS trees (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title TEXT NOT NULL,
                root_json TEXT NOT NULL,
                settings_json TEXT NOT NULL,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS app_settings (
                setting_key TEXT PRIMARY KEY,
                setting_value TEXT NOT NULL
            )'
        );

        self::migrateLegacyTree();
        self::migrateCurrentTreeSetting();
        self::createFirstTree();
        self::migrateGlobalAppearance();
    }

    private static function migrateLegacyTree(): void
    {
        $pdo = self::$pdo;
        $sql = $pdo->query("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = 'trees'")->fetchColumn();

        if (is_string($sql) && str_contains($sql, 'CHECK(id = 1)')) {
            $pdo->beginTransaction();
            $pdo->exec('ALTER TABLE trees RENAME TO trees_legacy');
            $pdo->exec(
                'CREATE TABLE trees (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    title TEXT NOT NULL,
                    root_json TEXT NOT NULL,
                    settings_json TEXT NOT NULL,
                    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
                )'
            );
            $pdo->exec(
                'INSERT INTO trees (title, root_json, settings_json, updated_at)
                 SELECT title, root_json, settings_json, updated_at FROM trees_legacy'
            );
            $pdo->exec('DROP TABLE trees_legacy');
            $pdo->commit();
        }
    }

    private static function migrateCurrentTreeSetting(): void
    {
        $pdo = self::$pdo;
        $setting = $pdo->prepare(
            'SELECT setting_value FROM app_settings WHERE setting_key = :key'
        );
        $setting->execute(['key' => 'current_tree_id']);

        if ($setting->fetchColumn() !== false) {
            return;
        }

        $firstTreeId = $pdo->query('SELECT id FROM trees ORDER BY id LIMIT 1')->fetchColumn();

        if ($firstTreeId === false) {
            return;
        }

        $setting = $pdo->prepare(
            'INSERT INTO app_settings (setting_key, setting_value) VALUES (:key, :value)'
        );
        $setting->execute(['key' => 'current_tree_id', 'value' => (string) $firstTreeId]);
    }

    private static function createFirstTree(): void
    {
        $pdo = self::$pdo;
        $count = (int) $pdo->query('SELECT COUNT(*) FROM trees')->fetchColumn();

        if ($count > 0) {
            return;
        }

        $root = [
            'id' => 'root',
            'text' => 'Mon arbre',
            'hours' => '',
            'children' => [
                [
                    'id' => 'n1',
                    'text' => 'Premier sujet',
                    'hours' => '',
                    'children' => [
                        ['id' => 'n2', 'text' => 'Une idée à développer', 'hours' => '', 'children' => []],
                        ['id' => 'n3', 'text' => 'Autre piste', 'hours' => '', 'children' => []],
                    ],
                ],
                ['id' => 'n4', 'text' => 'Deuxième sujet', 'hours' => '', 'children' => []],
                ['id' => 'n5', 'text' => 'À explorer', 'hours' => '', 'children' => []],
            ],
        ];

        $statement = $pdo->prepare(
            'INSERT INTO trees (title, root_json, settings_json) VALUES (:title, :root, :settings)'
        );
        $statement->execute([
            'title' => 'Mon arbre interactif',
            'root' => json_encode($root, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'settings' => json_encode([
                'theme' => 'light',
                'customBg' => '#f4f8f6',
                'customBorder' => '#53a18d',
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);

        $id = (int) $pdo->lastInsertId();
        $statement = $pdo->prepare(
            'INSERT INTO app_settings (setting_key, setting_value) VALUES (:key, :value)'
        );
        $statement->execute(['key' => 'current_tree_id', 'value' => (string) $id]);
    }

    private static function migrateGlobalAppearance(): void
    {
        $pdo = self::$pdo;
        $statement = $pdo->prepare(
            'SELECT setting_value FROM app_settings WHERE setting_key = :key'
        );
        $statement->execute(['key' => 'global_appearance']);

        if ($statement->fetchColumn() !== false) {
            return;
        }

        $appearance = [
            'theme' => 'light',
            'customBg' => '#f4f8f6',
            'customBorder' => '#53a18d',
        ];
        $treeSettings = $pdo->query(
            "SELECT trees.settings_json
             FROM trees
             JOIN app_settings ON app_settings.setting_key = 'current_tree_id'
             WHERE trees.id = app_settings.setting_value"
        )->fetchColumn();

        if ($treeSettings === false) {
            $treeSettings = $pdo->query(
                'SELECT settings_json FROM trees ORDER BY id LIMIT 1'
            )->fetchColumn();
        }

        if (is_string($treeSettings)) {
            $savedAppearance = json_decode($treeSettings, true);

            if (is_array($savedAppearance)) {
                $appearance = array_merge($appearance, $savedAppearance);
            }
        }

        $statement = $pdo->prepare(
            'INSERT INTO app_settings (setting_key, setting_value) VALUES (:key, :value)'
        );
        $statement->execute([
            'key' => 'global_appearance',
            'value' => json_encode($appearance, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);
    }
}
