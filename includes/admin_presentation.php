<?php
declare(strict_types=1);

function admin_icon(string $name): string {
  $paths = [
    'home' => 'M3 10l9-7 9 7v10H3z M9 20v-6h6v6',
    'content' => 'M4 5h16v14H4z M4 9h16 M8 7h.01 M11 7h.01',
    'staff' => 'M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2 M20 21v-2a4 4 0 0 0-3-4 M14 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0 M17 4a4 4 0 0 1 0 7',
    'shield' => 'M12 22s7-3 7-10V5l-7-3-7 3v7c0 7 7 10 7 10z M9 12l2 2 4-4',
    'activity' => 'M2 12h5l3-7 4 14 3-7h5',
    'sliders' => 'M4 7h7m4 0h5 M4 17h3m4 0h9 M11 4v6 M7 14v6',
    'settings' => 'M5 19l7-7a5 5 0 0 1 6-6l-3 3 2 2 3-3a5 5 0 0 1-6 6l-7 7z',
    'menu' => 'M4 6h16 M4 12h16 M4 18h16',
    'search' => 'M20 20l-5-5 M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0',
    'arrow' => 'M4 12h15m-6-6 6 6-6 6',
    'inbox' => 'M3 13l4-8h10l4 8v6H3z M3 13h5l1 3h6l1-3h5',
    'quote' => 'M4 5h16v11H9l-5 4z M8 9h2m4 0h2',
    'journal' => 'M6 3h14v18H6a2 2 0 0 1 0-4h14 M6 3a2 2 0 0 0-2 2v14 M8 8h8 M8 12h5',
    'database' => 'M20 6c0 2-3.6 3-8 3S4 8 4 6s3.6-3 8-3 8 1 8 3z M4 6v12c0 2 3.6 3 8 3s8-1 8-3V6 M4 12c0 2 3.6 3 8 3s8-1 8-3',
    'grid' => 'M4 4h6v6H4z M14 4h6v6h-6z M4 14h6v6H4z M14 14h6v6h-6z',
    'edit' => 'M12 20H4V4h12 M9 15l1-4 7-7 3 3-7 7z M16 5l3 3',
    'user-plus' => 'M15 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2 M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0 M19 8v8 M15 12h8',
    'portal' => 'M4 21h16 M7 21V3h10v18 M13 12h1',
    'file-plus' => 'M5 3h9l5 5v13H5z M14 3v5h5 M12 11v6 M9 14h6',
    'file-out' => 'M11 21H5V3h9l5 5v3 M14 3v5h5 M12 16h9m-3-3 3 3-3 3',
    'file-in' => 'M11 21H5V3h9l5 5v3 M14 3v5h5 M21 16h-9m3-3-3 3 3 3',
    'database-down' => 'M16 6c0 2-3 3-6 3S4 8 4 6s3-3 6-3 6 1 6 3z M4 6v12c0 2 3 3 6 3m6-15v4 M4 12c0 2 3 3 6 3 M17 12v8m-3-3 3 3 3-3',
    'database-up' => 'M16 6c0 2-3 3-6 3S4 8 4 6s3-3 6-3 6 1 6 3z M4 6v12c0 2 3 3 6 3m6-15v4 M4 12c0 2 3 3 6 3 M17 21v-8m-3 3 3-3 3 3',
    'filter' => 'M3 5h18l-7 8v5l-4 2v-7z',
    'reset' => 'M3 11a9 9 0 1 1 2 7 M3 5v6h6',
    'key' => 'M14 12a5 5 0 1 0-4-4l-7 7v5h5v-3h3z M17 7h.01',
    'lock' => 'M5 11h14v10H5z M8 11V7a4 4 0 0 1 8 0v4 M12 15v2',
    'check' => 'M5 12l4 4L19 6',
  ];
  return '<svg class="admin-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $paths[$name] . '"/></svg>';
}

function admin_initials(string $name): string {
  $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
  return $words ? mb_strtoupper(mb_substr($words[0], 0, 1) . (count($words) > 1 ? mb_substr(end($words), 0, 1) : '')) : 'A';
}

