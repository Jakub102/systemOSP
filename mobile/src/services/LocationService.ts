import AsyncStorage from '@react-native-async-storage/async-storage';
import * as Location from 'expo-location';
import * as TaskManager from 'expo-task-manager';
import { api, IS_MOCK_API } from './api';

export const LOCATION_TASK = 'osp-location-tracking';

// Zadanie w tle nie widzi stanu Reacta, więc id zdarzenia trzymamy w pamięci.
const INCIDENT_KEY = 'trackingIncidentId';

const UPDATE_INTERVAL_MS = 15000;
const UPDATE_DISTANCE_M = 50;

export type TrackingPermission = 'granted' | 'foreground-only' | 'denied';

interface TrackResponse {
  message?: string;
  attendance_status?: string;
  distance_meters?: number;
  should_stop_tracking?: boolean;
}

export const isTracking = async (): Promise<boolean> => {
  try {
    return await Location.hasStartedLocationUpdatesAsync(LOCATION_TASK);
  } catch {
    return false;
  }
};

export const stopTracking = async (): Promise<void> => {
  try {
    if (await Location.hasStartedLocationUpdatesAsync(LOCATION_TASK)) {
      await Location.stopLocationUpdatesAsync(LOCATION_TASK);
    }
  } catch (e) {
    console.warn('[GPS] nie udalo sie zatrzymac sledzenia:', e);
  }

  await AsyncStorage.removeItem(INCIDENT_KEY).catch(() => {});
};

// Zwraca true, gdy serwer zakończył śledzenie.
const sendPosition = async (
  incidentId: string,
  latitude: number,
  longitude: number,
): Promise<boolean> => {
  if (IS_MOCK_API) {
    console.log(
      `[GPS] mock, zdarzenie ${incidentId}: ${latitude.toFixed(5)}, ${longitude.toFixed(5)}`,
    );
    return false;
  }

  try {
    const { data } = await api.post<TrackResponse>(
      `/incidents/${incidentId}/location`,
      { latitude, longitude },
    );

    if (data?.should_stop_tracking) {
      await stopTracking();
      return true;
    }
  } catch (e) {
    // Brak zasięgu w drodze jest normalny, kolejna pozycja poleci za chwilę.
    const message = e instanceof Error ? e.message : String(e);
    console.warn('[GPS] wysylka pozycji nieudana:', message);
  }

  return false;
};

TaskManager.defineTask<{ locations: Location.LocationObject[] }>(
  LOCATION_TASK,
  async ({ data, error }) => {
    if (error) {
      console.warn('[GPS] blad zadania w tle:', error.message);
      return;
    }

    const locations = data?.locations ?? [];
    const last = locations[locations.length - 1];
    if (!last) return;

    const incidentId = await AsyncStorage.getItem(INCIDENT_KEY);
    if (!incidentId) {
      await stopTracking();
      return;
    }

    await sendPosition(incidentId, last.coords.latitude, last.coords.longitude);
  },
);

export const getTrackingPermission = async (): Promise<TrackingPermission> => {
  const foreground = await Location.getForegroundPermissionsAsync();
  if (foreground.status !== 'granted') return 'denied';

  const background = await Location.getBackgroundPermissionsAsync();
  return background.status === 'granted' ? 'granted' : 'foreground-only';
};

// Zgoda "zawsze" to na Androidzie osobny krok po zgodzie na czas używania.
export const requestTrackingPermission = async (): Promise<TrackingPermission> => {
  const foreground = await Location.requestForegroundPermissionsAsync();
  if (foreground.status !== 'granted') return 'denied';

  const background = await Location.requestBackgroundPermissionsAsync();
  return background.status === 'granted' ? 'granted' : 'foreground-only';
};

export const startTracking = async (
  incidentId: string,
): Promise<TrackingPermission> => {
  await AsyncStorage.setItem(INCIDENT_KEY, incidentId);

  let permission = await getTrackingPermission();
  if (permission !== 'granted') {
    permission = await requestTrackingPermission();
  }

  if (permission === 'denied') {
    await AsyncStorage.removeItem(INCIDENT_KEY).catch(() => {});
    return permission;
  }

  // Pierwsza pozycja od razu, bez czekania na cykl zadania.
  try {
    const current = await Location.getCurrentPositionAsync({
      accuracy: Location.Accuracy.Balanced,
    });

    const arrived = await sendPosition(
      incidentId,
      current.coords.latitude,
      current.coords.longitude,
    );
    if (arrived) return permission;
  } catch (e) {
    console.warn('[GPS] nie udalo sie pobrac pozycji startowej:', e);
  }

  if (permission !== 'granted') return permission;

  try {
    if (await Location.hasStartedLocationUpdatesAsync(LOCATION_TASK)) {
      await Location.stopLocationUpdatesAsync(LOCATION_TASK);
    }

    await Location.startLocationUpdatesAsync(LOCATION_TASK, {
      accuracy: Location.Accuracy.High,
      timeInterval: UPDATE_INTERVAL_MS,
      distanceInterval: UPDATE_DISTANCE_M,
      pausesUpdatesAutomatically: false,
      showsBackgroundLocationIndicator: true,
      foregroundService: {
        notificationTitle: 'Wyjazd do remizy',
        notificationBody: 'Udostępnianie lokalizacji',
        notificationColor: '#E63A2E',
        killServiceOnDestroy: false,
      },
    });
  } catch (e) {
    console.warn('[GPS] nie udalo sie wystartowac sledzenia w tle:', e);
    return 'foreground-only';
  }

  return permission;
};
