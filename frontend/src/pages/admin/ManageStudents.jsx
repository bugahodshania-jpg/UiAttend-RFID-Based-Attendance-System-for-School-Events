import React, { useState, useEffect, useCallback, useMemo, useRef } from 'react';
import { useLocation, useNavigate } from 'react-router-dom';
import Sidebar from '../../components/Sidebar';
import Header from '../../components/Navbar';
import { Users, Plus, Search, Edit, Trash2, AlertCircle, User, X, CheckCircle, Loader, Camera, RefreshCw, BookOpen, CreditCard, MapPin, Info, LockKeyhole, Eye, EyeOff, Building2, ShieldCheck } from 'lucide-react';
import { API_BASE_URL } from '../../config/api.js';
import usePersistedSidebar from '../../hooks/usePersistedSidebar.js';
import '../../styles/Admin_Dashboard/AdminDashboard.css';

const emptyValue = '-';
const PAGE_SIZE = 10;

const programOptions = [
  { department: 'College of Engineering and Information Technology', program: 'BS Information Technology' },
  { department: 'College of Engineering and Information Technology', program: 'BS Electrical Engineering' },
  { department: 'College of Engineering and Information Technology', program: 'BS Computer Engineering' },
  { department: 'College of Business and Accountancy', program: 'BS Accountancy' },
  { department: 'College of Business and Accountancy', program: 'BS Business Administration' },
  { department: 'College of Business and Accountancy', program: 'BS Entrepreneurship' },
  { department: 'College of Tourism and Hospitality Management', program: 'BS Tourism' },
  { department: 'College of Tourism and Hospitality Management', program: 'BS Hospitality Management' },
  { department: 'College of Industrial Technology and Teacher Education', program: 'BS Industrial Technology' },
  { department: 'College of Industrial Technology and Teacher Education', program: 'BT Vocational Teacher Education' },
  { department: 'College of Industrial Technology and Teacher Education', program: 'BT Livelihood Education' },
];

const departments = [...new Set(programOptions.map((item) => item.department))];
const sectionOptions = ['Block A', 'Block B', 'Block C', 'Block D', 'Block E'];

const ManageStudents = () => {
  const navigate = useNavigate();
  const location = useLocation();
  const { sidebarOpen, toggleSidebar } = usePersistedSidebar();
  const [activeTab, setActiveTab] = useState('students');
  const [students, setStudents] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [searchTerm, setSearchTerm] = useState('');
  const [currentPage, setCurrentPage] = useState(1);
  const [successMessage, setSuccessMessage] = useState(Boolean(location.state?.registrationSuccess));
  const [editModalOpen, setEditModalOpen] = useState(false);
  const [editingStudent, setEditingStudent] = useState(null);
  const [editFormData, setEditFormData] = useState({});
  const [editLoading, setEditLoading] = useState(false);
  const [editSaving, setEditSaving] = useState(false);
  const [editError, setEditError] = useState(null);
  const [editSuccess, setEditSuccess] = useState(false);
  const [editNewPassword, setEditNewPassword] = useState('');
  const [editConfirmPassword, setEditConfirmPassword] = useState('');
  const [editShowPassword, setEditShowPassword] = useState(false);
  const [editPasswordError, setEditPasswordError] = useState('');
  const videoRef = useRef(null);
  const canvasRef = useRef(null);
  const cameraStreamRef = useRef(null);
  const [cameraActive, setCameraActive] = useState(false);
  const [cameraError, setCameraError] = useState('');

  // Operator state
  const [operators, setOperators] = useState([]);
  const [operatorsLoading, setOperatorsLoading] = useState(false);
  const [operatorSearch, setOperatorSearch] = useState('');
  const [operatorPage, setOperatorPage] = useState(1);
  const [operatorSuccess, setOperatorSuccess] = useState('');
  const [editOperatorModalOpen, setEditOperatorModalOpen] = useState(false);
  const [editingOperator, setEditingOperator] = useState(null);
  const [editOperatorForm, setEditOperatorForm] = useState({});
  const [editOperatorSaving, setEditOperatorSaving] = useState(false);
  const [operatorEditMode, setOperatorEditMode] = useState(false);
  const [studentEditMode, setStudentEditMode] = useState(false);
  const [operatorEditNotice, setOperatorEditNotice] = useState(null);
  const [operatorNewPassword, setOperatorNewPassword] = useState('');
  const [operatorConfirmPassword, setOperatorConfirmPassword] = useState('');
  const [operatorPasswordError, setOperatorPasswordError] = useState('');
  const [operatorShowPassword, setOperatorShowPassword] = useState(false);
  const [contactNoError, setContactNoError] = useState('');
  const [operatorUsername, setOperatorUsername] = useState('');
  const [usernameError, setUsernameError] = useState('');

  const fetchStudents = useCallback(async () => {
    try {
      setError(null);
      setLoading(true);
      const response = await fetch(`${API_BASE_URL}/api/students_list.php`);
      const result = await response.json();
      if (result.success) {
        setStudents(result.data || []);
      } else {
        setError(result.message || 'Failed to load students');
      }
    } catch (e) {
      console.error(e);
      setError('Could not reach the server.');
    } finally {
      setLoading(false);
    }
  }, []);

  const fetchOperators = useCallback(async () => {
    try {
      setOperatorsLoading(true);
      const response = await fetch(`${API_BASE_URL}/api/operators_list.php`);
      const result = await response.json();
      if (result.success) {
        setOperators(result.data || []);
      }
    } catch (e) {
      console.error(e);
    } finally {
      setOperatorsLoading(false);
    }
  }, []);

  useEffect(() => {
    fetchStudents();
    fetchOperators();
  }, [fetchStudents, fetchOperators]);

  useEffect(() => {
    if (location.state?.operatorSuccess) {
      setOperatorSuccess(location.state.operatorSuccess);
      const timer = setTimeout(() => setOperatorSuccess(''), 4000);
      return () => clearTimeout(timer);
    }
  }, [location.state]);

  const openEditModal = async (studentId) => {
    setEditModalOpen(true);
    setStudentEditMode(false);
    setEditLoading(true);
    setEditError(null);
    setEditNewPassword('');
    setEditConfirmPassword('');
    setEditPasswordError('');
    try {
      const response = await fetch(`${API_BASE_URL}/api/students/read.php?id=${studentId}`);
      const result = await response.json();
      if (result.success) {
        setEditingStudent(result.data);
        setEditFormData({
          section: result.data.section || '',
          program: result.data.program || '',
          school_department: result.data.schoolDepartment || '',
          rfid: result.data.rfid || '',
          contact_no: result.data.contactNo || '',
          street: result.data.street || '',
          barangay: result.data.barangay || '',
          city: result.data.city || '',
          province: result.data.province || '',
          postal_code: result.data.postalCode || '',
          student_image: result.data.studentImage || '',
        });
      } else {
        setEditError(result.message || 'Could not load student data');
      }
    } catch (e) {
      setEditError('Could not reach the server.');
    } finally {
      setEditLoading(false);
    }
  };

  const handleEditFieldChange = (field, value) => {
    setEditFormData((prev) => {
      if (field === 'school_department') {
        return { ...prev, school_department: value, program: '' };
      }
      return { ...prev, [field]: value };
    });
  };

  const startCamera = async () => {
    try {
      setCameraError('');
      const stream = await navigator.mediaDevices.getUserMedia({
        video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } },
        audio: false,
      });
      cameraStreamRef.current = stream;
      if (videoRef.current) {
        videoRef.current.srcObject = stream;
        await videoRef.current.play();
      }
      setCameraActive(true);
    } catch (error) {
      setCameraError('Camera access was not allowed or no camera was found.');
      setCameraActive(false);
    }
  };

  const stopCamera = () => {
    if (cameraStreamRef.current) {
      cameraStreamRef.current.getTracks().forEach((track) => track.stop());
      cameraStreamRef.current = null;
    }
    if (videoRef.current) videoRef.current.srcObject = null;
    setCameraActive(false);
    setCameraError('');
  };

  const captureImage = () => {
    const video = videoRef.current;
    const canvas = canvasRef.current;
    if (!video || !canvas) return;
    const width = video.videoWidth || 640;
    const height = video.videoHeight || 480;
    canvas.width = width;
    canvas.height = height;
    const context = canvas.getContext('2d');
    context.drawImage(video, 0, 0, width, height);
    const imageData = canvas.toDataURL('image/jpeg', 0.82);
    handleEditFieldChange('student_image', imageData);
    stopCamera();
  };

  const clearImage = () => {
    handleEditFieldChange('student_image', '');
  };

  const handleEditSave = async () => {
    if (!editingStudent) return;

    if (editNewPassword && editNewPassword !== editConfirmPassword) {
      setEditPasswordError('Passwords do not match');
      return;
    }
    if (editNewPassword && editNewPassword.length < 8) {
      setEditPasswordError('Password must be at least 8 characters');
      return;
    }

    setEditSaving(true);
    setEditError(null);
    setEditPasswordError('');
    try {
      const response = await fetch(`${API_BASE_URL}/api/students/update.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: editingStudent.id, ...editFormData, new_password: editNewPassword }),
      });
      const result = await response.json();
      if (result.success) {
        setEditModalOpen(false);
        setEditingStudent(null);
        setEditSuccess(true);
        fetchStudents();
      } else {
        setEditError(result.message || 'Could not update student');
      }
    } catch (e) {
      setEditError('Could not reach the server.');
    } finally {
      setEditSaving(false);
    }
  };

  const closeEditModal = () => {
    stopCamera();
    setEditModalOpen(false);
    setEditingStudent(null);
    setEditError(null);
  };

  const filteredStudents = useMemo(() => students.filter((student) => {
    const q = searchTerm.toLowerCase();
    return (
      student.name?.toLowerCase().includes(q) ||
      (student.schoolId || '').toLowerCase().includes(q) ||
      (student.rfid || '').toLowerCase().includes(q) ||
      (student.email || '').toLowerCase().includes(q)
    );
  }), [searchTerm, students]);

  useEffect(() => {
    setCurrentPage(1);
  }, [searchTerm]);

  const dismissSuccessMessage = () => {
    setSuccessMessage(false);
    navigate(location.pathname, { replace: true, state: {} });
  };

  const dismissEditSuccess = () => {
    setEditSuccess(false);
  };

  const maleCount = students.filter((student) => String(student.sex || '').trim().toLowerCase() === 'male').length;
  const femaleCount = students.filter((student) => String(student.sex || '').trim().toLowerCase() === 'female').length;
  const totalPages = Math.max(1, Math.ceil(filteredStudents.length / PAGE_SIZE));
  const safePage = Math.min(currentPage, totalPages);
  const paginatedStudents = filteredStudents.slice((safePage - 1) * PAGE_SIZE, safePage * PAGE_SIZE);

  const filteredOperators = useMemo(() => {
    const q = operatorSearch.toLowerCase();
    return operators.filter((op) =>
      op.name?.toLowerCase().includes(q) ||
      (op.organization || '').toLowerCase().includes(q) ||
      (op.position || '').toLowerCase().includes(q) ||
      (op.username || '').toLowerCase().includes(q)
    );
  }, [operatorSearch, operators]);

  useEffect(() => { setOperatorPage(1); }, [operatorSearch]);

  const operatorTotalPages = Math.max(1, Math.ceil(filteredOperators.length / PAGE_SIZE));
  const operatorSafePage = Math.min(operatorPage, operatorTotalPages);
  const paginatedOperators = filteredOperators.slice((operatorSafePage - 1) * PAGE_SIZE, operatorSafePage * PAGE_SIZE);

  return (
    <div className="admin-dashboard admin-list-page">
      <Sidebar isOpen={sidebarOpen} toggleSidebar={toggleSidebar} />

      <div className={`main-content-wrapper ${!sidebarOpen ? 'sidebar-closed' : ''}`}>
        <Header toggleSidebar={toggleSidebar} />

        <main className="main-content admin-list-main">
          <header className="admin-list-header">
            <div>
              <h1 className="dashboard-title">Manage Students</h1>
              <p className="dashboard-subtitle">Review registered students, operators, and account-linking status.</p>
            </div>
            <div style={{ display: 'flex', gap: '0.5rem' }}>
              <button type="button" className="admin-primary-action" onClick={() => navigate('/register-student')}>
                <Plus size={17} />
                Add Student
              </button>
              <button type="button" className="admin-secondary-action add-operator-btn" onClick={() => navigate('/admin/register-operator')}>
                <Plus size={17} />
                Add Operator
              </button>
            </div>
          </header>

          <div className="admin-tabs" style={{ display: 'flex', gap: '0', marginBottom: '1rem', borderBottom: '2px solid #e5e7eb' }}>
            <button
              type="button"
              className={`admin-tab ${activeTab === 'students' ? 'is-active' : ''}`}
              onClick={() => setActiveTab('students')}
              style={{
                padding: '0.625rem 1.25rem',
                fontWeight: 600,
                fontSize: '0.875rem',
                border: 'none',
                background: 'none',
                cursor: 'pointer',
                color: activeTab === 'students' ? '#2563eb' : '#6b7280',
                borderBottom: activeTab === 'students' ? '2px solid #2563eb' : '2px solid transparent',
                marginBottom: '-2px',
              }}
            >
              Student Directory
            </button>
            <button
              type="button"
              className={`admin-tab ${activeTab === 'operators' ? 'is-active' : ''}`}
              onClick={() => setActiveTab('operators')}
              style={{
                padding: '0.625rem 1.25rem',
                fontWeight: 600,
                fontSize: '0.875rem',
                border: 'none',
                background: 'none',
                cursor: 'pointer',
                color: activeTab === 'operators' ? '#2563eb' : '#6b7280',
                borderBottom: activeTab === 'operators' ? '2px solid #2563eb' : '2px solid transparent',
                marginBottom: '-2px',
              }}
            >
              Operator Directory
            </button>
          </div>

          {activeTab === 'students' && (
            <>
          <section className="admin-summary-grid" aria-label="Student summary">
            <div className="admin-summary-tile">
              <span className="admin-summary-icon admin-summary-icon--blue">
                <Users size={18} />
              </span>
              <div>
                <p>Total Students</p>
                <strong>{students.length}</strong>
              </div>
            </div>
            <div className="admin-summary-tile">
              <span className="admin-summary-icon admin-summary-icon--male">
                <User size={18} />
              </span>
              <div>
                <p>Male Students</p>
                <strong>{maleCount}</strong>
              </div>
            </div>
            <div className="admin-summary-tile">
              <span className="admin-summary-icon admin-summary-icon--female">
                <User size={18} />
              </span>
              <div>
                <p>Female Students</p>
                <strong>{femaleCount}</strong>
              </div>
            </div>
          </section>

          {error && (
            <div className="notification error">
              <AlertCircle />
              <span>{error}</span>
            </div>
          )}

          {successMessage && (
            <div className="notification success notification--dismissible">
              <CheckCircle />
              <span>Student registered successfully.</span>
              <button type="button" onClick={dismissSuccessMessage} aria-label="Dismiss success message">
                <X size={16} />
              </button>
            </div>
          )}
          {editSuccess && (
            <div className="notification success notification--dismissible">
              <CheckCircle />
              <span>Student updated successfully.</span>
              <button type="button" onClick={dismissEditSuccess} aria-label="Dismiss edit success message">
                <X size={16} />
              </button>
            </div>
          )}

          <section className="admin-list-card student-directory-card">
            <div className="admin-list-toolbar">
              <div>
                <h2>Student Directory</h2>
                <p>
                  {filteredStudents.length} result{filteredStudents.length === 1 ? '' : 's'} found
                </p>
              </div>
              <div className="admin-search-control">
                <Search size={17} />
                <input
                  type="text"
                  placeholder="Search name, ID, RFID, or email"
                  value={searchTerm}
                  onChange={(e) => setSearchTerm(e.target.value)}
                />
                {searchTerm && (
                  <button type="button" onClick={() => setSearchTerm('')} aria-label="Clear search">
                    <X size={15} />
                  </button>
                )}
              </div>
            </div>

            <div className="admin-table-wrap">
              {loading ? (
                <div className="loading-state">
                  <p>Loading students...</p>
                </div>
              ) : filteredStudents.length > 0 ? (
                <>
                  <table className="admin-data-table admin-data-table--students">
                    <thead>
                      <tr>
                        <th>Name</th>
                        <th>School ID</th>
                        <th>RFID UID</th>
                        <th>Program</th>
                        <th>Year / Section</th>
                        <th>Sex</th>
                        <th className="admin-th-actions">Actions</th>
                      </tr>
                    </thead>
                    <tbody>
                      {paginatedStudents.map((student) => (
                        <tr key={student.id}>
                          <td>
                            <div className="admin-person-cell">
                              <span>{student.name || emptyValue}</span>
                              <small>{student.email || 'No email'}</small>
                            </div>
                          </td>
                          <td>{student.schoolId || emptyValue}</td>
                          <td>{student.rfid || emptyValue}</td>
                          <td>{student.program || emptyValue}</td>
                          <td>
                            {student.yearLevel || student.section
                              ? `${student.yearLevel || emptyValue} - ${student.section || emptyValue}`
                              : emptyValue}
                          </td>
                          <td>{student.sex || emptyValue}</td>
                          <td className="admin-row-actions">
                            <button
                              type="button"
                              className="admin-icon-btn"
                              title="Edit student"
                              onClick={() => openEditModal(student.id)}
                            >
                              <Edit size={16} />
                            </button>
                            <button
                              type="button"
                              className="admin-icon-btn admin-icon-btn--muted"
                              title="Delete is not available from this screen"
                              disabled
                            >
                              <Trash2 size={16} />
                            </button>
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                  <div className="admin-pagination">
                    <span>
                      Page {safePage} of {totalPages}
                    </span>
                    <div>
                      <button type="button" onClick={() => setCurrentPage((page) => Math.max(1, page - 1))} disabled={safePage === 1}>
                        Previous
                      </button>
                      <button
                        type="button"
                        onClick={() => setCurrentPage((page) => Math.min(totalPages, page + 1))}
                        disabled={safePage === totalPages}
                      >
                        Next
                      </button>
                    </div>
                  </div>
                </>
              ) : (
                <div className="no-records">
                  <Users />
                  <p>No students found.</p>
                </div>
              )}
            </div>
          </section>
            </>
          )}

          {activeTab === 'operators' && (
            <>
          <section className="admin-summary-grid" aria-label="Operator summary">
            <div className="admin-summary-tile">
              <span className="admin-summary-icon admin-summary-icon--purple" style={{ background: '#ede9fe' }}>
                <User size={18} />
              </span>
              <div>
                <p>Total Operators</p>
                <strong>{operators.length}</strong>
              </div>
            </div>
            <div className="admin-summary-tile">
              <span className="admin-summary-icon admin-summary-icon--blue">
                <Users size={18} />
              </span>
              <div>
                <p>Organizations</p>
                <strong>{new Set(operators.map((o) => o.organization).filter(Boolean)).size}</strong>
              </div>
            </div>
          </section>

          {operatorSuccess && (
            <div className="notification success notification--dismissible">
              <CheckCircle />
              <span>{operatorSuccess}</span>
              <button type="button" onClick={() => setOperatorSuccess('')} aria-label="Dismiss">
                <X size={16} />
              </button>
            </div>
          )}

          <section className="admin-list-card student-directory-card">
            <div className="admin-list-toolbar">
              <div>
                <h2>Operator Directory</h2>
                <p>
                  {filteredOperators.length} result{filteredOperators.length === 1 ? '' : 's'} found
                </p>
              </div>
              <div className="admin-search-control">
                <Search size={17} />
                <input
                  type="text"
                  placeholder="Search name, organization, or position"
                  value={operatorSearch}
                  onChange={(e) => setOperatorSearch(e.target.value)}
                />
                {operatorSearch && (
                  <button type="button" onClick={() => setOperatorSearch('')} aria-label="Clear search">
                    <X size={15} />
                  </button>
                )}
              </div>
            </div>
            <div className="admin-table-wrap">
              {operatorsLoading ? (
                <div className="loading-state"><p>Loading operators...</p></div>
              ) : filteredOperators.length > 0 ? (
                <>
                  <table className="admin-data-table admin-data-table--students">
                    <thead>
                      <tr>
                        <th>Name</th>
                        <th>Username</th>
                        <th>Organization</th>
                        <th>Access Scope</th>
                        <th>Position</th>
                        <th>Employee ID</th>
                        <th>Permissions</th>
                        <th className="admin-th-actions">Actions</th>
                      </tr>
                    </thead>
                    <tbody>
                      {paginatedOperators.map((op) => (
                        <tr key={op.id}>
                          <td>
                            <div className="admin-person-cell">
                              <span>{op.name || emptyValue}</span>
                              <small>{op.email || 'No email'}</small>
                            </div>
                          </td>
                          <td>{op.username || emptyValue}</td>
                          <td><span className="status-badge present">{op.organization || emptyValue}</span></td>
                          <td>{op.accessScope || emptyValue}</td>
                          <td>{op.position || emptyValue}</td>
                          <td>{op.employeeId || emptyValue}</td>
                          <td>
                            <div style={{ display: 'flex', gap: '0.375rem', flexWrap: 'wrap' }}>
                              {op.canManageAttendance && <span className="status-badge present" style={{ fontSize: '0.7rem' }}>A</span>}
                              {op.canViewReports && <span className="status-badge present" style={{ fontSize: '0.7rem' }}>R</span>}
                              {op.canConfigureTime && <span className="status-badge present" style={{ fontSize: '0.7rem' }}>T</span>}
                            </div>
                          </td>
                          <td className="admin-row-actions">
                            <button
                              type="button"
                              className="admin-icon-btn"
                              title="Edit operator"
                              onClick={() => {
                                setEditingOperator(op);
                                setEditOperatorForm({
                                  organization: op.organization || '',
                                  access_scope: op.accessScope || '',
                                  position: op.position || '',
                                  employee_id: op.employeeId || '',
                                  contact_no: op.contactNo || '',
                                  can_manage_attendance: op.canManageAttendance ? 1 : 0,
                                  can_view_reports: op.canViewReports ? 1 : 0,
                                  can_configure_time: op.canConfigureTime ? 1 : 0,
                                });
                                setOperatorEditMode(false);
                                setOperatorNewPassword('');
                                setOperatorConfirmPassword('');
                                setOperatorPasswordError('');
                                setOperatorShowPassword(false);
                                setContactNoError('');
                                setOperatorUsername(op.username || '');
                                setUsernameError('');
                                setEditOperatorModalOpen(true);
                              }}
                            >
                              <Edit size={16} />
                            </button>
                            <button
                              type="button"
                              className="admin-icon-btn admin-icon-btn--muted"
                              title="Delete operator"
                              disabled
                              onClick={async () => {
                                if (!confirm(`Delete operator "${op.name}"? This will also remove their user account.`)) return;
                                try {
                                  const res = await fetch(`${API_BASE_URL}/api/operator_delete.php`, {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/json' },
                                    body: JSON.stringify({ id: op.id }),
                                  });
                                  const result = await res.json();
                                  if (result.success) {
                                    setOperatorSuccess('Operator deleted successfully.');
                                    fetchOperators();
                                  } else {
                                    alert(result.message || 'Could not delete operator');
                                  }
                                } catch (e) {
                                  alert('Could not reach the server.');
                                }
                              }}
                            >
                              <Trash2 size={16} />
                            </button>
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                  <div className="admin-pagination">
                    <span>Page {operatorSafePage} of {operatorTotalPages}</span>
                    <div>
                      <button type="button" onClick={() => setOperatorPage((p) => Math.max(1, p - 1))} disabled={operatorSafePage === 1}>Previous</button>
                      <button type="button" onClick={() => setOperatorPage((p) => Math.min(operatorTotalPages, p + 1))} disabled={operatorSafePage === operatorTotalPages}>Next</button>
                    </div>
                  </div>
                </>
              ) : (
                <div className="no-records">
                  <Users />
                  <p>No operators found.</p>
                </div>
              )}
            </div>
          </section>
            </>
          )}
        </main>
      </div>

      {editModalOpen && (
        <div className="settings-profile-modal">
          <button type="button" className="settings-profile-modal-backdrop" onClick={closeEditModal} aria-label="Close" />
          <div className="settings-profile-modal-card student-edit-modal-card">
            <div className="settings-profile-modal-head">
              <div className="settings-profile-modal-title">
                <div className="settings-profile-modal-avatar">
                  {editingStudent?.studentImage ? (
                    <img src={editingStudent.studentImage} alt="Student" />
                  ) : (
                    <User size={20} />
                  )}
                </div>
                <div>
                  <h2>Edit Student</h2>
                  {editingStudent && (
                    <p>{editingStudent.fullName} — {editingStudent.schoolId}</p>
                  )}
                </div>
              </div>
              <div className="settings-profile-modal-actions">
                {studentEditMode ? (
                  <button type="button" className="btn-secondary" onClick={() => setStudentEditMode(false)} style={{ minHeight: '2rem', padding: '0.35rem 0.7rem', fontSize: '0.8rem' }}>Cancel</button>
                ) : (
                  <button type="button" className="admin-primary-action" onClick={() => setStudentEditMode(true)} style={{ minHeight: '2rem', padding: '0.35rem 0.7rem', fontSize: '0.8rem' }}>Edit</button>
                )}
              </div>
            </div>

            <div className="student-edit-modal-body">
              {editLoading ? (
                <div className="loading-state">
                  <Loader className="spin-icon" size={22} />
                  <p>Loading student data...</p>
                </div>
              ) : editError ? (
                <div className="notification error">
                  <AlertCircle />
                  <span>{editError}</span>
                </div>
              ) : (
                <>
                  <div className="student-edit-section">
                    <h3><Camera size={15} /> Student Image</h3>
                    <div className="student-edit-camera">
                      <div className="student-edit-camera-preview">
                        {editFormData.student_image ? (
                          <img src={editFormData.student_image} alt="Student" />
                        ) : (
                          <video ref={videoRef} playsInline muted />
                        )}
                        <canvas ref={canvasRef} aria-hidden="true" />
                      </div>
                      <div className="student-edit-camera-actions">
                        {cameraError && <small className="register-camera-error">{cameraError}</small>}
                        {studentEditMode && !cameraActive && !editFormData.student_image && (
                          <button type="button" className="login-button login-button--secondary" onClick={startCamera}>
                            <Camera size={16} />
                            Open Camera
                          </button>
                        )}
                        {studentEditMode && cameraActive && (
                          <>
                            <button type="button" className="login-button login-button--primary" onClick={captureImage}>
                              <Camera size={16} />
                              Capture
                            </button>
                            <button type="button" className="login-button login-button--secondary" onClick={stopCamera}>
                              Stop Camera
                            </button>
                          </>
                        )}
                        {studentEditMode && editFormData.student_image && (
                          <>
                            <button type="button" className="login-button login-button--secondary" onClick={startCamera}>
                              <RefreshCw size={16} />
                              Retake
                            </button>
                            <button type="button" className="login-button login-button--secondary" onClick={clearImage}>
                              <Trash2 size={16} />
                              Remove
                            </button>
                          </>
                        )}
                      </div>
                    </div>
                  </div>
                  <div className="student-edit-section">
                    <h3><User size={15} /> Personal Information</h3>
                    <div className="student-edit-info-compact">
                      <div className="student-edit-info-compact-row">
                        <span>Full Name</span><strong>{editingStudent?.fullName || '-'}</strong>
                      </div>
                      <div className="student-edit-info-compact-row">
                        <span>Sex</span><strong>{editingStudent?.sex || '-'}</strong>
                      </div>
                      <div className="student-edit-info-compact-row">
                        <span>Birthdate</span><strong>{editingStudent?.birthDay || '-'}</strong>
                      </div>
                      <div className="student-edit-info-compact-row">
                        <span>Age</span><strong>{editingStudent?.age || '-'}</strong>
                      </div>
                      <div className="student-edit-info-compact-row">
                        <span>School ID</span><strong>{editingStudent?.schoolId || '-'}</strong>
                      </div>
                      <div className="student-edit-info-compact-row">
                        <span>Year Level</span><strong>{editingStudent?.yearLevel || '-'}</strong>
                      </div>
                      <div className="student-edit-info-compact-row">
                        <span>Name Extension</span><strong>{editingStudent?.nameExt || '-'}</strong>
                      </div>
                    </div>
                  </div>
                  <div className="student-edit-section">
                    <h3><MapPin size={15} /> Address</h3>
                    <div className="student-edit-grid student-edit-grid--address">
                      <label>
                        <span>Street</span>
                        <input type="text" value={editFormData.street} onChange={(e) => handleEditFieldChange('street', e.target.value)} disabled={!studentEditMode} />
                      </label>
                      <label>
                        <span>Barangay</span>
                        <input type="text" value={editFormData.barangay} onChange={(e) => handleEditFieldChange('barangay', e.target.value)} disabled={!studentEditMode} />
                      </label>
                      <label>
                        <span>City / Municipality</span>
                        <input type="text" value={editFormData.city} onChange={(e) => handleEditFieldChange('city', e.target.value)} disabled={!studentEditMode} />
                      </label>
                      <label>
                        <span>Province</span>
                        <input type="text" value={editFormData.province} onChange={(e) => handleEditFieldChange('province', e.target.value)} disabled={!studentEditMode} />
                      </label>
                      <label>
                        <span>Postal Code</span>
                        <input type="text" value={editFormData.postal_code} onChange={(e) => handleEditFieldChange('postal_code', e.target.value)} disabled={!studentEditMode} />
                      </label>
                    </div>
                  </div>
                  <div className="student-edit-section">
                    <h3><BookOpen size={15} /> Academic Information</h3>
                    <div className="student-edit-grid student-edit-grid--address">
                      <label>
                        <span>School College</span>
                        <select value={editFormData.school_department} onChange={(e) => handleEditFieldChange('school_department', e.target.value)} disabled={!studentEditMode}>
                          <option value="">Select college</option>
                          {departments.map((d) => (
                            <option key={d} value={d}>{d}</option>
                          ))}
                        </select>
                      </label>
                      <label>
                        <span>Course/Program</span>
                        <select value={editFormData.program} onChange={(e) => handleEditFieldChange('program', e.target.value)} disabled={!studentEditMode || !editFormData.school_department}>
                          <option value="">Select program</option>
                          {programOptions
                            .filter((item) => item.department === editFormData.school_department)
                            .map((item) => (
                              <option key={item.program} value={item.program}>{item.program}</option>
                            ))}
                        </select>
                      </label>
                      <label>
                        <span>Section</span>
                        <select value={editFormData.section} onChange={(e) => handleEditFieldChange('section', e.target.value)} disabled={!studentEditMode}>
                          <option value="">Select section</option>
                          {sectionOptions.map((s) => (
                            <option key={s} value={s}>{s}</option>
                          ))}
                        </select>
                      </label>
                    </div>
                  </div>
                  <div className="student-edit-section">
                    <h3><CreditCard size={15} /> RFID & Contact</h3>
                    <div className="student-edit-grid student-edit-grid--address">
                      <label>
                        <span>RFID UID</span>
                        <input type="text" value={editFormData.rfid} onChange={(e) => handleEditFieldChange('rfid', e.target.value)} disabled={!studentEditMode} />
                      </label>
                      <label>
                        <span>Contact Number</span>
                        <input type="text" value={editFormData.contact_no} onChange={(e) => handleEditFieldChange('contact_no', e.target.value)} disabled={!studentEditMode} />
                      </label>
                    </div>
                  </div>
                  <div className="student-edit-section">
                    <h3><Info size={15} /> Account</h3>
                    <div className="student-edit-grid student-edit-grid--address">
                      <label>
                        <span>Email</span><input type="text" value={editingStudent?.email || ''} disabled />
                      </label>
                      <label>
                        <span>Username</span><input type="text" value={editingStudent?.username || ''} disabled />
                      </label>
                      <label>
                        <span>New Password</span>
                        <div style={{ position: 'relative' }}>
                          <input type={editShowPassword ? 'text' : 'password'} value={editNewPassword} onChange={(e) => { setEditNewPassword(e.target.value); setEditPasswordError(''); }} placeholder="Leave blank to keep current" disabled={!studentEditMode} style={{ paddingRight: '2.2rem' }} />
                          <button type="button" onClick={() => setEditShowPassword((v) => !v)} style={{ position: 'absolute', right: '0.4rem', top: '50%', transform: 'translateY(-50%)', background: 'none', border: 'none', cursor: 'pointer', color: '#6b7280', padding: '0.25rem', display: 'flex' }} disabled={!studentEditMode}>
                            {editShowPassword ? <EyeOff size={16} /> : <Eye size={16} />}
                          </button>
                        </div>
                      </label>
                      <label>
                        <span>Confirm Password</span>
                        <div style={{ position: 'relative' }}>
                          <input type={editShowPassword ? 'text' : 'password'} value={editConfirmPassword} onChange={(e) => { setEditConfirmPassword(e.target.value); setEditPasswordError(''); }} placeholder="Confirm new password" disabled={!studentEditMode} style={{ paddingRight: '2.2rem' }} />
                          <button type="button" onClick={() => setEditShowPassword((v) => !v)} style={{ position: 'absolute', right: '0.4rem', top: '50%', transform: 'translateY(-50%)', background: 'none', border: 'none', cursor: 'pointer', color: '#6b7280', padding: '0.25rem', display: 'flex' }} disabled={!studentEditMode}>
                            {editShowPassword ? <EyeOff size={16} /> : <Eye size={16} />}
                          </button>
                        </div>
                      </label>
                      {editPasswordError && <small style={{ color: '#dc2626', gridColumn: '1 / -1' }}>{editPasswordError}</small>}
                      <small style={{ gridColumn: '1 / -1', color: '#6b7280', fontSize: '0.8rem' }}>Leave both fields empty to keep the current password. Minimum 8 characters.</small>
                    </div>
                  </div>
                </>
              )}
            </div>

            {!editLoading && (
              <div className="student-edit-modal-footer">
                <button type="button" className="btn-secondary" onClick={closeEditModal}>Close</button>
                {studentEditMode && (
                <button type="button" className="settings-profile-save" onClick={handleEditSave} disabled={editSaving}>
                  {editSaving && <Loader className="spin-icon" size={16} />}
                  {editSaving ? 'Saving...' : 'Save Changes'}
                </button>
                )}
              </div>
            )}
          </div>
        </div>
      )}

      {editOperatorModalOpen && editingOperator && (
        <div className="settings-profile-modal">
          <button type="button" className="settings-profile-modal-backdrop" onClick={() => setEditOperatorModalOpen(false)} aria-label="Close" />
          <div className="settings-profile-modal-card student-edit-modal-card">
            <div className="settings-profile-modal-head">
              <div className="settings-profile-modal-title">
                <div className="settings-profile-modal-avatar"><User size={20} /></div>
                <div>
                  <h2>Edit Operator</h2>
                  <p>{editingOperator.name} — {editingOperator.organization}</p>
                </div>
              </div>
              <div className="settings-profile-modal-actions">
                {operatorEditMode ? (
                  <button type="button" className="btn-secondary" onClick={() => setOperatorEditMode(false)} style={{ minHeight: '2rem', padding: '0.35rem 0.7rem', fontSize: '0.8rem' }}>Cancel</button>
                ) : (
                  <button type="button" className="admin-primary-action" onClick={() => setOperatorEditMode(true)} style={{ minHeight: '2rem', padding: '0.35rem 0.7rem', fontSize: '0.8rem' }}>Edit</button>
                )}
              </div>
            </div>

            <div className="student-edit-modal-body">
              <div className="student-edit-section">
                <h3><User size={15} /> Personal Information</h3>
                {operatorEditNotice && (
                  <div className={`notification ${operatorEditNotice.type}`} style={{ marginBottom: '0.5rem' }}>
                    <span>{operatorEditNotice.message}</span>
                  </div>
                )}
                <div className="student-edit-grid student-edit-grid--address">
                  <label><span>First Name</span><input type="text" value={editingOperator.firstName || ''} disabled /></label>
                  <label><span>Middle Name</span><input type="text" value={editingOperator.middleName || ''} disabled /></label>
                  <label><span>Surname</span><input type="text" value={editingOperator.surname || ''} disabled /></label>
                  <label><span>Name Extension</span><input type="text" value={editingOperator.nameExt || ''} disabled /></label>
                  <label><span>Sex</span><input type="text" value={editingOperator.sex || ''} disabled /></label>
                  <label><span>Age</span><input type="text" value={editingOperator.age || ''} disabled /></label>
                  <label><span>Birthday</span><input type="text" value={editingOperator.birthDay || ''} disabled /></label>
                </div>
              </div>
              <div className="student-edit-section">
                <h3><Building2 size={15} /> Organization & Scope</h3>
                <div className="student-edit-grid student-edit-grid--address">
                  <label><span>Organization</span><input type="text" value={editOperatorForm.organization} onChange={(e) => setEditOperatorForm((p) => ({ ...p, organization: e.target.value }))} disabled={!operatorEditMode} /></label>
                  <label><span>Access Scope</span><input type="text" value={editOperatorForm.access_scope} onChange={(e) => setEditOperatorForm((p) => ({ ...p, access_scope: e.target.value }))} disabled={!operatorEditMode} /></label>
                  <label><span>Position</span><input type="text" value={editOperatorForm.position} onChange={(e) => setEditOperatorForm((p) => ({ ...p, position: e.target.value }))} disabled={!operatorEditMode} /></label>
                  <label><span>Employee ID</span><input type="text" value={editOperatorForm.employee_id} disabled /></label>
                  <label><span>Contact No.</span><input type="text" value={editOperatorForm.contact_no} onChange={(e) => { const val = e.target.value; setEditOperatorForm((p) => ({ ...p, contact_no: val })); if (val && !/^09\d{9}$/.test(val.replace(/\D/g, ''))) setContactNoError('Must be a valid 11-digit PH mobile number (09XXXXXXXXX)'); else setContactNoError(''); }} placeholder="09XXXXXXXXX" disabled={!operatorEditMode} /></label>
                  {contactNoError && operatorEditMode && <small style={{ color: '#dc2626', gridColumn: '1 / -1', marginTop: '-0.4rem' }}>{contactNoError}</small>}
                </div>
              </div>
              <div className="student-edit-section">
                <h3><ShieldCheck size={15} /> Permissions</h3>
                <div className="student-edit-grid" style={{ gridTemplateColumns: 'repeat(3, 1fr)' }}>
                  <label className="permission-checkbox">
                    <input type="checkbox" checked={Boolean(editOperatorForm.can_manage_attendance)} onChange={(e) => setEditOperatorForm((p) => ({ ...p, can_manage_attendance: e.target.checked ? 1 : 0 }))} disabled={!operatorEditMode} />
                    <span>Manage Attendance</span>
                  </label>
                  <label className="permission-checkbox">
                    <input type="checkbox" checked={Boolean(editOperatorForm.can_view_reports)} onChange={(e) => setEditOperatorForm((p) => ({ ...p, can_view_reports: e.target.checked ? 1 : 0 }))} disabled={!operatorEditMode} />
                    <span>View Reports</span>
                  </label>
                  <label className="permission-checkbox">
                    <input type="checkbox" checked={Boolean(editOperatorForm.can_configure_time)} onChange={(e) => setEditOperatorForm((p) => ({ ...p, can_configure_time: e.target.checked ? 1 : 0 }))} disabled={!operatorEditMode} />
                    <span>Configure Time</span>
                  </label>
                </div>
              </div>
              <div className="student-edit-section">
                <h3><LockKeyhole size={15} /> Account & Password</h3>
                <div className="student-edit-grid student-edit-grid--address">
                  <label><span>Username</span><input type="text" value={operatorUsername} onChange={(e) => { const val = e.target.value.toLowerCase(); setOperatorUsername(val); if (val && !val.includes('.')) setUsernameError('Username must contain a dot (.)'); else setUsernameError(''); }} placeholder="e.g. john.doe" disabled={!operatorEditMode} /></label>
                  {usernameError && operatorEditMode && <small style={{ color: '#dc2626', gridColumn: '1 / -1', marginTop: '-0.4rem' }}>{usernameError}</small>}
                  <label>
                    <span>New Password</span>
                    <div style={{ position: 'relative' }}>
                      <input type={operatorShowPassword ? 'text' : 'password'} value={operatorNewPassword} onChange={(e) => { setOperatorNewPassword(e.target.value); setOperatorPasswordError(''); }} placeholder="Leave blank to keep current" disabled={!operatorEditMode} style={{ paddingRight: '2.2rem' }} />
                      <button type="button" onClick={() => setOperatorShowPassword((v) => !v)} style={{ position: 'absolute', right: '0.4rem', top: '50%', transform: 'translateY(-50%)', background: 'none', border: 'none', cursor: 'pointer', color: '#6b7280', padding: '0.25rem', display: 'flex' }} disabled={!operatorEditMode}>
                        {operatorShowPassword ? <EyeOff size={16} /> : <Eye size={16} />}
                      </button>
                    </div>
                  </label>
                  <label>
                    <span>Confirm Password</span>
                    <div style={{ position: 'relative' }}>
                      <input type={operatorShowPassword ? 'text' : 'password'} value={operatorConfirmPassword} onChange={(e) => { setOperatorConfirmPassword(e.target.value); setOperatorPasswordError(''); }} placeholder="Confirm new password" disabled={!operatorEditMode} style={{ paddingRight: '2.2rem' }} />
                      <button type="button" onClick={() => setOperatorShowPassword((v) => !v)} style={{ position: 'absolute', right: '0.4rem', top: '50%', transform: 'translateY(-50%)', background: 'none', border: 'none', cursor: 'pointer', color: '#6b7280', padding: '0.25rem', display: 'flex' }} disabled={!operatorEditMode}>
                        {operatorShowPassword ? <EyeOff size={16} /> : <Eye size={16} />}
                      </button>
                    </div>
                  </label>
                  {operatorPasswordError && <small style={{ color: '#dc2626', gridColumn: '1 / -1' }}>{operatorPasswordError}</small>}
                  <small style={{ gridColumn: '1 / -1', color: '#6b7280', fontSize: '0.8rem' }}>Leave both fields empty to keep the current password. Minimum 8 characters.</small>
                </div>
              </div>
            </div>

            <div className="student-edit-modal-footer">
              <button type="button" className="btn-secondary" onClick={() => setEditOperatorModalOpen(false)}>Close</button>
              {operatorEditMode && (
              <button
                type="button"
                className="settings-profile-save"
                disabled={editOperatorSaving}
                onClick={async () => {
                  if (operatorUsername && !operatorUsername.includes('.')) {
                    setUsernameError('Username must contain a dot (.)');
                    setEditOperatorSaving(false);
                    return;
                  }
                  if (editOperatorForm.contact_no && !/^09\d{9}$/.test(editOperatorForm.contact_no.replace(/\D/g, ''))) {
                    setContactNoError('Must be a valid 11-digit PH mobile number (09XXXXXXXXX)');
                    setEditOperatorSaving(false);
                    return;
                  }
                  if (operatorNewPassword || operatorConfirmPassword) {
                    if (operatorNewPassword.length < 8) {
                      setOperatorPasswordError('Password must be at least 8 characters.');
                      setEditOperatorSaving(false);
                      return;
                    }
                    if (operatorNewPassword !== operatorConfirmPassword) {
                      setOperatorPasswordError('Passwords do not match.');
                      setEditOperatorSaving(false);
                      return;
                    }
                  }
                  setEditOperatorSaving(true);
                  try {
                    const res = await fetch(`${API_BASE_URL}/api/operator_update.php`, {
                      method: 'POST',
                      headers: { 'Content-Type': 'application/json' },
                      body: JSON.stringify({
                        id: editingOperator.id,
                        ...editOperatorForm,
                        username: operatorUsername,
                        ...(operatorNewPassword ? { password: operatorNewPassword } : {}),
                      }),
                    });
                    const result = await res.json();
                    if (result.success) {
                      setOperatorEditNotice({ type: 'success', message: 'Operator updated successfully.' });
                      setTimeout(() => setOperatorEditNotice(null), 3000);
                      setEditOperatorModalOpen(false);
                      setOperatorSuccess('Operator updated successfully.');
                      fetchOperators();
                    } else {
                      setOperatorEditNotice({ type: 'error', message: result.message || 'Could not update operator' });
                      setTimeout(() => setOperatorEditNotice(null), 4000);
                    }
                  } catch (e) {
                    setOperatorEditNotice({ type: 'error', message: 'Could not reach the server.' });
                    setTimeout(() => setOperatorEditNotice(null), 4000);
                  } finally {
                    setEditOperatorSaving(false);
                  }
                }}
              >
                {editOperatorSaving ? 'Saving...' : 'Save Changes'}
              </button>
              )}
            </div>
          </div>
        </div>
      )}
    </div>
  );
};

export default ManageStudents;
