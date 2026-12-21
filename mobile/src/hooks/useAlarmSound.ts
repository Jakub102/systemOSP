import { useEffect } from "react";
import { startAlarmSound, stopAlarmSound } from "../../modules/alarm-sound";

export const useAlarmSound = (isActive: boolean) => {
  useEffect(() => {
    if (!isActive) return;

    startAlarmSound();
    return () => stopAlarmSound();
  }, [isActive]);
};
