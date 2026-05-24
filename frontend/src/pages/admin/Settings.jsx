import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { useLocation } from 'react-router-dom';
import Sidebar from '../../components/Sidebar';
import Header from '../../components/Navbar';
import {
  Activity,
  AlertCircle,
  Bell,
  CheckCircle,
  Cpu,
  Database,
  KeyRound,
  Eye,
  EyeOff,
  RefreshCw,
  Router,
  Server,
  ShieldCheck,
  UserCog,
  Wifi,
  WifiOff,
  Save,
} from 'lucide-react';
import { API_BASE_URL } from '../../config/api.js';
import { useAuth } from '../../context/AuthContext.jsx';
import usePersistedSidebar from '../../hooks/usePersistedSidebar.js';
import '../../styles/Admin_Dashboard/AdminDashboard.css';

const emptyAdminDetails = {
  username: '',
  email: '',
  first_name: '',
  middle_name: '',
  surname: '',
  name_ext: '',
  birth_day: '',
  contact_no: '',
  department: '',
  position: '',
  street: '',
  barangay: '',
  city: '',
  province: '',
  postal_code: '',
  profile_image: '',
};

const emptyPasswordForm = {
  current_password: '',
  new_password: '',
  confirm_password: '',
};

const fallbackSettings = {
  wifi: {
    available: false,
    connected: false,
    ssid: null,
    ip_address: null,
    mac_address: null,
    signal_strength: null,
    channel: null,
    last_seen: null,
  },
  esp32: {
    available: false,
    online: false,
    device_name: null,
    firmware_version: null,
    uptime: null,
    heap_usage_percent: null,
    cpu_temperature: null,
    scans_today: null,
    last_scan_at: null,
    last_seen: null,
  },
  system: {
    backend_url: API_BASE_URL,
    timezone: 'Asia/Manila',
    server_time: '',
    database: null,
    attendance_records_today: null,
    active_schedule: null,
  },
  notifications: [],
  admin: emptyAdminDetails,
};

const tabs = [
  { id: 'general', label: 'General', icon: Server },
  { id: 'wifi', label: 'Wi-Fi Status', icon: Wifi },
  { id: 'esp32', label: 'ESP32 Status', icon: Cpu },
  { id: 'notifications', label: 'Notifications', icon: Bell },
  { id: 'admin', label: 'Admin Account', icon: UserCog },
];

const DEFAULT_TIME_ZONE = 'Asia/Manila';

function valueOrDash(value, suffix = '') {
  if (value === null || value === undefined || value === '') return 'No data';
  return `${value}${suffix}`;
}

function getSupportedTimeZone(timeZone) {
  const zone = timeZone || DEFAULT_TIME_ZONE;
  try {
    new Intl.DateTimeFormat('en-US', { timeZone: zone }).format(new Date());
    return zone;
  } catch {
    return DEFAULT_TIME_ZONE;
  }
}

function getTimeZoneOffset(date, timeZone) {
  const parts = new Intl.DateTimeFormat('en-US', {
    timeZone,
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
    hourCycle: 'h23',
  }).formatToParts(date);

  const values = Object.fromEntries(parts.filter((part) => part.type !== 'literal').map((part) => [part.type, part.value]));
  const asUtc = Date.UTC(
    Number(values.year),
    Number(values.month) - 1,
    Number(values.day),
    Number(values.hour),
    Number(values.minute),
    Number(values.second),
  );

  return asUtc - date.getTime();
}

function parseDateTimeInZone(parts, timeZone) {
  const [year, month, day, hour = '00', minute = '00', second = '00'] = parts;
  const utcGuess = Date.UTC(Number(year), Number(month) - 1, Number(day), Number(hour), Number(minute), Number(second));
  const firstPass = new Date(utcGuess - getTimeZoneOffset(new Date(utcGuess), timeZone));
  const refinedOffset = getTimeZoneOffset(firstPass, timeZone);
  return new Date(utcGuess - refinedOffset);
}

function parseDateTime(value, timeZone = DEFAULT_TIME_ZONE) {
  if (!value) return null;
  if (value instanceof Date) return Number.isNaN(value.getTime()) ? null : value;

  const normalized = String(value).trim();
  if (!normalized) return null;
  const supportedTimeZone = getSupportedTimeZone(timeZone);

  if (/[zZ]|[+-]\d{2}:?\d{2}$/.test(normalized)) {
    const parsed = new Date(normalized);
    return Number.isNaN(parsed.getTime()) ? null : parsed;
  }

  const match = normalized.match(/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2})(?::(\d{2}))?)?$/);
  if (match) {
    return parseDateTimeInZone(match.slice(1), supportedTimeZone);
  }

  const parsed = new Date(normalized);
  return Number.isNaN(parsed.getTime()) ? null : parsed;
}

function formatDateTime(value, timeZone = DEFAULT_TIME_ZONE) {
  if (!value) return 'No data';
  const supportedTimeZone = getSupportedTimeZone(timeZone);
  const parsed = parseDateTime(value, supportedTimeZone);
  if (!parsed) return value;
  return parsed.toLocaleString('en-PH', {
    timeZone: supportedTimeZone,
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: 'numeric',
    minute: '2-digit',
    hour12: true,
  });
}

function formatTime12(value) {
  if (!value) return 'No data';
  const match = String(value).match(/^(\d{1,2}):(\d{2})/);
  if (!match) return String(value);
  let hour = Number.parseInt(match[1], 10);
  const minute = match[2];
  const period = hour >= 12 ? 'PM' : 'AM';
  hour %= 12;
  if (hour === 0) hour = 12;
  return `${hour}:${minute} ${period}`;
}

function formatActiveSchedule(schedule) {
  if (!schedule) return 'No active schedule today';
  const event = schedule.event || 'Unnamed event';
  const session = schedule.session || 'Session not set';
  const type = schedule.in_out === 'OUT' ? 'Check-OUT' : 'Check-IN';
  const date = schedule.event_date ? ` • ${schedule.event_date}` : '';
  return `${event} • ${session} • ${type}${date}`;
}

function getNotificationIcon(type) {
  if (type === 'success') return CheckCircle;
  if (type === 'error') return AlertCircle;
  return Bell;
}

function getProfileImageSrc(path) {
  if (!path || path === 'default_admin.png') return '';
  if (/^https?:\/\//i.test(path) || path.startsWith('data:')) return path;
  return `${API_BASE_URL}/${String(path).replace(/^\/+/, '')}`;
}

const Settings = () => {
  const { sidebarOpen, toggleSidebar } = usePersistedSidebar();
  const location = useLocation();
  const { user } = useAuth();
  const [activeTab, setActiveTab] = useState('general');
  const [settings, setSettings] = useState(fallbackSettings);
  const [adminDetails, setAdminDetails] = useState(emptyAdminDetails);
  const [passwordForm, setPasswordForm] = useState(emptyPasswordForm);
  const [visiblePasswords, setVisiblePasswords] = useState({
    current_password: false,
    new_password: false,
    confirm_password: false,
  });
  const [profilePreview, setProfilePreview] = useState('');
  const [profilePhotoFile, setProfilePhotoFile] = useState(null);
  const [loading, setLoading] = useState(true);
  const [savingPassword, setSavingPassword] = useState(false);
  const [savingProfile, setSavingProfile] = useState(false);
  const [savingPhoto, setSavingPhoto] = useState(false);
  const [loadError, setLoadError] = useState('');
  const [notice, setNotice] = useState(null);
  const [passwordErrors, setPasswordErrors] = useState({});
  const [showProfileModal, setShowProfileModal] = useState(false);
  const [profileForm, setProfileForm] = useState(emptyAdminDetails);
  const [profileEditing, setProfileEditing] = useState(false);
  const profileFileInputRef = useRef(null);
  const serverTimezone = getSupportedTimeZone(settings.system.timezone);

  const fetchSettings = useCallback(async () => {
    try {
      setLoading(true);
      setLoadError('');
      const response = await fetch(`${API_BASE_URL}/api/settings.php`, {
        method: 'GET',
        credentials: 'include',
      });
      const result = await response.json();

      if (!response.ok || !result.success) {
        throw new Error(result.message || `Server returned ${response.status}`);
      }

      const nextSettings = {
        ...fallbackSettings,
        ...result.data,
        wifi: { ...fallbackSettings.wifi, ...(result.data?.wifi || {}) },
        esp32: { ...fallbackSettings.esp32, ...(result.data?.esp32 || {}) },
        system: {
          ...fallbackSettings.system,
          ...(result.data?.system || {}),
          backend_url: result.data?.system?.backend_url || API_BASE_URL,
        },
        notifications: result.data?.notifications || [],
        admin: { ...emptyAdminDetails, ...(result.data?.admin || {}) },
      };

      setSettings(nextSettings);
      setAdminDetails(nextSettings.admin);
      setProfileForm(nextSettings.admin);
    } catch (error) {
      setSettings((current) => ({
        ...fallbackSettings,
        admin: {
          ...emptyAdminDetails,
          username: user?.username || current.admin?.username || '',
          email: user?.email || current.admin?.email || '',
        },
      }));
      setAdminDetails((current) => ({
        ...current,
        username: user?.username || current.username,
        email: user?.email || current.email,
      }));
      setLoadError('Settings API is unavailable. Live database-backed settings could not be loaded.');
    } finally {
      setLoading(false);
    }
  }, [user]);

  useEffect(() => {
    fetchSettings();
    const interval = setInterval(fetchSettings, 30000);
    return () => clearInterval(interval);
  }, [fetchSettings]);

  useEffect(() => {
    const params = new URLSearchParams(location.search);
    if (params.get('tab') === 'admin') {
      setActiveTab('admin');
    }
    if (params.get('profile') === '1') {
      setActiveTab('admin');
      setShowProfileModal(true);
    }
  }, [location.search]);

  const serverTimeSeed = useMemo(() => {
    const raw = settings.system.server_time;
    if (!raw) return null;
    return parseDateTime(raw, serverTimezone);
  }, [settings.system.server_time, serverTimezone]);
  const [liveServerNow, setLiveServerNow] = useState(new Date());

  useEffect(() => {
    if (serverTimeSeed) setLiveServerNow(serverTimeSeed);
  }, [serverTimeSeed]);

  useEffect(() => {
    const timer = setInterval(() => {
      setLiveServerNow((current) => new Date(current.getTime() + 1000));
    }, 1000);
    return () => clearInterval(timer);
  }, []);

  const summaryTiles = useMemo(
    () => [
      {
        label: settings.wifi.available ? (settings.wifi.connected ? 'Wi-Fi Connected' : 'Wi-Fi Offline') : 'Wi-Fi Telemetry',
        value: settings.wifi.available ? (settings.wifi.connected ? valueOrDash(settings.wifi.ssid) : 'Disconnected') : 'Unavailable',
        icon: settings.wifi.connected ? Wifi : WifiOff,
        color: settings.wifi.connected ? 'admin-summary-icon--green' : 'admin-summary-icon--amber',
      },
      {
        label: settings.esp32.available ? (settings.esp32.online ? 'ESP32 Online' : 'ESP32 Offline') : 'ESP32 Telemetry',
        value: settings.esp32.available ? (settings.esp32.online ? valueOrDash(settings.esp32.uptime) : 'No heartbeat') : 'Unavailable',
        icon: Cpu,
        color: settings.esp32.online ? 'admin-summary-icon--blue' : 'admin-summary-icon--amber',
      },
      {
        label: 'Server Time',
        value: serverTimeSeed ? formatDateTime(liveServerNow, serverTimezone) : settings.system.server_time || 'No data',
        icon: Server,
        color: 'admin-summary-icon--blue',
      },
    ],
    [settings, liveServerNow, serverTimeSeed, serverTimezone],
  );
  const adminFullName = useMemo(
    () => [adminDetails.first_name, adminDetails.middle_name, adminDetails.surname, adminDetails.name_ext].filter(Boolean).join(' '),
    [adminDetails],
  );
  const adminAddress = useMemo(
    () => [adminDetails.street, adminDetails.barangay, adminDetails.city, adminDetails.province, adminDetails.postal_code].filter(Boolean).join(', '),
    [adminDetails],
  );
  const profileUpdatedAt = formatDateTime(adminDetails.updated_at, serverTimezone);
  const profileImageSrc = profilePreview || getProfileImageSrc(adminDetails.profile_image);
  const adminProfileFields = useMemo(
    () =>
      [
        ['Full Name', adminFullName],
        ['Username', adminDetails.username],
        ['First Name', adminDetails.first_name],
        ['Middle Name', adminDetails.middle_name],
        ['Surname', adminDetails.surname],
        ['Name Extension', adminDetails.name_ext || 'N/A'],
        ['Birthday', adminDetails.birth_day],
        ['Email', adminDetails.email],
        ['Contact No.', adminDetails.contact_no],
        ['Department', adminDetails.department],
        ['Position', adminDetails.position],
        ['Role', adminDetails.role],
        ['Street', adminDetails.street],
        ['Barangay', adminDetails.barangay],
        ['City', adminDetails.city],
        ['Province', adminDetails.province],
        ['Postal Code', adminDetails.postal_code],
        ['Account Created', formatDateTime(adminDetails.account_created_at, serverTimezone)],
        ...(profileUpdatedAt !== 'No data' ? [['Profile Updated', profileUpdatedAt]] : []),
        ['Address', adminAddress],
      ].map(([label, value]) => ({ label, value })),
    [adminAddress, adminDetails, adminFullName, profileUpdatedAt, serverTimezone],
  );
  const profileModalFields = useMemo(
    () => [
      { label: 'Full Name', value: adminFullName, locked: true },
      { label: 'Username', name: 'username' },
      { label: 'First Name', name: 'first_name' },
      { label: 'Middle Name', name: 'middle_name' },
      { label: 'Surname', name: 'surname' },
      { label: 'Name Extension', name: 'name_ext' },
      { label: 'Birthday', value: adminDetails.birth_day, locked: true },
      { label: 'Email', name: 'email', type: 'email' },
      { label: 'Contact No.', name: 'contact_no' },
      { label: 'Department', name: 'department' },
      { label: 'Position', name: 'position' },
      { label: 'Role', value: adminDetails.role, locked: true },
      { label: 'Street', name: 'street' },
      { label: 'Barangay', name: 'barangay' },
      { label: 'City', name: 'city' },
      { label: 'Province', name: 'province' },
      { label: 'Postal Code', name: 'postal_code' },
      { label: 'Account Created', value: formatDateTime(adminDetails.account_created_at, serverTimezone), locked: true },
      ...(profileUpdatedAt !== 'No data' ? [{ label: 'Profile Updated', value: profileUpdatedAt, locked: true }] : []),
      { label: 'Address', value: adminAddress, locked: true, wide: true },
    ],
    [adminAddress, adminDetails, adminFullName, profileUpdatedAt, serverTimezone],
  );

  const handlePasswordChange = (event) => {
    const { name, value } = event.target;
    const updatedForm = { ...passwordForm, [name]: value };
    setPasswordForm(updatedForm);
    
    // Clear notice when user is typing
    setNotice(null);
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
          new_password: 'New password cannot be the same as your current password. Please choose a different one.' 
        });
      }
    }
    
    // Real-time validation: Check if passwords match
    if (name === 'confirm_password' && value && updatedForm.new_password) {
      if (value !== updatedForm.new_password) {
        setNotice({ 
          type: 'error', 
          message: 'New password and confirmation do not match.' 
        });
      }
    }
  };

  const togglePasswordVisibility = (fieldName) => {
    setVisiblePasswords((current) => ({ ...current, [fieldName]: !current[fieldName] }));
  };

  const handleProfileImageChange = (event) => {
    const file = event.target.files?.[0];
    if (!file || !file.type.startsWith('image/')) return;

    setProfilePhotoFile(file);
    setNotice(null);
    const reader = new FileReader();
    reader.onload = () => setProfilePreview(typeof reader.result === 'string' ? reader.result : '');
    reader.readAsDataURL(file);
    event.target.value = '';
  };

  const handleProfileFieldChange = (event) => {
    const { name, value } = event.target;
    setProfileForm((current) => ({ ...current, [name]: value }));
  };

  const openProfileModal = () => {
    setProfileForm(adminDetails);
    setProfileEditing(false);
    setShowProfileModal(true);
  };

  const closeProfileModal = () => {
    setProfileForm(adminDetails);
    setProfileEditing(false);
    setShowProfileModal(false);
  };

  const toggleProfileEditing = () => {
    if (profileEditing) {
      setProfileForm(adminDetails);
      setProfileEditing(false);
      return;
    }

    setProfileEditing(true);
  };

  const handlePhotoButtonClick = async () => {
    if (!profilePhotoFile) {
      profileFileInputRef.current?.click();
      return;
    }

    setNotice(null);
    setSavingPhoto(true);

    try {
      const formData = new FormData();
      formData.append('profile_image', profilePhotoFile);
      const response = await fetch(`${API_BASE_URL}/api/admin_photo.php`, {
        method: 'POST',
        credentials: 'include',
        body: formData,
      });
      const result = await response.json();

      if (!response.ok || !result.success) {
        throw new Error(result.message || 'Could not update profile photo.');
      }

      const nextAdmin = { ...adminDetails, profile_image: result.profile_image || adminDetails.profile_image };
      setAdminDetails(nextAdmin);
      setProfileForm(nextAdmin);
      setSettings((current) => ({ ...current, admin: nextAdmin }));
      setProfilePhotoFile(null);
      setProfilePreview('');
      setNotice({ type: 'success', message: result.message || 'Profile photo successfully changed.' });
    } catch (error) {
      setNotice({ type: 'error', message: error.message || 'Could not update profile photo.' });
    } finally {
      setSavingPhoto(false);
    }
  };

  const resetProfilePhoto = async () => {
    setNotice(null);
    setSavingPhoto(true);

    try {
      const formData = new FormData();
      formData.append('reset_default', '1');
      const response = await fetch(`${API_BASE_URL}/api/admin_photo.php`, {
        method: 'POST',
        credentials: 'include',
        body: formData,
      });
      const result = await response.json();

      if (!response.ok || !result.success) {
        throw new Error(result.message || 'Could not reset profile photo.');
      }

      const nextAdmin = { ...adminDetails, profile_image: result.profile_image || 'default_admin.png' };
      setAdminDetails(nextAdmin);
      setProfileForm(nextAdmin);
      setSettings((current) => ({ ...current, admin: nextAdmin }));
      setProfilePhotoFile(null);
      setProfilePreview('');
      setNotice({ type: 'success', message: result.message || 'Profile photo changed to the default image.' });
    } catch (error) {
      setNotice({ type: 'error', message: error.message || 'Could not reset profile photo.' });
    } finally {
      setSavingPhoto(false);
    }
  };

  const saveProfile = async (event) => {
    event.preventDefault();
    setNotice(null);
    setSavingProfile(true);

    try {
      const response = await fetch(`${API_BASE_URL}/api/admin_update.php`, {
        method: 'POST',
        credentials: 'include',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          ...adminDetails,
          ...profileForm,
          name_ext: profileForm.name_ext || '',
          contact_no: profileForm.contact_no || '',
          street: profileForm.street || '',
          barangay: profileForm.barangay || '',
          city: profileForm.city || '',
          province: profileForm.province || '',
          postal_code: profileForm.postal_code || '',
        }),
      });
      const result = await response.json();

      if (!response.ok || !result.success) {
        throw new Error(result.message || 'Could not update profile.');
      }

      const nextAdmin = { ...adminDetails, ...profileForm };
      setAdminDetails(nextAdmin);
      setProfileForm(nextAdmin);
      setSettings((current) => ({ ...current, admin: nextAdmin }));
      setProfileEditing(false);
      setNotice({ type: 'success', message: result.message || 'Profile updated.' });
    } catch (error) {
      setNotice({ type: 'error', message: error.message || 'Could not update profile.' });
    } finally {
      setSavingProfile(false);
    }
  };

  const savePassword = async (event) => {
    event.preventDefault();
    setNotice(null);

    if (!passwordForm.current_password) {
      setNotice({ type: 'error', message: 'Current password is required.' });
      return;
    }

    if (passwordForm.new_password.length < 8) {
      setNotice({ type: 'error', message: 'New password must be at least 8 characters.' });
      return;
    }

    if (passwordForm.current_password === passwordForm.new_password) {
      setPasswordErrors({ new_password: 'New password cannot be the same as your current password. Please choose a different one.' });
      return;
    }

    if (passwordForm.new_password !== passwordForm.confirm_password) {
      setNotice({ type: 'error', message: 'New password and confirmation do not match.' });
      return;
    }

    setSavingPassword(true);

    try {
      const response = await fetch(`${API_BASE_URL}/api/admin_password.php`, {
        method: 'POST',
        credentials: 'include',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ ...passwordForm, reset: false }),
      });
      const result = await response.json();

      if (!response.ok || !result.success) {
        throw new Error(result.message || 'Could not update password.');
      }

      setPasswordForm(emptyPasswordForm);
      setPasswordErrors({});
      setNotice({ type: 'success', message: result.message || 'Admin password changed.' });
    } catch (error) {
      setNotice({ type: 'error', message: error.message || 'Could not update password.' });
    } finally {
      setSavingPassword(false);
    }
  };

  const renderActiveTab = () => {
    if (activeTab === 'wifi') {
      return (
        <SettingsSection
          title="Wi-Fi Status"
          description="Connection information reported by the RFID reader or device gateway."
          action={
            <span className={`settings-status-pill ${settings.wifi.connected ? 'is-online' : 'is-warning'}`}>
              {settings.wifi.available ? (settings.wifi.connected ? 'Connected' : 'Offline') : 'Unavailable'}
            </span>
          }
        >
          {settings.wifi.available ? (
            <div className="settings-detail-list settings-detail-list--compact">
              <DetailItem label="SSID" value={settings.wifi.ssid} icon={Wifi} />
              <DetailItem label="IP Address" value={settings.wifi.ip_address} icon={Router} />
              <DetailItem label="MAC Address" value={settings.wifi.mac_address} icon={ShieldCheck} />
              <DetailItem label="Signal" value={valueOrDash(settings.wifi.signal_strength, '%')} icon={Activity} />
              <DetailItem label="Channel" value={settings.wifi.channel} icon={Wifi} />
              <DetailItem label="Last Seen" value={formatDateTime(settings.wifi.last_seen, serverTimezone)} icon={Bell} />
            </div>
          ) : (
            <EmptySettingsState
              icon={WifiOff}
              title="No Wi-Fi telemetry source"
              message="The database does not currently contain a device telemetry table for Wi-Fi status."
            />
          )}
        </SettingsSection>
      );
    }

    if (activeTab === 'esp32') {
      return (
        <SettingsSection
          title="ESP32 Status"
          description="Usage, scan, and heartbeat details for the ESP32 RFID reader."
          action={
            <span className={`settings-status-pill ${settings.esp32.online ? 'is-online' : 'is-warning'}`}>
              {settings.esp32.available ? (settings.esp32.online ? 'Online' : 'No heartbeat') : 'Unavailable'}
            </span>
          }
        >
          <div className="settings-detail-list settings-detail-list--compact">
            {settings.esp32.available && (
              <>
                <DetailItem label="Device" value={settings.esp32.device_name} icon={Cpu} />
                <DetailItem label="Firmware" value={settings.esp32.firmware_version} icon={Server} />
                <DetailItem label="Uptime" value={settings.esp32.uptime} icon={Activity} />
                <DetailItem label="Heap Usage" value={valueOrDash(settings.esp32.heap_usage_percent, '%')} icon={Database} />
                <DetailItem label="Temperature" value={valueOrDash(settings.esp32.cpu_temperature, ' C')} icon={Activity} />
                <DetailItem label="Last Heartbeat" value={formatDateTime(settings.esp32.last_seen, serverTimezone)} icon={Bell} />
              </>
            )}
            <DetailItem label="Scans Today" value={settings.esp32.scans_today} icon={CheckCircle} />
            <DetailItem label="Last Scan" value={formatDateTime(settings.esp32.last_scan_at, serverTimezone)} icon={RefreshCw} />
          </div>
          {!settings.esp32.available && (
            <EmptySettingsState
              icon={Cpu}
              title="No ESP32 telemetry source"
              message="Scan counts come from attendance records. Hardware usage metrics require a device telemetry table."
            />
          )}
        </SettingsSection>
      );
    }

    if (activeTab === 'notifications') {
      return (
        <SettingsSection
          title="Notifications"
          description="Alerts and messages sent by the backend or generated from system checks."
          action={<span className="settings-status-pill">{settings.notifications.length} message(s)</span>}
        >
          {settings.notifications.length > 0 ? (
            <div className="settings-notification-list settings-notification-list--compact">
              {settings.notifications.map((item) => {
                const Icon = getNotificationIcon(item.type);
                return (
                  <article className={`settings-alert is-${item.type || 'info'}`} key={item.id || item.title}>
                    <Icon size={18} />
                    <div>
                      <strong>{item.title}</strong>
                      <p>{item.message}</p>
                      {item.created_at && <small>{formatDateTime(item.created_at, serverTimezone)}</small>}
                    </div>
                  </article>
                );
              })}
            </div>
          ) : (
            <EmptySettingsState icon={CheckCircle} title="No active notifications" message="The backend has not returned any current alerts." />
          )}
        </SettingsSection>
      );
    }

    if (activeTab === 'admin') {
      return (
        <SettingsSection title="Admin Account" description="Account details are view-only. Use the form to change the admin password.">
          <div className="settings-admin-compact">
            <div className="settings-readonly-card">
              <h3>Account Information</h3>
              <div className="settings-profile-summary">
                <div className="settings-profile-media">
                  <button type="button" className="settings-profile-photo" title="Change profile photo" onClick={() => profileFileInputRef.current?.click()}>
                    {profileImageSrc ? (
                      <img src={profileImageSrc} alt="Admin profile" />
                    ) : (
                      <UserCog size={36} strokeWidth={1.6} aria-hidden />
                    )}
                  </button>
                  <input ref={profileFileInputRef} className="settings-profile-file-input" type="file" accept="image/*" onChange={handleProfileImageChange} />
                  <button type="button" className="settings-profile-change" onClick={handlePhotoButtonClick} disabled={savingPhoto}>
                    {savingPhoto ? 'Saving...' : profilePhotoFile ? 'Save Photo' : 'Change Photo'}
                  </button>
                  <button type="button" className="settings-profile-default" onClick={resetProfilePhoto} disabled={savingPhoto}>
                    Default Image
                  </button>
                </div>
                <div className="settings-profile-identity">
                  <h4>{valueOrDash(adminFullName)}</h4>
                  <div>
                    <span>Username</span>
                    <strong>{valueOrDash(adminDetails.username)}</strong>
                  </div>
                  <div>
                    <span>Email</span>
                    <strong>{valueOrDash(adminDetails.email)}</strong>
                  </div>
                  <button type="button" className="settings-profile-view" onClick={openProfileModal}>
                    View Full Profile
                  </button>
                </div>
              </div>
              <div className="settings-readonly-grid">
                <ReadonlyItem label="Contact No." value={adminDetails.contact_no} />
                <ReadonlyItem label="Department" value={adminDetails.department} />
                <ReadonlyItem label="Position" value={adminDetails.position} />
                <ReadonlyItem label="Role" value={adminDetails.role} />
                <ReadonlyItem label="Account Created" value={formatDateTime(adminDetails.account_created_at, serverTimezone)} />
                {profileUpdatedAt !== 'No data' && <ReadonlyItem label="Profile Updated" value={profileUpdatedAt} />}
                <ReadonlyItem label="Address" value={adminAddress} />
              </div>
            </div>

            <form className="settings-password-form settings-password-form--compact" onSubmit={savePassword}>
              <h3>Change Password</h3>
              <p>Enter the current password before setting a new password.</p>
              <Input
                label="Current Password"
                name="current_password"
                type={visiblePasswords.current_password ? 'text' : 'password'}
                value={passwordForm.current_password}
                onChange={handlePasswordChange}
                required
                autoComplete="current-password"
                isPassword
                isVisible={visiblePasswords.current_password}
                onToggleVisibility={() => togglePasswordVisibility('current_password')}
              />
              <Input
                label="New Password"
                name="new_password"
                type={visiblePasswords.new_password ? 'text' : 'password'}
                value={passwordForm.new_password}
                onChange={handlePasswordChange}
                error={passwordErrors.new_password}
                required
                autoComplete="new-password"
                isPassword
                isVisible={visiblePasswords.new_password}
                onToggleVisibility={() => togglePasswordVisibility('new_password')}
              />
              <Input
                label="Confirm New Password"
                name="confirm_password"
                type={visiblePasswords.confirm_password ? 'text' : 'password'}
                value={passwordForm.confirm_password}
                onChange={handlePasswordChange}
                required
                autoComplete="new-password"
                isPassword
                isVisible={visiblePasswords.confirm_password}
                onToggleVisibility={() => togglePasswordVisibility('confirm_password')}
              />
              <div className="settings-password-actions">
                <button type="submit" className="btn-primary" disabled={savingPassword}>
                  <KeyRound size={16} />
                  {savingPassword ? 'Updating...' : 'Change Password'}
                </button>
              </div>
            </form>
          </div>
        </SettingsSection>
      );
    }

    return (
      <SettingsSection title="General" description="Core backend, database, and attendance configuration information.">
        <div className="settings-detail-list settings-detail-list--compact">
          <DetailItem label="Backend URL" value={settings.system.backend_url} icon={Server} />
          <DetailItem label="Timezone" value={settings.system.timezone} icon={Activity} />
          <DetailItem label="Database" value="MySQL" icon={Database} />
        </div>
      </SettingsSection>
    );
  };

  return (
    <div className="admin-dashboard">
      <Sidebar isOpen={sidebarOpen} toggleSidebar={toggleSidebar} />

      <div className={`main-content-wrapper ${!sidebarOpen ? 'sidebar-closed' : ''}`}>
        <Header toggleSidebar={toggleSidebar} />

        <main className="main-content admin-list-main settings-page settings-page--compact">
          <header className="admin-list-header settings-header">
            <div>
              <h1 className="dashboard-title">Settings</h1>
              <p className="dashboard-subtitle">System status, device monitoring, alerts, and admin security.</p>
            </div>
            <button type="button" className="admin-secondary-action" onClick={fetchSettings} disabled={loading}>
              <RefreshCw size={16} className={loading ? 'spin-icon' : ''} />
              Refresh
            </button>
          </header>

          {loadError && (
            <div className="notification error settings-notice" role="alert">
              <AlertCircle />
              <span>{loadError}</span>
            </div>
          )}

          {notice && (
            <div className={`notification ${notice.type} settings-notice`} role="alert">
              {notice.type === 'success' ? <CheckCircle /> : <AlertCircle />}
              <span>{notice.message}</span>
            </div>
          )}

          <section className="admin-summary-grid settings-summary-grid" aria-label="System status summary">
            {summaryTiles.map((tile) => (
              <div className="admin-summary-tile settings-summary-tile" key={tile.label}>
                <span className={`admin-summary-icon ${tile.color}`}>
                  <tile.icon size={18} />
                </span>
                <div>
                  <p>{tile.label}</p>
                  <strong>{tile.value}</strong>
                </div>
              </div>
            ))}
          </section>

          <section className="admin-list-card settings-shell">
            <nav className="settings-tabs" aria-label="Settings sections">
              {tabs.map((tab) => (
                <button
                  key={tab.id}
                  type="button"
                  className={`settings-tab ${activeTab === tab.id ? 'is-active' : ''}`}
                  onClick={() => setActiveTab(tab.id)}
                >
                  <tab.icon size={16} />
                  <span>{tab.label}</span>
                </button>
              ))}
            </nav>

            <div className="settings-tab-panel" key={activeTab}>
              {renderActiveTab()}
            </div>
          </section>
        </main>
      </div>
      {showProfileModal && (
        <div className="settings-profile-modal" role="dialog" aria-modal="true" aria-labelledby="admin-profile-title">
          <button type="button" className="settings-profile-modal-backdrop" aria-label="Close profile" onClick={closeProfileModal} />
          <form className="settings-profile-modal-card" style={{ width: 'min(48rem, 100%)' }} onSubmit={saveProfile}>
            <div className="settings-profile-modal-head">
              <div className="settings-profile-modal-title">
                <span className="settings-profile-modal-avatar">
                  {profileImageSrc ? <img src={profileImageSrc} alt="Admin profile" /> : <UserCog size={28} strokeWidth={1.6} aria-hidden />}
                </span>
                <div>
                  <h2 id="admin-profile-title">{valueOrDash(adminFullName)}</h2>
                  <p>{valueOrDash(adminDetails.email)}</p>
                </div>
              </div>
              <div className="settings-profile-modal-actions">
                <button type="button" className="settings-profile-modal-close" onClick={toggleProfileEditing}>
                  {profileEditing ? 'Cancel Edit' : 'Edit'}
                </button>
                <button type="submit" className="settings-profile-save" disabled={!profileEditing || savingProfile}>
                  <Save size={16} />
                  {savingProfile ? 'Saving...' : 'Save'}
                </button>
                <button type="button" className="settings-profile-modal-close" onClick={closeProfileModal}>
                  Close
                </button>
              </div>
            </div>
            <div style={{ padding: '0.25rem 0', display: 'flex', flexDirection: 'column', gap: '0.75rem' }}>
              <div style={{ padding: '1rem 1.25rem 0.75rem', borderBottom: '1px solid #f1f5f9' }}>
                <h3 style={{ margin: '0 0 0.75rem', color: '#0f172a', fontSize: '0.82rem', fontWeight: 700, textTransform: 'uppercase', letterSpacing: '0.04em', display: 'flex', alignItems: 'center', gap: '0.35rem' }}><UserCog size={14} /> Personal Information</h3>
                <div className="settings-profile-edit-panel" style={{ padding: 0, border: 'none' }}>
                  {profileModalFields.filter(f => ['Full Name', 'First Name', 'Middle Name', 'Surname', 'Name Extension', 'Birthday', 'Email', 'Contact No.'].includes(f.label)).map((field) => {
                    const locked = Boolean(field.locked);
                    const value = field.name ? profileForm[field.name] || '' : valueOrDash(field.value);
                    return (
                      <label className={`${field.wide ? 'is-wide' : ''} ${locked ? 'is-locked' : ''}`} key={field.label}>
                        <span>{field.label}</span>
                        <input type={field.type || 'text'} name={field.name} value={value} onChange={field.name ? handleProfileFieldChange : undefined} disabled={locked || !profileEditing} readOnly={locked || !field.name} />
                      </label>
                    );
                  })}
                </div>
              </div>
              <div style={{ padding: '0.75rem 1.25rem', borderBottom: '1px solid #f1f5f9' }}>
                <h3 style={{ margin: '0 0 0.75rem', color: '#0f172a', fontSize: '0.82rem', fontWeight: 700, textTransform: 'uppercase', letterSpacing: '0.04em', display: 'flex', alignItems: 'center', gap: '0.35rem' }}><UserCog size={14} /> Address</h3>
                <div className="settings-profile-edit-panel" style={{ padding: 0, border: 'none' }}>
                  {profileModalFields.filter(f => ['Street', 'Barangay', 'City', 'Province', 'Postal Code', 'Address'].includes(f.label)).map((field) => {
                    const locked = Boolean(field.locked);
                    const value = field.name ? profileForm[field.name] || '' : valueOrDash(field.value);
                    return (
                      <label className={`${field.wide ? 'is-wide' : ''} ${locked ? 'is-locked' : ''}`} key={field.label}>
                        <span>{field.label}</span>
                        <input type={field.type || 'text'} name={field.name} value={value} onChange={field.name ? handleProfileFieldChange : undefined} disabled={locked || !profileEditing} readOnly={locked || !field.name} />
                      </label>
                    );
                  })}
                </div>
              </div>
              <div style={{ padding: '0.75rem 1.25rem' }}>
                <h3 style={{ margin: '0 0 0.75rem', color: '#0f172a', fontSize: '0.82rem', fontWeight: 700, textTransform: 'uppercase', letterSpacing: '0.04em', display: 'flex', alignItems: 'center', gap: '0.35rem' }}><UserCog size={14} /> Account</h3>
                <div className="settings-profile-edit-panel" style={{ padding: 0, border: 'none' }}>
                  {profileModalFields.filter(f => ['Username', 'Department', 'Position', 'Role', 'Account Created', 'Profile Updated'].includes(f.label)).map((field) => {
                    const locked = Boolean(field.locked);
                    const value = field.name ? profileForm[field.name] || '' : valueOrDash(field.value);
                    return (
                      <label className={`${field.wide ? 'is-wide' : ''} ${locked ? 'is-locked' : ''}`} key={field.label}>
                        <span>{field.label}</span>
                        <input type={field.type || 'text'} name={field.name} value={value} onChange={field.name ? handleProfileFieldChange : undefined} disabled={locked || !profileEditing} readOnly={locked || !field.name} />
                      </label>
                    );
                  })}
                </div>
              </div>
            </div>
          </form>
        </div>
      )}
    </div>
  );
};

function SettingsSection({ title, description, action, children }) {
  return (
    <div className="settings-section">
      <div className="settings-section-header">
        <div>
          <h2>{title}</h2>
          <p>{description}</p>
        </div>
        {action}
      </div>
      {children}
    </div>
  );
}

function DetailItem({ label, value, icon: Icon }) {
  return (
    <div className="settings-detail-item">
      <span className="settings-detail-icon">
        <Icon size={17} />
      </span>
      <div>
        <small>{label}</small>
        <strong>{valueOrDash(value)}</strong>
      </div>
    </div>
  );
}

function ReadonlyItem({ label, value }) {
  return (
    <div className="settings-readonly-item">
      <small>{label}</small>
      <strong>{valueOrDash(value)}</strong>
    </div>
  );
}

function EmptySettingsState({ icon: Icon, title, message }) {
  return (
    <div className="settings-empty-state">
      <Icon size={28} strokeWidth={1.5} />
      <div>
        <strong>{title}</strong>
        <p>{message}</p>
      </div>
    </div>
  );
}

function Input({
  label,
  name,
  value,
  onChange,
  type = 'text',
  required = false,
  autoComplete,
  error,
  isPassword = false,
  isVisible = false,
  onToggleVisibility,
}) {
  const ToggleIcon = isVisible ? EyeOff : Eye;

  return (
    <label className="form-group">
      <span className="form-label">{label}</span>
      <span className={isPassword ? 'settings-password-input-wrap' : undefined}>
        <input
          className={`form-input${error ? ' is-error' : ''}`}
          type={type}
          name={name}
          value={value || ''}
          onChange={onChange}
          required={required}
          autoComplete={autoComplete || (isPassword ? 'new-password' : 'off')}
        />
        {isPassword && (
          <button
            type="button"
            className="settings-password-toggle"
            onClick={onToggleVisibility}
            aria-label={isVisible ? `Hide ${label}` : `Show ${label}`}
            title={isVisible ? 'Hide password' : 'Show password'}
          >
            <ToggleIcon size={16} />
          </button>
        )}
      </span>
      {error && <span className="settings-inline-error">{error}</span>}
    </label>
  );
}

export default Settings;
