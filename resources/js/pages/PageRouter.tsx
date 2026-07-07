import React from "react";
import { BrowserRouter, Route, Routes } from "react-router-dom";
import HomePage from "./HomePage";
import CardItem from "./CardItem";
import PrivacyPage from "./PrivacyPage";
import ProductConfigurationPage from "./ProductConfigurationPage";
import ThankYouPage from "./ThankYouPage";
import TermsPage from "./TermsPage";

export default function PageRouter() {
    return (
        <BrowserRouter>
            <Routes>
                <Route path="/" element={<HomePage />} />
                <Route path="/cart" element={<CardItem />} />
                <Route path="/card-item" element={<CardItem />} />
                <Route path="/product-config" element={<ProductConfigurationPage />} />
                <Route path="/thank-you" element={<ThankYouPage />} />
                <Route path="/privacy" element={<PrivacyPage />} />
                <Route path="/voorwaarden" element={<TermsPage />} />
                <Route path="/termpage" element={<TermsPage />} />
                <Route path="*" element={<HomePage />} />
            </Routes>
        </BrowserRouter>
    );
}
