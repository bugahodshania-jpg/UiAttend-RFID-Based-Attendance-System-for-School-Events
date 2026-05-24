import React, { useEffect, useMemo, useState } from 'react';
import { Link } from 'react-router-dom';
import { AlertCircle, CheckCircle, ListChecks, Radio, RefreshCw, Search, UserRound, X } from 'lucide-react';
import Sidebar from '../../components/Sidebar.jsx';
import Header from '../../components/Navbar.jsx';
import { API_BASE_URL } from '../../config/api.js';
import usePersistedSidebar from '../../hooks/usePersistedSidebar.js';
import '../../styles/Admin_Dashboard/AdminDashboard.css';

const emptyValue = '-';

function formatTime12(value) {
  if (!value) return emptyValue;
  const match = String(value).match(/^(\d{1,2}):(\d{2})/);
  if (!match) return String(value);
  let hour = Number.parseInt(match[1], 10);
  const minute = match[2];
  const period = hour >= 12 ? 'PM' : 'AM';
  hour %= 12;
  if (hour === 0) hour = 12;
  return `${hour}:${minute} ${period}`;
}

function statusClass(value) {
  return String(value || 'none').toLowerCase().replace(/\s+/g, '-');
}

function formatAttendees(value) {
  const raw = String(value || 'ALL').trim();
  if (!raw || raw.toUpperCase() === 'ALL') return 'ALL Students';
  return raw;
}

function formatEventWithAttendees(event, attendees) {
  return `${event || 'Active event'} (${formatAttendees(attendees)})`;
}

function formatType(value) {
  return value === 'OUT' ? 'OUT' : 'IN';
}

function subtractMinutes(value, minutes) {
  if (!value) return null;
  const match = String(value).match(/^(\d{1,2}):(\d{2})/);
  if (!match) return null;
  const hour = Number.parseInt(match[1], 10);
  const minute = Number.parseInt(match[2], 10);
  const totalMinutes = Math.max(0, hour * 60 + minute - minutes);
  const nextHour = Math.floor(totalMinutes / 60);
  const nextMinute = totalMinutes % 60;
  return `${String(nextHour).padStart(2, '0')}:${String(nextMinute).padStart(2, '0')}:00`;
}

function buildActiveConfigNote(config) {
  if (!config) return 'No active time configuration is currently available.';
  if (config.in_out === 'OUT') {
    return 'This timeline shows checkout status markers. Early grace period, late, and absent notes apply to IN attendance scanning.';
  }

  const earlyGraceStart = subtractMinutes(config.present_start, 60);
  const earlyGraceText = earlyGraceStart ? formatTime12(earlyGraceStart) : '1 hour before Present time';
  const lateText = config.late_start ? formatTime12(config.late_start) : 'the Late start time';
  const absentText = config.absent_start ? formatTime12(config.absent_start) : 'the Absent start time';

  return `Early grace period opens at ${earlyGraceText}. Late starts at ${lateText}, and Absent starts at ${absentText}.`;
}

function displayScanStatus(record) {
  if (!record) return null;
  if (record.in_out === 'OUT') {
    if (record.status_out === 'Timed Out') return 'Timeout';
    if (record.status_out === 'No Timeout') return 'No timeout';
    return record.status_out || 'No timeout';
  }
  return record.status || emptyValue;
}

function displayStatusClass(record) {
  if (!record) return 'none';
  return statusClass(displayScanStatus(record));
}

function formatSchoolId(value) {
  const raw = String(value || '')
    .toUpperCase()
    .replace(/[^0-9A-Z]/g, '')
    .slice(0, 8);
  const first = raw.slice(0, 4);
  const second = raw.slice(4);
  if (!first) return '';
  return second ? `${first}-${second}` : first;
}

export default function LiveAttendance() {
  const { sidebarOpen, toggleSidebar } = usePersistedSidebar();
  const [records, setRecords] = useState([]);
  const [latest, setLatest] = useState(null);
  const [activeConfig, setActiveConfig] = useState(null);
  const [loading, setLoading] = useState(true);
  const [notice, setNotice] = useState(null);
  const [manualForm, setManualForm] = useState({ school_id: '' });
  const [manualSaving, setManualSaving] = useState(false);
  const [dismissedLatestId, setDismissedLatestId] = useState(null);
  const [cancelSaving, setCancelSaving] = useState(false);

  const loadLiveAttendance = async () => {
    try {
      setLoading(true);
      const response = await fetch(`${API_BASE_URL}/api/live_attendance.php`, {
        credentials: 'include',
      });
      const result = await response.json();
      if (!response.ok || !result.success) {
        throw new Error(result.message || 'Could not load live attendance');
      }
      setRecords(result.data.records || []);
      setLatest(result.data.latest || null);
      setActiveConfig(result.data.activeConfig || null);
    } catch (error) {
      setNotice({ type: 'error', message: error.message || 'Unable to reach the server.' });
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    loadLiveAttendance();
    const interval = window.setInterval(loadLiveAttendance, 5000);
    return () => window.clearInterval(interval);
  }, []);

  const stats = useMemo(() => {
    const inRecords = records.filter((record) => record.in_out !== 'OUT');
    const outRecords = records.filter((record) => record.in_out === 'OUT');
    const present = inRecords.filter((record) => record.status === 'Present').length;
    const late = inRecords.filter((record) => record.status === 'Late').length;
    const absent = inRecords.filter((record) => record.status === 'Absent').length;
    const timeout = outRecords.filter((record) => record.status_out === 'Timed Out').length;
    return { present, late, absent, timeout, total: records.length, isOut: activeConfig?.in_out === 'OUT' };
  }, [records, activeConfig]);
  const displayedLatest = latest && latest.id !== dismissedLatestId ? latest : null;

  const submitManualAttendance = async (event) => {
    event.preventDefault();
    if (!manualForm.school_id.trim()) {
      setNotice({ type: 'error', message: 'School ID is required.' });
      return;
    }

    try {
      setManualSaving(true);
      setNotice(null);
      const response = await fetch(`${API_BASE_URL}/api/manual_attendance.php`, {
        method: 'POST',
        credentials: 'include',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          school_id: manualForm.school_id.trim(),
        }),
      });
      const result = await response.json();
      if (!response.ok || !result.success) {
        throw new Error(result.message || 'Could not record manual attendance.');
      }
      setNotice({ type: 'success', message: 'Manual attendance recorded using the active configuration.' });
      setTimeout(() => setNotice(null), 3000);
      setManualForm({ school_id: '' });
      await loadLiveAttendance();
    } catch (error) {
      setNotice({ type: 'error', message: error.message || 'Could not record manual attendance.' });
    } finally {
      setManualSaving(false);
    }
  };

  const cancelLatestAttendance = async () => {
    if (!displayedLatest?.id) return;

    const verification = window.prompt(
      'Type "cancel" to confirm cancelling this attendance record.'
    );
    if (verification === null) return;
    if (verification.trim().toLowerCase() !== 'cancel') {
      setNotice({ type: 'error', message: 'Cancellation stopped. Type "cancel" correctly to continue.' });
      return;
    }

    try {
      setCancelSaving(true);
      setNotice(null);
      const response = await fetch(`${API_BASE_URL}/api/cancel_attendance.php`, {
        method: 'POST',
        credentials: 'include',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ attendance_id: displayedLatest.id }),
      });
      const result = await response.json();
      if (!response.ok || !result.success) {
        throw new Error(result.message || 'Could not cancel attendance record.');
      }

      setDismissedLatestId(displayedLatest.id);
      setNotice({ type: 'success', message: 'Attendance record cancelled. Scanning remains active.' });
      setTimeout(() => setNotice(null), 3000);
      await loadLiveAttendance();
    } catch (error) {
      setNotice({ type: 'error', message: error.message || 'Could not cancel attendance record.' });
    } finally {
      setCancelSaving(false);
    }
  };

  return (
    <div className="admin-dashboard admin-list-page">
      <Sidebar isOpen={sidebarOpen} toggleSidebar={toggleSidebar} />

      <div className={`main-content-wrapper ${!sidebarOpen ? 'sidebar-closed' : ''}`}>
        <Header toggleSidebar={toggleSidebar} />

        <main className="main-content admin-list-main live-attendance-page">
          <header className="admin-list-header">
            <div>
              <h1 className="dashboard-title">Live Attendance View</h1>
              <p className="dashboard-subtitle">The table updates automatically every few seconds while attendance monitoring is active.
</p>
            </div>
            <div className="live-attendance-actions">
              <button type="button" className="admin-secondary-action" onClick={loadLiveAttendance} disabled={loading}>
                <RefreshCw size={17} className={loading ? 'spin-icon' : ''} />
                Refresh
              </button>
            </div>
          </header>

          <form className="live-manual-card" onSubmit={submitManualAttendance}>
            <label>
              <span>School ID</span>
              <div>
                <Search size={16} />
                <input
                  value={manualForm.school_id}
                  onChange={(event) => setManualForm((current) => ({ ...current, school_id: formatSchoolId(event.target.value) }))}
                  placeholder="e.g. 2024-0001"
                  inputMode="numeric"
                  maxLength={9}
                />
              </div>
            </label>
            <button type="submit" className="export-btn" disabled={manualSaving}>
              <ListChecks size={17} />
              {manualSaving ? 'Recording...' : 'Record Attendance'}
            </button>
          </form>

          {notice && (
            <div className={`notification ${notice.type} notification--dismissible`} role="alert">
              {notice.type === 'success' ? <CheckCircle /> : <AlertCircle />}
              <span>{notice.message}</span>
              <button type="button" onClick={() => setNotice(null)} aria-label="Dismiss notification">
                <X size={16} />
              </button>
            </div>
          )}

          <section className="live-student-card" aria-label="Latest scanned student information">
            <h2>Student Information</h2>
            <div className="live-student-layout">
              <div className="live-student-photo-frame">
                {displayedLatest?.student_image ? (
                  <img className="live-student-photo" src={displayedLatest.student_image} alt={`${displayedLatest.full_name || 'Student'} registered capture`} />
                ) : (
                  <div className="live-student-photo-placeholder">
                    <UserRound size={112} strokeWidth={1.15} />
                  </div>
                )}
              </div>
              <div className="live-student-info">
                <div className={`live-student-name ${!displayedLatest ? 'is-empty' : ''}`}>
                  {displayedLatest?.full_name || 'Waiting for ID...'}
                </div>
                <div className="live-student-fields">
                  <InfoField label="School ID" value={displayedLatest?.school_id} />
                  <InfoField label="RFID UID." value={displayedLatest?.rfid} />
                  <InfoField label="Program" value={displayedLatest?.program} />
                  <InfoField label="Year Level" value={displayedLatest?.year_level} />
                  <InfoField label="Sex" value={displayedLatest?.sex} />
                  <InfoField label="Session" value={displayedLatest?.session || activeConfig?.session} />
                  <InfoField label="Type" value={displayedLatest ? formatType(displayedLatest.in_out) : activeConfig ? formatType(activeConfig.in_out) : null} />
                  <InfoField label="Time" value={displayedLatest ? formatTime12(displayedLatest.time) : null} />
                </div>
              </div>
            </div>
            <div className="live-student-footer">
              <div className={`live-student-status ${displayStatusClass(displayedLatest)} ${!displayedLatest ? 'is-waiting' : ''}`}>
                <strong>{displayScanStatus(displayedLatest) || 'Waiting to scan...'}</strong>
              </div>
              <button
                type="button"
                className="live-student-cancel"
                onClick={cancelLatestAttendance}
                disabled={!displayedLatest || cancelSaving}
              >
                <X size={17} />
                {cancelSaving ? 'Cancelling...' : 'Cancel'}
              </button>
            </div>
          </section>

          <section className="live-config-card" aria-label="Active time configuration">
            <div>
              <span>Active Time Configuration</span>
              <strong>
                {activeConfig
                  ? `${formatEventWithAttendees(activeConfig.event, activeConfig.attendees)} · ${activeConfig.session || 'Session'} · ${formatType(activeConfig.in_out)}`
                  : 'No active configuration'}
              </strong>
            </div>
            <div className="live-config-times">
              <div className="live-config-timeline" aria-label="Present late absent timeline">
                <ConfigTime label="Present" value={activeConfig?.present_start} tone="present" />
                <ConfigTime label="Late" value={activeConfig?.late_start} tone="late" />
                <ConfigTime label="Absent" value={activeConfig?.absent_start} tone="absent" />
              </div>
              <p className="live-config-note">{buildActiveConfigNote(activeConfig)}</p>
            </div>
          </section>

          <section className="admin-summary-grid live-summary-grid" aria-label="Live attendance summary">
            {[
              ...(stats.isOut
                ? [
                    ['Timeout', stats.timeout],
                    ['No timeout', Math.max(0, stats.total - stats.timeout)],
                  ]
                : [
                    ['Present', stats.present],
                    ['Late', stats.late],
                    ['Absent', stats.absent],
                  ]),
              ['Total Scans', stats.total],
            ].map(([label, value]) => (
              <div className="admin-summary-tile" key={label}>
                <span className="admin-summary-icon admin-summary-icon--blue">
                  <Radio size={18} />
                </span>
                <div>
                  <p>{label}</p>
                  <strong>{value}</strong>
                </div>
              </div>
            ))}
          </section>

          <section className="admin-list-card attendance-records-card">
            <div className="admin-list-toolbar">
              <div>
                <h2>Attendance Today
</h2>
                <p>
                  {activeConfig
                    ? `${formatEventWithAttendees(activeConfig.event, activeConfig.attendees)} · ${activeConfig.session || 'Session'} · ${formatType(activeConfig.in_out)}`
                    : 'No active configuration found for today.'}
                </p>
              </div>
              <Link className="admin-secondary-action" to="/admin/attendance-logs?date=today">
                <ListChecks size={17} />
                View All Today
              </Link>
            </div>
            <div className="admin-table-wrap">
              {records.length ? (
                <table className="admin-data-table admin-data-table--attendance live-attendance-table">
                  <thead>
                    <tr>
                      <th>School ID</th>
                      <th>Full Name</th>
                      <th>RFID</th>
                      <th>Sex</th>
                      <th>Event</th>
                      <th>Session</th>
                      <th>Type</th>
                      <th>Time</th>
                      <th>Status</th>
                    </tr>
                  </thead>
                  <tbody>
                    {records.map((record) => (
                      <tr key={record.id}>
                        <td>{record.school_id || emptyValue}</td>
                        <td>
                          <div className="admin-person-cell">
                            <span>{record.full_name || emptyValue}</span>
                            <small>{record.program || 'No program'}</small>
                          </div>
                        </td>
                        <td>{record.rfid || emptyValue}</td>
                        <td>{record.sex || emptyValue}</td>
                        <td>{record.event || emptyValue}</td>
                        <td>{record.session || emptyValue}</td>
                        <td>{formatType(record.in_out)}</td>
                        <td>{formatTime12(record.time)}</td>
                        <td>
                          <span className={`status-badge ${displayStatusClass(record)}`}>{displayScanStatus(record) || emptyValue}</span>
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              ) : (
                <div className="no-records">
                  <Radio />
                  <p>No attendance recorded today.</p>
                </div>
              )}
            </div>
          </section>
        </main>
      </div>
    </div>
  );
}

function InfoField({ label, value }) {
  return (
    <div className="live-student-field">
      <span>{label}</span>
      <strong>{value || emptyValue}</strong>
    </div>
  );
}

function ConfigTime({ label, value, tone }) {
  return (
    <div className={`live-config-time is-${tone}`}>
      <i aria-hidden="true" />
      <span>{label}</span>
      <strong>{value ? formatTime12(value) : emptyValue}</strong>
    </div>
  );
}
