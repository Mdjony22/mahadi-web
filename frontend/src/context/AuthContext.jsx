import React, { createContext, useContext, useState, useEffect, useCallback } from 'react';
import { api, invalidateCache } from '../services/api';

const AuthContext = createContext();

function getBootstrapData() {
  if (typeof window !== 'undefined') {
    if (window.__INITIAL_DATA__ && window.__INITIAL_DATA__.success) {
      return window.__INITIAL_DATA__;
    }
    try {
      const stored = sessionStorage.getItem('lak44_init');
      if (stored) {
        const parsed = JSON.parse(stored);
        if (parsed && parsed.success) return parsed;
      }
    } catch (e) { }
  }
  return null;
}

const initialBoot = getBootstrapData();

export function AuthProvider({ children }) {
  const [user, setUser] = useState(() => (initialBoot && initialBoot.is_authenticated && initialBoot.user) ? initialBoot.user : null);
  const [initData, setInitData] = useState(() => initialBoot);
  const [loading, setLoading] = useState(() => !initialBoot);
  const [isLoginModalOpen, setIsLoginModalOpen] = useState(false);
  const [toast, setToast] = useState(null);
  const [dialog, setDialog] = useState(null);
  const [gameViewport, setGameViewport] = useState(null); // { url, title, is9wicket }

  const showToast = useCallback((type, message, title = null, options = {}) => {
    setDialog({
      type,
      message,
      title,
      ...options,
    });
  }, []);

  const closeDialog = useCallback(() => {
    setDialog(null);
  }, []);

  const refreshInit = useCallback(async () => {
    try {
      const res = await api.getInit();
      if (res && res.success) {
        setInitData(res);
        try {
          sessionStorage.setItem('lak44_init', JSON.stringify(res));
        } catch (e) { }
        if (res.is_authenticated && res.user) {
          setUser(res.user);
        } else {
          setUser(null);
        }
      }
    } catch (err) {
      console.error('Failed to load init data:', err);
    } finally {
      setLoading(false);
    }
  }, []);

  const refreshBalance = useCallback(async () => {
    try {
      const res = await api.getBalance();
      if (res && res.authenticated) {
        setUser((prev) => prev ? {
          ...prev,
          balance: res.balance,
          bonus_balance: res.bonus_balance,
          formatted_balance: res.formatted,
          formatted_bonus: res.formatted_bonus,
        } : null);
      }
    } catch (err) {
      console.error('Failed to refresh balance:', err);
    }
  }, []);

  useEffect(() => {
    // Always refresh init data on mount so player balance is never stuck to stale sessionStorage
    refreshInit();
  }, [refreshInit]);

  // Periodic balance polling when user is logged in
  useEffect(() => {
    if (!user) return;
    const interval = setInterval(() => {
      if (typeof document !== 'undefined' && document.visibilityState === 'visible') {
        refreshBalance();
      }
    }, 30000);
    return () => clearInterval(interval);
  }, [user, refreshBalance]);

  const login = async (username, password, remember = false) => {
    try {
      const res = await api.login({ username, password, remember });
      if (res.requires_2fa) {
        return {
          success: true,
          requires_2fa: true,
          challenge_token: res.challenge_token,
          message: res.message
        };
      }
      if (res.success) {
        showToast('success', res.message || 'Logged in successfully!');
        setIsLoginModalOpen(false);
        await refreshInit();
        return { success: true };
      }
    } catch (err) {
      const msg = err.data?.message || err.message || 'Login failed';
      showToast('error', msg);
      return { success: false, message: msg };
    }
  };

  const verify2FaLogin = async (challengeToken, code) => {
    try {
      const res = await api.verifyLoginTwoFactor({ challenge_token: challengeToken, code });
      if (res.success) {
        showToast('success', res.message || 'Logged in successfully!');
        setIsLoginModalOpen(false);
        await refreshInit();
        return { success: true };
      }
      return { success: false, message: res.message || 'Verification failed' };
    } catch (err) {
      const msg = err.data?.message || err.message || 'Verification failed';
      showToast('error', msg);
      return { success: false, message: msg };
    }
  };

  const register = async (formData) => {
    try {
      const res = await api.register(formData);
      if (res.success) {
        showToast('success', res.message || 'Registered successfully!');
        await refreshInit();
        return { success: true };
      }
      return { success: false, message: res.message, requires_phone_verification: res.requires_phone_verification };
    } catch (err) {
      const msg = err.data?.message || err.message || 'Registration failed';
      showToast('error', msg);
      return { success: false, message: msg, requires_phone_verification: err.data?.requires_phone_verification };
    }
  };

  const logout = async () => {
    try {
      await api.logout();
      setUser(null);
      showToast('success', 'Logged out successfully');
      await refreshInit();
    } catch (err) {
      console.error('Logout error:', err);
      setUser(null);
    }
  };

  const openGame = (url, title = 'Game', is9wicket = false) => {
    setGameViewport({ url, title, is9wicket });
  };

  const closeGame = () => {
    setGameViewport(null);
    invalidateCache();
    refreshBalance();
    refreshInit();
  };

  return (
    <AuthContext.Provider
      value={{
        user,
        isAuthenticated: !!user,
        initData,
        loading,
        refreshInit,
        refreshBalance,
        login,
        verify2FaLogin,
        register,
        logout,
        isLoginModalOpen,
        openLoginModal: () => setIsLoginModalOpen(true),
        closeLoginModal: () => setIsLoginModalOpen(false),
        toast,
        showToast,
        showAlert: showToast,
        showDialog: showToast,
        dialog,
        closeDialog,
        gameViewport,
        openGame,
        closeGame,
      }}
    >
      {children}
    </AuthContext.Provider>
  );
}

export const useAuth = () => useContext(AuthContext);
