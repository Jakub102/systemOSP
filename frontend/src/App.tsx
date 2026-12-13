import React, { useEffect, useState } from "react";
import {
  api,
  ApiError,
  clearSession,
  getStoredToken,
  getStoredUser,
  saveSession,
  INVITATION_ROLES,
    hasBoardManagementAccess,
    hasIncidentJournalAccess,
    hasIncidentActionAccess,
    hasSystemRole,
  } from "./api";
import type {
  AdminIncident,
  AdminUser,
  AdminUsersQuery,
  AuthUser,
  IncidentResourceData,
  Invitation,
  PaginationMeta,
  RegisterPayload,
  PendingInvitation,
} from "./api";
import type { Incident, IncidentMembersState, MainCategory, ThemeMode } from "./types";
import {
  MAIN_CATEGORY_LABELS,
  nowLocalInput,
  useVerticalSplitter,
  getStoredTheme,
  applyTheme,
} from "./types";

import { Sidebar } from "./components/Sidebar";
import { AuthScreen } from "./components/AuthScreen";
import { DashboardView } from "./components/DashboardView";
import { UsersView } from "./components/UsersView";
import { IncidentsView } from "./components/IncidentsView";
import { LiveIncidentMap } from "./LiveIncidentMap";
import {
  UserModal,
  buildUserEditForm,
  buildUpdateUserPayload,
} from "./components/UserModal";
import type { UserEditFormState } from "./components/UserModal";
import { IncidentModal } from "./components/IncidentModal";

const DEFAULT_USER_FILTERS: AdminUsersQuery = {
  page: 1,
  per_page: 50,
  search: "",
  role: "",
  readiness_status: "",
  is_active: "",
};

const EMPTY_USER_FORM: UserEditFormState = {
  first_name: "",
  last_name: "",
  email: "",
  phone_number: "",
  postal_code: "",
  city: "",
  street: "",
  house_number: "",
  apartment_number: "",
  readiness_status: "in_active",
  is_active: true,
  role_ids: [],
};

function mapAdminIncident(incident: AdminIncident): Incident {
  return {
    id: String(incident.id),
    main_category: incident.main_category,
    sub_category: incident.sub_category,
    description: incident.description ?? "",
    incident_time: incident.incident_time,
    address: incident.address,
    latitude: Number(incident.latitude) || 0,
    longitude: Number(incident.longitude) || 0,
    status: incident.status,
    notified: Boolean(incident.departed_at) || (incident.fcm_sent_count ?? 0) > 0,
    departed_at: incident.departed_at ?? null,
    ended_at: incident.ended_at ?? null,
    participants_count: incident.participants_count,
  };
}

function mapIncidentResource(incident: IncidentResourceData): Incident {
  return {
    id: String(incident.id),
    main_category: incident.main_category,
    sub_category: incident.sub_category,
    description: incident.description ?? "",
    incident_time: incident.incident_time,
    address: incident.address,
    latitude: Number(incident.latitude) || 0,
    longitude: Number(incident.longitude) || 0,
    status: incident.status,
    notified: Boolean(incident.departed_at) || (incident.fcm_sent_count ?? 0) > 0,
    departed_at: incident.departed_at ?? null,
    ended_at: incident.ended_at ?? null,
  };
}

export default function App() {
  const [theme, setTheme] = useState<ThemeMode>(() => {
    const initial = getStoredTheme();
    applyTheme(initial);
    return initial;
  });

  useEffect(() => {
    applyTheme(theme);
  }, [theme]);

  const toggleTheme = () => {
    setTheme((prev) => (prev === "dark" ? "light" : "dark"));
  };

  const [currentUser, setCurrentUser] = useState<AuthUser | null>(() =>
    getStoredUser(),
  );
  const registerToken =
    new URLSearchParams(window.location.search).get("token") ?? "";
  const [authView, setAuthView] = useState<"login" | "register">(() =>
    registerToken ? "register" : "login",
  );
  const [authLoading, setAuthLoading] = useState(false);

  const [loginForm, setLoginForm] = useState({ email: "", password: "" });
  const [loginError, setLoginError] = useState("");

  const [regForm, setRegForm] = useState<RegisterPayload>({
    token: "",
    first_name: "",
    last_name: "",
    phone_number: "",
    password: "",
    password_confirmation: "",
  });
  const [regSuccess, setRegSuccess] = useState("");

  const [invitation, setInvitation] = useState<Invitation | null>(null);
  const [invitationError, setInvitationError] = useState("");

  const [activeTab, setActiveTab] = useState<
    "dashboard" | "users" | "incidents" | "map"
  >("dashboard");
  const [focusedIncidentIdOnMap, setFocusedIncidentIdOnMap] = useState<
    string | null
  >(null);
  const usersSplitter = useVerticalSplitter("osp_split_users_h", 250, 130, 110);
  const incidentsSplitter = useVerticalSplitter(
    "osp_split_incidents_h",
    280,
    130,
    110,
  );
  const [users, setUsers] = useState<AdminUser[]>([]);
  const [usersMeta, setUsersMeta] = useState<PaginationMeta>({
    current_page: 1,
    last_page: 1,
    per_page: 50,
    total: 0,
  });
  const [usersLoading, setUsersLoading] = useState(false);
  const [usersError, setUsersError] = useState("");
  const [userFilters, setUserFilters] = useState<AdminUsersQuery>(DEFAULT_USER_FILTERS);
  const [togglingBlockUserId, setTogglingBlockUserId] = useState<number | null>(null);

  const [incidents, setIncidents] = useState<Incident[]>([]);
  const [incidentsLoading, setIncidentsLoading] = useState(false);
  const [incidentsError, setIncidentsError] = useState("");
  const [incidentMembersState, setIncidentMembersState] = useState<
    Record<string, IncidentMembersState>
  >({});
  const [selectedUserId, setSelectedUserId] = useState<number | null>(null);
  const [selectedIncidentId, setSelectedIncidentId] = useState<string | null>(
    null,
  );
  const [searchTerm, setSearchTerm] = useState("");
  const [sendingIncident, setSendingIncident] = useState(false);
  const [closingIncident, setClosingIncident] = useState(false);
  const [flashMsg, setFlashMsg] = useState("");

  // Stan formularza nowego incydentu dla administratora
  const [newIncForm, setNewIncForm] = useState({
    main_category: "F" as MainCategory,
    sub_category: "",
    address: "",
    incident_time: nowLocalInput(),
    latitude: "52.406370",
    longitude: "16.925167",
    description: "",
  });
  const [creatingIncident, setCreatingIncident] = useState(false);
  const [incidentFormError, setIncidentFormError] = useState("");
  const [incidentFormSuccess, setIncidentFormSuccess] = useState("");

  // Stan modułu zaproszeń
  const [invitationsList, setInvitationsList] = useState<PendingInvitation[]>([]);
  const [invitationsLoading, setInvitationsLoading] = useState(false);
  const [inviteEmail, setInviteEmail] = useState("");
  const [inviteRole, setInviteRole] = useState<number>(3);
  const [sendingInvite, setSendingInvite] = useState(false);
  const [deletingInviteId, setDeletingInviteId] = useState<number | null>(null);
  const [inviteError, setInviteError] = useState("");
  const [inviteSuccess, setInviteSuccess] = useState("");

  const [userModal, setUserModal] = useState<{
    open: boolean;
    user: AdminUser | null;
    form: UserEditFormState;
    saving: boolean;
    error: string;
  }>({
    open: false,
    user: null,
    form: EMPTY_USER_FORM,
    saving: false,
    error: "",
  });

  const [incidentModal, setIncidentModal] = useState<{
    open: boolean;
    data: Partial<Incident>;
    saving: boolean;
    error: string;
  }>({
    open: false,
    data: {},
    saving: false,
    error: "",
  });

  useEffect(() => {
    const token = getStoredToken();
    const user = getStoredUser();
    if (token && user) {
      setCurrentUser(user);
      api
        .me()
        .then((me) => {
          setCurrentUser(me);
          saveSession(token, me);
        })
        .catch(() => {
          clearSession();
          setCurrentUser(null);
        });
    }
  }, []);

  useEffect(() => {
    if (authView !== "register") return;
    setInvitation(null);
    setInvitationError("");

    if (!registerToken) {
      setInvitationError(
        "Brak tokenu zaproszenia w adresie URL (/?token=...).",
      );
      return;
    }

    api
      .verifyInvitation(registerToken)
      .then(setInvitation)
      .catch((err) =>
        setInvitationError(
          err instanceof ApiError
            ? err.message
            : "Nieprawidłowy lub wygasły token zaproszenia.",
        ),
      );
  }, [authView, registerToken]);

  useEffect(() => {
    if (!flashMsg) return;
    const t = setTimeout(() => setFlashMsg(""), 4000);
    return () => clearTimeout(t);
  }, [flashMsg]);

  const handleLoginSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setLoginError("");
    setAuthLoading(true);

    try {
      const { token, user } = await api.login(
        loginForm.email,
        loginForm.password,
        "Web Panel",
      );
      saveSession(token, user);
      setCurrentUser(user);
      setLoginForm({ ...loginForm, password: "" });
    } catch (err) {
      setLoginError(
        err instanceof ApiError ? err.message : "Błąd połączenia z serwerem.",
      );
    } finally {
      setAuthLoading(false);
    }
  };

  const handleRegisterSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setLoginError("");
    setAuthLoading(true);

    const payload: RegisterPayload = {
      token: registerToken,
      first_name: regForm.first_name.trim(),
      last_name: regForm.last_name.trim(),
      phone_number: regForm.phone_number.trim(),
      password: regForm.password,
      password_confirmation: regForm.password_confirmation,
    };

    try {
      await api.register(payload);
      setRegSuccess("Rejestracja pomyślna! Możesz się teraz zalogować.");
      setAuthView("login");
      setRegForm({
        token: "",
        first_name: "",
        last_name: "",
        phone_number: "",
        password: "",
        password_confirmation: "",
      });
      setLoginForm({ email: invitation?.email ?? "", password: "" });

      // Token został jednorazowo wykorzystany — usuwamy go z adresu,
      // żeby odświeżenie strony nie próbowało weryfikować zużytego zaproszenia.
      const url = new URL(window.location.href);
      if (url.searchParams.has("token")) {
        url.searchParams.delete("token");
        window.history.replaceState({}, "", url.toString());
      }
    } catch (err) {
      if (err instanceof ApiError) {
        setLoginError(
          err.errors ? Object.values(err.errors).flat().join(" ") : err.message,
        );
      } else {
        setLoginError("Błąd połączenia z serwerem.");
      }
    } finally {
      setAuthLoading(false);
    }
  };

  const handleLogout = async () => {
    try {
      if (getStoredToken()) await api.logout();
    } catch {
      // sieć może nie odpowiadać — sesję czyścimy lokalnie
    }
    clearSession();
    setCurrentUser(null);
    setUsers([]);
    setUsersMeta({ current_page: 1, last_page: 1, per_page: 50, total: 0 });
    setUsersError("");
    setUserFilters(DEFAULT_USER_FILTERS);
    setActiveTab("dashboard");
    setSelectedUserId(null);
    setSelectedIncidentId(null);
    setInvitationsList([]);
    setInviteEmail("");
    setInviteError("");
    setInviteSuccess("");
  };

  const canManageUsers = hasBoardManagementAccess(currentUser);

  const fetchUsers = async (
    queryOverride?: AdminUsersQuery,
    showFlash = false,
  ) => {
    if (!getStoredToken() || !currentUser || !hasBoardManagementAccess(currentUser)) {
      return;
    }
    setUsersLoading(true);
    setUsersError("");
    try {
      const res = await api.getAdminUsers(queryOverride ?? userFilters);
      const list = Array.isArray(res?.data) ? res.data : [];
      setUsers(list);
      setUsersMeta(
        res?.meta ?? {
          current_page: 1,
          last_page: 1,
          per_page: list.length || 50,
          total: list.length,
        },
      );
      if (showFlash) {
        setFlashMsg("Zaktualizowano ewidencję strażaków z serwera.");
      }
    } catch (err) {
      if (err instanceof ApiError) {
        setUsersError(err.message);
      } else {
        setUsersError("Nie udało się pobrać listy użytkowników z serwera.");
      }
    } finally {
      setUsersLoading(false);
    }
  };

  useEffect(() => {
    if (!currentUser || !canManageUsers) {
      setUsers([]);
      setUsersMeta({ current_page: 1, last_page: 1, per_page: 50, total: 0 });
      setUsersError("");
      return;
    }

    const delay = userFilters.search ? 250 : 0;
    const timer = setTimeout(() => {
      fetchUsers(userFilters, false);
    }, delay);

    return () => clearTimeout(timer);
  }, [currentUser, canManageUsers, userFilters]);

  const fetchIncidents = async (showFlash = false) => {
    if (!getStoredToken() || !currentUser || !hasIncidentJournalAccess(currentUser)) {
      setIncidents([]);
      setIncidentsError("");
      return;
    }

    setIncidentsLoading(true);
    setIncidentsError("");
    try {
      const res = await api.getAdminIncidents({ page: 1, per_page: 100 });
      const list = (Array.isArray(res?.data) ? res.data : []).map(mapAdminIncident);
      setIncidents(list);
      setSelectedIncidentId((prev) =>
        prev && list.some((incident) => incident.id === prev) ? prev : null,
      );
      if (showFlash) {
        setFlashMsg("Zaktualizowano dziennik zdarzeń z serwera.");
      }
    } catch (err) {
      if (err instanceof ApiError) {
        setIncidentsError(err.message);
      } else {
        setIncidentsError("Nie udało się pobrać dziennika zdarzeń z serwera.");
      }
    } finally {
      setIncidentsLoading(false);
    }
  };

  useEffect(() => {
    if (!currentUser || !hasIncidentJournalAccess(currentUser)) {
      setIncidents([]);
      setIncidentsError("");
      return;
    }
    fetchIncidents(false);
  }, [currentUser]);

  useEffect(() => {
    if (currentUser && hasIncidentJournalAccess(currentUser) && activeTab === "incidents") {
      fetchIncidents(false);
    }
  }, [currentUser, activeTab]);

  const loadIncidentMembers = async (incidentId: string) => {
    if (!getStoredToken() || !hasIncidentJournalAccess(currentUser)) return;

    setIncidentMembersState((prev) => ({
      ...prev,
      [incidentId]: {
        expanded: prev[incidentId]?.expanded ?? false,
        loading: true,
        loaded: false,
        error: "",
        users: prev[incidentId]?.users ?? [],
      },
    }));

    try {
      const res = await api.getIncidentLocation(incidentId);
      const users = res?.data?.users ?? [];
      setIncidentMembersState((prev) => ({
        ...prev,
        [incidentId]: {
          expanded: prev[incidentId]?.expanded ?? true,
          loading: false,
          loaded: true,
          error: "",
          users,
        },
      }));
    } catch (err) {
      const msg =
        err instanceof ApiError
          ? err.message
          : "Nie udało się pobrać listy członków zdarzenia.";
      setIncidentMembersState((prev) => ({
        ...prev,
        [incidentId]: {
          expanded: prev[incidentId]?.expanded ?? true,
          loading: false,
          loaded: false,
          error: msg,
          users: [],
        },
      }));
    }
  };

  const handleToggleIncidentMembers = (incidentId: string) => {
    const existing = incidentMembersState[incidentId];
    const willExpand = !existing?.expanded;

    setIncidentMembersState((prev) => {
      // Rozwinięte może być tylko jedno zdarzenie naraz — pozostałe zwijamy,
      // zachowując ich wcześniej pobraną listę członków w pamięci podręcznej.
      const next: Record<string, IncidentMembersState> = {};
      for (const [id, state] of Object.entries(prev)) {
        next[id] = {
          ...state,
          expanded: willExpand && id === incidentId,
        };
      }

      const current = next[incidentId] ?? {
        expanded: false,
        loading: false,
        loaded: false,
        error: "",
        users: [],
      };
      next[incidentId] = { ...current, expanded: willExpand };

      return next;
    });

    if (willExpand && (!existing || !existing.loaded)) {
      void loadIncidentMembers(incidentId);
    }
  };

  const fetchInvitations = async (silent = false) => {
    if (!getStoredToken()) {
      setInvitationsList([]);
      return;
    }
    if (!silent) setInvitationsLoading(true);
    try {
      const serverInvs = await api.getInvitations();
      const enriched = (Array.isArray(serverInvs) ? serverInvs : []).map((inv) => ({
        ...inv,
        role_name:
          inv.role_name ||
          INVITATION_ROLES.find((r) => r.id === inv.role_id)?.label ||
          "Strażak",
      }));
      setInvitationsList(enriched);
      setInviteError("");
      if (!silent) setFlashMsg("Zaktualizowano listę zaproszeń z serwera.");
    } catch (err) {
      setInvitationsList([]);
      const msg =
        err instanceof ApiError
          ? err.message
          : "Nie udało się pobrać listy zaproszeń z serwera.";
      setInviteError(msg);
    } finally {
      if (!silent) setInvitationsLoading(false);
    }
  };

  useEffect(() => {
    if (currentUser && canManageUsers && activeTab === "users") {
      fetchInvitations(true);
    }
  }, [currentUser, canManageUsers, activeTab]);

  const handleSendInvitation = async (e: React.FormEvent) => {
    e.preventDefault();
    setInviteError("");
    setInviteSuccess("");

    const emailTrimmed = inviteEmail.trim().toLowerCase();
    if (!emailTrimmed) {
      setInviteError("Podaj prawidłowy adres e-mail.");
      return;
    }

    setSendingInvite(true);
    try {
      const roleId = Number(inviteRole);
      const roleObj = INVITATION_ROLES.find((r) => r.id === roleId);
      const res = await api.createInvitation({
        email: emailTrimmed,
        role_id: roleId,
      });

      const newInv: PendingInvitation = {
        id: res.data?.id,
        email: res.data?.email || emailTrimmed,
        role_id: res.data?.role_id ?? roleId,
        role_name: res.data?.role_name || roleObj?.label || "Strażak",
        expires_at: res.data?.expires_at ?? null,
        created_at: res.data?.created_at || new Date().toISOString(),
      };

      setInvitationsList((prev) => {
        const filtered = prev.filter(
          (inv) => inv.email.toLowerCase() !== emailTrimmed,
        );
        return [newInv, ...filtered];
      });

      setInviteSuccess(
        res.message ||
          `Zaproszenie dla ${emailTrimmed} zostało pomyślnie wysłane.`,
      );
      setInviteEmail("");
    } catch (err) {
      if (err instanceof ApiError) {
        setInviteError(
          err.errors ? Object.values(err.errors).flat().join(" ") : err.message,
        );
      } else {
        setInviteError(
          "Błąd połączenia z serwerem podczas wysyłania zaproszenia.",
        );
      }
    } finally {
      setSendingInvite(false);
    }
  };

  const handleDeleteInvitation = async (id: number) => {
    const invToDelete = invitationsList.find((i) => i.id === id);
    if (
      !window.confirm(
        `Czy na pewno chcesz anulować i usunąć zaproszenie dla ${invToDelete?.email || "kandydata"}?`,
      )
    ) {
      return;
    }

    setDeletingInviteId(id);
    setInviteError("");
    setInviteSuccess("");

    try {
      await api.deleteInvitation(id);
      setInvitationsList((prev) => prev.filter((inv) => inv.id !== id));
      setInviteSuccess("Zaproszenie zostało pomyślnie anulowane.");
    } catch (err) {
      setInviteError(
        err instanceof ApiError
          ? err.message
          : "Nie udało się anulować zaproszenia na serwerze.",
      );
    } finally {
      setDeletingInviteId(null);
    }
  };

  const handleToggleBlockUser = async (targetUser: AdminUser) => {
    if (targetUser.id === currentUser?.id) {
      setFlashMsg("Nie możesz zablokować własnego konta.");
      return;
    }

    const isBlocking = targetUser.is_active;
    const confirmMsg = isBlocking
      ? `Czy na pewno chcesz zablokować konto użytkownika ${targetUser.full_name}? Spowoduje to natychmiastowe wylogowanie ze wszystkich urządzeń oraz wyłączenie alarmów FCM.`
      : `Czy chcesz odblokować konto użytkownika ${targetUser.full_name}?`;

    if (!window.confirm(confirmMsg)) {
      return;
    }

    setTogglingBlockUserId(targetUser.id);
    try {
      const res = isBlocking
        ? await api.blockAdminUser(targetUser.id)
        : await api.unblockAdminUser(targetUser.id);
      setUsers((prev) =>
        prev.map((u) => (u.id === res.data.id ? res.data : u)),
      );
      setFlashMsg(
        res.message ||
          (isBlocking
            ? `Konto ${targetUser.full_name} zostało zablokowane.`
            : `Konto ${targetUser.full_name} zostało odblokowane.`),
      );
    } catch (err) {
      const msg =
        err instanceof ApiError
          ? err.message
          : "Nie udało się zmienić statusu konta.";
      setUsersError(msg);
    } finally {
      setTogglingBlockUserId(null);
    }
  };

  const handleOpenEditUser = async () => {
    const userToEdit = users.find((u) => u.id === selectedUserId);
    if (!userToEdit) return;

    setUserModal({
      open: true,
      user: userToEdit,
      form: buildUserEditForm(userToEdit),
      saving: false,
      error: "",
    });

    try {
      const fresh = await api.getAdminUser(userToEdit.id);
      setUserModal((prev) =>
        prev.open && prev.user?.id === fresh.id
          ? { ...prev, user: fresh }
          : prev,
      );
    } catch {
      // lista już zawiera podstawowe dane użytkownika
    }
  };

  const handleSaveUser = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!userModal.user) return;

    if (userModal.form.role_ids.length === 0) {
      setUserModal((prev) => ({
        ...prev,
        error: "Użytkownik musi posiadać co najmniej jedną rolę.",
      }));
      return;
    }

    setUserModal((prev) => ({ ...prev, saving: true, error: "" }));
    try {
      const res = await api.updateAdminUser(
        userModal.user.id,
        buildUpdateUserPayload(userModal.form),
      );
      setUsers((prev) =>
        prev.map((u) => (u.id === res.data.id ? res.data : u)),
      );
      setFlashMsg(
        res.message || `Zaktualizowano dane użytkownika ${res.data.full_name}.`,
      );
      setUserModal({
        open: false,
        user: null,
        form: EMPTY_USER_FORM,
        saving: false,
        error: "",
      });

      if (currentUser && res.data.id === currentUser.id && getStoredToken()) {
        api
          .me()
          .then((me) => {
            setCurrentUser(me);
            saveSession(getStoredToken()!, me);
          })
          .catch(() => {});
      }
    } catch (err) {
      const errorMsg =
        err instanceof ApiError
          ? err.errors
            ? Object.values(err.errors).flat().join(" ")
            : err.message
          : "Błąd połączenia z serwerem podczas zapisywania zmian.";
      setUserModal((prev) => ({ ...prev, saving: false, error: errorMsg }));
    }
  };

  const canCreateIncident = hasSystemRole(currentUser);
  const canManageIncidentActions = hasIncidentActionAccess(currentUser);

  const handleFillFirehouseCoords = () => {
    if (currentUser?.firehouse?.latitude && currentUser?.firehouse?.longitude) {
      setNewIncForm((prev) => ({
        ...prev,
        latitude: String(currentUser.firehouse!.latitude),
        longitude: String(currentUser.firehouse!.longitude),
        address:
          prev.address ||
          (currentUser.firehouse?.address
            ? `${currentUser.firehouse.address}, ${currentUser.firehouse.city || ""}`
            : prev.address),
      }));
    } else {
      setNewIncForm((prev) => ({
        ...prev,
        latitude: "52.406370",
        longitude: "16.925167",
        address: prev.address || "ul. Strażacka 1, 60-001 Poznań",
      }));
    }
  };

  const handleResetIncidentForm = () => {
    setNewIncForm({
      main_category: "F",
      sub_category: "",
      address: "",
      incident_time: nowLocalInput(),
      latitude: "52.406370",
      longitude: "16.925167",
      description: "",
    });
    setIncidentFormError("");
  };

  const handleCreateIncidentSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setIncidentFormError("");
    setIncidentFormSuccess("");

    if (!newIncForm.sub_category.trim()) {
      setIncidentFormError(
        "Wpisz podkategorię zdarzenia (np. Budynek mieszkalny).",
      );
      return;
    }
    if (!newIncForm.address.trim()) {
      setIncidentFormError("Wpisz dokładny adres lub lokalizację zdarzenia.");
      return;
    }

    const lat = parseFloat(newIncForm.latitude);
    const lng = parseFloat(newIncForm.longitude);
    if (
      isNaN(lat) ||
      isNaN(lng) ||
      lat < -90 ||
      lat > 90 ||
      lng < -180 ||
      lng > 180
    ) {
      setIncidentFormError(
        "Podaj poprawne współrzędne GPS (szerokość -90..90, długość -180..180).",
      );
      return;
    }

    setCreatingIncident(true);

    let incidentTime = (newIncForm.incident_time || nowLocalInput()).replace(
      "T",
      " ",
    );
    if (/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/.test(incidentTime)) {
      incidentTime += ":00";
    }

    try {
      const res = await api.createIncident({
        main_category: newIncForm.main_category,
        sub_category: newIncForm.sub_category.trim(),
        description: newIncForm.description.trim() || undefined,
        incident_time: incidentTime,
        address: newIncForm.address.trim(),
        latitude: lat,
        longitude: lng,
        status: "ACTIVE",
      });

      const createdIncident = mapIncidentResource(res.data);
      setIncidents((prev) => [
        createdIncident,
        ...prev.filter((i) => i.id !== createdIncident.id),
      ]);
      setSelectedIncidentId(createdIncident.id);
      setIncidentsError("");
      setIncidentFormSuccess(
        `Zdarzenie [${MAIN_CATEGORY_LABELS[createdIncident.main_category]}: ${createdIncident.sub_category}] zostało zapisane w bazie danych i zadysponowane do strażaków.`,
      );
      setFlashMsg("Zarejestrowano nowe zdarzenie w bazie danych.");
      handleResetIncidentForm();
    } catch (err) {
      const msg =
        err instanceof ApiError
          ? err.errors
            ? Object.values(err.errors).flat().join(" ")
            : err.message
          : "Nie udało się zarejestrować zdarzenia w bazie danych.";
      setIncidentFormError(msg);
    } finally {
      setCreatingIncident(false);
    }
  };

  const handleOpenAddIncident = () => {
    if (!hasSystemRole(currentUser)) {
      setIncidentFormError(
        "Rejestracja nowego alarmu wymaga zalogowania na konto systemowe (urządzenie w remizie).",
      );
      return;
    }
    setIncidentModal({
      open: true,
      data: {
        main_category: "F",
        sub_category: "",
        description: "",
        incident_time: nowLocalInput(),
        address: "",
        latitude: 52.21584,
        longitude: 21.01121,
        status: "ACTIVE",
      },
      saving: false,
      error: "",
    });
  };

  const handleSaveIncident = async (e: React.FormEvent) => {
    e.preventDefault();
    setIncidentModal((prev) => ({ ...prev, saving: true, error: "" }));

    let incident_time = (
      incidentModal.data.incident_time || nowLocalInput()
    ).replace("T", " ");
    if (/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/.test(incident_time)) {
      incident_time += ":00";
    }

    try {
      const res = await api.createIncident({
        main_category: incidentModal.data.main_category || "F",
        sub_category:
          incidentModal.data.sub_category?.trim() || "Nieokreślona",
        description: incidentModal.data.description?.trim() || undefined,
        incident_time,
        address:
          incidentModal.data.address?.trim() || "Nieokreślona lokalizacja",
        latitude: Number(incidentModal.data.latitude) || 0,
        longitude: Number(incidentModal.data.longitude) || 0,
        status: "ACTIVE",
      });

      const createdIncident = mapIncidentResource(res.data);
      setIncidents((prev) => [
        createdIncident,
        ...prev.filter((i) => i.id !== createdIncident.id),
      ]);
      setSelectedIncidentId(createdIncident.id);
      setIncidentsError("");
      setIncidentModal({ open: false, data: {}, saving: false, error: "" });
      setFlashMsg(
        `Zarejestrowano zdarzenie (${MAIN_CATEGORY_LABELS[createdIncident.main_category]} - ${createdIncident.sub_category}) w bazie danych.`,
      );
    } catch (err) {
      const msg =
        err instanceof ApiError
          ? err.errors
            ? Object.values(err.errors).flat().join(" ")
            : err.message
          : "Nie udało się zarejestrować zdarzenia w bazie danych.";
      setIncidentModal((prev) => ({ ...prev, saving: false, error: msg }));
    }
  };

  const handleCloseIncident = async () => {
    if (!selectedIncidentId) return;
    const target = incidents.find((i) => i.id === selectedIncidentId);
    if (!target) return;

    setClosingIncident(true);
    setIncidentsError("");
    try {
      const res = await api.closeIncident(selectedIncidentId);
      const updatedIncident = mapIncidentResource(res);
      setIncidents((prev) =>
        prev.map((i) => (i.id === updatedIncident.id ? updatedIncident : i)),
      );
      setFlashMsg(
        `Zdarzenie (${MAIN_CATEGORY_LABELS[target.main_category]} - ${target.sub_category}) zostało zakończone w bazie danych.`,
      );
    } catch (err) {
      const msg =
        err instanceof ApiError
          ? err.message
          : "Nie udało się zakończyć zdarzenia w bazie danych.";
      setIncidentsError(msg);
    } finally {
      setClosingIncident(false);
    }
  };

  const handleSendIncident = async () => {
    if (!selectedIncidentId) return;
    const target = incidents.find((i) => i.id === selectedIncidentId);
    if (!target || target.notified) return;

    setSendingIncident(true);
    setIncidentsError("");
    try {
      const res = await api.markIncidentDeparted(selectedIncidentId);
      const updatedIncident = mapIncidentResource(res.data);
      setIncidents((prev) =>
        prev.map((i) => (i.id === updatedIncident.id ? updatedIncident : i)),
      );
      setFlashMsg(
        `Wysłano komunikat o wyjeździe wozu (${res.notified_users_count} strażaków w drodze).`,
      );
    } catch (err) {
      const msg =
        err instanceof ApiError
          ? err.message
          : "Nie udało się wysłać komunikatu o wyjeździe wozu.";
      setIncidentsError(msg);
    } finally {
      setSendingIncident(false);
    }
  };

  const activeIncidentsCount = incidents.filter(
    (i) => i.status === "ACTIVE",
  ).length;
  const selectedIncident =
    incidents.find((i) => i.id === selectedIncidentId) ?? undefined;

  // ===== Ekran logowania / rejestracji =====
  if (!currentUser) {
    return (
      <AuthScreen
        authView={authView}
        setAuthView={setAuthView}
        loginForm={loginForm}
        setLoginForm={setLoginForm}
        loginError={loginError}
        setLoginError={setLoginError}
        authLoading={authLoading}
        regSuccess={regSuccess}
        regForm={regForm}
        setRegForm={setRegForm}
        registerToken={registerToken}
        invitation={invitation}
        invitationError={invitationError}
        theme={theme}
        onToggleTheme={toggleTheme}
        onLoginSubmit={handleLoginSubmit}
        onRegisterSubmit={handleRegisterSubmit}
      />
    );
  }

  // ===== Ekran Główny Pulpitu =====
  return (
    <div className="app-shell">
      {/* Pasek Boczny / Nawigacja */}
      <Sidebar
        currentUser={currentUser}
        activeTab={activeTab}
        setActiveTab={setActiveTab}
        usersCount={usersMeta.total}
        incidentsCount={incidents.length}
        activeIncidentsCount={activeIncidentsCount}
        theme={theme}
        onSetTheme={setTheme}
        onLogout={handleLogout}
        onClearSearch={() => setSearchTerm("")}
      />

      {/* Główny Obszar Roboczy */}
      <div className="workspace">
        {activeTab === "dashboard" ? (
          <DashboardView
            users={users}
            usersTotal={usersMeta.total}
            usersLoading={usersLoading}
            usersError={usersError}
            canManageUsers={canManageUsers}
            incidents={incidents}
            currentUser={currentUser}
            setActiveTab={setActiveTab}
          />
        ) : activeTab === "map" ? (
          <LiveIncidentMap
            activeIncidents={incidents.filter((inc) => inc.status === "ACTIVE")}
            firehouse={currentUser.firehouse}
            selectedIncidentId={focusedIncidentIdOnMap}
            onSelectIncident={(id) => setFocusedIncidentIdOnMap(id)}
            onOpenIncidentForm={() => {
              setActiveTab("incidents");
            }}
            theme={theme}
          />
        ) : activeTab === "users" ? (
          <UsersView
            users={users}
            usersMeta={usersMeta}
            usersLoading={usersLoading}
            usersError={usersError}
            canManageUsers={canManageUsers}
            filters={userFilters}
            onChangeFilters={(next) =>
              setUserFilters((prev) => ({ ...prev, ...next }))
            }
            onResetFilters={() => setUserFilters(DEFAULT_USER_FILTERS)}
            onRefreshUsers={(showFlash = true) =>
              fetchUsers(userFilters, showFlash)
            }
            selectedUserId={selectedUserId}
            setSelectedUserId={setSelectedUserId}
            flashMsg={flashMsg}
            onOpenEditUser={handleOpenEditUser}
            onToggleBlockUser={handleToggleBlockUser}
            togglingBlockUserId={togglingBlockUserId}
            onCloseView={() => setActiveTab("dashboard")}
            currentUser={currentUser}
            invitationsList={invitationsList}
            invitationsLoading={invitationsLoading}
            onFetchInvitations={fetchInvitations}
            inviteEmail={inviteEmail}
            setInviteEmail={setInviteEmail}
            inviteRole={inviteRole}
            setInviteRole={setInviteRole}
            sendingInvite={sendingInvite}
            onSendInvitation={handleSendInvitation}
            onDeleteInvitation={handleDeleteInvitation}
            deletingInviteId={deletingInviteId}
            inviteError={inviteError}
            inviteSuccess={inviteSuccess}
            splitter={usersSplitter}
          />
        ) : (
          <IncidentsView
            incidents={incidents}
            incidentsLoading={incidentsLoading}
            incidentsError={incidentsError}
            incidentMembersState={incidentMembersState}
            onToggleIncidentMembers={handleToggleIncidentMembers}
            selectedIncidentId={selectedIncidentId}
            setSelectedIncidentId={setSelectedIncidentId}
            searchTerm={searchTerm}
            setSearchTerm={setSearchTerm}
            flashMsg={flashMsg}
            onOpenAddIncident={handleOpenAddIncident}
            onCloseIncident={handleCloseIncident}
            closingIncident={closingIncident}
            onSendIncident={handleSendIncident}
            sendingIncident={sendingIncident}
            canManageIncidentActions={canManageIncidentActions}
            selectedIncident={selectedIncident}
            onOpenMap={(incidentId) => {
              if (incidentId) {
                setFocusedIncidentIdOnMap(incidentId);
              }
              setActiveTab("map");
            }}
            onCloseView={() => setActiveTab("dashboard")}
            currentUser={currentUser}
            canCreateIncident={canCreateIncident}
            newIncForm={newIncForm}
            setNewIncForm={setNewIncForm}
            creatingIncident={creatingIncident}
            onCreateIncidentSubmit={handleCreateIncidentSubmit}
            onFillFirehouseCoords={handleFillFirehouseCoords}
            onResetIncidentForm={handleResetIncidentForm}
            incidentFormError={incidentFormError}
            incidentFormSuccess={incidentFormSuccess}
            splitter={incidentsSplitter}
          />
        )}
      </div>

      {/* Dialog Modala: Edycja Użytkownika */}
      <UserModal
        isOpen={userModal.open}
        user={userModal.user}
        currentUser={currentUser}
        form={userModal.form}
        saving={userModal.saving}
        error={userModal.error}
        onClose={() =>
          setUserModal({
            open: false,
            user: null,
            form: EMPTY_USER_FORM,
            saving: false,
            error: "",
          })
        }
        onChangeForm={(form) => setUserModal((prev) => ({ ...prev, form }))}
        onSubmit={handleSaveUser}
      />

      {/* Dialog Modala: Nowe Zgłoszenie Incydentu */}
      <IncidentModal
        isOpen={incidentModal.open}
        data={incidentModal.data}
        saving={incidentModal.saving}
        error={incidentModal.error}
        onClose={() =>
          setIncidentModal({
            open: false,
            data: {},
            saving: false,
            error: "",
          })
        }
        onChangeData={(data) => setIncidentModal({ ...incidentModal, data })}
        onSubmit={handleSaveIncident}
      />
    </div>
  );
}
