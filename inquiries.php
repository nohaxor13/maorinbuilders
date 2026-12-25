<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/helpers.php';
redirect_if_not_logged_in();
require_permission($pdo, 'view_inquiries');
require __DIR__ . '/includes/admin_records.php';
require_feature($pdo, 'inquiries');

// Ensure table exists (so page doesn't crash on fresh installs)
$pdo->exec(
  "CREATE TABLE IF NOT EXISTS website_inquiries (
     id INT AUTO_INCREMENT PRIMARY KEY,
     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
     name VARCHAR(160) NOT NULL,
     phone VARCHAR(64) NULL,
     email VARCHAR(160) NULL,
     project_type VARCHAR(80) NULL,
     location VARCHAR(160) NULL,
     budget VARCHAR(80) NULL,
     message TEXT NOT NULL,
     status VARCHAR(32) NOT NULL DEFAULT 'new'
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

$canManage = current_user_is_admin($pdo);
$states = ['new' => 'New', 'contacted' => 'Contacted', 'closed' => 'Closed'];
$fields = [
  'name' => ['Name', 160, 'text', true],
  'phone' => ['Phone', 64, 'tel', false],
  'email' => ['Email', 160, 'email', false],
  'project_type' => ['Project type', 80, 'text', false],
  'location' => ['Location', 160, 'text', false],
  'budget' => ['Budget', 80, 'text', false],
  'message' => ['Message', 16000, 'textarea', true],
];
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
  require_admin($pdo);
}
admin_records_post('inquiries.php', function () use ($pdo, $fields, $states): string {
  $id = (int)($_POST['id'] ?? 0);
  $action = $_POST['action'] ?? '';
  if ($id > 0 && $action === 'delete') {
    $pdo->prepare('DELETE FROM website_inquiries WHERE id=?')->execute([$id]);
    return 'Inquiry deleted.';
  }
  if ($action !== 'save') {
    throw new RuntimeException('Invalid inquiry action.');
  }
  $values = [];
  foreach ($fields as $key => [$label, $max, $type, $required]) {
    $values[] = admin_records_text($key, $max, $required);
  }
  if ($values[2] !== '' && !filter_var($values[2], FILTER_VALIDATE_EMAIL)) {
    throw new RuntimeException('Enter a valid email address.');
  }
  $state = $_POST['state'] ?? '';
  if (!isset($states[$state])) {
    throw new RuntimeException('Choose an inquiry status.');
  }
  $values[] = $state;
  if ($id > 0) {
    $pdo->prepare('UPDATE website_inquiries SET name=?, phone=?, email=?, project_type=?, location=?, budget=?, message=?, status=? WHERE id=?')
        ->execute([...$values, $id]);
  } else {
    $pdo->prepare('INSERT INTO website_inquiries (name, phone, email, project_type, location, budget, message, status) VALUES (?,?,?,?,?,?,?,?)')
        ->execute($values);
  }
  return 'Inquiry saved.';
});

$edit = null;
if ($canManage && isset($_GET['edit'])) {
  $st = $pdo->prepare('SELECT * FROM website_inquiries WHERE id=?');
  $st->execute([(int)$_GET['edit']]);
  $edit = $st->fetch() ?: null;
}
$status = trim((string)($_GET['status'] ?? ''));
$filter = $status !== '' ? ['status' => $status] : [];
$before = max(0, (int)($_GET['before'] ?? 0));
$conditions = [];
$bind = [];
if ($status !== '') {
  $conditions[] = 'status = ?';
  $bind[] = $status;
}
if ($before > 0) {
  $conditions[] = 'id < ?';
  $bind[] = $before;
}
$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
$st = $pdo->prepare("SELECT * FROM website_inquiries $where ORDER BY id DESC LIMIT 51");
$st->execute($bind);
$rows = $st->fetchAll(PDO::FETCH_ASSOC);
$hasOlder = count($rows) > 50;
if ($hasOlder) {
  array_pop($rows);
}
include __DIR__ . '/templates/header.php';
?>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <div>
    <h3 class="mb-1">Website Inquiries</h3>
    <div class="text-muted">Leads submitted from <code>/public/contact.php</code></div>
  </div>
  <div class="btn-group">
    <a class="btn btn-outline-secondary btn-sm <?= $status===''?'active':'' ?>" href="inquiries.php">All</a>
    <a class="btn btn-outline-secondary btn-sm <?= $status==='new'?'active':'' ?>" href="inquiries.php?status=new">New</a>
    <a class="btn btn-outline-secondary btn-sm <?= $status==='contacted'?'active':'' ?>" href="inquiries.php?status=contacted">Contacted</a>
    <a class="btn btn-outline-secondary btn-sm <?= $status==='closed'?'active':'' ?>" href="inquiries.php?status=closed">Closed</a>
  </div>
</div>

<?php admin_records_flash('inquiries.php'); ?>
<?php if ($canManage): ?>
  <details class="card card-body mb-3" <?= $edit ? 'open' : '' ?>>
    <summary class="fw-semibold"><?= $edit ? 'Edit inquiry' : 'Add inquiry' ?></summary>
    <form method="post" class="row g-3 mt-1">
      <?php admin_records_csrf(); ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
      <?php foreach ($fields as $key => [$label, $max, $type, $required]): ?>
        <div class="<?= $type === 'textarea' ? 'col-12' : 'col-md-4' ?>">
          <?php admin_records_field($key, $label, $edit[$key] ?? '', $type, $required); ?>
        </div>
      <?php endforeach; ?>
      <div class="col-md-4"><?php admin_records_field('state', 'Status', $edit['status'] ?? 'new', 'select', true, $states); ?></div>
      <div class="col-12">
        <button class="btn btn-primary">Save inquiry</button>
        <?php if ($edit): ?><a class="btn btn-outline-secondary" href="inquiries.php">Cancel</a><?php endif; ?>
      </div>
    </form>
  </details>
<?php endif; ?>
<?php if (!$rows): ?>
  <div class="alert alert-info">No inquiries yet.</div>
<?php else: ?>
  <div class="table-responsive">
    <table class="table table-striped align-middle">
      <thead>
        <tr>
          <th>Date</th>
          <th>Name</th>
          <th>Contact</th>
          <th>Project</th>
          <th>Location</th>
          <th>Status</th>
          <th class="text-nowrap"></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><?= htmlspecialchars((string)$r['created_at']) ?></td>
            <td class="fw-semibold"><?= htmlspecialchars((string)$r['name']) ?></td>
            <td>
              <div><?= htmlspecialchars((string)($r['phone'] ?? '')) ?></div>
              <div class="text-muted small"><?= htmlspecialchars((string)($r['email'] ?? '')) ?></div>
            </td>
            <td>
              <div><?= htmlspecialchars((string)($r['project_type'] ?? '')) ?></div>
              <div class="text-muted small"><?= htmlspecialchars((string)($r['budget'] ?? '')) ?></div>
            </td>
            <td><?= htmlspecialchars((string)($r['location'] ?? '')) ?></td>
            <td><span class="badge bg-<?= ($r['status']==='new'?'primary':($r['status']==='contacted'?'warning':'secondary')) ?>"><?= htmlspecialchars((string)$r['status']) ?></span></td>
            <td>
              <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#msg<?= (int)$r['id'] ?>">View</button>
              <?php if ($canManage): ?>
                <a class="btn btn-sm btn-outline-secondary" href="?edit=<?= (int)$r['id'] ?>&amp;status=<?= urlencode($status) ?>">Edit</a>
                <form method="post" class="d-inline" onsubmit="return confirm('Delete this inquiry?')">
                  <?php admin_records_csrf(); ?>
                  <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                  <button class="btn btn-sm btn-outline-danger" name="action" value="delete">Delete</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
          <tr class="collapse" id="msg<?= (int)$r['id'] ?>">
            <td colspan="7">
              <div class="p-3 bg-light rounded">
                <div class="text-muted small mb-2">Message</div>
                <div style="white-space:pre-wrap"><?= htmlspecialchars((string)$r['message']) ?></div>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php if ($before > 0 || $hasOlder): ?>
  <nav class="d-flex gap-2" aria-label="Inquiry pages">
    <?php if ($before > 0): ?>
      <a class="btn btn-sm btn-outline-secondary" href="<?= admin_records_escape('inquiries.php?' . http_build_query($filter)) ?>">Newest inquiries</a>
    <?php endif; ?>
    <?php if ($hasOlder): ?>
      <a class="btn btn-sm btn-outline-secondary" href="<?= admin_records_escape('inquiries.php?' . http_build_query($filter + ['before' => end($rows)['id']])) ?>">Older inquiries</a>
    <?php endif; ?>
  </nav>
<?php endif; ?>
<?php include __DIR__ . '/templates/footer.php'; ?>
