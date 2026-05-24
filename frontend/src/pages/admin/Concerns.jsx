import React, { useCallback, useEffect, useMemo, useState } from 'react';
import {
  AlertCircle,
  CheckCircle,
  Eye,
  EyeOff,
  MessageSquareText,
  RefreshCw,
  Search,
  Send,
  X,
  Building2,
} from 'lucide-react';
import Sidebar from '../../components/Sidebar';
import Header from '../../components/Navbar';
import { API_BASE_URL } from '../../config/api.js';
import usePersistedSidebar from '../../hooks/usePersistedSidebar.js';
import '../../styles/Admin_Dashboard/AdminDashboard.css';

const emptyValue = '-';
const TABLE_LIMIT = 6;

function formatDateTime(value) {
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

function statusClass(value) {
  return String(value || 'pending').toLowerCase().replace(/\s+/g, '-');
}

export default function Concerns() {
  const { sidebarOpen, toggleSidebar } = usePersistedSidebar();
  const [activeTab, setActiveTab] = useState('students');
  const [concerns, setConcerns] = useState([]);
  const [operatorConcerns, setOperatorConcerns] = useState([]);
  const [replyDrafts, setReplyDrafts] = useState({});
  const [opReplyDrafts, setOpReplyDrafts] = useState({});
  const [savingId, setSavingId] = useState(null);
  const [loading, setLoading] = useState(true);
  const [notice, setNotice] = useState(null);
  const [searchTerm, setSearchTerm] = useState('');
  const [editingReplyId, setEditingReplyId] = useState(null);
  const [showHidden, setShowHidden] = useState(false);

  const loadConcerns = useCallback(async (showHiddenConcerns = false) => {
    try {
      setLoading(true);
      setNotice(null);
      const url = showHiddenConcerns
        ? `${API_BASE_URL}/api/admin/concerns.php?show_hidden=1`
        : `${API_BASE_URL}/api/admin/concerns.php`;
      const response = await fetch(url, { credentials: 'include' });
      const result = await response.json();
      if (!response.ok || !result.success) {
        throw new Error(result.message || 'Could not load concerns.');
      }
      const rows = result.data || [];
      setConcerns(rows);
      setReplyDrafts((current) => {
        const next = {};
        rows.forEach((concern) => { next[concern.id] = current[concern.id] ?? concern.reply ?? ''; });
        return next;
      });
    } catch (error) {
      setNotice({ type: 'error', message: error.message || 'Could not load concerns.' });
    } finally {
      setLoading(false);
    }
  }, []);

  const loadOperatorConcerns = useCallback(async (showHiddenConcerns = false) => {
    try {
      const url = showHiddenConcerns
        ? `${API_BASE_URL}/api/admin/operator_concerns.php?show_hidden=1`
        : `${API_BASE_URL}/api/admin/operator_concerns.php`;
      const response = await fetch(url, { credentials: 'include' });
      const result = await response.json();
      if (result.success) {
        const rows = result.data || [];
        setOperatorConcerns(rows);
        setOpReplyDrafts((current) => {
          const next = {};
          rows.forEach((c) => { next[c.id] = current[c.id] ?? c.reply ?? ''; });
          return next;
        });
      }
    } catch (e) { console.error(e); }
  }, []);

  useEffect(() => {
    loadConcerns(showHidden);
    loadOperatorConcerns(showHidden);
  }, [loadConcerns, loadOperatorConcerns, showHidden]);

  const filteredConcerns = useMemo(() => {
    const q = searchTerm.trim().toLowerCase();
    if (!q) return concerns;
    return concerns.filter((concern) => [
      concern.ticket_id,
      concern.student_name,
      concern.school_id,
      concern.category,
      concern.subject,
      concern.message,
      concern.status,
    ].some((value) => String(value || '').toLowerCase().includes(q)));
  }, [concerns, searchTerm]);

  const pendingCount = concerns.filter((concern) => concern.status === 'Pending').length;
  const repliedCount = concerns.filter((concern) => concern.status === 'Replied').length;
  const visibleConcerns = filteredConcerns.slice(0, TABLE_LIMIT);

  const updateDraft = (id, value) => {
    setReplyDrafts((current) => ({ ...current, [id]: value }));
  };

  const submitReply = async (concern) => {
    const reply = String(replyDrafts[concern.id] || '').trim();
    if (!reply) {
      setNotice({ type: 'error', message: 'Reply cannot be empty.' });
      return;
    }

    try {
      setSavingId(concern.id);
      setNotice(null);
      const response = await fetch(`${API_BASE_URL}/api/admin/concerns.php`, {
        method: 'POST',
        credentials: 'include',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ concern_id: concern.id, reply }),
      });
      const result = await response.json();
      if (!response.ok || !result.success) {
        throw new Error(result.message || 'Could not save reply.');
      }

      setConcerns((current) => current.map((item) => (
        item.id === concern.id
          ? { ...item, reply, status: 'Replied', replied_at: result.data?.replied_at || item.replied_at }
          : item
      )));
      setEditingReplyId(null);
      setNotice({ type: 'success', message: 'Reply saved and shown in the concern row.' });
    } catch (error) {
      setNotice({ type: 'error', message: error.message || 'Could not save reply.' });
    } finally {
      setSavingId(null);
    }
  };

  const hideConcern = async (concern) => {
    if (concern.status !== 'Replied') return;
    const confirmed = window.confirm(`Hide replied concern ${concern.ticket_id}?`);
    if (!confirmed) return;

    try {
      setSavingId(concern.id);
      setNotice(null);
      const response = await fetch(`${API_BASE_URL}/api/admin/concerns.php`, {
        method: 'POST',
        credentials: 'include',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'hide', concern_id: concern.id }),
      });
      const result = await response.json();
      if (!response.ok || !result.success) {
        throw new Error(result.message || 'Could not hide concern.');
      }
      setNotice({ type: 'success', message: 'Replied concern hidden.' });
      loadConcerns(showHidden);
    } catch (error) {
      setNotice({ type: 'error', message: error.message || 'Could not hide concern.' });
    } finally {
      setSavingId(null);
    }
  };

  const unhideConcern = async (concern) => {
    const confirmed = window.confirm(`Unhide concern ${concern.ticket_id}?`);
    if (!confirmed) return;

    try {
      setSavingId(concern.id);
      setNotice(null);
      const response = await fetch(`${API_BASE_URL}/api/admin/concerns.php`, {
        method: 'POST',
        credentials: 'include',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'unhide', concern_id: concern.id }),
      });
      const result = await response.json();
      if (!response.ok || !result.success) {
        throw new Error(result.message || 'Could not unhide concern.');
      }
      setNotice({ type: 'success', message: 'Concern restored to active.' });
      loadConcerns(showHidden);
    } catch (error) {
      setNotice({ type: 'error', message: error.message || 'Could not unhide concern.' });
    } finally {
      setSavingId(null);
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
              <h1 className="dashboard-title">Concerns</h1>
              <p className="dashboard-subtitle">Review and reply to submitted concerns.</p>
            </div>
            <button type="button" className="admin-secondary-action" onClick={() => { loadConcerns(showHidden); loadOperatorConcerns(showHidden); }} disabled={loading}>
              <RefreshCw size={17} /> Refresh
            </button>
          </header>

          <div className="admin-tabs" style={{ display: 'flex', gap: '0', marginBottom: '1rem', borderBottom: '2px solid #e5e7eb' }}>
            <button type="button" className={`admin-tab ${activeTab === 'students' ? 'is-active' : ''}`} onClick={() => setActiveTab('students')}
              style={{ padding: '0.625rem 1.25rem', fontWeight: 600, fontSize: '0.875rem', border: 'none', background: 'none', cursor: 'pointer', color: activeTab === 'students' ? '#2563eb' : '#6b7280', borderBottom: activeTab === 'students' ? '2px solid #2563eb' : '2px solid transparent', marginBottom: '-2px' }}>
              Student Concerns ({concerns.length})
            </button>
            <button type="button" className={`admin-tab ${activeTab === 'operators' ? 'is-active' : ''}`} onClick={() => setActiveTab('operators')}
              style={{ padding: '0.625rem 1.25rem', fontWeight: 600, fontSize: '0.875rem', border: 'none', background: 'none', cursor: 'pointer', color: activeTab === 'operators' ? '#2563eb' : '#6b7280', borderBottom: activeTab === 'operators' ? '2px solid #2563eb' : '2px solid transparent', marginBottom: '-2px' }}>
              Operator Concerns ({operatorConcerns.length})
            </button>
          </div>

          <section className="admin-summary-grid" aria-label="Combined concern summary">
            <div className="admin-summary-tile"><span className="admin-summary-icon admin-summary-icon--blue"><MessageSquareText size={18} /></span><div><p>Total Concerns</p><strong>{concerns.length + operatorConcerns.length}</strong></div></div>
            <div className="admin-summary-tile"><span className="admin-summary-icon admin-summary-icon--female"><AlertCircle size={18} /></span><div><p>Pending</p><strong>{concerns.filter((c) => c.status === 'Pending').length + operatorConcerns.filter((c) => c.status === 'Pending').length}</strong></div></div>
            <div className="admin-summary-tile"><span className="admin-summary-icon admin-summary-icon--male"><CheckCircle size={18} /></span><div><p>Replied</p><strong>{concerns.filter((c) => c.status === 'Replied').length + operatorConcerns.filter((c) => c.status === 'Replied').length}</strong></div></div>
          </section>

          {notice && (
            <div className={`notification ${notice.type} notification--dismissible`}>
              {notice.type === 'success' ? <CheckCircle /> : <AlertCircle />}
              <span>{notice.message}</span>
              <button type="button" onClick={() => setNotice(null)} aria-label="Dismiss notification">
                <X size={16} />
              </button>
            </div>
          )}

          {activeTab === 'students' && (
          <>
          <section className="admin-list-card concerns-card">
            <div className="admin-list-toolbar">
              <div><h2>Student Concerns</h2><p>{filteredConcerns.length} result{filteredConcerns.length === 1 ? '' : 's'} found</p></div>
              <div className="admin-list-toolbar-actions">
                <button type="button" className={`admin-secondary-action ${showHidden ? 'admin-secondary-action--active' : ''}`} onClick={() => setShowHidden((prev) => !prev)}>
                  {showHidden ? <Eye size={16} /> : <EyeOff size={16} />} {showHidden ? 'View Active' : 'View Hidden'}
                </button>
                <div className="admin-search-control">
                  <Search size={17} />
                  <input type="text" placeholder="Search ticket, student, category, or message" value={searchTerm} onChange={(event) => setSearchTerm(event.target.value)} />
                  {searchTerm && <button type="button" onClick={() => setSearchTerm('')} aria-label="Clear search"><X size={15} /></button>}
                </div>
              </div>
            </div>
            <div className="admin-table-wrap concerns-table-wrap">
              {loading ? <div className="loading-state"><p>Loading concerns...</p></div>
              : filteredConcerns.length ? (
                <table className="admin-data-table admin-data-table--concerns">
                  <thead><tr><th className="concern-ticket-col">Ticket</th><th>Student</th><th>Concern</th><th>Message</th><th>Reply</th><th>Status</th><th>Submitted</th><th>Action</th></tr></thead>
                  <tbody>
                    {visibleConcerns.map((concern) => (
                      <tr key={concern.id}>
                        <td className="concern-ticket-col">{concern.ticket_id}</td>
                        <td><div className="admin-person-cell"><span>{concern.student_name || emptyValue}</span><small>{concern.school_id || emptyValue}{concern.program ? ` \u00B7 ${concern.program}` : ''}</small></div></td>
                        <td><div className="concern-topic-cell"><strong>{concern.subject}</strong><small>{concern.category}</small></div></td>
                        <td><p className="concern-message">{concern.message}</p>{concern.attachment_name && concern.attachment_path && <a href={`${API_BASE_URL}/${concern.attachment_path}`} target="_blank" rel="noreferrer" className="concern-attachment-link">View attachment</a>}</td>
                        <td><div className="concern-reply-box">{concern.reply && editingReplyId !== concern.id ? (
                          <div className="concern-reply-text"><p>{concern.reply}</p>{concern.reply_history && concern.reply_history.length > 0 && <details style={{ marginTop: '0.5rem', fontSize: '0.8rem' }}><summary style={{ cursor: 'pointer', color: '#6b7280' }}>Previous replies ({concern.reply_history.length})</summary>{concern.reply_history.map((h, i) => <div key={i} style={{ padding: '0.25rem 0', borderBottom: '1px solid #f3f4f6' }}><small style={{ color: '#9ca3af' }}>{formatDateTime(h.changed_at)}</small><p style={{ margin: '0.125rem 0' }}>{h.old_reply}</p></div>)}</details>}<button type="button" className="admin-secondary-action concern-update-btn" onClick={() => { updateDraft(concern.id, concern.reply); setEditingReplyId(concern.id); }}>Update</button></div>
                        ) : (<><textarea value={replyDrafts[concern.id] ?? ''} onChange={(event) => updateDraft(concern.id, event.target.value)} rows={3} maxLength={700} placeholder={concern.reply ? 'Edit reply' : 'Type admin reply'} /><div className="concern-reply-actions">{editingReplyId === concern.id && <button type="button" className="admin-secondary-action" onClick={() => { setEditingReplyId(null); updateDraft(concern.id, concern.reply || ''); }}>Cancel</button>}<button type="button" className="admin-primary-action concern-reply-btn" onClick={() => submitReply(concern)} disabled={savingId === concern.id}><Send size={15} />{savingId === concern.id ? 'Saving' : editingReplyId === concern.id ? 'Save' : 'Reply'}</button></div></>)}</div></td>
                        <td><span className={`status-badge ${statusClass(concern.status)}`}>{concern.status || 'Pending'}</span></td>
                        <td>{formatDateTime(concern.created_at)}</td>
                        <td>{showHidden ? <button type="button" className="admin-icon-btn concern-hide-btn" title="Restore" onClick={() => unhideConcern(concern)} disabled={savingId === concern.id}><Eye size={16} /></button> : concern.status === 'Replied' ? <button type="button" className="admin-icon-btn concern-hide-btn" title="Hide" onClick={() => hideConcern(concern)} disabled={savingId === concern.id}><EyeOff size={16} /></button> : <span className="concern-action-muted">Pending</span>}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              ) : <div className="empty-state"><MessageSquareText size={30} /><h3>No concerns found</h3><p>Student-submitted concerns will appear here.</p></div>}
            </div>
            {!loading && filteredConcerns.length > 0 && <div className="support-table-foot concerns-table-foot">Showing 1 to {visibleConcerns.length} of {filteredConcerns.length} concern{filteredConcerns.length === 1 ? '' : 's'}</div>}
          </section>
          </>
          )}

          {activeTab === 'operators' && (
          <OperatorConcernsTab
            operatorConcerns={operatorConcerns}
            setOperatorConcerns={setOperatorConcerns}
            opReplyDrafts={opReplyDrafts}
            setOpReplyDrafts={setOpReplyDrafts}
            savingId={savingId}
            setSavingId={setSavingId}
            notice={notice}
            setNotice={setNotice}
            loadOperatorConcerns={loadOperatorConcerns}
            showHidden={showHidden}
            setShowHidden={setShowHidden}
          />
          )}
        </main>
      </div>
    </div>
  );
}

function OperatorConcernsTab({ operatorConcerns, setOperatorConcerns, opReplyDrafts, setOpReplyDrafts, savingId, setSavingId, notice, setNotice, loadOperatorConcerns, showHidden, setShowHidden }) {
  const [opSearchTerm, setOpSearchTerm] = useState('');
  const [opEditingReplyId, setOpEditingReplyId] = useState(null);

  const filtered = useMemo(() => {
    const q = opSearchTerm.trim().toLowerCase();
    if (!q) return operatorConcerns;
    return operatorConcerns.filter((c) => [c.ticket_id, c.operator_name, c.employee_id, c.organization, c.subject, c.category, c.status].some((v) => String(v || '').toLowerCase().includes(q)));
  }, [operatorConcerns, opSearchTerm]);

  const visible = filtered.slice(0, 6);

  const submitOpReply = async (concern) => {
    const reply = String(opReplyDrafts[concern.id] || '').trim();
    if (!reply) { setNotice({ type: 'error', message: 'Reply cannot be empty.' }); return; }
    try {
      setSavingId(concern.id);
      const res = await fetch(`${API_BASE_URL}/api/admin/operator_concerns.php`, {
        method: 'POST', credentials: 'include', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ concern_id: concern.id, reply }),
      });
      const result = await res.json();
      if (!result.success) throw new Error(result.message);
      setOperatorConcerns((prev) => prev.map((item) => item.id === concern.id ? { ...item, reply, status: 'Replied' } : item));
      setOpEditingReplyId(null);
      setNotice({ type: 'success', message: 'Reply saved.' });
    } catch (e) { setNotice({ type: 'error', message: e.message || 'Could not save.' }); } finally { setSavingId(null); }
  };

  const hideOpConcern = async (concern) => {
    if (concern.status !== 'Replied' || !confirm(`Hide ${concern.ticket_id}?`)) return;
    try {
      setSavingId(concern.id);
      const res = await fetch(`${API_BASE_URL}/api/admin/operator_concerns.php`, {
        method: 'POST', credentials: 'include', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'hide', concern_id: concern.id }),
      });
      const result = await res.json();
      if (result.success) { setNotice({ type: 'success', message: 'Hidden.' }); loadOperatorConcerns(showHidden); }
      else throw new Error(result.message);
    } catch (e) { setNotice({ type: 'error', message: e.message }); } finally { setSavingId(null); }
  };

  const unhideOpConcern = async (concern) => {
    if (!confirm(`Unhide ${concern.ticket_id}?`)) return;
    try {
      setSavingId(concern.id);
      const res = await fetch(`${API_BASE_URL}/api/admin/operator_concerns.php`, {
        method: 'POST', credentials: 'include', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'unhide', concern_id: concern.id }),
      });
      const result = await res.json();
      if (result.success) { setNotice({ type: 'success', message: 'Restored.' }); loadOperatorConcerns(showHidden); }
      else throw new Error(result.message);
    } catch (e) { setNotice({ type: 'error', message: e.message }); } finally { setSavingId(null); }
  };

  return (
    <section className="admin-list-card concerns-card">
      <div className="admin-list-toolbar">
        <div><h2>Operator Concerns</h2><p>{filtered.length} result{filtered.length === 1 ? '' : 's'} found</p></div>
        <div className="admin-list-toolbar-actions">
          <button type="button" className={`admin-secondary-action ${showHidden ? 'admin-secondary-action--active' : ''}`} onClick={() => { setShowHidden((prev) => !prev); }}>
            {showHidden ? <Eye size={16} /> : <EyeOff size={16} />} {showHidden ? 'View Active' : 'View Hidden'}
          </button>
          <div className="admin-search-control">
            <Search size={17} />
            <input type="text" placeholder="Search ticket, name, or organization" value={opSearchTerm} onChange={(e) => setOpSearchTerm(e.target.value)} />
            {opSearchTerm && <button type="button" onClick={() => setOpSearchTerm('')} aria-label="Clear"><X size={15} /></button>}
          </div>
        </div>
      </div>
      <div className="admin-table-wrap concerns-table-wrap">
        {filtered.length ? (
          <table className="admin-data-table admin-data-table--concerns">
            <thead><tr><th>Ticket</th><th>Operator</th><th>Concern</th><th>Message</th><th>Reply</th><th>Status</th><th>Submitted</th><th>Action</th></tr></thead>
            <tbody>
              {visible.map((c) => (
                <tr key={c.id}>
                  <td>{c.ticket_id}</td>
                  <td><div className="admin-person-cell"><span>{c.operator_name}</span><small>{c.organization}{c.employee_id ? ` \u00B7 ${c.employee_id}` : ''}</small></div></td>
                  <td><div className="concern-topic-cell"><strong>{c.subject}</strong><small>{c.category}</small></div></td>
                  <td><p className="concern-message">{c.message}</p></td>
                  <td><div className="concern-reply-box">{c.reply && opEditingReplyId !== c.id ? (
                    <div className="concern-reply-text"><p>{c.reply}</p>{c.reply_history && c.reply_history.length > 0 && <details style={{ marginTop: '0.5rem', fontSize: '0.8rem' }}><summary style={{ cursor: 'pointer', color: '#6b7280' }}>Previous replies ({c.reply_history.length})</summary>{c.reply_history.map((h, i) => <div key={i} style={{ padding: '0.25rem 0', borderBottom: '1px solid #f3f4f6' }}><small style={{ color: '#9ca3af' }}>{formatDateTime(h.changed_at)}</small><p style={{ margin: '0.125rem 0' }}>{h.old_reply}</p></div>)}</details>}<button type="button" className="admin-secondary-action concern-update-btn" onClick={() => { setOpReplyDrafts((d) => ({ ...d, [c.id]: c.reply })); setOpEditingReplyId(c.id); }}>Update</button></div>
                  ) : (<><textarea value={opReplyDrafts[c.id] ?? ''} onChange={(e) => setOpReplyDrafts((d) => ({ ...d, [c.id]: e.target.value }))} rows={3} maxLength={700} placeholder={c.reply ? 'Edit reply' : 'Type reply'} /><div className="concern-reply-actions">{opEditingReplyId === c.id && <button type="button" className="admin-secondary-action" onClick={() => { setOpEditingReplyId(null); setOpReplyDrafts((d) => ({ ...d, [c.id]: c.reply || '' })); }}>Cancel</button>}<button type="button" className="admin-primary-action concern-reply-btn" onClick={() => submitOpReply(c)} disabled={savingId === c.id}><Send size={15} />{savingId === c.id ? 'Saving' : opEditingReplyId === c.id ? 'Save' : 'Reply'}</button></div></>)}</div></td>
                  <td><span className={`status-badge ${statusClass(c.status)}`}>{c.status || 'Pending'}</span></td>
                  <td>{formatDateTime(c.created_at)}</td>
                  <td>{showHidden ? <button type="button" className="admin-icon-btn concern-hide-btn" title="Restore" onClick={() => unhideOpConcern(c)} disabled={savingId === c.id}><Eye size={16} /></button> : c.status === 'Replied' ? <button type="button" className="admin-icon-btn concern-hide-btn" title="Hide" onClick={() => hideOpConcern(c)} disabled={savingId === c.id}><EyeOff size={16} /></button> : <span className="concern-action-muted">Pending</span>}</td>
                </tr>
              ))}
            </tbody>
          </table>
        ) : <div className="empty-state"><MessageSquareText size={30} /><h3>No operator concerns</h3><p>Operator-submitted concerns will appear here.</p></div>}
      </div>
      {filtered.length > 0 && <div className="support-table-foot concerns-table-foot">Showing 1 to {visible.length} of {filtered.length} concern{filtered.length === 1 ? '' : 's'}</div>}
    </section>
  );
}
