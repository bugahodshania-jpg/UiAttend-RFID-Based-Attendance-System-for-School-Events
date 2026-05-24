import React from 'react';
import { NavLink, useNavigate } from 'react-router-dom';
import {
  BarChart3,
  ChevronLeft,
  ChevronRight,
  Headphones,
  IdCard,
  LogOut,
  UserRound,
  X,
} from 'lucide-react';
import logo from '../../assets/UiAttend_logo.png';
import { useAuth } from '../../context/AuthContext.jsx';
import '../../styles/User_Dashboard/UserDashboard.css';

const menuItems = [
  { icon: BarChart3, label: 'Dashboard', path: '/user/dashboard' },
  { icon: IdCard, label: 'Attendance Records', path: '/user/attendance-records' },
  { icon: UserRound, label: 'My Account', path: '/user/account' },
  { icon: Headphones, label: 'Support & Concerns', path: '/user/support' },
];

export default function UserSidebar({ isOpen, toggleSidebar }) {
  const navigate = useNavigate();
  const { logout } = useAuth();

  const handleLogout = async () => {
    try {
      await logout();
    } finally {
      navigate('/login');
    }
  };

  return (
    <>
      {isOpen && <button type="button" className="user-mobile-overlay" onClick={toggleSidebar} aria-label="Close user sidebar" />}

      <aside className={`user-sidebar ${!isOpen ? 'is-closed' : ''}`}>
        <div className="user-sidebar-content">
          <header className="user-sidebar-header">
            <div className="user-sidebar-brand">
              <img src={logo} alt="UiAttend" />
              <strong>UiAttend</strong>
              {!isOpen && (
                <button type="button" className="user-sidebar-logo-toggle" onClick={toggleSidebar} aria-label="Open sidebar">
                  <ChevronRight size={18} />
                </button>
              )}
            </div>

            {isOpen && (
              <button type="button" className="user-sidebar-toggle" onClick={toggleSidebar} aria-label="Collapse sidebar">
                <ChevronLeft size={18} />
              </button>
            )}
            <button type="button" className="user-sidebar-mobile-close" onClick={toggleSidebar} aria-label="Close menu">
              <X size={18} />
            </button>
          </header>

          <nav className="user-sidebar-nav" aria-label="User dashboard navigation">
            {menuItems.map((item) => (
              <NavLink
                key={item.path}
                to={item.path}
                className={({ isActive }) => `user-sidebar-link${isActive ? ' is-active' : ''}`}
                onClick={() => {
                  if (window.innerWidth <= 1024) toggleSidebar();
                }}
              >
                <item.icon size={19} />
                <span>{item.label}</span>
              </NavLink>
            ))}
          </nav>

          <footer className="user-sidebar-footer">
            <button type="button" className="user-sidebar-logout" onClick={handleLogout}>
              <LogOut size={19} />
              <span>Logout</span>
            </button>
          </footer>
        </div>
      </aside>
    </>
  );
}
