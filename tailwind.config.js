/** @type {import('tailwindcss').Config} */
export default {
  content: [
    "./resources/views/**/*.blade.php",
    "./resources/js/**/*.{js,jsx,ts,tsx}",
  ],
  theme: {
    extend: {
      colors: {
        primary: "#eeb717",
        "primary-foreground": "#ffffff",
        secondary: "#f59e0b",
        "secondary-foreground": "#ffffff",
        background: "#ffffff",
        foreground: "#000000",
        card: "#ffffff",
        "card-foreground": "#000000",
        muted: "#f3f4f6",
        "muted-foreground": "#6b7280",
        accent: "#fbbf24",
        "accent-foreground": "#ffffff",
        border: "#d1d5db",
        input: "#d1d5db",
        ring: "#eeb717",
        destructive: "#dc2626",
      },
      fontFamily: {
        sans: ["Nunito Sans", "sans-serif"],
      },
    },
  },
  plugins: [],
};
