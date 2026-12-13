import React from 'react';
import { X, Save, AlertTriangle, ShieldAlert } from 'lucide-react';
import type { AdminUser, AuthUser, UpdateAdminUserPayload } from '../api';
import { INVITATION_ROLES, hasAdminRole } from '../api';
import { formatDateTime } from '../types';

export interface UserEditFormState {
  first_name: string;
  last_name: string;
  email: string;
  phone_number: string;
  postal_code: string;
  city: string;
  street: string;
  house_number: string;
  apartment_number: string;
  readiness_status: 'active' | 'in_active';
  is_active: boolean;
  role_ids: number[];
}

export function buildUserEditForm(user: AdminUser): UserEditFormState {
  return {
    first_name: user.first_name || '',
    last_name: user.last_name || '',
    email: user.email || '',
    phone_number: user.phone_number || '',
    postal_code: user.address?.postal_code || '',
    city: user.address?.city || '',
    street: user.address?.street || '',
    house_number: user.address?.house_number || '',
    apartment_number: user.address?.apartment_number || '',
    readiness_status: user.readiness_status === 'active' ? 'active' : 'in_active',
    is_active: !!user.is_active,
    role_ids: (user.roles || []).map(r => r.id),
  };
}

export function buildUpdateUserPayload(form: UserEditFormState): UpdateAdminUserPayload {
  return {
    first_name: form.first_name.trim(),
    last_name: form.last_name.trim(),
    email: form.email.trim().toLowerCase(),
    phone_number: form.phone_number.trim() || null,
    postal_code: form.postal_code.trim() || null,
    city: form.city.trim() || null,
    street: form.street.trim() || null,
    house_number: form.house_number.trim() || null,
    apartment_number: form.apartment_number.trim() || null,
    readiness_status: form.readiness_status,
    is_active: form.is_active,
    role_ids: form.role_ids,
  };
}

export interface UserModalProps {
  isOpen: boolean;
  user: AdminUser | null;
  currentUser: AuthUser;
  form: UserEditFormState;
  saving: boolean;
  error: string;
  onClose: () => void;
  onChangeForm: (form: UserEditFormState) => void;
  onSubmit: (e: React.FormEvent) => void;
}

export const UserModal: React.FC<UserModalProps> = ({
  isOpen,
  user,
  currentUser,
  form,
  saving,
  error,
  onClose,
  onChangeForm,
  onSubmit,
}) => {
  if (!isOpen || !user) return null;

  const isActorAdmin = hasAdminRole(currentUser);
  const isEditingSelf = user.id === currentUser.id;
  const targetIsAdmin = (user.role_names || []).includes('admin');
  const cannotManageTarget = targetIsAdmin && !isActorAdmin;

  const toggleRole = (roleId: number, roleName: string) => {
    if (cannotManageTarget) return;
    if (roleName === 'admin' && !isActorAdmin) return;
    if (roleName === 'admin' && isEditingSelf && isActorAdmin) return;

    const exists = form.role_ids.includes(roleId);
    if (exists && form.role_ids.length <= 1) {
      return; // min: 1 rola wymagana przez UpdateUserRequest
    }
    const nextRoleIds = exists
      ? form.role_ids.filter(id => id !== roleId)
      : [...form.role_ids, roleId];
    onChangeForm({ ...form, role_ids: nextRoleIds });
  };

  return (
    <div className="modal-backdrop">
      <div className="modal w-[560px] max-w-[95vw] max-h-[92vh] overflow-hidden">
        <div className="modal-head">
          <span className="modal-title">
            Edycja strażaka: {user.full_name} ({user.email || `ID #${user.id}`})
          </span>
          <button 
            type="button"
            onClick={onClose}
            className="modal-close cursor-pointer"
          >
            <X className="w-2.5 h-2.5"/>
          </button>
        </div>

        <form onSubmit={onSubmit} className="modal-form overflow-y-auto">
          {cannotManageTarget && (
            <div className="p-2 bg-amber-100 dark:bg-amber-950/60 border border-amber-400 dark:border-amber-700 text-amber-900 dark:text-amber-200 text-[11px] flex items-start gap-2 rounded-xs">
              <ShieldAlert className="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" />
              <span>
                To konto posiada rolę <strong>Administrator</strong>. Modyfikacja danych i statusu Administratora jest możliwa wyłącznie przez innego Administratora.
              </span>
            </div>
          )}

          {error && (
            <div className="p-2 bg-red-100 dark:bg-red-950/60 border border-red-400 dark:border-red-700 text-red-800 dark:text-red-200 text-[11px] flex items-start gap-2 rounded-xs">
              <AlertTriangle className="w-4 h-4 text-red-600 dark:text-red-400 shrink-0 mt-0.5" />
              <span>{error}</span>
            </div>
          )}

          {/* Dane podstawowe */}
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-2">
            <div className="flex flex-col gap-0.5">
              <label className="text-[10px] font-semibold text-neutral-700 dark:text-slate-300">Imię *:</label>
              <input 
                type="text" 
                required
                maxLength={30}
                disabled={cannotManageTarget}
                value={form.first_name} 
                onChange={e => onChangeForm({ ...form, first_name: e.target.value })}
                className="modal-input"
              />
            </div>

            <div className="flex flex-col gap-0.5">
              <label className="text-[10px] font-semibold text-neutral-700 dark:text-slate-300">Nazwisko *:</label>
              <input 
                type="text" 
                required
                maxLength={30}
                disabled={cannotManageTarget}
                value={form.last_name} 
                onChange={e => onChangeForm({ ...form, last_name: e.target.value })}
                className="modal-input"
              />
            </div>

            <div className="flex flex-col gap-0.5">
              <label className="text-[10px] font-semibold text-neutral-700 dark:text-slate-300">Adres e-mail *:</label>
              <input 
                type="email" 
                required
                maxLength={255}
                disabled={cannotManageTarget}
                value={form.email} 
                onChange={e => onChangeForm({ ...form, email: e.target.value })}
                className="modal-input font-mono"
              />
            </div>

            <div className="flex flex-col gap-0.5">
              <label className="text-[10px] font-semibold text-neutral-700 dark:text-slate-300">Telefon:</label>
              <input 
                type="tel" 
                maxLength={15}
                disabled={cannotManageTarget}
                value={form.phone_number} 
                onChange={e => onChangeForm({ ...form, phone_number: e.target.value })}
                className="modal-input font-mono"
                placeholder="np. 111222333"
              />
            </div>
          </div>

          {/* Adres zamieszkania */}
          <div className="pt-2 border-t border-[#c0c0c0] dark:border-slate-700">
            <div className="text-[10px] font-bold uppercase tracking-wider text-neutral-500 dark:text-slate-400 mb-1.5">
              Adres zamieszkania
            </div>
            <div className="grid grid-cols-12 gap-2">
              <div className="col-span-4 flex flex-col gap-0.5">
                <label className="text-[10px] font-semibold text-neutral-700 dark:text-slate-300">Kod (XX-XXX):</label>
                <input
                  type="text"
                  maxLength={20}
                  disabled={cannotManageTarget}
                  value={form.postal_code}
                  onChange={e => onChangeForm({ ...form, postal_code: e.target.value })}
                  placeholder="81-222"
                  className="modal-input font-mono"
                />
              </div>
              <div className="col-span-8 flex flex-col gap-0.5">
                <label className="text-[10px] font-semibold text-neutral-700 dark:text-slate-300">Miejscowość:</label>
                <input
                  type="text"
                  maxLength={100}
                  disabled={cannotManageTarget}
                  value={form.city}
                  onChange={e => onChangeForm({ ...form, city: e.target.value })}
                  placeholder="np. Gdynia"
                  className="modal-input"
                />
              </div>
              <div className="col-span-6 flex flex-col gap-0.5">
                <label className="text-[10px] font-semibold text-neutral-700 dark:text-slate-300">Ulica:</label>
                <input
                  type="text"
                  maxLength={120}
                  disabled={cannotManageTarget}
                  value={form.street}
                  onChange={e => onChangeForm({ ...form, street: e.target.value })}
                  placeholder="np. Morska"
                  className="modal-input"
                />
              </div>
              <div className="col-span-3 flex flex-col gap-0.5">
                <label className="text-[10px] font-semibold text-neutral-700 dark:text-slate-300">Nr domu:</label>
                <input
                  type="text"
                  maxLength={20}
                  disabled={cannotManageTarget}
                  value={form.house_number}
                  onChange={e => onChangeForm({ ...form, house_number: e.target.value })}
                  placeholder="104"
                  className="modal-input font-mono"
                />
              </div>
              <div className="col-span-3 flex flex-col gap-0.5">
                <label className="text-[10px] font-semibold text-neutral-700 dark:text-slate-300">Nr lokalu:</label>
                <input
                  type="text"
                  maxLength={20}
                  disabled={cannotManageTarget}
                  value={form.apartment_number}
                  onChange={e => onChangeForm({ ...form, apartment_number: e.target.value })}
                  placeholder="5"
                  className="modal-input font-mono"
                />
              </div>
            </div>
          </div>

          {/* Gotowość i Status konta */}
          <div className="pt-2 border-t border-[#c0c0c0] dark:border-slate-700 grid grid-cols-1 sm:grid-cols-2 gap-2">
            <div className="flex flex-col gap-0.5">
              <label className="text-[10px] font-semibold text-neutral-700 dark:text-slate-300">Gotowość bojowa:</label>
              <select
                disabled={cannotManageTarget || !form.is_active}
                value={form.readiness_status}
                onChange={e => onChangeForm({ ...form, readiness_status: e.target.value as 'active' | 'in_active' })}
                className="modal-input"
              >
                <option value="active">Gotowy do wyjazdu (active)</option>
                <option value="in_active">Niedostępny / Urlop (in_active)</option>
              </select>
            </div>

            <div className="flex flex-col gap-0.5">
              <label className="text-[10px] font-semibold text-neutral-700 dark:text-slate-300">Status konta:</label>
              <select
                disabled={cannotManageTarget || isEditingSelf}
                value={form.is_active ? 'true' : 'false'}
                onChange={e => {
                  const active = e.target.value === 'true';
                  onChangeForm({
                    ...form,
                    is_active: active,
                    readiness_status: active ? form.readiness_status : 'in_active',
                  });
                }}
                className="modal-input"
                title={isEditingSelf ? 'Nie możesz zablokować własnego konta' : undefined}
              >
                <option value="true">Aktywne</option>
                <option value="false">Zablokowane</option>
              </select>
            </div>
          </div>

          {/* Role w jednostce */}
          <div className="pt-2 border-t border-[#c0c0c0] dark:border-slate-700">
            <div className="flex items-center justify-between mb-1.5">
              <span className="text-[10px] font-bold uppercase tracking-wider text-neutral-500 dark:text-slate-400">
                Przypisane role (min. 1)
              </span>
              <span className="text-[10px] font-mono text-neutral-500 dark:text-slate-400">
                Wybrano: {form.role_ids.length}
              </span>
            </div>
            <div className="grid grid-cols-2 sm:grid-cols-3 gap-1.5 p-2 bg-white dark:bg-[#0f172a] border border-[#7f9db9] dark:border-slate-600 rounded-xs">
              {INVITATION_ROLES.map(role => {
                const checked = form.role_ids.includes(role.id);
                const disabled =
                  cannotManageTarget ||
                  (role.name === 'admin' && !isActorAdmin) ||
                  (role.name === 'admin' && isEditingSelf && isActorAdmin) ||
                  (checked && form.role_ids.length <= 1);
                return (
                  <label
                    key={role.id}
                    className={`flex items-center gap-1.5 text-[11px] select-none ${
                      disabled ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer'
                    }`}
                  >
                    <input
                      type="checkbox"
                      checked={checked}
                      disabled={disabled}
                      onChange={() => toggleRole(role.id, role.name)}
                      className="rounded-xs"
                    />
                    <span className={checked ? 'font-semibold text-neutral-900 dark:text-slate-100' : 'text-neutral-600 dark:text-slate-400'}>
                      {role.label}
                    </span>
                  </label>
                );
              })}
            </div>
          </div>

          {/* Metadane logowania */}
          <div className="text-[10px] font-mono text-neutral-500 dark:text-slate-400 flex flex-wrap justify-between gap-2 pt-1">
            <span>Ostatnie logowanie: {user.last_login ? formatDateTime(user.last_login) : 'Brak'}</span>
            <span>Utworzono: {user.created_at ? formatDateTime(user.created_at) : '—'}</span>
          </div>

          <div className="modal-footer">
            <button 
              type="button"
              onClick={onClose}
              className="btn-ghost cursor-pointer"
            >
              Anuluj
            </button>
            <button 
              type="submit"
              disabled={saving || cannotManageTarget}
              className="btn-primary cursor-pointer flex items-center gap-1.5 disabled:opacity-50 disabled:cursor-not-allowed"
            >
              <Save className="w-3 h-3" />
              <span>{saving ? 'Zapisywanie...' : 'Zapisz zmiany'}</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  );
};
