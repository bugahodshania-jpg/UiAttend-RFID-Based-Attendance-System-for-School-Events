import React, { useEffect, useState } from 'react';
import OperatorSidebar from '../../components/OperatorSidebar';
import Header from '../../components/Navbar';
import { Server, UserCog, AlertCircle, CheckCircle, Activity, Database, Eye, EyeOff, KeyRound, X, Save, User } from 'lucide-react';
import { API_BASE_URL } from '../../config/api.js';
import { useAuth } from '../../context/AuthContext.jsx';
import usePersistedSidebar from '../../hooks/usePersistedSidebar.js';
import '../../styles/Admin_Dashboard/AdminDashboard.css';

function valueOrDash(value, suffix = '') {
  if (value === null || value === undefined || value === '') return 'No data';
  return `${value}${suffix}`;
}

export default function OperatorSettings() {
  const { sidebarOpen, toggleSidebar } = usePersistedSidebar();
  const { user } = useAuth();
  const operator = user?.operator || {};
  const organization = operator.organization || '';

  const [settings, setSettings] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [activeTab, setActiveTab] = useState('general');
  const [passwordForm, setPasswordForm] = useState({ current_password: '', new_password: '', confirm_password: '' });
  const [visiblePasswords, setVisiblePasswords] = useState({});
  const [passwordErrors, setPasswordErrors] = useState({});
  const [savingPassword, setSavingPassword] = useState(false);
  const [passwordNotice, setPasswordNotice] = useState(null);
  const [profileModalOpen, setProfileModalOpen] = useState(false);
  const [profileEditing, setProfileEditing] = useState(false);
  const [savingProfile, setSavingProfile] = useState(false);
  const [profileForm, setProfileForm] = useState({});

  const togglePasswordVisibility = (field) => setVisiblePasswords((p) => ({ ...p, [field]: !p[field] }));

  const handlePasswordChange = (e) => {
    const { name, value } = e.target;
    setPasswordForm((p) => ({ ...p, [name]: value }));
    setPasswordErrors((p) => ({ ...p, [name]: '' }));
    if (name === 'new_password' && passwordForm.current_password && value === passwordForm.current_password) {
      setPasswordErrors((p) => ({ ...p, new_password: 'New password must be different from current password.' }));
    }
    if (name === 'confirm_password' && passwordForm.new_password && value !== passwordForm.new_password) {
      setPasswordErrors((p) => ({ ...p, confirm_password: 'Passwords do not match.' }));
    }
  };

  const savePassword = async (e) => {
    e.preventDefault();
    const errors = {};
    if (!passwordForm.current_password) errors.current_password = 'Current password is required.';
    if (!passwordForm.new_password) errors.new_password = 'New password is required.';
    else if (passwordForm.new_password.length < 8) errors.new_password = 'Minimum 8 characters.';
    else if (passwordForm.new_password === passwordForm.current_password) errors.new_password = 'Must be different from current password.';
    if (!passwordForm.confirm_password) errors.confirm_password = 'Please confirm your new password.';
    else if (passwordForm.confirm_password !== passwordForm.new_password) errors.confirm_password = 'Passwords do not match.';
    if (Object.keys(errors).length) { setPasswordErrors(errors); return; }
    setSavingPassword(true);
    setPasswordNotice(null);
    try {
      const res = await fetch(`${API_BASE_URL}/api/operator/change_password.php`, {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ current_password: passwordForm.current_password, new_password: passwordForm.new_password }),
        credentials: 'include',
      });
      const result = await res.json();
      if (!result.success) throw new Error(result.message || 'Could not change password.');
      setPasswordNotice({ type: 'success', message: 'Password changed successfully.' });
      setPasswordForm({ current_password: '', new_password: '', confirm_password: '' });
      setTimeout(() => setPasswordNotice(null), 4000);
    } catch (e) {
      setPasswordNotice({ type: 'error', message: e.message });
      setTimeout(() => setPasswordNotice(null), 4000);
    } finally {
      setSavingPassword(false);
    }
  };

  useEffect(() => {
    const fetchSettings = async () => {
      try {
        setLoading(true);
        const response = await fetch(`${API_BASE_URL}/api/operator/settings.php`, { credentials: 'include' });
        const result = await response.json();
        if (result.success) {
          setSettings(result.data);
        } else {
          setError(result.message || 'Could not load settings');
        }
      } catch (e) {
        setError('Cannot reach the server.');
      } finally {
        setLoading(false);
      }
    };
    fetchSettings();
  }, []);

  const operatorData = settings?.operator || {};
  const orgData = settings?.organization || {};

  const summaryTiles = [
    { label: 'Organization', value: organization || 'N/A', icon: Server, color: 'admin-summary-icon--blue' },
    { label: 'Configurations', value: valueOrDash(orgData.total_configs), icon: Database, color: 'admin-summary-icon--green' },
    { label: 'Today\'s Attendance', value: valueOrDash(orgData.today_attendance), icon: Activity, color: 'admin-summary-icon--amber' },
  ];

  const profileFields = [
    { label: 'Full Name', value: [operatorData.first_name, operatorData.middle_name, operatorData.surname, operatorData.name_ext].filter(Boolean).join(' ') },
    { label: 'Username', value: operatorData.username },
    { label: 'Email', value: operatorData.email },
    { label: 'Employee ID', value: operatorData.employee_id },
    { label: 'Organization', value: operatorData.organization },
    { label: 'Access Scope', value: operatorData.access_scope },
    { label: 'Position', value: operatorData.position || 'N/A' },
    { label: 'Sex', value: operatorData.sex || 'N/A' },
    { label: 'Contact No.', value: operatorData.contact_no || 'N/A' },
    { label: 'Birthday', value: operatorData.birth_day || 'N/A' },
    { label: 'Age', value: operatorData.age || 'N/A' },
    { label: 'Role', value: 'Operator' },
  ];

  const permissions = [
    { label: 'Manage Attendance', value: operatorData.can_manage_attendance },
    { label: 'View Reports', value: operatorData.can_view_reports },
    { label: 'Configure Time', value: operatorData.can_configure_time },
  ];

  const tabs = [
    { id: 'general', label: 'General', icon: Server },
    { id: 'profile', label: 'Operator Profile', icon: UserCog },
    { id: 'permissions', label: 'Permissions', icon: CheckCircle },
    { id: 'system', label: 'System Information', icon: Database },
  ];

  return (
    <div className="admin-dashboard">
      <OperatorSidebar isOpen={sidebarOpen} toggleSidebar={toggleSidebar} />
      <div className={`main-content-wrapper ${!sidebarOpen ? 'sidebar-closed' : ''}`}>
        <Header toggleSidebar={toggleSidebar} />
        <main className="main-content admin-list-main settings-page settings-page--compact operator-settings-page">
          <header className="admin-list-header settings-header">
            <div>
              <h1 className="dashboard-title">Settings</h1>
              <p className="dashboard-subtitle">Operator account and organization details.</p>
            </div>
          </header>

          {error && <div className="notification error"><AlertCircle /><span>{error}</span></div>}

          <section className="admin-list-card settings-shell">
            <div className="settings-tabs" role="tablist" aria-label="Operator settings sections">
              {tabs.map((tab) => {
                const Icon = tab.icon;
                const isActive = activeTab === tab.id;
                return (
                  <button
                    key={tab.id}
                    type="button"
                    role="tab"
                    aria-selected={isActive}
                    aria-controls={`operator-settings-panel-${tab.id}`}
                    id={`operator-settings-tab-${tab.id}`}
                    className={`settings-tab ${isActive ? 'is-active' : ''}`}
                    onClick={() => setActiveTab(tab.id)}
                  >
                    <Icon size={16} />
                    <span>{tab.label}</span>
                  </button>
                );
              })}
            </div>

            <div className="settings-tab-panel">
              {activeTab === 'general' && (
                <div
                  className="settings-section"
                  role="tabpanel"
                  id="operator-settings-panel-general"
                  aria-labelledby="operator-settings-tab-general"
                >
                  <div className="settings-section-header">
                    <div>
                      <h2>General</h2>
                      <p>Quick overview of your operator account and organization activity.</p>
                    </div>
                  </div>

                  <section className="admin-summary-grid settings-summary-grid" aria-label="Organization summary">
                    {summaryTiles.map((tile) => (
                      <div className="admin-summary-tile settings-summary-tile" key={tile.label}>
                        <span className={`admin-summary-icon ${tile.color}`}><tile.icon size={18} /></span>
                        <div><p>{tile.label}</p><strong>{tile.value}</strong></div>
                      </div>
                    ))}
                  </section>

                  <div className="settings-readonly-card">
                    <div className="settings-readonly-grid">
                      <div className="settings-readonly-item">
                        <small>Portal Access</small>
                        <strong>Operator Portal</strong>
                      </div>
                      <div className="settings-readonly-item">
                        <small>Organization</small>
                        <strong>{valueOrDash(operatorData.organization || organization)}</strong>
                      </div>
                      <div className="settings-readonly-item">
                        <small>Access Scope</small>
                        <strong>{valueOrDash(operatorData.access_scope)}</strong>
                      </div>
                      <div className="settings-readonly-item">
                        <small>Role</small>
                        <strong>Operator</strong>
                      </div>
                    </div>
                  </div>
                </div>
              )}

              {activeTab === 'profile' && (
                <div
                  className="settings-section"
                  role="tabpanel"
                  id="operator-settings-panel-profile"
                  aria-labelledby="operator-settings-tab-profile"
                >
                  <div className="settings-section-header">
                    <div>
                      <h2>Operator Profile</h2>
                      <p>Your account information and organization assignment.</p>
                    </div>
                    <button type="button" className="settings-profile-view" style={{ width: 'auto', marginTop: 0, padding: '0.5rem 0.85rem', fontSize: '0.82rem', whiteSpace: 'nowrap' }} onClick={() => { setProfileForm({ ...operatorData }); setProfileEditing(false); setProfileModalOpen(true); }}>
                      <User size={15} />
                      View Full Profile
                    </button>
                  </div>
                  <div style={{ display: 'flex', gap: '1.5rem', alignItems: 'flex-start' }}>
                    <div className="settings-readonly-card" style={{ flex: '1 1 55%', minWidth: 0 }}>
                      <div className="settings-readonly-grid">
                        {profileFields.map((field) => (
                          <div className="settings-readonly-item" key={field.label}>
                            <small>{field.label}</small>
                            <strong>{valueOrDash(field.value)}</strong>
                          </div>
                        ))}
                      </div>
                    </div>

                    <div style={{ flex: '1 1 35%', minWidth: 0 }}>
                      {passwordNotice && (
                        <div className={`notification ${passwordNotice.type} notification--dismissible`} style={{ marginBottom: '1rem' }}>
                          {passwordNotice.type === 'success' ? <CheckCircle /> : <AlertCircle />}
                          <span>{passwordNotice.message}</span>
                          <button type="button" onClick={() => setPasswordNotice(null)}><X size={16} /></button>
                        </div>
                      )}
                      <form className="settings-password-form settings-password-form--compact" onSubmit={savePassword}>
                        <h3>Change Password</h3>
                        <p>Enter the current password before setting a new password.</p>
                        <label className="settings-password-field">
                          <span>Current Password</span>
                          <div className="settings-password-input-wrap">
                            <input type={visiblePasswords.current_password ? 'text' : 'password'} name="current_password" value={passwordForm.current_password} onChange={handlePasswordChange} required autoComplete="current-password" />
                            <button type="button" className="settings-password-toggle" onClick={() => togglePasswordVisibility('current_password')} tabIndex={-1} aria-label={visiblePasswords.current_password ? 'Hide password' : 'Show password'}>
                              {visiblePasswords.current_password ? <EyeOff size={16} /> : <Eye size={16} />}
                            </button>
                          </div>
                          {passwordErrors.current_password && <small className="settings-password-error">{passwordErrors.current_password}</small>}
                        </label>
                        <label className="settings-password-field">
                          <span>New Password</span>
                          <div className="settings-password-input-wrap">
                            <input type={visiblePasswords.new_password ? 'text' : 'password'} name="new_password" value={passwordForm.new_password} onChange={handlePasswordChange} required autoComplete="new-password" />
                            <button type="button" className="settings-password-toggle" onClick={() => togglePasswordVisibility('new_password')} tabIndex={-1} aria-label={visiblePasswords.new_password ? 'Hide password' : 'Show password'}>
                              {visiblePasswords.new_password ? <EyeOff size={16} /> : <Eye size={16} />}
                            </button>
                          </div>
                          {passwordErrors.new_password && <small className="settings-password-error">{passwordErrors.new_password}</small>}
                        </label>
                        <label className="settings-password-field">
                          <span>Confirm New Password</span>
                          <div className="settings-password-input-wrap">
                            <input type={visiblePasswords.confirm_password ? 'text' : 'password'} name="confirm_password" value={passwordForm.confirm_password} onChange={handlePasswordChange} required autoComplete="new-password" />
                            <button type="button" className="settings-password-toggle" onClick={() => togglePasswordVisibility('confirm_password')} tabIndex={-1} aria-label={visiblePasswords.confirm_password ? 'Hide password' : 'Show password'}>
                              {visiblePasswords.confirm_password ? <EyeOff size={16} /> : <Eye size={16} />}
                            </button>
                          </div>
                          {passwordErrors.confirm_password && <small className="settings-password-error">{passwordErrors.confirm_password}</small>}
                        </label>
                        <div className="settings-password-actions">
                          <button type="submit" className="btn-primary" disabled={savingPassword}>
                            <KeyRound size={16} />
                            {savingPassword ? 'Updating...' : 'Change Password'}
                          </button>
                        </div>
                      </form>
                    </div>
                  </div>
                </div>
              )}

              {activeTab === 'permissions' && (
                <div
                  className="settings-section"
                  role="tabpanel"
                  id="operator-settings-panel-permissions"
                  aria-labelledby="operator-settings-tab-permissions"
                >
                  <div className="settings-section-header">
                    <div>
                      <h2>Permissions</h2>
                      <p>Your assigned role capabilities for this organization.</p>
                    </div>
                  </div>
                  <div className="settings-readonly-card">
                    <div className="settings-readonly-grid">
                      {permissions.map((perm) => (
                        <div className="settings-readonly-item" key={perm.label}>
                          <small>{perm.label}</small>
                          <strong>{perm.value ? <CheckCircle size={16} style={{ color: '#16a34a' }} /> : <AlertCircle size={16} style={{ color: '#dc2626' }} />}</strong>
                        </div>
                      ))}
                    </div>
                  </div>
                </div>
              )}

              {activeTab === 'system' && (
                <div
                  className="settings-section"
                  role="tabpanel"
                  id="operator-settings-panel-system"
                  aria-labelledby="operator-settings-tab-system"
                >
                  <div className="settings-section-header">
                    <div>
                      <h2>System Information</h2>
                      <p>Current server and database status.</p>
                    </div>
                  </div>
                  <div className="settings-readonly-card">
                    <div className="settings-detail-list settings-detail-list--compact">
                      <div className="settings-detail-item"><span className="settings-detail-icon"><Database size={17} /></span><div><small>Database</small><strong>MySQL</strong></div></div>
                      <div className="settings-detail-item"><span className="settings-detail-icon"><Activity size={17} /></span><div><small>Timezone</small><strong>Asia/Manila</strong></div></div>
                    </div>
                  </div>
                </div>
              )}
            </div>
          </section>
        </main>
      </div>

      {profileModalOpen && (
        <div className="settings-profile-modal" role="dialog" aria-modal="true">
          <button type="button" className="settings-profile-modal-backdrop" aria-label="Close" onClick={() => setProfileModalOpen(false)} />
          <form className="settings-profile-modal-card" style={{ width: 'min(48rem, 100%)' }} onSubmit={async (e) => {
            e.preventDefault();
            setSavingProfile(true);
            try {
              const res = await fetch(`${API_BASE_URL}/api/operator/update_profile.php`, {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ ...profileForm }),
                credentials: 'include',
              });
              const result = await res.json();
              if (!result.success) throw new Error(result.message || 'Could not update profile.');
              setProfileModalOpen(false);
              window.location.reload();
            } catch (e) {
              alert(e.message);
            } finally {
              setSavingProfile(false);
            }
          }}>
            <div className="settings-profile-modal-head">
              <div className="settings-profile-modal-title">
                <span className="settings-profile-modal-avatar">
                  <User size={24} strokeWidth={1.6} aria-hidden />
                </span>
                <div>
                  <h2>{operatorData.first_name || ''} {operatorData.surname || ''}</h2>
                  <p>{operatorData.email || ''}</p>
                </div>
              </div>
              <div className="settings-profile-modal-actions">
                {profileEditing ? (
                  <button type="button" className="settings-profile-modal-close" onClick={() => setProfileEditing(false)}>Cancel</button>
                ) : (
                  <button type="button" className="settings-profile-modal-close" style={{ background: '#2563eb', borderColor: '#2563eb', color: '#fff' }} onClick={() => setProfileEditing(true)}>Edit</button>
                )}
                {profileEditing && (
                  <button type="submit" className="settings-profile-save" disabled={savingProfile}>
                    <Save size={16} />
                    {savingProfile ? 'Saving...' : 'Save'}
                  </button>
                )}
                <button type="button" className="settings-profile-modal-close" onClick={() => setProfileModalOpen(false)}>Close</button>
              </div>
            </div>
            <div style={{ padding: '0.25rem 0', display: 'flex', flexDirection: 'column', gap: '0.75rem' }}>
              <div style={{ padding: '1rem 1.25rem 0.75rem', borderBottom: '1px solid #f1f5f9' }}>
                <h3 style={{ margin: '0 0 0.75rem', color: '#0f172a', fontSize: '0.82rem', fontWeight: 700, textTransform: 'uppercase', letterSpacing: '0.04em' }}><User size={14} style={{ marginRight: '0.35rem' }} /> Personal Information</h3>
                <div className="settings-profile-edit-panel" style={{ padding: 0, border: 'none' }}>
                  <label className="is-locked"><span>First Name</span><input value={operatorData.first_name || ''} disabled /></label>
                  <label className="is-locked"><span>Middle Name</span><input value={operatorData.middle_name || ''} disabled /></label>
                  <label className="is-locked"><span>Surname</span><input value={operatorData.surname || ''} disabled /></label>
                  <label className="is-locked"><span>Name Extension</span><input value={operatorData.name_ext || ''} disabled /></label>
                  <label className="is-locked"><span>Sex</span><input value={operatorData.sex || ''} disabled /></label>
                  <label className="is-locked"><span>Birthday</span><input value={operatorData.birth_day || ''} disabled /></label>
                  <label className="is-locked"><span>Age</span><input value={operatorData.age || ''} disabled /></label>
                </div>
              </div>
              <div style={{ padding: '0.75rem 1.25rem', borderBottom: '1px solid #f1f5f9' }}>
                <h3 style={{ margin: '0 0 0.75rem', color: '#0f172a', fontSize: '0.82rem', fontWeight: 700, textTransform: 'uppercase', letterSpacing: '0.04em' }}><UserCog size={14} style={{ marginRight: '0.35rem' }} /> Organization</h3>
                <div className="settings-profile-edit-panel" style={{ padding: 0, border: 'none' }}>
                  <label className="is-locked"><span>Employee ID</span><input value={operatorData.employee_id || ''} disabled /></label>
                  <label className="is-locked"><span>Organization</span><input value={operatorData.organization || ''} disabled /></label>
                  <label className="is-locked"><span>Access Scope</span><input value={operatorData.access_scope || ''} disabled /></label>
                  <label><span>Position</span><input value={profileForm.position || ''} onChange={(e) => setProfileForm(p => ({ ...p, position: e.target.value }))} disabled={!profileEditing} /></label>
                </div>
              </div>
              <div style={{ padding: '0.75rem 1.25rem', borderBottom: '1px solid #f1f5f9' }}>
                <h3 style={{ margin: '0 0 0.75rem', color: '#0f172a', fontSize: '0.82rem', fontWeight: 700, textTransform: 'uppercase', letterSpacing: '0.04em' }}><User size={14} style={{ marginRight: '0.35rem' }} /> Contact</h3>
                <div className="settings-profile-edit-panel" style={{ padding: 0, border: 'none' }}>
                  <label><span>Email</span><input value={profileForm.email || ''} onChange={(e) => setProfileForm(p => ({ ...p, email: e.target.value }))} disabled={!profileEditing} /></label>
                  <label><span>Contact No.</span><input value={profileForm.contact_no || ''} onChange={(e) => setProfileForm(p => ({ ...p, contact_no: e.target.value }))} disabled={!profileEditing} /></label>
                </div>
              </div>
              <div style={{ padding: '0.75rem 1.25rem' }}>
                <h3 style={{ margin: '0 0 0.75rem', color: '#0f172a', fontSize: '0.82rem', fontWeight: 700, textTransform: 'uppercase', letterSpacing: '0.04em' }}><UserCog size={14} style={{ marginRight: '0.35rem' }} /> Account</h3>
                <div className="settings-profile-edit-panel" style={{ padding: 0, border: 'none' }}>
                  <label className="is-locked"><span>Username</span><input value={operatorData.username || ''} disabled /></label>
                </div>
              </div>
            </div>
          </form>
        </div>
      )}
    </div>
  );
}
