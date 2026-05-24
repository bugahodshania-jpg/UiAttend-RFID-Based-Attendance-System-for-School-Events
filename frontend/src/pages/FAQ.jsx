import React, { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { ArrowLeft, ChevronDown, ChevronUp, FileQuestion, Headphones, Mail } from 'lucide-react';
import customLogo from '../assets/UiAttend_logo.png';
import '../styles/Home.css';

const faqs = [
  {
    q: 'How do I record my attendance?',
    a: 'Enter your school ID in the attendance input field. The system automatically retrieves your details and records your attendance based on the active schedule configuration.',
  },
  {
    q: 'What should I do if my school ID is not recognized?',
    a: 'Make sure you entered the correct school ID. If the issue continues, contact your operator or administrator to verify your account registration.',
  },
  {
    q: 'How is my attendance status determined?',
    a: 'Your status is based on the time you enter your school ID compared to the active schedule configuration. The system automatically marks you as Present, Late, or Absent.',
  },
  {
    q: 'Why was I marked absent even though I attended?',
    a: 'You may have entered your school ID outside the attendance schedule or your entry was not recorded. Check your attendance records and submit a concern if needed.',
  },
  {
    q: 'Can attendance be recorded manually?',
    a: 'Yes. Operators can manually record attendance by entering a valid school ID in the live attendance system when needed.',
  },
  {
    q: 'How do I check my attendance records?',
    a: 'Go to your dashboard and open Attendance Records. You can view your attendance history, status, and logs in real time.',
  },
  {
    q: 'What is Check-IN and Check-OUT?',
    a: 'Check-IN records your arrival time. Check-OUT records your departure time. Both are tracked automatically when your school ID is entered during the scheduled period.',
  },
  {
    q: 'How do I update my account information?',
    a: 'Go to My Account to update your profile picture and password. For changes to your school ID or official details, contact the administrator.',
  },
  {
    q: 'I forgot my password. How can I reset it?',
    a: 'Use the Forgot Password option on the login page or contact the administrator to request account recovery.',
  },
  {
    q: 'What is an operator?',
    a: 'An operator manages attendance for a specific organization. They can record attendance, manage schedules, and monitor users within their assigned department.',
  },
  {
    q: 'How do I contact support?',
    a: 'Use the Support page in your portal or contact the administration office for account or attendance concerns.',
  },
];

export default function FAQ() {
  const navigate = useNavigate();
  const [openIndex, setOpenIndex] = useState(null);

  const toggle = (i) => setOpenIndex(openIndex === i ? null : i);

  return (
    <div className="home-page">
      <nav style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', padding: '0.75rem 2rem', borderBottom: '1px solid #e2e8f0', background: '#fff' }}>
        <button type="button" onClick={() => navigate('/user/support')} style={{ display: 'inline-flex', alignItems: 'center', gap: '0.375rem', padding: '0.5rem 1rem', border: '1px solid #e2e8f0', borderRadius: '0.5rem', background: '#fff', color: '#475569', cursor: 'pointer', fontSize: '0.875rem', fontWeight: 500 }}>
          <ArrowLeft size={16} />
          Back
        </button>
        <span style={{ display: 'flex', alignItems: 'center', gap: '0.5rem', fontWeight: 700, fontSize: '1.25rem', color: '#0f172a', letterSpacing: '-0.02em' }}>
          <img src={customLogo} alt="UiAttend" style={{ height: '1.75rem', width: 'auto' }} />
          UiAttend
        </span>
      </nav>

      <main className="faq-page" style={{ maxWidth: '48rem', margin: '2rem auto', padding: '0 1.5rem 4rem' }}>
        <header style={{ textAlign: 'center', marginBottom: '2.5rem' }}>
          <FileQuestion size={40} style={{ color: '#2563eb', marginBottom: '0.75rem' }} />
          <h1 style={{ fontSize: '1.75rem', fontWeight: 700, color: '#0f172a', margin: '0 0 0.5rem' }}>Frequently Asked Questions</h1>
          <p style={{ color: '#64748b', fontSize: '1rem' }}>Find answers to common questions about school ID attendance and the UiAttend system.</p>
        </header>

        <div style={{ display: 'flex', flexDirection: 'column', gap: '0.5rem' }}>
          {faqs.map((faq, i) => (
            <div key={i} style={{ border: '1px solid #e2e8f0', borderRadius: '0.75rem', overflow: 'hidden', transition: 'box-shadow 0.2s' }}>
              <button
                type="button"
                onClick={() => toggle(i)}
                style={{
                  display: 'flex', justifyContent: 'space-between', alignItems: 'center', width: '100%',
                  padding: '1rem 1.25rem', border: 'none', background: openIndex === i ? '#f8fafc' : '#fff',
                  cursor: 'pointer', fontSize: '0.95rem', fontWeight: 600, color: '#0f172a', textAlign: 'left',
                  transition: 'background 0.15s',
                }}
              >
                <span>{faq.q}</span>
                {openIndex === i ? <ChevronUp size={18} style={{ flexShrink: 0, color: '#64748b' }} /> : <ChevronDown size={18} style={{ flexShrink: 0, color: '#64748b' }} />}
              </button>
              {openIndex === i && (
                <div style={{ padding: '0 1.25rem 1rem', color: '#475569', fontSize: '0.9rem', lineHeight: 1.65, borderTop: '1px solid #e2e8f0', marginTop: '0', paddingTop: '0.75rem' }}>
                  {faq.a}
                </div>
              )}
            </div>
          ))}
        </div>

        <section style={{ marginTop: '3rem', padding: '1.5rem', background: '#f8fafc', borderRadius: '0.75rem', textAlign: 'center' }}>
          <Headphones size={24} style={{ color: '#2563eb', marginBottom: '0.5rem' }} />
          <h3 style={{ margin: '0 0 0.25rem', fontSize: '1rem', fontWeight: 600 }}>Still need help?</h3>
          <p style={{ color: '#64748b', fontSize: '0.875rem', margin: '0 0 0.75rem' }}>Contact the administration office or email us directly.</p>
          <a href="mailto:admin@gmail.com" style={{ display: 'inline-flex', alignItems: 'center', gap: '0.375rem', color: '#2563eb', fontWeight: 500, fontSize: '0.9rem' }}>
            <Mail size={16} /> admin@gmail.com
          </a>
        </section>
      </main>
    </div>
  );
}
