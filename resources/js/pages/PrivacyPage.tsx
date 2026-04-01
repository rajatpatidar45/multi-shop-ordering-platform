import React, {useEffect, useState } from "react";
import { Link } from "react-router-dom";
import { ArrowLeftIcon, ChevronDownIcon } from "../components/icons";
import { PRIVACY_ITEMS } from "../data";

const PrivacyPage = () => {
  const [openIndex, setOpenIndex] = useState(null);

  useEffect(() => {
    document.title = "Privacybeleid - Jumbo Dilsen-Stokkem";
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

        <h1 className="text-3xl font-bold mb-2">Privacybeleid</h1>
        <p className="text-muted-foreground mb-8">Laatst bijgewerkt: 26 maart 2026</p>

        <div className="space-y-2" data-orientation="vertical">
          {PRIVACY_ITEMS.map((item, index) => {
            const isOpen = openIndex === index;

            return (
              <div key={item.title} className="border rounded-lg px-4">
                <h3 className="flex">
                  <button
                    type="button"
                    onClick={() => setOpenIndex(isOpen ? null : index)}
                    className="flex flex-1 items-center justify-between py-4 transition-all hover:underline text-left font-semibold"
                    aria-expanded={isOpen}
                  >
                    {item.title}
                    <ChevronDownIcon className={`h-4 w-4 shrink-0 transition-transform duration-200 ${isOpen ? "rotate-180" : ""}`} />
                  </button>
                </h3>

                {isOpen && (
                  <div className="overflow-hidden text-sm">
                    <div className="pb-4 pt-0">
                      <p>{item.content}</p>
                    </div>
                  </div>
                )}
              </div>
            );
          })}
        </div>
      </div>
    </main>
  );
}
export default PrivacyPage;