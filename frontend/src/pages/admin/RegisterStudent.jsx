import React, { useEffect, useMemo, useRef, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import {
  AlertCircle,
  ArrowLeft,
  BookOpen,
  Camera,
  CheckCircle,
  ChevronLeft,
  ChevronRight,
  Eye,
  EyeOff,
  IdCard,
  LockKeyhole,
  Mail,
  RefreshCw,
  Trash2,
  User,
} from 'lucide-react';
import customLogo from '../../assets/UiAttend_logo.png';
import { API_BASE_URL } from '../../config/api.js';
import '../../styles/register.css';

const initialForm = {
  first_name: '',
  middle_name: '',
  surname: '',
  name_ext: '',
  birth_day: '',
  age: '',
  sex: '',
  contact_no: '',
  street: '',
  barangay: '',
  city: '',
  province: '',
  postal_code: '',
  school_id: '',
  school_department: '',
  program: '',
  year_level: '',
  section: '',
  rfid: '',
  username: '',
  email: '',
  password: '',
  role: 'user',
  student_image: '',
};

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
const yearLevels = ['1st Year', '2nd Year', '3rd Year', '4th Year'];
const sectionOptions = ['Block A', 'Block B', 'Block C', 'Block D', 'Block E'];
const institutionalEmailDomain = '@csucc.edu.ph';
const REGISTER_DRAFT_KEY = 'uiattend-register-student-draft';

function loadRegisterDraft() {
  try {
    const savedDraft = window.sessionStorage.getItem(REGISTER_DRAFT_KEY);
    if (!savedDraft) return null;
    const parsed = JSON.parse(savedDraft);
    const formData = { ...initialForm, ...(parsed.formData || {}) };
    formData.email = cleanEmailLocal(formData.email || '');
    return {
      formData,
      currentStep: parsed.currentStep === 2 ? 2 : 1,
      usernameEdited: Boolean(parsed.usernameEdited),
      passwordEdited: Boolean(parsed.passwordEdited),
    };
  } catch (error) {
    window.sessionStorage.removeItem(REGISTER_DRAFT_KEY);
    return null;
  }
}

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
  return value
    .toLowerCase()
    .replace(/[^a-z\s]/g, '')
    .trim();
}

function generateUsername(firstName, lastName) {
  const selectedFirstWords = cleanNamePart(firstName).split(/\s+/).filter(Boolean).slice(0, 2).join('');
  const last = cleanNamePart(lastName).replace(/\s+/g, '');
  return selectedFirstWords && last ? `${selectedFirstWords}.${last}` : '';
}

function getDepartmentForProgram(program) {
  return programOptions.find((item) => item.program === program)?.department || '';
}

function cleanEmailLocal(value) {
  return value
    .toLowerCase()
    .replace(/@.*$/, '')
    .replace(/[^a-z0-9.]/g, '')
    .replace(/\.{2,}/g, '.');
}

function getInstitutionalEmail(localPart) {
  return `${cleanEmailLocal(localPart)}${institutionalEmailDomain}`;
}

export default function RegisterStudent() {
  const navigate = useNavigate();
  const savedDraft = useMemo(() => loadRegisterDraft(), []);
  const [formData, setFormData] = useState(savedDraft?.formData || initialForm);
  const [errors, setErrors] = useState({});
  const [currentStep, setCurrentStep] = useState(savedDraft?.currentStep || 1);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [submitStatus, setSubmitStatus] = useState(null);
  const [showPassword, setShowPassword] = useState(false);
  const [usernameEdited, setUsernameEdited] = useState(savedDraft?.usernameEdited || false);
  const [passwordEdited, setPasswordEdited] = useState(savedDraft?.passwordEdited || false);
  const [schoolIdCheck, setSchoolIdCheck] = useState({ status: 'idle', message: '' });
  const [rfidCheck, setRfidCheck] = useState({ status: 'idle', message: '' });
  const skipDraftSaveRef = useRef(false);
  const videoRef = useRef(null);
  const canvasRef = useRef(null);
  const cameraStreamRef = useRef(null);
  const [cameraActive, setCameraActive] = useState(false);
  const [cameraError, setCameraError] = useState('');

  const generatedUsername = useMemo(
    () => generateUsername(formData.first_name, formData.surname),
    [formData.first_name, formData.surname],
  );

  useEffect(() => {
    if (!usernameEdited && generatedUsername) {
      setFormData((prev) => ({
        ...prev,
        username: generatedUsername,
        password: passwordEdited ? prev.password : generatedUsername,
      }));
    }
  }, [generatedUsername, usernameEdited, passwordEdited]);

  useEffect(() => {
    if (skipDraftSaveRef.current) return;
    window.sessionStorage.setItem(REGISTER_DRAFT_KEY, JSON.stringify({
      formData,
      currentStep,
      usernameEdited,
      passwordEdited,
    }));
  }, [formData, currentStep, usernameEdited, passwordEdited]);

  useEffect(() => () => {
    if (cameraStreamRef.current) {
      cameraStreamRef.current.getTracks().forEach((track) => track.stop());
    }
  }, []);

  useEffect(() => {
    const schoolId = formData.school_id;

    if (!schoolId) {
      setSchoolIdCheck({ status: 'idle', message: '' });
      return undefined;
    }

    if (!/^\d{4}-\d{4}$/.test(schoolId)) {
      setSchoolIdCheck({ status: 'idle', message: '' });
      return undefined;
    }

    let cancelled = false;
    setSchoolIdCheck({ status: 'checking', message: 'Checking School ID...' });

    const timeoutId = window.setTimeout(async () => {
      try {
        const response = await fetch(`${API_BASE_URL}/api/students/check_school_id.php?school_id=${encodeURIComponent(schoolId)}`);
        const result = await response.json();

        if (cancelled) return;

        if (!response.ok || !result.success) {
          setSchoolIdCheck({ status: 'idle', message: '' });
          return;
        }

        setSchoolIdCheck({
          status: result.exists ? 'exists' : 'available',
          message: result.message || (result.exists ? 'School ID already exists.' : 'School ID is available.'),
        });
      } catch (error) {
        if (!cancelled) {
          setSchoolIdCheck({ status: 'idle', message: '' });
        }
      }
    }, 350);

    return () => {
      cancelled = true;
      window.clearTimeout(timeoutId);
    };
  }, [formData.school_id]);

  useEffect(() => {
    const rfid = formData.rfid.trim();

    if (!rfid) {
      setRfidCheck({ status: 'idle', message: '' });
      return undefined;
    }

    let cancelled = false;
    setRfidCheck({ status: 'checking', message: 'Checking RFID UID...' });

    const timeoutId = window.setTimeout(async () => {
      try {
        const response = await fetch(`${API_BASE_URL}/api/students/check_rfid.php?rfid=${encodeURIComponent(rfid)}`);
        const result = await response.json();

        if (cancelled) return;

        if (!response.ok || !result.success) {
          setRfidCheck({ status: 'idle', message: '' });
          return;
        }

        setRfidCheck({
          status: result.exists ? 'exists' : 'available',
          message: result.message || (result.exists ? 'RFID UID already exists.' : 'RFID UID is available.'),
        });
      } catch (error) {
        if (!cancelled) {
          setRfidCheck({ status: 'idle', message: '' });
        }
      }
    }, 350);

    return () => {
      cancelled = true;
      window.clearTimeout(timeoutId);
    };
  }, [formData.rfid]);

  const validateStep = (step) => {
    const nextErrors = {};

    if (step === 1) {
      if (!/^\d{4}-\d{4}$/.test(formData.school_id)) nextErrors.school_id = 'School ID must follow xxxx-xxxx.';
      else if (schoolIdCheck.status === 'exists') nextErrors.school_id = 'School ID already exists.';
      else if (schoolIdCheck.status === 'checking') nextErrors.school_id = 'Please wait while School ID is being checked.';
      if (!formData.school_department) nextErrors.school_department = 'School department is required.';
      if (!formData.program) nextErrors.program = 'Course/program is required.';
      if (!formData.year_level) nextErrors.year_level = 'Year level is required.';
      if (!formData.section) nextErrors.section = 'Section is required.';
      if (!formData.rfid.trim()) nextErrors.rfid = 'RFID UID is required.';
      else if (rfidCheck.status === 'exists') nextErrors.rfid = 'RFID UID already exists.';
      else if (rfidCheck.status === 'checking') nextErrors.rfid = 'Please wait while RFID UID is being checked.';
      if (!formData.first_name.trim()) nextErrors.first_name = 'First name is required.';
      if (!formData.surname.trim()) nextErrors.surname = 'Last name is required.';
      if (!formData.birth_day) nextErrors.birth_day = 'Birthdate is required.';
      if (!formData.age) nextErrors.birth_day = 'Enter a valid birthdate.';
      if (!formData.sex) nextErrors.sex = 'Gender is required.';
      if (!formData.contact_no.trim()) nextErrors.contact_no = 'Contact number is required.';
      else if (!/^\d{11}$/.test(formData.contact_no)) nextErrors.contact_no = 'Contact number must be exactly 11 digits.';
    }

    if (step === 2) {
      if (!formData.street.trim()) nextErrors.street = 'Street is required.';
      if (!formData.barangay.trim()) nextErrors.barangay = 'Barangay is required.';
      if (!formData.city.trim()) nextErrors.city = 'City is required.';
      if (!formData.province.trim()) nextErrors.province = 'Province is required.';
      if (!/^\d{4}$/.test(formData.postal_code)) nextErrors.postal_code = 'Postal code must be 4 numeric digits.';
      if (!/^[a-z0-9]+(?:[a-z0-9]*\.[a-z0-9]+)+$/.test(formData.username)) {
        nextErrors.username = 'Use lowercase firstname.lastname format.';
      }
      if (!formData.email.trim()) nextErrors.email = 'Institutional email is required.';
      else if (!/^[a-z0-9]+(?:[a-z0-9]*\.[a-z0-9]+)+$/.test(formData.email)) {
        nextErrors.email = 'Use lowercase words separated by dots before @csucc.edu.ph.';
      }
      if (!formData.password.trim()) nextErrors.password = 'Password is required.';
    }

    setErrors(nextErrors);
    return Object.keys(nextErrors).length === 0;
  };

  const handleInputChange = (event) => {
    const { name, value } = event.target;
    let nextValue = value;

    if (name === 'school_id') {
      const digits = value.replace(/\D/g, '').slice(0, 8);
      nextValue = digits.length > 4 ? `${digits.slice(0, 4)}-${digits.slice(4)}` : digits;
      setSchoolIdCheck({ status: 'idle', message: '' });
    }

    if (name === 'postal_code') {
      nextValue = value.replace(/\D/g, '').slice(0, 4);
    }

    if (name === 'contact_no') {
      nextValue = value.replace(/\D/g, '').slice(0, 11);
    }

    if (name === 'rfid') {
      setRfidCheck({ status: 'idle', message: '' });
    }

    if (name === 'username') {
      nextValue = value.toLowerCase().replace(/[^a-z0-9.]/g, '');
      setUsernameEdited(true);
      setFormData((prev) => ({
        ...prev,
        username: nextValue,
        password: passwordEdited ? prev.password : nextValue,
      }));
    } else if (name === 'email') {
      setFormData((prev) => ({ ...prev, email: cleanEmailLocal(nextValue) }));
    } else if (name === 'birth_day') {
      setFormData((prev) => ({ ...prev, birth_day: nextValue, age: calculateAge(nextValue) }));
    } else if (name === 'school_department') {
      setFormData((prev) => ({ ...prev, school_department: nextValue, program: '' }));
    } else if (name === 'program') {
      setFormData((prev) => ({ ...prev, program: nextValue, school_department: prev.school_department || getDepartmentForProgram(nextValue) }));
    } else if (name === 'password') {
      setPasswordEdited(true);
      setFormData((prev) => ({ ...prev, password: nextValue }));
    } else {
      setFormData((prev) => ({ ...prev, [name]: nextValue }));
    }

    if (errors[name]) {
      setErrors((prev) => ({ ...prev, [name]: '' }));
    }
  };

  const handleNext = () => {
    if (validateStep(1)) {
      setErrors({});
      setSubmitStatus(null);
      setCurrentStep(2);
    }
  };

  const handlePrevious = () => {
    setCurrentStep(1);
    setErrors({});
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
  };

  const captureStudentImage = () => {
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
    setFormData((prev) => ({ ...prev, student_image: imageData }));
    stopCamera();
  };

  const clearStudentImage = () => {
    setFormData((prev) => ({ ...prev, student_image: '' }));
  };

  const handleSubmit = async (event) => {
    event.preventDefault();
    if (!validateStep(2)) return;

    setIsSubmitting(true);
    setSubmitStatus(null);
    setErrors({});

    const payload = {
      username: formData.username,
      email: getInstitutionalEmail(formData.email),
      password: formData.password,
      role: 'user',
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
      school_id: formData.school_id,
      school_department: formData.school_department,
      program: formData.program,
      year_level: formData.year_level,
      section: formData.section,
      rfid: formData.rfid.trim(),
      profile_image: 'default.png',
      student_image: formData.student_image || null,
    };

    try {
      const response = await fetch(`${API_BASE_URL}/api/register_student.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      });
      const result = await response.json();

      if (!response.ok || !result.success) {
        const message = result.message || 'Registration failed.';
        const lower = message.toLowerCase();
        if (lower.includes('email')) setErrors({ email: message });
        else if (lower.includes('rfid')) setErrors({ rfid: message });
        else if (lower.includes('school id')) setErrors({ school_id: message });
        else if (lower.includes('username')) setErrors({ username: message });
        else setErrors({ submit: message });
        setSubmitStatus('error');
        return;
      }

      setSubmitStatus('success');
      skipDraftSaveRef.current = true;
      window.sessionStorage.removeItem(REGISTER_DRAFT_KEY);
      setFormData(initialForm);
      setUsernameEdited(false);
      setPasswordEdited(false);
      setCurrentStep(1);
      navigate('/admin/manage-students', {
        state: { registrationSuccess: true },
      });
    } catch (error) {
      setSubmitStatus('error');
      setErrors({ submit: 'Unable to reach the server. Please try again.' });
    } finally {
      setIsSubmitting(false);
    }
  };

  return (
    <div className="login-page register-page">
      <div className="register-shell">
        <button
          type="button"
          className="register-page-back"
          onClick={() => navigate(-1)}
          aria-label="Go back"
        >
          <ArrowLeft size={16} />
          <span>Go back</span>
        </button>

        <section className="register-card">
          <header className="register-header">
            <button
              type="button"
              className="register-header-logo"
              aria-label="UiAttend"
              tabIndex={-1}
            >
              <img src={customLogo} alt="" aria-hidden="true" />
            </button>
            <div>
              <h1>Student Registration</h1>
              <p>Create a student account and RFID profile in two steps.</p>
            </div>
          </header>

          <div className="register-stepper" aria-label="Registration progress">
            <StepItem number="1" title="Academic & Personal" active={currentStep === 1} complete={currentStep > 1} />
            <div className={`register-step-line ${currentStep > 1 ? 'is-complete' : ''}`} />
            <StepItem number="2" title="Address & Account" active={currentStep === 2} />
          </div>

          {submitStatus === 'success' && (
            <div className="register-alert register-alert--success">
              <CheckCircle size={17} />
              Student registered successfully. The form is ready for another student.
            </div>
          )}

          {submitStatus === 'error' && errors.submit && (
            <div className="register-alert register-alert--error">
              <AlertCircle size={17} />
              {errors.submit}
            </div>
          )}

          <form className="register-form" onSubmit={handleSubmit} noValidate>
            {currentStep === 1 ? (
              <div className="register-panel">
                <SectionTitle icon={BookOpen} title="Academic Information" />
                <div className="register-grid">
                  <Field
                    label="School ID"
                    name="school_id"
                    value={formData.school_id}
                    onChange={handleInputChange}
                    error={errors.school_id || (schoolIdCheck.status === 'exists' ? schoolIdCheck.message : '')}
                    placeholder="xxxx-xxxx"
                    required
                    icon={IdCard}
                    hint={schoolIdCheck.status === 'checking' || schoolIdCheck.status === 'available' ? schoolIdCheck.message : 'Use this format: xxxx-xxxx.'}
                    hintTone={schoolIdCheck.status === 'available' ? 'success' : 'info'}
                  />
                  <SelectField
                    label="School College"
                    name="school_department"
                    value={formData.school_department}
                    onChange={handleInputChange}
                    error={errors.school_department}
                    required
                    options={departments}
                    hint="Select the student college or school department first."
                  />
                  <SelectField
                    label="Course/Program"
                    name="program"
                    value={formData.program}
                    onChange={handleInputChange}
                    error={errors.program}
                    required
                    disabled={!formData.school_department}
                    options={programOptions
                      .filter((item) => item.department === formData.school_department)
                      .map((item) => item.program)}
                    hint="Course choices depend on the selected college."
                  />
                  <SelectField label="Year Level" name="year_level" value={formData.year_level} onChange={handleInputChange} error={errors.year_level} required options={yearLevels} />
                  <SelectField label="Section" name="section" value={formData.section} onChange={handleInputChange} error={errors.section} required options={sectionOptions} />
                  <Field
                    label="RFID UID"
                    name="rfid"
                    value={formData.rfid}
                    onChange={handleInputChange}
                    error={errors.rfid || (rfidCheck.status === 'exists' ? rfidCheck.message : '')}
                    required
                    icon={IdCard}
                    hint={rfidCheck.status === 'checking' || rfidCheck.status === 'available' ? rfidCheck.message : 'Type the assigned RFID UID.'}
                    hintTone={rfidCheck.status === 'available' ? 'success' : 'info'}
                  />
                </div>

                <SectionTitle icon={User} title="Personal Information" />
                <div className="register-grid">
                  <Field label="First Name" name="first_name" value={formData.first_name} onChange={handleInputChange} error={errors.first_name} required />
                  <Field label="Middle Name" name="middle_name" value={formData.middle_name} onChange={handleInputChange} />
                  <Field label="Last Name" name="surname" value={formData.surname} onChange={handleInputChange} error={errors.surname} required />
                  <Field label="Name Extension" name="name_ext" value={formData.name_ext} onChange={handleInputChange} placeholder="Jr., Sr., III" />
                  <Field label="Birthdate" name="birth_day" type="date" value={formData.birth_day} onChange={handleInputChange} error={errors.birth_day} required hint="Age is computed from the birthdate." />
                  <Field label="Age" name="age" value={formData.age} readOnly disabled hint="This field updates automatically." />
                  <SelectField label="Gender" name="sex" value={formData.sex} onChange={handleInputChange} error={errors.sex} required options={['Male', 'Female']} />
                  <Field label="Contact Number" name="contact_no" value={formData.contact_no} onChange={handleInputChange} error={errors.contact_no} placeholder="xxxxxxxxxx" required inputMode="numeric" maxLength={11} hint="Enter exactly 11 digits. Numbers only." />
                </div>

                <SectionTitle icon={Camera} title="Student Registered Image" />
                <div className="register-camera-card">
                  <div className="register-camera-preview">
                    {formData.student_image ? (
                      <img src={formData.student_image} alt="Captured student" />
                    ) : (
                      <video ref={videoRef} playsInline muted />
                    )}
                    <canvas ref={canvasRef} aria-hidden="true" />
                  </div>
                  <div className="register-camera-copy">
                    <h3>Capture database comparison image</h3>
                    <p>This image is stored separately from the default profile image and can be used by admins to compare the student face during scans.</p>
                    {cameraError && <small className="register-camera-error">{cameraError}</small>}
                    <div className="register-camera-actions">
                      {!cameraActive && !formData.student_image && (
                        <button type="button" className="login-button login-button--secondary" onClick={startCamera}>
                          <Camera size={16} />
                          Open Camera
                        </button>
                      )}
                      {cameraActive && (
                        <>
                          <button type="button" className="login-button login-button--primary" onClick={captureStudentImage}>
                            <Camera size={16} />
                            Capture
                          </button>
                          <button type="button" className="login-button login-button--secondary" onClick={stopCamera}>
                            Stop Camera
                          </button>
                        </>
                      )}
                      {formData.student_image && (
                        <>
                          <button type="button" className="login-button login-button--secondary" onClick={startCamera}>
                            <RefreshCw size={16} />
                            Retake
                          </button>
                          <button type="button" className="login-button login-button--secondary" onClick={clearStudentImage}>
                            <Trash2 size={16} />
                            Remove
                          </button>
                        </>
                      )}
                    </div>
                  </div>
                </div>
              </div>
            ) : (
              <div className="register-panel">
                <SectionTitle icon={IdCard} title="Address" />
                <div className="register-grid">
                  <Field label="Street" name="street" value={formData.street} onChange={handleInputChange} error={errors.street} required />
                  <Field label="Barangay" name="barangay" value={formData.barangay} onChange={handleInputChange} error={errors.barangay} required />
                  <Field label="City / Municipality" name="city" value={formData.city} onChange={handleInputChange} error={errors.city} required />
                  <Field label="Province" name="province" value={formData.province} onChange={handleInputChange} error={errors.province} required />
                  <Field label="Postal Code" name="postal_code" value={formData.postal_code} onChange={handleInputChange} error={errors.postal_code} placeholder="xxxx" required inputMode="numeric" maxLength={4} hint="Enter 4 numeric digits." />
                </div>

                <SectionTitle icon={LockKeyhole} title="Create Account" />
                <div className="register-grid">
                  <Field label="Username" name="username" value={formData.username} onChange={handleInputChange} error={errors.username} required icon={User} hint="Use lowercase words with a dot, for example juan.delacruz." />
                  <EmailField label="Institutional Email" name="email" value={formData.email} onChange={handleInputChange} error={errors.email} required icon={Mail} />
                  <div className="register-password-field">
                    <Field
                      label="Password"
                      name="password"
                      type={showPassword ? 'text' : 'password'}
                      value={formData.password}
                      onChange={handleInputChange}
                      error={errors.password}
                      required
                      icon={LockKeyhole}
                      hint="Use the username format (e.g., firstname.lastname) as the default password."
                                          />
                    <button type="button" className="register-password-toggle" onClick={() => setShowPassword((value) => !value)} aria-label={showPassword ? 'Hide password' : 'Show password'}>
                      {showPassword ? <EyeOff size={17} /> : <Eye size={17} />}
                    </button>
                  </div>
                </div>
              </div>
            )}

            <footer className="register-actions">
              {currentStep === 2 ? (
                <button type="button" className="login-button login-button--secondary" onClick={handlePrevious} disabled={isSubmitting}>
                  <ChevronLeft size={16} />
                  Previous
                </button>
              ) : (
                <span />
              )}

              {currentStep === 1 ? (
                <button type="button" className="login-button login-button--primary" onClick={handleNext}>
                  Next
                  <ChevronRight size={16} />
                </button>
              ) : (
                <button type="submit" className="login-button login-button--primary" disabled={isSubmitting}>
                  {isSubmitting ? 'Creating Account...' : 'Create Account'}
                </button>
              )}
            </footer>
          </form>
        </section>
      </div>
    </div>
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

function Field({ label, name, value, onChange, error, type = 'text', required = false, readOnly = false, disabled = false, placeholder = '', className = '', icon: Icon, hint = '', hintTone = 'info', ...inputProps }) {
  return (
    <label className={`register-field ${className}`}>
      <span>{label}{required ? <b className="register-required">*</b> : ''}</span>
      <div className="register-input-wrap">
        {Icon && <Icon size={15} />}
        <input
          id={name}
          name={name}
          type={type}
          value={value || ''}
          onChange={onChange}
          readOnly={readOnly}
          disabled={disabled}
          placeholder={placeholder}
          className={error ? 'is-error' : ''}
          autoComplete="off"
          {...inputProps}
        />
      </div>
      {error && <small>{error}</small>}
      {hint && <small className={`register-field-hint register-field-hint--${hintTone}`}>{hint}</small>}
    </label>
  );
}

function EmailField({ label, name, value, onChange, error, required = false, icon: Icon }) {
  return (
    <label className="register-field">
      <span>{label}{required ? <b className="register-required">*</b> : ''}</span>
      <div className="register-input-wrap register-email-wrap">
        {Icon && <Icon size={15} />}
        <input
          id={name}
          name={name}
          type="text"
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

function SelectField({ label, name, value, onChange, error, required = false, options, disabled = false, hint = '' }) {
  return (
    <label className="register-field">
      <span>{label}{required ? <b className="register-required">*</b> : ''}</span>
      <div className="register-input-wrap">
        <select id={name} name={name} value={value || ''} onChange={onChange} className={error ? 'is-error' : ''} disabled={disabled}>
          <option value="">Select {label.toLowerCase()}</option>
          {options.map((option) => (
            <option key={option} value={option}>{option}</option>
          ))}
        </select>
      </div>
      {error && <small>{error}</small>}
      {hint && <small className="register-field-hint">{hint}</small>}
    </label>
  );
}
