<?php
declare(strict_types=1);

function admin_catalog_state(): array {
  $state = [];
  foreach (['project', 'service'] as $key) {
    $query = $_GET[$key . '_q'] ?? '';
    $state[$key . '_q'] = is_string($query) ? trim($query) : '';
    $state[$key . '_page'] = max(1, filter_input(INPUT_GET, $key . '_page', FILTER_VALIDATE_INT) ?: 1);
  }
  return $state;
}

function admin_catalog_url(array $changes = []): string {
  $state = array_replace(admin_catalog_state(), $changes);
  $query = http_build_query(array_filter($state, static fn ($value) => $value !== '' && $value !== 1));
  return 'admin.php' . ($query !== '' ? '?' . $query : '') . '#tab-content';
}

function admin_catalog_escape(string $text): string {
  return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function admin_catalog_page(PDO $pdo, string $table, string $fields, array $searchFields, string $key): array {
  $state = admin_catalog_state();
  $query = $state[$key . '_q'];
  $where = '';
  $params = [];
  if ($query !== '') {
    $conditions = array_map(static fn ($field) => "$field LIKE ? ESCAPE '!'", $searchFields);
    $where = ' WHERE (' . implode(' OR ', $conditions) . ')';
    $params = array_fill(0, count($conditions), '%' . strtr($query, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%');
  }

  $count = $pdo->prepare("SELECT COUNT(*) FROM $table$where");
  $count->execute($params);
  $total = (int)$count->fetchColumn();
  $pageSize = 12;
  $pages = max(1, (int)ceil($total / $pageSize));
  $page = min($state[$key . '_page'], $pages);
  $offset = ($page - 1) * $pageSize;

  $stmt = $pdo->prepare("SELECT $fields FROM $table$where ORDER BY id DESC LIMIT $pageSize OFFSET $offset");
  $stmt->execute($params);
  return ['rows' => $stmt->fetchAll(), 'query' => $query, 'page' => $page, 'pages' => $pages, 'total' => $total];
}

function admin_catalog_search(string $key, string $query): void {
  $other = $key === 'project' ? 'service' : 'project';
  $state = admin_catalog_state();
  ?>
  <form method="get" action="admin.php#tab-content" class="d-flex flex-wrap flex-sm-nowrap gap-2 p-3">
    <input type="hidden" name="<?= $other ?>_q" value="<?= admin_catalog_escape($state[$other . '_q']) ?>">
    <input type="hidden" name="<?= $other ?>_page" value="<?= $state[$other . '_page'] ?>">
    <input type="search" name="<?= $key ?>_q" class="form-control form-control-sm"
           aria-label="Search <?= $key ?>s" placeholder="Search <?= $key ?>s" value="<?= admin_catalog_escape($query) ?>">
    <button class="btn btn-sm btn-outline-primary">Search</button>
    <?php if ($query !== ''): ?>
      <a class="btn btn-sm btn-outline-secondary"
         href="<?= admin_catalog_escape(admin_catalog_url([$key . '_q' => '', $key . '_page' => 1])) ?>">Clear</a>
    <?php endif; ?>
  </form>
  <?php
}

function admin_catalog_pagination(string $key, array $result): void {
  $page = $result['page'];
  $pages = $result['pages'];
  ?>
  <nav class="d-flex flex-wrap gap-2 justify-content-between align-items-center p-3 border-top"
       aria-label="<?= ucfirst($key) ?> pagination">
    <span class="small text-muted">Page <?= $page ?> of <?= $pages ?> · <?= $result['total'] ?> <?= $key ?><?= $result['total'] === 1 ? '' : 's' ?></span>
    <div class="d-flex gap-2">
      <?php if ($page > 1): ?>
        <a class="btn btn-sm btn-outline-secondary" href="<?= admin_catalog_escape(admin_catalog_url([$key . '_page' => $page - 1])) ?>">Previous</a>
      <?php endif; ?>
      <?php if ($page < $pages): ?>
        <a class="btn btn-sm btn-outline-secondary" href="<?= admin_catalog_escape(admin_catalog_url([$key . '_page' => $page + 1])) ?>">Next</a>
      <?php endif; ?>
    </div>
  </nav>
  <?php
}

