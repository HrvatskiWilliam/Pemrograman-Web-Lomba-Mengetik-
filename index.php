<?php require_once 'config/db.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Balap²</title>
<link rel="stylesheet" href="assets/css/style.css">
<style>
  .landing{
    min-height:100vh;
    box-sizing:border-box;
    padding:28px 12px;
    display:flex;
    flex-direction:column;
    align-items:center;
    justify-content:center;
    text-align:center;
    position:relative;
    overflow:hidden;
    /* Semi-transparent only: the racing video + overlay behind shows through */
    background:
      radial-gradient(circle at 50% 65%, rgba(255,30,39,.18), transparent 55%),
      linear-gradient(180deg, rgba(11,12,16,.25) 0%, rgba(19,26,36,.25) 55%, rgba(11,12,16,.25) 100%);
  }
  .landing::before{
    content:"";
    position:absolute;
    left:0; right:0;
    bottom:18%;
    height:8px;
    background:repeating-linear-gradient(90deg,#fafafa 0 46px, transparent 46px 92px);
    background-size:92px 8px;
    background-repeat:repeat;
    opacity:.55;
    /* Road dashes slide left forever; shift = exactly one tile (92px) => seamless loop */
    animation:roadMove .5s linear infinite;
  }
  @keyframes roadMove{
    to{background-position-x:-92px;}
  }
  .logo-wrap{
    display:flex;
    align-items:center;
    justify-content:center;
    user-select:none;
    z-index:2;
    overflow:visible;
    padding:22px 20px 4px 0;
  }
  .car-b{
    width:clamp(110px,22vw,210px);
    height:auto;
    margin-right:-12px;
    overflow:visible;
    filter:drop-shadow(0 0 14px rgba(255,30,39,.55)) drop-shadow(0 6px 0 rgba(203,213,225,.35));
  }
  .logo-text{
    font-family:Arial,sans-serif;
    font-size:clamp(64px,14vw,150px);
    line-height:1.05;
    padding:.09em .16em 0 0;
    overflow:visible;
    font-style:italic;
    font-weight:900;
    letter-spacing:-4px;
    background:linear-gradient(180deg,#ffffff 18%,#ffd6d6 42%,#ff2a2a 100%);
    -webkit-background-clip:text;
    background-clip:text;
    color:transparent;
    text-shadow:0 10px 26px rgba(255,42,42,.22);
    position:relative;
  }
  .logo-text sup{
    font-size:.36em;
    line-height:1;
    letter-spacing:0;
    vertical-align:super;
    background:linear-gradient(180deg,#f1f5f9,#cbd5e1 55%,#94a3b8);
    -webkit-background-clip:text;
    background-clip:text;
    color:transparent;
    text-shadow:none;
    margin-left:4px;
  }
  .tagline{
    margin-top:8px;
    color:#9fb4c8;
    letter-spacing:4px;
    text-transform:uppercase;
    font-size:13px;
    z-index:2;
  }
  /* NOS exhaust flame: shoots LEFT from the button's left edge (rear exhaust side).
     Flame is absolutely positioned, so the button stays perfectly centered. */
  .flame-burst{
    position:relative;
    width:min(760px,92vw);
    height:130px;
    margin-top:10px;
    display:flex;
    align-items:center;
    justify-content:center;
    z-index:2;
  }
  .btn-wrap{
    position:relative;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    z-index:3;
  }
  .exhaust-flame{
    position:absolute;
    right:calc(100% - 14px);
    top:50%;
    transform:translateY(-50%);
    transition:transform .28s cubic-bezier(.22,1,.36,1);
    width:min(340px,52vw);
    height:92px;
    pointer-events:none;
    z-index:1;
  }
  .exhaust-flame svg{display:block;width:100%;height:100%;overflow:visible;}
  .f-layer{transform-box:fill-box;transform-origin:100% 50%;}
  .f-outer{fill:url(#flameOuter);opacity:.9;filter:blur(2px) drop-shadow(0 0 12px rgba(255,30,39,.75));animation:thrustA .16s infinite alternate ease-in-out;}
  .f-mid{fill:url(#flameMid);opacity:.95;filter:drop-shadow(0 0 8px rgba(255,30,39,.8));animation:thrustB .11s infinite alternate ease-in-out;}
  .f-blue{fill:url(#flameBlue);filter:drop-shadow(0 0 6px rgba(203,213,225,.9));animation:thrustC .09s infinite alternate ease-in-out;}
  .f-hot{fill:url(#flameHot);animation:thrustC .07s infinite alternate-reverse ease-in-out;}
  .spark{
    position:absolute;
    right:16px;
    top:50%;
    width:5px;height:5px;
    margin-top:-2px;
    border-radius:50%;
    background:#ff8f8f;
    box-shadow:0 0 6px 2px rgba(255,30,39,.85);
    opacity:0;
    animation:sparkFly .85s linear infinite;
  }
  .spark:nth-of-type(1){--dy:-16px;animation-delay:0s;}
  .spark:nth-of-type(2){--dy:10px;animation-delay:.18s;background:#ffffff;}
  .spark:nth-of-type(3){--dy:-6px;animation-delay:.36s;}
  .spark:nth-of-type(4){--dy:20px;animation-delay:.52s;background:#ff2a32;}
  .spark:nth-of-type(5){--dy:-24px;animation-delay:.68s;}
  .spark:nth-of-type(6){--dy:2px;animation-delay:.8s;background:#cbd5e1;box-shadow:0 0 6px 2px rgba(203,213,225,.85);}
  .btn-masuk{
    position:relative;
    z-index:2;
    display:inline-block;
    padding:16px 58px;
    background:linear-gradient(135deg,#ff1e27,#b3000c);
    color:#fff;
    font-size:22px;
    font-weight:900;
    font-style:italic;
    letter-spacing:2px;
    text-transform:uppercase;
    text-decoration:none;
    border:3px solid #fff;
    border-radius:999px;
    box-shadow:0 0 24px rgba(255,30,39,.85), 0 0 44px rgba(153,0,0,.5);
    transition:transform .28s cubic-bezier(.22,1,.36,1), box-shadow .28s cubic-bezier(.22,1,.36,1);
  }
  /* Nitro Thrust: slide right toward the finish, stronger glow */
  .btn-masuk:hover{
    transform:translateX(6px) scale(1.03);
    box-shadow:0 0 38px rgba(255,59,68,.95), 0 0 70px rgba(255,30,39,.75);
  }
  /* Hover: exhaust flame grows and thrusts faster */
  .btn-wrap:hover .exhaust-flame{transform:translateY(-50%) scale(1.18);}
  .btn-wrap:hover .f-outer{animation-duration:.08s;}
  .btn-wrap:hover .f-mid{animation-duration:.06s;}
  .btn-wrap:hover .f-blue{animation-duration:.05s;}
  .btn-wrap:hover .spark{animation-duration:.5s;}
  @keyframes thrustA{
    from{transform:scaleX(.86) scaleY(.94) rotate(.6deg);opacity:.78;}
    to{transform:scaleX(1.04) scaleY(1.06) rotate(-.6deg);opacity:1;}
  }
  @keyframes thrustB{
    from{transform:scaleX(.8) scaleY(.9) rotate(-1deg);}
    to{transform:scaleX(1.1) scaleY(1.08) rotate(1deg);}
  }
  @keyframes thrustC{
    from{transform:scaleX(.72) scaleY(.85);}
    to{transform:scaleX(1.14) scaleY(1.12);}
  }
  @keyframes sparkFly{
    0%{transform:translate(0,0) scale(1);opacity:0;}
    12%{opacity:1;}
    100%{transform:translate(-290px,var(--dy,0px)) scale(.3);opacity:0;}
  }
  @keyframes engineShake{
    0%{transform:scale(1.07) skewX(-4deg) translate(0,0) rotate(0deg);}
    25%{transform:scale(1.07) skewX(-4deg) translate(.6px,-.8px) rotate(.35deg);}
    50%{transform:scale(1.08) skewX(-4deg) translate(-.6px,.6px) rotate(-.35deg);}
    75%{transform:scale(1.07) skewX(-4deg) translate(.8px,.8px) rotate(.2deg);}
    100%{transform:scale(1.07) skewX(-4deg) translate(0,0) rotate(0deg);}
  }
  @media (prefers-reduced-motion:reduce){
    .exhaust-flame .f-layer,.exhaust-flame .spark,.btn-masuk:hover,.landing::before{animation:none;}
  }
  @media (max-width:640px){
    .exhaust-flame{width:46vw;height:64px;}
    .flame-burst{height:110px;}
  }
</style>
</head>
<body>
<?php include 'includes/bg_video.php'; ?>
  <main class="landing">
    <div class="logo-wrap" aria-label="Balap²">
      <!-- Letter B fused with race car silhouette: slanted windshield/roof + low race body -->
      <svg class="car-b" viewBox="0 0 220 150" role="img" aria-label="B shaped race car">
        <defs>
          <linearGradient id="bodyGrad" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0%" stop-color="#ff1e27"/>
            <stop offset="45%" stop-color="#e01320"/>
            <stop offset="100%" stop-color="#990000"/>
          </linearGradient>
          <linearGradient id="glassGrad" x1="0" y1="0" x2="1" y2="0">
            <stop offset="0%" stop-color="#e8eef5"/>
            <stop offset="100%" stop-color="#8ea3b8"/>
          </linearGradient>
        </defs>
        <!-- B stem doubles as slanted windshield / A-pillar -->
        <path d="M42 132 L58 28 L88 28 L72 132 Z" fill="url(#bodyGrad)"/>
        <!-- B upper loop = roof / cockpit canopy -->
        <path d="M58 28 L116 28 C148 28 168 42 168 62 C168 76 158 84 142 88 L72 92 Z" fill="url(#bodyGrad)"/>
        <!-- B lower loop = race car body -->
        <path d="M72 80 L150 80 C184 80 206 94 206 112 C206 126 194 134 172 134 L58 134 Z" fill="url(#bodyGrad)"/>
        <!-- Windshield glass -->
        <path d="M66 36 L104 36 C126 36 140 44 142 56 L70 60 Z" fill="url(#glassGrad)" opacity=".95"/>
        <path d="M74 68 L142 64 C152 71 154 78 150 84 L76 88 Z" fill="url(#glassGrad)" opacity=".55"/>
        <!-- Speed stripes -->
        <path d="M10 70 L46 62 L44 76 L12 84 Z" fill="#cbd5e1"/>
        <path d="M4 92 L48 84 L46 98 L8 106 Z" fill="#ff2a2a"/>
        <!-- Rear spoiler shape -->
        <path d="M24 34 L62 30 L58 44 L22 48 Z" fill="#cbd5e1"/>
        <!-- Wheels -->
        <circle cx="74" cy="128" r="19" fill="#0b0c10" stroke="#e2e8f0" stroke-width="5"/>
        <circle cx="74" cy="128" r="7" fill="#cbd5e1"/>
        <circle cx="172" cy="128" r="19" fill="#0b0c10" stroke="#e2e8f0" stroke-width="5"/>
        <circle cx="172" cy="128" r="7" fill="#cbd5e1"/>
      </svg>
      <div class="logo-text">alap<sup>2</sup></div>
    </div>

    <div class="tagline">Web Game Balap</div>

    <div class="flame-burst" aria-label="NOS flame">
      <div class="btn-wrap">
        <span class="exhaust-flame" aria-hidden="true">
          <svg viewBox="0 0 340 92" preserveAspectRatio="none" aria-hidden="true">
            <defs>
              <linearGradient id="flameOuter" x1="1" y1="0" x2="0" y2="0">
                <stop offset="0%" stop-color="#ff3b44"/>
                <stop offset="45%" stop-color="#ff1e27"/>
                <stop offset="75%" stop-color="#b3000c" stop-opacity=".85"/>
                <stop offset="100%" stop-color="#b3000c" stop-opacity="0"/>
              </linearGradient>
              <linearGradient id="flameMid" x1="1" y1="0" x2="0" y2="0">
                <stop offset="0%" stop-color="#ff2a32"/>
                <stop offset="60%" stop-color="#d90429"/>
                <stop offset="100%" stop-color="#d90429" stop-opacity="0"/>
              </linearGradient>
              <linearGradient id="flameBlue" x1="1" y1="0" x2="0" y2="0">
                <stop offset="0%" stop-color="#ffffff"/>
                <stop offset="35%" stop-color="#e2e8f0"/>
                <stop offset="70%" stop-color="#cbd5e1" stop-opacity=".9"/>
                <stop offset="100%" stop-color="#cbd5e1" stop-opacity="0"/>
              </linearGradient>
              <linearGradient id="flameHot" x1="1" y1="0" x2="0" y2="0">
                <stop offset="0%" stop-color="#ffffff"/>
                <stop offset="100%" stop-color="#ff2a32" stop-opacity="0"/>
              </linearGradient>
            </defs>
            <!-- Outer red-orange tongue, tip pointing left -->
            <path class="f-layer f-outer" d="M338 14 C270 6 225 26 165 18 C115 12 55 26 4 44 C52 58 110 74 162 68 C222 62 272 84 338 78 C322 64 322 30 338 14 Z"/>
            <!-- Mid orange layer -->
            <path class="f-layer f-mid" d="M338 26 C285 20 245 34 195 28 C150 23 95 34 34 45 C88 55 142 66 192 60 C242 54 288 68 338 64 C326 52 326 40 338 26 Z"/>
            <!-- Neon blue-white NOS core at the base -->
            <path class="f-layer f-blue" d="M338 36 C300 32 262 42 215 38 C255 48 262 48 222 54 C268 58 306 58 338 54 C332 48 332 42 338 36 Z"/>
            <!-- White-hot yellow core right at the exhaust -->
            <path class="f-layer f-hot" d="M338 42 C316 38 292 45 262 44 C290 50 300 50 330 50 C334 48 336 46 338 42 Z"/>
          </svg>
          <i class="spark"></i><i class="spark"></i><i class="spark"></i><i class="spark"></i><i class="spark"></i><i class="spark"></i>
        </span>
        <a class="btn-masuk" href="auth.php">Masuk</a>
      </div>
    </div>
  </main>
<script src="assets/js/sound.js"></script>
</body>
</html>
