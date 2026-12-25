<?php
declare(strict_types=1);

function admin_overview_new_inquiries(PDO $pdo): int {
    try {
        return (int)$pdo->query("SELECT COUNT(*) FROM website_inquiries WHERE status = 'new'")->fetchColumn();
    } catch (PDOException $error) {
        // The inquiry page and public submission form create this table on first use.
        if (($error->errorInfo[0] ?? '') === '42S02' && (int)($error->errorInfo[1] ?? 0) === 1146) {
            return 0;
        }
        throw $error;
    }
}

