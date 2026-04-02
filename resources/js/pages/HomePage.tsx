import React, {useEffect, useMemo, useState } from "react";
import { Link } from "react-router-dom";
import heroImage from "../../assets/hero-jumbo-DpgrE-BH.jpg";
import BasketSection from "../components/BasketSection";
import DonutSlider from "../components/DonutSlider";
import { MinusIcon, PlusIcon } from "../components/icons";
import { BASKET_SECTIONS, DONUT_PRICE, DONUT_THEMES, clamp, formatCurrency } from "../data";

function ShoppingBagIcon() {
  return (
    <svg
      xmlns="http://www.w3.org/2000/svg"
      width="24"
      height="24"
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth="2"
      strokeLinecap="round"
      strokeLinejoin="round"
      className="w-5 h-5 text-primary"
    >
      <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path>
      <path d="M3 6h18"></path>
      <path d="M16 10a4 4 0 0 1-8 0"></path>
    </svg>
  );
}

function TrashIcon() {
  return (
    <svg
      xmlns="http://www.w3.org/2000/svg"
      width="24"
      height="24"
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth="2"
      strokeLinecap="round"
      strokeLinejoin="round"
      className="w-4 h-4"
    >
      <path d="M3 6h18"></path>
      <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"></path>
      <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"></path>
      <line x1="10" x2="10" y1="11" y2="17"></line>
      <line x1="14" x2="14" y1="11" y2="17"></line>
    </svg>
  );
}

function getProductUnitPrice(product) {
  if (typeof product.basePrice === "number") {
    return product.basePrice;
  }

  const numericText = product.priceLabel?.match(/\d+(?:[.,]\d+)?/)?.[0] ?? "0";
  const normalized = numericText.replace(",", ".");
  const parsed = Number.parseFloat(normalized);
  return Number.isNaN(parsed) ? 0 : parsed;
}

const DEFAULT_EXTRA_OPTIONS = [
  { name: "Vers geperst sinaasappelsap (1,5L)", price: 1.99 },
  { name: "Vers afgebakken ontbijtspek", price: 2.0 },
  { name: "4 plakjes zalm", price: 2.0 },
];

const DEFAULT_HERO_DESCRIPTION =
  "Ontdek ons heerlijk assortiment voor elk moment. Bestel eenvoudig online en wij zorgen dat jouw bestelling vers en met zorg voor je klaarstaat.";

function parseExtraCount(extraOptionsLabel) {
  const match = extraOptionsLabel?.match(/(\d+)/);
  return match ? Number.parseInt(match[1], 10) : 0;
}

function getProductExtras(product) {
  if (Array.isArray(product.extras) && product.extras.length > 0) {
    return product.extras;
  }

  const count = parseExtraCount(product.extraOptions);
  if (count > 0) {
    return DEFAULT_EXTRA_OPTIONS.slice(0, count);
  }

  return [];
}

function getSelectedExtrasTotal(item) {
  const extras = getProductExtras(item);
  const selected = Array.isArray(item.selectedExtraIndices) ? item.selectedExtraIndices : [];

  return selected.reduce((sum, index) => sum + (extras[index]?.price ?? 0), 0);
}

function getCartItemLineTotal(item) {
  const unitPrice = getProductUnitPrice(item);
  const extrasTotal = getSelectedExtrasTotal(item);
  return (unitPrice + extrasTotal) * item.quantity;
}

const HomePage = () => {
  const shopData = (window as any)?.shop_data ?? {};
  const shopName = shopData?.name || "Jumbo Dilsen-Stokkem";
  const heroBanner = shopData?.hero_banner || heroImage;
  const heroHeading = shopData?.hero_heading || `Welkom bij ${shopName}!`;
  const heroDescription = shopData?.hero_description || DEFAULT_HERO_DESCRIPTION;
  const heroButtonText = shopData?.hero_button_text || "Bestel nu";

  const [activeTab, setActiveTab] = useState("bestel");
  const [currentSlide, setCurrentSlide] = useState(1);
  const [isSubmitted, setIsSubmitted] = useState(false);

  const [showOrderSection, setShowOrderSection] = useState(false);
  const [cartItems, setCartItems] = useState([]);
  const [orderFormData, setOrderFormData] = useState({
    name: "",
    email: "",
    phone: "",
    pickupDate: "",
    pickupTime: "",
    note: "",
  });

  const [orderForm, setOrderForm] = useState({
    theme: "",
    quantity: 5,
    name: "",
    email: "",
    phone: "",
    pickupDate: "",
    note: "",
  });

  useEffect(() => {
    document.title = "Cadeaumanden - Jumbo Dilsen-Stokkem";
  }, []);

  const donutTotalAmount = useMemo(() => orderForm.quantity * DONUT_PRICE, [orderForm.quantity]);
  const formattedDonutTotal = useMemo(() => formatCurrency(donutTotalAmount), [donutTotalAmount]);

  const totalCartQuantity = useMemo(
    () => cartItems.reduce((sum, item) => sum + item.quantity, 0),
    [cartItems],
  );

  const cartTotal = useMemo(
    () => cartItems.reduce((sum, item) => sum + getCartItemLineTotal(item), 0),
    [cartItems],
  );

  const handleScrollToOrder = () => {
    const section = document.getElementById("bestel-section");
    section?.scrollIntoView({ behavior: "smooth", block: "start" });
  };

  const handlePrevSlide = () => {
    setCurrentSlide((prev) => (prev - 1 + 2) % 2);
  };

  const handleNextSlide = () => {
    setCurrentSlide((prev) => (prev + 1) % 2);
  };

  const updateField = (field, value) => {
    setOrderForm((prev) => ({ ...prev, [field]: value }));
    setIsSubmitted(false);
  };

  const updateQuantity = (nextValue) => {
    const safeQuantity = clamp(nextValue, 1, 100);
    setOrderForm((prev) => ({ ...prev, quantity: safeQuantity }));
    setIsSubmitted(false);
  };

  const handleSubmit = (event) => {
    event.preventDefault();
    setIsSubmitted(true);
  };

  const openOrderSection = (product) => {
    setCartItems((prev) => {
      const existingIndex = prev.findIndex((item) => item.name === product.name);
      if (existingIndex >= 0) {
        const updated = [...prev];
        updated[existingIndex] = {
          ...updated[existingIndex],
          quantity: updated[existingIndex].quantity + 1,
        };
        return updated;
      }

      return [...prev, { ...product, quantity: 1, selectedExtraIndices: [] }];
    });

    setShowOrderSection(true);

    setTimeout(() => {
      const section = document.getElementById("order-section");
      section?.scrollIntoView({ behavior: "smooth", block: "start" });
    }, 100);
  };
  const removeCartItem = (name) => {
    setCartItems((prev) => {
      const next = prev.filter((item) => item.name !== name);
      if (next.length === 0) {
        setShowOrderSection(false);
      }
      return next;
    });
  };

  const increaseCartQuantity = (name) => {
    setCartItems((prev) =>
      prev.map((item) => (item.name === name ? { ...item, quantity: item.quantity + 1 } : item)),
    );
  };

  const decreaseCartQuantity = (name) => {
    setCartItems((prev) => {
      const next = prev
        .map((item) => (item.name === name ? { ...item, quantity: item.quantity - 1 } : item))
        .filter((item) => item.quantity > 0);

      if (next.length === 0) {
        setShowOrderSection(false);
      }

      return next;
    });
  };

  const toggleCartItemExtra = (name, extraIndex) => {
    setCartItems((prev) =>
      prev.map((item) => {
        if (item.name !== name) {
          return item;
        }

        const selected = Array.isArray(item.selectedExtraIndices) ? item.selectedExtraIndices : [];
        const isChecked = selected.includes(extraIndex);

        return {
          ...item,
          selectedExtraIndices: isChecked
            ? selected.filter((index) => index !== extraIndex)
            : [...selected, extraIndex],
        };
      }),
    );
  };

  const updateOrderFormField = (field, value) => {
    setOrderFormData((prev) => ({ ...prev, [field]: value }));
  };

  const handleOrderSubmit = (event) => {
    event.preventDefault();

    console.log("Order submitted:", {
      items: cartItems,
      formData: orderFormData,
      total: cartTotal,
    });
  };

  return (
    <main>
      <section className="relative min-h-[35vh] flex items-center overflow-hidden">
        <div className="absolute inset-0">
          <img src={heroBanner} alt={shopName} className="w-full h-full object-cover" loading="lazy" />
          <div className="absolute inset-0 bg-foreground/60" />
        </div>
        <div className="relative z-10 container mx-auto px-6 py-16">
          <div className="max-w-lg">
            <h1 className="text-3xl md:text-5xl font-extrabold text-white mb-3">{heroHeading}</h1>
            <p className="text-white/80 mb-6 max-w-md">{heroDescription}</p>
            <button
              type="button"
              onClick={handleScrollToOrder}
              className="bg-primary hover:bg-accent text-primary-foreground font-bold px-6 py-3 rounded-lg transition"
            >
              {heroButtonText}
            </button>
          </div>
        </div>
      </section>

      <section id="bestel-section" className="py-8 bg-background">
        <div className="container mx-auto px-6">
          <div className="max-w-md mx-auto">
            <div className="flex rounded-lg border border-border overflow-hidden mb-6">
              <button
                type="button"
                onClick={() => setActiveTab("bestel")}
                className={`flex-1 py-3 text-sm font-bold transition ${
                  activeTab === "bestel"
                    ? "bg-primary text-primary-foreground"
                    : "bg-card text-muted-foreground hover:text-foreground"
                }`}
              >
                Cadeaumanden
              </button>
              <button
                type="button"
                onClick={() => setActiveTab("bestel-donuts")}
                className={`flex-1 py-3 text-sm font-bold transition ${
                  activeTab === "bestel-donuts"
                    ? "bg-primary text-primary-foreground"
                    : "bg-card text-muted-foreground hover:text-foreground"
                }`}
              >
                Happy Donuts
              </button>
            </div>
          </div>
        </div>
      </section>

      <section className=" bg-background tab-content" id="bestel">
        {activeTab === "bestel" && (
          <div className="container mx-auto px-6">
            <div className="max-w-7xl mx-auto">
              <div className="flex flex-col md:flex-row gap-4 mb-6">
                {BASKET_SECTIONS.map((section) => (
                  <BasketSection key={section.title} section={section} onAddToCart={openOrderSection} />
                ))}
              </div>
            </div>
          </div>
        )}

        {activeTab === "bestel" && showOrderSection && cartItems.length > 0 && (
          <div id="order-section" className="bg-background">
            <div className="container mx-auto px-6">
              <div className="max-w-md mx-auto mb-6">
                <div className="flex items-center gap-2 mb-3">
                  <ShoppingBagIcon />
                  <h3 className="text-base font-bold text-foreground">
                    Uw bestelling ({totalCartQuantity} item{totalCartQuantity > 1 ? "s" : ""})
                  </h3>
                </div>

                <div className="space-y-3">
                  {cartItems.map((item) => {
                    const itemExtras = getProductExtras(item);
                    const selectedExtraIndices = Array.isArray(item.selectedExtraIndices)
                      ? item.selectedExtraIndices
                      : [];
                    const lineTotal = getCartItemLineTotal(item);

                    return (
                      <div key={item.name} className="bg-card border border-border rounded-xl p-3">
                        <div className="flex items-start justify-between gap-2">
                          <div className="min-w-0">
                            <p className="font-semibold text-foreground text-sm">{item.name}</p>
                            <p className="text-xs text-muted-foreground mt-1">Aantal: {item.quantity}</p>
                          </div>

                          <div className="flex items-center gap-2 shrink-0">
                            <span className="font-bold text-secondary text-sm">{formatCurrency(lineTotal)}</span>
                            <button
                              type="button"
                              onClick={() => removeCartItem(item.name)}
                              className="text-muted-foreground hover:text-destructive transition"
                              aria-label="Verwijder product"
                            >
                              <TrashIcon />
                            </button>
                          </div>
                        </div>

                        {itemExtras.length > 0 && (
                          <div className="mt-2 space-y-1">
                            {itemExtras.map((extra, index) => {
                              const isChecked = selectedExtraIndices.includes(index);
                              const dataState = isChecked ? "checked" : "unchecked";
                              return (
                                <label
                                  key={`${item.name}-${extra.name}`}
                                  className="flex items-center gap-2.5 rounded-lg border p-2 cursor-pointer text-xs transition border-border hover:border-primary/30"
                                >
                                  <button
                                    type="button"
                                    role="checkbox"
                                    aria-checked={isChecked}
                                    data-state={dataState}
                                    value="on"
                                    onClick={() => toggleCartItemExtra(item.name, index)}
                                    className={`peer h-4 w-4 shrink-0 rounded-sm border border-primary ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 ${
                                      isChecked ? "bg-primary border-primary text-primary-foreground" : ""
                                    }`}
                                  />
                                  <span className="flex-1">{extra.name}</span>
                                  <span className="font-bold text-secondary">
                                    +{formatCurrency(extra.price)}
                                  </span>
                                </label>
                              );
                            })}
                          </div>
                        )}

                        <div className="mt-2 flex items-center gap-2">
                          <button
                            type="button"
                            onClick={() => decreaseCartQuantity(item.name)}
                            className="w-8 h-8 rounded-lg border border-input bg-background text-foreground flex items-center justify-center hover:bg-muted transition"
                            aria-label="Aantal verminderen"
                          >
                            <MinusIcon className="w-3 h-3" />
                          </button>
                          <button
                            type="button"
                            onClick={() => increaseCartQuantity(item.name)}
                            className="w-8 h-8 rounded-lg border border-input bg-background text-foreground flex items-center justify-center hover:bg-muted transition"
                            aria-label="Aantal verhogen"
                          >
                            <PlusIcon className="w-3 h-3" />
                          </button>
                        </div>
                      </div>
                    );
                  })}
                </div>

                <div className="border-t border-border mt-3 pt-3 flex justify-between">
                  <span className="font-bold text-foreground">Totaal</span>
                  <span className="font-extrabold text-secondary text-lg">{formatCurrency(cartTotal)}</span>
                </div>
              </div>
            </div>

            <div className="max-w-md mx-auto px-6 pb-12">
              <form className="space-y-4" onSubmit={handleOrderSubmit}>
                <div>
                  <label className="block text-sm font-semibold text-foreground mb-1" htmlFor="order-name">
                    Naam
                  </label>
                  <input
                    id="order-name"
                    type="text"
                    placeholder="Volledige naam"
                    value={orderFormData.name}
                    onChange={(event) => updateOrderFormField("name", event.target.value)}
                    className="w-full px-3 py-2 rounded-lg border border-input bg-background text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                    required
                  />
                </div>

                <div>
                  <label className="block text-sm font-semibold text-foreground mb-1" htmlFor="order-email">
                    E-mailadres
                  </label>
                  <input
                    id="order-email"
                    type="email"
                    placeholder="jouw@email.be"
                    value={orderFormData.email}
                    onChange={(event) => updateOrderFormField("email", event.target.value)}
                    className="w-full px-3 py-2 rounded-lg border border-input bg-background text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                    required
                  />
                </div>

                <div>
                  <label className="block text-sm font-semibold text-foreground mb-1" htmlFor="order-phone">
                    Telefoonnummer
                  </label>
                  <input
                    id="order-phone"
                    type="tel"
                    placeholder="+32 ..."
                    value={orderFormData.phone}
                    onChange={(event) => updateOrderFormField("phone", event.target.value)}
                    className="w-full px-3 py-2 rounded-lg border border-input bg-background text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                    required
                  />
                </div>

                <div>
                  <label className="block text-sm font-semibold text-foreground mb-1" htmlFor="order-pickup-date">
                    Gewenste ophaaldatum
                  </label>
                  <input
                    id="order-pickup-date"
                    type="date"
                    value={orderFormData.pickupDate}
                    onChange={(event) => updateOrderFormField("pickupDate", event.target.value)}
                    className="w-full px-3 py-2 rounded-lg border border-input bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                    required
                  />
                </div>

                <div>
                  <label className="block text-sm font-semibold text-foreground mb-1" htmlFor="order-pickup-time">
                    Gewenst afhaaltijdstip
                  </label>
                  <select
                    id="order-pickup-time"
                    value={orderFormData.pickupTime}
                    onChange={(event) => updateOrderFormField("pickupTime", event.target.value)}
                    className="w-full px-3 py-2 rounded-lg border border-input bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                    required
                  >
                    <option value="">Kies een tijdstip</option>
                    <option value="7:00">7:00</option>
                    <option value="7:30">7:30</option>
                    <option value="8:00">8:00</option>
                    <option value="8:30">8:30</option>
                    <option value="9:00">9:00</option>
                    <option value="9:30">9:30</option>
                    <option value="10:00">10:00</option>
                    <option value="Tussen 10:00 en 12:00">Tussen 10:00 en 12:00</option>
                  </select>
                </div>

                <div>
                  <label className="block text-sm font-semibold text-foreground mb-1" htmlFor="order-note">
                    Opmerking <span className="text-muted-foreground font-normal">(optioneel)</span>
                  </label>
                  <textarea
                    id="order-note"
                    placeholder="Bijv. 'Graag een kaartje met Gelukkige Verjaardag'"
                    rows={2}
                    value={orderFormData.note}
                    onChange={(event) => updateOrderFormField("note", event.target.value)}
                    className="w-full px-3 py-2 rounded-lg border border-input bg-background text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring resize-none"
                  />
                </div>

                <p className="text-xs text-muted-foreground text-center">
                  Bestellingen zijn niet annuleerbaar na betaling.
                </p>

                <button
                  type="submit"
                  className="w-full bg-primary hover:bg-accent text-primary-foreground font-bold py-3 rounded-lg transition disabled:opacity-60 flex items-center justify-center gap-2"
                >
                  Afrekenen - {formatCurrency(cartTotal)}
                </button>
              </form>
            </div>
          </div>
        )}

        {activeTab === "bestel-donuts" && (
          <div id="bestel-donuts" className="py-12 bg-background tab-content">
            <div className="container mx-auto px-6">
              <div className="relative max-w-2xl mx-auto">
                {orderForm.theme !== "" && (
                  <DonutSlider
                    currentSlide={currentSlide}
                    onPrev={handlePrevSlide}
                    onNext={handleNextSlide}
                    isMobile={false}
                  />
                )}
                <div className="bg-card rounded-xl border border-border p-6 mb-6">
                  <h3 className="text-lg font-bold text-card-foreground mb-1">Happy Donuts</h3>
                  <p className="text-muted-foreground text-sm mb-3">
                    Bestel nu vers gemaakte donuts, gemaakt door onze eigen chocolatier
                  </p>
                  <p className="text-xl font-bold text-secondary">
                    {formatCurrency(DONUT_PRICE)} <span className="text-sm font-normal text-muted-foreground">per stuk</span>
                  </p>
                </div>

                {orderForm.theme !== "" && (
                  <DonutSlider
                    currentSlide={currentSlide}
                    onPrev={handlePrevSlide}
                    onNext={handleNextSlide}
                    isMobile
                  />
                )}

                <form className="space-y-4" onSubmit={handleSubmit}>
                  <div>
                    <label className="block text-sm font-semibold text-foreground mb-1" htmlFor="theme">
                      Thema
                    </label>
                    <select
                      id="theme"
                      value={orderForm.theme}
                      onChange={(event) => updateField("theme", event.target.value)}
                      className="w-full px-3 py-2 rounded-lg border border-input bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                      required
                    >
                      <option value="">Kies een thema</option>
                      {DONUT_THEMES.map((themeOption) => (
                        <option key={themeOption} value={themeOption}>
                          {themeOption}
                        </option>
                      ))}
                    </select>
                  </div>

                  {orderForm.theme !== "" && (
                    <div className="space-y-4 animate-in fade-in slide-in-from-top-2 duration-300">
                      <div>
                        <label className="block text-sm font-semibold text-foreground mb-1" htmlFor="quantity">
                          Aantal donuts
                        </label>
                        <div className="flex items-center gap-3">
                          <button
                            type="button"
                            onClick={() => updateQuantity(orderForm.quantity - 1)}
                            className="w-10 h-10 rounded-lg border border-input bg-background text-foreground flex items-center justify-center hover:bg-muted transition"
                            aria-label="Aantal verminderen"
                          >
                            <MinusIcon className="w-4 h-4" />
                          </button>
                          <input
                            id="quantity"
                            type="number"
                            min="1"
                            max="100"
                            value={orderForm.quantity}
                            onChange={(event) => {
                              const value = Number.parseInt(event.target.value, 10);
                              updateQuantity(Number.isNaN(value) ? 1 : value);
                            }}
                            className="w-16 text-center text-xl font-bold text-foreground border border-input rounded-lg bg-background py-1 focus:outline-none focus:ring-2 focus:ring-ring [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none"
                          />
                          <button
                            type="button"
                            onClick={() => updateQuantity(orderForm.quantity + 1)}
                            className="w-10 h-10 rounded-lg border border-input bg-background text-foreground flex items-center justify-center hover:bg-muted transition disabled:opacity-40"
                            aria-label="Aantal verhogen"
                          >
                            <PlusIcon className="w-4 h-4" />
                          </button>
                        </div>
                      </div>

                      <div>
                        <label className="block text-sm font-semibold text-foreground mb-1" htmlFor="name">
                          Naam
                        </label>
                        <input
                          id="name"
                          type="text"
                          placeholder="Volledige naam"
                          value={orderForm.name}
                          onChange={(event) => updateField("name", event.target.value)}
                          className="w-full px-3 py-2 rounded-lg border border-input bg-background text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                          required
                        />
                      </div>

                      <div>
                        <label className="block text-sm font-semibold text-foreground mb-1" htmlFor="email">
                          E-mailadres
                        </label>
                        <input
                          id="email"
                          type="email"
                          placeholder="jouw@email.be"
                          value={orderForm.email}
                          onChange={(event) => updateField("email", event.target.value)}
                          className="w-full px-3 py-2 rounded-lg border border-input bg-background text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                          required
                        />
                      </div>

                      <div>
                        <label className="block text-sm font-semibold text-foreground mb-1" htmlFor="phone">
                          Telefoonnummer
                        </label>
                        <input
                          id="phone"
                          type="tel"
                          placeholder="+32 ..."
                          value={orderForm.phone}
                          onChange={(event) => updateField("phone", event.target.value)}
                          className="w-full px-3 py-2 rounded-lg border border-input bg-background text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                          required
                        />
                      </div>

                      <div>
                        <label className="block text-sm font-semibold text-foreground mb-1" htmlFor="pickupDate">
                          Gewenste ophaaldatum
                        </label>
                        <input
                          id="pickupDate"
                          type="date"
                          value={orderForm.pickupDate}
                          onChange={(event) => updateField("pickupDate", event.target.value)}
                          className="w-full px-3 py-2 rounded-lg border border-input bg-background text-left focus:outline-none focus:ring-2 focus:ring-ring transition text-foreground"
                          required
                        />
                      </div>

                      <div>
                        <label className="block text-sm font-semibold text-foreground mb-1" htmlFor="note">
                          Opmerking <span className="text-muted-foreground font-normal">(optioneel)</span>
                        </label>
                        <textarea
                          id="note"
                          placeholder="Bijv. 'Graag extra chocolade topping'"
                          rows={2}
                          value={orderForm.note}
                          onChange={(event) => updateField("note", event.target.value)}
                          className="w-full px-3 py-2 rounded-lg border border-input bg-background text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring resize-none"
                        />
                      </div>

                      <p className="text-xs text-muted-foreground text-center">
                        Bestellingen zijn niet annuleerbaar na betaling.
                      </p>

                      {isSubmitted && (
                        <p className="text-sm text-center text-green-700">
                          Bedankt! Je aanvraag is lokaal opgeslagen voor verwerking.
                        </p>
                      )}

                      <button
                        type="submit"
                        className="w-full bg-primary hover:bg-accent text-primary-foreground font-bold py-3 rounded-lg transition disabled:opacity-60 flex items-center justify-center gap-2"
                      >
                        Afrekenen - {formattedDonutTotal}
                      </button>
                    </div>
                  )}
                </form>
              </div>
            </div>
          </div>
        )}
      </section>

      <footer className="py-6 border-t border-border">
        <div className="container mx-auto px-6">
          <div className="flex flex-col sm:flex-row items-center justify-between gap-4">
            <p className="text-sm text-muted-foreground">© 2026 Jumbo Dilsen-Stokkem - Cadeaumanden</p>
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
export default HomePage;
