import React, { useEffect, useMemo, useState } from "react";
import { Link } from "react-router-dom";
import BasketSection from "../components/BasketSection";
import CartItemCard from "../components/CartItemCard";
import OrderCheckoutForm from "../components/OrderCheckoutForm";
import { DONUT_PRICE,formatCurrency } from "../data";
import { ShopHomeData } from "../helper/Constant";
import APIClient from "../api/ApiClient";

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

const DONUT_TAB_NAME_PATTERN = /donut/i;
const PICKUP_TIME_OPTIONS = [
  "7:00",
  "7:30",
  "8:00",
  "8:30",
  "9:00",
  "9:30",
  "10:00",
  "Tussen 10:00 en 12:00",
];

function createTabKey(value) {
  return String(value)
    .toLowerCase()
    .trim()
    .replace(/\s+/g, "-")
    .replace(/[^a-z0-9-]/g, "");
}

function getTabTypeFromName(name) {
  return DONUT_TAB_NAME_PATTERN.test(name) ? "donuts" : "basket";
}

function parsePriceToNumber(priceText) {
  const numericText = String(priceText ?? "").match(/\d+(?:[.,]\d+)?/)?.[0] ?? "0";
  const parsed = Number.parseFloat(numericText.replace(",", "."));
  return Number.isNaN(parsed) ? 0 : parsed;
}

function splitProductContent(content) {
  if (Array.isArray(content)) {
    return content.map((line) => String(line).trim()).filter(Boolean);
  }

  if (typeof content !== "string") {
    return [];
  }

  const trimmed = content.trim();
  if (!trimmed) {
    return [];
  }

  // Handle markup like <ul><li>item1</li><li>item2</li></ul>
  if (trimmed.startsWith("<") && trimmed.includes("<li>")) {
    try {
      const parser = new DOMParser();
      const doc = parser.parseFromString(trimmed, "text/html");
      const listItems = Array.from(doc.querySelectorAll("li"));
      if (listItems.length > 0) {
        return listItems.map((li) => li.textContent?.trim() ?? "").filter(Boolean);
      }
    } catch (err) {
      // fallback to plain newline split if DOMParser isn't available or invalid HTML
    }
  }

  // Handle HTML with line breaks or paragraphs as a fallback
  if (trimmed.includes("<br") || trimmed.includes("<p")) {
    const stripped = trimmed
      .replace(/<\/?p>/gi, "\n")
      .replace(/<br\s*\/?>(\s*)/gi, "\n")
      .replace(/<[^>]+>/g, "");

    return stripped
      .split(/\r?\n/)
      .map((line) => line.trim())
      .filter(Boolean);
  }

  return trimmed
    .split(/\r?\n/)
    .map((line) => line.trim())
    .filter(Boolean);
}

function getProductExtrasFromGroups(optionGroups) {
  const groups = Array.isArray(optionGroups) ? optionGroups : [];
  return groups.map((group) => ({
    id: group?.id,
    name: group?.name,
    type: group?.type,
    sortOrder: group?.sort_order,
    values: Array.isArray(group?.values) ? group.values.map((value) => ({
      id: value?.id,
      name: value?.name,
      price: parsePriceToNumber(value?.price),
      sortOrder: value?.sort_order,
    })) : [],
  }));
}

function createPickupWindow(pickupStartDate, pickupEndDate) {
  if (!pickupStartDate && !pickupEndDate) {
    return "";
  }

  const formatDate = (value) =>
    new Date(value).toLocaleDateString("en-US", {
      month: "short",
      day: "numeric",
    });

  if (pickupStartDate && pickupEndDate) {
    return `Afhalen ${formatDate(pickupStartDate)} - ${formatDate(pickupEndDate)}`;
  }

  return `Afhalen ${formatDate(pickupStartDate || pickupEndDate)}`;
}

function mapSubcategoriesToSections(subcategories) {
  const sourceList = Array.isArray(subcategories) ? subcategories : [];

  return sourceList
    .map((subcategory) => {
      const sourceProducts = Array.isArray(subcategory?.products) ? subcategory.products : [];
      console.log(`Mapping products for subcategory "${subcategory?.name}":`, sourceProducts);
      const mappedProducts = sourceProducts.map((product) => {
        const optionGroups = getProductExtrasFromGroups(product?.option_groups);
        const basePrice = parsePriceToNumber(product?.price);
        const totalOptions = optionGroups.reduce((sum, group) => sum + (group.values?.length || 0), 0);

        return {
          id: product?.id,
          name: product?.name,
          priceLabel: formatCurrency(basePrice),
          basePrice,
          description: product?.short_description,
          extraOptions:
            totalOptions > 0
              ? `+ ${totalOptions} extra opties${totalOptions > 1 ? "s" : ""} beschikbaar`
              : "",
          image: product?.image,
          contents: splitProductContent(product?.content),
          optionGroups,
          pickupStartDate: product?.pickup_start_date,
          pickupEndDate: product?.pickup_end_date,
          pickupWindow: createPickupWindow(product?.pickup_start_date, product?.pickup_end_date),
        };
      });

      return {
        title: subcategory?.name,
        widthClass: mappedProducts.length > 2 ? "flex-[3_1_0%]" : "flex-[2_1_0%]",
        forceThreeColumns: mappedProducts.length > 2,
        products: mappedProducts,
      };
    })
    .filter((section) => section.products.length > 0);
}

function startOfLocalDay(date) {
  return new Date(date.getFullYear(), date.getMonth(), date.getDate());
}

function addDays(date, days) {
  const result = new Date(date);
  result.setDate(result.getDate() + days);
  return startOfLocalDay(result);
}

function parseYmd(value) {
  if (!value || typeof value !== "string") {
    return null;
  }

  const [yearText, monthText, dayText] = value.split("-");
  const year = Number.parseInt(yearText, 10);
  const month = Number.parseInt(monthText, 10);
  const day = Number.parseInt(dayText, 10);

  if (!year || !month || !day) {
    return null;
  }

  return new Date(year, month - 1, day);
}

function parsePickupDateValue(value) {
  if (!value) {
    return null;
  }

  if (value instanceof Date && !Number.isNaN(value.getTime())) {
    return startOfLocalDay(value);
  }

  const parsedYmd = parseYmd(String(value));
  if (parsedYmd && !Number.isNaN(parsedYmd.getTime())) {
    return startOfLocalDay(parsedYmd);
  }

  const fallbackDate = new Date(String(value));
  if (Number.isNaN(fallbackDate.getTime())) {
    return null;
  }

  return startOfLocalDay(fallbackDate);
}

function normalizePickupWindow(startValue, endValue) {
  let startDate = parsePickupDateValue(startValue);
  let endDate = parsePickupDateValue(endValue);

  if (!startDate && !endDate) {
    return null;
  }

  if (!startDate) {
    startDate = endDate;
  }

  if (!endDate) {
    endDate = startDate;
  }

  if (startDate > endDate) {
    return {
      startDate: endDate,
      endDate: startDate,
    };
  }

  return { startDate, endDate };
}

function getProductExtras(product) {
  if (Array.isArray(product.optionGroups) && product.optionGroups.length > 0) {
    return product.optionGroups;
  }

  return [];
}

const DEFAULT_ACCENT_COLOR = "#FFC61A";

function normalizeHexColor(value, fallback = DEFAULT_ACCENT_COLOR) {
  const color = String(value ?? "").trim();
  const isValidHex = /^#[0-9A-Fa-f]{6}$/.test(color);
  return isValidHex ? color.toUpperCase() : fallback;
}

function hexToRgb(hex) {
  const normalized = normalizeHexColor(hex).slice(1);
  const r = Number.parseInt(normalized.slice(0, 2), 16);
  const g = Number.parseInt(normalized.slice(2, 4), 16);
  const b = Number.parseInt(normalized.slice(4, 6), 16);
  return { r, g, b };
}

function darkenHex(hex, amount) {
  const { r, g, b } = hexToRgb(hex);
  const clamp = (value) => Math.max(0, Math.min(255, value));
  const factor = Math.max(0, Math.min(1, amount));
  const darkenedR = clamp(Math.round(r * (1 - factor)));
  const darkenedG = clamp(Math.round(g * (1 - factor)));
  const darkenedB = clamp(Math.round(b * (1 - factor)));

  return `#${[darkenedR, darkenedG, darkenedB]
    .map((value) => value.toString(16).padStart(2, "0"))
    .join("")
    .toUpperCase()}`;
}

function getReadableTextColor(hex) {
  const { r, g, b } = hexToRgb(hex);
  const brightness = (r * 299 + g * 587 + b * 114) / 1000;
  return brightness >= 140 ? "#000000" : "#FFFFFF";
}

function getSelectedExtrasTotal(item) {
  const optionGroups = getProductExtras(item);
  const selected = Array.isArray(item.selectedExtraIndices) ? item.selectedExtraIndices : [];
  let total = 0;

  selected.forEach((selection) => {
    if (typeof selection === 'object' && selection.groupIndex !== undefined && selection.valueIndex !== undefined) {
      const group = optionGroups[selection.groupIndex];
      const value = group?.values?.[selection.valueIndex];
      if (value) {
        total += value.price;
      }
    }
  });

  return total;
}

function getCartItemLineTotal(item) {
  const unitPrice = getProductUnitPrice(item);
  const extrasTotal = getSelectedExtrasTotal(item);
  return (unitPrice + extrasTotal) * item.quantity;
}

const HomePage = () => {
  const windowShopData = ShopHomeData;
  const shopData = {
    ...(windowShopData ?? {}),
    id: windowShopData?.id,
  };
  const shopName = shopData?.name;
  const heroBanner = shopData?.hero_banner;
  const heroHeading = shopData?.hero_heading;
  const heroDescription = shopData?.hero_description;
  const heroButtonText = shopData?.hero_button_text;
  const accentColor = shopData?.accent_color;

  useEffect(() => {
    const root = document.documentElement;
    const primaryColor = normalizeHexColor(accentColor);
    const hoverColor = darkenHex(primaryColor, 0.12);
    const accentShade = darkenHex(primaryColor, 0.06);
    const foregroundColor = getReadableTextColor(primaryColor);

    root.style.setProperty("--color-primary", primaryColor);
    root.style.setProperty("--color-accent", accentShade);
    root.style.setProperty("--color-hover", hoverColor);
    root.style.setProperty("--color-ring", accentShade);
    root.style.setProperty("--color-primary-foreground", foregroundColor);
    root.style.setProperty("--color-accent-foreground", foregroundColor);
  }, [accentColor]);

  const orderTabs = useMemo(() => {
    const categories = Array.isArray(shopData?.categories) ? shopData.categories : [];
    console.log("Shop categories:", categories);
    if (categories.length === 0) {
      return [];
    }

    return categories.map((category, index) => {
      const rawLabel = typeof category?.name === "string" ? category.name.trim() : "";
      const label = rawLabel;
      const categoryKey = createTabKey(category?.id ?? label);
      return {
        key: `tab-${index + 1}-${categoryKey}`,
        label,
        type: getTabTypeFromName(label),
        categoryId: category?.id ?? null,
      };
    });
  }, [shopData?.categories]);

  const [activeTab, setActiveTab] = useState(() => orderTabs[0]?.key);
  const [subcategoryData, setSubcategoryData] = useState([]);
  const [isSubcategoryLoading, setIsSubcategoryLoading] = useState(false);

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
  const pickupLeadDays = useMemo(() => {
    const parsed = Number.parseInt(String(shopData?.pickup_lead_days ?? ""), 10);
    if (Number.isNaN(parsed) || parsed < 0) {
      return 3;
    }

    return parsed;
  }, [shopData?.pickup_lead_days]);
  const todayDate = useMemo(() => startOfLocalDay(new Date()), []);
  const minimumPickupDate = useMemo(() => addDays(todayDate, pickupLeadDays), [todayDate, pickupLeadDays]);
  const selectedPickupDate = useMemo(() => parseYmd(orderFormData.pickupDate), [orderFormData.pickupDate]);
  const pickupDateAvailability = useMemo(() => {
    const productWindows = [];
    let hasItemWithoutPickupWindow = false;

    cartItems.forEach((item) => {
      const pickupWindow = normalizePickupWindow(item?.pickupStartDate, item?.pickupEndDate);
      if (!pickupWindow) {
        hasItemWithoutPickupWindow = true;
        return;
      }

      productWindows.push(pickupWindow);
    });

    if (productWindows.length === 0) {
      return {
        allowedStartDate: minimumPickupDate,
        allowedEndDate: null,
        hasProductWindow: false,
        hasItemWithoutPickupWindow: hasItemWithoutPickupWindow || cartItems.length > 0,
        hasSelectableDates: true,
      };
    }

    const intersectionStart = productWindows.reduce(
      (latestDate, window) => (window.startDate > latestDate ? window.startDate : latestDate),
      productWindows[0].startDate,
    );
    const intersectionEnd = productWindows.reduce(
      (earliestDate, window) => (window.endDate < earliestDate ? window.endDate : earliestDate),
      productWindows[0].endDate,
    );
    const leadTimeStart = minimumPickupDate;
    const allowedStartDate = intersectionStart > leadTimeStart ? intersectionStart : leadTimeStart;
    const hasSelectableDates = allowedStartDate <= intersectionEnd;

    return {
      allowedStartDate,
      allowedEndDate: intersectionEnd,
      hasProductWindow: true,
      hasItemWithoutPickupWindow,
      hasSelectableDates,
    };
  }, [cartItems, minimumPickupDate]);
  const isSelectedPickupDateAllowed = useMemo(() => {
    if (!selectedPickupDate || !pickupDateAvailability.hasSelectableDates) {
      return false;
    }

    const day = startOfLocalDay(selectedPickupDate);
    if (day < pickupDateAvailability.allowedStartDate) {
      return false;
    }

    if (pickupDateAvailability.allowedEndDate && day > pickupDateAvailability.allowedEndDate) {
      return false;
    }

    return true;
  }, [selectedPickupDate, pickupDateAvailability]);
  const pickupRangeHint = useMemo(() => {
    const dayLabel = pickupLeadDays === 1 ? "dag" : "dagen";
    const leadDaysHint = `Bestel minstens ${pickupLeadDays} ${dayLabel} van tevoren.`;

    if (!pickupDateAvailability.hasProductWindow) {
      return leadDaysHint;
    }

    if (!pickupDateAvailability.hasSelectableDates) {
      return leadDaysHint;
    }

    const startLabel = pickupDateAvailability.allowedStartDate.toLocaleDateString("nl-BE");
    const endDate = pickupDateAvailability.allowedEndDate;

    if (!endDate) {
      return leadDaysHint;
    }

    const endLabel = endDate.toLocaleDateString("nl-BE");
    if (startLabel === endLabel) {
      return leadDaysHint;
    }

    if (pickupDateAvailability.hasItemWithoutPickupWindow) {
      return leadDaysHint;
    }

    return leadDaysHint;
  }, [pickupDateAvailability, pickupLeadDays]);

  const activeCategoryId = useMemo(
    () => orderTabs.find((tab) => tab.key === activeTab)?.categoryId ?? null,
    [orderTabs, activeTab],
  );
  const activeTabType = useMemo(
    () => orderTabs.find((tab) => tab.key === activeTab)?.type ?? null,
    [orderTabs, activeTab],
  );

  useEffect(() => {
    if (!shopData?.id || !activeCategoryId || activeTabType !== "basket") {
      setSubcategoryData([]);
      setIsSubcategoryLoading(false);
      return;
    }

    const controller = new AbortController();
    let isMounted = true;
    setSubcategoryData([]);
    setIsSubcategoryLoading(true);

    async function fetchsubcategory() {
      try {
        const result = await APIClient.getfetchsubcategory(
          String(shopData.id),
          String(activeCategoryId),
          controller.signal,
        );
        if (!isMounted) {
          return;
        }
        const fetchedSubcategories = Array.isArray(result?.data) ? result.data : [];
        setSubcategoryData(fetchedSubcategories);
      } catch (error) {
        if (controller.signal.aborted) {
          return;
        }
        if (isMounted) {
          setSubcategoryData([]);
        }
        console.error("Error fetching subcategory:", error);
      } finally {
        if (isMounted) {
          setIsSubcategoryLoading(false);
        }
      }
    }

    fetchsubcategory();

    return () => {
      isMounted = false;
      controller.abort();
    };
  }, [shopData?.id, activeCategoryId, activeTabType]);

  // useEffect(() => {
  //   document.title = "Cadeaumanden - Jumbo Dilsen-Stokkem";
  // }, []);

  useEffect(() => {
    if (!showOrderSection || cartItems.length === 0) return;

    if (!orderFormData.pickupDate || isSelectedPickupDateAllowed) return;

    setOrderFormData((prev) => {
      if (!prev.pickupDate) {
        return prev;
      }

      return {
        ...prev,
        pickupDate: "",
      };
    });
  }, [
    showOrderSection,
    cartItems.length,
    isSelectedPickupDateAllowed,
    orderFormData.pickupDate,
  ]);

  useEffect(() => {
    if (orderTabs.length === 0) {
      if (activeTab !== "") {
        setActiveTab("");
      }
      return;
    }

    const hasActiveTab = orderTabs.some((tab) => tab.key === activeTab);
    if (!hasActiveTab) {
      setActiveTab(orderTabs[0].key);
    }
  }, [orderTabs, activeTab]);

  const activeTabConfig = useMemo(
    () => orderTabs.find((tab) => tab.key === activeTab),
    [orderTabs, activeTab],
  );
  const isBasketTabActive = activeTabConfig?.type === "basket";
  // const isDonutTabActive = activeTabConfig?.type === "donuts";

  // const donutTotalAmount = useMemo(() => orderForm.quantity * DONUT_PRICE, [orderForm.quantity]);
  // const formattedDonutTotal = useMemo(() => formatCurrency(donutTotalAmount), [donutTotalAmount]);

  const totalCartQuantity = useMemo(
    () => cartItems.reduce((sum, item) => sum + item.quantity, 0),
    [cartItems],
  );

  const cartTotal = useMemo(
    () => cartItems.reduce((sum, item) => sum + getCartItemLineTotal(item), 0),
    [cartItems],
  );
  const basketSections = useMemo(() => mapSubcategoriesToSections(subcategoryData), [subcategoryData]);

  const handleScrollToOrder = () => {
    const section = document.getElementById("bestel-section");
    section?.scrollIntoView({ behavior: "smooth", block: "start" });
  };

  const openOrderSection = (product) => {
    setCartItems((prev) => [...prev, { ...product, quantity: 1, selectedExtraIndices: [] }]);

    setShowOrderSection(true);
  };
  const removeCartItem = (name, index) => {
    setCartItems((prev) => {
      const next = prev.filter((_, i) => i !== index);
      if (next.length === 0) {
        setShowOrderSection(false);
      }
      return next;
    });
  };


  const toggleCartItemExtra = (name, groupIndex, valueIndex, itemIndex) => {
    setCartItems((prev) =>
      prev.map((item, index) => {
        if (index !== itemIndex || item.name !== name) {
          return item;
        }

        const optionGroups = getProductExtras(item);
        const group = optionGroups[groupIndex];
        const selected = Array.isArray(item.selectedExtraIndices) ? item.selectedExtraIndices : [];
        
        let newSelected;
        
        if (group?.type === 'radio') {
          // For radio, replace any existing selection in this group
          newSelected = selected.filter(s => !(typeof s === 'object' && s.groupIndex === groupIndex));
          newSelected.push({ groupIndex, valueIndex });
        } else if (group?.type === 'checkbox') {
          // For checkbox, toggle the specific value
          const existingIndex = selected.findIndex(s => 
            typeof s === 'object' && s.groupIndex === groupIndex && s.valueIndex === valueIndex
          );
          if (existingIndex >= 0) {
            newSelected = selected.filter((_, i) => i !== existingIndex);
          } else {
            newSelected = [...selected, { groupIndex, valueIndex }];
          }
        } else if (group?.type === 'dropdown') {
          // For dropdown, replace any existing selection in this group
          newSelected = selected.filter(s => !(typeof s === 'object' && s.groupIndex === groupIndex));
          newSelected.push({ groupIndex, valueIndex });
        } else {
          // For text or other types, similar to dropdown
          newSelected = selected.filter(s => !(typeof s === 'object' && s.groupIndex === groupIndex));
          newSelected.push({ groupIndex, valueIndex });
        }

        return {
          ...item,
          selectedExtraIndices: newSelected,
        };
      }),
    );
  };

  
  const updateOrderFormField = (field, value) => {
    setOrderFormData((prev) => ({ ...prev, [field]: value }));
  };

  const isPickupDateSelectable = (date) => {
    if (!pickupDateAvailability.hasSelectableDates) {
      return false;
    }

    const day = startOfLocalDay(date);
    if (day < pickupDateAvailability.allowedStartDate) {
      return false;
    }

    if (pickupDateAvailability.allowedEndDate && day > pickupDateAvailability.allowedEndDate) {
      return false;
    }

    return true;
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
    <main className="bg-background">
      <section className="relative min-h-[35vh] flex items-center overflow-hidden">
        <div className="absolute inset-0">
          <img src={heroBanner} alt={shopName} className="w-full h-full object-cover" loading="lazy" />
          <div className="absolute inset-0 bg-foreground/60" />
        </div>
        <div className="relative z-10 container mx-auto px-6 py-16">
          <div className="max-w-lg home-hero-content">
            <h1 className="text-3xl md:text-5xl font-extrabold text-white mb-3">{heroHeading}</h1>
            <p className="text-white/80 mb-6 max-w-md">{heroDescription}</p>
            <button
              type="button"
              onClick={handleScrollToOrder}
              className="bg-primary hover:bg-accent font-bold px-6 py-3 rounded-xl transition "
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
              {orderTabs.map((tab) => (
                <button
                  key={tab.key}
                  type="button"
                  onClick={() => setActiveTab(tab.key)}
                  className={`flex-1 py-3 text-sm font-bold transition ${
                    activeTab === tab.key
                      ? "bg-primary text-black"
                      : "bg-card text-muted-foreground hover:text-foreground"
                  }`}
                >
                  {tab.label}
                </button>
              ))}
            </div>
          </div>
        </div>
      </section>

      <section className="pt-10 bg-background tab-content" id="bestel">
        {isBasketTabActive && (
          <div className="container mx-auto px-6">
            <div className="max-w-7xl mx-auto">
              {!isSubcategoryLoading ? (
                <div className="flex items-center justify-center py-14 mb-6" role="status" aria-live="polite">
                  <div className="flex items-center gap-3 text-muted-foreground">
                    <span
                      className="inline-block h-5 w-5 animate-spin rounded-full border-2 border-border border-t-primary"
                      aria-hidden="true"
                    />
                    <span className="text-sm font-medium">Producten laden...</span>
                  </div>
                </div>
              ) : (
                <div className="flex flex-col md:flex-row gap-4 mb-6">
                  {basketSections.map((section) => (
                    <BasketSection
                      key={section.title}
                      section={section}
                      onAddToCart={openOrderSection}
                      selectedProducts={cartItems}
                    />
                  ))}
                </div>
              )}
            </div>
          </div>
        )}

        {isBasketTabActive && showOrderSection && cartItems.length > 0 && (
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
                  {cartItems.map((item, index) => (
                    <CartItemCard
                      key={`${item.name}-${index}`}
                      item={item}
                      onRemove={() => removeCartItem(item.name, index)}
                      onToggleExtra={(name, groupIndex, valueIndex) => toggleCartItemExtra(name, groupIndex, valueIndex, index)}
                      formatCurrency={formatCurrency}
                      getCartItemLineTotal={getCartItemLineTotal}
                      getProductExtras={getProductExtras}
                    />
                  ))}
                </div>

                <div className="border-t border-border mt-3 pt-3 flex justify-between">
                  <span className="font-bold text-foreground">Totaal</span>
                  <span className="font-extrabold text-secondary text-lg">{formatCurrency(cartTotal)}</span>
                </div>
              </div>
            </div>

            <div className="max-w-md mx-auto px-6 pb-12">
              <OrderCheckoutForm
                orderFormData={orderFormData}
                onFieldChange={updateOrderFormField}
                onSubmit={handleOrderSubmit}
                selectedPickupDate={selectedPickupDate}
                minimumPickupDate={minimumPickupDate}
                todayDate={todayDate}
                isPickupDateSelectable={isPickupDateSelectable}
                pickupRangeHint={pickupRangeHint}
                pickupTimeOptions={PICKUP_TIME_OPTIONS}
                cartTotal={cartTotal}
                formatCurrency={formatCurrency}
              />
            </div>
          </div>
        )}
      </section>

      <footer className="py-6 border-t border-border bg-background">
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
