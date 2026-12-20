import React from 'react';
import { useAuth } from '../context/AuthContext';

export default function AlertToast() {
  const { toast } = useAuth();

  if (!toast) return null;

  const getIcon = () => {
    switch (toast.type) {
      case 'success':
        return <i className="fa-solid fa-circle-check" style={{ color: '#10b981', fontSize: '1.25rem' }}></i>;
      case 'error':
        return <i className="fa-solid fa-circle-exclamation" style={{ color: '#ef4444', fontSize: '1.25rem' }}></i>;
      case 'warning':
        return <i className="fa-solid fa-triangle-exclamation" style={{ color: '#f59e0b', fontSize: '1.25rem' }}></i>;
      case 'info':
      default:
        return <i className="fa-solid fa-circle-info" style={{ color: '#3b82f6', fontSize: '1.25rem' }}></i>;
    }
  };

  const getBorderColor = () => {
    switch (toast.type) {
      case 'success':
        return '#10b981';
      case 'error':
        return '#ef4444';
      case 'warning':
        return '#f59e0b';
      case 'info':
      default:
        return '#3b82f6';
    }
  };

  return (
    <div
      style={{
        position: 'fixed',
        top: '20px',
        right: '20px',
        zIndex: 999999,
        minWidth: '280px',
        maxWidth: '420px',
        background: 'rgba(15, 23, 42, 0.95)',
        backdropFilter: 'blur(16px)',
        WebkitBackdropFilter: 'blur(16px)',
        border: `1px solid ${getBorderColor()}`,
        boxShadow: `0 10px 25px -5px rgba(0, 0, 0, 0.5), 0 0 15px ${getBorderColor()}33`,
        borderRadius: '12px',
        padding: '12px 16px',
        display: 'flex',
        alignItems: 'center',
        gap: '12px',
        color: '#f8fafc',
        fontFamily: 'inherit',
        fontSize: '0.9rem',
        animation: 'slideInRight 0.3s cubic-bezier(0.16, 1, 0.3, 1)',
      }}
    >
      <div style={{ flexShrink: 0 }}>{getIcon()}</div>
      <div style={{ flex: 1, wordBreak: 'break-word', lineHeight: 1.4 }}>
        {toast.message}
      </div>
    </div>
  );
}
