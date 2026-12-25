<aside class="admin-sidebar offcanvas-lg offcanvas-start" id="adminSidebar" tabindex="-1" aria-labelledby="admin-sidebar-title">
  <div class="admin-sidebar-top">
    <span class="admin-avatar" aria-hidden="true"><?= admin_catalog_escape(admin_initials($adminName)) ?></span>
    <div class="overflow-hidden">
      <div class="admin-side-name text-truncate"><?= admin_catalog_escape($adminName) ?></div>
      <div id="admin-sidebar-title" class="admin-side-caption">Administration</div>
    </div>
    <button class="btn-close d-lg-none ms-auto" type="button" data-bs-dismiss="offcanvas" data-bs-target="#adminSidebar" aria-label="Close navigation"></button>
  </div>
  <div class="admin-sidebar-body">
    <button type="button" class="admin-find mb-2" data-bs-toggle="modal" data-bs-target="#adminJumpModal">
      <?= admin_icon('search') ?><span>Find a section</span>
    </button>
    <div class="nav admin-tabs" id="adminTabs" role="tablist" aria-label="Admin sections" aria-orientation="vertical">
      <?php foreach ($adminSections as $key => [$label, $icon]): ?>
        <button class="nav-link<?= $key === 'overview' ? ' active' : '' ?>" id="admin-<?= $key ?>-tab" data-bs-toggle="tab"
                data-bs-target="#tab-<?= $key ?>" aria-controls="tab-<?= $key ?>" aria-selected="<?= $key === 'overview' ? 'true' : 'false' ?>"
                type="button" role="tab"><?= admin_icon($icon) ?><span><?= $label ?></span></button>
      <?php endforeach; ?>
    </div>
    <nav class="admin-sidebar-links" aria-label="Related tools">
      <div class="admin-side-caption mb-2">Workspace links</div>
      <a href="workspace.php#overview"><?= admin_icon('grid') ?>Workspace</a>
      <a href="purchase_list.php"><?= admin_icon('journal') ?>Purchase journal</a>
      <?php if ($featureFlags['inquiries']): ?><a href="inquiries.php"><?= admin_icon('inbox') ?>Inquiries</a><?php endif; ?>
    </nav>
  </div>
</aside>

