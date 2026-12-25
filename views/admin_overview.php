<section aria-labelledby="admin-attention-title" class="mb-4">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <h2 id="admin-attention-title" class="h4 fw-bold mb-0">Needs attention</h2>
    <a href="#tab-maintenance" class="admin-maintenance-link d-inline-flex align-items-center gap-2">
      <span class="admin-status-dot <?= $maintenanceEnabled ? 'is-on' : '' ?>" aria-hidden="true"></span>
      Maintenance <?= $maintenanceEnabled ? 'on' : 'off' ?>
    </a>
  </div>
  <div class="row g-3">
    <?php if ($featureFlags['inquiries']): ?>
      <div class="col-md-6">
        <a href="inquiries.php?status=new" class="admin-queue admin-card <?= $newInquiries ? 'is-pending' : '' ?>">
          <span class="admin-card-icon"><?= admin_icon('inbox') ?></span>
          <span class="admin-queue-count"><?= number_format($newInquiries) ?></span>
          <span class="flex-grow-1">
            <span class="d-block fw-semibold">New inquiries</span>
            <span class="d-block small text-body-secondary"><?= $newInquiries ? 'Review incoming requests' : 'No new requests' ?></span>
          </span>
          <?= admin_icon('arrow') ?>
        </a>
      </div>
    <?php endif; ?>
    <?php if ($featureFlags['company_content']): ?>
      <div class="col-md-6">
        <a href="testimonials_admin.php#pending" class="admin-queue admin-card <?= $testimonialsPending ? 'is-pending' : '' ?>">
          <span class="admin-card-icon amber"><?= admin_icon('quote') ?></span>
          <span class="admin-queue-count"><?= number_format($testimonialsPending) ?></span>
          <span class="flex-grow-1">
            <span class="d-block fw-semibold">Pending testimonials</span>
            <span class="d-block small text-body-secondary"><?= $testimonialsPending ? 'Review testimonials for approval' : 'Nothing awaiting approval' ?></span>
          </span>
          <?= admin_icon('arrow') ?>
        </a>
      </div>
    <?php endif; ?>
    <?php if (!$featureFlags['inquiries'] && !$featureFlags['company_content']): ?>
      <div class="col"><p class="admin-card p-3 mb-0 text-body-secondary">No review queues are enabled.</p></div>
    <?php endif; ?>
  </div>
</section>

<h2 class="h5 fw-bold mb-3">Quick actions</h2>
<div class="admin-card admin-quick-toolbar mb-4" role="group" aria-label="Quick actions">
  <div class="admin-quick-group" role="group" aria-label="Website">
    <span class="admin-card-icon admin-quick-category" role="img" tabindex="0" aria-label="Website"
          data-admin-action-tooltip="Website"><?= admin_icon('content') ?></span>
    <a class="btn btn-sm btn-primary admin-quick-icon" href="#tab-content" aria-label="Manage projects and services" data-admin-action-tooltip="Manage projects and services"><?= admin_icon('grid') ?></a>
    <?php if ($featureFlags['company_content']): ?>
      <a class="btn btn-sm btn-outline-secondary admin-quick-icon" href="admin_about.php" aria-label="Edit About page" data-admin-action-tooltip="Edit About page"><?= admin_icon('edit') ?></a>
      <a class="btn btn-sm btn-outline-secondary admin-quick-icon" href="project_updates_admin.php" aria-label="Project updates" data-admin-action-tooltip="Project updates"><?= admin_icon('activity') ?></a>
      <a class="btn btn-sm btn-outline-secondary admin-quick-icon" href="testimonials_admin.php" aria-label="All testimonials" data-admin-action-tooltip="All testimonials"><?= admin_icon('quote') ?></a>
    <?php endif; ?>
    <?php if ($featureFlags['inquiries']): ?>
      <a class="btn btn-sm btn-outline-secondary admin-quick-icon" href="inquiries.php" aria-label="All inquiries" data-admin-action-tooltip="All inquiries"><?= admin_icon('inbox') ?></a>
    <?php endif; ?>
  </div>
  <div class="admin-quick-group" role="group" aria-label="Staff and clients">
    <span class="admin-card-icon admin-quick-category" role="img" tabindex="0" aria-label="Staff and clients"
          data-admin-action-tooltip="Staff and clients"><?= admin_icon('staff') ?></span>
    <button class="btn btn-sm btn-outline-secondary admin-quick-icon" data-bs-toggle="modal" data-bs-target="#staffModal" data-mode="create" aria-label="Add staff" data-admin-action-tooltip="Add staff"><?= admin_icon('user-plus') ?></button>
    <a class="btn btn-sm btn-outline-secondary admin-quick-icon" href="#tab-staff" aria-label="Manage staff" data-admin-action-tooltip="Manage staff"><?= admin_icon('staff') ?></a>
    <?php if ($featureFlags['client_portal']): ?>
      <a class="btn btn-sm btn-outline-secondary admin-quick-icon" href="client_portal_admin.php" aria-label="Client portal" data-admin-action-tooltip="Client portal"><?= admin_icon('portal') ?></a>
    <?php endif; ?>
  </div>
  <div class="admin-quick-group" role="group" aria-label="Journal and database">
    <span class="admin-card-icon admin-quick-category" role="img" tabindex="0" aria-label="Journal and database"
          data-admin-action-tooltip="Journal and database"><?= admin_icon('database') ?></span>
    <button class="btn btn-sm btn-outline-secondary admin-quick-icon" type="button" data-bs-toggle="modal" data-bs-target="#journalEntryChoiceModal" aria-label="New journal entry" data-admin-action-tooltip="New journal entry"><?= admin_icon('file-plus') ?></button>
    <a class="btn btn-sm btn-outline-secondary admin-quick-icon" href="purchase_list.php" aria-label="Open journal" data-admin-action-tooltip="Open journal"><?= admin_icon('journal') ?></a>
    <a class="btn btn-sm btn-outline-secondary admin-quick-icon" href="journal_export.php" aria-label="Export journal" data-admin-action-tooltip="Export journal"><?= admin_icon('file-out') ?></a>
    <a class="btn btn-sm btn-outline-secondary admin-quick-icon" href="journal_import.php" aria-label="Import journal" data-admin-action-tooltip="Import journal"><?= admin_icon('file-in') ?></a>
    <a class="btn btn-sm btn-outline-secondary admin-quick-icon" href="database_export.php" aria-label="Download backup" data-admin-action-tooltip="Download backup"><?= admin_icon('database-down') ?></a>
    <a class="btn btn-sm btn-outline-secondary admin-quick-icon" href="database_import.php" aria-label="Import SQL" data-admin-action-tooltip="Import SQL"><?= admin_icon('database-up') ?></a>
  </div>
</div>

<div class="row g-3 mb-4">
  <?php if ($featureFlags['company_content']): ?>
    <div class="col-lg-6">
      <section class="card admin-card h-100">
        <div class="card-header bg-white d-flex align-items-center justify-content-between gap-2">
          <h2 class="h6 fw-bold mb-0">Recent project updates</h2>
          <a class="small" href="project_updates_admin.php">View updates</a>
        </div>
        <?php if (!$recentProjects): ?>
          <p class="text-body-secondary small p-3 mb-0">No project updates yet.</p>
        <?php else: ?>
          <ul class="list-group list-group-flush">
            <?php foreach ($recentProjects as $row): ?>
              <li class="list-group-item bg-transparent">
                <div class="fw-semibold text-break"><?= admin_catalog_escape($row['title']) ?></div>
                <div class="small text-body-secondary text-break"><?= admin_catalog_escape($row['project_id']) ?> · <?= admin_catalog_escape($row['created_at']) ?></div>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>
    </div>
  <?php endif; ?>
  <div class="<?= $featureFlags['company_content'] ? 'col-lg-6' : 'col' ?>">
    <section class="card admin-card h-100">
      <div class="card-header bg-white d-flex align-items-center justify-content-between gap-2">
        <h2 class="h6 fw-bold mb-0">Recent journal entries</h2>
        <a class="small" href="purchase_list.php">View journal</a>
      </div>
      <div class="table-responsive">
        <table class="table table-sm mb-0 align-middle">
          <thead><tr><th>Date</th><th>Supplier</th><th class="text-end">Total</th><th class="text-end">Cash</th></tr></thead>
          <tbody>
            <?php if (!$recentJournal): ?>
              <tr><td colspan="4" class="text-center text-body-secondary py-3">No entries yet.</td></tr>
            <?php else: ?>
              <?php foreach ($recentJournal as $row): ?>
                <tr>
                  <td><?= admin_catalog_escape($row['date']) ?></td>
                  <td class="text-break"><?= admin_catalog_escape($row['supplier']) ?></td>
                  <td class="text-end"><?= number_format((float)$row['total'], 2) ?></td>
                  <td class="text-end"><?= number_format((float)$row['cash'], 2) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>
</div>

<dl class="row g-2 mb-0" aria-label="Workspace totals">
  <?php foreach ($overviewTotals as $label => $count): ?>
    <div class="col-6 col-md-4 col-xl-2">
      <div class="admin-card p-3 h-100">
        <dt class="fw-normal small text-body-secondary"><?= admin_catalog_escape($label) ?></dt>
        <dd class="h5 fw-bold mb-0"><?= number_format($count) ?></dd>
      </div>
    </div>
  <?php endforeach; ?>
</dl>

