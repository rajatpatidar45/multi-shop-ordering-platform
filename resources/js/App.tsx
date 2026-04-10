import React, { useEffect } from 'react';
import { ToastContainer } from 'react-toastify';
import PageRouter from './pages/PageRouter';
import { ShopHomeData } from './helper/Constant';
import { applyAccentTheme } from './helper/theme';

function App() {
    const shopData = (ShopHomeData ?? {}) as { accent_color?: string };
    const accentColor = shopData.accent_color ?? (window as any)?.shop_accent_color;

    useEffect(() => {
        applyAccentTheme(accentColor);
    }, [accentColor]);

    return (
        <>
            <PageRouter />
            <ToastContainer />
        </>
    );
}
export default App;
