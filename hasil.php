<?php
session_start();
if (!isset($_SESSION['wa_wrapped'])) {
    header('Location: index.php');
    exit;
}
$data = $_SESSION['wa_wrapped'];
$jsonData = json_encode($data, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

function getTop($arr, $defaultVal = 0) {
    if (empty($arr) || !is_array($arr)) return ['-', $defaultVal];
    $key = array_key_first($arr);
    return [$key, $arr[$key]];
}

list($topPengirimNama, $topPengirimJumlah) = getTop($data['top_pengirim'] ?? []);
list($topNovelistNama, $topNovelistKata)   = getTop($data['avg_kata'] ?? []);
list($topDryNama, $topDryKata)             = getTop($data['dry_texter'] ?? []);
list($topFastNama, $topFastMenit)          = getTop($data['fast_response'] ?? []);
list($topGhostNama, $topGhostMenit)        = getTop($data['ghoster'] ?? []);
list($topStarterNama, $topStarterJumlah)   = getTop($data['starter_chat'] ?? []);
list($topSpamNama, $topSpamJumlah)         = getTop($data['max_streak'] ?? []);
list($topKalongNama, $topKalongJumlah)     = getTop($data['duta_kalong'] ?? []);
list($topTanyaNama, $topTanyaJumlah)       = getTop($data['paling_penasaran'] ?? []);
list($topNgegasNama, $topNgegasJumlah)     = getTop($data['tukang_ngegas'] ?? []);
list($topKetawaNama, $topKetawaJumlah)     = getTop($data['tukang_ketawa'] ?? []);

/* ---------- Helper tampilan saja (tidak mengubah data/logika) ---------- */

// Render daftar ranking top 4 (nama, nilai, dan bar proporsional)
function rankRows($arr, $suffix = '', $bar = true, $fmt = false) {
    $arr = is_array($arr) ? array_slice($arr, 0, 4, true) : [];
    $max = 0;
    foreach ($arr as $v) { if (is_numeric($v) && $v > $max) $max = $v; }
    $i = 1;
    foreach ($arr as $nama => $v) {
        $pct = ($bar && $max > 0 && is_numeric($v)) ? round(($v / $max) * 100) : 0;
        $val = ($fmt && is_numeric($v)) ? number_format($v) : $v;
        echo '<div class="rank' . ($i === 1 ? ' first' : '') . '">';
        echo '<span class="no">' . sprintf('%02d', $i) . '</span>';
        echo '<span class="nm">' . htmlspecialchars((string)$nama) . '</span>';
        echo '<span class="vl">' . htmlspecialchars((string)$val . $suffix) . '</span>';
        if ($bar) echo '<span class="bar"><i style="--w:' . $pct . '%"></i></span>';
        echo '</div>';
        $i++;
    }
}

// Huruf pertama nama untuk avatar
function initial($n) {
    $n = trim((string)$n);
    if ($n === '') return '?';
    return htmlspecialchars(mb_strtoupper(mb_substr($n, 0, 1, 'UTF-8'), 'UTF-8'));
}

$pctTop = $data['total_pesan'] > 0 ? round(($topPengirimJumlah / $data['total_pesan']) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hasil WA Wrapped (15 Slides)</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.9.2/dist/confetti.browser.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
    <style>
        @property --sweep { syntax: '<number>'; inherits: false; initial-value: 0; }

        :root {
            --display: 'Bricolage Grotesque', 'Plus Jakarta Sans', sans-serif;
            --mono: 'Space Mono', ui-monospace, monospace;
            --ease: cubic-bezier(.22, 1, .36, 1);
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html { -webkit-tap-highlight-color: transparent; }
        body {
            min-height: 100vh;
            min-height: 100dvh;
            background: #050507;
            color: #fff;
            font-family: 'Plus Jakarta Sans', sans-serif;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 14px;
            padding: 16px;
            overflow-x: hidden;
            position: relative;
        }
        b { font-weight: 800; }
        button { font-family: inherit; color: inherit; border: 0; background: none; cursor: pointer; }

        /* ---------- Ambient background di luar kartu ---------- */
        .ambient { position: fixed; inset: 0; z-index: 0; pointer-events: none; overflow: hidden; }
        .ambient i {
            position: absolute; width: 60vmax; height: 60vmax; border-radius: 50%;
            background: radial-gradient(circle, rgba(139, 92, 246, .28), transparent 65%);
            animation: drift 22s ease-in-out infinite alternate;
        }
        .ambient i:nth-child(1) { top: -25vmax; left: -15vmax; }
        .ambient i:nth-child(2) {
            bottom: -30vmax; right: -20vmax;
            background: radial-gradient(circle, rgba(236, 72, 153, .22), transparent 65%);
            animation-duration: 28s;
        }
        .ambient::after {
            content: ""; position: absolute; inset: 0; opacity: .5;
            background-image: radial-gradient(rgba(255,255,255,.06) 1px, transparent 1px);
            background-size: 26px 26px;
            mask-image: radial-gradient(circle at 50% 50%, #000 20%, transparent 75%);
            -webkit-mask-image: radial-gradient(circle at 50% 50%, #000 20%, transparent 75%);
        }

        .row { position: relative; z-index: 1; display: flex; align-items: center; justify-content: center; gap: 18px; width: 100%; max-width: 560px; }
        .controls { position: relative; z-index: 1; display: flex; align-items: center; justify-content: center; gap: 14px; }

        /* ---------- Kartu utama ---------- */
        .swiper {
            width: 100%;
            max-width: 420px;
            height: 82vh;
            height: min(82dvh, 780px);
            min-height: 560px;
            border-radius: 38px;
            user-select: none;
            overflow: hidden;
            background: #07070b;
            box-shadow: 0 40px 90px -20px rgba(0,0,0,.9), 0 0 0 1px rgba(255,255,255,.1), 0 0 80px -10px rgba(168, 85, 247, .25);
        }
        .swiper-slide { cursor: grab; position: relative; overflow: hidden; }
        .swiper-slide:active { cursor: grabbing; }

        /* ---------- Story progress ---------- */
        #storyBars { position: absolute; top: 14px; left: 16px; right: 16px; z-index: 30; display: grid; gap: 3px; grid-template-columns: repeat(15, minmax(0, 1fr)); }
        .story-progress-bar { height: 3px; background: rgba(255,255,255,.2); border-radius: 99px; overflow: hidden; cursor: pointer; transition: transform .2s ease; position: relative; }
        .story-progress-bar::before { content: ""; position: absolute; inset: -8px 0; }
        .story-progress-bar:hover { transform: scaleY(2); }
        .story-progress-fill { height: 100%; width: 0; background: #fff; border-radius: 99px; box-shadow: 0 0 8px rgba(255,255,255,.6); }

        /* ---------- Slide base ---------- */
        .slide {
            --c1: #8b5cf6; --c2: #ec4899; --c3: #6366f1; --ac: #fde047;
            display: flex; flex-direction: column; justify-content: space-between;
            padding: 56px 24px 26px;
            background: #07070b;
        }
        .slide > * { position: relative; z-index: 3; }
        .slide > .aurora, .slide > .grain, .slide > .bg-num, .slide > .marquee, .slide > .deco { position: absolute; z-index: 0; pointer-events: none; }

        .aurora { inset: -10%; transition: transform .25s ease-out; transform: translate(calc(var(--mx, 0) * 26px), calc(var(--my, 0) * 26px)); }
        .blob { position: absolute; width: 360px; height: 360px; border-radius: 50%; opacity: .75; }
        .blob.b1 { top: -4%; left: -8%; background: radial-gradient(circle, var(--c1), transparent 68%); animation: blobA 11s ease-in-out infinite alternate; }
        .blob.b2 { bottom: 0; right: -14%; background: radial-gradient(circle, var(--c2), transparent 68%); animation: blobB 13s ease-in-out infinite alternate; }
        .blob.b3 { top: 38%; left: 18%; width: 280px; height: 280px; opacity: .55; background: radial-gradient(circle, var(--c3), transparent 68%); animation: blobA 15s ease-in-out infinite alternate-reverse; }
        .slide::after { /* vignette biar teks kebaca */
            content: ""; position: absolute; inset: 0; z-index: 1; pointer-events: none;
            background: linear-gradient(180deg, rgba(7,7,11,.35) 0%, rgba(7,7,11,0) 30%, rgba(7,7,11,.55) 100%);
        }
        .grain {
            inset: 0; opacity: .22; z-index: 2 !important;
            background-image: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='160' height='160'><filter id='n'><feTurbulence type='fractalNoise' baseFrequency='.9' numOctaves='2' stitchTiles='stitch'/><feColorMatrix values='0 0 0 0 1 0 0 0 0 1 0 0 0 0 1 0 0 0 .55 0'/></filter><rect width='100%' height='100%' filter='url(%23n)'/></svg>");
        }
        .bg-num {
            right: -8px; bottom: 70px; font: 800 13rem/0.8 var(--display); letter-spacing: -.06em;
            color: transparent; -webkit-text-stroke: 1.5px rgba(255,255,255,.13);
            transform: translate(calc(var(--mx, 0) * -16px), calc(var(--my, 0) * -16px)); transition: transform .25s ease-out;
        }
        .marquee { left: -10%; width: 120%; overflow: hidden; rotate: -7deg; opacity: .9; }
        .marquee .track { display: flex; width: max-content; animation: marquee 16s linear infinite; }
        .marquee span {
            font: 800 2.4rem/1 var(--display); text-transform: uppercase; padding-right: 28px; white-space: nowrap;
            color: transparent; -webkit-text-stroke: 1px rgba(255,255,255,.22);
        }
        .marquee span::after { content: "✦"; padding-left: 28px; color: var(--ac); -webkit-text-stroke: 0; opacity: .7; }

        /* ---------- Reveal animasi ---------- */
        .rise { opacity: 0; transform: translateY(22px) scale(.98); transition: opacity .7s var(--ease), transform .7s var(--ease); }
        .swiper-slide-active .rise { opacity: 1; transform: none; transition-delay: calc(var(--i, 0) * .09s + .15s); }

        /* ---------- Komponen ---------- */
        .s-head { display: flex; align-items: center; justify-content: space-between; }
        .chip {
            display: inline-flex; align-items: center; gap: 7px;
            font: 700 10.5px var(--mono); letter-spacing: .14em; text-transform: uppercase;
            padding: 7px 12px; border-radius: 99px;
            background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.16); backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px);
        }
        .chip .dot { width: 6px; height: 6px; border-radius: 50%; background: var(--ac); box-shadow: 0 0 10px var(--ac); animation: blink 1.6s infinite; }
        .idx { font: 700 12px var(--mono); opacity: .8; }
        .idx em { font-style: normal; opacity: .45; }

        .s-body { display: flex; flex-direction: column; align-items: flex-start; gap: 12px; margin: auto 0; padding: 18px 0; }
        .s-foot { display: flex; flex-direction: column; gap: 10px; }

        .lead { font-size: 15px; font-weight: 500; line-height: 1.45; color: rgba(255,255,255,.88); max-width: 330px; }
        .lead b { color: #fff; background: rgba(255,255,255,.14); padding: 1px 7px; border-radius: 7px; }
        .sub { font-size: 13.5px; line-height: 1.55; color: rgba(255,255,255,.82); max-width: 330px; }
        .sub b { color: var(--ac); }
        .kicker { font: 700 10px var(--mono); letter-spacing: .16em; text-transform: uppercase; opacity: .6; }
        .hint { font: 700 11px var(--mono); letter-spacing: .06em; opacity: .65; text-align: center; }

        .grad { background: linear-gradient(180deg, #fff 28%, var(--ac) 130%); -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent; }
        .name { font: 800 2.7rem/.98 var(--display); letter-spacing: -.035em; word-break: break-word; }
        .mega { font: 800 5.2rem/.9 var(--display); letter-spacing: -.05em; }
        .hour { font: 800 4.6rem/.9 var(--display); letter-spacing: -.05em; }

        .sticker {
            display: inline-block; rotate: -3deg;
            background: var(--ac); color: #111; font: 800 12.5px var(--display); letter-spacing: .02em;
            padding: 7px 13px; border-radius: 11px; box-shadow: 3px 3px 0 rgba(0,0,0,.4);
        }
        .sticker.alt { rotate: 2.5deg; background: #fff; }

        .glass {
            background: linear-gradient(135deg, rgba(255,255,255,.14), rgba(255,255,255,.05));
            border: 1px solid rgba(255,255,255,.16);
            backdrop-filter: blur(18px); -webkit-backdrop-filter: blur(18px);
            border-radius: 24px;
            box-shadow: 0 10px 30px rgba(0,0,0,.25), inset 0 1px 0 rgba(255,255,255,.15);
        }
        .pill { padding: 11px 16px; border-radius: 18px; font-size: 12.5px; color: rgba(255,255,255,.85); }
        .pill b { color: #fff; }

        .stat { display: flex; align-items: baseline; gap: 9px; flex-wrap: wrap; }
        .stat .n { font: 800 3.6rem/.9 var(--display); letter-spacing: -.045em; }
        .stat .u { font: 700 12px var(--mono); letter-spacing: .08em; text-transform: uppercase; color: var(--ac); }

        /* ---------- Ranking list ---------- */
        .rank-box { padding: 14px 16px; display: flex; flex-direction: column; gap: 10px; }
        .rank { display: grid; grid-template-columns: 24px 1fr auto; gap: 5px 10px; align-items: center; font-size: 13px; }
        .rank .no { font: 700 10.5px var(--mono); opacity: .45; }
        .rank .nm { font-weight: 700; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .rank .vl { font: 700 10.5px var(--mono); background: rgba(255,255,255,.13); padding: 4px 9px; border-radius: 99px; white-space: nowrap; }
        .rank.first .nm { color: var(--ac); }
        .rank.first .vl { background: var(--ac); color: #111; }
        .rank .bar { grid-column: 2 / 4; height: 4px; border-radius: 99px; background: rgba(255,255,255,.1); overflow: hidden; }
        .rank .bar i { display: block; height: 100%; width: 0; border-radius: 99px; background: linear-gradient(90deg, var(--ac), #fff); transition: width 1.1s var(--ease) .55s; }
        .swiper-slide-active .rank .bar i { width: var(--w); }

        /* ---------- Avatar ---------- */
        .avatar {
            position: relative; isolation: isolate; width: 76px; height: 76px; border-radius: 50%;
            display: grid; place-items: center; background: var(--ac); color: #111;
            font: 800 2.1rem var(--display); margin: 6px 0 4px 6px;
        }
        .avatar::before {
            content: ""; position: absolute; inset: -7px; border-radius: 50%; z-index: -1;
            background: conic-gradient(var(--c1), var(--c2), var(--ac), var(--c1));
            -webkit-mask: radial-gradient(farthest-side, transparent calc(100% - 3px), #000 calc(100% - 2px));
            mask: radial-gradient(farthest-side, transparent calc(100% - 3px), #000 calc(100% - 2px));
            animation: spin 4s linear infinite;
        }
        .avatar .crown { position: absolute; top: -22px; right: -12px; font-size: 28px; rotate: 18deg; animation: floaty 3s ease-in-out infinite; }

        /* ---------- Donut ---------- */
        .donut {
            --sweep: 0; position: relative; width: 92px; height: 92px; border-radius: 50%; flex-shrink: 0;
            background: conic-gradient(var(--ac) calc(var(--sweep) * 1%), rgba(255,255,255,.14) 0);
            display: grid; place-items: center; transition: --sweep 1.4s var(--ease) .5s;
        }
        .swiper-slide-active .donut { --sweep: var(--p); }
        .donut::before { content: ""; position: absolute; inset: 9px; border-radius: 50%; background: #0c0a14; }
        .donut b { position: relative; font: 800 1.35rem var(--display); }
        .donut-row { display: flex; align-items: center; gap: 16px; padding: 14px 16px; width: 100%; }

        /* ---------- Dekorasi per slide ---------- */
        .bubbles i { position: absolute; bottom: -40px; width: 26px; height: 18px; border-radius: 12px 12px 12px 3px; background: rgba(255,255,255,.14); animation: bubbleUp 9s linear infinite; }
        .bubbles i:nth-child(1) { left: 8%;  animation-delay: 0s; }
        .bubbles i:nth-child(2) { left: 24%; animation-delay: 2s; width: 34px; }
        .bubbles i:nth-child(3) { left: 44%; animation-delay: 4s; }
        .bubbles i:nth-child(4) { left: 62%; animation-delay: 1s; width: 30px; border-radius: 12px 12px 3px 12px; }
        .bubbles i:nth-child(5) { left: 78%; animation-delay: 5s; }
        .bubbles i:nth-child(6) { left: 90%; animation-delay: 3s; width: 22px; }

        .lines { display: flex; flex-direction: column; gap: 6px; width: 100%; max-width: 250px; }
        .lines i { display: block; height: 6px; border-radius: 99px; background: rgba(255,255,255,.22); width: 0; transition: width 1s var(--ease); }
        .swiper-slide-active .lines i { width: var(--w); }
        .lines i:nth-child(1) { --w: 100%; transition-delay: .5s; } .lines i:nth-child(2) { --w: 88%; transition-delay: .62s; }
        .lines i:nth-child(3) { --w: 96%; transition-delay: .74s; } .lines i:nth-child(4) { --w: 52%; transition-delay: .86s; background: var(--ac); }
        .quote-mark { font: 800 5rem/.6 var(--display); color: var(--ac); opacity: .9; height: 34px; }

        .cursor::after { content: "▍"; color: var(--ac); animation: blink 1s steps(1) infinite; margin-left: 2px; -webkit-text-fill-color: var(--ac); }
        .mono-name { font-family: var(--mono) !important; font-weight: 700 !important; letter-spacing: -.06em !important; font-size: 2.3rem !important; }

        .bolt { font-size: 56px; filter: drop-shadow(0 0 18px var(--ac)); animation: zap 1.4s ease-in-out infinite; }
        .speed-lines { position: absolute; right: 0; top: 30%; width: 70%; height: 140px; overflow: hidden; }
        .speed-lines i { position: absolute; left: 100%; height: 2px; border-radius: 99px; background: linear-gradient(90deg, transparent, rgba(255,255,255,.7)); animation: speed 1.3s linear infinite; }
        .speed-lines i:nth-child(1) { top: 12%; width: 90px; animation-delay: 0s; } .speed-lines i:nth-child(2) { top: 32%; width: 130px; animation-delay: .35s; }
        .speed-lines i:nth-child(3) { top: 52%; width: 80px; animation-delay: .7s; } .speed-lines i:nth-child(4) { top: 72%; width: 110px; animation-delay: .2s; }
        .speed-lines i:nth-child(5) { top: 90%; width: 70px; animation-delay: .9s; }

        .ghost { font-size: 62px; animation: ghost 3.6s ease-in-out infinite; filter: drop-shadow(0 0 24px rgba(196,181,253,.7)); }
        .typing { display: inline-flex; gap: 5px; padding: 11px 15px; border-radius: 18px 18px 18px 4px; background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.14); }
        .typing i { width: 7px; height: 7px; border-radius: 50%; background: #fff; animation: dot 1.2s infinite; }
        .typing i:nth-child(2) { animation-delay: .2s; } .typing i:nth-child(3) { animation-delay: .4s; }

        .ripples { position: absolute; left: 6px; top: 6px; width: 76px; height: 76px; z-index: -2; }
        .ripples i { position: absolute; inset: 0; border-radius: 50%; border: 2px solid var(--ac); opacity: 0; animation: ripple 3s ease-out infinite; }
        .ripples i:nth-child(2) { animation-delay: 1s; } .ripples i:nth-child(3) { animation-delay: 2s; }
        .avatar-wrap { position: relative; }

        .stack { display: flex; flex-direction: column; align-items: flex-end; gap: 4px; width: 100%; padding-right: 6px; }
        .msg { opacity: 0; height: 17px; border-radius: 12px 12px 3px 12px; background: var(--ac); }
        .msg:nth-child(odd) { background: #fff; }
        .swiper-slide-active .msg { animation: pop .45s var(--ease) both; animation-delay: calc(.6s + var(--k) * .11s); }

        .stars { position: absolute; inset: 0; pointer-events: none; }
        .star { position: absolute; width: 3px; height: 3px; border-radius: 50%; background: #fff; animation: twinkle 3s ease-in-out infinite; }
        .moon { font-size: 54px; filter: drop-shadow(0 0 28px rgba(147,197,253,.8)); animation: floaty 5s ease-in-out infinite; }

        .qmarks i { position: absolute; font: 800 3rem var(--display); font-style: normal; color: rgba(255,255,255,.1); animation: floaty 5s ease-in-out infinite; }
        .qmarks i:nth-child(1) { left: 8%; top: 18%; } .qmarks i:nth-child(2) { right: 10%; top: 26%; animation-delay: 1s; font-size: 4.5rem; }
        .qmarks i:nth-child(3) { left: 40%; top: 12%; animation-delay: 2s; font-size: 2rem; } .qmarks i:nth-child(4) { right: 22%; top: 52%; animation-delay: 1.5s; }

        .swiper-slide-active .shake { animation: shake 1.1s ease-in-out .9s 2; }
        .flame { font-size: 54px; animation: zap 1s ease-in-out infinite; filter: drop-shadow(0 0 20px #f97316); }

        .ticket { width: 100%; padding: 18px; display: flex; flex-direction: column; gap: 12px; }
        .ticket .t-top { display: flex; justify-content: space-between; align-items: center; font-size: 20px; }
        .ticket .date { font: 800 2.6rem/1 var(--display); letter-spacing: -.04em; }
        .ticket .cut { border-top: 2px dashed rgba(255,255,255,.28); position: relative; margin: 2px -18px; }
        .ticket .cut::before, .ticket .cut::after { content: ""; position: absolute; top: -9px; width: 16px; height: 16px; border-radius: 50%; background: #0b0710; }
        .ticket .cut::before { left: -8px; } .ticket .cut::after { right: -8px; }
        .topics { display: flex; flex-wrap: wrap; gap: 8px; }
        .topics .sticker:nth-child(even) { rotate: 2.5deg; background: #fff; }

        .chart-box { height: 170px; padding: 14px 10px 8px; }

        .emoji-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(58px, 1fr)); gap: 10px; width: 100%; padding: 14px; }
        .emoji-tile { display: flex; flex-direction: column; align-items: center; gap: 5px; padding: 10px 4px; border-radius: 18px; background: rgba(255,255,255,.08); transition: transform .25s cubic-bezier(.34,1.56,.64,1), background .2s; }
        .emoji-tile:hover { transform: translateY(-5px) scale(1.15) rotate(-4deg); background: rgba(255,255,255,.18); }
        .emoji-tile:active { transform: scale(.9); }
        .emoji-tile .e { font-size: 30px; }
        .emoji-tile .c { font: 700 10.5px var(--mono); opacity: .8; }
        .tap-hint { font: 700 10px var(--mono); letter-spacing: .1em; text-transform: uppercase; opacity: .5; }

        .receipt { width: 100%; padding: 14px 16px; display: flex; flex-direction: column; gap: 9px; font-size: 12.5px; }
        .receipt .r { display: flex; justify-content: space-between; align-items: center; gap: 10px; }
        .receipt .r span { opacity: .72; white-space: nowrap; }
        .receipt .r b { color: var(--ac); text-align: right; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .receipt .r + .r { border-top: 1px dashed rgba(255,255,255,.16); padding-top: 9px; }
        .cloud { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
        .tag { font-weight: 800; padding: 5px 11px; border-radius: 99px; background: rgba(255,255,255,.13); border: 1px solid rgba(255,255,255,.14); transition: transform .25s cubic-bezier(.34,1.56,.64,1); font-size: 12px; }
        .tag:hover { transform: scale(1.12) rotate(-3deg); }
        .tag em { font-style: normal; opacity: .55; font-weight: 600; font-size: .85em; }
        .btn-main { width: 100%; padding: 14px; border-radius: 18px; font: 800 14px var(--display); background: var(--ac); color: #111; box-shadow: 0 8px 24px rgba(0,0,0,.35), 0 0 0 0 var(--ac); transition: transform .2s, box-shadow .3s; }
        .btn-main:hover { transform: translateY(-2px); box-shadow: 0 12px 30px rgba(0,0,0,.4), 0 0 24px -2px var(--ac); }
        .btn-main:active { transform: scale(.96); }
        .btn-ghost { display: block; text-align: center; padding: 11px; border-radius: 16px; font-weight: 700; font-size: 12px; background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.14); color: #fff; text-decoration: none; transition: background .2s, transform .2s; }
        .btn-ghost:hover { background: rgba(255,255,255,.22); }
        .btn-ghost:active { transform: scale(.97); }

        /* ---------- Tombol navigasi ---------- */
        .nav-btn {
            width: 46px; height: 46px; border-radius: 999px; flex-shrink: 0;
            background: rgba(255,255,255,.1); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255,255,255,.16); color: #fff;
            display: flex; align-items: center; justify-content: center; cursor: pointer;
            transition: all .3s cubic-bezier(.34,1.56,.64,1); box-shadow: 0 8px 20px rgba(0,0,0,.3);
        }
        .nav-btn:hover:not(.disabled) { background: rgba(255,255,255,.22); transform: scale(1.12); }
        .nav-btn:active:not(.disabled) { transform: scale(.9); }
        .nav-btn.disabled { opacity: .25; cursor: not-allowed; pointer-events: none; }
        .nav-btn svg { width: 20px; height: 20px; }
        .pause-btn { padding: 0 18px; height: 40px; border-radius: 99px; font: 700 11px var(--mono); letter-spacing: .08em; background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.16); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); transition: background .2s, transform .2s; }
        .pause-btn:hover { background: rgba(255,255,255,.2); }
        .pause-btn:active { transform: scale(.95); }
        .desk { display: flex; } .mobile-only { display: none; }
        @media (max-width: 639px) { .desk { display: none; } .mobile-only { display: flex; } .swiper { border-radius: 32px; } }

        /* ---------- Mode capture (simpan PNG) ---------- */
        .capturing .no-capture { display: none !important; }
        .capturing .grad { background: none !important; -webkit-text-fill-color: #fff !important; color: #fff !important; }
        .capturing .rise { opacity: 1 !important; transform: none !important; transition: none !important; }
        .capturing .marquee span { color: rgba(255,255,255,.07) !important; -webkit-text-stroke: 0 !important; }
        .capturing .bg-num { color: rgba(255,255,255,.05) !important; -webkit-text-stroke: 0 !important; }
        .capturing * { animation: none !important; }

        /* ---------- Keyframes ---------- */
        @keyframes drift { to { transform: translate(8vmax, 6vmax) scale(1.15); } }
        @keyframes blobA { to { transform: translate(60px, 40px) scale(1.18); } }
        @keyframes blobB { to { transform: translate(-70px, -50px) scale(1.12); } }
        @keyframes spin { to { transform: rotate(360deg); } }
        @keyframes blink { 50% { opacity: 0; } }
        @keyframes marquee { to { transform: translateX(-50%); } }
        @keyframes floaty { 50% { transform: translateY(-9px) rotate(3deg); } }
        @keyframes bubbleUp { 0% { transform: translateY(0) scale(.8); opacity: 0; } 15% { opacity: 1; } 100% { transform: translateY(-780px) scale(1.1); opacity: 0; } }
        @keyframes zap { 0%, 100% { transform: scale(1) rotate(0); } 50% { transform: scale(1.15) rotate(-6deg); } }
        @keyframes speed { to { transform: translateX(-420px); } }
        @keyframes ghost { 0%, 100% { transform: translateY(0) rotate(-4deg); opacity: 1; } 50% { transform: translateY(-14px) rotate(5deg); opacity: .55; } }
        @keyframes dot { 0%, 60%, 100% { transform: translateY(0); opacity: .5; } 30% { transform: translateY(-5px); opacity: 1; } }
        @keyframes ripple { 0% { transform: scale(1); opacity: .7; } 100% { transform: scale(2.6); opacity: 0; } }
        @keyframes pop { 0% { opacity: 0; transform: scale(.4) translateY(10px); } 100% { opacity: 1; transform: none; } }
        @keyframes twinkle { 0%, 100% { opacity: .15; transform: scale(.7); } 50% { opacity: 1; transform: scale(1.4); } }
        @keyframes shake { 0%, 100% { transform: translateX(0) rotate(0); } 15% { transform: translateX(-6px) rotate(-1.5deg); } 30% { transform: translateX(6px) rotate(1.5deg); } 45% { transform: translateX(-4px); } 60% { transform: translateX(4px); } 75% { transform: translateX(-2px); } }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: .01ms !important; animation-iteration-count: 1 !important; transition-duration: .01ms !important; }
        }
    </style>
</head>
<body>

    <div class="ambient"><i></i><i></i></div>

    <div class="row">

        <!-- Tombol Panah Kiri -->
        <button id="prevBtn" class="nav-btn desk" aria-label="Slide sebelumnya">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
        </button>

        <!-- Container Kartu Utama -->
        <div class="swiper" id="wrappedCard">

            <!-- 15 Story Progress Bars -->
            <div id="storyBars">
                <?php for ($i = 0; $i < 15; $i++): ?>
                    <div class="story-progress-bar" data-index="<?= $i ?>"><div class="story-progress-fill"></div></div>
                <?php endfor; ?>
            </div>

            <div class="swiper-wrapper">

                <!-- SLIDE 1: Total Pesan & Rentang Hari -->
                <section class="swiper-slide slide" style="--c1:#10b981;--c2:#06b6d4;--c3:#a3e635;--ac:#bef264">
                    <div class="aurora"><i class="blob b1"></i><i class="blob b2"></i><i class="blob b3"></i></div>
                    <div class="bubbles deco" style="inset:0"><i></i><i></i><i></i><i></i><i></i><i></i></div>
                    <div class="grain"></div>
                    <div class="bg-num">01</div>
                    <div class="s-head rise" style="--i:0"><span class="chip"><i class="dot"></i>WA Wrapped</span><span class="idx">01<em>/15</em></span></div>
                    <div class="s-body">
                        <p class="lead rise" style="--i:1">Selama <b><?= number_format($data['rentang_hari'] ?? 1) ?> hari</b> obrolan terekam, jempol kalian sudah mengetik...</p>
                        <h2 class="mega grad rise" style="--i:2" data-count="<?= $data['total_pesan'] ?>"><?= number_format($data['total_pesan']) ?></h2>
                        <span class="sticker rise" style="--i:3">Total Pesan! 💬</span>
                        <div class="glass pill rise" style="--i:4">Rata-rata <b><?= $data['rata_pesan_harian'] ?? $data['total_pesan'] ?> pesan</b> meluncur tiap hari.</div>
                    </div>
                    <div class="s-foot rise" style="--i:5"><p class="hint">Tap kanan / geser buat lanjut →</p></div>
                </section>

                <!-- SLIDE 2: Siapa Paling Cerewet -->
                <section class="swiper-slide slide" style="--c1:#8b5cf6;--c2:#ec4899;--c3:#6366f1;--ac:#fcd34d">
                    <div class="aurora"><i class="blob b1"></i><i class="blob b2"></i><i class="blob b3"></i></div>
                    <div class="grain"></div>
                    <div class="bg-num">02</div>
                    <div class="s-head rise" style="--i:0"><span class="chip"><i class="dot"></i>Top Chatter</span><span class="idx">02<em>/15</em></span></div>
                    <div class="s-body">
                        <p class="lead rise" style="--i:1">Juara bertahan paling cerewet jatuh kepada...</p>
                        <div class="avatar rise" style="--i:2"><span class="crown">👑</span><?= initial($topPengirimNama) ?></div>
                        <h2 class="name grad rise" style="--i:3"><?= htmlspecialchars($topPengirimNama) ?></h2>
                        <div class="glass donut-row rise" style="--i:4">
                            <div class="donut" style="--p:<?= $pctTop ?>"><b><?= $pctTop ?>%</b></div>
                            <p class="sub" style="font-size:13px">Menyumbang <b><?= number_format($topPengirimJumlah) ?> pesan</b> (<?= $pctTop ?>% dari seluruh chat).</p>
                        </div>
                    </div>
                    <div class="s-foot rise" style="--i:5"><div class="glass rank-box"><?php rankRows($data['top_pengirim'] ?? [], '', true, true); ?></div></div>
                </section>

                <!-- SLIDE 3: Si Paling Novelist (Ngetik Panjang) -->
                <section class="swiper-slide slide" style="--c1:#d946ef;--c2:#f472b6;--c3:#7c3aed;--ac:#f9a8d4">
                    <div class="aurora"><i class="blob b1"></i><i class="blob b2"></i><i class="blob b3"></i></div>
                    <div class="grain"></div>
                    <div class="bg-num">03</div>
                    <div class="s-head rise" style="--i:0"><span class="chip"><i class="dot"></i>The Novelist</span><span class="idx">03<em>/15</em></span></div>
                    <div class="s-body">
                        <div class="quote-mark rise" style="--i:1">“</div>
                        <p class="lead rise" style="--i:1">Sekali ngetik udah kayak bikin cerpen...</p>
                        <h2 class="name grad rise" style="--i:2"><?= htmlspecialchars($topNovelistNama) ?></h2>
                        <div class="lines rise" style="--i:3"><i></i><i></i><i></i><i></i></div>
                        <p class="sub rise" style="--i:4">Rata-rata menulis <b data-count="<?= $topNovelistKata ?>"><?= $topNovelistKata ?></b> <b>kata</b> dalam satu kali kirim pesan.</p>
                    </div>
                    <div class="s-foot rise" style="--i:5"><div class="glass rank-box"><?php rankRows($data['avg_kata'] ?? [], ' kata/chat'); ?></div></div>
                </section>

                <!-- SLIDE 4: Si Paling Irit / Dry Texter -->
                <section class="swiper-slide slide" style="--c1:#64748b;--c2:#38bdf8;--c3:#334155;--ac:#7dd3fc">
                    <div class="aurora"><i class="blob b1"></i><i class="blob b2"></i><i class="blob b3"></i></div>
                    <div class="grain"></div>
                    <div class="bg-num">04</div>
                    <div class="s-head rise" style="--i:0"><span class="chip"><i class="dot"></i>Minimalist Texter</span><span class="idx">04<em>/15</em></span></div>
                    <div class="s-body">
                        <p class="lead rise" style="--i:1">Ngetik irit banget kayak bayar per huruf...</p>
                        <h2 class="name mono-name grad cursor rise" style="--i:2"><?= htmlspecialchars($topDryNama) ?></h2>
                        <div class="stat rise" style="--i:3"><span class="n" data-count="<?= $topDryKata ?>"><?= $topDryKata ?></span><span class="u">kata / pesan</span></div>
                        <span class="sticker rise" style="--i:4">singkat. padat. selesai.</span>
                    </div>
                    <div class="s-foot rise" style="--i:5"><div class="glass rank-box"><?php rankRows($data['dry_texter'] ?? [], ' kata', false); ?></div></div>
                </section>

                <!-- SLIDE 5: Si Paling Fast Response -->
                <section class="swiper-slide slide" style="--c1:#06b6d4;--c2:#3b82f6;--c3:#22d3ee;--ac:#fde047">
                    <div class="aurora"><i class="blob b1"></i><i class="blob b2"></i><i class="blob b3"></i></div>
                    <div class="speed-lines deco"><i></i><i></i><i></i><i></i><i></i></div>
                    <div class="grain"></div>
                    <div class="bg-num">05</div>
                    <div class="s-head rise" style="--i:0"><span class="chip"><i class="dot"></i>Speed Demon</span><span class="idx">05<em>/15</em></span></div>
                    <div class="s-body">
                        <div class="bolt rise" style="--i:1">⚡</div>
                        <p class="lead rise" style="--i:1">Notif baru bunyi langsung dibales sama...</p>
                        <h2 class="name grad rise" style="--i:2"><?= htmlspecialchars($topFastNama) ?></h2>
                        <div class="stat rise" style="--i:3"><span class="n" data-count="<?= $topFastMenit ?>"><?= $topFastMenit ?></span><span class="u">menit balas</span></div>
                        <p class="sub rise" style="--i:4">HP nempel terus di tangan!</p>
                    </div>
                    <div class="s-foot rise" style="--i:5"><div class="glass rank-box"><?php rankRows($data['fast_response'] ?? [], ' mnt', false); ?></div></div>
                </section>

                <!-- SLIDE 6: Duta Ghosting / Balas Terlama -->
                <section class="swiper-slide slide" style="--c1:#6366f1;--c2:#a855f7;--c3:#312e81;--ac:#c4b5fd">
                    <div class="aurora"><i class="blob b1"></i><i class="blob b2"></i><i class="blob b3"></i></div>
                    <div class="grain"></div>
                    <div class="bg-num">06</div>
                    <div class="s-head rise" style="--i:0"><span class="chip"><i class="dot"></i>The Ghoster</span><span class="idx">06<em>/15</em></span></div>
                    <div class="s-body">
                        <div class="ghost rise" style="--i:1">👻</div>
                        <p class="lead rise" style="--i:1">Duta menghilang & bales paling lama...</p>
                        <h2 class="name grad rise" style="--i:2"><?= htmlspecialchars($topGhostNama) ?></h2>
                        <div class="typing rise" style="--i:3"><i></i><i></i><i></i></div>
                        <p class="sub rise" style="--i:4">Sekali muncul butuh waktu rata-rata <b data-count="<?= $topGhostMenit ?>"><?= $topGhostMenit ?></b> <b>menit</b> buat ngebales.</p>
                    </div>
                    <div class="s-foot rise" style="--i:5"><div class="glass rank-box"><?php rankRows($data['ghoster'] ?? [], ' mnt'); ?></div></div>
                </section>

                <!-- SLIDE 7: Si Paling Ice Breaker -->
                <section class="swiper-slide slide" style="--c1:#84cc16;--c2:#10b981;--c3:#facc15;--ac:#d9f99d">
                    <div class="aurora"><i class="blob b1"></i><i class="blob b2"></i><i class="blob b3"></i></div>
                    <div class="grain"></div>
                    <div class="bg-num">07</div>
                    <div class="s-head rise" style="--i:0"><span class="chip"><i class="dot"></i>Ice Breaker</span><span class="idx">07<em>/15</em></span></div>
                    <div class="s-body">
                        <p class="lead rise" style="--i:1">Yang paling sering memecah keheningan chat...</p>
                        <div class="avatar-wrap rise" style="--i:2"><div class="ripples"><i></i><i></i><i></i></div><div class="avatar">🧊<?php /* ikon */ ?></div></div>
                        <h2 class="name grad rise" style="--i:3"><?= htmlspecialchars($topStarterNama) ?></h2>
                        <p class="sub rise" style="--i:4">Memulai obrolan duluan sebanyak <b data-count="<?= $topStarterJumlah ?>"><?= number_format($topStarterJumlah) ?></b> <b>kali</b> setelah chat sepi berjam-jam.</p>
                    </div>
                    <div class="s-foot rise" style="--i:5"><div class="glass rank-box"><?php rankRows($data['starter_chat'] ?? [], 'x mulai'); ?></div></div>
                </section>

                <!-- SLIDE 8: Tukang Spam / Double-Text -->
                <section class="swiper-slide slide" style="--c1:#f97316;--c2:#ef4444;--c3:#facc15;--ac:#fde047">
                    <div class="aurora"><i class="blob b1"></i><i class="blob b2"></i><i class="blob b3"></i></div>
                    <div class="grain"></div>
                    <div class="bg-num">08</div>
                    <div class="s-head rise" style="--i:0"><span class="chip"><i class="dot"></i>Machine Gun</span><span class="idx">08<em>/15</em></span></div>
                    <div class="s-body">
                        <p class="lead rise" style="--i:1">Rekor nge-spam bubble chat beruntun sendirian...</p>
                        <h2 class="name grad rise" style="--i:2"><?= htmlspecialchars($topSpamNama) ?></h2>
                        <div class="stack">
                            <?php $bub = min(8, max(1, (int)$topSpamJumlah)); $ws = [62, 84, 48, 92, 70, 56, 78, 66]; for ($b = 0; $b < $bub; $b++): ?>
                                <div class="msg" style="--k:<?= $b ?>;width:<?= $ws[$b % 8] ?>%"></div>
                            <?php endfor; ?>
                        </div>
                        <p class="sub rise" style="--i:3">Pernah ngirim <b data-count="<?= $topSpamJumlah ?>"><?= $topSpamJumlah ?></b> <b>pesan berturut-turut</b> tanpa disela siapa pun!</p>
                    </div>
                    <div class="s-foot rise" style="--i:5"><p class="kicker">Rekor spam terpanjang</p><div class="glass rank-box"><?php rankRows($data['max_streak'] ?? [], 'x beruntun'); ?></div></div>
                </section>

                <!-- SLIDE 9: Duta Kalong / Insomnia -->
                <section class="swiper-slide slide" style="--c1:#1d4ed8;--c2:#4338ca;--c3:#0ea5e9;--ac:#67e8f9">
                    <div class="aurora"><i class="blob b1"></i><i class="blob b2"></i><i class="blob b3"></i></div>
                    <div class="stars deco"></div>
                    <div class="grain"></div>
                    <div class="bg-num">09</div>
                    <div class="s-head rise" style="--i:0"><span class="chip"><i class="dot"></i>Night Owl</span><span class="idx">09<em>/15</em></span></div>
                    <div class="s-body">
                        <div class="moon rise" style="--i:1">🌙</div>
                        <p class="lead rise" style="--i:1">Duta Kalong (Chat jam 00:00 – 04:59 pagi)...</p>
                        <h2 class="name grad rise" style="--i:2"><?= htmlspecialchars($topKalongNama) ?></h2>
                        <p class="sub rise" style="--i:3">Mengirim <b data-count="<?= $topKalongJumlah ?>"><?= number_format($topKalongJumlah) ?></b> <b>pesan</b> di saat orang normal sudah tidur.</p>
                    </div>
                    <div class="s-foot rise" style="--i:5"><div class="glass rank-box"><?php rankRows($data['duta_kalong'] ?? [], ' chat malam'); ?></div></div>
                </section>

                <!-- SLIDE 10: Si Paling Penasaran -->
                <section class="swiper-slide slide" style="--c1:#14b8a6;--c2:#0ea5e9;--c3:#6366f1;--ac:#5eead4">
                    <div class="aurora"><i class="blob b1"></i><i class="blob b2"></i><i class="blob b3"></i></div>
                    <div class="qmarks deco" style="inset:0"><i>?</i><i>?</i><i>?</i><i>?</i></div>
                    <div class="grain"></div>
                    <div class="bg-num">10</div>
                    <div class="s-head rise" style="--i:0"><span class="chip"><i class="dot"></i>The Interviewer</span><span class="idx">10<em>/15</em></span></div>
                    <div class="s-body">
                        <p class="lead rise" style="--i:1">Yang paling banyak nanya di obrolan ini...</p>
                        <h2 class="name grad rise" style="--i:2"><?= htmlspecialchars($topTanyaNama) ?></h2>
                        <div class="stat rise" style="--i:3"><span class="n" data-count="<?= $topTanyaJumlah ?>"><?= number_format($topTanyaJumlah) ?></span><span class="u">tanda tanya (?)</span></div>
                        <p class="sub rise" style="--i:4">dilontarkan sepanjang obrolan. 🎤</p>
                    </div>
                    <div class="s-foot rise" style="--i:5"><div class="glass rank-box"><?php rankRows($data['paling_penasaran'] ?? [], ' pertanyaan'); ?></div></div>
                </section>

                <!-- SLIDE 11: Tukang Gas / Ngegas -->
                <section class="swiper-slide slide" style="--c1:#ef4444;--c2:#f43f5e;--c3:#f97316;--ac:#fcd34d">
                    <div class="aurora"><i class="blob b1"></i><i class="blob b2"></i><i class="blob b3"></i></div>
                    <div class="grain"></div>
                    <div class="bg-num">11</div>
                    <div class="s-head rise" style="--i:0"><span class="chip"><i class="dot"></i>Hype &amp; Caps Lock</span><span class="idx">11<em>/15</em></span></div>
                    <div class="s-body">
                        <div class="flame rise" style="--i:1">🔥</div>
                        <p class="lead rise" style="--i:1">Paling sering ngegas (CAPS LOCK & tanda seru!)...</p>
                        <h2 class="name grad shake rise" style="--i:2"><?= htmlspecialchars($topNgegasNama) ?></h2>
                        <p class="sub rise" style="--i:3">Tercatat <b data-count="<?= $topNgegasJumlah ?>"><?= number_format($topNgegasJumlah) ?></b> <b>kali</b> ngetik dengan penuh emosi &amp; antusias.</p>
                    </div>
                    <div class="s-foot rise" style="--i:5"><div class="glass rank-box"><?php rankRows($data['tukang_ngegas'] ?? [], 'x ngegas'); ?></div></div>
                </section>

                <!-- SLIDE 12: Tanggal Paling Pecah -->
                <section class="swiper-slide slide" style="--c1:#ec4899;--c2:#f43f5e;--c3:#a855f7;--ac:#f9a8d4">
                    <div class="aurora"><i class="blob b1"></i><i class="blob b2"></i><i class="blob b3"></i></div>
                    <div class="grain"></div>
                    <div class="bg-num">12</div>
                    <div class="s-head rise" style="--i:0"><span class="chip"><i class="dot"></i>Historic Day</span><span class="idx">12<em>/15</em></span></div>
                    <div class="s-body">
                        <p class="lead rise" style="--i:1">Tanggal paling pecah & super ramai:</p>
                        <div class="glass ticket rise" style="--i:2">
                            <div class="t-top"><span class="kicker">Tiket kenangan</span><span>🎟️</span></div>
                            <h2 class="date grad"><?= htmlspecialchars($data['tgl_pecah'] ?? '-') ?></h2>
                            <div class="cut"></div>
                            <p class="sub">Meledak dengan <b data-count="<?= $data['tgl_pecah_jml'] ?? 0 ?>"><?= number_format($data['tgl_pecah_jml'] ?? 0) ?></b> <b>pesan</b> hanya dalam satu hari!</p>
                        </div>
                        <?php if (!empty($data['topik_tgl_pecah'])): ?>
                            <p class="kicker rise" style="--i:3">Topik hangat hari itu</p>
                            <div class="topics rise" style="--i:4">
                                <?php foreach ($data['topik_tgl_pecah'] as $topik): ?>
                                    <span class="sticker">#<?= htmlspecialchars($topik) ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="s-foot rise" style="--i:5"><p class="hint">Inget nggak lagi bahas drama apa tanggal segitu?</p></div>
                </section>

                <!-- SLIDE 13: Prime Time 24 Jam & Hari Paling Ramai -->
                <section class="swiper-slide slide" style="--c1:#f59e0b;--c2:#f97316;--c3:#eab308;--ac:#fde047">
                    <div class="aurora"><i class="blob b1"></i><i class="blob b2"></i><i class="blob b3"></i></div>
                    <div class="grain"></div>
                    <div class="bg-num">13</div>
                    <div class="s-head rise" style="--i:0"><span class="chip"><i class="dot"></i>Prime Time</span><span class="idx">13<em>/15</em></span></div>
                    <div class="s-body" style="width:100%">
                        <p class="lead rise" style="--i:1">Paling ramai hari <b><?= htmlspecialchars($data['hari_puncak'] ?? 'Sabtu') ?></b> jam:</p>
                        <h2 class="hour grad rise" style="--i:2"><?= sprintf("%02d:00", $data['jam_puncak']) ?> <span style="font-size:1.4rem;opacity:.7;-webkit-text-fill-color:#fff">WIB</span></h2>
                        <div class="glass chart-box rise" style="--i:3;width:100%"><canvas id="jamChart"></canvas></div>
                    </div>
                    <div class="s-foot rise" style="--i:5"><p class="hint">Pola jam aktif kalian selama 24 jam penuh.</p></div>
                </section>

                <!-- SLIDE 14: Tukang Ketawa & Top Emoji -->
                <section class="swiper-slide slide" style="--c1:#eab308;--c2:#f59e0b;--c3:#fb7185;--ac:#fef08a">
                    <div class="aurora"><i class="blob b1"></i><i class="blob b2"></i><i class="blob b3"></i></div>
                    <div class="grain"></div>
                    <div class="bg-num">14</div>
                    <div class="s-head rise" style="--i:0"><span class="chip"><i class="dot"></i>Vibe &amp; Mood</span><span class="idx">14<em>/15</em></span></div>
                    <div class="s-body" style="width:100%">
                        <p class="lead rise" style="--i:1">Paling receh ("wkwk" / "haha" terbanyak):</p>
                        <h2 class="name grad rise" style="--i:2"><?= htmlspecialchars($topKetawaNama) ?></h2>
                        <p class="sub rise" style="--i:3">Tercatat ketawa sebanyak <b data-count="<?= $topKetawaJumlah ?>"><?= $topKetawaJumlah ?></b> <b>kali</b>. 😂</p>
                        <p class="kicker rise" style="--i:4;margin-top:6px">Top Emoji Andalan</p>
                        <div class="glass emoji-row rise" style="--i:5">
                            <?php if (!empty($data['top_emoji'])): ?>
                                <?php foreach ($data['top_emoji'] as $emj => $cnt): ?>
                                    <button type="button" class="emoji-tile" data-emoji="<?= htmlspecialchars($emj) ?>">
                                        <span class="e"><?= $emj ?></span><span class="c"><?= $cnt ?>x</span>
                                    </button>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span class="sub" style="padding:6px">Jarang pakai emoji nih</span>
                            <?php endif; ?>
                        </div>
                        <p class="tap-hint rise" style="--i:6">↑ tap emojinya!</p>
                    </div>
                    <div class="s-foot rise" style="--i:6"><p class="hint">Slide terakhir: rangkuman kamus & gelar →</p></div>
                </section>

                <!-- SLIDE 15: Kamus Kata, Gelar & Download Gambar -->
                <section class="swiper-slide slide" style="--c1:#0ea5e9;--c2:#6366f1;--c3:#22d3ee;--ac:#fde047">
                    <div class="aurora"><i class="blob b1"></i><i class="blob b2"></i><i class="blob b3"></i></div>
                    <div class="grain"></div>
                    <div class="s-head rise" style="--i:0"><span class="chip"><i class="dot"></i>Final Summary</span><span class="idx">15<em>/15</em></span></div>
                    <div class="s-body" style="width:100%">
                        <h2 class="name grad rise" style="--i:1;font-size:2.1rem">Kamus Kata &amp; Rangkuman</h2>
                        <div class="cloud rise" style="--i:2">
                            <?php foreach (($data['top_kata'] ?? []) as $kata => $jml): ?>
                                <span class="tag" data-n="<?= (int)$jml ?>">#<?= htmlspecialchars($kata) ?> <em>(<?= $jml ?>)</em></span>
                            <?php endforeach; ?>
                        </div>
                        <div class="glass receipt rise" style="--i:3">
                            <div class="r"><span>👑 Paling Cerewet</span><b><?= htmlspecialchars($topPengirimNama) ?></b></div>
                            <div class="r"><span>⚡ Fast Response</span><b><?= htmlspecialchars($topFastNama) ?></b></div>
                            <div class="r"><span>👻 Duta Ghosting</span><b><?= htmlspecialchars($topGhostNama) ?></b></div>
                            <div class="r"><span>🦉 Duta Kalong</span><b><?= htmlspecialchars($topKalongNama) ?></b></div>
                            <div class="r"><span>😂 Paling Receh</span><b><?= htmlspecialchars($topKetawaNama) ?></b></div>
                        </div>
                    </div>
                    <div class="s-foot rise no-capture" style="--i:4">
                        <button id="downloadBtn" class="btn-main" type="button">Simpan Kartu Ini (PNG)</button>
                        <a href="index.php" class="btn-ghost">Cek Chat Lainnya</a>
                    </div>
                </section>

            </div>
        </div>

        <!-- Tombol Panah Kanan -->
        <button id="nextBtn" class="nav-btn desk" aria-label="Slide berikutnya">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
        </button>

    </div>

    <!-- Kontrol bawah (jeda + navigasi HP) -->
    <div class="controls">
        <button id="prevBtnMobile" class="nav-btn mobile-only" aria-label="Slide sebelumnya">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
        </button>
        <button id="pauseBtn" class="pause-btn" type="button">⏸ JEDA</button>
        <button id="nextBtnMobile" class="nav-btn mobile-only" aria-label="Slide berikutnya">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
        </button>
    </div>

    <script>
        const wrappedData = <?= $jsonData ?>;
        const TOTAL = 15;
        const DURATION = 7000; // ms per slide (auto-play story)
        const card = document.getElementById('wrappedCard');
        const progressBars = document.querySelectorAll('.story-progress-bar');
        const prevBtns = [document.getElementById('prevBtn'), document.getElementById('prevBtnMobile')];
        const nextBtns = [document.getElementById('nextBtn'), document.getElementById('nextBtnMobile')];
        const pauseBtn = document.getElementById('pauseBtn');

        /* ---------- Dekorasi dinamis: bintang & marquee ---------- */
        document.querySelectorAll('.stars').forEach(el => {
            for (let i = 0; i < 34; i++) {
                const s = document.createElement('i');
                s.className = 'star';
                s.style.left = Math.random() * 100 + '%';
                s.style.top = Math.random() * 100 + '%';
                s.style.animationDelay = (Math.random() * 3).toFixed(2) + 's';
                s.style.animationDuration = (2 + Math.random() * 3).toFixed(2) + 's';
                el.appendChild(s);
            }
        });

        const marqueeTexts = ['Total Pesan', 'Cerewet', 'Novelist', 'Irit Banget', 'Fast Respon', 'Ghoster', 'Ice Breaker', 'Spam Mode', 'Kalong', 'Penasaran', 'Ngegas', 'Hari Pecah', 'Prime Time', 'Wkwkwk', 'Wrapped'];
        document.querySelectorAll('.swiper-slide').forEach((slide, idx) => {
            if (idx === 14) return;
            const m = document.createElement('div');
            m.className = 'marquee';
            m.style.top = (idx % 2 === 0 ? '30%' : '55%');
            const track = document.createElement('div');
            track.className = 'track';
            track.innerHTML = Array(10).fill('<span>' + marqueeTexts[idx] + '</span>').join('');
            m.appendChild(track);
            slide.insertBefore(m, slide.querySelector('.grain'));
        });

        /* ---------- Word cloud: ukuran tag mengikuti jumlah ---------- */
        (function () {
            const tags = [...document.querySelectorAll('.tag[data-n]')];
            if (!tags.length) return;
            const ns = tags.map(t => +t.dataset.n);
            const max = Math.max(...ns), min = Math.min(...ns);
            tags.forEach(t => {
                const r = max === min ? 1 : (+t.dataset.n - min) / (max - min);
                t.style.fontSize = (11 + r * 6).toFixed(1) + 'px';
                t.style.opacity = (0.7 + r * 0.3).toFixed(2);
            });
        })();

        /* ---------- Count-up angka ---------- */
        function countUp(root) {
            root.querySelectorAll('[data-count]').forEach(el => {
                if (!el.dataset.final) el.dataset.final = el.textContent;
                const raw = String(el.dataset.count);
                const target = parseFloat(raw);
                if (isNaN(target)) return;
                const dec = (raw.split('.')[1] || '').length;
                const t0 = performance.now(), dur = 1400;
                const step = now => {
                    const p = Math.min((now - t0) / dur, 1);
                    const e = 1 - Math.pow(1 - p, 4);
                    el.textContent = (target * e).toLocaleString('en-US', { minimumFractionDigits: dec, maximumFractionDigits: dec });
                    if (p < 1) requestAnimationFrame(step); else el.textContent = el.dataset.final;
                };
                requestAnimationFrame(step);
            });
        }

        /* ---------- Grafik jam aktif (dibuat saat slide 13 dibuka) ---------- */
        let jamChart = null;
        function buildChart() {
            if (jamChart) return;
            const cv = document.getElementById('jamChart');
            if (!cv || !window.Chart) return;
            try {
                const dist = wrappedData.distribusi_jam || {};
                const peak = parseInt(wrappedData.jam_puncak);
                const labels = Array.from({ length: 24 }, (_, i) => String(i).padStart(2, '0'));
                const values = Array.from({ length: 24 }, (_, i) => dist[i] || 0);
                jamChart = new Chart(cv, {
                    type: 'bar',
                    data: {
                        labels,
                        datasets: [{
                            data: values,
                            backgroundColor: values.map((_, i) => i === peak ? '#ffffff' : 'rgba(255,255,255,.32)'),
                            hoverBackgroundColor: '#fde047',
                            borderRadius: 6,
                            borderSkipped: false
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        animation: { duration: 1100, easing: 'easeOutQuart' },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: 'rgba(0,0,0,.8)', padding: 8, cornerRadius: 10, displayColors: false,
                                callbacks: { title: c => c[0].label + ':00', label: c => c.parsed.y + ' pesan' }
                            }
                        },
                        scales: {
                            x: { ticks: { color: 'rgba(255,255,255,.75)', maxTicksLimit: 8, font: { size: 10 } }, grid: { display: false }, border: { display: false } },
                            y: { ticks: { color: 'rgba(255,255,255,.55)', font: { size: 10 }, maxTicksLimit: 4 }, grid: { color: 'rgba(255,255,255,.08)' }, border: { display: false } }
                        }
                    }
                });
            } catch (err) {
                console.error('Chart gagal render:', err);
            }
        }

        /* ---------- UI: tombol & progress ---------- */
        function updateUI(activeIndex) {
            prevBtns.forEach(btn => btn && btn.classList.toggle('disabled', activeIndex === 0));
            nextBtns.forEach(btn => btn && btn.classList.toggle('disabled', activeIndex === TOTAL - 1));
        }
        function setFill(i, pct) { progressBars[i].firstElementChild.style.width = pct + '%'; }
        function resetBars(active) {
            progressBars.forEach((bar, idx) => setFill(idx, idx < active ? 100 : (idx === active && active === TOTAL - 1 ? 100 : 0)));
        }

        /* ---------- Swiper ---------- */
        const swiper = new Swiper('.swiper', {
            speed: 700,
            grabCursor: true,
            effect: 'creative',
            creativeEffect: {
                prev: { shadow: true, translate: ['-30%', 0, -300], rotate: [0, 0, -5], opacity: 0.35 },
                next: { translate: ['100%', 0, 0], rotate: [0, 0, 4] },
            },
            keyboard: { enabled: true },
            on: {
                slideChange: function () { enter(this.activeIndex); }
            }
        });

        /* ---------- Auto-play story (tahan = jeda) ---------- */
        let elapsed = 0, lastTs = null, manualPause = false, holdPause = false;
        const isPaused = () => manualPause || holdPause || document.hidden;

        function loop(ts) {
            requestAnimationFrame(loop);
            const i = swiper.activeIndex;
            if (lastTs === null) { lastTs = ts; return; }
            const dt = ts - lastTs; lastTs = ts;
            if (i === TOTAL - 1 || isPaused()) return;
            elapsed += dt;
            setFill(i, Math.min(elapsed / DURATION, 1) * 100);
            if (elapsed >= DURATION) { elapsed = 0; swiper.slideNext(); }
        }

        function enter(i) {
            elapsed = 0;
            resetBars(i);
            updateUI(i);
            const slide = swiper.slides[i];
            if (slide) countUp(slide);
            if (i === 12) buildChart();
            if (i === TOTAL - 1) {
                confetti({ particleCount: 110, spread: 85, origin: { y: 0.6 }, colors: ['#fde047', '#f472b6', '#38bdf8', '#a78bfa', '#34d399'] });
            }
        }

        function setPause(v) {
            manualPause = v;
            pauseBtn.textContent = v ? '▶ LANJUT' : '⏸ JEDA';
        }
        pauseBtn.addEventListener('click', () => setPause(!manualPause));
        document.addEventListener('keydown', e => {
            if (e.code === 'Space' && !e.target.closest('button, a')) { e.preventDefault(); setPause(!manualPause); }
        });

        card.addEventListener('pointerdown', () => { holdPause = true; });
        ['pointerup', 'pointercancel', 'pointerleave'].forEach(ev => card.addEventListener(ev, () => { holdPause = false; }));
        window.addEventListener('pointerup', () => { holdPause = false; });

        /* Tap kiri / kanan kartu = prev / next (gaya story) */
        swiper.on('click', (s, e) => {
            if (e.target.closest('button, a, canvas, .emoji-row, .tag')) return;
            const r = card.getBoundingClientRect();
            const x = (e.clientX - r.left) / r.width;
            if (x < 0.3) swiper.slidePrev();
            else if (x > 0.7) swiper.slideNext();
        });

        /* Parallax halus mengikuti kursor / jari */
        card.addEventListener('pointermove', e => {
            const r = card.getBoundingClientRect();
            card.style.setProperty('--mx', ((e.clientX - r.left) / r.width - 0.5).toFixed(3));
            card.style.setProperty('--my', ((e.clientY - r.top) / r.height - 0.5).toFixed(3));
        });
        card.addEventListener('pointerleave', () => { card.style.setProperty('--mx', 0); card.style.setProperty('--my', 0); });

        prevBtns.forEach(btn => btn && btn.addEventListener('click', () => swiper.slidePrev()));
        nextBtns.forEach(btn => btn && btn.addEventListener('click', () => swiper.slideNext()));
        progressBars.forEach(bar => bar.addEventListener('click', e => {
            e.stopPropagation();
            swiper.slideTo(parseInt(bar.getAttribute('data-index')));
        }));

        /* Tap emoji = hujan emoji */
        document.querySelectorAll('.emoji-tile').forEach(btn => btn.addEventListener('click', e => {
            e.stopPropagation();
            const em = btn.dataset.emoji;
            const r = btn.getBoundingClientRect();
            const origin = { x: (r.left + r.width / 2) / window.innerWidth, y: (r.top + r.height / 2) / window.innerHeight };
            try {
                const shape = confetti.shapeFromText({ text: em, scalar: 3 });
                confetti({ particleCount: 26, spread: 100, startVelocity: 32, origin, shapes: [shape], scalar: 3, flat: true });
            } catch (_) {
                confetti({ particleCount: 40, spread: 80, origin });
            }
        }));

        /* ---------- Simpan kartu aktif jadi PNG ---------- */
        document.getElementById('downloadBtn').addEventListener('click', function (e) {
            e.stopPropagation();
            const activeSlide = document.querySelector('.swiper-slide-active');
            const btn = this;
            btn.innerText = 'Menyimpan gambar...';

            html2canvas(activeSlide, {
                scale: 2,
                useCORS: true,
                backgroundColor: '#07070b',
                onclone: doc => {
                    const s = doc.querySelector('.swiper-slide-active');
                    if (s) s.classList.add('capturing');
                }
            }).then(canvas => {
                const link = document.createElement('a');
                link.download = 'WA-Wrapped-Summary.png';
                link.href = canvas.toDataURL('image/png');
                link.click();
            }).catch(err => {
                console.error('Gagal simpan gambar:', err);
            }).finally(() => {
                btn.innerText = 'Simpan Kartu Ini (PNG)';
            });
        });

        /* ---------- Start ---------- */
        enter(swiper.activeIndex);
        requestAnimationFrame(loop);
    </script>
</body>
</html>