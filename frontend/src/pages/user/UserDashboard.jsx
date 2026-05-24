import React, { useEffect, useMemo, useState } from 'react';
import { Link } from 'react-router-dom';
import {
  Activity,
  BarChart3,
  CalendarCheck2,
  Clock3,
  GraduationCap,
  IdCard,
  Radio,
  ShieldCheck,
  XCircle,
} from 'lucide-react';
import { API_BASE_URL } from '../../config/api.js';
import UserLayout from './UserLayout.jsx';
import { formatDate, formatTime12, fullStudentName, statusClass } from './userDashboardUtils.js';
import '../../styles/User_Dashboard/UserDashboard.css';

const summaryCards = [
  { key: 'present', label: 'Present', icon: CalendarCheck2, tone: 'green' },
  { key: 'absent', label: 'Absent', icon: XCircle, tone: 'red' },
  { key: 'late', label: 'Late', icon: Clock3, tone: 'amber' },
  { key: 'total', label: 'Total Attendance', icon: Activity, tone: 'blue' },
];

const monthFormatter = new Intl.DateTimeFormat('en-US', { month: 'short', day: 'numeric', timeZone: 'Asia/Manila' });

function getMonthOverview(records) {
  const now = new Date();
  const year = now.getFullYear();
  const month = now.getMonth();
  const daysInMonth = new Date(year, month + 1, 0).getDate();
  const monthKey = `${year}-${String(month + 1).padStart(2, '0')}`;
  const grouped = new Map();

  records
    .filter((record) => String(record.date || '').startsWith(monthKey))
    .forEach((record) => {
      const current = grouped.get(record.date) || { attended: 0, total: 0 };
      current.total += 1;
      if (['present', 'late'].includes(String(record.status || '').toLowerCase())) {
        current.attended += 1;
      }
      grouped.set(record.date, current);
    });

  return Array.from({ length: daysInMonth }, (_, index) => {
    const day = index + 1;
    const date = `${monthKey}-${String(day).padStart(2, '0')}`;
    const row = grouped.get(date);
    return {
      date,
      label: monthFormatter.format(new Date(year, month, day)),
      rate: row?.total ? Math.round((row.attended / row.total) * 100) : 0,
      hasRecord: Boolean(row?.total),
    };
  });
}

export default function UserDashboard() {
  const [records, setRecords] = useState([]);
  const [summary, setSummary] = useState({ present: 0, absent: 0, late: 0, total: 0, rate: 0, by_session: {} });
  const [student, setStudent] = useState({});
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  useEffect(() => {
    let cancelled = false;

    async function loadDashboard() {
      try {
        setLoading(true);
        setError('');
        const response = await fetch(`${API_BASE_URL}/api/user/attendance_records.php`, {
          credentials: 'include',
        });
        const result = await response.json();
        if (!response.ok || !result.success) {
          throw new Error(result.message || 'Could not load dashboard data');
        }
        if (!cancelled) {
          setRecords(result.data.records || []);
          setSummary(result.data.summary || {});
          setStudent(result.data.student || {});
        }
      } catch (loadError) {
        if (!cancelled) setError(loadError.message || 'Unable to reach the server');
      } finally {
        if (!cancelled) setLoading(false);
      }
    }

    loadDashboard();
    return () => {
      cancelled = true;
    };
  }, []);

  const sessionRows = useMemo(() => Object.entries(summary.by_session || {}), [summary.by_session]);
  const recentRecords = records.slice(0, 3);
  const attendanceRate = Number(summary.rate || 0);
  const studentName = fullStudentName(student);
  const monthOverview = useMemo(() => getMonthOverview(records), [records]);
  const chartPoints = monthOverview.map((item, index) => {
    const x = monthOverview.length <= 1 ? 0 : (index / (monthOverview.length - 1)) * 100;
    const y = 100 - Math.max(0, Math.min(100, item.rate));
    return `${x.toFixed(2)},${y.toFixed(2)}`;
  });
  const labeledDays = monthOverview.filter((_, index) => index === 0 || index === 7 || index === 14 || index === 21 || index === 28);
  const latestSession = recentRecords[0]?.session || '-';

  return (
    <UserLayout
      title="Dashboard"
      subtitle="A focused overview of your attendance performance and Recent Attendance Activity."
      showWelcomeStrip={false}
    >
      {error && <div className="user-alert user-alert--error">{error}</div>}

      <section className="student-dashboard-top">
        <article className="student-hero-card">
          <div className="student-hero-copy">
            <span>Welcome back,</span>
            <h2>{studentName}</h2>
            <p>
              {student.program || 'Program not available'} - {student.year_level || 'Year level not set'} - {student.section || 'Section not set'}
            </p>
          </div>
          <div className="student-id-card">
            <span>
              <IdCard size={24} />
            </span>
            <div>
              <small>Student ID</small>
              <strong>{student.school_id || 'Not available'}</strong>
            </div>
          </div>
        </article>

        <article className="student-performance-card">
          <h2>Attendance Performance</h2>
          <div className="student-performance-ring" style={{ '--rate': `${attendanceRate}%` }}>
            <div>
              <strong>{loading ? '-' : `${attendanceRate}%`}</strong>
              <small>Overall Attendance</small>
            </div>
          </div>
          <p>{attendanceRate >= 75 ? 'Great work. Keep it steady.' : 'Keep it up! Every day counts.'}</p>
        </article>
      </section>

      <section className="user-summary-grid" aria-label="Attendance summary cards">
        {summaryCards.map((card) => {
          const Icon = card.icon;
          return (
            <article className={`user-summary-card is-${card.tone}`} key={card.key}>
              <span>
                <Icon size={24} />
              </span>
              <div>
                <strong>{loading ? '-' : Number(summary[card.key] || 0).toLocaleString()}</strong>
                <p>{card.label}</p>
              </div>
            </article>
          );
        })}
      </section>

      <section className="user-dashboard-grid">
        <article className="user-panel user-panel--wide student-overview-panel">
          <div className="user-panel-head">
            <h2>
              <BarChart3 size={19} />
              Attendance Overview
            </h2>
            <select aria-label="Attendance overview range" value="month" onChange={() => {}}>
              <option value="month">This Month</option>
            </select>
          </div>

          <div className="student-line-chart" aria-label="Monthly attendance rate chart">
            <div className="student-chart-grid">
              {[100, 75, 50, 25, 0].map((tick) => (
                <div className="student-chart-row" key={tick}>
                  <span>{tick}%</span>
                  <i />
                </div>
              ))}
              <svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                <line className="student-required-line" x1="0" y1="25" x2="100" y2="25" />
                <polyline className="student-attendance-line" points={chartPoints.join(' ')} />
                {monthOverview.map((item, index) => {
                  const x = monthOverview.length <= 1 ? 0 : (index / (monthOverview.length - 1)) * 100;
                  const y = 100 - Math.max(0, Math.min(100, item.rate));
                  return <circle key={item.date} className={item.hasRecord ? 'has-record' : ''} cx={x} cy={y} r="0.7" />;
                })}
              </svg>
            </div>
            <div className="student-chart-labels">
              {labeledDays.map((item) => (
                <span key={item.date}>{item.label}</span>
              ))}
            </div>
            <div className="student-chart-legend">
              <span><i className="is-user" /> Your Attendance</span>
              <span><i className="is-required" /> Required Attendance (75%)</span>
            </div>
          </div>
        </article>

        <article className="user-panel student-rfid-panel">
          <div className="user-panel-head">
            <h2>
              <Radio size={19} />
              Recent Attendance Activity
            </h2>
            <Link to="/user/attendance-records">View all</Link>
          </div>

          {recentRecords.length ? (
            <div className="user-activity-list">
              {recentRecords.map((record) => (
                <div className="user-activity-item" key={record.id}>
                  <span className={`user-status-dot is-${statusClass(record.status)}`} />
                  <div>
                    <strong>{record.event || 'Attendance event'}</strong>
                    <small>
                      {formatDate(record.date)} - {record.session || '-'} - {formatTime12(record.time_in)}
                    </small>
                  </div>
                  <span className={`user-status-badge is-${statusClass(record.status)}`}>{record.status || '-'}</span>
                </div>
              ))}
            </div>
          ) : (
            <div className="student-rfid-empty">
              <span>
                <Radio size={34} />
              </span>
              <strong>No recent activity</strong>
              <p>Your recent RFID scan records will appear here.</p>
            </div>
          )}
        </article>
      </section>

      <section className="student-dashboard-note">
        <span>
          <ShieldCheck size={22} />
        </span>
        <div>
          <strong>{attendanceRate >= 75 ? 'Good attendance builds great futures!' : 'Every scan helps improve your standing.'}</strong>
          <p>
            {sessionRows.length
              ? `${summary.total || 0} record(s) reviewed. Latest session: ${latestSession}.`
              : 'Stay consistent and achieve your goals.'}
          </p>
        </div>
        <GraduationCap size={42} />
      </section>
    </UserLayout>
  );
}
