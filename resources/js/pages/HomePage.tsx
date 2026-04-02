import React, {useEffect, useMemo, useRef, useState } from "react";
import { Link } from "react-router-dom";
import heroImage from "../../assets/hero-jumbo-DpgrE-BH.jpg";
import BasketSection from "../components/BasketSection";
import { MinusIcon, PlusIcon } from "../components/icons";
import { DONUT_PRICE, DONUT_THEMES, clamp, formatCurrency } from "../data";
import { LOCAL_SHOP_ID, ShopHomeData } from "../helper/Constant";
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

function ChevronLeftIcon({ className = "w-4 h-4" }) {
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
      className={className}
    >
      <path d="m15 18-6-6 6-6" />
    </svg>
  );
}

function ChevronRightIcon({ className = "w-4 h-4" }) {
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
      className={className}
    >
      <path d="m9 18 6-6-6-6" />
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
const WEEKDAY_LABELS = ["ma", "di", "wo", "do", "vr", "za", "zo"];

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

  return content
    .split(/\r?\n/)
    .map((line) => line.trim())
    .filter(Boolean);
}

function getProductExtrasFromGroups(optionGroups) {
  const groups = Array.isArray(optionGroups) ? optionGroups : [];
  return groups.flatMap((group) => {
    const values = Array.isArray(group?.values) ? group.values : [];
    return values.map((value) => ({
      name: value?.name || "Extra optie",
      price: parsePriceToNumber(value?.price),
    }));
  });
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
    return `Pick up ${formatDate(pickupStartDate)} - ${formatDate(pickupEndDate)}`;
  }

  return `Pick up ${formatDate(pickupStartDate || pickupEndDate)}`;
}

function mapSubcategoriesToSections(subcategories) {
  const sourceList = Array.isArray(subcategories) ? subcategories : [];

  return sourceList
    .map((subcategory) => {
      const sourceProducts = Array.isArray(subcategory?.products) ? subcategory.products : [];
      const mappedProducts = sourceProducts.map((product) => {
        const extras = getProductExtrasFromGroups(product?.option_groups);
        const basePrice = parsePriceToNumber(product?.price);

        return {
          id: product?.id,
          name: product?.name || "Product",
          priceLabel: formatCurrency(basePrice),
          basePrice,
          description: product?.short_description || "",
          extraOptions:
            extras.length > 0
              ? `+ ${extras.length} extra option${extras.length > 1 ? "s" : ""} available`
              : "",
          image: product?.image || heroImage,
          contents: splitProductContent(product?.content),
          extras,
          pickupStartDate: product?.pickup_start_date || "",
          pickupEndDate: product?.pickup_end_date || "",
          pickupWindow: createPickupWindow(product?.pickup_start_date, product?.pickup_end_date),
        };
      });

      return {
        title: subcategory?.name || "Subcategorie",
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

function toYmd(date) {
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, "0");
  const day = String(date.getDate()).padStart(2, "0");
  return `${year}-${month}-${day}`;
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

function isSameDay(a, b) {
  return (
    a.getFullYear() === b.getFullYear() &&
    a.getMonth() === b.getMonth() &&
    a.getDate() === b.getDate()
  );
}

function buildCalendarCells(monthDate) {
  const year = monthDate.getFullYear();
  const month = monthDate.getMonth();
  const firstOfMonth = new Date(year, month, 1);
  const mondayStartIndex = (firstOfMonth.getDay() + 6) % 7;
  const daysInMonth = new Date(year, month + 1, 0).getDate();
  const totalCells = Math.ceil((mondayStartIndex + daysInMonth) / 7) * 7;
  const firstCellDate = new Date(year, month, 1 - mondayStartIndex);

  return Array.from({ length: totalCells }, (_, index) => {
    const date = new Date(
      firstCellDate.getFullYear(),
      firstCellDate.getMonth(),
      firstCellDate.getDate() + index,
    );

    return {
      date,
      isCurrentMonth: date.getMonth() === month,
    };
  });
}

function getProductExtras(product) {
  if (Array.isArray(product.extras) && product.extras.length > 0) {
    return product.extras;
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
  const windowShopData = ShopHomeData;
  const shopData = {
    ...(windowShopData ?? {}),
    id: windowShopData?.id ?? LOCAL_SHOP_ID,
  };
  const shopName = shopData?.name || "Jumbo Dilsen-Stokkem";
  const heroBanner = shopData?.hero_banner || heroImage;
  const heroHeading = shopData?.hero_heading || `Welkom bij ${shopName}!`;
  const heroDescription = shopData?.hero_description || "";
  const heroButtonText = shopData?.hero_button_text || "Bestel nu";

  const orderTabs = useMemo(() => {
    const categories = Array.isArray(shopData?.categories) ? shopData.categories : [];
    if (categories.length === 0) {
      return [];
    }

    return categories.map((category, index) => {
      const rawLabel = typeof category?.name === "string" ? category.name.trim() : "";
      const label = rawLabel || `Categorie ${index + 1}`;
      const categoryKey = createTabKey(category?.id ?? label) || "category";
      return {
        key: `tab-${index + 1}-${categoryKey}`,
        label,
        type: getTabTypeFromName(label),
        categoryId: category?.id ?? null,
      };
    });
  }, [shopData?.categories]);

  const [activeTab, setActiveTab] = useState(() => orderTabs[0]?.key ?? "");
  const [subcategoryData, setSubcategoryData] = useState([]);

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
  const [isPickupCalendarOpen, setIsPickupCalendarOpen] = useState(false);
  const [pickupCalendarPlacement, setPickupCalendarPlacement] = useState("bottom");
  const pickupCalendarRef = useRef(null);
  const todayDate = useMemo(() => startOfLocalDay(new Date()), []);
  const nextDayDate = useMemo(() => addDays(todayDate, 1), [todayDate]);
  const minimumPickupDate = useMemo(() => addDays(todayDate, 3), [todayDate]);
  const selectedPickupDate = useMemo(() => parseYmd(orderFormData.pickupDate), [orderFormData.pickupDate]);
  const [pickupCalendarMonth, setPickupCalendarMonth] = useState(() => {
    const startDate = parseYmd(orderFormData.pickupDate) ?? minimumPickupDate;
    return new Date(startDate.getFullYear(), startDate.getMonth(), 1);
  });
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
    const leadTimeStart = hasItemWithoutPickupWindow ? minimumPickupDate : nextDayDate;
    const allowedStartDate = intersectionStart > leadTimeStart ? intersectionStart : leadTimeStart;
    const hasSelectableDates = allowedStartDate <= intersectionEnd;

    return {
      allowedStartDate,
      allowedEndDate: intersectionEnd,
      hasProductWindow: true,
      hasItemWithoutPickupWindow,
      hasSelectableDates,
    };
  }, [cartItems, minimumPickupDate, nextDayDate]);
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
    if (!pickupDateAvailability.hasProductWindow) {
      return "Bestel minstens 3 dagen van tevoren.";
    }

    if (!pickupDateAvailability.hasSelectableDates) {
      return "Voor de gekozen producten is geen gezamenlijke afhaaldatum beschikbaar.";
    }

    const startLabel = pickupDateAvailability.allowedStartDate.toLocaleDateString("nl-BE");
    const endDate = pickupDateAvailability.allowedEndDate;

    if (!endDate) {
      return `Beschikbare datum vanaf ${startLabel}.`;
    }

    const endLabel = endDate.toLocaleDateString("nl-BE");
    if (startLabel === endLabel) {
      return `Beschikbare datum: ${startLabel}.`;
    }

    if (pickupDateAvailability.hasItemWithoutPickupWindow) {
      return `Beschikbare data: ${startLabel} t/m ${endLabel} (minstens 3 dagen vooraf).`;
    }

    return `Beschikbare data: ${startLabel} t/m ${endLabel}.`;
  }, [pickupDateAvailability]);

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
      return;
    }

    const controller = new AbortController();
    let isMounted = true;
    setSubcategoryData([]);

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
      }
    }

    fetchsubcategory();

    return () => {
      isMounted = false;
      controller.abort();
    };
  }, [shopData?.id, activeCategoryId, activeTabType]);

  useEffect(() => {
    document.title = "Cadeaumanden - Jumbo Dilsen-Stokkem";
  }, []);

  useEffect(() => {
    if (!selectedPickupDate) {
      return;
    }

    setPickupCalendarMonth(new Date(selectedPickupDate.getFullYear(), selectedPickupDate.getMonth(), 1));
  }, [selectedPickupDate]);

  useEffect(() => {
    if (!showOrderSection || cartItems.length === 0) {
      return;
    }

    if (!orderFormData.pickupDate || isSelectedPickupDateAllowed) {
      return;
    }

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
    if (!isPickupCalendarOpen) {
      return;
    }

    const handleDocumentClick = (event) => {
      if (pickupCalendarRef.current && !pickupCalendarRef.current.contains(event.target)) {
        setIsPickupCalendarOpen(false);
      }
    };

    document.addEventListener("mousedown", handleDocumentClick);
    return () => {
      document.removeEventListener("mousedown", handleDocumentClick);
    };
  }, [isPickupCalendarOpen]);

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
    () => orderTabs.find((tab) => tab.key === activeTab) ?? orderTabs[0],
    [orderTabs, activeTab],
  );
  const isBasketTabActive = activeTabConfig?.type === "basket";
  const isDonutTabActive = activeTabConfig?.type === "donuts";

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
  const basketSections = useMemo(() => mapSubcategoriesToSections(subcategoryData), [subcategoryData]);
  const pickupCalendarCells = useMemo(() => buildCalendarCells(pickupCalendarMonth), [pickupCalendarMonth]);
  const pickupCalendarRows = useMemo(() => {
    const rows = [];
    for (let index = 0; index < pickupCalendarCells.length; index += 7) {
      rows.push(pickupCalendarCells.slice(index, index + 7));
    }
    return rows;
  }, [pickupCalendarCells]);
  const pickupMonthLabel = useMemo(
    () =>
      pickupCalendarMonth.toLocaleDateString("nl-BE", {
        month: "long",
        year: "numeric",
      }),
    [pickupCalendarMonth],
  );
  const pickupDateButtonLabel = useMemo(() => {
    if (!selectedPickupDate) {
      return "Kies een datum";
    }

    return selectedPickupDate.toLocaleDateString("nl-BE", {
      day: "numeric",
      month: "long",
      year: "numeric",
    });
  }, [selectedPickupDate]);

  const handleScrollToOrder = () => {
    const section = document.getElementById("bestel-section");
    section?.scrollIntoView({ behavior: "smooth", block: "start" });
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

  const togglePickupCalendar = () => {
    if (isPickupCalendarOpen) {
      setIsPickupCalendarOpen(false);
      return;
    }

    const containerRect = pickupCalendarRef.current?.getBoundingClientRect();
    if (!containerRect) {
      setPickupCalendarPlacement("bottom");
      setIsPickupCalendarOpen(true);
      return;
    }

    const estimatedPopupHeight = 380;
    const spaceBelow = window.innerHeight - containerRect.bottom;
    const spaceAbove = containerRect.top;
    const shouldOpenTop = spaceBelow < estimatedPopupHeight && spaceAbove > spaceBelow;

    setPickupCalendarPlacement(shouldOpenTop ? "top" : "bottom");
    setIsPickupCalendarOpen(true);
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

  const handlePickupDateSelect = (date) => {
    if (!isPickupDateSelectable(date)) {
      return;
    }

    updateOrderFormField("pickupDate", toYmd(date));
    setPickupCalendarMonth(new Date(date.getFullYear(), date.getMonth(), 1));
    setIsPickupCalendarOpen(false);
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
              {orderTabs.map((tab) => (
                <button
                  key={tab.key}
                  type="button"
                  onClick={() => setActiveTab(tab.key)}
                  className={`flex-1 py-3 text-sm font-bold transition ${
                    activeTab === tab.key
                      ? "bg-primary text-primary-foreground"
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

      <section className=" bg-background tab-content" id="bestel">
        {isBasketTabActive && (
          <div className="container mx-auto px-6">
            <div className="max-w-7xl mx-auto">
              <div className="flex flex-col md:flex-row gap-4 mb-6">
                {basketSections.map((section) => (
                  <BasketSection key={section.title} section={section} onAddToCart={openOrderSection} />
                ))}
              </div>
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
                  <div className="relative" ref={pickupCalendarRef}>
                    <button
                      type="button"
                      className={`w-full px-3 py-2 rounded-lg border border-input bg-background text-left flex items-center gap-2 focus:outline-none focus:ring-2 focus:ring-ring transition ${
                        selectedPickupDate ? "text-foreground" : "text-muted-foreground"
                      }`}
                      aria-haspopup="dialog"
                      aria-expanded={isPickupCalendarOpen}
                      aria-controls="order-pickup-calendar"
                      data-state={isPickupCalendarOpen ? "open" : "closed"}
                      onClick={togglePickupCalendar}
                    >
                      {pickupDateButtonLabel}
                    </button>
                    <input
                      id="order-pickup-date"
                      value={orderFormData.pickupDate}
                      onChange={(event) => updateOrderFormField("pickupDate", event.target.value)}
                      required
                      tabIndex={-1}
                      className="sr-only"
                    />

                    {isPickupCalendarOpen && (
                      <div
                        id="order-pickup-calendar"
                        role="dialog"
                        className={`absolute left-0 z-[1000] rounded-md border bg-popover text-popover-foreground shadow-md outline-none p-0 min-w-[280px] sm:min-w-[280px] max-w-[calc(100vw-3rem)] bg-white ${
                          pickupCalendarPlacement === "top" ? "bottom-full mb-2" : "top-full mt-2"
                        }`}
                      >
                        <div className="rdp p-3 pointer-events-auto">
                          <div className="flex flex-col space-y-4">
                            <div className="space-y-4">
                              <div className="flex justify-center pt-1 relative items-center">
                                <div className="text-sm font-medium capitalize">{pickupMonthLabel}</div>
                                <div className="space-x-1 flex items-center">
                                  <button
                                    type="button"
                                    aria-label="Vorige maand"
                                    className="inline-flex items-center justify-center rounded-md text-sm border border-input hover:bg-accent hover:text-accent-foreground h-7 w-7 bg-transparent p-0 opacity-80 hover:opacity-100 absolute left-1"
                                    onClick={() =>
                                      setPickupCalendarMonth(
                                        (prev) => new Date(prev.getFullYear(), prev.getMonth() - 1, 1),
                                      )
                                    }
                                  >
                                    <ChevronLeftIcon />
                                  </button>
                                  <button
                                    type="button"
                                    aria-label="Volgende maand"
                                    className="inline-flex items-center justify-center rounded-md text-sm border border-input hover:bg-accent hover:text-accent-foreground h-7 w-7 bg-transparent p-0 opacity-80 hover:opacity-100 absolute right-1"
                                    onClick={() =>
                                      setPickupCalendarMonth(
                                        (prev) => new Date(prev.getFullYear(), prev.getMonth() + 1, 1),
                                      )
                                    }
                                  >
                                    <ChevronRightIcon />
                                  </button>
                                </div>
                              </div>

                              <table className="w-full border-collapse space-y-1" role="grid">
                                <thead>
                                  <tr className="flex">
                                    {WEEKDAY_LABELS.map((weekday) => (
                                      <th
                                        key={weekday}
                                        scope="col"
                                        className="text-muted-foreground rounded-md w-9 font-normal text-[0.8rem]"
                                      >
                                        {weekday}
                                      </th>
                                    ))}
                                  </tr>
                                </thead>
                                <tbody>
                                  {pickupCalendarRows.map((week, rowIndex) => (
                                    <tr key={`week-${rowIndex}`} className="flex w-full mt-2">
                                      {week.map((cell) => {
                                        const day = startOfLocalDay(cell.date);
                                        const isDisabled = !isPickupDateSelectable(day);
                                        const isSelected = selectedPickupDate ? isSameDay(day, selectedPickupDate) : false;
                                        const isToday = isSameDay(day, todayDate);

                                        return (
                                          <td
                                            key={toYmd(cell.date)}
                                            className="h-9 w-9 text-center text-sm p-0 relative"
                                            role="presentation"
                                          >
                                            <button
                                              type="button"
                                              onClick={() => handlePickupDateSelect(cell.date)}
                                              disabled={isDisabled}
                                              aria-disabled={isDisabled}
                                              className={`inline-flex items-center justify-center rounded-md text-sm h-9 w-9 p-0 font-normal transition ${
                                                cell.isCurrentMonth ? "text-foreground" : "text-muted-foreground opacity-50"
                                              } ${
                                                isSelected
                                                  ? "bg-accent text-accent-foreground"
                                                  : isToday
                                                  ? "bg-accent text-accent-foreground"
                                                  : isDisabled
                                                  ? "text-muted-foreground opacity-40 cursor-not-allowed hover:bg-transparent hover:text-muted-foreground"
                                                  : "hover:bg-accent hover:text-accent-foreground"
                                              }`}
                                            >
                                              {cell.date.getDate()}
                                            </button>
                                          </td>
                                        );
                                      })}
                                    </tr>
                                  ))}
                                </tbody>
                              </table>
                            </div>
                          </div>
                        </div>
                        <p className="text-xs text-muted-foreground px-3 pb-3">{pickupRangeHint}</p>
                      </div>
                    )}
                  </div>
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
