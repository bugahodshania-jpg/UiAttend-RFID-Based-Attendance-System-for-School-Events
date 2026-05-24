import React, { useEffect, useMemo, useState } from 'react';
import { ChevronDown, Edit, Headphones, Plus, Send, Trash2, Upload, X, AlertCircle, CheckCircle, MessageSquareText, RefreshCw, Building2 } from 'lucide-react';
import OperatorSidebar from '../../components/OperatorSidebar';
import Header from '../../components/Navbar';
import { API_BASE_URL } from '../../config/api.js';
import { useAuth } from '../../context/AuthContext.jsx';
import usePersistedSidebar from '../../hooks/usePersistedSidebar.js';
import '../../styles/Admin_Dashboard/AdminDashboard.css';

const categories = ['RFID Issue', 'Attendance Concern', 'Account Problem', 'Schedule Issue', 'General Report'];

const filters = [
  { id: 'all', label: 'All' },
  { id: 'pending', label: 'Pending' },
  { id: 'replied', label: 'Replied' },
];

const initialForm = { category: 'RFID Issue', subject: '', message: '', attachment: null, attachment_name: '' };

function formatDateTime(value) {
  if (!value) return '-';
  const d = new Date(String(value).includes('T') ? value : String(value).replace(' ', 'T'));
  if (isNaN(d.getTime())) return String(value);
  return d.toLocaleString('en-PH', { timeZone: 'Asia/Manila', year: 'numeric', month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit', hour12: true });
}

function statusClass(value) {
  return String(value || 'pending').toLowerCase().replace(/\s+/g, '-');
}

export default function OperatorConcerns() {
  const { sidebarOpen, toggleSidebar } = usePersistedSidebar();
  const { user } = useAuth();
  const operator = user?.operator || {};
  const organization = operator.organization || '';
  const [concerns, setConcerns] = useState([]);
  const [loading, setLoading] = useState(true);
  const [notice, setNotice] = useState(null);
  const [modalOpen, setModalOpen] = useState(false);
  const [form, setForm] = useState(initialForm);
  const [submitting, setSubmitting] = useState(false);
  const [editingConcern, setEditingConcern] = useState(null);
  const [activeFilter, setActiveFilter] = useState('all');

  const loadConcerns = async () => {
    try { setLoading(true);
      const res = await fetch(`${API_BASE_URL}/api/operator/concerns.php`, { credentials: 'include' });
      const result = await res.json();
      if (result.success) setConcerns(result.data || []);
    } catch { setNotice({ type: 'error', message: 'Could not load concerns.' }); } finally { setLoading(false); }
  };

  useEffect(() => { loadConcerns(); }, []);

  const filtered = useMemo(() => {
    if (activeFilter === 'all') return concerns;
    return concerns.filter((c) => statusClass(c.status) === activeFilter);
  }, [activeFilter, concerns]);

  const openCreate = () => { setEditingConcern(null); setForm(initialForm); setModalOpen(true); };

  const openEdit = (concern) => {
    setEditingConcern(concern);
    setForm({ category: concern.category, subject: concern.subject, message: concern.message, attachment: null, attachment_name: concern.attachment_name || '' });
    setModalOpen(true);
  };

  const closeModal = () => { if (!submitting) { setModalOpen(false); setEditingConcern(null); setForm(initialForm); } };

  const deleteConcern = async (concern) => {
    if (!confirm(`Delete concern ${concern.ticket_id}?`)) return;
    try {
      const fd = new FormData(); fd.append('action', 'delete'); fd.append('concern_id', concern.id);
      const res = await fetch(`${API_BASE_URL}/api/operator/concerns.php`, { method: 'POST', credentials: 'include', body: fd });
      const result = await res.json();
      if (result.success) { setNotice({ type: 'success', message: 'Concern deleted.' }); loadConcerns(); }
      else throw new Error(result.message);
    } catch (e) { setNotice({ type: 'error', message: e.message || 'Could not delete.' }); }
  };

  const submitForm = async (e) => {
    e.preventDefault();
    if (!form.subject.trim() || !form.message.trim()) { setNotice({ type: 'error', message: 'Subject and message are required.' }); return; }
    try {
      setSubmitting(true); setNotice(null);
      const fd = new FormData();
      fd.append('action', editingConcern ? 'update' : 'create');
      if (editingConcern) fd.append('concern_id', editingConcern.id);
      fd.append('category', form.category);
      fd.append('subject', form.subject.trim());
      fd.append('message', form.message.trim());
      if (form.attachment) fd.append('attachment', form.attachment);
      const res = await fetch(`${API_BASE_URL}/api/operator/concerns.php`, { method: 'POST', credentials: 'include', body: fd });
      const result = await res.json();
      if (!result.success) throw new Error(result.message);
      setNotice({ type: 'success', message: editingConcern ? 'Concern updated.' : 'Concern submitted.' });
      closeModal(); loadConcerns();
    } catch (e) { setNotice({ type: 'error', message: e.message || 'Could not submit.' }); } finally { setSubmitting(false); }
  };

  return (
    <div className="admin-dashboard admin-list-page operator-concerns-page">
      <OperatorSidebar isOpen={sidebarOpen} toggleSidebar={toggleSidebar} />
      <div className={`main-content-wrapper ${!sidebarOpen ? 'sidebar-closed' : ''}`}>
        <Header toggleSidebar={toggleSidebar} />
        <main className="main-content admin-list-main">
          <header className="admin-list-header">
            <div>
              <h1 className="dashboard-title">Support & Concerns</h1>
              <p className="dashboard-subtitle">Submit and track your concerns to the administration.</p>
            </div>
            <button type="button" className="admin-secondary-action" onClick={loadConcerns} disabled={loading}><RefreshCw size={17} /> Refresh</button>
          </header>

          {notice && (
            <div className={`notification ${notice.type} notification--dismissible`}>
              {notice.type === 'success' ? <CheckCircle /> : <AlertCircle />}<span>{notice.message}</span>
              <button type="button" onClick={() => setNotice(null)}><X size={16} /></button>
            </div>
          )}

          <section className="admin-list-card">
            <div className="admin-list-toolbar">
              <div>
                <h2>My Concerns</h2>
                <p>{filtered.length} result{filtered.length === 1 ? '' : 's'} found</p>
              </div>
              <div style={{ display: 'flex', gap: '0.5rem', alignItems: 'center' }}>
                <div className="admin-list-toolbar-actions" style={{ display: 'flex', gap: '0.25rem', background: '#f3f4f6', borderRadius: '0.375rem', padding: '0.125rem' }}>
                  {filters.map((f) => (
                    <button key={f.id} type="button" className={`admin-secondary-action ${activeFilter === f.id ? 'admin-secondary-action--active' : ''}`} style={{ fontSize: '0.8rem', padding: '0.3rem 0.6rem' }} onClick={() => setActiveFilter(f.id)}>{f.label}</button>
                  ))}
                </div>
                <button type="button" className="admin-primary-action" onClick={openCreate}><Plus size={17} /> New Concern</button>
              </div>
            </div>
            <div className="admin-table-wrap">
              {loading ? <div className="loading-state"><p>Loading concerns...</p></div>
              : filtered.length ? (
                <table className="admin-data-table admin-data-table--concerns operator-concerns-table">
                  <thead><tr><th>Ticket</th><th>Organization</th><th>Concern</th><th>Category</th><th>Status</th><th>Reply</th><th>Submitted</th><th>Action</th></tr></thead>
                  <tbody>
                    {filtered.map((c) => (
                      <tr key={c.id}>
                        <td>{c.ticket_id}</td>
                        <td><span className="status-badge present" style={{ fontSize: '0.75rem' }}>{c.organization || '-'}</span></td>
                        <td><div className="admin-person-cell"><strong>{c.subject}</strong><small>{c.message}</small>{c.attachment_name && c.attachment_path ? <a href={`${API_BASE_URL}/${c.attachment_path}`} target="_blank" rel="noreferrer" style={{ fontSize: '0.75rem', color: '#2563eb', marginTop: '0.25rem', display: 'inline-block' }}>View attachment</a> : c.attachment_name ? <small style={{ display: 'block', marginTop: '0.25rem', color: '#6b7280' }}>{c.attachment_name}</small> : null}</div></td>
                        <td>{c.category}</td>
                        <td><span className={`status-badge ${statusClass(c.status)}`}>{c.status || 'Pending'}</span></td>
                        <td><div className="concern-reply-box">{c.reply ? <div className="concern-reply-text"><p>{c.reply}</p>{c.reply_history && c.reply_history.length > 0 && <details style={{ marginTop: '0.5rem', fontSize: '0.8rem' }}><summary style={{ cursor: 'pointer', color: '#6b7280' }}>Previous replies ({c.reply_history.length})</summary>{c.reply_history.map((h, i) => <div key={i} style={{ padding: '0.25rem 0', borderBottom: '1px solid #f3f4f6' }}><small style={{ color: '#9ca3af' }}>{new Date(h.changed_at).toLocaleString()}</small><p style={{ margin: '0.125rem 0' }}>{h.old_reply}</p></div>)}</details>}</div> : <span style={{ color: '#9ca3af' }}>Pending</span>}</div></td>
                        <td>{formatDateTime(c.created_at)}</td>
                        <td><div style={{ display: 'flex', gap: '0.25rem' }}>
                          <button type="button" className="admin-icon-btn" title="Edit" onClick={() => openEdit(c)} disabled={c.status === 'Replied'}><Edit size={15} /></button>
                          <button type="button" className="admin-icon-btn admin-icon-btn--muted" title="Delete" onClick={() => deleteConcern(c)}><Trash2 size={15} /></button>
                        </div></td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              ) : (
                <div className="no-records"><MessageSquareText /><p>No concerns found.</p></div>
              )}
            </div>
          </section>
        </main>
      </div>

      {modalOpen && (
        <div className="settings-profile-modal" role="dialog" aria-modal="true">
          <button type="button" className="settings-profile-modal-backdrop" onClick={closeModal} aria-label="Close" />
          <form className="settings-profile-modal-card" onSubmit={submitForm}>
            <div className="settings-profile-modal-head">
              <div className="settings-profile-modal-title"><div className="settings-profile-modal-avatar"><Headphones size={20} /></div>
                <div><h2>{editingConcern ? 'Edit Concern' : 'New Concern'}</h2><p>{editingConcern ? 'Update before an admin replies.' : 'Describe your issue clearly.'}</p></div>
              </div>
              <button type="button" className="settings-profile-modal-close" onClick={closeModal} disabled={submitting} aria-label="Close"><X size={18} /></button>
            </div>
            <div className="concern-form-body">
              <div className="concern-org-badge">
                <Building2 size={16} />
                <span>Organization: <strong>{organization}</strong></span>
              </div>
              <label className="concern-form-field">
                <span>Category</span>
                <div className="select-arrow-wrap">
                  <select name="category" value={form.category} onChange={(e) => setForm((p) => ({ ...p, category: e.target.value }))}>
                    {categories.map((cat) => <option key={cat} value={cat}>{cat}</option>)}
                  </select>
                  <ChevronDown size={16} />
                </div>
              </label>
              <label className="concern-form-field">
                <span>Subject</span>
                <input name="subject" value={form.subject} onChange={(e) => setForm((p) => ({ ...p, subject: e.target.value }))} placeholder="Short concern title" />
              </label>
              <label className="concern-form-field">
                <span>Message</span>
                <textarea name="message" value={form.message} onChange={(e) => setForm((p) => ({ ...p, message: e.target.value }))} rows={4} maxLength={500} placeholder="Describe your concern in detail..." />
                <span className="concern-form-counter">{form.message.length}/500</span>
              </label>
              <label className="concern-form-attach">
                <Upload size={16} />
                <strong>{form.attachment_name || 'Upload attachment'}</strong>
                <em>(optional)</em>
                <input type="file" onChange={(e) => { const f = e.target.files?.[0]; setForm((p) => ({ ...p, attachment_name: f?.name || '', attachment: f || null })); }} />
              </label>
              {editingConcern?.attachment_path && editingConcern?.attachment_name && (
                <a href={`${API_BASE_URL}/${editingConcern.attachment_path}`} target="_blank" rel="noreferrer" style={{ fontSize: '0.82rem', color: '#2563eb', textDecoration: 'none', display: 'flex', alignItems: 'center', gap: '0.35rem', marginTop: '-0.5rem' }}>
                  View current attachment
                </a>
              )}
            </div>
            <div className="student-edit-modal-footer">
              <button type="button" className="btn-secondary" onClick={closeModal} disabled={submitting}>Cancel</button>
              <button type="submit" className="settings-profile-save" disabled={submitting}><Send size={16} /> {submitting ? 'Saving...' : editingConcern ? 'Save Changes' : 'Submit Concern'}</button>
            </div>
          </form>
        </div>
      )}
    </div>
  );
}
