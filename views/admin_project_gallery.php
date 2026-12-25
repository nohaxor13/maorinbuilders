<?php if (!$gallery): ?>
  <div class="text-muted small">No gallery uploads yet.</div>
<?php endif; ?>
<?php foreach ($gallery as $image): ?>
  <?php $url = admin_catalog_escape(admin_project_media_url($image['path'])); ?>
  <div class="border rounded-3 p-2 bg-light d-flex flex-column gap-2" style="width: 140px;">
    <a href="<?= $url ?>" target="_blank" rel="noopener">
      <img src="<?= $url ?>" alt="Project gallery image" loading="lazy" class="img-fluid rounded"
           style="height:90px; object-fit:cover; width:100%;">
    </a>
    <?php if (isset($image['id'])): ?>
      <div class="small text-muted text-truncate"><?= admin_catalog_escape($image['created_at']) ?></div>
      <form method="post" action="<?= admin_catalog_escape(admin_catalog_url()) ?>"
            onsubmit="return confirm('Delete this gallery image?')">
        <input type="hidden" name="csrf_token" value="<?= admin_catalog_escape(csrf_token()) ?>">
        <input type="hidden" name="action" value="delete_project_media">
        <input type="hidden" name="project_id" value="<?= $projectId ?>">
        <input type="hidden" name="media_id" value="<?= (int)$image['id'] ?>">
        <button class="btn btn-sm btn-outline-danger w-100">Delete</button>
      </form>
    <?php endif; ?>
  </div>
<?php endforeach; ?>

