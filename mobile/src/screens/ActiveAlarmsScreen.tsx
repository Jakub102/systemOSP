import React, { useCallback, useEffect, useMemo, useState } from "react";
import {
  View,
  Text,
  StyleSheet,
  FlatList,
  ActivityIndicator,
  RefreshControl,
  StatusBar,
  TouchableOpacity,
} from "react-native";
import { SafeAreaView } from "react-native-safe-area-context";
import { format } from "date-fns";
import { pl } from "date-fns/locale";
import { fetchActiveIncidents, sendAlarmResponse } from "../services/AlarmService";
import { getConflictMessage } from "../services/api";
import { startTracking, stopTracking } from "../services/LocationService";
import { Palette } from "../constants/theme";
import { useTheme } from "../hooks/useTheme";
import { ActiveIncident, RootStackParamList } from "../types";
import { StackScreenProps } from "@react-navigation/stack";

type Props = StackScreenProps<RootStackParamList, "ActiveAlarms">;

type Styles = ReturnType<typeof makeStyles>;

const CATEGORY_LABELS: Record<string, string> = {
  F: "Pożar",
  LT: "Miejscowe zagrożenie",
  A: "Wypadek",
  M: "Zdarzenie medyczne",
  FA: "Alarm fałszywy",
};

const ATTENDANCE_LABELS: Record<string, string> = {
  pending: "BEZ ODPOWIEDZI",
  accepted: "JADĘ",
  rejected: "NIE JADĘ",
  on_scene: "NA MIEJSCU",
};

const incidentTitle = (incident: ActiveIncident): string => {
  const category =
    CATEGORY_LABELS[incident.main_category ?? ""] ?? "Zdarzenie";
  const sub = incident.sub_category?.trim();

  return (sub ? `${category} - ${sub}` : category).toUpperCase();
};

function IncidentCard({
  incident,
  busy,
  error,
  onRespond,
  c,
  styles,
}: {
  incident: ActiveIncident;
  busy: boolean;
  error: string | null;
  onRespond: (incident: ActiveIncident, decision: string) => void;
  c: Palette;
  styles: Styles;
}) {
  const attendance = incident.my_attendance_status ?? "pending";
  const isGoing = attendance === "accepted" || attendance === "on_scene";
  const pillColor = isGoing ? c.green : attendance === "rejected" ? c.red : c.textDim;

  const time = incident.incident_time
    ? format(new Date(incident.incident_time), "d MMM yyyy, HH:mm", { locale: pl })
    : "brak daty";

  return (
    <View style={styles.card}>
      <View style={styles.cardHeader}>
        <Text style={styles.cardLabel}>ZDARZENIE TRWA</Text>
        <View style={[styles.pill, { backgroundColor: pillColor }]}>
          <Text style={styles.pillText}>
            {ATTENDANCE_LABELS[attendance] ?? attendance.toUpperCase()}
          </Text>
        </View>
      </View>

      <Text style={styles.itemType}>{incidentTitle(incident)}</Text>
      <Text style={styles.itemAddr}>{incident.address || "BRAK ADRESU"}</Text>
      {incident.description ? (
        <Text style={styles.itemDesc}>{incident.description}</Text>
      ) : null}
      <Text style={styles.itemDate}>{time}</Text>

      {attendance !== "on_scene" ? (
        <View style={styles.actions}>
          <TouchableOpacity
            style={[styles.btn, styles.btnGoing, isGoing && styles.btnCurrent]}
            onPress={() => onRespond(incident, "going")}
            disabled={busy}
            activeOpacity={0.85}
          >
            <Text style={styles.btnGoingText}>JADĘ</Text>
          </TouchableOpacity>

          <TouchableOpacity
            style={[
              styles.btn,
              styles.btnNotGoing,
              attendance === "rejected" && styles.btnCurrent,
            ]}
            onPress={() => onRespond(incident, "not_going")}
            disabled={busy}
            activeOpacity={0.85}
          >
            <Text style={styles.btnNotGoingText}>NIE JADĘ</Text>
          </TouchableOpacity>
        </View>
      ) : null}

      {busy ? <ActivityIndicator style={styles.cardLoader} color={c.red} /> : null}
      {error ? <Text style={styles.cardError}>{error}</Text> : null}
    </View>
  );
}

export default function ActiveAlarmsScreen(_: Props) {
  const c = useTheme();
  const styles = useMemo(() => makeStyles(c), [c]);
  const [items, setItems] = useState<ActiveIncident[]>([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [busyId, setBusyId] = useState<number | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [respondError, setRespondError] = useState<{
    incidentId: number;
    message: string;
  } | null>(null);

  const load = useCallback(async (showSpinner: boolean) => {
    if (showSpinner) setLoading(true);
    setError(null);

    try {
      setItems(await fetchActiveIncidents());
    } catch {
      setError("Błąd połączenia z serwerem");
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useEffect(() => {
    load(true);
  }, [load]);

  const handleRefresh = () => {
    setRefreshing(true);
    setRespondError(null);
    load(false);
  };

  const setAttendance = useCallback((id: number, attendance: string) => {
    setItems((prev) =>
      prev.map((item) =>
        item.id === id ? { ...item, my_attendance_status: attendance } : item,
      ),
    );
  }, []);

  const handleRespond = useCallback(
    async (incident: ActiveIncident, decision: string) => {
      const previous = incident.my_attendance_status ?? "pending";

      setBusyId(incident.id);
      setRespondError(null);
      setAttendance(incident.id, decision === "going" ? "accepted" : "rejected");

      try {
        const alarmId = String(incident.id);
        const result = await sendAlarmResponse(alarmId, decision);

        if (decision === "going" && !result.shouldStopTracking) {
          startTracking(alarmId).catch(() => {});
        } else {
          stopTracking(alarmId).catch(() => {});
        }

        load(false);
      } catch (e) {
        setAttendance(incident.id, previous);
        setRespondError({
          incidentId: incident.id,
          message: getConflictMessage(e) ?? "Nie udało się wysłać odpowiedzi",
        });
      } finally {
        setBusyId(null);
      }
    },
    [load, setAttendance],
  );

  const renderEmpty = () => {
    if (loading) return null;

    if (error) {
      return (
        <View style={styles.emptyContainer}>
          <Text style={styles.emptyError}>{error}</Text>
          <TouchableOpacity style={styles.retryBtn} onPress={() => load(true)}>
            <Text style={styles.retryText}>SPRÓBUJ PONOWNIE</Text>
          </TouchableOpacity>
        </View>
      );
    }

    return <Text style={styles.empty}>BRAK TRWAJĄCYCH ZDARZEŃ</Text>;
  };

  return (
    <View style={styles.root}>
      <StatusBar barStyle="light-content" backgroundColor={c.bg} />
      <SafeAreaView style={styles.safe} edges={["top", "bottom"]}>
        <View style={styles.header}>
          <Text style={styles.headerLabel}>JEDNOSTKA OSP</Text>
          <Text style={styles.headerTitle}>AKTYWNE ALARMY</Text>
        </View>

        {error && items.length > 0 ? (
          <Text style={styles.inlineError}>{error}</Text>
        ) : null}

        {loading && !refreshing ? (
          <ActivityIndicator style={styles.loader} color={c.white} size="large" />
        ) : (
          <FlatList
            data={items}
            keyExtractor={(item) => String(item.id)}
            renderItem={({ item }) => (
              <IncidentCard
                incident={item}
                busy={busyId === item.id}
                error={
                  respondError?.incidentId === item.id ? respondError.message : null
                }
                onRespond={handleRespond}
                c={c}
                styles={styles}
              />
            )}
            refreshControl={
              <RefreshControl
                refreshing={refreshing}
                onRefresh={handleRefresh}
                tintColor={c.white}
              />
            }
            contentContainerStyle={styles.listContent}
            ListEmptyComponent={renderEmpty}
          />
        )}
      </SafeAreaView>
    </View>
  );
}

const CARD_SHADOW = {
  elevation: 5,
  shadowColor: "#000",
  shadowOffset: { width: 0, height: 5 },
  shadowOpacity: 0.13,
  shadowRadius: 10,
};

const makeStyles = (c: Palette) =>
  StyleSheet.create({
    root: { flex: 1, backgroundColor: c.bg },
    safe: { flex: 1 },
    header: { paddingHorizontal: 24, paddingTop: 16, paddingBottom: 12 },
    headerLabel: {
      color: c.whiteDim,
      fontSize: 12,
      fontWeight: "700",
      letterSpacing: 1.5,
    },
    headerTitle: {
      color: c.white,
      fontSize: 28,
      fontWeight: "900",
      letterSpacing: 0.5,
      marginTop: 4,
    },
    loader: { flex: 1, marginTop: 60 },
    listContent: { padding: 20, paddingBottom: 32 },
    card: {
      backgroundColor: c.cardBg,
      padding: 18,
      borderRadius: 0,
      borderWidth: 4,
      borderColor: c.sand,
      marginBottom: 14,
      ...CARD_SHADOW,
    },
    cardHeader: {
      flexDirection: "row",
      justifyContent: "space-between",
      alignItems: "center",
      marginBottom: 8,
    },
    cardLabel: {
      color: c.textDim,
      fontSize: 10,
      fontWeight: "800",
      letterSpacing: 1.2,
    },
    itemType: { color: c.textLight, fontSize: 19, fontWeight: "900" },
    itemAddr: { color: c.textDim, fontSize: 14, marginTop: 2, fontWeight: "700" },
    itemDesc: { color: c.textDim, fontSize: 13, marginTop: 8, fontWeight: "600" },
    itemDate: { color: c.textDim, fontSize: 12, marginTop: 10, fontWeight: "700" },
    actions: {
      flexDirection: "row",
      gap: 12,
      marginTop: 16,
      borderTopWidth: 1,
      borderTopColor: c.border,
      paddingTop: 14,
    },
    btn: {
      flex: 1,
      paddingVertical: 14,
      borderRadius: 0,
      borderWidth: 3,
      alignItems: "center",
    },
    btnGoing: { borderColor: c.green },
    btnNotGoing: { borderColor: c.red },
    btnCurrent: { opacity: 0.45 },
    btnGoingText: { color: c.green, fontSize: 15, fontWeight: "900" },
    btnNotGoingText: { color: c.red, fontSize: 15, fontWeight: "900" },
    cardLoader: { marginTop: 12 },
    cardError: { color: c.red, fontSize: 13, fontWeight: "700", marginTop: 12 },
    pill: { paddingHorizontal: 12, paddingVertical: 6, borderRadius: 0 },
    pillText: {
      color: c.white,
      fontSize: 11,
      fontWeight: "900",
      letterSpacing: 0.5,
    },
    emptyContainer: { alignItems: "center", marginTop: 60, padding: 20 },
    inlineError: {
      color: c.red,
      fontSize: 13,
      fontWeight: "700",
      paddingHorizontal: 24,
    },
    emptyError: {
      color: c.white,
      fontSize: 14,
      fontWeight: "700",
      textAlign: "center",
      marginBottom: 16,
    },
    empty: {
      textAlign: "center",
      marginTop: 60,
      color: c.whiteDim,
      fontWeight: "800",
      fontSize: 14,
    },
    retryBtn: {
      backgroundColor: c.cardBg,
      borderRadius: 0,
      borderWidth: 4,
      borderColor: c.sand,
      paddingHorizontal: 24,
      paddingVertical: 14,
    },
    retryText: { color: c.red, fontSize: 13, fontWeight: "900" },
  });
