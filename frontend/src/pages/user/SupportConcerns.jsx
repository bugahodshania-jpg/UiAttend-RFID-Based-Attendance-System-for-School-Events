import React, { useEffect, useMemo, useState } from 'react';
import { ChevronDown, Edit, FileQuestion, Headphones, Plus, Send, Trash2, Upload, X } from 'lucide-react';
import { API_BASE_URL } from '../../config/api.js';
import UserLayout from './UserLayout.jsx';
import { formatManilaDateTime, statusClass } from './userDashboardUtils.js';
import '../../styles/User_Dashboard/UserDashboard.css';

const categories = [
  'Lost RFID',
  'Damaged RFID',
  'RFID replacement request',
  'Attendance concerns',
  'Account concerns',
  'General reports/issues',
];

const filters = [
  { id: 'all', label: 'All' },
  { id: 'pending', label: 'Pending' },
  { id: 'replied', label: 'Replied' },
];
const TABLE_LIMIT = 6;

const initialForm = {
  category: 'Lost RFID',
  subject: '',
  message: '',
  attachment_name: '',
  attachment: null,
  event_ref: '',
};

function getTicketId(id) {
  return `#SC-${String(id || 0).padStart(5, '0')}`;
}

function getStatusLabel(status) {
  return status || 'Pending';
}

function normalizeStatus(status) {
  return String(getStatusLabel(status)).toLowerCase().replace(/\s+/g, '-');
}

export default function SupportConcerns() {
  const [reports, setReports] = useState([]);
  const [form, setForm] = useState(initialForm);
  const [notice, setNotice] = useState(null);
  const [submitting, setSubmitting] = useState(false);
  const [modalOpen, setModalOpen] = useState(false);
  const [activeFilter, setActiveFilter] = useState('all');
  const [editingConcern, setEditingConcern] = useState(null);
  const [events, setEvents] = useState([]);

  useEffect(() => {
    fetch(`${API_BASE_URL}/api/time_config.php`)
      .then((r) => r.json())
      .then((res) => {
        if (res.success) {
          const now = new Date().toISOString().split('T')[0];
          const active = (res.data || []).filter((c) => c.event && c.event_date && c.event_date <= now).sort((a, b) => b.event_date?.localeCompare(a.event_date)).slice(0, 15);
          setEvents(active);
        }
      })
      .catch(() => {});
  }, []);

  const loadReports = async () => {
    try {
      const response = await fetch(`${API_BASE_URL}/api/user/support_reports.php`, {
        credentials: 'include',
      });
      const result = await response.json();
      if (response.ok && result.success) {
        setReports(result.data || []);
      }
    } catch {
      setNotice({ type: 'error', message: 'Could not load submitted reports.' });
    }
  };

  useEffect(() => {
    loadReports();
  }, []);

  const filteredReports = useMemo(() => {
    if (activeFilter === 'all') return reports;
    return reports.filter((report) => normalizeStatus(report.status) === activeFilter);
  }, [activeFilter, reports]);
  const visibleReports = filteredReports.slice(0, TABLE_LIMIT);

  const updateField = (event) => {
    const { name, value } = event.target;
    setForm((current) => ({ ...current, [name]: value }));
  };

  const handleAttachment = (event) => {
    const file = event.target.files?.[0];
    setForm((current) => ({ ...current, attachment_name: file?.name || '', attachment: file || null }));
  };

  const closeModal = () => {
    if (submitting) return;
    setModalOpen(false);
    setEditingConcern(null);
    setForm(initialForm);
  };

  const openCreateModal = () => {
    setEditingConcern(null);
    setForm(initialForm);
    setModalOpen(true);
  };

  const openEditModal = (report) => {
    const cat = report.category || initialForm.category;
    const subject = report.subject || '';
    const eventRefMatch = cat === 'Attendance concerns' ? subject.match(/\[(.+?)\]$/) : null;
    setEditingConcern(report);
    setForm({
      category: cat,
      subject: eventRefMatch ? subject.slice(0, Math.max(0, subject.lastIndexOf('['))).trim() : subject,
      message: report.message || '',
      attachment_name: report.attachment_name || '',
      attachment: null,
      event_ref: eventRefMatch ? eventRefMatch[1] : '',
    });
    setModalOpen(true);
  };

  const deleteConcern = async (report) => {
    const confirmed = window.confirm(`Delete concern ${report.ticket_id || getTicketId(report.id)}?`);
    if (!confirmed) return;

    try {
      setNotice(null);
      const response = await fetch(`${API_BASE_URL}/api/user/support_reports.php`, {
        method: 'POST',
        credentials: 'include',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'delete', concern_id: report.id }),
      });
      const result = await response.json();
      if (!response.ok || !result.success) {
        throw new Error(result.message || 'Concern could not be deleted.');
      }
      setNotice({ type: 'success', message: 'Concern deleted.' });
      await loadReports();
    } catch (error) {
      setNotice({ type: 'error', message: error.message || 'Could not delete concern.' });
    }
  };

  const submitReport = async (event) => {
    event.preventDefault();
    if (!form.subject.trim() || !form.message.trim()) {
      setNotice({ type: 'error', message: 'Subject and message are required.' });
      return;
    }

    try {
      setSubmitting(true);
      setNotice(null);
      const body = new FormData();
      body.append('action', editingConcern ? 'update' : 'create');
      if (editingConcern) {
        body.append('concern_id', editingConcern.id);
      }
      const subjectText = form.category === 'Attendance concerns' && form.event_ref.trim()
        ? `${form.subject.trim()} [${form.event_ref.trim()}]`
        : form.subject.trim();
      body.append('category', form.category);
      body.append('subject', subjectText);
      body.append('message', form.message.trim());
      if (form.attachment) {
        body.append('attachment', form.attachment);
      }

      const response = await fetch(`${API_BASE_URL}/api/user/support_reports.php`, {
        method: 'POST',
        credentials: 'include',
        body,
      });
      const result = await response.json();
      if (!response.ok || !result.success) {
        throw new Error(result.message || 'Report could not be submitted.');
      }
      setNotice({ type: 'success', message: editingConcern ? 'Your concern has been updated.' : 'Your concern has been submitted to the admin.' });
      setForm(initialForm);
      setEditingConcern(null);
      setModalOpen(false);
      await loadReports();
    } catch (error) {
      setNotice({ type: 'error', message: error.message || 'Could not submit report.' });
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <UserLayout
      title="Support & Concerns"
      subtitle="Submit and track your concerns related to attendance."
      showWelcomeStrip={false}
    >
      {notice && (
        <div className={`user-alert user-alert--${notice.type} user-alert--dismissible`}>
          <span>{notice.message}</span>
          <button type="button" className="user-alert-close" onClick={() => setNotice(null)} aria-label="Dismiss">
            <X size={16} />
          </button>
        </div>
      )}

      <section className="support-page-grid">
        <article className="support-table-card">
          <div className="support-card-head">
            <div>
              <h2>My Concerns</h2>
              <p>Admin replies appear in the reply column.</p>
            </div>
            <button type="button" className="user-primary-btn support-new-btn" onClick={openCreateModal}>
              <Plus size={16} />
              New Concern
            </button>
          </div>

          <div className="support-filter-tabs" role="tablist" aria-label="Concern status filters">
            {filters.map((filter) => (
              <button
                type="button"
                key={filter.id}
                className={activeFilter === filter.id ? 'is-active' : ''}
                onClick={() => setActiveFilter(filter.id)}
              >
                {filter.label}
              </button>
            ))}
          </div>

          <div className="support-table-wrap">
            {filteredReports.length ? (
              <table className="support-table">
                <thead>
                  <tr>
                    <th>Ticket ID</th>
                    <th>Concern</th>
                    <th>Category</th>
                    <th>Status</th>
                    <th>Reply</th>
                    <th>Date Submitted</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody>
                  {visibleReports.map((report) => (
                    <tr key={report.id}>
                      <td>{report.ticket_id || getTicketId(report.id)}</td>
                      <td>
                        <div className="support-concern-cell">
                          <strong>{report.subject}</strong>
                          <span>{report.message}</span>
                          {report.attachment_name && report.attachment_path ? (
                            <a
                              href={`${API_BASE_URL}/${report.attachment_path}`}
                              target="_blank"
                              rel="noreferrer"
                              className="support-attachment-link"
                            >
                              View attachment
                            </a>
                          ) : report.attachment_name ? (
                            <small>{report.attachment_name}</small>
                          ) : null}
                        </div>
                      </td>
                      <td>{report.category}</td>
                      <td>
                        <span className={`user-status-badge is-${statusClass(getStatusLabel(report.status))}`}>
                          {getStatusLabel(report.status)}
                        </span>
                      </td>
                      <td>
                        <div className={`support-reply-cell${report.reply ? '' : ' is-pending'}`}>
                          {report.reply ? (
                            <>
                              <strong>Admin Response</strong>
                              <span>{report.reply}</span>
                              {report.reply_history && report.reply_history.length > 0 && (
                                <details className="support-reply-history">
                                  <summary>Previous replies ({report.reply_history.length})</summary>
                                  {report.reply_history.map((entry, idx) => (
                                    <div key={idx} className="support-reply-history-item">
                                      <small>{new Date(entry.changed_at).toLocaleString()}</small>
                                      <p>{entry.old_reply}</p>
                                    </div>
                                  ))}
                                </details>
                              )}
                            </>
                          ) : (
                            'Pending'
                          )}
                        </div>
                      </td>
                      <td>{formatManilaDateTime(report.submitted_at)}</td>
                      <td>
                        <div className="support-row-actions">
                          <button
                            type="button"
                            onClick={() => openEditModal(report)}
                            disabled={report.status === 'Replied'}
                            title={report.status === 'Replied' ? 'Replied concerns cannot be edited' : 'Edit concern'}
                            aria-label="Edit concern"
                          >
                            <Edit size={15} />
                          </button>
                          <button
                            type="button"
                            onClick={() => deleteConcern(report)}
                            title="Delete concern"
                            aria-label="Delete concern"
                          >
                            <Trash2 size={15} />
                          </button>
                        </div>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            ) : (
              <div className="support-empty-table">
                <Headphones size={28} />
                <strong>No concerns found</strong>
                <p>Your submitted concerns will appear here.</p>
              </div>
            )}
          </div>

          <div className="support-table-foot">
            Showing {filteredReports.length ? 1 : 0} to {visibleReports.length} of {filteredReports.length} record{filteredReports.length === 1 ? '' : 's'}
          </div>
        </article>

        <aside className="support-help-card">
          <div>
            <h2>Need Help?</h2>
            <p>Check our FAQ or contact our support team.</p>
          </div>
          <button type="button" className="user-secondary-btn" onClick={() => window.open('/faq', '_blank')}>
            <FileQuestion size={16} />
            View FAQ
          </button>
          <div className="support-faq-preview" aria-hidden="true">
            <Headphones size={54} />
            <span />
            <i />
          </div>
        </aside>
      </section>

      {modalOpen && (
        <div className="support-modal" role="dialog" aria-modal="true" aria-labelledby="support-modal-title">
          <button type="button" className="support-modal-backdrop" onClick={closeModal} aria-label="Close concern form" />
          <form className="support-modal-card" onSubmit={submitReport}>
            <div className="support-modal-head">
              <div>
                <h2 id="support-modal-title">{editingConcern ? 'Edit Concern' : 'Submit a New Concern'}</h2>
                <p>{editingConcern ? 'Update the concern details before an admin replies.' : 'Describe the issue clearly so the admin can review it faster.'}</p>
              </div>
              <button type="button" onClick={closeModal} aria-label="Close concern form" disabled={submitting}>
                <X size={18} />
              </button>
            </div>

            <label>
              <span>Category</span>
              <div className="select-arrow-wrap">
                <select name="category" value={form.category} onChange={(e) => { updateField(e); if (e.target.value !== 'Attendance concerns') setForm((p) => ({ ...p, event_ref: '' })); }}>
                  {categories.map((category) => (
                    <option key={category} value={category}>
                      {category}
                    </option>
                  ))}
                </select>
                <ChevronDown size={16} />
              </div>
            </label>

            {form.category === 'Attendance concerns' && (
              <label>
                <span>Select Event</span>
                <div className="select-arrow-wrap">
                  <select name="event_ref" value={form.event_ref} onChange={(e) => {
                    const val = e.target.value;
                    setForm((p) => ({ ...p, event_ref: val }));
                  }}>
                    <option value="">-- Select an event --</option>
                    {events.map((ev, i) => (
                      <option key={i} value={`${ev.event} (${ev.event_date})`}>
                        {ev.event} — {ev.event_date} ({ev.organization_office || 'No org'})
                      </option>
                    ))}
                  </select>
                  <ChevronDown size={16} />
                </div>
                <small>Choose the event this attendance concern is related to.</small>
              </label>
            )}

            <label>
              <span>Concern</span>
              <input name="subject" value={form.subject} onChange={updateField} placeholder="Short concern title" />
            </label>

            <label>
              <span>Concern Details</span>
              <textarea
                name="message"
                value={form.message}
                onChange={updateField}
                rows={6}
                maxLength={500}
                placeholder="Describe your concern in detail..."
              />
              <small>{form.message.length}/500</small>
            </label>

            <label className="support-upload-control">
              <span>Attachment (Optional)</span>
              <div>
                <Upload size={16} />
                <strong>{form.attachment_name || 'Upload file'}</strong>
                <em>JPG, PNG, PDF up to 5MB</em>
              </div>
              <input type="file" onChange={handleAttachment} />
            </label>

            <button type="submit" className="user-primary-btn" disabled={submitting}>
              <Send size={16} />
              {submitting ? 'Saving...' : editingConcern ? 'Save Changes' : 'Submit Concern'}
            </button>
          </form>
        </div>
      )}
    </UserLayout>
  );
}
