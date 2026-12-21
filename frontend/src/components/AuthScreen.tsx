import React from 'react';
import {
  ShieldAlert,
  AlertTriangle,
  CheckCircle2,
  Mail,
  KeyRound,
  Lock,
  User,
  ShieldCheck,
  Phone,
  Save,
  Sun,
  Moon,
} from 'lucide-react';
import type { Invitation, RegisterPayload } from '../api';
import type { ThemeMode } from '../types';

export interface AuthScreenProps {
  authView: 'login' | 'register';
  setAuthView: (view: 'login' | 'register') => void;
  loginForm: { email: string; password: string };
  setLoginForm: React.Dispatch<React.SetStateAction<{ email: string; password: string }>>;
  loginError: string;
  setLoginError: (err: string) => void;
  authLoading: boolean;
  regSuccess: string;
  regForm: RegisterPayload;
  setRegForm: React.Dispatch<React.SetStateAction<RegisterPayload>>;
  registerToken: string;
  invitation: Invitation | null;
  invitationError: string;
  theme: ThemeMode;
  onToggleTheme: () => void;
  onLoginSubmit: (e: React.FormEvent) => void;
  onRegisterSubmit: (e: React.FormEvent) => void;
}

export const AuthScreen: React.FC<AuthScreenProps> = ({
  authView,
  setAuthView,
  loginForm,
  setLoginForm,
  loginError,
  setLoginError,
  authLoading,
  regSuccess,
  regForm,
  setRegForm,
  registerToken,
  invitation,
  invitationError,
  theme,
  onToggleTheme,
  onLoginSubmit,
  onRegisterSubmit,
}) => {
  return (
    <div className="win-screen">
      <div className="win-grid-bg" />

      <div className="win-frame">
        <div className="win-titlebar">
          <div className="win-title">
            <ShieldAlert className="icon-logout" />
            <span>FireOS WinBox - SWD PSP [Logowanie do Węzła]</span>
          </div>
        </div>

        <div className="subbar">
          <div className="subbar-tabs">
            <button
              type="button"
              onClick={() => { setAuthView('login'); setLoginError(''); }}
              className={authView === 'login' ? 'tab-btn-active' : 'tab-btn-inactive'}
            >
              Połącz z serwerem (Login)
            </button>
            <button
              type="button"
              onClick={() => { setAuthView('register'); setLoginError(''); }}
              className={authView === 'register' ? 'tab-btn-active' : 'tab-btn-inactive'}
            >
              Nowe konto (Rejestracja)
            </button>
          </div>

          <button
            type="button"
            onClick={onToggleTheme}
            className="theme-pill"
            title={theme === 'dark' ? 'Przełącz na motyw jasny' : 'Przełącz na motyw ciemny'}
          >
            {theme === 'dark' ? (
              <>
                <Sun className="icon-lock" />
                <span>Jasny</span>
              </>
            ) : (
              <>
                <Moon className="icon-user-muted" />
                <span>Ciemny</span>
              </>
            )}
          </button>
        </div>

        {loginError && (
          <div className="msg-error">
            <AlertTriangle className="icon-danger-shrink" />
            <span>{loginError}</span>
          </div>
        )}

        {regSuccess && authView === 'login' && (
          <div className="msg-success">
            <CheckCircle2 className="icon-success" />
            <span>{regSuccess}</span>
          </div>
        )}

        <div className="win-content">
          {authView === 'login' ? (
            <form onSubmit={onLoginSubmit} className="auth-form">
              <div className="field-row">
                <label className="field-label">
                  <Mail className="icon-field" />
                  Adres e-mail:
                </label>
                <input 
                  type="email" 
                  required
                  value={loginForm.email} 
                  onChange={e => setLoginForm({...loginForm, email: e.target.value})}
                  className="field-input-bold"
                  placeholder="np. jan.kowalski@osp.pl"
                />
              </div>

              <div className="field-row">
                <label className="field-label">
                  <KeyRound className="icon-field" />
                  Hasło dostępu:
                </label>
                <input 
                  type="password" 
                  required
                  value={loginForm.password} 
                  onChange={e => setLoginForm({...loginForm, password: e.target.value})}
                  className="field-input"
                  placeholder="••••••••"
                />
              </div>

              <div className="form-footer">
                <div className="form-note">
                  Urządzenie: <span className="text-label-strong">Web Panel</span>
                </div>
                <button 
                  type="submit"
                  disabled={authLoading}
                  className="btn-login"
                >
                  <Lock className="icon-login" />
                  <span>{authLoading ? 'Łączenie...' : 'Połącz (Connect)'}</span>
                </button>
              </div>
            </form>
          ) : (
            <form onSubmit={onRegisterSubmit} className="auth-form-tight">
              <div className="invite-box">
                {invitationError ? (
                  <div className="invite-warn">
                    <AlertTriangle className="icon-error-sm" />
                    <span>{invitationError}</span>
                  </div>
                ) : invitation ? (
                  <div className="invite-ok">
                    <div className="invite-ok-row">
                      <CheckCircle2 className="icon-success-solid" />
                      <span>Ważne zaproszenie dla: <span className="text-strong-inline">{invitation.email}</span></span>
                    </div>
                    <div className="invite-meta">
                      {invitation.expires_at
                        ? `Ważne do: ${new Date(invitation.expires_at).toLocaleString('pl-PL')}`
                        : 'Zaproszenie bezterminowe'}
                    </div>
                  </div>
                ) : (
                  <div className="invite-wait">
                    <ShieldAlert className="icon-sm-shrink" />
                    <span>Sprawdzanie tokenu zaproszenia...</span>
                  </div>
                )}
              </div>

              <div className="field-row">
                <label className="field-label">
                  <User className="icon-field" />
                  Imię:
                </label>
                <input 
                  type="text" 
                  required
                  value={regForm.first_name} 
                  onChange={e => setRegForm({...regForm, first_name: e.target.value})}
                  className="field-input-bold"
                  placeholder="np. Jan"
                />
              </div>

              <div className="field-row">
                <label className="field-label">
                  <ShieldCheck className="icon-field" />
                  Nazwisko:
                </label>
                <input 
                  type="text" 
                  required
                  value={regForm.last_name} 
                  onChange={e => setRegForm({...regForm, last_name: e.target.value})}
                  className="field-input"
                  placeholder="np. Kowalski"
                />
              </div>

              <div className="field-row">
                <label className="field-label">
                  <Phone className="icon-field" />
                  Telefon:
                </label>
                <input 
                  type="tel" 
                  required
                  maxLength={20}
                  value={regForm.phone_number} 
                  onChange={e => setRegForm({...regForm, phone_number: e.target.value})}
                  className="field-input"
                  placeholder="np. 123456789"
                />
              </div>

              <div className="field-row">
                <label className="field-label">
                  <KeyRound className="icon-field" />
                  Hasło:
                </label>
                <input 
                  type="password" 
                  required
                  minLength={8}
                  value={regForm.password} 
                  onChange={e => setRegForm({...regForm, password: e.target.value})}
                  className="field-input"
                  placeholder="Min. 8 znaków"
                />
              </div>

              <div className="field-row">
                <label className="field-label">
                  <KeyRound className="icon-field" />
                  Powtórz hasło:
                </label>
                <input 
                  type="password" 
                  required
                  minLength={8}
                  value={regForm.password_confirmation} 
                  onChange={e => setRegForm({...regForm, password_confirmation: e.target.value})}
                  className="field-input"
                  placeholder="Powtórz hasło"
                />
              </div>

              <div className="form-footer-end">
                <button 
                  type="button"
                  onClick={() => setAuthView('login')}
                  className="btn"
                >
                  Wróć do logowania
                </button>
                <button 
                  type="submit"
                  disabled={authLoading || !!invitationError || !registerToken}
                  className="btn-success"
                >
                  <Save className="icon-sm" />
                  <span>{authLoading ? 'Rejestrowanie...' : 'Zarejestruj konto'}</span>
                </button>
              </div>
            </form>
          )}
        </div>

        <div className="win-footer">
          <div>Fire-OS Standalone Shell</div>
          <div>Build: 2026.08</div>
        </div>
      </div>
    </div>
  );
};
