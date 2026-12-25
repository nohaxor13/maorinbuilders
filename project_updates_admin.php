<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/includes/website_project_choices.php';
redirect_if_not_logged_in();
require_permission($pdo, 'manage_company_content');
require_feature($pdo, 'company_content');

ensure_website_project_updates($pdo);

require __DIR__ . '/includes/admin_records.php';

$projects = website_project_choices($pdo);
foreach ($pdo->query('SELECT DISTINCT project_id FROM website_project_updates ORDER BY project_id')->fetchAll(PDO::FETCH_COLUMN) as $key) {
  $projects[$key] ??= ['id' => $key, 'title' => $key];
}

$filterProject = (string)($_GET['project_id'] ?? array_key_first($projects) ?? '');
$page = 'project_updates_admin.php';
$projectUrl = $page . '?project_id=' . urlencode($filterProject);
$uploadDir = __DIR__ . '/storage/uploads/projects';
$photoPrefix = 'storage/uploads/projects/';

admin_records_post($page, function () use ($pdo, $projects, $filterProject, $uploadDir, $photoPrefix): string {
  $action = $_POST['action'] ?? '';
  $id = (int)($_POST['id'] ?? 0);
  if (!isset($projects[$filterProject]) || !in_array($action, ['save', 'delete'], true)) {
    throw new RuntimeException('Choose a project and a valid action.');
  }
  $newPhoto = '';
  $oldPhoto = '';
  $pdo->beginTransaction();
  try {
    if ($id > 0) {
      $st = $pdo->prepare('SELECT photo_path FROM website_project_updates WHERE id=? AND project_id=? FOR UPDATE');
      $st->execute([$id, $filterProject]);
      $row = $st->fetch();
      if (!$row) {
        throw new RuntimeException('Project update was not found.');
      }
      $oldPhoto = (string)$row['photo_path'];
    }
    $photo = $oldPhoto;
    if ($action === 'delete') {
      if ($id <= 0) {
        throw new RuntimeException('Choose an update to delete.');
      }
      $pdo->prepare('DELETE FROM website_project_updates WHERE id=?')->execute([$id]);
      $photo = '';
    } else {
      $title = admin_records_text('title', 160, true);
      $note = admin_records_text('note', 16000);
      $file = $_FILES['photo'] ?? [];
      if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $imageType = is_uploaded_file($file['tmp_name'] ?? '') ? (@getimagesize($file['tmp_name'])[2] ?? null) : null;
        $extensions = [IMAGETYPE_JPEG => '.jpg', IMAGETYPE_PNG => '.png', IMAGETYPE_WEBP => '.webp'];
        if (!isset($extensions[$imageType])) {
          throw new RuntimeException('Choose a JPEG, PNG, or WebP image.');
        }
        $newPhoto = admin_records_store_upload($file, $uploadDir, $extensions[$imageType]);
        $photo = $photoPrefix . $newPhoto;
      } elseif (isset($_POST['remove_photo'])) {
        $photo = '';
      }
      if ($id > 0) {
        $pdo->prepare('UPDATE website_project_updates SET title=?, note=?, photo_path=? WHERE id=?')->execute([$title, $note, $photo ?: null, $id]);
      } else {
        $pdo->prepare('INSERT INTO website_project_updates (project_id,title,note,photo_path) VALUES (?,?,?,?)')->execute([$filterProject, $title, $note, $photo ?: null]);
      }
    }
    $pdo->commit();
  } catch (Throwable $e) {
    if ($pdo->inTransaction()) {
      $pdo->rollBack();
    }
    admin_records_remove_upload($uploadDir, $newPhoto);
    throw $e;
  }
  if ($oldPhoto !== $photo && str_starts_with($oldPhoto, $photoPrefix)) {
    $st = $pdo->prepare('SELECT COUNT(*) FROM website_project_updates WHERE photo_path=?');
    $st->execute([$oldPhoto]);
    if (!$st->fetchColumn()) {
      admin_records_remove_upload($uploadDir, substr($oldPhoto, strlen($photoPrefix)));
    }
  }
  return $action === 'delete' ? 'Project update deleted.' : 'Project update saved.';
}, $projectUrl);

$edit = null;
if (isset($_GET['edit'])) {
  $st = $pdo->prepare('SELECT * FROM website_project_updates WHERE project_id=? AND id=?');
  $st->execute([$filterProject, (int)$_GET['edit']]);
  $edit = $st->fetch() ?: null;
}
$st = $pdo->prepare("SELECT * FROM website_project_updates WHERE project_id=? ORDER BY created_at DESC");
$st->execute([$filterProject]);
$rows = $st->fetchAll(PDO::FETCH_ASSOC);

$title = "Project Updates";
include __DIR__ . '/templates/header.php';
?>
<div class="container py-4">
  <h1 class="h3 mb-3">Project Progress Updates</h1>
  <?php admin_records_flash($page); ?>

  <form method="get" class="row g-2 align-items-end mb-4">
    <div class="col-md-6">
      <label class="form-label">Project</label>
      <select class="form-select" name="project_id" onchange="this.form.submit()">
        <?php foreach ($projects as $p): ?>
          <option value="<?= htmlspecialchars((string)$p['id'], ENT_QUOTES, 'UTF-8') ?>" <?= ($filterProject===$p['id']?'selected':'') ?>>
            <?= htmlspecialchars((string)$p['title'], ENT_QUOTES, 'UTF-8') ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-6 text-md-end">
      <a class="btn btn-outline-secondary" target="_blank" href="public/project_view.php?id=<?= urlencode($filterProject) ?>">View public</a>
    </div>
  </form>

  <div class="card mb-4">
    <div class="card-header fw-semibold"><?= $edit ? 'Edit update' : 'Add update' ?></div>
    <div class="card-body">
      <form method="post" enctype="multipart/form-data" class="row g-3">
        <?php admin_records_csrf(); ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">

        <div class="col-md-6">
          <label class="form-label">Title</label>
          <input class="form-control" name="title" value="<?= admin_records_escape($edit['title'] ?? '') ?>" placeholder="e.g. Slab pour completed" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Photo (optional)</label>
          <input class="form-control" type="file" name="photo" accept="image/jpeg,image/png,image/webp">
          <?php if (!empty($edit['photo_path'])): ?><label><input type="checkbox" name="remove_photo"> Remove current photo</label><?php endif; ?>
        </div>
        <div class="col-12">
          <label class="form-label">Note</label>
          <textarea class="form-control" name="note" rows="3"><?= admin_records_escape($edit['note'] ?? '') ?></textarea>
        </div>
        <div class="col-12">
          <button class="btn btn-primary" type="submit">Save update</button>
          <?php if ($edit): ?><a class="btn btn-outline-secondary" href="<?= admin_records_escape($projectUrl) ?>">Cancel</a><?php endif; ?>
        </div>
      </form>
    </div>
  </div>

  <h2 class="h5">Latest updates</h2>
  <?php if (!$rows): ?>
    <div class="text-muted">No updates yet for this project.</div>
  <?php else: ?>
    <div class="list-group">
      <?php foreach ($rows as $u): ?>
        <div class="list-group-item">
          <div class="d-flex justify-content-between gap-3">
            <div>
              <div class="fw-semibold"><?= htmlspecialchars((string)$u['title'], ENT_QUOTES, 'UTF-8') ?></div>
              <div class="text-muted small"><?= htmlspecialchars(date('F j, Y g:i A', strtotime((string)$u['created_at'])), ENT_QUOTES, 'UTF-8') ?></div>
            </div>
            <form method="post" action="<?= admin_records_escape($projectUrl) ?>" onsubmit="return confirm('Delete this update?')">
              <?php admin_records_csrf(); ?>
              <a class="btn btn-sm btn-outline-primary" href="<?= admin_records_escape($projectUrl) ?>&amp;edit=<?= (int)$u['id'] ?>">Edit</a>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">

              <button class="btn btn-sm btn-danger">Delete</button>
            </form>
          </div>
          <?php if (!empty($u['photo_path'])): ?>
            <div class="mt-3">
              <img src="<?= htmlspecialchars($u['photo_path'], ENT_QUOTES, 'UTF-8') ?>" class="img-fluid rounded" style="max-height:360px;object-fit:cover" alt="">
            </div>
          <?php endif; ?>
          <?php if (!empty($u['note'])): ?>
            <div class="mt-2"><?= nl2br(htmlspecialchars((string)$u['note'], ENT_QUOTES, 'UTF-8')) ?></div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/templates/footer.php'; ?>
