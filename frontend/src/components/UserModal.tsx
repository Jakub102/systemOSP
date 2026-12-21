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
      return; // backend wymaga min. 1 roli
    }
    const nextRoleIds = exists
      ? form.role_ids.filter(id => id !== roleId)
      : [...form.role_ids, roleId];
    onChangeForm({ ...form, role_ids: nextRoleIds });
  };

  return (
    <div className="modal-backdrop">
      <div className="modal-user">
        <div className="modal-head">
          <span className="modal-title">
            Edycja strażaka: {user.full_name} ({user.email || `ID #${user.id}`})
          </span>
          <button 
            type="button"
            onClick={onClose}
            className="modal-close"
          >
            <X className="icon-xs"/>
          </button>
        </div>

        <form onSubmit={onSubmit} className="modal-form-scroll">
          {cannotManageTarget && (
            <div className="modal-alert-warn">
              <ShieldAlert className="icon-warn" />
              <span>
                To konto posiada rolę <strong>Administrator</strong>. Modyfikacja danych i statusu Administratora jest możliwa wyłącznie przez innego Administratora.
              </span>
            </div>
          )}

          {error && (
            <div className="modal-alert-error">
              <AlertTriangle className="icon-danger-modal" />
              <span>{error}</span>
            </div>
          )}

          <div className="form-grid-2">
            <div className="field-stack">
              <label className="modal-label">Imię *:</label>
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

            <div className="field-stack">
              <label className="modal-label">Nazwisko *:</label>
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

            <div className="field-stack">
              <label className="modal-label">Adres e-mail *:</label>
              <input 
                type="email" 
                required
                maxLength={255}
                disabled={cannotManageTarget}
                value={form.email} 
                onChange={e => onChangeForm({ ...form, email: e.target.value })}
                className="modal-input-mono"
              />
            </div>

            <div className="field-stack">
              <label className="modal-label">Telefon:</label>
              <input 
                type="tel" 
                maxLength={15}
                disabled={cannotManageTarget}
                value={form.phone_number} 
                onChange={e => onChangeForm({ ...form, phone_number: e.target.value })}
                className="modal-input-mono"
                placeholder="np. 111222333"
              />
            </div>
          </div>

          <div className="form-section">
            <div className="modal-section-title-spaced">
              Adres zamieszkania
            </div>
            <div className="form-grid-address">
              <div className="col-4-stack">
                <label className="modal-label">Kod (XX-XXX):</label>
                <input
                  type="text"
                  maxLength={20}
                  disabled={cannotManageTarget}
                  value={form.postal_code}
                  onChange={e => onChangeForm({ ...form, postal_code: e.target.value })}
                  placeholder="81-222"
                  className="modal-input-mono"
                />
              </div>
              <div className="col-8-stack">
                <label className="modal-label">Miejscowość:</label>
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
              <div className="col-6-stack">
                <label className="modal-label">Ulica:</label>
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
              <div className="col-3-stack">
                <label className="modal-label">Nr domu:</label>
                <input
                  type="text"
                  maxLength={20}
                  disabled={cannotManageTarget}
                  value={form.house_number}
                  onChange={e => onChangeForm({ ...form, house_number: e.target.value })}
                  placeholder="104"
                  className="modal-input-mono"
                />
              </div>
              <div className="col-3-stack">
                <label className="modal-label">Nr lokalu:</label>
                <input
                  type="text"
                  maxLength={20}
                  disabled={cannotManageTarget}
                  value={form.apartment_number}
                  onChange={e => onChangeForm({ ...form, apartment_number: e.target.value })}
                  placeholder="5"
                  className="modal-input-mono"
                />
              </div>
            </div>
          </div>

          <div className="form-section-grid">
            <div className="field-stack">
              <label className="modal-label">Gotowość bojowa:</label>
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

            <div className="field-stack">
              <label className="modal-label">Status konta:</label>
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

          <div className="form-section">
            <div className="row-between-spaced">
              <span className="modal-section-title">
                Przypisane role (min. 1)
              </span>
              <span className="modal-meta">
                Wybrano: {form.role_ids.length}
              </span>
            </div>
            <div className="roles-grid">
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
                    className={disabled ? 'role-option-disabled' : 'role-option'}
                  >
                    <input
                      type="checkbox"
                      checked={checked}
                      disabled={disabled}
                      onChange={() => toggleRole(role.id, role.name)}
                      className="checkbox-input"
                    />
                    <span className={checked ? 'role-label-checked' : 'role-label'}>
                      {role.label}
                    </span>
                  </label>
                );
              })}
            </div>
          </div>

          <div className="meta-line">
            <span>Ostatnie logowanie: {user.last_login ? formatDateTime(user.last_login) : 'Brak'}</span>
            <span>Utworzono: {user.created_at ? formatDateTime(user.created_at) : '—'}</span>
          </div>

          <div className="modal-footer">
            <button 
              type="button"
              onClick={onClose}
              className="btn-ghost"
            >
              Anuluj
            </button>
            <button 
              type="submit"
              disabled={saving || cannotManageTarget}
              className="btn-primary-action"
            >
              <Save className="icon-xs2" />
              <span>{saving ? 'Zapisywanie...' : 'Zapisz zmiany'}</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  );
};
