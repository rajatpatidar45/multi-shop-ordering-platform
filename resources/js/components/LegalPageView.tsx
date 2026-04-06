import React, { useEffect, useMemo, useState } from "react";
import { Link } from "react-router-dom";
import { ArrowLeftIcon, ChevronDownIcon } from "./icons";
import APIClient from "../api/ApiClient";
import { LOCAL_SHOP_ID } from "../helper/Constant";

type LegalPageType = "privacy_policy" | "terms_and_conditions";

type LegalPageViewProps = {
  pageType: LegalPageType;
  fallbackTitle: string;
  documentTitle: string;
};

type LegalPagePayload = {
  type: string;
  title: string;
  content: string | null;
  sections?: Array<{
    heading: string;
    content: string;
  }> | null;
  updated_at?: string | null;
};

type LegalPageResponse = {
  success: boolean;
  message: string;
  data: LegalPagePayload | null;
  errors: Record<string, string[]> | null;
};

declare global {
  interface Window {
    shop_data?: {
      id?: string | number;
      name?: string;
    } | null;
  }
}

type LegalSection = {
  title: string;
  content: string;
};

function formatDate(value?: string | null): string {
  if (!value) {
    return "";
  }

  const date = new Date(value);
  if (Number.isNaN(date.getTime())) {
    return "";
  }

  return new Intl.DateTimeFormat("nl-BE", {
    day: "numeric",
    month: "long",
    year: "numeric",
  }).format(date);
}

function splitSections(content: string | null): string[] {
  if (!content) {
    return [];
  }

  return content
    .split(/\n\s*\n/)
    .map((section) => section.trim())
    .filter(Boolean);
}

function parseLegacySection(section: string, fallbackTitle: string, index: number): LegalSection {
  const lines = section
    .split("\n")
    .map((line) => line.trim())
    .filter(Boolean);

  const heading = lines[0] ?? `${fallbackTitle} ${index + 1}`;
  const bodyLines = lines.slice(1);
  const content = bodyLines
    .map((line) => {
      if (line.startsWith("- ")) {
        return `<ul><li>${line.slice(2).trim()}</li></ul>`;
      }

      return `<p>${line}</p>`;
    })
    .join("");

  return {
    title: heading,
    content,
  };
}

export default function LegalPageView({ pageType, fallbackTitle, documentTitle }: LegalPageViewProps) {
  const [legalApiResponse, setLegalApiResponse] = useState<LegalPagePayload | null>(null);
  const [openSections, setOpenSections] = useState<number[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [errorMessage, setErrorMessage] = useState<string | null>(null);

  useEffect(() => {
    document.title = documentTitle;
  }, [documentTitle]);

  useEffect(() => {
    const controller = new AbortController();

    async function loadPage() {
      try {
        setIsLoading(true);
        setErrorMessage(null);

        const shopId = window.shop_data?.id ?? LOCAL_SHOP_ID;
        const result = await APIClient.getLegalApi(String(shopId), pageType, controller.signal);

        if (!result || !result.success || !result.data) {
          setLegalApiResponse(null);
          setErrorMessage(result?.message || "Unable to load this page.");
          return;
        }

        setLegalApiResponse(result.data);
        const sectionCount =
          result.data.sections?.length && result.data.sections.length > 0
            ? result.data.sections.length
            : splitSections(result.data.content).length;

        setOpenSections([]);
      } catch (error) {
        if (error instanceof DOMException && error.name === "AbortError") {
          return;
        }

        if ((error as { code?: string })?.code === "ERR_CANCELED") {
          return;
        }

        setLegalApiResponse(null);
        setOpenSections([]);
        setErrorMessage("Unable to load this page.");
      } finally {
        setIsLoading(false);
      }
    }

    loadPage();

    return () => controller.abort();
  }, [pageType]);

  const toggleSection = (index: number) => {
    setOpenSections((current) =>
      current.includes(index) ? current.filter((item) => item !== index) : [...current, index]
    );
  };

  const parsedSections = useMemo(() => {
    if (legalApiResponse?.sections && legalApiResponse.sections.length > 0) {
      return legalApiResponse.sections.map((section, index) => ({
        title: section.heading || `${legalApiResponse.title ?? fallbackTitle} ${index + 1}`,
        content: section.content || "",
      }));
    }

    return splitSections(legalApiResponse?.content ?? null).map((section, index) =>
      parseLegacySection(section, legalApiResponse?.title ?? fallbackTitle, index)
    );
  }, [legalApiResponse, fallbackTitle]);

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

        <h1 className="text-3xl font-bold mb-2">{legalApiResponse?.title ?? fallbackTitle}</h1>
        <p className="text-muted-foreground mb-8">Laatst bijgewerkt: {formatDate(legalApiResponse?.updated_at) || "-"}</p>

        {isLoading ? (
          <p className="text-muted-foreground mb-8">Pagina laden...</p>
        ) : errorMessage ? (
          <p className="text-muted-foreground mb-8">{errorMessage}</p>
        ) : parsedSections.length > 0 ? (
          <div className="space-y-3" data-orientation="vertical">
            {parsedSections.map((section, index) => {
              const isOpen = openSections.includes(index);

              return (
                <div key={`${pageType}-${index}`} className="border border-stone-200 rounded-2xl px-4 md:px-5 bg-white/60">
                  <h3 className="flex">
                    <button
                      type="button"
                      onClick={() => toggleSection(index)}
                      className="flex flex-1 items-center justify-between py-4 md:py-5 transition-all text-left font-semibold text-lg"
                      aria-expanded={isOpen}
                    >
                      {section.title}
                      <ChevronDownIcon
                        className={`h-4 w-4 shrink-0 transition-transform duration-200 ${isOpen ? "rotate-180" : ""}`}
                      />
                    </button>
                  </h3>

                  {isOpen && (
                    <div className="overflow-hidden text-sm md:text-base text-slate-600">
                      <div className="pb-4 md:pb-5 pt-0 space-y-4">
                        <div
                          className="leading-8 legal-page-richtext [&_p]:mb-4 [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:space-y-2 [&_ol]:list-decimal [&_ol]:pl-5 [&_ol]:space-y-2 [&_li]:leading-8"
                          dangerouslySetInnerHTML={{ __html: section.content }}
                        />
                      </div>
                    </div>
                  )}
                </div>
              );
            })}
          </div>
        ) : (
          <p className="text-muted-foreground mb-8">Geen inhoud beschikbaar.</p>
        )}
      </div>
    </main>
  );
}
