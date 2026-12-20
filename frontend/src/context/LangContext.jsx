import React, { createContext, useContext, useState } from 'react';

const LangContext = createContext();

export function LangProvider({ children }) {
  const [lang, setLangState] = useState(() => {
    return localStorage.getItem('lak44_lang') || 'bn';
  });

  const setLang = (newLang) => {
    if (['bn', 'en'].includes(newLang)) {
      setLangState(newLang);
      localStorage.setItem('lak44_lang', newLang);
      document.documentElement.setAttribute('lang', newLang);
    }
  };

  const t = (bnText, enText) => {
    return lang === 'bn' ? bnText : enText;
  };

  return (
    <LangContext.Provider value={{ lang, setLang, t }}>
      {children}
    </LangContext.Provider>
  );
}

export const useLang = () => useContext(LangContext);
