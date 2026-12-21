import { useEffect } from "react";
import { startAlarmSound, stopAlarmSound } from "../../modules/alarm-sound";

/** Syrena na czas trwania alarmu, grana strumieniem alarmowym. */
export const useAlarmSound = (isActive: boolean) => {
  useEffect(() => {
    if (!isActive) return;

    startAlarmSound();
    return () => stopAlarmSound();
  }, [isActive]);
};
