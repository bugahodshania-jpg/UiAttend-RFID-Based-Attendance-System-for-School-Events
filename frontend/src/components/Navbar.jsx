import React, { useEffect, useState } from 'react';
import { Bell, LogOut, Settings, User, UserCircle, Menu } from 'lucide-react';
import { useNavigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext.jsx';
import { API_BASE_URL } from '../config/api.js';
import '../styles/Admin_Dashboard/AdminDashboard.css';

const Header = ({ toggleSidebar, title, subtitle }) => {
  const navigate = useNavigate();
  const { user, logout } = useAuth();
  const [profileMenuOpen, setProfileMenuOpen] = useState(false);
  const [notificationsOpen, setNotificationsOpen] = useState(false);
  const [notifications, setNotifications] = useState([]);
  const [notificationCount, setNotificationCount] = useState(0);
  const student = user?.student || {};
  const operator = user?.operator || {};
  const studentName = [student.first_name, student.middle_name, student.surname, student.name_ext].filter(Boolean).join(' ');
  const operatorName = [operator.first_name, operator.middle_name, operator.surname, operator.name_ext].filter(Boolean).join(' ');
  let profileName = user?.username || 'User';
  if (user?.role === 'user') profileName = studentName || user?.username || 'Student';
  else if (user?.role === 'operator') profileName = operatorName || user?.username || 'Operator';
  else if (user?.role === 'admin') profileName = user?.username || 'Admin User';

  let profileRole = user?.role || 'User';
  if (user?.role === 'user') profileRole = student.school_id || 'Student Portal';
  else if (user?.role === 'operator') profileRole = operator.organization || 'Operator';
  else if (user?.role === 'admin') profileRole = 'Administrator';
  const profileInitials = profileName
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part[0])
    .join('')
    .toUpperCase();

  useEffect(() => {
    if (!user?.role) {
      setNotifications([]);
      setNotificationCount(0);
      return undefined;
    }

    let cancelled = false;
    const loadNotifications = async () => {
      try {
        const requests = [
          fetch(`${API_BASE_URL}/api/concern_notifications.php`, {
            credentials: 'include',
          }),
        ];

        if (user.role === 'admin') {
          requests.push(fetch(`${API_BASE_URL}/api/settings.php`, {
            credentials: 'include',
          }));
        }

        const responses = await Promise.all(requests);
        const concernResult = await responses[0].json();
        const concernNotifications = responses[0].ok && concernResult.success ? concernResult.notifications || [] : [];
        const concernCount = responses[0].ok && concernResult.success ? Number(concernResult.count || 0) : 0;

    let settingsNotifications = [];
        if ((user.role === 'admin' || user.role === 'operator') && responses[1]) {
          const settingsResult = await responses[1].json();
          settingsNotifications = responses[1].ok && settingsResult.success ? settingsResult.data?.notifications || [] : [];
        }

        if (!cancelled) {
          setNotifications([...concernNotifications, ...settingsNotifications]);
          setNotificationCount(concernCount + settingsNotifications.length);
        }
      } catch {
        if (!cancelled) {
          setNotifications([]);
          setNotificationCount(0);
        }
      }
    };

    loadNotifications();
    const interval = window.setInterval(loadNotifications, 60000);
    return () => {
      cancelled = true;
      window.clearInterval(interval);
    };
  }, [user?.role]);

  const handleLogout = async () => {
    try {
      await logout();
    } finally {
      navigate('/login');
    }
  };

  const openSettings = (profile = false) => {
    setProfileMenuOpen(false);
    if (user?.role === 'admin') {
      navigate(`/admin/settings?tab=admin${profile ? '&profile=1' : ''}`);
      return;
    }
    if (user?.role === 'operator') {
      navigate('/operator/settings');
      return;
    }
    navigate('/user/account');
  };

  const formatNotificationTime = (value) => {
    if (!value) return 'No timestamp';
    const parsed = new Date(value);
    if (Number.isNaN(parsed.getTime())) return value;
    return parsed.toLocaleString('en-PH', {
      timeZone: 'Asia/Manila',
      year: 'numeric',
      month: 'short',
      day: 'numeric',
      hour: 'numeric',
      minute: '2-digit',
      hour12: true,
    });
  };

  return (
    <header className="header">
      <div className="header-content">
        {/* Left side */}
        <div className="header-left">
          <button
            onClick={toggleSidebar}
            className="mobile-menu-toggle"
          >
            <Menu />
          </button>
          {(title || subtitle) && (
            <div className="header-page-title">
              {title && <h1>{title}</h1>}
              {subtitle && <p>{subtitle}</p>}
            </div>
          )}
        </div>

        {/* Right side */}
        <div className="header-right">
          {/* Notifications */}
          <div className="header-notification-menu">
            <button
              type="button"
              className="header-notification"
              onClick={() => setNotificationsOpen((open) => !open)}
              aria-expanded={notificationsOpen}
              aria-haspopup="menu"
            >
              <Bell />
              {notificationCount > 0 && <span className="notification-badge">{notificationCount > 99 ? '99+' : notificationCount}</span>}
            </button>
            {notificationsOpen && (
              <div className="header-notification-dropdown" role="menu">
                <div className="header-notification-head">
                  <strong>Notifications</strong>
                  <span>Asia/Manila</span>
                </div>
                {notifications.length > 0 ? (
                  notifications.map((item) => (
                    <article className={`header-notification-item is-${item.type || 'info'}`} key={item.id || item.title}>
                      <strong>{item.title}</strong>
                      <p>{item.message}</p>
                      <small>{formatNotificationTime(item.created_at)}</small>
                    </article>
                  ))
                ) : (
                  <div className="header-notification-empty">No active notifications</div>
                )}
              </div>
            )}
          </div>

          {/* User profile */}
          <div className="header-profile-menu">
            <button
              type="button"
              className="header-profile"
              onClick={() => setProfileMenuOpen((open) => !open)}
              aria-expanded={profileMenuOpen}
              aria-haspopup="menu"
            >
              <div className="profile-info">
                <p className="profile-name">{profileName}</p>
                <p className="profile-role">{profileRole}</p>
              </div>
              <span className="profile-avatar">
                {user?.role === 'user' ? <strong>{profileInitials || 'ST'}</strong> : <User />}
              </span>
            </button>
            {profileMenuOpen && (
              <div className="header-profile-dropdown" role="menu">
                <button type="button" onClick={() => openSettings(true)} role="menuitem">
                  <UserCircle size={16} />
                  View Full Profile
                </button>
                <button type="button" onClick={() => openSettings(false)} role="menuitem">
                  <Settings size={16} />
                  {user?.role === 'admin' ? 'Admin Account' : user?.role === 'operator' ? 'Operator Account' : 'My Account'}
                </button>
                {user?.role === 'user' && user?.operator && (
                  <button
                    type="button"
                    onClick={() => {
                      setProfileMenuOpen(false);
                      navigate(window.location.pathname.startsWith('/operator') ? '/user/dashboard' : '/operator/dashboard');
                    }}
                    role="menuitem"
                    style={{ borderTop: '1px solid #f1f5f9' }}
                  >
                    <UserCircle size={16} />
                    Switch to {window.location.pathname.startsWith('/operator') ? 'Student' : 'Operator'} Dashboard
                  </button>
                )}
                <button type="button" onClick={handleLogout} role="menuitem" className="is-danger">
                  <LogOut size={16} />
                  Logout
                </button>
              </div>
            )}
          </div>
        </div>
      </div>
    </header>
  );
};

export default Header;
