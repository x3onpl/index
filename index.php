<?php
// ============================================
//  AUTOMATYCZNE SKANOWANIE FOLDERÓW
// ============================================

// Wyłączenie cache na poziomie serwera
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Skanuj katalog htdocs
$baseDir = __DIR__;
$ignoreDirs = ['.', '..', 'dashboard', 'img', 'icons', 'fonts', 'vendor'];
// ^ Dodaj tu foldery które chcesz UKRYĆ

$projects = [];

foreach (scandir($baseDir) as $item) {
    $fullPath = $baseDir . DIRECTORY_SEPARATOR . $item;

    // Pomijaj pliki, ukryte foldery i ignorowane
    if (!is_dir($fullPath)) continue;
    if (in_array($item, $ignoreDirs)) continue;
    if (str_starts_with($item, '.')) continue;

    // Wykryj typy plików w folderze
    $tags = [];
    $files = scandir($fullPath);
    foreach ($files as $file) {
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if ($ext === 'php' && !in_array('PHP', $tags))  $tags[] = 'PHP';
        if ($ext === 'html' && !in_array('HTML', $tags)) $tags[] = 'HTML';
        if ($ext === 'js' && !in_array('JS', $tags))     $tags[] = 'JS';
        if ($ext === 'css' && !in_array('CSS', $tags))    $tags[] = 'CSS';
        if ($ext === 'py' && !in_array('Python', $tags))  $tags[] = 'Python';
        if ($ext === 'json' && !in_array('JSON', $tags))  $tags[] = 'JSON';
    }

    // Czas modyfikacji
    $modified = filemtime($fullPath);
    $fileCount = count(array_diff($files, ['.', '..']));

    $projects[] = [
        'name'      => $item,
        'path'      => '/' . $item . '/',
        'tags'      => $tags,
        'modified'  => $modified,
        'fileCount' => $fileCount,
    ];
}

// Sortuj — najnowsze na górze
usort($projects, function($a, $b) {
    return $b['modified'] - $a['modified'];
});

$projectCount = count($projects);

// Kolory rotacyjne dla kart
$colors = ['blue', 'green', 'pink', 'orange'];

// Ikony dla typów
$tagClass = [
    'PHP'    => 'php',
    'HTML'   => 'html',
    'JS'     => 'js',
    'CSS'    => 'css',
    'Python' => 'php',
    'JSON'   => 'js',
];

// Czas relatywny
function timeAgo($timestamp) {
    $diff = time() - $timestamp;
    if ($diff < 60)    return 'przed chwilą';
    if ($diff < 3600)  return floor($diff / 60) . ' min temu';
    if ($diff < 86400) return floor($diff / 3600) . 'h temu';
    if ($diff < 604800) return floor($diff / 86400) . 'd temu';
    return date('d.m.Y', $timestamp);
}
?>
<!DOCTYPE html>
<html lang="pl" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Localhost</title>

    <!-- WYŁĄCZENIE CACHE -->
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">

    <style>
        /* ===================== RESET & VARIABLES ===================== */
        *, *::before, *::after {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --bg-primary: #0a0a0f;
            --bg-secondary: #12121a;
            --bg-card: #16161f;
            --bg-card-hover: #1c1c28;
            --border: #2a2a3a;
            --border-hover: #3a3a5a;
            --text-primary: #e4e4ef;
            --text-secondary: #8888a0;
            --text-muted: #55556a;
            --accent: #6c63ff;
            --accent-glow: rgba(108, 99, 255, 0.15);
            --accent-secondary: #00d4aa;
            --danger: #ff6b6b;
            --warning: #ffd93d;
            --success: #00d4aa;
            --radius: 16px;
            --radius-sm: 10px;
            --shadow: 0 4px 24px rgba(0, 0, 0, 0.3);
            --shadow-lg: 0 8px 48px rgba(0, 0, 0, 0.4);
            --transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        [data-theme="light"] {
            --bg-primary: #f0f0f5;
            --bg-secondary: #ffffff;
            --bg-card: #ffffff;
            --bg-card-hover: #f5f5ff;
            --border: #e0e0ea;
            --border-hover: #c0c0d5;
            --text-primary: #1a1a2e;
            --text-secondary: #6a6a80;
            --text-muted: #9a9ab0;
            --accent: #5a4ff5;
            --accent-glow: rgba(90, 79, 245, 0.08);
            --shadow: 0 4px 24px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 8px 48px rgba(0, 0, 0, 0.08);
        }

        body {
            font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* ===================== BACKGROUND EFFECTS ===================== */
        .bg-effects {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            pointer-events: none;
            z-index: 0;
            overflow: hidden;
        }

        .bg-orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(100px);
            opacity: 0.07;
            animation: float 20s ease-in-out infinite;
        }

        .bg-orb:nth-child(1) {
            width: 600px; height: 600px;
            background: var(--accent);
            top: -200px; right: -100px;
        }
        .bg-orb:nth-child(2) {
            width: 500px; height: 500px;
            background: var(--accent-secondary);
            bottom: -200px; left: -100px;
            animation-delay: -7s;
        }
        .bg-orb:nth-child(3) {
            width: 400px; height: 400px;
            background: #ff6b9d;
            top: 50%; left: 50%;
            animation-delay: -14s;
        }

        @keyframes float {
            0%, 100% { transform: translate(0, 0) scale(1); }
            33% { transform: translate(30px, -50px) scale(1.05); }
            66% { transform: translate(-20px, 20px) scale(0.95); }
        }

        .bg-grid {
            position: absolute;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background-image:
                linear-gradient(var(--border) 1px, transparent 1px),
                linear-gradient(90deg, var(--border) 1px, transparent 1px);
            background-size: 60px 60px;
            opacity: 0.15;
        }

        /* ===================== LAYOUT ===================== */
        .container {
            position: relative;
            z-index: 1;
            max-width: 1100px;
            margin: 0 auto;
            padding: 40px 24px;
        }

        /* ===================== HEADER ===================== */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 48px;
            gap: 20px;
            flex-wrap: wrap;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .logo {
            width: 52px; height: 52px;
            background: linear-gradient(135deg, var(--accent), var(--accent-secondary));
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            font-weight: 800;
            color: #fff;
            box-shadow: 0 4px 20px rgba(108, 99, 255, 0.3);
            flex-shrink: 0;
        }

        .header-title h1 {
            font-size: 28px;
            font-weight: 700;
            letter-spacing: -0.5px;
            line-height: 1.2;
        }

        .header-title h1 span {
            background: linear-gradient(135deg, var(--accent), var(--accent-secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .header-title p {
            color: var(--text-secondary);
            font-size: 14px;
            margin-top: 4px;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* ===================== BUTTONS ===================== */
        .theme-toggle, .refresh-btn {
            width: 44px; height: 44px;
            border-radius: var(--radius-sm);
            border: 1px solid var(--border);
            background: var(--bg-card);
            color: var(--text-secondary);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
            font-size: 18px;
        }

        .theme-toggle:hover {
            border-color: var(--accent);
            color: var(--accent);
            background: var(--accent-glow);
        }

        .refresh-btn:hover {
            border-color: var(--accent-secondary);
            color: var(--accent-secondary);
            background: rgba(0, 212, 170, 0.1);
        }

        .refresh-btn.spinning .refresh-icon {
            animation: spin 0.6s ease-in-out;
        }

        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .refresh-icon {
            display: inline-block;
            transition: var(--transition);
        }

        /* ===================== AUTO-REFRESH TOGGLE ===================== */
        .auto-refresh-wrapper {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 100px;
            font-size: 12px;
            color: var(--text-secondary);
            cursor: pointer;
            user-select: none;
            transition: var(--transition);
        }

        .auto-refresh-wrapper:hover {
            border-color: var(--border-hover);
        }

        .auto-refresh-wrapper.active {
            border-color: rgba(0, 212, 170, 0.3);
            background: rgba(0, 212, 170, 0.05);
            color: var(--accent-secondary);
        }

        .toggle-switch {
            width: 32px; height: 18px;
            background: var(--border);
            border-radius: 100px;
            position: relative;
            transition: var(--transition);
        }

        .toggle-switch::after {
            content: '';
            position: absolute;
            width: 14px; height: 14px;
            background: var(--text-muted);
            border-radius: 50%;
            top: 2px; left: 2px;
            transition: var(--transition);
        }

        .auto-refresh-wrapper.active .toggle-switch {
            background: rgba(0, 212, 170, 0.3);
        }

        .auto-refresh-wrapper.active .toggle-switch::after {
            background: var(--accent-secondary);
            transform: translateX(14px);
        }

        .countdown-timer {
            font-family: monospace;
            font-size: 11px;
            color: var(--text-muted);
            min-width: 20px;
            text-align: center;
        }

        /* ===================== STATUS BAR ===================== */
        .status-bar {
            display: flex;
            gap: 12px;
            margin-bottom: 32px;
            flex-wrap: wrap;
            align-items: center;
        }

        .status-chip {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 100px;
            font-size: 13px;
            color: var(--text-secondary);
        }

        .status-dot {
            width: 8px; height: 8px;
            border-radius: 50%;
            background: var(--accent-secondary);
            animation: pulse 2s ease-in-out infinite;
        }

        .status-dot.warning {
            background: var(--warning);
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.5; transform: scale(0.85); }
        }

        .last-refresh {
            margin-left: auto;
            font-size: 11px;
            color: var(--text-muted);
            font-family: monospace;
        }

        /* ===================== SEARCH ===================== */
        .search-wrapper {
            position: relative;
            margin-bottom: 32px;
        }

        .search-icon {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 16px;
            pointer-events: none;
            transition: var(--transition);
        }

        .search-input {
            width: 100%;
            padding: 14px 20px 14px 50px;
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            color: var(--text-primary);
            font-size: 15px;
            outline: none;
            transition: var(--transition);
        }

        .search-input::placeholder { color: var(--text-muted); }

        .search-input:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px var(--accent-glow);
        }

        .search-input:focus ~ .search-icon { color: var(--accent); }

        .search-shortcut {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            padding: 4px 10px;
            background: var(--bg-secondary);
            border: 1px solid var(--border);
            border-radius: 6px;
            font-size: 12px;
            color: var(--text-muted);
            font-family: monospace;
            pointer-events: none;
        }

        /* ===================== SECTION LABEL ===================== */
        .section-label {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
            padding-left: 4px;
        }

        .section-label h2 {
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: var(--text-muted);
        }

        .section-label .count {
            background: var(--accent-glow);
            color: var(--accent);
            font-size: 12px;
            font-weight: 700;
            padding: 3px 10px;
            border-radius: 100px;
            border: 1px solid rgba(108, 99, 255, 0.2);
        }

        .section-line {
            flex: 1;
            height: 1px;
            background: var(--border);
        }

        /* ===================== PROJECTS GRID ===================== */
        .projects-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 16px;
            margin-bottom: 48px;
        }

        /* ===================== PROJECT CARD ===================== */
        .project-card {
            position: relative;
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 24px;
            text-decoration: none;
            color: inherit;
            transition: var(--transition);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            gap: 16px;
            animation: cardIn 0.5s ease-out both;
        }

        .project-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--accent), var(--accent-secondary));
            opacity: 0;
            transition: var(--transition);
        }

        .project-card:hover {
            border-color: var(--border-hover);
            background: var(--bg-card-hover);
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
        }

        .project-card:hover::before { opacity: 1; }
        .project-card:hover .card-arrow { opacity: 1; transform: translate(0, 0); }
        .project-card:hover .card-icon { transform: scale(1.1); box-shadow: 0 4px 20px var(--accent-glow); }

        .card-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
        }

        .card-icon {
            width: 48px; height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            transition: var(--transition);
            flex-shrink: 0;
        }

        .card-icon.folder {
            background: linear-gradient(135deg, rgba(108,99,255,0.15), rgba(0,212,170,0.1));
            border: 1px solid rgba(108,99,255,0.2);
        }

        .card-arrow {
            width: 36px; height: 36px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--accent);
            opacity: 0;
            transform: translate(-8px, 8px);
            transition: var(--transition);
            font-size: 18px;
        }

        .card-body h3 {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 6px;
            letter-spacing: -0.3px;
        }

        .card-body p {
            font-size: 13px;
            color: var(--text-secondary);
            line-height: 1.5;
        }

        .card-meta {
            font-size: 11px;
            color: var(--text-muted);
            display: flex;
            gap: 16px;
            margin-top: 4px;
        }

        .card-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: auto;
        }

        .tag {
            padding: 4px 12px;
            border-radius: 100px;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .tag.php    { background: rgba(119,123,255,0.1); color: #8b8fff; border: 1px solid rgba(119,123,255,0.15); }
        .tag.html   { background: rgba(255,107,107,0.1); color: #ff8a8a; border: 1px solid rgba(255,107,107,0.15); }
        .tag.js     { background: rgba(255,217,61,0.1);  color: #ffd93d; border: 1px solid rgba(255,217,61,0.15); }
        .tag.css    { background: rgba(0,212,170,0.1);   color: #00d4aa; border: 1px solid rgba(0,212,170,0.15); }
        .tag.project { background: rgba(108,99,255,0.1); color: var(--accent); border: 1px solid rgba(108,99,255,0.15); }

        /* CARD COLORS */
        .project-card[data-color="blue"] .card-icon   { background: linear-gradient(135deg, rgba(99,132,255,0.15), rgba(99,200,255,0.1)); border: 1px solid rgba(99,132,255,0.2); }
        .project-card[data-color="green"] .card-icon  { background: linear-gradient(135deg, rgba(0,212,170,0.15), rgba(0,255,136,0.1));   border: 1px solid rgba(0,212,170,0.2); }
        .project-card[data-color="pink"] .card-icon   { background: linear-gradient(135deg, rgba(255,107,157,0.15), rgba(255,99,200,0.1)); border: 1px solid rgba(255,107,157,0.2); }
        .project-card[data-color="orange"] .card-icon { background: linear-gradient(135deg, rgba(255,165,0,0.15), rgba(255,200,0,0.1));    border: 1px solid rgba(255,165,0,0.2); }

        /* ANIMATION DELAYS */
        .project-card:nth-child(1)  { animation-delay: 0.05s; }
        .project-card:nth-child(2)  { animation-delay: 0.10s; }
        .project-card:nth-child(3)  { animation-delay: 0.15s; }
        .project-card:nth-child(4)  { animation-delay: 0.20s; }
        .project-card:nth-child(5)  { animation-delay: 0.25s; }
        .project-card:nth-child(6)  { animation-delay: 0.30s; }
        .project-card:nth-child(7)  { animation-delay: 0.35s; }
        .project-card:nth-child(8)  { animation-delay: 0.40s; }
        .project-card:nth-child(9)  { animation-delay: 0.45s; }
        .project-card:nth-child(10) { animation-delay: 0.50s; }

        @keyframes cardIn {
            from { opacity: 0; transform: translateY(20px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ===================== EMPTY STATE ===================== */
        .empty-state {
            text-align: center;
            padding: 80px 20px;
            color: var(--text-muted);
            display: none;
        }

        .empty-state.visible { display: block; }

        .empty-state .empty-icon {
            font-size: 48px;
            margin-bottom: 16px;
        }

        .empty-state p {
            font-size: 15px;
        }

        /* ===================== TOAST ===================== */
        .toast {
            position: fixed;
            bottom: 24px; right: 24px;
            padding: 14px 24px;
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            color: var(--text-primary);
            font-size: 14px;
            box-shadow: var(--shadow-lg);
            z-index: 1000;
            display: flex;
            align-items: center;
            gap: 10px;
            transform: translateY(100px);
            opacity: 0;
            transition: var(--transition);
        }

        .toast.show { transform: translateY(0); opacity: 1; }
        .toast.success { border-color: rgba(0, 212, 170, 0.3); }
        .toast.info { border-color: rgba(108, 99, 255, 0.3); }

        /* ===================== FOOTER ===================== */
        .footer {
            text-align: center;
            padding: 32px 0;
            border-top: 1px solid var(--border);
            color: var(--text-muted);
            font-size: 13px;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 6px;
        }

        .footer span { color: var(--text-secondary); }

        .footer .heart {
            color: var(--danger);
            animation: heartbeat 1.5s ease-in-out infinite;
            display: inline-block;
        }

        @keyframes heartbeat {
            0%, 100% { transform: scale(1); }
            15% { transform: scale(1.15); }
            30% { transform: scale(1); }
            45% { transform: scale(1.1); }
        }

        /* ===================== RESPONSIVE ===================== */
        @media (max-width: 640px) {
            .container { padding: 24px 16px; }
            .header-title h1 { font-size: 22px; }
            .projects-grid { grid-template-columns: 1fr; }
            .search-shortcut { display: none; }
            .last-refresh { display: none; }
            .toast { left: 16px; right: 16px; bottom: 16px; }
        }
    </style>
</head>
<body>

    <!-- BACKGROUND -->
    <div class="bg-effects">
        <div class="bg-grid"></div>
        <div class="bg-orb"></div>
        <div class="bg-orb"></div>
        <div class="bg-orb"></div>
    </div>

    <!-- TOAST -->
    <div class="toast" id="toast"></div>

    <!-- MAIN -->
    <div class="container">

        <!-- HEADER -->
        <header class="header">
            <div class="header-left">
                <div class="logo">⚡</div>
                <div class="header-title">
                    <h1>Local<span>host</span></h1>
                    <p>Development Dashboard</p>
                </div>
            </div>
            <div class="header-actions">
                <div class="auto-refresh-wrapper" id="autoRefreshToggle" onclick="toggleAutoRefresh()" title="Auto-odświeżanie co 30s">
                    <div class="toggle-switch"></div>
                    <span>Auto</span>
                    <span class="countdown-timer" id="countdownTimer"></span>
                </div>
                <button class="refresh-btn" onclick="hardRefresh()" title="Odśwież (Ctrl+Shift+R)">
                    <span class="refresh-icon">🔄</span>
                </button>
                <button class="theme-toggle" onclick="toggleTheme()" title="Zmień motyw">🌙</button>
            </div>
        </header>

        <!-- STATUS -->
        <div class="status-bar">
            <div class="status-chip">
                <div class="status-dot"></div>
                Apache Online
            </div>
            <div class="status-chip">
                <div class="status-dot"></div>
                PHP <?= phpversion() ?>
            </div>
            <div class="status-chip">
                📁 <span id="project-count"><?= $projectCount ?></span> projekt<?= $projectCount === 1 ? '' : ($projectCount < 5 && $projectCount > 1 ? 'y' : 'ów') ?>
            </div>
            <div class="last-refresh" id="lastRefresh">
                Serwer: <?= date('H:i:s') ?>
            </div>
        </div>

        <!-- SEARCH -->
        <div class="search-wrapper">
            <span class="search-icon">🔍</span>
            <input type="text" class="search-input" id="searchInput" placeholder="Szukaj projektu..." autocomplete="off">
            <span class="search-shortcut">Ctrl+K</span>
        </div>

        <!-- SECTION -->
        <div class="section-label">
            <h2>Projekty</h2>
            <span class="count" id="visible-count"><?= $projectCount ?></span>
            <div class="section-line"></div>
        </div>

        <!-- ============ DYNAMICZNA SIATKA PROJEKTÓW ============ -->
        <div class="projects-grid" id="projectsGrid">

            <?php if ($projectCount === 0): ?>
                <!-- Brak projektów -->
            <?php else: ?>
                <?php foreach ($projects as $i => $proj): ?>
                    <?php $color = $colors[$i % count($colors)]; ?>

                    <a href="<?= htmlspecialchars($proj['path']) ?>"
                       class="project-card"
                       data-color="<?= $color ?>"
                       data-name="<?= htmlspecialchars($proj['name']) ?>">

                        <div class="card-top">
                            <div class="card-icon folder">📂</div>
                            <div class="card-arrow">→</div>
                        </div>

                        <div class="card-body">
                            <h3><?= htmlspecialchars($proj['name']) ?></h3>
                            <p><?= $proj['fileCount'] ?> plik<?= $proj['fileCount'] === 1 ? '' : ($proj['fileCount'] < 5 && $proj['fileCount'] > 1 ? 'i' : 'ów') ?> w katalogu</p>
                            <div class="card-meta">
                                <span>📅 <?= timeAgo($proj['modified']) ?></span>
                                <span>📁 <?= htmlspecialchars($proj['name']) ?>/</span>
                            </div>
                        </div>

                        <div class="card-tags">
                            <span class="tag project">Projekt</span>
                            <?php foreach ($proj['tags'] as $tag): ?>
                                <span class="tag <?= $tagClass[$tag] ?? 'project' ?>"><?= $tag ?></span>
                            <?php endforeach; ?>
                        </div>
                    </a>

                <?php endforeach; ?>
            <?php endif; ?>

        </div>

        <!-- EMPTY STATE -->
        <div class="empty-state <?= $projectCount === 0 ? 'visible' : '' ?>" id="emptyState">
            <div class="empty-icon">📭</div>
            <p>Brak folderów z projektami</p>
            <p style="margin-top: 8px; font-size: 13px;">Utwórz folder w <code>htdocs/</code> i odśwież stronę</p>
        </div>

        <!-- FOOTER -->
        <footer class="footer">
            Localhost Dashboard — made with <span class="heart">❤</span> for development
            &nbsp;·&nbsp; Skanowanie: <?= date('H:i:s') ?>
        </footer>

    </div>

    <!-- ========== SCRIPTS ========== -->
    <script>
        // ANTI-CACHE
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.getRegistrations().then(r => r.forEach(reg => reg.unregister()));
        }
        if ('caches' in window) {
            caches.keys().then(n => n.forEach(name => caches.delete(name)));
        }

        // LAST REFRESH (client-side)
        function updateLastRefresh() {
            const el = document.getElementById('lastRefresh');
            const now = new Date();
            el.textContent = 'Odświeżono: ' + now.toLocaleTimeString('pl-PL');
        }
        updateLastRefresh();

        // HARD REFRESH
        function hardRefresh() {
            document.querySelector('.refresh-btn').classList.add('spinning');
            showToast('🔄 Odświeżanie...', 'info');
            setTimeout(() => location.reload(true), 300);
        }

        // AUTO-REFRESH
        let autoRefreshInterval = null;
        let countdownInterval = null;
        let countdown = 30;

        function toggleAutoRefresh() {
            const wrapper = document.getElementById('autoRefreshToggle');
            const timerEl = document.getElementById('countdownTimer');

            if (autoRefreshInterval) {
                clearInterval(autoRefreshInterval);
                clearInterval(countdownInterval);
                autoRefreshInterval = null;
                countdownInterval = null;
                wrapper.classList.remove('active');
                timerEl.textContent = '';
                showToast('⏸️ Auto-odświeżanie wyłączone', 'info');
                localStorage.setItem('autoRefresh', 'off');
            } else {
                wrapper.classList.add('active');
                countdown = 30;
                timerEl.textContent = countdown + 's';
                showToast('▶️ Auto-odświeżanie co 30s', 'success');
                localStorage.setItem('autoRefresh', 'on');

                countdownInterval = setInterval(() => {
                    countdown--;
                    timerEl.textContent = countdown + 's';
                    if (countdown <= 0) countdown = 30;
                }, 1000);

                autoRefreshInterval = setInterval(() => {
                    location.reload(true);
                }, 30000);
            }
        }

        if (localStorage.getItem('autoRefresh') === 'on') {
            toggleAutoRefresh();
        }

        // TOAST
        function showToast(message, type = 'info') {
            const toast = document.getElementById('toast');
            toast.textContent = message;
            toast.className = `toast ${type} show`;
            setTimeout(() => toast.classList.remove('show'), 2500);
        }

        // SEARCH
        const searchInput = document.getElementById('searchInput');
        const cards = document.querySelectorAll('.project-card');
        const emptyState = document.getElementById('emptyState');
        const visibleCount = document.getElementById('visible-count');

        searchInput.addEventListener('input', () => {
            const query = searchInput.value.toLowerCase().trim();
            let count = 0;
            cards.forEach(card => {
                const name = card.dataset.name.toLowerCase();
                const match = name.includes(query);
                card.style.display = match ? '' : 'none';
                if (match) count++;
            });
            visibleCount.textContent = count;
            emptyState.classList.toggle('visible', count === 0);
        });

        document.addEventListener('keydown', e => {
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                searchInput.focus();
                searchInput.select();
            }
        });

        // THEME
        function toggleTheme() {
            const html = document.documentElement;
            const btn = document.querySelector('.theme-toggle');
            const isDark = html.dataset.theme === 'dark';
            html.dataset.theme = isDark ? 'light' : 'dark';
            btn.textContent = isDark ? '☀️' : '🌙';
            localStorage.setItem('theme', html.dataset.theme);
        }

        (function() {
            const saved = localStorage.getItem('theme');
            if (saved) {
                document.documentElement.dataset.theme = saved;
                document.querySelector('.theme-toggle').textContent = saved === 'dark' ? '🌙' : '☀️';
            }
        })();
    </script>

</body>
</html>