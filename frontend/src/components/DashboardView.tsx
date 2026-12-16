import React from 'react';
import {
  LayoutDashboard,
  Users,
  AlertTriangle,
  ExternalLink,
  Flame,
  Navigation,
} from 'lucide-react';
import type { AdminUser, AuthUser } from '../api';
import { BOARD_MANAGER_ROLE_NAMES } from '../api';
import type { Incident } from '../types';

export interface DashboardViewProps {
  users: AdminUser[];
  usersTotal: number;
  usersLoading: boolean;
  usersError: string;
  canManageUsers: boolean;
  incidents: Incident[];
  currentUser: AuthUser;
  setActiveTab: (tab: 'dashboard' | 'users' | 'incidents' | 'map') => void;
}

export const DashboardView: React.FC<DashboardViewProps> = ({
  users,
  usersTotal,
  usersLoading,
  usersError,
  canManageUsers,
  incidents,
  currentUser,
  setActiveTab,
}) => {
  const activeAccountsCount = users.filter(u => u.is_active).length;
  const blockedAccountsCount = users.filter(u => !u.is_active).length;
  const readyFirefightersCount = users.filter(u => u.is_active && u.readiness_status === 'active').length;
  const boardAndCaptainsCount = users.filter(u =>
    (u.role_names || []).some(r => BOARD_MANAGER_ROLE_NAMES.has(r) || r === 'captain')
  ).length;
  const driversCount = users.filter(u => (u.role_names || []).includes('driver')).length;

  const activeIncidentsCount = incidents.filter(i => i.status === 'ACTIVE').length;
  const fireCount = incidents.filter(i => i.main_category === 'F').length;
  const hazardCount = incidents.filter(i => i.main_category === 'LT').length;
  const accidentCount = incidents.filter(i => i.main_category === 'A').length;
  const medicalCount = incidents.filter(i => i.main_category === 'M').length;

  return (
    <div className="dash-scroll">
      <div className="dash-head">
        <div className="dash-head-title">
          <LayoutDashboard className="icon-dashboard" />
          <span className="text-strong">Pulpit Podsumowania Systemu (Dashboard Overview)</span>
        </div>
        <span className="dash-head-meta">Brak aktywnych otwartych okien</span>
      </div>

      <div className="dash-grid">
        <div className="card">
          <div className="card-head">
            <div className="card-title">
              <Users className="icon-sm" />
              <span>Podsumowanie: Użytkownicy i Obsada</span>
            </div>
            <button 
              onClick={() => setActiveTab('users')}
              title="Otwórz kartę użytkowników"
              className="card-btn"
            >
              <ExternalLink className="icon-xs" />
            </button>
          </div>
          <div className="card-body">
            {!canManageUsers ? (
              <div className="stat-row">
                <span className="stat-label">Dostęp do ewidencji członków:</span>
                <span className="card-subtitle">Dla Zarządu OSP</span>
              </div>
            ) : usersError ? (
              <div className="stat-row-hot">
                <span className="stat-label-hot-sm">{usersError}</span>
              </div>
            ) : (
              <>
                <div className="stat-row">
                  <span className="stat-label">Łącznie w jednostce:</span>
                  <span className="stat-value">
                    {usersLoading && users.length === 0 ? '...' : usersTotal}
                  </span>
                </div>
                <div className="stat-row">
                  <span className="stat-label">Gotowi do wyjazdu:</span>
                  <span className="stat-value-ok">
                    {usersLoading && users.length === 0 ? '...' : readyFirefightersCount}
                  </span>
                </div>
                <div className="stat-detail">
                  <div className="stat-detail-row">
                    <span>• Konta aktywne / zablokowane:</span>
                    <span className="stat-detail-val">{activeAccountsCount} / {blockedAccountsCount}</span>
                  </div>
                  <div className="stat-detail-row">
                    <span>• Zarząd i Dowódcy:</span>
                    <span className="stat-detail-val">{boardAndCaptainsCount}</span>
                  </div>
                  <div className="stat-detail-row">
                    <span>• Kierowcy (KPP / pojazdy):</span>
                    <span className="stat-detail-val">{driversCount}</span>
                  </div>
                </div>
              </>
            )}
            <button 
              onClick={() => setActiveTab('users')}
              className="card-btn-open"
            >
              Otwórz moduł użytkowników &rarr;
            </button>
          </div>
        </div>

        <div className="card">
          <div className="card-head">
            <div className="card-title">
              <AlertTriangle className="icon-sm" />
              <span>Podsumowanie: Stan Operacyjny (Alarmy)</span>
            </div>
            <button 
              onClick={() => setActiveTab('incidents')}
              title="Otwórz kartę zdarzeń"
              className="card-btn"
            >
              <ExternalLink className="icon-xs" />
            </button>
          </div>
          <div className="card-body">
            <div className="stat-row">
              <span className="stat-label">Meldunki w dobie (Łącznie):</span>
              <span className="stat-value-dark">{incidents.length}</span>
            </div>
            <div className="stat-row-hot">
              <span className="stat-label-hot">
                <Flame className="icon-sm-pulse" />
                Akcje w toku (Dysponowane):
              </span>
              <span className="stat-value-hot">{activeIncidentsCount}</span>
            </div>
            <div className="stat-detail">
              <div className="stat-detail-row">
                <span>• Pożary (F):</span>
                <span className="stat-detail-val">{fireCount}</span>
              </div>
              <div className="stat-detail-row">
                <span>• Zagrożenia (LT):</span>
                <span className="stat-detail-val">{hazardCount}</span>
              </div>
              <div className="stat-detail-row">
                <span>• Wypadki (A):</span>
                <span className="stat-detail-val">{accidentCount}</span>
              </div>
              <div className="stat-detail-row">
                <span>• Zdarzenia medyczne (M):</span>
                <span className="stat-detail-val">{medicalCount}</span>
              </div>
            </div>
            <button 
              onClick={() => setActiveTab('incidents')}
              className="card-btn-open"
            >
              Otwórz dziennik zdarzeń &rarr;
            </button>
          </div>
        </div>

        <div className="card">
          <div className="card-head">
            <div className="card-title">
              <Navigation className="icon-danger" />
              <span>Lokalizacja Operacyjna (GPS LIVE)</span>
            </div>
            <button 
              onClick={() => setActiveTab('map')}
              title="Otwórz mapę operacyjną"
              className="card-btn"
            >
              <ExternalLink className="icon-xs" />
            </button>
          </div>
          <div className="card-body">
            <div className="stat-row">
              <span className="stat-label">Aktywne zdarzenia na mapie:</span>
              <span className="stat-value-alert">{activeIncidentsCount}</span>
            </div>
            <div className="stat-row">
              <span className="stat-label">Baza jednostki:</span>
              <span className="stat-value-compact">
                {currentUser.firehouse?.name || 'Remiza OSP'}
              </span>
            </div>
            <div className="stat-detail">
              <div className="stat-detail-row">
                <span>• Pozycjonowanie:</span>
                <span className="stat-detail-val-ok">GPS Telemetria LIVE</span>
              </div>
              <div className="stat-detail-row">
                <span>• Kolorystyka:</span>
                <span className="stat-detail-val">Oddzielny kolor na zdarzenie</span>
              </div>
            </div>
            <button 
              onClick={() => setActiveTab('map')}
              className="card-btn-open"
            >
              Otwórz mapę operacyjną &rarr;
            </button>
          </div>
        </div>
      </div>
    </div>
  );
};
