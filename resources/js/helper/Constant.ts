const getApiBaseUrl = (): string => {
  const envBaseUrl = String(import.meta.env.VITE_APP_BASE_API ?? "").trim();
  const browserOrigin =
    typeof window !== "undefined" && window.location?.origin
      ? window.location.origin
      : "";

  if (!envBaseUrl) {
    return browserOrigin ? `${browserOrigin}/api` : "/api";
  }

  try {
    const envUrl = new URL(envBaseUrl);
    if (
      browserOrigin &&
      (envUrl.hostname === "127.0.0.1" || envUrl.hostname === "localhost")
    ) {
      return `${browserOrigin}/api`;
    }
  } catch {
    return envBaseUrl;
  }

  return envBaseUrl;
};

export const API_BASE_URL = getApiBaseUrl();
export const APP_NAME = import.meta.env.VITE_APP_NAME;
export const LOCAL_SHOP_ID = parseInt(import.meta.env.VITE_LOCAL_SHOP_ID, 10) || 1;

export const ShopHomeData = (window as any)?.shop_data;
export const API_ENCRYPT_IDS = Boolean((window as any)?.api_encrypt_ids);
