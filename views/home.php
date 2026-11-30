<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (isset($_SESSION['auth_user_id'])) {
    $sessionRole = $_SESSION['auth_role'] ?? 'User';
    if ($sessionRole === 'SuperAdmin') {
        header('Location: ./SuperAdmin/SuperAdminDashboard.php');
    } elseif ($sessionRole === 'Admin') {
        header('Location: ./Admin/AdminDashboard.php');
    } else {
        header('Location: ./User/UserDashboard.php');
    }
    exit();
}
$vs = isset($_GET['viewsource']) ? '?viewsource=1' : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>UiAttend</title>
  <link rel="stylesheet" href="../css/home.css?v=2.10">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>

  <header class="navbar">
    <div class="nav-container">
      <a href="home.php" class="nav-logo">
        <img src="../images/system_logo.png" alt="UiAttend" class="nav-logo-img">
        <div class="nav-logo-text">
          <h1>UiAttend</h1>
          <span>Attendance that works for you.</span>
        </div>
      </a>
      <nav class="nav-menu">
        <a href="#home" class="nav-item active" aria-current="true">Home</a>
        <a href="#features" class="nav-item">Features</a>
        <a href="#how-it-works" class="nav-item">How it works</a>
      </nav>
      <div class="nav-actions">
        <a href="login.php" class="btn-signin">Sign In</a>
        <a href="register.php" class="btn-getstarted">Get Started</a>
      </div>
      <button class="menu-toggle" aria-label="Toggle menu" aria-expanded="false">
        <span></span><span></span><span></span>
      </button>
    </div>
  </header>

  <section class="hero" id="home">
    <div class="hero-bg-shape shape-1"></div>
    <div class="hero-bg-shape shape-2"></div>
    <div class="hero-container">
      <div class="hero-left">
        <h2 class="hero-heading">
          Tap your ID.<br>You're <span class="gradient-text">marked present.</span>
        </h2>
        <p class="hero-description">
          UiAttend records event attendance with one RFID card tap. Each scan is sorted as On Time, Late, or Absent from the event schedule, and students and organization admins see it right away.
        </p>
        <div class="hero-buttons">
          <a href="register.php" class="btn-primary">
            Get Started <span class="arrow">&rarr;</span>
          </a>
          <a href="#how-it-works" class="btn-secondary">
            See how it works <span class="arrow">&rarr;</span>
          </a>
        </div>
        <ul class="hero-points">
          <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>One tap per student, no sign-in sheets</li>
          <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>Status set by the event's Start, Late, and Absent times</li>
          <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>Records students can check from their own account</li>
        </ul>
      </div>
      <div class="hero-right">
        <div class="scan-demo" aria-label="Example of UiAttend recording RFID scans at a school event" role="img">
          <div class="scanner">
            <div class="scanner-top">
              <span class="scanner-brand"><img src="../images/system_logo.png" alt=""> UiAttend Terminal</span>
              <span class="scanner-online"><span class="live-dot"></span>Online</span>
            </div>
            <div class="scanner-event">
              <span class="scanner-label">Now recording</span>
              <strong>General Assembly</strong>
              <span class="scanner-meta">Morning · Sign in · 7:30 – 8:30 AM</span>
            </div>
            <div class="scanner-tap">
              <div class="tap-rings" aria-hidden="true"><span></span><span></span><span></span></div>
              <div class="tap-card" aria-hidden="true">
                <span class="tap-card-chip"></span>
                <span class="tap-card-line"></span>
                <span class="tap-card-line short"></span>
              </div>
              <p class="tap-text" id="demo-tap-text">Tap your ID card</p>
            </div>
            <div class="scanner-result" id="demo-result">
              <span class="result-badge" id="demo-result-badge">On Time</span>
              <span class="result-name" id="demo-result-name">Juan Dela Cruz</span>
            </div>
          </div>

          <div class="scan-feed">
            <div class="feed-head">
              <div>
                <strong>Live scans</strong>
                <span>General Assembly</span>
              </div>
              <span class="feed-live"><span class="live-dot"></span>LIVE</span>
            </div>
            <div class="feed-stats">
              <div><b id="demo-ontime">112</b><span>On Time</span></div>
              <div><b id="demo-late">14</b><span>Late</span></div>
              <div><b id="demo-total">126</b><span>Scanned</span></div>
            </div>
            <ul class="feed-list" id="demo-feed">
              <li><span class="feed-avatar">MS</span><span class="feed-who"><b>Maria Santos</b><small>BSIT · 3rd year</small></span><span class="feed-when">7:41 AM</span><span class="pill pill-ontime">On Time</span></li>
              <li><span class="feed-avatar">RJ</span><span class="feed-who"><b>Ryan Jimenez</b><small>BSCE · 2nd year</small></span><span class="feed-when">7:40 AM</span><span class="pill pill-ontime">On Time</span></li>
              <li><span class="feed-avatar">AL</span><span class="feed-who"><b>Ana Lopez</b><small>BSEd · 1st year</small></span><span class="feed-when">7:39 AM</span><span class="pill pill-ontime">On Time</span></li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section class="features" id="features">
    <div class="features-container">
      <div class="section-header">
        <span class="section-label">FEATURES</span>
        <h3 class="section-title">Everything you need for attendance</h3>
        <div class="title-underline"></div>
      </div>
      <div class="features-grid">
        <div class="feature-card">
          <div class="feature-icon icon-green">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
              <circle cx="9" cy="7" r="4"></circle>
              <path d="M22 11h-6"></path>
              <path d="M19 8v6"></path>
            </svg>
          </div>
          <div class="feature-content">
            <h4>Easy Attendance</h4>
            <p>Take attendance in seconds using multiple methods with just a few clicks.</p>
          </div>
        </div>
        <div class="feature-card">
          <div class="feature-icon icon-blue">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <line x1="18" y1="20" x2="18" y2="10"></line>
              <line x1="12" y1="20" x2="12" y2="4"></line>
              <line x1="6" y1="20" x2="6" y2="14"></line>
            </svg>
          </div>
          <div class="feature-content">
            <h4>Real-time Tracking</h4>
            <p>Monitor attendance in real-time and reduce errors with automated recording.</p>
          </div>
        </div>
        <div class="feature-card">
          <div class="feature-icon icon-navy">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
              <polyline points="14 2 14 8 20 8"></polyline>
              <line x1="16" y1="13" x2="8" y2="13"></line>
              <line x1="16" y1="17" x2="8" y2="17"></line>
              <polyline points="10 9 9 9 8 9"></polyline>
            </svg>
          </div>
          <div class="feature-content">
            <h4>Smart Reports</h4>
            <p>Generate reports and analytics to make data-driven decisions instantly.</p>
          </div>
        </div>
        <div class="feature-card">
          <div class="feature-icon icon-teal">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
            </svg>
          </div>
          <div class="feature-content">
            <h4>Secure &amp; Reliable</h4>
            <p>Your data is protected with secure storage and reliable backup.</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section class="how-it-works" id="how-it-works">
    <div class="how-container">
      <div class="section-header">
        <span class="section-label">HOW IT WORKS</span>
        <h3 class="section-title">From event setup to student records</h3>
        <div class="title-underline"></div>
        <p class="how-lead">UiAttend follows one clear path: configure the schedule, scan school IDs, record status from those times, then let students review their own attendance.</p>
      </div>

      <div class="how-flow" aria-label="How UiAttend records attendance">
        <article class="how-step">
          <span class="how-step-num">01</span>
          <div class="how-art" aria-hidden="true">
            <svg viewBox="0 0 280 180" fill="none" xmlns="http://www.w3.org/2000/svg">
              <rect x="8" y="18" width="264" height="148" rx="18" fill="#eff6ff"/>
              <rect x="28" y="34" width="168" height="116" rx="10" fill="#fff" stroke="#dbeafe" stroke-width="1.5"/>
              <rect x="28" y="34" width="168" height="22" rx="10" fill="#2563eb"/>
              <circle cx="42" cy="45" r="3" fill="#fecaca"/>
              <circle cx="52" cy="45" r="3" fill="#fde68a"/>
              <circle cx="62" cy="45" r="3" fill="#bbf7d0"/>
              <rect x="40" y="66" width="72" height="8" rx="4" fill="#cbd5e1"/>
              <rect x="40" y="82" width="144" height="10" rx="5" fill="#e2e8f0"/>
              <rect x="40" y="100" width="44" height="22" rx="6" fill="#eff6ff" stroke="#93c5fd"/>
              <text x="47" y="115" font-size="8" font-family="Inter, sans-serif" fill="#2563eb" font-weight="700">1:00</text>
              <rect x="90" y="100" width="44" height="22" rx="6" fill="#fff7ed" stroke="#fdba74"/>
              <text x="95" y="115" font-size="8" font-family="Inter, sans-serif" fill="#c2410c" font-weight="700">1:15</text>
              <rect x="140" y="100" width="44" height="22" rx="6" fill="#fef2f2" stroke="#fca5a5"/>
              <text x="145" y="115" font-size="8" font-family="Inter, sans-serif" fill="#b91c1c" font-weight="700">1:30</text>
              <text x="40" y="140" font-size="8" font-family="Inter, sans-serif" fill="#64748b">Start · Late · Absent</text>
              <circle cx="228" cy="86" r="28" fill="#dbeafe"/>
              <circle cx="228" cy="76" r="10" fill="#2563eb"/>
              <path d="M208 112c4-14 12-20 20-20s16 6 20 20" fill="#2563eb"/>
              <rect x="214" y="118" width="28" height="18" rx="4" fill="#10b981"/>
              <path d="M221 127l4 4 10-9" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
          </div>
          <h4>Admin sets the event</h4>
          <p>Create the schedule with date, session, and Start, Late, and Absent times.</p>
        </article>

        <span class="how-connector" aria-hidden="true">
          <svg viewBox="0 0 48 24" fill="none"><path d="M2 12h38" stroke="#94a3b8" stroke-width="2" stroke-linecap="round" stroke-dasharray="4 5"/><path d="M34 5l12 7-12 7" fill="#94a3b8"/></svg>
        </span>

        <article class="how-step">
          <span class="how-step-num">02</span>
          <div class="how-art" aria-hidden="true">
            <svg viewBox="0 0 280 180" fill="none" xmlns="http://www.w3.org/2000/svg">
              <rect x="8" y="18" width="264" height="148" rx="18" fill="#ecfdf5"/>
              <rect x="36" y="42" width="92" height="100" rx="10" fill="#fff" stroke="#a7f3d0" stroke-width="1.5"/>
              <rect x="48" y="54" width="68" height="44" rx="6" fill="#d1fae5"/>
              <circle cx="82" cy="72" r="12" fill="#10b981"/>
              <path d="M70 96c4-8 8-12 12-12s8 4 12 12" fill="#10b981"/>
              <rect x="52" y="108" width="56" height="8" rx="4" fill="#bbf7d0"/>
              <rect x="58" y="122" width="44" height="6" rx="3" fill="#e2e8f0"/>
              <text x="58" y="132" font-size="7" font-family="Inter, sans-serif" fill="#0f172a" font-weight="700">2026-0003</text>
              <rect x="148" y="50" width="96" height="84" rx="12" fill="#0f172a"/>
              <rect x="158" y="60" width="76" height="48" rx="6" fill="#022c22"/>
              <circle cx="196" cy="84" r="16" fill="none" stroke="#34d399" stroke-width="3"/>
              <circle cx="196" cy="84" r="8" fill="#10b981" class="how-scan-pulse"/>
              <rect x="170" y="116" width="52" height="8" rx="4" fill="#334155"/>
              <path d="M128 92h18" stroke="#10b981" stroke-width="2.5" stroke-linecap="round"/>
              <path d="M138 84l10 8-10 8" fill="#10b981"/>
            </svg>
          </div>
          <h4>Students scan school IDs</h4>
          <p>On live attendance, tap or type a school ID or RFID to sign in or out.</p>
        </article>

        <span class="how-connector" aria-hidden="true">
          <svg viewBox="0 0 48 24" fill="none"><path d="M2 12h38" stroke="#94a3b8" stroke-width="2" stroke-linecap="round" stroke-dasharray="4 5"/><path d="M34 5l12 7-12 7" fill="#94a3b8"/></svg>
        </span>

        <article class="how-step">
          <span class="how-step-num">03</span>
          <div class="how-art" aria-hidden="true">
            <svg viewBox="0 0 280 180" fill="none" xmlns="http://www.w3.org/2000/svg">
              <rect x="8" y="18" width="264" height="148" rx="18" fill="#f0fdfa"/>
              <circle cx="96" cy="96" r="52" fill="#fff" stroke="#99f6e4" stroke-width="3"/>
              <circle cx="96" cy="96" r="4" fill="#0d9488"/>
              <line x1="96" y1="96" x2="96" y2="58" stroke="#0f172a" stroke-width="3" stroke-linecap="round"/>
              <line x1="96" y1="96" x2="128" y2="96" stroke="#0d9488" stroke-width="3" stroke-linecap="round"/>
              <text x="90" y="42" font-size="8" font-family="Inter, sans-serif" fill="#64748b">12</text>
              <text x="140" y="100" font-size="8" font-family="Inter, sans-serif" fill="#64748b">3</text>
              <text x="92" y="156" font-size="8" font-family="Inter, sans-serif" fill="#64748b">6</text>
              <rect x="164" y="48" width="88" height="28" rx="14" fill="#dcfce7"/>
              <text x="180" y="66" font-size="10" font-family="Inter, sans-serif" fill="#15803d" font-weight="700">On Time</text>
              <rect x="164" y="84" width="88" height="28" rx="14" fill="#fef3c7"/>
              <text x="192" y="102" font-size="10" font-family="Inter, sans-serif" fill="#b45309" font-weight="700">Late</text>
              <rect x="164" y="120" width="88" height="28" rx="14" fill="#fee2e2"/>
              <text x="186" y="138" font-size="10" font-family="Inter, sans-serif" fill="#b91c1c" font-weight="700">Absent</text>
            </svg>
          </div>
          <h4>Status follows the clock</h4>
          <p>Each punch is On Time, Late, or Absent from that event’s configured times.</p>
        </article>

        <span class="how-connector" aria-hidden="true">
          <svg viewBox="0 0 48 24" fill="none"><path d="M2 12h38" stroke="#94a3b8" stroke-width="2" stroke-linecap="round" stroke-dasharray="4 5"/><path d="M34 5l12 7-12 7" fill="#94a3b8"/></svg>
        </span>

        <article class="how-step">
          <span class="how-step-num">04</span>
          <div class="how-art" aria-hidden="true">
            <svg viewBox="0 0 280 180" fill="none" xmlns="http://www.w3.org/2000/svg">
              <rect x="8" y="18" width="264" height="148" rx="18" fill="#eef3f9"/>
              <rect x="70" y="32" width="140" height="116" rx="16" fill="#fff" stroke="#dbeafe" stroke-width="1.5"/>
              <rect x="82" y="44" width="116" height="18" rx="9" fill="#0f2a4a"/>
              <circle cx="96" cy="53" r="5" fill="#eef3f9"/>
              <rect x="108" y="48" width="64" height="6" rx="3" fill="#93c5fd"/>
              <rect x="86" y="74" width="108" height="10" rx="5" fill="#e2e8f0"/>
              <rect x="86" y="92" width="70" height="8" rx="4" fill="#93c5fd"/>
              <rect x="162" y="90" width="32" height="12" rx="6" fill="#dcfce7"/>
              <rect x="86" y="110" width="70" height="8" rx="4" fill="#dbeafe"/>
              <rect x="162" y="108" width="32" height="12" rx="6" fill="#dcfce7"/>
              <circle cx="48" cy="118" r="22" fill="#dbeafe"/>
              <circle cx="48" cy="110" r="8" fill="#0b1f38"/>
              <path d="M32 138c4-12 10-16 16-16s12 4 16 16" fill="#0b1f38"/>
              <path d="M54 86c8-6 18-8 28-6" stroke="#0f2a4a" stroke-width="2" stroke-linecap="round"/>
              <path d="M74 74l10 8-4 10" fill="none" stroke="#0f2a4a" stroke-width="2" stroke-linecap="round"/>
            </svg>
          </div>
          <h4>Students view records</h4>
          <p>Students open their attendance history anytime to see sign-in, sign-out, and status.</p>
        </article>
      </div>
    </div>
  </section>

  <section class="stats">
    <div class="stats-container">
      <div class="stats-left">
        <h3>Built for school events at Caraga State University – Cabadbaran Campus</h3>
        <p>The RFID reader at the venue sends every tap straight to the records that admins and students see.</p>
      </div>
      <div class="stats-right">
        <div class="stat-item">
          <div class="stat-icon icon-blue-bg">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="2" y="5" width="20" height="14" rx="2"></rect>
              <line x1="2" y1="10" x2="22" y2="10"></line>
              <line x1="6" y1="15" x2="10" y2="15"></line>
            </svg>
          </div>
          <div>
            <span class="stat-value">1 tap</span>
            <span class="stat-label">RFID check-in per student</span>
          </div>
        </div>
        <div class="stat-item">
          <div class="stat-icon icon-green-bg">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="10"></circle>
              <polyline points="12 6 12 12 16 14"></polyline>
            </svg>
          </div>
          <div>
            <span class="stat-value">3 statuses</span>
            <span class="stat-label">On Time, Late, Absent</span>
          </div>
        </div>
        <div class="stat-item">
          <div class="stat-icon icon-teal-bg">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
              <circle cx="9" cy="7" r="4"></circle>
              <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
              <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
            </svg>
          </div>
          <div>
            <span class="stat-value">3 roles</span>
            <span class="stat-label">Super Admin, Admin, Student</span>
          </div>
        </div>
      </div>
    </div>
  </section>

  <footer class="footer">
    <div class="footer-container">
      <div class="footer-brand">
        <div class="footer-logo">
          <img src="../images/system_logo.png" alt="UiAttend" class="footer-logo-img">
          <div>
            <h4>UiAttend</h4>
            <span>Attendance that works for you.</span>
          </div>
        </div>
      </div>
      <div class="footer-copy">
        &copy; <?php echo date('Y'); ?> UiAttend. All Rights Reserved.
      </div>
    </div>
  </footer>

  <script>
  // Header menu: underline follows the section in view; phone menu toggle.
  (function () {
    var navbar = document.querySelector('.navbar');
    var links = Array.prototype.slice.call(document.querySelectorAll('.nav-menu .nav-item[href^="#"]'));
    var toggle = document.querySelector('.menu-toggle');

    function setActive(hash) {
      links.forEach(function (a) {
        var on = a.getAttribute('href') === hash;
        a.classList.toggle('active', on);
        if (on) a.setAttribute('aria-current', 'true'); else a.removeAttribute('aria-current');
      });
    }

    // Sections that exist on this page, in page order.
    var targets = links.map(function (a) {
      var id = a.getAttribute('href').slice(1);
      return id ? document.getElementById(id) : null;
    }).filter(Boolean);

    var lock = 0; // after a click, let the smooth scroll finish before scroll-spy takes over
    links.forEach(function (a) {
      a.addEventListener('click', function () {
        if (a.getAttribute('href').length > 1 && document.getElementById(a.getAttribute('href').slice(1))) {
          setActive(a.getAttribute('href'));
          lock = Date.now() + 900;
        }
        if (navbar) { navbar.classList.remove('nav-open'); }
        if (toggle) { toggle.setAttribute('aria-expanded', 'false'); }
      });
    });

    function spy() {
      if (Date.now() < lock || !targets.length) return;
      var line = (navbar ? navbar.offsetHeight : 0) + 120;
      var current = targets[0];
      targets.forEach(function (el) {
        if (el.getBoundingClientRect().top <= line) current = el;
      });
      // At the very bottom of the page, the last section is the one being read.
      if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 2) current = targets[targets.length - 1];
      setActive('#' + current.id);
    }
    var ticking = false;
    window.addEventListener('scroll', function () {
      if (ticking) return;
      ticking = true;
      window.requestAnimationFrame(function () { ticking = false; spy(); });
    }, { passive: true });
    spy();

    if (toggle && navbar) {
      toggle.addEventListener('click', function () {
        var open = navbar.classList.toggle('nav-open');
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
    }
  })();

  // Hero demo: sample (made-up) students tapping in, in step with the card animation.
  (function () {
    var feed = document.getElementById('demo-feed');
    if (!feed || (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches)) return;
    var people = [
      ['Juan Dela Cruz', 'BSIT · 2nd year', 'On Time'],
      ['Kristine Bautista', 'BSEd · 3rd year', 'On Time'],
      ['Mark Villanueva', 'BSCE · 1st year', 'Late'],
      ['Angela Reyes', 'BSIT · 4th year', 'On Time'],
      ['Paolo Garcia', 'BSBA · 2nd year', 'On Time'],
      ['Liza Mendoza', 'BSEd · 1st year', 'Late'],
      ['Carlo Navarro', 'BSIT · 3rd year', 'On Time']
    ];
    var result = document.getElementById('demo-result');
    var resultBadge = document.getElementById('demo-result-badge');
    var resultName = document.getElementById('demo-result-name');
    var onTimeEl = document.getElementById('demo-ontime');
    var lateEl = document.getElementById('demo-late');
    var totalEl = document.getElementById('demo-total');
    var i = 0, minute = 42;

    function initials(name) {
      return name.split(' ').filter(Boolean).map(function (p) { return p[0]; }).slice(0, 2).join('').toUpperCase();
    }
    function add(text, tag, cls) {
      var el = document.createElement(tag);
      if (cls) el.className = cls;
      el.textContent = text;
      return el;
    }
    function scan() {
      var p = people[i++ % people.length];
      var late = p[2] === 'Late';
      var time = (minute < 60 ? '7:' + (minute < 10 ? '0' : '') + minute : '8:' + ('0' + (minute - 60)).slice(-2)) + ' AM';
      minute = minute >= 75 ? 42 : minute + 1;

      result.classList.toggle('is-late', late);
      resultBadge.textContent = p[2];
      resultName.textContent = p[0];

      var li = document.createElement('li');
      li.className = 'is-new';
      li.appendChild(add(initials(p[0]), 'span', 'feed-avatar'));
      var who = add('', 'span', 'feed-who');
      who.appendChild(add(p[0], 'b'));
      who.appendChild(add(p[1], 'small'));
      li.appendChild(who);
      li.appendChild(add(time, 'span', 'feed-when'));
      li.appendChild(add(p[2], 'span', 'pill ' + (late ? 'pill-late' : 'pill-ontime')));
      feed.insertBefore(li, feed.firstChild);
      while (feed.children.length > 3) feed.removeChild(feed.lastChild);
      setTimeout(function () { li.classList.remove('is-new'); }, 1800);

      var counter = late ? lateEl : onTimeEl;
      counter.textContent = parseInt(counter.textContent, 10) + 1;
      totalEl.textContent = parseInt(totalEl.textContent, 10) + 1;
    }
    // The card reaches the reader about 1.1s into each 2.4s tap animation.
    setTimeout(function () { scan(); setInterval(scan, 2400); }, 1100);
  })();
  </script>
  <script src="../javascript/routing.js"></script>
</body>
</html>
