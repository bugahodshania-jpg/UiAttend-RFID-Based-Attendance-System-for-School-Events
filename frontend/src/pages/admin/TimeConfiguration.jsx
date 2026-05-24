import React, { useState, useEffect, useMemo, useCallback } from 'react';
import Sidebar from '../../components/Sidebar';
import Header from '../../components/Navbar';
import {
  Clock,
  Calendar,
  Settings,
  Save,
  History,
  Plus,
  Trash2,
  Edit2,
  AlertCircle,
  CheckCircle,
  Info,
  Lightbulb,
  UserX,
  Pencil,
  X,
  ChevronDown,
  TrendingUp,
  Archive,
  Calendar as CalendarIcon,
  Users,
  Power,
  PowerOff,
} from 'lucide-react';
import { API_BASE_URL } from '../../config/api.js';
import usePersistedSidebar from '../../hooks/usePersistedSidebar.js';
import '../../styles/Admin_Dashboard/AdminDashboard.css';
import '../../styles/Admin_Dashboard/TimeConfiguration.css';

const EVENT_PRESETS = ['LCO Days', 'Regular Classes', 'Exam Week', 'Orientation', 'Sports Week'];
const ORG_PRESETS = ['IT Department', 'Main Office', 'Registrar', 'Student Affairs', 'Academic Office'];
const PROGRAM_OPTIONS = [
  { value: 'BSIT', label: 'BSIT - BS Information Technology' },
  { value: 'BSEE', label: 'BSEE - BS Electrical Engineering' },
  { value: 'BSCPE', label: 'BSCPE - BS Computer Engineering' },
  { value: 'BSA', label: 'BSA - BS Accountancy' },
  { value: 'BSBA', label: 'BSBA - BS Business Administration' },
  { value: 'BSE', label: 'BSE - BS Entrepreneurship' },
  { value: 'BSTM', label: 'BSTM - BS Tourism' },
  { value: 'BSHM', label: 'BSHM - BS Hospitality Management' },
  { value: 'BSITECH', label: 'BSITECH - BS Industrial Technology' },
  { value: 'BTVTE', label: 'BTVTE - BT Vocational Teacher Education' },
  { value: 'BTLE', label: 'BTLE - BT Livelihood Education' },
];
const COLLEGE_OPTIONS = [
  { value: 'CEIT', label: 'CEIT - College of Engineering and Information Technology' },
  { value: 'CBA', label: 'CBA - College of Business and Accountancy' },
  { value: 'CTHM', label: 'CTHM - College of Tourism and Hospitality Management' },
  { value: 'CITTE', label: 'CITTE - College of Industrial Technology and Teacher Education' },
];

function localIsoDate(d = new Date()) {
  const y = d.getFullYear();
  const m = String(d.getMonth() + 1).padStart(2, '0');
  const day = String(d.getDate()).padStart(2, '0');
  return `${y}-${m}-${day}`;
}

/** @param {string} iso YYYY-MM-DD */
function addDaysIso(iso, days) {
  const [y, mo, da] = iso.split('-').map((n) => parseInt(n, 10));
  const dt = new Date(y, mo - 1, da);
  dt.setDate(dt.getDate() + days);
  return localIsoDate(dt);
}

const DEFAULT_FORM = {
  present_start: '07:30',
  late_start: '07:45',
  absent_start: '08:00',
  event_date: '',
  event: '',
  organization_office: '',
  session: 'Morning',
  in_out: 'IN',
  attendees_type: 'ALL',
  attendees_values: [],
  grace_period_minutes: 0,
  auto_mark_absent: true,
  manual_override_allowed: false,
  updated_by_ref: '',
};

function to12h(hhmm) {
  if (!hhmm || typeof hhmm !== 'string') return '—';
  const parts = hhmm.trim().split(':');
  if (parts.length < 2) return hhmm;
  let h = parseInt(parts[0], 10);
  const m = parts[1].slice(0, 2).padStart(2, '0');
  if (Number.isNaN(h)) return hhmm;
  const ap = h >= 12 ? 'PM' : 'AM';
  h = h % 12;
  if (h === 0) h = 12;
  return `${h}:${m} ${ap}`;
}

function hmShort(iso) {
  if (!iso) return '—';
  return String(iso).slice(0, 5);
}

function parseHmToMinutes(hhmm, fallback) {
  if (!hhmm || typeof hhmm !== 'string') return fallback;
  const [hoursRaw, minutesRaw] = hhmm.trim().split(':');
  const hours = Number.parseInt(hoursRaw, 10);
  const minutes = Number.parseInt(minutesRaw, 10);
  if (!Number.isFinite(hours) || !Number.isFinite(minutes)) return fallback;
  return hours * 60 + minutes;
}

function formatMinutesLabel(totalMinutes) {
  const minutesInDay = 24 * 60;
  const normalized = ((Math.round(totalMinutes) % minutesInDay) + minutesInDay) % minutesInDay;
  const hours = Math.floor(normalized / 60);
  const minutes = normalized % 60;
  return to12h(`${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}`);
}

function formatInOut(v) {
  if (v === 'IN') return 'Check-IN';
  if (v === 'OUT') return 'Check-OUT';
  return v || '—';
}

function parseAttendeesValue(value) {
  const raw = String(value || 'ALL').trim();
  if (!raw || raw.toUpperCase() === 'ALL') {
    return { type: 'ALL', values: [] };
  }
  const values = raw
    .split(',')
    .map((part) => part.trim())
    .filter(Boolean);
  const collegeValues = new Set(COLLEGE_OPTIONS.map((option) => option.value));
  const type = values.length && values.every((item) => collegeValues.has(item)) ? 'COLLEGE' : 'PROGRAM';
  return { type, values };
}

function buildAttendeesValue(type, values) {
  if (type === 'ALL') return 'ALL';
  return values.length ? values.join(',') : 'ALL';
}

function formatAttendees(value) {
  const raw = String(value || 'ALL').trim();
  if (!raw || raw.toUpperCase() === 'ALL') return 'ALL Students';
  return raw;
}

function formatEventWithAttendees(event, attendees) {
  return `${event || 'Schedule'} (${formatAttendees(attendees)})`;
}

function formatHistoryDate(iso) {
  if (iso == null || iso === '') return <span style={{ color: '#94a3b8' }}>—</span>;
  const s = String(iso).replace(' ', 'T');
  const d = new Date(s);
  if (Number.isNaN(d.getTime()) || s.length < 10) return <span style={{ color: '#94a3b8' }}>—</span>;
  const date = d.toLocaleDateString('en-PH', { timeZone: 'Asia/Manila', year: 'numeric', month: 'short', day: 'numeric' });
  const time = d.toLocaleTimeString('en-PH', { timeZone: 'Asia/Manila', hour: 'numeric', minute: '2-digit', hour12: true });
  return (
    <>
      <div>{date}</div>
      <div style={{ fontSize: '0.75rem', color: '#94a3b8' }}>{time}</div>
    </>
  );
}

/** Enhanced Timeline Visualization Component */
function EnhancedTimelineVisualization({ presentHm, lateHm, absentHm, eventName, organization, session, date, attendees }) {
  const presentTime = to12h(presentHm);
  const lateTime = to12h(lateHm);
  const absentTime = to12h(absentHm);

  const presentMinutes = parseHmToMinutes(presentHm, 7 * 60 + 30);
  const lateMinutes = parseHmToMinutes(lateHm, presentMinutes + 15);
  const absentMinutes = parseHmToMinutes(absentHm, lateMinutes + 15);
  const markerMinutes = [presentMinutes, lateMinutes, absentMinutes];
  const firstMinute = Math.min(...markerMinutes);
  const lastMinute = Math.max(...markerMinutes);
  const timeSpan = Math.max(lastMinute - firstMinute, 45);
  const timelinePad = Math.max(15, Math.round(timeSpan * 0.18));
  const timelineStart = firstMinute - timelinePad;
  const timelineEnd = lastMinute + timelinePad;
  const timelineRange = timelineEnd - timelineStart;

  const getPosition = (minutes) => {
    const rawPosition = ((minutes - timelineStart) / timelineRange) * 100;
    return Math.min(100, Math.max(0, rawPosition));
  };

  const presentPos = getPosition(presentMinutes);
  const latePos = getPosition(lateMinutes);
  const absentPos = getPosition(absentMinutes);
  const presentWidth = latePos;
  const lateWidth = Math.max(0, absentPos - latePos);
  const absentWidth = Math.max(0, 100 - absentPos);
  const milestones = [
    { key: 'present', label: 'Present', time: presentTime, position: presentPos },
    { key: 'late', label: 'Late', time: lateTime, position: latePos },
    { key: 'absent', label: 'Absent', time: absentTime, position: absentPos },
  ];

  return (
    <div className="tc2-timeline-enhanced">
      {/* Timeline Header with Event Info */}
      <div className="tc2-timeline-header">
        <div className="tc2-timeline-event-info">
          <h3 className="tc2-timeline-event-name">{formatEventWithAttendees(eventName || 'Schedule Timeline', attendees)}</h3>
          {organization && <span className="tc2-timeline-org">{organization}</span>}
        </div>
        <div className="tc2-timeline-metadata">
          <span className="tc2-timeline-session">{session}</span>
          <span className="tc2-timeline-type">{formatInOut('IN')}</span>
          {date && <span className="tc2-timeline-date">{date}</span>}
        </div>
      </div>

      {/* Main Timeline Bar */}
      <div className="tc2-timeline-bar-container">
        <div className="tc2-timeline-axis tc2-timeline-axis--top" aria-hidden="true">
          <span>{formatMinutesLabel(timelineStart)}</span>
          <span>{formatMinutesLabel(timelineEnd)}</span>
        </div>
        <div className="tc2-timeline-track">
          <div 
            className="tc2-timeline-progress present" 
            style={{ width: `${presentWidth}%` }}
          />
          <div 
            className="tc2-timeline-progress late" 
            style={{ left: `${latePos}%`, width: `${lateWidth}%` }}
          />
          <div 
            className="tc2-timeline-progress absent" 
            style={{ left: `${absentPos}%`, width: `${absentWidth}%` }}
          />
          
          {/* Timeline Markers */}
          <div className="tc2-timeline-markers">
            {milestones.map((milestone) => (
              <div
                key={milestone.key}
                className={`tc2-marker ${milestone.key}-marker`}
                style={{ left: `${milestone.position}%` }}
              >
                <div className={`tc2-marker-dot ${milestone.key}-dot`} />
                <div className="tc2-marker-copy">
                  <div className="tc2-marker-label">{milestone.label}</div>
                  <div className="tc2-marker-time">{milestone.time}</div>
                </div>
              </div>
            ))}
          </div>
        </div>
      </div>

      <div className="tc2-timeline-note">
        <AlertCircle size={18} aria-hidden />
        <p>
          Scans are marked on time before {lateTime}, late from {lateTime} to {absentTime}, and absent after {absentTime}.
        </p>
      </div>
    </div>
  );
}

/** Tab Navigation Component */
function TableTabNavigation({ activeTab, onTabChange, counts }) {
  const tabs = [
    { id: 'recent', label: 'Recent Configurations', icon: TrendingUp, count: counts.recent },
    { id: 'old', label: 'Old Configurations', icon: Archive, count: counts.old },
    { id: 'incoming', label: 'Incoming Events', icon: CalendarIcon, count: counts.incoming },
  ];

  return (
    <div className="tc2-tab-navigation">
      {tabs.map((tab) => {
        const Icon = tab.icon;
        const isActive = activeTab === tab.id;
        return (
          <button
            key={tab.id}
            className={`tc2-tab-button ${isActive ? 'active' : ''}`}
            onClick={() => onTabChange(tab.id)}
            role="tab"
            aria-selected={isActive}
            aria-controls={`${tab.id}-panel`}
          >
            <Icon size={18} />
            <span className="tc2-tab-label">{tab.label}</span>
            {tab.count > 0 && <span className="tc2-tab-count">{tab.count}</span>}
          </button>
        );
      })}
    </div>
  );
}

/** Unified Table Component */
function isConfigActive(config) {
  return String(config?.status || '').toLowerCase() === 'active';
}

function sortActiveFirst(configs) {
  return [...configs].sort((a, b) => Number(isConfigActive(b)) - Number(isConfigActive(a)));
}

function ConfigurationTable({ configs, type, onEdit, onDelete, onHistory, onToggleStatus, serverToday }) {
  if (!configs || configs.length === 0) {
    return (
      <div className="tc2-empty-state">
        <Calendar size={48} strokeWidth={1.25} />
        <p>No {type} configurations available</p>
      </div>
    );
  }

  const showDateColumn = type !== 'recent';
  const canToggleStatus = type === 'recent' || type === 'incoming';

  return (
    <div className="tc2-table-container" role="tabpanel" id={`${type}-panel`}>
      <div className="tc2-table-scroll">
        <table className={`tc2-table unified-table unified-table--${type}`}>
          <thead>
            <tr>
              {showDateColumn && <th className="tc2-th-numeric">Event Date</th>}
              <th>Event / Organization</th>
              <th>Session</th>
              <th>Type</th>
              <th>Attendees</th>
              <th className="tc2-th-numeric">Present</th>
              <th className="tc2-th-numeric">Late</th>
              <th className="tc2-th-numeric">Absent</th>
              <th>Updated By</th>
              <th className="tc2-th-actions">Actions</th>
            </tr>
          </thead>
          <tbody>
            {sortActiveFirst(configs).map((config) => {
              const active = isConfigActive(config);
              return (
              <tr key={config.id} className={`${type === 'recent' ? 'tc2-row-recent' : ''} ${active ? 'tc2-row-active' : ''}`}>
                {showDateColumn && (
                  <td className="tc2-td-numeric tc2-td-date" data-label="Event Date">
                    {config.event_date ? String(config.event_date).slice(0, 10) : '—'}
                  </td>
                )}
                <td data-label="Event / Organization">
                  <div className="tc2-event-org-stack">
                    <div className="tc2-event-org-name">
                      {config.event || '—'}
                      {active && <span className="tc2-active-pill">Active</span>}
                    </div>
                    <div className="tc2-event-org-sub">{config.organization_office || '—'}</div>
                  </div>
                </td>
                <td data-label="Session">{config.session || '—'}</td>
                <td data-label="Type">{formatInOut(config.in_out)}</td>
                <td data-label="Attendees">
                  <span className="tc2-attendees-pill">{formatAttendees(config.attendees)}</span>
                </td>
                <td className="tc2-td-numeric" data-label="Present">
                  <span className="tc2-t-present">{to12h(hmShort(config.present_start))}</span>
                </td>
                <td className="tc2-td-numeric" data-label="Late">
                  <span className="tc2-t-late">{to12h(hmShort(config.late_start))}</span>
                </td>
                <td className="tc2-td-numeric" data-label="Absent">
                  <span className="tc2-t-absent">{to12h(hmShort(config.absent_start))}</span>
                </td>
                <td data-label="Updated By">
                  <div className="tc2-event-org-stack">
                    <div className="tc2-event-org-name">{config.updated_by_username || '—'}</div>
                    <div className="tc2-event-org-sub">{config.updated_by_employee_id || config.updated_by_school_id || config.updated_by_ref || ''}</div>
                  </div>
                </td>
                <td className="tc2-td-actions" data-label="Actions">
                  <button
                    type="button"
                    className="tc2-icon-action tc2-icon-history"
                    title="History"
                    onClick={() => onHistory(config)}
                  >
                    <History size={17} />
                  </button>
                  {canToggleStatus && (
                    <button
                      type="button"
                      className={`tc2-icon-action ${active ? 'tc2-icon-end' : 'tc2-icon-activate'}`}
                      title={active ? 'End Event' : 'Activate Event'}
                      aria-label={active ? 'End active event' : 'Activate event'}
                      onClick={() => onToggleStatus(config, active ? 'deactivate' : 'activate')}
                    >
                      {active ? <PowerOff size={17} /> : <Power size={17} />}
                    </button>
                  )}
                  <button
                    type="button"
                    className="tc2-icon-action"
                    title="Edit"
                    onClick={() => onEdit(config)}
                  >
                    <Edit2 size={17} />
                  </button>
                  <button
                    type="button"
                    className={`tc2-icon-action tc2-icon-danger ${type === 'old' ? 'is-disabled' : ''}`}
                    title={type === 'old' ? 'Delete is not allowed' : 'Delete'}
                    aria-label={type === 'old' ? 'Delete is not allowed' : 'Delete configuration'}
                    disabled={type === 'old'}
                    onClick={() => {
                      if (type !== 'old') onDelete(config.id);
                    }}
                  >
                    <Trash2 size={17} />
                  </button>
                </td>
              </tr>
              );
            })}
          </tbody>
        </table>
      </div>
    </div>
  );
}

function EventOrgStack({ event, organization }) {
  return (
    <div className="tc2-event-org-stack">
      <div className="tc2-event-org-name">{event || '—'}</div>
      <div className="tc2-event-org-sub">{organization || '—'}</div>
    </div>
  );
}

function histPair(oldVal, newVal) {
  const formatValue = (value) => {
    if (value == null || value === '') return '—';
    const s = String(value);
    if (/^\d{2}:\d{2}(:\d{2})?$/.test(s)) {
      return to12h(s.slice(0, 5));
    }
    return s;
  };
  const o = formatValue(oldVal);
  const n = formatValue(newVal);
  if (o === n) return n;
  return `${o} → ${n}`;
}

function mergeOptions(presets, configs, field, current) {
  const set = new Set(presets);
  configs.forEach((c) => {
    const val = c[field];
    if (val) set.add(val);
  });
  if (current) set.add(current);
  return Array.from(set).sort((a, b) => a.localeCompare(b));
}

function configToForm(config, serverTodayFallback) {
  const ed =
    config.event_date && String(config.event_date).length >= 10
      ? String(config.event_date).slice(0, 10)
      : serverTodayFallback || localIsoDate();
  const attendees = parseAttendeesValue(config.attendees);
  return {
    present_start: config.present_start?.substring(0, 5) || '07:30',
    late_start: config.late_start?.substring(0, 5) || '07:45',
    absent_start: config.absent_start?.substring(0, 5) || '08:00',
    event_date: ed,
    event: config.event || '',
    organization_office: config.organization_office || '',
    session: config.session || 'Morning',
    in_out: config.in_out || 'IN',
    attendees_type: attendees.type,
    attendees_values: attendees.values,
    grace_period_minutes:
      config.grace_period_minutes !== undefined && config.grace_period_minutes !== null
        ? Number(config.grace_period_minutes)
        : 5,
    auto_mark_absent: Boolean(config.auto_mark_absent),
    manual_override_allowed: Boolean(config.manual_override_allowed),
    updated_by_ref: config.updated_by_ref != null ? String(config.updated_by_ref) : '',
  };
}

export default function TimeConfiguration() {
  const { sidebarOpen, toggleSidebar } = usePersistedSidebar();
  const [timeConfigs, setTimeConfigs] = useState([]);
  const [serverToday, setServerToday] = useState(null);
  const [configHistory, setConfigHistory] = useState([]);
  const [loading, setLoading] = useState(true);
  const [showFormModal, setShowFormModal] = useState(false);
  const [showHistoryPanel, setShowHistoryPanel] = useState(false);
  const [editingConfig, setEditingConfig] = useState(null);
  const [formData, setFormData] = useState(DEFAULT_FORM);
  const [notification, setNotification] = useState({ show: false, type: '', message: '' });
  const [formError, setFormError] = useState('');
  const [saving, setSaving] = useState(false);
  const [activeTableTab, setActiveTableTab] = useState('recent'); // 'recent', 'old', 'incoming'
  const [historyFilters, setHistoryFilters] = useState({
    search: '',
    session: 'all',
    type: 'all',
    configId: 'all',
  });

  const scheduleMode = useMemo(() => {
    const hasDates =
      Boolean(serverToday) &&
      timeConfigs.length > 0 &&
      timeConfigs.every((c) => typeof c.event_date === 'string' && c.event_date.length >= 10);
    if (!hasDates) {
      return {
        hasEventDates: false,
        recentConfigs: timeConfigs,
        incomingEvents: [],
        oldConfigs: [],
        activeIds: new Set(),
      };
    }
    const today = serverToday;
    const recent = timeConfigs
      .filter((c) => c.event_date === today)
      .sort((a, b) => b.id - a.id);
    const oldConfigs = timeConfigs
      .filter((c) => c.event_date < today)
      .sort((a, b) => b.event_date.localeCompare(a.event_date) || b.id - a.id);
    const incoming = timeConfigs
      .filter((c) => c.event_date > today)
      .sort((a, b) => a.event_date.localeCompare(b.event_date) || a.id - b.id);
    const activeIds = new Set(timeConfigs.filter((c) => isConfigActive(c)).map((c) => c.id));
    return { hasEventDates: true, recentConfigs: recent, incomingEvents: incoming, oldConfigs, activeIds };
  }, [timeConfigs, serverToday]);

  const { hasEventDates, recentConfigs, incomingEvents, oldConfigs, activeIds } = scheduleMode;

  /** Get primary schedule for timeline */
  const primarySchedule = useMemo(() => {
    if (!timeConfigs.length) return null;
    const activeConfig = timeConfigs.find((config) => isConfigActive(config));
    if (activeConfig) return activeConfig;
    if (!hasEventDates) return timeConfigs[0];
    return recentConfigs.length ? recentConfigs[0] : null;
  }, [timeConfigs, hasEventDates, recentConfigs]);

  const previewPresent = primarySchedule ? hmShort(primarySchedule.present_start) : '07:30';
  const previewLate = primarySchedule ? hmShort(primarySchedule.late_start) : '07:45';
  const previewAbsent = primarySchedule ? hmShort(primarySchedule.absent_start) : '08:00';

  const fetchTimeConfigs = useCallback(async () => {
    try {
      setLoading(true);
      const response = await fetch(`${API_BASE_URL}/api/time_config.php`);
      const text = await response.text();
      let result;
      try {
        result = JSON.parse(text);
      } catch {
        console.error('time_config response:', text);
        return;
      }
      if (result.success) {
        setTimeConfigs(result.data || []);
        setServerToday(result.today ?? null);
      } else {
        console.error('Failed to fetch time configs:', result.message);
      }
    } catch (error) {
      console.error('Error fetching time configs:', error);
    } finally {
      setLoading(false);
    }
  }, []);

  const fetchConfigHistory = useCallback(async () => {
    try {
      const response = await fetch(`${API_BASE_URL}/api/time_config_history.php`);
      const text = await response.text();
      let result;
      try {
        result = JSON.parse(text);
      } catch {
        return;
      }
      if (result.success) {
        setConfigHistory(result.data || []);
      }
    } catch (error) {
      console.error('Error fetching config history:', error);
    }
  }, []);

  useEffect(() => {
    fetchTimeConfigs();
    fetchConfigHistory();
  }, [fetchTimeConfigs, fetchConfigHistory]);

  const eventOptions = useMemo(
    () => mergeOptions(EVENT_PRESETS, timeConfigs, 'event', formData.event),
    [timeConfigs, formData.event],
  );

  const orgOptions = useMemo(
    () => mergeOptions(ORG_PRESETS, timeConfigs, 'organization_office', formData.organization_office),
    [timeConfigs, formData.organization_office],
  );

  useEffect(() => {
    if (!showFormModal && !showHistoryPanel) return undefined;
    const onKey = (e) => {
      if (e.key !== 'Escape') return;
      if (showFormModal) {
        setShowFormModal(false);
        setEditingConfig(null);
      } else {
        setShowHistoryPanel(false);
      }
    };
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, [showFormModal, showHistoryPanel]);

  useEffect(() => {
    const locked = showFormModal || showHistoryPanel;
    document.body.style.overflow = locked ? 'hidden' : '';
    return () => {
      document.body.style.overflow = '';
    };
  }, [showFormModal, showHistoryPanel]);

  const showNotification = (type, message) => {
    setNotification({ show: true, type, message });
    setTimeout(() => setNotification({ show: false, type: '', message: '' }), 4000);
    if (type === 'success') {
      setTimeout(() => {
        document.getElementById('tc2-tables-heading')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }, 100);
    }
  };

  const handleInputChange = (e) => {
    const { name, value, type, checked, selectedOptions } = e.target;
    if (name === 'attendees_type') {
      setFormData((prev) => ({
        ...prev,
        attendees_type: value,
        attendees_values: value === 'ALL' ? [] : prev.attendees_values,
      }));
      return;
    }
    if (name === 'attendees_values') {
      if (type === 'checkbox') {
        setFormData((prev) => {
          const currentValues = new Set(prev.attendees_values);
          if (checked) {
            currentValues.add(value);
          } else {
            currentValues.delete(value);
          }
          return {
            ...prev,
            attendees_values: Array.from(currentValues),
          };
        });
        return;
      }
      setFormData((prev) => ({
        ...prev,
        attendees_values: Array.from(selectedOptions).map((option) => option.value),
      }));
      return;
    }
    setFormData((prev) => ({
      ...prev,
      [name]: type === 'checkbox' ? checked : type === 'number' ? Math.max(0, parseInt(value, 10) || 0) : value,
    }));
  };

  const openNewConfiguration = () => {
    setEditingConfig('new');
    const currentDate = serverToday || new Date().toISOString().split('T')[0];
    const defaultDate = addDaysIso(currentDate, 1);
    setFormData({
      ...DEFAULT_FORM,
      event_date: defaultDate,
      event: EVENT_PRESETS[0] || '',
      organization_office: ORG_PRESETS[0] || '',
      updated_by_ref: '',
    });
    setShowFormModal(true);
  };

  const openEditConfiguration = (config) => {
    setEditingConfig(config.id);
    setFormData(configToForm(config, serverToday || new Date().toISOString().split('T')[0]));
    setShowFormModal(true);
  };

  const closeFormModal = () => {
    setShowFormModal(false);
    setEditingConfig(null);
    setFormError('');
  };

  const handleSaveConfig = async () => {
    if (editingConfig !== 'new' && typeof editingConfig !== 'number') {
      showNotification('error', 'Invalid save state. Close and try again.');
      return;
    }

    const configId = editingConfig === 'new' ? null : editingConfig;
    const attendees = buildAttendeesValue(formData.attendees_type, formData.attendees_values);
    const payloadBase = { ...formData, attendees };
    delete payloadBase.attendees_type;
    delete payloadBase.attendees_values;
    const payload = configId != null ? { ...payloadBase, id: configId } : payloadBase;

    try {
      setSaving(true);
      const response = await fetch(`${API_BASE_URL}/api/time_config_save.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      });

      const text = await response.text();
      let result;
      try {
        result = JSON.parse(text);
      } catch {
        showNotification('error', 'Server returned an invalid response. Check PHP error logs.');
        return;
      }

      if (result.success) {
        showNotification('success', 'Configuration saved.');
        closeFormModal();
        fetchTimeConfigs();
        fetchConfigHistory();
      } else {
        if (response.status === 409) {
          setFormError((result.message || 'Duplicate configuration.') + (result.existing_id ? ` (existing #${result.existing_id})` : ''));
        } else {
          showNotification('error', result.message || 'Could not save.');
        }
      }
    } catch (error) {
      console.error(error);
      showNotification('error', 'Could not reach the server.');
    } finally {
      setSaving(false);
    }
  };

  const handleDeleteConfig = async (configId) => {
    if (!confirm('Delete this configuration?')) return;
    try {
      const response = await fetch(`${API_BASE_URL}/api/time_config_delete.php?id=${configId}`, {
        method: 'DELETE',
      });
      const text = await response.text();
      let result;
      try {
        result = JSON.parse(text);
      } catch {
        showNotification('error', 'Invalid delete response.');
        return;
      }
      if (result.success) {
        showNotification('success', 'Deleted.');
        fetchTimeConfigs();
      } else {
        showNotification('error', result.message || 'Could not delete.');
      }
    } catch (error) {
      showNotification('error', 'Request failed.');
    }
  };

  const handleToggleEventStatus = async (config, action) => {
    const isActivate = action === 'activate';
    const message = isActivate
      ? 'Activate this event and end the currently active event?'
      : 'End this active event?';
    if (!confirm(message)) return;

    try {
      const response = await fetch(`${API_BASE_URL}/api/time_config_status.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: config.id, action }),
      });
      const text = await response.text();
      let result;
      try {
        result = JSON.parse(text);
      } catch {
        showNotification('error', 'Invalid activation response.');
        return;
      }

      if (!response.ok || !result.success) {
        showNotification('error', result.message || 'Could not update event status.');
        return;
      }

      showNotification('success', result.message || (isActivate ? 'Event activated.' : 'Event ended.'));
      fetchTimeConfigs();
      fetchConfigHistory();
    } catch (error) {
      showNotification('error', 'Request failed.');
    }
  };

  const openScheduleHistory = (config) => {
    setHistoryFilters({
      search: '',
      session: 'all',
      type: 'all',
      configId: String(config.id),
    });
    setShowHistoryPanel(true);
  };

  const isNewConfig = editingConfig === 'new';

  const historySessions = useMemo(() => {
    const sessions = new Set();
    configHistory.forEach((h) => {
      if (h.new_session) sessions.add(h.new_session);
      if (h.old_session) sessions.add(h.old_session);
    });
    return Array.from(sessions).sort((a, b) => a.localeCompare(b));
  }, [configHistory]);

  const filteredConfigHistory = useMemo(() => {
    const query = historyFilters.search.trim().toLowerCase();
    return configHistory.filter((h) => {
      const oldType = formatInOut(h.old_in_out);
      const newType = formatInOut(h.new_in_out);
      const sessionMatch =
        historyFilters.session === 'all' ||
        h.old_session === historyFilters.session ||
        h.new_session === historyFilters.session;
      const typeMatch = historyFilters.type === 'all' || oldType === historyFilters.type || newType === historyFilters.type;
      const configMatch = historyFilters.configId === 'all' || String(h.config_id) === String(historyFilters.configId);
      const searchable = [
        h.changed_at,
        h.changed_by_username,
        h.old_event,
        h.new_event,
        h.old_organization_office,
        h.new_organization_office,
        h.old_session,
        h.new_session,
        oldType,
        newType,
        h.change_description,
      ]
        .filter(Boolean)
        .join(' ')
        .toLowerCase();
      return configMatch && sessionMatch && typeMatch && (!query || searchable.includes(query));
    });
  }, [configHistory, historyFilters]);

  // Tab counts for badges
  const tabCounts = {
    recent: recentConfigs.length,
    old: oldConfigs.length,
    incoming: incomingEvents.length,
  };

  return (
    <div className="admin-dashboard tc2-page">
      <Sidebar isOpen={sidebarOpen} toggleSidebar={toggleSidebar} />

      <div className={`main-content-wrapper ${!sidebarOpen ? 'sidebar-closed' : ''}`}>
        <Header toggleSidebar={toggleSidebar} />

        <main className="main-content tc2-main">
          <header className="tc2-page-head">
            <div>
              <h1 className="dashboard-title">Time Configuration</h1>
              <p className="dashboard-subtitle tc2-lead">
                Configure attendance schedules by event and session.
              </p>
            </div>
            <div className="tc2-head-actions">
              <button
                type="button"
                className="tc2-btn-secondary"
                onClick={() => {
                  setHistoryFilters({ search: '', session: 'all', type: 'all', configId: 'all' });
                  setShowHistoryPanel(true);
                }}
              >
                <History size={17} />
                History
              </button>
              <button type="button" className="tc2-btn-primary" onClick={openNewConfiguration}>
                <Plus size={17} />
                New Configuration
              </button>
            </div>
          </header>

          {/* Enhanced Timeline Visualization */}
          <section className="tc2-card tc2-timeline-card" aria-labelledby="tc2-timeline-heading">
            <div className="tc2-card-head">
              <div>
                <h2 id="tc2-timeline-heading" className="tc2-card-title">
                  Real-Time Schedule Timeline
                </h2>
                {hasEventDates && serverToday ? (
                  <p className="tc2-preview-date-ref">
                    Current date (Asia/Manila): <strong>{serverToday}</strong>
                  </p>
                ) : null}
              </div>
            </div>
            <div className="tc2-timeline-body">
              {primarySchedule ? (
                <EnhancedTimelineVisualization
                  presentHm={previewPresent}
                  lateHm={previewLate}
                  absentHm={previewAbsent}
                  eventName={primarySchedule.event}
                  organization={primarySchedule.organization_office}
                  session={primarySchedule.session}
                  date={serverToday}
                  attendees={primarySchedule.attendees}
                />
              ) : (
                <div className="tc2-timeline-empty">
                  <Clock size={48} strokeWidth={1.25} />
                  <p>
                    {hasEventDates
                      ? 'No configuration for today’s date. Add one for today or check Incoming Events for future dates.'
                      : 'Save a configuration below to show the active timeline.'}
                  </p>
                </div>
              )}
            </div>
          </section>

          {notification.show && (
            <div className={`notification ${notification.type} notification--dismissible`} role="alert" style={{ marginBottom: '1rem' }}>
              {notification.type === 'success' ? <CheckCircle /> : <AlertCircle />}
              <span>{notification.message}</span>
              <button type="button" onClick={() => setNotification({ show: false, type: '', message: '' })} aria-label="Dismiss notification">
                <X size={16} />
              </button>
            </div>
          )}

          {/* Unified Tables Section with Horizontal Tab Navigation */}
          <section className="tc2-card tc2-unified-tables" aria-labelledby="tc2-tables-heading">
            <div className="tc2-card-head">
              <h2 id="tc2-tables-heading" className="tc2-card-title">
                Schedule Configurations
              </h2>
            </div>
            
            {/* Horizontal Tab Navigation */}
            <TableTabNavigation 
              activeTab={activeTableTab} 
              onTabChange={setActiveTableTab}
              counts={tabCounts}
            />
            
            {/* Tab Panels */}
            <div className="tc2-tab-panels">
              {activeTableTab === 'recent' && (
                <ConfigurationTable
                  configs={recentConfigs}
                  type="recent"
                  onEdit={openEditConfiguration}
                  onDelete={handleDeleteConfig}
                  onHistory={openScheduleHistory}
                  onToggleStatus={handleToggleEventStatus}
                  serverToday={serverToday}
                />
              )}
              
              {activeTableTab === 'old' && (
                <ConfigurationTable
                  configs={oldConfigs}
                  type="old"
                  onEdit={openEditConfiguration}
                  onDelete={handleDeleteConfig}
                  onHistory={openScheduleHistory}
                  onToggleStatus={handleToggleEventStatus}
                  serverToday={serverToday}
                />
              )}
              
              {activeTableTab === 'incoming' && (
                <ConfigurationTable
                  configs={incomingEvents}
                  type="incoming"
                  onEdit={openEditConfiguration}
                  onDelete={handleDeleteConfig}
                  onHistory={openScheduleHistory}
                  onToggleStatus={handleToggleEventStatus}
                  serverToday={serverToday}
                />
              )}
            </div>
          </section>

        </main>
      </div>

      {/* History Modal */}
      {showHistoryPanel && (
        <div
          className="tc2-modal-root tc2-modal-root--below-table"
          role="dialog"
          aria-modal="true"
          aria-labelledby="tc2-hist-title"
        >
          <button
            type="button"
            className="tc2-modal-backdrop"
            aria-label="Close"
            onClick={() => setShowHistoryPanel(false)}
          />
          <div className="tc2-modal-sheet tc2-modal-sheet--wide tc2-modal-sheet--history">
            <div className="tc2-modal-toolbar">
              <div>
                <h2 id="tc2-hist-title" className="tc2-modal-title">
                  Configuration history
                </h2>
                <p className="tc2-modal-subtitle">
                  Showing {filteredConfigHistory.length} of {configHistory.length} history rows
                  {historyFilters.configId !== 'all' ? ' for this schedule' : ''}
                </p>
              </div>
              <button
                type="button"
                className="tc2-modal-close"
                onClick={() => setShowHistoryPanel(false)}
                aria-label="Close"
              >
                <X size={22} />
              </button>
            </div>
            <div className="tc2-modal-body tc2-modal-body--flush tc2-history-body">
              <div className="tc2-history-filters" aria-label="History filters">
                <div className="tc2-history-filter tc2-history-filter--search">
                  <label htmlFor="tc2-history-search">Search</label>
                  <input
                    id="tc2-history-search"
                    type="search"
                    className="tc2-input"
                    value={historyFilters.search}
                    onChange={(e) => setHistoryFilters((prev) => ({ ...prev, search: e.target.value }))}
                    placeholder="Search account, event, organization, or summary"
                  />
                </div>
                <div className="tc2-history-filter">
                  <label htmlFor="tc2-history-session">Session</label>
                  <select
                    id="tc2-history-session"
                    className="tc2-input"
                    value={historyFilters.session}
                    onChange={(e) => setHistoryFilters((prev) => ({ ...prev, session: e.target.value }))}
                  >
                    <option value="all">All sessions</option>
                    {historySessions.map((sessionName) => (
                      <option key={sessionName} value={sessionName}>
                        {sessionName}
                      </option>
                    ))}
                  </select>
                </div>
                <div className="tc2-history-filter">
                  <label htmlFor="tc2-history-type">Type</label>
                  <select
                    id="tc2-history-type"
                    className="tc2-input"
                    value={historyFilters.type}
                    onChange={(e) => setHistoryFilters((prev) => ({ ...prev, type: e.target.value }))}
                  >
                    <option value="all">All types</option>
                    <option value="Check-IN">Check-IN</option>
                    <option value="Check-OUT">Check-OUT</option>
                  </select>
                </div>
                <button
                  type="button"
                  className="tc2-btn-secondary tc2-history-clear"
                  onClick={() => setHistoryFilters({ search: '', session: 'all', type: 'all', configId: 'all' })}
                >
                  Clear
                </button>
              </div>

              {configHistory.length && filteredConfigHistory.length ? (
                <div className="tc2-table-scroll tc2-history-scroll">
                  <table className="tc2-table tc2-table-history">
                    <thead>
                      <tr>
                        <th className="tc2-th-history tc2-th-numeric">Date / time</th>
                        <th className="tc2-th-history">Account</th>
                        <th className="tc2-th-history">Event</th>
                        <th className="tc2-th-history">Organization</th>
                        <th className="tc2-th-history">Session</th>
                        <th className="tc2-th-history">Type</th>
                        <th className="tc2-th-history tc2-th-numeric">Present</th>
                        <th className="tc2-th-history tc2-th-numeric">Late</th>
                        <th className="tc2-th-history tc2-th-numeric">Absent</th>
                        <th className="tc2-th-history tc2-th-summary">Summary</th>
                      </tr>
                    </thead>
                    <tbody>
                      {filteredConfigHistory.map((h) => (
                        <tr key={h.id}>
                          <td className="tc2-td-history tc2-td-numeric tc2-td-nowrap">
                            {formatHistoryDate(h.changed_at)}
                          </td>
                          <td className="tc2-td-history tc2-td-detail">{h.changed_by_username || '—'}</td>
                          <td className="tc2-td-history tc2-td-detail">{histPair(h.old_event, h.new_event)}</td>
                          <td className="tc2-td-history tc2-td-detail">
                            {histPair(h.old_organization_office, h.new_organization_office)}
                          </td>
                          <td className="tc2-td-history tc2-td-detail">{histPair(h.old_session, h.new_session)}</td>
                          <td className="tc2-td-history tc2-td-detail">
                            {histPair(formatInOut(h.old_in_out), formatInOut(h.new_in_out))}
                          </td>
                          <td className="tc2-td-history tc2-td-numeric tc2-td-nowrap">
                            {histPair(h.old_present_start, h.new_present_start)}
                          </td>
                          <td className="tc2-td-history tc2-td-numeric tc2-td-nowrap">
                            {histPair(h.old_late_start, h.new_late_start)}
                          </td>
                          <td className="tc2-td-history tc2-td-numeric tc2-td-nowrap">
                            {histPair(h.old_absent_start, h.new_absent_start)}
                          </td>
                          <td className="tc2-td-history tc2-history-summary">{h.change_description || '—'}</td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              ) : configHistory.length ? (
                <div className="tc2-empty tc2-empty--pad">
                  <History size={28} strokeWidth={1.25} />
                  <p>No history rows match the current filters.</p>
                </div>
              ) : (
                <div className="tc2-empty tc2-empty--pad">
                  <History size={28} strokeWidth={1.25} />
                  <p>No history rows yet (updates are logged when configurations change).</p>
                </div>
              )}
            </div>
          </div>
        </div>
      )}

      {/* Form Modal */}
      {showFormModal && (
        <div className="tc2-modal-root" role="dialog" aria-modal="true" aria-labelledby="tc2-modal-title">
          <button type="button" className="tc2-modal-backdrop" aria-label="Close" onClick={closeFormModal} />
          <div className="tc2-modal-sheet">
            <div className="tc2-modal-toolbar">
              <h2 id="tc2-modal-title" className="tc2-modal-title">
                {isNewConfig ? 'New Configuration' : 'Edit Configuration'}
              </h2>
              <button type="button" className="tc2-modal-close" onClick={closeFormModal} aria-label="Close dialog">
                <X size={22} />
              </button>
            </div>

            <div className="tc2-modal-body">
              <section className="tc2-form-section">
                <div className="tc2-section-label">
                  <span className="tc2-section-icon">
                    <Calendar size={18} />
                  </span>
                  <h3>Event Details</h3>
                </div>
                <div className="tc2-grid-2">
                  <div className="tc2-field tc2-field-span-2">
                    <label htmlFor="tc2-event-date">
                      Event date
                      <span className="tc2-timezone-indicator" style={{ marginLeft: '0.5rem', fontSize: '0.75rem', color: '#1976d2', fontWeight: '500' }}>
                        (Asia/Manila timezone)
                      </span>
                    </label>
                    <input
                      id="tc2-event-date"
                      type="date"
                      name="event_date"
                      value={formData.event_date}
                      onChange={handleInputChange}
                      className="tc2-input"
                      min={serverToday || new Date().toISOString().split('T')[0]}
                      required
                    />
                    <small className="tc2-field-hint" style={{ display: 'flex', alignItems: 'flex-start', gap: '0.5rem' }}>
                      <span style={{ color: '#1976d2', marginTop: '0.125rem', flexShrink: 0 }}>
                        <Info size={14} strokeWidth={2} />
                      </span>
                      <span>
                        Only identical configurations are blocked. You can reuse the same event and date if any schedule detail
                        differs. Dates are validated against Asia/Manila timezone.
                      </span>
                    </small>
                  </div>
                  <div className="tc2-field">
                    <label htmlFor="tc2-event">Event Name</label>
                    <input
                      id="tc2-event"
                      type="text"
                      name="event"
                      value={formData.event}
                      onChange={handleInputChange}
                      className="tc2-input"
                      list="tc2-event-options"
                      placeholder="Select or type an event"
                      autoComplete="off"
                    />
                    <datalist id="tc2-event-options">
                      {eventOptions.map((opt) => (
                        <option key={opt} value={opt} />
                      ))}
                    </datalist>
                  </div>
                  <div className="tc2-field">
                    <label htmlFor="tc2-org">Organization</label>
                    <input
                      id="tc2-org"
                      type="text"
                      name="organization_office"
                      value={formData.organization_office}
                      onChange={handleInputChange}
                      className="tc2-input"
                      list="tc2-org-options"
                      placeholder="Select or type an organization"
                      autoComplete="off"
                    />
                    <datalist id="tc2-org-options">
                      {orgOptions.map((opt) => (
                        <option key={opt} value={opt} />
                      ))}
                    </datalist>
                  </div>
                  <div className="tc2-field">
                    <label htmlFor="tc2-session">Session</label>
                    <select id="tc2-session" name="session" value={formData.session} onChange={handleInputChange} className="tc2-input">
                      <option value="Morning">Morning</option>
                      <option value="Afternoon">Afternoon</option>
                      <option value="Evening">Evening</option>
                    </select>
                  </div>
                  <div className="tc2-field">
                    <label htmlFor="tc2-type">Type</label>
                    <select id="tc2-type" name="in_out" value={formData.in_out} onChange={handleInputChange} className="tc2-input">
                      <option value="IN">Check-IN</option>
                      <option value="OUT">Check-OUT</option>
                    </select>
                  </div>
                  <div className="tc2-field">
                    <label htmlFor="tc2-attendees-type">Expected Attendees</label>
                    <select
                      id="tc2-attendees-type"
                      name="attendees_type"
                      value={formData.attendees_type}
                      onChange={handleInputChange}
                      className="tc2-input"
                    >
                      <option value="ALL">All Students</option>
                      <option value="PROGRAM">By Program</option>
                      <option value="COLLEGE">By College</option>
                    </select>
                  </div>
                  {formData.attendees_type !== 'ALL' && (
                    <div className="tc2-field tc2-field-span-2">
                      <label>
                        {formData.attendees_type === 'COLLEGE' ? 'College scope' : 'Program scope'}
                      </label>
                      <div className="tc2-checkbox-grid" role="group" aria-label={formData.attendees_type === 'COLLEGE' ? 'College scope' : 'Program scope'}>
                        {(formData.attendees_type === 'COLLEGE' ? COLLEGE_OPTIONS : PROGRAM_OPTIONS).map((option) => (
                          <label key={option.value} className="tc2-checkbox-option">
                            <input
                              type="checkbox"
                              name="attendees_values"
                              value={option.value}
                              checked={formData.attendees_values.includes(option.value)}
                              onChange={handleInputChange}
                            />
                            <span>{option.label}</span>
                          </label>
                        ))}
                      </div>
                      <small className="tc2-field-hint">Check every program or college that should be expected for this event.</small>
                    </div>
                  )}
                  <div className="tc2-field tc2-field-span-2">
                    <label htmlFor="tc2-updated-ref">Updated by (school ID)</label>
                    <input
                      id="tc2-updated-ref"
                      type="text"
                      name="updated_by_ref"
                      value={formData.updated_by_ref}
                      onChange={handleInputChange}
                      className="tc2-input"
                      placeholder="e.g. 2023-0472"
                      maxLength={32}
                      autoComplete="off"
                    />
                  </div>
                </div>
              </section>

              <section className="tc2-form-section">
                <div className="tc2-section-label">
                  <span className="tc2-section-icon">
                    <Clock size={18} />
                  </span>
                  <h3>Time Configuration</h3>
                </div>
                <div className="tc2-grid-3">
                  <div className="tc2-field">
                    <label htmlFor="tc2-present" className="tc2-label-present">
                      Present start
                    </label>
                    <input
                      id="tc2-present"
                      type="time"
                      name="present_start"
                      value={formData.present_start}
                      onChange={handleInputChange}
                      className="tc2-input"
                    />
                  </div>
                  <div className="tc2-field">
                    <label htmlFor="tc2-late" className="tc2-label-late">
                      Late start
                    </label>
                    <input
                      id="tc2-late"
                      type="time"
                      name="late_start"
                      value={formData.late_start}
                      onChange={handleInputChange}
                      className="tc2-input"
                    />
                  </div>
                  <div className="tc2-field">
                    <label htmlFor="tc2-absent" className="tc2-label-absent">
                      Absent start
                    </label>
                    <input
                      id="tc2-absent"
                      type="time"
                      name="absent_start"
                      value={formData.absent_start}
                      onChange={handleInputChange}
                      className="tc2-input"
                    />
                  </div>
                </div>
              </section>

              {/* Timeline preview in modal */}
              <section className="tc2-form-section tc2-timeline-section">
                <div className="tc2-section-label">
                  <span className="tc2-section-icon">
                    <Clock size={18} />
                  </span>
                  <h3>Timeline Preview</h3>
                </div>
                <TimelinePreview
                  presentHm={formData.present_start}
                  lateHm={formData.late_start}
                  absentHm={formData.absent_start}
                />

                <div className="tc2-modal-preview-legend" aria-label="Timeline meaning">
                  <div className="tc2-legend-item">
                    <span className="tc2-legend-dot tc2-legend-dot--present" /> Present
                  </div>
                  <div className="tc2-legend-item">
                    <span className="tc2-legend-dot tc2-legend-dot--late" /> Late
                  </div>
                  <div className="tc2-legend-item">
                    <span className="tc2-legend-dot tc2-legend-dot--absent" /> Absent
                  </div>
                </div>
                <div className="tc2-hint">
                  <Info size={16} />
                  <p>Scan before Present start for on-time; thresholds follow Late and Absent start.</p>
                </div>
              </section>

              <section className="tc2-form-section">
                <div className="tc2-section-label">
                  <span className="tc2-section-icon">
                    <Settings size={18} />
                  </span>
                  <h3>Advanced Options</h3>
                </div>
                <div className="tc2-adv-list">
                  <label className="tc2-check-row">
                    <input type="checkbox" name="auto_mark_absent" checked={formData.auto_mark_absent} readOnly />
                    <UserX size={18} className="tc2-adv-ico tc2-ico-red" aria-hidden />
                    <span className="tc2-adv-text">
                      <strong>Auto-mark absent</strong>
                      <small>Policy flag when no scan after Absent start.</small>
                    </span>
                  </label>
                </div>
              </section>
              {formError && (
                <div className="notification error" style={{ marginTop: '1rem' }}>
                  <AlertCircle size={16} />
                  <span>{formError}</span>
                  <button type="button" onClick={() => setFormError('')} style={{ background: 'none', border: 'none', cursor: 'pointer', marginLeft: 'auto', color: '#dc2626' }}><X size={16} /></button>
                </div>
              )}
            </div>

            <div className="tc2-modal-footer">
              <button type="button" className="tc2-btn-secondary" onClick={closeFormModal}>
                Cancel
              </button>
              <button type="button" className="tc2-btn-primary" onClick={handleSaveConfig} disabled={saving}>
                <Save size={17} />
                {saving ? 'Saving…' : isNewConfig ? 'Create' : 'Save changes'}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}

function TimelinePreview({ presentHm, lateHm, absentHm }) {
  return (
    <div className="tc2-preview-timeline">
      <div className="tc2-preview-track">
        {/* Progress Segments */}
        <div className="tc2-preview-line tc2-preview-line--present" />
        <div className="tc2-preview-line tc2-preview-line--late" />

        {/* Present */}
        <div className="tc2-preview-node-wrapper">
          <div className="tc2-preview-node tc2-preview-node--present">
            <div className="tc2-preview-pulse" />
          </div>

          <div className="tc2-preview-content">
            <span className="tc2-preview-time">
              {to12h(presentHm)}
            </span>
            <span className="tc2-preview-label">
              Present
            </span>
          </div>
        </div>

        {/* Late */}
        <div className="tc2-preview-node-wrapper">
          <div className="tc2-preview-node tc2-preview-node--late">
            <div className="tc2-preview-pulse" />
          </div>

          <div className="tc2-preview-content">
            <span className="tc2-preview-time">
              {to12h(lateHm)}
            </span>
            <span className="tc2-preview-label">
              Late
            </span>
          </div>
        </div>

        {/* Absent */}
        <div className="tc2-preview-node-wrapper">
          <div className="tc2-preview-node tc2-preview-node--absent">
            <div className="tc2-preview-pulse" />
          </div>

          <div className="tc2-preview-content">
            <span className="tc2-preview-time">
              {to12h(absentHm)}
            </span>
            <span className="tc2-preview-label">
              Absent
            </span>
          </div>
        </div>
      </div>
    </div>
  );
}
