<div class="modal fade mb-admin-modal" id="adminJumpModal" tabindex="-1" aria-labelledby="admin-jump-title" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title" id="admin-jump-title">Find an admin section</h2>
        <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <input class="form-control mb-3" type="search" id="admin-jump-query" placeholder="Search sections" aria-label="Search sections">
        <div class="list-group" id="admin-jump-results">
          <?php foreach ($adminSections as $key => [$label, $icon]): ?>
            <a class="list-group-item list-group-item-action d-flex align-items-center gap-2" href="#tab-<?= $key ?>"><?= admin_icon($icon) ?> <span><?= $label ?></span></a>
          <?php endforeach; ?>
        </div>
        <p id="admin-jump-empty" class="text-body-secondary mb-0" role="status" hidden>No matching sections.</p>
      </div>
    </div>
  </div>
</div>

