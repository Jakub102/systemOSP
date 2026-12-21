export type Palette = {
  bg: string;
  cardBg: string;
  sand: string;
  textLight: string;
  textDim: string;
  red: string;
  redDark: string;
  green: string;
  white: string;
  whiteDim: string;
  border: string;
  inputBg: string;
  errorBg: string;
  trackOff: string;
};

export const lightPalette: Palette = {
  bg: "#E63A2E",
  cardBg: "#FFFFFF",
  sand: "#C9A96E",
  textLight: "#222222",
  textDim: "#9AA0A6",
  red: "#E63A2E",
  redDark: "#C32C22",
  green: "#2ECC71",
  white: "#FFFFFF",
  whiteDim: "rgba(255,255,255,0.85)",
  border: "#EEEEEE",
  inputBg: "#F4F4F6",
  errorBg: "#FFE5E5",
  trackOff: "#C9CDD2",
};

export const darkPalette: Palette = {
  bg: "#7A1A13",
  cardBg: "#1C1C1E",
  sand: "#8A7246",
  textLight: "#ECECEC",
  textDim: "#9AA0A6",
  red: "#FF6B5E",
  redDark: "#5E1510",
  green: "#3DDC84",
  white: "#FFFFFF",
  whiteDim: "rgba(255,255,255,0.80)",
  border: "#2F2F31",
  inputBg: "#2A2A2C",
  errorBg: "#3A1A18",
  trackOff: "#4A4A4D",
};

export const C = lightPalette;
