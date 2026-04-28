import React, { useEffect, useState } from "react";
import { Link, useLocation } from "react-router-dom";
import APIClient from "../api/ApiClient";
import { ShopHomeData } from "../helper/Constant";
import { ArrowLeftIcon } from "../components/icons";

type ThankYouLocationState = {
  orderNumber?: string | null;
};

type PaymentUiStatus = "pending" | "paid" | "failed" | "cancelled" | "expired";

const POLL_INTERVAL_MS = 4000;
const PENDING_STATUS_MESSAGE =
  "Thank you! We received your payment request. Your payment is being verified. Please do not place another order.";
const STRIPE_RETURN_RESET_FLAG = "stripe_checkout_return_reset_required";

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
  const queryParams = new URLSearchParams(location.search);
  const queryOrderNumber = queryParams.get("order") ?? "";
  const queryCheckoutSessionId = queryParams.get("checkout_session_id") ?? "";
  const paymentState = (queryParams.get("payment") ?? "").toLowerCase();
  const stateOrderNumber = typeof state?.orderNumber === "string" ? state.orderNumber : "";
  const orderNumber = stateOrderNumber || queryOrderNumber;
  const hasStripeReturnContext = paymentState === "success" || queryCheckoutSessionId !== "" || queryOrderNumber !== "";
  const [paymentVerificationStatus, setPaymentVerificationStatus] = useState<PaymentUiStatus>("pending");
  const [paymentStatusMessage, setPaymentStatusMessage] = useState<string>(PENDING_STATUS_MESSAGE);
  const [isPollingStatus, setIsPollingStatus] = useState<boolean>(false);

  useEffect(() => {
    try {
      window.sessionStorage.removeItem(STRIPE_RETURN_RESET_FLAG);
    } catch {
      // Ignore storage access issues
    }
  }, []);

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
          queryCheckoutSessionId || undefined,
          activeRequestController.signal
        );

        if (!isMounted) {
          return;
        }

        const nextStatus = normalizePaymentStatus(String(response?.data?.status ?? ""));
        const nextMessage =
          typeof response?.data?.message === "string" && response.data.message.trim() !== ""
            ? response.data.message
            : nextStatus === "paid"
              ? "Payment successful. Your order is confirmed."
              : nextStatus === "failed"
                ? "Payment failed. Please try again."
                : nextStatus === "cancelled" || nextStatus === "expired"
                  ? "Payment cancelled or expired."
                  : PENDING_STATUS_MESSAGE;

        setPaymentVerificationStatus(nextStatus);
        setPaymentStatusMessage(nextMessage);

        if (nextStatus === "paid" || nextStatus === "failed" || nextStatus === "cancelled" || nextStatus === "expired") {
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
  }, [hasStripeReturnContext, orderNumber, queryCheckoutSessionId]);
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
      ? "Payment successful"
      : paymentVerificationStatus === "failed"
        ? "Payment failed"
        : paymentVerificationStatus === "cancelled" || paymentVerificationStatus === "expired"
          ? "Payment cancelled or expired"
          : hasStripeReturnContext
            ? "Payment verification in progress"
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
