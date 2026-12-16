import React from 'react';
import {
  ShieldAlert,
  LayoutDashboard,
  Users,
  AlertTriangle,
  Navigation,
  LogOut,
  Sun,
  Moon,
} from 'lucide-react';
import type { AuthUser } from '../api';
import type { ThemeMode } from '../types';

export interface SidebarProps {
  currentUser: AuthUser;
  activeTab: 'dashboard' | 'users' | 'incidents' | 'map';
  setActiveTab: (tab: 'dashboard' | 'users' | 'incidents' | 'map') => void;
  usersCount: number;
  incidentsCount: number;
  activeIncidentsCount: number;
  theme: ThemeMode;
  onSetTheme: (mode: ThemeMode) => void;
  onLogout: () => void;
  onClearSearch: () => void;
}

export const Sidebar: React.FC<SidebarProps> = ({
  currentUser,
  activeTab,
  setActiveTab,
  usersCount,
  incidentsCount,
  activeIncidentsCount,
  theme,
  onSetTheme,
  onLogout,
  onClearSearch,
}) => {
  return (
    <aside className="sidebar">
      <div className="sidebar-head">
        <ShieldAlert className="icon-shield" />
        <span className="sidebar-brand">SWD-PSP v2.4</span>
      </div>

      <div className="sidebar-user">
        <div>Jednostka: <span className="sidebar-meta-ok">{currentUser.firehouse?.name ?? '—'}</span></div>
        <div>Konto: <span className="sidebar-brand-name">{currentUser.full_name || `${currentUser.first_name || ''} ${currentUser.last_name || ''}`.trim() || 'Użytkownik'}</span></div>
        <div>Rola: <span className="sidebar-meta-val">{(currentUser.roles || []).join(', ') || '—'}</span></div>
      </div>

      <nav className="sidebar-nav">
        <div className="nav-section">Pulpit Główny</div>

        <button
          onClick={() => setActiveTab('dashboard')}
          className={activeTab === 'dashboard' ? 'nav-item-active' : 'nav-item'}
        >
          <div className="nav-item-label">
            <LayoutDashboard className="icon-nav" />
            <span>Podsumowanie Kart</span>
          </div>
        </button>

        <div className="nav-section">Moduły Zarządzania</div>

        <button
          onClick={() => { setActiveTab('users'); onClearSearch(); }}
          className={activeTab === 'users' ? 'nav-item-active' : 'nav-item'}
        >
          <div className="nav-item-label">
            <Users className="icon-nav" />
            <span>Użytkownicy i Strażacy</span>
          </div>
          <span className={activeTab === 'users' ? 'nav-count-active' : 'nav-count'}>
            {usersCount}
          </span>
        </button>

        <button
          onClick={() => { setActiveTab('incidents'); onClearSearch(); }}
          className={activeTab === 'incidents' ? 'nav-item-active' : 'nav-item'}
        >
          <div className="nav-item-label">
            <AlertTriangle className="icon-nav" />
            <span>Dziennik Zdarzeń (Alarmy)</span>
          </div>
          <span className={activeTab === 'incidents' ? 'nav-count-active' : 'nav-count'}>
            {incidentsCount}
          </span>
        </button>

        <button
          onClick={() => { setActiveTab('map'); onClearSearch(); }}
          className={activeTab === 'map' ? 'nav-item-active' : 'nav-item'}
        >
          <div className="nav-item-label">
            <Navigation className="icon-nav-danger" />
            <span>Mapa Operacyjna GPS</span>
          </div>
          {activeIncidentsCount > 0 ? (
            <span className="badge-live-pill">
              {activeIncidentsCount} LIVE
            </span>
          ) : (
            <span className={activeTab === 'map' ? 'nav-count-active' : 'nav-count'}>
              0
            </span>
          )}
        </button>
      </nav>

      <div className="sidebar-foot">
        <div className="theme-switch" role="group" aria-label="Wybór motywu">
          <button
            type="button"
            onClick={() => onSetTheme('light')}
            className={theme === 'light' ? 'theme-switch-btn-active' : 'theme-switch-btn'}
            title="Przełącz na motyw jasny"
          >
            <Sun className="icon-amber-xs" />
            <span>Jasny</span>
          </button>
          <button
            type="button"
            onClick={() => onSetTheme('dark')}
            className={theme === 'dark' ? 'theme-switch-btn-active' : 'theme-switch-btn'}
            title="Przełącz na motyw ciemny"
          >
            <Moon className="icon-sky-xs" />
            <span>Ciemny</span>
          </button>
        </div>

        <button
          onClick={onLogout}
          className="logout-btn"
        >
          <LogOut className="icon-sm" />
          <span>Wyloguj (Disconnect)</span>
        </button>
      </div>
    </aside>
  );
};
