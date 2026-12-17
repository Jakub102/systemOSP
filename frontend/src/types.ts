import { useRef, useState, useEffect } from 'react';
import type { IncidentLocationUser } from './api';

export type ThemeMode = 'light' | 'dark';

const THEME_STORAGE_KEY = 'osp_theme';

export function getStoredTheme(): ThemeMode {
  try {
    const saved = localStorage.getItem(THEME_STORAGE_KEY);
    if (saved === 'dark' || saved === 'light') return saved;
  } catch {
    /* localStorage może być niedostępny (tryb prywatny) */
  }
  return 'light';
}

export function applyTheme(theme: ThemeMode): void {
  if (typeof document !== 'undefined') {
    document.documentElement.classList.toggle('dark', theme === 'dark');
    document.documentElement.style.colorScheme = theme;
  }
  try {
    localStorage.setItem(THEME_STORAGE_KEY, theme);
  } catch {
    /* pomijamy błąd zapisu */
  }
}

export type MainCategory = 'F' | 'LT' | 'A' | 'M' | 'FA';

export interface Incident {
  id: string;
  main_category: MainCategory;
  sub_category: string;
  description: string;
  incident_time: string;
  address: string;
  latitude: number;
  longitude: number;
  status: 'ACTIVE' | 'END';
  notified: boolean;
  departed_at?: string | null;
  ended_at?: string | null;
  participants_count?: number;
}

export interface IncidentMembersState {
  expanded: boolean;
  loading: boolean;
  loaded: boolean;
  error: string;
  users: IncidentLocationUser[];
}

export const MAIN_CATEGORY_LABELS: Record<MainCategory, string> = {
  F: 'Pożar',
  LT: 'Miejscowe zagrożenie',
  A: 'Wypadek',
  M: 'Zdarzenie medyczne',
  FA: 'Fałszywy alarm',
};

export const STATUS_LABELS: Record<'ACTIVE' | 'END', string> = {
  ACTIVE: 'W toku',
  END: 'Zakończone',
};

export function nowLocalInput(): string {
  const d = new Date();
  const pad = (n: number) => String(n).padStart(2, '0');
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
}

export function formatIncidentTime(value: string): string {
  const d = new Date(value.replace(' ', 'T'));
  if (isNaN(d.getTime())) return value;
  return d.toLocaleString('pl-PL', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
}

export function formatDateTime(value?: string | null): string {
  if (!value) return 'Brak terminu';
  const d = new Date(value);
  if (isNaN(d.getTime())) return value;
  return d.toLocaleString('pl-PL', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
}

export function useVerticalSplitter(storageKey: string, initialHeight = 260, minTop = 130, minBottom = 110) {
  const [bottomHeight, setBottomHeight] = useState<number>(() => {
    try {
      const saved = localStorage.getItem(storageKey);
      if (saved) {
        const parsed = parseFloat(saved);
        if (!isNaN(parsed) && parsed >= minBottom) return parsed;
      }
    } catch {
      // ignore
    }
    return initialHeight;
  });

  const [isDragging, setIsDragging] = useState(false);
  const containerRef = useRef<HTMLDivElement | null>(null);
  const heightRef = useRef(bottomHeight);
  heightRef.current = bottomHeight;

  useEffect(() => {
    if (!isDragging) return;

    const handlePointerMove = (e: MouseEvent | TouchEvent) => {
      if (!containerRef.current) return;
      const clientY = 'touches' in e ? e.touches[0].clientY : e.clientY;
      const rect = containerRef.current.getBoundingClientRect();
      const newHeight = rect.bottom - clientY;
      const clamped = Math.max(minBottom, Math.min(newHeight, rect.height - minTop));
      setBottomHeight(clamped);
    };

    const handlePointerUp = () => {
      setIsDragging(false);
      try {
        localStorage.setItem(storageKey, String(heightRef.current));
      } catch {
        /* uszkodzony zapis - wracamy do domyślnych */
      }
    };

    window.addEventListener('mousemove', handlePointerMove);
    window.addEventListener('mouseup', handlePointerUp);
    window.addEventListener('touchmove', handlePointerMove, { passive: false });
    window.addEventListener('touchend', handlePointerUp);

    document.body.style.userSelect = 'none';
    document.body.style.cursor = 'row-resize';

    return () => {
      window.removeEventListener('mousemove', handlePointerMove);
      window.removeEventListener('mouseup', handlePointerUp);
      window.removeEventListener('touchmove', handlePointerMove);
      window.removeEventListener('touchend', handlePointerUp);
      document.body.style.userSelect = '';
      document.body.style.cursor = '';
    };
  }, [isDragging, minTop, minBottom, storageKey]);

  return {
    bottomHeight,
    isDragging,
    containerRef,
    onMouseDown: (e: React.MouseEvent) => {
      e.preventDefault();
      setIsDragging(true);
    },
    onTouchStart: () => {
      setIsDragging(true);
    },
  };
}
