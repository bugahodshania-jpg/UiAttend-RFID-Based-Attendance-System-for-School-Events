import React from 'react';
import Sidebar from '../../components/Sidebar';
import Header from '../../components/Navbar';
import usePersistedSidebar from '../../hooks/usePersistedSidebar.js';
import '../../styles/Admin_Dashboard/AdminDashboard.css';

export default function AdminPlaceholder({ title, subtitle }) {
  const { sidebarOpen, toggleSidebar } = usePersistedSidebar();

  return (
    <div className="admin-dashboard">
      <Sidebar isOpen={sidebarOpen} toggleSidebar={toggleSidebar} />
      <div className={`main-content-wrapper ${!sidebarOpen ? 'sidebar-closed' : ''}`}>
        <Header toggleSidebar={toggleSidebar} />
        <main className="main-content">
          <h1 className="dashboard-title">{title}</h1>
          <p className="dashboard-subtitle">{subtitle}</p>
        </main>
      </div>
    </div>
  );
}
