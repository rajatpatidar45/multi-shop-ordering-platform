import React from 'react';
import { ToastContainer } from 'react-toastify';
import PageRouter from './pages/PageRouter';

function App() {
    return (
        <>
            <PageRouter />
            <ToastContainer />
        </>
    );
}
export default App;