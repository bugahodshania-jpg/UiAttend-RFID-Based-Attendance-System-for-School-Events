export const emptyValue = '-';

export function formatTime12(value) {
  if (!value) return emptyValue;
  const match = String(value).match(/^(\d{1,2}):(\d{2})/);
  if (!match) return String(value);
  let hour = Number.parseInt(match[1], 10);
  const minute = match[2];
  const period = hour >= 12 ? 'PM' : 'AM';
  hour %= 12;
  if (hour === 0) hour = 12;
  return `${hour}:${minute} ${period}`;
}

export function formatManilaDateTime(value) {
  if (!value) return emptyValue;
  const normalized = String(value).includes('T') ? value : String(value).replace(' ', 'T');
  const date = new Date(normalized);
  if (Number.isNaN(date.getTime())) return String(value);
  return date.toLocaleString('en-PH', {
    timeZone: 'Asia/Manila',
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: 'numeric',
    minute: '2-digit',
    hour12: true,
  });
}

export function formatDate(value) {
  if (!value) return emptyValue;
  const date = new Date(`${value}T00:00:00`);
  if (Number.isNaN(date.getTime())) return String(value);
  return date.toLocaleDateString('en-PH', {
    timeZone: 'Asia/Manila',
    year: 'numeric',
    month: 'short',
    day: 'numeric',
  });
}

export function statusClass(value) {
  return String(value || 'none').toLowerCase().replace(/\s+/g, '-');
}

export function fullStudentName(student = {}) {
  return [student.first_name, student.middle_name, student.surname, student.name_ext].filter(Boolean).join(' ') || 'Student';
}

export function getYearSection(student = {}) {
  return student.year_level && student.section ? `${student.year_level} - ${student.section}` : emptyValue;
}
