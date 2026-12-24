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
/**
 * API Backend for OBS Overlay & Easyslides Multicast Controller
 */

require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$stateFile = __DIR__ . '/obs_state.json';
$configFile = __DIR__ . '/obs_config.json';
$pidFile = __DIR__ . '/obs_daemon.pid';

$rawBody = file_get_contents('php://input');
$body = $rawBody !== '' ? (json_decode($rawBody, true) ?: []) : [];
$req = array_merge($_GET, $_POST, $body);
$action = $req['action'] ?? 'state';

function getObsConfig(): array {
    global $configFile;
    $defaults = [
        'host' => '127.0.0.1',
        'port' => 9701,
        'service_type' => 1,
        'password' => '',
        'nickname' => 'OBS-Overlay',
        'enabled' => true,
        'theme' => 'glass', // glass, cinema, gradient, stage, royal-gold, modern-pill, neon-worship, minimal-bar, karaoke-bold, sacred-serif
        'font_family' => 'sans', // sans, outfit, inter, serif, georgia, mono, arial-black
        'font_size' => 42,
        'show_title' => true,
        'show_section' => true,
        'show_region2' => true,
        'position' => 'bottom',
        'bg_opacity' => 0.78,
        'text_color' => '#ffffff',
        'accent_color' => '#f97316',
        'sync_church_hud' => false,
        'manual_override' => false,
    ];
    if (file_exists($configFile)) {
        $d = json_decode((string)@file_get_contents($configFile), true);
        if (is_array($d)) {
            return array_merge($defaults, $d);
        }
    }
    return $defaults;
}

function syncLyricStateToChurchHud(array $st): void {
    $cfg = getObsConfig();
    if (empty($cfg['sync_church_hud'])) {
        return;
    }
    $churchFile = __DIR__ . '/data/church_state.json';
    if (!is_dir(__DIR__ . '/data')) {
        @mkdir(__DIR__ . '/data', 0777, true);
    }
    $cState = file_exists($churchFile) ? (json_decode((string)@file_get_contents($churchFile), true) ?: []) : [];
    $shouldHide = empty($st['show_running']) || !empty($st['is_black']) || !empty($st['is_clear']);
    $slide = $st['active_slide'] ?? [];
    $r1 = trim((string)($slide['region1'] ?? ''));
    $r2 = trim((string)($slide['region2'] ?? ''));

    if ($shouldHide || ($r1 === '' && $r2 === '')) {
        $cState['worshipVisible'] = false;
    } else {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $r1)), fn($l) => $l !== ''));
        $l1 = $lines[0] ?? '';
        $l2 = isset($lines[1]) ? implode(' / ', array_slice($lines, 1)) : $r2;

        $title1 = trim((string)($st['item']['title1'] ?? ''));
        $author = trim((string)($st['item']['author'] ?? ''));
        $section = trim((string)($slide['section'] ?? ''));

        $cState['worshipSongTitle'] = $title1 !== '' ? $title1 : 'LAGU PUJIAN';
        $cState['worshipArtist'] = $section !== '' ? $section : ($author !== '' ? $author : 'PUJIAN & PENYEMBAHAN');
        $cState['worshipLine1'] = $l1;
        $cState['worshipLine2'] = $l2;
        $cState['worshipVisible'] = true;
        $cState['tickerVisible'] = false;
        $cState['speakerLtVisible'] = false;
        $cState['scriptureVisible'] = false;
        $cState['givingLtVisible'] = false;
    }
    $cState['version'] = ((int)($cState['version'] ?? 0)) + 1;
    $cState['lastUpdated'] = (int)round(microtime(true) * 1000);
    @file_put_contents($churchFile, json_encode($cState, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

function getObsState(): array {
    global $stateFile, $pidFile;
    $defaults = [
        'connection_status' => 'idle',
        'connection_message' => 'Daemon not started.',
        'mode' => 'idle',
        'show_running' => false,
        'is_black' => false,
        'is_clear' => false,
        'cur_slide_no' => 0,
        'total_slides' => 0,
        'alert_text' => '',
        'item' => [
            'title1' => '',
            'author' => '',
            'slides' => [],
        ],
        'active_slide' => [
            'slide_no' => 0,
            'section' => '',
            'region1' => '',
            'region2' => '',
        ],
        'next_slide' => null,
        'updated_at_ms' => 0,
    ];
    if (file_exists($stateFile)) {
        $d = json_decode((string)@file_get_contents($stateFile), true);
        if (is_array($d)) {
            $defaults = array_merge($defaults, $d);
        }
    }
    $defaults['daemon_running'] = file_exists($pidFile) && trim((string)@file_get_contents($pidFile)) !== '';
    return $defaults;
}

function saveObsState(array $patch): array {
    global $stateFile;
    $cur = getObsState();
    $merged = array_merge($cur, $patch, [
        'updated_at_ms' => (int)round(microtime(true) * 1000),
    ]);
    $tmp = $stateFile . '.tmp';
    file_put_contents($tmp, json_encode($merged, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
    @rename($tmp, $stateFile);
    return $merged;
}

function testEasyslidesTcpPort(string $host, int $port, int $serviceType = 1, string $password = '', string $nickname = 'MegaOBS-Test'): array {
    $host = trim($host) ?: '127.0.0.1';
    $port = max(1, min(65535, $port));
    $serviceName = ($serviceType === 0) ? 'StageDisplay' : 'LiveScreen';

    $start = microtime(true);
    $errno = 0;
    $errstr = '';
    $socket = @stream_socket_client("tcp://{$host}:{$port}", $errno, $errstr, 2.0);
    $connectMs = round((microtime(true) - $start) * 1000, 1);

    if (!$socket) {
        return [
            'ok' => false,
            'portOpen' => false,
            'handshakeOk' => false,
            'host' => $host,
            'port' => $port,
            'latencyMs' => $connectMs,
            'error' => sprintf('Cannot connect to %s:%d (%s [%d]). Verify Easyslides Multicast is running on port %d.', $host, $port, $errstr ?: 'Connection refused/timeout', $errno, $port),
        ];
    }

    stream_set_blocking($socket, false);
    $buffer = '';
    $deadline = microtime(true) + 2.0;
    $clientId = '0';
    $handshakeOk = false;
    $refusedReason = '';
    $assignedName = $nickname;

    $buildXml = function (int $cmd, string $cid, string $m1 = '', string $m2 = ''): string {
        $esc = fn(string $s) => htmlspecialchars($s, ENT_XML1 | ENT_COMPAT, 'UTF-8');
        return "<?xml version=\"1.0\" encoding=\"utf-8\"?>\r\n"
            . "<Easyslides>\r\n  <SocketItem>\r\n"
            . "    <Command>{$cmd}</Command>\r\n"
            . "    <ClientNo>" . $esc($cid) . "</ClientNo>\r\n"
            . "    <ShowRunning>True</ShowRunning>\r\n"
            . "    <LiveScreenSize>0</LiveScreenSize>\r\n"
            . "    <CurSlideNo>0</CurSlideNo>\r\n"
            . "    <RemoteItemID>0</RemoteItemID>\r\n"
            . "    <TotalItems>0</TotalItems>\r\n"
            . "    <SlideTransition>0</SlideTransition>\r\n"
            . "    <MessageData1>" . $esc($m1) . "</MessageData1>\r\n"
            . "    <MessageData2>" . $esc($m2) . "</MessageData2>\r\n"
            . "    <MessageData3></MessageData3>\r\n"
            . "  </SocketItem>\r\n</Easyslides>";
    };

    $rsaToPem = function (string $xml): string {
        if (!preg_match('/<Modulus>(.*?)<\/Modulus>/s', $xml, $mMod) || !preg_match('/<Exponent>(.*?)<\/Exponent>/s', $xml, $mExp)) {
            return '';
        }
        $mod = base64_decode(trim($mMod[1]));
        $exp = base64_decode(trim($mExp[1]));
        if ($mod === false || $exp === false || $mod === '' || $exp === '') return '';
        if (ord($mod[0]) >= 0x80) $mod = "\x00" . $mod;
        if (ord($exp[0]) >= 0x80) $exp = "\x00" . $exp;
        $encLen = function (int $len): string {
            if ($len < 0x80) return chr($len);
            $b = '';
            while ($len > 0) { $b = chr($len & 0xFF) . $b; $len >>= 8; }
            return chr(0x80 | strlen($b)) . $b;
        };
        $asnInt = fn(string $b) => "\x02" . $encLen(strlen($b)) . $b;
        $asnSeq = fn(string $b) => "\x30" . $encLen(strlen($b)) . $b;
        $rsaPub = $asnSeq($asnInt($mod) . $asnInt($exp));
        $bitStr = "\x03" . $encLen(strlen($rsaPub) + 1) . "\x00" . $rsaPub;
        $algId = "\x30\x0d\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00";
        $spki = $asnSeq($algId . $bitStr);
        return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($spki), 64, "\n") . "-----END PUBLIC KEY-----\n";
    };

    while (microtime(true) < $deadline && is_resource($socket) && !feof($socket)) {
        $read = [$socket];
        $write = null;
        $except = null;
        $changed = @stream_select($read, $write, $except, 0, 200000);
        if ($changed === false) break;
        if ($changed > 0) {
            $chunk = @fread($socket, 32768);
            if ($chunk === false || $chunk === '') break;
            $buffer .= $chunk;

            while (($endPos = strpos($buffer, '</Easyslides>')) !== false) {
                $startPos = strpos($buffer, '<?xml');
                if ($startPos === false || $startPos > $endPos) {
                    $buffer = substr($buffer, $endPos + 13);
                    continue;
                }
                $pkt = substr($buffer, $startPos, ($endPos + 13) - $startPos);
                $buffer = substr($buffer, $endPos + 13);
                $xml = @simplexml_load_string($pkt);
                if (!$xml || !isset($xml->SocketItem)) continue;

                $si = $xml->SocketItem;
                $cmd = (int)$si->Command;
                $clientId = (string)$si->ClientNo;
                $msg1 = (string)$si->MessageData1;
                $msg2 = (string)$si->MessageData2;

                if ($cmd === 11) {
                    @fwrite($socket, $buildXml(12, $clientId, $serviceName));
                } elseif ($cmd === 13) {
                    $pubXml = trim($msg2) !== '' ? trim($msg2) : trim($msg1);
                    $pem = $rsaToPem($pubXml);
                    $encB64 = '';
                    if ($pem !== '') {
                        @openssl_public_encrypt($password, $encBytes, $pem, OPENSSL_PKCS1_OAEP_PADDING);
                        $encB64 = base64_encode($encBytes ?: '');
                    }
                    @fwrite($socket, $buildXml(14, $clientId, $nickname . "\n" . $encB64, $pubXml));
                } elseif ($cmd === 15) {
                    $refusedReason = trim($msg1) ?: 'Connection refused by Easyslides';
                    break 2;
                } elseif ($cmd === 16) {
                    $assignedName = trim(explode("\n", $msg1)[0] ?? $nickname);
                    $handshakeOk = true;
                    break 2;
                }
            }
        }
    }

    if (is_resource($socket)) {
        @fwrite($socket, $buildXml(105, $clientId));
        @fclose($socket);
    }

    $totalMs = round((microtime(true) - $start) * 1000, 1);

    if ($handshakeOk) {
        return [
            'ok' => true,
            'portOpen' => true,
            'handshakeOk' => true,
            'host' => $host,
            'port' => $port,
            'latencyMs' => $totalMs,
            'assignedName' => $assignedName,
            'service' => $serviceName,
            'message' => "Connected to Easyslides ({$host}:{$port}) as {$assignedName} [{$serviceName}]",
        ];
    }
    if ($refusedReason !== '') {
        return [
            'ok' => false,
            'portOpen' => true,
            'handshakeOk' => false,
            'host' => $host,
            'port' => $port,
            'latencyMs' => $totalMs,
            'error' => "TCP Port {$host}:{$port} is open, but Easyslides refused connection: {$refusedReason}",
        ];
    }

    return [
        'ok' => true,
        'portOpen' => true,
        'handshakeOk' => false,
        'host' => $host,
        'port' => $port,
        'latencyMs' => $connectMs,
        'message' => "TCP Port {$host}:{$port} is OPEN ({$connectMs} ms), but no Easyslides handshake response received within 2s.",
    ];
}

switch ($action) {
    case 'test_connection': {
        $cur = getObsConfig();
        $host = trim((string)($req['host'] ?? $cur['host']));
        $port = (int)($req['port'] ?? $cur['port']);
        $serviceType = (int)($req['service_type'] ?? $cur['service_type']);
        $password = (string)($req['password'] ?? $cur['password']);
        $nickname = trim((string)($req['nickname'] ?? $cur['nickname'])) ?: 'MegaOBS-Test';
        echo json_encode(
            testEasyslidesTcpPort($host, $port, $serviceType, $password, $nickname),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        break;
    }

    case 'state': {
        echo json_encode([
            'ok' => true,
            'config' => getObsConfig(),
            'state' => getObsState(),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        break;
    }

    case 'save_config': {
        $cur = getObsConfig();
        $validFonts = ['sans', 'outfit', 'inter', 'serif', 'georgia', 'mono', 'arial-black'];
        $fontFam = strtolower(trim((string)($req['font_family'] ?? $cur['font_family'])));
        if (!in_array($fontFam, $validFonts, true)) {
            $fontFam = 'sans';
        }
        $updated = [
            'host' => trim($req['host'] ?? $cur['host']),
            'port' => (int)($req['port'] ?? $cur['port']),
            'service_type' => (int)($req['service_type'] ?? $cur['service_type']),
            'password' => (string)($req['password'] ?? $cur['password']),
            'nickname' => trim($req['nickname'] ?? $cur['nickname']),
            'enabled' => isset($req['enabled']) ? (bool)$req['enabled'] : $cur['enabled'],
            'theme' => trim($req['theme'] ?? $cur['theme']),
            'font_family' => $fontFam,
            'font_size' => max(18, min(96, (int)($req['font_size'] ?? $cur['font_size']))),
            'show_title' => isset($req['show_title']) ? (bool)$req['show_title'] : $cur['show_title'],
            'show_section' => isset($req['show_section']) ? (bool)$req['show_section'] : $cur['show_section'],
            'show_region2' => isset($req['show_region2']) ? (bool)$req['show_region2'] : $cur['show_region2'],
            'position' => trim($req['position'] ?? $cur['position']),
            'bg_opacity' => max(0, min(1, (float)($req['bg_opacity'] ?? $cur['bg_opacity']))),
            'text_color' => trim($req['text_color'] ?? $cur['text_color']),
            'accent_color' => trim($req['accent_color'] ?? $cur['accent_color']),
            'sync_church_hud' => isset($req['sync_church_hud']) ? (bool)$req['sync_church_hud'] : (bool)$cur['sync_church_hud'],
            'manual_override' => isset($req['manual_override']) ? (bool)$req['manual_override'] : (bool)$cur['manual_override'],
        ];
        file_put_contents($configFile, json_encode($updated, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        // Touch state timestamp so OBS overlay picks up theme changes immediately
        saveObsState(['manual_override' => $updated['manual_override']]);
        echo json_encode(['ok' => true, 'config' => $updated, 'message' => 'OBS & Multicast settings saved!']);
        break;
    }

    case 'toggle_override': {
        $cur = getObsConfig();
        $next = isset($req['manual_override']) ? (bool)$req['manual_override'] : empty($cur['manual_override']);
        $cur['manual_override'] = $next;
        file_put_contents($configFile, json_encode($cur, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $st = saveObsState([
            'manual_override' => $next,
            'mode' => $next ? 'manual_override' : ($cur['enabled'] ? 'multicast' : 'manual_web'),
        ]);
        echo json_encode([
            'ok' => true,
            'manual_override' => $next,
            'config' => $cur,
            'state' => $st,
            'message' => $next
                ? 'Manual Override ON — Web console now controls live lyrics (Easyslides paused).'
                : 'Manual Override OFF — Easyslides Multicast live control resumed.',
        ]);
        break;
    }

    case 'start_daemon': {
        // Stop any existing daemon first so it cleanly closes its TCP slot on Easyslides
        if (file_exists($pidFile)) {
            $oldPid = (int)trim((string)@file_get_contents($pidFile));
            @unlink($pidFile);
            if ($oldPid > 0) {
                usleep(1100000);
            }
        }
        $cfg = getObsConfig();
        $targetStr = ($cfg['host'] ?? '127.0.0.1') . ':' . ($cfg['port'] ?? 9701);
        $phpExe = getPhpCliExecutable();
        $script = __DIR__ . DIRECTORY_SEPARATOR . 'multicast_daemon.php';
        $cmd = sprintf('start /B "" "%s" "%s" > NUL 2>&1', $phpExe, $script);
        pclose(popen($cmd, 'r'));
        usleep(600000);
        echo json_encode([
            'ok' => true,
            'message' => "Connecting to Easyslides at {$targetStr}...",
            'state' => getObsState(),
        ]);
        break;
    }

    case 'stop_daemon': {
        if (file_exists($pidFile)) {
            @unlink($pidFile);
        }
        $st = saveObsState([
            'connection_status' => 'stopped',
            'connection_message' => 'Disconnected from Easyslides TCP server.',
        ]);
        echo json_encode([
            'ok' => true,
            'message' => 'Disconnected from Easyslides.',
            'state' => $st,
        ]);
        break;
    }

    case 'push_slide': {
        // Allows pushing a song + slide directly from the Web UI / Test Controller to OBS!
        $title1 = trim($req['title1'] ?? '');
        $author = trim($req['author'] ?? '');
        $slides = $req['slides'] ?? [];
        $slideNo = max(1, (int)($req['slide_no'] ?? 1));

        $activeSlide = $slides[$slideNo - 1] ?? [
            'slide_no' => $slideNo,
            'section' => $req['section'] ?? '',
            'region1' => $req['region1'] ?? '',
            'region2' => $req['region2'] ?? '',
        ];
        $nextSlide = $slides[$slideNo] ?? null;

        $st = saveObsState([
            'mode' => 'manual_web',
            'show_running' => true,
            'is_black' => false,
            'is_clear' => false,
            'cur_slide_no' => $slideNo,
            'total_slides' => count($slides),
            'item' => [
                'title1' => $title1,
                'author' => $author,
                'slides' => $slides,
            ],
            'active_slide' => $activeSlide,
            'next_slide' => $nextSlide,
        ]);
        syncLyricStateToChurchHud($st);
        echo json_encode(['ok' => true, 'state' => $st]);
        break;
    }

    case 'toggle_state': {
        $cur = getObsState();
        $patch = [];
        if (isset($req['is_black'])) $patch['is_black'] = (bool)$req['is_black'];
        if (isset($req['is_clear'])) $patch['is_clear'] = (bool)$req['is_clear'];
        if (isset($req['show_running'])) $patch['show_running'] = (bool)$req['show_running'];
        if (isset($req['alert_text'])) $patch['alert_text'] = (string)$req['alert_text'];
        $st = saveObsState($patch);
        syncLyricStateToChurchHud($st);
        echo json_encode(['ok' => true, 'state' => $st]);
        break;
    }

    default:
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => "Unknown action: $action"]);
}
