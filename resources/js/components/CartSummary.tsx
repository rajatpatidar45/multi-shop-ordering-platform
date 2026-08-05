import React, { useEffect, useRef, useState } from "react";
import { useNavigate } from "react-router-dom";
import { ChevronDownIcon, ShoppingBagIcon, TrashIcon } from "./icons";
import { getProductExtrasFromGroups, getSelectedProductOptionSelections, parsePriceToNumber } from "../data.js";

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

type CartSummaryProps = {
  cartItems: CartItem[];
  cartTotal: number;
  isAddToCartEnabled?: boolean;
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

type OrderCartItemCardProps = {
  item: CartItem;
  itemIndex: number;
  isAddToCartEnabled?: boolean;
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
  isAddToCartEnabled = true,
  onRemoveCartItem,
  onIncreaseCartItemQuantity,
  onDecreaseCartItemQuantity,
  onToggleCartItemExtra,
  formatCurrency,
  getCartItemLineTotal,
  getProductExtras,
}: OrderCartItemCardProps) {
  const navigate = useNavigate();
  const [openDropdownGroupIndex, setOpenDropdownGroupIndex] = useState<number | null>(null);
  const dropdownContainerRefs = useRef<Record<number, HTMLDivElement | null>>({});
  const optionGroups = getProductExtras(item);
  const selectedOptionSelections = getSelectedProductOptionSelections(item);
  const itemProduct = item?.product as Record<string, unknown> | undefined;
  const itemData = item as Record<string, unknown>;
  const basePrice = parsePriceToNumber(
    itemProduct?.priceLabel ?? itemProduct?.price ?? itemData?.priceLabel ?? itemData?.price,
  );
  const showBasePrice = basePrice > 0;
  const lineTotal = getCartItemLineTotal(item);
  const showLineTotal = lineTotal > 0;
  const hasConfigurableOptions = getProductExtrasFromGroups(item?.product?.option_groups ?? item?.product?.optionGroups).length > 0;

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
    return selectedOptionSelections.some(
      (selection) =>
        typeof selection === "object" &&
        selection !== null &&
        selection.groupIndex === groupIndex &&
        selection.valueIndex === valueIndex,
    );
  };

  const toggleSelection = (groupIndex: number, valueIndex: number) => {
    onToggleCartItemExtra(item.name, groupIndex, valueIndex, itemIndex);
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
          toggleSelection(groupIndex, nextValueIndex);
        };

        return (
          <div
            key={`${item.name}-${group.id ?? groupIndex}-${value.id ?? valueIndex}`}
            className={`flex items-center gap-2.5 rounded-xl border p-2 text-xs transition ${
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
              } ${isRadio ? "rounded-full" : "rounded"}`}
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
            {value.price > 0 ? (
              <span className="font-bold text-secondary">+{formatCurrency(value.price)}</span>
            ) : null}
          </div>
        );
      })}
    </div>
  );

  const renderDropdownGroup = (group: ProductExtraGroup, groupIndex: number) => {
    const selectedSelection = selectedOptionSelections.find(
      (selection) =>
        typeof selection === "object" && selection !== null && selection.groupIndex === groupIndex,
    );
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
                ? `${selectedValue.name}${selectedValue.price > 0 ? ` (+${formatCurrency(selectedValue.price)})` : ""}`
                : "Selecteer een optie..."}
            </span>
            <ChevronDownIcon className="h-4 w-4 opacity-50" />
          </button>

          <select
            value={selectedValue ? String(selectedIndex) : "-1"}
            onChange={(event) => {
              const nextValue = event.target.value;

              if (nextValue === "-1") {
                toggleSelection(groupIndex, -1);
                return;
              }

              const nextIndex = Number.parseInt(nextValue, 10);
              if (!Number.isNaN(nextIndex) && nextIndex >= 0 && nextIndex < group.values.length) {
                const currentSelected = selectedIndex === nextIndex;
                toggleSelection(groupIndex, currentSelected ? -1 : nextIndex);
              }
            }}
            tabIndex={-1}
            aria-hidden="true"
            className="sr-only"
          >
            <option value="-1">Selecteer een optie...</option>
            {group.values.map((value, valueIndex) => (
              <option key={`${group.id ?? groupIndex}-${value.id ?? valueIndex}`} value={valueIndex}>
                {value.name}
                {value.price > 0 ? ` (+${formatCurrency(value.price)})` : ""}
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
                    toggleSelection(groupIndex, -1);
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
                        toggleSelection(groupIndex, isSelected ? -1 : valueIndex);
                        setOpenDropdownGroupIndex(null);
                      }}
                      className={`relative flex w-full cursor-default select-none items-center text-black rounded-lg px-2 py-1.5 text-sm text-left outline-none transition ${
                        isSelected ? "bg-accent text-accent-foreground" : "text-popover-foreground hover:bg-accent "
                      }`}
                    >
                      {value.name}
                      {value.price > 0 ? ` (+${formatCurrency(value.price)})` : ""}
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
          onChange={() => toggleSelection(groupIndex, selectedValue ? -1 : 0)}
          className="w-full rounded-lg border border-border bg-background px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary"
        />
        {group.values[0] && group.values[0].price > 0 ? (
          <p className="text-xs text-muted-foreground">+{formatCurrency(group.values[0].price)}</p>
        ) : null}
      </div>
    );
  };

  return (
    <div className="bg-card border border-border rounded-xl p-3">
      <div className="flex items-start justify-between gap-2">
        <div className="min-w-0 flex-1">
          <p className="font-semibold text-foreground text-sm">{item.name}</p>
          {isAddToCartEnabled && hasConfigurableOptions ? (
            <button
              type="button"
              onClick={() =>
                navigate("/product-config", {
                  state: {
                    product: item?.product ?? item,
                    activeCategoryId: String(item?.categoryId ?? ""),
                    cartItemIndex: itemIndex,
                    initialSelections: Array.isArray(item?.extraSelections) ? item.extraSelections : [],
                  },
                })
              }
              className="mt-1 text-xs font-semibold transition hover:opacity-80"
              style={{ color: "var(--color-primary)" }}
            >
              Bekijk productinfo
              </button>
          ) : null}
        </div>

        <div className="flex items-center gap-2 shrink-0">
          {showBasePrice ? <span className="font-bold text-secondary text-sm">{formatCurrency(basePrice)}</span> : null}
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
      <div className="mt-3 flex items-center justify-between gap-3 border-t border-border pt-3">
        {isAddToCartEnabled ? (
          <div className="inline-flex items-center rounded-xl border border-border bg-background p-1">
            <button
              type="button"
              onClick={() => onDecreaseCartItemQuantity(itemIndex)}
              className="flex h-8 w-8 items-center justify-center rounded-lg text-base font-bold text-foreground transition hover:bg-muted/60"
              aria-label="Aantal verlagen"
            >
              -
            </button>
            <span className="min-w-10 px-2 text-center text-sm font-extrabold text-foreground">
              {item.quantity}
            </span>
            <button
              type="button"
              onClick={() => onIncreaseCartItemQuantity(itemIndex)}
              className="flex h-8 w-8 items-center justify-center rounded-lg text-base font-bold text-foreground transition hover:bg-muted/60"
              aria-label="Aantal verhogen"
            >
              +
            </button>
          </div>
        ) : null}
        {showLineTotal ? <p className="text-sm font-extrabold text-foreground">{formatCurrency(lineTotal)}</p> : null}
      </div>
    </div>
  );
}

export default function CartSummary({
  cartItems,
  cartTotal,
  isAddToCartEnabled = true,
  onRemoveCartItem,
  onIncreaseCartItemQuantity,
  onDecreaseCartItemQuantity,
  onToggleCartItemExtra,
  formatCurrency,
  getCartItemLineTotal,
  getProductExtras,
}: CartSummaryProps) {
  const totalCartQuantity = cartItems.reduce((total, item) => {
    return total + (Number.parseInt(String(item.quantity ?? 0), 10) || 0);
  }, 0);

  return (
    <>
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
            isAddToCartEnabled={isAddToCartEnabled}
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

      {cartTotal > 0 ? (
        <div className="border-t border-border mt-3 pt-3 flex justify-between">
          <span className="font-bold text-foreground">Totaal</span>
          <span className="font-extrabold text-secondary text-lg">{formatCurrency(cartTotal)}</span>
        </div>
      ) : null}
    </>
  );
}
