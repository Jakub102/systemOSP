import React from 'react';
import {
  AlertTriangle,
  Plus,
  CheckCircle2,
  BellRing,
  Navigation,
  Search,
  X,
  Flame,
  ShieldCheck,
  Lock,
  MapPin,
  Radio,
  ChevronDown,
  ChevronRight,
  Users,
} from 'lucide-react';
import type { AuthUser } from '../api';
import type { Incident, IncidentMembersState, MainCategory, useVerticalSplitter } from '../types';
import { MAIN_CATEGORY_LABELS, STATUS_LABELS, formatIncidentTime } from '../types';

export interface IncidentsViewProps {
  incidents: Incident[];
  incidentsLoading: boolean;
  incidentsError: string;
  incidentMembersState: Record<string, IncidentMembersState>;
  onToggleIncidentMembers: (incidentId: string) => void;
  selectedIncidentId: string | null;
  setSelectedIncidentId: (id: string | null) => void;
  searchTerm: string;
  setSearchTerm: (term: string) => void;
  flashMsg: string;
  onOpenAddIncident: () => void;
  onCloseIncident: () => void;
  closingIncident: boolean;
  onSendIncident: () => void;
  sendingIncident: boolean;
  canManageIncidentActions: boolean;
  selectedIncident?: Incident;
  onOpenMap: (incidentId?: string) => void;
  onCloseView: () => void;
  currentUser: AuthUser;
  canCreateIncident: boolean;
  newIncForm: {
    main_category: MainCategory;
    sub_category: string;
    address: string;
    incident_time: string;
    latitude: string;
    longitude: string;
    description: string;
  };
  setNewIncForm: React.Dispatch<React.SetStateAction<{
    main_category: MainCategory;
    sub_category: string;
    address: string;
    incident_time: string;
    latitude: string;
    longitude: string;
    description: string;
  }>>;
  creatingIncident: boolean;
  onCreateIncidentSubmit: (e: React.FormEvent) => void;
  onFillFirehouseCoords: () => void;
  onResetIncidentForm: () => void;
  incidentFormError: string;
  incidentFormSuccess: string;
  splitter: ReturnType<typeof useVerticalSplitter>;
}

export const IncidentsView: React.FC<IncidentsViewProps> = ({
  incidents,
  incidentsLoading,
  incidentsError,
  incidentMembersState,
  onToggleIncidentMembers,
  selectedIncidentId,
  setSelectedIncidentId,
  searchTerm,
  setSearchTerm,
  flashMsg,
  onOpenAddIncident,
  onCloseIncident,
  closingIncident,
  onSendIncident,
  sendingIncident,
  canManageIncidentActions,
  selectedIncident,
  onOpenMap,
  onCloseView,
  currentUser,
  canCreateIncident,
  newIncForm,
  setNewIncForm,
  creatingIncident,
  onCreateIncidentSubmit,
  onFillFirehouseCoords,
  onResetIncidentForm,
  incidentFormError,
  incidentFormSuccess,
  splitter,
}) => {
  const q = searchTerm.toLowerCase();
  const filteredIncidents = incidents.filter(i =>
    i.sub_category.toLowerCase().includes(q) ||
    i.description.toLowerCase().includes(q) ||
    i.address.toLowerCase().includes(q) ||
    MAIN_CATEGORY_LABELS[i.main_category].toLowerCase().includes(q)
  );

  const activeIncidentsCount = incidents.filter(i => i.status === 'ACTIVE').length;

  return (
    <div className="win-window">
      <div className="win-head">
        <div className="win-head-title">
          <AlertTriangle className="icon-sm" />
          <span>Rejestr Zgłoszeń i Działań Ratowniczych (Incidents)</span>
        </div>
        <div className="win-head-btns">
          <button 
            onClick={onCloseView}
            title="Zamknij kartę"
            className="title-btn-close"
          >
            <X className="icon-xs"/>
          </button>
        </div>
      </div>

      <div className="toolbar">
        <button 
          onClick={onOpenAddIncident}
          disabled={!canCreateIncident}
          className="tool-btn"
          title={
            canCreateIncident
              ? 'Zarejestruj nowe zdarzenie alarmowe'
              : 'Rejestracja alarmu wymaga roli: System, Administrator, Prezes lub Naczelnik'
          }
        >
          <Plus className="icon-success" />
          <span>Nowe Zdarzenie (Alarm)</span>
        </button>
        <div className="tool-divider" />
        <button 
          onClick={onCloseIncident}
          disabled={
            !selectedIncidentId ||
            closingIncident ||
            !canManageIncidentActions ||
            selectedIncident?.status === 'END'
          }
          className="tool-btn"
          title={
            !canManageIncidentActions
              ? 'Brak uprawnień do zamykania zdarzeń'
              : selectedIncident?.status === 'END'
                ? 'Zdarzenie jest już zakończone'
                : 'Zakończ zdarzenie i zapisz ended_at w bazie danych'
          }
        >
          <CheckCircle2 className="icon-success" />
          <span>{closingIncident ? 'Zamykanie...' : 'Zakończ akcję'}</span>
        </button>
        <div className="tool-divider" />
        <button 
          onClick={onSendIncident}
          disabled={
            !selectedIncidentId ||
            sendingIncident ||
            !canManageIncidentActions ||
            selectedIncident?.status === 'END' ||
            !!selectedIncident?.notified
          }
          className="tool-btn"
          title={
            selectedIncident?.status === 'END'
              ? 'Zdarzenie jest już zakończone'
              : !canManageIncidentActions
                ? 'Brak uprawnień do wysyłania komunikatów o wyjeździe'
                : 'Wyślij push „wóz wyjechał” do strażaków w drodze'
          }
        >
          <BellRing className="icon-info" />
          <span>{sendingIncident ? 'Wysyłanie...' : selectedIncident?.notified ? 'Powiadomiono o wyjeździe' : 'Powiadom o wyjeździe (push)'}</span>
        </button>
        <div className="tool-divider" />
        <button 
          type="button"
          onClick={() => {
            if (selectedIncidentId) {
              onOpenMap(selectedIncidentId);
            } else {
              onOpenMap();
            }
          }}
          className="btn-danger-soft-strong"
          title="Pokaż aktywne zdarzenia i ratowników na mapie operacyjnej"
        >
          <Navigation className="icon-danger" />
          <span>Mapa GPS</span>
          {activeIncidentsCount > 0 && (
            <span className="badge-live-sm">{activeIncidentsCount} LIVE</span>
          )}
        </button>

        <div className="search-box">
          <Search className="icon-muted-xs" />
          <input 
            type="text" 
            placeholder="Filtruj tabelę..." 
            value={searchTerm}
            onChange={(e) => setSearchTerm(e.target.value)}
            className="search-input"
          />
        </div>
      </div>

      {flashMsg && (
        <div className="flash-bar">
          <CheckCircle2 className="icon-success-solid" />
          <span>{flashMsg}</span>
        </div>
      )}

      {incidentsError && (
        <div className="notice-inline-error">
          <AlertTriangle className="icon-danger-shrink" />
          <span>{incidentsError}</span>
        </div>
      )}

      <div ref={splitter.containerRef} className="panel-workarea">
        <div className="table-scroll">
          <table className="data-table">
            <thead>
              <tr className="table-head">
                <th className="th-index">#</th>
                <th className="th-narrow">Kategoria</th>
                <th className="th-medium">Podkategoria</th>
                <th className="th">Opis / Sytuacja</th>
                <th className="th-date">Czas zdarzenia</th>
                <th className="th-wide">Adres / Lokalizacja</th>
                <th className="th-narrow-center">Status</th>
              </tr>
            </thead>
            <tbody>
              {incidentsLoading && filteredIncidents.length === 0 && (
                <tr className="tr">
                  <td className="td-center" colSpan={7}>
                    Ładowanie dziennika zdarzeń z serwera...
                  </td>
                </tr>
              )}
              {!incidentsLoading && filteredIncidents.length === 0 && (
                <tr className="tr">
                  <td className="td-center-muted" colSpan={7}>
                    {incidents.length === 0
                      ? 'Brak zdarzeń w bazie danych.'
                      : 'Brak zdarzeń spełniających kryteria filtrowania.'}
                  </td>
                </tr>
              )}
              {filteredIncidents.map((inc, index) => {
                const isSelected = selectedIncidentId === inc.id;
                const rowClass = isSelected ? 'tr tr-selected' : index % 2 === 1 ? 'tr tr-alt' : 'tr';
                const memberState = incidentMembersState[inc.id];
                const isExpanded = !!memberState?.expanded;
                return (
                  <React.Fragment key={inc.id}>
                    <tr
                      onClick={() => {
                        setSelectedIncidentId(inc.id);
                        onToggleIncidentMembers(inc.id);
                      }}
                      className={rowClass}
                      title="Kliknij, aby rozwinąć listę członków zdarzenia"
                    >
                      <td className="td-idx">
                        <span className="inline-row">
                          {isExpanded ? (
                            <ChevronDown className="icon-info-xs" />
                          ) : (
                            <ChevronRight className="icon-muted-xs2" />
                          )}
                          {index + 1}
                        </span>
                      </td>
                      <td className="td">
                        <span className={`badge-cat-${inc.main_category}`}>
                          {MAIN_CATEGORY_LABELS[inc.main_category]}
                        </span>
                      </td>
                      <td className="td-strong">{inc.sub_category}</td>
                      <td className="td-clip">{inc.description}</td>
                      <td className="td-center-nowrap">
                        {formatIncidentTime(inc.incident_time)}
                      </td>
                      <td className="td">
                        <div>{inc.address}</div>
                        <div className={isSelected ? 'row-time-selected' : 'row-time' }>
                          {inc.latitude.toFixed(6)}, {inc.longitude.toFixed(6)}
                        </div>
                      </td>
                      <td className="td-center">
                        <div className="status-cell">
                          <span className={inc.status === 'ACTIVE' ? 'badge-live' : 'badge-done'}>
                            {STATUS_LABELS[inc.status]}
                          </span>
                          {inc.status === 'ACTIVE' && (
                            <button
                              type="button"
                              onClick={(e) => {
                                e.stopPropagation();
                                onOpenMap(inc.id);
                              }}
                              className="btn-map-link"
                              title="Pokaż to zdarzenie i pozycje ratowników na mapie"
                            >
                              <Navigation className="icon-danger-xs" />
                              <span>Mapa</span>
                            </button>
                          )}
                        </div>
                      </td>
                    </tr>

                    {isExpanded && (
                      <tr>
                        <td colSpan={7} className="td-nopad">
                          <div className="member-list-panel">
                            <div className="member-list-head">
                              <Users className="icon-info" />
                              <span>Członkowie zdarzenia ({memberState?.users.length ?? 0})</span>
                              <span className="member-list-hint">
                                — strażacy, którzy potwierdzili udział lub są na miejscu
                              </span>
                            </div>

                            {memberState?.loading ? (
                              <div className="member-list-note">
                                Ładowanie listy członków...
                              </div>
                            ) : memberState?.error ? (
                              <div className="member-list-error">
                                <AlertTriangle className="icon-xs-shrink" />
                                <span>{memberState.error}</span>
                              </div>
                            ) : !memberState || memberState.users.length === 0 ? (
                              <div className="member-list-note">
                                Brak potwierdzonych członków przy tym zdarzeniu.
                              </div>
                            ) : (
                              <div className="member-chip-list">
                                {memberState.users.map((usr, uIdx) => {
                                  const isOnScene = usr.attendance_status === 'on_scene';
                                  return (
                                    <div
                                      key={`${inc.id}-${usr.full_name}-${uIdx}`}
                                      className="member-card"
                                    >
                                      <span
                                        className={isOnScene ? 'dot-onscene-sm' : 'dot-route-sm'}
                                      />
                                      <div className="member-chip-body">
                                        <span className="member-name">
                                          {usr.full_name}
                                        </span>
                                        <span className="member-role">
                                          {(usr.roles || []).join(', ') || 'Strażak'}
                                        </span>
                                      </div>
                                      <span
                                        className={isOnScene ? 'member-status-onscene' : 'member-status-route'}
                                      >
                                        {isOnScene ? 'Na miejscu' : 'W drodze'}
                                      </span>
                                      {usr.confirmed_at && (
                                        <span className="member-time">
                                          {new Date(usr.confirmed_at).toLocaleTimeString('pl-PL', {
                                            hour: '2-digit',
                                            minute: '2-digit',
                                          })}
                                        </span>
                                      )}
                                    </div>
                                  );
                                })}
                              </div>
                            )}
                          </div>
                        </td>
                      </tr>
                    )}
                  </React.Fragment>
                );
              })}
            </tbody>
          </table>
        </div>

        <div
          onMouseDown={splitter.onMouseDown}
          onTouchStart={splitter.onTouchStart}
          className={splitter.isDragging ? 'splitter-handle-active-red' : 'splitter-handle'}
          title="Przeciągnij w pionie, aby zmienić proporcje tabeli i formularza"
        >
          <div className="splitter-grip">
            <span className="splitter-dot" />
            <span className="splitter-dot" />
            <span className="splitter-dot" />
            <span className="splitter-dot" />
            <span className="splitter-dot" />
          </div>
        </div>

        <div
          style={{ height: `${splitter.bottomHeight}px`, maxHeight: 'calc(100% - 130px)' }}
          className="panel-bottom"
        >
          <div className="panel-bottom-head-red">
            <div className="panel-bottom-title">
              <Flame className="icon-amber" />
              <span>Rejestracja i Dysponowanie Zdarzenia (Panel Systemowy)</span>
            </div>
            <div className="meta-row-xs">
              {canCreateIncident ? (
                <span className="map-meta-pill-live">
                  <ShieldCheck className="icon-amber-xs" />
                  Uprawnienia: System (alarm)
                </span>
              ) : (
                <span className="map-meta-pill-muted">
                  <Lock className="icon-neutral-xs" />
                  Wymagane konto systemowe
                </span>
              )}
            </div>
          </div>

          {canCreateIncident ? (
            <div className="panel-form-body">
              <form onSubmit={onCreateIncidentSubmit} className="incident-form">
                <div className="form-grid-3">
                  <div className="field-inline">
                    <label className="form-label-fixed">
                      Kategoria:
                    </label>
                    <select
                      value={newIncForm.main_category}
                      onChange={e => setNewIncForm({ ...newIncForm, main_category: e.target.value as MainCategory })}
                      className="field-compact"
                    >
                      <option value="F">F - Pożar</option>
                      <option value="LT">LT - Miejscowe zagrożenie</option>
                      <option value="A">A - Wypadek drogowy</option>
                      <option value="M">M - Zdarzenie medyczne</option>
                      <option value="FA">FA - Fałszywy alarm</option>
                    </select>
                  </div>

                  <div className="field-inline">
                    <label className="form-label-fixed">
                      Podkategoria:
                    </label>
                    <input
                      type="text"
                      required
                      value={newIncForm.sub_category}
                      onChange={e => setNewIncForm({ ...newIncForm, sub_category: e.target.value })}
                      placeholder="np. Budynek mieszkalny"
                      className="field-compact-mono"
                    />
                  </div>

                  <div className="field-inline">
                    <label className="form-label-fixed">
                      Czas zdarzenia:
                    </label>
                    <input
                      type="datetime-local"
                      required
                      value={newIncForm.incident_time}
                      onChange={e => setNewIncForm({ ...newIncForm, incident_time: e.target.value })}
                      className="field-compact-mono"
                    />
                  </div>
                </div>

                <div className="form-grid-12">
                  <div className="col-6-inline">
                    <label className="form-label-fixed">
                      Adres / Miejsce:
                    </label>
                    <input
                      type="text"
                      required
                      value={newIncForm.address}
                      onChange={e => setNewIncForm({ ...newIncForm, address: e.target.value })}
                      placeholder="Miejscowość, ulica, nr domu / km trasy"
                      className="field-compact-mono"
                    />
                  </div>

                  <div className="col-3-inline">
                    <label className="form-label-fixed-sm">
                      Lat:
                    </label>
                    <input
                      type="number"
                      step="any"
                      required
                      value={newIncForm.latitude}
                      onChange={e => setNewIncForm({ ...newIncForm, latitude: e.target.value })}
                      placeholder="52.406370"
                      className="field-compact-mono"
                    />
                  </div>

                  <div className="col-3-inline">
                    <label className="form-label-fixed-sm">
                      Lng:
                    </label>
                    <input
                      type="number"
                      step="any"
                      required
                      value={newIncForm.longitude}
                      onChange={e => setNewIncForm({ ...newIncForm, longitude: e.target.value })}
                      placeholder="16.925167"
                      className="field-compact-mono"
                    />
                    <button
                      type="button"
                      onClick={onFillFirehouseCoords}
                      className="tool-btn-compact-nowrap"
                      title="Wstaw współrzędne remizy"
                    >
                      <MapPin className="icon-danger-xs" />
                      <span>Remiza</span>
                    </button>
                  </div>
                </div>

                <div className="field-inline-top">
                  <label className="form-label-fixed-top">
                    Opis sytuacji:
                  </label>
                  <textarea
                    rows={2}
                    value={newIncForm.description}
                    onChange={e => setNewIncForm({ ...newIncForm, description: e.target.value })}
                    placeholder="Zadysponowane zastępy, rodzaj zagrożenia, poszkodowani..."
                    className="field-textarea"
                  />
                </div>

                <div className="form-actions">
                  <span className="form-actions-note">
                    <Radio className="icon-danger" />
                    <span>Backend automatycznie wyśle powiadomienie alarmowe PUSH do strażaków w gotowości (FCM).</span>
                  </span>

                  <div className="row-gap-2">
                    <button
                      type="button"
                      onClick={onResetIncidentForm}
                      className="tool-btn"
                    >
                      Wyczyść
                    </button>

                    <button
                      type="submit"
                      disabled={creatingIncident}
                      className="btn-dispatch"
                    >
                      <Flame className="icon-amber" />
                      <span>{creatingIncident ? 'Rejestrowanie...' : 'Zarejestruj i zadysponuj alarm'}</span>
                    </button>
                  </div>
                </div>

                {incidentFormError && (
                  <div className="inline-alert-error">
                    <AlertTriangle className="icon-danger-xs-shrink" />
                    <span>{incidentFormError}</span>
                  </div>
                )}
                {incidentFormSuccess && (
                  <div className="inline-alert-success">
                    <CheckCircle2 className="icon-success-sm" />
                    <span>{incidentFormSuccess}</span>
                  </div>
                )}
              </form>
            </div>
          ) : (
            <div className="notice-warn-inline">
              <Lock className="icon-empty" />
              <div>
                <div className="notice-title">
                  Rejestracja incydentów wymaga odpowiednich uprawnień
                </div>
                <div className="member-list-note-offset">
                  Twoje obecne konto ({currentUser?.full_name}) nie ma uprawnień do wywoływania alarmów (wymagana rola: System, Administrator, Prezes lub Naczelnik).
                </div>
              </div>
            </div>
          )}
        </div>
      </div>

      <div className="win-footer">
        <div>
          Łącznie zdarzeń w bazie: <span className="panel-footer-strong">{incidents.length}</span> | Aktywnych (w toku): <span className="panel-footer-alert">{activeIncidentsCount}</span> | Wyjazd wozu (push): <span className="panel-footer-strong">{incidents.filter(i => i.notified).length}</span>
        </div>
        <div>Zalogowano: {currentUser.full_name}</div>
      </div>
    </div>
  );
};
