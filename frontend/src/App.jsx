import React, { useState, useEffect } from 'react';
import { BrowserRouter, Routes, Route } from 'react-router-dom';

// Providers
import { ThemeProvider } from './context/ThemeContext';
import { LangProvider } from './context/LangContext';
import { AuthProvider, useAuth } from './context/AuthContext';

// Components
import Navbar from './components/Navbar';
import TopBanner from './components/TopBanner';
import Sidebar from './components/Sidebar';
import BottomFooter from './components/BottomFooter';
import FloatingSupport from './components/FloatingSupport';
import LoginModal from './components/LoginModal';
import LakDialog from './components/LakDialog';
import GameLauncherModal from './components/GameLauncherModal';
import DailyFreeSpinPopup from './components/DailyFreeSpinPopup';
import EntryPopupModal from './components/EntryPopupModal';
import PauseNotificationModal from './components/PauseNotificationModal';
import PushNotificationPrompt from './components/PushNotificationPrompt';

// Pages
import HomePage from './pages/HomePage';
import DepositPage from './pages/DepositPage';
import WithdrawPage from './pages/WithdrawPage';
import ProfilePage from './pages/ProfilePage';
import PromotionsPage from './pages/PromotionsPage';
import RegisterPage from './pages/RegisterPage';
import CategoryGamesPage from './pages/CategoryGamesPage';
import NineWicketPage from './pages/NineWicketPage';
import NineWicketHistoryPage from './pages/NineWicketHistoryPage';
import AllGamesPage from './pages/AllGamesPage';

function AppLayout() {
  const [isSidebarOpen, setIsSidebarOpen] = useState(false);
  const { initData } = useAuth();

  useEffect(() => {
    const siteName = initData?.settings?.site_name;
    if (siteName) {
      document.title = `${siteName} - সেরা অনলাইন গেমিং প্ল্যাটফর্ম`;
    }
    const favicon = initData?.settings?.site_favicon;
    if (favicon) {
      const iconLinks = document.querySelectorAll('link[rel="icon"], link[rel="shortcut icon"]');
      iconLinks.forEach((link) => {
        link.setAttribute('href', favicon);
      });
    }
  }, [initData?.settings?.site_name, initData?.settings?.site_favicon]);

  return (
    <div className="app-container" style={{ minHeight: '100vh', position: 'relative' }}>
      {/* 1. PWA Top App Download Banner */}
      <TopBanner />

      {/* 2. Top Navigation Bar */}
      <Navbar onToggleSidebar={() => setIsSidebarOpen((prev) => !prev)} />

      {/* 3. Slide-out Navigation Drawer / Sidebar */}
      <Sidebar isOpen={isSidebarOpen} onClose={() => setIsSidebarOpen(false)} />

      {/* 4. Page Routes */}
      <main className="main-content" style={{ minHeight: 'calc(100vh - 120px)' }}>
        <Routes>
          <Route path="/" element={<HomePage />} />
          <Route path="/all-games" element={<AllGamesPage />} />
          <Route path="/deposit" element={<DepositPage />} />
          <Route path="/withdraw" element={<WithdrawPage />} />
          <Route path="/profile" element={<ProfilePage />} />
          <Route path="/promotions" element={<PromotionsPage />} />
          <Route path="/register" element={<RegisterPage />} />
          <Route path="/games/:category" element={<CategoryGamesPage />} />
          <Route path="/games/category/:category" element={<CategoryGamesPage />} />
          <Route path="/slot" element={<CategoryGamesPage defaultCategory="slots" />} />
          <Route path="/slots" element={<CategoryGamesPage defaultCategory="slots" />} />
          <Route path="/casino" element={<CategoryGamesPage defaultCategory="casino" />} />
          <Route path="/live" element={<CategoryGamesPage defaultCategory="casino" />} />
          <Route path="/table" element={<CategoryGamesPage defaultCategory="table" />} />
          <Route path="/crash" element={<CategoryGamesPage defaultCategory="crash" />} />
          <Route path="/sports" element={<CategoryGamesPage defaultCategory="sports" />} />
          <Route path="/fishing" element={<CategoryGamesPage defaultCategory="fishing" />} />
          <Route path="/arcade" element={<CategoryGamesPage defaultCategory="arcade" />} />
          <Route path="/lottery" element={<CategoryGamesPage defaultCategory="lottery" />} />
          <Route path="/provider/:vendor" element={<CategoryGamesPage defaultCategory="slots" />} />
          <Route path="/9wicket" element={<NineWicketPage />} />
          <Route path="/9wicket/history" element={<NineWicketHistoryPage />} />
          {/* Fallback route */}
          <Route path="*" element={<HomePage />} />
        </Routes>
      </main>

      {/* 5. Fixed Mobile Bottom Navigation Bar */}
      <BottomFooter />

      {/* 6. Floating Telegram / Live Support Button */}
      <FloatingSupport />

      {/* 7. Global Login / Auth Modal */}
      <LoginModal />

      {/* 8. Luxury Dialog / Alert Popup (Same to same as Laravel system) */}
      <LakDialog />

      {/* 9. Same-Domain In-App Game Viewport Player */}
      <GameLauncherModal />

      {/* 10. Daily Free Spin Floating Popup & Wheel */}
      <DailyFreeSpinPopup />

      {/* 11. User Entry Popup (Admin controlled) */}
      <EntryPopupModal />

      {/* 12. Pause / Broadcast Notification Modal (Admin controlled) */}
      <PauseNotificationModal />

      {/* 13. Firebase Web Push Notification Permission Prompt */}
      <PushNotificationPrompt />
    </div>
  );
}

export default function App() {
  return (
    <ThemeProvider>
      <LangProvider>
        <AuthProvider>
          <BrowserRouter>
            <AppLayout />
          </BrowserRouter>
        </AuthProvider>
      </LangProvider>
    </ThemeProvider>
  );
}
