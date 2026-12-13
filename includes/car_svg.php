<?php
// Legendary JDM Skyline / GT-R side-view SVGs.
// render_car_svg($car_id, $color_code, $name, $opts)
// $opts: width, height, id, flame (bool, for game_typing NOS effect)

if (!function_exists('car_svg_wheel')) {
    function car_svg_wheel($cx, $cy, $r, $rim, $spokes, $count, $caliper = '')
    {
        $s = '';
        if ($caliper !== '') {
            $s .= '<rect x="' . ($cx + $r * 0.18) . '" y="' . ($cy - $r * 0.72) . '" width="' . ($r * 0.30) . '" height="' . ($r * 0.78) . '" rx="3" fill="' . $caliper . '"/>';
        }
        $s .= '<circle cx="' . $cx . '" cy="' . $cy . '" r="' . $r . '" fill="#0b0c10" stroke="#1c2129" stroke-width="3"/>';
        $s .= '<circle cx="' . $cx . '" cy="' . $cy . '" r="' . ($r - 4) . '" fill="#12161d" stroke="' . $rim . '" stroke-width="2"/>';
        for ($i = 0; $i < $count; $i++) {
            $a = deg2rad($i * 360 / $count + 12);
            $x2 = $cx + cos($a) * ($r - 6);
            $y2 = $cy + sin($a) * ($r - 6);
            $s .= '<line x1="' . $cx . '" y1="' . $cy . '" x2="' . round($x2, 1) . '" y2="' . round($y2, 1) . '" stroke="' . $spokes . '" stroke-width="' . max(2, $r * 0.14) . '" stroke-linecap="round"/>';
        }
        $s .= '<circle cx="' . $cx . '" cy="' . $cy . '" r="' . max(3, $r * 0.22) . '" fill="' . $rim . '" stroke="#0b0c10" stroke-width="1.5"/>';
        return $s;
    }
}

if (!function_exists('render_car_svg')) {
    function render_car_svg($car_id, $color_code, $name = '', $opts = [])
    {
        static $uid = 0;
        $uid++;
        $id = (int)$car_id;
        $c = preg_match('/^#[0-9a-fA-F]{6}$/', (string)$color_code) ? $color_code : '#888888';
        $label = $name !== '' ? $name : ('Mobil ' . $id);
        $labelEsc = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
        $w = $opts['width'] ?? '100%';
        $h = $opts['height'] ?? null;
        $svgId = isset($opts['id']) ? preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$opts['id']) : '';
        $flameOnly = !empty($opts['flame']);

        // Image mode: if image_path exists on disk, render <img>; otherwise SVG fallback below.
        $imagePath = isset($opts['image_path']) ? trim(str_replace('\\', '/', (string)$opts['image_path'])) : '';
        if ($imagePath !== '' && strpos($imagePath, "\0") === false) {
            $baseDir = realpath(__DIR__ . '/..');
            $realPath = $baseDir !== false ? realpath($baseDir . '/' . ltrim($imagePath, '/')) : false;
            if ($realPath !== false && strpos($realPath, (string)$baseDir) === 0 && is_file($realPath)) {
                $src = htmlspecialchars(ltrim($imagePath, '/'), ENT_QUOTES, 'UTF-8');
                $wrapAttrs = 'class="car-img-wrap race-car"';
                if ($svgId !== '') {
                    $wrapAttrs .= ' id="' . htmlspecialchars($svgId, ENT_QUOTES, 'UTF-8') . '"';
                }
                $extraStyle = '';
                if (is_numeric($w)) {
                    $extraStyle = ' width:' . (int)$w . 'px;';
                }
                $flameHtml = $flameOnly ? '<span class="nos-flame-img" aria-hidden="true"></span>' : '';
                return '<span ' . $wrapAttrs . '>' . $flameHtml
                    . '<img src="' . $src . '" alt="' . $labelEsc . '" class="car-img" style="max-height: 85px; object-fit: contain; filter: drop-shadow(0 4px 8px rgba(0,0,0,0.5));' . $extraStyle . '">'
                    . '</span>';
            }
        }

        $g = 'cg' . $uid;

        // Per-model config: body, glass, wheels, badge
        $wheelRearX = 80; $wheelFrontX = 280; $wheelY = 102; $wheelR = 25;
        $rim = '#c0c0c0'; $spoke = '#d7dde6'; $spokeCount = 10; $caliper = '';
        $badge = 'GT-R';
        $body = ''; $glass = ''; $behind = ''; $details = ''; $lightsFront = ''; $lightsRear = '';

        switch ($id) {
            case 2: // KPGC110 Kenmeri fastback
                $body = 'M34 98 L36 66 L64 60 L104 32 L176 28 L232 50 L296 58 L328 70 L332 98 L306 98 A27 27 0 0 0 254 98 L108 98 A27 27 0 0 0 54 98 Z';
                $glass = '<path d="M112 38 L168 35 L204 52 L118 54 Z" fill="#8fd8ff" opacity=".9"/><path d="M178 36 L222 52 L186 54 Z" fill="#5fb7e8" opacity=".55"/>';
                $rim = '#3a3f47'; $spoke = '#22262d'; $spokeCount = 5; $badge = 'KENMERI';
                $details = '<path d="M36 84 L330 84" stroke="#e8e8e8" stroke-width="2" opacity=".7"/>'
                    . '<rect x="52" y="76" width="230" height="4" fill="#ff7a1a" opacity=".85"/><rect x="52" y="82" width="230" height="3" fill="#d92323" opacity=".85"/>'
                    . '<path d="M248 60 L262 44" stroke="#111" stroke-width="3"/><ellipse cx="266" cy="42" rx="9" ry="5" fill="#111" transform="rotate(-24 266 42)"/><ellipse cx="266" cy="42" rx="5" ry="2.5" fill="#cfe9f5"/>'
                    . '<rect x="28" y="90" width="22" height="7" rx="3" fill="#cfd6de"/><rect x="318" y="88" width="24" height="8" rx="3" fill="#cfd6de"/>'
                    . '<rect x="320" y="66" width="12" height="12" fill="#d7dde6"/><path d="M320 72 L332 72 M326 66 L326 78" stroke="#7d8794" stroke-width="1.5"/>';
                $lightsFront = '<circle cx="322" cy="64" r="6" fill="#fff3b0" stroke="#0b0c10" stroke-width="1.5"/>';
                $lightsRear = '<circle cx="40" cy="70" r="6" fill="#ff2222" stroke="#5c0000" stroke-width="1.5"/><circle cx="40" cy="83" r="6" fill="#ff2222" stroke="#5c0000" stroke-width="1.5"/>';
                break;

            case 3: // R32 Nismo
                $wheelR = 26; $badge = 'NISMO';
                $body = 'M36 98 L40 68 L88 60 L130 36 L212 34 L252 54 L310 68 L334 80 L334 98 L308 98 A28 28 0 0 0 252 98 L110 98 A28 28 0 0 0 52 98 Z';
                $glass = '<path d="M140 42 L176 40 L196 54 L132 56 Z" fill="#8fd8ff" opacity=".9"/><path d="M186 40 L208 40 L226 54 L202 55 Z" fill="#5fb7e8" opacity=".55"/>';
                $rim = '#c9ced6'; $spoke = '#aeb6c2'; $spokeCount = 16;
                $behind = '<path d="M44 62 L76 50" stroke="#111" stroke-width="5"/><rect x="14" y="42" width="86" height="10" rx="4" fill="#14171c"/><rect x="14" y="42" width="86" height="3" rx="2" fill="#2a2f37"/>';
                $details = '<rect x="300" y="84" width="34" height="12" rx="2" fill="#0d0f12"/><path d="M303 87 L331 87 M303 91 L331 91" stroke="#8a94a3" stroke-width="1.2"/>'
                    . '<rect x="56" y="86" width="220" height="5" fill="#e02323"/><path d="M56 86 L120 86 L96 91 L56 91Z" fill="#fafafa"/>'
                    . '<rect x="196" y="62" width="22" height="4" rx="2" fill="#0b0c10"/>';
                $lightsFront = '<path d="M314 70 L332 76 L332 84 L312 82 Z" fill="#ffeeb0" stroke="#0b0c10" stroke-width="1.5"/>';
                $lightsRear = '<rect x="34" y="64" width="10" height="16" rx="3" fill="#d92323"/>';
                break;

            case 4: // R33 V-Spec
                $wheelR = 27; $badge = 'V-SPEC';
                $body = 'M34 98 L38 66 Q52 52 96 50 L132 30 L216 28 Q250 34 268 52 L314 66 Q334 76 334 98 L310 98 A29 29 0 0 0 252 98 L110 98 A29 29 0 0 0 50 98 Z';
                $glass = '<path d="M142 36 L178 34 L200 50 L134 52 Z" fill="#8fd8ff" opacity=".9"/><path d="M188 34 L214 34 L236 50 L208 51 Z" fill="#5fb7e8" opacity=".55"/>';
                $rim = '#d7dde6'; $spoke = '#c3cad4'; $spokeCount = 10;
                $behind = '<path d="M56 54 L52 34 M84 52 L82 34" stroke="#14171c" stroke-width="6"/><rect x="18" y="24" width="98" height="12" rx="5" fill="#14171c"/><rect x="14" y="20" width="10" height="24" rx="3" fill="#1d2129"/><rect x="110" y="20" width="10" height="24" rx="3" fill="#1d2129"/>';
                $details = '<rect x="302" y="82" width="32" height="13" rx="3" fill="#0d0f12"/><path d="M308 86 L328 86 M308 90 L328 90" stroke="#39414e" stroke-width="3"/>'
                    . '<path d="M70 78 Q180 68 278 78" stroke="rgba(255,255,255,.35)" stroke-width="3" fill="none"/>'
                    . '<rect x="250" y="60" width="26" height="5" rx="2" fill="#0b0c10"/>';
                $lightsFront = '<path d="M306 68 L332 76 L332 86 L304 82 Q302 74 306 68Z" fill="#dceeff" stroke="#0b0c10" stroke-width="1.5"/>';
                $lightsRear = '<path d="M36 62 L50 60 L50 74 L36 76Z" fill="#ff2a2a"/>';
                break;

            case 5: // R34 V-Spec II Nür
                $wheelR = 27; $badge = 'V-SPEC II NÜR'; $wheelFrontX = 282; $wheelRearX = 80;
                $body = 'M34 98 L38 64 Q56 48 98 48 L134 28 L218 27 Q252 33 270 51 L314 64 Q334 74 334 98 L311 98 A29 29 0 0 0 253 98 L109 98 A29 29 0 0 0 51 98 Z';
                $glass = '<path d="M144 35 L180 33 L202 49 L136 50 Z" fill="#8fd8ff" opacity=".9"/><path d="M190 33 L216 33 L238 49 L210 50 Z" fill="#5fb7e8" opacity=".55"/>';
                $rim = '#c9973f'; $spoke = '#b8862f'; $spokeCount = 10; // bronze/gold
                $behind = '<path d="M58 52 L50 26 M92 50 L88 26" stroke="#14171c" stroke-width="7"/><rect x="16" y="16" width="104" height="13" rx="5" fill="#14171c"/><rect x="16" y="16" width="104" height="4" rx="2" fill="#2a2f37"/><rect x="10" y="10" width="12" height="32" rx="3" fill="#1d2129"/><rect x="114" y="10" width="12" height="32" rx="3" fill="#1d2129"/>'
                    . '<circle cx="26" cy="98" r="9" fill="#9aa7b8" stroke="#4a5568" stroke-width="2"/><circle cx="26" cy="98" r="5" fill="#6d7f9e"/>';
                $details = '<path d="M252 54 L282 58 M248 62 L278 66 M244 70 L272 74" stroke="#0b0c10" stroke-width="4" stroke-linecap="round"/>'
                    . '<rect x="298" y="84" width="36" height="12" rx="2" fill="#0d0f12"/><path d="M304 88 L328 88 M304 92 L328 92" stroke="#8a94a3" stroke-width="1.2"/>'
                    . '<rect x="52" y="88" width="240" height="4" fill="#101318" opacity=".7"/>';
                $lightsFront = '<circle cx="318" cy="70" r="6" fill="#fff3b0" stroke="#0b0c10" stroke-width="1.5"/><circle cx="330" cy="74" r="5" fill="#fff3b0" stroke="#0b0c10" stroke-width="1.5"/>';
                $lightsRear = '<circle cx="40" cy="66" r="6" fill="#ff2222" stroke="#5c0000" stroke-width="1.5"/><circle cx="40" cy="80" r="6" fill="#ff2222" stroke="#5c0000" stroke-width="1.5"/>';
                break;

            case 6: // GT-R R35 Nismo
                $wheelR = 27; $badge = 'NISMO'; $wheelFrontX = 284; $wheelRearX = 78;
                $body = 'M36 98 L44 66 Q70 50 116 44 L150 26 L222 26 Q258 34 278 54 L318 68 Q336 78 336 98 L313 98 A29 29 0 0 0 255 98 L107 98 A29 29 0 0 0 49 98 Z';
                $glass = '<path d="M160 34 L196 33 L224 50 L152 52 Z" fill="#9fdcff" opacity=".95"/><path d="M206 33 L226 34 L248 50 L232 51 Z" fill="#5fb7e8" opacity=".55"/>';
                $rim = '#22262d'; $spoke = '#454d59'; $spokeCount = 10; $caliper = '#e02323';
                $behind = '<path d="M66 48 L54 18 M96 46 L92 18" stroke="#101318" stroke-width="7"/><path d="M16 10 L118 8 L122 20 L20 24Z" fill="#101318"/><rect x="12" y="6" width="12" height="30" rx="3" fill="#1a1e26"/><rect x="114" y="4" width="12" height="30" rx="3" fill="#1a1e26"/>';
                $details = '<path d="M52 90 L326 88 L330 96 L52 98Z" fill="#0d0f12"/><rect x="52" y="88" width="274" height="4" fill="#e02323"/>'
                    . '<path d="M244 58 L264 62 L262 76 L242 74Z" fill="#0b0c10"/><path d="M247 62 L261 65 M246 68 L260 71" stroke="#39414e" stroke-width="2"/>'
                    . '<path d="M286 82 L334 82 L334 90 L290 90Z" fill="#0d0f12"/>';
                $lightsFront = '<path d="M316 68 L334 74 L334 82 L314 80Z" fill="#bfe9ff"/><path d="M316 68 L334 74 L334 78 L315 74Z" fill="#ffffff"/>';
                $lightsRear = '<path d="M38 62 Q54 58 56 70 Q54 82 38 80Z" fill="#ff2222"/>';
                break;

            case 7: // GT-R SpecV (lightweight R35-based GT-R, big carbon wing + diffuser)
                $wheelR = 28; $badge = 'GT-R SPECV'; $wheelFrontX = 286; $wheelRearX = 76;
                $body = 'M40 98 L48 64 Q84 48 124 42 L158 22 L228 24 Q264 32 282 52 L322 66 Q338 76 338 98 L316 98 A30 30 0 0 0 256 98 L106 98 A30 30 0 0 0 46 98 Z';
                $glass = '<path d="M168 30 L204 30 L230 48 L158 50Z" fill="#aee6ff" opacity=".95"/><path d="M212 30 L232 32 L252 48 L238 49Z" fill="#63c2ef" opacity=".6"/>';
                $rim = '#1a1e26'; $spoke = '#7dd3ff'; $spokeCount = 12; $caliper = '#ff5722';
                $behind = '<path d="M64 44 L48 12 M100 42 L92 12" stroke="#0d0f12" stroke-width="8"/><path d="M10 4 L126 2 L130 16 L14 20Z" fill="#0d0f12"/><rect x="6" y="0" width="14" height="34" rx="3" fill="#161a21"/><rect x="120" y="0" width="14" height="34" rx="3" fill="#161a21"/>'
                    . '<path d="M28 98 L22 82 L34 84 L34 98 M40 98 L36 80 L48 82 L46 98 M52 98 L50 82 L62 84 L58 98" fill="#0d0f12"/>';
                $details = '<path d="M316 66 L338 72 L338 80 L314 78Z" fill="#aee6ff"/><path d="M316 66 L338 72 L338 75 L315 71Z" fill="#ffffff" opacity=".95"/>'
                    . '<path d="M308 84 L338 84 L338 92 L306 92Z" fill="#0d0f12"/><path d="M318 74 L336 76 L332 88 L320 86Z" fill="#14171c"/>'
                    . '<g opacity=".9"><path d="M36 96 L4 88 L22 96 L2 102 L36 104Z" fill="#ff7a00"/><path d="M36 98 L10 94 L24 99 L8 103 L36 103Z" fill="#ffd23f"/></g>';
                $lightsFront = '<circle cx="330" cy="72" r="3" fill="#dff6ff"/>';
                $lightsRear = '<path d="M42 60 L64 58 L64 68 L42 70Z" fill="#7dd3ff"/>';
                break;

            case 8: // Hyper GT-R (extreme next-gen concept, LED bar + flaming exhaust)
                $wheelR = 28; $badge = 'HYPER GT-R'; $wheelFrontX = 288; $wheelRearX = 74;
                $body = 'M42 98 L50 62 Q90 44 130 40 L164 20 L234 22 Q270 30 288 50 L324 64 Q340 74 340 98 L318 98 A30 30 0 0 0 258 98 L104 98 A30 30 0 0 0 44 98 Z';
                $glass = '<path d="M174 28 L212 28 L236 46 L164 48Z" fill="#b8f1ff" opacity=".95"/><path d="M220 28 L240 30 L260 46 L246 47Z" fill="#63c2ef" opacity=".6"/>';
                $rim = '#14171c'; $spoke = '#2ee6a8'; $spokeCount = 12; $caliper = '#22d3ee';
                $behind = '<path d="M62 42 L44 10 M102 40 L94 10" stroke="#0d0f12" stroke-width="8"/><path d="M8 2 L134 0 L138 14 L12 18Z" fill="#0d0f12"/><rect x="4" y="0" width="16" height="36" rx="3" fill="#161a21"/><rect x="128" y="0" width="16" height="36" rx="3" fill="#161a21"/>'
                    . '<path d="M26 98 L20 78 L33 80 L33 98 M39 98 L35 76 L48 78 L45 98 M51 98 L49 80 L62 82 L57 98" fill="#0d0f12"/>';
                $details = '<ellipse cx="190" cy="112" rx="150" ry="6" fill="#22d3ee" opacity=".22"/>'
                    . '<path d="M318 64 L340 70 L340 78 L316 76Z" fill="#a5f3fc"/><path d="M318 64 L340 70 L340 73 L317 69Z" fill="#ffffff"/>'
                    . '<rect x="52" y="88" width="280" height="4" fill="#22d3ee" opacity=".8"/>'
                    . '<g opacity=".95"><path d="M38 96 L2 86 L20 95 L0 102 L38 104Z" fill="#00b7ff"/><path d="M38 98 L12 93 L28 98 L10 102 L38 103Z" fill="#ffb020"/></g>';
                $lightsFront = '<circle cx="332" cy="70" r="3" fill="#ecfeff"/>';
                $lightsRear = '<path d="M44 58 L68 56 L68 66 L44 68Z" fill="#2ee6a8"/>';
                break;

            default: // ID 1 KPGC10 Hakosuka (also fallback for custom cars >8)
                $badge = $id === 1 ? 'HAKOSUKA' : 'GT-R';
                $body = 'M32 98 L34 60 L52 54 L66 32 L196 30 L220 54 L302 62 L330 72 L332 98 L307 98 A27 27 0 0 0 253 98 L109 98 A27 27 0 0 0 53 98 Z';
                $glass = '<path d="M76 40 L128 37 L128 52 L68 54Z" fill="#8fd8ff" opacity=".9"/><path d="M136 37 L190 36 L208 53 L136 53Z" fill="#5fb7e8" opacity=".55"/>';
                $rim = '#c9973f'; $spoke = '#a87c2a'; $spokeCount = 8; // Watanabe gold
                $details = '<path d="M34 82 L330 82" stroke="#e8e8e8" stroke-width="2" opacity=".7"/>'
                    . '<rect x="54" y="74" width="224" height="4" fill="#ff7a1a"/><rect x="54" y="80" width="224" height="3" fill="#222"/>' . ($id === 1 ? '<rect x="54" y="86" width="224" height="3" fill="#d92323"/>' : '')
                    . '<path d="M252 62 L266 46" stroke="#111" stroke-width="3"/><ellipse cx="270" cy="44" rx="9" ry="5" fill="#111" transform="rotate(-24 270 44)"/><ellipse cx="270" cy="44" rx="5" ry="2.5" fill="#cfe9f5"/>'
                    . '<rect x="26" y="90" width="24" height="7" rx="3" fill="#cfd6de"/><rect x="316" y="88" width="26" height="8" rx="3" fill="#cfd6de"/>'
                    . '<rect x="318" y="68" width="14" height="14" fill="#d7dde6"/><path d="M318 75 L332 75 M325 68 L325 82" stroke="#7d8794" stroke-width="1.5"/>';
                $lightsFront = '<circle cx="322" cy="66" r="6" fill="#fff3b0" stroke="#0b0c10" stroke-width="1.5"/>';
                $lightsRear = '<rect x="32" y="62" width="10" height="14" rx="2" fill="#d92323"/>';
                break;
        }

        $flame = '';
        if ($flameOnly) {
            $flame = '<g class="nos-flame" opacity="0"><path d="M38 100 L2 90 L22 100 L0 108 L38 110Z" fill="#0099ff"/><path d="M38 102 L12 96 L26 102 L10 108 L38 108Z" fill="#ffa500"/></g>';
        }

        $flareR = $wheelR + 3;
        $flares = ($id >= 1 && $id <= 2)
            ? '<path d="M' . ($wheelRearX - $flareR - 2) . ' ' . $wheelY . ' A' . $flareR . ' ' . $flareR . ' 0 0 1 ' . ($wheelRearX + $flareR + 2) . ' ' . $wheelY . '" fill="none" stroke="#0b0c10" stroke-width="7"/>'
              . '<path d="M' . ($wheelFrontX - $flareR - 2) . ' ' . $wheelY . ' A' . $flareR . ' ' . $flareR . ' 0 0 1 ' . ($wheelFrontX + $flareR + 2) . ' ' . $wheelY . '" fill="none" stroke="#0b0c10" stroke-width="7"/>'
            : '';

        $wheelWell = '<circle cx="' . $wheelRearX . '" cy="' . $wheelY . '" r="' . ($wheelR + 3) . '" fill="#0b0c10"/>'
            . '<circle cx="' . $wheelFrontX . '" cy="' . $wheelY . '" r="' . ($wheelR + 3) . '" fill="#0b0c10"/>';

        $wheels = car_svg_wheel($wheelRearX, $wheelY, $wheelR, $rim, $spoke, $spokeCount, $caliper)
            . car_svg_wheel($wheelFrontX, $wheelY, $wheelR, $rim, $spoke, $spokeCount, $caliper);

        $attrs = 'viewBox="0 0 360 125"';
        $attrs .= $svgId !== '' ? ' id="' . htmlspecialchars($svgId, ENT_QUOTES, 'UTF-8') . '" class="race-car"' : ' class="race-car"';
        $attrs .= ' width="' . htmlspecialchars((string)$w, ENT_QUOTES, 'UTF-8') . '"';
        if ($h !== null) {
            $attrs .= ' height="' . htmlspecialchars((string)$h, ENT_QUOTES, 'UTF-8') . '"';
        } else {
            $attrs .= ' style="display:block;width:100%;height:auto;"';
        }
        $attrs .= ' role="img" aria-label="' . $labelEsc . '"';

        return '<svg ' . $attrs . '>'
            . '<title>' . $labelEsc . '</title>'
            . '<defs><linearGradient id="' . $g . '" x1="0" y1="0" x2="0" y2="1">'
            . '<stop offset="0%" stop-color="#ffffff" stop-opacity=".38"/>'
            . '<stop offset="45%" stop-color="#ffffff" stop-opacity="0"/>'
            . '<stop offset="100%" stop-color="#000000" stop-opacity=".38"/>'
            . '</linearGradient></defs>'
            . '<ellipse cx="185" cy="114" rx="160" ry="7" fill="#000" opacity=".4"/>'
            . $flame . $behind
            . '<path d="' . $body . '" fill="' . $c . '" stroke="rgba(0,0,0,.5)" stroke-width="1.5"/>'
            . '<path d="' . $body . '" fill="url(#' . $g . ')"/>'
            . '<path d="M40 62 L120 44 L240 46 L330 70" stroke="rgba(255,255,255,.45)" stroke-width="3" fill="none"/>'
            . $wheelWell . $glass . $flares
            . '<text x="168" y="86" text-anchor="middle" font-family="Arial,sans-serif" font-size="11" font-weight="900" font-style="italic" fill="rgba(255,255,255,.85)">' . htmlspecialchars($badge, ENT_QUOTES, 'UTF-8') . '</text>'
            . '<path d="M150 58 L150 84 M186 58 L186 84" stroke="rgba(0,0,0,.35)" stroke-width="2"/>'
            . '<rect x="164" y="68" width="16" height="4" rx="2" fill="#0b0c10" opacity=".7"/>'
            . $details . $lightsRear . $lightsFront . $wheels
            . '</svg>';
    }
}
