import { useCallback, useState } from 'react';

const SIDEBAR_STORAGE_KEY = 'uiattend.admin.sidebarOpen';

export default function usePersistedSidebar(defaultOpen = true) {
  const [sidebarOpen, setSidebarOpenState] = useState(() => {
    try {
      const stored = window.localStorage.getItem(SIDEBAR_STORAGE_KEY);
      if (stored === null) return defaultOpen;
      return stored === 'true';
    } catch {
      return defaultOpen;
    }
  });

  const setSidebarOpen = useCallback((value) => {
    setSidebarOpenState((previous) => {
      const next = typeof value === 'function' ? value(previous) : Boolean(value);
      try {
        window.localStorage.setItem(SIDEBAR_STORAGE_KEY, String(next));
      } catch {
        // Ignore storage failures; the current page state still updates.
      }
      return next;
    });
  }, []);

  const toggleSidebar = useCallback(() => {
    setSidebarOpen((previous) => !previous);
  }, [setSidebarOpen]);

  return { sidebarOpen, setSidebarOpen, toggleSidebar };
}
