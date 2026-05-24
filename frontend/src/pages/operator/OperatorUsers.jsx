import React, { useState, useEffect, useMemo } from 'react';
import OperatorSidebar from '../../components/OperatorSidebar';
import Header from '../../components/Navbar';
import { Users, Search, X, AlertCircle } from 'lucide-react';
import { API_BASE_URL } from '../../config/api.js';
import { useAuth } from '../../context/AuthContext.jsx';
import usePersistedSidebar from '../../hooks/usePersistedSidebar.js';
import '../../styles/Admin_Dashboard/AdminDashboard.css';

const emptyValue = '-';
const PAGE_SIZE = 10;

export default function OperatorUsers() {
  const { sidebarOpen, toggleSidebar } = usePersistedSidebar();
  const { user } = useAuth();
  const operator = user?.operator || {};
  const organization = operator.organization || '';

  const [students, setStudents] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [searchTerm, setSearchTerm] = useState('');
  const [currentPage, setCurrentPage] = useState(1);

  const fetchStudents = async () => {
    try {
      setError(null);
      setLoading(true);
      const response = await fetch(`${API_BASE_URL}/api/operator/students_list.php`, { credentials: 'include' });
      const result = await response.json();
      if (result.success) {
        setStudents(result.data || []);
      } else {
        setError(result.message || 'Failed to load students');
      }
    } catch (e) {
      setError('Could not reach the server.');
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => { fetchStudents(); }, []);

  const filteredStudents = useMemo(() => {
    const q = searchTerm.toLowerCase();
    return students.filter((s) =>
      s.name?.toLowerCase().includes(q) ||
      (s.schoolId || '').toLowerCase().includes(q) ||
      (s.rfid || '').toLowerCase().includes(q) ||
      (s.email || '').toLowerCase().includes(q)
    );
  }, [searchTerm, students]);

  useEffect(() => { setCurrentPage(1); }, [searchTerm]);

  const maleCount = students.filter((s) => String(s.sex || '').trim().toLowerCase() === 'male').length;
  const femaleCount = students.filter((s) => String(s.sex || '').trim().toLowerCase() === 'female').length;
  const totalPages = Math.max(1, Math.ceil(filteredStudents.length / PAGE_SIZE));
  const safePage = Math.min(currentPage, totalPages);
  const paginated = filteredStudents.slice((safePage - 1) * PAGE_SIZE, safePage * PAGE_SIZE);

  return (
    <div className="admin-dashboard admin-list-page">
      <OperatorSidebar isOpen={sidebarOpen} toggleSidebar={toggleSidebar} />
      <div className={`main-content-wrapper ${!sidebarOpen ? 'sidebar-closed' : ''}`}>
        <Header toggleSidebar={toggleSidebar} />
        <main className="main-content admin-list-main">
          <header className="admin-list-header">
            <div>
              <h1 className="dashboard-title">Student Directory</h1>
              <p className="dashboard-subtitle">Viewing students scoped to <strong>{organization}</strong>.</p>
            </div>
          </header>

          <section className="admin-summary-grid" aria-label="Student summary">
            <div className="admin-summary-tile"><span className="admin-summary-icon admin-summary-icon--blue"><Users size={18} /></span><div><p>Total Students</p><strong>{students.length}</strong></div></div>
            <div className="admin-summary-tile"><span className="admin-summary-icon admin-summary-icon--male"><Users size={18} /></span><div><p>Male</p><strong>{maleCount}</strong></div></div>
            <div className="admin-summary-tile"><span className="admin-summary-icon admin-summary-icon--female"><Users size={18} /></span><div><p>Female</p><strong>{femaleCount}</strong></div></div>
          </section>

          {error && <div className="notification error"><AlertCircle /><span>{error}</span></div>}

          <section className="admin-list-card student-directory-card">
            <div className="admin-list-toolbar">
              <div>
                <h2>Student Directory</h2>
                <p>{filteredStudents.length} result{filteredStudents.length === 1 ? '' : 's'} found</p>
              </div>
              <div className="admin-search-control">
                <Search size={17} />
                <input type="text" placeholder="Search name, ID, RFID, or email" value={searchTerm} onChange={(e) => setSearchTerm(e.target.value)} />
                {searchTerm && <button type="button" onClick={() => setSearchTerm('')} aria-label="Clear search"><X size={15} /></button>}
              </div>
            </div>
            <div className="admin-table-wrap">
              {loading ? (
                <div className="loading-state"><p>Loading students...</p></div>
              ) : filteredStudents.length > 0 ? (
                <>
                  <table className="admin-data-table admin-data-table--students">
                    <thead>
                      <tr>
                        <th>Name</th><th>School ID</th><th>RFID UID</th><th>Program</th><th>Year / Section</th><th>Sex</th>
                      </tr>
                    </thead>
                    <tbody>
                      {paginated.map((student) => (
                        <tr key={student.id}>
                          <td><div className="admin-person-cell"><span>{student.name || emptyValue}</span><small>{student.email || 'No email'}</small></div></td>
                          <td>{student.schoolId || emptyValue}</td>
                          <td>{student.rfid || emptyValue}</td>
                          <td>{student.program || emptyValue}</td>
                          <td>{student.yearLevel || student.section ? `${student.yearLevel || emptyValue} - ${student.section || emptyValue}` : emptyValue}</td>
                          <td>{student.sex || emptyValue}</td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                  <div className="admin-pagination">
                    <span>Page {safePage} of {totalPages}</span>
                    <div>
                      <button type="button" onClick={() => setCurrentPage((p) => Math.max(1, p - 1))} disabled={safePage === 1}>Previous</button>
                      <button type="button" onClick={() => setCurrentPage((p) => Math.min(totalPages, p + 1))} disabled={safePage === totalPages}>Next</button>
                    </div>
                  </div>
                </>
              ) : (
                <div className="no-records"><Users /><p>No students found.</p></div>
              )}
            </div>
          </section>
        </main>
      </div>
    </div>
  );
}
