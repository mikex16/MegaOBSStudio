<?php
/**
 * ============================================================================
 * MEGA OBS STUDIO — Unified One-Screen Church Broadcast, HUD & Lyric System
 * Author / Creator : mikex16 (https://github.com/mikex16/MegaOBSStudio)
 * Ministry Purpose : Created voluntarily for Church "LIVE" broadcasting.
 * License          : MIT License with Attribution Requirement.
 *                    Anyone may use this tool for free as long as the author
 *                    name (mikex16 / MegaOBSStudio) is NOT removed from any script.
 * Disclaimer       : Provided "AS-IS" without warranty of 100% functionality.
 *                    Use at your own risk (Gunakan atas risiko sendiri).
 * ============================================================================
 */
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$initialTab = strtolower(trim((string)($_GET['tab'] ?? 'obs')));
$validTabs = ['obs', 'macros', 'church', 'hud', 'lyrics', 'urls', 'system'];
if (!in_array($initialTab, $validTabs, true)) {
    $initialTab = 'obs';
}

$scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
$hostHeader = $_SERVER['HTTP_HOST'] ?? 'localhost';
$basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/mOBS/settings.php')), '/');
$baseUrl = "{$scheme}://{$hostHeader}{$basePath}";
$portSuffix = '';
if (str_contains($hostHeader, ':')) {
    $parts = explode(':', $hostHeader, 2);
    $portSuffix = ':' . $parts[1];
}
$stingersFsDir = realpath(__DIR__ . '/assets/stingers') ?: (__DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'stingers');
$stingerFilesMeta = [];
foreach ([
    'sib_stinger_1_royal_diagonal.webm',
    'sib_stinger_2_sacred_portal.webm',
    'sib_stinger_3_studio_split.webm',
] as $sf) {
    $fp = $stingersFsDir . DIRECTORY_SEPARATOR . $sf;
    $stingerFilesMeta[$sf] = [
        'exists' => is_file($fp),
        'size'   => is_file($fp) ? (int)filesize($fp) : 0,
        'path'   => $fp,
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Settings Studio — MegaOBS Studio</title>
  <link rel="icon" type="image/png" href="./assets/logo-sib.png">
  <style>
    :root {
      color-scheme: dark;
      --bg-root: #070b14;
      --bg-panel: #0f1626;
      --bg-panel-alt: #151f33;
      --bg-card: #1b263d;
      --bg-card-hover: #23324f;
      --bg-input: #080d18;
      --border: #22304a;
      --border-bright: #364b70;
      --text-main: #f1f5f9;
      --text-muted: #94a3b8;
      --text-dim: #64748b;
      --accent: #3b82f6;
      --gold: #f5c242;
      --gold-glow: rgba(245, 194, 66, 0.25);
      --danger: #ef4444;
      --success: #10b981;
      --warn: #f59e0b;
      --orange: #f97316;
      --purple: #8b5cf6;
      --cyan: #06b6d4;
      --font-sans: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
      --font-mono: 'JetBrains Mono', 'Cascadia Code', 'Consolas', monospace;
    }

    * { box-sizing: border-box; margin: 0; padding: 0; }

    html, body {
      height: 100%;
      background: var(--bg-root);
      color: var(--text-main);
      font-family: var(--font-sans);
      font-size: 13px;
      line-height: 1.45;
      overflow: hidden;
    }

    ::-webkit-scrollbar { width: 6px; height: 6px; }
    ::-webkit-scrollbar-track { background: rgba(7, 11, 20, 0.7); }
    ::-webkit-scrollbar-thumb { background: #334155; border-radius: 3px; }
    ::-webkit-scrollbar-thumb:hover { background: #475569; }

    .settings-shell {
      display: flex;
      flex-direction: column;
      height: 100vh;
      overflow: hidden;
    }

    /* ==================== TOP HEADER ==================== */
    .topbar {
      height: 56px;
      background: linear-gradient(180deg, #131d31 0%, #0b111e 100%);
      border-bottom: 1px solid var(--border);
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 0 18px;
      gap: 12px;
      flex-shrink: 0;
    }

    .brand-group {
      display: flex;
      align-items: center;
      gap: 10px;
      min-width: 0;
    }

    .brand-logo {
      width: 34px;
      height: 34px;
      border-radius: 8px;
      background: linear-gradient(135deg, #3b82f6 0%, #f5c242 100%);
      color: #070b14;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 900;
      font-size: 11px;
      letter-spacing: 0.4px;
      box-shadow: 0 0 14px rgba(59, 130, 246, 0.35);
      flex-shrink: 0;
    }

    .brand-title {
      font-weight: 800;
      font-size: 14.5px;
      color: #fff;
      display: flex;
      flex-direction: column;
      line-height: 1.2;
    }
    .brand-sub {
      font-size: 10.5px;
      color: var(--gold);
      font-weight: 600;
    }

    .topbar-actions {
      display: flex;
      align-items: center;
      gap: 8px;
      flex-wrap: wrap;
    }

    .dirty-pill {
      display: none;
      align-items: center;
      gap: 6px;
      padding: 4px 10px;
      border-radius: 999px;
      font-size: 11px;
      font-weight: 700;
      background: rgba(245, 158, 11, 0.18);
      color: #fbbf24;
      border: 1px solid rgba(245, 158, 11, 0.45);
    }
    .dirty-pill.show { display: inline-flex; }

    /* ==================== BUTTONS & INPUTS ==================== */
    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      padding: 7px 13px;
      border-radius: 6px;
      font-size: 12px;
      font-weight: 600;
      border: 1px solid var(--border-bright);
      background: var(--bg-card);
      color: var(--text-main);
      cursor: pointer;
      text-decoration: none;
      white-space: nowrap;
      transition: all 0.14s ease;
    }
    .btn:hover { background: var(--bg-card-hover); border-color: #546e99; }
    .btn:active { transform: translateY(1px); }
    .btn:disabled { opacity: 0.5; cursor: not-allowed; }
    .btn-primary { background: linear-gradient(180deg, #3b82f6 0%, #2563eb 100%); border-color: #60a5fa; color: #fff; }
    .btn-primary:hover { filter: brightness(1.08); }
    .btn-gold { background: linear-gradient(135deg, #f5c242 0%, #d4af37 100%); border-color: #fde047; color: #090d16; font-weight: 800; }
    .btn-gold:hover { filter: brightness(1.07); }
    .btn-success { background: linear-gradient(180deg, #10b981 0%, #059669 100%); border-color: #34d399; color: #fff; }
    .btn-danger { background: rgba(239, 68, 68, 0.16); border-color: rgba(239, 68, 68, 0.45); color: #fca5a5; }
    .btn-danger:hover { background: #dc2626; color: #fff; border-color: #f87171; }
    .btn-orange { background: linear-gradient(180deg, #f97316 0%, #ea580c 100%); border-color: #fb923c; color: #fff; }
    .btn-sm { padding: 5px 10px; font-size: 11.5px; }
    .btn-xs { padding: 3px 8px; font-size: 10.5px; }

    input[type="text"], input[type="number"], input[type="password"], input[type="search"], select, textarea {
      background: var(--bg-input);
      border: 1px solid var(--border-bright);
      color: var(--text-main);
      border-radius: 6px;
      padding: 8px 10px;
      font-size: 12.5px;
      font-family: inherit;
      outline: none;
      width: 100%;
      transition: border-color 0.14s ease, box-shadow 0.14s ease;
    }
    input:focus, select:focus, textarea:focus {
      border-color: var(--gold);
      box-shadow: 0 0 0 2px rgba(245, 194, 66, 0.15);
    }
    input[type="color"] {
      width: 40px;
      height: 35px;
      padding: 2px;
      background: var(--bg-input);
      border: 1px solid var(--border-bright);
      border-radius: 6px;
      cursor: pointer;
    }
    input[type="range"] {
      width: 100%;
      accent-color: var(--gold);
      cursor: pointer;
    }
    textarea { resize: vertical; min-height: 68px; }

    .mono { font-family: var(--font-mono); }

    /* ==================== WORKSPACE BODY ==================== */
    .workspace {
      display: flex;
      flex: 1;
      overflow: hidden;
    }

    /* Sidebar Navigation */
    .sidebar {
      width: 268px;
      background: var(--bg-panel);
      border-right: 1px solid var(--border);
      display: flex;
      flex-direction: column;
      flex-shrink: 0;
      overflow: hidden;
    }

    .sidebar-search {
      padding: 12px;
      border-bottom: 1px solid var(--border);
    }

    .nav-list {
      flex: 1;
      overflow-y: auto;
      padding: 10px;
      display: flex;
      flex-direction: column;
      gap: 4px;
    }

    .nav-item {
      width: 100%;
      background: transparent;
      border: 1px solid transparent;
      border-radius: 8px;
      padding: 10px 12px;
      display: flex;
      align-items: center;
      gap: 10px;
      color: var(--text-muted);
      cursor: pointer;
      text-align: left;
      transition: all 0.14s ease;
    }
    .nav-item:hover {
      background: rgba(255, 255, 255, 0.04);
      color: #fff;
    }
    .nav-item.active {
      background: linear-gradient(135deg, rgba(245, 194, 66, 0.16), rgba(59, 130, 246, 0.12));
      border-color: rgba(245, 194, 66, 0.55);
      color: #fff;
    }

    .nav-icon {
      font-size: 18px;
      width: 26px;
      text-align: center;
      flex-shrink: 0;
    }
    .nav-text {
      display: flex;
      flex-direction: column;
      min-width: 0;
    }
    .nav-title {
      font-size: 12.5px;
      font-weight: 700;
      color: inherit;
    }
    .nav-item.active .nav-title { color: var(--gold); }
    .nav-desc {
      font-size: 10.5px;
      color: var(--text-dim);
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .sidebar-footer {
      padding: 12px;
      border-top: 1px solid var(--border);
      background: #0a101d;
      display: flex;
      flex-direction: column;
      gap: 6px;
      font-size: 11px;
      color: var(--text-muted);
    }

    .mini-status-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 8px;
    }

    /* Main Content Pane */
    .content-pane {
      flex: 1;
      overflow-y: auto;
      padding: 22px 28px 60px;
      background: radial-gradient(circle at top right, rgba(30, 58, 138, 0.12), transparent 45%), var(--bg-root);
    }

    .content-inner {
      max-width: 960px;
      margin: 0 auto;
    }

    .tab-section {
      display: none;
      flex-direction: column;
      gap: 18px;
      animation: fadeIn 0.16s ease;
    }
    .tab-section.active { display: flex; }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(4px); }
      to { opacity: 1; transform: translateY(0); }
    }

    .section-hero {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 16px;
      flex-wrap: wrap;
      padding-bottom: 12px;
      border-bottom: 1px solid var(--border);
    }
    .section-hero h1 {
      font-size: 19px;
      font-weight: 800;
      color: #fff;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .section-hero p {
      font-size: 12px;
      color: var(--text-muted);
      margin-top: 3px;
    }

    /* Cards */
    .card {
      background: var(--bg-panel);
      border: 1px solid var(--border);
      border-radius: 10px;
      padding: 18px 20px;
      display: flex;
      flex-direction: column;
      gap: 14px;
      box-shadow: 0 8px 24px rgba(0, 0, 0, 0.25);
    }

    .card-accent-gold { border-left: 4px solid var(--gold); }
    .card-accent-blue { border-left: 4px solid var(--accent); }
    .card-accent-orange { border-left: 4px solid var(--orange); }
    .card-accent-green { border-left: 4px solid var(--success); }
    .card-accent-danger { border-left: 4px solid var(--danger); }

    .card-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      border-bottom: 1px solid rgba(34, 48, 74, 0.8);
      padding-bottom: 10px;
      flex-wrap: wrap;
    }
    .card-title {
      font-size: 13px;
      font-weight: 800;
      color: #fff;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .card-sub {
      font-size: 11.5px;
      color: var(--text-muted);
      margin-top: 2px;
    }

    .grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
    .grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; }
    .grid-4 { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; }

    .field {
      display: flex;
      flex-direction: column;
      gap: 5px;
      min-width: 0;
    }
    .field label {
      font-size: 11px;
      font-weight: 700;
      color: var(--text-muted);
      text-transform: uppercase;
      letter-spacing: 0.04em;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 6px;
    }
    .field-hint {
      font-size: 11px;
      color: var(--text-dim);
    }

    .input-row {
      display: flex;
      gap: 6px;
      align-items: center;
    }

    /* Toggle Switch Row */
    .toggle-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 10px;
    }

    .toggle-card {
      background: var(--bg-input);
      border: 1px solid var(--border);
      border-radius: 8px;
      padding: 10px 12px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      cursor: pointer;
      transition: border-color 0.14s;
    }
    .toggle-card:hover { border-color: var(--border-bright); }

    .toggle-meta {
      display: flex;
      flex-direction: column;
      gap: 2px;
    }
    .toggle-title { font-size: 12.5px; font-weight: 700; color: #fff; }
    .toggle-desc { font-size: 11px; color: var(--text-muted); }

    .switch {
      position: relative;
      display: inline-block;
      width: 40px;
      height: 22px;
      flex-shrink: 0;
    }
    .switch input { opacity: 0; width: 0; height: 0; }
    .slider-pill {
      position: absolute;
      inset: 0;
      background: #283650;
      border-radius: 999px;
      transition: 0.18s;
      cursor: pointer;
    }
    .slider-pill::before {
      content: "";
      position: absolute;
      width: 16px;
      height: 16px;
      left: 3px;
      top: 3px;
      background: #fff;
      border-radius: 50%;
      transition: 0.18s;
    }
    .switch input:checked + .slider-pill { background: var(--success); }
    .switch input:checked + .slider-pill::before { transform: translateX(18px); }

    /* Status Pill */
    .pill {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      padding: 3px 9px;
      border-radius: 999px;
      font-size: 10.5px;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.04em;
    }
    .pill-ok { background: rgba(16, 185, 129, 0.18); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.4); }
    .pill-warn { background: rgba(245, 158, 11, 0.18); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.4); }
    .pill-err { background: rgba(239, 68, 68, 0.18); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.4); }
    .pill-info { background: rgba(59, 130, 246, 0.18); color: #93c5fd; border: 1px solid rgba(59, 130, 246, 0.4); }

    /* Ping Result Banner */
    .status-banner {
      background: var(--bg-input);
      border: 1px solid var(--border);
      border-radius: 8px;
      padding: 10px 14px;
      font-size: 12px;
      color: var(--text-muted);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      flex-wrap: wrap;
    }
    .status-banner.ok { border-color: rgba(16, 185, 129, 0.5); background: rgba(16, 185, 129, 0.08); color: #a7f3d0; }
    .status-banner.err { border-color: rgba(239, 68, 68, 0.5); background: rgba(239, 68, 68, 0.08); color: #fecaca; }

    /* Theme Swatch Cards */
    .theme-grid {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 10px;
    }
    .theme-swatch {
      background: var(--bg-input);
      border: 2px solid var(--border);
      border-radius: 9px;
      padding: 10px 12px;
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: 10px;
      transition: all 0.15s ease;
    }
    .theme-swatch:hover { border-color: var(--border-bright); }
    .theme-swatch.active {
      border-color: var(--gold);
      box-shadow: 0 0 0 2px rgba(245, 194, 66, 0.2);
      background: rgba(245, 194, 66, 0.08);
    }
    .swatch-dot {
      width: 34px;
      height: 34px;
      border-radius: 8px;
      border: 1px solid rgba(255, 255, 255, 0.25);
      flex-shrink: 0;
    }
    .swatch-name { font-size: 12px; font-weight: 800; color: #fff; }
    .swatch-sub { font-size: 10.5px; color: var(--text-muted); }

    /* Asset Upload Boxes */
    .asset-card {
      background: var(--bg-input);
      border: 1px solid var(--border);
      border-radius: 10px;
      padding: 14px;
      display: flex;
      flex-direction: column;
      gap: 10px;
    }
    .asset-preview-box {
      height: 140px;
      border-radius: 8px;
      border: 1px dashed var(--border-bright);
      background:
        repeating-conic-gradient(#131d31 0% 25%, #0a101d 0% 50%) 50% / 20px 20px;
      display: flex;
      align-items: center;
      justify-content: center;
      overflow: hidden;
      padding: 10px;
    }
    .asset-preview-box img {
      max-width: 100%;
      max-height: 100%;
      object-fit: contain;
      border-radius: 4px;
    }

    /* Macro Builder */
    .macro-preview-bar {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
      padding: 12px;
      background: var(--bg-input);
      border: 1px solid var(--border);
      border-radius: 8px;
    }
    .macro-preview-chip {
      padding: 6px 12px;
      border-radius: 6px;
      font-size: 11px;
      font-weight: 800;
      color: #fff;
      border: 1px solid rgba(255,255,255,0.2);
      text-shadow: 0 1px 2px rgba(0,0,0,0.45);
    }

    .macro-editor-item {
      background: var(--bg-input);
      border: 1px solid var(--border);
      border-radius: 8px;
      padding: 12px 14px;
      display: flex;
      flex-direction: column;
      gap: 10px;
    }
    .macro-action-row {
      display: grid;
      grid-template-columns: 220px 1fr auto;
      gap: 8px;
      align-items: center;
      background: rgba(15, 22, 38, 0.85);
      border: 1px solid var(--border);
      border-radius: 6px;
      padding: 6px 8px;
    }

    /* Lyric Mini Live Preview */
    .lyric-preview-stage {
      height: 170px;
      border-radius: 10px;
      border: 1px solid var(--border-bright);
      background:
        radial-gradient(circle at 30% 20%, rgba(59, 130, 246, 0.35), transparent 55%),
        linear-gradient(135deg, #10203a 0%, #0b1120 60%, #171029 100%);
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: flex-end;
      padding: 14px 20px;
      position: relative;
      overflow: hidden;
    }
    .lyric-preview-box {
      max-width: 92%;
      text-align: center;
      transition: all 0.2s ease;
    }

    /* URL Rows */
    .url-row {
      background: var(--bg-input);
      border: 1px solid var(--border);
      border-radius: 8px;
      padding: 10px 14px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      flex-wrap: wrap;
    }
    .url-code {
      font-family: var(--font-mono);
      font-size: 12px;
      color: #38bdf8;
      word-break: break-all;
      margin-top: 2px;
    }

    /* OBS Stinger Preview Cards */
    .stinger-grid {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 14px;
    }
    .stinger-card {
      background: var(--bg-input);
      border: 1px solid var(--border);
      border-radius: 10px;
      overflow: hidden;
      display: flex;
      flex-direction: column;
      transition: border-color 0.16s ease, transform 0.16s ease;
    }
    .stinger-card:hover {
      border-color: var(--gold);
    }
    .stinger-stage {
      position: relative;
      width: 100%;
      aspect-ratio: 16 / 9;
      background:
        repeating-conic-gradient(#1b263d 0% 25%, #0a101d 0% 50%) 50% / 18px 18px;
      border-bottom: 1px solid var(--border);
      overflow: hidden;
    }
    .stinger-stage video {
      width: 100%;
      height: 100%;
      object-fit: contain;
      display: block;
      background: transparent;
    }
    .stinger-badge-top {
      position: absolute;
      top: 7px;
      left: 7px;
      background: rgba(7, 11, 20, 0.82);
      border: 1px solid rgba(245, 194, 66, 0.55);
      color: var(--gold);
      font-size: 10px;
      font-weight: 800;
      padding: 2px 7px;
      border-radius: 999px;
      pointer-events: none;
    }
    .stinger-badge-alpha {
      position: absolute;
      top: 7px;
      right: 7px;
      background: rgba(16, 185, 129, 0.22);
      border: 1px solid rgba(52, 211, 153, 0.5);
      color: #6ee7b7;
      font-size: 9.5px;
      font-weight: 800;
      padding: 2px 7px;
      border-radius: 999px;
      pointer-events: none;
    }
    .stinger-body {
      padding: 12px;
      display: flex;
      flex-direction: column;
      gap: 8px;
      flex: 1;
    }
    .stinger-title {
      font-size: 13px;
      font-weight: 800;
      color: #fff;
    }
    .stinger-desc {
      font-size: 11px;
      color: var(--text-muted);
      line-height: 1.4;
    }
    .stinger-specs {
      display: flex;
      flex-wrap: wrap;
      gap: 5px;
    }
    .stinger-path {
      font-family: var(--font-mono);
      font-size: 10px;
      color: #7dd3fc;
      background: rgba(15, 22, 38, 0.9);
      border: 1px solid var(--border);
      border-radius: 5px;
      padding: 5px 7px;
      word-break: break-all;
    }
    .stinger-actions {
      display: flex;
      gap: 6px;
      flex-wrap: wrap;
      margin-top: auto;
      padding-top: 4px;
    }
    .stinger-guide {
      background: rgba(245, 194, 66, 0.08);
      border: 1px solid rgba(245, 194, 66, 0.35);
      border-radius: 8px;
      padding: 10px 14px;
      font-size: 11.5px;
      color: #e2e8f0;
      line-height: 1.55;
    }
    .stinger-guide code {
      background: rgba(7, 11, 20, 0.75);
      border: 1px solid var(--border);
      padding: 1px 5px;
      border-radius: 4px;
      color: var(--gold);
      font-family: var(--font-mono);
      font-size: 11px;
    }

    /* Diagnostics Grid */
    .diag-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(175px, 1fr));
      gap: 8px;
    }
    .diag-item {
      background: var(--bg-input);
      border: 1px solid var(--border);
      border-radius: 7px;
      padding: 9px 11px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
    }

    .stat-box {
      background: var(--bg-input);
      border: 1px solid var(--border);
      border-radius: 8px;
      padding: 12px;
      text-align: center;
    }
    .stat-val {
      font-size: 19px;
      font-weight: 900;
      font-family: var(--font-mono);
      color: var(--gold);
    }
    .stat-lbl {
      font-size: 10.5px;
      color: var(--text-muted);
      font-weight: 700;
      text-transform: uppercase;
      margin-top: 2px;
    }

    /* Scale Preset Pills */
    .scale-row {
      display: grid;
      grid-template-columns: repeat(5, 1fr);
      gap: 8px;
    }
    .scale-btn {
      padding: 9px 8px;
      background: var(--bg-input);
      border: 1px solid var(--border-bright);
      border-radius: 7px;
      color: var(--text-main);
      cursor: pointer;
      font-weight: 800;
      font-size: 12px;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 2px;
      transition: all 0.14s;
    }
    .scale-btn span { font-size: 10px; font-weight: 500; color: var(--text-muted); }
    .scale-btn:hover { border-color: var(--gold); }
    .scale-btn.active {
      background: rgba(245, 194, 66, 0.18);
      border-color: var(--gold);
      color: var(--gold);
    }

    /* Toast */
    .toast-stack {
      position: fixed;
      bottom: 20px;
      right: 22px;
      display: flex;
      flex-direction: column;
      gap: 8px;
      z-index: 9999;
      pointer-events: none;
    }
    .toast {
      background: #131d31;
      border: 1px solid var(--border-bright);
      border-left: 4px solid var(--success);
      color: #fff;
      padding: 10px 16px;
      border-radius: 8px;
      font-size: 12.5px;
      font-weight: 600;
      box-shadow: 0 12px 30px rgba(0, 0, 0, 0.5);
      pointer-events: auto;
      animation: toastIn 0.2s ease;
    }
    @keyframes toastIn {
      from { opacity: 0; transform: translateY(12px); }
      to { opacity: 1; transform: translateY(0); }
    }

    @media (max-width: 960px) {
      .workspace { flex-direction: column; }
      .sidebar { width: 100%; height: auto; max-height: 210px; border-right: none; border-bottom: 1px solid var(--border); }
      .nav-list { flex-direction: row; overflow-x: auto; padding: 8px; }
      .nav-item { min-width: 170px; }
      .sidebar-search, .sidebar-footer { display: none; }
      .grid-2, .grid-3, .grid-4, .toggle-grid, .theme-grid, .stinger-grid { grid-template-columns: 1fr; }
      .macro-action-row { grid-template-columns: 1fr; }
      .content-pane { padding: 16px; }
    }
  </style>
</head>
<body>
<div class="settings-shell">
  <!-- TOP HEADER -->
  <header class="topbar">
    <div class="brand-group">
      <div class="brand-logo" style="padding:2px; background:rgba(11,31,75,0.9); border:1.5px solid var(--gold);"><img src="./assets/logo-sib.png" alt="SIB Logo" style="width:100%; height:100%; object-fit:contain; border-radius:50%;"></div>
      <div class="brand-title">
        <span>⚙️ MEGA OBS STUDIO — SETTINGS CENTER</span>
        <span class="brand-sub">Unified Configuration • OBS WebSocket v5 • Church HUD • Easyslides Lyrics (by MIKE • pprz.net)</span>
      </div>
    </div>

    <div class="topbar-actions">
      <span class="dirty-pill" id="dirtyPill">● Perubahan Belum Disimpan / Unsaved Changes</span>
      <button type="button" class="btn btn-gold btn-sm" id="btnTopSave" onclick="saveCurrentTab()">💾 Save Current Tab (Ctrl+S)</button>
      <a href="presets_editor.php" target="_blank" class="btn btn-sm standalone-only">📋 Presets</a>
      <a href="lyrics_editor.php" target="_blank" class="btn btn-sm standalone-only">🎵 Lyric DB</a>
      <a href="index.php" class="btn btn-primary btn-sm standalone-only" id="btnBackConsole">← Live Console</a>
    </div>
  </header>

  <div class="workspace">
    <!-- SIDEBAR -->
    <aside class="sidebar">
      <div class="sidebar-search">
        <input type="search" id="settingsSearchInput" placeholder="🔍 Cari tetapan / Filter tabs..." oninput="filterSettingsNav(this.value)">
      </div>

      <nav class="nav-list" id="settingsNavList">
        <button type="button" class="nav-item" data-tab="obs" data-keywords="obs websocket ip port password fps canvas grid safe osd startup auto connect countdown" onclick="switchSettingsTab('obs')">
          <span class="nav-icon">📡</span>
          <span class="nav-text">
            <span class="nav-title">OBS &amp; Studio Stage</span>
            <span class="nav-desc">WebSocket v5, Preview FPS, Canvas</span>
          </span>
        </button>

        <button type="button" class="nav-item" data-tab="macros" data-keywords="macro deck shortcut button go live cut replay mute unmute action" onclick="switchSettingsTab('macros')">
          <span class="nav-icon">⚡</span>
          <span class="nav-text">
            <span class="nav-title">Broadcast Macros</span>
            <span class="nav-desc">One-Touch OBS Action Deck</span>
          </span>
        </button>

        <button type="button" class="nav-item" data-tab="church" data-keywords="church gereja identity branding logo qr duitnow bank offering social facebook youtube whatsapp" onclick="switchSettingsTab('church')">
          <span class="nav-icon">⛪</span>
          <span class="nav-text">
            <span class="nav-title">Church Identity &amp; Assets</span>
            <span class="nav-desc">Logo, QR Upload, Bank, Socials</span>
          </span>
        </button>

        <button type="button" class="nav-item" data-tab="hud" data-keywords="hud theme color header live clock timezone chime scale scripture sermon speaker ticker lower third font" onclick="switchSettingsTab('hud')">
          <span class="nav-icon">🎨</span>
          <span class="nav-text">
            <span class="nav-title">HUD Theme &amp; Layout</span>
            <span class="nav-desc">Theme, Header, Clock, Lower-Thirds</span>
          </span>
        </button>

        <button type="button" class="nav-item" data-tab="lyrics" data-keywords="easyslides multicast 9701 lyric overlay sqlite database db font color opacity stage" onclick="switchSettingsTab('lyrics')">
          <span class="nav-icon">🎵</span>
          <span class="nav-text">
            <span class="nav-title">Easyslides &amp; Lyrics</span>
            <span class="nav-desc">Multicast 9701, Style, Default DB</span>
          </span>
        </button>

        <button type="button" class="nav-item" data-tab="urls" data-keywords="obs browser source url 1080p lan ip overlay link copy stinger transition video webm transparent alpha" onclick="switchSettingsTab('urls')">
          <span class="nav-icon">🔗</span>
          <span class="nav-text">
            <span class="nav-title">OBS URLs &amp; Stingers</span>
            <span class="nav-desc">1080p Overlays, LAN IP &amp; Stingers</span>
          </span>
        </button>

        <button type="button" class="nav-item" data-tab="system" data-keywords="security admin password backup restore export import reset factory diagnostics php health snapshots" onclick="switchSettingsTab('system')">
          <span class="nav-icon">🔐</span>
          <span class="nav-text">
            <span class="nav-title">Security, Backup &amp; Health</span>
            <span class="nav-desc">Password, JSON Backup, Diagnostics</span>
          </span>
        </button>
      </nav>

      <div class="sidebar-footer">
        <div class="mini-status-row">
          <span>Easyslides TCP:</span>
          <span class="pill pill-warn" id="sideMcStatus">IDLE</span>
        </div>
        <div class="mini-status-row">
          <span>PHP / SQLite DBs:</span>
          <span class="mono" id="sideEnvSummary" style="color:#e2e8f0;">--</span>
        </div>
        <div style="border-top:1px solid var(--border); padding-top:6px; font-size:10px; color:var(--text-dim);">
          © 2026 <strong style="color:var(--gold);">MIKE</strong> (mikex16) • <a href="https://pprz.net" target="_blank" style="color:#38bdf8; text-decoration:none;">pprz.net</a>
        </div>
      </div>
    </aside>

    <!-- MAIN CONTENT PANE -->
    <main class="content-pane">
      <div class="content-inner">

        <!-- =================================================================
             TAB 1: OBS WEBSOCKET v5, STAGE CANVAS & APP PREFERENCES
             ================================================================= -->
        <section class="tab-section" id="tab-obs">
          <div class="section-hero">
            <div>
              <h1>📡 OBS WebSocket v5 &amp; Studio Stage</h1>
              <p>Konfigurasi sambungan OBS Studio WebSocket v5, kadar segar semula kanvas pratonton, dan kelakuan mula aplikasi.</p>
            </div>
            <button type="button" class="btn btn-gold" onclick="saveObsAndAppSettings()">💾 Simpan Tetapan OBS</button>
          </div>

          <!-- OBS Connection Card -->
          <div class="card card-accent-blue">
            <div class="card-header">
              <div>
                <div class="card-title">🔌 Sambungan OBS WebSocket v5 (config.json)</div>
                <div class="card-sub">Aktifkan di OBS Studio → Tools → WebSocket Server Settings (Default Port 4455)</div>
              </div>
              <button type="button" class="btn btn-primary btn-sm" id="btnTestObsPing" onclick="testObsConnection()">⚡ Uji Sambungan (Ping OBS)</button>
            </div>

            <div class="grid-3">
              <div class="field">
                <label>OBS Host IP Address</label>
                <input type="text" id="obsHost" class="mono" placeholder="127.0.0.1 atau 192.168.0.x" oninput="markDirty()">
              </div>
              <div class="field">
                <label>WebSocket Port</label>
                <input type="number" id="obsPort" class="mono" min="1" max="65535" value="4455" oninput="markDirty()">
              </div>
              <div class="field">
                <label>Transport Mode</label>
                <select id="obsConnMode" onchange="markDirty()">
                  <option value="auto">Auto (Direct WS + PHP Fallback)</option>
                  <option value="direct">Direct Browser WebSocket Only</option>
                  <option value="php">PHP Server Bridge Only</option>
                </select>
              </div>
            </div>

            <div class="field">
              <label>OBS WebSocket Server Password</label>
              <div class="input-row">
                <input type="password" id="obsPassword" class="mono" placeholder="Kosongkan jika authentication dimatikan" oninput="markDirty()">
                <button type="button" class="btn btn-sm" onclick="togglePassField('obsPassword', this)">👁 Tunjuk</button>
              </div>
            </div>

            <div class="status-banner" id="obsPingBanner">
              <span>Klik <strong>"Uji Sambungan (Ping OBS)"</strong> untuk mengesahkan sambungan PHP Bridge ke OBS Studio anda.</span>
              <span class="pill pill-info" id="obsPingBadge">READY</span>
            </div>
          </div>

          <!-- Stage Preview & Canvas Defaults -->
          <div class="card">
            <div class="card-header">
              <div>
                <div class="card-title">🖥️ Paparan Kanvas &amp; Pratonton Stage (HTML5 Monitor)</div>
                <div class="card-sub">Laraskan kualiti screenshot pratonton dan overlay panduan lalai pada konsol utama</div>
              </div>
            </div>

            <div class="grid-3">
              <div class="field">
                <label>Preview Refresh Rate (FPS)</label>
                <select id="obsPreviewFps" onchange="markDirty()">
                  <option value="0">0 FPS (Paused / Manual Only)</option>
                  <option value="2">2 FPS (Low CPU / LAN)</option>
                  <option value="5">5 FPS (Balanced)</option>
                  <option value="8">8 FPS (Recommended)</option>
                  <option value="12">12 FPS (Smooth)</option>
                  <option value="15">15 FPS (High)</option>
                  <option value="24">24 FPS (Ultra / Local PC)</option>
                </select>
              </div>
              <div class="field">
                <label>Preview Resolution Width</label>
                <select id="obsPreviewWidth" onchange="markDirty()">
                  <option value="640">640 px (Fastest / Low Bandwidth)</option>
                  <option value="854">854 px (480p)</option>
                  <option value="960">960 px (Recommended HD Half)</option>
                  <option value="1280">1280 px (720p Sharp)</option>
                  <option value="1920">1920 px (1080p Full)</option>
                </select>
              </div>
              <div class="field">
                <label>Screenshot Image Format</label>
                <select id="obsPreviewFormat" onchange="markDirty()">
                  <option value="jpg">JPEG (Fastest &amp; Smallest)</option>
                  <option value="webp">WebP (Balanced)</option>
                  <option value="png">PNG (Lossless / Larger)</option>
                </select>
              </div>
            </div>

            <div class="toggle-grid">
              <label class="toggle-card">
                <span class="toggle-meta">
                  <span class="toggle-title">🔲 Layer Bounding Boxes</span>
                  <span class="toggle-desc">Papar kotak interaksi drag &amp; resize sumber OBS</span>
                </span>
                <span class="switch"><input type="checkbox" id="obsShowBoxes" onchange="markDirty()"><span class="slider-pill"></span></span>
              </label>

              <label class="toggle-card">
                <span class="toggle-meta">
                  <span class="toggle-title">⊞ Rule-of-Thirds Grid</span>
                  <span class="toggle-desc">Garis panduan komposisi 3×3 di atas monitor</span>
                </span>
                <span class="switch"><input type="checkbox" id="obsShowGrid" onchange="markDirty()"><span class="slider-pill"></span></span>
              </label>

              <label class="toggle-card">
                <span class="toggle-meta">
                  <span class="toggle-title">🎯 Broadcast Safe Zones</span>
                  <span class="toggle-desc">Sempadan Title Safe (90%) &amp; Action Safe (93%)</span>
                </span>
                <span class="switch"><input type="checkbox" id="obsShowSafeZones" onchange="markDirty()"><span class="slider-pill"></span></span>
              </label>

              <label class="toggle-card">
                <span class="toggle-meta">
                  <span class="toggle-title">📊 Telemetry OSD</span>
                  <span class="toggle-desc">Papar FPS, CPU, bitrate dan status siaran di skrin</span>
                </span>
                <span class="switch"><input type="checkbox" id="obsShowOsd" onchange="markDirty()"><span class="slider-pill"></span></span>
              </label>
            </div>
          </div>

          <!-- Startup & App Behavior -->
          <div class="card">
            <div class="card-header">
              <div>
                <div class="card-title">🚀 Kelakuan Mula Aplikasi (data/app_settings.json)</div>
                <div class="card-sub">Tetapan pemulaan automatik dan nilai lalai untuk konsol operator</div>
              </div>
            </div>

            <div class="toggle-grid">
              <label class="toggle-card">
                <span class="toggle-meta">
                  <span class="toggle-title">Auto-Connect OBS WebSocket</span>
                  <span class="toggle-desc">Sambung automatik ke OBS apabila konsol utama dibuka</span>
                </span>
                <span class="switch"><input type="checkbox" id="appAutoConnectObs" onchange="markDirty()"><span class="slider-pill"></span></span>
              </label>

              <label class="toggle-card">
                <span class="toggle-meta">
                  <span class="toggle-title">Auto-Connect Easyslides TCP</span>
                  <span class="toggle-desc">Sambung automatik ke IP &amp; Port Easyslides apabila konsol dibuka</span>
                </span>
                <span class="switch"><input type="checkbox" id="appAutoStartMc" onchange="markDirty()"><span class="slider-pill"></span></span>
              </label>
            </div>

            <div class="grid-2">
              <div class="field">
                <label>
                  <span>Default Countdown Timer (Saat / Seconds)</span>
                  <span class="mono" style="color:var(--gold);" id="appCountdownLabel">05:00</span>
                </label>
                <div class="input-row">
                  <input type="number" id="appDefaultCountdown" min="30" max="3600" step="30" value="300" oninput="updateCountdownLabel(); markDirty();">
                  <button type="button" class="btn btn-xs" onclick="setDefaultCountdown(180)">3m</button>
                  <button type="button" class="btn btn-xs" onclick="setDefaultCountdown(300)">5m</button>
                  <button type="button" class="btn btn-xs" onclick="setDefaultCountdown(600)">10m</button>
                  <button type="button" class="btn btn-xs" onclick="setDefaultCountdown(900)">15m</button>
                </div>
              </div>

              <div class="field">
                <label>Preferred Language (Bahasa Antara Muka)</label>
                <select id="appUiLang" onchange="markDirty()">
                  <option value="both">🇲🇾 BM + 🇬🇧 EN (Dwibahasa / Bilingual)</option>
                  <option value="bm">🇲🇾 Bahasa Melayu Sahaja</option>
                  <option value="en">🇬🇧 English Only</option>
                </select>
              </div>
            </div>
          </div>
        </section>

        <!-- =================================================================
             TAB 2: BROADCAST MACROS EDITOR
             ================================================================= -->
        <section class="tab-section" id="tab-macros">
          <div class="section-hero">
            <div>
              <h1>⚡ Broadcast Macro Deck Editor</h1>
              <p>Ubah suai butang pintasan satu sentuhan (One-Touch Macro Strip) di bawah monitor OBS konsol utama.</p>
            </div>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
              <button type="button" class="btn btn-sm" onclick="addNewMacro()">+ Tambah Macro</button>
              <button type="button" class="btn btn-danger btn-sm" onclick="resetDefaultMacros()">↺ Reset Default Macros</button>
              <button type="button" class="btn btn-gold" onclick="saveMacros()">💾 Simpan Macros</button>
            </div>
          </div>

          <div class="card card-accent-gold">
            <div class="card-header">
              <div>
                <div class="card-title">👀 Pratonton Bar Macro (Live Preview)</div>
                <div class="card-sub">Susunan dan warna butang yang dipaparkan pada konsol utama</div>
              </div>
              <span class="pill pill-info" id="macroCountPill">0 MACROS</span>
            </div>
            <div class="macro-preview-bar" id="macroPreviewBar"></div>
          </div>

          <div id="macroEditorList" style="display:flex; flex-direction:column; gap:12px;"></div>
        </section>

        <!-- =================================================================
             TAB 3: CHURCH IDENTITY, ASSETS (LOGO & QR) & BANK INFO
             ================================================================= -->
        <section class="tab-section" id="tab-church">
          <div class="section-hero">
            <div>
              <h1>⛪ Church Identity, Assets &amp; Offering</h1>
              <p>Urus nama gereja, maklumat acara, muat naik logo gereja &amp; kod QR DuitNow, maklumat bank, serta media sosial.</p>
            </div>
            <button type="button" class="btn btn-gold" onclick="saveChurchHudSettings()">💾 Simpan &amp; Selaras LIVE</button>
          </div>

          <!-- Visual Assets Upload -->
          <div class="card card-accent-gold">
            <div class="card-header">
              <div>
                <div class="card-title">🖼️ Aset Visual Siaran (Logo Gereja &amp; Kod QR Persembahan)</div>
                <div class="card-sub">Muat naik gambar PNG/JPG/WEBP (maks 5MB). Perubahan dipaparkan terus pada HUD tanpa reload OBS!</div>
              </div>
            </div>

            <div class="grid-2">
              <!-- Church Logo -->
              <div class="asset-card">
                <div style="display:flex; justify-content:space-between; align-items:center;">
                  <strong style="font-size:12.5px; color:var(--gold);">🏛️ Logo Gereja (Church Logo)</strong>
                  <button type="button" class="btn btn-xs" onclick="resetAsset('logo')">↺ Reset Default</button>
                </div>
                <div class="asset-preview-box">
                  <img id="previewChurchLogo" src="./assets/logo-sib.png" alt="Church Logo Preview">
                </div>
                <div class="mono" id="pathChurchLogo" style="font-size:10.5px; color:var(--text-muted); word-break:break-all;">./assets/logo-sib.png</div>
                <label class="btn btn-primary btn-sm" style="cursor:pointer;">
                  📤 Muat Naik Logo Baru (PNG/JPG/WEBP)
                  <input type="file" id="uploadLogoInput" accept="image/png,image/jpeg,image/webp,image/gif" style="display:none;" onchange="uploadAssetFile('logo', this)">
                </label>
              </div>

              <!-- DuitNow QR -->
              <div class="asset-card">
                <div style="display:flex; justify-content:space-between; align-items:center;">
                  <strong style="font-size:12.5px; color:var(--gold);">📱 Kod QR Persembahan (DuitNow QR)</strong>
                  <button type="button" class="btn btn-xs" onclick="resetAsset('qr')">↺ Reset Default</button>
                </div>
                <div class="asset-preview-box">
                  <img id="previewGivingQr" src="./assets/qr-offering.jpg" alt="Offering QR Preview">
                </div>
                <div class="mono" id="pathGivingQr" style="font-size:10.5px; color:var(--text-muted); word-break:break-all;">./assets/qr-offering.jpg</div>
                <label class="btn btn-primary btn-sm" style="cursor:pointer;">
                  📤 Muat Naik Gambar QR Baru (PNG/JPG/WEBP)
                  <input type="file" id="uploadQrInput" accept="image/png,image/jpeg,image/webp,image/gif" style="display:none;" onchange="uploadAssetFile('qr', this)">
                </label>
              </div>
            </div>
          </div>

          <!-- Church Identity -->
          <div class="card">
            <div class="card-header">
              <div>
                <div class="card-title">🏛️ Identiti Gereja &amp; Teks Skrin Utama</div>
                <div class="card-sub">Digunakan pada Top Header, Scene Starting Soon, Scene Rehat &amp; Bar Bawah</div>
              </div>
            </div>

            <div class="grid-2">
              <div class="field">
                <label>Nama Gereja / Tajuk Utama (Church Name)</label>
                <input type="text" id="chChurchName" oninput="markDirty()">
              </div>
              <div class="field">
                <label>Tajuk Ibadah / Lencana Tengah (Service Title)</label>
                <input type="text" id="chServiceTitle" oninput="markDirty()">
              </div>
            </div>

            <div class="grid-2">
              <div class="field">
                <label>Sub-Tajuk / Lokasi &amp; Tarikh (Service Subtitle)</label>
                <input type="text" id="chServiceSubtitle" oninput="markDirty()">
              </div>
              <div class="field">
                <label>Moto / Tema Gereja (Church Motto)</label>
                <input type="text" id="chChurchMotto" oninput="markDirty()">
              </div>
            </div>

            <div class="grid-2">
              <div class="field">
                <label>Tajuk Skrin Starting Soon (Landing Title)</label>
                <input type="text" id="chLandingTitle" oninput="markDirty()">
              </div>
              <div class="field">
                <label>Sub-Tajuk Starting Soon (Landing Subtitle)</label>
                <input type="text" id="chLandingSubtitle" oninput="markDirty()">
              </div>
            </div>

            <div class="grid-2">
              <div class="field">
                <label>Tajuk Skrin Rehat (Break Scene Title)</label>
                <input type="text" id="chBreakTitle" oninput="markDirty()">
              </div>
              <div class="field">
                <label>Penerangan Skrin Rehat (Break Description)</label>
                <input type="text" id="chBreakDesc" oninput="markDirty()">
              </div>
            </div>
          </div>

          <!-- Offering & Bank Transfer -->
          <div class="card">
            <div class="card-header">
              <div>
                <div class="card-title">💰 Maklumat Persembahan &amp; Kod QR Lalai</div>
                <div class="card-sub">Dipaparkan pada Scene Break &amp; Lower-Third Persembahan (Hotkey O)</div>
              </div>
            </div>

            <div class="grid-2">
              <div class="field">
                <label>Nama Bank (Bank Name)</label>
                <input type="text" id="chGivingBank" oninput="markDirty()">
              </div>
              <div class="field">
                <label>Nombor Akaun (Account Number)</label>
                <input type="text" id="chGivingAccount" class="mono" oninput="markDirty()">
              </div>
            </div>

            <div class="grid-2">
              <div class="field">
                <label>Nama Akaun (Account Holder Name)</label>
                <input type="text" id="chGivingName" oninput="markDirty()">
              </div>
              <div class="field">
                <label>Rujukan (Reference Label)</label>
                <input type="text" id="chGivingRef" oninput="markDirty()">
              </div>
            </div>

            <div class="grid-2">
              <div class="field">
                <label>Kedudukan QR Lalai (Default QR Position)</label>
                <select id="chGivingPosMode" onchange="toggleCustomQrRow(); markDirty();">
                  <option value="bottom-right">Bottom-Right (Kanan Bawah)</option>
                  <option value="center">Center / Middle Spotlight (Tengah Skrin)</option>
                  <option value="bottom-left">Bottom-Left (Kiri Bawah)</option>
                  <option value="top-right">Top-Right (Kanan Atas)</option>
                  <option value="top-left">Top-Left (Kiri Atas)</option>
                  <option value="custom">Custom X% / Y% (Bebas)</option>
                </select>
              </div>
              <div class="field">
                <label>
                  <span>Saiz QR Lalai (QR Size)</span>
                  <span class="mono" style="color:var(--gold);" id="chGivingQrSizeVal">150px</span>
                </label>
                <input type="range" id="chGivingQrSize" min="70" max="380" step="4" value="150" oninput="document.getElementById('chGivingQrSizeVal').textContent=this.value+'px'; markDirty();">
              </div>
            </div>

            <div class="grid-2" id="chCustomQrRow" style="display:none; background:var(--bg-input); padding:10px; border-radius:8px; border:1px solid var(--border);">
              <div class="field">
                <label><span>Custom X Horizontal</span><span class="mono" style="color:var(--gold);" id="chGivingPosXVal">50%</span></label>
                <input type="range" id="chGivingPosX" min="8" max="92" value="50" oninput="document.getElementById('chGivingPosXVal').textContent=this.value+'%'; markDirty();">
              </div>
              <div class="field">
                <label><span>Custom Y Vertical</span><span class="mono" style="color:var(--gold);" id="chGivingPosYVal">50%</span></label>
                <input type="range" id="chGivingPosY" min="10" max="90" value="50" oninput="document.getElementById('chGivingPosYVal').textContent=this.value+'%'; markDirty();">
              </div>
            </div>
          </div>

          <!-- Social Media -->
          <div class="card">
            <div class="card-header">
              <div>
                <div class="card-title">🌐 Media Sosial &amp; Saluran Gereja</div>
                <div class="card-sub">Dipaparkan pada footer skrin Starting Soon, Sermon, Break &amp; Ending</div>
              </div>
            </div>
            <div class="grid-3">
              <div class="field">
                <label>Facebook Page</label>
                <input type="text" id="chSocialFb" oninput="markDirty()">
              </div>
              <div class="field">
                <label>YouTube Channel</label>
                <input type="text" id="chSocialYt" oninput="markDirty()">
              </div>
              <div class="field">
                <label>WhatsApp Gereja</label>
                <input type="text" id="chSocialWa" oninput="markDirty()">
              </div>
            </div>
          </div>
        </section>

        <!-- =================================================================
             TAB 4: HUD THEME, HEADER BAR, CLOCK & LOWER-THIRD TYPOGRAPHY
             ================================================================= -->
        <section class="tab-section" id="tab-hud">
          <div class="section-hero">
            <div>
              <h1>🎨 HUD Theme, Header, Clock &amp; Typography</h1>
              <p>Sesuaikan tema warna HUD, saiz skala serentak, bar header LIVE &amp; jam, zon masa, serta gaya lalai semua lower-third.</p>
            </div>
            <button type="button" class="btn btn-gold" onclick="saveChurchHudSettings()">💾 Simpan &amp; Selaras LIVE</button>
          </div>

          <!-- Sacred Color Theme Picker -->
          <div class="card card-accent-gold">
            <div class="card-header">
              <div>
                <div class="card-title">🌈 Tema Warna Siaran (Sacred Color Theme)</div>
                <div class="card-sub">Pilih tema warna untuk semua 5 scene HUD dan bingkai emas</div>
              </div>
            </div>
            <input type="hidden" id="hudTheme" value="natal-christmas">
            <div class="theme-grid" id="themeSwatchGrid">
              <div class="theme-swatch" data-theme="natal-christmas" onclick="selectHudTheme('natal-christmas')">
                <div class="swatch-dot" style="background:linear-gradient(135deg,#040d28 0%,#1d4ed8 42%,#dc2626 72%,#f5c242 100%);"></div>
                <div><div class="swatch-name">🎄 Natal 2026 (Marahang)</div><div class="swatch-sub">Royal Blue, Crimson &amp; Gold</div></div>
              </div>
              <div class="theme-swatch" data-theme="natal-blue" onclick="selectHudTheme('natal-blue')">
                <div class="swatch-dot" style="background:linear-gradient(135deg,#0f295c,#1e40af,#f5c242);"></div>
                <div><div class="swatch-name">Natal Blue &amp; Gold</div><div class="swatch-sub">Royal Blue + Gold</div></div>
              </div>
              <div class="theme-swatch" data-theme="celestial-gold" onclick="selectHudTheme('celestial-gold')">
                <div class="swatch-dot" style="background:linear-gradient(135deg,#1e1b12,#713f12,#f5c242);"></div>
                <div><div class="swatch-name">Celestial Gold</div><div class="swatch-sub">Warm Gold Sanctuary</div></div>
              </div>
              <div class="theme-swatch" data-theme="royal-purple" onclick="selectHudTheme('royal-purple')">
                <div class="swatch-dot" style="background:linear-gradient(135deg,#2e1065,#6b21a8,#f5c242);"></div>
                <div><div class="swatch-name">Royal Purple</div><div class="swatch-sub">Majestic Worship</div></div>
              </div>
              <div class="theme-swatch" data-theme="heavenly-blue" onclick="selectHudTheme('heavenly-blue')">
                <div class="swatch-dot" style="background:linear-gradient(135deg,#0c4a6e,#0284c7,#7dd3fc);"></div>
                <div><div class="swatch-name">Heavenly Blue</div><div class="swatch-sub">Sky &amp; Cyan Glow</div></div>
              </div>
              <div class="theme-swatch" data-theme="sacred-crimson" onclick="selectHudTheme('sacred-crimson')">
                <div class="swatch-dot" style="background:linear-gradient(135deg,#450a0a,#991b1b,#fbbf24);"></div>
                <div><div class="swatch-name">Sacred Crimson</div><div class="swatch-sub">Deep Red &amp; Gold</div></div>
              </div>
              <div class="theme-swatch" data-theme="minimal-slate" onclick="selectHudTheme('minimal-slate')">
                <div class="swatch-dot" style="background:linear-gradient(135deg,#0f172a,#334155,#cbd5e1);"></div>
                <div><div class="swatch-name">Minimal Slate</div><div class="swatch-sub">Clean Modern Studio</div></div>
              </div>
            </div>
          </div>

          <!-- Master Scale Presets -->
          <div class="card">
            <div class="card-header">
              <div>
                <div class="card-title">📐 Master All-Overlays Size Preset</div>
                <div class="card-sub">Laraskan saiz tulisan Header, Verse, Sermon, Ticker &amp; QR sekali gus untuk TV atau skrin telefon</div>
              </div>
            </div>
            <input type="hidden" id="hudMasterScale" value="M">
            <div class="scale-row" id="masterScaleRow">
              <button type="button" class="scale-btn" data-scale="S" onclick="applyMasterScale('S')">S (TV)<span>18–24px • QR 96px</span></button>
              <button type="button" class="scale-btn" data-scale="M" onclick="applyMasterScale('M')">M (Std HD)<span>24–32px • QR 125px</span></button>
              <button type="button" class="scale-btn" data-scale="L" onclick="applyMasterScale('L')">L 📱 Phone<span>30–40px • QR 175px</span></button>
              <button type="button" class="scale-btn" data-scale="XL" onclick="applyMasterScale('XL')">XL 🔥 Max<span>36–50px • QR 225px</span></button>
              <button type="button" class="scale-btn" data-scale="XXL" onclick="applyMasterScale('XXL')">XXL Stage<span>42–58px • QR 275px</span></button>
            </div>
          </div>

          <!-- Top Header Bar & Clock -->
          <div class="card">
            <div class="card-header">
              <div>
                <div class="card-title">🏛️ Top Header Bar, Jam Masa Nyata &amp; Audio Chime</div>
                <div class="card-sub">Kawal bar atas (Logo, Nama Gereja, Lencana LIVE, Jam &amp; Tarikh) serta bunyi loceng tamat countdown</div>
              </div>
            </div>

            <div class="grid-3">
              <div class="field">
                <label>Gaya Header (Header Style)</label>
                <select id="hudHeaderStyle" onchange="markDirty()">
                  <optgroup label="✨ Kompak / Sudut / Terapung (Bukan Bar Panjang)">
                    <option value="split-corners">◫ Split Floating Corners (Kiri &amp; Kanan Asing)</option>
                    <option value="twin-capsules">💊 Twin Glass Capsules (2 Pil Terapung)</option>
                    <option value="broadcast-bug-left">📺 TV Corner Bug (Lencana Kiri + Jam Kanan)</option>
                    <option value="compact-left-stack">↙ Compact Top-Left Stack (Semua di Kiri Atas)</option>
                    <option value="compact-right-stack">↘ Compact Top-Right Stack (Semua di Kanan Atas)</option>
                    <option value="center-island">🏝️ Floating Center Island (Pulau Tengah Kompak)</option>
                    <option value="tv-news-flags">📡 TV Broadcast Slanted Flags (Gaya Berita TV)</option>
                    <option value="sacred-crest-badge">🛡️ Sacred Crest &amp; Ribbon (Lencana Gereja)</option>
                    <option value="minimal-logo-live">✨ Minimal Floating (Logo &amp; Jam Tanpa Kotak)</option>
                  </optgroup>
                  <optgroup label="📏 Bar Panjang Klasik (Full-Width Bar)">
                    <option value="solid-gold">Solid Navy &amp; Gold Card (Bar Klasik)</option>
                    <option value="full-top-bar">Full-Width TV Top Banner (Tepi ke Tepi)</option>
                    <option value="royal-gradient">Royal Blue Capsule Bar (Bar Panjang)</option>
                    <option value="cinema-clean">Cinema Shadow Row (Tanpa Kotak)</option>
                  </optgroup>
                </select>
              </div>
              <div class="field">
                <label>Teks Lencana LIVE</label>
                <input type="text" id="hudLiveBadgeText" value="LIVE" oninput="markDirty()">
              </div>
              <div class="field">
                <label>Zon Masa Jam (Clock Timezone)</label>
                <select id="hudClockTimezone" onchange="markDirty()">
                  <option value="Asia/Kuching">Asia/Kuching — Sabah/Sarawak (GMT+8)</option>
                  <option value="Asia/Kuala_Lumpur">Asia/Kuala_Lumpur — Malaysia (GMT+8)</option>
                  <option value="Asia/Singapore">Asia/Singapore — Singapore (GMT+8)</option>
                  <option value="Asia/Jakarta">Asia/Jakarta — WIB (GMT+7)</option>
                  <option value="Asia/Makassar">Asia/Makassar — WITA (GMT+8)</option>
                  <option value="Asia/Jayapura">Asia/Jayapura — WIT (GMT+9)</option>
                  <option value="UTC">UTC (GMT+0)</option>
                </select>
              </div>
            </div>

            <div class="grid-2">
              <div class="field">
                <label><span>Saiz Tulisan Header</span><span class="mono" style="color:var(--gold);" id="hudHeaderFontVal">24px</span></label>
                <input type="range" id="hudHeaderFontSize" min="16" max="44" value="24" oninput="document.getElementById('hudHeaderFontVal').textContent=this.value+'px'; markDirty();">
              </div>
              <div class="field">
                <label><span>Kelegapan Latar Header (Opacity)</span><span class="mono" style="color:var(--gold);" id="hudHeaderOpVal">94%</span></label>
                <input type="range" id="hudHeaderOpacity" min="0" max="1.0" step="0.02" value="0.94" oninput="document.getElementById('hudHeaderOpVal').textContent=Math.round(this.value*100)+'%'; markDirty();">
              </div>
            </div>

            <div class="toggle-grid">
              <label class="toggle-card">
                <span class="toggle-meta"><span class="toggle-title">🏛️ Papar Top Header Bar</span><span class="toggle-desc">Hidup/matikan bar header secara lalai</span></span>
                <span class="switch"><input type="checkbox" id="hudHeaderVisible" onchange="markDirty()"><span class="slider-pill"></span></span>
              </label>
              <label class="toggle-card">
                <span class="toggle-meta"><span class="toggle-title">🔴 Tunjuk Lencana LIVE</span><span class="toggle-desc">Papar titik merah berkelip + teks LIVE</span></span>
                <span class="switch"><input type="checkbox" id="hudHeaderShowLive" onchange="markDirty()"><span class="slider-pill"></span></span>
              </label>
              <label class="toggle-card">
                <span class="toggle-meta"><span class="toggle-title">🕒 Tunjuk Jam &amp; Tarikh</span><span class="toggle-desc">Papar masa sebenar &amp; tarikh Bahasa Melayu</span></span>
                <span class="switch"><input type="checkbox" id="hudHeaderShowClock" onchange="markDirty()"><span class="slider-pill"></span></span>
              </label>
              <label class="toggle-card">
                <span class="toggle-meta"><span class="toggle-title">🏷️ Tunjuk Lencana Tengah</span><span class="toggle-desc">Papar pil tajuk ibadah di tengah header</span></span>
                <span class="switch"><input type="checkbox" id="hudHeaderShowCenterPill" onchange="markDirty()"><span class="slider-pill"></span></span>
              </label>
              <label class="toggle-card">
                <span class="toggle-meta"><span class="toggle-title">⏱️ Format Jam 24-Jam</span><span class="toggle-desc">Matikan untuk format 12-Jam (AM/PM)</span></span>
                <span class="switch"><input type="checkbox" id="hudClock24h" onchange="markDirty()"><span class="slider-pill"></span></span>
              </label>
              <label class="toggle-card">
                <span class="toggle-meta"><span class="toggle-title">🔔 Bunyi Chime Tamat Countdown</span><span class="toggle-desc">Mainkan kord loceng Web Audio apabila 00:00</span></span>
                <span class="switch"><input type="checkbox" id="hudChimeEnabled" onchange="markDirty()"><span class="slider-pill"></span></span>
              </label>
            </div>
          </div>

          <!-- Lower-Third Typography Defaults -->
          <div class="card">
            <div class="card-header">
              <div>
                <div class="card-title">✍️ Gaya &amp; Tipografi Lalai Lower-Thirds</div>
                <div class="card-sub">Tetapan lalai untuk Ayat Firman (Verse), Pengkhotbah (Sermon) dan Marquee Ticker</div>
              </div>
            </div>

            <div style="font-size:11.5px; font-weight:800; color:var(--gold); text-transform:uppercase;">📜 Scripture Verse HUD</div>
            <div class="grid-4">
              <div class="field">
                <label>Versi Alkitab</label>
                <input type="text" id="hudScriptureVersion" value="Alkitab TB" oninput="markDirty()">
              </div>
              <div class="field">
                <label><span>Saiz Tulisan</span><span class="mono" style="color:var(--gold);" id="hudScFontVal">32px</span></label>
                <input type="range" id="hudScriptureFontSize" min="20" max="64" value="32" oninput="document.getElementById('hudScFontVal').textContent=this.value+'px'; markDirty();">
              </div>
              <div class="field">
                <label>Jenis Tulisan</label>
                <select id="hudScriptureFontFamily" onchange="markDirty()">
                  <option value="sans">Modern Sans (Telefon)</option>
                  <option value="display">Broadcast Bold (Outfit)</option>
                  <option value="classic">Classic Serif (Georgia)</option>
                  <option value="serif">Sacred Cinzel (Klasik)</option>
                </select>
              </div>
              <div class="field">
                <label>Gaya Paparan</label>
                <select id="hudScriptureStyle" onchange="markDirty()">
                  <option value="bold-glass">Bold Glass Card</option>
                  <option value="italic-glass">Classic Italic Glass</option>
                  <option value="royal-banner">Royal Gold Banner</option>
                  <option value="cinema-outline">Cinema Subtitle</option>
                  <option value="caps-bold">ALL CAPS Bold</option>
                </select>
              </div>
            </div>

            <div style="font-size:11.5px; font-weight:800; color:var(--gold); text-transform:uppercase; margin-top:6px;">🎤 Sermon &amp; Speaker Lower-Third</div>
            <div class="grid-4">
              <div class="field">
                <label><span>Saiz Tulisan</span><span class="mono" style="color:var(--gold);" id="hudSpFontVal">32px</span></label>
                <input type="range" id="hudSpeakerFontSize" min="20" max="64" value="32" oninput="document.getElementById('hudSpFontVal').textContent=this.value+'px'; markDirty();">
              </div>
              <div class="field">
                <label>Kedudukan Skrin</label>
                <select id="hudSpeakerPos" onchange="markDirty()">
                  <option value="bottom-left">↙ Kiri Bawah (Default)</option>
                  <option value="lower-second">⬆ Lower-Second (Tengah Tinggi)</option>
                  <option value="bottom-center">⬇ Tengah Bawah</option>
                  <option value="bottom-right">↘ Kanan Bawah</option>
                </select>
              </div>
              <div class="field">
                <label>Gaya Paparan</label>
                <select id="hudSpeakerStyle" onchange="markDirty()">
                  <option value="glass-card">Bold Glass Card</option>
                  <option value="royal-banner">Royal Gold Banner</option>
                  <option value="podium-plaque">Podium Center Plaque</option>
                  <option value="cinema-minimal">Cinema Outline</option>
                  <option value="modern-pill">Modern Capsule Pill</option>
                </select>
              </div>
              <div class="field">
                <label>Jenis Tulisan</label>
                <select id="hudSpeakerFontFamily" onchange="markDirty()">
                  <option value="sans">Modern Sans</option>
                  <option value="display">Broadcast Bold (Outfit)</option>
                  <option value="classic">Classic Serif (Georgia)</option>
                  <option value="serif">Sacred Cinzel</option>
                </select>
              </div>
            </div>

            <div style="font-size:11.5px; font-weight:800; color:var(--gold); text-transform:uppercase; margin-top:6px;">📢 Marquee Info Ticker</div>
            <div class="grid-3">
              <div class="field">
                <label>Tajuk Lencana Ticker Lalai</label>
                <input type="text" id="hudTickerBadge" value="INFO GEREJA" oninput="markDirty()">
              </div>
              <div class="field">
                <label><span>Saiz Tulisan Ticker</span><span class="mono" style="color:var(--gold);" id="hudTkFontVal">26px</span></label>
                <input type="range" id="hudTickerFontSize" min="14" max="56" step="2" value="26" oninput="document.getElementById('hudTkFontVal').textContent=this.value+'px'; markDirty();">
              </div>
              <div class="field">
                <label><span>Kelajuan (Tempoh Saat)</span><span class="mono" style="color:var(--gold);" id="hudTkDurVal">28s</span></label>
                <input type="range" id="hudTickerDuration" min="8" max="75" step="2" value="28" oninput="document.getElementById('hudTkDurVal').textContent=this.value+'s'; markDirty();">
              </div>
            </div>
          </div>
        </section>

        <!-- =================================================================
             TAB 5: EASYSLIDES MULTICAST, LYRIC OVERLAY & DEFAULT SQLITE DB
             ================================================================= -->
        <section class="tab-section" id="tab-lyrics">
          <div class="section-hero">
            <div>
              <h1>🎵 Easyslides 5.2 Multicast &amp; Lyric Overlay</h1>
              <p>Tetapkan sambungan TCP Multicast (Port 9701), gaya paparan lirik <code>obs.php</code>, dan pangkalan data SQLite lalai.</p>
            </div>
            <button type="button" class="btn btn-gold" onclick="saveLyricAndDbSettings()">💾 Simpan Tetapan Lirik</button>
          </div>

          <!-- Default SQLite DB -->
          <div class="card card-accent-orange">
            <div class="card-header">
              <div>
                <div class="card-title">🗄️ Pangkalan Data Lirik SQLite Lalai (Default Lyric DB)</div>
                <div class="card-sub">Pangkalan data yang dimuatkan dahulu apabila membuka konsol utama atau DB Studio</div>
              </div>
              <a href="lyrics_editor.php" target="_blank" class="btn btn-orange btn-sm">🎵 Buka DB Studio</a>
            </div>
            <div class="grid-2">
              <div class="field">
                <label>Pilih Default Database (.db)</label>
                <select id="appDefaultDb" onchange="markDirty()"></select>
              </div>
              <div class="field">
                <label>Ringkasan Pangkalan Data</label>
                <div class="status-banner" id="dbSummaryBanner" style="padding:8px 12px;">Memuatkan senarai pangkalan data...</div>
              </div>
            </div>
          </div>

          <!-- Easyslides Multicast TCP Client Connection -->
          <div class="card">
            <div class="card-header">
              <div>
                <div class="card-title">🔌 Sambungan Klien TCP Easyslides 5.2 (Connect to Host:Port)</div>
                <div class="card-sub">MegaOBS menyambung terus sebagai klien TCP ke IP &amp; Port pelayan Easyslides (cth. <code>192.168.0.155:9701</code>)</div>
              </div>
              <div style="display:flex; gap:6px; align-items:center; flex-wrap:wrap;">
                <span class="pill pill-warn" id="mcStatusPill">IDLE</span>
                <button type="button" class="btn btn-primary btn-sm" id="btnTestMcPort" onclick="testEasyslidesPort()">⚡ Uji Port</button>
                <button type="button" class="btn btn-success btn-sm" onclick="controlMulticast('start_daemon')">🔌 Connect to Port</button>
                <button type="button" class="btn btn-danger btn-sm" onclick="controlMulticast('stop_daemon')">⏹ Disconnect</button>
              </div>
            </div>

            <div class="status-banner" id="mcMessageBanner">Masukkan IP &amp; Port Easyslides di bawah, kemudian klik <strong>Uji Port</strong> atau <strong>Connect to Port</strong>.</div>

            <div class="grid-3">
              <div class="field">
                <label>Easyslides Target IP / Host</label>
                <input type="text" id="lyHost" class="mono" placeholder="192.168.0.155 atau 127.0.0.1" oninput="markDirty()">
              </div>
              <div class="field">
                <label>Target TCP Port</label>
                <input type="number" id="lyPort" class="mono" min="1" max="65535" value="9701" oninput="markDirty()">
              </div>
              <div class="field">
                <label>Service Type</label>
                <select id="lyServiceType" onchange="markDirty()">
                  <option value="1">1 — Live Screen (Disyorkan)</option>
                  <option value="0">0 — Stage Display</option>
                </select>
              </div>
            </div>

            <div class="grid-2">
              <div class="field">
                <label>Client Nickname</label>
                <input type="text" id="lyNickname" value="OBS-Overlay" oninput="markDirty()">
              </div>
              <div class="field">
                <label>Multicast Password (Pilihan)</label>
                <div class="input-row">
                  <input type="password" id="lyPassword" class="mono" placeholder="Kosongkan jika tiada" oninput="markDirty()">
                  <button type="button" class="btn btn-sm" onclick="togglePassField('lyPassword', this)">👁</button>
                </div>
              </div>
            </div>
          </div>

          <!-- Lyric Overlay Style + Live Preview -->
          <div class="card">
            <div class="card-header">
              <div>
                <div class="card-title">✨ Gaya Paparan Overlay Lirik (obs.php)</div>
                <div class="card-sub">Pratonton secara langsung bagaimana lirik dipaparkan dalam OBS Studio</div>
              </div>
              <a href="obs.php" target="_blank" class="btn btn-sm">↗ Buka obs.php</a>
            </div>

            <!-- Live Preview Box -->
            <div class="lyric-preview-stage" id="lyricPreviewStage">
              <div class="lyric-preview-box" id="lyricPreviewBox">
                <div id="lyricPreviewMeta" style="display:inline-flex; gap:8px; align-items:center; margin-bottom:8px;">
                  <span id="lyricPreviewSection" style="background:#f97316; color:#fff; font-size:11px; font-weight:800; padding:2px 9px; border-radius:999px;">CHORUS</span>
                  <span id="lyricPreviewTitle" style="background:rgba(15,23,42,0.65); color:#f1f5f9; font-size:11px; font-weight:600; padding:2px 10px; border-radius:999px;">Kebaikan-Mu (Goodness of God)</span>
                </div>
                <div id="lyricPreviewR1" style="font-weight:700; line-height:1.3;">SEUMUR HIDUPKU ENGKAU SETIA,<br>SEUMUR HIDUPKU ENGKAU SANGAT BAIK</div>
                <div id="lyricPreviewR2" style="color:#fde047; font-weight:600; margin-top:4px; font-size:14px;">All my life You have been faithful</div>
              </div>
            </div>

            <div class="grid-4">
              <div class="field">
                <label>Tema Overlay</label>
                <select id="lyTheme" onchange="updateLyricPreview(); markDirty();">
                  <option value="cinema">Cinema Outline (Transparent)</option>
                  <option value="neon-worship">Neon Glow (Transparent)</option>
                  <option value="karaoke-bold">ALL CAPS Bold (Transparent)</option>
                  <option value="sacred-serif">Sacred Serif (Transparent)</option>
                  <option value="minimal-bar">Accent Left Bar (Transparent)</option>
                  <option value="gradient">Worship Gradient (Transparent Fade)</option>
                  <option value="glass">Glass Card (Adjustable Opacity)</option>
                  <option value="royal-gold">Royal Gold Banner (Card)</option>
                  <option value="modern-pill">Modern Pill Capsule (Card)</option>
                  <option value="stage">Stage Confidence Monitor</option>
                </select>
              </div>
              <div class="field">
                <label>Jenis Tulisan (Font Family)</label>
                <select id="lyFontFamily" onchange="updateLyricPreview(); markDirty();">
                  <option value="sans">Modern Sans (Plus Jakarta Sans)</option>
                  <option value="outfit">Broadcast Bold (Outfit)</option>
                  <option value="inter">Clean Sans (Inter / Segoe UI)</option>
                  <option value="serif">Sacred Cinzel (Classic Hymnal)</option>
                  <option value="georgia">Classic Serif (Georgia)</option>
                  <option value="mono">Stage Mono (JetBrains Mono)</option>
                  <option value="arial-black">Heavy Impact (Arial Black)</option>
                </select>
              </div>
              <div class="field">
                <label>Kedudukan (Position)</label>
                <select id="lyPosition" onchange="updateLyricPreview(); markDirty();">
                  <option value="bottom">Bottom (Bawah)</option>
                  <option value="center">Center (Tengah)</option>
                  <option value="top">Top (Atas)</option>
                </select>
              </div>
              <div class="field">
                <label><span>Saiz Fon</span><span class="mono" style="color:var(--gold);" id="lyFontVal">42px</span></label>
                <input type="range" id="lyFontSize" min="18" max="96" value="42" oninput="document.getElementById('lyFontVal').textContent=this.value+'px'; updateLyricPreview(); markDirty();">
              </div>
            </div>

            <div class="grid-3">
              <div class="field">
                <label><span>Kelegapan Latar (0% = Transparent)</span><span class="mono" style="color:var(--gold);" id="lyOpVal">78%</span></label>
                <input type="range" id="lyBgOpacity" min="0" max="1" step="0.05" value="0.78" oninput="document.getElementById('lyOpVal').textContent=Math.round(this.value*100)+'%'; updateLyricPreview(); markDirty();">
              </div>
              <div class="field">
                <label>Warna Teks Lirik (Text Color)</label>
                <div class="input-row">
                  <input type="color" id="lyTextColorPicker" value="#ffffff" oninput="document.getElementById('lyTextColor').value=this.value; updateLyricPreview(); markDirty();">
                  <input type="text" id="lyTextColor" class="mono" value="#ffffff" oninput="syncColorPicker('lyTextColor','lyTextColorPicker'); updateLyricPreview(); markDirty();">
                </div>
              </div>
              <div class="field">
                <label>Warna Aksen / Pil Seksyen (Accent Color)</label>
                <div class="input-row">
                  <input type="color" id="lyAccentColorPicker" value="#f97316" oninput="document.getElementById('lyAccentColor').value=this.value; updateLyricPreview(); markDirty();">
                  <input type="text" id="lyAccentColor" class="mono" value="#f97316" oninput="syncColorPicker('lyAccentColor','lyAccentColorPicker'); updateLyricPreview(); markDirty();">
                </div>
              </div>
            </div>

            <div class="toggle-grid">
              <label class="toggle-card">
                <span class="toggle-meta"><span class="toggle-title">✋ Manual Override Easyslides</span><span class="toggle-desc">Kunci paparan kepada kawalan manual web walaupun Easyslides disambungkan</span></span>
                <span class="switch"><input type="checkbox" id="lyManualOverride" onchange="markDirty()"><span class="slider-pill"></span></span>
              </label>
              <label class="toggle-card">
                <span class="toggle-meta"><span class="toggle-title">Papar Tajuk Lagu</span><span class="toggle-desc">Tunjuk pil tajuk lagu di atas lirik</span></span>
                <span class="switch"><input type="checkbox" id="lyShowTitle" onchange="updateLyricPreview(); markDirty();"><span class="slider-pill"></span></span>
              </label>
              <label class="toggle-card">
                <span class="toggle-meta"><span class="toggle-title">Papar Lencana Seksyen</span><span class="toggle-desc">Tunjuk Verse 1 / Chorus / Bridge badge</span></span>
                <span class="switch"><input type="checkbox" id="lyShowSection" onchange="updateLyricPreview(); markDirty();"><span class="slider-pill"></span></span>
              </label>
              <label class="toggle-card">
                <span class="toggle-meta"><span class="toggle-title">Papar Region 2 (Terjemahan)</span><span class="toggle-desc">Papar baris bahasa kedua jika tersedia</span></span>
                <span class="switch"><input type="checkbox" id="lyShowRegion2" onchange="updateLyricPreview(); markDirty();"><span class="slider-pill"></span></span>
              </label>
              <label class="toggle-card">
                <span class="toggle-meta"><span class="toggle-title">Selaras ke Church HUD Worship LT</span><span class="toggle-desc">Hantar lirik juga ke panel Worship dalam hud.php</span></span>
                <span class="switch"><input type="checkbox" id="lySyncChurchHud" onchange="markDirty()"><span class="slider-pill"></span></span>
              </label>
            </div>
          </div>
        </section>

        <!-- =================================================================
             TAB 6: OBS BROWSER SOURCE URLS & NETWORK ACCESS
             ================================================================= -->
        <section class="tab-section" id="tab-urls">
          <div class="section-hero">
            <div>
              <h1>🔗 OBS Studio Browser Source URLs &amp; Rangkaian LAN</h1>
              <p>Salin URL sumber pelayar OBS (Disyorkan: <code>1920 × 1080</code> @ <code>60 FPS</code>) untuk PC tempatan atau peranti lain dalam Wi-Fi/LAN.</p>
            </div>
            <div style="display:flex; gap:6px; align-items:center;">
              <button type="button" class="btn btn-sm btn-gold" id="btnHostCurrent" onclick="setUrlHostMode('current')">💻 Current Host</button>
              <button type="button" class="btn btn-sm" id="btnHostLan" onclick="setUrlHostMode('lan')">📡 LAN IP (<span id="lanIpBtnLabel">...</span>)</button>
            </div>
          </div>

          <div class="card card-accent-gold">
            <div class="card-header">
              <div>
                <div class="card-title">🎬 OBS Browser Sources (1920×1080 Transparent)</div>
                <div class="card-sub">Tambah sebagai Browser Source dalam OBS Studio dan aktifkan "Shutdown source when not visible" jika perlu</div>
              </div>
            </div>
            <div id="obsUrlsContainer" style="display:flex; flex-direction:column; gap:8px;"></div>
          </div>

          <div class="card card-accent-blue">
            <div class="card-header">
              <div>
                <div class="card-title">🎬 Church OBS Stinger Transitions (Transparent 1080p60 WebM)</div>
                <div class="card-sub">3 gaya video transisi stinger lutsinar (VP9 Alpha + Audio) menampilkan logo gereja SIB — sedia digunakan terus dalam OBS Studio</div>
              </div>
              <span class="pill pill-ok">CUT POINT: 900 MS (FRAME 54)</span>
            </div>

            <div class="stinger-grid" id="obsStingersGrid"></div>

            <div class="stinger-guide">
              <strong>📌 Cara Tetapkan Stinger dalam OBS Studio:</strong>
              1) Di panel <strong>Scene Transitions</strong> OBS, klik <code>+</code> → pilih <code>Stinger</code> → beri nama (cth. <em>SIB Royal Wipe</em>).
              2) Klik <strong>📋 Copy OBS Path</strong> di atas dan tampal ke ruangan <strong>Video File</strong>.
              3) Tetapkan <strong>Transition Point Type</strong> = <code>Time (milliseconds)</code> dan <strong>Transition Point</strong> = <code>900</code> ms (atau <code>Frame 54</code>).
              4) <em>Pilihan audio:</em> tetapkan <strong>Audio Monitoring</strong> = <code>Monitor and Output</code> supaya bunyi chime stinger turut kedengaran di siaran LIVE.
            </div>
          </div>

          <div class="card">
            <div class="card-header">
              <div>
                <div class="card-title">🎛️ Halaman Kawalan &amp; Studio (Control &amp; Companion Pages)</div>
                <div class="card-sub">Boleh dibuka dari tablet, telefon pintar, atau monitor kedua dalam rangkaian yang sama</div>
              </div>
            </div>
            <div id="controlUrlsContainer" style="display:flex; flex-direction:column; gap:8px;"></div>
          </div>
        </section>

        <!-- =================================================================
             TAB 7: SECURITY, FULL BACKUP/RESTORE & SYSTEM DIAGNOSTICS
             ================================================================= -->
        <section class="tab-section" id="tab-system">
          <div class="section-hero">
            <div>
              <h1>🔐 Security, Backup &amp; System Diagnostics</h1>
              <p>Tukar kata laluan pentadbir, eksport/pulihkan backup JSON penuh, set semula bahagian tetapan, dan semak kesihatan pelayan PHP.</p>
            </div>
            <button type="button" class="btn btn-sm" onclick="loadAllSettings()">↻ Muat Semula Diagnostik</button>
          </div>

          <!-- Admin Password -->
          <div class="card card-accent-gold">
            <div class="card-header">
              <div>
                <div class="card-title">🔑 Kata Laluan Pentadbir (Admin Password — data/admin_auth.json)</div>
                <div class="card-sub">Melindungi Pengurusan Data, Restore Backup, Reset Lalai &amp; Pemadaman Snapshot (kongsi sama dengan konsol utama)</div>
              </div>
            </div>
            <div class="grid-3">
              <div class="field">
                <label>Kata Laluan Semasa</label>
                <input type="password" id="pwCurrent" placeholder="Password semasa...">
              </div>
              <div class="field">
                <label>Kata Laluan Baru (Min 4 aksara)</label>
                <input type="password" id="pwNew" placeholder="Password baru...">
              </div>
              <div class="field">
                <label>Sahkan Kata Laluan Baru</label>
                <input type="password" id="pwConfirm" placeholder="Ulang password baru...">
              </div>
            </div>
            <div style="display:flex; justify-content:flex-end;">
              <button type="button" class="btn btn-gold btn-sm" onclick="changeAdminPassword()">🔑 Tukar Kata Laluan Pentadbir</button>
            </div>
          </div>

          <!-- Full System Backup & Restore -->
          <div class="card card-accent-green">
            <div class="card-header">
              <div>
                <div class="card-title">📦 Backup &amp; Pulihkan Sistem Penuh (Full JSON Backup)</div>
                <div class="card-sub">Merangkumi OBS WebSocket, Macros, Konfigurasi Lirik, State Church HUD, Presets, Profil Hubungan &amp; Tetapan Aplikasi</div>
              </div>
            </div>

            <div class="grid-2">
              <div style="background:var(--bg-input); border:1px solid var(--border); border-radius:8px; padding:14px; display:flex; flex-direction:column; gap:10px;">
                <strong style="color:#34d399;">📥 Eksport Backup Sistem (.json)</strong>
                <p style="font-size:11.5px; color:var(--text-muted);">Muat turun salinan sandaran penuh semua tetapan dan preset MegaOBS dalam satu fail JSON.</p>
                <button type="button" class="btn btn-success btn-sm" onclick="exportFullBackup()">📥 Muat Turun Full Backup (.json)</button>
              </div>

              <div style="background:var(--bg-input); border:1px solid var(--border); border-radius:8px; padding:14px; display:flex; flex-direction:column; gap:10px;">
                <strong style="color:#38bdf8;">📤 Import / Pulihkan Backup (.json)</strong>
                <p style="font-size:11.5px; color:var(--text-muted);">Memerlukan pengesahan Kata Laluan Pentadbir sebelum menimpa tetapan semasa.</p>
                <div class="input-row">
                  <input type="password" id="restoreAdminPw" placeholder="Admin Password untuk sahkan...">
                  <label class="btn btn-primary btn-sm" style="cursor:pointer;">
                    📤 Pilih Fail JSON
                    <input type="file" id="restoreBackupFile" accept=".json" style="display:none;" onchange="importFullBackup(this)">
                  </label>
                </div>
              </div>
            </div>
          </div>

          <!-- Maintenance & Factory Reset -->
          <div class="card card-accent-danger">
            <div class="card-header">
              <div>
                <div class="card-title">🧹 Penyelenggaraan &amp; Reset Lalai (Admin Protected)</div>
                <div class="card-sub">Masukkan Kata Laluan Pentadbir di bawah untuk menjalankan tindakan reset atau membersihkan fail snapshot</div>
              </div>
            </div>

            <div class="field" style="max-width:340px;">
              <label>Pengesahan Admin Password</label>
              <input type="password" id="maintAdminPw" placeholder="Masukkan Admin Password...">
            </div>

            <div class="grid-4">
              <button type="button" class="btn btn-danger btn-sm" onclick="resetConfigSection('obs_ws')">↺ Reset OBS &amp; Macros</button>
              <button type="button" class="btn btn-danger btn-sm" onclick="resetConfigSection('lyric')">↺ Reset Lyric Config</button>
              <button type="button" class="btn btn-danger btn-sm" onclick="resetConfigSection('hud')">↺ Reset Church HUD</button>
              <button type="button" class="btn btn-danger btn-sm" onclick="clearSnapshots()">🗑️ Padam Snapshots</button>
            </div>
          </div>

          <!-- System Diagnostics -->
          <div class="card">
            <div class="card-header">
              <div>
                <div class="card-title">🩺 Kesihatan Pelayan &amp; Diagnostik Sistem</div>
                <div class="card-sub">Semakan persekitaran XAMPP / PHP, sambungan ekstensi dan keizinan tulis fail</div>
              </div>
              <span class="mono" style="font-size:11px; color:var(--text-muted);" id="diagServerTime">--</span>
            </div>

            <div class="grid-4" id="diagStatsRow"></div>

            <div style="background:var(--bg-input); border:1px solid var(--border); border-radius:8px; padding:12px; display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:8px; font-size:11.5px;" id="diagEnvInfo"></div>

            <div style="font-size:11px; font-weight:800; color:var(--gold); text-transform:uppercase;">PHP Extensions</div>
            <div class="diag-grid" id="diagExtensionsGrid"></div>

            <div style="font-size:11px; font-weight:800; color:var(--gold); text-transform:uppercase;">File &amp; Folder Writability</div>
            <div class="diag-grid" id="diagWritableGrid"></div>
          </div>
        </section>

      </div>
    </main>
  </div>
</div>

<div class="toast-stack" id="toastStack"></div>

<script>
const INITIAL_TAB = <?= json_encode($initialTab) ?>;
const CURRENT_SCHEME = <?= json_encode($scheme) ?>;
const CURRENT_HOST = <?= json_encode($hostHeader) ?>;
const CURRENT_BASE_PATH = <?= json_encode($basePath) ?>;
const CURRENT_PORT_SUFFIX = <?= json_encode($portSuffix) ?>;
const STINGER_FILES_META = <?= json_encode($stingerFilesMeta) ?>;

const OBS_ACTION_CATALOG = [
  { type: 'StartStream', label: 'Start Stream (Mula LIVE)', hasData: false },
  { type: 'StopStream', label: 'Stop Stream (Tamat LIVE)', hasData: false },
  { type: 'StartRecord', label: 'Start Record (Mula Rakaman)', hasData: false },
  { type: 'StopRecord', label: 'Stop Record (Tamat Rakaman)', hasData: false },
  { type: 'TriggerStudioModeTransition', label: 'Trigger Studio Transition (CUT/AUTO)', hasData: false },
  { type: 'SaveReplayBuffer', label: 'Save Replay Buffer', hasData: false },
  { type: 'ToggleVirtualCam', label: 'Toggle Virtual Camera', hasData: false },
  { type: 'SetStudioModeEnabled', label: 'Set Studio Mode Enabled', hasData: true, sample: '{"studioModeEnabled":true}' },
  { type: 'SetCurrentProgramScene', label: 'Switch Program Scene', hasData: true, sample: '{"sceneName":"Camera 1"}' },
  { type: 'SetCurrentPreviewScene', label: 'Switch Preview Scene', hasData: true, sample: '{"sceneName":"Camera 2"}' },
  { type: 'CustomMuteAll', label: 'Custom: Mute / Unmute All Inputs', hasData: true, sample: '{"mute":true}' },
  { type: 'SetInputMute', label: 'Mute / Unmute Specific Input', hasData: true, sample: '{"inputName":"Mic/Aux","inputMuted":true}' },
  { type: 'SetCurrentSceneTransition', label: 'Set Scene Transition', hasData: true, sample: '{"transitionName":"Fade"}' }
];

const MASTER_SCALES = {
  S:   { header: 18, verse: 24, speaker: 24, ticker: 20, qr: 96 },
  M:   { header: 24, verse: 32, speaker: 32, ticker: 26, qr: 125 },
  L:   { header: 30, verse: 40, speaker: 40, ticker: 34, qr: 175 },
  XL:  { header: 36, verse: 50, speaker: 48, ticker: 42, qr: 225 },
  XXL: { header: 42, verse: 58, speaker: 56, ticker: 50, qr: 275 }
};

let activeTab = INITIAL_TAB;
let isDirty = false;
let stateCache = {
  obsWsConfig: {},
  lyricConfig: {},
  lyricState: {},
  churchState: {},
  appSettings: {},
  databases: [],
  diagnostics: {}
};
let macrosDraft = [];
let urlHostMode = 'current';

const hudChannel = ('BroadcastChannel' in window) ? new BroadcastChannel('sib_church_hud_sync') : null;

// Hide standalone-only links when embedded in index.php drawer iframe
if (window.self !== window.top) {
  document.querySelectorAll('.standalone-only').forEach(el => el.style.display = 'none');
}

function showToast(msg, type = 'ok') {
  const stack = document.getElementById('toastStack');
  const el = document.createElement('div');
  el.className = 'toast';
  const colors = { ok: '#10b981', err: '#ef4444', warn: '#f59e0b', info: '#3b82f6', gold: '#f5c242' };
  el.style.borderLeftColor = colors[type] || colors.ok;
  el.textContent = msg;
  stack.appendChild(el);
  setTimeout(() => el.remove(), 3400);
}

function escapeHtml(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

function formatBytes(bytes) {
  const b = Number(bytes || 0);
  if (b < 1024) return `${b} B`;
  if (b < 1024 * 1024) return `${(b / 1024).toFixed(1)} KB`;
  return `${(b / (1024 * 1024)).toFixed(2)} MB`;
}

function markDirty(val = true) {
  isDirty = !!val;
  document.getElementById('dirtyPill').classList.toggle('show', isDirty);
}

function notifyEcosystem(section, payload = null) {
  try {
    if (hudChannel) {
      if (section === 'church' && payload) {
        hudChannel.postMessage({ action: 'UPDATE_BULK', payload });
      }
      hudChannel.postMessage({ action: 'SETTINGS_UPDATED', section });
    }
    localStorage.setItem('sib_church_hud_sync_event', JSON.stringify({
      action: section === 'church' && payload ? 'UPDATE_BULK' : 'SETTINGS_UPDATED',
      section,
      payload,
      _t: Date.now()
    }));
  } catch (e) {}

  try {
    if (window.self !== window.top && window.parent) {
      window.parent.postMessage({ type: 'MEGAOBS_SETTINGS_UPDATED', section }, '*');
    }
  } catch (e) {}
}

function switchSettingsTab(tabId) {
  activeTab = tabId;
  document.querySelectorAll('.nav-item').forEach(btn => {
    btn.classList.toggle('active', btn.dataset.tab === tabId);
  });
  document.querySelectorAll('.tab-section').forEach(sec => {
    sec.classList.toggle('active', sec.id === 'tab-' + tabId);
  });
  const saveable = ['obs', 'macros', 'church', 'hud', 'lyrics'].includes(tabId);
  document.getElementById('btnTopSave').style.display = saveable ? 'inline-flex' : 'none';

  // Update URL query without reload
  try {
    const url = new URL(window.location.href);
    url.searchParams.set('tab', tabId);
    window.history.replaceState({}, '', url.toString());
  } catch (e) {}
}
window.switchSettingsTab = switchSettingsTab;

function filterSettingsNav(q) {
  const needle = (q || '').trim().toLowerCase();
  document.querySelectorAll('.nav-item').forEach(btn => {
    const hay = (btn.textContent + ' ' + (btn.dataset.keywords || '')).toLowerCase();
    btn.style.display = (!needle || hay.includes(needle)) ? 'flex' : 'none';
  });
}

function togglePassField(inputId, btn) {
  const el = document.getElementById(inputId);
  if (!el) return;
  const isPw = el.type === 'password';
  el.type = isPw ? 'text' : 'password';
  if (btn) btn.textContent = isPw ? '🙈 Sorok' : '👁 Tunjuk';
}

function syncColorPicker(textId, pickerId) {
  const val = document.getElementById(textId).value.trim();
  if (/^#[0-9a-fA-F]{6}$/.test(val)) {
    document.getElementById(pickerId).value = val;
  }
}

function updateCountdownLabel() {
  const sec = Math.max(30, Number(document.getElementById('appDefaultCountdown').value || 300));
  const m = Math.floor(sec / 60);
  const s = sec % 60;
  document.getElementById('appCountdownLabel').textContent = `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
}

function setDefaultCountdown(sec) {
  document.getElementById('appDefaultCountdown').value = sec;
  updateCountdownLabel();
  markDirty();
}

function toggleCustomQrRow() {
  const mode = document.getElementById('chGivingPosMode').value;
  document.getElementById('chCustomQrRow').style.display = (mode === 'custom') ? 'grid' : 'none';
}

function selectHudTheme(themeName) {
  document.getElementById('hudTheme').value = themeName;
  document.querySelectorAll('.theme-swatch').forEach(el => {
    el.classList.toggle('active', el.dataset.theme === themeName);
  });
  markDirty();
}

function applyMasterScale(key) {
  const s = MASTER_SCALES[key];
  if (!s) return;
  document.getElementById('hudMasterScale').value = key;
  document.querySelectorAll('#masterScaleRow .scale-btn').forEach(b => {
    b.classList.toggle('active', b.dataset.scale === key);
  });

  document.getElementById('hudHeaderFontSize').value = s.header;
  document.getElementById('hudHeaderFontVal').textContent = s.header + 'px';

  document.getElementById('hudScriptureFontSize').value = s.verse;
  document.getElementById('hudScFontVal').textContent = s.verse + 'px';

  document.getElementById('hudSpeakerFontSize').value = s.speaker;
  document.getElementById('hudSpFontVal').textContent = s.speaker + 'px';

  document.getElementById('hudTickerFontSize').value = s.ticker;
  document.getElementById('hudTkFontVal').textContent = s.ticker + 'px';

  document.getElementById('chGivingQrSize').value = s.qr;
  document.getElementById('chGivingQrSizeVal').textContent = s.qr + 'px';

  markDirty();
  showToast(`Skala preset ${key} diterapkan (klik Simpan untuk selaras LIVE)`, 'gold');
}

/* ==================== LOAD ALL SETTINGS ==================== */
async function apiCall(action, payload = null, method = 'POST') {
  const url = `settings_api.php?action=${encodeURIComponent(action)}`;
  const opts = { method, cache: 'no-store' };
  if (method === 'POST' && payload !== null) {
    opts.headers = { 'Content-Type': 'application/json' };
    opts.body = JSON.stringify(payload);
  }
  const res = await fetch(url, opts);
  return await res.json();
}

async function loadAllSettings() {
  try {
    const data = await apiCall('get_all', null, 'GET');
    if (!data.ok) {
      showToast(data.error || 'Gagal memuatkan tetapan.', 'err');
      return;
    }
    stateCache = data;
    hydrateObsAndAppForm(data.obsWsConfig || {}, data.appSettings || {});
    hydrateMacros(data.obsWsConfig?.macros || []);
    hydrateChurchAndHudForm(data.churchState || {});
    hydrateLyricForm(data.lyricConfig || {}, data.lyricState || {}, data.databases || [], data.appSettings || {});
    renderUrlCards(data.diagnostics || {});
    renderDiagnostics(data.diagnostics || {});
    markDirty(false);
  } catch (err) {
    showToast('Ralat rangkaian semasa memuatkan settings_api.php', 'err');
  }
}

function hydrateObsAndAppForm(cfg, app) {
  document.getElementById('obsHost').value = cfg.host ?? '127.0.0.1';
  document.getElementById('obsPort').value = cfg.port ?? 4455;
  document.getElementById('obsPassword').value = cfg.password ?? '';
  document.getElementById('obsConnMode').value = cfg.connectionMode ?? 'auto';
  document.getElementById('obsPreviewFps').value = String(cfg.previewFps ?? 8);
  document.getElementById('obsPreviewWidth').value = String(cfg.previewWidth ?? 960);
  document.getElementById('obsPreviewFormat').value = cfg.previewFormat ?? 'jpg';
  document.getElementById('obsShowBoxes').checked = cfg.showBoxes !== false;
  document.getElementById('obsShowGrid').checked = cfg.showGrid !== false;
  document.getElementById('obsShowSafeZones').checked = cfg.showSafeZones !== false;
  document.getElementById('obsShowOsd').checked = cfg.showOsd !== false;

  document.getElementById('appAutoConnectObs').checked = app.autoConnectObs !== false;
  document.getElementById('appAutoStartMc').checked = !!app.autoStartMulticast;
  document.getElementById('appDefaultCountdown').value = app.defaultCountdownSec ?? 300;
  document.getElementById('appUiLang').value = app.uiLang ?? 'both';
  updateCountdownLabel();
}

function hydrateChurchAndHudForm(ch) {
  const logoUrl = ch.churchLogoUrl || './assets/logo-sib.png';
  const qrUrl = ch.givingQrUrl || './assets/qr-offering.jpg';
  document.getElementById('previewChurchLogo').src = logoUrl + (logoUrl.includes('?') ? '&' : '?') + 'v=' + Date.now();
  document.getElementById('pathChurchLogo').textContent = logoUrl;
  document.getElementById('previewGivingQr').src = qrUrl + (qrUrl.includes('?') ? '&' : '?') + 'v=' + Date.now();
  document.getElementById('pathGivingQr').textContent = qrUrl;

  document.getElementById('chChurchName').value = ch.churchName ?? '';
  document.getElementById('chServiceTitle').value = ch.serviceTitle ?? '';
  document.getElementById('chServiceSubtitle').value = ch.serviceSubtitle ?? '';
  document.getElementById('chChurchMotto').value = ch.churchMotto ?? '';
  document.getElementById('chLandingTitle').value = ch.landingTitle ?? '';
  document.getElementById('chLandingSubtitle').value = ch.landingSubtitle ?? '';
  document.getElementById('chBreakTitle').value = ch.breakTitle ?? '';
  document.getElementById('chBreakDesc').value = ch.breakDesc ?? '';

  document.getElementById('chGivingBank').value = ch.givingBank ?? '';
  document.getElementById('chGivingAccount').value = ch.givingAccount ?? '';
  document.getElementById('chGivingName').value = ch.givingName ?? '';
  document.getElementById('chGivingRef').value = ch.givingRef ?? '';
  document.getElementById('chGivingPosMode').value = ch.givingPosMode ?? 'bottom-right';
  document.getElementById('chGivingQrSize').value = ch.givingQrSize ?? 150;
  document.getElementById('chGivingQrSizeVal').textContent = (ch.givingQrSize ?? 150) + 'px';
  document.getElementById('chGivingPosX').value = ch.givingPosX ?? 50;
  document.getElementById('chGivingPosXVal').textContent = (ch.givingPosX ?? 50) + '%';
  document.getElementById('chGivingPosY').value = ch.givingPosY ?? 50;
  document.getElementById('chGivingPosYVal').textContent = (ch.givingPosY ?? 50) + '%';
  toggleCustomQrRow();

  document.getElementById('chSocialFb').value = ch.socialFb ?? '';
  document.getElementById('chSocialYt').value = ch.socialYt ?? '';
  document.getElementById('chSocialWa').value = ch.socialWa ?? '';

  // HUD Theme & Layout
  const theme = ch.theme || 'natal-christmas';
  document.getElementById('hudTheme').value = theme;
  document.querySelectorAll('.theme-swatch').forEach(el => {
    el.classList.toggle('active', el.dataset.theme === theme);
  });

  const scale = ch.masterScalePreset || 'M';
  document.getElementById('hudMasterScale').value = scale;
  document.querySelectorAll('#masterScaleRow .scale-btn').forEach(b => {
    b.classList.toggle('active', b.dataset.scale === scale);
  });

  document.getElementById('hudHeaderStyle').value = ch.headerStyle || 'solid-gold';
  document.getElementById('hudLiveBadgeText').value = ch.liveBadgeText || 'LIVE';
  document.getElementById('hudClockTimezone').value = ch.clockTimezone || 'Asia/Kuching';
  document.getElementById('hudHeaderFontSize').value = ch.headerFontSize ?? 24;
  document.getElementById('hudHeaderFontVal').textContent = (ch.headerFontSize ?? 24) + 'px';
  document.getElementById('hudHeaderOpacity').value = ch.headerOpacity ?? 0.94;
  document.getElementById('hudHeaderOpVal').textContent = Math.round((ch.headerOpacity ?? 0.94) * 100) + '%';

  document.getElementById('hudHeaderVisible').checked = ch.headerVisible !== false;
  document.getElementById('hudHeaderShowLive').checked = ch.headerShowLive !== false;
  document.getElementById('hudHeaderShowClock').checked = ch.headerShowClock !== false;
  document.getElementById('hudHeaderShowCenterPill').checked = ch.headerShowCenterPill !== false;
  document.getElementById('hudClock24h').checked = ch.clock24h !== false;
  document.getElementById('hudChimeEnabled').checked = ch.chimeEnabled !== false;

  document.getElementById('hudScriptureVersion').value = ch.scriptureVersion || 'Alkitab TB';
  document.getElementById('hudScriptureFontSize').value = ch.scriptureFontSize ?? 32;
  document.getElementById('hudScFontVal').textContent = (ch.scriptureFontSize ?? 32) + 'px';
  document.getElementById('hudScriptureFontFamily').value = ch.scriptureFontFamily || 'sans';
  document.getElementById('hudScriptureStyle').value = ch.scriptureStyle || 'bold-glass';

  document.getElementById('hudSpeakerFontSize').value = ch.speakerFontSize ?? 32;
  document.getElementById('hudSpFontVal').textContent = (ch.speakerFontSize ?? 32) + 'px';
  document.getElementById('hudSpeakerPos').value = ch.speakerPos || 'bottom-left';
  document.getElementById('hudSpeakerStyle').value = ch.speakerStyle || 'glass-card';
  document.getElementById('hudSpeakerFontFamily').value = ch.speakerFontFamily || 'sans';

  document.getElementById('hudTickerBadge').value = ch.tickerBadge || 'INFO GEREJA';
  document.getElementById('hudTickerFontSize').value = ch.tickerFontSize ?? 26;
  document.getElementById('hudTkFontVal').textContent = (ch.tickerFontSize ?? 26) + 'px';
  document.getElementById('hudTickerDuration').value = ch.tickerDuration ?? 28;
  document.getElementById('hudTkDurVal').textContent = (ch.tickerDuration ?? 28) + 's';
}

function hydrateLyricForm(ly, st, dbs, app) {
  // Databases dropdown
  const dbSel = document.getElementById('appDefaultDb');
  let totalSongs = 0;
  dbSel.innerHTML = dbs.map(d => {
    totalSongs += Number(d.song_count || 0);
    const sel = (d.filename || '').toLowerCase() === (app.defaultDbFile || 'MasterLyricDB.db').toLowerCase() ? 'selected' : '';
    return `<option value="${escapeHtml(d.filename)}" ${sel}>${escapeHtml(d.filename)} (${d.song_count} lagu • ${formatBytes(d.size)})</option>`;
  }).join('');
  document.getElementById('dbSummaryBanner').innerHTML =
    `<span><strong>${dbs.length}</strong> fail SQLite • <strong>${totalSongs.toLocaleString()}</strong> jumlah rekod lagu</span>`;

  // Multicast status
  updateMulticastStatusUi(st);

  document.getElementById('lyHost').value = ly.host ?? '127.0.0.1';
  document.getElementById('lyPort').value = ly.port ?? 9701;
  document.getElementById('lyServiceType').value = String(ly.service_type ?? 1);
  document.getElementById('lyNickname').value = ly.nickname ?? 'OBS-Overlay';
  document.getElementById('lyPassword').value = ly.password ?? '';

  document.getElementById('lyTheme').value = ly.theme ?? 'glass';
  document.getElementById('lyFontFamily').value = ly.font_family ?? 'sans';
  document.getElementById('lyPosition').value = ly.position ?? 'bottom';
  document.getElementById('lyFontSize').value = ly.font_size ?? 42;
  document.getElementById('lyFontVal').textContent = (ly.font_size ?? 42) + 'px';
  document.getElementById('lyBgOpacity').value = ly.bg_opacity ?? 0.78;
  document.getElementById('lyOpVal').textContent = Math.round((ly.bg_opacity ?? 0.78) * 100) + '%';

  document.getElementById('lyTextColor').value = ly.text_color ?? '#ffffff';
  document.getElementById('lyTextColorPicker').value = ly.text_color ?? '#ffffff';
  document.getElementById('lyAccentColor').value = ly.accent_color ?? '#f97316';
  document.getElementById('lyAccentColorPicker').value = ly.accent_color ?? '#f97316';

  document.getElementById('lyManualOverride').checked = !!ly.manual_override;
  document.getElementById('lyShowTitle').checked = ly.show_title !== false;
  document.getElementById('lyShowSection').checked = ly.show_section !== false;
  document.getElementById('lyShowRegion2').checked = ly.show_region2 !== false;
  document.getElementById('lySyncChurchHud').checked = !!ly.sync_church_hud;

  updateLyricPreview();
}

function updateMulticastStatusUi(st) {
  const status = String(st?.connection_status || 'idle').toLowerCase();
  const running = !!st?.daemon_running;
  const isConnected = running && status === 'connected';
  const isConnecting = running && (status === 'connecting' || status === 'starting');
  const pillClass = isConnected ? 'pill-ok' : (isConnecting ? 'pill-warn' : 'pill-err');
  const label = isConnected
    ? 'CONNECTED'
    : (isConnecting ? 'CONNECTING' : (running ? status.toUpperCase() : 'DISCONNECTED'));

  const mcPill = document.getElementById('mcStatusPill');
  mcPill.className = 'pill ' + pillClass;
  mcPill.textContent = label;

  const sidePill = document.getElementById('sideMcStatus');
  sidePill.className = 'pill ' + pillClass;
  sidePill.textContent = label;

  const banner = document.getElementById('mcMessageBanner');
  banner.className = 'status-banner' + (isConnected ? ' ok' : (running && status === 'disconnected' ? ' err' : ''));
  const targetMeta = st?.host && st?.port ? `${st.host}:${st.port}` : '--';
  banner.innerHTML =
    `<span>${escapeHtml(st?.connection_message || 'Belum disambungkan ke port Easyslides.')}</span>` +
    `<span class="mono" style="font-size:11px; color:var(--text-muted);">Target: ${escapeHtml(targetMeta)} • ${running ? ('PID ' + (st?.daemon_pid || '?')) : 'Offline'}</span>`;
}

const PREVIEW_FONT_MAP = {
  sans: "'Plus Jakarta Sans', 'Segoe UI', Inter, sans-serif",
  outfit: "'Outfit', 'Segoe UI', sans-serif",
  inter: "Inter, 'Segoe UI', Roboto, sans-serif",
  serif: "'Cinzel', Georgia, serif",
  georgia: "Georgia, 'Times New Roman', serif",
  mono: "'JetBrains Mono', Consolas, monospace",
  'arial-black': "'Arial Black', Impact, sans-serif"
};

function updateLyricPreview() {
  const stage = document.getElementById('lyricPreviewStage');
  const box = document.getElementById('lyricPreviewBox');
  const theme = document.getElementById('lyTheme').value;
  const fontKey = document.getElementById('lyFontFamily')?.value || 'sans';
  const pos = document.getElementById('lyPosition').value;
  const fontSize = Number(document.getElementById('lyFontSize').value || 42);
  const alpha = Math.max(0, Math.min(1, Number(document.getElementById('lyBgOpacity').value ?? 0.78)));
  const textColor = document.getElementById('lyTextColor').value || '#ffffff';
  const accentColor = document.getElementById('lyAccentColor').value || '#f97316';
  const showTitle = document.getElementById('lyShowTitle').checked;
  const showSection = document.getElementById('lyShowSection').checked;
  const showR2 = document.getElementById('lyShowRegion2').checked;

  stage.style.justifyContent = theme === 'stage' ? 'center' : (pos === 'top' ? 'flex-start' : (pos === 'center' ? 'center' : 'flex-end'));
  stage.style.alignItems = theme === 'minimal-bar' ? 'flex-start' : 'center';
  stage.style.padding = theme === 'gradient' ? '0px' : '14px 20px';
  stage.style.background = theme === 'stage'
    ? '#090d16'
    : 'radial-gradient(circle at 30% 20%, rgba(59, 130, 246, 0.35), transparent 55%), linear-gradient(135deg, #10203a 0%, #0b1120 60%, #171029 100%)';

  box.style.width = 'auto';
  box.style.maxWidth = '92%';
  box.style.textAlign = 'center';
  box.style.borderRadius = '12px';
  box.style.border = 'none';
  box.style.padding = '12px 22px';
  box.style.background = 'transparent';
  box.style.boxShadow = 'none';

  const r1 = document.getElementById('lyricPreviewR1');
  const r2 = document.getElementById('lyricPreviewR2');
  const secEl = document.getElementById('lyricPreviewSection');
  const titleEl = document.getElementById('lyricPreviewTitle');
  const metaEl = document.getElementById('lyricPreviewMeta');

  const resolvedFont = PREVIEW_FONT_MAP[fontKey] || PREVIEW_FONT_MAP.sans;
  r1.style.fontFamily = resolvedFont;
  r2.style.fontFamily = resolvedFont;
  r1.style.fontWeight = '700';
  r1.style.textTransform = 'none';
  r1.style.letterSpacing = '0.01em';
  r1.style.color = textColor;
  r1.style.textShadow = '0 2px 10px rgba(0,0,0,0.85)';
  secEl.style.background = accentColor;
  secEl.style.color = '#ffffff';
  metaEl.style.justifyContent = 'center';

  if (theme === 'cinema') {
    box.style.background = 'transparent';
    box.style.padding = '8px 16px';
    r1.style.fontWeight = '800';
    r1.style.textShadow = '-2px -2px 0 #000, 2px -2px 0 #000, -2px 2px 0 #000, 2px 2px 0 #000, 0 4px 12px #000';
  } else if (theme === 'neon-worship') {
    box.style.background = 'transparent';
    r1.style.fontWeight = '800';
    r1.style.textShadow = `0 0 6px #000, 0 2px 8px #000, 0 0 14px ${accentColor}, 0 0 26px ${accentColor}`;
  } else if (theme === 'karaoke-bold') {
    box.style.background = 'transparent';
    r1.style.fontWeight = '900';
    r1.style.textTransform = 'uppercase';
    r1.style.letterSpacing = '0.04em';
    r1.style.textShadow = '-2px -2px 0 #000, 2px -2px 0 #000, -2px 2px 0 #000, 2px 2px 0 #000, 0 4px 14px #000';
  } else if (theme === 'sacred-serif') {
    box.style.background = 'transparent';
    r1.style.textShadow = '0 2px 8px #000, 0 0 18px rgba(245,194,66,0.45)';
  } else if (theme === 'minimal-bar') {
    box.style.background = 'transparent';
    box.style.textAlign = 'left';
    box.style.borderRadius = '2px';
    box.style.borderLeft = `5px solid ${accentColor}`;
    box.style.padding = '6px 16px';
    metaEl.style.justifyContent = 'flex-start';
    r1.style.textShadow = '-1.5px -1.5px 0 #000, 1.5px -1.5px 0 #000, -1.5px 1.5px 0 #000, 1.5px 1.5px 0 #000';
  } else if (theme === 'gradient') {
    box.style.width = '100%';
    box.style.maxWidth = '100%';
    box.style.borderRadius = '0';
    box.style.padding = '22px 24px 16px';
    box.style.background = alpha <= 0.02
      ? 'transparent'
      : `linear-gradient(180deg, rgba(7,12,26,0) 0%, rgba(9,15,32,${(alpha * 0.75).toFixed(2)}) 55%, rgba(7,11,24,${alpha}) 100%)`;
  } else if (theme === 'stage') {
    box.style.width = '100%';
    box.style.maxWidth = '100%';
    box.style.background = 'transparent';
    r1.style.fontWeight = '800';
  } else if (alpha <= 0.02) {
    box.style.background = 'transparent';
  } else if (theme === 'royal-gold') {
    box.style.width = '90%';
    box.style.borderRadius = '10px';
    box.style.borderTop = '3px solid #f5c242';
    box.style.borderBottom = '3px solid #d4af37';
    box.style.background = `linear-gradient(135deg, rgba(12,25,58,${alpha}), rgba(20,42,92,${alpha}))`;
    box.style.boxShadow = `0 0 22px rgba(245,194,66,0.28), 0 12px 28px rgba(0,0,0,${(alpha * 0.65).toFixed(2)})`;
    secEl.style.background = 'linear-gradient(135deg,#f5c242,#d4af37)';
    secEl.style.color = '#090d16';
  } else if (theme === 'modern-pill') {
    box.style.borderRadius = '999px';
    box.style.borderLeft = `6px solid ${accentColor}`;
    box.style.borderRight = `6px solid ${accentColor}`;
    box.style.padding = '12px 32px';
    box.style.background = `rgba(12,18,32,${alpha})`;
    box.style.boxShadow = `inset 0 1px 0 rgba(255,255,255,${(alpha * 0.18).toFixed(2)}), 0 12px 28px rgba(0,0,0,${(alpha * 0.65).toFixed(2)})`;
  } else {
    box.style.background = `rgba(13,21,40,${alpha})`;
    box.style.boxShadow = `inset 0 1px 0 rgba(255,255,255,${(alpha * 0.22).toFixed(2)}), 0 12px 28px rgba(0,0,0,${(alpha * 0.6).toFixed(2)})`;
  }

  const scaledPx = Math.max(12, Math.min(34, Math.round(fontSize * 0.44)));
  r1.style.fontSize = scaledPx + 'px';
  r2.style.display = showR2 ? 'block' : 'none';
  r2.style.fontSize = Math.max(10, Math.round(scaledPx * 0.72)) + 'px';

  secEl.style.display = showSection ? 'inline-block' : 'none';
  titleEl.style.display = showTitle ? 'inline-block' : 'none';
  metaEl.style.display = (showSection || showTitle) ? 'inline-flex' : 'none';
}

/* ==================== SAVE HANDLERS ==================== */
async function saveCurrentTab() {
  if (activeTab === 'obs') return saveObsAndAppSettings();
  if (activeTab === 'macros') return saveMacros();
  if (activeTab === 'church' || activeTab === 'hud') return saveChurchHudSettings();
  if (activeTab === 'lyrics') return saveLyricAndDbSettings();
}

async function saveObsAndAppSettings() {
  const obsPayload = {
    host: document.getElementById('obsHost').value.trim() || '127.0.0.1',
    port: Number(document.getElementById('obsPort').value || 4455),
    password: document.getElementById('obsPassword').value,
    connectionMode: document.getElementById('obsConnMode').value,
    previewFps: Number(document.getElementById('obsPreviewFps').value || 8),
    previewWidth: Number(document.getElementById('obsPreviewWidth').value || 960),
    previewFormat: document.getElementById('obsPreviewFormat').value,
    showBoxes: document.getElementById('obsShowBoxes').checked,
    showGrid: document.getElementById('obsShowGrid').checked,
    showSafeZones: document.getElementById('obsShowSafeZones').checked,
    showOsd: document.getElementById('obsShowOsd').checked
  };
  const appPayload = {
    autoConnectObs: document.getElementById('appAutoConnectObs').checked,
    autoStartMulticast: document.getElementById('appAutoStartMc').checked,
    defaultCountdownSec: Number(document.getElementById('appDefaultCountdown').value || 300),
    uiLang: document.getElementById('appUiLang').value
  };

  try {
    const [r1, r2] = await Promise.all([
      apiCall('save_obs_ws', { config: obsPayload }),
      apiCall('save_app_settings', { settings: appPayload })
    ]);
    if (r1.ok && r2.ok) {
      markDirty(false);
      notifyEcosystem('obs');
      showToast('Tetapan OBS WebSocket, Stage & Aplikasi berjaya disimpan!', 'ok');
    } else {
      showToast(r1.error || r2.error || 'Gagal menyimpan tetapan OBS.', 'err');
    }
  } catch (e) {
    showToast('Ralat menyimpan tetapan OBS.', 'err');
  }
}

async function testObsConnection() {
  const btn = document.getElementById('btnTestObsPing');
  const banner = document.getElementById('obsPingBanner');
  btn.disabled = true;
  btn.textContent = '⏳ Menguji...';
  banner.className = 'status-banner';
  banner.innerHTML = '<span>Menghubungi OBS Studio melalui WebSocket v5...</span><span class="pill pill-warn">TESTING</span>';

  const host = document.getElementById('obsHost').value.trim() || '127.0.0.1';
  const port = Number(document.getElementById('obsPort').value || 4455);
  const password = document.getElementById('obsPassword').value;

  try {
    const res = await fetch('obs_ws_api.php?action=ping', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ host, port, password })
    });
    const data = await res.json();
    if (data.ok) {
      const obsVer = data.version?.obsVersion || 'Unknown';
      const wsVer = data.version?.obsWebSocketVersion || '5.x';
      banner.className = 'status-banner ok';
      banner.innerHTML =
        `<span>✅ Berjaya disambungkan ke <strong>OBS Studio v${escapeHtml(obsVer)}</strong> (WS v${escapeHtml(wsVer)}) di <code>${escapeHtml(host)}:${port}</code></span>` +
        `<span class="pill pill-ok">${data.latencyMs} ms</span>`;
      showToast(`OBS Connected (${data.latencyMs} ms)`, 'ok');
    } else {
      banner.className = 'status-banner err';
      banner.innerHTML =
        `<span>❌ Gagal menyambung: ${escapeHtml(data.error || 'Connection refused')}. Pastikan OBS dibuka &amp; WebSocket Server v5 aktif.</span>` +
        `<span class="pill pill-err">OFFLINE</span>`;
      showToast('Sambungan OBS gagal', 'err');
    }
  } catch (e) {
    banner.className = 'status-banner err';
    banner.innerHTML = '<span>❌ Ralat rangkaian semasa menghubungi obs_ws_api.php</span><span class="pill pill-err">ERROR</span>';
  } finally {
    btn.disabled = false;
    btn.textContent = '⚡ Uji Sambungan (Ping OBS)';
  }
}

async function saveChurchHudSettings() {
  const payload = {
    churchName: document.getElementById('chChurchName').value.trim(),
    serviceTitle: document.getElementById('chServiceTitle').value.trim(),
    serviceSubtitle: document.getElementById('chServiceSubtitle').value.trim(),
    churchMotto: document.getElementById('chChurchMotto').value.trim(),
    landingTitle: document.getElementById('chLandingTitle').value.trim(),
    landingSubtitle: document.getElementById('chLandingSubtitle').value.trim(),
    breakTitle: document.getElementById('chBreakTitle').value.trim(),
    breakDesc: document.getElementById('chBreakDesc').value.trim(),
    givingBank: document.getElementById('chGivingBank').value.trim(),
    givingAccount: document.getElementById('chGivingAccount').value.trim(),
    givingName: document.getElementById('chGivingName').value.trim(),
    givingRef: document.getElementById('chGivingRef').value.trim(),
    givingPosMode: document.getElementById('chGivingPosMode').value,
    givingQrSize: Number(document.getElementById('chGivingQrSize').value || 150),
    givingPosX: Number(document.getElementById('chGivingPosX').value || 50),
    givingPosY: Number(document.getElementById('chGivingPosY').value || 50),
    socialFb: document.getElementById('chSocialFb').value.trim(),
    socialYt: document.getElementById('chSocialYt').value.trim(),
    socialWa: document.getElementById('chSocialWa').value.trim(),

    theme: document.getElementById('hudTheme').value,
    masterScalePreset: document.getElementById('hudMasterScale').value,
    headerStyle: document.getElementById('hudHeaderStyle').value,
    liveBadgeText: document.getElementById('hudLiveBadgeText').value.trim() || 'LIVE',
    clockTimezone: document.getElementById('hudClockTimezone').value,
    headerFontSize: Number(document.getElementById('hudHeaderFontSize').value || 24),
    headerOpacity: Number(document.getElementById('hudHeaderOpacity').value || 0.94),
    headerVisible: document.getElementById('hudHeaderVisible').checked,
    headerShowLive: document.getElementById('hudHeaderShowLive').checked,
    headerShowClock: document.getElementById('hudHeaderShowClock').checked,
    headerShowCenterPill: document.getElementById('hudHeaderShowCenterPill').checked,
    clock24h: document.getElementById('hudClock24h').checked,
    chimeEnabled: document.getElementById('hudChimeEnabled').checked,

    scriptureVersion: document.getElementById('hudScriptureVersion').value.trim() || 'Alkitab TB',
    scriptureFontSize: Number(document.getElementById('hudScriptureFontSize').value || 32),
    scriptureFontFamily: document.getElementById('hudScriptureFontFamily').value,
    scriptureStyle: document.getElementById('hudScriptureStyle').value,

    speakerFontSize: Number(document.getElementById('hudSpeakerFontSize').value || 32),
    speakerPos: document.getElementById('hudSpeakerPos').value,
    speakerStyle: document.getElementById('hudSpeakerStyle').value,
    speakerFontFamily: document.getElementById('hudSpeakerFontFamily').value,

    tickerBadge: document.getElementById('hudTickerBadge').value.trim() || 'INFO GEREJA',
    tickerFontSize: Number(document.getElementById('hudTickerFontSize').value || 26),
    tickerDuration: Number(document.getElementById('hudTickerDuration').value || 28)
  };

  try {
    const res = await apiCall('save_church_hud', { settings: payload });
    if (res.ok) {
      markDirty(false);
      notifyEcosystem('church', payload);
      showToast(res.message || 'Tetapan Church HUD disimpan!', 'ok');
    } else {
      showToast(res.error || 'Gagal menyimpan tetapan Church HUD.', 'err');
    }
  } catch (e) {
    showToast('Ralat rangkaian semasa menyimpan tetapan HUD.', 'err');
  }
}

async function saveLyricAndDbSettings() {
  const lyricPayload = {
    host: document.getElementById('lyHost').value.trim() || '127.0.0.1',
    port: Number(document.getElementById('lyPort').value || 9701),
    service_type: Number(document.getElementById('lyServiceType').value),
    nickname: document.getElementById('lyNickname').value.trim() || 'OBS-Overlay',
    password: document.getElementById('lyPassword').value,
    enabled: true,
    theme: document.getElementById('lyTheme').value,
    font_family: document.getElementById('lyFontFamily').value,
    position: document.getElementById('lyPosition').value,
    font_size: Number(document.getElementById('lyFontSize').value || 42),
    bg_opacity: Number(document.getElementById('lyBgOpacity').value || 0.78),
    text_color: document.getElementById('lyTextColor').value.trim() || '#ffffff',
    accent_color: document.getElementById('lyAccentColor').value.trim() || '#f97316',
    show_title: document.getElementById('lyShowTitle').checked,
    show_section: document.getElementById('lyShowSection').checked,
    show_region2: document.getElementById('lyShowRegion2').checked,
    sync_church_hud: document.getElementById('lySyncChurchHud').checked,
    manual_override: document.getElementById('lyManualOverride').checked
  };
  const dbVal = document.getElementById('appDefaultDb').value;

  try {
    const [r1, r2] = await Promise.all([
      apiCall('save_lyric_config', { config: lyricPayload }),
      apiCall('save_app_settings', { settings: { defaultDbFile: dbVal } })
    ]);
    if (r1.ok && r2.ok) {
      markDirty(false);
      notifyEcosystem('lyrics');
      try {
        if ('BroadcastChannel' in window) {
          const lc = new BroadcastChannel('megaobs_lyric_sync');
          lc.postMessage({ type: 'LYRIC_CONFIG_UPDATED', config: lyricPayload });
          lc.close();
        }
      } catch (e) {}
      showToast('Tetapan Easyslides, Gaya Lirik & Default DB berjaya disimpan!', 'ok');
    } else {
      showToast(r1.error || r2.error || 'Gagal menyimpan tetapan lirik.', 'err');
    }
  } catch (e) {
    showToast('Ralat menyimpan tetapan lirik.', 'err');
  }
}

let mcPollTimer = null;

function startMcStatePolling() {
  if (mcPollTimer) clearInterval(mcPollTimer);
  mcPollTimer = setInterval(async () => {
    if (activeTab !== 'lyrics') return;
    try {
      const res = await fetch('obs_api.php?action=state&_=' + Date.now(), { cache: 'no-store' });
      const data = await res.json();
      if (data && data.ok && data.state) {
        updateMulticastStatusUi(data.state);
      }
    } catch (e) {}
  }, 1500);
}

async function testEasyslidesPort() {
  const btn = document.getElementById('btnTestMcPort');
  const banner = document.getElementById('mcMessageBanner');
  const host = document.getElementById('lyHost').value.trim() || '127.0.0.1';
  const port = Number(document.getElementById('lyPort').value || 9701);
  const service_type = Number(document.getElementById('lyServiceType').value);
  const password = document.getElementById('lyPassword').value;
  const nickname = document.getElementById('lyNickname').value.trim() || 'OBS-Overlay';

  btn.disabled = true;
  btn.textContent = '⏳ Menguji...';
  banner.className = 'status-banner';
  banner.innerHTML = `<span>Menyambung TCP ke <code>${escapeHtml(host)}:${port}</code> dan menguji handshake Easyslides...</span><span class="pill pill-warn">TESTING</span>`;

  try {
    const res = await fetch('obs_api.php?action=test_connection', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ host, port, service_type, password, nickname })
    });
    const data = await res.json();
    if (data.ok && data.handshakeOk) {
      banner.className = 'status-banner ok';
      banner.innerHTML = `<span>✅ ${escapeHtml(data.message)}</span><span class="pill pill-ok">${data.latencyMs} ms</span>`;
      showToast(`Port ${host}:${port} OK (${data.latencyMs} ms)`, 'ok');
    } else if (data.portOpen) {
      banner.className = 'status-banner err';
      banner.innerHTML = `<span>⚠️ ${escapeHtml(data.error || data.message)}</span><span class="pill pill-warn">PORT OPEN</span>`;
      showToast('Port terbuka tetapi handshake ditolak/tiada respon', 'warn');
    } else {
      banner.className = 'status-banner err';
      banner.innerHTML = `<span>❌ ${escapeHtml(data.error || 'Tidak dapat menyambung ke port.')}</span><span class="pill pill-err">UNREACHABLE</span>`;
      showToast(`Tidak dapat menyambung ke ${host}:${port}`, 'err');
    }
  } catch (e) {
    banner.className = 'status-banner err';
    banner.innerHTML = '<span>❌ Ralat rangkaian semasa menghubungi obs_api.php</span><span class="pill pill-err">ERROR</span>';
  } finally {
    btn.disabled = false;
    btn.textContent = '⚡ Uji Port';
  }
}

async function controlMulticast(action) {
  if (action === 'start_daemon') {
    await saveLyricAndDbSettings();
  }
  try {
    const res = await fetch(`obs_api.php?action=${encodeURIComponent(action)}`, { method: 'POST' });
    const data = await res.json();
    if (data.ok) {
      updateMulticastStatusUi(data.state);
      showToast(data.message || 'Status sambungan Easyslides dikemas kini.', action === 'start_daemon' ? 'ok' : 'warn');
      if (action === 'start_daemon') {
        startMcStatePolling();
        setTimeout(async () => {
          try {
            const stRes = await fetch('obs_api.php?action=state&_=' + Date.now(), { cache: 'no-store' });
            const stData = await stRes.json();
            if (stData && stData.ok && stData.state) updateMulticastStatusUi(stData.state);
          } catch (e) {}
        }, 1200);
      }
    } else {
      showToast(data.error || 'Operasi sambungan Easyslides gagal.', 'err');
    }
  } catch (e) {
    showToast('Gagal menghubungi obs_api.php', 'err');
  }
}

startMcStatePolling();

/* ==================== ASSET UPLOADS (LOGO & QR) ==================== */
async function uploadAssetFile(assetType, inputEl) {
  const file = inputEl.files && inputEl.files[0];
  if (!file) return;
  const fd = new FormData();
  fd.append('assetType', assetType);
  fd.append('file', file);

  try {
    const res = await fetch('settings_api.php?action=upload_asset', { method: 'POST', body: fd });
    const data = await res.json();
    if (data.ok) {
      const bustUrl = data.url + '?v=' + Date.now();
      if (assetType === 'logo') {
        document.getElementById('previewChurchLogo').src = bustUrl;
        document.getElementById('pathChurchLogo').textContent = data.url;
        notifyEcosystem('church', { churchLogoUrl: data.url });
      } else {
        document.getElementById('previewGivingQr').src = bustUrl;
        document.getElementById('pathGivingQr').textContent = data.url;
        notifyEcosystem('church', { givingQrUrl: data.url });
      }
      showToast(data.message, 'ok');
    } else {
      showToast(data.error || 'Muat naik gambar gagal.', 'err');
    }
  } catch (e) {
    showToast('Ralat rangkaian semasa muat naik gambar.', 'err');
  } finally {
    inputEl.value = '';
  }
}

async function resetAsset(assetType) {
  try {
    const data = await apiCall('reset_asset', { assetType });
    if (data.ok) {
      const bustUrl = data.url + '?v=' + Date.now();
      if (assetType === 'logo') {
        document.getElementById('previewChurchLogo').src = bustUrl;
        document.getElementById('pathChurchLogo').textContent = data.url;
        notifyEcosystem('church', { churchLogoUrl: data.url });
      } else {
        document.getElementById('previewGivingQr').src = bustUrl;
        document.getElementById('pathGivingQr').textContent = data.url;
        notifyEcosystem('church', { givingQrUrl: data.url });
      }
      showToast(data.message, 'info');
    } else {
      showToast(data.error || 'Gagal reset aset.', 'err');
    }
  } catch (e) {
    showToast('Ralat rangkaian semasa reset aset.', 'err');
  }
}

/* ==================== MACRO BUILDER ==================== */
function hydrateMacros(list) {
  macrosDraft = JSON.parse(JSON.stringify(Array.isArray(list) ? list : []));
  renderMacrosUi();
}

function renderMacrosUi() {
  document.getElementById('macroCountPill').textContent = `${macrosDraft.length} MACROS`;

  const preview = document.getElementById('macroPreviewBar');
  if (!macrosDraft.length) {
    preview.innerHTML = '<span style="color:var(--text-muted); font-size:12px;">Tiada macro. Klik "+ Tambah Macro" untuk mencipta butang pintasan.</span>';
  } else {
    preview.innerHTML = macrosDraft.map(m =>
      `<span class="macro-preview-chip" style="background:linear-gradient(145deg,${escapeHtml(m.color)}cc,${escapeHtml(m.color)}55); border-color:${escapeHtml(m.color)};">${escapeHtml(m.label)}</span>`
    ).join('');
  }

  const container = document.getElementById('macroEditorList');
  container.innerHTML = macrosDraft.map((m, idx) => {
    const actionsHtml = (m.actions || []).map((act, aIdx) => {
      const options = OBS_ACTION_CATALOG.map(c =>
        `<option value="${escapeHtml(c.type)}" ${c.type === act.type ? 'selected' : ''}>${escapeHtml(c.label)}</option>`
      ).join('');
      const isCustom = !OBS_ACTION_CATALOG.some(c => c.type === act.type);
      const dataStr = (act.data && Object.keys(act.data).length > 0) ? JSON.stringify(act.data) : '';
      return `
        <div class="macro-action-row">
          <select onchange="updateMacroActionType(${idx}, ${aIdx}, this.value)">
            ${options}
            ${isCustom ? `<option value="${escapeHtml(act.type)}" selected>${escapeHtml(act.type)}</option>` : ''}
          </select>
          <input type="text" class="mono" placeholder='Optional JSON data e.g. {"mute":true}' value="${escapeHtml(dataStr)}" onchange="updateMacroActionData(${idx}, ${aIdx}, this.value)">
          <button type="button" class="btn btn-danger btn-xs" onclick="removeMacroAction(${idx}, ${aIdx})">✕</button>
        </div>
      `;
    }).join('');

    return `
      <div class="macro-editor-item" style="border-left:4px solid ${escapeHtml(m.color)};">
        <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; flex-wrap:wrap;">
          <div style="display:flex; align-items:center; gap:8px; flex:1; min-width:240px;">
            <input type="color" value="${escapeHtml(m.color)}" oninput="updateMacroField(${idx}, 'color', this.value)">
            <input type="text" value="${escapeHtml(m.label)}" placeholder="Label Macro..." oninput="updateMacroField(${idx}, 'label', this.value)" style="font-weight:700;">
          </div>
          <div style="display:flex; gap:4px;">
            <button type="button" class="btn btn-xs" onclick="moveMacro(${idx}, -1)" ${idx === 0 ? 'disabled' : ''}>▲</button>
            <button type="button" class="btn btn-xs" onclick="moveMacro(${idx}, 1)" ${idx === macrosDraft.length - 1 ? 'disabled' : ''}>▼</button>
            <button type="button" class="btn btn-xs" onclick="addMacroAction(${idx})">+ Tindakan OBS</button>
            <button type="button" class="btn btn-danger btn-xs" onclick="deleteMacro(${idx})">🗑️ Padam</button>
          </div>
        </div>
        <div style="display:flex; flex-direction:column; gap:6px;">
          ${actionsHtml || '<div style="font-size:11px; color:var(--text-dim);">Tiada tindakan OBS lagi — klik "+ Tindakan OBS".</div>'}
        </div>
      </div>
    `;
  }).join('');
}

function updateMacroField(idx, field, val) {
  if (!macrosDraft[idx]) return;
  macrosDraft[idx][field] = val;
  markDirty();
  if (field === 'color' || field === 'label') {
    const preview = document.getElementById('macroPreviewBar');
    preview.innerHTML = macrosDraft.map(m =>
      `<span class="macro-preview-chip" style="background:linear-gradient(145deg,${escapeHtml(m.color)}cc,${escapeHtml(m.color)}55); border-color:${escapeHtml(m.color)};">${escapeHtml(m.label)}</span>`
    ).join('');
  }
}

function addNewMacro() {
  macrosDraft.push({
    id: 'macro_' + Date.now(),
    label: 'NEW MACRO',
    color: '#3b82f6',
    icon: 'bolt',
    actions: [{ type: 'TriggerStudioModeTransition', data: {} }]
  });
  markDirty();
  renderMacrosUi();
}

function deleteMacro(idx) {
  macrosDraft.splice(idx, 1);
  markDirty();
  renderMacrosUi();
}

function moveMacro(idx, delta) {
  const target = idx + delta;
  if (target < 0 || target >= macrosDraft.length) return;
  const tmp = macrosDraft[idx];
  macrosDraft[idx] = macrosDraft[target];
  macrosDraft[target] = tmp;
  markDirty();
  renderMacrosUi();
}

function addMacroAction(idx) {
  if (!macrosDraft[idx].actions) macrosDraft[idx].actions = [];
  macrosDraft[idx].actions.push({ type: 'TriggerStudioModeTransition', data: {} });
  markDirty();
  renderMacrosUi();
}

function removeMacroAction(idx, aIdx) {
  macrosDraft[idx].actions.splice(aIdx, 1);
  markDirty();
  renderMacrosUi();
}

function updateMacroActionType(idx, aIdx, typeVal) {
  const cat = OBS_ACTION_CATALOG.find(c => c.type === typeVal);
  let nextData = {};
  if (cat && cat.sample) {
    try { nextData = JSON.parse(cat.sample); } catch (e) {}
  }
  macrosDraft[idx].actions[aIdx] = { type: typeVal, data: nextData };
  markDirty();
  renderMacrosUi();
}

function updateMacroActionData(idx, aIdx, raw) {
  const t = (raw || '').trim();
  if (!t) {
    macrosDraft[idx].actions[aIdx].data = {};
    markDirty();
    return;
  }
  try {
    const parsed = JSON.parse(t);
    if (parsed && typeof parsed === 'object') {
      macrosDraft[idx].actions[aIdx].data = parsed;
      markDirty();
    }
  } catch (e) {
    showToast('JSON data tidak sah! Contoh: {"mute":true}', 'err');
  }
}

async function saveMacros() {
  try {
    const res = await apiCall('save_macros', { macros: macrosDraft });
    if (res.ok) {
      macrosDraft = res.macros || macrosDraft;
      renderMacrosUi();
      markDirty(false);
      notifyEcosystem('macros');
      showToast(res.message || 'Broadcast Macros disimpan!', 'ok');
    } else {
      showToast(res.error || 'Gagal menyimpan macros.', 'err');
    }
  } catch (e) {
    showToast('Ralat menyimpan macros.', 'err');
  }
}

async function resetDefaultMacros() {
  if (!confirm('Pulihkan semua 6 Broadcast Macro kepada lalai asal?')) return;
  try {
    const res = await apiCall('reset_macros', {});
    if (res.ok) {
      hydrateMacros(res.macros || []);
      markDirty(false);
      notifyEcosystem('macros');
      showToast(res.message, 'info');
    }
  } catch (e) {
    showToast('Gagal memulihkan default macros.', 'err');
  }
}

/* ==================== OBS URLS & NETWORK ACCESS ==================== */
function setUrlHostMode(mode) {
  urlHostMode = mode;
  document.getElementById('btnHostCurrent').classList.toggle('btn-gold', mode === 'current');
  document.getElementById('btnHostLan').classList.toggle('btn-gold', mode === 'lan');
  renderUrlCards(stateCache.diagnostics || {});
}

function renderUrlCards(diag) {
  const lanIp = diag.lanIp || '127.0.0.1';
  document.getElementById('lanIpBtnLabel').textContent = lanIp;

  const hostStr = (urlHostMode === 'lan') ? (lanIp + CURRENT_PORT_SUFFIX) : CURRENT_HOST;
  const base = `${CURRENT_SCHEME}://${hostStr}${CURRENT_BASE_PATH}`;

  const obsSources = [
    { title: '🌟 All-in-One Master Combined Overlay (Church HUD + Lyrics)', path: '/overlay_all.php', highlight: true },
    { title: '🎥 Church HUD Transparent Camera Lower-Thirds Overlay', path: '/lowerthird.html' },
    { title: '⛪ Church HUD Full Multi-Scene Overlay (5 Scenes)', path: '/hud.php' },
    { title: '🎵 Dedicated Easyslides & SQLite Lyric Overlay', path: '/obs.php' },
    { title: '🖥️ Stage Confidence Monitor (Current + Next Slide + Clock)', path: '/obs.php?theme=stage' }
  ];

  const controlPages = [
    { title: '🎛️ Unified One-Screen Master Console', path: '/index.php' },
    { title: '📱 Church HUD Standalone Tablet Remote Deck', path: '/control.html' },
    { title: '🎵 Song & Lyric Database Studio + Scraper', path: '/lyrics_editor.php' },
    { title: '📋 Church HUD Presets Studio (Verse, Sermon, Ticker)', path: '/presets_editor.php' },
    { title: '📡 Easyslides Multicast & Lyric Test Controller', path: '/obs_control.php' },
    { title: '⚙️ MegaOBS System Settings Center', path: '/settings.php' }
  ];

  const renderList = (items) => items.map(it => {
    const fullUrl = base + it.path;
    return `
      <div class="url-row" style="${it.highlight ? 'border-color:var(--gold);' : ''}">
        <div style="min-width:0; flex:1;">
          <div style="font-size:12px; font-weight:800; color:${it.highlight ? 'var(--gold)' : '#fff'};">${escapeHtml(it.title)}</div>
          <div class="url-code">${escapeHtml(fullUrl)}</div>
        </div>
        <div style="display:flex; gap:6px; flex-shrink:0;">
          <button type="button" class="btn btn-sm ${it.highlight ? 'btn-gold' : ''}" data-url="${escapeHtml(fullUrl)}" onclick="copyRawText(this.dataset.url)">📋 Copy</button>
          <a href="${escapeHtml(fullUrl)}" target="_blank" class="btn btn-sm">↗ Buka</a>
        </div>
      </div>
    `;
  }).join('');

  document.getElementById('obsUrlsContainer').innerHTML = renderList(obsSources);
  document.getElementById('controlUrlsContainer').innerHTML = renderList(controlPages);
  renderStingerCards();
}

const OBS_STINGER_CATALOG = [
  {
    id: 'stinger1',
    file: 'sib_stinger_1_royal_diagonal.webm',
    badge: 'STYLE 1',
    title: 'Royal Diagonal Broadcast Wipe',
    desc: 'Ribon diagonal Merah, Emas & Biru Langit menyapu skrin, memaparkan crest SIB berkilau + bunyi chime Cmaj9.',
    cutMs: 900,
    cutFrame: 54
  },
  {
    id: 'stinger2',
    file: 'sib_stinger_2_sacred_portal.webm',
    badge: 'STYLE 2',
    title: 'Sacred Sunrise Portal Iris',
    desc: 'Bulatan iris bercahaya mengembang dari tengah bersama 12 sinar emas berputar, zarah cahaya & logo SIB + kord G-Major.',
    cutMs: 900,
    cutFrame: 54
  },
  {
    id: 'stinger3',
    file: 'sib_stinger_3_studio_split.webm',
    badge: 'STYLE 3',
    title: 'Modern Studio Twin Split',
    desc: 'Tirai berkembar condong menutup ke tengah dengan kilatan garisan emas & gelung orbit berganda + swoosh A-Major.',
    cutMs: 900,
    cutFrame: 54
  }
];

function renderStingerCards() {
  const grid = document.getElementById('obsStingersGrid');
  if (!grid || grid.dataset.rendered === '1') return;
  grid.dataset.rendered = '1';

  grid.innerHTML = OBS_STINGER_CATALOG.map((st) => {
    const meta = (STINGER_FILES_META && STINGER_FILES_META[st.file]) || {};
    const webUrl = `./assets/stingers/${st.file}`;
    const fsPath = meta.path || `assets\\stingers\\${st.file}`;
    const sizeStr = meta.size ? formatBytes(meta.size) : 'WebM';
    return `
      <div class="stinger-card">
        <div class="stinger-stage">
          <video id="vid_${st.id}" src="${escapeHtml(webUrl)}" autoplay loop muted playsinline preload="metadata"></video>
          <span class="stinger-badge-top">${escapeHtml(st.badge)}</span>
          <span class="stinger-badge-alpha">VP9 ALPHA</span>
        </div>
        <div class="stinger-body">
          <div class="stinger-title">${escapeHtml(st.title)}</div>
          <div class="stinger-desc">${escapeHtml(st.desc)}</div>
          <div class="stinger-specs">
            <span class="pill pill-info">1080p60 • 1.8s</span>
            <span class="pill pill-warn">Cut: ${st.cutMs}ms (F${st.cutFrame})</span>
            <span class="pill pill-ok">${escapeHtml(sizeStr)}</span>
          </div>
          <div class="stinger-path" title="Paste into OBS Stinger Transition → Video File">${escapeHtml(fsPath)}</div>
          <div class="stinger-actions">
            <button type="button" class="btn btn-gold btn-xs" style="flex:1;" data-path="${escapeHtml(fsPath)}" onclick="copyRawText(this.dataset.path)">📋 Copy OBS Path</button>
            <button type="button" class="btn btn-xs" onclick="auditionStinger('${st.id}')" title="Play once with audio">🔊 Audio</button>
            <a href="${escapeHtml(webUrl)}" download="${escapeHtml(st.file)}" class="btn btn-primary btn-xs">📥 WebM</a>
          </div>
        </div>
      </div>
    `;
  }).join('');
}

function auditionStinger(id) {
  const vid = document.getElementById('vid_' + id);
  if (!vid) return;
  // Mute other preview videos so audio never overlaps
  OBS_STINGER_CATALOG.forEach((st) => {
    if (st.id !== id) {
      const other = document.getElementById('vid_' + st.id);
      if (other) other.muted = true;
    }
  });
  vid.loop = false;
  vid.muted = false;
  vid.currentTime = 0;
  vid.onended = () => {
    vid.muted = true;
    vid.loop = true;
    vid.play().catch(() => {});
  };
  vid.play().catch(() => {
    showToast('Klik semula untuk memainkan audio stinger.', 'warn');
  });
}

function copyRawText(txt) {
  if (navigator.clipboard && window.isSecureContext) {
    navigator.clipboard.writeText(txt).then(() => showToast(`Disalin: ${txt}`, 'ok')).catch(() => fallbackCopy(txt));
  } else {
    fallbackCopy(txt);
  }
}

function fallbackCopy(txt) {
  const ta = document.createElement('textarea');
  ta.value = txt;
  ta.style.position = 'fixed';
  ta.style.top = '-9999px';
  document.body.appendChild(ta);
  ta.select();
  try {
    document.execCommand('copy');
    showToast(`Disalin: ${txt}`, 'ok');
  } catch (e) {
    prompt('Salin URL ini:', txt);
  }
  document.body.removeChild(ta);
}

/* ==================== SECURITY, BACKUP & DIAGNOSTICS ==================== */
async function changeAdminPassword() {
  const currentPassword = document.getElementById('pwCurrent').value.trim();
  const newPassword = document.getElementById('pwNew').value.trim();
  const confirmPw = document.getElementById('pwConfirm').value.trim();
  if (!currentPassword || !newPassword) {
    showToast('Sila isi kata laluan semasa dan kata laluan baru.', 'warn');
    return;
  }
  if (newPassword !== confirmPw) {
    showToast('Pengesahan kata laluan baru tidak sepadan!', 'err');
    return;
  }
  const res = await apiCall('change_admin_password', { currentPassword, newPassword });
  if (res.ok) {
    document.getElementById('pwCurrent').value = '';
    document.getElementById('pwNew').value = '';
    document.getElementById('pwConfirm').value = '';
    showToast(res.message, 'ok');
  } else {
    showToast(res.error || 'Gagal menukar password.', 'err');
  }
}

async function exportFullBackup() {
  const res = await apiCall('export_full_backup', null, 'GET');
  if (!res.ok || !res.bundle) {
    showToast(res.error || 'Gagal menjana fail backup.', 'err');
    return;
  }
  const blob = new Blob([JSON.stringify(res.bundle, null, 2)], { type: 'application/json' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = `MegaOBS_FullBackup_${new Date().toISOString().slice(0, 10)}.json`;
  a.click();
  URL.revokeObjectURL(url);
  showToast('Fail backup JSON penuh berjaya dimuat turun!', 'ok');
}

function importFullBackup(inputEl) {
  const file = inputEl.files && inputEl.files[0];
  if (!file) return;
  const adminPassword = document.getElementById('restoreAdminPw').value.trim();
  if (!adminPassword) {
    showToast('Sila masukkan Admin Password terlebih dahulu untuk Restore Backup!', 'warn');
    inputEl.value = '';
    return;
  }
  const reader = new FileReader();
  reader.onload = async (ev) => {
    try {
      const bundle = JSON.parse(String(ev.target.result || '{}'));
      const res = await apiCall('import_full_backup', { adminPassword, bundle });
      if (res.ok) {
        showToast(res.message, 'ok');
        notifyEcosystem('all');
        await loadAllSettings();
      } else {
        showToast(res.error || 'Gagal memulihkan backup.', 'err');
      }
    } catch (e) {
      showToast('Fail JSON tidak sah atau rosak.', 'err');
    } finally {
      inputEl.value = '';
    }
  };
  reader.readAsText(file);
}

async function resetConfigSection(section) {
  const adminPassword = document.getElementById('maintAdminPw').value.trim();
  if (!adminPassword) {
    showToast('Masukkan Admin Password di bahagian Penyelenggaraan dahulu.', 'warn');
    return;
  }
  if (!confirm(`Adakah anda pasti mahu set semula tetapan "${section}" kepada lalai asal?`)) return;
  const res = await apiCall('reset_section', { adminPassword, section });
  if (res.ok) {
    showToast(res.message, 'info');
    notifyEcosystem('all');
    await loadAllSettings();
  } else {
    showToast(res.error || 'Tindakan reset gagal.', 'err');
  }
}

async function clearSnapshots() {
  const adminPassword = document.getElementById('maintAdminPw').value.trim();
  if (!adminPassword) {
    showToast('Masukkan Admin Password dahulu untuk memadam fail snapshot.', 'warn');
    return;
  }
  if (!confirm('Padam semua gambar PNG dalam folder snapshots/?')) return;
  const res = await apiCall('clear_snapshots', { adminPassword });
  if (res.ok) {
    showToast(res.message, 'ok');
    await loadAllSettings();
  } else {
    showToast(res.error || 'Gagal memadam snapshots.', 'err');
  }
}

function renderDiagnostics(d) {
  document.getElementById('sideEnvSummary').textContent = `PHP ${d.phpVersion || '?'} • ${d.dbCount || 0} DBs`;
  document.getElementById('diagServerTime').textContent = d.serverTime || '--';

  document.getElementById('diagStatsRow').innerHTML = `
    <div class="stat-box"><div class="stat-val" style="color:#38bdf8;">${d.dbCount ?? 0}</div><div class="stat-lbl">SQLite DBs (${formatBytes(d.dbTotalBytes)})</div></div>
    <div class="stat-box"><div class="stat-val" style="color:var(--gold);">${(d.scripturePresets || 0) + (d.sermonPresets || 0) + (d.tickerPresets || 0)}</div><div class="stat-lbl">Total HUD Presets</div></div>
    <div class="stat-box"><div class="stat-val" style="color:#34d399;">${d.snapshotCount ?? 0}</div><div class="stat-lbl">Snapshots (${formatBytes(d.snapshotBytes)})</div></div>
    <div class="stat-box"><div class="stat-val" style="color:#a78bfa;">${escapeHtml(d.phpVersion || '--')}</div><div class="stat-lbl">PHP Engine</div></div>
  `;

  document.getElementById('diagEnvInfo').innerHTML = `
    <div><span style="color:var(--text-dim);">OS:</span> <strong class="mono">${escapeHtml(d.phpOs || '--')}</strong></div>
    <div><span style="color:var(--text-dim);">Server:</span> <strong class="mono">${escapeHtml(d.serverSoftware || '--')}</strong></div>
    <div><span style="color:var(--text-dim);">PHP CLI:</span> <strong class="mono">${escapeHtml(d.phpCli || '--')}</strong></div>
    <div><span style="color:var(--text-dim);">LAN IPv4:</span> <strong class="mono" style="color:#38bdf8;">${escapeHtml(d.lanIp || '--')}</strong></div>
    <div style="grid-column:1/-1;"><span style="color:var(--text-dim);">Workspace:</span> <strong class="mono">${escapeHtml(d.workspaceDir || '--')}</strong></div>
  `;

  document.getElementById('diagExtensionsGrid').innerHTML = (d.extensions || []).map(ext => `
    <div class="diag-item">
      <span class="mono" style="font-size:12px;">${escapeHtml(ext.name)}</span>
      <span class="pill ${ext.loaded ? 'pill-ok' : (ext.required ? 'pill-err' : 'pill-warn')}">${ext.loaded ? 'OK' : (ext.required ? 'MISSING' : 'OPT')}</span>
    </div>
  `).join('');

  document.getElementById('diagWritableGrid').innerHTML = (d.writability || []).map(w => `
    <div class="diag-item">
      <span class="mono" style="font-size:12px;">${escapeHtml(w.label)}</span>
      <span class="pill ${w.writable ? 'pill-ok' : 'pill-err'}">${w.writable ? 'WRITABLE' : 'READ-ONLY'}</span>
    </div>
  `).join('');
}

// Ctrl+S shortcut to save active tab
window.addEventListener('keydown', (e) => {
  if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
    e.preventDefault();
    saveCurrentTab();
  }
});

// Boot
switchSettingsTab(INITIAL_TAB);
loadAllSettings();
</script>
</body>
</html>
