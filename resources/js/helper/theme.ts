const DEFAULT_ACCENT_COLOR = "#FFC61A";
const DEFAULT_BUTTON_FONT_COLOR = "#000000";

function normalizeHexColor(value: unknown, fallback = DEFAULT_ACCENT_COLOR) {
  const color = String(value ?? "").trim();
  const isValidHex = /^#[0-9A-Fa-f]{6}$/.test(color);
  return isValidHex ? color.toUpperCase() : fallback;
}

function hexToRgb(hex: string) {
  const normalized = normalizeHexColor(hex).slice(1);
  const r = Number.parseInt(normalized.slice(0, 2), 16);
  const g = Number.parseInt(normalized.slice(2, 4), 16);
  const b = Number.parseInt(normalized.slice(4, 6), 16);
  return { r, g, b };
}

function darkenHex(hex: string, amount: number) {
  const { r, g, b } = hexToRgb(hex);
  const clamp = (value: number) => Math.max(0, Math.min(255, value));
  const factor = Math.max(0, Math.min(1, amount));
  const darkenedR = clamp(Math.round(r * (1 - factor)));
  const darkenedG = clamp(Math.round(g * (1 - factor)));
  const darkenedB = clamp(Math.round(b * (1 - factor)));

  return `#${[darkenedR, darkenedG, darkenedB]
    .map((value) => value.toString(16).padStart(2, "0"))
    .join("")
    .toUpperCase()}`;
}

function getReadableTextColor(hex: string) {
  const { r, g, b } = hexToRgb(hex);
  const brightness = (r * 299 + g * 587 + b * 114) / 1000;
  return brightness >= 140 ? "#000000" : "#FFFFFF";
}

export function applyAccentTheme(accentColor: unknown, buttonFontColor?: unknown) {
  if (typeof document === "undefined") {
    return;
  }

  const root = document.documentElement;
  const primaryColor = normalizeHexColor(accentColor);
  const buttonTextColor = normalizeHexColor(
    buttonFontColor,
    DEFAULT_BUTTON_FONT_COLOR,
  );
  const hoverColor = darkenHex(primaryColor, 0.12);
  const accentShade = darkenHex(primaryColor, 0.06);
  const foregroundColor = getReadableTextColor(primaryColor);

  root.style.setProperty("--color-primary", primaryColor);
  root.style.setProperty("--color-accent", accentShade);
  root.style.setProperty("--color-hover", hoverColor);
  root.style.setProperty("--color-ring", accentShade);
  root.style.setProperty("--color-primary-foreground", foregroundColor);
  root.style.setProperty("--color-accent-foreground", foregroundColor);
  root.style.setProperty("--btn-text-color", buttonTextColor);
}
