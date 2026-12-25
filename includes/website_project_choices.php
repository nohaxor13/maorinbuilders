<?php
declare(strict_types=1);

function website_project_choices(PDO $pdo): array {
    ensure_content_catalog_tables($pdo);
    $projects = [];
    foreach (require __DIR__ . '/../public/data/projects.php' as $project) {
        $projects[$project['id']] = $project;
    }
    foreach ($pdo->query('SELECT slug, title, status, location, type FROM website_projects ORDER BY title') as $project) {
        $projects[$project['slug']] = ['id' => $project['slug']] + $project;
    }
    return $projects;
}

function ensure_website_project_updates(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS website_project_updates (
        id INT AUTO_INCREMENT PRIMARY KEY,
        project_id VARCHAR(64) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        title VARCHAR(160) NOT NULL,
        note TEXT NULL,
        photo_path VARCHAR(255) NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}