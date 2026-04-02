import React, { useEffect, useMemo, useState } from "react";
import { Link } from "react-router-dom";
import { ArrowLeftIcon, ChevronDownIcon } from "./icons";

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
  paragraphs: string[];
  bullets: string[];
};

function splitSections(content: string | null): string[] {
  if (!content) {
    return [];
  }

  return content
    .split(/\n\s*\n/)
    .map((section) => section.trim())
    .filter(Boolean);
}

function formatDate(value?: string | null): string {
  if (!value) {
    return "26 maart 2026";
  }

  const date = new Date(value);
  if (Number.isNaN(date.getTime())) {
    return "26 maart 2026";
  }

  return new Intl.DateTimeFormat("nl-BE", {
    day: "numeric",
    month: "long",
    year: "numeric",
  }).format(date);
}

function parseSection(section: string, fallbackTitle: string, index: number): LegalSection {
  const lines = section
    .split("\n")
    .map((line) => line.trim())
    .filter(Boolean);

  const heading = lines[0] ?? `${fallbackTitle} ${index + 1}`;
  const bodyLines = lines.slice(1);
  const paragraphs: string[] = [];
  const bullets: string[] = [];

  bodyLines.forEach((line) => {
    if (line.startsWith("- ")) {
      bullets.push(line.slice(2).trim());
      return;
    }

    paragraphs.push(line);
  });

  return {
    title: heading,
    paragraphs,
    bullets,
  };
}

export default function LegalPageView({ pageType, fallbackTitle, documentTitle }: LegalPageViewProps) {
  const [page, setPage] = useState<LegalPagePayload | null>(null);
  const [openSections, setOpenSections] = useState<number[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [errorMessage, setErrorMessage] = useState<string | null>(null);

  const sections = useMemo(() => splitSections(page?.content ?? null), [page?.content]);

  useEffect(() => {
    document.title = documentTitle;
  }, [documentTitle]);

  useEffect(() => {
    const shopId = window.shop_data?.id;

    if (!shopId) {
      setErrorMessage("Shop information is not available.");
      setIsLoading(false);
      return;
    }

    const controller = new AbortController();

    async function loadPage() {
      try {
        setIsLoading(true);
        setErrorMessage(null);

        const params = new URLSearchParams({
          shop_id: String(shopId),
          type: pageType,
        });

        const response = await fetch(`/api/legal-page?${params.toString()}`, {
          signal: controller.signal,
          headers: {
            Accept: "application/json",
          },
        });

        const result: LegalPageResponse = await response.json();

        if (!response.ok || !result.success || !result.data) {
          setPage(null);
          setErrorMessage(result.message || "Unable to load this page.");
          return;
        }

        setPage(result.data);
        setOpenSections(Array.from({ length: splitSections(result.data.content).length }, (_, index) => index));
      } catch (error) {
        if (error instanceof DOMException && error.name === "AbortError") {
          return;
        }

        setPage(null);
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

  const parsedSections = useMemo(
    () => sections.map((section, index) => parseSection(section, page?.title ?? fallbackTitle, index)),
    [sections, page?.title, fallbackTitle]
  );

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

        <h1 className="text-3xl font-bold mb-2">{page?.title ?? fallbackTitle}</h1>
        <p className="text-muted-foreground mb-8">Laatst bijgewerkt: {formatDate(page?.updated_at)}</p>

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
                        {section.paragraphs.map((paragraph, paragraphIndex) => (
                          <p key={`${index}-p-${paragraphIndex}`} className="leading-8">
                            {paragraph}
                          </p>
                        ))}

                        {section.bullets.length > 0 && (
                          <ul className="list-disc pl-5 space-y-2 leading-8">
                            {section.bullets.map((bullet, bulletIndex) => (
                              <li key={`${index}-b-${bulletIndex}`}>{bullet}</li>
                            ))}
                          </ul>
                        )}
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
