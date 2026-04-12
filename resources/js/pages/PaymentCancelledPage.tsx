import React, { useMemo, useState } from "react";
import { Link, useLocation } from "react-router-dom";
import APIClient from "../api/ApiClient";
import { ShopHomeData } from "../helper/Constant";

function buildStripeReturnUrls(shopId: string | null) {
  const successUrl = new URL("/thank-you", window.location.origin);
  const cancelUrl = new URL("/payment-cancelled", window.location.origin);

  if (shopId) {
    successUrl.searchParams.set("shop_id", shopId);
    cancelUrl.searchParams.set("shop_id", shopId);
  }

  return {
    successUrl: successUrl.toString(),
    cancelUrl: cancelUrl.toString(),
  };
}

function PaymentCancelledPage() {
  const location = useLocation();
  const [isRetrying, setIsRetrying] = useState(false);
  const [errorMessage, setErrorMessage] = useState("");

  const queryParams = useMemo(() => new URLSearchParams(location.search), [location.search]);
  const orderNumber = queryParams.get("order") ?? "";
  const queryCheckoutSessionId = queryParams.get("checkout_session_id") ?? "";
  const checkoutSessionId = useMemo(() => {
    const fromQuery = queryCheckoutSessionId.trim();
    if (fromQuery !== "") {
      return fromQuery;
    }

    if (!orderNumber) {
      return "";
    }

    try {
      return (window.localStorage.getItem(`stripe_checkout_session_${orderNumber}`) ?? "").trim();
    } catch {
      return "";
    }
  }, [queryCheckoutSessionId, orderNumber]);
  const shopId = queryParams.get("shop_id");
  const homeUrl = shopId ? `/?shop_id=${encodeURIComponent(shopId)}` : "/";

  const shopData = (ShopHomeData ?? {}) as { name?: string };
  const shopName = typeof shopData.name === "string" && shopData.name.trim() ? shopData.name : "de winkel";

  const handleRetryPayment = async () => {
    if (!checkoutSessionId || isRetrying) {
      return;
    }

    setIsRetrying(true);
    setErrorMessage("");

    try {
      const { successUrl, cancelUrl } = buildStripeReturnUrls(shopId);
      const response = await APIClient.createCheckoutSessionApi({
        checkout_session_id: checkoutSessionId,
        success_url: successUrl,
        cancel_url: cancelUrl,
      });
      const nextCheckoutSessionId =
        typeof response?.data?.checkout_session_id === "string"
          ? response.data.checkout_session_id.trim()
          : "";
      const checkoutUrl = response?.data?.checkout_url;

      if (orderNumber && nextCheckoutSessionId !== "") {
        try {
          window.localStorage.setItem(`stripe_checkout_session_${orderNumber}`, nextCheckoutSessionId);
        } catch {
          // Ignore storage failures and continue checkout redirect.
        }
      }

      if (typeof checkoutUrl === "string" && checkoutUrl.trim() !== "") {
        window.location.href = checkoutUrl;
        return;
      }

      setErrorMessage("We konden geen Stripe checkout starten. Probeer opnieuw.");
    } catch (error: any) {
      const apiMessage = error?.response?.data?.message;
      setErrorMessage(typeof apiMessage === "string" && apiMessage ? apiMessage : "Opnieuw betalen is mislukt.");
    } finally {
      setIsRetrying(false);
    }
  };

  return (
    <main className="min-h-screen bg-background">
      <section className="py-12">
        <div className="container mx-auto px-6">
          <div className="max-w-2xl mx-auto rounded-2xl border border-border bg-card p-6 md:p-8 shadow-sm">
            <h1 className="text-2xl md:text-3xl font-extrabold text-foreground">Betaling geannuleerd</h1>
            <p className="mt-3 text-muted-foreground">
              Je betaling is niet afgerond. Je bestelling bij {shopName} is nog niet betaald.
            </p>

            {orderNumber ? (
              <div className="mt-5 rounded-xl border border-border bg-background px-4 py-3">
                <p className="text-xs uppercase tracking-wide text-muted-foreground font-semibold">Bestelnummer</p>
                <p className="mt-1 text-lg font-bold text-foreground">{orderNumber}</p>
              </div>
            ) : null}

            <p className="mt-4 text-sm text-muted-foreground">
              De definitieve betaalstatus wordt via Stripe webhook op de server bijgewerkt.
            </p>

            {errorMessage ? <p className="mt-4 text-sm text-red-600">{errorMessage}</p> : null}

            <div className="mt-7 flex flex-col sm:flex-row gap-3">
              {checkoutSessionId ? (
                <button
                  type="button"
                  onClick={handleRetryPayment}
                  disabled={isRetrying}
                  className="inline-flex items-center justify-center rounded-xl bg-primary px-6 py-3 font-bold text-black transition hover:bg-accent disabled:opacity-60"
                >
                  {isRetrying ? "Doorsturen naar Stripe..." : "Opnieuw betalen"}
                </button>
              ) : (
                <p className="text-sm text-muted-foreground">
                  Opnieuw betalen is alleen beschikbaar via een geldige Stripe checkout sessie.
                </p>
              )}
              <Link
                to={homeUrl}
                className="inline-flex items-center justify-center rounded-xl border border-border px-6 py-3 font-semibold text-foreground transition hover:bg-background"
              >
                Terug naar home
              </Link>
            </div>
          </div>
        </div>
      </section>
    </main>
  );
}

export default PaymentCancelledPage;
