<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/includes/admin_records.php';
require __DIR__ . '/includes/website_project_choices.php';
redirect_if_not_logged_in();
require_permission($pdo, 'manage_client_portal');
require_feature($pdo, 'client_portal');
ensure_client_portal_tables($pdo);

$page = 'client_portal_admin.php';
$uploadDir = __DIR__ . '/storage/uploads/project_files';
$sections = ['clients' => 'Clients', 'access' => 'Project access', 'status' => 'Project status', 'payments' => 'Payments', 'files' => 'Files'];
$section = (string)($_GET['section'] ?? 'clients');
if (!isset($sections[$section])) {
    $section = 'clients';
}
$sectionUrl = $page . '?section=' . $section;
$projects = ['' => 'Select project'];
foreach (website_project_choices($pdo) as $key => $project) {
    $projects[$key] = $project['title'] . ' (' . $key . ')';
}
$clients = ['' => 'Select client'];
foreach ($pdo->query('SELECT id,name,email FROM website_clients ORDER BY name, id') as $client) {
    $clients[$client['id']] = $client['name'] . ' • ' . $client['email'];
}

$projectField = ['Project', 'select', true, $projects];
$fieldsBySection = [
    'clients' => [
        'name' => ['Name', 'text', true],
        'email' => ['Email', 'email', true],
        'phone' => ['Phone', 'tel'],
    ],
    'access' => [
        'client_id' => ['Client', 'select', true, $clients],
        'project_id' => $projectField,
    ],
    'status' => [
        'project_id' => $projectField,
        'status_label' => ['Status', 'text', true],
        'progress_percent' => ['Progress % (0–100)', 'number', true],
        'start_date' => ['Start date', 'date'],
        'target_end_date' => ['Target end date', 'date'],
        'note' => ['Note', 'textarea'],
    ],
    'payments' => [
        'project_id' => $projectField,
        'label' => ['Milestone', 'text', true],
        'amount' => ['Amount', 'number', true],
        'status' => ['Status', 'select', true, ['pending' => 'Pending', 'paid' => 'Paid']],
        'due_date' => ['Due date', 'date'],
        'paid_at' => ['Paid date', 'date'],
        'note' => ['Note', 'text'],
    ],
    'files' => [
        'project_id' => $projectField,
        'kind' => ['Kind', 'text', true],
        'display_name' => ['Display name', 'text', true],
    ],
];
$defaults = ['status_label' => 'Ongoing', 'progress_percent' => '0', 'amount' => '0.00', 'status' => 'pending', 'kind' => 'Document'];
$addLabels = ['clients' => 'Add client', 'access' => 'Assign project access', 'status' => 'Set project status', 'payments' => 'Add payment', 'files' => 'Upload file'];
$tables = [
    'clients' => 'website_clients',
    'access' => 'website_client_projects',
    'status' => 'website_project_status',
    'payments' => 'website_project_payments',
    'files' => 'website_project_files',
];
$table = $tables[$section];
$fields = $fieldsBySection[$section];
$keyColumn = $section === 'status' ? 'project_id' : 'id';
$columns = implode(', ', array_unique([$keyColumn, ...array_keys($fields)]));

if ($section === 'files' && isset($_GET['download'])) {
    $st = $pdo->prepare('SELECT stored_name, display_name FROM website_project_files WHERE id=?');
    $st->execute([(int)$_GET['download']]);
    $file = $st->fetch();
    $path = $file ? $uploadDir . '/' . basename($file['stored_name']) : '';
    if (!$file || !is_file($path)) {
        http_response_code(404);
        exit('File not found.');
    }
    header('Content-Type: application/octet-stream');
    header('X-Content-Type-Options: nosniff');
    header("Content-Disposition: attachment; filename*=UTF-8''" . rawurlencode($file['display_name']));
    readfile($path);
    exit;
}

admin_records_post($page, function () use ($pdo, $section, $table, $keyColumn, $projects, $clients, $uploadDir): string {
    $action = $_POST['action'] ?? '';
    $id = trim((string)($_POST['id'] ?? ''));
    if ($id !== '' && $section !== 'status' && !ctype_digit($id)) {
        throw new RuntimeException('Invalid record ID.');
    }
    if (!in_array($action, ['save', 'delete'], true) || ($action === 'delete' && $id === '')) {
        throw new RuntimeException('Choose a record and a valid action.');
    }
    $storedName = '';
    $oldName = '';
    $pdo->beginTransaction();
    try {
        $record = null;
        if ($id !== '') {
            $st = $pdo->prepare("SELECT * FROM $table WHERE $keyColumn=? FOR UPDATE");
            $st->execute([$id]);
            $record = $st->fetch();
            if (!$record) {
                throw new RuntimeException('Record was not found.');
            }
            $oldName = (string)($record['stored_name'] ?? '');
        }

        if ($action === 'delete') {
            if ($section === 'clients') {
                $pdo->prepare('DELETE FROM website_client_projects WHERE client_id=?')->execute([$id]);
            }
            $pdo->prepare("DELETE FROM $table WHERE $keyColumn=?")->execute([$id]);
        } else {
            $values = [];
            if ($section !== 'clients') {
                $project = admin_records_text('project_id', 64, true);
                if (!isset($projects[$project]) && $project !== ($record['project_id'] ?? null)) {
                    throw new RuntimeException('Choose an existing project.');
                }
                $values['project_id'] = $project;
            }
            if ($section === 'clients') {
                $email = admin_records_text('email', 255, true);
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new RuntimeException('Enter a valid email address.');
                }
                $values = ['name' => admin_records_text('name', 255, true), 'email' => $email, 'phone' => admin_records_text('phone', 64)];
                $password = (string)($_POST['password'] ?? '');
                if ($password !== '' || !$record) {
                    if ($password === '' || strlen($password) > 72 || str_contains($password, chr(0))) {
                        throw new RuntimeException('Enter a password of 1–72 bytes.');
                    }
                    $values['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
                }
            } elseif ($section === 'access') {
                $clientId = (int)($_POST['client_id'] ?? 0);
                if (!$clientId || !isset($clients[$clientId])) {
                    throw new RuntimeException('Choose an existing client.');
                }
                $values['client_id'] = $clientId;
            } elseif ($section === 'status') {
                $progress = filter_var($_POST['progress_percent'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100]]);
                if ($progress === false) {
                    throw new RuntimeException('Enter a whole progress percentage from 0 to 100.');
                }
                if ($record && $project !== $record['project_id']) {
                    throw new RuntimeException('Project status belongs to the selected project.');
                }
                $values += [
                    'status_label' => admin_records_text('status_label', 64, true),
                    'progress_percent' => $progress,
                    'start_date' => admin_records_text('start_date', 10) ?: null,
                    'target_end_date' => admin_records_text('target_end_date', 10) ?: null,
                    'note' => admin_records_text('note', 16000),
                ];
            } elseif ($section === 'payments') {
                $amount = admin_records_text('amount', 14, true);
                $status = $_POST['status'] ?? '';
                if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $amount) || !in_array($status, ['paid', 'pending'], true)) {
                    throw new RuntimeException('Enter a valid payment amount and status.');
                }
                $values += [
                    'label' => admin_records_text('label', 160, true),
                    'amount' => $amount,
                    'status' => $status,
                    'due_date' => admin_records_text('due_date', 10) ?: null,
                    'paid_at' => admin_records_text('paid_at', 10) ?: null,
                    'note' => admin_records_text('note', 255),
                ];
            } else {
                $values += ['kind' => admin_records_text('kind', 64, true), 'display_name' => admin_records_text('display_name', 255, true)];
                $file = $_FILES['file'] ?? [];
                if (!$record || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    $storedName = admin_records_store_upload($file, $uploadDir);
                    $path = $uploadDir . '/' . $storedName;
                    $values += ['stored_name' => $storedName, 'mime' => mime_content_type($path) ?: null, 'size_bytes' => filesize($path)];
                }
            }

            // Table and column identifiers come from the fixed section definitions and assignments above.
            $names = array_keys($values);
            if ($record) {
                $assignments = implode(', ', array_map(static fn($name) => "$name=?", $names));
                $pdo->prepare("UPDATE $table SET $assignments WHERE $keyColumn=?")->execute([...array_values($values), $id]);
            } else {
                $namesSql = implode(', ', $names);
                $placeholders = implode(', ', array_fill(0, count($names), '?'));
                $onDuplicate = '';
                if ($section === 'status') {
                    $onDuplicate = ' ON DUPLICATE KEY UPDATE status_label=VALUES(status_label), progress_percent=VALUES(progress_percent), start_date=VALUES(start_date), target_end_date=VALUES(target_end_date), note=VALUES(note)';
                } elseif ($section === 'access') {
                    $onDuplicate = ' ON DUPLICATE KEY UPDATE id=id';
                }
                $pdo->prepare("INSERT INTO $table ($namesSql) VALUES ($placeholders)$onDuplicate")->execute(array_values($values));
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        admin_records_remove_upload($uploadDir, $storedName);
        throw $e;
    }

    if ($action === 'delete' || $storedName !== '') {
        admin_records_remove_upload($uploadDir, $oldName);
    }
    return $action === 'delete' ? 'Record removed.' : 'Record saved.';
}, $sectionUrl);

$rows = $pdo->query("SELECT $columns FROM $table ORDER BY $keyColumn DESC")->fetchAll();
$edit = null;
if (isset($_GET['edit'])) {
    $st = $pdo->prepare("SELECT $columns FROM $table WHERE $keyColumn=?");
    $st->execute([(string)$_GET['edit']]);
    $edit = $st->fetch() ?: null;
}
if ($edit && isset($fields['project_id']) && !isset($projects[$edit['project_id']])) {
    $fields['project_id'][3][$edit['project_id']] = $edit['project_id'];
}
$confirmations = [
    'clients' => 'Delete this client and revoke all their project access?',
    'access' => 'Revoke this client’s access to the project?',
    'status' => 'Remove the saved status for this project?',
    'payments' => 'Delete this payment schedule item?',
    'files' => 'Delete this project file?',
];
$deleteLabels = ['clients' => 'Delete', 'access' => 'Revoke', 'status' => 'Clear status', 'payments' => 'Delete', 'files' => 'Delete'];
$title = 'Client Portal Admin';
include __DIR__ . '/templates/header.php';
?>
<div class="container py-4">
    <h1 class="h3 mb-3">Client Portal Admin</h1>
    <nav class="nav nav-tabs mb-3" aria-label="Client portal records">
        <?php foreach ($sections as $key => $label): ?>
            <a class="nav-link <?= $section === $key ? 'active' : '' ?>" href="?section=<?= $key ?>"><?= admin_records_escape($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <?php admin_records_flash($page); ?>
    <div class="card mb-4">
        <div class="card-header fw-semibold"><?= $edit ? 'Edit record' : $addLabels[$section] ?></div>
        <div class="card-body">
            <form method="post" enctype="multipart/form-data" class="row g-3">
                <?php admin_records_csrf(); ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= admin_records_escape($edit[$keyColumn] ?? '') ?>">
                <?php foreach ($fields as $key => $field): ?>
                    <div class="<?= ($field[1] === 'textarea') ? 'col-12' : 'col-md-4' ?>">
                        <?php if ($edit && $section === 'status' && $key === 'project_id'): ?>
                            <div>Project</div>
                            <strong><?= admin_records_escape($projects[$edit[$key]] ?? $edit[$key]) ?></strong>
                            <input type="hidden" name="project_id" value="<?= admin_records_escape($edit[$key]) ?>">
                        <?php else: ?>
                            <?php admin_records_field($key, $field[0], $edit[$key] ?? $defaults[$key] ?? '', $field[1], $field[2] ?? false, $field[3] ?? []); ?>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <?php if ($section === 'clients'): ?>
                    <div class="col-md-4"><?php admin_records_field('password', $edit ? 'New password (optional)' : 'Temporary password', '', 'password', !$edit); ?></div>
                <?php elseif ($section === 'files'): ?>
                    <div class="col-md-4"><?php admin_records_field('file', $edit ? 'Replacement file (optional)' : 'File', '', 'file', !$edit); ?></div>
                <?php endif; ?>
                <div class="col-12">
                    <button class="btn btn-primary">Save</button>
                    <?php if ($edit): ?><a class="btn btn-outline-secondary" href="<?= $sectionUrl ?>">Cancel</a><?php endif; ?>
                </div>
            </form>
        </div>
    </div>
    <?php if (!$rows): ?>
        <p class="text-muted">No records yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead><tr>
                    <?php foreach ($fields as $field): ?><th scope="col"><?= admin_records_escape($field[0]) ?></th><?php endforeach; ?>
                    <th scope="col">Actions</th>
                </tr></thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <?php foreach ($fields as $key => $field): ?>
                            <td><?= admin_records_escape($field[3][$row[$key]] ?? $row[$key]) ?></td>
                        <?php endforeach; ?>
                        <td class="text-nowrap">
                            <a class="btn btn-sm btn-outline-primary" href="<?= $sectionUrl ?>&amp;edit=<?= urlencode((string)$row[$keyColumn]) ?>">Edit</a>
                            <?php if ($section === 'files'): ?>
                                <a class="btn btn-sm btn-outline-secondary" href="<?= $sectionUrl ?>&amp;download=<?= (int)$row['id'] ?>">Download</a>
                            <?php endif; ?>
                            <form method="post" class="d-inline" onsubmit="return confirm('<?= admin_records_escape($confirmations[$section]) ?>')">
                                <?php admin_records_csrf(); ?>
                                <input type="hidden" name="id" value="<?= admin_records_escape($row[$keyColumn]) ?>">
                                <button class="btn btn-sm btn-outline-danger" name="action" value="delete"><?= $deleteLabels[$section] ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/templates/footer.php'; ?>
