import React from 'react';
import { Menu, User } from 'lucide-react';
import Header from '../../components/Navbar.jsx';
import usePersistedSidebar from '../../hooks/usePersistedSidebar.js';
import { useAuth } from '../../context/AuthContext.jsx';
import UserSidebar from './UserSidebar.jsx';
import '../../styles/User_Dashboard/UserDashboard.css';

export default function UserLayout({ title, subtitle, children, showWelcomeStrip = true }) {
  const { sidebarOpen, toggleSidebar } = usePersistedSidebar();
  const { user } = useAuth();
  const student = user?.student || {};
  const fullName = [student.first_name, student.middle_name, student.surname].filter(Boolean).join(' ') || user?.username || 'Student';

  return (
    <div className="user-dashboard-shell">
      <UserSidebar isOpen={sidebarOpen} toggleSidebar={toggleSidebar} />

      <div className={`user-main-wrapper ${!sidebarOpen ? 'is-sidebar-closed' : ''}`}>
        <Header toggleSidebar={toggleSidebar} title={title} subtitle={subtitle} />
        <main className="user-main">
          <button type="button" className="user-mobile-menu" onClick={toggleSidebar}>
            <Menu size={18} />
            Menu
          </button>

          {showWelcomeStrip && (
            <section className="user-welcome-strip">
              <div>
                <span className="user-eyebrow">Student Portal</span>
                <h1>{title}</h1>
                {subtitle && <p>{subtitle}</p>}
              </div>
              <div className="user-mini-profile">
                <span>
                  <User size={18} />
                </span>
                <div>
                  <strong>{fullName}</strong>
                  <small>{student.school_id || 'School ID not available'}</small>
                </div>
              </div>
            </section>
          )}

          {children}
        </main>
      </div>
    </div>
  );
}
