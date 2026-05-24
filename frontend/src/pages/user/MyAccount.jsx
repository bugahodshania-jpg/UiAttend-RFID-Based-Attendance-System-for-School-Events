import React, { useState, useEffect } from 'react';
import { AlertCircle, CalendarDays, Camera, CheckCircle, Eye, EyeOff, IdCard, KeyRound, Mail, Phone, Save, School, User, X } from 'lucide-react';
import { API_BASE_URL } from '../../config/api.js';
import { useAuth } from '../../context/AuthContext.jsx';
import UserLayout from './UserLayout.jsx';
import { emptyValue, fullStudentName, getYearSection } from './userDashboardUtils.js';
import '../../styles/User_Dashboard/UserDashboard.css';

function InfoRow({ icon: Icon, value }) {
  return (
    <div className="account-info-row">
      <Icon size={18} />
      <strong>{value || emptyValue}</strong>
    </div>
  );
}

function RfidRow({ label, value, children, className = '' }) {
  return (
    <div className={`account-rfid-row ${className}`.trim()}>
      <span>{label}</span>
      <strong>{children || value || emptyValue}</strong>
    </div>
  );
}

function getStudentProfileImageSrc(path) {
  if (!path || path === 'default.png') return '';
  if (/^https?:\/\//i.test(path) || path.startsWith('data:')) return path;
  return `${API_BASE_URL}/${String(path).replace(/^\/+/, '')}`;
}

export default function MyAccount() {
  const { user, refreshUser } = useAuth();
  const student = user?.student || {};
  const [localStudent, setLocalStudent] = useState(student);
  const displayStudent = localStudent?.id ? localStudent : student;
  const address = [displayStudent.street, displayStudent.barangay, displayStudent.city, displayStudent.province].filter(Boolean).join(', ');
  const [detailsOpen, setDetailsOpen] = useState(false);
  const [studentEditMode, setStudentEditMode] = useState(false);
  const [studentEditForm, setStudentEditForm] = useState({});
  const [studentEditSaving, setStudentEditSaving] = useState(false);
  const [studentEditNotice, setStudentEditNotice] = useState(null);



  const [passwordForm, setPasswordForm] = useState({ current_password: '', new_password: '', confirm_password: '' });
  const [passwordNotice, setPasswordNotice] = useState(null);
  const [passwordErrors, setPasswordErrors] = useState({});
  const [savingPassword, setSavingPassword] = useState(false);
  const [showPasswords, setShowPasswords] = useState({ current: false, new: false, confirm: false });
  const [profilePreview, setProfilePreview] = useState('');
  const [profilePhotoFile, setProfilePhotoFile] = useState(null);
  const [savingPhoto, setSavingPhoto] = useState(false);
  const [profileNotice, setProfileNotice] = useState(null);
  const profileFileInputRef = React.useRef(null);
  const profileImageSrc = profilePreview || getStudentProfileImageSrc(student.profile_image);

  const updatePasswordField = (event) => {
    const { name, value } = event.target;
    const updatedForm = { ...passwordForm, [name]: value };
    setPasswordForm(updatedForm);
    
    // Clear notice and errors when user is typing
    setPasswordNotice(null);
    setPasswordErrors((current) => {
      const next = { ...current };
      delete next[name];
      if (name === 'current_password' || name === 'new_password') {
        delete next.new_password;
      }
      return next;
    });
    
    // Real-time validation: Check if new password matches current password
    if (name === 'new_password' && value && updatedForm.current_password) {
      if (value === updatedForm.current_password) {
        setPasswordErrors({ 
          new_password: 'new password cannot be the same as your current password. please choose a different one.' 
        });
      }
    }
    
    // Real-time validation: Check if passwords match
    if (name === 'confirm_password' && value && updatedForm.new_password) {
      if (value !== updatedForm.new_password) {
        setPasswordErrors({ 
          confirm_password: 'new password and confirmation do not match.' 
        });
      }
    }
  };

  const togglePasswordVisibility = (field) => {
    setShowPasswords((current) => ({ ...current, [field]: !current[field] }));
  };

  const handleProfileImageChange = (event) => {
    const file = event.target.files?.[0];
    if (!file || !file.type.startsWith('image/')) return;

    setProfilePhotoFile(file);
    setProfileNotice(null);
    const reader = new FileReader();
    reader.onload = () => setProfilePreview(typeof reader.result === 'string' ? reader.result : '');
    reader.readAsDataURL(file);
    event.target.value = '';
  };

  const handlePhotoButtonClick = async () => {
    if (!profilePhotoFile) {
      profileFileInputRef.current?.click();
      return;
    }

    setProfileNotice(null);
    setSavingPhoto(true);

    try {
      const formData = new FormData();
      formData.append('profile_image', profilePhotoFile);
      const response = await fetch(`${API_BASE_URL}/api/user_photo.php`, {
        method: 'POST',
        credentials: 'include',
        body: formData,
      });
      
      const contentType = response.headers.get('content-type');
      if (!contentType || !contentType.includes('application/json')) {
        throw new Error('Server returned an invalid response. Please try again.');
      }
      
      const result = await response.json();

      if (!response.ok || !result.success) {
        throw new Error(result.message || 'Could not update profile photo.');
      }

      setProfilePhotoFile(null);
      setProfilePreview('');
      setProfileNotice({ type: 'success', message: result.message || 'Profile photo successfully changed.' });
      
      // Refresh user data to get updated profile image
      await refreshUser();
    } catch (error) {
      setProfileNotice({ type: 'error', message: error.message || 'Could not update profile photo.' });
    } finally {
      setSavingPhoto(false);
    }
  };

  const resetProfilePhoto = async () => {
    setProfileNotice(null);
    setSavingPhoto(true);

    try {
      const formData = new FormData();
      formData.append('reset_default', '1');
      const response = await fetch(`${API_BASE_URL}/api/user_photo.php`, {
        method: 'POST',
        credentials: 'include',
        body: formData,
      });
      
      const contentType = response.headers.get('content-type');
      if (!contentType || !contentType.includes('application/json')) {
        throw new Error('Server returned an invalid response. Please try again.');
      }
      
      const result = await response.json();

      if (!response.ok || !result.success) {
        throw new Error(result.message || 'Could not reset profile photo.');
      }

      setProfilePhotoFile(null);
      setProfilePreview('');
      setProfileNotice({ type: 'success', message: result.message || 'Profile photo changed to the default image.' });
      
      // Refresh user data to get updated profile image
      await refreshUser();
    } catch (error) {
      setProfileNotice({ type: 'error', message: error.message || 'Could not reset profile photo.' });
    } finally {
      setSavingPhoto(false);
    }
  };

  const savePassword = async (event) => {
    event.preventDefault();
    setPasswordNotice(null);

    if (!passwordForm.current_password) {
      setPasswordNotice({ type: 'error', message: 'current password is required.' });
      return;
    }
    if (passwordForm.new_password.length < 8) {
      setPasswordNotice({ type: 'error', message: 'new password must be at least 8 characters.' });
      return;
    }
    if (passwordForm.current_password === passwordForm.new_password) {
      setPasswordErrors({ new_password: 'new password cannot be the same as your current password. please choose a different one.' });
      return;
    }
    if (passwordForm.new_password !== passwordForm.confirm_password) {
      setPasswordErrors({ confirm_password: 'new password and confirmation do not match.' });
      return;
    }

    try {
      setSavingPassword(true);
      const response = await fetch(`${API_BASE_URL}/api/user/password.php`, {
        method: 'POST',
        credentials: 'include',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(passwordForm),
      });
      const result = await response.json();
      if (!response.ok || !result.success) {
        throw new Error(result.message || 'Could not change password.');
      }
      setPasswordNotice({ type: 'success', message: result.message || 'Password changed successfully.' });
      setPasswordForm({ current_password: '', new_password: '', confirm_password: '' });
    } catch (error) {
      setPasswordNotice({ type: 'error', message: error.message || 'Could not change password.' });
    } finally {
      setSavingPassword(false);
    }
  };

  return (
    <UserLayout 
      title="My Account" 
      subtitle="View and manage your personal information." 
      showWelcomeStrip={false}
    >
      {profileNotice && (
        <div className={`account-password-notice is-${profileNotice.type}`} role="alert" style={{ marginBottom: '1.5rem' }}>
          {profileNotice.message}
        </div>
      )}
      <section className="account-layout-grid">
        <article className="account-personal-card">
          <div className="account-card-head">
            <h2>Personal Information</h2>
            <button type="button" onClick={() => setDetailsOpen(true)}>View Details</button>
          </div>

          <div className="account-profile-block">
            <div className="account-profile-media">
              <button type="button" className="account-profile-photo" title="Change profile photo" onClick={() => profileFileInputRef.current?.click()}>
                {profileImageSrc ? (
                  <img src={profileImageSrc} alt="Profile" />
                ) : (
                  <Camera size={36} strokeWidth={1.6} aria-hidden />
                )}
              </button>
              <input ref={profileFileInputRef} className="account-profile-file-input" type="file" accept="image/*" onChange={handleProfileImageChange} />
              <button type="button" className="account-profile-change" onClick={handlePhotoButtonClick} disabled={savingPhoto}>
                {savingPhoto ? 'Saving...' : profilePhotoFile ? 'Save Photo' : 'Change Photo'}
              </button>
              <button type="button" className="account-profile-default" onClick={resetProfilePhoto} disabled={savingPhoto}>
                Default Image
              </button>
            </div>
            <div className="account-profile-main">
              <h3>{fullStudentName(student)}</h3>
              <p>{student.school_id || 'School ID not available'}</p>
              <div className="account-info-list">
                <InfoRow icon={School} value={student.program || student.school_department} />
                <InfoRow icon={CalendarDays} value={getYearSection(student)} />
                <InfoRow icon={Mail} value={user?.email} />
                <InfoRow icon={Phone} value={displayStudent.contact_no || address} />
              </div>
            </div>
          </div>
        </article>

        <article className="account-security-card">
          <div className="account-security-head">
            <h2>Change Password</h2>
            <p>Enter your current password before setting a new password.</p>
          </div>

          {passwordNotice && (
            <div className={`account-password-notice is-${passwordNotice.type}`} role="alert">
              {passwordNotice.message}
            </div>
          )}

          <form className="account-password-form account-password-form--inline" onSubmit={savePassword}>
            <label>
              <span>Current Password</span>
              <div className="account-password-input-wrapper">
                <input
                  type={showPasswords.current ? "text" : "password"}
                  name="current_password"
                  value={passwordForm.current_password}
                  onChange={updatePasswordField}
                  autoComplete="current-password"
                  required
                />
                <button
                  type="button"
                  className="account-password-toggle"
                  onClick={() => togglePasswordVisibility('current')}
                  aria-label={showPasswords.current ? 'Hide password' : 'Show password'}
                >
                  {showPasswords.current ? <EyeOff size={18} /> : <Eye size={18} />}
                </button>
              </div>
              {passwordErrors.current_password && (
                <span className="account-password-error">{passwordErrors.current_password}</span>
              )}
            </label>
            <label>
              <span>New Password</span>
              <div className="account-password-input-wrapper">
                <input
                  type={showPasswords.new ? "text" : "password"}
                  name="new_password"
                  value={passwordForm.new_password}
                  onChange={updatePasswordField}
                  autoComplete="new-password"
                  minLength={8}
                  required
                />
                <button
                  type="button"
                  className="account-password-toggle"
                  onClick={() => togglePasswordVisibility('new')}
                  aria-label={showPasswords.new ? 'Hide password' : 'Show password'}
                >
                  {showPasswords.new ? <EyeOff size={18} /> : <Eye size={18} />}
                </button>
              </div>
              {passwordErrors.new_password && (
                <span className="account-password-error">{passwordErrors.new_password}</span>
              )}
            </label>
            <label>
              <span>Confirm New Password</span>
              <div className="account-password-input-wrapper">
                <input
                  type={showPasswords.confirm ? "text" : "password"}
                  name="confirm_password"
                  value={passwordForm.confirm_password}
                  onChange={updatePasswordField}
                  autoComplete="new-password"
                  minLength={8}
                  required
                />
                <button
                  type="button"
                  className="account-password-toggle"
                  onClick={() => togglePasswordVisibility('confirm')}
                  aria-label={showPasswords.confirm ? 'Hide password' : 'Show password'}
                >
                  {showPasswords.confirm ? <EyeOff size={18} /> : <Eye size={18} />}
                </button>
              </div>
              {passwordErrors.confirm_password && (
                <span className="account-password-error">{passwordErrors.confirm_password}</span>
              )}
            </label>
            <button type="submit" className="user-primary-btn" disabled={savingPassword}>
              <KeyRound size={16} />
              {savingPassword ? 'Changing...' : 'Change Password'}
            </button>
          </form>
        </article>

        <article className="account-preferences-card">
          <h2>Account Security</h2>
          <div className="account-pref-list">
            <div className="account-pref-row">
              <span>
                <CalendarDays size={19} />
              </span>
              <div>
                <strong>Account Created</strong>
                <p>{user?.created_at ? new Date(user.created_at).toLocaleDateString('en-PH', { year: 'numeric', month: 'long', day: 'numeric' }) : 'Not available'}</p>
              </div>
            </div>
            <div className="account-pref-row">
              <span>
                <KeyRound size={19} />
              </span>
              <div>
                <strong>Password</strong>
                <p>Last changed: {user?.password_updated_at ? new Date(user.password_updated_at).toLocaleDateString('en-PH', { year: 'numeric', month: 'long', day: 'numeric', hour: 'numeric', minute: '2-digit' }) : 'Not available'}</p>
              </div>
            </div>
          </div>
        </article>

        <article className="account-rfid-card">
          <h2>
            <IdCard size={18} />
            RFID Information
          </h2>
          <div className="account-rfid-list">
            <RfidRow label="RFID Card No." value={student.rfid} />
            <RfidRow label="Status">
              <span className="user-status-badge is-present">Active</span>
            </RfidRow>
            <RfidRow label="Student ID" value={student.school_id} />
          </div>
        </article>
      </section>

      {detailsOpen && (
        <div className="settings-profile-modal" role="dialog" aria-modal="true">
          <button type="button" className="settings-profile-modal-backdrop" onClick={() => { setDetailsOpen(false); setStudentEditMode(false); }} />
          <form className="settings-profile-modal-card" style={{ width: 'min(48rem, 100%)' }} onSubmit={async (e) => {
            e.preventDefault();
            setStudentEditSaving(true);
            setStudentEditNotice(null);
            try {
              const res = await fetch(`${API_BASE_URL}/api/user/update_profile.php`, {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(studentEditForm), credentials: 'include',
              });
              const result = await res.json();
              if (!result.success) throw new Error(result.message || 'Could not update.');
              setLocalStudent((prev) => ({ ...prev, ...studentEditForm }));
              setDetailsOpen(false);
              setStudentEditMode(false);
            } catch (e) {
              setStudentEditNotice({ type: 'error', message: e.message });
              setTimeout(() => setStudentEditNotice(null), 4000);
            } finally { setStudentEditSaving(false); }
          }}>
            <div className="settings-profile-modal-head">
              <div className="settings-profile-modal-title">
                <span className="settings-profile-modal-avatar"><User size={24} strokeWidth={1.6} /></span>
                <div>
                  <h2>Student Information</h2>
                  <p>Your profile is managed by the administrator.</p>
                </div>
              </div>
              <div className="settings-profile-modal-actions">
                {studentEditMode ? (
                  <button type="button" className="settings-profile-modal-close" onClick={() => setStudentEditMode(false)}>Cancel</button>
                ) : (
                  <button type="button" className="settings-profile-modal-close" style={{ background: '#2563eb', borderColor: '#2563eb', color: '#fff' }} onClick={() => { setStudentEditForm({ contact_no: displayStudent.contact_no || '', street: displayStudent.street || '', barangay: displayStudent.barangay || '', city: displayStudent.city || '', province: displayStudent.province || '', postal_code: displayStudent.postal_code || '' }); setStudentEditMode(true); }}>Edit</button>
                )}
                {studentEditMode && (
                  <button type="submit" className="settings-profile-save" disabled={studentEditSaving}>
                    <Save size={16} />
                    {studentEditSaving ? 'Saving...' : 'Save'}
                  </button>
                )}
                <button type="button" className="settings-profile-modal-close" onClick={() => { setDetailsOpen(false); setStudentEditMode(false); }}>Close</button>
              </div>
            </div>
            {studentEditNotice && (
              <div className={`notification ${studentEditNotice.type} notification--dismissible`} role="alert" style={{ margin: '0.75rem 1.25rem 0' }}>
                {studentEditNotice.type === 'success' ? <CheckCircle /> : <AlertCircle />}
                <span>{studentEditNotice.message}</span>
                <button type="button" onClick={() => setStudentEditNotice(null)} aria-label="Dismiss"><X size={16} /></button>
              </div>
            )}
            <div style={{ padding: '0.25rem 0', display: 'flex', flexDirection: 'column', gap: '0.75rem' }}>
              <div style={{ padding: '1rem 1.25rem 0.75rem', borderBottom: '1px solid #f1f5f9' }}>
                <h3 style={{ margin: '0 0 0.75rem', color: '#0f172a', fontSize: '0.82rem', fontWeight: 700, textTransform: 'uppercase', letterSpacing: '0.04em', display: 'flex', alignItems: 'center', gap: '0.35rem' }}><User size={14} /> Personal Information</h3>
                <div className="settings-profile-edit-panel" style={{ padding: 0, border: 'none' }}>
                  <label className="is-locked is-wide"><span>Full Name</span><input value={fullStudentName(student)} disabled /></label>
                  <label className="is-locked"><span>School ID</span><input value={student.school_id || ''} disabled /></label>
                  <label className="is-locked"><span>Sex</span><input value={student.sex || ''} disabled /></label>
                  <label className="is-locked"><span>Birthday</span><input value={student.birth_day || ''} disabled /></label>
                  <label className="is-locked"><span>Age</span><input value={student.age || ''} disabled /></label>
                </div>
              </div>
              <div style={{ padding: '0.75rem 1.25rem', borderBottom: '1px solid #f1f5f9' }}>
                <h3 style={{ margin: '0 0 0.75rem', color: '#0f172a', fontSize: '0.82rem', fontWeight: 700, textTransform: 'uppercase', letterSpacing: '0.04em', display: 'flex', alignItems: 'center', gap: '0.35rem' }}><School size={14} /> Academic Information</h3>
                <div className="settings-profile-edit-panel" style={{ padding: 0, border: 'none' }}>
                  <label className="is-locked"><span>Department</span><input value={student.school_department || ''} disabled /></label>
                  <label className="is-locked"><span>Program</span><input value={student.program || ''} disabled /></label>
                  <label className="is-locked"><span>Year / Section</span><input value={getYearSection(student)} disabled /></label>
                </div>
              </div>
              <div style={{ padding: '0.75rem 1.25rem', borderBottom: '1px solid #f1f5f9' }}>
                <h3 style={{ margin: '0 0 0.75rem', color: '#0f172a', fontSize: '0.82rem', fontWeight: 700, textTransform: 'uppercase', letterSpacing: '0.04em', display: 'flex', alignItems: 'center', gap: '0.35rem' }}><Phone size={14} /> Contact</h3>
                <div className="settings-profile-edit-panel" style={{ padding: 0, border: 'none' }}>
                  <label className="is-locked"><span>Email</span><input value={user?.email || ''} disabled /></label>
                  <label><span>Contact No.</span><input type="text" value={studentEditMode ? studentEditForm.contact_no : (displayStudent.contact_no || '')} onChange={(e) => setStudentEditForm(p => ({ ...p, contact_no: e.target.value }))} disabled={!studentEditMode} /></label>
                  <label className="is-locked"><span>RFID Card No.</span><input value={student.rfid || ''} disabled /></label>
                </div>
              </div>
              <div style={{ padding: '0.75rem 1.25rem' }}>
                <h3 style={{ margin: '0 0 0.75rem', color: '#0f172a', fontSize: '0.82rem', fontWeight: 700, textTransform: 'uppercase', letterSpacing: '0.04em', display: 'flex', alignItems: 'center', gap: '0.35rem' }}><Mail size={14} /> Address</h3>
                <div className="settings-profile-edit-panel" style={{ padding: 0, border: 'none' }}>
                  {['street', 'barangay', 'city', 'province', 'postal_code'].map((field) => (
                    <label key={field}><span>{field.replace('_', ' ').replace(/\b\w/g, c => c.toUpperCase())}</span>
                      <input type="text" value={studentEditMode ? (studentEditForm[field] || '') : (displayStudent[field] || '')} onChange={(e) => setStudentEditForm(p => ({ ...p, [field]: e.target.value }))} disabled={!studentEditMode} />
                    </label>
                  ))}
                </div>
              </div>
            </div>
          </form>
        </div>
      )}

    </UserLayout>
  );
}
