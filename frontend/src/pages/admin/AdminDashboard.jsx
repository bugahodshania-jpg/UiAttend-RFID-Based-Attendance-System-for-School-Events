import React, { useState, useEffect, useCallback, useMemo } from 'react';
import { Link } from 'react-router-dom';
import Sidebar from '../../components/Sidebar';
import Header from '../../components/Navbar';
import { Users, Calendar, UserCheck, RefreshCw, AlertCircle, Filter, Search, X, Download, ChevronUp, ChevronDown, ChevronRight, Clock } from 'lucide-react';
import { API_BASE_URL } from '../../config/api.js';
import usePersistedSidebar from '../../hooks/usePersistedSidebar.js';
import '../../styles/Admin_Dashboard/AdminDashboard.css';

function formatTime12(isoTime) {
  if (!isoTime) return '—';
  const s = String(isoTime).slice(0, 8);
  const m = s.match(/^(\d{1,2}):(\d{2})/);
  if (!m) return s;
  let h = parseInt(m[1], 10);
  const min = m[2];
  const ap = h >= 12 ? 'PM' : 'AM';
  h = h % 12;
  if (h === 0) h = 12;
  return `${h}:${min} ${ap}`;
}

function getStatusBadgeClass(value) {
  return String(value || '').toLowerCase().replace(/\s+/g, '-');
}

function formatAttendees(value) {
  const raw = String(value || 'ALL').trim();
  if (!raw || raw.toUpperCase() === 'ALL') return 'ALL Students';
  return raw;
}

function formatEventWithAttendees(event, attendees) {
  return `${event || 'Active event'} (${formatAttendees(attendees)})`;
}

const PAGE_SIZE = 5;
const emptyValue = '-';
const filterOptions = {
  status: ['Present', 'Late', 'Absent'],
  session: ['Morning', 'Afternoon', 'Evening'],
  statusOut: ['Timed Out', 'No Timeout', 'Early Out'],
};

const defaultSessionSummary = {
  session: null,
  total: 0,
  statuses: {
    present: { male: 0, female: 0, total: 0, percent: 0 },
    late: { male: 0, female: 0, total: 0, percent: 0 },
    absent: { male: 0, female: 0, total: 0, percent: 0 },
  },
  timeout: {
    timedOut: 0,
    notTimedOut: 0,
    inCount: 0,
    outCount: 0,
    total: 0,
    timedOutPercent: 0,
    notTimedOutPercent: 0,
  },
};

function getYearSection(record) {
  return record.year_level && record.section ? `${record.year_level} - ${record.section}` : emptyValue;
}

function normalize(value) {
  return String(value || '').trim().toLowerCase();
}

function csvEscape(value) {
  const text = value == null || value === '' ? emptyValue : String(value);
  return `"${text.replace(/"/g, '""')}"`;
}

function getScanSortValue(record, includeDate = false) {
  const time = record.time_out || record.time_in || '00:00:00';
  return includeDate ? `${record.date || ''} ${time}` : time;
}

function SortButton({ label, column, sort, onSort }) {
  const isActive = sort.key === column;
  const Icon = isActive && sort.direction === 'asc' ? ChevronUp : ChevronDown;

  return (
    <button type="button" className={`table-sort-btn ${isActive ? 'is-active' : ''}`} onClick={() => onSort(column)}>
      <span>{label}</span>
      {isActive && <Icon size={14} aria-hidden="true" />}
    </button>
  );
}

export default function AdminDashboard() {
  const { sidebarOpen, toggleSidebar } = usePersistedSidebar();
  const [stats, setStats] = useState([
    { title: 'Expected Attendees', value: '—', icon: Users, change: '—', color: 'blue' },
    { title: 'Present + Late Today', value: '—', icon: UserCheck, change: '—', color: 'green' },
    { title: 'Absent Today', value: '—', icon: Calendar, change: '—', color: 'red' },
  ]);
  const [loading, setLoading] = useState(true);
  const [loadError, setLoadError] = useState(null);
  const [attendanceRecords, setAttendanceRecords] = useState([]);
  const [tableSearch, setTableSearch] = useState('');
  const [tableFilters, setTableFilters] = useState({ status: 'all', session: 'all', statusOut: 'all', event: 'all' });
  const [tableSort, setTableSort] = useState({ key: 'scan', direction: 'desc' });
  const [currentPage, setCurrentPage] = useState(1);
  const [activeSchedule, setActiveSchedule] = useState(null);
  const [serverMeta, setServerMeta] = useState({ date: '', time: '', timezone: 'Asia/Manila' });
  const [currentTime, setCurrentTime] = useState(new Date());
  const [selectedSession, setSelectedSession] = useState('');
  const [sessionSummaries, setSessionSummaries] = useState({});
  const [attendanceSummary, setAttendanceSummary] = useState({
    present: { male: 0, female: 0, total: 0, male_percent: 0, female_percent: 0, total_percent: 0 },
    late: { male: 0, female: 0, total: 0, male_percent: 0, female_percent: 0, total_percent: 0 },
    absent: { male: 0, female: 0, total: 0, male_percent: 0, female_percent: 0, total_percent: 0 },
  });
  const [currentSessionSummary, setCurrentSessionSummary] = useState(defaultSessionSummary);

  const formatDelta = (n) => {
    if (n === null || n === undefined || Number.isNaN(n)) return '0%';
    const v = Number(n);
    const sign = v > 0 ? '+' : '';
    return `${sign}${v}%`;
  };

  const fetchDashboardStats = useCallback(async () => {
    try {
      setLoadError(null);
      setLoading(true);
      const response = await fetch(`${API_BASE_URL}/api/dashboard_stats.php`);
      if (!response.ok) {
        throw new Error(`Server returned ${response.status}`);
      }
      const result = await response.json();

      if (result.success) {
        const d = result.data;
        const currentSession = d.currentSessionAttendance || {};
        const sessionLabel = currentSession.session ? `${currentSession.session} session` : 'Current session';
        setActiveSchedule(d.activeSchedule || null);
        setAttendanceRecords(d.todayAttendanceRecords || []);
        setAttendanceSummary(
          d.attendanceSummary || {
            present: { male: 0, female: 0, total: 0, male_percent: 0, female_percent: 0, total_percent: 0 },
            late: { male: 0, female: 0, total: 0, male_percent: 0, female_percent: 0, total_percent: 0 },
            absent: { male: 0, female: 0, total: 0, male_percent: 0, female_percent: 0, total_percent: 0 },
          },
        );
        setCurrentSessionSummary(d.currentSessionSummary || defaultSessionSummary);
        setSessionSummaries(d.sessionSummaries || {});
        setSelectedSession((current) => {
          if (current && d.sessionSummaries?.[current]) return current;
          return d.currentSessionSummary?.session || currentSession.session || 'Morning';
        });
        setServerMeta({
          date: d.serverDate || '',
          time: d.serverTime || '',
          timezone: d.serverTimezone || 'Asia/Manila',
        });

        setStats([
          {
            title: 'Expected Attendees',
            value: Number(d.expectedAttendees ?? d.totalStudents ?? 0).toLocaleString(),
            icon: Users,
            change: d.activeSchedule
              ? `${formatAttendees(d.activeSchedule.attendees)} scope`
              : `${Number(d.totalStudents ?? 0).toLocaleString()} total students`,
            color: 'blue',
          },
          {
            title: 'Present + Late Today',
            value: Number(currentSession.presentPlusLate ?? d.presentToday ?? 0).toLocaleString(),
            icon: UserCheck,
            change: `${Number(currentSession.attendanceRate ?? d.attendanceRate ?? 0).toFixed(1)}% • ${currentSession.present || 0} present + ${currentSession.late || 0} late`,
            color: 'green',
          },
          {
            title: 'Absent Today',
            value: Number(currentSession.absent ?? d.absentToday ?? 0).toLocaleString(),
            icon: Calendar,
            change: sessionLabel,
            color: 'red',
          },
        ]);
      } else {
        setLoadError(result.message || 'Could not load statistics');
      }
    } catch (error) {
      console.error('Error fetching dashboard stats:', error);
      setLoadError('Cannot reach the server. Check that PHP is running and VITE_API_BASE_URL is correct.');
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    fetchDashboardStats();
    const interval = setInterval(fetchDashboardStats, 30000);
    return () => clearInterval(interval);
  }, [fetchDashboardStats]);

  useEffect(() => {
    const timer = setInterval(() => {
      setCurrentTime(new Date());
    }, 1000);
    return () => clearInterval(timer);
  }, []);

  const sched = activeSchedule;
  const summaryRows = [
    { key: 'present', label: 'Present', colorClass: 'is-present' },
    { key: 'late', label: 'Late', colorClass: 'is-late' },
    { key: 'absent', label: 'Absent', colorClass: 'is-absent' },
  ];
  const sessionOptions = useMemo(() => {
    const knownSessions = filterOptions.session;
    const returnedSessions = Object.keys(sessionSummaries || {});
    return Array.from(new Set([...knownSessions, ...returnedSessions]));
  }, [sessionSummaries]);
  const sessionSummary = (selectedSession && sessionSummaries?.[selectedSession]) || currentSessionSummary || defaultSessionSummary;
  const sessionStatusRows = summaryRows.map((row) => ({
    ...row,
    stats: sessionSummary.statuses?.[row.key] || defaultSessionSummary.statuses[row.key],
  }));
  const timeoutSummary = sessionSummary.timeout || defaultSessionSummary.timeout;
  const eventOptions = useMemo(
    () => Array.from(new Set(attendanceRecords.map((record) => record.event).filter(Boolean))).sort((a, b) => a.localeCompare(b)),
    [attendanceRecords],
  );
  const filteredAttendanceRecords = useMemo(() => {
    const query = tableSearch.trim().toLowerCase();
    const filtered = attendanceRecords.filter((record) => {
      const statusOut = record.status_out || 'No Timeout';
      const matchesSearch =
        !query ||
        record.name?.toLowerCase().includes(query) ||
        record.school_id?.toLowerCase().includes(query) ||
        record.program?.toLowerCase().includes(query) ||
        record.event?.toLowerCase().includes(query) ||
        record.organization_office?.toLowerCase().includes(query);

      return (
        matchesSearch &&
        (tableFilters.status === 'all' || normalize(record.status) === normalize(tableFilters.status)) &&
        (tableFilters.session === 'all' || normalize(record.session) === normalize(tableFilters.session)) &&
        (tableFilters.statusOut === 'all' || normalize(statusOut) === normalize(tableFilters.statusOut)) &&
        (tableFilters.event === 'all' || record.event === tableFilters.event)
      );
    });

    return [...filtered].sort((a, b) => {
      const direction = tableSort.direction === 'asc' ? 1 : -1;
      let aValue = '';
      let bValue = '';

      if (tableSort.key === 'name') {
        aValue = a.name || '';
        bValue = b.name || '';
      } else if (tableSort.key === 'session') {
        aValue = a.session || '';
        bValue = b.session || '';
      } else if (tableSort.key === 'time_in') {
        aValue = a.time_in || '';
        bValue = b.time_in || '';
      } else {
        aValue = getScanSortValue(a);
        bValue = getScanSortValue(b);
      }

      return String(aValue).localeCompare(String(bValue), undefined, { numeric: true }) * direction;
    });
  }, [attendanceRecords, tableFilters, tableSearch, tableSort]);
  const totalPages = Math.max(1, Math.ceil(filteredAttendanceRecords.length / PAGE_SIZE));
  const safePage = Math.min(currentPage, totalPages);
  const paginatedAttendanceRecords = filteredAttendanceRecords.slice((safePage - 1) * PAGE_SIZE, safePage * PAGE_SIZE);
  const hasActiveTableFilters = Boolean(tableSearch || Object.values(tableFilters).some((value) => value !== 'all'));
  const manilaDateParts = useMemo(() => {
    const zone = 'Asia/Manila';
    return {
      date: new Intl.DateTimeFormat('en-US', { timeZone: zone, month: 'numeric', day: 'numeric', year: 'numeric' }).format(currentTime),
      day: new Intl.DateTimeFormat('en-US', { timeZone: zone, weekday: 'long' }).format(currentTime),
      time: new Intl.DateTimeFormat('en-US', { timeZone: zone, hour: 'numeric', minute: '2-digit', second: '2-digit' }).format(currentTime),
    };
  }, [currentTime]);

  useEffect(() => {
    setCurrentPage(1);
  }, [tableFilters, tableSearch, tableSort]);

  const updateFilter = (key, value) => {
    setTableFilters((current) => ({ ...current, [key]: value }));
  };

  const clearTableFilters = () => {
    setTableSearch('');
    setTableFilters({ status: 'all', session: 'all', statusOut: 'all', event: 'all' });
  };

  const handleSort = (key) => {
    setTableSort((current) => ({
      key,
      direction: current.key === key && current.direction === 'asc' ? 'desc' : 'asc',
    }));
  };

  const exportTodayAttendance = () => {
    if (!filteredAttendanceRecords.length) return;

    const headers = ['Name', 'School ID', 'Program', 'Year/Section', 'Event', 'Organization', 'Session', 'Time In', 'Status', 'Time Out', 'Status Out'];
    const rows = filteredAttendanceRecords.map((record) => [
      record.name,
      record.school_id,
      record.program,
      getYearSection(record),
      record.event,
      record.organization_office,
      record.session,
      record.time_in ? formatTime12(record.time_in) : '',
      record.status,
      record.time_out ? formatTime12(record.time_out) : '',
      record.status_out || 'No Timeout',
    ]);
    const csv = [headers, ...rows].map((row) => row.map(csvEscape).join(',')).join('\n');
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = `todays-attendance-${serverMeta.date || new Date().toISOString().slice(0, 10)}.csv`;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
  };

  return (
    <div className="admin-dashboard">
      <Sidebar isOpen={sidebarOpen} toggleSidebar={toggleSidebar} />

      <div className={`main-content-wrapper ${!sidebarOpen ? 'sidebar-closed' : ''}`}>
        <Header toggleSidebar={toggleSidebar} />

        <main className="main-content">
          <header className="admin-list-header">
            <div>
              <h1 className="dashboard-title">Dashboard</h1>
              <p className="dashboard-subtitle">Welcome back. Here's your attendance overview for today</p>
            </div>
            <button
              type="button"
              className="export-btn"
              onClick={() => fetchDashboardStats()}
              disabled={loading}
              style={{ marginTop: '0.25rem' }}
            >
              <RefreshCw size={16} className={loading ? 'spin-icon' : ''} />
              Refresh
            </button>
          </header>

          {loadError && (
            <div className="notification error" style={{ marginBottom: '1rem' }}>
              <AlertCircle />
              <span>{loadError}</span>
            </div>
          )}

          <div className="dashboard-time-banner">
            <Clock size={16} aria-hidden="true" />
            <span>{serverMeta.timezone || 'Asia/Manila'}</span>
            <span>{manilaDateParts.date}</span>
            <span>{manilaDateParts.day}</span>
            <span>{manilaDateParts.time}</span>
          </div>

          <div className="stats-grid">
            {stats.map((stat) => {
              const card = (
                <div className="stat-card">
                  <div className="stat-header">
                    <div className={`stat-icon ${stat.color}`}>
                      <stat.icon className={stat.color} />
                    </div>
                    <span
                      className={`stat-change ${
                        String(stat.change).startsWith('+') ? 'positive' : ''
                      }`}
                    >
                      {stat.change}
                    </span>
                  </div>
                  <h3 className="stat-value">{loading && !loadError ? '-' : stat.value}</h3>
                  <p className="stat-label">{stat.title}</p>
                </div>
              );

              return <React.Fragment key={stat.title}>{card}</React.Fragment>;
            })}
          </div>

          <div className="content-grid">
            <div className="content-card schedule-card">
              <div className="attendance-summary-titlebar">
                <h2>Attendance Summary (Today)</h2>
                <label className="dashboard-session-select">
                  <Calendar size={15} aria-hidden="true" />
                  <select value={selectedSession} onChange={(event) => setSelectedSession(event.target.value)}>
                    {sessionOptions.map((session) => (
                      <option key={session} value={session}>
                        {session} session
                      </option>
                    ))}
                  </select>
                  <ChevronDown size={14} aria-hidden="true" />
                </label>
              </div>
              <section className="attendance-summary-card" aria-label="Attendance Summary Today">
                <div className="attendance-summary-head">
                  <div>
                    <h3>{sessionSummary.session || 'Current'} session</h3>
                    <span>
                      {sessionSummary.total || 0} expected attendee{Number(sessionSummary.total || 0) === 1 ? '' : 's'} by status, gender, and timeout
                    </span>
                  </div>
                  <div className="attendance-summary-legend" aria-label="Graph legend">
                    <span>
                      <i className="legend-dot legend-dot--male" />
                      Male
                    </span>
                    <span>
                      <i className="legend-dot legend-dot--female" />
                      Female
                    </span>
                  </div>
                </div>
                <div className="session-summary-chart session-summary-chart--gender">
                  {sessionStatusRows.map((row) => {
                    const male = Number(row.stats.male || 0);
                    const female = Number(row.stats.female || 0);
                    const statusHeight = Math.max(0, Math.min(100, Number(row.stats.percent || 0)));
                    return (
                      <div key={row.key} className="session-gender-group">
                        <div className="session-gender-bars" aria-label={`${row.label} by gender`}>
                          <div className="session-gender-bar-cell">
                            <strong>{male}</strong>
                            <div className="session-gender-bar-track">
                              <span
                                className={`session-gender-bar session-gender-bar--male ${row.colorClass}`}
                                style={{ height: `${statusHeight}%` }}
                              />
                            </div>
                            <span>Male</span>
                          </div>
                          <div className="session-gender-bar-cell">
                            <strong>{female}</strong>
                            <div className="session-gender-bar-track">
                              <span
                                className={`session-gender-bar session-gender-bar--female ${row.colorClass}`}
                                style={{ height: `${statusHeight}%` }}
                              />
                            </div>
                            <span>Female</span>
                          </div>
                        </div>
                        <div className="session-gender-label">
                          <strong>{row.label}</strong>
                          <small>
                            {row.stats.total || 0} total ({Number(row.stats.percent || 0).toFixed(1)}%)
                          </small>
                        </div>
                      </div>
                    );
                  })}
                </div>
              </section>

              <section className="session-timeout-summary" aria-label="Timeout status">
                <div className="session-timeout-section-title">
                  <span>{sessionSummary.session || 'Current'} session timeout visualization</span>
                </div>
                <div className="session-timeout-head">
                  <strong>Timeout Status</strong>
                  <span>
                    {timeoutSummary.timedOut || 0} / {Number(sessionSummary.statuses?.present?.total || 0) + Number(sessionSummary.statuses?.late?.total || 0)}
                  </span>
                </div>
                <div className="session-timeout-row">
                  <span>Timed Out</span>
                  <div className="session-bar-track">
                    <div
                      className="session-timeout-fill is-timed-out"
                      style={{ width: `${Math.max(0, Math.min(100, Number(timeoutSummary.timedOutPercent || 0)))}%` }}
                    />
                  </div>
                  <strong>
                    {timeoutSummary.timedOut || 0} ({Number(timeoutSummary.timedOutPercent || 0).toFixed(1)}%)
                  </strong>
                </div>
                <div className="session-timeout-row">
                  <span>Not Timed Out</span>
                  <div className="session-bar-track">
                    <div
                      className="session-timeout-fill is-not-timed-out"
                      style={{ width: `${Math.max(0, Math.min(100, Number(timeoutSummary.notTimedOutPercent || 0)))}%` }}
                    />
                  </div>
                  <strong>
                    {timeoutSummary.notTimedOut || 0} ({Number(timeoutSummary.notTimedOutPercent || 0).toFixed(1)}%)
                  </strong>
                </div>
              </section>
            </div>

            <div className="content-card">
              <h2>Schedule (active configuration)</h2>
              <div className="time-schedule">
                {sched ? (
                  <>
                    <div className="time-group">
                      <div className="time-item">
                        <span className="time-label-text">Event</span>
                        <span className="time-value-text">{formatEventWithAttendees(sched.event, sched.attendees)}</span>
                      </div>
                      <div className="time-item">
                        <span className="time-label-text">Organization</span>
                        <span className="time-value-text">{sched.organization_office || '—'}</span>
                      </div>
                    </div>
                    <div className="time-group">
                      <div className="time-item">
                        <span className="time-label-text">Session</span>
                        <span className="time-value-text">{sched.session || '—'}</span>
                      </div>
                      <div className="time-item">
                        <span className="time-label-text">Type</span>
                        <span className="time-value-text">
                          {sched.in_out === 'OUT' ? 'Check-OUT' : 'Check-IN'}
                        </span>
                      </div>
                      <div className="time-item">
                        <span className="time-label-text">Attendees</span>
                        <span className="time-value-text">{formatAttendees(sched.attendees)}</span>
                      </div>
                    </div>
                    <div className="time-group">
                      <div className="time-item">
                        <span className="time-label-text">Present from</span>
                        <span className="time-value-text present">{formatTime12(sched.present_start)}</span>
                      </div>
                      <div className="time-item">
                        <span className="time-label-text">Late from</span>
                        <span className="time-value-text">{formatTime12(sched.late_start)}</span>
                      </div>
                      <div className="time-item">
                        <span className="time-label-text">Absent from</span>
                        <span className="time-value-text absent">{formatTime12(sched.absent_start)}</span>
                      </div>
                    </div>
                  </>
                ) : (
                  <div className="no-records" style={{ padding: '1.5rem' }}>
                    <p>No configuration in the database. Add one under Time configuration.</p>
                  </div>
                )}
              </div>
              <div className="schedule-card-actions">
                <hr className="schedule-card-divider" />
                <Link to="/admin/time-config" className="schedule-view-link">
                  <span>
                    <Calendar size={15} aria-hidden="true" />
                    View full schedule
                  </span>
                  <ChevronRight size={15} aria-hidden="true" />
                </Link>
              </div>
            </div>

            <div className="content-card full-width">
              <div className="attendance-table-heading">
                <div>
                  <h2>Today&apos;s attendance</h2>
                  <p>
                    {sched ? formatEventWithAttendees(sched.event, sched.attendees) : 'No active scope'} · {filteredAttendanceRecords.length} result{filteredAttendanceRecords.length === 1 ? '' : 's'} found
                  </p>
                </div>
                <button
                  type="button"
                  className="admin-secondary-action"
                  onClick={exportTodayAttendance}
                  disabled={!filteredAttendanceRecords.length}
                >
                  <Download size={17} />
                  Export CSV
                </button>
              </div>
              <div className="admin-filter-bar attendance-filter-bar admin-filter-bar--compact">
                <div className="admin-search-control">
                  <Search size={17} />
                  <input
                    type="text"
                    placeholder="Search name, ID, program, or event"
                    value={tableSearch}
                    onChange={(e) => setTableSearch(e.target.value)}
                  />
                  {tableSearch && (
                    <button type="button" onClick={() => setTableSearch('')} aria-label="Clear search">
                      <X size={15} />
                    </button>
                  )}
                </div>

                <label className="admin-select-control">
                  <Filter size={16} />
                  <select value={tableFilters.status} onChange={(e) => updateFilter('status', e.target.value)}>
                    <option value="all">All Status</option>
                    {filterOptions.status.map((status) => (
                      <option key={status} value={status}>
                        {status}
                      </option>
                    ))}
                  </select>
                </label>

                <label className="admin-select-control">
                  <Filter size={16} />
                  <select value={tableFilters.session} onChange={(e) => updateFilter('session', e.target.value)}>
                    <option value="all">All Sessions</option>
                    {filterOptions.session.map((session) => (
                      <option key={session} value={session}>
                        {session}
                      </option>
                    ))}
                  </select>
                </label>

                <label className="admin-select-control">
                  <Filter size={16} />
                  <select value={tableFilters.statusOut} onChange={(e) => updateFilter('statusOut', e.target.value)}>
                    <option value="all">All Status Out</option>
                    {filterOptions.statusOut.map((status) => (
                      <option key={status} value={status}>
                        {status}
                      </option>
                    ))}
                  </select>
                </label>

                <label className="admin-select-control">
                  <Filter size={16} />
                  <select value={tableFilters.event} onChange={(e) => updateFilter('event', e.target.value)}>
                    <option value="all">All Events</option>
                    {eventOptions.map((event) => (
                      <option key={event} value={event}>
                        {event}
                      </option>
                    ))}
                  </select>
                </label>

                {hasActiveTableFilters && (
                  <button type="button" className="admin-clear-action" onClick={clearTableFilters}>
                    Clear
                  </button>
                )}
              </div>
              <div className="attendance-table-container">
                {loading && attendanceRecords.length === 0 && !loadError ? (
                  <div className="loading-state">
                    <p>Loading records...</p>
                  </div>
                ) : filteredAttendanceRecords.length > 0 ? (
                  <>
                    <table className="attendance-table admin-data-table admin-data-table--attendance attendance-table--today">
                      <thead>
                        <tr>
                          <th>
                            <SortButton label="Name" column="name" sort={tableSort} onSort={handleSort} />
                          </th>
                          <th>Program</th>
                          <th>Event</th>
                          <th>
                            <SortButton label="Session" column="session" sort={tableSort} onSort={handleSort} />
                          </th>
                          <th>
                            <SortButton label="Time In" column="time_in" sort={tableSort} onSort={handleSort} />
                          </th>
                          <th>Status</th>
                          <th>Time Out</th>
                          <th>Status Out</th>
                        </tr>
                      </thead>
                      <tbody>
                        {paginatedAttendanceRecords.map((record, index) => (
                          <tr key={record.id || index}>
                            <td>
                              <div className="admin-person-cell">
                                <span>{record.name || emptyValue}</span>
                                <small>{record.school_id || 'No school ID'}</small>
                              </div>
                            </td>
                            <td>
                              <div className="table-stacked-cell">
                                <span>{record.program || emptyValue}</span>
                                <small>{getYearSection(record)}</small>
                              </div>
                            </td>
                            <td>
                              <div className="table-stacked-cell">
                                <span>{record.event || emptyValue}</span>
                                <small>{record.organization_office || emptyValue}</small>
                              </div>
                            </td>
                            <td>{record.session || emptyValue}</td>
                            <td>{record.time_in ? formatTime12(record.time_in) : emptyValue}</td>
                            <td>
                              <span className={`status-badge ${getStatusBadgeClass(record.status)}`}>
                                {record.status || emptyValue}
                              </span>
                            </td>
                            <td>{record.time_out ? formatTime12(record.time_out) : emptyValue}</td>
                            <td>
                              <span className={`status-badge ${getStatusBadgeClass(record.status_out)}`}>
                                {record.status_out || 'No Timeout'}
                              </span>
                            </td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                    <div className="admin-pagination">
                      <span>
                        Showing {(safePage - 1) * PAGE_SIZE + 1}-{Math.min(safePage * PAGE_SIZE, filteredAttendanceRecords.length)} of{' '}
                        {filteredAttendanceRecords.length}
                      </span>
                      <div>
                        <button type="button" onClick={() => setCurrentPage((page) => Math.max(1, page - 1))} disabled={safePage === 1}>
                          Previous
                        </button>
                        <span className="admin-pagination-current">
                          Page {safePage} of {totalPages}
                        </span>
                        <button
                          type="button"
                          onClick={() => setCurrentPage((page) => Math.min(totalPages, page + 1))}
                          disabled={safePage === totalPages}
                        >
                          Next
                        </button>
                      </div>
                    </div>
                  </>
                ) : (
                  <div className="no-records">
                    <p>No attendance records for today.</p>
                  </div>
                )}
              </div>
            </div>
          </div>
        </main>
      </div>
    </div>
  );
}

