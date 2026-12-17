import { NativeModules, Platform } from 'react-native';
import * as Notifications from 'expo-notifications';
import type { FirebaseMessagingTypes } from '@react-native-firebase/messaging';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { api, IS_MOCK_API } from './api';
import { stopTracking } from './LocationService';
import { startAlarmSound, stopAlarmSound } from '../../modules/alarm-sound';
import { subHours, subDays } from 'date-fns';
import type {
  ActiveIncident,
  AlarmData,
  AlarmHistoryItem,
  AlarmHistoryResponse,
  LoginResponse,
  MeResponse,
  UserProfile,
} from '../types';

const isNative = !!NativeModules.RNFBAppModule;

type MessagingFn = () => FirebaseMessagingTypes.Module;

// Ustawienia kanalu sa w Androidzie niezmienne po jego utworzeniu, wiec kazda
// zmiana dzwieku albo kategorii audio wymaga NOWEGO id. Stare kasujemy nizej.
export const ALARM_CHANNEL_ID = 'osp-alarm-v5';
const LEGACY_CHANNEL_IDS = ['osp-alarm', 'osp-alarm-v2', 'osp-alarm-v3', 'osp-alarm-v4'];
const ALARM_SOUND = 'syrena.wav';
// Identyfikator kategorii nie moze zawierac znakow ':' ani '-'.
export const ALARM_CATEGORY_ID = 'ospalarm';
export const ACTION_GOING = 'going';
export const ACTION_NOT_GOING = 'notgoing';
// Komunikaty informacyjne nie moga isc kanalem alarmowym, bo graja
// syrena na strumieniu alarmowym i budza telefon jak wezwanie.
export const INFO_CHANNEL_ID = 'osp-info-v1';
export const MESSAGE_TYPE_ALARM = 'alarm';
export const MESSAGE_TYPE_VEHICLE_DEPARTED = 'vehicle_departed';
// Backend nie wysyla juz alarmow na temat FCM, tylko multicastem na
// tokeny urzadzen pobrane z bazy. Telefon, ktory nie zarejestruje
// swojego tokenu, nie dostanie nic.
const FCM_TOKEN_KEY = 'fcmToken';

let messagingFn: MessagingFn | null = null;

if (isNative) {
  try {
    messagingFn = require('@react-native-firebase/messaging').default as MessagingFn;
  } catch {
    console.log('Moduly natywne niedostepne, tryb demo');
  }
}

// Alarm na pierwszym planie obsluguje AlarmScreen z wlasna syrena, wiec
// powiadomienie w belce byloby drugim zrodlem dzwieku.
Notifications.setNotificationHandler({
  handleNotification: async () => ({
    shouldShowBanner: false,
    shouldShowList: true,
    shouldPlaySound: false,
    shouldSetBadge: false,
  }),
});

// Klient HTTP i tryb mock mieszkaja teraz w api.ts. Reeksport zostawiamy,
// zeby ekrany importujace je z AlarmService dzialaly bez zmian.
export { IS_MOCK_API };
export { setUnauthorizedHandler } from './api';

const VIBRATION_PATTERN = [0, 800, 200, 800, 200, 1000];

/**
 * Kanal alarmowy i przyciski powiadomienia.
 *
 * Kluczowe jest audioAttributes.usage ustawione na ALARM: dzieki temu syrena
 * gra na strumieniu alarmowym, a nie multimediow, wiec wyciszona muzyka nie
 * ucisza alarmu. bypassDnd pozwala przebic tryb "Nie przeszkadzac".
 */
export const setupNotificationChannels = async (): Promise<void> => {
  if (Platform.OS !== 'android') return;

  await Promise.all(
    LEGACY_CHANNEL_IDS.map((id) =>
      Notifications.deleteNotificationChannelAsync(id).catch(() => {}),
    ),
  );

  await Notifications.setNotificationChannelAsync(ALARM_CHANNEL_ID, {
    name: 'Alarmy OSP',
    description: 'Wezwania do wyjazdu - syrena i wibracja',
    importance: Notifications.AndroidImportance.MAX,
    sound: ALARM_SOUND,
    vibrationPattern: VIBRATION_PATTERN,
    enableVibrate: true,
    bypassDnd: true,
    lockscreenVisibility: Notifications.AndroidNotificationVisibility.PUBLIC,
    audioAttributes: {
      usage: Notifications.AndroidAudioUsage.ALARM,
      contentType: Notifications.AndroidAudioContentType.SONIFICATION,
      flags: {
        enforceAudibility: true,
        requestHardwareAudioVideoSynchronization: false,
      },
    },
  });

  await Notifications.setNotificationChannelAsync(INFO_CHANNEL_ID, {
    name: 'Komunikaty OSP',
    importance: Notifications.AndroidImportance.DEFAULT,
    enableVibrate: true,
    lockscreenVisibility: Notifications.AndroidNotificationVisibility.PUBLIC,
  });

  await Notifications.setNotificationCategoryAsync(ALARM_CATEGORY_ID, [
    {
      identifier: ACTION_GOING,
      buttonTitle: 'JADĘ',
      options: { opensAppToForeground: true },
    },
    {
      identifier: ACTION_NOT_GOING,
      buttonTitle: 'NIE JADĘ',
      options: { opensAppToForeground: false },
    },
  ]);
};

const toNumberOrNull = (value: unknown): number | null => {
  const parsed = parseFloat(String(value));
  return Number.isFinite(parsed) ? parsed : null;
};

const toStringOr = (value: unknown, fallback: string): string =>
  typeof value === 'string' && value ? value : fallback;

// Backend wysyla kilka rodzajow wiadomosci jednym kanalem FCM i rozroznia
// je polem type. Starsze zgloszenia tego pola nie mialy, wiec brak
// wartosci traktujemy jako alarm.
export const parseMessageType = (
  payload: Record<string, unknown> | null | undefined,
): string => toStringOr(payload?.type, MESSAGE_TYPE_ALARM);

export interface VehicleDepartedData {
  incidentId: string;
  title: string;
  body: string;
}

export const parseVehicleDeparted = (
  payload: Record<string, unknown> | null | undefined,
): VehicleDepartedData | null => {
  const incidentId = payload?.incident_id;
  if (typeof incidentId !== 'string' || !incidentId) return null;

  return {
    incidentId,
    title: toStringOr(payload?.title, 'WÓZ WYJECHAŁ Z REMIZY'),
    body: toStringOr(
      payload?.body,
      'Zastęp wyjechał do zdarzenia.',
    ),
  };
};

export const parseAlarmData = (
  payload: Record<string, unknown> | null | undefined,
): AlarmData | null => {
  if (parseMessageType(payload) !== MESSAGE_TYPE_ALARM) return null;

  // backend (FcmService) wysyla incident_id, category_name itd. a nie alarmId
  const alarmId = payload?.alarmId ?? payload?.incident_id;
  if (typeof alarmId !== 'string' || !alarmId) return null;

  const deadline = toNumberOrNull(payload?.responseDeadlineMinutes);

  let incidentType = toStringOr(payload?.incidentType, '');
  if (!incidentType) {
    const category = toStringOr(payload?.category_name, 'ALARM');
    const sub = toStringOr(payload?.sub_category, '');
    incidentType = sub ? `${category} - ${sub}` : category;
  }

  return {
    alarmId,
    incidentType: incidentType.toUpperCase(),
    address: toStringOr(payload?.address, ''),
    priority: toStringOr(payload?.priority, ''),
    notes: toStringOr(payload?.notes, toStringOr(payload?.description, '')),
    stationLat: toNumberOrNull(payload?.stationLat),
    stationLng: toNumberOrNull(payload?.stationLng),
    responseDeadlineMinutes: deadline ?? 3,
  };
};


const alarmToPayload = (alarm: AlarmData): Record<string, string> => ({
  alarmId: alarm.alarmId,
  incidentType: alarm.incidentType,
  address: alarm.address,
  priority: alarm.priority,
  notes: alarm.notes,
  stationLat: String(alarm.stationLat ?? ''),
  stationLng: String(alarm.stationLng ?? ''),
  responseDeadlineMinutes: String(alarm.responseDeadlineMinutes ?? 3),
});

export const showAlarmNotification = async (
  alarm: AlarmData,
  delaySeconds = 0,
): Promise<void> => {
  // Kanal podaje sie w triggerze. Przy trigger: null Android publikuje
  // powiadomienie na kanale domyslnym, czyli bez syreny, bez wlasnej
  // wibracji i bez obejscia trybu Nie przeszkadzac.
  const trigger: Notifications.NotificationTriggerInput =
    delaySeconds > 0
      ? {
          type: Notifications.SchedulableTriggerInputTypes.TIME_INTERVAL,
          seconds: delaySeconds,
          repeats: false,
          channelId: ALARM_CHANNEL_ID,
        }
      : { channelId: ALARM_CHANNEL_ID };

  await Notifications.scheduleNotificationAsync({
    // alarmId jako identyfikator powiadomienia - ten sam alarm nie zdubluje sie
    // w belce i da sie je potem skasowac po odpowiedzi.
    identifier: alarm.alarmId,
    content: {
      title: alarm.incidentType,
      body: [alarm.address, alarm.notes].filter(Boolean).join('\n') ||
        'Wezwanie do wyjazdu',
      data: alarmToPayload(alarm),
      sound: ALARM_SOUND,
      vibrate: VIBRATION_PATTERN,
      priority: 'max',
      categoryIdentifier: ALARM_CATEGORY_ID,
      autoDismiss: true,
    },
    trigger,
  });
};

export const showVehicleDepartedNotification = async (
  info: VehicleDepartedData,
): Promise<void> => {
  await Notifications.scheduleNotificationAsync({
    identifier: `departed-${info.incidentId}`,
    content: {
      title: info.title,
      body: info.body,
      priority: 'default',
    },
    trigger: { channelId: INFO_CHANNEL_ID },
  });
};

// Zastep wyjechal, wiec dojazd do remizy stracil sens. Serwer wysyla ten
// komunikat wlasnie po to, zebysmy przestali nadawac pozycje.
export const handleVehicleDeparted = async (
  payload: Record<string, unknown> | null | undefined,
): Promise<boolean> => {
  const info = parseVehicleDeparted(payload);
  if (!info) return false;

  await stopTracking().catch(() => {});
  cancelAlarmNotification(info.incidentId);
  await showVehicleDepartedNotification(info);

  return true;
};

export const cancelAlarmNotification = (alarmId: string) => {
  stopAlarmSound();
  Notifications.dismissNotificationAsync(alarmId).catch(() => {});
};

let backgroundHandlerRegistered = false;

export const registerBackgroundHandler = () => {
  if (!messagingFn || backgroundHandlerRegistered) return;

  try {
    messagingFn().setBackgroundMessageHandler(async (remoteMessage) => {
      try {
        await setupNotificationChannels();

        if (parseMessageType(remoteMessage.data) === MESSAGE_TYPE_VEHICLE_DEPARTED) {
          await handleVehicleDeparted(remoteMessage.data);
          return;
        }

        const alarm = parseAlarmData(remoteMessage.data);
        if (!alarm) return;

        await showAlarmNotification(alarm);
        startAlarmSound();
      } catch (e) {
        console.warn('Obsługa powiadomienia w tle nieudana:', e);
      }
    });
    backgroundHandlerRegistered = true;
  } catch (e) {
    console.warn('Nie udało się zarejestrować handlera tła:', e);
  }
};

/** Uprawnienie do powiadomien (Android 13+ oraz iOS). */
export const requestPushPermission = async (): Promise<boolean> => {
  const current = await Notifications.getPermissionsAsync();
  if (current.granted) return true;
  if (!current.canAskAgain) return false;

  const result = await Notifications.requestPermissionsAsync();
  return result.granted;
};

/** Czy aplikacja moze dzis wyswietlac powiadomienia - do ostrzezenia w UI. */
export const hasNotificationPermission = async (): Promise<boolean> => {
  const current = await Notifications.getPermissionsAsync();
  return current.granted;
};

export const initFCM = async (
  onAlarmReceived: (data: AlarmData) => void,
): Promise<(() => void) | null> => {
  if (!messagingFn) {
    console.warn('Tryb Demo: Push wyłączone w Expo Go');
    setTimeout(() => {
      onAlarmReceived({
        alarmId: 'TEST-1',
        incidentType: 'POŻAR LASU',
        address: 'Florianów, ul. Leśna 5',
        priority: 'ALARMOWY',
        notes: 'Zagrożone zabudowania',
      });
    }, 5000);
    return null;
  }

  const granted = await requestPushPermission();
  if (!granted) {
    console.warn('[FCM] Użytkownik odmówił uprawnień do powiadomień');
    return null;
  }

  const token = await messagingFn().getToken();
  await registerDeviceToken(token);

  const unsubscribeTokenRefresh = messagingFn().onTokenRefresh(async (newToken) => {
    await registerDeviceToken(newToken);
  });

  const unsubscribeMessage = messagingFn().onMessage(async (remoteMessage) => {
    if (parseMessageType(remoteMessage.data) === MESSAGE_TYPE_VEHICLE_DEPARTED) {
      await handleVehicleDeparted(remoteMessage.data);
      return;
    }

    const alarm = parseAlarmData(remoteMessage.data);
    if (alarm) onAlarmReceived(alarm);
  });

  return () => {
    unsubscribeMessage();
    unsubscribeTokenRefresh();
  };
};

// Backend nazywa decyzje inaczej niz ekran alarmu.
const ATTENDANCE_BY_STATUS: Record<string, string> = {
  going: 'accepted',
  not_going: 'rejected',
};

interface RespondResponse {
  attendance_status?: string;
  should_stop_tracking?: boolean;
}

export interface AlarmResponseResult {
  success: boolean;
  shouldStopTracking: boolean;
}

export const sendAlarmResponse = async (
  alarmId: string,
  status: string,
): Promise<AlarmResponseResult> => {
  const attendanceStatus = ATTENDANCE_BY_STATUS[status] ?? status;

  if (IS_MOCK_API) {
    await new Promise((resolve) => setTimeout(resolve, 400));
    console.log(`Odpowiedz na alarm ${alarmId}: ${attendanceStatus}`);
    return { success: true, shouldStopTracking: status !== 'going' };
  }

  const { data } = await api.post<RespondResponse>(
    `/incidents/${alarmId}/respond`,
    { attendance_status: attendanceStatus },
  );

  return { success: true, shouldStopTracking: !!data?.should_stop_tracking };
};

// Zdarzenia, ktore wciaz trwaja. Pozwalaja zmienic decyzje, gdy ktos
// odrzucil alarm przez pomylke albo zwolnil sie juz po odmowie.
export const fetchActiveIncidents = async (): Promise<ActiveIncident[]> => {
  if (IS_MOCK_API) {
    await new Promise((resolve) => setTimeout(resolve, 300));
    return [
      {
        id: 7,
        external_id: 'INC-1007',
        main_category: 'M',
        sub_category: 'Zalana ulica',
        description: 'Peknieta rura wodociagowa w gestej zabudowie.',
        address: 'ul. plk. Dabka, Gdynia',
        incident_time: new Date().toISOString(),
        status: 'ACTIVE',
        my_attendance_status: 'rejected',
      },
    ];
  }

  const { data } = await api.get<{ data: ActiveIncident[] }>('/incidents/my');
  return data?.data ?? [];
};

interface IncidentHistoryRow {
  id: number;
  category_name?: string | null;
  sub_category?: string | null;
  address?: string | null;
  incident_time?: string | null;
  my_attendance_status?: string | null;
}

// Serwer rozroznia cztery stany uczestnictwa, ekran historii trzy. Strazak
// obecny na miejscu to nadal strazak, ktory pojechal.
const HISTORY_STATUS: Record<string, AlarmHistoryItem['myStatus']> = {
  accepted: 'going',
  on_scene: 'going',
  rejected: 'not_going',
  pending: 'no_answer',
};

const toHistoryItem = (row: IncidentHistoryRow): AlarmHistoryItem => {
  const category = toStringOr(row.category_name, 'ZDARZENIE');
  const sub = toStringOr(row.sub_category, '');

  return {
    alarmId: String(row.id),
    incidentType: (sub ? `${category} - ${sub}` : category).toUpperCase(),
    address: toStringOr(row.address, ''),
    myStatus: HISTORY_STATUS[row.my_attendance_status ?? 'pending'] ?? 'no_answer',
    createdAt: toStringOr(row.incident_time, ''),
  };
};

export const fetchAlarmHistory = async (page = 1): Promise<AlarmHistoryResponse> => {
  if (!IS_MOCK_API) {
    const { data } = await api.get<{ data: IncidentHistoryRow[] }>(
      '/incidents/history',
      { params: { page, per_page: 20 } },
    );

    return { alarms: (data?.data ?? []).map(toHistoryItem) };
  }

  await new Promise((resolve) => setTimeout(resolve, 300));
  const now = new Date();
  return {
    alarms: [
      {
        alarmId: 'H-001',
        incidentType: 'Pożar lasu',
        address: 'ul. Leśna 5, Florianów',
        myStatus: 'going',
        createdAt: subHours(now, 1).toISOString(),
      },
      {
        alarmId: 'H-002',
        incidentType: 'Wypadek drogowy',
        address: 'DK7 km 142, Florianów',
        myStatus: 'not_going',
        createdAt: subDays(now, 1).toISOString(),
      },
      {
        alarmId: 'H-003',
        incidentType: 'Pożar budynku',
        address: 'ul. Strażacka 3',
        myStatus: 'no_answer',
        createdAt: subDays(now, 2).toISOString(),
      },
    ],
  };
};

export const getDeviceName = async (): Promise<string> => {
  const stored = await AsyncStorage.getItem('deviceName');
  if (stored) return stored;

  const generated = `${Platform.OS}-${Math.random().toString(36).slice(2, 10)}`;
  await AsyncStorage.setItem('deviceName', generated);
  return generated;
};

const persistProfile = async (user?: UserProfile | null): Promise<void> => {
  if (!user) return;

  const entries: [string, string][] = [];

  const fullName = user.full_name?.trim();
  if (fullName) entries.push(['userName', fullName]);

  const readiness = user.readiness_status?.trim();
  if (readiness) entries.push(['available', String(readiness === READINESS_ACTIVE)]);

  const lat = toNumberOrNull(user.firehouse?.latitude);
  const lng = toNumberOrNull(user.firehouse?.longitude);
  if (lat !== null && lng !== null) {
    entries.push(['stationLat', String(lat)], ['stationLng', String(lng)]);
  }

  if (entries.length) await AsyncStorage.multiSet(entries);
};

export const login = async (email: string, password: string): Promise<UserProfile> => {
  const deviceName = await getDeviceName();

  const { data } = await api.post<LoginResponse>('/login', {
    email: email.trim(),
    password,
    device_name: deviceName,
  });

  if (!data?.token) throw new Error('Serwer nie zwrocil tokenu logowania');

  await AsyncStorage.setItem('authToken', data.token);
  await persistProfile(data.user);

  // Token FCM zwykle istnieje juz przed logowaniem, ale nie dalo sie go
  // wtedy zarejestrowac. Teraz telefon trafia na liste urzadzen.
  const fcmToken = await AsyncStorage.getItem(FCM_TOKEN_KEY);
  if (fcmToken) await registerDeviceToken(fcmToken);

  return data.user;
};

export const fetchMe = async (): Promise<UserProfile | null> => {
  const { data } = await api.get<MeResponse>('/me');
  await persistProfile(data?.user);
  return data?.user ?? null;
};

export const READINESS_ACTIVE = 'active';
export const READINESS_INACTIVE = 'in_active';

/** Serwer wysyla alarm wylacznie do strazakow w gotowosci. */
export const updateReadiness = async (isAvailable: boolean): Promise<void> => {
  const readinessStatus = isAvailable ? READINESS_ACTIVE : READINESS_INACTIVE;

  if (IS_MOCK_API) {
    await new Promise((resolve) => setTimeout(resolve, 200));
    console.log(`Gotowosc: ${readinessStatus}`);
    return;
  }

  const { data } = await api.patch<MeResponse>('/me/readiness', {
    readiness_status: readinessStatus,
  });

  await persistProfile(data?.user);
};

export const getStationCoords = async (): Promise<{ lat: number; lng: number } | null> => {
  const stored = await AsyncStorage.multiGet(['stationLat', 'stationLng']);
  const lat = toNumberOrNull(stored[0]?.[1]);
  const lng = toNumberOrNull(stored[1]?.[1]);

  return lat !== null && lng !== null ? { lat, lng } : null;
};

export const registerDeviceToken = async (token: string): Promise<void> => {
  await AsyncStorage.setItem(FCM_TOKEN_KEY, token).catch(() => {});

  if (IS_MOCK_API) return;

  // Endpoint stoi za Sanctum. Bez tokenu logowania odpowiedzialby 401,
  // a nasz interceptor wyrzucilby uzytkownika na ekran logowania przy
  // samym starcie aplikacji. Rejestracje odkladamy wiec do logowania.
  const authToken = await AsyncStorage.getItem('authToken');
  if (!authToken) return;

  try {
    await api.post('/devices/register', {
      token,
      platform: Platform.OS,
      device_name: await getDeviceName(),
    });
  } catch (e: unknown) {
    const message = e instanceof Error ? e.message : String(e);
    console.warn('Rejestracja tokenu nieudana:', message);
  }
};

const unregisterDeviceToken = async (): Promise<void> => {
  const token = await AsyncStorage.getItem(FCM_TOKEN_KEY);
  if (!token || IS_MOCK_API) return;

  await api.delete('/devices/unregister', { data: { token } }).catch(() => {});
};

export const logout = async (): Promise<void> => {
  try {
    const token = await AsyncStorage.getItem('authToken');
    if (token) await api.post('/logout').catch(() => {});
    // Po wylogowaniu telefon musi zniknac z listy urzadzen, inaczej
    // dalej dostawalby alarmy nie swojej jednostki.
    await unregisterDeviceToken().catch(() => {});
    // Wylogowany telefon nie ma po co nadawac pozycji.
    await stopTracking().catch(() => {});
  } finally {
    await AsyncStorage.multiRemove([
      'authToken',
      'userName',
      'available',
      FCM_TOKEN_KEY,
      'stationLat',
      'stationLng',
    ]);
  }
};
