<?php
declare(strict_types=1);

function ensure_admin_audit_table(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS admin_audit_log (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        actor_id INT NOT NULL,
        actor_name VARCHAR(255) NOT NULL,
        actor_email VARCHAR(255) NOT NULL,
        event_type VARCHAR(32) NOT NULL,
        subject VARCHAR(255) NOT NULL,
        details LONGTEXT NOT NULL,
        INDEX admin_audit_time (created_at, id),
        INDEX admin_audit_type_time (event_type, created_at, id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function admin_audit_types(): array {
    return [
        'role_permissions' => 'Role permissions',
        'feature_flags' => 'Feature toggles',
        'maintenance' => 'Maintenance',
    ];
}

function admin_audit_record(PDO $pdo, int $actorId, string $type, string $subject, array $changes): void {
    if (!$changes) {
        return;
    }

    $stmt = $pdo->prepare("INSERT INTO admin_audit_log (actor_id, actor_name, actor_email, event_type, subject, details)
                           SELECT id, name, email, ?, ?, ? FROM users WHERE id = ?");
    $stmt->execute([$type, $subject, implode("\n", $changes), $actorId]);
    if ($stmt->rowCount() !== 1) {
        throw new RuntimeException('The administrator could not be identified for the audit history.');
    }
}

function admin_audit_lock_settings(PDO $pdo, array $defaults): array {
    // Lock the persisted values before computing the changes for this save.
    $seed = $pdo->prepare("INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES (?, ?)");
    $select = $pdo->prepare("SELECT setting_value FROM site_settings WHERE setting_key = ? FOR UPDATE");
    $settings = [];
    foreach ($defaults as $key => $default) {
        $seed->execute([$key, $default]);
        $select->execute([$key]);
        $settings[$key] = (string)$select->fetchColumn();
    }
    return $settings;
}

function admin_audit_write_settings(PDO $pdo, array $settings): void {
    $update = $pdo->prepare("UPDATE site_settings SET setting_value = ? WHERE setting_key = ?");
    foreach ($settings as $key => $value) {
        $update->execute([$value, $key]);
    }
}

function admin_audit_role_permissions(PDO $pdo, string $slug): array {
    $stmt = $pdo->prepare("SELECT permission_key FROM role_permissions WHERE role_slug = ? ORDER BY permission_key");
    $stmt->execute([$slug]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function admin_audit_permission_changes(array $before, array $after): array {
    $changes = [];
    $catalog = permission_catalog();
    foreach (['Added' => array_diff($after, $before), 'Removed' => array_diff($before, $after)] as $verb => $keys) {
        foreach ($keys as $key) {
            $label = $catalog[$key] ?? $key;
            $changes[] = "$verb $label ($key)";
        }
    }
    return $changes;
}

function admin_audit_filters(): array {
    $filters = [];
    foreach (['audit_q', 'audit_type', 'audit_from', 'audit_to'] as $key) {
        $input = $_GET[$key] ?? '';
        $filters[$key] = is_string($input) ? trim($input) : '';
    }
    if (!isset(admin_audit_types()[$filters['audit_type']])) {
        $filters['audit_type'] = '';
    }
    foreach (['audit_from', 'audit_to'] as $key) {
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/D', $filters[$key])
            ? DateTimeImmutable::createFromFormat('!Y-m-d', $filters[$key]) : false;
        if (!$date || $date->format('Y-m-d') !== $filters[$key] || $filters[$key] < '1000-01-01') {
            $filters[$key] = '';
        }
    }
    return $filters;
}

function admin_audit_history(PDO $pdo, array $filters): array {
    $conditions = [];
    $params = [];
    if ($filters['audit_q'] !== '') {
        $conditions[] = "(actor_name LIKE ? ESCAPE '!' OR actor_email LIKE ? ESCAPE '!'
                          OR subject LIKE ? ESCAPE '!' OR details LIKE ? ESCAPE '!')";
        $term = '%' . strtr($filters['audit_q'], ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $params = array_fill(0, 4, $term);
    }
    if ($filters['audit_type'] !== '') {
        $conditions[] = 'event_type = ?';
        $params[] = $filters['audit_type'];
    }
    if ($filters['audit_from'] !== '') {
        $conditions[] = 'created_at >= ?';
        $params[] = $filters['audit_from'] . ' 00:00:00';
    }
    if ($filters['audit_to'] !== '') {
        $conditions[] = 'created_at <= ?';
        $params[] = $filters['audit_to'] . ' 23:59:59';
    }
    $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM admin_audit_log$where");
    $stmt->execute($params);
    $total = (int)$stmt->fetchColumn();
    $pageSize = 20;
    $pages = max(1, (int)ceil($total / $pageSize));
    $page = min($pages, max(1, filter_input(INPUT_GET, 'audit_page', FILTER_VALIDATE_INT) ?: 1));
    $offset = ($page - 1) * $pageSize;
    $stmt = $pdo->prepare("SELECT created_at, actor_name, actor_email, event_type, subject, details
                           FROM admin_audit_log$where
                           ORDER BY created_at DESC, id DESC LIMIT $pageSize OFFSET $offset");
    $stmt->execute($params);
    return ['rows' => $stmt->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => $pages];
}

function admin_audit_url(array $filters, int $page = 1): string {
    $params = array_filter(admin_catalog_state() + $filters + ['audit_page' => $page],
        static fn ($value) => $value !== '' && $value !== 1);
    return 'admin.php' . ($params ? '?' . http_build_query($params) : '') . '#tab-activity';
}

