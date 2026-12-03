<?php require 'auth.php'; ?>
<!DOCTYPE html>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dink &amp; Bow | Pickleball Courts and Open Play</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,700&family=Poppins:wght@400;500;600;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
  :root { --berry:#8f3d5c; --rose:#d98aa4; --pink:#f4c6d3; --blush:#fdf1f4; --sage:#a9bfa5; --sage-deep:#5f7a5c; --ink:#3d2a32; --white:#fff; --muted:#7a5563; }
  * { box-sizing:border-box; margin:0; padding:0; }
  html { scroll-behavior:smooth; }
  body { font-family:'Poppins',sans-serif; color:var(--ink); background:var(--white); line-height:1.65; overflow-x:hidden; }
  h1,h2,h3 { font-family:'Playfair Display',serif; color:var(--berry); line-height:1.15; }
  a { color:inherit; text-decoration:none; }
  ul { list-style:none; }
  :focus-visible { outline:3px solid var(--sage-deep); outline-offset:3px; }
  .wrap { max-width:1160px; margin:0 auto; padding:0 28px; }
  .eyebrow { font-size:.72rem; font-weight:600; letter-spacing:.18em; text-transform:uppercase; color:var(--sage-deep); margin-bottom:10px; }

  /* HEADER */
  header { position:sticky; top:0; z-index:20; background:rgba(143,61,92,.88); backdrop-filter:blur(8px); }
  header .wrap { display:flex; align-items:center; justify-content:space-between; min-height:64px; gap:16px; flex-wrap:wrap; }
  .logo { font-family:'Playfair Display',serif; font-weight:700; font-size:1.5rem; color:var(--white); }
  .logo i { color:var(--pink); margin-right:8px; }
  nav ul { display:flex; gap:28px; align-items:center; }
  nav a { color:var(--blush); font-size:.88rem; font-weight:500; }
  nav a:hover { color:var(--white); text-decoration:underline; text-underline-offset:6px; }
  .pill { display:inline-flex; align-items:center; gap:8px; padding:8px 22px; border-radius:999px; font-weight:600; font-size:.85rem; border:2px solid var(--white); color:var(--white); transition:background .2s,color .2s; }
  .pill:hover { background:var(--white); color:var(--berry); }
  .pill.fill { background:var(--white); color:var(--berry); }
  .pill.fill:hover { background:var(--pink); border-color:var(--pink); }

  /* HERO */
  /* To use a real photo: add  --hero-img: url('court.jpg');  inside .hero below */
  .hero { position:relative; min-height:calc(100vh - 64px); min-height:calc(100svh - 64px); color:var(--white); overflow:hidden; display:flex; flex-direction:column; justify-content:space-between;
    background:
      linear-gradient(180deg, rgba(143,61,92,.15), rgba(143,61,92,.55)),
      var(--hero-img, none),
      linear-gradient(135deg, var(--rose) 0%, var(--berry) 100%); background-size:cover; background-position:center; }
  .hero::before { /* faint court lines */
    content:""; position:absolute; inset:0; opacity:.22; pointer-events:none;
    background:
      linear-gradient(var(--white),var(--white)) 50% 62% / 100% 3px no-repeat,
      linear-gradient(var(--white),var(--white)) 50% 100% / 3px 38% no-repeat,
      linear-gradient(var(--white),var(--white)) 50% 30% / 3px 32% no-repeat,
      linear-gradient(var(--white),var(--white)) 50% 30% / 100% 3px no-repeat; }
  .hero-top { position:relative; z-index:2; padding-top:48px; max-width:420px; }
  .hero-top h1 { color:var(--white); font-size:clamp(1.5rem,3vw,2.2rem); margin-bottom:10px; }
  .hero-top p { font-size:.95rem; opacity:.9; max-width:34ch; }
  /* OPTIONAL: transparent PNG of a player, sits IN FRONT of the big letters.  <img class="hero-person" src="player.png" alt="">  */
  .hero-person { position:absolute; z-index:3; right:8%; bottom:0; height:92%; width:auto; pointer-events:none; }
  .word { position:relative; z-index:1; font-family:'Poppins',sans-serif; font-weight:800; line-height:.8; letter-spacing:-.05em; text-align:center; white-space:nowrap;
    font-size:clamp(3.4rem,17.5vw,17rem); margin:0 -2vw; color:var(--white); user-select:none; }
  .word span { color:var(--pink); }
  .hero-cards { position:relative; z-index:4; display:flex; gap:14px; padding-bottom:36px; flex-wrap:wrap; }
  .glass { display:flex; justify-content:space-between; align-items:flex-end; gap:30px; min-width:200px; padding:14px 18px; border-radius:14px; background:rgba(255,255,255,.18); border:1px solid rgba(255,255,255,.35); backdrop-filter:blur(6px); font-size:.88rem; font-weight:500; line-height:1.3; transition:background .2s; }
  .glass:hover { background:rgba(255,255,255,.3); }

  /* SECTIONS */
  section { padding:84px 0; }
  .two { display:grid; grid-template-columns:1fr 1fr; gap:56px; align-items:center; }
  h2.big { font-size:clamp(1.8rem,3.4vw,2.6rem); margin-bottom:16px; }
  .lead { color:var(--muted); max-width:52ch; }
  .photo { min-height:260px; border-radius:6px; position:relative; overflow:hidden; background:linear-gradient(135deg,var(--sage),#c9d9c5); }
  .photo::after { content:""; position:absolute; inset:18% 12%; border:3px solid rgba(255,255,255,.85); border-radius:4px; background:linear-gradient(var(--white),var(--white)) center / 2px 100% no-repeat; }
  .photo.pink { background:linear-gradient(135deg,var(--pink),#fbe3ea); }
  .photo.berry { background:linear-gradient(135deg,var(--rose),var(--berry)); }

  .stats { padding:0 0 84px; }
  .stats .wrap { display:grid; grid-template-columns:repeat(4,1fr); }
  .stat { padding:4px 24px; border-left:1px solid var(--pink); }
  .stat:first-child { border-left:none; padding-left:0; }
  .stat b { display:block; font:700 2rem 'Playfair Display',serif; color:var(--ink); }
  .stat span { font-size:.85rem; color:var(--muted); }

  .head-row { display:flex; justify-content:space-between; align-items:flex-end; gap:30px; flex-wrap:wrap; margin-bottom:32px; }
  .head-row p { max-width:40ch; color:var(--muted); font-size:.92rem; }
  .programs { display:grid; grid-template-columns:repeat(3,1fr); gap:16px; }
  .program { position:relative; height:240px; border-radius:6px; overflow:hidden; display:flex; align-items:flex-end; padding:16px; color:var(--white); font-weight:600; transition:transform .25s; }
  .program:hover { transform:translateY(-4px); }
  .program.a { background:linear-gradient(160deg,var(--sage-deep),var(--sage)); }
  .program.b { background:linear-gradient(160deg,var(--rose),var(--berry)); }
  .program.c { background:linear-gradient(160deg,#c98aa0,var(--sage-deep)); }
  .program i { position:absolute; top:16px; right:18px; font-size:2.2rem; opacity:.8; }

  .soft { background:var(--blush); }
  .courts { display:grid; grid-template-columns:repeat(3,1fr); gap:24px; }
  .court { background:var(--white); border-radius:20px; overflow:hidden; box-shadow:0 4px 18px rgba(143,61,92,.1); display:flex; flex-direction:column; }
  .court .photo { min-height:170px; border-radius:0; }
  .court-body { padding:22px 24px 26px; flex:1; }
  .tags { display:flex; gap:8px; margin-bottom:8px; flex-wrap:wrap; }
  .tag { font-size:.74rem; font-weight:600; padding:2px 10px; border-radius:6px; color:var(--white); background:var(--berry); }
  .tag.alt { background:var(--sage-deep); }
  .court h3 { font-size:1.35rem; margin-bottom:4px; }
  .court p { font-size:.9rem; color:var(--muted); }
  .court li { font-size:.88rem; padding-left:18px; position:relative; margin-top:3px; }
  .court li::before { content:""; position:absolute; left:2px; top:.7em; width:6px; height:6px; border-radius:50%; background:var(--rose); }
  .court details { margin-top:16px; }
  .btn { display:inline-flex; align-items:center; gap:8px; padding:8px 20px; border-radius:999px; font:600 .86rem 'Poppins',sans-serif; background:var(--berry); color:var(--white); border:2px solid var(--berry); cursor:pointer; transition:background .2s; }
  .btn:hover { background:var(--ink); border-color:var(--ink); }
  .btn.outline { background:transparent; color:var(--berry); }
  .btn.outline:hover { background:var(--pink); }
  summary { list-style:none; } summary::-webkit-details-marker { display:none; }
  .steps { margin-top:12px; padding:14px 18px; background:var(--blush); border-radius:12px; font-size:.88rem; }
  .steps ol { padding-left:18px; }

  .session { display:grid; grid-template-columns:76px 1fr auto auto; gap:22px; align-items:center; padding:18px 0; border-bottom:1px solid var(--pink); }
  .session:first-of-type { border-top:1px solid var(--pink); }
  .date { background:var(--pink); border-radius:16px; text-align:center; padding:8px 0; font-family:'Playfair Display',serif; color:var(--berry); line-height:1.1; }
  .date b { display:block; font-size:1.5rem; }
  .session h3 { font-size:1.15rem; }
  .session .meta { font-size:.85rem; color:var(--muted); }
  .slots { font-weight:600; font-size:.88rem; color:var(--sage-deep); white-space:nowrap; }
  .slots.full { color:var(--rose); }

  .cta { background:var(--berry); color:var(--blush); text-align:center; padding:84px 0 40px; }
  .cta h2 { color:var(--white); font-size:clamp(1.8rem,3.6vw,2.8rem); margin-bottom:10px; }
  .cta .pill { margin:22px 6px 0; }
  .socials { display:flex; justify-content:center; gap:14px; margin:48px 0 18px; }
  .socials a { width:46px; height:46px; border-radius:50%; background:var(--white); color:var(--berry); display:grid; place-items:center; transition:transform .2s; }
  .socials a:hover { transform:translateY(-3px); }
  .cta small { opacity:.8; }

  /* LET'S GET STARTED + BOOKING */
  #booking { scroll-margin-top:64px; }
  .start { margin-left:auto; align-self:flex-end; display:inline-flex; align-items:center; gap:12px; padding:16px 34px; border-radius:999px; background:var(--white); color:var(--berry); font-weight:700; font-size:1rem; box-shadow:0 10px 24px rgba(61,42,50,.25); transition:transform .2s, background .2s; }
  .start:hover { background:var(--pink); transform:translateY(-3px); }
  .start i { animation:bob 1.6s ease-in-out infinite; }
  @keyframes bob { 0%,100% { transform:translateY(0); } 50% { transform:translateY(4px); } }
  .card { background:var(--white); border-radius:22px; box-shadow:0 4px 18px rgba(143,61,92,.1); padding:32px; margin-bottom:24px; }
  .bstep-head { display:flex; align-items:center; gap:12px; margin-bottom:16px; }
  .bstep-head b { width:34px; height:34px; border-radius:50%; background:var(--berry); color:var(--white); display:grid; place-items:center; font-size:.95rem; flex:none; }
  .bstep-head h3 { font-size:1.45rem; }
  label.f, .f { display:block; font-size:.8rem; font-weight:600; color:var(--berry); margin-bottom:4px; }
  #booking input[type=text], #booking select { width:100%; padding:11px 14px; border-radius:12px; border:2px solid var(--pink); background:var(--blush); font:inherit; color:var(--ink); }
  #booking input:focus, #booking select:focus { border-color:var(--sage-deep); outline:none; }
  .field { margin-bottom:16px; }
  .search-row { display:grid; grid-template-columns:2fr 1.2fr auto; gap:14px; align-items:end; }
  .venues { display:grid; grid-template-columns:repeat(3,1fr); gap:14px; margin-top:18px; }
  #booking input[type=radio] { position:absolute; opacity:0; pointer-events:none; }
  .venue label { display:block; padding:16px; border-radius:16px; border:2px solid var(--pink); background:var(--white); cursor:pointer; height:100%; }
  .venue h4 { font:600 1.02rem 'Poppins',sans-serif; color:var(--ink); } .venue p { font-size:.84rem; color:var(--muted); }
  .venue input:checked + label { border-color:var(--berry); background:var(--blush); box-shadow:0 0 0 3px var(--pink); }
  #booking input:focus-visible + label { outline:3px solid var(--sage-deep); outline-offset:2px; }
  .picker { display:grid; grid-template-columns:1.1fr 1fr; gap:28px; }
  .cal-head { display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; } .cal-head h4 { font:700 1.2rem 'Playfair Display',serif; color:var(--berry); } .cal-head span { color:var(--rose); }
  .cal { display:grid; grid-template-columns:repeat(7,1fr); gap:6px; text-align:center; }
  .cal .dow { font-size:.72rem; font-weight:600; color:var(--sage-deep); text-transform:uppercase; padding-bottom:4px; }
  .cal label { display:block; padding:9px 0; border-radius:12px; font-size:.9rem; font-weight:500; cursor:pointer; background:var(--blush); transition:background .15s; }
  .cal label:hover { background:var(--pink); }
  .cal input:checked + label { background:var(--berry); color:var(--white); }
  .cal input:disabled + label { background:transparent; color:#c2aab3; text-decoration:line-through; cursor:not-allowed; }
  .legend { display:flex; gap:16px; flex-wrap:wrap; margin-top:12px; font-size:.78rem; color:var(--muted); }
  .legend i { display:inline-block; width:12px; height:12px; border-radius:4px; vertical-align:-1px; margin-right:5px; }
  .slot-grid { display:grid; grid-template-columns:repeat(2,1fr); gap:10px; }
  .slot-grid label { padding:9px 14px; border-radius:999px; border:2px solid var(--pink); background:var(--blush); font-weight:600; font-size:.86rem; cursor:pointer; text-align:center; }
  .slot-grid input:checked + label { background:var(--berry); border-color:var(--berry); color:var(--white); }
  .slot-grid input:disabled + label { opacity:.4; text-decoration:line-through; cursor:not-allowed; }
  .small { font-size:.85rem; color:var(--muted); }
  .summary { display:grid; grid-template-columns:1fr auto; gap:24px; align-items:center; }
  .summary dl { display:grid; grid-template-columns:auto 1fr; gap:6px 18px; font-size:.92rem; } .summary dt { color:var(--muted); } .summary dd { font-weight:600; }
  .confirm { text-align:center; border:2px dashed var(--sage-deep); background:#f3f8f1; box-shadow:none; }
  .confirm .check { width:64px; height:64px; margin:0 auto 10px; border-radius:50%; background:var(--sage-deep); color:var(--white); display:grid; place-items:center; font-size:1.8rem; }
  .confirm h3 { font-size:1.6rem; } .confirm p { font-size:.9rem; color:var(--muted); }
  .confirm .actions { display:flex; gap:10px; justify-content:center; margin-top:16px; flex-wrap:wrap; }
  @media (max-width:900px) { .picker,.summary,.venues,.search-row { grid-template-columns:1fr; } .start { margin:0 auto; } }
  @media (prefers-reduced-motion:reduce) { .start i { animation:none; } }

  /* SCROLL REVEAL (progressive enhancement) */
  @supports (animation-timeline: view()) {
    .reveal { animation:rise linear both; animation-timeline:view(); animation-range:entry 0% entry 35%; }
    @keyframes rise { from { opacity:0; transform:translateY(36px); } to { opacity:1; transform:none; } }
  }

  @media (max-width:900px) {
    .two,.programs,.courts { grid-template-columns:1fr; }
    .stats .wrap { grid-template-columns:1fr 1fr; gap:24px 0; }
    .stat:nth-child(3) { border-left:none; padding-left:0; }
    .session { grid-template-columns:70px 1fr; }
    .session .slots,.session .btn { grid-column:2; justify-self:start; }
    nav ul { gap:16px; } nav li:nth-child(-n+5) { display:none; }
    .hero-person { right:0; height:70%; }
  }
  @media (prefers-reduced-motion:reduce) { * { transition:none !important; animation:none !important; } html { scroll-behavior:auto; } }
</style>
</head>
<body>

<header>
  <div class="wrap">
    <a class="logo" href="#top"><i class="fa-solid fa-ribbon"></i>Dink &amp; Bow</a>
    <nav aria-label="Main">
    <ul>
      <li><a href="#top">Home</a></li>
     <li><a href="#courts">Courts</a></li>
     <li><a href="booking.php">Book</a></li>
     <li><a href="open_play.php">Open Play</a></li>
     <li><a href="#about">About</a></li>
  <!--  if (isset($_SESSION[?user_id?])):-->
     <li><a href="??= $_SESSION[?role?] === ?manager? ? ?manager.php? : ?dashboard.php? ??">Dashboard</a></li>
      <li><a class="pill fill" href="logout.php">Logout</a></li>
  <!--  else:-->
      <li><a href="login.php">Login</a></li>
      <li><a class="pill fill" href="register.php">Join the Club</a></li>
  <!--  endif;-->
    </ul>
    </nav>
  </div>
</header>

<main id="top">
  <!-- ================= HERO ================= -->
  <div class="hero">
    <div class="wrap hero-top">
      <h1>Where Every Dink Becomes a Game.</h1>
      <p>A pickleball hub for booking courts, joining Open Play, and finding your people.</p>
    </div>

    <!-- <img class="hero-person" src="player.png" alt=""> -->
    <div class="word" aria-hidden="true">DINK<span>&amp;</span>BOW</div>

    <div class="wrap hero-cards">
      <a class="glass" href="#courts"><span>Book a<br>Court</span><i class="fa-solid fa-arrow-right"></i></a>
      <a class="glass" href="#open-play"><span>Join<br>Open Play</span><i class="fa-solid fa-arrow-right"></i></a>
      <a class="start" href="#booking">Let&rsquo;s Get Started <i class="fa-solid fa-arrow-down"></i></a>
    </div>
  </div>

  <!-- ================= ABOUT ================= -->
  <section id="about">
    <div class="wrap two reveal">
      <div>
        <p class="eyebrow">Our Philosophy</p>
        <h2 class="big">Built Around the Rally. Made for Every Player.</h2>
        <p class="lead">Dink &amp; Bow brings players and venues together. Players discover nearby courts, reserve a time slot, or join a public Open Play game. Venue managers list courts, set schedules, and keep every booking in one place.</p>
      </div>
      <div class="photo" role="img" aria-label="Pickleball court illustration"></div>
    </div>
  </section>

  <div class="stats">
    <div class="wrap reveal">
      <div class="stat"><b>3+</b><span>Partner Venues</span></div>
      <div class="stat"><b>9+</b><span>Courts to Book</span></div>
      <div class="stat"><b>20+</b><span>Open Play Sessions Weekly</span></div>
      <div class="stat"><b>100%</b><span>Easy Online Booking</span></div>
    </div>
  </div>

  <!-- ================= PROGRAMS ================= -->
  <section style="padding-top:0">
    <div class="wrap">
      <div class="head-row reveal">
        <div><p class="eyebrow">Ways to Play</p><h2 class="big" style="margin:0">Find Your Game.<br>Book Your Spot.</h2></div>
        <p>Rent a private court, join a social game, or pick a session that fits your skill level.</p>
      </div>
      <div class="programs reveal">
        <a class="program a" href="#courts"><i class="fa-solid fa-calendar-check"></i>Court Rentals</a>
        <a class="program b" href="#open-play"><i class="fa-solid fa-people-group"></i>Open Play</a>
        <a class="program c" href="#courts"><i class="fa-solid fa-seedling"></i>Beginner to Advanced</a>
      </div>
    </div>
  </section>

  <!-- ================= FEATURED COURTS ================= -->
  <section class="soft" id="courts">
    <div class="wrap">
      <div class="head-row reveal">
        <div><p class="eyebrow">Featured Courts</p><h2 class="big" style="margin:0">Pick a Venue.<br>Reserve a Slot.</h2></div>
        <p>Choose a date, see the open time slots, and confirm your booking.</p>
      </div>
      <div class="courts reveal">
        <article class="court">
          <div class="photo"></div>
          <div class="court-body">
            <div class="tags"><span class="tag">1 hr slots</span><span class="tag alt">Outdoor</span></div>
            <h3>Sweet Spot Courts</h3><p>Dasmariñas</p>
            <ul><li>4 courts, 6:00 AM to 10:00 PM</li><li>₱350 per hour</li><li>Paddle rental</li></ul>
            <details><summary class="btn"><i class="fa-solid fa-calendar-days"></i> Show Available Slots</summary>
              <div class="steps"><ol><li>Choose a date.</li><li>Pick an open time slot.</li><li>Confirm your booking.</li></ol></div></details>
          </div>
        </article>
        <article class="court">
          <div class="photo pink"></div>
          <div class="court-body">
            <div class="tags"><span class="tag">1 hr slots</span><span class="tag alt">Indoor</span></div>
            <h3>Ribbon Pickle Club</h3><p>Imus</p>
            <ul><li>2 courts, 8:00 AM to 11:00 PM</li><li>₱450 per hour</li><li>Locker room and shower</li></ul>
            <details><summary class="btn"><i class="fa-solid fa-calendar-days"></i> Show Available Slots</summary>
              <div class="steps"><ol><li>Choose a date.</li><li>Pick an open time slot.</li><li>Confirm your booking.</li></ol></div></details>
          </div>
        </article>
        <article class="court">
          <div class="photo berry"></div>
          <div class="court-body">
            <div class="tags"><span class="tag">1 hr slots</span><span class="tag alt">Covered</span></div>
            <h3>Garden Dink Arena</h3><p>Tagaytay</p>
            <ul><li>3 courts, 7:00 AM to 9:00 PM</li><li>₱400 per hour</li><li>Free parking</li></ul>
            <details><summary class="btn"><i class="fa-solid fa-calendar-days"></i> Show Available Slots</summary>
              <div class="steps"><ol><li>Choose a date.</li><li>Pick an open time slot.</li><li>Confirm your booking.</li></ol></div></details>
          </div>
        </article>
      </div>
    </div>
  </section>

  <!-- ================= OPEN PLAY ================= -->
  <section id="open-play">
    <div class="wrap">
      <div class="head-row reveal">
        <div><p class="eyebrow">Open Play</p><h2 class="big" style="margin:0">Upcoming Games.<br>Save Your Slot.</h2></div>
        <p>See how many slots are left and who is already registered.</p>
      </div>
      <div class="reveal">
        <div class="session"><div class="date"><b>06</b>Dec</div><div><h3>Beginner Social Rally</h3><p class="meta">Sweet Spot Courts, 4:00 PM</p></div><span class="slots">3 of 8 slots left</span><a class="btn outline" href="#">Join</a></div>
        <div class="session"><div class="date"><b>07</b>Dec</div><div><h3>Doubles Night</h3><p class="meta">Ribbon Pickle Club, 7:00 PM</p></div><span class="slots">5 of 12 slots left</span><a class="btn outline" href="#">Join</a></div>
        <div class="session"><div class="date"><b>09</b>Dec</div><div><h3>Morning Dink Session</h3><p class="meta">Garden Dink Arena, 7:30 AM</p></div><span class="slots full">Full</span><a class="btn outline" href="#">Waitlist</a></div>
      </div>
    </div>
  </section>

  <!-- ================= BOOKING ================= -->
  <section class="soft" id="booking">
    <div class="wrap">
      <div class="head-row reveal">
        <div><p class="eyebrow">Court Rental</p><h2 class="big" style="margin:0">Let&rsquo;s Get Started.<br>Book a Court.</h2></div>
        <p>Find a venue, pick a date and time, then confirm your booking.</p>
      </div>

      <div class="card">
        <div class="bstep-head"><b>1</b><h3>Find a venue</h3></div>
        <form class="search-row" onsubmit="return false">
          <div><label class="f" for="sq">Court or venue name</label><input id="sq" type="text" placeholder="Search by name"></div>
          <div><label class="f" for="sl">Location</label><select id="sl"><option>All locations</option><option>Dasmari&ntilde;as</option><option>Imus</option><option>Tagaytay</option></select></div>
          <button class="btn" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
        </form>
        <div class="venues" role="radiogroup" aria-label="Venues">
          <div class="venue"><input type="radio" name="bkvenue" id="bv1" checked><label for="bv1"><h4>Sweet Spot Courts</h4><p>Dasmari&ntilde;as &middot; Outdoor</p><p><b>&#8369;350</b> per hour</p></label></div>
          <div class="venue"><input type="radio" name="bkvenue" id="bv2"><label for="bv2"><h4>Ribbon Pickle Club</h4><p>Imus &middot; Indoor</p><p><b>&#8369;450</b> per hour</p></label></div>
          <div class="venue"><input type="radio" name="bkvenue" id="bv3"><label for="bv3"><h4>Garden Dink Arena</h4><p>Tagaytay &middot; Covered</p><p><b>&#8369;400</b> per hour</p></label></div>
        </div>
      </div>

      <div class="card">
        <div class="bstep-head"><b>2</b><h3>Pick a date, court, and time</h3></div>
        <div class="picker">
          <div>
            <div class="cal-head"><h4>December 2026</h4><span><i class="fa-solid fa-chevron-left"></i> &nbsp; <i class="fa-solid fa-chevron-right"></i></span></div>
            <div class="cal">
              <div class="dow">Sun</div><div class="dow">Mon</div><div class="dow">Tue</div><div class="dow">Wed</div><div class="dow">Thu</div><div class="dow">Fri</div><div class="dow">Sat</div>
              <span></span><span></span>
              <div><input type="radio" name="bkday" id="bd1"><label for="bd1">1</label></div>
              <div><input type="radio" name="bkday" id="bd2"><label for="bd2">2</label></div>
              <div><input type="radio" name="bkday" id="bd3"><label for="bd3">3</label></div>
              <div><input type="radio" name="bkday" id="bd4"><label for="bd4">4</label></div>
              <div><input type="radio" name="bkday" id="bd5" checked><label for="bd5">5</label></div>
              <div><input type="radio" name="bkday" id="bd6"><label for="bd6">6</label></div>
              <div><input type="radio" name="bkday" id="bd7"><label for="bd7">7</label></div>
              <div><input type="radio" name="bkday" id="bd8"><label for="bd8">8</label></div>
              <div><input type="radio" name="bkday" id="bd9"><label for="bd9">9</label></div>
              <div><input type="radio" name="bkday" id="bd10" disabled><label for="bd10">10</label></div>
              <div><input type="radio" name="bkday" id="bd11"><label for="bd11">11</label></div>
              <div><input type="radio" name="bkday" id="bd12"><label for="bd12">12</label></div>
              <div><input type="radio" name="bkday" id="bd13"><label for="bd13">13</label></div>
              <div><input type="radio" name="bkday" id="bd14"><label for="bd14">14</label></div>
              <div><input type="radio" name="bkday" id="bd15"><label for="bd15">15</label></div>
              <div><input type="radio" name="bkday" id="bd16"><label for="bd16">16</label></div>
              <div><input type="radio" name="bkday" id="bd17"><label for="bd17">17</label></div>
              <div><input type="radio" name="bkday" id="bd18"><label for="bd18">18</label></div>
              <div><input type="radio" name="bkday" id="bd19"><label for="bd19">19</label></div>
              <div><input type="radio" name="bkday" id="bd20"><label for="bd20">20</label></div>
              <div><input type="radio" name="bkday" id="bd21"><label for="bd21">21</label></div>
              <div><input type="radio" name="bkday" id="bd22"><label for="bd22">22</label></div>
              <div><input type="radio" name="bkday" id="bd23"><label for="bd23">23</label></div>
              <div><input type="radio" name="bkday" id="bd24"><label for="bd24">24</label></div>
              <div><input type="radio" name="bkday" id="bd25" disabled><label for="bd25">25</label></div>
              <div><input type="radio" name="bkday" id="bd26"><label for="bd26">26</label></div>
              <div><input type="radio" name="bkday" id="bd27"><label for="bd27">27</label></div>
              <div><input type="radio" name="bkday" id="bd28"><label for="bd28">28</label></div>
              <div><input type="radio" name="bkday" id="bd29"><label for="bd29">29</label></div>
              <div><input type="radio" name="bkday" id="bd30"><label for="bd30">30</label></div>
              <div><input type="radio" name="bkday" id="bd31"><label for="bd31">31</label></div>
            </div>
            <div class="legend"><span><i style="background:var(--berry)"></i>Selected</span><span><i style="background:var(--blush);border:1px solid var(--pink)"></i>Available</span><span><i style="background:#e8dde1"></i>Blocked by venue</span></div>
          </div>
          <div>
            <div class="field"><label class="f" for="ct">Court</label><select id="ct"><option>Court 1</option><option selected>Court 2</option><option>Court 3</option><option>Court 4</option></select></div>
            <span class="f" style="margin-bottom:8px">Available time slots</span>
            <div class="slot-grid">
              <div><input type="radio" name="bkslot" id="bs1" disabled><label for="bs1">6:00 AM</label></div>
              <div><input type="radio" name="bkslot" id="bs2"><label for="bs2">7:00 AM</label></div>
              <div><input type="radio" name="bkslot" id="bs3"><label for="bs3">8:00 AM</label></div>
              <div><input type="radio" name="bkslot" id="bs4" disabled><label for="bs4">9:00 AM</label></div>
              <div><input type="radio" name="bkslot" id="bs5"><label for="bs5">4:00 PM</label></div>
              <div><input type="radio" name="bkslot" id="bs6" checked><label for="bs6">5:00 PM</label></div>
              <div><input type="radio" name="bkslot" id="bs7"><label for="bs7">6:00 PM</label></div>
              <div><input type="radio" name="bkslot" id="bs8" disabled><label for="bs8">7:00 PM</label></div>
            </div>
            <p class="small" style="margin-top:10px">Crossed-out times are already booked.</p>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="bstep-head"><b>3</b><h3>Review and confirm</h3></div>
        <div class="summary">
          <dl><dt>Venue</dt><dd>Sweet Spot Courts</dd><dt>Court</dt><dd>Court 2</dd><dt>Date</dt><dd>Saturday, December 5, 2026</dd><dt>Time</dt><dd>5:00 PM to 6:00 PM</dd><dt>Total</dt><dd>&#8369;350.00</dd></dl>
          <button class="btn" type="button"><i class="fa-solid fa-check"></i> Confirm booking</button>
        </div>
      </div>

      <div class="card confirm" aria-label="Sample confirmation">
        <div class="check"><i class="fa-solid fa-check"></i></div>
        <h3>Booking confirmed!</h3>
        <p>Reference no. <b>DB-20261205-021</b> &middot; Sweet Spot Courts, Court 2 &middot; Dec 5, 5:00 PM</p>
        <div class="actions"><a class="btn" href="#">View in my dashboard</a><a class="btn outline" href="#top">Back to home</a></div>
      </div>
    </div>
  </section>

  <!-- ================= VENUE MANAGERS ================= -->
  <section>
    <div class="wrap two reveal">
      <div class="photo berry" role="img" aria-label="Venue illustration"></div>
      <div>
        <p class="eyebrow">For Venue Managers</p>
        <h2 class="big">A Complete Court Management Experience.</h2>
        <p class="lead">Create and edit Open Play sessions, block out hours for maintenance or holidays, and manage court rentals from one dashboard.</p>
        <a class="btn" href="#" style="margin-top:20px">Register Your Venue</a>
      </div>
    </div>
  </section>
</main>

<footer class="cta">
  <div class="wrap">
    <h2>Ready to Play?</h2>
    <p>Create your account and book your first game today.</p>
    <a class="pill fill" href="#">Register</a><a class="pill" href="#">Login</a>
    <div class="socials">
      <a href="#" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
      <a href="#" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
      <a href="#" aria-label="TikTok"><i class="fa-brands fa-tiktok"></i></a>
      <a href="#" aria-label="Email"><i class="fa-solid fa-envelope"></i></a>
    </div>
    <small>&copy; 2026 Dink &amp; Bow. All rights reserved.</small>
  </div>
</footer>

</body>
</html>
