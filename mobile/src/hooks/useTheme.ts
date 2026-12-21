import { useColorScheme } from "react-native";
import { darkPalette, lightPalette, Palette } from "../constants/theme";

/** Paleta zgodna z motywem systemu. */
export const useTheme = (): Palette =>
  useColorScheme() === "dark" ? darkPalette : lightPalette;
