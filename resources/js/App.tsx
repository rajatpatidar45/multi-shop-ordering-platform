import React, { useEffect } from 'react';
import { ToastContainer } from 'react-toastify';
import PageRouter from './pages/PageRouter';
import { CartProvider } from './context/CartContext';
import { ShopHomeData } from './helper/Constant';
import { applyAccentTheme } from './helper/theme';

function App() {
    const shopData = (ShopHomeData ?? {}) as {
        accent_color?: string;
        button_font_color?: string;
    };
    const accentColor = shopData.accent_color ?? (window as any)?.shop_accent_color;
    const buttonFontColor = shopData.button_font_color ?? (window as any)?.shop_button_font_color;

    useEffect(() => {
        applyAccentTheme(accentColor, buttonFontColor);
    }, [accentColor, buttonFontColor]);

    return (
        <CartProvider>
            <PageRouter />
            <ToastContainer />
        </CartProvider>
    );
}
export default App;
