import React, { useState, useEffect, useCallback, useMemo } from 'react';
import { Link } from 'react-router-dom';
import OperatorSidebar from '../../components/OperatorSidebar';
import Header from '../../components/Navbar';
import { Users, Calendar, UserCheck, RefreshCw, AlertCircle, Filter, Search, X, Download, ChevronUp, ChevronDown, ChevronLeft, ChevronRight, Clock } from 'lucide-react';
import { API_BASE_URL } from '../../config/api.js';
import { useAuth } from '../../context/AuthContext.jsx';
import usePersistedSidebar from '../../hooks/usePersistedSidebar.js';
import '../../styles/Admin_Dashboard/AdminDashboard.css';

function formatTime12(isoTime) {
  if (!isoTime) return '\u2014';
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

export default function OperatorDashboard() {
  const { sidebarOpen, toggleSidebar } = usePersistedSidebar();
  const { user } = useAuth();
  const operator = user?.operator || {};
  const organization = operator.organization || '';

  const [stats, setStats] = useState([
    { title: 'Expected Attendees', value: '\u2014', icon: Users, change: '\u2014', color: 'blue' },
    { title: 'Present + Late Today', value: '\u2014', icon: UserCheck, change: '\u2014', color: 'green' },
    { title: 'Absent Today', value: '\u2014', icon: Calendar, change: '\u2014', color: 'red' },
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
  const [attendanceSummary, setAttendanceSummary] = useState({ present: { total: 0 }, late: { total: 0 }, absent: { total: 0 } });
  const [scheduleDates, setScheduleDates] = useState([]);

  const fetchDashboardStats = useCallback(async () => {
    try {
      setLoadError(null);
      setLoading(true);
      const response = await fetch(`${API_BASE_URL}/api/operator/dashboard_stats.php`, { credentials: 'include' });
      if (!response.ok) throw new Error(`Server returned ${response.status}`);
      const result = await response.json();

      if (result.success) {
        const d = result.data;
        const currentSession = d.currentSessionAttendance || {};
        setActiveSchedule(d.activeSchedule || null);
        setAttendanceRecords(d.todayAttendanceRecords || []);
        setAttendanceSummary(d.attendanceSummary || { present: { total: 0 }, late: { total: 0 }, absent: { total: 0 } });
        setServerMeta({ date: d.serverDate || '', time: d.serverTime || '', timezone: d.serverTimezone || 'Asia/Manila' });

        setStats([
          { title: 'Expected Attendees', value: Number(d.expectedAttendees ?? 0).toLocaleString(), icon: Users, change: `Organization: ${organization}`, color: 'blue' },
          { title: 'Present + Late Today', value: Number(currentSession.presentPlusLate ?? 0).toLocaleString(), icon: UserCheck, change: `${Number(currentSession.attendanceRate ?? 0).toFixed(1)}%`, color: 'green' },
          { title: 'Absent Today', value: Number(currentSession.absent ?? 0).toLocaleString(), icon: Calendar, change: `${currentSession.session || ''} session`, color: 'red' },
        ]);
      } else {
        setLoadError(result.message || 'Could not load statistics');
      }
    } catch (error) {
      console.error('Error fetching dashboard stats:', error);
      setLoadError('Cannot reach the server.');
    } finally {
      setLoading(false);
    }
  }, [organization]);

  useEffect(() => {
    fetchDashboardStats();
    const interval = setInterval(fetchDashboardStats, 30000);
    return () => clearInterval(interval);
  }, [fetchDashboardStats]);

  useEffect(() => {
    fetch(`${API_BASE_URL}/api/operator/time_config.php`, { credentials: 'include' })
      .then(r => r.json())
      .then(res => {
        if (res.success) {
          const dates = (res.data || []).map(c => c.event_date).filter(Boolean);
          setScheduleDates(dates);
        }
      })
      .catch(() => {});
  }, []);

  useEffect(() => {
    const timer = setInterval(() => setCurrentTime(new Date()), 1000);
    return () => clearInterval(timer);
  }, []);

  const sched = activeSchedule;
  const eventOptions = useMemo(
    () => Array.from(new Set(attendanceRecords.map((r) => r.event).filter(Boolean))).sort(),
    [attendanceRecords],
  );

  const filteredAttendanceRecords = useMemo(() => {
    const query = tableSearch.trim().toLowerCase();
    return attendanceRecords.filter((record) => {
      const statusOut = record.status_out || 'No Timeout';
      const matchesSearch = !query || record.name?.toLowerCase().includes(query) || record.school_id?.toLowerCase().includes(query) || record.program?.toLowerCase().includes(query) || record.event?.toLowerCase().includes(query) || record.organization_office?.toLowerCase().includes(query);
      return matchesSearch && (tableFilters.status === 'all' || normalize(record.status) === normalize(tableFilters.status)) && (tableFilters.session === 'all' || normalize(record.session) === normalize(tableFilters.session)) && (tableFilters.statusOut === 'all' || normalize(statusOut) === normalize(tableFilters.statusOut)) && (tableFilters.event === 'all' || record.event === tableFilters.event);
    }).sort((a, b) => {
      const dir = tableSort.direction === 'asc' ? 1 : -1;
      let aV = '', bV = '';
      if (tableSort.key === 'name') { aV = a.name || ''; bV = b.name || ''; }
      else if (tableSort.key === 'session') { aV = a.session || ''; bV = b.session || ''; }
      else if (tableSort.key === 'time_in') { aV = a.time_in || ''; bV = b.time_in || ''; }
      else { aV = getScanSortValue(a); bV = getScanSortValue(b); }
      return String(aV).localeCompare(String(bV), undefined, { numeric: true }) * dir;
    });
  }, [attendanceRecords, tableFilters, tableSearch, tableSort]);

  const totalPages = Math.max(1, Math.ceil(filteredAttendanceRecords.length / PAGE_SIZE));
  const safePage = Math.min(currentPage, totalPages);
  const paginatedRecords = filteredAttendanceRecords.slice((safePage - 1) * PAGE_SIZE, safePage * PAGE_SIZE);
  const hasActiveFilters = Boolean(tableSearch || Object.values(tableFilters).some((v) => v !== 'all'));

  const manilaDateParts = useMemo(() => {
    const zone = 'Asia/Manila';
    return {
      date: new Intl.DateTimeFormat('en-US', { timeZone: zone, month: 'numeric', day: 'numeric', year: 'numeric' }).format(currentTime),
      day: new Intl.DateTimeFormat('en-US', { timeZone: zone, weekday: 'long' }).format(currentTime),
      time: new Intl.DateTimeFormat('en-US', { timeZone: zone, hour: 'numeric', minute: '2-digit', second: '2-digit' }).format(currentTime),
    };
  }, [currentTime]);

  useEffect(() => { setCurrentPage(1); }, [tableFilters, tableSearch, tableSort]);

  const updateFilter = (key, value) => setTableFilters((c) => ({ ...c, [key]: value }));
  const clearFilters = () => { setTableSearch(''); setTableFilters({ status: 'all', session: 'all', statusOut: 'all', event: 'all' }); };
  const handleSort = (key) => setTableSort((c) => ({ key, direction: c.key === key && c.direction === 'asc' ? 'desc' : 'asc' }));

  const now = new Date();
  const [calMonth, setCalMonth] = useState(now.getMonth());
  const [calYear, setCalYear] = useState(now.getFullYear());

  const scheduleDate = sched?.event_date ? new Date(sched.event_date + 'T00:00:00') : null;

  const daysInMonth = new Date(calYear, calMonth + 1, 0).getDate();
  const firstDay = new Date(calYear, calMonth, 1).getDay();
  const calDays = [];
  for (let i = 0; i < firstDay; i++) calDays.push(null);
  for (let d = 1; d <= daysInMonth; d++) calDays.push(d);

  const monthNames = ['January','February','March','April','May','June','July','August','September','October','November','December'];
  const dayNames = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];

  const prevMonth = () => { if (calMonth === 0) { setCalMonth(11); setCalYear(y => y - 1); } else setCalMonth(m => m - 1); };
  const nextMonth = () => { if (calMonth === 11) { setCalMonth(0); setCalYear(y => y + 1); } else setCalMonth(m => m + 1); };

  return (
    <div className="admin-dashboard">
      <OperatorSidebar isOpen={sidebarOpen} toggleSidebar={toggleSidebar} />
      <div className={`main-content-wrapper ${!sidebarOpen ? 'sidebar-closed' : ''}`}>
        <Header toggleSidebar={toggleSidebar} />
        <main className="main-content">
          <header className="admin-list-header">
            <div>
              <h1 className="dashboard-title">Operator Dashboard</h1>
              <p className="dashboard-subtitle">Welcome back. Viewing data for <strong>{organization}</strong>.</p>
            </div>
            <button type="button" className="export-btn" onClick={fetchDashboardStats} disabled={loading}>
              <RefreshCw size={16} className={loading ? 'spin-icon' : ''} />
              Refresh
            </button>
          </header>

          {loadError && (
            <div className="notification error" style={{ marginBottom: '1rem' }}>
              <AlertCircle /><span>{loadError}</span>
            </div>
          )}

          <div className="dashboard-time-banner">
            <Clock size={16} aria-hidden="true" />
            <span>{serverMeta.timezone}</span>
            <span>{manilaDateParts.date}</span>
            <span>{manilaDateParts.day}</span>
            <span>{manilaDateParts.time}</span>
          </div>

          <div className="stats-grid">
            {stats.map((stat) => (
              <div className="stat-card" key={stat.title}>
                <div className="stat-header">
                  <div className={`stat-icon ${stat.color}`}><stat.icon className={stat.color} /></div>
                  <span className={`stat-change ${String(stat.change).startsWith('+') ? 'positive' : ''}`}>{stat.change}</span>
                </div>
                <h3 className="stat-value">{loading && !loadError ? '-' : stat.value}</h3>
                <p className="stat-label">{stat.title}</p>
              </div>
            ))}
          </div>

          <div className="content-grid">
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
                        <span className="time-value-text">{sched.organization_office || '\u2014'}</span>
                      </div>
                    </div>
                    <div className="time-group">
                      <div className="time-item"><span className="time-label-text">Session</span><span className="time-value-text">{sched.session || '\u2014'}</span></div>
                      <div className="time-item"><span className="time-label-text">Type</span><span className="time-value-text">{sched.in_out === 'OUT' ? 'Check-OUT' : 'Check-IN'}</span></div>
                    </div>
                    <div className="time-group">
                      <div className="time-item"><span className="time-label-text">Present from</span><span className="time-value-text present">{formatTime12(sched.present_start)}</span></div>
                      <div className="time-item"><span className="time-label-text">Late from</span><span className="time-value-text">{formatTime12(sched.late_start)}</span></div>
                      <div className="time-item"><span className="time-label-text">Absent from</span><span className="time-value-text absent">{formatTime12(sched.absent_start)}</span></div>
                    </div>
                  </>
                ) : (
                  <div className="no-records" style={{ padding: '1.5rem' }}><p>No active configuration for today.</p></div>
                )}
              </div>
            </div>

            <div className="content-card" style={{ minWidth: 0 }}>
              <h2 style={{ fontSize: '1rem', marginBottom: '0.75rem' }}>Calendar</h2>
              <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '0.6rem' }}>
                <button type="button" onClick={prevMonth} style={{ background: 'none', border: '1px solid #d8dee6', borderRadius: '0.35rem', padding: '0.2rem 0.4rem', cursor: 'pointer', display: 'flex', alignItems: 'center', color: '#374151' }}><ChevronLeft size={15} /></button>
                <span style={{ fontWeight: 600, fontSize: '0.85rem', color: '#1f2937' }}>{monthNames[calMonth]} {calYear}</span>
                <button type="button" onClick={nextMonth} style={{ background: 'none', border: '1px solid #d8dee6', borderRadius: '0.35rem', padding: '0.2rem 0.4rem', cursor: 'pointer', display: 'flex', alignItems: 'center', color: '#374151' }}><ChevronRight size={15} /></button>
              </div>
              <div style={{ display: 'grid', gridTemplateColumns: 'repeat(7, 1fr)', gap: '2px', textAlign: 'center' }}>
                {dayNames.map(d => <div key={d} style={{ fontSize: '0.65rem', fontWeight: 700, color: '#6b7280', padding: '0.25rem 0' }}>{d}</div>)}
                {calDays.map((d, i) => {
                  if (d === null) return <div key={`e${i}`} />;
                  const isToday = d === now.getDate() && calMonth === now.getMonth() && calYear === now.getFullYear();
                  const isActiveSched = scheduleDate && d === scheduleDate.getDate() && calMonth === scheduleDate.getMonth() && calYear === scheduleDate.getFullYear();
                  const dateStr = `${calYear}-${String(calMonth + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
                  const hasSchedule = scheduleDates.includes(dateStr);
                  const isSched = isActiveSched || hasSchedule;
                  return (
                    <div key={d} style={{
                      fontSize: '0.78rem', padding: '0.3rem 0', borderRadius: '0.3rem',
                      background: isActiveSched ? '#2563eb' : hasSchedule ? '#dbeafe' : isToday ? '#f1f5f9' : 'transparent',
                      color: isActiveSched ? '#fff' : hasSchedule ? '#1d4ed8' : isToday ? '#2563eb' : '#374151',
                      fontWeight: isSched || isToday ? 700 : 400,
                    }}>{d}</div>
                  );
                })}
              </div>
              {scheduleDate && (
                <div style={{ marginTop: '0.6rem', fontSize: '0.75rem', color: '#6b7280', textAlign: 'center' }}>
                  Scheduled: {monthNames[scheduleDate.getMonth()]} {scheduleDate.getDate()}, {scheduleDate.getFullYear()}
                </div>
              )}
            </div>

            <div className="content-card full-width">
              <div className="attendance-table-heading">
                <div>
                  <h2>Today's attendance</h2>
                  <p>{sched ? formatEventWithAttendees(sched.event, sched.attendees) : 'No active scope'} &middot; {filteredAttendanceRecords.length} result{filteredAttendanceRecords.length === 1 ? '' : 's'} found</p>
                </div>
              </div>
              <div className="admin-filter-bar attendance-filter-bar admin-filter-bar--compact">
                <div className="admin-search-control">
                  <Search size={17} />
                  <input type="text" placeholder="Search name, ID, program, or event" value={tableSearch} onChange={(e) => setTableSearch(e.target.value)} />
                  {tableSearch && <button type="button" onClick={() => setTableSearch('')} aria-label="Clear search"><X size={15} /></button>}
                </div>
                <label className="admin-select-control"><Filter size={16} /><select value={tableFilters.status} onChange={(e) => updateFilter('status', e.target.value)}><option value="all">All Status</option>{filterOptions.status.map((s) => <option key={s} value={s}>{s}</option>)}</select></label>
                <label className="admin-select-control"><Filter size={16} /><select value={tableFilters.session} onChange={(e) => updateFilter('session', e.target.value)}><option value="all">All Sessions</option>{filterOptions.session.map((s) => <option key={s} value={s}>{s}</option>)}</select></label>
                <label className="admin-select-control"><Filter size={16} /><select value={tableFilters.statusOut} onChange={(e) => updateFilter('statusOut', e.target.value)}><option value="all">All Status Out</option>{filterOptions.statusOut.map((s) => <option key={s} value={s}>{s}</option>)}</select></label>
                <label className="admin-select-control"><Filter size={16} /><select value={tableFilters.event} onChange={(e) => updateFilter('event', e.target.value)}><option value="all">All Events</option>{eventOptions.map((e) => <option key={e} value={e}>{e}</option>)}</select></label>
                {hasActiveFilters && <button type="button" className="admin-clear-action" onClick={clearFilters}>Clear</button>}
              </div>
              <div className="attendance-table-container">
                {loading && attendanceRecords.length === 0 && !loadError ? (
                  <div className="loading-state"><p>Loading records...</p></div>
                ) : filteredAttendanceRecords.length > 0 ? (
                  <>
                    <table className="attendance-table admin-data-table admin-data-table--attendance attendance-table--today">
                      <thead>
                        <tr>
                          <th><SortButton label="Name" column="name" sort={tableSort} onSort={handleSort} /></th>
                          <th>Program</th><th>Event</th>
                          <th><SortButton label="Session" column="session" sort={tableSort} onSort={handleSort} /></th>
                          <th><SortButton label="Time In" column="time_in" sort={tableSort} onSort={handleSort} /></th>
                          <th>Status</th><th>Time Out</th><th>Status Out</th>
                        </tr>
                      </thead>
                      <tbody>
                        {paginatedRecords.map((record, idx) => (
                          <tr key={record.id || idx}>
                            <td><div className="admin-person-cell"><span>{record.name || emptyValue}</span><small>{record.school_id || 'No school ID'}</small></div></td>
                            <td><div className="table-stacked-cell"><span>{record.program || emptyValue}</span><small>{getYearSection(record)}</small></div></td>
                            <td><div className="table-stacked-cell"><span>{record.event || emptyValue}</span><small>{record.organization_office || emptyValue}</small></div></td>
                            <td>{record.session || emptyValue}</td>
                            <td>{record.time_in ? formatTime12(record.time_in) : emptyValue}</td>
                            <td><span className={`status-badge ${getStatusBadgeClass(record.status)}`}>{record.status || emptyValue}</span></td>
                            <td>{record.time_out ? formatTime12(record.time_out) : emptyValue}</td>
                            <td><span className={`status-badge ${getStatusBadgeClass(record.status_out)}`}>{record.status_out || 'No Timeout'}</span></td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                    <div className="admin-pagination">
                      <span>Showing {(safePage - 1) * PAGE_SIZE + 1}-{Math.min(safePage * PAGE_SIZE, filteredAttendanceRecords.length)} of {filteredAttendanceRecords.length}</span>
                      <div>
                        <button type="button" onClick={() => setCurrentPage((p) => Math.max(1, p - 1))} disabled={safePage === 1}>Previous</button>
                        <span className="admin-pagination-current">Page {safePage} of {totalPages}</span>
                        <button type="button" onClick={() => setCurrentPage((p) => Math.min(totalPages, p + 1))} disabled={safePage === totalPages}>Next</button>
                      </div>
                    </div>
                  </>
                ) : (
                  <div className="no-records"><p>No attendance records for today.</p></div>
                )}
              </div>
            </div>
          </div>
        </main>
      </div>
    </div>
  );
}
