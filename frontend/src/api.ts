const API_BASE: string = import.meta.env.VITE_API_URL || 'http://localhost:8000/api';

const TOKEN_KEY = 'osp_token';
const USER_KEY = 'osp_user';

export class ApiError extends Error {
  status: number;
  errors?: Record<string, string[]>;

  constructor(status: number, message: string, errors?: Record<string, string[]>) {
    super(message);
    this.status = status;
    this.errors = errors;
  }
}

export interface Invitation {
  id: number;
  email: string;
  role_id?: number;
  role_name?: string;
  expires_at: string | null;
  created_at?: string;
}

export interface UserAddress {
  postal_code?: string | null;
  city?: string | null;
  street?: string | null;
  house_number?: string | null;
  apartment_number?: string | null;
  formatted?: string | null;
}

export interface AdminUserRole {
  id: number;
  name: string;
  display_name: string;
}

export interface UserQualificationSummary {
  total: number;
  expired_count: number;
  expiring_soon_count: number;
}

export interface UserQualification {
  id: number;
  user_id: number;
  type: string;
  type_label: string;
  name: string;
  certificate_number: string | null;
  issued_at: string | null;
  expires_at: string | null;
  status: 'valid' | 'expiring_soon' | 'expired' | 'permanent' | string;
  days_remaining: number | null;
  notes: string | null;
}

export interface AdminUser {
  id: number;
  account_id: number;
  email: string | null;
  first_name: string;
  last_name: string;
  full_name: string;
  phone_number: string | null;
  address?: UserAddress | null;
  is_active: boolean;
  readiness_status: 'active' | 'in_active' | string;
  last_login: string | null;
  created_at: string | null;
  firehouse?: {
    id: number;
    name: string;
  } | null;
  roles: AdminUserRole[];
  role_names: string[];
  qualifications?: UserQualification[];
  qualifications_summary?: UserQualificationSummary;
}

export interface PaginationMeta {
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
}

export interface PaginatedResponse<T> {
  data: T[];
  meta?: PaginationMeta;
}

export interface AdminUsersQuery {
  page?: number;
  per_page?: number;
  search?: string;
  is_active?: '' | 'true' | 'false';
  readiness_status?: '' | 'active' | 'in_active';
  role?: string;
  has_expired?: boolean;
  expiring_within_days?: number;
}

export interface UpdateAdminUserPayload {
  email?: string;
  first_name?: string;
  last_name?: string;
  phone_number?: string | null;
  postal_code?: string | null;
  city?: string | null;
  street?: string | null;
  house_number?: string | null;
  apartment_number?: string | null;
  readiness_status?: 'active' | 'in_active';
  is_active?: boolean;
  role_ids?: number[];
}

export interface AdminIncidentsQuery {
  page?: number;
  per_page?: number;
  status?: '' | 'ACTIVE' | 'END';
  main_category?: '' | 'F' | 'LT' | 'A' | 'M' | 'FA';
  from?: string;
  to?: string;
}

export interface IncidentResourceData {
  id: number;
  external_id?: string | null;
  main_category: 'F' | 'LT' | 'A' | 'M' | 'FA';
  sub_category: string;
  description?: string | null;
  incident_time: string;
  departed_at?: string | null;
  ended_at?: string | null;
  address: string;
  latitude: number;
  longitude: number;
  status: 'ACTIVE' | 'END';
  fcm_sent_count?: number;
  fcm_dispatched_at?: string | null;
  notified_users_count?: number;
  users?: Array<{
    id: number;
    full_name: string;
    roles: string[];
    tracking?: {
      attendance_status: string;
      confirmed_latitude: number | null;
      confirmed_longitude: number | null;
      confirmed_at: string | null;
    };
  }>;
}

export interface AdminIncident {
  id: number;
  external_id: string | null;
  main_category: 'F' | 'LT' | 'A' | 'M' | 'FA';
  category_label?: string;
  sub_category: string;
  description: string | null;
  address: string;
  latitude: number;
  longitude: number;
  status: 'ACTIVE' | 'END';
  incident_time: string;
  departed_at?: string | null;
  ended_at: string | null;
  duration_minutes?: number | null;
  duration_formatted?: string;
  billable_hours?: number;
  participants_count?: number;
  notified_users_count?: number;
  fcm_sent_count?: number;
  my_attendance_status?: 'pending' | 'accepted' | 'rejected' | 'on_scene' | string;
}

export interface AuthUser {
  id: number;
  first_name: string;
  last_name: string;
  phone_number: string;
  address?: UserAddress | null;
  readiness_status?: 'active' | 'in_active' | string;
  firehouse: { 
    id?: number;
    name: string;
    street?: string;
    address?: string;
    postal_code?: string;
    city?: string;
    latitude?: number;
    longitude?: number;
  } | null;
  roles: string[];
  role_names?: string[];
  full_name: string;
}

export interface CreateIncidentPayload {
  main_category: 'F' | 'LT' | 'A' | 'M' | 'FA';
  sub_category: string;
  description?: string;
  incident_time: string;
  address: string;
  latitude: number;
  longitude: number;
  status?: 'ACTIVE' | 'END';
}

export interface IncidentLocationUser {
  first_name: string;
  last_name: string;
  full_name: string;
  roles: string[];
  attendance_status: 'accepted' | 'on_scene' | 'rejected' | 'pending' | string;
  latitude: number | null;
  longitude: number | null;
  confirmed_at?: string | null;
}

export interface IncidentLocationData {
  id: number | string;
  external_id?: string;
  main_category: string;
  sub_category: string;
  address: string;
  latitude: number;
  longitude: number;
  users: IncidentLocationUser[];
}

export interface IncidentLocationResponse {
  data: IncidentLocationData;
}

export interface IncidentColorTheme {
  id: number;
  name: string;
  hex: string;
  borderClass: string;
  borderHex: string;
  bgLightClass: string;
  bgTint: string;
  bgTintDark: string;
  textClass: string;
  badgeClass: string;
  glow: string;
}

export const INCIDENT_PALETTE: IncidentColorTheme[] = [
  {
    id: 0,
    name: 'Czerwony',
    hex: '#dc2626',
    borderClass: 'border-red-600',
    borderHex: '#dc2626',
    bgLightClass: 'bg-red-50/90',
    bgTint: '#fef2f2',
    bgTintDark: 'rgba(153, 27, 27, 0.28)',
    textClass: 'text-red-700',
    badgeClass: 'bg-red-600 text-white',
    glow: 'rgba(220, 38, 38, 0.45)',
  },
  {
    id: 1,
    name: 'Zielony',
    hex: '#16a34a',
    borderClass: 'border-emerald-600',
    borderHex: '#16a34a',
    bgLightClass: 'bg-emerald-50/90',
    bgTint: '#ecfdf5',
    bgTintDark: 'rgba(6, 95, 70, 0.28)',
    textClass: 'text-emerald-700',
    badgeClass: 'bg-emerald-600 text-white',
    glow: 'rgba(22, 163, 74, 0.45)',
  },
  {
    id: 2,
    name: 'Niebieski',
    hex: '#2563eb',
    borderClass: 'border-blue-600',
    borderHex: '#2563eb',
    bgLightClass: 'bg-blue-50/90',
    bgTint: '#eff6ff',
    bgTintDark: 'rgba(30, 64, 175, 0.28)',
    textClass: 'text-blue-700',
    badgeClass: 'bg-blue-600 text-white',
    glow: 'rgba(37, 99, 235, 0.45)',
  },
  {
    id: 3,
    name: 'Bursztynowy',
    hex: '#d97706',
    borderClass: 'border-amber-600',
    borderHex: '#d97706',
    bgLightClass: 'bg-amber-50/90',
    bgTint: '#fffbeb',
    bgTintDark: 'rgba(146, 64, 14, 0.28)',
    textClass: 'text-amber-700',
    badgeClass: 'bg-amber-600 text-white',
    glow: 'rgba(217, 119, 6, 0.45)',
  },
  {
    id: 4,
    name: 'Fioletowy',
    hex: '#9333ea',
    borderClass: 'border-purple-600',
    borderHex: '#9333ea',
    bgLightClass: 'bg-purple-50/90',
    bgTint: '#faf5ff',
    bgTintDark: 'rgba(107, 33, 168, 0.28)',
    textClass: 'text-purple-700',
    badgeClass: 'bg-purple-600 text-white',
    glow: 'rgba(147, 51, 234, 0.45)',
  },
];

export function getIncidentTheme(index: number): IncidentColorTheme {
  return INCIDENT_PALETTE[index % INCIDENT_PALETTE.length];
}

export interface LoginResponse {
  token: string;
  user: AuthUser;
}

export interface RegisterPayload {
  token: string;
  first_name: string;
  last_name: string;
  phone_number: string;
  password: string;
  password_confirmation: string;
}

export interface CreateInvitationPayload {
  email: string;
  role_id: number;
}

export interface PendingInvitation {
  id: number;
  email: string;
  role_id?: number;
  role_name?: string;
  expires_at: string | null;
  created_at?: string;
}

export interface RoleOption {
  id: number;
  name: string;
  label: string;
}

export const INVITATION_ROLES: RoleOption[] = [
  { id: 3, name: 'firefighter', label: 'Strażak' },
  { id: 10, name: 'captain', label: 'Dowódca' },
  { id: 11, name: 'driver', label: 'Kierowca' },
  { id: 12, name: 'lifeguard', label: 'Ratownik' },
  { id: 6, name: 'chief', label: 'Naczelnik' },
  { id: 7, name: 'chiefassistent', label: 'Zastępca Naczelnika' },
  { id: 4, name: 'president', label: 'Prezes' },
  { id: 5, name: 'vicepresident', label: 'Zastępca Prezesa' },
  { id: 8, name: 'quartermaster', label: 'Gospodarz' },
  { id: 9, name: 'treasurer', label: 'Skarbnik' },
  { id: 2, name: 'admin', label: 'Administrator' },
];

export const BOARD_MANAGER_ROLE_NAMES = new Set([
  'admin',
  'president',
  'vicepresident',
  'chief',
  'chiefassistent',
  'quartermaster',
  'treasurer',
]);

export const BOARD_MANAGER_ROLE_LABELS = new Set([
  'administrator',
  'admin',
  'prezes',
  'zastępca prezesa',
  'naczelnik',
  'zastępca naczelnika',
  'gospodarz',
  'skarbnik',
]);

export const INCIDENT_JOURNAL_ROLE_NAMES = new Set([
  'system',
  'admin',
  'president',
  'vicepresident',
  'chief',
  'chiefassistent',
  'quartermaster',
  'treasurer',
  'captain',
]);

export const INCIDENT_JOURNAL_ROLE_LABELS = new Set([
  'system',
  'administrator',
  'admin',
  'prezes',
  'zastępca prezesa',
  'naczelnik',
  'zastępca naczelnika',
  'gospodarz',
  'skarbnik',
  'dowódca',
]);

export const INCIDENT_ACTION_ROLE_NAMES = new Set([
  'system',
  'admin',
  'chief',
  'chiefassistent',
  'captain',
  'president',
]);

export const INCIDENT_ACTION_ROLE_LABELS = new Set([
  'system',
  'administrator',
  'admin',
  'naczelnik',
  'zastępca naczelnika',
  'dowódca',
  'prezes',
]);

export const INCIDENT_CREATE_ROLE_NAMES = new Set([
  'system',
  'admin',
  'president',
  'chief',
]);

export const INCIDENT_CREATE_ROLE_LABELS = new Set([
  'system',
  'administrator',
  'admin',
  'prezes',
  'naczelnik',
]);

export function hasIncidentCreateAccess(user: AuthUser | null | undefined): boolean {
  if (!user) return false;
  if (Array.isArray(user.role_names) && user.role_names.some(r => INCIDENT_CREATE_ROLE_NAMES.has(r))) {
    return true;
  }
  return (user.roles || []).some(r => INCIDENT_CREATE_ROLE_LABELS.has(r.toLowerCase()));
}

export function hasSystemRole(user: AuthUser | null | undefined): boolean {
  if (!user) return false;
  if (Array.isArray(user.role_names) && user.role_names.includes('system')) {
    return true;
  }
  return (user.roles || []).some(r => r.toLowerCase() === 'system');
}

export function hasIncidentJournalAccess(user: AuthUser | null | undefined): boolean {
  if (!user) return false;
  if (Array.isArray(user.role_names) && user.role_names.some(r => INCIDENT_JOURNAL_ROLE_NAMES.has(r))) {
    return true;
  }
  return (user.roles || []).some(r => INCIDENT_JOURNAL_ROLE_LABELS.has(r.toLowerCase()));
}

export function hasIncidentActionAccess(user: AuthUser | null | undefined): boolean {
  if (!user) return false;
  if (Array.isArray(user.role_names) && user.role_names.some(r => INCIDENT_ACTION_ROLE_NAMES.has(r))) {
    return true;
  }
  return (user.roles || []).some(r => INCIDENT_ACTION_ROLE_LABELS.has(r.toLowerCase()));
}

export function hasAdminRole(user: AuthUser | null | undefined): boolean {
  if (!user) return false;
  if (Array.isArray(user.role_names) && user.role_names.includes('admin')) {
    return true;
  }
  return (user.roles || []).some(r => {
    const lower = r.toLowerCase();
    return lower === 'admin' || lower === 'administrator';
  });
}

export function hasBoardManagementAccess(user: AuthUser | null | undefined): boolean {
  if (!user) return false;
  if (Array.isArray(user.role_names) && user.role_names.some(r => BOARD_MANAGER_ROLE_NAMES.has(r))) {
    return true;
  }
  return (user.roles || []).some(r => BOARD_MANAGER_ROLE_LABELS.has(r.toLowerCase()));
}

async function request<T>(path: string, options: RequestInit = {}): Promise<T> {
  const headers: Record<string, string> = {};
  const body = options.body;
  if (!(body instanceof FormData)) {
    headers['Content-Type'] = 'application/json';
  }
  const token = localStorage.getItem(TOKEN_KEY);
  if (token) headers['Authorization'] = `Bearer ${token}`;

  let res: Response;
  try {
    res = await fetch(`${API_BASE}${path}`, { ...options, headers });
  } catch {
    throw new ApiError(0, 'Nie można połączyć się z serwerem. Sprawdź, czy backend jest uruchomiony.');
  }

  const data = await res.json().catch(() => null);

  if (!res.ok) {
    throw new ApiError(
      res.status,
      typeof data?.message === 'string' ? data.message : `Błąd serwera (${res.status})`,
      data?.errors,
    );
  }

  return data as T;
}

export const api = {
  verifyInvitation: async (token: string): Promise<Invitation> => {
    const res = await request<Invitation | { data: Invitation }>(
      `/invitations/verify/${encodeURIComponent(token)}`,
    );
    if (res && typeof res === 'object' && 'data' in res && res.data) {
      return res.data;
    }
    return res as Invitation;
  },

  createInvitation: (payload: CreateInvitationPayload) =>
    request<{ message: string; data: Invitation }>('/invitations', {
      method: 'POST',
      body: JSON.stringify(payload),
    }),

  deleteInvitation: (id: number) =>
    request<{ message: string }>(`/invitations/${id}`, {
      method: 'DELETE',
    }),

  getInvitations: async (): Promise<PendingInvitation[]> => {
    const res = await request<PendingInvitation[] | { data: PendingInvitation[] }>('/invitations');
    if (Array.isArray(res)) return res;
    if (res && Array.isArray((res as { data: PendingInvitation[] }).data)) {
      return (res as { data: PendingInvitation[] }).data;
    }
    return [];
  },

  getAdminUsers: (params: AdminUsersQuery = {}): Promise<PaginatedResponse<AdminUser>> => {
    const qs = new URLSearchParams();
    if (params.page && params.page > 1) qs.set('page', String(params.page));
    if (params.per_page) qs.set('per_page', String(params.per_page));
    if (params.search && params.search.trim()) qs.set('search', params.search.trim());
    if (params.is_active === 'true' || params.is_active === 'false') qs.set('is_active', params.is_active);
    if (params.readiness_status) qs.set('readiness_status', params.readiness_status);
    if (params.role) qs.set('role', params.role);
    if (params.has_expired) qs.set('has_expired', '1');
    if (params.expiring_within_days) qs.set('expiring_within_days', String(params.expiring_within_days));
    const queryStr = qs.toString();
    return request<PaginatedResponse<AdminUser>>(`/admin/users${queryStr ? `?${queryStr}` : ''}`);
  },

  getAdminUser: async (userId: number): Promise<AdminUser> => {
    const res = await request<AdminUser | { data: AdminUser }>(`/admin/users/${userId}`);
    if (res && typeof res === 'object' && 'data' in res && res.data) {
      return res.data;
    }
    return res as AdminUser;
  },

  updateAdminUser: (userId: number, payload: UpdateAdminUserPayload) =>
    request<{ message: string; data: AdminUser }>(`/admin/users/${userId}`, {
      method: 'PATCH',
      body: JSON.stringify(payload),
    }),

  blockAdminUser: (userId: number) =>
    request<{ message: string; data: AdminUser }>(`/admin/users/${userId}/block`, {
      method: 'PATCH',
    }),

  unblockAdminUser: (userId: number) =>
    request<{ message: string; data: AdminUser }>(`/admin/users/${userId}/unblock`, {
      method: 'PATCH',
    }),

  getAdminIncidents: (params: AdminIncidentsQuery = {}): Promise<PaginatedResponse<AdminIncident>> => {
    const qs = new URLSearchParams();
    if (params.page && params.page > 1) qs.set('page', String(params.page));
    if (params.per_page) qs.set('per_page', String(params.per_page));
    if (params.status) qs.set('status', params.status);
    if (params.main_category) qs.set('main_category', params.main_category);
    if (params.from) qs.set('from', params.from);
    if (params.to) qs.set('to', params.to);
    const queryStr = qs.toString();
    return request<PaginatedResponse<AdminIncident>>(`/admin/incidents${queryStr ? `?${queryStr}` : ''}`);
  },

  getMyIncidents: async (): Promise<AdminIncident[]> => {
    const res = await request<{ data: AdminIncident[] }>('/incidents/my');
    return Array.isArray(res?.data) ? res.data : [];
  },

  getIncidentHistory: (page = 1, perPage = 50): Promise<PaginatedResponse<AdminIncident>> => {
    const qs = new URLSearchParams({ page: String(page), per_page: String(perPage) });
    return request<PaginatedResponse<AdminIncident>>(`/incidents/history?${qs.toString()}`);
  },

  createIncident: (payload: CreateIncidentPayload) =>
    request<{ data: IncidentResourceData }>('/incident/new', {
      method: 'POST',
      body: JSON.stringify(payload),
    }),

  markIncidentDeparted: (incidentId: number | string, note?: string | null) =>
    request<{ message: string; notified_users_count: number; data: IncidentResourceData }>(
      `/incidents/${incidentId}/departed`,
      {
        method: 'POST',
        body: JSON.stringify(note && note.trim() ? { note: note.trim() } : {}),
      },
    ),

  closeIncident: async (incidentId: number | string): Promise<IncidentResourceData> => {
    const res = await request<IncidentResourceData | { data: IncidentResourceData }>(
      `/incidents/${incidentId}/close`,
      { method: 'PATCH' },
    );
    if (res && typeof res === 'object' && 'data' in res && res.data) {
      return res.data;
    }
    return res as IncidentResourceData;
  },

  getIncidentLocation: (incidentId: number | string) =>
    request<IncidentLocationResponse>(`/incidents/${incidentId}/location`),

  register: (payload: RegisterPayload) =>
    request<{ message: string }>('/register', {
      method: 'POST',
      body: JSON.stringify(payload),
    }),

  login: (email: string, password: string, deviceName: string) =>
    request<LoginResponse>('/login', {
      method: 'POST',
      body: JSON.stringify({ email, password, device_name: deviceName }),
    }),

  me: async (): Promise<AuthUser> => {
    const res = await request<AuthUser | { user: AuthUser } | { data: AuthUser }>('/me');
    let user: AuthUser;
    if (res && 'user' in res && res.user) {
      user = res.user;
    } else if (res && 'data' in res && (res as any).data) {
      user = (res as any).data;
    } else {
      user = res as AuthUser;
    }

    if (!Array.isArray(user.roles)) {
      user.roles = [];
    }
    if (!Array.isArray(user.role_names)) {
      user.role_names = [];
    }
    if (!user.full_name) {
      user.full_name = `${user.first_name || ''} ${user.last_name || ''}`.trim() || 'Użytkownik';
    }
    return user;
  },

  logout: () => request<{ message: string }>('/logout', { method: 'POST' }),
};

export function getStoredToken(): string | null {
  return localStorage.getItem(TOKEN_KEY);
}

export function getStoredUser(): AuthUser | null {
  const raw = localStorage.getItem(USER_KEY);
  if (!raw) return null;
  try {
    const parsed = JSON.parse(raw);
    if (!parsed) return null;
    const user: AuthUser = (parsed.user && typeof parsed.user === 'object') ? parsed.user : parsed;
    if (!Array.isArray(user.roles)) {
      user.roles = [];
    }
    if (!Array.isArray(user.role_names)) {
      user.role_names = [];
    }
    if (!user.full_name) {
      user.full_name = `${user.first_name || ''} ${user.last_name || ''}`.trim() || 'Użytkownik';
    }
    return user;
  } catch {
    return null;
  }
}

export function saveSession(token: string, user: AuthUser | { user: AuthUser }): void {
  const normalizedUser: AuthUser = (user && 'user' in user && user.user) ? (user.user as AuthUser) : (user as AuthUser);
  if (!Array.isArray(normalizedUser.roles)) {
    normalizedUser.roles = [];
  }
  if (!Array.isArray(normalizedUser.role_names)) {
    normalizedUser.role_names = [];
  }
  if (!normalizedUser.full_name) {
    normalizedUser.full_name = `${normalizedUser.first_name || ''} ${normalizedUser.last_name || ''}`.trim() || 'Użytkownik';
  }
  localStorage.setItem(TOKEN_KEY, token);
  localStorage.setItem(USER_KEY, JSON.stringify(normalizedUser));
}

export function clearSession(): void {
  localStorage.removeItem(TOKEN_KEY);
  localStorage.removeItem(USER_KEY);
}
