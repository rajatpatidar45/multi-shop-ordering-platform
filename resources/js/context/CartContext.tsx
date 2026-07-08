import React, { createContext, useContext, useEffect, useMemo, useState } from "react";
import { formatCurrency as formatCurrencyUtil, getProductExtrasFromGroups } from "../data.js";

const CART_STORAGE_KEY = "multi_shop_cart";

export interface CartItem {
  id: string;
  name: string;
  product: any;
  quantity: number;
  extraSelections: any[];
  categoryId?: string | number | null;
  rawProductId?: string | number | null;
  lineItemId?: string | null;
  [key: string]: unknown;
}

interface CartContextType {
  cartItems: CartItem[];
  cartTotal: number; // In euros
  totalCartQuantity: number;
  addToCart: (
    product: any,
    activeCategoryId: string,
    extraSelections?: any[],
    options?: { mergeSameConfiguration?: boolean },
  ) => void;
  updateCartItemConfiguration: (index: number, extraSelections?: any[]) => void;
  removeFromCart: (name: string, index: number) => void;
  increaseQuantity: (index: number) => void;
  decreaseQuantity: (index: number) => void;
  toggleExtra: (name: string, groupIndex: number, valueIndex: number, itemIndex: number) => void;
  clearCart: () => void;
  formatCurrency: (amountInEuros: number) => string;
  getCartItemLineTotal: (item: CartItem) => number; // In euros
  getProductExtras: (product: any) => any[];
}

const CartContext = createContext<CartContextType | undefined>(undefined);

function toCents(value: number): number {
  return Math.round(Number(value ?? 0) * 100);
}

function fromCents(valueInCents: number): number {
  return valueInCents / 100;
}

function parsePriceToEuros(priceLabel: string): number {
  const numericText = String(priceLabel ?? "").match(/\d+(?:[.,]\d+)?/)?.[0] ?? "0";
  const parsed = Number.parseFloat(numericText.replace(",", "."));
  return Number.isNaN(parsed) ? 0 : parsed;
}

function getItemBasePrice(item: any): number {
  const productSource = item?.product && typeof item.product === "object" ? item.product : item;
  return parsePriceToEuros(productSource?.priceLabel ?? productSource?.price);
}

function getItemOptionGroups(item: any) {
  const productSource = item?.product && typeof item.product === "object" ? item.product : item;
  return getProductExtrasFromGroups(productSource?.option_groups ?? productSource?.optionGroups);
}

function getItemSelectedOptionsPrice(item: any): number {
  const optionGroups = getItemOptionGroups(item);
  const selectedIndices = Array.isArray(item?.selectedExtraIndices) ? item.selectedExtraIndices : [];
  const extraSelections = Array.isArray(item?.extraSelections) ? item.extraSelections : [];

  if (selectedIndices.length > 0) {
    return selectedIndices.reduce((sum, selection) => {
      const group = optionGroups[selection?.groupIndex];
      const value = group?.values?.[selection?.valueIndex];
      return sum + Number(value?.price ?? 0);
    }, 0);
  }

  return extraSelections.reduce((sum, groupSelection) => {
    const groupIndex = optionGroups.findIndex((group) => group?.id === groupSelection?.id);
    const group = groupIndex >= 0 ? optionGroups[groupIndex] : null;
    const selectedValues = Array.isArray(groupSelection?.selectedValues) ? groupSelection.selectedValues : [];

    return (
      sum +
      selectedValues.reduce((groupSum, valueIndex) => {
        const value = group?.values?.[valueIndex];
        return groupSum + Number(value?.price ?? 0);
      }, 0)
    );
  }, 0);
}

function normalizeExtraSelections(extraSelections: any[], optionGroups: any[]) {
  return optionGroups.map((group, groupIndex) => {
    const rawSelection = Array.isArray(extraSelections) ? extraSelections[groupIndex] : null;
    const selectedValues = Array.isArray(rawSelection?.selectedValues)
      ? rawSelection.selectedValues
          .filter((valueIndex) => Number.isInteger(valueIndex) && valueIndex >= 0)
          .sort((a, b) => a - b)
      : [];

    return {
      ...group,
      selectedValues,
    };
  });
}

function getCartItemConfigurationKey(item: any): string {
  if (item?.lineItemId) {
    return `line-item::${String(item.lineItemId)}`;
  }

  const productSource = item?.product && typeof item.product === "object" ? item.product : item;
  const productKey = String(
    productSource?.selectionKey ??
      productSource?.selection_key ??
      item?.rawProductId ??
      item?.raw_product_id ??
      productSource?.id ??
      productSource?.name ??
      item?.id ??
      item?.name ??
      "",
  );
  const optionGroups = getItemOptionGroups(item);
  const extraSelections = normalizeExtraSelections(item?.extraSelections ?? [], optionGroups);
  const selectionKey = extraSelections
    .map((selection, groupIndex) => `${groupIndex}:${selection.selectedValues.join(",")}`)
    .join("|");

  return `${productKey}::${selectionKey}`;
}

function normalizeCartItem(item: any): CartItem {
  const optionGroups = getItemOptionGroups(item);

  return {
    ...item,
    rawProductId: item?.rawProductId ?? item?.raw_product_id ?? item?.productId ?? item?.product_id ?? item?.id,
    lineItemId: item?.lineItemId ?? item?.line_item_id ?? null,
    quantity: Math.max(Number.parseInt(String(item?.quantity ?? 1), 10) || 1, 1),
    categoryId: item?.categoryId ?? item?.category_id ?? null,
    extraSelections: normalizeExtraSelections(item?.extraSelections ?? [], optionGroups),
  };
}

function createLineItemId(): string {
  return `line-${Date.now()}-${Math.random().toString(36).slice(2, 10)}`;
}

function mergeCartItems(items: any[]): CartItem[] {
  const mergedItems: CartItem[] = [];
  const keyToIndex = new Map<string, number>();

  items.forEach((item) => {
    const normalizedItem = normalizeCartItem(item);
    const itemKey = getCartItemConfigurationKey(normalizedItem);
    const existingIndex = keyToIndex.get(itemKey);

    if (existingIndex === undefined) {
      keyToIndex.set(itemKey, mergedItems.length);
      mergedItems.push(normalizedItem);
      return;
    }

    mergedItems[existingIndex] = {
      ...mergedItems[existingIndex],
      quantity: mergedItems[existingIndex].quantity + normalizedItem.quantity,
    };
  });

  return mergedItems;
}

export function CartProvider({ children }: { children: React.ReactNode }) {
  const [cartItems, setCartItems] = useState<CartItem[]>(() => {
    if (typeof window === "undefined") return [];
    try {
      const stored = localStorage.getItem(CART_STORAGE_KEY);
      const parsed = stored ? JSON.parse(stored) : [];
      return Array.isArray(parsed) ? mergeCartItems(parsed) : [];
    } catch {
      return [];
    }
  });

  useEffect(() => {
    if (typeof window === "undefined") return;
    localStorage.setItem(CART_STORAGE_KEY, JSON.stringify(cartItems));
  }, [cartItems]);

  const formatCurrency = (amountInEuros: number): string => {
    return formatCurrencyUtil(amountInEuros);
  };

  const getCartItemLineTotal = (item: CartItem): number => {
    const basePrice = getItemBasePrice(item);
    const extrasPrice = getItemSelectedOptionsPrice(item);
    const unitPrice = basePrice + extrasPrice;
    return unitPrice * item.quantity;
  };

  const cartTotal = useMemo(() => {
    return cartItems.reduce((sum, item) => sum + getCartItemLineTotal(item), 0);
  }, [cartItems]);

  const totalCartQuantity = useMemo(() => {
    return cartItems.reduce((sum, item) => sum + (item?.quantity ?? 0), 0);
  }, [cartItems]);

  const addToCart = (
    product: any,
    activeCategoryId: string,
    configuredExtraSelections?: any[],
    options?: { mergeSameConfiguration?: boolean },
  ) => {
    setCartItems((prevItems) => {
      const productKey = String(product?.selectionKey ?? product?.selection_key ?? product?.id ?? product?.name);
      const extraGroups = getProductExtrasFromGroups(product?.option_groups ?? product?.optionGroups);
      const extraSelections = normalizeExtraSelections(configuredExtraSelections ?? [], extraGroups);
      const shouldMergeSameConfiguration = options?.mergeSameConfiguration !== false;
      const nextItem = {
        id: productKey,
        name: product?.name,
        product: product,
        rawProductId: product?.rawProductId ?? product?.raw_product_id ?? product?.productId ?? product?.product_id ?? product?.id,
        lineItemId: shouldMergeSameConfiguration ? null : createLineItemId(),
        quantity: 1,
        categoryId:
          activeCategoryId || product?.categoryId || product?.category_id || product?.category?.id || null,
        extraSelections,
      };

      return shouldMergeSameConfiguration ? mergeCartItems([...prevItems, nextItem]) : [...prevItems, nextItem];
    });
  };

  const updateCartItemConfiguration = (index: number, configuredExtraSelections?: any[]) => {
    setCartItems((prevItems) => {
      const newItems = [...prevItems];
      const currentItem = newItems[index];
      if (!currentItem) {
        return prevItems;
      }

      const extraGroups = getProductExtrasFromGroups(
        currentItem?.product?.option_groups ?? currentItem?.product?.optionGroups,
      );

      newItems[index] = {
        ...currentItem,
        extraSelections: normalizeExtraSelections(configuredExtraSelections ?? [], extraGroups),
      };

      return mergeCartItems(newItems);
    });
  };

  const removeFromCart = (_name: string, index: number) => {
    setCartItems((prev) => prev.filter((_, i) => i !== index));
  };

  const increaseQuantity = (index: number) => {
    setCartItems((prev) => {
      const newItems = [...prev];
      if (newItems[index]) {
        newItems[index] = {
          ...newItems[index],
          quantity: newItems[index].quantity + 1,
        };
      }
      return newItems;
    });
  };

  const decreaseQuantity = (index: number) => {
    setCartItems((prev) => {
      if (prev[index]?.quantity > 1) {
        const newItems = [...prev];
        newItems[index] = {
          ...newItems[index],
          quantity: newItems[index].quantity - 1,
        };
        return newItems;
      } else {
        return prev.filter((_, i) => i !== index);
      }
    });
  };

  const toggleExtra = (_name: string, groupIndex: number, valueIndex: number, itemIndex: number) => {
    setCartItems((prevItems) => {
      const newItems = [...prevItems];
      const item = newItems[itemIndex];
      if (!item) return prevItems;

      const newExtraSelections = Array.isArray(item.extraSelections) ? [...item.extraSelections] : [];
      const group = newExtraSelections[groupIndex];
      if (!group) return prevItems;

      const currentValues = [...(group.selectedValues ?? [])];
      if (valueIndex < 0) {
        newExtraSelections[groupIndex] = {
          ...group,
          selectedValues: [],
        };

        newItems[itemIndex] = {
          ...item,
          extraSelections: newExtraSelections,
        };

        return newItems;
      }

      const selectionType = String(group?.type ?? "").toLowerCase().trim();
      const isSingleSelect = selectionType === "radio" || selectionType === "dropdown";
      const isSelected = currentValues.includes(valueIndex);

      newExtraSelections[groupIndex] = {
        ...group,
        selectedValues: isSingleSelect
          ? isSelected
            ? []
            : [valueIndex]
          : isSelected
            ? currentValues.filter((v) => v !== valueIndex)
            : [...currentValues, valueIndex],
      };

      newItems[itemIndex] = {
        ...item,
        extraSelections: newExtraSelections,
      };

      return mergeCartItems(newItems);
    });
  };

  const clearCart = () => {
    setCartItems([]);
  };

  const getProductExtras = (product: any) => {
    return getProductExtrasFromGroups(product?.option_groups ?? product?.optionGroups);
  };

  return (
    <CartContext.Provider
      value={{
        cartItems,
        cartTotal,
        totalCartQuantity,
        addToCart,
        updateCartItemConfiguration,
        removeFromCart,
        increaseQuantity,
        decreaseQuantity,
        toggleExtra,
        clearCart,
        formatCurrency,
        getCartItemLineTotal,
        getProductExtras,
      }}
    >
      {children}
    </CartContext.Provider>
  );
}

export function useCart() {
  const context = useContext(CartContext);
  if (!context) {
    throw new Error("useCart must be used within CartProvider");
  }
  return context;
}
