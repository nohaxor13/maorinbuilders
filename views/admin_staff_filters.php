<form method="get" action="admin.php#tab-staff" class="row g-2 align-items-end p-3">
  <?php foreach (admin_catalog_state() as $key => $value): ?>
    <?php if ($value !== '' && $value !== 1): ?>
      <input type="hidden" name="<?= admin_catalog_escape($key) ?>" value="<?= admin_catalog_escape((string)$value) ?>">
    <?php endif; ?>
  <?php endforeach; ?>
  <div class="col-sm-6 col-lg-3">
    <label class="form-label" for="staff_q">Search staff</label>
    <input class="form-control" type="search" id="staff_q" name="staff_q" placeholder="Name or email"
           value="<?= admin_catalog_escape($staffFilters['staff_q']) ?>">
  </div>
  <div class="col-sm-6 col-lg-3">
    <label class="form-label" for="staff_role">Role</label>
    <select class="form-select" id="staff_role" name="staff_role">
      <option value="">All roles</option>
      <?php foreach ($staffDirectory['roles'] as $slug => $name): ?>
        <option value="<?= admin_catalog_escape((string)$slug) ?>" <?= $staffFilters['staff_role'] === (string)$slug ? 'selected' : '' ?>><?= admin_catalog_escape($name) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-sm-6 col-lg-3">
    <label class="form-label" for="staff_department">Department</label>
    <select class="form-select" id="staff_department" name="staff_department">
      <option value="">All departments</option>
      <option value="unset" <?= $staffFilters['staff_department'] === 'unset' ? 'selected' : '' ?>>No department</option>
      <?php $selectedDepartment = str_starts_with($staffFilters['staff_department'], 'dept:')
        ? substr($staffFilters['staff_department'], 5) : null; ?>
      <?php if ($selectedDepartment !== null && !in_array($selectedDepartment, $staffDirectory['departments'], true)): ?>
        <option value="<?= admin_catalog_escape($staffFilters['staff_department']) ?>" selected><?= admin_catalog_escape($selectedDepartment) ?></option>
      <?php endif; ?>
      <?php foreach ($staffDirectory['departments'] as $department): ?>
        <?php $value = 'dept:' . $department; ?>
        <option value="<?= admin_catalog_escape($value) ?>" <?= $staffFilters['staff_department'] === $value ? 'selected' : '' ?>><?= admin_catalog_escape($department) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-sm-6 col-lg-3 d-flex align-items-end gap-2">
    <div class="flex-grow-1 overflow-hidden">
      <label class="form-label" for="staff_access">Access status</label>
      <select class="form-select" id="staff_access" name="staff_access">
        <option value="">All statuses</option>
        <option value="active" <?= $staffFilters['staff_access'] === 'active' ? 'selected' : '' ?>>Active</option>
        <option value="deactivated" <?= $staffFilters['staff_access'] === 'deactivated' ? 'selected' : '' ?>>Deactivated</option>
      </select>
    </div>
    <div class="d-flex flex-shrink-0 gap-2">
      <?php if (array_filter($staffFilters, static fn ($value) => $value !== '')): ?>
        <a class="btn btn-outline-secondary" aria-label="Clear filters"
           data-admin-action-tooltip="Clear filters"
           href="<?= admin_catalog_escape(admin_staff_url(array_fill_keys(array_keys($staffFilters), '') + ['staff_page' => 1])) ?>"><?= admin_icon('reset') ?></a>
      <?php endif; ?>
      <button type="submit" class="btn btn-outline-primary" aria-label="Apply filters"
              data-admin-action-tooltip="Apply filters"><?= admin_icon('filter') ?></button>
    </div>
  </div>
</form>

