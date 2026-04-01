import React from 'react';
import { createRoot } from 'react-dom/client';

function ReactRenderCheck() {
    return (
        <main
            style={{
                minHeight: '100vh',
                display: 'grid',
                placeItems: 'center',
                background: '#f5f7fb',
                fontFamily: 'system-ui, sans-serif',
                padding: '24px',
            }}
        >
            <section
                style={{
                    width: '100%',
                    maxWidth: '560px',
                    background: '#ffffff',
                    border: '1px solid #d7deea',
                    borderRadius: '16px',
                    padding: '24px',
                    boxShadow: '0 12px 32px rgba(15, 23, 42, 0.08)',
                }}
            >
                <h1 style={{ margin: '0 0 12px', fontSize: '28px', color: '#0f172a' }}>
                    React is rendering
                </h1>
                <p style={{ margin: '0 0 12px', color: '#334155', lineHeight: 1.6 }}>
                    This is a minimal React function component mounted from
                    <code> resources/js/index.tsx</code>.
                </p>
                <p style={{ margin: 0, color: '#475569', lineHeight: 1.6 }}>
                    Render check time: {new Date().toLocaleString()}
                </p>
            </section>
        </main>
    );
}

const rootElement = document.getElementById('root');

if (rootElement) {
    createRoot(rootElement).render(
        <React.StrictMode>
            <ReactRenderCheck />
        </React.StrictMode>,
    );
} else {
    console.error('React mount failed: #root element was not found.');
}
