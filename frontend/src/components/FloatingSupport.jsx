import React from 'react';
import { useAuth } from '../context/AuthContext';

export default function FloatingSupport() {
  const { initData } = useAuth();
  const supportUrl = initData?.settings?.live_support_url || 'https://t.me/your_live_support_link';

  return (
    <a
      href={supportUrl}
      target="_blank"
      rel="noopener noreferrer"
      className="floating-support-btn"
      title="Live Support"
    >
      <svg width="26" height="26" viewBox="0 0 24 24" fill="#ffffff">
        <path d="M12 1c-4.97 0-9 4.03-9 9v7c0 1.66 1.34 3 3 3h3v-8H5v-2c0-3.87 3.13-7 7-7s7 3.13 7 7v2h-4v8h3c1.66 0 3-1.34 3-3v-7c0-4.97-4.03-9-9-9z" />
      </svg>
    </a>
  );
}
