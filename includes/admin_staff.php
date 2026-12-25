<?php
declare(strict_types=1);

function admin_staff_filters(): array {
  $filters = [];
  foreach (['staff_q', 'staff_role', 'staff_department', 'staff_access'] as $key) {
    $input = $_GET[$key] ?? '';
    $filters[$key] = is_string($input) ? trim($input) : '';
  }
  if (!in_array($filters['staff_access'], ['active', 'deactivated'], true)) {
    $filters['staff_access'] = '';
  }
  if ($filters['staff_department'] !== 'unset' && !str_starts_with($filters['staff_department'], 'dept:')) {
    $filters['staff_department'] = '';
  }
  return $filters;
}

function admin_staff_url(array $changes = []): string {
  $state = admin_staff_filters() + ['staff_page' => max(1, filter_input(INPUT_GET, 'staff_page', FILTER_VALIDATE_INT) ?: 1)];
  $query = http_build_query(array_filter(array_replace($state, $changes) + admin_catalog_state(),
    static fn ($value) => $value !== '' && $value !== 1));
  return 'admin.php' . ($query !== '' ? '?' . $query : '') . '#tab-staff';
}

function admin_staff_directory(PDO $pdo, array $filters): array {
  $from = " FROM users u
    LEFT JOIN user_roles r ON r.user_id = u.id
    LEFT JOIN staff_profiles p ON p.user_id = u.id
    LEFT JOIN site_settings staff_access ON staff_access.setting_key = CONCAT('staff_disabled_', u.id)";
  $role = "COALESCE(r.role, 'staff')";
  $department = "NULLIF(TRIM(p.department), '')";
  $access = "COALESCE(staff_access.setting_value, '0')";
  $conditions = [];
  $params = [];
  if ($filters['staff_q'] !== '') {
    $term = '%' . strtr($filters['staff_q'], ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
    $conditions[] = "(u.name LIKE ? ESCAPE '!' OR u.email LIKE ? ESCAPE '!')";
    $params = [$term, $term];
  }
  if ($filters['staff_role'] !== '') {
    $conditions[] = "$role = ?";
    $params[] = $filters['staff_role'];
  }
  if ($filters['staff_department'] === 'unset') {
    $conditions[] = "$department IS NULL";
  } elseif ($filters['staff_department'] !== '') {
    $conditions[] = "$department = ?";
    $params[] = substr($filters['staff_department'], 5);
  }
  if ($filters['staff_access'] !== '') {
    $conditions[] = $filters['staff_access'] === 'deactivated' ? "$access = '1'" : "$access <> '1'";
  }
  $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
  $stmt = $pdo->prepare("SELECT COUNT(*)$from$where");
  $stmt->execute($params);
  $total = (int)$stmt->fetchColumn();
  $pageSize = 12;
  $pages = max(1, (int)ceil($total / $pageSize));
  $page = min($pages, max(1, filter_input(INPUT_GET, 'staff_page', FILTER_VALIDATE_INT) ?: 1));
  $offset = ($page - 1) * $pageSize;
  $stmt = $pdo->prepare("SELECT u.id, u.name, u.email, u.created_at, $role AS role,
    $access AS access_disabled, p.job_title, p.department, p.phone, p.address, p.bio,
    p.updated_at AS profile_updated_at
    $from$where ORDER BY u.created_at DESC, u.id DESC LIMIT $pageSize OFFSET $offset");
  $stmt->execute($params);

  return [
    'rows' => $stmt->fetchAll(),
    'total' => $total,
    'page' => $page,
    'pages' => $pages,
    'departments' => $pdo->query("SELECT DISTINCT $department AS department FROM staff_profiles p
                                  WHERE $department IS NOT NULL ORDER BY department")->fetchAll(PDO::FETCH_COLUMN),
    'roles' => $pdo->query("SELECT slug, name FROM roles
                            UNION ALL
                            SELECT DISTINCT ur.role, ur.role FROM user_roles ur
                            LEFT JOIN roles r ON r.slug = ur.role WHERE r.slug IS NULL
                            ORDER BY name, slug")->fetchAll(PDO::FETCH_KEY_PAIR),
  ];
}

