import React, { useState, useEffect, useMemo } from 'react';
import { useSearchParams } from 'react-router-dom';
import Sidebar from '../../components/Sidebar';
import Header from '../../components/Navbar';
import { Calendar, Search, Download, CheckCircle, Clock, XCircle, Filter, X, ChevronUp, ChevronDown } from 'lucide-react';
import { API_BASE_URL } from '../../config/api.js';
import usePersistedSidebar from '../../hooks/usePersistedSidebar.js';
import '../../styles/Admin_Dashboard/AdminDashboard.css';

const emptyValue = '-';
const PAGE_SIZE = 10;
const filterOptions = {
  status: ['Present', 'Late', 'Absent'],
  session: ['Morning', 'Afternoon', 'Evening'],
  statusOut: ['Timed Out', 'No Timeout', 'Early Out'],
};

const csvEscape = (value) => {
  const text = value == null || value === '' ? emptyValue : String(value);
  return `"${text.replace(/"/g, '""')}"`;
};

function getStatusBadgeClass(value) {
  return String(value || '').toLowerCase().replace(/\s+/g, '-');
}

function formatTime12(isoTime) {
  if (!isoTime) return emptyValue;
  const s = String(isoTime).slice(0, 8);
  const m = s.match(/^(\d{1,2}):(\d{2})/);
  if (!m) return s;
  let h = parseInt(m[1], 10);
  const min = m[2];
  const ap = h >= 12 ? 'PM' : 'AM';
  h %= 12;
  if (h === 0) h = 12;
  return `${h}:${min} ${ap}`;
}

function normalize(value) {
  return String(value || '').trim().toLowerCase();
}

function getTodayInManila() {
  return new Intl.DateTimeFormat('en-CA', {
    timeZone: 'Asia/Manila',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
  }).format(new Date());
}

function getYearSection(record) {
  return record.year_level && record.section ? `${record.year_level} - ${record.section}` : emptyValue;
}

function getScanSortValue(record) {
  const time = record.time_out || record.time_in || '00:00:00';
  return `${record.date || ''} ${time}`;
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

const AttendanceLogs = () => {
  const { sidebarOpen, toggleSidebar } = usePersistedSidebar();
  const [searchParams] = useSearchParams();
  const shouldShowToday = searchParams.get('date') === 'today';
  const [attendanceLogs, setAttendanceLogs] = useState([]);
  const [loading, setLoading] = useState(true);
  const [searchTerm, setSearchTerm] = useState('');
  const [filterStatus, setFilterStatus] = useState('all');
  const [filterSession, setFilterSession] = useState('all');
  const [filterStatusOut, setFilterStatusOut] = useState('all');
  const [filterEvent, setFilterEvent] = useState('all');
  const summarySession = 'Morning';
  const [dateFrom, setDateFrom] = useState(() => (shouldShowToday ? getTodayInManila() : ''));
  const [dateTo, setDateTo] = useState(() => (shouldShowToday ? getTodayInManila() : ''));
  const [tableSort, setTableSort] = useState({ key: 'scan', direction: 'desc' });
  const [currentPage, setCurrentPage] = useState(1);

  const fetchAttendanceLogs = async () => {
    try {
      setLoading(true);
      const response = await fetch(`${API_BASE_URL}/api/attendance_logs.php`);
      const result = await response.json();

      if (result.success) {
        setAttendanceLogs(result.data || []);
      } else {
        console.error('Failed to fetch attendance logs:', result.message);
      }
    } catch (error) {
      console.error('Error fetching attendance logs:', error);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchAttendanceLogs();
  }, []);

  const eventOptions = useMemo(
    () => Array.from(new Set(attendanceLogs.map((log) => log.event).filter(Boolean))).sort((a, b) => a.localeCompare(b)),
    [attendanceLogs],
  );
  const todayInManila = useMemo(() => getTodayInManila(), []);

  const filteredLogs = useMemo(() => {
    const query = searchTerm.trim().toLowerCase();
    const filtered = attendanceLogs.filter((log) => {
      const statusOut = log.status_out || 'No Timeout';
      const matchesSearch =
        !query ||
        log.name?.toLowerCase().includes(query) ||
        log.school_id?.toLowerCase().includes(query) ||
        log.program?.toLowerCase().includes(query) ||
        log.event?.toLowerCase().includes(query);
      const matchesStatus = filterStatus === 'all' || normalize(log.status) === normalize(filterStatus);
      const matchesSession = filterSession === 'all' || normalize(log.session) === normalize(filterSession);
      const matchesStatusOut = filterStatusOut === 'all' || normalize(statusOut) === normalize(filterStatusOut);
      const matchesEvent = filterEvent === 'all' || log.event === filterEvent;
      const matchesFrom = !dateFrom || log.date >= dateFrom;
      const matchesTo = !dateTo || log.date <= dateTo;

      return matchesSearch && matchesStatus && matchesSession && matchesStatusOut && matchesEvent && matchesFrom && matchesTo;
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
      } else if (tableSort.key === 'date') {
        aValue = a.date || '';
        bValue = b.date || '';
      } else if (tableSort.key === 'time_in') {
        aValue = a.time_in || '';
        bValue = b.time_in || '';
      } else {
        aValue = getScanSortValue(a);
        bValue = getScanSortValue(b);
      }

      return String(aValue).localeCompare(String(bValue), undefined, { numeric: true }) * direction;
    });
  }, [attendanceLogs, dateFrom, dateTo, filterEvent, filterSession, filterStatus, filterStatusOut, searchTerm, tableSort]);

  useEffect(() => {
    setCurrentPage(1);
  }, [dateFrom, dateTo, filterEvent, filterSession, filterStatus, filterStatusOut, searchTerm, tableSort]);

  const todaySessionLogs = useMemo(
    () => attendanceLogs.filter((log) => log.date === todayInManila && normalize(log.session) === normalize(summarySession)),
    [attendanceLogs, summarySession, todayInManila],
  );
  const presentCount = todaySessionLogs.filter((log) => log.status?.toLowerCase() === 'present').length;
  const lateCount = todaySessionLogs.filter((log) => log.status?.toLowerCase() === 'late').length;
  const absentCount = todaySessionLogs.filter((log) => log.status?.toLowerCase() === 'absent').length;
  const hasActiveFilters = Boolean(
    searchTerm || dateFrom || dateTo || filterStatus !== 'all' || filterSession !== 'all' || filterStatusOut !== 'all' || filterEvent !== 'all',
  );
  const totalPages = Math.max(1, Math.ceil(filteredLogs.length / PAGE_SIZE));
  const safePage = Math.min(currentPage, totalPages);
  const paginatedLogs = filteredLogs.slice((safePage - 1) * PAGE_SIZE, safePage * PAGE_SIZE);

  const clearFilters = () => {
    setSearchTerm('');
    setFilterStatus('all');
    setFilterSession('all');
    setFilterStatusOut('all');
    setFilterEvent('all');
    setDateFrom('');
    setDateTo('');
  };

  const handleSort = (key) => {
    setTableSort((current) => ({
      key,
      direction: current.key === key && current.direction === 'asc' ? 'desc' : 'asc',
    }));
  };

  const exportFilteredLogs = () => {
    if (!filteredLogs.length) return;
    const headers = ['Name', 'School ID', 'Program', 'Year/Section', 'Event', 'Organization', 'Session', 'Time In', 'Status', 'Time Out', 'Status Out', 'Date'];
    const rows = filteredLogs.map((log) => [
      log.name,
      log.school_id,
      log.program,
      log.year_level && log.section ? `${log.year_level} - ${log.section}` : '',
      log.event,
      log.organization_office,
      log.session,
      log.time_in,
      log.status,
      log.time_out,
      log.status_out,
      log.date,
    ]);
    const csv = [headers, ...rows].map((row) => row.map(csvEscape).join(',')).join('\n');
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = `attendance-logs${dateFrom || dateTo ? `-${dateFrom || 'start'}-to-${dateTo || 'end'}` : ''}.csv`;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
  };

  return (
    <div className="admin-dashboard admin-list-page">
      <Sidebar isOpen={sidebarOpen} toggleSidebar={toggleSidebar} />

      <div className={`main-content-wrapper ${!sidebarOpen ? 'sidebar-closed' : ''}`}>
        <Header toggleSidebar={toggleSidebar} />

        <main className="main-content admin-list-main">
          <header className="admin-list-header">
            <div>
              <h1 className="dashboard-title">Attendance Logs</h1>
              <p className="dashboard-subtitle">Monitor attendance records with focused filters.</p>
            </div>
            <button
              type="button"
              className="admin-secondary-action"
              onClick={exportFilteredLogs}
              disabled={!filteredLogs.length}
            >
              <Download size={17} />
              Export CSV
            </button>
          </header>

          <section className="admin-summary-grid" aria-label="Attendance summary">
            <div className="admin-summary-tile">
              <span className="admin-summary-icon admin-summary-icon--green">
                <CheckCircle size={18} />
              </span>
              <div>
                <p>Present</p>
                <strong>{presentCount}</strong>
              </div>
            </div>
            <div className="admin-summary-tile">
              <span className="admin-summary-icon admin-summary-icon--amber">
                <Clock size={18} />
              </span>
              <div>
                <p>Late</p>
                <strong>{lateCount}</strong>
              </div>
            </div>
            <div className="admin-summary-tile">
              <span className="admin-summary-icon admin-summary-icon--red">
                <XCircle size={18} />
              </span>
              <div>
                <p>Absent</p>
                <strong>{absentCount}</strong>
              </div>
            </div>
          </section>

          <section className="admin-list-card attendance-records-card">
            <div className="admin-list-toolbar admin-list-toolbar--stack">
              <div>
                <h2>Attendance Records</h2>
                <p>
                  {filteredLogs.length} result{filteredLogs.length === 1 ? '' : 's'} found
                </p>
              </div>

              <div className="admin-filter-bar admin-filter-bar--compact attendance-records-filter-bar">
                <div className="admin-search-control">
                  <Search size={17} />
                  <input
                    type="text"
                    placeholder="Search name, ID, or program"
                    value={searchTerm}
                    onChange={(e) => setSearchTerm(e.target.value)}
                  />
                  {searchTerm && (
                    <button type="button" onClick={() => setSearchTerm('')} aria-label="Clear search">
                      <X size={15} />
                    </button>
                  )}
                </div>

                <label className="admin-select-control">
                  <Filter size={16} />
                  <select value={filterStatus} onChange={(e) => setFilterStatus(e.target.value)}>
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
                  <select value={filterSession} onChange={(e) => setFilterSession(e.target.value)}>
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
                  <select value={filterStatusOut} onChange={(e) => setFilterStatusOut(e.target.value)}>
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
                  <select value={filterEvent} onChange={(e) => setFilterEvent(e.target.value)}>
                    <option value="all">All Events</option>
                    {eventOptions.map((event) => (
                      <option key={event} value={event}>
                        {event}
                      </option>
                    ))}
                  </select>
                </label>

                <div className="attendance-date-filter-group">
                  <label className="admin-date-control">
                    <span>From</span>
                    <input type="date" value={dateFrom} onChange={(e) => setDateFrom(e.target.value)} max={dateTo || undefined} />
                  </label>

                  <label className="admin-date-control">
                    <span>To</span>
                    <input type="date" value={dateTo} onChange={(e) => setDateTo(e.target.value)} min={dateFrom || undefined} />
                  </label>
                </div>

                {hasActiveFilters && (
                  <button type="button" className="admin-clear-action" onClick={clearFilters}>
                    Clear
                  </button>
                )}
              </div>
            </div>

            <div className="admin-table-wrap admin-attendance-table-wrap">
              {loading ? (
                <div className="loading-state">
                  <p>Loading attendance records...</p>
                </div>
              ) : filteredLogs.length > 0 ? (
                <>
                  <table className="admin-data-table admin-data-table--attendance">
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
                        <th>
                          <SortButton label="Date" column="date" sort={tableSort} onSort={handleSort} />
                        </th>
                      </tr>
                    </thead>
                    <tbody>
                      {paginatedLogs.map((log, index) => (
                        <tr key={log.id || `${log.school_id || 'log'}-${log.date || 'date'}-${index}`}>
                          <td>
                            <div className="admin-person-cell">
                              <span>{log.name || emptyValue}</span>
                              <small>{log.school_id || 'No school ID'}</small>
                            </div>
                          </td>
                          <td>
                            <div className="table-stacked-cell">
                              <span>{log.program || emptyValue}</span>
                              <small>{getYearSection(log)}</small>
                            </div>
                          </td>
                          <td>
                            <div className="table-stacked-cell">
                              <span>{log.event || emptyValue}</span>
                              <small>{log.organization_office || emptyValue}</small>
                            </div>
                          </td>
                          <td>{log.session || emptyValue}</td>
                          <td>{log.time_in ? formatTime12(log.time_in) : emptyValue}</td>
                          <td>
                            <span className={`status-badge ${getStatusBadgeClass(log.status)}`}>
                              {log.status || emptyValue}
                            </span>
                          </td>
                          <td>{log.time_out ? formatTime12(log.time_out) : emptyValue}</td>
                          <td>
                            <span className={`status-badge ${getStatusBadgeClass(log.status_out)}`}>
                              {log.status_out || 'No Timeout'}
                            </span>
                          </td>
                          <td>{log.date || emptyValue}</td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                  <div className="admin-pagination">
                    <span>
                      Showing {(safePage - 1) * PAGE_SIZE + 1}-{Math.min(safePage * PAGE_SIZE, filteredLogs.length)} of {filteredLogs.length}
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
                  <Calendar />
                  <p>No attendance records found.</p>
                </div>
              )}
            </div>
          </section>
        </main>
      </div>
    </div>
  );
};

export default AttendanceLogs;
