export const API_BASE_URL = import.meta.env.VITE_APP_BASE_API;
export const APP_NAME = import.meta.env.VITE_APP_NAME;
export const LOCAL_SHOP_ID = parseInt(import.meta.env.VITE_LOCAL_SHOP_ID, 10) || 1;

export const ShopHomeData = (window as any)?.shop_data;