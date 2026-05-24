import React, { useEffect, useMemo, useState } from 'react';
import { Calendar, Filter, Search, X } from 'lucide-react';
import { API_BASE_URL } from '../../config/api.js';
import UserLayout from './UserLayout.jsx';
import { emptyValue, formatDate, formatTime12, statusClass } from './userDashboardUtils.js';
import '../../styles/User_Dashboard/UserDashboard.css';

const tabs = [
  { id: 'recent', label: 'Recent Attendance' },
  { id: 'old', label: 'Old Attendance' },
];

function getManilaDateKey(date = new Date()) {
  const parts = new Intl.DateTimeFormat('en-US', {
    timeZone: 'Asia/Manila',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
  }).formatToParts(date);

  const year = parts.find((part) => part.type === 'year')?.value || '0000';
  const month = parts.find((part) => part.type === 'month')?.value || '01';
  const day = parts.find((part) => part.type === 'day')?.value || '01';
  return `${year}-${month}-${day}`;
}

function getPreviousDateKey(dateKey) {
  const [year, month, day] = String(dateKey).split('-').map((value) => Number.parseInt(value, 10));
  if (!year || !month || !day) return dateKey;

  const previousUtc = Date.UTC(year, month - 1, day) - (24 * 60 * 60 * 1000);
  const previousDate = new Date(previousUtc);
  const previousYear = previousDate.getUTCFullYear();
  const previousMonth = String(previousDate.getUTCMonth() + 1).padStart(2, '0');
  const previousDay = String(previousDate.getUTCDate()).padStart(2, '0');
  return `${previousYear}-${previousMonth}-${previousDay}`;
}

export default function AttendanceRecords() {
  const [records, setRecords] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [activeTab, setActiveTab] = useState('recent');
  const [search, setSearch] = useState('');
  const [dateFilter, setDateFilter] = useState('');
  const [eventFilter, setEventFilter] = useState('all');

  useEffect(() => {
    let cancelled = false;

    async function loadRecords() {
      try {
        setLoading(true);
        setError('');
        const response = await fetch(`${API_BASE_URL}/api/user/attendance_records.php`, {
          credentials: 'include',
        });
        const result = await response.json();
        if (!response.ok || !result.success) {
          throw new Error(result.message || 'Could not load attendance records');
        }
        if (!cancelled) setRecords(result.data.records || []);
      } catch (loadError) {
        if (!cancelled) setError(loadError.message || 'Unable to reach the server');
      } finally {
        if (!cancelled) setLoading(false);
      }
    }

    loadRecords();
    return () => {
      cancelled = true;
    };
  }, []);

  const attendanceDateWindow = useMemo(() => {
    const today = getManilaDateKey();
    const yesterday = getPreviousDateKey(today);
    return { today, yesterday };
  }, []);

  const eventOptions = useMemo(
    () => Array.from(new Set(records.map((record) => record.event).filter(Boolean))).sort((a, b) => a.localeCompare(b)),
    [records],
  );

  const filteredRecords = useMemo(() => {
    const query = search.trim().toLowerCase();
    return records.filter((record) => {
        const isRecent = record.date === attendanceDateWindow.today || record.date === attendanceDateWindow.yesterday;
        const isOld = record.date < attendanceDateWindow.yesterday;
        const matchesTab = activeTab === 'recent' ? isRecent : isOld;
      const matchesSearch =
        !query ||
        record.event?.toLowerCase().includes(query) ||
        record.organization_office?.toLowerCase().includes(query) ||
        record.session?.toLowerCase().includes(query) ||
        record.status?.toLowerCase().includes(query);
      const matchesDate = !dateFilter || record.date === dateFilter;
      const matchesEvent = eventFilter === 'all' || record.event === eventFilter;
      return matchesTab && matchesSearch && matchesDate && matchesEvent;
    });
  }, [activeTab, attendanceDateWindow.today, attendanceDateWindow.yesterday, dateFilter, eventFilter, records, search]);

  const clearFilters = () => {
    setSearch('');
    setDateFilter('');
    setEventFilter('all');
  };

  const hasFilters = Boolean(search || dateFilter || eventFilter !== 'all');

  return (
    <UserLayout
      title="Attendance Records"
      subtitle="View your recent and older attendance logs without edit or delete controls."
    >
      {error && <div className="user-alert user-alert--error">{error}</div>}

      <section className="user-records-card">
        <div className="user-tabbar" role="tablist" aria-label="Attendance record tabs">
          {tabs.map((tab) => (
            <button
              type="button"
              key={tab.id}
              className={activeTab === tab.id ? 'is-active' : ''}
              onClick={() => setActiveTab(tab.id)}
              role="tab"
              aria-selected={activeTab === tab.id}
            >
              {tab.label}
            </button>
          ))}
        </div>

        <div className="user-record-filters">
          <label className="user-search-box">
            <Search size={17} />
            <input
              type="search"
              value={search}
              onChange={(event) => setSearch(event.target.value)}
              placeholder="Search event, organization, session, or status"
            />
          </label>

          <label className="user-filter-control">
            <Calendar size={16} />
            <input type="date" value={dateFilter} onChange={(event) => setDateFilter(event.target.value)} />
          </label>

          <label className="user-filter-control">
            <Filter size={16} />
            <select value={eventFilter} onChange={(event) => setEventFilter(event.target.value)}>
              <option value="all">All Events</option>
              {eventOptions.map((event) => (
                <option key={event} value={event}>
                  {event}
                </option>
              ))}
            </select>
          </label>

          {hasFilters && (
            <button type="button" className="user-clear-btn" onClick={clearFilters}>
              <X size={15} />
              Clear
            </button>
          )}
        </div>

        <div className="user-table-wrap">
          {loading ? (
            <div className="user-empty-state">Loading attendance records...</div>
          ) : filteredRecords.length ? (
            <table className="user-data-table">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Event / Organization</th>
                  <th>Session</th>
                  <th>Time In</th>
                  <th>Status</th>
                  <th>Time Out</th>
                  <th>Status Out</th>
                </tr>
              </thead>
              <tbody>
                {filteredRecords.map((record) => (
                  <tr key={record.id}>
                    <td data-label="Date">{formatDate(record.date)}</td>
                    <td data-label="Event / Organization">
                      <div className="user-stacked-cell">
                        <strong>{record.event || emptyValue}</strong>
                        <small>{record.organization_office || emptyValue}</small>
                      </div>
                    </td>
                    <td data-label="Session">{record.session || emptyValue}</td>
                    <td data-label="Time In">{formatTime12(record.time_in)}</td>
                    <td data-label="Status">
                      <span className={`user-status-badge is-${statusClass(record.status)}`}>{record.status || emptyValue}</span>
                    </td>
                    <td data-label="Time Out">{formatTime12(record.time_out)}</td>
                    <td data-label="Status Out">
                      <span className={`user-status-badge is-${statusClass(record.status_out)}`}>{record.status_out || 'No Timeout'}</span>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          ) : (
            <div className="user-empty-state">No attendance records found for this view.</div>
          )}
        </div>
      </section>
    </UserLayout>
  );
}
