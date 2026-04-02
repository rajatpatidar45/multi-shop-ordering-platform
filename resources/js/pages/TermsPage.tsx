import React from "react";
import LegalPageView from "../components/LegalPageView";

const TermsPage = () => {
  return (
    <LegalPageView
      pageType="terms_and_conditions"
      fallbackTitle="Algemene Voorwaarden"
      documentTitle="Algemene Voorwaarden - Jumbo Dilsen-Stokkem"
    />
  );
};

export default TermsPage;
