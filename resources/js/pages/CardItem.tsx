import React, { useEffect, useMemo, useState } from "react";
import { Link, useNavigate } from "react-router-dom";
import OrderCheckoutForm from "../components/OrderCheckoutForm";
import { ShopHomeData } from "../helper/Constant";
import { useCart } from "../context/CartContext";
import { getProductExtrasFromGroups } from "../data.js";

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

function startOfLocalDay(date) {
  return new Date(date.getFullYear(), date.getMonth(), date.getDate());
}

function addDays(date, days) {
  const result = new Date(date);
  result.setDate(result.getDate() + days);
  return startOfLocalDay(result);
}

function parseYmd(value) {
  if (!value) return null;
  const [yearText, monthText, dayText] = value.split("-");
  const year = Number.parseInt(yearText, 10);
  const month = Number.parseInt(monthText, 10);
  const day = Number.parseInt(dayText, 10);
  if (!year || !month || !day) return null;
  return new Date(year, month - 1, day);
}

function getProductType(product) {
  const rawType = String(product?.product_type ?? product?.productType ?? "sale").toLowerCase().trim();
  return rawType === "rent" ? "rent" : "sale";
}

function getProductSelectionKey(product) {
  return String(product?.selectionKey ?? product?.selection_key ?? product?.id ?? product?.name ?? "");
}

function getNumericStockQuantity(product) {
  const rawStock = Number(product?.stockQuantity ?? product?.stock_quantity ?? 0);
  if (!Number.isFinite(rawStock)) {
    return 0;
  }

  return Math.max(Math.trunc(rawStock), 0);
}

function isAlwaysAvailableRentProduct(product) {
  const isRentProduct = getProductType(product) === "rent";
  const alwaysAvailable = Boolean(product?.alwaysAvailable ?? product?.always_available);

  return isRentProduct && alwaysAvailable;
}

function normalizePickupWindow(startDateStr, endDateStr) {
  const startDate = parseYmd(startDateStr);
  const endDate = parseYmd(endDateStr);
  if (!startDate) {
    return null;
  }
  return {
    startDate: startOfLocalDay(startDate),
    endDate: endDate ? startOfLocalDay(endDate) : null,
  };
}

function normalizePaymentModes(modes) {
  if (!Array.isArray(modes)) {
    return [];
  }
  return modes.map((mode) => String(mode).toLowerCase().trim());
}

function getProductExtras(product) {
  return getProductExtrasFromGroups(product?.option_groups ?? product?.optionGroups);
}

export default function CardItem() {
  const navigate = useNavigate();
  const {
    cartItems,
    cartTotal,
    totalCartQuantity,
    removeFromCart,
    increaseQuantity,
    decreaseQuantity,
    toggleExtra,
    formatCurrency,
    getCartItemLineTotal,
  } = useCart();

  const shopData = ShopHomeData ?? {};
  const paymentModes = useMemo(() => normalizePaymentModes(shopData.payment_modes), [shopData.payment_modes]);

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

  const todayDate = useMemo(() => startOfLocalDay(new Date()), []);
  const minimumPickupDate = useMemo(() => addDays(todayDate, 2), [todayDate]);
  const minimumRentDate = useMemo(() => todayDate, [todayDate]);

  const hasSaleItems = useMemo(() => cartItems.some((item) => getProductType(item.product) !== "rent"), [cartItems]);
  const hasRentItems = useMemo(() => cartItems.some((item) => getProductType(item.product) === "rent"), [cartItems]);
  const selectedPickupDate = useMemo(() => parseYmd(orderFormData.pickupDate), [orderFormData.pickupDate]);

  const pickupRangeHint = useMemo(() => "Bestel minstens 2 dagen van tevoren.", []);

  const isPickupDateSelectable = (date) => startOfLocalDay(date) >= minimumPickupDate;
  const isRentDateSelectable = (date) => startOfLocalDay(date) >= minimumRentDate;

  const updateOrderFormField = (field, value) => {
    setOrderFormData((prev) => ({ ...prev, [field]: value }));
  };

  const removeCartItem = (_name, index) => {
    removeFromCart(_name, index);
  };

  const getQuantityForProduct = (items, product) => {
    const productKey = getProductSelectionKey(product);

    return items.reduce((sum, item) => {
      const itemKey = getProductSelectionKey(item.product ?? item);
      if (itemKey !== productKey) {
        return sum;
      }

      return sum + Math.max(Number.parseInt(String(item?.quantity ?? 1), 10) || 1, 1);
    }, 0);
  };

  const canIncreaseCartItem = (items, item) => {
    const product = item?.product ?? item;
    const isRentProduct = getProductType(product) === "rent";
    const isAlwaysAvailable = isAlwaysAvailableRentProduct(product);
    const maxStockQuantity = getNumericStockQuantity(product);

    if (!isRentProduct || isAlwaysAvailable) {
      return true;
    }

    if (maxStockQuantity <= 0) {
      return false;
    }

    return getQuantityForProduct(items, product) < maxStockQuantity;
  };

  const increaseCartItemQuantity = (index) => {
    if (!canIncreaseCartItem(cartItems, cartItems[index])) {
      return;
    }
    increaseQuantity(index);
  };

  const decreaseCartItemQuantity = (index) => {
    decreaseQuantity(index);
  };

  const toggleCartItemExtra = (name, groupIndex, valueIndex, itemIndex) => {
    toggleExtra(name, groupIndex, valueIndex, itemIndex);
  };

  const handleOrderSubmit = async (event) => {
    event.preventDefault();
    console.log("Order submitted:", {
      items: cartItems,
      formData: orderFormData,
      total: cartTotal,
    });
  };

  if (cartItems.length === 0) {
    return (
      <main className="bg-background min-h-screen">
        <div className="container mx-auto px-6 py-12">
          <div className="max-w-2xl mx-auto rounded-2xl border border-border bg-card p-6 text-center shadow-sm">
            <p className="text-base font-bold text-foreground">Uw winkelwagen is leeg</p>
            <p className="mt-1 text-sm text-muted-foreground">Voeg producten toe en kom hier terug om verder te gaan.</p>
            <Link
              to="/"
              className="mt-6 inline-flex items-center justify-center rounded-xl bg-primary px-5 py-3 text-sm font-bold text-white"
            >
              Terug naar home
            </Link>
          </div>
        </div>
      </main>
    );
  }

  return (
    <main className="bg-background min-h-screen">
      <div className="border-b border-border bg-background">
        <div className="container mx-auto px-6 py-4 flex items-center justify-between">
          <Link to="/" className="text-sm font-semibold text-muted-foreground hover:text-foreground transition">
            Terug
          </Link>
          <p className="text-sm font-bold text-foreground">Winkelwagen ({totalCartQuantity})</p>
          <span />
        </div>
      </div>

      <div className="container mx-auto px-6 py-8">
        <div className="max-w-2xl mx-auto">
          <OrderCheckoutForm
            cartItems={cartItems.map((item) => ({
              ...item.product,
              quantity: item.quantity,
              selectedExtraIndices: (Array.isArray(item.extraSelections) ? item.extraSelections : []).flatMap(
                (group, groupIdx) =>
                  (Array.isArray(group?.selectedValues) ? group.selectedValues : []).map((v) => ({
                    groupIndex: groupIdx,
                    valueIndex: v,
                  })),
              ),
            }))}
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
            submitButtonText={shopData?.order_button_text}
          />
        </div>
      </div>
    </main>
  );
}
