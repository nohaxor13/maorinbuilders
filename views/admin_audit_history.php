<section class="card admin-card mb-3" aria-labelledby="admin-audit-title">
  <h2 id="admin-audit-title" class="card-header bg-white fw-semibold fs-6 mb-0">Admin audit history</h2>
  <form method="get" action="admin.php#tab-activity" class="row g-2 align-items-end p-3">
    <?php foreach (admin_catalog_state() as $key => $value): ?>
      <?php if ($value !== '' && $value !== 1): ?>
        <input type="hidden" name="<?= admin_catalog_escape($key) ?>" value="<?= admin_catalog_escape((string)$value) ?>">
      <?php endif; ?>
    <?php endforeach; ?>
    <div class="col-md-4">
      <label class="form-label" for="audit_q">Search audit history</label>
      <input type="search" class="form-control" id="audit_q" name="audit_q"
             placeholder="Actor, subject, or change" value="<?= admin_catalog_escape($auditFilters['audit_q']) ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label" for="audit_type">Change type</label>
      <select class="form-select" id="audit_type" name="audit_type">
        <option value="">All changes</option>
        <?php foreach ($auditTypes as $key => $label): ?>
          <option value="<?= $key ?>" <?= $auditFilters['audit_type'] === $key ? 'selected' : '' ?>><?= $label ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-6 col-md">
      <label class="form-label" for="audit_from">From date</label>
      <input type="date" class="form-control" id="audit_from" name="audit_from" value="<?= $auditFilters['audit_from'] ?>">
    </div>
    <div class="col-6 col-md">
      <label class="form-label" for="audit_to">To date</label>
      <input type="date" class="form-control" id="audit_to" name="audit_to" value="<?= $auditFilters['audit_to'] ?>">
    </div>
    <div class="col-12 d-flex gap-2">
      <button class="btn btn-sm btn-outline-primary">Filter history</button>
      <?php if (array_filter($auditFilters)): ?>
        <a class="btn btn-sm btn-outline-secondary" href="<?= admin_catalog_escape(admin_audit_url([])) ?>">Clear filters</a>
      <?php endif; ?>
    </div>
  </form>
  <div class="table-responsive">
    <table class="table mb-0 align-middle">
      <thead><tr><th scope="col">Time</th><th scope="col">Changed by</th><th scope="col">Change</th><th scope="col">Details</th></tr></thead>
      <tbody>
        <?php if (!$auditHistory['rows']): ?>
          <tr><td colspan="4" class="text-center text-muted py-4"><?= array_filter($auditFilters) ? 'No matching audit entries.' : 'No admin changes recorded yet.' ?></td></tr>
        <?php endif; ?>
        <?php foreach ($auditHistory['rows'] as $entry): ?>
          <tr>
            <td class="text-nowrap"><?= admin_catalog_escape($entry['created_at']) ?></td>
            <td>
              <div><?= admin_catalog_escape($entry['actor_name']) ?></div>
              <div class="text-muted small"><?= admin_catalog_escape($entry['actor_email']) ?></div>
            </td>
            <td>
              <div class="fw-semibold"><?= admin_catalog_escape($auditTypes[$entry['event_type']] ?? $entry['event_type']) ?></div>
              <div><?= admin_catalog_escape($entry['subject']) ?></div>
            </td>
            <td class="text-break" style="white-space: pre-wrap;"><?= admin_catalog_escape($entry['details']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <nav class="d-flex flex-wrap gap-2 justify-content-between align-items-center p-3 border-top" aria-label="Audit pagination">
    <span class="small text-muted">Page <?= $auditHistory['page'] ?> of <?= $auditHistory['pages'] ?> · <?= $auditHistory['total'] ?> entries</span>
    <div class="d-flex gap-2">
      <?php if ($auditHistory['page'] > 1): ?>
        <a class="btn btn-sm btn-outline-secondary" href="<?= admin_catalog_escape(admin_audit_url($auditFilters, $auditHistory['page'] - 1)) ?>">Previous</a>
      <?php endif; ?>
      <?php if ($auditHistory['page'] < $auditHistory['pages']): ?>
        <a class="btn btn-sm btn-outline-secondary" href="<?= admin_catalog_escape(admin_audit_url($auditFilters, $auditHistory['page'] + 1)) ?>">Next</a>
      <?php endif; ?>
    </div>
  </nav>
</section>

