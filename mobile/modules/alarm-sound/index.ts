import { Platform } from 'react-native';
import { requireOptionalNativeModule } from 'expo';

type AlarmSoundNative = {
  start(): boolean;
  stop(): boolean;
};

const native =
  Platform.OS === 'android'
    ? requireOptionalNativeModule<AlarmSoundNative>('AlarmSound')
    : null;

export const startAlarmSound = (): void => {
  try {
    native?.start();
  } catch (e) {
    console.warn('Nie udało się uruchomić syreny:', e);
  }
};

export const stopAlarmSound = (): void => {
  try {
    native?.stop();
  } catch {
  }
};
