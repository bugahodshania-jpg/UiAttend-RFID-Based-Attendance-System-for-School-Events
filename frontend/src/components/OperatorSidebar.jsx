import React from 'react';
import { NavLink, useNavigate } from 'react-router-dom';
import {
  Users, Settings, LogOut, X, ChevronLeft, ChevronRight,
  Clock, LayoutDashboard, CalendarCheck2, Radio, MessageSquareText,
} from 'lucide-react';
import logo from '../assets/UiAttend_logo.png';
import { useAuth } from '../context/AuthContext.jsx';
import '../styles/Admin_Dashboard/AdminDashboard.css';

const OperatorSidebar = ({ isOpen, toggleSidebar }) => {
  const navigate = useNavigate();
  const { logout } = useAuth();

  const handleLogout = async () => {
    try {
      await logout();
      navigate('/login');
    } catch (error) {
      console.error('Logout error:', error);
      navigate('/login');
    }
  };

  const menuItems = [
    { icon: LayoutDashboard, label: 'Dashboard', path: '/operator/dashboard' },
    { icon: Radio, label: 'Live Attendance', path: '/operator/live-attendance' },
    { icon: CalendarCheck2, label: 'Attendance', path: '/operator/attendance-logs' },
    { icon: Users, label: 'Users', path: '/operator/users' },
    { icon: Clock, label: 'Time Configuration', path: '/operator/time-config' },
    { icon: MessageSquareText, label: 'Concerns', path: '/operator/concerns' },
    { icon: Settings, label: 'Settings', path: '/operator/settings' },
  ];

  return (
    <>
      {isOpen && (
        <div className="mobile-overlay show" onClick={toggleSidebar} />
      )}

      <div className={`sidebar ${!isOpen ? 'sidebar-closed' : ''}`}>
        <div className="sidebar-content">
          <div className="sidebar-header">
            <div className="sidebar-header-left sidebar-brand-shell">
              <img src={logo} alt="UiAttend" className="sidebar-logo-img" />
              <h2 className="sidebar-logo">UiAttend</h2>
              {!isOpen && (
                <button
                  type="button"
                  onClick={toggleSidebar}
                  className="sidebar-logo-toggle"
                  title="Open sidebar"
                  aria-label="Open sidebar"
                >
                  <ChevronRight />
                </button>
              )}
            </div>
            <div className="sidebar-header-right">
              {isOpen && (
                <button
                  type="button"
                  onClick={toggleSidebar}
                  className="sidebar-toggle-btn desktop-toggle"
                  title="Close sidebar"
                  aria-label="Close sidebar"
                >
                  <ChevronLeft />
                </button>
              )}
              <button onClick={toggleSidebar} className="mobile-menu-toggle" title="Close menu">
                <X />
              </button>
            </div>
          </div>

          <nav className="sidebar-nav">
            {menuItems.map((item, index) => (
              <NavLink
                key={index}
                to={item.path}
                className={({ isActive }) =>
                  `sidebar-nav-item${isActive ? ' active' : ''}`
                }
                onClick={() => {
                  if (window.innerWidth <= 1024) toggleSidebar();
                }}
              >
                <item.icon />
                <span>{item.label}</span>
              </NavLink>
            ))}
          </nav>

          <div className="sidebar-footer">
            <button type="button" onClick={handleLogout} className="sidebar-logout">
              <LogOut />
              <span>Logout</span>
            </button>
          </div>
        </div>
      </div>
    </>
  );
};

export default OperatorSidebar;
