// src/plugins/vuetify-material3.ts
import 'vuetify/styles'
import '@mdi/font/css/materialdesignicons.css'

import { createVuetify, type ThemeDefinition } from 'vuetify'
import * as components from 'vuetify/components'
import * as directives from 'vuetify/directives'
import { aliases, mdi } from 'vuetify/iconsets/mdi'

/**
 * THÈME MATERIAL 3 POUR UCB BUKAVU
 * Palette personnalisée avec support mode clair/sombre
 */

// Thème Clair (Material 3 UCB)
const lightTheme: ThemeDefinition = {
  dark: false,
  colors: {
    // Couleurs primaires UCB
    primary: '#003366',        // Bleu UCB officiel
    'on-primary': '#FFFFFF',
    'primary-container': '#C8E6FF',
    'on-primary-container': '#001E30',

    // Couleurs secondaires (Vert émeraude)
    secondary: '#1abc9c',
    'on-secondary': '#FFFFFF',
    'secondary-container': '#BFF5E7',
    'on-secondary-container': '#00332A',

    // Couleurs tertiaires (Orange)
    tertiary: '#f39c12',
    'on-tertiary': '#FFFFFF',
    'tertiary-container': '#FFE4C9',
    'on-tertiary-container': '#2E1500',

    // Erreur
    error: '#e74c3c',
    'on-error': '#FFFFFF',
    'error-container': '#FFE0DD',
    'on-error-container': '#3E0000',

    // Succès
    success: '#27ae60',
    'on-success': '#FFFFFF',
    'success-container': '#D4F5E3',
    'on-success-container': '#00290F',

    // Avertissement
    warning: '#f39c12',
    'on-warning': '#FFFFFF',
    'warning-container': '#FFE4C9',
    'on-warning-container': '#2E1500',

    // Info
    info: '#3498db',
    'on-info': '#FFFFFF',
    'info-container': '#D3E9FF',
    'on-info-container': '#001D33',

    // Surface et background
    surface: '#FDFCFF',
    'on-surface': '#1A1C1E',
    'surface-variant': '#DEE3EB',
    'on-surface-variant': '#42474E',

    background: '#F5F7FA',
    'on-background': '#1A1C1E',

    // Outline
    outline: '#72777F',
    'outline-variant': '#C2C7CF',

    // Overlay et autres
    'surface-bright': '#FDFCFF',
    'surface-dim': '#D9D9E0',
    'surface-container': '#ECEDF2',
    'surface-container-high': '#E6E7EC',
    'surface-container-highest': '#E0E1E6',
    'surface-container-low': '#F2F3F8',
    'surface-container-lowest': '#FFFFFF',

    // Inverse
    'inverse-surface': '#2E3133',
    'inverse-on-surface': '#F1F0F4',
    'inverse-primary': '#8ECFFF',

    // Scrim
    scrim: '#000000',
    shadow: '#000000',
  },
}

// Thème Sombre (Material 3 UCB)
const darkTheme: ThemeDefinition = {
  dark: true,
  colors: {
    // Couleurs primaires UCB (adaptées pour dark mode)
    primary: '#8ECFFF',
    'on-primary': '#003549',
    'primary-container': '#004D67',
    'on-primary-container': '#C8E6FF',

    // Couleurs secondaires (Vert émeraude adapté)
    secondary: '#5EDFC5',
    'on-secondary': '#00382E',
    'secondary-container': '#005143',
    'on-secondary-container': '#BFF5E7',

    // Couleurs tertiaires (Orange adapté)
    tertiary: '#FFB865',
    'on-tertiary': '#4A2800',
    'tertiary-container': '#6A3B00',
    'on-tertiary-container': '#FFE4C9',

    // Erreur
    error: '#FF897A',
    'on-error': '#680015',
    'error-container': '#930025',
    'on-error-container': '#FFE0DD',

    // Succès
    success: '#6DD58C',
    'on-success': '#00391A',
    'success-container': '#00522A',
    'on-success-container': '#D4F5E3',

    // Avertissement
    warning: '#FFB865',
    'on-warning': '#4A2800',
    'warning-container': '#6A3B00',
    'on-warning-container': '#FFE4C9',

    // Info
    info: '#8FC9FF',
    'on-info': '#003351',
    'info-container': '#004A73',
    'on-info-container': '#D3E9FF',

    // Surface et background
    surface: '#1A1C1E',
    'on-surface': '#E3E2E6',
    'surface-variant': '#42474E',
    'on-surface-variant': '#C2C7CF',

    background: '#121212',
    'on-background': '#E3E2E6',

    // Outline
    outline: '#8C9199',
    'outline-variant': '#42474E',

    // Overlay et autres
    'surface-bright': '#3A3C3F',
    'surface-dim': '#1A1C1E',
    'surface-container': '#1E2023',
    'surface-container-high': '#282A2D',
    'surface-container-highest': '#333538',
    'surface-container-low': '#1A1C1E',
    'surface-container-lowest': '#0F1113',

    // Inverse
    'inverse-surface': '#E3E2E6',
    'inverse-on-surface': '#2E3133',
    'inverse-primary': '#1A5490',

    // Scrim
    scrim: '#000000',
    shadow: '#000000',
  },
}

/**
 * Configuration Vuetify avec Material 3
 */
export default createVuetify({
  components,
  directives,

  theme: {
    defaultTheme: localStorage.getItem('ucb-theme') || 'light',
    themes: {
      light: lightTheme,
      dark: darkTheme,
    },
    variations: {
      colors: ['primary', 'secondary', 'tertiary'],
      lighten: 5,
      darken: 5,
    },
  },

  icons: {
    defaultSet: 'mdi',
    aliases,
    sets: {
      mdi,
    },
  },

  defaults: {
    // Material 3 defaults
    VBtn: {
      rounded: 'pill',
      variant: 'elevated',
      elevation: 2,
    },
    VCard: {
      rounded: 'lg',
      elevation: 1,
    },
    VSheet: {
      rounded: 'md',
    },
    VTextField: {
      variant: 'outlined',
      density: 'comfortable',
      color: 'primary',
    },
    VSelect: {
      variant: 'outlined',
      density: 'comfortable',
      color: 'primary',
    },
    VChip: {
      rounded: 'pill',
      elevation: 1,
    },
    VDataTable: {
      density: 'comfortable',
    },
  },

  display: {
    mobileBreakpoint: 'md',
    thresholds: {
      xs: 0,
      sm: 600,
      md: 960,
      lg: 1280,
      xl: 1920,
    },
  },
})

/**
 * FONCTIONS UTILITAIRES POUR LE THÈME
 */

// Récupérer le thème actuel
export function getCurrentTheme(): 'light' | 'dark' {
  return (localStorage.getItem('ucb-theme') as 'light' | 'dark') || 'light'
}

// Basculer le thème
export function toggleTheme(vuetifyInstance: any): void {
  const currentTheme = vuetifyInstance.theme.global.name.value
  const newTheme = currentTheme === 'light' ? 'dark' : 'light'

  vuetifyInstance.theme.global.name.value = newTheme
  localStorage.setItem('ucb-theme', newTheme)

  // Événement personnalisé pour réagir au changement
  window.dispatchEvent(new CustomEvent('theme-changed', { detail: { theme: newTheme } }))
}

// Définir le thème
export function setTheme(vuetifyInstance: any, theme: 'light' | 'dark'): void {
  vuetifyInstance.theme.global.name.value = theme
  localStorage.setItem('ucb-theme', theme)
  window.dispatchEvent(new CustomEvent('theme-changed', { detail: { theme } }))
}

// Couleurs pour statut d'assiduité
export function getAttendanceColor(rate: number, isDark: boolean = false): string {
  if (rate >= 70) return isDark ? '#6DD58C' : '#27ae60'      // Vert
  if (rate >= 50) return isDark ? '#FFB865' : '#f39c12'      // Orange
  return isDark ? '#FF897A' : '#e74c3c'                       // Rouge
}

// Obtenir la classe CSS selon le taux
export function getAttendanceClass(rate: number): string {
  if (rate >= 70) return 'text-success'
  if (rate >= 50) return 'text-warning'
  return 'text-error'
}
