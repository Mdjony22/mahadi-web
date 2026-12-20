import React, { createContext, useContext, useState, useEffect } from 'react';
import { api } from '../services/api';

const ThemeContext = createContext();

export function ThemeProvider({ children }) {
  const [themeMode, setThemeModeState] = useState(() => {
    const saved = localStorage.getItem('lak44_theme_mode');
    if (saved && ['dark', 'light', 'default'].includes(saved)) {
      return saved;
    }
    return 'dark';
  });

  const setThemeMode = (mode, persist = true) => {
    if (!['default', 'dark', 'light'].includes(mode)) mode = 'dark';
    setThemeModeState(mode);
    localStorage.setItem('lak44_theme_mode', mode);
    document.documentElement.setAttribute('data-theme', mode);
    if (document.body) {
      document.body.setAttribute('data-theme', mode);
    }

    if (persist) {
      api.updateTheme(mode).catch(() => {});
    }
  };

  useEffect(() => {
    document.documentElement.setAttribute('data-theme', themeMode);
    if (document.body) {
      document.body.setAttribute('data-theme', themeMode);
    }
  }, [themeMode]);

  return (
    <ThemeContext.Provider
      value={{
        theme: themeMode,
        themeMode,
        setTheme: setThemeMode,
        setThemeMode,
      }}
    >
      {children}
    </ThemeContext.Provider>
  );
}

export const useTheme = () => useContext(ThemeContext);
