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

/**
 * Unified Settings Studio API Backend
 * Manages OBS WebSocket v5 config, Broadcast Macros, Church HUD Branding & Defaults,
 * Asset Uploads (Church Logo & DuitNow QR), Easyslides Multicast & Lyric Overlay,
 * Application Preferences, Admin Security, Full Backup/Restore, and System Diagnostics.
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/obs_websocket.php';

$dataDir = __DIR__ . '/data';
if (!is_dir($dataDir)) {
    @mkdir($dataDir, 0777, true);
}

$appSettingsFile  = $dataDir . '/app_settings.json';
$churchStateFile  = $dataDir . '/church_state.json';
$churchPresetsFile = $dataDir . '/church_presets.json';
$aboutContactFile = $dataDir . '/about_contact.json';
$inquiriesFile    = $dataDir . '/contact_inquiries.json';
$adminAuthFile    = $dataDir . '/admin_auth.json';
$obsLyricCfgFile  = __DIR__ . '/obs_config.json';
$obsLyricStateFile = __DIR__ . '/obs_state.json';
$daemonPidFile    = __DIR__ . '/obs_daemon.pid';

function atomicWriteJson(string $path, array $data): bool {
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return false;
    }
    $tmp = $path . '.tmp.' . bin2hex(random_bytes(3));
    if (@file_put_contents($tmp, $json) === false) {
        return false;
    }
    if (!@rename($tmp, $path)) {
        // Windows fallback if target is momentarily locked
        $ok = @file_put_contents($path, $json) !== false;
        @unlink($tmp);
        return $ok;
    }
    return true;
}

function readJsonFile(string $path, array $fallback = []): array {
    if (!file_exists($path)) {
        return $fallback;
    }
    $raw = @file_get_contents($path);
    if ($raw === false || $raw === '') {
        return $fallback;
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : $fallback;
}

function getDefaultAppSettings(): array {
    return [
        'defaultDbFile'       => 'MasterLyricDB.db',
        'autoConnectObs'      => true,
        'autoStartMulticast'  => false,
        'defaultCountdownSec' => 300,
        'uiLang'              => 'both', // 'both', 'bm', 'en'
    ];
}

function loadAppSettings(string $file): array {
    return array_merge(getDefaultAppSettings(), readJsonFile($file, []));
}

function getDefaultLyricConfig(): array {
    return [
        'host'            => '127.0.0.1',
        'port'            => 9701,
        'service_type'    => 1,
        'password'        => '',
        'nickname'        => 'OBS-Overlay',
        'enabled'         => true,
        'theme'           => 'glass',
        'font_family'     => 'sans',
        'font_size'       => 42,
        'show_title'      => true,
        'show_section'    => true,
        'show_region2'    => true,
        'position'        => 'bottom',
        'bg_opacity'      => 0.78,
        'text_color'      => '#ffffff',
        'accent_color'    => '#f97316',
        'sync_church_hud' => false,
        'manual_override' => false,
    ];
}

function loadLyricConfig(string $file): array {
    return array_merge(getDefaultLyricConfig(), readJsonFile($file, []));
}

function getDefaultChurchHudDefaults(): array {
    return [
        'theme'                => 'natal-christmas',
        'scene'                => 'overlay',
        'churchName'           => 'SIB KAWASAN PAPAR 2026',
        'serviceTitle'         => 'KEBAKTIAN NATAL 2026',
        'serviceSubtitle'      => 'DEWAN KG MARAHANG • 5–6 DIS 2026',
        'churchMotto'          => 'Kristus Datang Membawa Pengharapan Bagi Dunia (Lukas 2:11)',
        'landingTitle'         => 'KEBAKTIAN NATAL 2026',
        'landingSubtitle'      => '"KRISTUS DATANG MEMBAWA PENGHARAPAN BAGI DUNIA" • DEWAN KG MARAHANG',
        'breakTitle'           => 'IBADAH AKAN BERSAMBUNG SEBENTAR LAGI',
        'breakDesc'            => 'Sesi Sambutan Hari Natal Peringkat SIB Kawasan Papar 2026 akan bersambung sebentar lagi. Sediakan hati & sukacita memuji Tuhan.',
        'socialFb'             => 'SIB Kawasan Papar',
        'socialYt'             => 'SIB Kawasan Papar',
        'socialWa'             => '+60 1x-xxx xxxx',
        'churchLogoUrl'        => './assets/logo-sib.png',
        'givingQrUrl'          => './assets/qr-offering.jpg',
        'givingBank'           => 'Public Bank',
        'givingAccount'        => '3235424420',
        'givingName'           => 'SIB PEKAN PAPAR',
        'givingRef'            => 'Persembahan / Perpuluhan',
        'givingQrSize'         => 150,
        'givingPosMode'        => 'bottom-right',
        'givingPosX'           => 50,
        'givingPosY'           => 50,
        'headerVisible'        => true,
        'headerFontSize'       => 24,
        'headerOpacity'        => 0.94,
        'headerStyle'          => 'solid-gold',
        'liveBadgeText'        => 'LIVE',
        'headerShowLive'       => true,
        'headerShowClock'      => true,
        'headerShowCenterPill' => true,
        'clockTimezone'        => 'Asia/Kuching',
        'clock24h'             => true,
        'chimeEnabled'         => true,
        'masterScalePreset'    => 'M',
        'scriptureVersion'     => 'Alkitab TB',
        'scriptureFontSize'    => 32,
        'scriptureFontFamily'  => 'sans',
        'scriptureStyle'       => 'bold-glass',
        'speakerFontSize'      => 32,
        'speakerFontFamily'    => 'sans',
        'speakerStyle'         => 'glass-card',
        'speakerPos'           => 'bottom-left',
        'tickerBadge'          => 'INFO NATAL 2026',
        'tickerFontSize'       => 26,
        'tickerDuration'       => 28,
    ];
}

function verifyAdminPassword(string $authFile, string $inputPw): bool {
    $defaultPw = 'mike16';
    if (!file_exists($authFile)) {
        atomicWriteJson($authFile, [
            'password_hash' => password_hash($defaultPw, PASSWORD_DEFAULT),
            'updatedAt'     => date('c'),
        ]);
        return ($inputPw === $defaultPw);
    }
    $data = readJsonFile($authFile, []);
    $hash = (string)($data['password_hash'] ?? '');
    if ($hash === '') {
        return ($inputPw === $defaultPw);
    }
    return password_verify($inputPw, $hash);
}

function detectLanIp(): string {
    $host = gethostname();
    if ($host) {
        $ips = @gethostbynamel($host);
        if (is_array($ips)) {
            foreach ($ips as $ip) {
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && $ip !== '127.0.0.1') {
                    return $ip;
                }
            }
        }
    }
    $serverAddr = $_SERVER['SERVER_ADDR'] ?? '';
    if ($serverAddr && $serverAddr !== '::1' && $serverAddr !== '127.0.0.1') {
        return $serverAddr;
    }
    return '127.0.0.1';
}

function buildDiagnostics(string $dataDir, string $churchPresetsFile): array {
    $requiredExts = ['pdo_sqlite', 'curl', 'openssl', 'simplexml', 'mbstring', 'json'];
    $optionalExts = ['gd', 'fileinfo'];
    $extensions = [];
    foreach ($requiredExts as $ext) {
        $extensions[] = ['name' => $ext, 'required' => true, 'loaded' => extension_loaded($ext)];
    }
    foreach ($optionalExts as $ext) {
        $extensions[] = ['name' => $ext, 'required' => false, 'loaded' => extension_loaded($ext)];
    }

    $pathsToCheck = [
        'config.json'     => __DIR__ . '/config.json',
        'obs_config.json' => __DIR__ . '/obs_config.json',
        'obs_state.json'  => __DIR__ . '/obs_state.json',
        'data/'           => $dataDir,
        'assets/'         => __DIR__ . '/assets',
        'databases/'      => EASYSLIDES_DB_DIR,
    ];
    $writability = [];
    foreach ($pathsToCheck as $label => $p) {
        $exists = file_exists($p);
        $writable = $exists ? is_writable($p) : is_writable(dirname($p));
        $writability[] = [
            'label'    => $label,
            'exists'   => $exists,
            'writable' => $writable,
        ];
    }

    $snapDir = __DIR__ . '/snapshots';
    $snapFiles = is_dir($snapDir) ? (glob($snapDir . '/*.png') ?: []) : [];
    $snapBytes = 0;
    foreach ($snapFiles as $sf) {
        $snapBytes += (int)@filesize($sf);
    }

    $dbs = getAvailableDatabases();
    $dbTotalBytes = 0;
    foreach ($dbs as $d) {
        $dbTotalBytes += (int)($d['size'] ?? 0);
    }

    $presets = readJsonFile($churchPresetsFile, []);

    return [
        'phpVersion'          => PHP_VERSION,
        'phpOs'               => PHP_OS_FAMILY . ' (' . php_uname('s') . ' ' . php_uname('r') . ')',
        'phpCli'              => getPhpCliExecutable(),
        'serverSoftware'      => $_SERVER['SERVER_SOFTWARE'] ?? 'CLI / Local PHP',
        'lanIp'               => detectLanIp(),
        'workspaceDir'        => str_replace('\\', '/', __DIR__),
        'extensions'          => $extensions,
        'writability'         => $writability,
        'dbCount'             => count($dbs),
        'dbTotalBytes'        => $dbTotalBytes,
        'snapshotCount'       => count($snapFiles),
        'snapshotBytes'       => $snapBytes,
        'scripturePresets'    => count($presets['scripturePresets'] ?? []),
        'sermonPresets'       => count($presets['sermonPresets'] ?? []),
        'tickerPresets'       => count($presets['tickerPresets'] ?? []),
        'serverTime'          => date('Y-m-d H:i:s T'),
    ];
}

function sanitizeMacros(array $rawMacros): array {
    $clean = [];
    foreach ($rawMacros as $idx => $m) {
        if (!is_array($m)) continue;
        $label = trim((string)($m['label'] ?? ''));
        if ($label === '') $label = 'MACRO ' . ($idx + 1);
        $id = trim((string)($m['id'] ?? ''));
        if ($id === '') $id = 'macro_' . bin2hex(random_bytes(4));
        $color = trim((string)($m['color'] ?? '#3b82f6'));
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            $color = '#3b82f6';
        }
        $icon = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string)($m['icon'] ?? 'bolt')) ?: 'bolt';
        $actions = [];
        if (isset($m['actions']) && is_array($m['actions'])) {
            foreach ($m['actions'] as $a) {
                if (!is_array($a)) continue;
                $type = trim((string)($a['type'] ?? ''));
                if ($type === '') continue;
                $data = (isset($a['data']) && is_array($a['data'])) ? $a['data'] : [];
                $actions[] = ['type' => $type, 'data' => $data];
            }
        }
        $clean[] = [
            'id'      => $id,
            'label'   => mb_substr($label, 0, 48, 'UTF-8'),
            'color'   => $color,
            'icon'    => $icon,
            'actions' => $actions,
        ];
    }
    return $clean;
}

// Parse request
$rawBody = file_get_contents('php://input');
$jsonBody = ($rawBody !== '' && str_starts_with(trim($rawBody), '{')) ? (json_decode($rawBody, true) ?: []) : [];
if (!is_array($jsonBody)) {
    $jsonBody = [];
}
$req = array_merge($_GET, $_POST, $jsonBody);
$action = (string)($req['action'] ?? 'get_all');

try {
    switch ($action) {
        case 'get_all': {
            $obsWsCfg = ObsConfig::load();
            $lyricCfg = loadLyricConfig($obsLyricCfgFile);
            $lyricState = readJsonFile($obsLyricStateFile, []);
            $lyricState['daemon_running'] = file_exists($daemonPidFile) && trim((string)@file_get_contents($daemonPidFile)) !== '';

            $churchState = array_merge(getDefaultChurchHudDefaults(), readJsonFile($churchStateFile, []));
            $appSettings = loadAppSettings($appSettingsFile);

            $dbs = getAvailableDatabases();
            foreach ($dbs as &$d) {
                try {
                    $pdo = new PDO('sqlite:' . $d['path']);
                    $d['song_count'] = (int)$pdo->query('SELECT COUNT(*) FROM "items"')->fetchColumn();
                } catch (Throwable $e) {
                    $d['song_count'] = 0;
                }
            }
            unset($d);

            echo json_encode([
                'ok'            => true,
                'obsWsConfig'   => $obsWsCfg,
                'obsWsDefaults' => ObsConfig::getDefaults(),
                'lyricConfig'   => $lyricCfg,
                'lyricState'    => $lyricState,
                'churchState'   => $churchState,
                'appSettings'   => $appSettings,
                'databases'     => $dbs,
                'diagnostics'   => buildDiagnostics($dataDir, $churchPresetsFile),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            break;
        }

        case 'save_obs_ws': {
            $payload = is_array($req['config'] ?? null) ? $req['config'] : $jsonBody;
            $cur = ObsConfig::load();
            $updates = [];

            if (array_key_exists('host', $payload)) {
                $updates['host'] = trim((string)$payload['host']) ?: '127.0.0.1';
            }
            if (array_key_exists('port', $payload)) {
                $updates['port'] = max(1, min(65535, (int)$payload['port']));
            }
            if (array_key_exists('password', $payload)) {
                $updates['password'] = (string)$payload['password'];
            }
            if (array_key_exists('connectionMode', $payload)) {
                $mode = strtolower(trim((string)$payload['connectionMode']));
                $updates['connectionMode'] = in_array($mode, ['auto', 'direct', 'php'], true) ? $mode : 'auto';
            }
            if (array_key_exists('previewFps', $payload)) {
                $updates['previewFps'] = max(0, min(60, (int)$payload['previewFps']));
            }
            if (array_key_exists('previewWidth', $payload)) {
                $updates['previewWidth'] = max(320, min(1920, (int)$payload['previewWidth']));
            }
            if (array_key_exists('previewFormat', $payload)) {
                $fmt = strtolower(trim((string)$payload['previewFormat']));
                $updates['previewFormat'] = in_array($fmt, ['jpg', 'png', 'webp'], true) ? $fmt : 'jpg';
            }
            foreach (['showGrid', 'showSafeZones', 'showBoxes', 'showOsd'] as $boolKey) {
                if (array_key_exists($boolKey, $payload)) {
                    $updates[$boolKey] = (bool)$payload[$boolKey];
                }
            }
            if (array_key_exists('macros', $payload) && is_array($payload['macros'])) {
                $updates['macros'] = sanitizeMacros($payload['macros']);
            }

            $saved = ObsConfig::save(array_merge($cur, $updates));
            echo json_encode([
                'ok'      => true,
                'message' => 'Tetapan OBS WebSocket & Canvas berjaya disimpan!',
                'config'  => $saved,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            break;
        }

        case 'save_macros': {
            $macros = is_array($req['macros'] ?? null) ? sanitizeMacros($req['macros']) : [];
            $saved = ObsConfig::save(['macros' => $macros]);
            echo json_encode([
                'ok'      => true,
                'message' => 'Broadcast Macros berjaya disimpan (' . count($macros) . ' macro)!',
                'macros'  => $saved['macros'],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            break;
        }

        case 'reset_macros': {
            $defaults = ObsConfig::getDefaults();
            $saved = ObsConfig::save(['macros' => $defaults['macros']]);
            echo json_encode([
                'ok'      => true,
                'message' => 'Default Broadcast Macros dipulihkan!',
                'macros'  => $saved['macros'],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            break;
        }

        case 'save_lyric_config': {
            $payload = is_array($req['config'] ?? null) ? $req['config'] : $jsonBody;
            $cur = loadLyricConfig($obsLyricCfgFile);

            $theme = strtolower(trim((string)($payload['theme'] ?? $cur['theme'])));
            $validThemes = [
                'glass', 'cinema', 'gradient', 'stage', 'royal-gold',
                'modern-pill', 'neon-worship', 'minimal-bar', 'karaoke-bold', 'sacred-serif',
            ];
            if (!in_array($theme, $validThemes, true)) {
                $theme = 'glass';
            }
            $pos = strtolower(trim((string)($payload['position'] ?? $cur['position'])));
            if (!in_array($pos, ['bottom', 'center', 'top'], true)) {
                $pos = 'bottom';
            }
            $textColor = trim((string)($payload['text_color'] ?? $cur['text_color']));
            if (!preg_match('/^#[0-9a-fA-F]{6}$/', $textColor)) $textColor = '#ffffff';
            $accentColor = trim((string)($payload['accent_color'] ?? $cur['accent_color']));
            if (!preg_match('/^#[0-9a-fA-F]{6}$/', $accentColor)) $accentColor = '#f97316';

            $validFonts = ['sans', 'outfit', 'inter', 'serif', 'georgia', 'mono', 'arial-black'];
            $fontFam = strtolower(trim((string)($payload['font_family'] ?? $cur['font_family'] ?? 'sans')));
            if (!in_array($fontFam, $validFonts, true)) {
                $fontFam = 'sans';
            }

            $updated = [
                'host'            => trim((string)($payload['host'] ?? $cur['host'])) ?: '127.0.0.1',
                'port'            => max(1, min(65535, (int)($payload['port'] ?? $cur['port']))),
                'service_type'    => in_array((int)($payload['service_type'] ?? $cur['service_type']), [0, 1], true) ? (int)($payload['service_type'] ?? $cur['service_type']) : 1,
                'password'        => (string)($payload['password'] ?? $cur['password']),
                'nickname'        => trim((string)($payload['nickname'] ?? $cur['nickname'])) ?: 'OBS-Overlay',
                'enabled'         => array_key_exists('enabled', $payload) ? (bool)$payload['enabled'] : (bool)$cur['enabled'],
                'theme'           => $theme,
                'font_family'     => $fontFam,
                'font_size'       => max(18, min(96, (int)($payload['font_size'] ?? $cur['font_size']))),
                'show_title'      => array_key_exists('show_title', $payload) ? (bool)$payload['show_title'] : (bool)$cur['show_title'],
                'show_section'    => array_key_exists('show_section', $payload) ? (bool)$payload['show_section'] : (bool)$cur['show_section'],
                'show_region2'    => array_key_exists('show_region2', $payload) ? (bool)$payload['show_region2'] : (bool)$cur['show_region2'],
                'position'        => $pos,
                'bg_opacity'      => round(max(0.0, min(1.0, (float)($payload['bg_opacity'] ?? $cur['bg_opacity']))), 2),
                'text_color'      => $textColor,
                'accent_color'    => $accentColor,
                'sync_church_hud' => array_key_exists('sync_church_hud', $payload) ? (bool)$payload['sync_church_hud'] : (bool)$cur['sync_church_hud'],
                'manual_override' => array_key_exists('manual_override', $payload) ? (bool)$payload['manual_override'] : (bool)($cur['manual_override'] ?? false),
            ];

            atomicWriteJson($obsLyricCfgFile, $updated);

            // Touch obs_state.json timestamp so obs.php immediately refreshes styles
            $curState = readJsonFile($obsLyricStateFile, []);
            $curState['updated_at_ms'] = (int)round(microtime(true) * 1000);
            atomicWriteJson($obsLyricStateFile, $curState);

            echo json_encode([
                'ok'      => true,
                'message' => 'Tetapan Easyslides Multicast & Lyric Overlay berjaya disimpan!',
                'config'  => $updated,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            break;
        }

        case 'save_church_hud': {
            $payload = is_array($req['settings'] ?? null) ? $req['settings'] : $jsonBody;
            $cur = array_merge(getDefaultChurchHudDefaults(), readJsonFile($churchStateFile, []));

            $allowedStringKeys = [
                'theme', 'churchName', 'serviceTitle', 'serviceSubtitle', 'churchMotto',
                'landingTitle', 'landingSubtitle', 'breakTitle', 'breakDesc',
                'socialFb', 'socialYt', 'socialWa',
                'givingBank', 'givingAccount', 'givingName', 'givingRef', 'givingPosMode',
                'headerStyle', 'liveBadgeText', 'clockTimezone', 'masterScalePreset',
                'scriptureVersion', 'scriptureFontFamily', 'scriptureStyle',
                'speakerFontFamily', 'speakerStyle', 'speakerPos',
                'tickerBadge',
            ];
            $allowedIntKeys = [
                'givingQrSize'      => [60, 480],
                'givingPosX'        => [5, 95],
                'givingPosY'        => [5, 95],
                'headerFontSize'    => [14, 54],
                'scriptureFontSize' => [18, 72],
                'speakerFontSize'   => [18, 72],
                'tickerFontSize'    => [12, 72],
                'tickerDuration'    => [6, 120],
            ];
            $allowedBoolKeys = [
                'headerVisible', 'headerShowLive', 'headerShowClock', 'headerShowCenterPill',
                'clock24h', 'chimeEnabled',
            ];

            foreach ($allowedStringKeys as $k) {
                if (array_key_exists($k, $payload)) {
                    $cur[$k] = trim((string)$payload[$k]);
                }
            }
            foreach ($allowedIntKeys as $k => [$min, $max]) {
                if (array_key_exists($k, $payload)) {
                    $cur[$k] = max($min, min($max, (int)$payload[$k]));
                }
            }
            foreach ($allowedBoolKeys as $k) {
                if (array_key_exists($k, $payload)) {
                    $cur[$k] = (bool)$payload[$k];
                }
            }
            if (array_key_exists('headerOpacity', $payload)) {
                $cur['headerOpacity'] = round(max(0.2, min(1.0, (float)$payload['headerOpacity'])), 2);
            }

            $cur['version'] = ((int)($cur['version'] ?? 0)) + 1;
            $cur['lastUpdated'] = time();

            atomicWriteJson($churchStateFile, $cur);

            echo json_encode([
                'ok'          => true,
                'message'     => 'Tetapan Church HUD & Identiti Gereja berjaya disimpan dan diselaraskan secara LIVE!',
                'churchState' => $cur,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            break;
        }

        case 'save_app_settings': {
            $payload = is_array($req['settings'] ?? null) ? $req['settings'] : $jsonBody;
            $cur = loadAppSettings($appSettingsFile);

            if (array_key_exists('defaultDbFile', $payload)) {
                $dbName = basename(trim((string)$payload['defaultDbFile']));
                if ($dbName !== '' && preg_match('/\.db$/i', $dbName)) {
                    $cur['defaultDbFile'] = $dbName;
                }
            }
            if (array_key_exists('autoConnectObs', $payload)) {
                $cur['autoConnectObs'] = (bool)$payload['autoConnectObs'];
            }
            if (array_key_exists('autoStartMulticast', $payload)) {
                $cur['autoStartMulticast'] = (bool)$payload['autoStartMulticast'];
            }
            if (array_key_exists('defaultCountdownSec', $payload)) {
                $cur['defaultCountdownSec'] = max(30, min(3600, (int)$payload['defaultCountdownSec']));
            }
            if (array_key_exists('uiLang', $payload)) {
                $lang = strtolower(trim((string)$payload['uiLang']));
                $cur['uiLang'] = in_array($lang, ['both', 'bm', 'en'], true) ? $lang : 'both';
            }

            atomicWriteJson($appSettingsFile, $cur);

            echo json_encode([
                'ok'          => true,
                'message'     => 'Tetapan Aplikasi & Default DB berjaya disimpan!',
                'appSettings' => $cur,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            break;
        }

        case 'upload_asset': {
            $assetType = strtolower(trim((string)($_POST['assetType'] ?? $_GET['assetType'] ?? '')));
            if (!in_array($assetType, ['logo', 'qr'], true)) {
                echo json_encode(['ok' => false, 'error' => 'Invalid assetType (must be logo or qr).']);
                exit;
            }
            if (!isset($_FILES['file']) || !is_array($_FILES['file'])) {
                echo json_encode(['ok' => false, 'error' => 'No image file uploaded.']);
                exit;
            }
            $file = $_FILES['file'];
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                echo json_encode(['ok' => false, 'error' => 'File upload error code: ' . (int)($file['error'] ?? -1)]);
                exit;
            }
            if ((int)($file['size'] ?? 0) > 5 * 1024 * 1024) {
                echo json_encode(['ok' => false, 'error' => 'Image too large (maximum 5 MB).']);
                exit;
            }
            $tmpPath = (string)($file['tmp_name'] ?? '');
            $imgInfo = @getimagesize($tmpPath);
            if ($imgInfo === false) {
                echo json_encode(['ok' => false, 'error' => 'Uploaded file is not a valid image.']);
                exit;
            }

            $mimeToExt = [
                'image/png'  => 'png',
                'image/jpeg' => 'jpg',
                'image/webp' => 'webp',
                'image/gif'  => 'gif',
            ];
            $mime = (string)($imgInfo['mime'] ?? '');
            if (!isset($mimeToExt[$mime])) {
                echo json_encode(['ok' => false, 'error' => 'Unsupported image format. Use PNG, JPG, WEBP, or GIF.']);
                exit;
            }
            $ext = $mimeToExt[$mime];

            $uploadDir = __DIR__ . '/assets/uploads';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0777, true);
            }
            $prefix = $assetType === 'logo' ? 'church_logo_' : 'offering_qr_';
            $filename = $prefix . date('Ymd_His') . '_' . bin2hex(random_bytes(2)) . '.' . $ext;
            $destPath = $uploadDir . '/' . $filename;

            if (!move_uploaded_file($tmpPath, $destPath)) {
                if (!@rename($tmpPath, $destPath)) {
                    echo json_encode(['ok' => false, 'error' => 'Failed to save uploaded image to assets/uploads/.']);
                    exit;
                }
            }

            $relUrl = './assets/uploads/' . $filename;
            $cur = array_merge(getDefaultChurchHudDefaults(), readJsonFile($churchStateFile, []));
            if ($assetType === 'logo') {
                $cur['churchLogoUrl'] = $relUrl;
            } else {
                $cur['givingQrUrl'] = $relUrl;
            }
            $cur['version'] = ((int)($cur['version'] ?? 0)) + 1;
            $cur['lastUpdated'] = time();
            atomicWriteJson($churchStateFile, $cur);

            echo json_encode([
                'ok'          => true,
                'message'     => ($assetType === 'logo' ? 'Logo Gereja' : 'Gambar QR DuitNow') . ' berjaya dimuat naik & dikemas kini!',
                'assetType'   => $assetType,
                'url'         => $relUrl,
                'width'       => (int)($imgInfo[0] ?? 0),
                'height'      => (int)($imgInfo[1] ?? 0),
                'churchState' => $cur,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            break;
        }

        case 'reset_asset': {
            $assetType = strtolower(trim((string)($req['assetType'] ?? '')));
            if (!in_array($assetType, ['logo', 'qr'], true)) {
                echo json_encode(['ok' => false, 'error' => 'Invalid assetType.']);
                exit;
            }
            $cur = array_merge(getDefaultChurchHudDefaults(), readJsonFile($churchStateFile, []));
            $defaultUrl = $assetType === 'logo' ? './assets/logo-sib.png' : './assets/qr-offering.jpg';
            if ($assetType === 'logo') {
                $cur['churchLogoUrl'] = $defaultUrl;
            } else {
                $cur['givingQrUrl'] = $defaultUrl;
            }
            $cur['version'] = ((int)($cur['version'] ?? 0)) + 1;
            $cur['lastUpdated'] = time();
            atomicWriteJson($churchStateFile, $cur);

            echo json_encode([
                'ok'          => true,
                'message'     => ($assetType === 'logo' ? 'Logo Gereja' : 'Gambar QR') . ' dipulihkan kepada lalai (default)!',
                'url'         => $defaultUrl,
                'churchState' => $cur,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            break;
        }

        case 'verify_admin': {
            $pw = trim((string)($req['adminPassword'] ?? ''));
            if (verifyAdminPassword($adminAuthFile, $pw)) {
                echo json_encode(['ok' => true, 'message' => 'Akses Pentadbir disahkan!']);
            } else {
                echo json_encode(['ok' => false, 'error' => 'Password Admin salah! Sila cuba lagi.']);
            }
            break;
        }

        case 'change_admin_password': {
            $curPw = trim((string)($req['currentPassword'] ?? ''));
            $newPw = trim((string)($req['newPassword'] ?? ''));
            if (!verifyAdminPassword($adminAuthFile, $curPw)) {
                echo json_encode(['ok' => false, 'error' => 'Password semasa tidak sah!']);
                exit;
            }
            if (strlen($newPw) < 4) {
                echo json_encode(['ok' => false, 'error' => 'Password baru mestilah sekurang-kurangnya 4 aksara.']);
                exit;
            }
            atomicWriteJson($adminAuthFile, [
                'password_hash' => password_hash($newPw, PASSWORD_DEFAULT),
                'updatedAt'     => date('c'),
            ]);
            echo json_encode(['ok' => true, 'message' => 'Password Pentadbir berjaya ditukar!']);
            break;
        }

        case 'export_full_backup': {
            $bundle = [
                'app'              => 'MegaOBS Studio',
                'schemaVersion'    => 2,
                'author'           => 'MIKE (mikex16) - https://pprz.net',
                'exportedAt'       => date('c'),
                'obs_ws_config'    => ObsConfig::load(),
                'obs_lyric_config' => loadLyricConfig($obsLyricCfgFile),
                'church_state'     => readJsonFile($churchStateFile, []),
                'church_presets'   => readJsonFile($churchPresetsFile, []),
                'about_contact'    => readJsonFile($aboutContactFile, []),
                'app_settings'     => loadAppSettings($appSettingsFile),
                'inquiries'        => readJsonFile($inquiriesFile, []),
            ];
            echo json_encode(['ok' => true, 'bundle' => $bundle], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            break;
        }

        case 'import_full_backup': {
            $pw = trim((string)($req['adminPassword'] ?? ''));
            if (!verifyAdminPassword($adminAuthFile, $pw)) {
                echo json_encode(['ok' => false, 'error' => 'Password Admin diperlukan atau tidak sah!']);
                exit;
            }
            $bundle = is_array($req['bundle'] ?? null) ? $req['bundle'] : [];
            if (empty($bundle)) {
                echo json_encode(['ok' => false, 'error' => 'Fail backup JSON tidak sah atau kosong.']);
                exit;
            }

            $restored = [];
            if (isset($bundle['obs_ws_config']) && is_array($bundle['obs_ws_config'])) {
                ObsConfig::save($bundle['obs_ws_config']);
                $restored[] = 'OBS WebSocket & Macros';
            }
            if (isset($bundle['obs_lyric_config']) && is_array($bundle['obs_lyric_config'])) {
                atomicWriteJson($obsLyricCfgFile, array_merge(getDefaultLyricConfig(), $bundle['obs_lyric_config']));
                $curState = readJsonFile($obsLyricStateFile, []);
                $curState['updated_at_ms'] = (int)round(microtime(true) * 1000);
                atomicWriteJson($obsLyricStateFile, $curState);
                $restored[] = 'Lyric & Multicast Config';
            }
            if (isset($bundle['church_state']) && is_array($bundle['church_state'])) {
                $st = $bundle['church_state'];
                $st['version'] = ((int)($st['version'] ?? 0)) + 1;
                $st['lastUpdated'] = time();
                atomicWriteJson($churchStateFile, $st);
                $restored[] = 'Church HUD State';
            }
            if (isset($bundle['church_presets']) && is_array($bundle['church_presets'])) {
                atomicWriteJson($churchPresetsFile, $bundle['church_presets']);
                $restored[] = 'Church Presets';
            }
            if (isset($bundle['about_contact']) && is_array($bundle['about_contact'])) {
                atomicWriteJson($aboutContactFile, $bundle['about_contact']);
                $restored[] = 'Contact Profile';
            }
            if (isset($bundle['app_settings']) && is_array($bundle['app_settings'])) {
                atomicWriteJson($appSettingsFile, array_merge(getDefaultAppSettings(), $bundle['app_settings']));
                $restored[] = 'App Settings';
            }
            if (isset($bundle['inquiries']) && is_array($bundle['inquiries'])) {
                atomicWriteJson($inquiriesFile, array_values($bundle['inquiries']));
                $restored[] = 'Inquiries Log';
            }

            echo json_encode([
                'ok'       => true,
                'message'  => 'Backup berjaya dipulihkan: ' . (empty($restored) ? 'Tiada bahagian dipadankan' : implode(', ', $restored)),
                'restored' => $restored,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            break;
        }

        case 'reset_section': {
            $pw = trim((string)($req['adminPassword'] ?? ''));
            if (!verifyAdminPassword($adminAuthFile, $pw)) {
                echo json_encode(['ok' => false, 'error' => 'Password Admin diperlukan atau tidak sah!']);
                exit;
            }
            $section = strtolower(trim((string)($req['section'] ?? '')));
            if ($section === 'obs_ws') {
                ObsConfig::save(ObsConfig::getDefaults());
                echo json_encode(['ok' => true, 'message' => 'Tetapan OBS WebSocket & Macros dipulihkan kepada lalai!']);
            } elseif ($section === 'lyric') {
                atomicWriteJson($obsLyricCfgFile, getDefaultLyricConfig());
                $curState = readJsonFile($obsLyricStateFile, []);
                $curState['updated_at_ms'] = (int)round(microtime(true) * 1000);
                atomicWriteJson($obsLyricStateFile, $curState);
                echo json_encode(['ok' => true, 'message' => 'Tetapan Easyslides & Lyric Overlay dipulihkan kepada lalai!']);
            } elseif ($section === 'hud') {
                $def = getDefaultChurchHudDefaults();
                $def['version'] = ((int)(readJsonFile($churchStateFile, [])['version'] ?? 0)) + 1;
                $def['lastUpdated'] = time();
                atomicWriteJson($churchStateFile, $def);
                echo json_encode(['ok' => true, 'message' => 'Tetapan Church HUD dipulihkan kepada lalai!']);
            } elseif ($section === 'app') {
                atomicWriteJson($appSettingsFile, getDefaultAppSettings());
                echo json_encode(['ok' => true, 'message' => 'Tetapan Aplikasi dipulihkan kepada lalai!']);
            } else {
                echo json_encode(['ok' => false, 'error' => 'Bahagian tetapan tidak dikenali.']);
            }
            break;
        }

        case 'clear_snapshots': {
            $pw = trim((string)($req['adminPassword'] ?? ''));
            if (!verifyAdminPassword($adminAuthFile, $pw)) {
                echo json_encode(['ok' => false, 'error' => 'Password Admin diperlukan atau tidak sah!']);
                exit;
            }
            $snapDir = __DIR__ . '/snapshots';
            $removed = 0;
            if (is_dir($snapDir)) {
                foreach ((glob($snapDir . '/*.png') ?: []) as $sf) {
                    if (@unlink($sf)) $removed++;
                }
            }
            echo json_encode([
                'ok'      => true,
                'message' => "{$removed} fail snapshot canvas telah dipadam.",
                'removed' => $removed,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            break;
        }

        default:
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => "Unknown action: {$action}"]);
    }
} catch (Throwable $e) {
    http_response_code(200);
    echo json_encode([
        'ok'    => false,
        'error' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
