import React from "react";
import LegalPageView from "../components/LegalPageView";

const PrivacyPage = () => {
  return (
    <LegalPageView
      pageType="privacy_policy"
      fallbackTitle="Privacybeleid"
      documentTitle="Privacybeleid - Jumbo Dilsen-Stokkem"
    />
  );
};

export default PrivacyPage;
