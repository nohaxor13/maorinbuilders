<?php
declare(strict_types=1);

function admin_records_escape($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function admin_records_csrf(): void {
    ?>
    <input type="hidden" name="csrf_token" value="<?= admin_records_escape(csrf_token()) ?>">
    <?php
}

function admin_records_post(string $page, callable $save, ?string $returnTo = null): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return;
    }
    try {
        csrf_verify();
        $_SESSION['admin_records_flash'][$page] = ['success', $save()];
        header('Location: ' . ($returnTo ?? $page), true, 303);
        exit;
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $_SESSION['admin_records_flash'][$page] = ['danger', 'Could not save the record. Check for duplicate or invalid values.'];
    } catch (RuntimeException $e) {
        $_SESSION['admin_records_flash'][$page] = ['danger', $e->getMessage()];
    }
    http_response_code(400);
}

function admin_records_flash(string $page): void {
    $flash = $_SESSION['admin_records_flash'][$page] ?? null;
    unset($_SESSION['admin_records_flash'][$page]);
    if ($flash) {
        ?>
        <div role="status" class="alert alert-<?= admin_records_escape($flash[0]) ?>"><?= admin_records_escape($flash[1]) ?></div>
        <?php
    }
}

function admin_records_field(string $name, string $label, $value = '', string $type = 'text', bool $required = false, array $options = []): void {
    ?>
    <label class="d-block">
        <span class="form-label"><?= admin_records_escape($label) ?></span>
        <?php if ($type === 'textarea'): ?>
            <textarea class="form-control" name="<?= $name ?>" rows="3" <?= $required ? 'required' : '' ?>><?= admin_records_escape($value) ?></textarea>
        <?php elseif ($type === 'select'): ?>
            <select class="form-select" name="<?= $name ?>" <?= $required ? 'required' : '' ?>>
                <?php foreach ($options as $key => $caption): ?>
                    <option value="<?= admin_records_escape($key) ?>" <?= (string)$key === (string)$value ? 'selected' : '' ?>><?= admin_records_escape($caption) ?></option>
                <?php endforeach; ?>
            </select>
        <?php else: ?>
            <input class="form-control" type="<?= $type ?>" name="<?= $name ?>" value="<?= admin_records_escape($value) ?>" <?= $required ? 'required' : '' ?> <?= $type === 'number' ? 'step="0.01"' : '' ?>>
        <?php endif; ?>
    </label>
    <?php
}

function admin_records_text(string $key, int $max, bool $required = false): string {
    $value = trim((string)($_POST[$key] ?? ''));
    if (($required && $value === '') || mb_strlen($value, 'UTF-8') > $max) {
        throw new RuntimeException('Check the ' . str_replace('_', ' ', $key) . ' field.');
    }
    return $value;
}

function admin_records_store_upload(array $file, string $directory, string $suffix = ''): string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Choose a file that can be uploaded.');
    }
    if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
        throw new RuntimeException('The upload directory is unavailable.');
    }
    $name = bin2hex(random_bytes(16)) . $suffix;
    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $name)) {
        throw new RuntimeException('Could not store the uploaded file.');
    }
    return $name;
}

function admin_records_remove_upload(string $directory, string $name): void {
    if ($name !== '' && $name === basename($name) && $name !== '.' && $name !== '..') {
        $path = $directory . '/' . $name;
        if (is_file($path) && !@unlink($path)) {
            error_log('Could not remove admin upload: ' . $path);
        }
    }
}
