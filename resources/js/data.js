

export const DONUT_THEMES = ["Pasen", "Surprise"];
export const DONUT_PRICE = 1.59;



export function clamp(value, min, max) {
  return Math.min(max, Math.max(min, value));
}

export function formatCurrency(amount) {
  return new Intl.NumberFormat("nl-BE", {
    style: "currency",
    currency: "EUR",
  }).format(amount);
}
