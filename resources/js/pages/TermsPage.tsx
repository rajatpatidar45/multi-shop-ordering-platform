import React, {useEffect } from "react";
import { Link } from "react-router-dom";
import { ArrowLeftIcon } from "../components/icons";

const TermsPage = () => {
  useEffect(() => {
    document.title = "Algemene Voorwaarden - Jumbo Dilsen-Stokkem";
  }, []);

  return (
    <main className="min-h-screen bg-background">
      <div className="container mx-auto px-6 py-12 max-w-3xl">
        <Link
          to="/"
          className="inline-flex items-center gap-2 text-muted-foreground hover:text-foreground mb-8 transition-colors"
        >
          <ArrowLeftIcon className="h-4 w-4" />
          Terug naar de website
        </Link>

        <h1 className="text-3xl font-bold mb-4">Algemene Voorwaarden</h1>
        <p className="text-muted-foreground">
          Deze pagina is nog in opbouw. Vul hier de volledige algemene voorwaarden van Jumbo Dilsen-Stokkem aan.
        </p>
      </div>
    </main>
  );
}
export default TermsPage;