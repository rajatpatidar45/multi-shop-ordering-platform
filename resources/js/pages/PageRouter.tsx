import React from "react";
import { BrowserRouter, Route, Routes } from "react-router-dom";
import HomePage from "./HomePage";
import PrivacyPage from "./PrivacyPage";
import TermsPage from "./TermsPage";

export default function PageRouter() {
    return (
        <BrowserRouter>
            <Routes>
                <Route path="/" element={<HomePage />} />
                <Route path="/privacy" element={<PrivacyPage />} />
                <Route path="/voorwaarden" element={<TermsPage />} />
                <Route path="/termpage" element={<TermsPage />} />
            </Routes>
        </BrowserRouter>
    );
}
