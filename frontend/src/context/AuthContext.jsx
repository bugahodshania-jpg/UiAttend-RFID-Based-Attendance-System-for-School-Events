import { createContext, useContext, useEffect, useMemo, useState } from 'react';
import { API_BASE_URL } from '../config/api.js';

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null);
  const [authLoading, setAuthLoading] = useState(true);

  const hydrateAuthFromSession = async () => {
    try {
      const response = await fetch(`${API_BASE_URL}/api/auth/me.php`, {
        method: 'GET',
        credentials: 'include',
      });

      if (!response.ok) {
        setUser(null);
        return;
      }

      const data = await response.json();
      setUser(data?.success ? data.user : null);
    } catch (error) {
      setUser(null);
    } finally {
      setAuthLoading(false);
    }
  };

  useEffect(() => {
    hydrateAuthFromSession();
  }, [API_BASE_URL]);

  const value = useMemo(
    () => ({
      user,
      authLoading,
      isAuthenticated: Boolean(user),
      login: (userData) => setUser(userData),
      logout: async () => {
        try {
          await fetch(`${API_BASE_URL}/api/auth/logout.php`, {
            method: 'POST',
            credentials: 'include',
          });
        } catch (error) {
          // no-op: client state is still cleared below
        } finally {
          setUser(null);
        }
      },
      refreshUser: hydrateAuthFromSession,
    }),
    [user, authLoading, API_BASE_URL],
  );

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth() {
  const context = useContext(AuthContext);

  if (!context) {
    throw new Error('useAuth must be used within an AuthProvider');
  }

  return context;
}