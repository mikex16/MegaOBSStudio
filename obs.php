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
 * OBS Studio Browser Source Lyric Overlay (1920x1080, transparent background)
 * Supported themes (10):
 *   Transparent Background Styles:
 *     cinema | neon-worship | karaoke-bold | sacred-serif | minimal-bar | gradient
 *   Card / Banner / Stage Styles (obey bg_opacity smoothly down to 0):
 *     glass | royal-gold | modern-pill | stage
 * Supported fonts (7):
 *   sans | outfit | inter | serif | georgia | mono | arial-black
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Easyslides OBS Lyric Overlay</title>
  <link rel="icon" type="image/png" href="./assets/logo-sib.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&family=Inter:wght@600;700;800&family=JetBrains+Mono:wght@600;700;800&family=Outfit:wght@600;700;800;900&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
  <style>
    :root {
      --font-size: 42px;
      --text-color: #ffffff;
      --accent-color: #f97316;
      --bg-opacity: 0.78;
      --lyric-font: 'Plus Jakarta Sans', 'Segoe UI', 'Inter', -apple-system, BlinkMacSystemFont, Roboto, sans-serif;
    }

    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    html, body {
      width: 100vw;
      height: 100vh;
      overflow: hidden;
      background: transparent !important;
      border: none !important;
      outline: none !important;
      font-family: var(--lyric-font);
      -webkit-font-smoothing: antialiased;
    }

    .overlay-viewport {
      width: 100vw;
      height: 100vh;
      display: flex;
      flex-direction: column;
      justify-content: flex-end;
      align-items: center;
      padding: 48px 80px;
      position: relative;
      background: transparent;
      border: none !important;
      outline: none !important;
      transition: all 0.25s ease;
    }

    .overlay-viewport.pos-top {
      justify-content: flex-start;
    }

    .overlay-viewport.pos-center {
      justify-content: center;
    }

    .overlay-viewport.pos-bottom {
      justify-content: flex-end;
    }

    /* Main Lower-Third Container */
    .lyric-box {
      max-width: 1560px;
      width: auto;
      min-width: 640px;
      text-align: center;
      opacity: 1;
      border: none;
      outline: none !important;
      background: transparent;
      transform: translateY(0);
      transition: opacity 0.25s cubic-bezier(0.16, 1, 0.3, 1), transform 0.25s cubic-bezier(0.16, 1, 0.3, 1), background 0.22s ease;
    }

    .lyric-box.hidden {
      opacity: 0;
      transform: translateY(18px);
      pointer-events: none;
    }

    /* ========================================================================
       1. CINEMA OUTLINE (cinema) — 100% Transparent Background + Broadcast Stroke
       ======================================================================== */
    .theme-cinema .lyric-box {
      background: transparent !important;
      box-shadow: none !important;
      padding: 14px 28px;
    }

    .theme-cinema .lyric-region1,
    .theme-cinema .lyric-region2 {
      font-weight: 800;
      letter-spacing: 0.02em;
      -webkit-text-stroke: 1.5px rgba(0, 0, 0, 0.88);
      paint-order: stroke fill;
      text-shadow:
        -3px -3px 0 #000,
         3px -3px 0 #000,
        -3px  3px 0 #000,
         3px  3px 0 #000,
         0px  5px 18px rgba(0, 0, 0, 0.98),
         0px  0px 30px rgba(0, 0, 0, 0.92);
    }

    /* ========================================================================
       2. NEON WORSHIP GLOW (neon-worship) — 100% Transparent + Accent Glow
       ======================================================================== */
    .theme-neon-worship .lyric-box {
      background: transparent !important;
      box-shadow: none !important;
      padding: 16px 36px;
    }

    .theme-neon-worship .lyric-region1 {
      font-weight: 800;
      letter-spacing: 0.02em;
      text-shadow:
        0 0 8px rgba(0, 0, 0, 0.95),
        0 2px 10px rgba(0, 0, 0, 0.95),
        0 0 18px var(--accent-color),
        0 0 38px color-mix(in srgb, var(--accent-color) 75%, transparent);
    }

    .theme-neon-worship .lyric-region2 {
      text-shadow:
        0 2px 8px rgba(0, 0, 0, 0.95),
        0 0 14px color-mix(in srgb, var(--accent-color) 65%, transparent);
    }

    /* ========================================================================
       3. ALL CAPS BOLD (karaoke-bold) — 100% Transparent + Max Phone Legibility
       ======================================================================== */
    .theme-karaoke-bold .lyric-box {
      background: transparent !important;
      box-shadow: none !important;
      padding: 14px 36px;
    }

    .theme-karaoke-bold .lyric-region1 {
      font-weight: 900;
      text-transform: uppercase;
      letter-spacing: 0.045em;
      -webkit-text-stroke: 2px rgba(0, 0, 0, 0.92);
      paint-order: stroke fill;
      text-shadow:
        0 4px 0 rgba(0, 0, 0, 0.92),
        0 6px 20px rgba(0, 0, 0, 0.95),
        0 0 28px rgba(0, 0, 0, 0.85);
    }

    .theme-karaoke-bold .lyric-region2 {
      text-transform: uppercase;
      font-weight: 800;
      text-shadow:
        -2px -2px 0 #000,
         2px -2px 0 #000,
        -2px  2px 0 #000,
         2px  2px 0 #000,
         0px  4px 12px rgba(0, 0, 0, 0.95);
    }

    /* ========================================================================
       4. SACRED SERIF (sacred-serif) — 100% Transparent Classic Hymnal
       ======================================================================== */
    .theme-sacred-serif .lyric-box {
      background: transparent !important;
      box-shadow: none !important;
      padding: 16px 40px;
    }

    .theme-sacred-serif .lyric-region1 {
      font-weight: 700;
      letter-spacing: 0.035em;
      text-shadow:
        0 2px 6px rgba(0, 0, 0, 0.95),
        0 4px 18px rgba(0, 0, 0, 0.9),
        0 0 24px rgba(245, 194, 66, 0.42);
    }

    .theme-sacred-serif .lyric-region2 {
      font-style: italic;
      color: #fde68a;
      text-shadow:
        0 2px 6px rgba(0, 0, 0, 0.95),
        0 4px 14px rgba(0, 0, 0, 0.9);
    }

    /* ========================================================================
       5. ACCENT LEFT BAR (minimal-bar) — 100% Transparent + Accent Stripe
       ======================================================================== */
    .theme-minimal-bar.overlay-viewport {
      align-items: flex-start;
      padding: 48px 96px;
    }

    .theme-minimal-bar .lyric-box {
      text-align: left;
      min-width: 600px;
      max-width: 1460px;
      background: transparent !important;
      box-shadow: none !important;
      border-left: 7px solid var(--accent-color);
      border-radius: 2px;
      padding: 8px 28px 10px 26px;
    }

    .theme-minimal-bar .meta-bar {
      justify-content: flex-start;
    }

    .theme-minimal-bar .lyric-region1,
    .theme-minimal-bar .lyric-region2 {
      text-shadow:
        -2px -2px 0 rgba(0, 0, 0, 0.85),
         2px -2px 0 rgba(0, 0, 0, 0.85),
        -2px  2px 0 rgba(0, 0, 0, 0.85),
         2px  2px 0 rgba(0, 0, 0, 0.85),
         0px  4px 18px rgba(0, 0, 0, 0.95);
    }

    /* ========================================================================
       6. WORSHIP GRADIENT FADE (gradient) — Transparent Feathered Edge Scrim
       ======================================================================== */
    .theme-gradient.overlay-viewport {
      padding: 0;
    }

    .theme-gradient .lyric-box {
      width: 100vw;
      max-width: 100vw;
      min-width: 100vw;
      background: linear-gradient(
        180deg,
        rgba(7, 12, 26, 0) 0%,
        rgba(7, 12, 26, calc(var(--bg-opacity) * 0.35)) 25%,
        rgba(9, 15, 32, calc(var(--bg-opacity) * 0.78)) 60%,
        rgba(7, 11, 24, var(--bg-opacity)) 100%
      );
      box-shadow: none;
      padding: 52px 90px 44px;
    }

    .theme-gradient.pos-center .lyric-box {
      background: linear-gradient(
        180deg,
        rgba(7, 12, 26, 0) 0%,
        rgba(10, 16, 34, var(--bg-opacity)) 24%,
        rgba(10, 16, 34, var(--bg-opacity)) 76%,
        rgba(7, 12, 26, 0) 100%
      );
      padding: 46px 90px;
    }

    .theme-gradient.pos-top .lyric-box {
      background: linear-gradient(
        0deg,
        rgba(7, 12, 26, 0) 0%,
        rgba(7, 12, 26, calc(var(--bg-opacity) * 0.35)) 25%,
        rgba(9, 15, 32, calc(var(--bg-opacity) * 0.78)) 60%,
        rgba(7, 11, 24, var(--bg-opacity)) 100%
      );
      padding: 40px 90px 56px;
    }

    /* ========================================================================
       7. GLASS CARD (glass) — Adjustable Opacity Frosted Navy Card
       ======================================================================== */
    .theme-glass .lyric-box {
      background: rgba(13, 21, 40, var(--bg-opacity));
      border-radius: 18px;
      padding: 24px 48px 28px;
      box-shadow:
        inset 0 1px 0 rgba(255, 255, 255, calc(var(--bg-opacity) * 0.22)),
        0 20px 50px rgba(0, 0, 0, calc(var(--bg-opacity) * 0.65));
    }

    /* ========================================================================
       8. ROYAL GOLD BANNER (royal-gold) — Sacred Gold Framed Card
       ======================================================================== */
    .theme-royal-gold .lyric-box {
      width: min(1520px, 90vw);
      background: linear-gradient(
        135deg,
        rgba(12, 25, 58, var(--bg-opacity)) 0%,
        rgba(20, 42, 92, var(--bg-opacity)) 50%,
        rgba(10, 20, 46, var(--bg-opacity)) 100%
      );
      border-top: 3px solid #f5c242;
      border-bottom: 3px solid #d4af37;
      border-radius: 14px;
      padding: 24px 54px 28px;
      box-shadow:
        0 0 32px rgba(245, 194, 66, 0.25),
        0 18px 46px rgba(0, 0, 0, calc(var(--bg-opacity) * 0.72));
    }

    .theme-royal-gold .section-pill {
      background: linear-gradient(135deg, #f5c242, #d4af37);
      color: #090d16;
    }

    /* ========================================================================
       9. MODERN PILL BAR (modern-pill) — Capsule Lower-Third
       ======================================================================== */
    .theme-modern-pill .lyric-box {
      background: rgba(12, 18, 32, var(--bg-opacity));
      border-radius: 999px;
      border-left: 8px solid var(--accent-color);
      border-right: 8px solid var(--accent-color);
      padding: 20px 64px 24px;
      box-shadow:
        inset 0 1px 0 rgba(255, 255, 255, calc(var(--bg-opacity) * 0.18)),
        0 18px 46px rgba(0, 0, 0, calc(var(--bg-opacity) * 0.72));
    }

    /* ========================================================================
       10. STAGE MONITOR (stage) — Full-Screen Confidence Monitor + Clock + Next
       ======================================================================== */
    .theme-stage.overlay-viewport {
      background: #090d16 !important;
      justify-content: space-between;
      align-items: stretch;
      padding: 36px 56px;
    }

    .theme-stage.stage-is-hidden.overlay-viewport {
      background: transparent !important;
    }

    .theme-stage.stage-is-hidden .stage-top-bar,
    .theme-stage.stage-is-hidden .stage-next-box {
      display: none !important;
    }

    .theme-stage .lyric-box {
      max-width: 100%;
      width: 100%;
      min-width: 0;
      flex: 1;
      display: flex;
      flex-direction: column;
      justify-content: center;
      background: transparent !important;
      box-shadow: none !important;
    }

    .theme-stage .lyric-region1 {
      font-size: calc(var(--font-size) * 1.25);
      font-weight: 800;
    }

    /* When opacity is explicitly set to 0, hide box backgrounds on card styles too */
    .no-bg-box:not(.theme-stage):not(.theme-minimal-bar) .lyric-box {
      background: transparent !important;
      box-shadow: none !important;
      border-color: transparent !important;
    }

    /* Meta Header (Song Title + Section Pill) */
    .meta-bar {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 10px;
      margin-bottom: 12px;
    }

    .meta-bar:empty {
      display: none;
    }

    .section-pill {
      background: var(--accent-color);
      color: #ffffff;
      font-size: 14px;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.08em;
      padding: 4px 12px;
      border-radius: 999px;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.45);
    }

    .song-title-pill {
      background: rgba(15, 23, 42, 0.62);
      color: rgba(255, 255, 255, 0.94);
      font-size: 14px;
      font-weight: 600;
      padding: 4px 13px;
      border-radius: 999px;
      border: none !important;
    }

    /* Lyric Lines */
    .lyric-region1 {
      font-family: var(--lyric-font);
      font-size: var(--font-size);
      font-weight: 700;
      color: var(--text-color);
      line-height: 1.32;
      letter-spacing: 0.01em;
      white-space: pre-line;
      text-shadow: 0 2px 12px rgba(0, 0, 0, 0.82);
      transition: opacity 0.16s ease, transform 0.16s ease;
    }

    .lyric-region2 {
      font-family: var(--lyric-font);
      margin-top: 10px;
      font-size: calc(var(--font-size) * 0.78);
      font-weight: 600;
      color: #fde047;
      line-height: 1.32;
      white-space: pre-line;
      text-shadow: 0 2px 10px rgba(0, 0, 0, 0.85);
    }

    .lyric-fade-step {
      opacity: 0.15;
      transform: translateY(4px);
    }

    /* Stage Monitor Extra Elements */
    .stage-top-bar {
      display: none;
      align-items: center;
      justify-content: space-between;
      border-bottom: 1px solid #1e293b;
      padding-bottom: 16px;
    }

    .theme-stage .stage-top-bar {
      display: flex;
    }

    .stage-clock {
      font-size: 36px;
      font-weight: 800;
      color: #38bdf8;
      font-variant-numeric: tabular-nums;
    }

    .stage-next-box {
      display: none;
      border-top: 2px solid #1e293b;
      padding-top: 20px;
      text-align: left;
    }

    .theme-stage .stage-next-box {
      display: block;
    }

    .stage-next-label {
      font-size: 13px;
      font-weight: 700;
      text-transform: uppercase;
      color: #94a3b8;
      letter-spacing: 0.08em;
      margin-bottom: 6px;
    }

    .stage-next-lyrics {
      font-size: calc(var(--font-size) * 0.62);
      color: #94a3b8;
      white-space: pre-line;
      line-height: 1.35;
    }

    /* Alert Banner */
    .alert-banner {
      position: fixed;
      top: 36px;
      left: 50%;
      transform: translateX(-50%);
      background: rgba(220, 38, 38, 0.94);
      color: #fff;
      font-size: 24px;
      font-weight: 700;
      padding: 10px 28px;
      border-radius: 999px;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.55);
      display: none;
      z-index: 50;
    }

    .alert-banner.visible {
      display: block;
    }
  </style>
</head>
<body>

  <div class="alert-banner" id="alertBanner"></div>

  <div class="overlay-viewport theme-glass pos-bottom" id="viewport">
    <!-- Stage Monitor Header (only visible in theme=stage) -->
    <div class="stage-top-bar">
      <div>
        <div id="stageSongTitle" style="font-size:24px; font-weight:700; color:#f8fafc;"></div>
        <div id="stageSlideCounter" style="font-size:15px; color:#94a3b8; margin-top:2px;"></div>
      </div>
      <div class="stage-clock" id="stageClock">00:00:00</div>
    </div>

    <!-- Main Lower-Third Lyric Box -->
    <div class="lyric-box hidden" id="lyricBox">
      <div class="meta-bar" id="metaBar"></div>
      <div class="lyric-region1" id="lyricRegion1"></div>
      <div class="lyric-region2" id="lyricRegion2" style="display:none;"></div>
    </div>

    <!-- Stage Monitor Next Slide Footer (only visible in theme=stage) -->
    <div class="stage-next-box">
      <div class="stage-next-label">Next Slide</div>
      <div class="stage-next-lyrics" id="stageNextLyrics">—</div>
    </div>
  </div>

  <script>
    const urlParams = new URLSearchParams(window.location.search);
    const forcedTheme = urlParams.get('theme');
    let lastUpdatedMs = -1;
    let lastConfigSig = '';
    let lastSlideSignature = '';
    let cachedState = {};
    let cachedConfig = {};

    const LYRIC_FONT_MAP = {
      'sans': "'Plus Jakarta Sans', 'Segoe UI', 'Inter', sans-serif",
      'outfit': "'Outfit', 'Plus Jakarta Sans', 'Segoe UI', sans-serif",
      'inter': "'Inter', 'Segoe UI', Roboto, sans-serif",
      'serif': "'Cinzel', Georgia, 'Times New Roman', serif",
      'georgia': "Georgia, 'Times New Roman', serif",
      'mono': "'JetBrains Mono', 'Cascadia Code', Consolas, monospace",
      'arial-black': "'Arial Black', Impact, 'Outfit', sans-serif"
    };

    function updateClock() {
      const now = new Date();
      document.getElementById('stageClock').textContent = now.toLocaleTimeString('en-GB', { hour12: false });
    }
    setInterval(updateClock, 1000);
    updateClock();

    function applyVisualConfig(cfg, isHidden = false) {
      const theme = forcedTheme || cfg.theme || 'glass';
      const pos = urlParams.get('pos') || cfg.position || 'bottom';
      const fontSize = urlParams.get('fontsize') || cfg.font_size || 42;
      const fontKey = urlParams.get('font') || cfg.font_family || (theme === 'sacred-serif' ? 'serif' : 'sans');
      const textColor = cfg.text_color || '#ffffff';
      const accentColor = cfg.accent_color || '#f97316';
      const rawOpacity = Math.max(0, Math.min(1, Number(cfg.bg_opacity ?? 0.78)));

      const vp = document.getElementById('viewport');
      const noBgClass = (rawOpacity <= 0.02) ? ' no-bg-box' : '';
      const stageHiddenClass = (theme === 'stage' && isHidden && forcedTheme !== 'stage') ? ' stage-is-hidden' : '';
      vp.className = `overlay-viewport theme-${theme} pos-${pos}${noBgClass}${stageHiddenClass}`;

      document.documentElement.style.setProperty('--font-size', `${fontSize}px`);
      document.documentElement.style.setProperty('--lyric-font', LYRIC_FONT_MAP[fontKey] || LYRIC_FONT_MAP.sans);
      document.documentElement.style.setProperty('--text-color', textColor);
      document.documentElement.style.setProperty('--accent-color', accentColor);
      document.documentElement.style.setProperty('--bg-opacity', String(rawOpacity));
    }

    function renderOverlay(cfg, st) {
      cachedConfig = cfg || cachedConfig;
      cachedState = st || cachedState;

      const alertEl = document.getElementById('alertBanner');
      if (st.alert_text && st.alert_text.trim() !== '') {
        alertEl.textContent = st.alert_text;
        alertEl.classList.add('visible');
      } else {
        alertEl.classList.remove('visible');
      }

      const box = document.getElementById('lyricBox');
      const reg1El = document.getElementById('lyricRegion1');
      const reg2El = document.getElementById('lyricRegion2');
      const metaBar = document.getElementById('metaBar');

      const slide = st.active_slide || {};
      const r1 = (slide.region1 || '').trim();
      const r2 = (slide.region2 || '').trim();
      const section = (slide.section || '').trim();
      const title1 = ((st.item && st.item.title1) || '').trim();

      // Hide overlay if show is not running, or Black/Clear screen is active, or slide has no text
      const shouldHide = !st.show_running || st.is_black || st.is_clear || (r1 === '' && r2 === '');

      applyVisualConfig(cfg, shouldHide);

      if (shouldHide) {
        box.classList.add('hidden');
        document.getElementById('stageNextLyrics').textContent = '—';
        return;
      }

      box.classList.remove('hidden');

      // Meta pills (Section & Title)
      const pills = [];
      if (cfg.show_section && section !== '') {
        pills.push(`<span class="section-pill">${escapeHtml(section)}</span>`);
      }
      if (cfg.show_title && title1 !== '') {
        pills.push(`<span class="song-title-pill">${escapeHtml(title1)}</span>`);
      }
      metaBar.innerHTML = pills.join('');

      // Stage monitor top/bottom info
      document.getElementById('stageSongTitle').textContent = title1 || 'Live Output';
      document.getElementById('stageSlideCounter').textContent =
        st.total_slides > 0 ? `Slide ${st.cur_slide_no} of ${st.total_slides}${section ? ' • ' + section : ''}` : '';
      document.getElementById('stageNextLyrics').textContent =
        (st.next_slide && st.next_slide.region1) ? st.next_slide.region1 : 'End of Item';

      // Always keep region2 visibility synced with cfg.show_region2
      if (cfg.show_region2 && r2 !== '') {
        reg2El.textContent = r2;
        reg2El.style.display = 'block';
      } else {
        reg2El.style.display = 'none';
      }

      // Smooth cross-fade when lyric text changes
      const sig = `${r1}||${r2}`;
      if (sig !== lastSlideSignature) {
        lastSlideSignature = sig;
        reg1El.classList.add('lyric-fade-step');
        setTimeout(() => {
          reg1El.textContent = r1;
          reg1El.classList.remove('lyric-fade-step');
        }, 90);
      }
    }

    function escapeHtml(str) {
      return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
    }

    // Instant live style updates from index.php / settings.php without waiting for poll
    if ('BroadcastChannel' in window) {
      const lyricChan = new BroadcastChannel('megaobs_lyric_sync');
      lyricChan.onmessage = (ev) => {
        if (ev.data && ev.data.type === 'LYRIC_CONFIG_UPDATED' && ev.data.config) {
          const mergedCfg = { ...cachedConfig, ...ev.data.config };
          lastConfigSig = JSON.stringify(mergedCfg);
          renderOverlay(mergedCfg, cachedState);
        }
      };
    }

    async function pollState() {
      try {
        const res = await fetch('obs_api.php?action=state&_=' + Date.now(), { cache: 'no-store' });
        const data = await res.json();
        if (data && data.ok) {
          const cfgSig = JSON.stringify(data.config || {});
          if (data.state.updated_at_ms !== lastUpdatedMs || cfgSig !== lastConfigSig) {
            lastUpdatedMs = data.state.updated_at_ms;
            lastConfigSig = cfgSig;
            renderOverlay(data.config, data.state);
          }
        }
      } catch (e) {
        // Ignore transient network errors
      }
    }

    setInterval(pollState, 180);
    pollState();
  </script>
</body>
</html>
