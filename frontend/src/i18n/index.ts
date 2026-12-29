import i18n from 'i18next';
import { initReactI18next } from 'react-i18next';
import { enTranslations, frTranslations } from './translations';

const savedLocale = typeof window !== 'undefined' ? window.localStorage.getItem('profilats_locale') : null;
const initialLocale = savedLocale === 'en' ? 'en' : 'fr';

void i18n.use(initReactI18next).init({
  resources: {
    fr: { translation: frTranslations },
    en: { translation: enTranslations },
  },
  lng: initialLocale,
  fallbackLng: 'fr',
  interpolation: {
    escapeValue: false,
  },
});

export default i18n;
