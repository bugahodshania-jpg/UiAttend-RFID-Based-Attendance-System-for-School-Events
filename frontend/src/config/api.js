/**
 * PHP backend base URL.
 * Development (npm run dev): same-origin proxy via vite.config.js so PHP session cookies persist on reload.
 * Production build: set VITE_API_BASE_URL (e.g. http://localhost/UiAttend-rfid-attendance-system/backend).
 */
const prodUrl =
  import.meta.env.VITE_API_BASE_URL || 'http://localhost/UiAttend-rfid-attendance-system/backend';

const devUrl =
  typeof window !== 'undefined'
    ? `${window.location.origin}/UiAttend-rfid-attendance-system/backend`
    : prodUrl;

export const API_BASE_URL = (import.meta.env.PROD ? prodUrl : devUrl).replace(/\/$/, '');
