import React, { useEffect, useMemo, useRef, useState } from "react";
import { useNavigate } from "react-router-dom";
import {
  ChevronDownIcon,
  ChevronLeftIcon,
  ChevronRightIcon,
  MinusIcon,
  PlusIcon,
  ShoppingBagIcon,
  TrashIcon,
} from "./icons";
import APIClient from "../api/ApiClient";

type OrderFormData = {
  name: string;
  email: string;
  phone: string;
  pickupDate: string;
  pickupTime: string;
  rentStartDate: string;
  rentEndDate: string;
  note: string;
};

type OrderFormField = keyof OrderFormData;
type OrderFormFieldErrors = Partial<Record<OrderFormField, string>>;

declare global {
  interface Window {
    turnstile_site_key?: string;
    turnstile?: {
      render: (container: HTMLElement, options: Record<string, unknown>) => string | number;
      reset: (widgetId: string | number) => void;
      remove?: (widgetId: string | number) => void;
    };
  }
}

type ExtraSelection = {
  groupIndex: number;
  valueIndex: number;
};

type ProductExtraValue = {
  id?: string | number;
  name: string;
  price: number;
};

type ProductExtraGroup = {
  id?: string | number;
  name: string;
  type?: string;
  values: ProductExtraValue[];
};

type CartItem = {
  id: string | number;
  name: string;
  quantity: number;
  selectedExtraIndices?: ExtraSelection[];
  [key: string]: unknown;
};

type CalendarCell = {
  date: Date;
  isCurrentMonth: boolean;
};

type OrderCheckoutFormProps = {
  cartItems: CartItem[];
  orderFormData: OrderFormData;
  onFieldChange: (field: keyof OrderFormData, value: string) => void;
  onSubmit: (event: React.FormEvent<HTMLFormElement>) => void;
  onRemoveCartItem: (itemName: string, itemIndex: number) => void;
  onIncreaseCartItemQuantity: (itemIndex: number) => void;
  onDecreaseCartItemQuantity: (itemIndex: number) => void;
  onToggleCartItemExtra: (
    itemName: string,
    groupIndex: number,
    valueIndex: number,
    itemIndex: number,
  ) => void;
  selectedPickupDate: Date | null;
  minimumPickupDate: Date;
  minimumRentDate: Date;
  todayDate: Date;
  isPickupDateSelectable: (date: Date) => boolean;
  isRentDateSelectable: (date: Date) => boolean;
  pickupRangeHint: string;
  hasSaleItems: boolean;
  hasRentItems: boolean;
  pickupTimeOptions: string[];
  cartTotal: number;
  paymentModes: string[];
  formatCurrency: (amount: number) => string;
  getCartItemLineTotal: (item: CartItem) => number;
  getProductExtras: (item: CartItem) => ProductExtraGroup[];
};

const PAYMENT_MODE_NORMAL = "normal";
const PAYMENT_MODE_STRIPE = "stripe";
const PAYMENT_MODE_NOT_AVAILABLE_MESSAGE = "Betaalmethode niet beschikbaar. Vernieuw de pagina en probeer opnieuw.";
const ORDER_RATE_LIMIT_MESSAGE = "Je verstuurt te veel aanvragen. Wacht even en probeer opnieuw.";
const STRIPE_RETURN_RESET_FLAG = "stripe_checkout_return_reset_required";
const LAST_THANK_YOU_ORDER_NUMBER_KEY = "stripe_last_thank_you_order_number";
const STRIPE_RETURN_POLL_INTERVAL_MS = 4000;
const STRIPE_RETURN_PENDING_MESSAGE =
  "Betalingsstatus wordt gecontroleerd. Plaats geen nieuwe bestelling.";

const WEEKDAY_LABELS = ["ma", "di", "wo", "do", "vr", "za", "zo"];

function startOfLocalDay(date: Date) {
  return new Date(date.getFullYear(), date.getMonth(), date.getDate());
}

function isSameDay(a: Date, b: Date) {
  return (
    a.getFullYear() === b.getFullYear() &&
    a.getMonth() === b.getMonth() &&
    a.getDate() === b.getDate()
  );
}

function toYmd(date: Date) {
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, "0");
  const day = String(date.getDate()).padStart(2, "0");
  return `${year}-${month}-${day}`;
}

function translateOrderErrorMessage(message: unknown, statusCode?: number, errorType?: unknown): string {
  const normalizedMessage = typeof message === "string" ? message.trim() : "";
  const normalizedErrorType = typeof errorType === "string" ? errorType.trim().toUpperCase() : "";

  if (
    statusCode === 429 ||
    normalizedErrorType === "RATE_LIMIT" ||
    normalizedMessage.toUpperCase() === "RATE_LIMIT" ||
    /^too many requests\b/i.test(normalizedMessage) ||
    /^te veel verzoeken\b/i.test(normalizedMessage)
  ) {
    return ORDER_RATE_LIMIT_MESSAGE;
  }

  if (!normalizedMessage) {
    return "Bestelling plaatsen is mislukt. Probeer het opnieuw.";
  }

  if (
    normalizedMessage === "Selected payment mode is not enabled for this shop." ||
    normalizedMessage === "De gekozen betaalmethode is niet ingeschakeld voor deze winkel."
  ) {
    return PAYMENT_MODE_NOT_AVAILABLE_MESSAGE;
  }

  return normalizedMessage;
}

function getFirstApiValidationMessage(errors: unknown): string | null {
  if (!errors || typeof errors !== "object") {
    return null;
  }

  const candidates = Object.values(errors as Record<string, unknown>);
  for (const candidate of candidates) {
    if (Array.isArray(candidate) && typeof candidate[0] === "string" && candidate[0].trim() !== "") {
      return candidate[0].trim();
    }

    if (typeof candidate === "string" && candidate.trim() !== "") {
      return candidate.trim();
    }
  }

  return null;
}

const API_FIELD_TO_FORM_FIELD: Record<string, OrderFormField> = {
  customer_name: "name",
  customer_email: "email",
  customer_phone: "phone",
  pickup_date: "pickupDate",
  pickup_time: "pickupTime",
  rent_start_date: "rentStartDate",
  rent_end_date: "rentEndDate",
  notes: "note",
};

function getFirstMessageFromValidationEntry(value: unknown): string | null {
  if (Array.isArray(value) && typeof value[0] === "string" && value[0].trim() !== "") {
    return value[0].trim();
  }

  if (typeof value === "string" && value.trim() !== "") {
    return value.trim();
  }

  return null;
}

function parseOrderApiValidationErrors(errors: unknown): {
  fieldErrors: OrderFormFieldErrors;
  nonFieldMessage: string | null;
} {
  if (!errors || typeof errors !== "object") {
    return {
      fieldErrors: {},
      nonFieldMessage: null,
    };
  }

  const fieldErrors: OrderFormFieldErrors = {};
  let nonFieldMessage: string | null = null;

  Object.entries(errors as Record<string, unknown>).forEach(([apiField, errorValue]) => {
    const message = getFirstMessageFromValidationEntry(errorValue);
    if (!message) {
      return;
    }

    if (apiField === "turnstile_token") {
      return;
    }

    const formField = API_FIELD_TO_FORM_FIELD[apiField];
    if (formField && !fieldErrors[formField]) {
      fieldErrors[formField] = message;
      return;
    }

    if (!nonFieldMessage) {
      nonFieldMessage = message;
    }
  });

  return {
    fieldErrors,
    nonFieldMessage,
  };
}

function getTurnstileSiteKey(): string {
  if (typeof window === "undefined") {
    return "";
  }

  return String(window.turnstile_site_key ?? "").trim();
}

function buildStripeReturnUrls() {
  const currentUrl = new URL(window.location.href);
  const shopId = currentUrl.searchParams.get("shop_id");

  const successUrl = new URL("/thank-you", window.location.origin);
  const cancelUrl = new URL("/", window.location.origin);

  if (shopId) {
    successUrl.searchParams.set("shop_id", shopId);
    cancelUrl.searchParams.set("shop_id", shopId);
  }

  return {
    successUrl: successUrl.toString(),
    cancelUrl: cancelUrl.toString(),
  };
}

function setStripeReturnResetFlag() {
  try {
    window.sessionStorage.setItem(STRIPE_RETURN_RESET_FLAG, "1");
  } catch {
    // Ignore storage access issues (privacy mode / storage blocked)
  }
}

function consumeStripeReturnResetFlag() {
  try {
    const shouldReset = window.sessionStorage.getItem(STRIPE_RETURN_RESET_FLAG) === "1";
    if (shouldReset) {
      window.sessionStorage.removeItem(STRIPE_RETURN_RESET_FLAG);
    }
    return shouldReset;
  } catch {
    return false;
  }
}

function rememberLastThankYouOrderNumber(orderNumber: string) {
  const normalizedOrderNumber = orderNumber.trim();
  if (normalizedOrderNumber === "") {
    return;
  }

  try {
    window.sessionStorage.setItem(LAST_THANK_YOU_ORDER_NUMBER_KEY, normalizedOrderNumber);
  } catch {
    // Ignore storage access issues (privacy mode / storage blocked)
  }
}

function buildCalendarCells(monthDate: Date) {
  const year = monthDate.getFullYear();
  const month = monthDate.getMonth();
  const firstOfMonth = new Date(year, month, 1);
  const mondayStartIndex = (firstOfMonth.getDay() + 6) % 7;
  const daysInMonth = new Date(year, month + 1, 0).getDate();
  const totalCells = Math.ceil((mondayStartIndex + daysInMonth) / 7) * 7;
  const firstCellDate = new Date(year, month, 1 - mondayStartIndex);

  return Array.from({ length: totalCells }, (_, index) => {
    const date = new Date(firstCellDate.getFullYear(), firstCellDate.getMonth(), firstCellDate.getDate() + index);
    return {
      date,
      isCurrentMonth: date.getMonth() === month,
    };
  });
}

function getMonthStartDate(date: Date) {
  return new Date(date.getFullYear(), date.getMonth(), 1);
}

type OrderCartItemCardProps = {
  item: CartItem;
  itemIndex: number;
  onRemoveCartItem: (itemName: string, itemIndex: number) => void;
  onIncreaseCartItemQuantity: (itemIndex: number) => void;
  onDecreaseCartItemQuantity: (itemIndex: number) => void;
  onToggleCartItemExtra: (
    itemName: string,
    groupIndex: number,
    valueIndex: number,
    itemIndex: number,
  ) => void;
  formatCurrency: (amount: number) => string;
  getCartItemLineTotal: (item: CartItem) => number;
  getProductExtras: (item: CartItem) => ProductExtraGroup[];
};

function OrderCartItemCard({
  item,
  itemIndex,
  onRemoveCartItem,
  onIncreaseCartItemQuantity,
  onDecreaseCartItemQuantity,
  onToggleCartItemExtra,
  formatCurrency,
  getCartItemLineTotal,
  getProductExtras,
}: OrderCartItemCardProps) {
  const [openDropdownGroupIndex, setOpenDropdownGroupIndex] = useState<number | null>(null);
  const dropdownContainerRefs = useRef<Record<number, HTMLDivElement | null>>({});
  const optionGroups = getProductExtras(item);
  const selectedExtraIndices = Array.isArray(item.selectedExtraIndices) ? item.selectedExtraIndices : [];
  const lineTotal = getCartItemLineTotal(item);
  const quantity = Math.max(Number.parseInt(String(item.quantity ?? 1), 10) || 1, 1);

  useEffect(() => {
    if (openDropdownGroupIndex === null) {
      return;
    }

    const handleDocumentClick = (event: MouseEvent) => {
      const currentContainer = dropdownContainerRefs.current[openDropdownGroupIndex];
      if (currentContainer && !currentContainer.contains(event.target as Node)) {
        setOpenDropdownGroupIndex(null);
      }
    };

    const handleEscape = (event: KeyboardEvent) => {
      if (event.key === "Escape") {
        setOpenDropdownGroupIndex(null);
      }
    };

    document.addEventListener("mousedown", handleDocumentClick);
    document.addEventListener("keydown", handleEscape);
    return () => {
      document.removeEventListener("mousedown", handleDocumentClick);
      document.removeEventListener("keydown", handleEscape);
    };
  }, [openDropdownGroupIndex]);

  const isValueSelected = (groupIndex: number, valueIndex: number) => {
    return selectedExtraIndices.some(
      (selection) =>
        typeof selection === "object" &&
        selection !== null &&
        (selection as ExtraSelection).groupIndex === groupIndex &&
        (selection as ExtraSelection).valueIndex === valueIndex,
    );
  };

  const renderChoiceGroup = (group: ProductExtraGroup, groupIndex: number, type: "checkbox" | "radio") => (
    <div key={group.id ?? `${group.name}-${groupIndex}`} className="space-y-1">
      <p className="font-medium text-foreground text-xs mb-1">{group.name}</p>
	      {group.values.map((value, valueIndex) => {
	        const isChecked = isValueSelected(groupIndex, valueIndex);
	        const isRadio = type === "radio";
	        const handleChoiceClick = (event: React.MouseEvent<HTMLButtonElement>) => {
	          event.preventDefault();
	          event.stopPropagation();
	          const nextValueIndex = isRadio && isChecked ? -1 : valueIndex;
	          onToggleCartItemExtra(item.name, groupIndex, nextValueIndex, itemIndex);
	        };
	
	        return (
	          <label
            key={`${item.name}-${group.id ?? groupIndex}-${value.id ?? valueIndex}`}
            className={`flex items-center gap-2.5 rounded-xl border p-2 cursor-pointer text-xs transition ${
              isChecked ? "border-primary bg-primary/5 shadow-sm" : "border-border hover:border-primary/30"
            }`}
          >
	            <button
	              type="button"
	              role={isRadio ? "radio" : "checkbox"}
	              aria-checked={isChecked}
	              onClick={handleChoiceClick}
	              className={`peer h-4 w-4 shrink-0 border ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 ${
	                isChecked ? "border-input" : "border-primary"
	              } ${
	                isRadio ? "rounded-full" : "rounded"
	              }`}
	            >
              {isChecked && (
                <span
                  className={`flex h-4 w-4 items-center bg-primary justify-center text-current pointer-events-none ${
                    isRadio ? "rounded-full" : "rounded"
                  }`}
                >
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
                    className="h-3 w-3"
                  >
                    <path d="M20 6 9 17l-5-5" />
                  </svg>
                </span>
              )}
            </button>
            <span className="flex-1">{value.name}</span>
            <span className="font-bold text-secondary">+{formatCurrency(value.price)}</span>
          </label>
        );
      })}
    </div>
  );

  const renderDropdownGroup = (group: ProductExtraGroup, groupIndex: number) => {
    const selectedSelection = selectedExtraIndices.find(
      (selection) =>
        typeof selection === "object" && selection !== null && (selection as ExtraSelection).groupIndex === groupIndex,
    ) as ExtraSelection | undefined;
    const rawSelectedIndex = typeof selectedSelection?.valueIndex === "number" ? selectedSelection.valueIndex : -1;
    const selectedIndex = rawSelectedIndex >= 0 && rawSelectedIndex < group.values.length ? rawSelectedIndex : -1;
    const selectedValue = selectedIndex >= 0 ? group.values[selectedIndex] : null;
    const optionsListId = `order-extra-options-${itemIndex}-${groupIndex}`;
    const isOpen = openDropdownGroupIndex === groupIndex;

    return (
      <div key={group.id ?? `${group.name}-${groupIndex}`} className="space-y-1">
        <p className="font-medium text-foreground text-xs mb-1">{group.name}</p>
        <div
          className="relative"
          ref={(node) => {
            dropdownContainerRefs.current[groupIndex] = node;
          }}
        >
          <button
            type="button"
            role="combobox"
            aria-controls={optionsListId}
            aria-expanded={isOpen}
            aria-autocomplete="none"
            data-state={isOpen ? "open" : "closed"}
            onClick={() => setOpenDropdownGroupIndex((prev) => (prev === groupIndex ? null : groupIndex))}
            className="flex h-10 items-center justify-between rounded-xl border border-input bg-background px-3 py-2 text-sm ring-offset-background focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 [&>span]:line-clamp-1 w-full"
          >
            <span className={selectedValue ? "text-black" : "text-muted-foreground"}>
              {selectedValue
                ? `${selectedValue.name} (+${formatCurrency(selectedValue.price)})`
                : "Selecteer een optie..."}
            </span>
            <ChevronDownIcon className="h-4 w-4 opacity-50" />
          </button>

          <select
            value={selectedValue ? String(selectedIndex) : "-1"}
            onChange={(event) => {
              const nextValue = event.target.value;

              if (nextValue === "-1") {
                onToggleCartItemExtra(item.name, groupIndex, -1, itemIndex);
                return;
              }

              const nextIndex = Number.parseInt(nextValue, 10);
              if (!Number.isNaN(nextIndex) && nextIndex >= 0 && nextIndex < group.values.length) {
                onToggleCartItemExtra(item.name, groupIndex, nextIndex, itemIndex);
              }
            }}
            tabIndex={-1}
            aria-hidden="true"
            className="sr-only"
          >
            <option value="-1">Selecteer een optie...</option>
            {group.values.map((value, valueIndex) => (
              <option key={`${group.id ?? groupIndex}-${value.id ?? valueIndex}`} value={valueIndex}>
                {value.name} (+{formatCurrency(value.price)})
              </option>
            ))}
          </select>

          {isOpen && (
            <div
              id={optionsListId}
              role="listbox"
              className="absolute z-[1000] mt-2 w-full overflow-hidden rounded-xl bg-white border bg-popover shadow-md"
            >
              <div className="max-h-70 overflow-y-auto p-1">
                <button
                  key="dummy-option"
                  type="button"
                  role="option"
                  aria-selected={selectedIndex === -1}
                  onClick={() => {
                    onToggleCartItemExtra(item.name, groupIndex, -1, itemIndex);
                    setOpenDropdownGroupIndex(null);
                  }}
                  className={`relative flex w-full cursor-default select-none items-center text-black rounded-lg px-2 py-1.5 text-sm text-left outline-none transition ${
                    selectedIndex === -1 ? "bg-accent text-accent-foreground" : "text-popover-foreground hover:bg-accent "
                  }`}
                >
                  Selecteer een optie...
                </button>
                {group.values.map((value, valueIndex) => {
                  const isSelected = selectedIndex === valueIndex;
                  return (
                    <button
                      key={`${group.id ?? groupIndex}-${value.id ?? valueIndex}`}
                      type="button"
                      role="option"
                      aria-selected={isSelected}
                      onClick={() => {
                        onToggleCartItemExtra(item.name, groupIndex, valueIndex, itemIndex);
                        setOpenDropdownGroupIndex(null);
                      }}
                      className={`relative flex w-full cursor-default select-none items-center text-black rounded-lg px-2 py-1.5 text-sm text-left outline-none transition ${
                        isSelected ? "bg-accent text-accent-foreground" : "text-popover-foreground hover:bg-accent "
                      }`}
                    >
                      {value.name} (+{formatCurrency(value.price)})
                    </button>
                  );
                })}
              </div>
            </div>
          )}
        </div>
      </div>
    );
  };

  const renderTextGroup = (group: ProductExtraGroup, groupIndex: number) => {
    const selectedValue = group.values.find((value, valueIndex) => isValueSelected(groupIndex, valueIndex));

    return (
      <div key={group.id ?? `${group.name}-${groupIndex}`} className="space-y-1">
        <p className="font-medium text-foreground text-xs mb-1">{group.name}</p>
        <input
          type="text"
          placeholder={group.values[0]?.name ?? ""}
          value={selectedValue?.name ?? ""}
          onChange={() => onToggleCartItemExtra(item.name, groupIndex, 0, itemIndex)}
          className="w-full rounded-lg border border-border bg-background px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary"
        />
        {group.values[0] && <p className="text-xs text-muted-foreground">+{formatCurrency(group.values[0].price)}</p>}
      </div>
    );
  };

  return (
    <div className="bg-card border border-border rounded-xl p-3">
      <div className="flex items-start justify-between gap-2">
        <div className="min-w-0 flex-1">
          <p className="font-semibold text-foreground text-sm">{item.name}</p>
          <div className="mt-2 inline-grid grid-cols-[32px_42px_32px] items-center overflow-hidden rounded-lg border border-border bg-background">
            <button
              type="button"
              onClick={() => onDecreaseCartItemQuantity(itemIndex)}
              className="h-8 flex items-center justify-center hover:bg-muted transition"
              aria-label="Aantal verlagen"
            >
              <MinusIcon className="h-3.5 w-3.5" />
            </button>
            <span className="h-8 flex items-center justify-center border-x border-border text-xs font-bold">
              {quantity}
            </span>
            <button
              type="button"
              onClick={() => onIncreaseCartItemQuantity(itemIndex)}
              className="h-8 flex items-center justify-center hover:bg-muted transition"
              aria-label="Aantal verhogen"
            >
              <PlusIcon className="h-3.5 w-3.5" />
            </button>
          </div>
        </div>

        <div className="flex items-center gap-2 shrink-0">
          <span className="font-bold text-secondary text-sm">{formatCurrency(lineTotal)}</span>
          <button
            type="button"
            onClick={() => onRemoveCartItem(item.name, itemIndex)}
            className="text-muted-foreground hover:text-destructive transition"
            aria-label="Verwijder product"
          >
            <TrashIcon />
          </button>
        </div>
      </div>

      {optionGroups.length > 0 && (
        <div className="mt-3 space-y-3">
          {optionGroups.map((group, groupIndex) => {
            switch (group.type) {
              case "radio":
                return renderChoiceGroup(group, groupIndex, "radio");
              case "dropdown":
                return renderDropdownGroup(group, groupIndex);
              case "text":
                return renderTextGroup(group, groupIndex);
              case "checkbox":
              default:
                return renderChoiceGroup(group, groupIndex, "checkbox");
            }
          })}
        </div>
      )}
    </div>
  );
}

const OrderCheckoutForm = ({
  cartItems,
  orderFormData,
  onFieldChange,
  onSubmit,
  onRemoveCartItem,
  onIncreaseCartItemQuantity,
  onDecreaseCartItemQuantity,
  onToggleCartItemExtra,
  selectedPickupDate,
  minimumPickupDate,
  minimumRentDate,
  todayDate,
  isPickupDateSelectable,
  isRentDateSelectable,
  pickupRangeHint,
  hasSaleItems,
  hasRentItems,
  pickupTimeOptions,
  cartTotal,
  paymentModes,
  formatCurrency,
  getCartItemLineTotal,
  getProductExtras,
}: OrderCheckoutFormProps) => {
  const navigate = useNavigate();
  const [isDatePickerOpen, setIsDatePickerOpen] = useState(false);
  const [calendarPlacement, setCalendarPlacement] = useState<"top" | "bottom">("bottom");
  const [calendarMonth, setCalendarMonth] = useState(() => getMonthStartDate(todayDate));

  // Rent date calendar states
  const [isRentStartDatePickerOpen, setIsRentStartDatePickerOpen] = useState(false);
  const [isRentEndDatePickerOpen, setIsRentEndDatePickerOpen] = useState(false);
  const [rentStartCalendarPlacement, setRentStartCalendarPlacement] = useState<"top" | "bottom">("bottom");
  const [rentEndCalendarPlacement, setRentEndCalendarPlacement] = useState<"top" | "bottom">("bottom");
  const [rentStartCalendarMonth, setRentStartCalendarMonth] = useState(() => getMonthStartDate(todayDate));
  const [rentEndCalendarMonth, setRentEndCalendarMonth] = useState(() => getMonthStartDate(todayDate));
  const [isTimeSelectOpen, setIsTimeSelectOpen] = useState(false);
  const [isPlacingOrder, setIsPlacingOrder] = useState(false);
  const [isVerifyingStripeReturn, setIsVerifyingStripeReturn] = useState(false);
  const [stripeReturnMessage, setStripeReturnMessage] = useState<string>(STRIPE_RETURN_PENDING_MESSAGE);
  const [fieldErrors, setFieldErrors] = useState<OrderFormFieldErrors>({});
  const [formError, setFormError] = useState<string | null>(null);
  const turnstileSiteKey = useMemo(() => getTurnstileSiteKey(), []);
  const isTurnstileEnabled = turnstileSiteKey !== "";
  const [turnstileToken, setTurnstileToken] = useState("");
  const [turnstileError, setTurnstileError] = useState<string | null>(null);
  const availablePaymentModes = useMemo(() => {
    const sanitizedModes = Array.isArray(paymentModes)
      ? paymentModes
          .map((mode) => String(mode ?? "").toLowerCase().trim())
          .filter((mode) => mode === PAYMENT_MODE_NORMAL || mode === PAYMENT_MODE_STRIPE)
      : [];

    const uniqueModes = Array.from(new Set(sanitizedModes));
    return uniqueModes.length > 0 ? uniqueModes : [PAYMENT_MODE_NORMAL];
  }, [paymentModes]);
  const [selectedPaymentMode, setSelectedPaymentMode] = useState<string>(
    availablePaymentModes.includes(PAYMENT_MODE_NORMAL) ? PAYMENT_MODE_NORMAL : availablePaymentModes[0],
  );
  const datePickerRef = useRef<HTMLDivElement | null>(null);
  const rentStartDatePickerRef = useRef<HTMLDivElement | null>(null);
  const rentEndDatePickerRef = useRef<HTMLDivElement | null>(null);
  const timeSelectRef = useRef<HTMLDivElement | null>(null);
  const turnstileContainerRef = useRef<HTMLDivElement | null>(null);
  const turnstileWidgetIdRef = useRef<string | number | null>(null);
  const formStartedAtRef = useRef<number>(Date.now());
  const [honeypotField, setHoneypotField] = useState("");

  const totalCartQuantity = useMemo(
    () => cartItems.reduce((sum, item) => sum + Number(item?.quantity ?? 0), 0),
    [cartItems],
  );

  useEffect(() => {
    const handlePageShow = (event: PageTransitionEvent) => {
      const navigationEntries = window.performance.getEntriesByType("navigation");
      const navigationEntry =
        navigationEntries.length > 0
          ? (navigationEntries[0] as PerformanceNavigationTiming)
          : null;
      const isHistoryNavigation = event.persisted || navigationEntry?.type === "back_forward";
      if (!isHistoryNavigation) {
        return;
      }

      if (!consumeStripeReturnResetFlag()) {
        return;
      }

      window.location.reload();
    };

    window.addEventListener("pageshow", handlePageShow);
    return () => {
      window.removeEventListener("pageshow", handlePageShow);
    };
  }, []);

  useEffect(() => {
    const query = new URLSearchParams(window.location.search);
    const paymentState = (query.get("payment") ?? "").toLowerCase();
    const orderNumber = (query.get("order") ?? "").trim();
    const checkoutSessionId = (query.get("checkout_session_id") ?? "").trim();
    const shopId = (query.get("shop_id") ?? "").trim();

    const hasStripeReturnContext =
      orderNumber !== "" && paymentState === "success" && checkoutSessionId !== "";

    if (!hasStripeReturnContext) {
      return;
    }

    let isMounted = true;
    let pollTimer: ReturnType<typeof setTimeout> | null = null;
    let activeRequestController: AbortController | null = null;

    const pollPaymentStatus = async () => {
      if (!isMounted) {
        return;
      }

      setIsVerifyingStripeReturn(true);
      setStripeReturnMessage(STRIPE_RETURN_PENDING_MESSAGE);
      setFormError(null);

      activeRequestController?.abort();
      activeRequestController = new AbortController();

      try {
        const response = await APIClient.getOrderPaymentStatus(
          orderNumber,
          checkoutSessionId,
          activeRequestController.signal
        );

        if (!isMounted) {
          return;
        }

        const status = String(response?.data?.status ?? "").trim().toLowerCase();
        const message =
          typeof response?.data?.message === "string" && response.data.message.trim() !== ""
            ? response.data.message
            : status === "paid"
              ? "Payment successful. Your order is confirmed."
              : status === "failed"
                ? "Payment failed. Please try again."
                : status === "cancelled" || status === "expired"
                  ? "Payment cancelled or expired."
                  : STRIPE_RETURN_PENDING_MESSAGE;

        if (status === "paid") {
          setIsVerifyingStripeReturn(false);
          try {
            window.sessionStorage.removeItem(STRIPE_RETURN_RESET_FLAG);
          } catch {
            // Ignore storage access issues
          }

          const thankYouQuery = new URLSearchParams();
          thankYouQuery.set("order", orderNumber);
          thankYouQuery.set("checkout_session_id", checkoutSessionId);
          if (shopId !== "") {
            thankYouQuery.set("shop_id", shopId);
          }

          navigate(`/thank-you?${thankYouQuery.toString()}`, {
            replace: true,
            state: { orderNumber },
          });
          return;
        }

        if (status === "failed" || status === "cancelled" || status === "expired") {
          setIsVerifyingStripeReturn(false);
          setFormError(message);
          return;
        }

        if (status === "pending") {
          try {
            await APIClient.fallbackVerifyOrderPayment(
              orderNumber,
              checkoutSessionId,
              activeRequestController.signal
            );
          } catch {
            // Ignore fallback errors and continue polling until webhook/fallback settles.
          }
        }

        setStripeReturnMessage(message);
      } catch {
        if (!isMounted) {
          return;
        }
        setStripeReturnMessage(STRIPE_RETURN_PENDING_MESSAGE);
      }

      if (isMounted) {
        pollTimer = setTimeout(pollPaymentStatus, STRIPE_RETURN_POLL_INTERVAL_MS);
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
  }, [navigate]);

  useEffect(() => {
    if (!selectedPickupDate) {
      return;
    }

    setCalendarMonth(getMonthStartDate(selectedPickupDate));
  }, [selectedPickupDate]);

  useEffect(() => {
    if (!isDatePickerOpen) {
      return;
    }

    const handleDocumentClick = (event: MouseEvent) => {
      if (datePickerRef.current && !datePickerRef.current.contains(event.target as Node)) {
        setIsDatePickerOpen(false);
      }
    };
    const handleEscape = (event: KeyboardEvent) => {
      if (event.key === "Escape") {
        setIsDatePickerOpen(false);
      }
    };

    document.addEventListener("mousedown", handleDocumentClick);
    document.addEventListener("keydown", handleEscape);
    return () => {
      document.removeEventListener("mousedown", handleDocumentClick);
      document.removeEventListener("keydown", handleEscape);
    };
  }, [isDatePickerOpen]);

  useEffect(() => {
    if (!isRentStartDatePickerOpen) {
      return;
    }

    const handleDocumentClick = (event: MouseEvent) => {
      if (rentStartDatePickerRef.current && !rentStartDatePickerRef.current.contains(event.target as Node)) {
        setIsRentStartDatePickerOpen(false);
      }
    };
    const handleEscape = (event: KeyboardEvent) => {
      if (event.key === "Escape") {
        setIsRentStartDatePickerOpen(false);
      }
    };

    document.addEventListener("mousedown", handleDocumentClick);
    document.addEventListener("keydown", handleEscape);
    return () => {
      document.removeEventListener("mousedown", handleDocumentClick);
      document.removeEventListener("keydown", handleEscape);
    };
  }, [isRentStartDatePickerOpen]);

  useEffect(() => {
    if (!isRentEndDatePickerOpen) {
      return;
    }

    const handleDocumentClick = (event: MouseEvent) => {
      if (rentEndDatePickerRef.current && !rentEndDatePickerRef.current.contains(event.target as Node)) {
        setIsRentEndDatePickerOpen(false);
      }
    };
    const handleEscape = (event: KeyboardEvent) => {
      if (event.key === "Escape") {
        setIsRentEndDatePickerOpen(false);
      }
    };

    document.addEventListener("mousedown", handleDocumentClick);
    document.addEventListener("keydown", handleEscape);
    return () => {
      document.removeEventListener("mousedown", handleDocumentClick);
      document.removeEventListener("keydown", handleEscape);
    };
  }, [isRentEndDatePickerOpen]);

  useEffect(() => {
    if (!isTimeSelectOpen) {
      return;
    }

    const handleDocumentClick = (event: MouseEvent) => {
      if (timeSelectRef.current && !timeSelectRef.current.contains(event.target as Node)) {
        setIsTimeSelectOpen(false);
      }
    };
    const handleEscape = (event: KeyboardEvent) => {
      if (event.key === "Escape") {
        setIsTimeSelectOpen(false);
      }
    };

    document.addEventListener("mousedown", handleDocumentClick);
    document.addEventListener("keydown", handleEscape);
    return () => {
      document.removeEventListener("mousedown", handleDocumentClick);
      document.removeEventListener("keydown", handleEscape);
    };
  }, [isTimeSelectOpen]);

  useEffect(() => {
    if (availablePaymentModes.includes(selectedPaymentMode)) {
      return;
    }

    setSelectedPaymentMode(
      availablePaymentModes.includes(PAYMENT_MODE_NORMAL) ? PAYMENT_MODE_NORMAL : availablePaymentModes[0],
    );
  }, [availablePaymentModes, selectedPaymentMode]);

  useEffect(() => {
    if (!isTurnstileEnabled) {
      return;
    }

    let isUnmounted = false;
    let scriptElement: HTMLScriptElement | null = null;
    const existingScript = document.getElementById("cf-turnstile-script") as HTMLScriptElement | null;

    const renderTurnstile = () => {
      if (isUnmounted || !window.turnstile || !turnstileContainerRef.current) {
        return;
      }

      if (turnstileWidgetIdRef.current !== null) {
        return;
      }

      turnstileWidgetIdRef.current = window.turnstile.render(turnstileContainerRef.current, {
        sitekey: turnstileSiteKey,
        callback: (token: string) => {
          // console.log("Turnstile token ontvangen:", token);
          setTurnstileToken(token);
          setTurnstileError(null);
          setFormError(null);
        },
        "expired-callback": () => {
          setTurnstileToken("");
          setTurnstileError("Verifieer dat je geen robot bent.");
        },
        "error-callback": () => {
          setTurnstileToken("");
          setTurnstileError("Bot verificatie is mislukt. Probeer opnieuw.");
        },
      });
    };

    if (window.turnstile) {
      renderTurnstile();
    } else if (existingScript) {
      existingScript.addEventListener("load", renderTurnstile);
    } else {
      scriptElement = document.createElement("script");
      scriptElement.id = "cf-turnstile-script";
      scriptElement.src = "https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit";
      scriptElement.async = true;
      scriptElement.defer = true;
      scriptElement.addEventListener("load", renderTurnstile);
      document.head.appendChild(scriptElement);
    }

    return () => {
      isUnmounted = true;
      existingScript?.removeEventListener("load", renderTurnstile);
      scriptElement?.removeEventListener("load", renderTurnstile);

      if (
        window.turnstile
        && turnstileWidgetIdRef.current !== null
        && typeof window.turnstile.remove === "function"
      ) {
        window.turnstile.remove(turnstileWidgetIdRef.current);
      }

      turnstileWidgetIdRef.current = null;
    };
  }, [isTurnstileEnabled, turnstileSiteKey]);

  const calendarCells = useMemo(() => buildCalendarCells(calendarMonth), [calendarMonth]);
  const calendarRows = useMemo(() => {
    const rows: CalendarCell[][] = [];
    for (let index = 0; index < calendarCells.length; index += 7) {
      rows.push(calendarCells.slice(index, index + 7));
    }
    return rows;
  }, [calendarCells]);
  const monthLabel = useMemo(
    () =>
      calendarMonth.toLocaleDateString("nl-BE", {
        month: "long",
        year: "numeric",
      }),
    [calendarMonth],
  );

  // Rent start date calendar variables
  const rentStartCalendarCells = useMemo(() => buildCalendarCells(rentStartCalendarMonth), [rentStartCalendarMonth]);
  const rentStartCalendarRows = useMemo(() => {
    const rows: CalendarCell[][] = [];
    for (let index = 0; index < rentStartCalendarCells.length; index += 7) {
      rows.push(rentStartCalendarCells.slice(index, index + 7));
    }
    return rows;
  }, [rentStartCalendarCells]);
  const rentStartMonthLabel = useMemo(
    () =>
      rentStartCalendarMonth.toLocaleDateString("nl-BE", {
        month: "long",
        year: "numeric",
      }),
    [rentStartCalendarMonth],
  );

  // Rent end date calendar variables
  const rentEndCalendarCells = useMemo(() => buildCalendarCells(rentEndCalendarMonth), [rentEndCalendarMonth]);
  const rentEndCalendarRows = useMemo(() => {
    const rows: CalendarCell[][] = [];
    for (let index = 0; index < rentEndCalendarCells.length; index += 7) {
      rows.push(rentEndCalendarCells.slice(index, index + 7));
    }
    return rows;
  }, [rentEndCalendarCells]);
  const rentEndMonthLabel = useMemo(
    () =>
      rentEndCalendarMonth.toLocaleDateString("nl-BE", {
        month: "long",
        year: "numeric",
      }),
    [rentEndCalendarMonth],
  );

  const dateButtonLabel = useMemo(() => {
    if (!selectedPickupDate) {
      return "Kies een datum";
    }

    return selectedPickupDate.toLocaleDateString("nl-BE", {
      weekday: "long",
      day: "numeric",
      month: "long",
      year: "numeric",
    });
  }, [selectedPickupDate]);

  const rentStartDateButtonLabel = useMemo(() => {
    if (!orderFormData.rentStartDate) {
      return "Kies een startdatum";
    }

    return new Date(orderFormData.rentStartDate).toLocaleDateString("nl-BE", {
      weekday: "long",
      day: "numeric",
      month: "long",
      year: "numeric",
    });
  }, [orderFormData.rentStartDate]);

  const rentEndDateButtonLabel = useMemo(() => {
    if (!orderFormData.rentEndDate) {
      return "Kies een einddatum";
    }

    return new Date(orderFormData.rentEndDate).toLocaleDateString("nl-BE", {
      weekday: "long",
      day: "numeric",
      month: "long",
      year: "numeric",
    });
  }, [orderFormData.rentEndDate]);

  const selectedRentStartDate = useMemo(
    () => (orderFormData.rentStartDate ? startOfLocalDay(new Date(orderFormData.rentStartDate)) : null),
    [orderFormData.rentStartDate],
  );

  const toggleDatePicker = () => {
    if (isDatePickerOpen) {
      setIsDatePickerOpen(false);
      return;
    }

    // Always start from the current month when reopening.
    setCalendarMonth(getMonthStartDate(todayDate));

    const containerRect = datePickerRef.current?.getBoundingClientRect();
    if (!containerRect) {
      setCalendarPlacement("bottom");
      setIsDatePickerOpen(true);
      setIsTimeSelectOpen(false);
      return;
    }

    const estimatedPopupHeight = 380;
    const spaceBelow = window.innerHeight - containerRect.bottom;
    const spaceAbove = containerRect.top;
    const shouldOpenTop = spaceBelow < estimatedPopupHeight && spaceAbove > spaceBelow;

    setCalendarPlacement(shouldOpenTop ? "top" : "bottom");
    setIsDatePickerOpen(true);
    setIsTimeSelectOpen(false);
  };

  const toggleRentStartDatePicker = () => {
    if (isRentStartDatePickerOpen) {
      setIsRentStartDatePickerOpen(false);
      return;
    }

    setRentStartCalendarMonth(getMonthStartDate(todayDate));

    const containerRect = rentStartDatePickerRef.current?.getBoundingClientRect();
    if (!containerRect) {
      setRentStartCalendarPlacement("bottom");
      setIsRentStartDatePickerOpen(true);
      setIsRentEndDatePickerOpen(false);
      setIsTimeSelectOpen(false);
      return;
    }

    const estimatedPopupHeight = 380;
    const spaceBelow = window.innerHeight - containerRect.bottom;
    const spaceAbove = containerRect.top;
    const shouldOpenTop = spaceBelow < estimatedPopupHeight && spaceAbove > spaceBelow;

    setRentStartCalendarPlacement(shouldOpenTop ? "top" : "bottom");
    setIsRentStartDatePickerOpen(true);
    setIsRentEndDatePickerOpen(false);
    setIsTimeSelectOpen(false);
  };

  const toggleRentEndDatePicker = () => {
    if (isRentEndDatePickerOpen) {
      setIsRentEndDatePickerOpen(false);
      return;
    }

    setRentEndCalendarMonth(getMonthStartDate(todayDate));

    const containerRect = rentEndDatePickerRef.current?.getBoundingClientRect();
    if (!containerRect) {
      setRentEndCalendarPlacement("bottom");
      setIsRentEndDatePickerOpen(true);
      setIsRentStartDatePickerOpen(false);
      setIsTimeSelectOpen(false);
      return;
    }

    const estimatedPopupHeight = 380;
    const spaceBelow = window.innerHeight - containerRect.bottom;
    const spaceAbove = containerRect.top;
    const shouldOpenTop = spaceBelow < estimatedPopupHeight && spaceAbove > spaceBelow;

    setRentEndCalendarPlacement(shouldOpenTop ? "top" : "bottom");
    setIsRentEndDatePickerOpen(true);
    setIsRentStartDatePickerOpen(false);
    setIsTimeSelectOpen(false);
  };

  const handleDateSelect = (date: Date) => {
    if (!isPickupDateSelectable(date)) {
      return;
    }

    handleFormFieldChange("pickupDate", toYmd(date));
    setCalendarMonth(getMonthStartDate(date));
    setIsDatePickerOpen(false);
  };

  const handleRentStartDateSelect = (date: Date) => {
    if (!isRentDateSelectable(date)) {
      return;
    }

    handleFormFieldChange("rentStartDate", toYmd(date));
    setRentStartCalendarMonth(new Date(date.getFullYear(), date.getMonth(), 1));
    setIsRentStartDatePickerOpen(false);
    
    // Update rent end date minimum
    if (orderFormData.rentEndDate && new Date(orderFormData.rentEndDate) < date) {
      handleFormFieldChange("rentEndDate", toYmd(date));
    }
  };

  const handleRentEndDateSelect = (date: Date) => {
    const day = startOfLocalDay(date);
    const minDate = selectedRentStartDate ?? minimumRentDate;
    if (day < minDate || !isRentDateSelectable(day)) {
      return;
    }

    handleFormFieldChange("rentEndDate", toYmd(date));
    setRentEndCalendarMonth(new Date(date.getFullYear(), date.getMonth(), 1));
    setIsRentEndDatePickerOpen(false);
  };

  const handleTimeSelect = (nextValue: string) => {
    handleFormFieldChange("pickupTime", nextValue);
    setIsTimeSelectOpen(false);
  };

  const resetTurnstile = () => {
    if (!isTurnstileEnabled) {
      return;
    }

    setTurnstileToken("");
    if (window.turnstile && turnstileWidgetIdRef.current !== null) {
      window.turnstile.reset(turnstileWidgetIdRef.current);
    }
  };

  const handleFormFieldChange = (field: OrderFormField, value: string) => {
    onFieldChange(field, value);
    setFieldErrors((prev) => {
      if (!prev[field]) {
        return prev;
      }

      const next = { ...prev };
      delete next[field];
      return next;
    });
    setFormError(null);
  };

  const handlePlaceOrder = async (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    onSubmit(event);
    if (isPlacingOrder) {
      return;
    }

    setFieldErrors({});
    setFormError(null);
    setTurnstileError(null);

    if (isTurnstileEnabled && turnstileToken.trim() === "") {
      setTurnstileError("Verifieer dat je geen robot bent.");
      return;
    }

    setIsPlacingOrder(true);

    // Transform cart items into API format
    const items = cartItems.map(item => {
      const extras = getProductExtras(item);
      const options = item.selectedExtraIndices?.map(selection => {
        const extraGroup = extras[selection.groupIndex];
        const extraValue = extraGroup.values[selection.valueIndex];
        return {
          option_group_id: extraGroup.id,
          option_value_id: extraValue.id
        };
      }) || [];

      return {
        product_id: item.id, // Assuming item has an id field
        quantity: item.quantity,
        options: options
      };
    });

    const payload: Record<string, unknown> = {
      customer_name: orderFormData.name,
      customer_email: orderFormData.email,
      customer_phone: orderFormData.phone,
      pickup_info: '', // Add if you have this field
      notes: orderFormData.note,
      payment_mode: selectedPaymentMode,
      hp_field: honeypotField,
      hp_started_at: formStartedAtRef.current,
      items: items
    };

    if (hasSaleItems) {
      payload.pickup_date = orderFormData.pickupDate;
      payload.pickup_time = orderFormData.pickupTime;
    }

    if (hasRentItems) {
      payload.rent_start_date = orderFormData.rentStartDate;
      payload.rent_end_date = orderFormData.rentEndDate;
    }

    if (isTurnstileEnabled) {
      payload.turnstile_token = turnstileToken;
    }

    if (selectedPaymentMode === PAYMENT_MODE_STRIPE) {
      const { successUrl, cancelUrl } = buildStripeReturnUrls();
      payload.success_url = successUrl;
      payload.cancel_url = cancelUrl;
    }

    let keepButtonDisabled = false;

    try {
      // console.log("Plaats bestelling met data:", payload);
      const response = await APIClient.orderApi(payload);
      const data = response?.data ?? {};
      const topLevelOrderNumber =
        typeof response?.order_number === "string" && response.order_number.trim() !== ""
          ? response.order_number.trim()
          : "";
      const nestedOrderNumber =
        typeof data?.order_number === "string" && data.order_number.trim() !== ""
          ? data.order_number.trim()
          : "";
      const deepNestedOrderNumber =
        typeof response?.data?.data?.order_number === "string" && response.data.data.order_number.trim() !== ""
          ? response.data.data.order_number.trim()
          : "";
      const orderNumber = nestedOrderNumber || topLevelOrderNumber || deepNestedOrderNumber || null;
      if (orderNumber) {
        rememberLastThankYouOrderNumber(orderNumber);
      }
      const paymentRequired = Boolean(data?.payment_required);
      const checkoutUrl =
        typeof data?.checkout_url === "string" && data.checkout_url.trim() !== ""
          ? data.checkout_url
          : "";

      if (paymentRequired) {
        if (checkoutUrl) {
          setStripeReturnResetFlag();
          keepButtonDisabled = true;
          window.location.href = checkoutUrl;
          return;
        }

        setFormError("Betalingslink ontbreekt. Probeer opnieuw.");
        return;
      }

      keepButtonDisabled = true;
      const thankYouPath = orderNumber
        ? `/thank-you?order=${encodeURIComponent(orderNumber)}`
        : "/thank-you";
      navigate(thankYouPath, {
        state: {
          orderNumber,
        },
      });
    } catch (error: any) {
      console.error("Fout bij het plaatsen van de bestelling:", error);
      const apiErrors = error?.response?.data?.errors;
      const statusCode = Number(error?.response?.status);
      const errorType = apiErrors?.type;
      const { fieldErrors: nextFieldErrors, nonFieldMessage } = parseOrderApiValidationErrors(apiErrors);
      const hasFieldErrors = Object.keys(nextFieldErrors).length > 0;
      const turnstileApiMessage = getFirstMessageFromValidationEntry(apiErrors?.turnstile_token);
      const normalizedErrorType = typeof errorType === "string" ? errorType.trim().toUpperCase() : "";
      const hasValidationErrorBag =
        !!apiErrors &&
        typeof apiErrors === "object" &&
        Object.keys(apiErrors as Record<string, unknown>).some(
          (key) => key !== "type" && key !== "rate_limit",
        );
      const isRateLimitError = statusCode === 429 || normalizedErrorType === "RATE_LIMIT";
      const isValidationError = !isRateLimitError && (hasFieldErrors || !!turnstileApiMessage || hasValidationErrorBag);

      if (hasFieldErrors) {
        setFieldErrors(nextFieldErrors);
      }

      if (turnstileApiMessage) {
        setTurnstileError(turnstileApiMessage);
        resetTurnstile();
      }

      const apiValidationMessage = getFirstApiValidationMessage(apiErrors);
      const apiMessage = nonFieldMessage || (turnstileApiMessage ? null : apiValidationMessage) || error?.response?.data?.message;
      const localizedMessage = translateOrderErrorMessage(apiMessage, statusCode, errorType);

      if (isValidationError) {
        setFormError(nonFieldMessage ? localizedMessage : null);
        if (isTurnstileEnabled && !hasFieldErrors && !turnstileApiMessage) {
          resetTurnstile();
        }
        return;
      }

      setFormError(localizedMessage);

      if (localizedMessage === PAYMENT_MODE_NOT_AVAILABLE_MESSAGE) {
        window.setTimeout(() => {
          window.location.reload();
        }, 3200);
      }

      if (isTurnstileEnabled && !hasFieldErrors) {
        resetTurnstile();
      }
    } finally {
      if (!keepButtonDisabled) {
        setIsPlacingOrder(false);
      }
    }
  };

  return (
    <div className="space-y-4">
      <div className="flex items-center gap-2 mb-3">
        <ShoppingBagIcon />
        <h3 className="text-base font-bold text-foreground">
          Uw bestelling ({totalCartQuantity} item{totalCartQuantity > 1 ? "s" : ""})
        </h3>
      </div>

      <div className="space-y-3">
        {cartItems.map((item, index) => (
          <OrderCartItemCard
            key={`${item.name}-${index}`}
            item={item}
            itemIndex={index}
            onRemoveCartItem={onRemoveCartItem}
            onIncreaseCartItemQuantity={onIncreaseCartItemQuantity}
            onDecreaseCartItemQuantity={onDecreaseCartItemQuantity}
            onToggleCartItemExtra={onToggleCartItemExtra}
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

      <form className="space-y-4" onSubmit={handlePlaceOrder}>
        <div
          style={{
            position: "absolute",
            left: "-9999px",
            width: "1px",
            height: "1px",
            overflow: "hidden",
          }}
          aria-hidden="true"
        >
          <label htmlFor="order-website">Website</label>
          <input
            id="order-website"
            type="text"
            name="website"
            tabIndex={-1}
            autoComplete="off"
            value={honeypotField}
            onChange={(event) => setHoneypotField(event.target.value)}
          />
        </div>

        <div>
          <label className="block text-sm font-semibold text-foreground mb-1" htmlFor="order-name">
            Naam
          </label>
          <input
            id="order-name"
            type="text"
            placeholder="Volledige naam"
            value={orderFormData.name}
            onChange={(event) => handleFormFieldChange("name", event.target.value)}
            className="w-full px-3 py-2 rounded-xl border border-input bg-background text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
            
          />
          {fieldErrors.name ? <p className="mt-1 text-sm text-red-500">{fieldErrors.name}</p> : null}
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
            onChange={(event) => handleFormFieldChange("email", event.target.value)}
            className="w-full px-3 py-2 rounded-xl border border-input bg-background text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
            
          />
          {fieldErrors.email ? <p className="mt-1 text-sm text-red-500">{fieldErrors.email}</p> : null}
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
            onChange={(event) => handleFormFieldChange("phone", event.target.value)}
            className="w-full px-3 py-2 rounded-xl border border-input bg-background text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
            
          />
          {fieldErrors.phone ? <p className="mt-1 text-sm text-red-500">{fieldErrors.phone}</p> : null}
        </div>

        {hasSaleItems ? (
          <>
            <div>
              <label className="block text-sm font-semibold text-foreground mb-1" htmlFor="order-pickup-date">
                Gewenste ophaaldatum
              </label>
              <div className="relative" ref={datePickerRef}>
                <button
                  type="button"
                  className={`w-full px-3 py-2 rounded-xl border border-input bg-background text-left flex items-center gap-2 focus:outline-none focus:ring-2 focus:ring-ring transition ${
                    selectedPickupDate ? "text-foreground" : "text-muted-foreground"
                  }`}
                  aria-haspopup="dialog"
                  aria-expanded={isDatePickerOpen}
                  aria-controls="order-pickup-calendar"
                  data-state={isDatePickerOpen ? "open" : "closed"}
                  onClick={toggleDatePicker}
                >
                  {dateButtonLabel}
                </button>
                <input
                  id="order-pickup-date"
                  value={orderFormData.pickupDate}
                  onChange={(event) => handleFormFieldChange("pickupDate", event.target.value)}
                  tabIndex={-1}
                  className="sr-only"
                />

                {isDatePickerOpen && (
                  <div
                    id="order-pickup-calendar"
                    role="dialog"
                    className={`absolute left-0 z-[1000] rounded-md border bg-popover text-popover-foreground shadow-md outline-none p-0 min-w-[280px] sm:min-w-[280px] max-w-[calc(100vw-3rem)] bg-white ${
                      calendarPlacement === "top" ? "bottom-full mb-2" : "top-full mt-2"
                    }`}
                  >
                    <div className="rdp p-3 pointer-events-auto">
                      <div className="flex flex-col space-y-4">
                        <div className="space-y-4">
                          <div className="flex justify-center pt-1 relative items-center">
                            <div className="text-sm font-medium ">{monthLabel}</div>
                            <div className="space-x-1 flex items-center">
                              <button
                                type="button"
                                aria-label="Vorige maand"
                                className="inline-flex items-center justify-center rounded-md text-sm border border-input hover:bg-accent hover:text-accent-foreground h-7 w-7 bg-transparent p-0 opacity-80 hover:opacity-100 absolute left-1"
                                onClick={() => setCalendarMonth((prev) => new Date(prev.getFullYear(), prev.getMonth() - 1, 1))}
                              >
                                <ChevronLeftIcon className="w-4 h-4" />
                              </button>
                              <button
                                type="button"
                                aria-label="Volgende maand"
                                className="inline-flex items-center justify-center rounded-md text-sm border border-input hover:bg-accent hover:text-accent-foreground h-7 w-7 bg-transparent p-0 opacity-80 hover:opacity-100 absolute right-1"
                                onClick={() => setCalendarMonth((prev) => new Date(prev.getFullYear(), prev.getMonth() + 1, 1))}
                              >
                                <ChevronRightIcon className="w-4 h-4" />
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
                              {calendarRows.map((week, rowIndex) => (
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
                                          onClick={() => handleDateSelect(cell.date)}
                                          disabled={isDisabled}
                                          aria-disabled={isDisabled}
                                          className={`inline-flex items-center justify-center rounded-md text-sm h-9 w-9 p-0 font-normal transition ${
                                            cell.isCurrentMonth ? "text-foreground" : "text-muted-foreground opacity-50"
                                          } ${
                                            isSelected
                                              ? "bg-primary text-black"
                                              : isToday
                                              ? "bg-accent text-black text-muted-foreground opacity-40 cursor-not-allowed "
                                              : isDisabled
                                              ? "text-muted-foreground opacity-40 cursor-not-allowed hover:bg-transparent"
                                              : "hover:bg-primary hover:opacity-90"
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
              {fieldErrors.pickupDate ? <p className="mt-1 text-sm text-red-500">{fieldErrors.pickupDate}</p> : null}
            </div>

            <div>
              <label className="block text-sm font-semibold text-foreground mb-1" htmlFor="order-pickup-time">
                Gewenst afhaaltijdstip
              </label>
              <div className="relative" ref={timeSelectRef}>
                <button
                  type="button"
                  role="combobox"
                  aria-controls="order-pickup-time-options"
                  aria-expanded={isTimeSelectOpen}
                  aria-autocomplete="none"
                  data-state={isTimeSelectOpen ? "open" : "closed"}
                  onClick={() => {
                    setIsTimeSelectOpen((prev) => !prev);
                    setIsDatePickerOpen(false);
                  }}
                  className="flex h-10 items-center justify-between rounded-xl border border-input bg-background px-3 py-2 text-sm ring-offset-background focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 [&>span]:line-clamp-1 w-full"
                >
                  <span className={orderFormData.pickupTime ? "text-black" : "text-muted-foreground"}>
                    {orderFormData.pickupTime || "Kies een tijdstip"}
                  </span>
                  <ChevronDownIcon className="h-4 w-4 opacity-50" />
                </button>

                <select
                  id="order-pickup-time"
                  value={orderFormData.pickupTime}
                  onChange={(event) => handleFormFieldChange("pickupTime", event.target.value)}
                  tabIndex={-1}
                  aria-hidden="true"
                  className="sr-only"
                >
                  <option value="">Kies een tijdstip</option>
                  {pickupTimeOptions.map((timeOption) => (
                    <option key={timeOption} value={timeOption}>
                      {timeOption}
                    </option>
                  ))}
                </select>

                {isTimeSelectOpen && (
                  <div
                    id="order-pickup-time-options"
                    role="listbox"
                    className="absolute z-[1000] mt-2 w-full overflow-hidden rounded-xl bg-white border bg-popover shadow-md"
                  >
                    <div className="max-h-70 overflow-y-auto p-1">
                      {pickupTimeOptions.map((timeOption) => {
                        const isSelected = orderFormData.pickupTime === timeOption;
                        return (
                          <button
                            key={timeOption}
                            type="button"
                            role="option"
                            aria-selected={isSelected}
                            onClick={() => handleTimeSelect(timeOption)}
                            className={`relative flex w-full cursor-default select-none items-center text-black rounded-lg px-2 py-1.5 text-sm text-left outline-none transition ${
                              isSelected
                                ? "bg-accent text-accent-foreground"
                                : "text-popover-foreground hover:bg-accent "
                            }`}
                          >
                            {timeOption}
                          </button>
                        );
                      })}
                    </div>
                  </div>
                )}
              </div>
              {fieldErrors.pickupTime ? <p className="mt-1 text-sm text-red-500">{fieldErrors.pickupTime}</p> : null}
            </div>
          </>
        ) : null}

        {hasRentItems ? (
          <>
            <div>
              <label className="block text-sm font-semibold text-foreground mb-1" htmlFor="order-rent-start-date">
                Huurperiode van
              </label>
              <div className="relative" ref={rentStartDatePickerRef}>
                <button
                  type="button"
                  className={`w-full px-3 py-2 rounded-xl border border-input bg-background text-left flex items-center gap-2 focus:outline-none focus:ring-2 focus:ring-ring transition ${
                    orderFormData.rentStartDate ? "text-foreground" : "text-muted-foreground"
                  }`}
                  aria-haspopup="dialog"
                  aria-expanded={isRentStartDatePickerOpen}
                  aria-controls="order-rent-start-calendar"
                  data-state={isRentStartDatePickerOpen ? "open" : "closed"}
                  onClick={toggleRentStartDatePicker}
                >
                  {rentStartDateButtonLabel}
                </button>
                <input
                  id="order-rent-start-date"
                  value={orderFormData.rentStartDate}
                  onChange={(event) => handleFormFieldChange("rentStartDate", event.target.value)}
                  tabIndex={-1}
                  className="sr-only"
                />

                {isRentStartDatePickerOpen && (
                  <div
                    id="order-rent-start-calendar"
                    role="dialog"
                    className={`absolute left-0 z-[1000] rounded-md border bg-popover text-popover-foreground shadow-md outline-none p-0 min-w-[280px] sm:min-w-[280px] max-w-[calc(100vw-3rem)] bg-white ${
                      rentStartCalendarPlacement === "top" ? "bottom-full mb-2" : "top-full mt-2"
                    }`}
                  >
                    <div className="rdp p-3 pointer-events-auto">
                      <div className="flex flex-col space-y-4">
                        <div className="space-y-4">
                          <div className="flex justify-center pt-1 relative items-center">
                            <div className="text-sm font-medium ">{rentStartMonthLabel}</div>
                            <div className="space-x-1 flex items-center">
                              <button
                                type="button"
                                aria-label="Vorige maand"
                                className="inline-flex items-center justify-center rounded-md text-sm border border-input hover:bg-accent hover:text-accent-foreground h-7 w-7 bg-transparent p-0 opacity-80 hover:opacity-100 absolute left-1"
                                onClick={() => setRentStartCalendarMonth((prev) => new Date(prev.getFullYear(), prev.getMonth() - 1, 1))}
                              >
                                <ChevronLeftIcon className="w-4 h-4" />
                              </button>
                              <button
                                type="button"
                                aria-label="Volgende maand"
                                className="inline-flex items-center justify-center rounded-md text-sm border border-input hover:bg-accent hover:text-accent-foreground h-7 w-7 bg-transparent p-0 opacity-80 hover:opacity-100 absolute right-1"
                                onClick={() => setRentStartCalendarMonth((prev) => new Date(prev.getFullYear(), prev.getMonth() + 1, 1))}
                              >
                                <ChevronRightIcon className="w-4 h-4" />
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
                              {rentStartCalendarRows.map((week, rowIndex) => (
                                <tr key={`rent-start-week-${rowIndex}`} className="flex w-full mt-2">
                                  {week.map((cell) => {
                                    const day = startOfLocalDay(cell.date);
                                    const isDisabled = !isRentDateSelectable(day);
                                    const isSelected = orderFormData.rentStartDate ? isSameDay(day, new Date(orderFormData.rentStartDate)) : false;
                                    const isToday = isSameDay(day, todayDate);

                                    return (
                                      <td
                                        key={toYmd(cell.date)}
                                        className="h-9 w-9 text-center text-sm p-0 relative"
                                        role="presentation"
                                      >
                                        <button
                                          type="button"
                                          onClick={() => handleRentStartDateSelect(cell.date)}
                                          disabled={isDisabled}
                                          aria-disabled={isDisabled}
                                          className={`inline-flex items-center justify-center rounded-md text-sm h-9 w-9 p-0 font-normal transition ${
                                            cell.isCurrentMonth ? "text-foreground" : "text-muted-foreground opacity-50"
                                          } ${
                                            isSelected
                                              ? "bg-primary"
                                              : isDisabled
                                              ? "text-muted-foreground opacity-40 cursor-not-allowed hover:bg-transparent"
                                              : isToday
                                              ? "bg-primary"
                                              : "hover:bg-primary hover:opacity-90"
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
                  </div>
                )}
              </div>
              {fieldErrors.rentStartDate ? <p className="mt-1 text-sm text-red-500">{fieldErrors.rentStartDate}</p> : null}
            </div>

            <div>
              <label className="block text-sm font-semibold text-foreground mb-1" htmlFor="order-rent-end-date">
                Huurperiode tot
              </label>
              <div className="relative" ref={rentEndDatePickerRef}>
                <button
                  type="button"
                  className={`w-full px-3 py-2 rounded-xl border border-input bg-background text-left flex items-center gap-2 focus:outline-none focus:ring-2 focus:ring-ring transition ${
                    orderFormData.rentEndDate ? "text-foreground" : "text-muted-foreground"
                  }`}
                  aria-haspopup="dialog"
                  aria-expanded={isRentEndDatePickerOpen}
                  aria-controls="order-rent-end-calendar"
                  data-state={isRentEndDatePickerOpen ? "open" : "closed"}
                  onClick={toggleRentEndDatePicker}
                >
                  {rentEndDateButtonLabel}
                </button>
                <input
                  id="order-rent-end-date"
                  value={orderFormData.rentEndDate}
                  onChange={(event) => handleFormFieldChange("rentEndDate", event.target.value)}
                  tabIndex={-1}
                  className="sr-only"
                />

                {isRentEndDatePickerOpen && (
                  <div
                    id="order-rent-end-calendar"
                    role="dialog"
                    className={`absolute left-0 z-[1000] rounded-md border bg-popover text-popover-foreground shadow-md outline-none p-0 min-w-[280px] sm:min-w-[280px] max-w-[calc(100vw-3rem)] bg-white ${
                      rentEndCalendarPlacement === "top" ? "bottom-full mb-2" : "top-full mt-2"
                    }`}
                  >
                    <div className="rdp p-3 pointer-events-auto">
                      <div className="flex flex-col space-y-4">
                        <div className="space-y-4">
                          <div className="flex justify-center pt-1 relative items-center">
                            <div className="text-sm font-medium ">{rentEndMonthLabel}</div>
                            <div className="space-x-1 flex items-center">
                              <button
                                type="button"
                                aria-label="Vorige maand"
                                className="inline-flex items-center justify-center rounded-md text-sm border border-input hover:bg-accent hover:text-accent-foreground h-7 w-7 bg-transparent p-0 opacity-80 hover:opacity-100 absolute left-1"
                                onClick={() => setRentEndCalendarMonth((prev) => new Date(prev.getFullYear(), prev.getMonth() - 1, 1))}
                              >
                                <ChevronLeftIcon className="w-4 h-4" />
                              </button>
                              <button
                                type="button"
                                aria-label="Volgende maand"
                                className="inline-flex items-center justify-center rounded-md text-sm border border-input hover:bg-accent hover:text-accent-foreground h-7 w-7 bg-transparent p-0 opacity-80 hover:opacity-100 absolute right-1"
                                onClick={() => setRentEndCalendarMonth((prev) => new Date(prev.getFullYear(), prev.getMonth() + 1, 1))}
                              >
                                <ChevronRightIcon className="w-4 h-4" />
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
                              {rentEndCalendarRows.map((week, rowIndex) => (
                                <tr key={`rent-end-week-${rowIndex}`} className="flex w-full mt-2">
                                  {week.map((cell) => {
                                    const day = startOfLocalDay(cell.date);
                                    const minDate = selectedRentStartDate ?? minimumRentDate;
                                    const isDisabled = day < minDate || !isRentDateSelectable(day);
                                    const isSelected = orderFormData.rentEndDate ? isSameDay(day, new Date(orderFormData.rentEndDate)) : false;
                                    const isToday = isSameDay(day, todayDate);

                                    return (
                                      <td
                                        key={toYmd(cell.date)}
                                        className="h-9 w-9 text-center text-sm p-0 relative"
                                        role="presentation"
                                      >
                                        <button
                                          type="button"
                                          onClick={() => handleRentEndDateSelect(cell.date)}
                                          disabled={isDisabled}
                                          aria-disabled={isDisabled}
                                          className={`inline-flex items-center justify-center rounded-md text-sm h-9 w-9 p-0 font-normal transition ${
                                            cell.isCurrentMonth ? "text-foreground" : "text-muted-foreground opacity-50"
                                          } ${
                                            isSelected
                                              ? "bg-primary "
                                              : isDisabled
                                              ? "text-muted-foreground opacity-40 cursor-not-allowed hover:bg-transparent"
                                              : isToday
                                              ? "bg-primary"
                                              : "hover:bg-primary hover:opacity-90"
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
                  </div>
                )}
              </div>
              {fieldErrors.rentEndDate ? <p className="mt-1 text-sm text-red-500">{fieldErrors.rentEndDate}</p> : null}
            </div>
          </>
        ) : null}

        <div>
          <label className="block text-sm font-semibold text-foreground mb-1" htmlFor="order-note">
            Opmerking <span className="text-muted-foreground font-normal">(optioneel)</span>
          </label>
          <textarea
            id="order-note"
            placeholder="Bijv. 'Graag een kaartje met Gelukkige Verjaardag'"
            rows={2}
            value={orderFormData.note}
            onChange={(event) => handleFormFieldChange("note", event.target.value)}
            className="w-full px-3 py-2 rounded-xl border border-input bg-background text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring resize-none"
          />
          {fieldErrors.note ? <p className="mt-1 text-sm text-red-500">{fieldErrors.note}</p> : null}
        </div>

        {availablePaymentModes.length > 1 ? (
          <div>
            <p className="block text-sm font-semibold text-foreground mb-2">Betaalmethode</p>
            <div className="space-y-2">
              {[
                {
                  value: PAYMENT_MODE_NORMAL,
                  label: "Bestellen zonder online betaling",
                },
                {
                  value: PAYMENT_MODE_STRIPE,
                  label: "Online betalen met Stripe",
                },
              ]
                .filter((option) => availablePaymentModes.includes(option.value))
                .map((option) => {
                  const isChecked = selectedPaymentMode === option.value;

                  return (
                    <label
                      key={option.value}
                      onClick={() => setSelectedPaymentMode(option.value)}
                      className={`flex items-center gap-2.5 rounded-xl border p-2 cursor-pointer text-xs transition ${
                        isChecked ? "border-primary bg-primary/5 shadow-sm" : "border-border hover:border-primary/30"
                      }`}
                    >
	                      <button
	                        type="button"
	                        role="radio"
	                        aria-checked={isChecked}
	                        onClick={() => setSelectedPaymentMode(option.value)}
	                        className={`peer h-4 w-4 shrink-0 border ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 rounded-full ${
	                          isChecked ? "border-input" : "border-primary"
	                        }`}
	                      >
                        {isChecked && (
                          <span className="flex h-4 w-4 items-center bg-primary justify-center text-current pointer-events-none rounded-full">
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
                              className="h-3 w-3 "
                            >
                              <path d="M20 6 9 17l-5-5" />
                            </svg>
                          </span>
                        )}
                      </button>
                      <span className="flex-1 text-sm text-foreground font-medium">{option.label}</span>
                    </label>
                  );
                })}
            </div>
          </div>
        ) : null}

        {isTurnstileEnabled ? (
          <div>
            {/* <p className="block text-sm font-semibold text-foreground mb-2">Bot verificatie</p> */}
            <div ref={turnstileContainerRef} />
            {turnstileError ? <p className="mt-1 text-sm text-red-500">{turnstileError}</p> : null}
          </div>
        ) : null}

        {isVerifyingStripeReturn ? (
          <div className="rounded-xl border border-border bg-background px-4 py-6 text-center">
            <div className="inline-flex items-center justify-center gap-2 text-sm text-foreground">
              <svg className="h-5 w-5 animate-spin text-primary" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle cx="12" cy="12" r="10" stroke="currentColor" strokeOpacity="0.2" strokeWidth="4" />
                <path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" strokeWidth="4" strokeLinecap="round" />
              </svg>
              Betaling controleren...
            </div>
            <p className="mt-3 text-sm text-muted-foreground">{stripeReturnMessage}</p>
          </div>
        ) : null}

        <p className="text-xs text-muted-foreground text-center">Bestellingen zijn niet annuleerbaar na betaling.</p>
        {formError ? <p className="text-sm text-red-500 text-center">{formError}</p> : null}
        <button
          type="submit"
          className="w-full bg-primary hover:bg-accent font-bold py-3 rounded-lg transition disabled:opacity-60 flex items-center justify-center gap-2"
          disabled={isPlacingOrder || isVerifyingStripeReturn}
        >
          {isVerifyingStripeReturn
            ? "Betaling controleren..."
            : isPlacingOrder
            ? "Aanvraag plaatsen..."
            : `${
                selectedPaymentMode === PAYMENT_MODE_STRIPE ? "Verder naar betaling" : "Aanvraag plaatsen"
              } - ${formatCurrency(cartTotal)}`}
        </button>
      </form>
    </div>
  );
};

export default OrderCheckoutForm;
