import React from 'react';
import {
  Users,
  Edit3,
  Trash2,
  Search,
  CheckCircle2,
  X,
  Mail,
  RefreshCw,
  UserPlus,
  Send,
  AlertTriangle,
  Lock,
  ShieldBan,
  ShieldCheck,
  ChevronLeft,
  ChevronRight,
  Phone,
} from 'lucide-react';
import type {
  AdminUser,
  AdminUsersQuery,
  AuthUser,
  PaginationMeta,
  PendingInvitation,
} from '../api';
import { INVITATION_ROLES, hasAdminRole } from '../api';
import type { useVerticalSplitter } from '../types';
import { formatDateTime } from '../types';

export interface UsersViewProps {
  users: AdminUser[];
  usersMeta: PaginationMeta;
  usersLoading: boolean;
  usersError: string;
  canManageUsers: boolean;
  filters: AdminUsersQuery;
  onChangeFilters: (next: Partial<AdminUsersQuery>) => void;
  onResetFilters: () => void;
  onRefreshUsers: (showFlash?: boolean) => void;
  selectedUserId: number | null;
  setSelectedUserId: (id: number | null) => void;
  flashMsg: string;
  onOpenEditUser: () => void;
  onToggleBlockUser: (user: AdminUser) => void;
  togglingBlockUserId: number | null;
  onCloseView: () => void;
  currentUser: AuthUser;
  invitationsList: PendingInvitation[];
  invitationsLoading: boolean;
  onFetchInvitations: (showFlash?: boolean) => void;
  inviteEmail: string;
  setInviteEmail: (email: string) => void;
  inviteRole: number;
  setInviteRole: (role: number) => void;
  sendingInvite: boolean;
  onSendInvitation: (e: React.FormEvent) => void;
  onDeleteInvitation: (id: number) => void;
  deletingInviteId: number | null;
  inviteError: string;
  inviteSuccess: string;
  splitter: ReturnType<typeof useVerticalSplitter>;
}

function getRoleBadgeClass(roleName: string): string {
  if (roleName === 'admin') return 'badge-role-admin';
  if (['president', 'vicepresident', 'chief', 'chiefassistent', 'quartermaster', 'treasurer'].includes(roleName)) {
    return 'badge-role-dyspozytor';
  }
  if (['captain', 'driver', 'lifeguard'].includes(roleName)) {
    return 'badge-role-dowodca';
  }
  return 'badge-role-strazak';
}

export const UsersView: React.FC<UsersViewProps> = ({
  users,
  usersMeta,
  usersLoading,
  usersError,
  canManageUsers,
  filters,
  onChangeFilters,
  onResetFilters,
  onRefreshUsers,
  selectedUserId,
  setSelectedUserId,
  flashMsg,
  onOpenEditUser,
  onToggleBlockUser,
  togglingBlockUserId,
  onCloseView,
  currentUser,
  invitationsList,
  invitationsLoading,
  onFetchInvitations,
  inviteEmail,
  setInviteEmail,
  inviteRole,
  setInviteRole,
  sendingInvite,
  onSendInvitation,
  onDeleteInvitation,
  deletingInviteId,
  inviteError,
  inviteSuccess,
  splitter,
}) => {
  const selectedUser = users.find(u => u.id === selectedUserId) ?? null;
  const isCurrentUserAdmin = hasAdminRole(currentUser);
  const selectedIsSelf = selectedUser ? selectedUser.id === currentUser.id : false;
  const selectedIsProtectedAdmin = selectedUser
    ? (selectedUser.role_names || []).includes('admin') && !isCurrentUserAdmin
    : false;

  const hasActiveFilters = Boolean(
    (filters.search && filters.search.trim()) ||
    filters.role ||
    filters.readiness_status ||
    filters.is_active
  );

  const handleFocusInviteForm = () => {
    const input = document.getElementById('invite-email-input') as HTMLInputElement | null;
    if (input) {
      input.focus();
    }
  };

  return (
    <div className="win-window">
      <div className="win-head">
        <div className="win-head-title">
          <Users className="icon-sm" />
          <span>Zarządzanie Użytkownikami i Obsadą (Ewidencja OSP)</span>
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
          onClick={() => onRefreshUsers(true)}
          disabled={usersLoading || !canManageUsers}
          className="tool-btn"
          title="Pobierz aktualną listę z serwera"
        >
          <RefreshCw className={usersLoading ? 'icon-info-spin' : 'icon-info'} />
          <span>Odśwież</span>
        </button>

        <button 
          onClick={handleFocusInviteForm}
          disabled={!canManageUsers}
          className="tool-btn"
          title="Wyślij zaproszenie do nowego strażaka (dolny panel)"
        >
          <UserPlus className="icon-success" />
          <span>Zaproś członka</span>
        </button>

        <div className="tool-divider" />

        <button 
          onClick={onOpenEditUser}
          disabled={!selectedUser || !canManageUsers}
          className="tool-btn"
          title="Edytuj dane, adres, gotowość i role wybranego strażaka"
        >
          <Edit3 className="icon-info" />
          <span>Edytuj (Modyfikuj)</span>
        </button>

        <button 
          onClick={() => selectedUser && onToggleBlockUser(selectedUser)}
          disabled={!selectedUser || !canManageUsers || selectedIsSelf || selectedIsProtectedAdmin || togglingBlockUserId === selectedUser?.id}
          className="tool-btn"
          title={
            selectedIsSelf
              ? 'Nie możesz zablokować własnego konta'
              : selectedIsProtectedAdmin
              ? 'Edycja/blokada Administratora wymaga roli Administrator'
              : selectedUser?.is_active
              ? 'Zablokuj konto (wylogowuje ze wszystkich urządzeń i wyłącza FCM)'
              : 'Odblokuj konto strażaka'
          }
        >
          {selectedUser && !selectedUser.is_active ? (
            <>
              <ShieldCheck className="icon-success" />
              <span>{togglingBlockUserId === selectedUser.id ? 'Odblokowywanie...' : 'Odblokuj konto'}</span>
            </>
          ) : (
            <>
              <ShieldBan className="icon-danger" />
              <span>{togglingBlockUserId === selectedUser?.id ? 'Blokowanie...' : 'Zablokuj konto'}</span>
            </>
          )}
        </button>

        <div className="search-box">
          <Search className="icon-muted-xs" />
          <input 
            type="text" 
            placeholder="Szukaj: imię, e-mail, tel., adres..." 
            value={filters.search || ''}
            onChange={(e) => onChangeFilters({ search: e.target.value, page: 1 })}
            disabled={!canManageUsers}
            className="search-input"
          />
          {filters.search && (
            <button
              type="button"
              onClick={() => onChangeFilters({ search: '', page: 1 })}
              className="icon-btn-muted"
              title="Wyczyść szukanie"
            >
              <X className="icon-xs2" />
            </button>
          )}
        </div>
      </div>

      {canManageUsers && (
        <div className="panel-filters">
          <div className="field-inline">
            <span className="filter-label">Rola:</span>
            <select
              value={filters.role || ''}
              onChange={(e) => onChangeFilters({ role: e.target.value, page: 1 })}
              className="field-filter"
            >
              <option value="">Wszystkie role</option>
              {INVITATION_ROLES.map(r => (
                <option key={r.id} value={r.name}>{r.label}</option>
              ))}
            </select>
          </div>

          <div className="field-inline">
            <span className="filter-label">Gotowość:</span>
            <select
              value={filters.readiness_status || ''}
              onChange={(e) => onChangeFilters({ readiness_status: e.target.value as '' | 'active' | 'in_active', page: 1 })}
              className="field-filter"
            >
              <option value="">Wszystkie</option>
              <option value="active">Gotowy do wyjazdu</option>
              <option value="in_active">Niedostępny</option>
            </select>
          </div>

          <div className="field-inline">
            <span className="filter-label">Konto:</span>
            <select
              value={filters.is_active || ''}
              onChange={(e) => onChangeFilters({ is_active: e.target.value as '' | 'true' | 'false', page: 1 })}
              className="field-filter"
            >
              <option value="">Wszystkie</option>
              <option value="true">Aktywne</option>
              <option value="false">Zablokowane</option>
            </select>
          </div>

          {hasActiveFilters && (
            <button
              type="button"
              onClick={onResetFilters}
              className="tool-btn-compact-right"
            >
              <X className="icon-xs" />
              <span>Wyczyść filtry</span>
            </button>
          )}
        </div>
      )}

      {flashMsg && (
        <div className="flash-bar">
          <CheckCircle2 className="icon-success" />
          <span>{flashMsg}</span>
        </div>
      )}

      <div ref={splitter.containerRef} className="panel-workarea">
        <div className="table-scroll-col">
          {!canManageUsers ? (
            <div className="notice-warn">
              <Lock className="icon-warn-lg" />
              <div className="notice-stack">
                <div className="notice-title">
                  Brak uprawnień zarządu do wyświetlania listy użytkowników
                </div>
                <p className="notice-text">
                  Dostęp do ewidencji członków OSP (<code>GET /api/admin/users</code>) posiadają wyłącznie role zarządu:
                  Administrator, Prezes, Zastępca Prezesa, Naczelnik, Zastępca Naczelnika, Gospodarz i Skarbnik.
                </p>
                <div className="notice-meta">
                  Twoje role: <strong>{(currentUser.roles || []).join(', ') || '—'}</strong>
                </div>
              </div>
            </div>
          ) : usersError ? (
            <div className="notice-error">
              <div className="notice-error-text">
                <AlertTriangle className="icon-danger-md" />
                <span>{usersError}</span>
              </div>
              <button
                type="button"
                onClick={() => onRefreshUsers(true)}
                className="tool-btn-sm"
              >
                Spróbuj ponownie
              </button>
            </div>
          ) : (
            <>
              <div className="table-scroll">
                <table className="data-table">
                  <thead>
                    <tr className="table-head">
                      <th className="th-index">#</th>
                      <th className="th">Imię i Nazwisko</th>
                      <th className="th-email">E-mail / Telefon</th>
                      <th className="th">Role w jednostce</th>
                      <th className="th-status">Gotowość</th>
                      <th className="th-narrow-center">Konto</th>
                    </tr>
                  </thead>
                  <tbody>
                    {usersLoading && users.length === 0 ? (
                      <tr>
                        <td colSpan={6} className="empty-cell">
                          Pobieranie ewidencji strażaków z serwera...
                        </td>
                      </tr>
                    ) : users.length === 0 ? (
                      <tr>
                        <td colSpan={6} className="empty-cell-italic">
                          Brak użytkowników spełniających wybrane kryteria filtrowania.
                        </td>
                      </tr>
                    ) : (
                      users.map((user, index) => {
                        const isSelected = selectedUserId === user.id;
                        const rowClass = isSelected ? 'tr tr-selected' : index % 2 === 1 ? 'tr tr-alt' : 'tr';
                        const rowNumber = (usersMeta.current_page - 1) * usersMeta.per_page + index + 1;

                        return (
                          <tr 
                            key={user.id}
                            onClick={() => setSelectedUserId(user.id)}
                            onDoubleClick={onOpenEditUser}
                            className={rowClass}
                          >
                            <td className="td-idx">{rowNumber}</td>
                            <td className="td">
                              <div className="user-name-cell">
                                <span>{user.full_name}</span>
                                {user.id === currentUser.id && (
                                  <span className={`px-1 py-0 text-[9px] rounded border font-sans ${
                                    isSelected
                                      ? 'bg-white/20 text-white border-white/40'
                                      : 'bg-blue-50 dark:bg-blue-950/70 text-blue-700 dark:text-blue-300 border-blue-300 dark:border-blue-700'
                                  }`}>
                                    Ty
                                  </span>
                                )}
                              </div>
                              {user.address?.formatted && (
                                <div className={isSelected ? 'row-sub-selected' : 'row-sub'}>
                                  {user.address.formatted}
                                </div>
                              )}
                            </td>
                            <td className="td">
                              <div className="td-login-clip">{user.email || '—'}</div>
                              <div className={`text-[10px] flex items-center gap-1 ${
                                isSelected ? 'text-blue-100' : 'text-neutral-500 dark:text-slate-400'
                              }`}>
                                <Phone className="icon-xs-shrink2" />
                                <span>{user.phone_number || 'Brak telefonu'}</span>
                              </div>
                            </td>
                            <td className="td">
                              <div className="role-chip-list">
                                {(user.roles || []).length > 0 ? (
                                  user.roles.map(role => (
                                    <span
                                      key={role.id}
                                      className={getRoleBadgeClass(role.name)}
                                    >
                                      {role.display_name}
                                    </span>
                                  ))
                                ) : (
                                  <span className="text-muted-xs">—</span>
                                )}
                              </div>
                            </td>
                            <td className="td-center">
                              <span className={`badge badge-status ${
                                user.readiness_status === 'active' ? 'badge-on' : 'badge-off'
                              }`}>
                                {user.readiness_status === 'active' ? 'Gotowy' : 'Niedostępny'}
                              </span>
                            </td>
                            <td className="td-center" title={user.last_login ? `Ostatnie logowanie: ${formatDateTime(user.last_login)}` : 'Brak logowania'}>
                              <span className={`badge badge-status ${
                                user.is_active ? 'badge-done' : 'badge-cat-F'
                              }`}>
                                {user.is_active ? 'Aktywne' : 'Zablokowane'}
                              </span>
                            </td>
                          </tr>
                        );
                      })
                    )}
                  </tbody>
                </table>
              </div>

              {usersMeta.last_page > 1 && (
                <div className="panel-footer">
                  <span className="text-muted">
                    Strona {usersMeta.current_page} z {usersMeta.last_page} (łącznie: {usersMeta.total})
                  </span>
                  <div className="field-inline">
                    <button
                      type="button"
                      disabled={usersMeta.current_page <= 1 || usersLoading}
                      onClick={() => onChangeFilters({ page: usersMeta.current_page - 1 })}
                      className="tool-btn-xs"
                    >
                      <ChevronLeft className="icon-xs2" />
                      <span>Poprzednia</span>
                    </button>
                    <button
                      type="button"
                      disabled={usersMeta.current_page >= usersMeta.last_page || usersLoading}
                      onClick={() => onChangeFilters({ page: usersMeta.current_page + 1 })}
                      className="tool-btn-xs"
                    >
                      <span>Następna</span>
                      <ChevronRight className="icon-xs2" />
                    </button>
                  </div>
                </div>
              )}
            </>
          )}
        </div>

        <div
          onMouseDown={splitter.onMouseDown}
          onTouchStart={splitter.onTouchStart}
          className={splitter.isDragging ? 'splitter-handle-active' : 'splitter-handle'}
          title="Przeciągnij w pionie, aby zmienić proporcje tabeli i modułu zaproszeń"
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
          <div className="panel-bottom-head-blue">
            <div className="panel-bottom-title">
              <Mail className="icon-sm" />
              <span>Aktualne Zaproszenia do Jednostki (Wiszące w systemie)</span>
              <span className="badge-count-pill">
                {invitationsList.length}
              </span>
            </div>
            <div className="field-inline">
              <button
                onClick={() => onFetchInvitations(false)}
                disabled={invitationsLoading || !canManageUsers}
                className="tool-btn-compact"
                title="Odśwież listę oczekujących zaproszeń"
              >
                <RefreshCw className={invitationsLoading ? 'icon-refresh-spin' : 'icon-refresh'} />
                <span>{invitationsLoading ? 'Pobieranie...' : 'Odśwież listę'}</span>
              </button>
            </div>
          </div>

          <div className="panel-form">
            <form onSubmit={onSendInvitation} className="meta-inline">
              <span className="panel-bottom-title-dark">
                <UserPlus className="icon-map" />
                Nowe zaproszenie:
              </span>
              
              <div className="field-inline-grow">
                <label className="form-label-sm">
                  E-mail:
                </label>
                <input
                  id="invite-email-input"
                  type="email"
                  required
                  value={inviteEmail}
                  onChange={e => setInviteEmail(e.target.value)}
                  disabled={!canManageUsers}
                  placeholder="np. nowystrazak@osp.pl"
                  className="field-compact-mono-grow"
                />
              </div>

              <div className="field-inline">
                <label className="form-label-sm">
                  Rola:
                </label>
                <select
                  value={inviteRole}
                  onChange={e => setInviteRole(Number(e.target.value))}
                  disabled={!canManageUsers}
                  className="field-compact-sans"
                >
                  {INVITATION_ROLES
                    .filter(r => r.name !== 'admin' || isCurrentUserAdmin)
                    .map(r => (
                      <option key={r.id} value={r.id}>
                        {r.label}
                      </option>
                    ))
                  }
                </select>
              </div>

              <button
                type="submit"
                disabled={sendingInvite || !canManageUsers}
                className="btn-invite-send"
              >
                <Send className="icon-xs2" />
                <span>{sendingInvite ? 'Wysyłanie...' : 'Wyślij zaproszenie'}</span>
              </button>
            </form>

            {inviteError && (
              <div className="inline-alert-error">
                <AlertTriangle className="icon-danger-xs-shrink" />
                <span>{inviteError}</span>
              </div>
            )}
            {inviteSuccess && (
              <div className="inline-alert-success">
                <CheckCircle2 className="icon-success-sm" />
                <span>{inviteSuccess}</span>
              </div>
            )}
          </div>

          <div className="table-scroll">
            <table className="data-table">
              <thead>
                <tr className="table-head">
                  <th className="th-index">#</th>
                  <th className="th">Adres e-mail</th>
                  <th className="th-medium">Przypisana rola</th>
                  <th className="th-date-center">Ważność (do)</th>
                  <th className="th-date-center">Status</th>
                  <th className="th-status">Akcje</th>
                </tr>
              </thead>
              <tbody>
                {invitationsList.length === 0 ? (
                  <tr>
                    <td colSpan={6} className="empty-cell-italic">
                      Brak wiszących zaproszeń w systemie. Użyj powyższego formularza, aby wysłać nowe zaproszenie.
                    </td>
                  </tr>
                ) : (
                  invitationsList.map((inv, idx) => {
                    const isExp = inv.expires_at ? new Date(inv.expires_at).getTime() < Date.now() : false;
                    return (
                      <tr key={inv.id} className={idx % 2 === 1 ? 'tr-alt' : 'tr'}>
                        <td className="td-idx">{idx + 1}</td>
                        <td className="cell-email">{inv.email}</td>
                        <td className="td">
                          <span className="badge-role-strazak">
                            {inv.role_name || INVITATION_ROLES.find(r => r.id === inv.role_id)?.label || 'Strażak'}
                          </span>
                        </td>
                        <td className="cell-date-muted">
                          {formatDateTime(inv.expires_at)}
                        </td>
                        <td className="td-center">
                          {isExp ? (
                            <span className="badge-cat-F">Wygasło</span>
                          ) : (
                            <span className="badge-pending">
                              Oczekuje w systemie
                            </span>
                          )}
                        </td>
                        <td className="td-center">
                          <button
                            onClick={() => onDeleteInvitation(inv.id)}
                            disabled={deletingInviteId === inv.id}
                            className="btn-row-action-danger"
                            title="Usuń / Anuluj to zaproszenie"
                          >
                            <Trash2 className="icon-danger-xs" />
                            <span>{deletingInviteId === inv.id ? 'Usuwanie...' : 'Usuń'}</span>
                          </button>
                        </td>
                      </tr>
                    );
                  })
                )}
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div className="win-footer">
        <div>
          Użytkowników w jednostce: <span className="panel-footer-strong">{usersMeta.total}</span> | Widocznych: <span className="panel-footer-strong">{users.length}</span> | Zaznaczono: <span className="panel-footer-strong">{selectedUserId ? '1' : '0'}</span> | Zaproszeń: <span className="text-pending-count">{invitationsList.length}</span>
        </div>
        <div>Zalogowano: {currentUser.full_name}</div>
      </div>
    </div>
  );
};
