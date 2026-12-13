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
      {/* Pasek Tytułowy Okna */}
      <div className="win-head">
        <div className="win-head-title">
          <Users className="w-3.5 h-3.5" />
          <span>Zarządzanie Użytkownikami i Obsadą (Ewidencja OSP)</span>
        </div>
        <div className="win-head-btns">
          <button 
            onClick={onCloseView}
            title="Zamknij kartę"
            className="title-btn title-btn-close cursor-pointer"
          >
            <X className="w-2.5 h-2.5"/>
          </button>
        </div>
      </div>

      {/* Pasek Narzędziowy */}
      <div className="toolbar">
        <button 
          onClick={() => onRefreshUsers(true)}
          disabled={usersLoading || !canManageUsers}
          className="tool-btn cursor-pointer disabled:opacity-50"
          title="Pobierz aktualną listę z serwera"
        >
          <RefreshCw className={`w-3.5 h-3.5 text-blue-600 dark:text-blue-400 ${usersLoading ? 'animate-spin' : ''}`} />
          <span>Odśwież</span>
        </button>

        <button 
          onClick={handleFocusInviteForm}
          disabled={!canManageUsers}
          className="tool-btn cursor-pointer disabled:opacity-50"
          title="Wyślij zaproszenie do nowego strażaka (dolny panel)"
        >
          <UserPlus className="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400" />
          <span>Zaproś członka</span>
        </button>

        <div className="tool-divider" />

        <button 
          onClick={onOpenEditUser}
          disabled={!selectedUser || !canManageUsers}
          className="tool-btn cursor-pointer disabled:opacity-50"
          title="Edytuj dane, adres, gotowość i role wybranego strażaka"
        >
          <Edit3 className="w-3.5 h-3.5 text-blue-600 dark:text-blue-400" />
          <span>Edytuj (Modyfikuj)</span>
        </button>

        <button 
          onClick={() => selectedUser && onToggleBlockUser(selectedUser)}
          disabled={!selectedUser || !canManageUsers || selectedIsSelf || selectedIsProtectedAdmin || togglingBlockUserId === selectedUser?.id}
          className="tool-btn cursor-pointer disabled:opacity-50"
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
              <ShieldCheck className="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400" />
              <span>{togglingBlockUserId === selectedUser.id ? 'Odblokowywanie...' : 'Odblokuj konto'}</span>
            </>
          ) : (
            <>
              <ShieldBan className="w-3.5 h-3.5 text-red-600 dark:text-red-400" />
              <span>{togglingBlockUserId === selectedUser?.id ? 'Blokowanie...' : 'Zablokuj konto'}</span>
            </>
          )}
        </button>

        <div className="search-box">
          <Search className="w-3 h-3 text-neutral-400 dark:text-slate-400" />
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
              className="text-neutral-400 hover:text-neutral-700 dark:hover:text-slate-200 cursor-pointer"
              title="Wyczyść szukanie"
            >
              <X className="w-3 h-3" />
            </button>
          )}
        </div>
      </div>

      {/* Pasek Filtrów API */}
      {canManageUsers && (
        <div className="bg-[#f7f7f7] dark:bg-[#0f172a] border-b border-[#d0d0d0] dark:border-slate-700 px-2 py-1 flex flex-wrap items-center gap-2 text-[11px]">
          <div className="flex items-center gap-1">
            <span className="text-neutral-500 dark:text-slate-400 text-[10px] font-semibold">Rola:</span>
            <select
              value={filters.role || ''}
              onChange={(e) => onChangeFilters({ role: e.target.value, page: 1 })}
              className="field-input py-0 px-1.5 text-[11px] h-5"
            >
              <option value="">Wszystkie role</option>
              {INVITATION_ROLES.map(r => (
                <option key={r.id} value={r.name}>{r.label}</option>
              ))}
            </select>
          </div>

          <div className="flex items-center gap-1">
            <span className="text-neutral-500 dark:text-slate-400 text-[10px] font-semibold">Gotowość:</span>
            <select
              value={filters.readiness_status || ''}
              onChange={(e) => onChangeFilters({ readiness_status: e.target.value as '' | 'active' | 'in_active', page: 1 })}
              className="field-input py-0 px-1.5 text-[11px] h-5"
            >
              <option value="">Wszystkie</option>
              <option value="active">Gotowy do wyjazdu</option>
              <option value="in_active">Niedostępny</option>
            </select>
          </div>

          <div className="flex items-center gap-1">
            <span className="text-neutral-500 dark:text-slate-400 text-[10px] font-semibold">Konto:</span>
            <select
              value={filters.is_active || ''}
              onChange={(e) => onChangeFilters({ is_active: e.target.value as '' | 'true' | 'false', page: 1 })}
              className="field-input py-0 px-1.5 text-[11px] h-5"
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
              className="ml-auto tool-btn text-[10px] py-0 px-1.5 h-5 cursor-pointer"
            >
              <X className="w-2.5 h-2.5" />
              <span>Wyczyść filtry</span>
            </button>
          )}
        </div>
      )}

      {flashMsg && (
        <div className="flash-bar">
          <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400 shrink-0" />
          <span>{flashMsg}</span>
        </div>
      )}

      {/* Kontener Roboczy z Podziałem Pionowym (Splitter) */}
      <div ref={splitter.containerRef} className="flex-1 flex flex-col min-h-0 overflow-hidden bg-white dark:bg-[#161f2c]">
        {/* Górny Panel: Tabela zarejestrowanych strażaków / użytkowników */}
        <div className="flex-1 overflow-auto min-h-0 flex flex-col">
          {!canManageUsers ? (
            <div className="m-4 p-4 bg-[#f8f9fa] dark:bg-[#111827] border border-[#c0c0c0] dark:border-slate-700 rounded-xs flex items-start gap-3">
              <Lock className="w-5 h-5 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" />
              <div className="space-y-1">
                <div className="font-bold text-neutral-800 dark:text-slate-100 text-xs">
                  Brak uprawnień zarządu do wyświetlania listy użytkowników
                </div>
                <p className="text-[11px] text-neutral-600 dark:text-slate-400 leading-relaxed">
                  Dostęp do ewidencji członków OSP (<code>GET /api/admin/users</code>) posiadają wyłącznie role zarządu:
                  Administrator, Prezes, Zastępca Prezesa, Naczelnik, Zastępca Naczelnika, Gospodarz i Skarbnik.
                </p>
                <div className="text-[10px] font-mono text-neutral-500 dark:text-slate-400">
                  Twoje role: <strong>{(currentUser.roles || []).join(', ') || '—'}</strong>
                </div>
              </div>
            </div>
          ) : usersError ? (
            <div className="m-4 p-3 bg-red-50 dark:bg-red-950/50 border border-red-300 dark:border-red-700 rounded-xs flex items-center justify-between gap-3">
              <div className="flex items-center gap-2 text-red-800 dark:text-red-200 text-xs">
                <AlertTriangle className="w-4 h-4 text-red-600 dark:text-red-400 shrink-0" />
                <span>{usersError}</span>
              </div>
              <button
                type="button"
                onClick={() => onRefreshUsers(true)}
                className="tool-btn text-xs py-1 px-2.5 shrink-0 cursor-pointer"
              >
                Spróbuj ponownie
              </button>
            </div>
          ) : (
            <>
              <div className="flex-1 overflow-auto min-h-0">
                <table className="data-table">
                  <thead>
                    <tr className="table-head">
                      <th className="th w-10 text-center">#</th>
                      <th className="th">Imię i Nazwisko</th>
                      <th className="th w-52">E-mail / Telefon</th>
                      <th className="th">Role w jednostce</th>
                      <th className="th w-28 text-center">Gotowość</th>
                      <th className="th w-24 text-center">Konto</th>
                    </tr>
                  </thead>
                  <tbody>
                    {usersLoading && users.length === 0 ? (
                      <tr>
                        <td colSpan={6} className="p-6 text-center text-neutral-500 dark:text-slate-400 font-sans text-xs">
                          Pobieranie ewidencji strażaków z serwera...
                        </td>
                      </tr>
                    ) : users.length === 0 ? (
                      <tr>
                        <td colSpan={6} className="p-6 text-center text-neutral-500 dark:text-slate-400 font-sans text-xs italic">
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
                            <td className="td td-idx">{rowNumber}</td>
                            <td className="td">
                              <div className="font-semibold flex items-center gap-1.5">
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
                                <div className={`text-[10px] truncate max-w-xs ${
                                  isSelected ? 'text-blue-100' : 'text-neutral-500 dark:text-slate-400'
                                }`}>
                                  {user.address.formatted}
                                </div>
                              )}
                            </td>
                            <td className="td">
                              <div className="td-login truncate max-w-[200px]">{user.email || '—'}</div>
                              <div className={`text-[10px] flex items-center gap-1 ${
                                isSelected ? 'text-blue-100' : 'text-neutral-500 dark:text-slate-400'
                              }`}>
                                <Phone className="w-2.5 h-2.5 shrink-0" />
                                <span>{user.phone_number || 'Brak telefonu'}</span>
                              </div>
                            </td>
                            <td className="td">
                              <div className="flex flex-wrap gap-1 py-0.5">
                                {(user.roles || []).length > 0 ? (
                                  user.roles.map(role => (
                                    <span
                                      key={role.id}
                                      className={`badge badge-role font-sans ${getRoleBadgeClass(role.name)}`}
                                    >
                                      {role.display_name}
                                    </span>
                                  ))
                                ) : (
                                  <span className="text-[10px] text-neutral-400">—</span>
                                )}
                              </div>
                            </td>
                            <td className="td td-center">
                              <span className={`badge badge-status ${
                                user.readiness_status === 'active' ? 'badge-on' : 'badge-off'
                              }`}>
                                {user.readiness_status === 'active' ? 'Gotowy' : 'Niedostępny'}
                              </span>
                            </td>
                            <td className="td td-center" title={user.last_login ? `Ostatnie logowanie: ${formatDateTime(user.last_login)}` : 'Brak logowania'}>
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

              {/* Paginacja listy użytkowników jeśli > 1 strona */}
              {usersMeta.last_page > 1 && (
                <div className="bg-[#f0f0f0] dark:bg-[#111827] border-t border-[#d0d0d0] dark:border-slate-700 px-2 py-1 flex items-center justify-between text-[11px] font-mono shrink-0">
                  <span className="text-neutral-600 dark:text-slate-400">
                    Strona {usersMeta.current_page} z {usersMeta.last_page} (łącznie: {usersMeta.total})
                  </span>
                  <div className="flex items-center gap-1">
                    <button
                      type="button"
                      disabled={usersMeta.current_page <= 1 || usersLoading}
                      onClick={() => onChangeFilters({ page: usersMeta.current_page - 1 })}
                      className="tool-btn text-[10px] py-0 px-2 h-5 cursor-pointer disabled:opacity-40"
                    >
                      <ChevronLeft className="w-3 h-3" />
                      <span>Poprzednia</span>
                    </button>
                    <button
                      type="button"
                      disabled={usersMeta.current_page >= usersMeta.last_page || usersLoading}
                      onClick={() => onChangeFilters({ page: usersMeta.current_page + 1 })}
                      className="tool-btn text-[10px] py-0 px-2 h-5 cursor-pointer disabled:opacity-40"
                    >
                      <span>Następna</span>
                      <ChevronRight className="w-3 h-3" />
                    </button>
                  </div>
                </div>
              )}
            </>
          )}
        </div>

        {/* Belka regulacji wysokości paneli (Splitter) */}
        <div
          onMouseDown={splitter.onMouseDown}
          onTouchStart={splitter.onTouchStart}
          className={`h-2 bg-[#ece9d8] dark:bg-[#1e293b] border-y border-[#9c9a90] dark:border-slate-700 hover:bg-[#d8d4c7] dark:hover:bg-[#334155] active:bg-[#c0bcaf] dark:active:bg-[#475569] cursor-row-resize flex items-center justify-center select-none transition-colors group relative z-10 shrink-0 ${
            splitter.isDragging ? 'bg-[#c0bcaf] dark:bg-[#475569] shadow-inner ring-1 ring-blue-500' : ''
          }`}
          title="Przeciągnij w pionie, aby zmienić proporcje tabeli i modułu zaproszeń"
        >
          <div className="w-12 h-1 flex items-center justify-center gap-1 opacity-50 group-hover:opacity-100 transition-opacity">
            <span className="w-1 h-1 rounded-full bg-[#555] dark:bg-slate-400" />
            <span className="w-1 h-1 rounded-full bg-[#555] dark:bg-slate-400" />
            <span className="w-1 h-1 rounded-full bg-[#555] dark:bg-slate-400" />
            <span className="w-1 h-1 rounded-full bg-[#555] dark:bg-slate-400" />
            <span className="w-1 h-1 rounded-full bg-[#555] dark:bg-slate-400" />
          </div>
        </div>

        {/* Dolny Panel: Sekcja Zaproszeń do Jednostki (Wiszące w systemie) */}
        <div
          style={{ height: `${splitter.bottomHeight}px`, maxHeight: 'calc(100% - 130px)' }}
          className="bg-[#ece9d8] dark:bg-[#161f2c] flex flex-col shrink-0 overflow-hidden shadow-sm"
        >
          {/* Pasek Tytułowy Modułu Zaproszeń */}
          <div className="h-6 bg-gradient-to-r from-[#0a246a] via-[#104ba9] to-[#a6caf0] dark:from-[#0f172a] dark:via-[#1e3a5f] dark:to-[#1e293b] text-white px-2 flex items-center justify-between shadow-2xs select-none dark:border-b dark:border-slate-700">
            <div className="flex items-center gap-1.5 font-bold text-[11px]">
              <Mail className="w-3.5 h-3.5" />
              <span>Aktualne Zaproszenia do Jednostki (Wiszące w systemie)</span>
              <span className="text-[10px] px-1.5 py-0.2 bg-blue-900/80 rounded border border-blue-400 font-mono text-white">
                {invitationsList.length}
              </span>
            </div>
            <div className="flex items-center gap-1">
              <button
                onClick={() => onFetchInvitations(false)}
                disabled={invitationsLoading || !canManageUsers}
                className="tool-btn text-black dark:text-slate-100 text-[10px] py-0 px-2 h-4.5 cursor-pointer disabled:opacity-50"
                title="Odśwież listę oczekujących zaproszeń"
              >
                <RefreshCw className={`w-3 h-3 text-blue-700 dark:text-blue-400 ${invitationsLoading ? 'animate-spin' : ''}`} />
                <span>{invitationsLoading ? 'Pobieranie...' : 'Odśwież listę'}</span>
              </button>
            </div>
          </div>

          {/* Formularz Zapraszania Nowego Członka */}
          <div className="p-2 bg-[#f4f2e6] dark:bg-[#111827] border-b border-[#b0b0b0] dark:border-slate-700">
            <form onSubmit={onSendInvitation} className="flex flex-wrap items-center gap-2 font-mono text-[11px]">
              <span className="font-sans font-bold text-neutral-800 dark:text-slate-100 flex items-center gap-1 whitespace-nowrap">
                <UserPlus className="w-3.5 h-3.5 text-blue-700 dark:text-blue-400" />
                Nowe zaproszenie:
              </span>
              
              <div className="flex items-center gap-1 flex-1 min-w-[220px]">
                <label className="font-sans font-semibold text-neutral-700 dark:text-slate-300 text-[10px] whitespace-nowrap">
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
                  className="field-input py-0.5 px-1.5 text-xs font-mono flex-1"
                />
              </div>

              <div className="flex items-center gap-1">
                <label className="font-sans font-semibold text-neutral-700 dark:text-slate-300 text-[10px] whitespace-nowrap">
                  Rola:
                </label>
                <select
                  value={inviteRole}
                  onChange={e => setInviteRole(Number(e.target.value))}
                  disabled={!canManageUsers}
                  className="field-input py-0.5 px-1.5 text-xs font-sans"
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
                className="tool-btn bg-[#2563eb] text-white hover:bg-blue-700 border-blue-900 dark:border-blue-500 font-sans font-bold text-xs px-2.5 py-0.5 cursor-pointer disabled:opacity-50"
              >
                <Send className="w-3 h-3" />
                <span>{sendingInvite ? 'Wysyłanie...' : 'Wyślij zaproszenie'}</span>
              </button>
            </form>

            {inviteError && (
              <div className="mt-1.5 px-2 py-0.5 bg-red-100 dark:bg-red-950/60 border border-red-400 dark:border-red-700 text-red-800 dark:text-red-200 text-[10px] font-mono flex items-center gap-1">
                <AlertTriangle className="w-3 h-3 text-red-600 dark:text-red-400 shrink-0" />
                <span>{inviteError}</span>
              </div>
            )}
            {inviteSuccess && (
              <div className="mt-1.5 px-2 py-0.5 bg-emerald-100 dark:bg-emerald-950/60 border border-emerald-400 dark:border-emerald-700 text-emerald-800 dark:text-emerald-200 text-[10px] font-mono flex items-center gap-1">
                <CheckCircle2 className="w-3 h-3 text-emerald-600 dark:text-emerald-400 shrink-0" />
                <span>{inviteSuccess}</span>
              </div>
            )}
          </div>

          {/* Tabela Wiszących Zaproszeń */}
          <div className="overflow-auto flex-1 min-h-0 bg-white dark:bg-[#161f2c]">
            <table className="data-table">
              <thead>
                <tr className="table-head">
                  <th className="th w-10 text-center">#</th>
                  <th className="th">Adres e-mail</th>
                  <th className="th w-36">Przypisana rola</th>
                  <th className="th w-36 text-center">Ważność (do)</th>
                  <th className="th w-36 text-center">Status</th>
                  <th className="th w-28 text-center">Akcje</th>
                </tr>
              </thead>
              <tbody>
                {invitationsList.length === 0 ? (
                  <tr>
                    <td colSpan={6} className="p-4 text-center text-neutral-500 dark:text-slate-400 font-sans text-xs italic">
                      Brak wiszących zaproszeń w systemie. Użyj powyższego formularza, aby wysłać nowe zaproszenie.
                    </td>
                  </tr>
                ) : (
                  invitationsList.map((inv, idx) => {
                    const isExp = inv.expires_at ? new Date(inv.expires_at).getTime() < Date.now() : false;
                    return (
                      <tr key={inv.id} className={idx % 2 === 1 ? 'tr tr-alt' : 'tr'}>
                        <td className="td td-idx">{idx + 1}</td>
                        <td className="td font-bold text-neutral-800 dark:text-slate-100 font-mono">{inv.email}</td>
                        <td className="td">
                          <span className="badge badge-role badge-role-strazak font-sans">
                            {inv.role_name || INVITATION_ROLES.find(r => r.id === inv.role_id)?.label || 'Strażak'}
                          </span>
                        </td>
                        <td className="td td-center font-mono text-[10px] text-neutral-600 dark:text-slate-400">
                          {formatDateTime(inv.expires_at)}
                        </td>
                        <td className="td td-center">
                          {isExp ? (
                            <span className="badge badge-cat-F">Wygasło</span>
                          ) : (
                            <span className="badge bg-amber-100 dark:bg-amber-950/70 text-amber-900 dark:text-amber-300 border border-amber-300 dark:border-amber-700/70">
                              Oczekuje w systemie
                            </span>
                          )}
                        </td>
                        <td className="td td-center">
                          <button
                            onClick={() => onDeleteInvitation(inv.id)}
                            disabled={deletingInviteId === inv.id}
                            className="tool-btn text-red-700 dark:text-red-400 hover:text-red-900 dark:hover:text-red-300 hover:bg-red-50 dark:hover:bg-red-950/50 border-red-300 dark:border-red-800/80 text-[10px] py-0.5 px-1.5 mx-auto cursor-pointer disabled:opacity-50"
                            title="Usuń / Anuluj to zaproszenie"
                          >
                            <Trash2 className="w-3 h-3 text-red-600 dark:text-red-400" />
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

      {/* Stopka Okna */}
      <div className="win-footer">
        <div>
          Użytkowników w jednostce: <span className="font-semibold text-neutral-900 dark:text-slate-100">{usersMeta.total}</span> | Widocznych: <span className="font-semibold text-neutral-900 dark:text-slate-100">{users.length}</span> | Zaznaczono: <span className="font-semibold text-neutral-900 dark:text-slate-100">{selectedUserId ? '1' : '0'}</span> | Zaproszeń: <span className="font-semibold text-amber-800 dark:text-amber-400">{invitationsList.length}</span>
        </div>
        <div>Zalogowano: {currentUser.full_name}</div>
      </div>
    </div>
  );
};
