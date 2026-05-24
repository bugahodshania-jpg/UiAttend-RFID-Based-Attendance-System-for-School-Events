import React, { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { Eye, EyeOff, ArrowLeft, AlertCircle } from 'lucide-react';
import { useAuth } from '../../context/AuthContext.jsx';
import { API_BASE_URL } from '../../config/api.js';
import customLogo from '../../assets/UiAttend_logo.png';
import '../../styles/Login.css';

const USERNAME_PATTERN = /^[a-z0-9._-]{3,}$/;
const LOGIN_LOCK_STORAGE_KEY = 'uiattend_login_lock_expires_at';

function Login() {
  const [formData, setFormData] = useState({
    username: '',
    password: '',
    rememberMe: false,
  });

  const [showPassword, setShowPassword] = useState(false);
  const [loading, setLoading] = useState(false);
  const [errorMessage, setErrorMessage] = useState('');
  const [showForgotPassword, setShowForgotPassword] = useState(false);
  const [lockRemainingSeconds, setLockRemainingSeconds] = useState(0);

  const navigate = useNavigate();
  const { login, isAuthenticated, user } = useAuth();
  const isLocked = lockRemainingSeconds > 0;
  const trimmedUsername = formData.username.trim();
  const usernameInlineError =
    trimmedUsername && !USERNAME_PATTERN.test(trimmedUsername)
      ? 'Invalid username.'
      : '';
  const passwordInlineError =
    formData.password && formData.password.length < 8
      ? 'Password must be at least 8 characters.'
      : '';
  const hasInlineErrors = Boolean(usernameInlineError || passwordInlineError);

  useEffect(() => {
    if (isAuthenticated) {
      const target = user?.role === 'admin'
        ? '/admin/dashboard'
        : user?.role === 'operator'
          ? '/operator/dashboard'
          : user?.role === 'user' && user?.operator
            ? '/user/dashboard'
            : '/user/dashboard';
      navigate(target, { replace: true });
    }
  }, [isAuthenticated, navigate, user]);

  useEffect(() => {
    const storedLockExpiresAt = Number(window.localStorage.getItem(LOGIN_LOCK_STORAGE_KEY) || 0);
    const remainingSeconds = Math.ceil((storedLockExpiresAt - Date.now()) / 1000);

    if (remainingSeconds > 0) {
      setLockRemainingSeconds(remainingSeconds);
      setErrorMessage(`Temporary locked. Try again in ${remainingSeconds}s.`);
    } else {
      window.localStorage.removeItem(LOGIN_LOCK_STORAGE_KEY);
    }
  }, []);

  useEffect(() => {
    if (!isLocked) {
      return undefined;
    }

    const countdown = window.setInterval(() => {
      setLockRemainingSeconds((seconds) => Math.max(0, seconds - 1));
    }, 1000);

    return () => window.clearInterval(countdown);
  }, [isLocked]);

  useEffect(() => {
    if (lockRemainingSeconds === 0 && errorMessage.startsWith('Temporary locked.')) {
      setErrorMessage('');
      window.localStorage.removeItem(LOGIN_LOCK_STORAGE_KEY);
    }
  }, [errorMessage, lockRemainingSeconds]);

  useEffect(() => {
    if (!errorMessage || isLocked) {
      return undefined;
    }

    const clearError = window.setTimeout(() => {
      setErrorMessage('');
    }, 2000);

    return () => window.clearTimeout(clearError);
  }, [errorMessage, isLocked]);

  const handleChange = (e) => {
    const { checked, name, type, value } = e.target;

    setFormData((prev) => ({
      ...prev,
      [name]: type === 'checkbox' ? checked : name === 'username' ? value.toLowerCase() : value,
    }));

    if (!isLocked && (name === 'username' || name === 'password')) {
      setErrorMessage('');
    }
  };

  const handleSubmit = async (e) => {
    e.preventDefault();

    if (isLocked) {
      return;
    }

    if (hasInlineErrors) {
      setErrorMessage('Please fix the highlighted fields before logging in.');
      return;
    }

    setLoading(true);
    setErrorMessage('');
    setShowForgotPassword(false);

    try {
      const response = await fetch(`${API_BASE_URL}/api/auth/login.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'include',
        body: JSON.stringify({
          username: formData.username.trim(),
          password: formData.password,
          rememberMe: formData.rememberMe,
        }),
      });

      const data = await response.json();
      setShowForgotPassword(Boolean(data.showForgotPassword));
      const lockSeconds = Number(data.lockRemainingSeconds || 0);
      setLockRemainingSeconds(lockSeconds);

      if (lockSeconds > 0) {
        window.localStorage.setItem(LOGIN_LOCK_STORAGE_KEY, String(Date.now() + lockSeconds * 1000));
      } else {
        window.localStorage.removeItem(LOGIN_LOCK_STORAGE_KEY);
      }

      if (!response.ok || !data.success) {
        const lockedMessage = data.lockRemainingSeconds
          ? `Temporary locked. Try again in ${data.lockRemainingSeconds}s.`
          : null;
        setErrorMessage(lockedMessage || data.message || 'Login failed');
        return;
      }

      login(data.user);

      if (data.user.role === 'admin') {
        navigate('/admin/dashboard', { replace: true });
      } else if (data.user.role === 'operator') {
        navigate('/operator/dashboard', { replace: true });
      } else {
        navigate('/user/dashboard', { replace: true });
      }
    } catch (error) {
      console.error(error);
      setErrorMessage('Server not reachable.');
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="login-page">
      <div className="login-shell">
        <button
          type="button"
          onClick={() => navigate('/')}
          className="login-homepage-icon-btn"
          aria-label="Go to homepage"
          title="Go to homepage"
        >
          <img className="login-homepage-icon-btn__logo" src={customLogo} alt="" aria-hidden="true" />
          <span className="login-homepage-icon-btn__back" aria-hidden="true">
            <ArrowLeft />
            <span>Go back</span>
          </span>
        </button>

        <main className={`login-panel${isLocked ? ' login-panel--locked' : ''}`} aria-labelledby="login-title">
          <div className="login-panel__intro">
            <h1 id="login-title" className="login-panel__heading">
              Login
            </h1>
            <p className="login-panel__sub">Use your assigned account to access the system.</p>
          </div>

          <form onSubmit={handleSubmit} className="login-form">
            {errorMessage && (
              <div className={`login-error-message${isLocked ? ' login-error-message--locked' : ''}`} role="alert">
                <AlertCircle />
                <span>{isLocked ? `Temporary locked. Try again in ${lockRemainingSeconds}s.` : errorMessage}</span>
              </div>
            )}

            <fieldset className="login-fieldset" disabled={loading || isLocked} aria-disabled={loading || isLocked}>
              <div className="login-field">
                <label className="login-label" htmlFor="login-username">
                  Username
                </label>
                <input
                  id="login-username"
                  name="username"
                  value={formData.username}
                  onChange={handleChange}
                  className={`login-input${usernameInlineError ? ' login-input--error' : ''}`}
                  placeholder="Enter username"
                  autoComplete="username"
                  aria-invalid={Boolean(usernameInlineError)}
                  aria-describedby={usernameInlineError ? 'login-username-error' : undefined}
                  required
                />
                {usernameInlineError && (
                  <span id="login-username-error" className="login-inline-error">
                    {usernameInlineError}
                  </span>
                )}
              </div>

              <div className="login-field">
                <label className="login-label" htmlFor="login-password">
                  Password
                </label>
                <div className="login-password-wrap">
                  <input
                    id="login-password"
                    name="password"
                    type={showPassword ? 'text' : 'password'}
                    value={formData.password}
                    onChange={handleChange}
                    className={`login-input${passwordInlineError ? ' login-input--error' : ''}`}
                    placeholder="Enter password"
                    autoComplete="current-password"
                    aria-invalid={Boolean(passwordInlineError)}
                    aria-describedby={passwordInlineError ? 'login-password-error' : undefined}
                    required
                  />
                  <button
                    type="button"
                    onClick={() => setShowPassword((visible) => !visible)}
                    className="login-password-toggle"
                    aria-label={showPassword ? 'Hide password' : 'Show password'}
                  >
                    {showPassword ? <EyeOff /> : <Eye />}
                  </button>
                </div>
                {passwordInlineError && (
                  <span id="login-password-error" className="login-inline-error">
                    {passwordInlineError}
                  </span>
                )}
              </div>
            </fieldset>

            <div className="login-options-row">
              <label className={`login-remember${isLocked ? ' login-remember--disabled' : ''}`} htmlFor="login-remember">
                <input
                  id="login-remember"
                  name="rememberMe"
                  type="checkbox"
                  checked={formData.rememberMe}
                  onChange={handleChange}
                  disabled={loading || isLocked}
                />
                <span>Remember me</span>
              </label>

              {showForgotPassword && (
                <a className="login-forgot-link" href="mailto:admin@gmail.com?subject=UiAttend Password Reset Request">
                  Forgot password?
                </a>
              )}
            </div>

            <button type="submit" className="login-submit" disabled={loading || isLocked}>
              {isLocked ? `Wait ${lockRemainingSeconds}s` : loading ? 'Logging in...' : 'Login'}
            </button>
          </form>

          <p className="login-footer-text">Need account access? Please contact the administration office.</p>
        </main>
      </div>
    </div>
  );
}

export default Login;
