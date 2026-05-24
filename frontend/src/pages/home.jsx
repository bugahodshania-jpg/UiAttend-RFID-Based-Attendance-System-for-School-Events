import { useEffect, useMemo, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { Activity, BarChart3, Clock3, CreditCard, LayoutDashboard, Radio, Users } from 'lucide-react';

// Images from src/assets
import heroSectionImage from '../assets/about_image_4.png';
import customLogo from '../assets/UiAttend_logo.png';
import { API_BASE_URL } from '../config/api.js';

import '../styles/Home.css';

// Homepage Component
export default function HomePage() {
  const navigate = useNavigate();
  const [dashboardData, setDashboardData] = useState(null);
  const [selectedSession, setSelectedSession] = useState('Afternoon');
  const [activeMetric, setActiveMetric] = useState('present-male');
  const [activeStatus, setActiveStatus] = useState('present');
  const [activeNav, setActiveNav] = useState('home');
  const sessionOptions = ['Morning', 'Afternoon', 'Evening'];
  const navLinks = [
    { id: 'home', label: 'Home' },
    { id: 'about', label: 'About' },
    { id: 'features', label: 'Features' },
    { id: 'faq', label: 'FAQ' },
  ];

  useEffect(() => {
    let isMounted = true;
    const fetchDashboardData = () => {
      fetch(`${API_BASE_URL}/api/dashboard_stats.php`)
        .then((response) => response.json())
        .then((result) => {
          if (isMounted && result.success) {
            setDashboardData(result.data);
            setSelectedSession((current) => current || result.data?.currentSessionSummary?.session || result.data?.activeSchedule?.session || 'Morning');
          }
        })
        .catch(() => {
          if (isMounted) setDashboardData(null);
        });
    };

    fetchDashboardData();
    const interval = setInterval(fetchDashboardData, 30000);
    return () => {
      isMounted = false;
      clearInterval(interval);
    };
  }, []);

  useEffect(() => {
    const sections = navLinks
      .map((link) => document.getElementById(link.id))
      .filter(Boolean);

    const observer = new IntersectionObserver(
      (entries) => {
        const visible = entries
          .filter((entry) => entry.isIntersecting)
          .sort((a, b) => b.intersectionRatio - a.intersectionRatio)[0];
        if (visible?.target?.id) setActiveNav(visible.target.id);
      },
      { rootMargin: '-35% 0px -55% 0px', threshold: [0.1, 0.35, 0.6] },
    );

    sections.forEach((section) => observer.observe(section));
    return () => observer.disconnect();
  }, []);

  const chartRows = useMemo(() => {
    const selectedSummary = dashboardData?.sessionSummaries?.[selectedSession] || dashboardData?.currentSessionSummary;
    const sessionStatuses = selectedSummary?.statuses;
    const summary = sessionStatuses || dashboardData?.attendanceSummary || {};
    return [
      { key: 'present', label: 'Present', value: Number(summary.present?.total || 0), male: Number(summary.present?.male || 0), female: Number(summary.present?.female || 0) },
      { key: 'late', label: 'Late', value: Number(summary.late?.total || 0), male: Number(summary.late?.male || 0), female: Number(summary.late?.female || 0) },
      { key: 'absent', label: 'Absent', value: Number(summary.absent?.total || 0), male: Number(summary.absent?.male || 0), female: Number(summary.absent?.female || 0) },
    ];
  }, [dashboardData, selectedSession]);
  const genderRows = useMemo(
    () =>
      chartRows.flatMap((row) => [
        { key: `${row.key}-male`, statusKey: row.key, status: row.label, gender: 'Male', value: row.male },
        { key: `${row.key}-female`, statusKey: row.key, status: row.label, gender: 'Female', value: row.female },
      ]),
    [chartRows],
  );
  const genderMax = Math.max(1, ...genderRows.map((row) => row.value));
  const totalStatus = chartRows.reduce((sum, row) => sum + row.value, 0);
  const selectedGender = genderRows.find((row) => row.key === activeMetric) || genderRows[0];
  const selectedStatus = chartRows.find((row) => row.key === activeStatus) || chartRows[0];
  const activeSession = selectedSession || 'Current';
  const presentPercent = totalStatus > 0 ? Math.round((chartRows[0].value / totalStatus) * 100) : 0;

  const pieSlices = chartRows.reduce(
    (items, row) => {
      const percent = totalStatus > 0 ? (row.value / totalStatus) * 100 : 0;
      const previous = items.offset;
      items.rows.push({ ...row, percent, start: previous, end: previous + percent });
      items.offset += percent;
      return items;
    },
    { rows: [], offset: 0 },
  ).rows;
  const pieBackground = totalStatus > 0
    ? `conic-gradient(${pieSlices
        .map((slice) => `var(--chart-${slice.key}) ${slice.start}% ${slice.end}%`)
        .join(', ')})`
    : 'conic-gradient(#e2e8f0 0% 100%)';

  return (
    <>
      {/* Header Section */}
      <header className="app-header">
        <div className="header-container">
          <div className="logo-area">
            <img src={customLogo} alt="UiAttend Logo" className="logo-image" />
            <span className="logo-text">UiAttend</span>
          </div>
          <nav className="header-nav">
            {navLinks.map((link) => (
              <a
                key={link.id}
                href={link.id === 'faq' ? '/faq' : `#${link.id}`}
                className={`nav-link ${activeNav === link.id ? 'active' : ''}`}
                onClick={(e) => {
                  if (link.id === 'faq') return;
                  setActiveNav(link.id);
                }}
              >
                {link.label}
              </a>
            ))}
          </nav>
          <div className="header-buttons">
            <button onClick={() => navigate('/login')} className="btn-login" type="button">
              Login
            </button>
          </div>
        </div>
      </header>

      {/* Hero Section - banner with background image + overlay */}
      <section id="home" className="hero-section" aria-labelledby="hero-heading">
        <div className="hero-banner">
          <div
            className="hero-banner-bg"
            style={{ backgroundImage: `url(${heroSectionImage})` }}
            role="presentation"
            aria-hidden="true"
          />
          <div className="hero-banner-overlay" aria-hidden="true" />
          <div className="hero-banner-content">
            <h1 id="hero-heading" className="hero-title hero-title--banner">
              <span className="hero-title-brand">UiAttend</span>
              <span className="hero-title-white"> </span>
              <br />
              <span className="hero-title-white">Attendance System</span>
            </h1>
            <p className="hero-subtitle hero-subtitle--banner">
            Automated Attendance Recording Platform Just
            enter a school ID to instantly record attendance and update user status in real time.
            </p>
            <div className="hero-buttons hero-buttons--banner">
              <button
                type="button"
                onClick={() => navigate('/login')}
                className="btn-primary btn-primary--hero"
              >
                Get Started
              </button>
              <button type="button" className="btn-secondary btn-secondary--hero" onClick={() => navigate('/faq')}>
                Learn More
              </button>
            </div>
          </div>
        </div>
      </section>

      {/* Features Section */}
      <section id="features" className="features-section">
        <div className="container">
          <div className="section-header">
            <h2>Features</h2>
            <p>Discover the powerful features that make UiAttend the smart choice for attendance management</p>
          </div>

          <div className="features-grid">
            <div className="feature-card">
              <span className="feature-icon-shell"><Radio size={24} /></span>
              <h3>Instant Attendance Recording</h3>
              <p>
              Attendance is recorded instantly by entering a school ID. The system automatically retrieves user details and updates attendance records in real time.              </p>
            </div>

            <div className="feature-card">
              <span className="feature-icon-shell"><CreditCard size={24} /></span>
              <h3>School ID Verification</h3>
              <p>
              Users simply enter their school ID to verify identity. The system automatically logs attendance and records status accurately.
              </p>
            </div>

            <div className="feature-card">
              <span className="feature-icon-shell"><LayoutDashboard size={24} /></span>
              <h3>Personalized Dashboard</h3>
              <p>
                Each user has access to a personalized dashboard where they can view their attendance records,
                summaries, and activity logs in real time.
              </p>
            </div>
          </div>
        </div>
      </section>

      {/* Dashboard Preview Section */}
      <section id="about" className="dashboard-section">
        <div className="container">
          <div className="dashboard-preview">
            <div className="dashboard-info">
              <h2>Smart Dashboard</h2>
              <p>Access your school ID-based attendance records and personalized dashboard for real-time monitoring.</p>

              <div className="dashboard-stats">
                <div className="stat-item">
                  <span className="stat-value">98%</span>
                  <span className="stat-label">Accuracy</span>
                </div>
                <div className="stat-item">
                  <span className="stat-value">2.2s</span>
                  <span className="stat-label">Entry Time</span>
                </div>
                <div className="stat-item">
                  <span className="stat-value">24/7</span>
                  <span className="stat-label">Monitoring</span>
                </div>
              </div>

              <button onClick={() => navigate('/login')} className="btn-dashboard" type="button">
                View Dashboard →
              </button>
            </div>

            <div className="dashboard-mockup">
              <div className="mockup-card">
                <div className="mockup-header">
                  <div>
                    <span>Attendance Overview</span>
                    <small>{activeSession} session • {dashboardData?.serverDate || 'Today'}</small>
                  </div>
                  <BarChart3 size={18} />
                </div>
                <div className="homepage-session-switcher" aria-label="Select attendance session">
                  {sessionOptions.map((session) => (
                    <button
                      key={session}
                      type="button"
                      className={selectedSession === session ? 'is-active' : ''}
                      onClick={() => {
                        setSelectedSession(session);
                        setActiveMetric('present-male');
                        setActiveStatus('present');
                      }}
                    >
                      {session}
                    </button>
                  ))}
                </div>

                <div className="mockup-stats">
                  <div className="mockup-stat">
                    <span>Total Students</span>
                    <strong>{dashboardData?.totalStudents || 0}</strong>
                  </div>
                  <div className="mockup-stat">
                    <span>Present + Late</span>
                    <strong>{chartRows[0].value + chartRows[1].value}</strong>
                  </div>
                  <div className="mockup-stat">
                    <span>Absent</span>
                    <strong>{chartRows[2].value}</strong>
                  </div>
                </div>

                <div className="attendance-overview-panel" aria-label="Database attendance overview">
                  <div className="gender-bar-chart">
                    <div className="chart-mini-head">
                      <strong>Status by Gender</strong>
                      <span>{selectedGender.status} {selectedGender.gender}: {selectedGender.value}</span>
                    </div>
                    <div className="gender-bars">
                      {chartRows.map((status) => (
                        <div className="gender-bar-cluster" key={status.key}>
                          {[
                            { key: `${status.key}-male`, gender: 'Male', value: status.male },
                            { key: `${status.key}-female`, gender: 'Female', value: status.female },
                          ].map((row) => (
                          <button
                            key={row.key}
                            type="button"
                            className={`gender-chart-bar is-${row.gender.toLowerCase()} is-${status.key} ${activeMetric === row.key ? 'is-active' : ''}`}
                              style={{ height: `${Math.max(12, (row.value / genderMax) * 100)}%` }}
                              onMouseEnter={() => setActiveMetric(row.key)}
                              onFocus={() => setActiveMetric(row.key)}
                            aria-label={`${status.label} ${row.gender}: ${row.value}`}
                            title={`${status.label} ${row.gender}: ${row.value}`}
                          >
                              <span>{row.value}</span>
                            </button>
                          ))}
                          <small>{status.label}</small>
                        </div>
                      ))}
                    </div>
                    <div className="gender-chart-legend" aria-label="Sex legend">
                      <span><i className="gender-dot gender-dot--male" /> Male</span>
                      <span><i className="gender-dot gender-dot--female" /> Female</span>
                    </div>
                  </div>

                  <div className="status-pie-chart">
                    <div className="chart-mini-head">
                      <strong>Status Distribution</strong>
                      <span>{selectedStatus.label}: {selectedStatus.value}</span>
                    </div>
                    <div className="pie-chart-wrap">
                      <div className="pie-chart" style={{ background: pieBackground }}>
                        {pieSlices.map((slice, index) => (
                          <button
                            key={slice.key}
                            type="button"
                            className={`pie-hit-area pie-hit-area--${index + 1} ${activeStatus === slice.key ? 'is-active' : ''}`}
                            onMouseEnter={() => setActiveStatus(slice.key)}
                            onFocus={() => setActiveStatus(slice.key)}
                            aria-label={`${slice.label}: ${slice.value}`}
                            title={`${slice.label}: ${slice.value}`}
                          />
                        ))}
                        <span>{presentPercent}%</span>
                      </div>
                      <div className="pie-legend">
                        {chartRows.map((row) => (
                          <button
                            key={row.key}
                            type="button"
                            className={`pie-legend-item ${activeStatus === row.key ? 'is-active' : ''}`}
                            onMouseEnter={() => setActiveStatus(row.key)}
                            onFocus={() => setActiveStatus(row.key)}
                          >
                            <i className={`status-dot is-${row.key}`} />
                            {row.label}
                          </button>
                        ))}
                      </div>
                    </div>
                    <div className="mockup-chart-tooltip">
                      <strong>{selectedStatus.label}: {selectedStatus.value}</strong>
                      <span>Male {selectedStatus.male} | Female {selectedStatus.female}</span>
                      <span>{totalStatus} scans in this session</span>
                    </div>
                  </div>
                </div>

                <div className="mockup-footer">
                  <span><Activity size={14} /> Today</span>
                  <span><Users size={14} /> {dashboardData?.totalStudents || 0} students</span>
                  <span><Clock3 size={14} /> Live</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* Footer Section - Light Version */}
      <footer id="contact" className="app-footer-light">
        <div className="footer-container">
          <div className="footer-columns">
            <div className="footer-col-light">
              <div className="footer-logo-area">
                <img src={customLogo} alt="UiAttend Logo" className="footer-logo-image" />
                <h4>UiAttend</h4>
              </div>
              <p>Fast and reliable attendance recording using school ID input.</p>
              <div className="social-links-light">
                <a href="#">
                  <ion-icon name="logo-facebook"></ion-icon>
                </a>
                <a href="#">
                  <ion-icon name="logo-instagram"></ion-icon>
                </a>
              </div>
            </div>

            <div className="footer-col-light">
              <h4>Product</h4>
              <ul>
                <li>
                  <a href="#">Features</a>
                </li>
                <li>
                  <a href="#">How it works</a>
                </li>
              </ul>
            </div>

            <div className="footer-col-light">
              <h4>Company</h4>
              <ul>
                <li>
                  <a href="#">About Us</a>
                </li>
              </ul>
            </div>

            <div className="footer-col-light">
              <h4>Support</h4>
              <ul>
                <li>
                  <a href="/faq">FAQ</a>
                </li>
              </ul>
            </div>
          </div>

          <div className="footer-bottom-light">
            <p>&copy; 2025 UiAttend. All rights reserved.</p>
          </div>
        </div>
      </footer>
    </>
  );
}
