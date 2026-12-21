import { useColorScheme } from "react-native";
import { darkPalette, lightPalette, Palette } from "../constants/theme";

export const useTheme = (): Palette =>
  useColorScheme() === "dark" ? darkPalette : lightPalette;
