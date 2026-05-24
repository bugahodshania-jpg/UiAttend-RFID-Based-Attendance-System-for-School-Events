import React, { useState, useEffect, useMemo, useCallback } from 'react';
import OperatorSidebar from '../../components/OperatorSidebar';
import Header from '../../components/Navbar';
import {
  Clock, Calendar, AlertCircle, CheckCircle, Info, Plus, Trash2, Edit2, History,
  Power, PowerOff, X, ChevronDown, TrendingUp, Archive, Save, Lightbulb, Settings, UserX
} from 'lucide-react';
import { API_BASE_URL } from '../../config/api.js';
import { useAuth } from '../../context/AuthContext.jsx';
import usePersistedSidebar from '../../hooks/usePersistedSidebar.js';
import '../../styles/Admin_Dashboard/AdminDashboard.css';
import '../../styles/Admin_Dashboard/TimeConfiguration.css';

const EVENT_PRESETS = ['LCO Days', 'Regular Classes', 'Exam Week', 'Orientation', 'Sports Week'];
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

function localIsoDate(d) { const y = d.getFullYear(); const m = String(d.getMonth() + 1).padStart(2, '0'); const day = String(d.getDate()).padStart(2, '0'); return `${y}-${m}-${day}`; }
function addDaysIso(iso, days) { const [y, mo, da] = iso.split('-').map((n) => parseInt(n, 10)); const dt = new Date(y, mo - 1, da); dt.setDate(dt.getDate() + days); return localIsoDate(dt); }

const DEFAULT_FORM = {
  present_start: '07:30', late_start: '07:45', absent_start: '08:00',
  event_date: '', event: '', organization_office: '', session: 'Morning', in_out: 'IN',
  attendees_type: 'ALL', attendees_values: [], grace_period_minutes: 0,
  auto_mark_absent: true, manual_override_allowed: false, updated_by_ref: '',
};

function to12h(hhmm) { if (!hhmm || typeof hhmm !== 'string') return '\u2014'; const parts = hhmm.trim().split(':'); if (parts.length < 2) return hhmm; let h = parseInt(parts[0], 10); const m = parts[1].slice(0, 2).padStart(2, '0'); if (Number.isNaN(h)) return hhmm; const ap = h >= 12 ? 'PM' : 'AM'; h = h % 12; if (h === 0) h = 12; return `${h}:${m} ${ap}`; }
function hmShort(iso) { if (!iso) return '\u2014'; return String(iso).slice(0, 5); }
function formatInOut(v) { if (v === 'IN') return 'Check-IN'; if (v === 'OUT') return 'Check-OUT'; return v || '\u2014'; }
function formatAttendees(value) { const raw = String(value || 'ALL').trim(); if (!raw || raw.toUpperCase() === 'ALL') return 'ALL Students'; return raw; }
function isConfigActive(config) { return String(config?.status || '').toLowerCase() === 'active'; }
function parseAttendeesValue(value) {
  const raw = String(value || 'ALL').trim();
  if (!raw || raw.toUpperCase() === 'ALL') return { type: 'ALL', values: [] };
  const values = raw.split(',').map((p) => p.trim()).filter(Boolean);
  const collegeValues = new Set(COLLEGE_OPTIONS.map((o) => o.value));
  const type = values.length && values.every((item) => collegeValues.has(item)) ? 'COLLEGE' : 'PROGRAM';
  return { type, values };
}
function buildAttendeesValue(type, values) { if (type === 'ALL') return 'ALL'; return values.length ? values.join(',') : 'ALL'; }
function mergeOptions(presets, configs, field, current) {
  const set = new Set(presets);
  configs.forEach((c) => { const val = c[field]; if (val) set.add(val); });
  if (current) set.add(current);
  return Array.from(set).sort((a, b) => a.localeCompare(b));
}
function configToForm(config, todayFallback) {
  const ed = config.event_date && String(config.event_date).length >= 10 ? String(config.event_date).slice(0, 10) : todayFallback || localIsoDate(new Date());
  const attendees = parseAttendeesValue(config.attendees);
  return {
    present_start: config.present_start?.substring(0, 5) || '07:30',
    late_start: config.late_start?.substring(0, 5) || '07:45',
    absent_start: config.absent_start?.substring(0, 5) || '08:00',
    event_date: ed, event: config.event || '', organization_office: config.organization_office || '',
    session: config.session || 'Morning', in_out: config.in_out || 'IN',
    attendees_type: attendees.type, attendees_values: attendees.values,
    grace_period_minutes: config.grace_period_minutes !== undefined && config.grace_period_minutes !== null ? Number(config.grace_period_minutes) : 5,
    auto_mark_absent: Boolean(config.auto_mark_absent), manual_override_allowed: Boolean(config.manual_override_allowed),
    updated_by_ref: config.updated_by_ref != null ? String(config.updated_by_ref) : '',
  };
}

export default function OperatorTimeConfig() {
  const { sidebarOpen, toggleSidebar } = usePersistedSidebar();
  const { user } = useAuth();
  const operator = user?.operator || {};
  const organization = operator.organization || '';
  const canConfigureTime = Boolean(operator.can_configure_time);

  const [configs, setConfigs] = useState([]);
  const [serverToday, setServerToday] = useState(null);
  const [loading, setLoading] = useState(true);
  const [notification, setNotification] = useState({ show: false, type: '', message: '' });
  const [activeTableTab, setActiveTableTab] = useState('recent');
  const [showFormModal, setShowFormModal] = useState(false);
  const [editingConfig, setEditingConfig] = useState(null);
  const [formData, setFormData] = useState(DEFAULT_FORM);
  const [saving, setSaving] = useState(false);
  const [formError, setFormError] = useState('');

  const fetchTimeConfigs = useCallback(async () => {
    try { setLoading(true);
      const response = await fetch(`${API_BASE_URL}/api/operator/time_config.php`, { credentials: 'include' });
      const result = await response.json();
      if (result.success) { setConfigs(result.data || []); setServerToday(result.today ?? null); }
    } catch (error) { console.error('Error fetching time configs:', error); } finally { setLoading(false); }
  }, []);

  useEffect(() => { fetchTimeConfigs(); }, [fetchTimeConfigs]);

  const scheduleMode = useMemo(() => {
    const hasDates = Boolean(serverToday) && configs.length > 0 && configs.every((c) => typeof c.event_date === 'string' && c.event_date.length >= 10);
    if (!hasDates) return { hasEventDates: false, recentConfigs: configs, incomingEvents: [], oldConfigs: [], activeIds: new Set() };
    const today = serverToday;
    return {
      hasEventDates: true,
      recentConfigs: configs.filter((c) => c.event_date === today).sort((a, b) => b.id - a.id),
      incomingEvents: configs.filter((c) => c.event_date > today).sort((a, b) => a.event_date.localeCompare(b.event_date) || a.id - b.id),
      oldConfigs: configs.filter((c) => c.event_date < today).sort((a, b) => b.event_date.localeCompare(a.event_date) || b.id - a.id),
      activeIds: new Set(configs.filter((c) => isConfigActive(c)).map((c) => c.id)),
    };
  }, [configs, serverToday]);

  const { recentConfigs, incomingEvents, oldConfigs } = scheduleMode;

  const showNotification = (type, message) => { setNotification({ show: true, type, message }); setTimeout(() => setNotification({ show: false, type: '', message: '' }), 4000); };
  const tabCounts = { recent: recentConfigs.length, old: oldConfigs.length, incoming: incomingEvents.length };
  const eventOptions = useMemo(() => mergeOptions(EVENT_PRESETS, configs, 'event', formData.event), [configs, formData.event]);
  const orgOptions = useMemo(() => mergeOptions([organization], configs, 'organization_office', formData.organization_office), [configs, formData.organization_office, organization]);

  const toggleEventStatus = async (config, action) => {
    if (!confirm(action === 'activate' ? 'Activate this event?' : 'End this active event?')) return;
    try {
      const response = await fetch(`${API_BASE_URL}/api/time_config_status.php`, {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: config.id, action }),
      });
      const text = await response.text(); const result = JSON.parse(text);
      if (!response.ok || !result.success) { showNotification('error', result.message || 'Could not update.'); return; }
      showNotification('success', result.message || 'Updated.'); fetchTimeConfigs();
    } catch (error) { showNotification('error', 'Request failed.'); }
  };

  const deleteConfig = async (configId) => {
    if (!confirm('Delete this configuration?')) return;
    try {
      const response = await fetch(`${API_BASE_URL}/api/time_config_delete.php?id=${configId}`, { method: 'DELETE' });
      const text = await response.text(); const result = JSON.parse(text);
      if (result.success) { showNotification('success', 'Deleted.'); fetchTimeConfigs(); }
      else { showNotification('error', result.message || 'Could not delete.'); }
    } catch (error) { showNotification('error', 'Request failed.'); }
  };

  const openNewConfiguration = () => {
    setEditingConfig('new');
    const currentDate = serverToday || new Date().toISOString().split('T')[0];
    const defaultDate = addDaysIso(currentDate, 1);
    setFormData({ ...DEFAULT_FORM, event_date: defaultDate, event: EVENT_PRESETS[0] || '', organization_office: organization, updated_by_ref: '' });
    setShowFormModal(true);
  };

  const openEditConfiguration = (config) => {
    setEditingConfig(config.id);
    const today = serverToday || new Date().toISOString().split('T')[0];
    setFormData(configToForm(config, today));
    setShowFormModal(true);
  };

  const closeFormModal = () => { setShowFormModal(false); setEditingConfig(null); setFormError(''); };

  const handleInputChange = (e) => {
    const { name, value, type, checked, selectedOptions } = e.target;
    if (name === 'attendees_type') { setFormData((prev) => ({ ...prev, attendees_type: value, attendees_values: value === 'ALL' ? [] : prev.attendees_values })); return; }
    if (name === 'attendees_values') {
      if (type === 'checkbox') { setFormData((prev) => { const current = new Set(prev.attendees_values); checked ? current.add(value) : current.delete(value); return { ...prev, attendees_values: Array.from(current) }; }); return; }
      setFormData((prev) => ({ ...prev, attendees_values: Array.from(selectedOptions).map((o) => o.value) })); return;
    }
    setFormData((prev) => ({ ...prev, [name]: type === 'checkbox' ? checked : type === 'number' ? Math.max(0, parseInt(value, 10) || 0) : value }));
  };

  const handleSaveConfig = async () => {
    if (editingConfig !== 'new' && typeof editingConfig !== 'number') { showNotification('error', 'Invalid save state.'); return; }
    const configId = editingConfig === 'new' ? null : editingConfig;
    const attendees = buildAttendeesValue(formData.attendees_type, formData.attendees_values);
    const payloadBase = { ...formData, attendees }; delete payloadBase.attendees_type; delete payloadBase.attendees_values;
    const payload = configId != null ? { ...payloadBase, id: configId } : payloadBase;
    try {
      setSaving(true);
      const response = await fetch(`${API_BASE_URL}/api/time_config_save.php`, {
        method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload),
      });
      const text = await response.text(); const result = JSON.parse(text);
      if (result.success) { showNotification('success', 'Configuration saved.'); closeFormModal(); fetchTimeConfigs(); }
      else if (response.status === 409) { setFormError((result.message || 'Duplicate.') + (result.existing_id ? ` (existing #${result.existing_id})` : '')); }
      else { showNotification('error', result.message || 'Could not save.'); }
    } catch (error) { showNotification('error', 'Could not reach the server.'); } finally { setSaving(false); }
  };

  useEffect(() => {
    if (!showFormModal) return;
    const onKey = (e) => { if (e.key === 'Escape') closeFormModal(); };
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, [showFormModal]);

  useEffect(() => {
    if (!showFormModal) return undefined;

    const previousHtmlOverflow = document.documentElement.style.overflow;
    const previousBodyOverflow = document.body.style.overflow;

    document.documentElement.style.overflow = 'hidden';
    document.body.style.overflow = 'hidden';

    return () => {
      document.documentElement.style.overflow = previousHtmlOverflow;
      document.body.style.overflow = previousBodyOverflow;
    };
  }, [showFormModal]);

  function ConfigurationTable({ configs, type }) {
    const showDateColumn = type !== 'recent';
    if (!configs || configs.length === 0) return <div className="tc2-empty-state"><Calendar size={48} strokeWidth={1.25} /><p>No {type} configurations available</p></div>;
    return (
      <div className="tc2-table-container">
        <div className="tc2-table-scroll">
          <table className="tc2-table unified-table">
            <thead>
              <tr>
                {showDateColumn && <th>Event Date</th>}
                <th>Event / Organization</th><th>Session</th><th>Type</th><th>Attendees</th>
                <th>Present</th><th>Late</th><th>Absent</th><th>Updated By</th>
                {canConfigureTime && <th>Actions</th>}
              </tr>
            </thead>
            <tbody>
              {configs.map((config) => {
                const active = isConfigActive(config);
                return (
                  <tr key={config.id} className={active ? 'tc2-row-active' : ''}>
                    {showDateColumn && <td data-label="Event Date">{config.event_date ? String(config.event_date).slice(0, 10) : '\u2014'}</td>}
                    <td className="tc2-td-event-org" data-label="Event / Organization">
                      <div className="tc2-event-org-stack">
                        <div className="tc2-event-org-name">
                          <span>{config.event || '\u2014'}</span>
                          {active && <span className="tc2-active-pill">Active</span>}
                        </div>
                        <div className="tc2-event-org-sub">{config.organization_office || '\u2014'}</div>
                      </div>
                    </td>
                    <td data-label="Session">{config.session || '\u2014'}</td>
                    <td data-label="Type">{formatInOut(config.in_out)}</td>
                    <td data-label="Attendees"><span className="tc2-attendees-pill">{formatAttendees(config.attendees)}</span></td>
                    <td data-label="Present"><span className="tc2-t-present">{to12h(hmShort(config.present_start))}</span></td>
                    <td data-label="Late"><span className="tc2-t-late">{to12h(hmShort(config.late_start))}</span></td>
                    <td data-label="Absent"><span className="tc2-t-absent">{to12h(hmShort(config.absent_start))}</span></td>
                    <td data-label="Updated By">
                      <div className="tc2-event-org-stack">
                        <div className="tc2-event-org-name">{config.updated_by_username || '\u2014'}</div>
                        <div className="tc2-event-org-sub">{config.updated_by_employee_id || config.updated_by_school_id || config.updated_by_ref || ''}</div>
                      </div>
                    </td>
                    {canConfigureTime && (
                      <td className="tc2-td-actions" data-label="Actions">
                        <button type="button" className="tc2-icon-action" title="Edit" onClick={() => openEditConfiguration(config)}><Edit2 size={17} /></button>
                        {(type === 'recent' || type === 'incoming') && (
                          <button type="button" className={`tc2-icon-action ${active ? 'tc2-icon-end' : 'tc2-icon-activate'}`} title={active ? 'End' : 'Activate'} onClick={() => toggleEventStatus(config, active ? 'deactivate' : 'activate')}>
                            {active ? <PowerOff size={17} /> : <Power size={17} />}
                          </button>
                        )}
                        <button type="button" className="tc2-icon-action tc2-icon-danger" disabled={type === 'old'} onClick={() => { if (type !== 'old') deleteConfig(config.id); }}><Trash2 size={17} /></button>
                      </td>
                    )}
                  </tr>
                );
              })}
            </tbody>
          </table>
        </div>
      </div>
    );
  }

  return (
    <div className="admin-dashboard tc2-page tc2-page--operator">
      <OperatorSidebar isOpen={sidebarOpen} toggleSidebar={toggleSidebar} />
      <div className={`main-content-wrapper ${!sidebarOpen ? 'sidebar-closed' : ''}`}>
        <Header toggleSidebar={toggleSidebar} />
        <main className="main-content tc2-main">
          <header className="tc2-page-head">
            <div>
              <h1 className="dashboard-title">Time Configuration</h1>
              <p className="dashboard-subtitle tc2-lead">Managing schedules for <strong>{organization}</strong>.</p>
            </div>
            {canConfigureTime && (
              <div className="tc2-head-actions">
                <button type="button" className="tc2-btn-primary" onClick={openNewConfiguration}><Plus size={17} /> New Configuration</button>
              </div>
            )}
          </header>

          {notification.show && (
            <div className={`notification ${notification.type} notification--dismissible`} role="alert">
              {notification.type === 'success' ? <CheckCircle /> : <AlertCircle />}
              <span>{notification.message}</span>
              <button type="button" onClick={() => setNotification({ show: false, type: '', message: '' })} aria-label="Dismiss notification">
                <X size={16} />
              </button>
            </div>
          )}

          <section className="tc2-card tc2-unified-tables">
            <div className="tc2-card-head"><h2 className="tc2-card-title">Schedule Configurations</h2></div>
            <div className="tc2-tab-navigation">
              {[
                { id: 'recent', label: 'Recent Configurations', icon: TrendingUp, count: tabCounts.recent },
                { id: 'old', label: 'Old Configurations', icon: Archive, count: tabCounts.old },
                { id: 'incoming', label: 'Incoming Events', icon: Calendar, count: tabCounts.incoming },
              ].map((tab) => {
                const Icon = tab.icon;
                return (
                  <button key={tab.id} className={`tc2-tab-button ${activeTableTab === tab.id ? 'active' : ''}`} onClick={() => setActiveTableTab(tab.id)}>
                    <Icon size={18} /><span>{tab.label}</span>
                    {tab.count > 0 && <span className="tc2-tab-count">{tab.count}</span>}
                  </button>
                );
              })}
            </div>
            <div className="tc2-tab-panels">
              {activeTableTab === 'recent' && <ConfigurationTable configs={recentConfigs} type="recent" />}
              {activeTableTab === 'old' && <ConfigurationTable configs={oldConfigs} type="old" />}
              {activeTableTab === 'incoming' && <ConfigurationTable configs={incomingEvents} type="incoming" />}
            </div>
          </section>
        </main>
      </div>

      {showFormModal && (
        <div className="tc2-modal-root" role="dialog" aria-modal="true" aria-labelledby="op-modal-title">
          <button type="button" className="tc2-modal-backdrop" aria-label="Close" onClick={closeFormModal} />
          <div className="tc2-modal-sheet">
            <div className="tc2-modal-toolbar">
              <h2 id="op-modal-title" className="tc2-modal-title">
                {editingConfig === 'new' ? 'New Configuration' : 'Edit Configuration'}
              </h2>
              <button type="button" className="tc2-modal-close" onClick={closeFormModal} aria-label="Close dialog">
                <X size={22} />
              </button>
            </div>

            <div className="tc2-modal-body">
              <section className="tc2-form-section">
                <div className="tc2-section-label"><span className="tc2-section-icon"><Calendar size={18} /></span>
                  <h3>Event Details</h3>
                </div>
                <div className="tc2-grid-2">
                  <div className="tc2-field tc2-field-span-2">
                    <label htmlFor="op-event-date">
                      Event date
                      <span className="tc2-timezone-indicator" style={{ marginLeft: '0.5rem', fontSize: '0.75rem', color: '#1976d2', fontWeight: '500' }}>
                        (Asia/Manila timezone)
                      </span>
                    </label>
                    <input id="op-event-date" type="date" name="event_date" value={formData.event_date} onChange={handleInputChange} className="tc2-input" min={serverToday || new Date().toISOString().split('T')[0]} required />
                    <small className="tc2-field-hint" style={{ display: 'flex', alignItems: 'flex-start', gap: '0.5rem' }}>
                      <span style={{ color: '#1976d2', marginTop: '0.125rem', flexShrink: 0 }}><Info size={14} strokeWidth={2} /></span>
                      <span>Only identical configurations are blocked. You can reuse the same event and date if any schedule detail differs. Dates are validated against Asia/Manila timezone.</span>
                    </small>
                  </div>
                  <div className="tc2-field">
                    <label htmlFor="op-event">Event Name</label>
                    <input id="op-event" type="text" name="event" value={formData.event} onChange={handleInputChange} className="tc2-input" list="op-event-options" placeholder="Select or type an event" autoComplete="off" />
                    <datalist id="op-event-options">{eventOptions.map((opt) => <option key={opt} value={opt} />)}</datalist>
                  </div>
                  <div className="tc2-field">
                    <label htmlFor="op-org">Organization</label>
                    <input id="op-org" type="text" name="organization_office" value={formData.organization_office} onChange={handleInputChange} className="tc2-input" list="op-org-options" placeholder="Select or type an organization" autoComplete="off" />
                    <datalist id="op-org-options">{orgOptions.map((opt) => <option key={opt} value={opt} />)}</datalist>
                  </div>
                  <div className="tc2-field">
                    <label htmlFor="op-session">Session</label>
                    <select id="op-session" name="session" value={formData.session} onChange={handleInputChange} className="tc2-input">
                      <option value="Morning">Morning</option>
                      <option value="Afternoon">Afternoon</option>
                      <option value="Evening">Evening</option>
                    </select>
                  </div>
                  <div className="tc2-field">
                    <label htmlFor="op-type">Type</label>
                    <select id="op-type" name="in_out" value={formData.in_out} onChange={handleInputChange} className="tc2-input">
                      <option value="IN">Check-IN</option>
                      <option value="OUT">Check-OUT</option>
                    </select>
                  </div>
                  <div className="tc2-field">
                    <label htmlFor="op-attendees-type">Expected Attendees</label>
                    <select id="op-attendees-type" name="attendees_type" value={formData.attendees_type} onChange={handleInputChange} className="tc2-input">
                      <option value="ALL">All Students</option>
                      <option value="PROGRAM">By Program</option>
                      <option value="COLLEGE">By College</option>
                    </select>
                  </div>
                  {formData.attendees_type !== 'ALL' && (
                    <div className="tc2-field tc2-field-span-2">
                      <label>{formData.attendees_type === 'COLLEGE' ? 'College scope' : 'Program scope'}</label>
                      <div className="tc2-checkbox-grid" role="group" aria-label={formData.attendees_type === 'COLLEGE' ? 'College scope' : 'Program scope'}>
                        {(formData.attendees_type === 'COLLEGE' ? COLLEGE_OPTIONS : PROGRAM_OPTIONS).map((option) => (
                          <label key={option.value} className="tc2-checkbox-option">
                            <input type="checkbox" name="attendees_values" value={option.value} checked={formData.attendees_values.includes(option.value)} onChange={handleInputChange} />
                            <span>{option.label}</span>
                          </label>
                        ))}
                      </div>
                      <small className="tc2-field-hint">Check every program or college that should be expected for this event.</small>
                    </div>
                  )}
                  <div className="tc2-field tc2-field-span-2">
                    <label htmlFor="op-updated-ref">Updated by (school ID)</label>
                    <input id="op-updated-ref" type="text" name="updated_by_ref" value={formData.updated_by_ref} onChange={handleInputChange} className="tc2-input" placeholder="e.g. 2023-0472" maxLength={32} autoComplete="off" />
                  </div>
                </div>
              </section>

              <section className="tc2-form-section">
                <div className="tc2-section-label">
                  <span className="tc2-section-icon"><Clock size={18} /></span>
                  <h3>Time Configuration</h3>
                </div>
                <div className="tc2-grid-3">
                  <div className="tc2-field">
                    <label htmlFor="op-present" className="tc2-label-present">Present start</label>
                    <input id="op-present" type="time" name="present_start" value={formData.present_start} onChange={handleInputChange} className="tc2-input" />
                  </div>
                  <div className="tc2-field">
                    <label htmlFor="op-late" className="tc2-label-late">Late start</label>
                    <input id="op-late" type="time" name="late_start" value={formData.late_start} onChange={handleInputChange} className="tc2-input" />
                  </div>
                  <div className="tc2-field">
                    <label htmlFor="op-absent" className="tc2-label-absent">Absent start</label>
                    <input id="op-absent" type="time" name="absent_start" value={formData.absent_start} onChange={handleInputChange} className="tc2-input" />
                  </div>
                </div>
              </section>

              <section className="tc2-form-section tc2-timeline-section">
                <div className="tc2-section-label">
                  <span className="tc2-section-icon"><Clock size={18} /></span>
                  <h3>Timeline Preview</h3>
                </div>
                <TimelinePreview presentHm={formData.present_start} lateHm={formData.late_start} absentHm={formData.absent_start} />
                <div className="tc2-modal-preview-legend" aria-label="Timeline meaning">
                  <div className="tc2-legend-item"><span className="tc2-legend-dot tc2-legend-dot--present" /> Present</div>
                  <div className="tc2-legend-item"><span className="tc2-legend-dot tc2-legend-dot--late" /> Late</div>
                  <div className="tc2-legend-item"><span className="tc2-legend-dot tc2-legend-dot--absent" /> Absent</div>
                </div>
                <div className="tc2-hint">
                  <Info size={16} />
                  <p>Scan before Present start for on-time; thresholds follow Late and Absent start.</p>
                </div>
              </section>

              <section className="tc2-form-section">
                <div className="tc2-section-label">
                  <span className="tc2-section-icon"><Settings size={18} /></span>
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
              <button type="button" className="tc2-btn-secondary" onClick={closeFormModal}>Cancel</button>
              <button type="button" className="tc2-btn-primary" onClick={handleSaveConfig} disabled={saving}>
                <Save size={17} />
                {saving ? 'Saving\u2026' : editingConfig === 'new' ? 'Create' : 'Save changes'}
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
        <div className="tc2-preview-line tc2-preview-line--present" />
        <div className="tc2-preview-line tc2-preview-line--late" />

        <div className="tc2-preview-node-wrapper">
          <div className="tc2-preview-node tc2-preview-node--present">
            <div className="tc2-preview-pulse" />
          </div>
          <div className="tc2-preview-content">
            <span className="tc2-preview-time">{to12h(presentHm)}</span>
            <span className="tc2-preview-label">Present</span>
          </div>
        </div>

        <div className="tc2-preview-node-wrapper">
          <div className="tc2-preview-node tc2-preview-node--late">
            <div className="tc2-preview-pulse" />
          </div>
          <div className="tc2-preview-content">
            <span className="tc2-preview-time">{to12h(lateHm)}</span>
            <span className="tc2-preview-label">Late</span>
          </div>
        </div>

        <div className="tc2-preview-node-wrapper">
          <div className="tc2-preview-node tc2-preview-node--absent">
            <div className="tc2-preview-pulse" />
          </div>
          <div className="tc2-preview-content">
            <span className="tc2-preview-time">{to12h(absentHm)}</span>
            <span className="tc2-preview-label">Absent</span>
          </div>
        </div>
      </div>
    </div>
  );
}
