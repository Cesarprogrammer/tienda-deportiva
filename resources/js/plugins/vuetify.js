import '@mdi/font/css/materialdesignicons.css';
import 'vuetify/styles';
import { createVuetify } from 'vuetify';
import { es } from 'vuetify/locale';

const saved = (() => {
    try { return localStorage.getItem('theme'); } catch { return null; }
})();

export default createVuetify({
    locale: { locale: 'es', messages: { es } },
    theme: {
        defaultTheme: saved || 'light',
        themes: {
            light: {
                dark: false,
                colors: {
                    background: '#F5F6F8',
                    surface: '#FFFFFF',
                    'surface-variant': '#1F2937',
                    primary: '#FF5A1F',
                    secondary: '#111827',
                    accent: '#C6F432',
                    ink: '#0B0F19',
                    error: '#DC2626',
                    warning: '#F59E0B',
                    info: '#2563EB',
                    success: '#16A34A',
                },
            },
            dark: {
                dark: true,
                colors: {
                    background: '#0B0F17',
                    surface: '#141A25',
                    primary: '#FF6A33',
                    secondary: '#E5E7EB',
                    accent: '#C6F432',
                    ink: '#05070C',
                    error: '#F87171',
                    warning: '#FBBF24',
                    info: '#60A5FA',
                    success: '#4ADE80',
                },
            },
        },
    },
    defaults: {
        VCard: { rounded: 'lg', elevation: 0, border: true },
        VBtn: { style: 'text-transform: none; letter-spacing: 0; font-weight: 600;' },
        VTextField: { variant: 'outlined', density: 'comfortable', color: 'primary' },
        VSelect: { variant: 'outlined', density: 'comfortable', color: 'primary' },
        VAutocomplete: { variant: 'outlined', density: 'comfortable', color: 'primary' },
        VCombobox: { variant: 'outlined', density: 'comfortable', color: 'primary' },
        VTextarea: { variant: 'outlined', density: 'comfortable', color: 'primary', rows: 3, autoGrow: true },
        VFileInput: { variant: 'outlined', density: 'comfortable', color: 'primary' },
        VChip: { size: 'small' },
        VDataTable: { density: 'comfortable', hover: true },
        VDataTableServer: { density: 'comfortable', hover: true },
        VSwitch: { color: 'primary', inset: true, hideDetails: 'auto' },
        VCheckbox: { color: 'primary' },
    },
});
