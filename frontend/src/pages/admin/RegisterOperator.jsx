import React, { useEffect, useMemo, useRef, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import {
  AlertCircle, ArrowLeft, CheckCircle, ChevronLeft, ChevronRight,
  Eye, EyeOff, IdCard, LockKeyhole, Mail, User, X, Building2, ShieldCheck, Briefcase
} from 'lucide-react';
import Sidebar from '../../components/Sidebar';
import Header from '../../components/Navbar';
import { API_BASE_URL } from '../../config/api.js';
import usePersistedSidebar from '../../hooks/usePersistedSidebar.js';
import '../../styles/Admin_Dashboard/AdminDashboard.css';
import '../../styles/register.css';

const PROGRAM_OPTIONS = [
  { value: 'BSIT', label: 'BSIT - BS Information Technology' },
  { value: 'BSEE', label: 'BSEE - BS Electrical Engineering' },
  { value: 'BSCPE', label: 'BSCPE - BS Computer Engineering' },
  { value: 'BSA', label: 'BSA - BS Accountancy' },
  { value: 'BSBA', label: 'BSBA - BS Business Administration' },
  { value: 'BSE', label: 'BSE - BS Entrepreneurship' },
  { value: 'BSTM', label: 'BSTM - BS Tourism' },
  { value: 'BSHM', label: 'BSHM - BS Hospitality Management' },
  { value: 'BSITECH', label: 'BSITECH - BS Industrial Technology' },
  { value: 'BTVTE', label: 'BTVTE - BT Vocational Teacher Education' },
  { value: 'BTLE', label: 'BTLE - BT Livelihood Education' },
];

const COLLEGE_OPTIONS = [
  { value: 'CEIT', label: 'CEIT - College of Engineering and Information Technology' },
  { value: 'CBA', label: 'CBA - College of Business and Accountancy' },
  { value: 'CTHM', label: 'CTHM - College of Tourism and Hospitality Management' },
  { value: 'CITTE', label: 'CITTE - College of Industrial Technology and Teacher Education' },
];

const ORGANIZATION_OPTIONS = [
  { value: 'LCO', label: 'LCO', scope: 'ALL' },
  { value: 'USG', label: 'USG', scope: 'ALL' },
  { value: 'CEIT LSG', label: 'CEIT LSG', scope: 'CEIT' },
  { value: 'LITS', label: 'LITS', scope: 'BSIT' },
];

function getScopeForOrg(org) {
  const found = ORGANIZATION_OPTIONS.find((o) => o.value === org);
  return found ? found.scope : 'ALL';
}

const initialForm = {
  first_name: '',
  middle_name: '',
  surname: '',
  name_ext: '',
  sex: '',
  birth_day: '',
  age: '',
  contact_no: '',
  street: '',
  barangay: '',
  city: '',
  province: '',
  postal_code: '',
  employee_id: '',
  organization: '',
  access_scope: 'ALL',
  access_scope_type: 'ALL',
  access_scope_values: [],
  position: '',
  username: '',
  email: '',
  password: '',
  can_manage_attendance: true,
  can_view_reports: true,
  can_configure_time: true,
};

function calculateAge(birthDate) {
  if (!birthDate) return '';
  const today = new Date();
  const birth = new Date(birthDate);
  if (Number.isNaN(birth.getTime()) || birth > today) return '';
  let age = today.getFullYear() - birth.getFullYear();
  const monthDiff = today.getMonth() - birth.getMonth();
  if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birth.getDate())) age -= 1;
  return age >= 0 ? String(age) : '';
}

function cleanNamePart(value) {
  return value.toLowerCase().replace(/[^a-z\s]/g, '').trim();
}

function generateUsername(firstName, lastName) {
  const selectedFirstWords = cleanNamePart(firstName).split(/\s+/).filter(Boolean).slice(0, 2).join('');
  const last = cleanNamePart(lastName).replace(/\s+/g, '');
  return selectedFirstWords && last ? `${selectedFirstWords}.${last}` : '';
}

function cleanEmailLocal(value) {
  return value.toLowerCase().replace(/@.*$/, '').replace(/[^a-z0-9.]/g, '').replace(/\.{2,}/g, '.');
}

export default function RegisterOperator() {
  const navigate = useNavigate();
  const { sidebarOpen, toggleSidebar } = usePersistedSidebar();
  const [formData, setFormData] = useState(initialForm);
  const [errors, setErrors] = useState({});
  const [currentStep, setCurrentStep] = useState(1);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [submitStatus, setSubmitStatus] = useState(null);
  const [showPassword, setShowPassword] = useState(false);
  const [usernameEdited, setUsernameEdited] = useState(false);
  const [passwordEdited, setPasswordEdited] = useState(false);
  const [linkMode, setLinkMode] = useState(false);
  const [selectedStudent, setSelectedStudent] = useState(null);
  const [studentSearch, setStudentSearch] = useState('');
  const [studentList, setStudentList] = useState([]);
  const [studentSearchOpen, setStudentSearchOpen] = useState(false);

  useEffect(() => {
    fetch(`${API_BASE_URL}/api/students_list.php`)
      .then((r) => r.json())
      .then((res) => { if (res.success) setStudentList(res.data || []); })
      .catch(() => {});
  }, []);

  const studentSearchResults = useMemo(() => {
    if (!studentSearch.trim()) return [];
    const q = studentSearch.toLowerCase();
    return studentList.filter(
      (s) =>
        s.name?.toLowerCase().includes(q) ||
        (s.schoolId || '').toLowerCase().includes(q) ||
        (s.rfid || '').toLowerCase().includes(q),
    ).slice(0, 20);
  }, [studentSearch, studentList]);

  const selectStudent = (student) => {
    try {
      if (!student) return;
      const name = student.name || '';
      const nameParts = typeof name === 'string' ? name.split(' ').filter(Boolean) : [];
      setSelectedStudent(student);
      setStudentSearch(`${name} (${student.schoolId || ''})`);
      setStudentSearchOpen(false);
      setFormData((prev) => ({
        ...prev,
        first_name: nameParts[0] || '',
        surname: nameParts.length > 1 ? nameParts[nameParts.length - 1] : '',
        sex: student.sex || '',
        email: student.email || '',
        contact_no: '',
        street: '', barangay: '', city: '', province: '', postal_code: '',
      }));
    } catch (e) {
      console.error('selectStudent error:', e);
    }
  };

  const clearSelectedStudent = () => {
    setSelectedStudent(null);
    setStudentSearch('');
    setFormData((prev) => ({ ...prev, first_name: '', surname: '', sex: '', email: '', contact_no: '', street: '', barangay: '', city: '', province: '', postal_code: '' }));
  };

  const generatedUsername = useMemo(
    () => generateUsername(formData.first_name, formData.surname),
    [formData.first_name, formData.surname],
  );

  useEffect(() => {
    if (!linkMode && !usernameEdited && generatedUsername) {
      setFormData((prev) => ({
        ...prev,
        username: generatedUsername,
        password: passwordEdited ? prev.password : generatedUsername,
      }));
    }
  }, [linkMode, generatedUsername, usernameEdited, passwordEdited]);

  useEffect(() => {
    if (formData.organization) {
      const scope = getScopeForOrg(formData.organization);
      setFormData((prev) => ({
        ...prev,
        access_scope: scope,
        access_scope_type: scope === 'ALL' ? 'ALL' : 'COLLEGE',
        access_scope_values: scope === 'ALL' ? [] : [scope],
      }));
    }
  }, [formData.organization]);

  const validateStep = (step) => {
    const nextErrors = {};
    if (step === 1) {
      if (!formData.organization) nextErrors.organization = 'Organization assignment is required.';
      if (!linkMode) {
        if (!formData.first_name.trim()) nextErrors.first_name = 'First name is required.';
        if (!formData.surname.trim()) nextErrors.surname = 'Last name is required.';
        if (!formData.birth_day) nextErrors.birth_day = 'Birthdate is required.';
        if (!formData.age) nextErrors.birth_day = 'Enter a valid birthdate.';
        if (!formData.sex) nextErrors.sex = 'Gender is required.';
        if (!formData.contact_no.trim()) nextErrors.contact_no = 'Contact number is required.';
        else if (!/^\d{11}$/.test(formData.contact_no)) nextErrors.contact_no = 'Contact number must be exactly 11 digits.';
      }
    }
    if (step === 2 && !linkMode) {
      if (!formData.street.trim()) nextErrors.street = 'Street is required.';
      if (!formData.barangay.trim()) nextErrors.barangay = 'Barangay is required.';
      if (!formData.city.trim()) nextErrors.city = 'City is required.';
      if (!formData.province.trim()) nextErrors.province = 'Province is required.';
      if (!/^\d{4}$/.test(formData.postal_code)) nextErrors.postal_code = 'Postal code must be 4 numeric digits.';
      if (!/^[a-z0-9]+(?:[a-z0-9]*\.[a-z0-9]+)+$/.test(formData.username)) {
        nextErrors.username = 'Use lowercase firstname.lastname format.';
      }
      if (!formData.password.trim()) nextErrors.password = 'Password is required.';
    }
    setErrors(nextErrors);
    return Object.keys(nextErrors).length === 0;
  };

  const handleInputChange = (event) => {
    const { name, value, type, checked } = event.target;
    let nextValue = type === 'checkbox' ? checked : value;

    if (name === 'postal_code') nextValue = value.replace(/\D/g, '').slice(0, 4);
    if (name === 'contact_no') nextValue = value.replace(/\D/g, '').slice(0, 11);
    if (name === 'username') {
      nextValue = value.toLowerCase().replace(/[^a-z0-9.]/g, '');
      setUsernameEdited(true);
      setFormData((prev) => ({ ...prev, username: nextValue, password: passwordEdited ? prev.password : nextValue }));
      return;
    }
    if (name === 'email') {
      setFormData((prev) => ({ ...prev, email: cleanEmailLocal(nextValue) }));
      return;
    }
    if (name === 'birth_day') {
      setFormData((prev) => ({ ...prev, birth_day: nextValue, age: calculateAge(nextValue) }));
      return;
    }
    if (name === 'password') {
      setPasswordEdited(true);
    }
    if (name === 'organization') {
      const scope = getScopeForOrg(value);
      setFormData((prev) => ({
        ...prev, organization: value,
        access_scope: scope,
        access_scope_type: scope === 'ALL' ? 'ALL' : 'COLLEGE',
        access_scope_values: scope === 'ALL' ? [] : [scope],
      }));
      return;
    }
    if (name === 'access_scope_type') {
      setFormData((prev) => ({ ...prev, access_scope_type: value, access_scope_values: [], access_scope: value === 'ALL' ? 'ALL' : '' }));
      return;
    }
    if (name === 'access_scope_values') {
      if (type === 'checkbox') {
        setFormData((prev) => {
          const current = new Set(prev.access_scope_values);
          checked ? current.add(value) : current.delete(value);
          const arr = Array.from(current);
          return { ...prev, access_scope_values: arr };
        });
        return;
      }
      setFormData((prev) => ({
        ...prev,
        access_scope_values: Array.from(event.target.selectedOptions).map((o) => o.value),
      }));
      return;
    }

    setFormData((prev) => ({ ...prev, [name]: nextValue }));
    if (errors[name]) setErrors((prev) => ({ ...prev, [name]: '' }));
  };

  const handleNext = () => {
    if (validateStep(1)) { setErrors({}); setSubmitStatus(null); setCurrentStep(2); }
  };

  const handlePrevious = () => { setCurrentStep(1); setErrors({}); };

  const handleSubmit = async (event) => {
    event.preventDefault();
    if (!validateStep(2)) return;

    setIsSubmitting(true);
    setSubmitStatus(null);
    setErrors({});

    const accessScope = formData.access_scope_type === 'ALL'
      ? 'ALL'
      : formData.access_scope_values.length > 0 ? formData.access_scope_values.join(',') : 'ALL';

    const existingUserId = linkMode && selectedStudent?.userId ? selectedStudent.userId : null;

    const safeUsername = formData.username || generatedUsername || `operator_${Date.now()}`;
    const safePassword = formData.password || safeUsername;

    const payload = {
      existing_user_id: existingUserId,
      username: existingUserId ? '' : safeUsername,
      email: formData.email ? `${cleanEmailLocal(formData.email)}@csucc.edu.ph` : '',
      password: existingUserId ? '' : safePassword,
      first_name: formData.first_name.trim(),
      middle_name: formData.middle_name.trim() || null,
      surname: formData.surname.trim(),
      name_ext: formData.name_ext.trim() || null,
      sex: formData.sex,
      birth_day: formData.birth_day,
      age: Number(formData.age),
      contact_no: formData.contact_no.trim(),
      street: formData.street.trim(),
      barangay: formData.barangay.trim(),
      city: formData.city.trim(),
      province: formData.province.trim(),
      postal_code: formData.postal_code,
      employee_id: formData.employee_id.trim(),
      organization: formData.organization,
      access_scope: accessScope,
      position: formData.position.trim() || null,
      can_manage_attendance: formData.can_manage_attendance ? 1 : 0,
      can_view_reports: formData.can_view_reports ? 1 : 0,
      can_configure_time: formData.can_configure_time ? 1 : 0,
    };

    try {
      const response = await fetch(`${API_BASE_URL}/api/register_operator.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      });
      const result = await response.json();

      if (!response.ok || !result.success) {
        const message = result.message || 'Registration failed.';
        if (message.toLowerCase().includes('email')) setErrors({ email: message });
        else if (message.toLowerCase().includes('username')) setErrors({ username: message });
        else setErrors({ submit: message });
        setSubmitStatus('error');
        return;
      }

      navigate('/admin/manage-students', {
        state: { operatorSuccess: 'Operator registered successfully.' },
      });
    } catch (error) {
      setSubmitStatus('error');
      setErrors({ submit: 'Unable to reach the server. Please try again.' });
    } finally {
      setIsSubmitting(false);
    }
  };

  return (
    <div className="admin-dashboard admin-list-page">
      <Sidebar isOpen={sidebarOpen} toggleSidebar={toggleSidebar} />

      <div className={`main-content-wrapper ${!sidebarOpen ? 'sidebar-closed' : ''}`}>
        <Header toggleSidebar={toggleSidebar} />

        <main className="main-content admin-list-main">
          <header className="admin-list-header">
            <div>
              <h1 className="dashboard-title">Operator Registration</h1>
              <p className="dashboard-subtitle">Create an operator account with organization access in two steps.</p>
            </div>
            <button type="button" className="admin-secondary-action" onClick={() => navigate('/admin/manage-students')}>
              <ArrowLeft size={17} /> Back to Users
            </button>
          </header>

          <div className="admin-list-card" style={{ marginBottom: '1rem', padding: '1rem 1.5rem' }}>
            <div style={{ display: 'flex', alignItems: 'center', gap: '1rem', flexWrap: 'wrap' }}>
              <span style={{ fontWeight: 600, fontSize: '0.875rem' }}>Registration Mode:</span>
              <label style={{ display: 'flex', alignItems: 'center', gap: '0.375rem', cursor: 'pointer' }}>
                <input type="radio" name="regMode" checked={!linkMode} onChange={() => { setLinkMode(false); clearSelectedStudent(); }} />
                <span>Create new account</span>
              </label>
              <label style={{ display: 'flex', alignItems: 'center', gap: '0.375rem', cursor: 'pointer' }}>
                <input type="radio" name="regMode" checked={linkMode} onChange={() => setLinkMode(true)} />
                <span>Link existing student</span>
              </label>
            </div>
          </div>

          {linkMode && (
            <div className="admin-list-card" style={{ marginBottom: '1rem', padding: '1rem 1.5rem' }}>
              <StudentSearch
                studentSearch={studentSearch}
                setStudentSearch={setStudentSearch}
                studentSearchOpen={studentSearchOpen}
                setStudentSearchOpen={setStudentSearchOpen}
                selectedStudent={selectedStudent}
                studentSearchResults={studentSearchResults}
                selectStudent={selectStudent}
                clearSelectedStudent={clearSelectedStudent}
              />
            </div>
          )}

          {!linkMode && (
          <div className="register-stepper" aria-label="Registration progress">
            <StepItem number="1" title="Personal & Organization" active={currentStep === 1} complete={currentStep > 1} />
            <div className={`register-step-line ${currentStep > 1 ? 'is-complete' : ''}`} />
            <StepItem number="2" title="Address & Account" active={currentStep === 2} />
          </div>
          )}

          {submitStatus === 'success' && (
            <div className="register-alert register-alert--success">
              <CheckCircle size={17} /> Operator registered successfully.
            </div>
          )}

          {submitStatus === 'error' && errors.submit && (
            <div className="register-alert register-alert--error">
              <AlertCircle size={17} /> {errors.submit}
            </div>
          )}

          <section className="admin-list-card" style={{ padding: '1.5rem' }}>
          <form className="register-form" onSubmit={handleSubmit} noValidate>
            {currentStep === 1 || linkMode ? (
              <div className="register-panel">
                <SectionTitle icon={Building2} title="Organization Assignment" />
                <div className="register-grid" style={linkMode ? {} : {}}>
                  <label className="register-field" style={{ gridColumn: '1 / -1' }}>
                    <span>Organization <b className="register-required">*</b></span>
                    <div className="register-input-wrap">
                      <Building2 size={15} />
                      <input
                        type="text"
                        name="organization"
                        value={formData.organization}
                        onChange={handleInputChange}
                        placeholder="Select or type an organization"
                        list="register-org-options"
                        className={errors.organization ? 'is-error' : ''}
                        autoComplete="off"
                        required
                      />
                      <datalist id="register-org-options">
                        {ORGANIZATION_OPTIONS.map((opt) => (
                          <option key={opt.value} value={opt.value} />
                        ))}
                      </datalist>
                    </div>
                    {errors.organization && <small>{errors.organization}</small>}
                    <small className="register-field-hint">Select from the list or type a custom organization name.</small>
                  </label>
                  <div className="register-field" style={{ gridColumn: '1 / -1' }}>
                    <span>Access Scope <b className="register-required">*</b></span>
                    <div style={{ display: 'flex', gap: '1.5rem', marginTop: '0.5rem', flexWrap: 'wrap' }}>
                      <label style={{ display: 'flex', alignItems: 'center', gap: '0.375rem', cursor: 'pointer' }}>
                        <input type="radio" name="access_scope_type" value="ALL" checked={formData.access_scope_type === 'ALL'} onChange={handleInputChange} />
                        <span>All Students</span>
                      </label>
                      <label style={{ display: 'flex', alignItems: 'center', gap: '0.375rem', cursor: 'pointer' }}>
                        <input type="radio" name="access_scope_type" value="COLLEGE" checked={formData.access_scope_type === 'COLLEGE'} onChange={handleInputChange} />
                        <span>By College</span>
                      </label>
                      <label style={{ display: 'flex', alignItems: 'center', gap: '0.375rem', cursor: 'pointer' }}>
                        <input type="radio" name="access_scope_type" value="PROGRAM" checked={formData.access_scope_type === 'PROGRAM'} onChange={handleInputChange} />
                        <span>By Program</span>
                      </label>
                    </div>
                    {formData.access_scope_type === 'COLLEGE' && (
                      <div className="tc2-checkbox-grid" style={{ marginTop: '0.75rem', display: 'flex', gap: '0.75rem', flexWrap: 'wrap' }}>
                        {COLLEGE_OPTIONS.map((opt) => (
                          <label key={opt.value} className="tc2-checkbox-option" style={{ display: 'flex', alignItems: 'center', gap: '0.375rem', cursor: 'pointer' }}>
                            <input type="checkbox" name="access_scope_values" value={opt.value} checked={formData.access_scope_values.includes(opt.value)} onChange={handleInputChange} />
                            <span>{opt.label}</span>
                          </label>
                        ))}
                      </div>
                    )}
                    {formData.access_scope_type === 'PROGRAM' && (
                      <div className="tc2-checkbox-grid" style={{ marginTop: '0.75rem', display: 'flex', gap: '0.75rem', flexWrap: 'wrap' }}>
                        {PROGRAM_OPTIONS.map((opt) => (
                          <label key={opt.value} className="tc2-checkbox-option" style={{ display: 'flex', alignItems: 'center', gap: '0.375rem', cursor: 'pointer' }}>
                            <input type="checkbox" name="access_scope_values" value={opt.value} checked={formData.access_scope_values.includes(opt.value)} onChange={handleInputChange} />
                            <span>{opt.label}</span>
                          </label>
                        ))}
                      </div>
                    )}
                    <small className="register-field-hint">Auto-set from organization, but you can override.</small>
                  </div>
                  <Field label="Position in Organization" name="position" value={formData.position} onChange={handleInputChange} icon={Briefcase} hint="Optional: e.g., Staff, Coordinator" />
                  <Field label="Employee ID / School ID" name="employee_id" value={formData.employee_id} onChange={handleInputChange} icon={IdCard} />
                </div>

                {!linkMode && (
                <>
                <SectionTitle icon={User} title="Personal Information" />
                <div className="register-grid">
                  <Field label="First Name" name="first_name" value={formData.first_name} onChange={handleInputChange} error={errors.first_name} required />
                  <Field label="Middle Name" name="middle_name" value={formData.middle_name} onChange={handleInputChange} />
                  <Field label="Last Name" name="surname" value={formData.surname} onChange={handleInputChange} error={errors.surname} required />
                  <Field label="Name Extension" name="name_ext" value={formData.name_ext} onChange={handleInputChange} placeholder="Jr., Sr., III" />
                  <Field label="Birthdate" name="birth_day" type="date" value={formData.birth_day} onChange={handleInputChange} error={errors.birth_day} required />
                  <Field label="Age" name="age" value={formData.age} readOnly disabled />
                  <SelectField label="Gender" name="sex" value={formData.sex} onChange={handleInputChange} error={errors.sex} required options={['Male', 'Female']} />
                  <Field label="Contact Number" name="contact_no" value={formData.contact_no} onChange={handleInputChange} error={errors.contact_no} placeholder="09xxxxxxxxx" required inputMode="numeric" maxLength={11} />
                </div>
                </>
                )}

                <SectionTitle icon={ShieldCheck} title="Operator Permissions" />
                <div className="register-grid" style={{ gridTemplateColumns: '1fr 1fr 1fr' }}>
                  <ToggleField label="Manage Attendance" name="can_manage_attendance" checked={formData.can_manage_attendance} onChange={handleInputChange} />
                  <ToggleField label="View Reports" name="can_view_reports" checked={formData.can_view_reports} onChange={handleInputChange} />
                  <ToggleField label="Configure Time" name="can_configure_time" checked={formData.can_configure_time} onChange={handleInputChange} />
                </div>
              </div>
            ) : !linkMode && (
              <div className="register-panel">
                <SectionTitle icon={IdCard} title="Address" />
                <div className="register-grid">
                  <Field label="Street" name="street" value={formData.street} onChange={handleInputChange} error={errors.street} required />
                  <Field label="Barangay" name="barangay" value={formData.barangay} onChange={handleInputChange} error={errors.barangay} required />
                  <Field label="City / Municipality" name="city" value={formData.city} onChange={handleInputChange} error={errors.city} required />
                  <Field label="Province" name="province" value={formData.province} onChange={handleInputChange} error={errors.province} required />
                  <Field label="Postal Code" name="postal_code" value={formData.postal_code} onChange={handleInputChange} error={errors.postal_code} placeholder="xxxx" required inputMode="numeric" maxLength={4} />
                </div>

                <SectionTitle icon={LockKeyhole} title="Create Account" />
                <div className="register-grid">
                  <Field label="Username" name="username" value={formData.username} onChange={handleInputChange} error={errors.username} required icon={User} hint="Use lowercase words with a dot, for example juan.delacruz." />
                  <EmailField label="Email (optional)" name="email" value={formData.email} onChange={handleInputChange} error={errors.email} icon={Mail} />
                  <div className="register-password-field">
                    <Field label="Password" name="password" type={showPassword ? 'text' : 'password'} value={formData.password} onChange={handleInputChange} error={errors.password} required icon={LockKeyhole} />
                    <button type="button" className="register-password-toggle" onClick={() => setShowPassword((v) => !v)} aria-label={showPassword ? 'Hide password' : 'Show password'}>
                      {showPassword ? <EyeOff size={17} /> : <Eye size={17} />}
                    </button>
                  </div>
                </div>
              </div>
            )}

            <footer className="register-actions">
              {linkMode ? (
                <button type="submit" className="login-button login-button--primary" disabled={isSubmitting || !selectedStudent}>
                  {isSubmitting ? 'Linking...' : 'Link as Operator'}
                </button>
              ) : currentStep === 2 ? (
                <>
                <button type="button" className="login-button login-button--secondary" onClick={handlePrevious} disabled={isSubmitting}>
                  <ChevronLeft size={16} /> Previous
                </button>
                <button type="submit" className="login-button login-button--primary" disabled={isSubmitting}>
                  {isSubmitting ? 'Creating Account...' : 'Create Account'}
                </button>
                </>
              ) : (
                <>
                <span />
                <button type="button" className="login-button login-button--primary" onClick={handleNext}>
                  Next <ChevronRight size={16} />
                </button>
                </>
              )}
            </footer>
          </form>
          </section>
        </main>
      </div>
    </div>
  );
}

function StudentSearch({ studentSearch, setStudentSearch, studentSearchOpen, setStudentSearchOpen, selectedStudent, studentSearchResults, selectStudent, clearSelectedStudent }) {
  const [focused, setFocused] = useState(false);
  const inputRef = useRef(null);
  const dropdownRef = useRef(null);

  useEffect(() => {
    const handleClick = (e) => {
      if (dropdownRef.current && !dropdownRef.current.contains(e.target) && inputRef.current && !inputRef.current.contains(e.target)) {
        setStudentSearchOpen(false);
      }
    };
    document.addEventListener('mousedown', handleClick);
    return () => document.removeEventListener('mousedown', handleClick);
  }, [setStudentSearchOpen]);

  const showDropdown = studentSearchOpen && !selectedStudent;

  return (
    <div style={{ display: 'flex', flexDirection: 'column', gap: '0.5rem' }}>
      <label style={{ fontWeight: 600, fontSize: '0.875rem' }}>Search Student</label>
      <div ref={inputRef} style={{ position: 'relative', maxWidth: '32rem' }}>
        <div className="admin-search-control" style={{ width: '100%', maxWidth: 'none' }}>
          <User size={17} />
          <input
            type="text"
            placeholder="Search by name, school ID, or RFID..."
            value={studentSearch}
            onChange={(e) => { setStudentSearch(e.target.value); setStudentSearchOpen(true); }}
            onFocus={() => { setFocused(true); if (studentSearch.trim()) setStudentSearchOpen(true); }}
            onBlur={() => setFocused(false)}
          />
          {selectedStudent && (
            <button type="button" onClick={clearSelectedStudent} aria-label="Clear selection">
              <X size={15} />
            </button>
          )}
        </div>
        {showDropdown && studentSearchResults.length > 0 && (
          <div ref={dropdownRef} style={{ position: 'absolute', top: 'calc(100% + 4px)', left: 0, right: 0, background: '#fff', border: '1px solid #d1d5db', borderRadius: '0.5rem', zIndex: 9999, maxHeight: '240px', overflowY: 'auto', boxShadow: '0 4px 12px rgba(0,0,0,0.15)' }}>
            {studentSearchResults.map((s) => (
              <div
                key={s.id}
                role="button"
                tabIndex={0}
                style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', width: '100%', padding: '0.6rem 0.75rem', cursor: 'pointer', fontSize: '0.875rem', borderBottom: '1px solid #f3f4f6' }}
                onClick={() => { try { selectStudent(s); } catch (e) { console.error(e); } }}
                onKeyDown={(e) => { if (e.key === 'Enter') { try { selectStudent(s); } catch (e) { console.error(e); } } }}
                onMouseEnter={(e) => e.currentTarget.style.backgroundColor = '#f3f4f6'}
                onMouseLeave={(e) => e.currentTarget.style.backgroundColor = ''}
              >
                <span>{s.name || 'N/A'}</span>
                <span style={{ color: '#6b7280', fontSize: '0.8rem' }}>{s.schoolId || ''} {s.program ? `- ${s.program}` : ''}</span>
              </div>
            ))}
          </div>
        )}
        {showDropdown && studentSearch.trim() && studentSearchResults.length === 0 && (
          <div style={{ position: 'absolute', top: 'calc(100% + 4px)', left: 0, right: 0, background: '#fff', border: '1px solid #d1d5db', borderRadius: '0.5rem', zIndex: 9999, padding: '0.75rem', fontSize: '0.875rem', color: '#6b7280' }}>
            No students found.
          </div>
        )}
      </div>
      {selectedStudent && (
        <div style={{ display: 'flex', gap: '0.5rem', alignItems: 'center', padding: '0.5rem 0.75rem', background: '#f0fdf4', borderRadius: '0.375rem', fontSize: '0.875rem' }}>
          <CheckCircle size={16} style={{ color: '#16a34a' }} />
          <span>Linked to <strong>{selectedStudent.name}</strong> ({selectedStudent.schoolId})</span>
        </div>
      )}
    </div>
  );
}

const institutionalEmailDomain = '@csucc.edu.ph';

function EmailField({ label, name, value, onChange, error, icon: Icon }) {
  return (
    <label className="register-field">
      <span>{label}</span>
      <div className="register-input-wrap register-email-wrap">
        {Icon && <Icon size={15} />}
        <input
          type="text"
          name={name}
          value={cleanEmailLocal(value || '')}
          onChange={onChange}
          className={error ? 'is-error' : ''}
          placeholder="firstname.lastname"
          autoComplete="off"
        />
        <span className="register-email-domain">{institutionalEmailDomain}</span>
      </div>
      {error && <small>{error}</small>}
      <small className="register-field-hint">Use dot (.) as separation, for example juan.delacruz.</small>
    </label>
  );
}

function StepItem({ number, title, active, complete }) {
  return (
    <div className={`register-step ${active ? 'is-active' : ''} ${complete ? 'is-complete' : ''}`}>
      <span>{complete ? <CheckCircle size={16} /> : number}</span>
      <strong>{title}</strong>
    </div>
  );
}

function SectionTitle({ icon: Icon, title }) {
  return (
    <div className="register-section-title">
      <Icon size={18} />
      <h2>{title}</h2>
    </div>
  );
}

function Field({ label, name, value, onChange, error, type = 'text', required = false, readOnly = false, disabled = false, placeholder = '', icon: Icon, hint = '', ...inputProps }) {
  return (
    <label className="register-field">
      <span>{label}{required ? <b className="register-required">*</b> : ''}</span>
      <div className="register-input-wrap">
        {Icon && <Icon size={15} />}
        <input id={name} name={name} type={type} value={value || ''} onChange={onChange} readOnly={readOnly} disabled={disabled} placeholder={placeholder} className={error ? 'is-error' : ''} autoComplete="off" {...inputProps} />
      </div>
      {error && <small>{error}</small>}
      {hint && <small className="register-field-hint">{hint}</small>}
    </label>
  );
}

function SelectField({ label, name, value, onChange, error, required = false, options, disabled = false, hint = '' }) {
  return (
    <label className="register-field">
      <span>{label}{required ? <b className="register-required">*</b> : ''}</span>
      <div className="register-input-wrap">
        <select id={name} name={name} value={value || ''} onChange={onChange} className={error ? 'is-error' : ''} disabled={disabled}>
          <option value="">Select {label.toLowerCase()}</option>
          {options.map((opt) => <option key={opt} value={opt}>{opt}</option>)}
        </select>
      </div>
      {error && <small>{error}</small>}
      {hint && <small className="register-field-hint">{hint}</small>}
    </label>
  );
}

function ToggleField({ label, name, checked, onChange }) {
  return (
    <label className="register-field" style={{ flexDirection: 'row', alignItems: 'center', gap: '0.5rem' }}>
      <input type="checkbox" name={name} checked={checked} onChange={onChange} style={{ width: '1.125rem', height: '1.125rem', accentColor: '#2563eb' }} />
      <span>{label}</span>
    </label>
  );
}
