import React, { useEffect, useMemo, useState, useRef } from "react";
import { Link } from "react-router-dom";
import { createPortal } from "react-dom";
import BasketSection from "../components/BasketSection";
import OrderCheckoutForm from "../components/OrderCheckoutForm";
import { DONUT_PRICE,formatCurrency } from "../data";
import { ShopHomeData } from "../helper/Constant";
import { applyAccentTheme, hexToFilter } from "../helper/theme";
import APIClient from "../api/ApiClient";
import { showToast } from "../components/Toaster";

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

function getProductType(product) {
  const rawType = String(product?.product_type ?? product?.productType ?? "sale")
    .toLowerCase()
    .trim();

  return rawType === "rent" ? "rent" : "sale";
}

function normalizeKeyPart(value) {
  return String(value ?? "").trim().toLowerCase();
}

function buildOptionGroupKey(optionGroups) {
  if (!Array.isArray(optionGroups) || optionGroups.length === 0) {
    return "";
  }

  return optionGroups
    .map((group) => {
      const valuesKey = Array.isArray(group?.values)
        ? group.values
            .map((value) => `${normalizeKeyPart(value?.name)}:${Number(value?.price ?? 0).toFixed(2)}`)
            .join(",")
        : "";

      return `${normalizeKeyPart(group?.name)}|${normalizeKeyPart(group?.type)}|${valuesKey}`;
    })
    .join("||");
}

function buildProductSelectionKey(product, optionGroups = [], contextKey = "") {
  const productType = getProductType(product);
  const basePrice = parsePriceToNumber(product?.price);

  return [
    normalizeKeyPart(contextKey),
    normalizeKeyPart(product?.name),
    productType,
    Number(basePrice).toFixed(2),
    normalizeKeyPart(product?.short_description),
    normalizeKeyPart(product?.pickup_start_date),
    normalizeKeyPart(product?.pickup_end_date),
    normalizeKeyPart(product?.rent_start_date ?? product?.pickup_start_date),
    normalizeKeyPart(product?.rent_end_date ?? product?.pickup_end_date),
    normalizeKeyPart(product?.image),
    buildOptionGroupKey(optionGroups),
  ].join("|");
}

function getProductSelectionKey(product) {
  const explicitSelectionKey = product?.selectionKey ?? product?.selection_key;
  if (explicitSelectionKey) {
    return String(explicitSelectionKey);
  }

  return String(product?.id ?? product?.name ?? "");
}

function getNumericStockQuantity(product) {
  const rawStock = Number(product?.stockQuantity ?? product?.stock_quantity ?? 0);
  if (!Number.isFinite(rawStock)) {
    return 0;
  }

  return Math.max(Math.trunc(rawStock), 0);
}

function toCents(value) {
  return Math.round(Number(value ?? 0) * 100);
}

function fromCents(valueInCents) {
  return valueInCents / 100;
}

function stripHtmlTags(html) {
  if (typeof html !== "string") {
    return "";
  }
  return html.replace(/<[^>]*>/g, "");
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
      // console.log(`Mapping products for subcategory "${subcategory?.name}":`, sourceProducts);
      const mappedProducts = sourceProducts
        .map((product) => {
          const optionGroups = getProductExtrasFromGroups(product?.option_groups);
          const basePrice = parsePriceToNumber(product?.price);
          const totalOptions = optionGroups.reduce((sum, group) => sum + (group.values?.length || 0), 0);
          const contents = splitProductContent(product?.content);

          return {
             id: product?.id,
             selectionKey: buildProductSelectionKey(product, optionGroups, subcategory?.name),
             name: product?.name,
             priceLabel: formatCurrency(basePrice),
             basePrice,
             productType: getProductType(product),
             stockQuantity:
               product?.stock_quantity === null || product?.stock_quantity === undefined
                 ? null
                 : Number(product.stock_quantity),
             description: product?.short_description,
             extraOptions:
               totalOptions > 0
                 ? `+ ${totalOptions} extra opties${totalOptions > 1 ? "s" : ""} beschikbaar`
                 : "",
             image: product?.image,
             contents,
             optionGroups,
             pickupStartDate: product?.pickup_start_date,
             pickupEndDate: product?.pickup_end_date,
             rentStartDate: product?.rent_start_date ?? product?.pickup_start_date,
             rentEndDate: product?.rent_end_date ?? product?.pickup_end_date,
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

const PAYMENT_MODE_NORMAL = "normal";
const PAYMENT_MODE_STRIPE = "stripe";

function normalizePaymentModes(value: any) {
  const rawModes = Array.isArray(value) ? value : [];
  const normalizedModes = rawModes
    .map((mode) => String(mode ?? "").toLowerCase().trim())
    .filter((mode) => mode === PAYMENT_MODE_NORMAL || mode === PAYMENT_MODE_STRIPE);

  const uniqueModes = Array.from(new Set(normalizedModes));
  return uniqueModes.length > 0 ? uniqueModes : [PAYMENT_MODE_NORMAL];
}

function getSelectedExtrasTotal(item) {
  const optionGroups = getProductExtras(item);
  const selected = Array.isArray(item.selectedExtraIndices) ? item.selectedExtraIndices : [];
  let totalCents = 0;

  selected.forEach((selection) => {
    if (typeof selection === 'object' && selection.groupIndex !== undefined && selection.valueIndex !== undefined) {
      const group = optionGroups[selection.groupIndex];
      const value = group?.values?.[selection.valueIndex];
      if (value) {
        totalCents += toCents(value.price);
      }
    }
  });

  return fromCents(totalCents);
}

function getCartItemLineTotal(item) {
  const quantity = Math.max(Number.parseInt(String(item.quantity ?? 1), 10) || 1, 1);
  const unitPriceCents = toCents(getProductUnitPrice(item));
  const extrasTotalCents = toCents(getSelectedExtrasTotal(item));
  return fromCents((unitPriceCents + extrasTotalCents) * quantity);
}

function normalizeSelectedExtraIndices(item) {
  const selected = Array.isArray(item?.selectedExtraIndices) ? item.selectedExtraIndices : [];

  return selected
    .filter(
      (selection) =>
        selection &&
        typeof selection === "object" &&
        Number.isInteger(selection.groupIndex) &&
        Number.isInteger(selection.valueIndex) &&
        selection.valueIndex >= 0,
    )
    .map((selection) => ({
      groupIndex: selection.groupIndex,
      valueIndex: selection.valueIndex,
    }))
    .sort((a, b) => {
      if (a.groupIndex !== b.groupIndex) {
        return a.groupIndex - b.groupIndex;
      }

      return a.valueIndex - b.valueIndex;
    });
}

function getCartConfigurationKey(item) {
  const productKey = getProductSelectionKey(item);
  const optionsKey = normalizeSelectedExtraIndices(item)
    .map((selection) => `${selection.groupIndex}:${selection.valueIndex}`)
    .join(",");

  return `${productKey}|${optionsKey}`;
}

function mergeMatchingCartItems(items) {
  const mergedItems = [];
  const keyToIndex = new Map();

  items.forEach((item) => {
    const configKey = getCartConfigurationKey(item);
    const quantity = Math.max(Number.parseInt(String(item?.quantity ?? 1), 10) || 1, 1);
    const existingIndex = keyToIndex.get(configKey);

    if (existingIndex === undefined) {
      keyToIndex.set(configKey, mergedItems.length);
      mergedItems.push({
        ...item,
        quantity,
        selectedExtraIndices: normalizeSelectedExtraIndices(item),
      });
      return;
    }

    mergedItems[existingIndex] = {
      ...mergedItems[existingIndex],
      quantity: mergedItems[existingIndex].quantity + quantity,
    };
  });

  return mergedItems;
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
  const buttonFontColor = shopData?.button_font_color;
  const paymentModes = useMemo(() => normalizePaymentModes(shopData?.payment_modes), [shopData?.payment_modes]);
  const currentYear = new Date().getFullYear();

  useEffect(() => {
    applyAccentTheme(accentColor, buttonFontColor);
  }, [accentColor, buttonFontColor]);

  const orderTabs = useMemo(() => {
    const categories = Array.isArray(shopData?.categories) ? shopData.categories : [];
    // console.log("Shop categories:", categories);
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
        description: typeof category?.description === "string" ? category.description : "",
        icon: category?.icon || category?.image || null, 
      };
    });
  }, [shopData?.categories]);

  const [isMobile, setIsMobile] = useState(false);
  const hasInitialized = useRef(false);
  const [activeTab, setActiveTab] = useState(() => {
    return orderTabs[0]?.key;
  });
  const [subcategoryData, setSubcategoryData] = useState([]);
  const [isSubcategoryLoading, setIsSubcategoryLoading] = useState(false);
  const [hoveredTabKey, setHoveredTabKey] = useState<string | null>(null);

  useEffect(() => {
    const checkMobile = () => {
      const mobile = window.innerWidth < 640;
      setIsMobile(mobile);
      if (mobile && orderTabs.length > 0 && !hasInitialized.current) {
        // Only set last tab active on first mobile load
        setActiveTab(orderTabs[orderTabs.length - 1].key);
        hasInitialized.current = true;
      }
    };

    checkMobile();
    window.addEventListener('resize', checkMobile);
    return () => window.removeEventListener('resize', checkMobile);
  }, [orderTabs]);

  const [showOrderSection, setShowOrderSection] = useState(false);
  const [categoryTooltip, setCategoryTooltip] = useState<{
    html: string;
    left: number;
    top: number;
    width: number;
    visible: boolean;
  }>({
    html: "",
    left: 0,
    top: 0,
    width: 320,
    visible: false,
  });

  const showCategoryTooltip = (event, description) => {
    const html = typeof description === "string" ? description.trim() : "";
    if (!html) {
      return;
    }

    const rect = event.currentTarget.getBoundingClientRect();
    const viewportWidth = window.innerWidth || document.documentElement.clientWidth || 0;
    const horizontalMargin = 12;
    const tooltipWidth = Math.max(
      220,
      Math.min(420, Math.max(viewportWidth - horizontalMargin * 2, 220)),
    );

    const preferredCenterX = rect.left + rect.width / 2;
    const minCenterX = horizontalMargin + tooltipWidth / 2;
    const maxCenterX = viewportWidth - horizontalMargin - tooltipWidth / 2;
    const clampedCenterX = Math.min(Math.max(preferredCenterX, minCenterX), maxCenterX);

    setCategoryTooltip({
      html,
      left: clampedCenterX,
      top: rect.bottom + 8,
      width: tooltipWidth,
      visible: true,
    });
  };

  useEffect(() => {
    if (!categoryTooltip.visible) {
      return undefined;
    }

    const hideTooltip = () => {
      setCategoryTooltip((prev) => (prev.visible ? { ...prev, visible: false } : prev));
    };

    window.addEventListener("scroll", hideTooltip, true);
    window.addEventListener("resize", hideTooltip);

    return () => {
      window.removeEventListener("scroll", hideTooltip, true);
      window.removeEventListener("resize", hideTooltip);
    };
  }, [categoryTooltip.visible]);
  const [cartItems, setCartItems] = useState([]);
  const [isCartDrawerOpen, setIsCartDrawerOpen] = useState(false);
  const [orderFormData, setOrderFormData] = useState({
    name: "",
    email: "",
    phone: "",
    pickupDate: "",
    pickupTime: "",
    rentStartDate: "",
    rentEndDate: "",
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
  const isStripeReturnFlowActive = useMemo(() => {
    if (typeof window === "undefined") {
      return false;
    }

    const query = new URLSearchParams(window.location.search);
    const paymentState = (query.get("payment") ?? "").toLowerCase().trim();
    const orderNumber = (query.get("order") ?? "").trim();
    const checkoutSessionId = (query.get("checkout_session_id") ?? "").trim();

    return orderNumber !== "" && (paymentState === "success" || checkoutSessionId !== "");
  }, []);
  const pickupLeadDays = 2;
  const todayDate = useMemo(() => startOfLocalDay(new Date()), []);
  const minimumPickupDate = useMemo(() => addDays(todayDate, pickupLeadDays), [todayDate, pickupLeadDays]);
  const hasRentItems = useMemo(
    () => cartItems.some((item) => getProductType(item) === "rent"),
    [cartItems],
  );
  const hasSaleItems = useMemo(
    () => cartItems.some((item) => getProductType(item) !== "rent"),
    [cartItems],
  );
  const selectedPickupDate = useMemo(() => parseYmd(orderFormData.pickupDate), [orderFormData.pickupDate]);
  const pickupDateAvailability = useMemo(() => {
    const productWindows = [];
    let hasItemWithoutPickupWindow = false;

    cartItems.forEach((item) => {
      if (getProductType(item) === "rent") {
        return;
      }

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
        hasItemWithoutPickupWindow: hasItemWithoutPickupWindow || hasSaleItems,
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
  }, [cartItems, hasSaleItems, minimumPickupDate]);
  const rentDateAvailability = useMemo(() => {
    const productWindows = [];
    let hasItemWithoutRentWindow = false;

    cartItems.forEach((item) => {
      if (getProductType(item) !== "rent") {
        return;
      }

      const rentWindow = normalizePickupWindow(
        item?.rentStartDate ?? item?.pickupStartDate,
        item?.rentEndDate ?? item?.pickupEndDate,
      );
      if (!rentWindow) {
        hasItemWithoutRentWindow = true;
        return;
      }

      productWindows.push(rentWindow);
    });

    if (productWindows.length === 0) {
      return {
        allowedStartDate: todayDate,
        allowedEndDate: null,
        hasProductWindow: false,
        hasItemWithoutPickupWindow: hasItemWithoutRentWindow || hasRentItems,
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
    const allowedStartDate = intersectionStart > todayDate ? intersectionStart : todayDate;
    const hasSelectableDates = allowedStartDate <= intersectionEnd;

    return {
      allowedStartDate,
      allowedEndDate: intersectionEnd,
      hasProductWindow: true,
      hasItemWithoutPickupWindow: hasItemWithoutRentWindow,
      hasSelectableDates,
    };
  }, [cartItems, hasRentItems, todayDate]);
  const minimumRentDate = rentDateAvailability.allowedStartDate;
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

  const cartTotal = useMemo(
    () =>
      fromCents(
        cartItems.reduce((sumInCents, item) => sumInCents + toCents(getCartItemLineTotal(item)), 0),
      ),
    [cartItems],
  );

  const totalCartQuantity = useMemo(
    () =>
      cartItems.reduce(
        (sum, item) => sum + Math.max(Number.parseInt(String(item?.quantity ?? 1), 10) || 1, 1),
        0,
      ),
    [cartItems],
  );

  const categoryItemCounts = useMemo(() => {
    const counts = {};
    cartItems.forEach((item) => {
      const catId = item.categoryId;
      if (catId) {
        const key = String(catId);
        counts[key] = (counts[key] || 0) + (item.quantity || 1);
      }
    });
    return counts;
  }, [cartItems]);

  const basketSections = useMemo(() => mapSubcategoriesToSections(subcategoryData), [subcategoryData]);

  const handleScrollToOrder = () => {
    const section = document.getElementById("bestel-section");
    section?.scrollIntoView({ behavior: "smooth", block: "start" });
  };

  const getQuantityForProduct = (items, product) => {
    const productKey = getProductSelectionKey(product);

    return items.reduce((sum, item) => {
      const itemKey = getProductSelectionKey(item);
      if (itemKey !== productKey) {
        return sum;
      }

      return sum + Math.max(Number.parseInt(String(item?.quantity ?? 1), 10) || 1, 1);
    }, 0);
  };

  const canIncreaseCartItem = (items, item) => {
    const isRentProduct = getProductType(item) === "rent";
    const maxStockQuantity = getNumericStockQuantity(item);

    if (!isRentProduct || maxStockQuantity <= 0) {
      return true;
    }

    return getQuantityForProduct(items, item) < maxStockQuantity;
  };

  const showOrderArea = () => {
    setShowOrderSection(true);
    if (typeof window !== "undefined" && window.innerWidth < 1024) {
      setIsCartDrawerOpen(true);
    }
  };

  const openOrderSection = (product) => {
    const isRentProduct = getProductType(product) === "rent";
    const maxStockQuantity = getNumericStockQuantity(product);

    if (isRentProduct && maxStockQuantity > 0) {
      const existingQuantity = getQuantityForProduct(cartItems, product);

      if (existingQuantity >= maxStockQuantity) {
        showToast(`Max voorraad bereikt (${maxStockQuantity})`, "error");
        showOrderArea();
        return;
      }
    }

    setCartItems((prev) => {
      if (isRentProduct && maxStockQuantity > 0 && getQuantityForProduct(prev, product) >= maxStockQuantity) {
        return prev;
      }

      const itemToAdd = {
        ...product,
        quantity: 1,
        selectedExtraIndices: [],
        categoryId: activeCategoryId ? String(activeCategoryId) : null,
      };
      const next = [...prev, itemToAdd];

      return mergeMatchingCartItems(next);
    });

    showOrderArea();
  };

  const removeCartItem = (name, index) => {
    setCartItems((prev) => {
      const next = prev.filter((_, i) => i !== index);
      if (next.length === 0) {
        setShowOrderSection(false);
        setIsCartDrawerOpen(false);
      }
      return next;
    });
  };

  const increaseCartItemQuantity = (itemIndex) => {
    setCartItems((prev) => {
      const item = prev[itemIndex];
      if (!item) {
        return prev;
      }

      if (!canIncreaseCartItem(prev, item)) {
        const maxStockQuantity = getNumericStockQuantity(item);
        showToast(`Max voorraad bereikt (${maxStockQuantity})`, "error");
        return prev;
      }

      return prev.map((cartItem, index) =>
        index === itemIndex
          ? {
              ...cartItem,
              quantity: Math.max(Number.parseInt(String(cartItem?.quantity ?? 1), 10) || 1, 1) + 1,
            }
          : cartItem,
      );
    });
  };

  const decreaseCartItemQuantity = (itemIndex) => {
    setCartItems((prev) => {
      const next = prev
        .map((item, index) => {
          if (index !== itemIndex) {
            return item;
          }

          const quantity = Math.max(Number.parseInt(String(item?.quantity ?? 1), 10) || 1, 1);
          return {
            ...item,
            quantity: quantity - 1,
          };
        })
        .filter((item) => Math.max(Number.parseInt(String(item?.quantity ?? 0), 10) || 0, 0) > 0);

      if (next.length === 0) {
        setShowOrderSection(false);
        setIsCartDrawerOpen(false);
      }

      return next;
    });
  };

  const decreaseProductQuantity = (product) => {
    setCartItems((prev) => {
      const productKey = getProductSelectionKey(product);
      const matchingIndex = [...prev]
        .map((item, index) => ({ item, index }))
        .reverse()
        .find(({ item }) => getProductSelectionKey(item) === productKey)?.index;

      if (matchingIndex === undefined) {
        return prev;
      }

      const next = prev
        .map((item, index) => {
          if (index !== matchingIndex) {
            return item;
          }

          const quantity = Math.max(Number.parseInt(String(item?.quantity ?? 1), 10) || 1, 1);
          return {
            ...item,
            quantity: quantity - 1,
          };
        })
        .filter((item) => Math.max(Number.parseInt(String(item?.quantity ?? 0), 10) || 0, 0) > 0);

      if (next.length === 0) {
        setShowOrderSection(false);
        setIsCartDrawerOpen(false);
      }

      return next;
    });
  };

  const toggleCartItemExtra = (name, groupIndex, valueIndex, itemIndex) => {
    setCartItems((prev) =>
      mergeMatchingCartItems(prev.map((item, index) => {
        if (index !== itemIndex || item.name !== name) {
          return item;
        }

        const optionGroups = getProductExtras(item);
        const group = optionGroups[groupIndex];
        const selected = Array.isArray(item.selectedExtraIndices) ? item.selectedExtraIndices : [];
        const normalizedSelected = selected.filter(
          (selection) =>
            typeof selection === "object" &&
            selection !== null &&
            typeof selection.groupIndex === "number" &&
            typeof selection.valueIndex === "number",
        );
        const selectedWithoutGroup = normalizedSelected.filter((selection) => selection.groupIndex !== groupIndex);

        if (!group) {
          return {
            ...item,
            selectedExtraIndices: normalizedSelected,
          };
        }

        const values = Array.isArray(group.values) ? group.values : [];
        const hasValidValueIndex = Number.isInteger(valueIndex) && valueIndex >= 0 && valueIndex < values.length;
        const isClearSelection = valueIndex === -1;

        let newSelected = normalizedSelected;

        if (group.type === "checkbox") {
          if (!hasValidValueIndex) {
            newSelected = normalizedSelected;
          } else {
            const existingIndex = normalizedSelected.findIndex(
              (selection) => selection.groupIndex === groupIndex && selection.valueIndex === valueIndex,
            );
            if (existingIndex >= 0) {
              newSelected = normalizedSelected.filter((_, selectedIndex) => selectedIndex !== existingIndex);
            } else {
              newSelected = [...normalizedSelected, { groupIndex, valueIndex }];
            }
          }
        } else if (isClearSelection || !hasValidValueIndex) {
          newSelected = selectedWithoutGroup;
        } else {
          newSelected = [...selectedWithoutGroup, { groupIndex, valueIndex }];
        }

        return {
          ...item,
          selectedExtraIndices: newSelected,
        };
      })),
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
  const isRentDateSelectable = (date) => {
    const day = startOfLocalDay(date);
    if (day.getTime() === todayDate.getTime()) {
      if (rentDateAvailability.allowedEndDate && day > rentDateAvailability.allowedEndDate) {
        return false;
      }

      return true;
    }

    if (!rentDateAvailability.hasSelectableDates) {
      return false;
    }

    if (day < rentDateAvailability.allowedStartDate) {
      return false;
    }

    if (rentDateAvailability.allowedEndDate && day > rentDateAvailability.allowedEndDate) {
      return false;
    }

    return true;
  };

  const handleOrderSubmit = (event) => {
    event.preventDefault();

    // console.log("Order submitted:", {
    //   items: cartItems,
    //   formData: orderFormData,
    //   total: cartTotal,
    // });
  };

  useEffect(() => {
    if (typeof window === "undefined") {
      return;
    }

    const currentUrl = new URL(window.location.href);
    const hasStripeReturnParams =
      currentUrl.searchParams.has("payment") ||
      currentUrl.searchParams.has("order") ||
      currentUrl.searchParams.has("checkout_session_id");

    if (!hasStripeReturnParams) {
      return;
    }

    currentUrl.searchParams.delete("payment");
    currentUrl.searchParams.delete("order");
    currentUrl.searchParams.delete("checkout_session_id");

    const cleanedUrl = `${currentUrl.pathname}${currentUrl.search ? currentUrl.search : ""}${currentUrl.hash}`;
    window.history.replaceState(window.history.state, "", cleanedUrl);
  }, []);

  useEffect(() => {
    if (!isStripeReturnFlowActive) {
      return;
    }

    setShowOrderSection(true);
  }, [isStripeReturnFlowActive]);

  useEffect(() => {
    if (!isStripeReturnFlowActive || isBasketTabActive) {
      return;
    }

    const basketTab = orderTabs.find((tab) => tab.type === "basket");
    if (basketTab) {
      setActiveTab(basketTab.key);
    }
  }, [isStripeReturnFlowActive, isBasketTabActive, orderTabs]);

  const renderOrderCheckoutForm = () => (
    <OrderCheckoutForm
      cartItems={cartItems}
      orderFormData={orderFormData}
      onFieldChange={updateOrderFormField}
      onSubmit={handleOrderSubmit}
      onRemoveCartItem={removeCartItem}
      onIncreaseCartItemQuantity={increaseCartItemQuantity}
      onDecreaseCartItemQuantity={decreaseCartItemQuantity}
      onToggleCartItemExtra={toggleCartItemExtra}
      selectedPickupDate={selectedPickupDate}
      minimumPickupDate={minimumPickupDate}
      minimumRentDate={minimumRentDate}
      todayDate={todayDate}
      isPickupDateSelectable={isPickupDateSelectable}
      isRentDateSelectable={isRentDateSelectable}
      pickupRangeHint={pickupRangeHint}
      hasSaleItems={hasSaleItems}
      hasRentItems={hasRentItems}
      pickupTimeOptions={PICKUP_TIME_OPTIONS}
      cartTotal={cartTotal}
      paymentModes={paymentModes}
      formatCurrency={formatCurrency}
      getCartItemLineTotal={getCartItemLineTotal}
      getProductExtras={getProductExtras}
    />
  );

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
          <div className="max-w-4xl mx-auto">
            {/* Mobile Grid Design (only below sm) */}
            <div className="grid grid-cols-2 gap-4 mb-6 sm:hidden">
              {orderTabs.map((tab, index) => {
                const count = tab.categoryId ? categoryItemCounts[String(tab.categoryId)] || 0 : 0;
                const total = orderTabs.length;
                const isLast = index === total - 1;
                const isFullWidth = isLast && total % 2 === 1;
                
                let colSpan = "";
                
                if (isFullWidth) {
                  colSpan += "col-span-2 ";
                }
                
                return (
                  <div key={tab.key} className={`relative ${colSpan}`}>
                    <button
                      type="button"
                      onClick={() => setActiveTab(tab.key)}
                      onMouseEnter={(event) => {
                        showCategoryTooltip(event, tab.description);
                        setHoveredTabKey(tab.key);
                      }}
                      onMouseLeave={() => {
                        setCategoryTooltip((prev) => ({ ...prev, visible: false }));
                        setHoveredTabKey(null);
                      }}
                      onFocus={(event) => {
                        showCategoryTooltip(event, tab.description);
                        setHoveredTabKey(tab.key);
                      }}
                      onBlur={() => {
                        setCategoryTooltip((prev) => ({ ...prev, visible: false }));
                        setHoveredTabKey(null);
                      }}
                      className={`w-full transition justify-center items-center h-full flex ${isFullWidth ? 'flex-row items-start gap-3 p-4 rounded-lg' : 'flex-col items-center justify-center gap-2 p-3 rounded-lg'} ${
                        activeTab === tab.key
                          ? "bg-primary"
                          : "bg-white text-muted-foreground hover:border-primary hover:text-foreground"
                      }`}
                      style={{
                        color: activeTab === tab.key ? buttonFontColor : undefined
                      }}
                    >
                      {/* Icon */}
                      <div className={`flex items-center justify-center ${isFullWidth ? 'w-12 h-12 flex-shrink-0' : 'w-12 h-12'}`}>
                        {tab.icon && (
                          <img 
                            src={tab.icon} 
                            alt={tab.label} 
                            className="w-full h-full object-contain" 
                            style={{
                              filter: activeTab === tab.key 
                                ? hexToFilter(buttonFontColor || '#000000')
                                : hoveredTabKey === tab.key
                                  ? 'invert(0%) sepia(0%) saturate(0%) hue-rotate(0deg) brightness(0%) contrast(100%)'
                                  : 'invert(45%) sepia(9%) saturate(220%) hue-rotate(175deg) brightness(92%) contrast(86%)'
                            }}
                          />
                        )}
                      </div>
                      {isFullWidth ? (
                        <div className="flex flex-col gap-1">
                          <div className="text-sm font-bold">{tab.label}</div>
                          {tab.description && (
                            <div className="text-sm opacity-90 line-clamp-2">
                              {stripHtmlTags(tab.description)}
                            </div>
                          )}
                        </div>
                      ) : (
                        <div className="text-sm font-bold">{tab.label}</div>
                      )}
                      {/* Badge */}
                      {count > 0 && (
                        <span 
                          className="absolute -top-2 -right-2 text-xs font-bold w-7 h-7 flex items-center justify-center rounded-full"
                          style={{
                            backgroundColor: activeTab === tab.key ? '#FFFFFF' : 'var(--color-primary)',
                            color: activeTab === tab.key ? 'var(--color-primary)' : 'var(--color-primary-foreground)'
                          }}
                        >
                          {count}
                        </span>
                      )}
                    </button>
                  </div>
                );
              })}
            </div>
            
            {/* Tablet & Desktop Original Design (sm and above) */}
            <div className="hidden sm:flex flex-wrap gap-1 rounded-lg border border-border justify-center items-center mb-6 p-1">
              {orderTabs.map((tab) => {
                const count = tab.categoryId ? categoryItemCounts[String(tab.categoryId)] || 0 : 0;
                return (
                  <div key={tab.key} className="relative">
                    <button
                      type="button"
                      onClick={() => setActiveTab(tab.key)}
                      onMouseEnter={(event) => {
                        showCategoryTooltip(event, tab.description);
                        setHoveredTabKey(tab.key);
                      }}
                      onMouseLeave={() => {
                        setCategoryTooltip((prev) => ({ ...prev, visible: false }));
                        setHoveredTabKey(null);
                      }}
                      onFocus={(event) => {
                        showCategoryTooltip(event, tab.description);
                        setHoveredTabKey(tab.key);
                      }}
                      onBlur={() => {
                        setCategoryTooltip((prev) => ({ ...prev, visible: false }));
                        setHoveredTabKey(null);
                      }}
                      className={`px-4 py-4 text-sm font-bold transition bg-card text-muted-foreground hover:text-foreground break-words rounded-xl flex items-center gap-2 ${
                        activeTab === tab.key
                          ? "bg-primary"
                          : "bg-card text-muted-foreground hover:text-foreground"
                      }`}
                      style={{
                        color: activeTab === tab.key ? buttonFontColor : undefined
                      }}
                    >
                      {/* Icon */}
                      <div className="w-5 h-5 flex items-center justify-center flex-shrink-0">
                        {tab.icon && (
                          <img 
                            src={tab.icon} 
                            alt={tab.label} 
                            className="w-full h-full object-contain"
                            style={{
                              filter: activeTab === tab.key 
                                ? hexToFilter(buttonFontColor || '#000000')
                                : hoveredTabKey === tab.key
                                  ? 'invert(0%) sepia(0%) saturate(0%) hue-rotate(0deg) brightness(0%) contrast(100%)'
                                  : 'invert(45%) sepia(9%) saturate(220%) hue-rotate(175deg) brightness(92%) contrast(86%)'
                            }}
                          />
                        )}
                      </div>
                      {/* Label */}
                      {tab.label}
                      {/* Badge */}
                      {count > 0 && (
                        <span 
                          className="absolute -top-2 -right-2 text-xs font-bold w-6 h-6 flex items-center justify-center rounded-full"
                          style={{
                            backgroundColor: activeTab === tab.key ? '#FFFFFF' : 'var(--color-primary)',
                            color: activeTab === tab.key ? 'var(--color-primary)' : 'var(--color-primary-foreground)'
                          }}
                        >
                          {count}
                        </span>
                      )}
                    </button>
                  </div>
                );
              })}
            </div>
            {typeof document !== "undefined" &&
            categoryTooltip.visible &&
            categoryTooltip.html.trim() !== ""
              ? createPortal(
                  <div
                    className="category-tab-tooltip pointer-events-none fixed z-[2000] -translate-x-1/2 rounded-lg border border-border bg-white p-3 text-left text-xs leading-5 text-foreground shadow-lg"
                    style={{
                      left: `${categoryTooltip.left}px`,
                      top: `${categoryTooltip.top}px`,
                      width: `${categoryTooltip.width}px`,
                      maxWidth: "calc(100vw - 24px)",
                    }}
                    dangerouslySetInnerHTML={{ __html: categoryTooltip.html }}
                  />,
                  document.body,
                )
              : null}
          </div>
        </div>
      </section>

      <section className="pt-10 bg-background tab-content" id="bestel">
        {isBasketTabActive && (
          <div className="container mx-auto px-6">
            <div className="max-w-7xl mx-auto lg:grid lg:grid-cols-[minmax(0,1fr)_380px] lg:gap-6 lg:items-start">
              <div className="relative mb-6 min-h-[220px]">
                <div
                  className={`transition-opacity duration-300 ease-out ${
                    isSubcategoryLoading ? "opacity-60" : "opacity-100"
                  }`}
                >
                  {basketSections.length > 0 ? (
                    <div
                      className={`grid grid-cols-1 items-stretch ${
                        basketSections.length === 1
                          ? "lg:grid-cols-1 xl:grid-cols-1"
                          : basketSections.length === 2
                            ? "lg:grid-cols-2 xl:grid-cols-2"
                            : "lg:grid-cols-2 xl:grid-cols-3"
                      } gap-4`}
                    >
                      {basketSections.map((section) => (
                        <BasketSection
                          key={section.title}
                          section={section}
                          onAddToCart={openOrderSection}
                          onDecreaseCartItem={decreaseProductQuantity}
                          selectedProducts={cartItems}
                          totalSections={basketSections.length}
                        />
                      ))}
                    </div>
                  ) : (
                    !isSubcategoryLoading && (
                      <div className="flex items-center justify-center py-14 text-sm text-muted-foreground">
                        Geen producten beschikbaar.
                      </div>
                    )
                  )}
                </div>

                {isSubcategoryLoading && (
                  <div
                    className="absolute inset-0 z-10 flex items-center justify-center rounded-xl bg-background/35 backdrop-blur-[1px] pointer-events-none"
                    role="status"
                    aria-live="polite"
                  >
                    <div className="flex items-center gap-3 text-muted-foreground">
                      <span
                        className="inline-block h-5 w-5 animate-spin rounded-full border-2 border-border border-t-primary"
                        aria-hidden="true"
                      />
                      <span className="text-sm font-medium">Producten laden...</span>
                    </div>
                  </div>
                )}
              </div>

              <aside
                id="order-section"
                className="hidden lg:block sticky top-6 max-h-[calc(100vh-3rem)] overflow-y-auto rounded-xl border border-border bg-background p-4 shadow-sm"
              >
                {cartItems.length > 0 || isStripeReturnFlowActive ? (
                  renderOrderCheckoutForm()
                ) : (
                  <div className="rounded-xl border border-dashed border-border bg-card p-6 text-center">
                    <p className="text-sm font-semibold text-foreground">Uw winkelwagen is leeg</p>
                    <p className="mt-1 text-xs text-muted-foreground">Voeg producten toe om uw bestelling te starten.</p>
                  </div>
                )}
              </aside>
            </div>
          </div>
        )}
      </section>

      {isBasketTabActive && totalCartQuantity > 0 ? (
        <button
          type="button"
          onClick={() => {
            setShowOrderSection(true);
            setIsCartDrawerOpen(true);
          }}
          className="lg:hidden fixed bottom-4 right-4 z-40 flex items-center gap-3 rounded-full bg-primary px-5 py-3 text-sm font-bold shadow-lg"
          aria-label="Winkelwagen openen"
        >
          <span>Winkelwagen</span>
          <span className="rounded-full bg-white px-2 py-0.5 text-xs text-primary">{totalCartQuantity}</span>
        </button>
      ) : null}

      {typeof document !== "undefined" && isCartDrawerOpen
        ? createPortal(
            <div className="lg:hidden fixed inset-0 z-[70]" role="dialog" aria-modal="true" aria-label="Winkelwagen">
              <button
                type="button"
                className="absolute inset-0 bg-black/50"
                aria-label="Winkelwagen sluiten"
                onClick={() => setIsCartDrawerOpen(false)}
              />
              <div className="absolute inset-x-0 bottom-0 max-h-[88vh] overflow-y-auto rounded-t-2xl bg-background p-4 shadow-2xl">
                <div className="mb-3 flex items-center justify-between gap-3">
                  <p className="text-base font-bold text-foreground">Winkelwagen</p>
                  <button
                    type="button"
                    className="rounded-full border border-border p-2 text-foreground"
                    onClick={() => setIsCartDrawerOpen(false)}
                    aria-label="Winkelwagen sluiten"
                  >
                    <span className="block h-4 w-4 leading-4 text-center text-lg">x</span>
                  </button>
                </div>
                {cartItems.length > 0 || isStripeReturnFlowActive ? renderOrderCheckoutForm() : null}
              </div>
            </div>,
            document.body,
          )
        : null}

      <footer className="py-6 border-t border-border bg-background">
        <div className="container mx-auto px-6">
          <div className="flex flex-col sm:flex-row items-center justify-between gap-4">
            <p className="text-sm text-muted-foreground">© {currentYear} {shopName}</p>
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
