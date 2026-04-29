import React, { useEffect, useRef, useState } from "react";
import { Link, useLocation } from "react-router-dom";
import APIClient from "../api/ApiClient";
import { ShopHomeData } from "../helper/Constant";
import { ArrowLeftIcon } from "../components/icons";

type ThankYouLocationState = {
  orderNumber?: string | null;
};

type PaymentUiStatus = "pending" | "paid" | "failed" | "cancelled" | "expired";
type StripeReturnContext = {
  orderNumber: string;
  checkoutSessionId: string;
  shopId: string;
  hasStripeQueryParams: boolean;
};

const POLL_INTERVAL_MS = 4000;
const LAST_THANK_YOU_ORDER_NUMBER_KEY = "stripe_last_thank_you_order_number";
const PENDING_STATUS_MESSAGE =
  "Bedankt! We hebben je betalingsaanvraag ontvangen. Je betaling wordt gecontroleerd. Plaats geen nieuwe bestelling.";
const PAID_STATUS_MESSAGE = "Betaling gelukt. Je bestelling is bevestigd.";

function paidCacheKey(orderNumber: string): string {
  return `stripe_paid_order_${orderNumber.trim().toLowerCase()}`;
}

function isOrderMarkedPaid(orderNumber: string): boolean {
  const normalizedOrderNumber = orderNumber.trim();
  if (normalizedOrderNumber === "") {
    return false;
  }

  try {
    return window.sessionStorage.getItem(paidCacheKey(normalizedOrderNumber)) === "1";
  } catch {
    return false;
  }
}

function markOrderAsPaid(orderNumber: string): void {
  const normalizedOrderNumber = orderNumber.trim();
  if (normalizedOrderNumber === "") {
    return;
  }

  try {
    window.sessionStorage.setItem(paidCacheKey(normalizedOrderNumber), "1");
  } catch {
    // Ignore storage access issues
  }
}

function getLastThankYouOrderNumber(): string {
  try {
    return (window.sessionStorage.getItem(LAST_THANK_YOU_ORDER_NUMBER_KEY) ?? "").trim();
  } catch {
    return "";
  }
}

function rememberLastThankYouOrderNumber(orderNumber: string): void {
  const normalizedOrderNumber = orderNumber.trim();
  if (normalizedOrderNumber === "") {
    return;
  }

  try {
    window.sessionStorage.setItem(LAST_THANK_YOU_ORDER_NUMBER_KEY, normalizedOrderNumber);
  } catch {
    // Ignore storage access issues
  }
}

function normalizePaymentStatus(value: string): PaymentUiStatus {
  const status = value.trim().toLowerCase();
  if (status === "paid") {
    return "paid";
  }
  if (status === "failed") {
    return "failed";
  }
  if (status === "cancelled") {
    return "cancelled";
  }
  if (status === "expired") {
    return "expired";
  }
  return "pending";
}

function ThankYouPage() {
  const location = useLocation();
  const state = (location.state as ThankYouLocationState | null) ?? null;
  const stateOrderNumber = typeof state?.orderNumber === "string" ? state.orderNumber : "";
  const stripeReturnContextRef = useRef<StripeReturnContext | null>(null);

  if (stripeReturnContextRef.current === null) {
    const queryParams = new URLSearchParams(location.search);
    const queryOrderNumber = (queryParams.get("order") ?? "").trim();
    const queryCheckoutSessionId = (queryParams.get("checkout_session_id") ?? "").trim();
    const paymentState = (queryParams.get("payment") ?? "").toLowerCase().trim();
    const queryShopId = (queryParams.get("shop_id") ?? "").trim();
    const cachedOrderNumber = getLastThankYouOrderNumber();
    const resolvedOrderNumber = stateOrderNumber || queryOrderNumber || cachedOrderNumber;

    if (resolvedOrderNumber !== "") {
      rememberLastThankYouOrderNumber(resolvedOrderNumber);
    }

    stripeReturnContextRef.current = {
      orderNumber: resolvedOrderNumber,
      checkoutSessionId: queryCheckoutSessionId,
      shopId: queryShopId,
      hasStripeQueryParams:
        paymentState === "success" || queryCheckoutSessionId !== "" || queryOrderNumber !== "",
    };
  }

  const stripeReturnContext = stripeReturnContextRef.current as StripeReturnContext;
  const orderNumber = stripeReturnContext.orderNumber;
  const isPaidFromCache = isOrderMarkedPaid(orderNumber);
  const hasStripeQueryParams = stripeReturnContext.hasStripeQueryParams;
  const hasStripeReturnContext =
    !isPaidFromCache && hasStripeQueryParams;
  const [paymentVerificationStatus, setPaymentVerificationStatus] = useState<PaymentUiStatus>(
    isPaidFromCache ? "paid" : "pending"
  );
  const [paymentStatusMessage, setPaymentStatusMessage] = useState<string>(
    isPaidFromCache ? PAID_STATUS_MESSAGE : PENDING_STATUS_MESSAGE
  );
  const [isPollingStatus, setIsPollingStatus] = useState<boolean>(false);

  useEffect(() => {
    if (!hasStripeQueryParams) {
      return;
    }

    const cleanQuery = new URLSearchParams();
    if (stripeReturnContext.shopId !== "") {
      cleanQuery.set("shop_id", stripeReturnContext.shopId);
    }

    const cleanUrl = cleanQuery.toString() !== ""
      ? `${location.pathname}?${cleanQuery.toString()}`
      : location.pathname;

    window.history.replaceState(window.history.state, "", cleanUrl);
  }, [hasStripeQueryParams, stripeReturnContext.shopId, location.pathname]);

  useEffect(() => {
    if (!hasStripeReturnContext || orderNumber === "") {
      return;
    }

    let isMounted = true;
    let pollTimer: ReturnType<typeof setTimeout> | null = null;
    let activeRequestController: AbortController | null = null;

    const pollPaymentStatus = async () => {
      if (!isMounted) {
        return;
      }

      setIsPollingStatus(true);
      activeRequestController?.abort();
      activeRequestController = new AbortController();

      try {
        const response = await APIClient.getOrderPaymentStatus(
          orderNumber,
          stripeReturnContext.checkoutSessionId || undefined,
          activeRequestController.signal
        );

        if (!isMounted) {
          return;
        }

        const nextStatus = normalizePaymentStatus(String(response?.data?.status ?? ""));
        const nextMessage =
          nextStatus === "paid"
            ? PAID_STATUS_MESSAGE
            : nextStatus === "failed"
              ? "Betaling mislukt. Probeer opnieuw."
              : nextStatus === "cancelled" || nextStatus === "expired"
                ? "Betaling geannuleerd of verlopen."
                : PENDING_STATUS_MESSAGE;

        setPaymentVerificationStatus(nextStatus);
        setPaymentStatusMessage(nextMessage);

        if (nextStatus === "pending") {
          try {
            await APIClient.fallbackVerifyOrderPayment(
              orderNumber,
              activeRequestController.signal
            );
          } catch {
            // Keep polling and wait for webhook/fallback to settle.
          }
        } else {
          if (nextStatus === "paid") {
            markOrderAsPaid(orderNumber);
          }
          return;
        }
      } catch {
        if (isMounted) {
          setPaymentVerificationStatus("pending");
          setPaymentStatusMessage(PENDING_STATUS_MESSAGE);
        }
      } finally {
        if (isMounted) {
          setIsPollingStatus(false);
        }
      }

      if (isMounted) {
        pollTimer = setTimeout(pollPaymentStatus, POLL_INTERVAL_MS);
      }
    };

    pollPaymentStatus();

    return () => {
      isMounted = false;
      if (pollTimer) {
        clearTimeout(pollTimer);
      }
      activeRequestController?.abort();
    };
  }, [hasStripeReturnContext, orderNumber, stripeReturnContext.checkoutSessionId]);

  const shopData = (ShopHomeData ?? {}) as {
    name?: string;
    hero_banner?: string;
    hero_heading?: string;
    hero_description?: string;
    hero_button_text?: string;
  };
  const shopName = typeof shopData.name === "string" && shopData.name.trim() ? shopData.name : "onze winkel";
  const heroBanner = typeof shopData.hero_banner === "string" ? shopData.hero_banner : "";
  const heroHeading =
    typeof shopData.hero_heading === "string" && shopData.hero_heading.trim()
      ? shopData.hero_heading
      : "Dank je wel voor je bestelling";
  const heroDescription =
    typeof shopData.hero_description === "string" && shopData.hero_description.trim()
      ? shopData.hero_description
      : `Je bestelling is ontvangen bij ${shopName}.`;
  const orderStatusTitle =
    paymentVerificationStatus === "paid"
      ? "Betaling gelukt"
      : paymentVerificationStatus === "failed"
        ? "Betaling mislukt"
        : paymentVerificationStatus === "cancelled" || paymentVerificationStatus === "expired"
          ? "Betaling geannuleerd of verlopen"
          : hasStripeReturnContext
            ? "Betaling wordt gecontroleerd"
            : "Je bestelling is bevestigd";
  const isStripeReturnFlow = hasStripeReturnContext;
  const isPendingVerification = isStripeReturnFlow && paymentVerificationStatus === "pending";
  const isFailedPayment =
    isStripeReturnFlow &&
    (paymentVerificationStatus === "failed" ||
      paymentVerificationStatus === "cancelled" ||
      paymentVerificationStatus === "expired");
  const isConfirmedPayment = !isStripeReturnFlow || paymentVerificationStatus === "paid";

  return (
    <main className="min-h-screen bg-background">
      <section className="relative min-h-[35vh] flex items-center overflow-hidden">
        <div className="absolute inset-0">
          <img src={heroBanner} alt={shopName} className="w-full h-full object-cover" loading="lazy" />
          <div className="absolute inset-0 bg-foreground/60" />
        </div>
        <div className="relative z-10 container mx-auto px-6 py-16">
          <div className="max-w-lg home-hero-content">
            <h1 className="text-3xl md:text-5xl font-extrabold text-white mb-3">{heroHeading}</h1>
            <p className="text-white/80 mb-6 max-w-md">{heroDescription}</p>
          </div>
        </div>
      </section>

      <section className="py-10">
        <div className="container mx-auto px-6">
          <div className="max-w-2xl mx-auto rounded-2xl border border-border bg-card p-6 md:p-8 shadow-sm">
            {isPendingVerification ? (
              <div className="rounded-xl border border-border bg-background px-4 py-6 text-center">
                <div className="inline-flex items-center justify-center gap-2 text-sm text-foreground">
                  <svg className="h-5 w-5 animate-spin text-primary" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle cx="12" cy="12" r="10" stroke="currentColor" strokeOpacity="0.2" strokeWidth="4" />
                    <path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" strokeWidth="4" strokeLinecap="round" />
                  </svg>
                  {isPollingStatus ? "Betalingsstatus wordt gecontroleerd..." : "Wachten op betalingsbevestiging..."}
                </div>
                <p className="mt-3 text-sm text-muted-foreground">{paymentStatusMessage}</p>
              </div>
            ) : null}

            {isFailedPayment ? (
              <div className="rounded-xl border border-red-200 bg-red-50 px-4 py-4">
                <h2 className="text-xl font-extrabold text-red-700">{orderStatusTitle}</h2>
                <p className="mt-2 text-sm text-red-700">{paymentStatusMessage}</p>
              </div>
            ) : null}

            {isConfirmedPayment ? (
              <>
                <div className="flex items-start gap-4">
                  <div className="h-12 w-12 rounded-full bg-primary/10 flex items-center justify-center text-primary shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" className="h-6 w-6">
                      <path
                        fillRule="evenodd"
                        d="M16.704 5.29a1 1 0 0 1 .006 1.414l-7.004 7.066a1 1 0 0 1-1.42 0L3.29 8.778a1 1 0 1 1 1.415-1.414l4.29 4.292 6.297-6.36a1 1 0 0 1 1.412-.006Z"
                        clipRule="evenodd"
                      />
                    </svg>
                  </div>

                  <div>
                    <h2 className="text-2xl font-extrabold text-foreground">Je bestelling is bevestigd</h2>
                    <p className="mt-2 text-muted-foreground">
                      Je ontvangt binnen enkele minuten een bevestiging per e-mail met alle details van je bestelling. Bewaar deze goed zodat je later eenvoudig je bestelling kunt bekijken en volgen.
                    </p>
                  </div>
                </div>

                {orderNumber ? (
                  <div className="mt-6 rounded-xl border border-border bg-background px-4 py-3">
                    <p className="text-xs uppercase tracking-wide text-muted-foreground font-semibold">Bestelnummer</p>
                    <p className="mt-1 text-lg font-bold text-foreground">{orderNumber}</p>
                  </div>
                ) : null}
              </>
            ) : null}

            <div className="mt-6 grid grid-cols-1 md:grid-cols-2 gap-3">
              <div className="rounded-xl border border-border bg-background px-4 py-3">
                <p className="font-semibold text-foreground">Afhaling</p>
                <p className="text-sm text-muted-foreground mt-1">Je bestelling staat klaar op het gekozen tijdstip.</p>
              </div>
              <div className="rounded-xl border border-border bg-background px-4 py-3">
                <p className="font-semibold text-foreground">Vragen?</p>
                <p className="text-sm text-muted-foreground mt-1">Neem gerust contact op met het team van {shopName}.</p>
              </div>
            </div>

            <div className="mt-7 flex flex-col sm:flex-row gap-3">
              <Link
                to="/"
                className="inline-flex items-center justify-center rounded-xl bg-primary px-6 py-3 font-bold text-black transition hover:bg-accent"
              >
                Verder winkelen
              </Link>
            </div>
          </div>
        </div>
      </section>

      <footer className="py-6 border-t border-border bg-background">
        <div className="container mx-auto px-6">
          <div className="flex flex-col sm:flex-row items-center justify-between gap-4">
            <Link to="/" className="inline-flex items-center gap-2 text-sm text-muted-foreground hover:text-foreground transition">
              <ArrowLeftIcon className="h-4 w-4" />
              Terug naar de website
            </Link>
            <div className="flex gap-4 text-sm">
              <Link to="/privacy" className="text-muted-foreground hover:text-foreground transition">
                Privacy
              </Link>
              <Link to="/voorwaarden" className="text-muted-foreground hover:text-foreground transition">
                Algemene Voorwaarden
              </Link>
            </div>
          </div>
        </div>
      </footer>
    </main>
  );
}

export default ThankYouPage;
