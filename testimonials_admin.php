<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/helpers.php';
redirect_if_not_logged_in();
require_permission($pdo, 'manage_company_content');
require __DIR__ . '/includes/admin_records.php';
require_feature($pdo, 'company_content');

$pdo->exec(
  "CREATE TABLE IF NOT EXISTS website_testimonials (
     id INT AUTO_INCREMENT PRIMARY KEY,
     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
     client_name VARCHAR(160) NOT NULL,
     project_type VARCHAR(80) NULL,
     rating TINYINT NOT NULL DEFAULT 5,
     message TEXT NOT NULL,
     project_ref VARCHAR(160) NULL,
     is_approved TINYINT(1) NOT NULL DEFAULT 0
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

admin_records_post('testimonials_admin.php', function () use ($pdo): string {
  $action = $_POST['action'] ?? '';
  $id = (int)($_POST['id'] ?? 0);
  if ($id > 0 && $action === 'delete') {
    $pdo->prepare('DELETE FROM website_testimonials WHERE id=?')->execute([$id]);
    return 'Testimonial deleted.';
  }
  if ($id > 0 && in_array($action, ['approve', 'unpublish'], true)) {
    $pdo->prepare('UPDATE website_testimonials SET is_approved=? WHERE id=?')->execute([(int)($action === 'approve'), $id]);
    return 'Approval status updated.';
  }
  if ($action !== 'save') {
    throw new RuntimeException('Invalid testimonial action.');
  }
  $rating = (int)($_POST['rating'] ?? 0);
  if ($rating < 1 || $rating > 5) {
    throw new RuntimeException('Choose a rating from 1 to 5.');
  }
  $values = [
    admin_records_text('client_name', 160, true),
    admin_records_text('project_type', 80),
    $rating,
    admin_records_text('message', 16000, true),
    admin_records_text('project_ref', 160),
  ];
  if ($id > 0) {
    $pdo->prepare('UPDATE website_testimonials SET client_name=?, project_type=?, rating=?, message=?, project_ref=? WHERE id=?')->execute([...$values, $id]);
  } else {
    $pdo->prepare('INSERT INTO website_testimonials (client_name, project_type, rating, message, project_ref, is_approved) VALUES (?,?,?,?,?,0)')->execute($values);
  }
  return 'Testimonial saved.';
});

$edit = null;
if (isset($_GET['edit'])) {
  $st = $pdo->prepare('SELECT * FROM website_testimonials WHERE id=?');
  $st->execute([(int)$_GET['edit']]);
  $edit = $st->fetch() ?: null;
}
$pending = $pdo->query("SELECT * FROM website_testimonials WHERE is_approved=0 ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
$approved = $pdo->query("SELECT * FROM website_testimonials WHERE is_approved=1 ORDER BY created_at DESC, id DESC")->fetchAll(PDO::FETCH_ASSOC);

$title = "Testimonials Admin";
include __DIR__ . '/templates/header.php';
?>
<div class="container py-4">
  <h1 class="h3 mb-3">Testimonials</h1>

  <?php admin_records_flash('testimonials_admin.php'); ?>
  <div class="card mb-4">
    <div class="card-header fw-semibold"><?= $edit ? 'Edit testimonial' : 'Add new (pending approval)' ?></div>
    <div class="card-body">
      <form method="post" class="row g-3">
        <?php admin_records_csrf(); ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
        <div class="col-md-4">
          <label class="form-label">Client name</label>
          <input class="form-control" name="client_name" value="<?= admin_records_escape($edit['client_name'] ?? '') ?>" required>
        </div>
        <div class="col-md-4">
          <label class="form-label">Project type</label>
          <input class="form-control" name="project_type" value="<?= admin_records_escape($edit['project_type'] ?? '') ?>" placeholder="Residential / Commercial / Renovation...">
        </div>
        <div class="col-md-2">
          <label class="form-label">Rating</label>
          <select class="form-select" name="rating">
            <?php foreach (range(5, 1) as $rating): ?><option <?= $rating === (int)($edit['rating'] ?? 5) ? 'selected' : '' ?>><?= $rating ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label">Project ref</label>
          <input class="form-control" name="project_ref" value="<?= admin_records_escape($edit['project_ref'] ?? '') ?>" placeholder="optional">
        </div>
        <div class="col-12">
          <label class="form-label">Message</label>
          <textarea class="form-control" name="message" rows="3" required><?= admin_records_escape($edit['message'] ?? '') ?></textarea>
        </div>
        <div class="col-12">
          <button class="btn btn-primary" type="submit">Save</button>
          <?php if ($edit): ?><a class="btn btn-outline-secondary" href="testimonials_admin.php">Cancel</a><?php endif; ?>
          <a class="btn btn-outline-secondary" href="public/testimonials.php" target="_blank">View public page</a>
        </div>
      </form>
    </div>
  </div>

  <h2 id="pending" class="h5" style="scroll-margin-top: 5rem;">Pending</h2>
  <?php if (!$pending): ?>
    <div class="text-muted mb-4">No pending testimonials.</div>
  <?php else: ?>
    <div class="table-responsive mb-5">
      <table class="table table-striped align-middle">
        <thead><tr><th>Date</th><th>Client</th><th>Rating</th><th>Message</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($pending as $t): ?>
          <tr>
            <td class="text-muted small"><?= htmlspecialchars((string)$t['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars((string)$t['client_name'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= (int)$t['rating'] ?>/5</td>
            <td style="max-width:520px"><?= htmlspecialchars(mb_strimwidth((string)$t['message'],0,140,'…'), ENT_QUOTES, 'UTF-8') ?></td>
            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="?edit=<?= (int)$t['id'] ?>">Edit</a>
              <form method="post" class="d-inline">
                <?php admin_records_csrf(); ?>
                <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                <button class="btn btn-sm btn-success" name="action" value="approve">Approve</button>
              </form>
              <form method="post" class="d-inline" onsubmit="return confirm('Delete this testimonial?')">
                <?php admin_records_csrf(); ?>
                <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                <button class="btn btn-sm btn-danger" name="action" value="delete">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>

  <h2 class="h5">Approved</h2>
  <div class="table-responsive">
    <table class="table table-sm table-hover align-middle">
      <thead><tr><th>Date</th><th>Client</th><th>Rating</th><th>Project</th><th>Message</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
      <?php foreach ($approved as $t): ?>
        <tr>
          <td class="text-muted small"><?= htmlspecialchars((string)$t['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
          <td><?= htmlspecialchars((string)$t['client_name'], ENT_QUOTES, 'UTF-8') ?></td>
          <td><?= (int)$t['rating'] ?>/5</td>
          <td><?= htmlspecialchars((string)($t['project_ref'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
          <td style="max-width:620px"><?= htmlspecialchars(mb_strimwidth((string)$t['message'],0,160,'…'), ENT_QUOTES, 'UTF-8') ?></td>
          <td class="text-end">
            <a class="btn btn-sm btn-outline-primary" href="?edit=<?= (int)$t['id'] ?>">Edit</a>
            <form method="post" class="d-inline">
                <?php admin_records_csrf(); ?>
              <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
              <button class="btn btn-sm btn-outline-secondary" name="action" value="unpublish">Unpublish</button>
            </form>
            <form method="post" class="d-inline" onsubmit="return confirm('Delete this testimonial?')">
                <?php admin_records_csrf(); ?>
              <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
              <button class="btn btn-sm btn-outline-danger" name="action" value="delete">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/templates/footer.php'; ?>
