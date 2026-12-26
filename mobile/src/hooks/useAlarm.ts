import { useState, useEffect, useRef, useCallback } from "react";
import { sendAlarmResponse, cancelAlarmNotification } from "../services/AlarmService";
import { getConflictMessage } from "../services/api";
import { startTracking, stopTracking } from "../services/LocationService";
import { AlarmData } from "../types";

export const ALARM_STATUS = {
  PENDING: "pending",
  GOING: "going",
  NOT_GOING: "not_going",
  NO_ANSWER: "no_answer",
};

const DEFAULT_DEADLINE_MINUTES = 3;

const formatSeconds = (total: number): string =>
  `${Math.floor(total / 60)}:${String(total % 60).padStart(2, "0")}`;

const deadlineOf = (data: AlarmData | null): number =>
  Math.max(0, Math.round((data?.responseDeadlineMinutes ?? DEFAULT_DEADLINE_MINUTES) * 60));

const secondsSince = (startedAt: number): number =>
  Math.max(0, Math.floor((Date.now() - startedAt) / 1000));

const statusAfter = (data: AlarmData | null, elapsed: number): string => {
  const deadline = deadlineOf(data);
  return deadline > 0 && elapsed >= deadline ? ALARM_STATUS.NO_ANSWER : ALARM_STATUS.PENDING;
};

export const useAlarm = (
  alarmData: AlarmData | null,
  onRespond?: (status: string) => void,
) => {
  const initialElapsed = alarmData?.receivedAt ? secondsSince(alarmData.receivedAt) : 0;
  const [status, setStatus] = useState<string>(() => statusAfter(alarmData, initialElapsed));
  const [elapsed, setElapsed] = useState<number>(initialElapsed);
  const [pendingDecision, setPendingDecision] = useState<string | null>(null);
  const isLoading = pendingDecision !== null;
  const [error, setError] = useState<string | null>(null);

  const timerRef = useRef<ReturnType<typeof setInterval> | null>(null);

  const deadlineSeconds = deadlineOf(alarmData);

  const isAnswered =
    status === ALARM_STATUS.GOING || status === ALARM_STATUS.NOT_GOING;
  const isOverdue = status === ALARM_STATUS.NO_ANSWER;

  useEffect(() => {
    if (!alarmData) return;

    const startedAt = alarmData.receivedAt ?? Date.now();

    setElapsed(secondsSince(startedAt));
    setStatus(statusAfter(alarmData, secondsSince(startedAt)));

    timerRef.current = setInterval(() => {
      setElapsed(secondsSince(startedAt));
    }, 1000);

    return () => {
      if (timerRef.current) clearInterval(timerRef.current);
    };
  }, [alarmData?.alarmId]);

  useEffect(() => {
    if (status !== ALARM_STATUS.PENDING || deadlineSeconds === 0) return;
    if (elapsed >= deadlineSeconds) setStatus(ALARM_STATUS.NO_ANSWER);
  }, [elapsed, deadlineSeconds, status]);

  useEffect(() => {
    if (isAnswered && timerRef.current) {
      clearInterval(timerRef.current);
      timerRef.current = null;
    }
  }, [isAnswered]);

  const respond = useCallback(
    async (decision: string) => {
      if (isAnswered || isLoading || !alarmData) return;

      setPendingDecision(decision);
      setError(null);

      try {
        const result = await sendAlarmResponse(alarmData.alarmId, decision);

        cancelAlarmNotification(alarmData.alarmId);

        if (timerRef.current) clearInterval(timerRef.current);

        const newStatus =
          decision === "going" ? ALARM_STATUS.GOING : ALARM_STATUS.NOT_GOING;

        if (newStatus === ALARM_STATUS.GOING && !result.shouldStopTracking) {
          startTracking(alarmData.alarmId).catch(() => {});
        } else {
          stopTracking(alarmData.alarmId).catch(() => {});
        }

        setStatus(newStatus);
        onRespond?.(newStatus);
      } catch (e) {
        setError(
          getConflictMessage(e) ?? "Błąd wysyłania odpowiedzi. Spróbuj jeszcze raz.",
        );
      } finally {
        setPendingDecision(null);
      }
    },
    [alarmData, isAnswered, isLoading, onRespond],
  );

  const remaining = Math.max(0, deadlineSeconds - elapsed);

  return {
    status,
    elapsed,
    remaining,
    isAnswered,
    isOverdue,
    displayTime: isOverdue ? formatSeconds(elapsed) : formatSeconds(remaining),
    displayLabel: isOverdue ? "czas od zgłoszenia" : "czas na odpowiedź",
    elapsedFormatted: formatSeconds(elapsed),
    isLoading,
    pendingDecision,
    error,
    respond,
  };
};
