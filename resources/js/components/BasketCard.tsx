import { useEffect, useState } from "react";
import { useNavigate } from "react-router-dom";
import { ChevronDownIcon, CloseIcon, PlusIcon } from "./icons";
import { showToast } from "./Toaster";
import { getProductExtrasFromGroups } from "../data.js";

export default function BasketCard({
  product,
  onAddToCart,
  onDecreaseCartItem,
  isAddToCartEnabled = false,
  isSelected,
  selectionNumber,
  isDateExpired = false,
  hasAnyDescriptionInSection = false,
}) {
  const navigate = useNavigate();
  const [showContents, setShowContents] = useState(false);
  const [isImagePreviewOpen, setIsImagePreviewOpen] = useState(false);
  const isRentProduct = String(product?.productType ?? product?.product_type ?? "sale").toLowerCase() === "rent";
  const isAlwaysAvailable = isRentProduct && Boolean(product?.alwaysAvailable ?? product?.always_available);
  const stockQuantity = Number(product?.stockQuantity ?? product?.stock_quantity ?? 0);
  const selectedCount = Number.isFinite(Number(selectionNumber)) ? Number(selectionNumber) : 0;
  const isOutOfStock = isRentProduct && !isAlwaysAvailable && (!Number.isFinite(stockQuantity) || stockQuantity < 1);
  const isAtStockLimit = isRentProduct && !isAlwaysAvailable && stockQuantity > 0 && selectedCount >= stockQuantity;
  const isUnavailable = isOutOfStock || isAtStockLimit || isDateExpired;
  const hasContents = Array.isArray(product.contents) && product.contents.length > 0;
  const basePriceValue = Number(product?.basePrice ?? 0);
  const hasPrice = basePriceValue > 0;
  const hasConfigurableOptions = getProductExtrasFromGroups(product?.optionGroups).length > 0;
  const shouldUseConfigurationFlow = isAddToCartEnabled && hasConfigurableOptions;
  useEffect(() => {
    if (!isImagePreviewOpen) {
      return undefined;
    }

    const previousOverflow = document.body.style.overflow;
    const handleKeyDown = (event) => {
      if (event.key === "Escape") {
        setIsImagePreviewOpen(false);
      }
    };

    document.body.style.overflow = "hidden";
    window.addEventListener("keydown", handleKeyDown);

    return () => {
      document.body.style.overflow = previousOverflow;
      window.removeEventListener("keydown", handleKeyDown);
    };
  }, [isImagePreviewOpen]);

  const handleAdd = () => {
    if (isDateExpired) {
      showToast("Niet beschikbaar: datum verlopen", "error");
      return;
    }

    if (isOutOfStock) {
      showToast("Niet beschikbaar: geen verhuurvoorraad");
      return;
    }

    if (isAtStockLimit) {
      showToast(`Max voorraad bereikt (${stockQuantity})`, "error");
      return;
    }

    onAddToCart && onAddToCart(product);
  };

  const handleDecrease = () => {
    if (!onDecreaseCartItem || isUnavailable || !isSelected) {
      return;
    }

    onDecreaseCartItem(product);
  };

  const handleNavigateToProductConfig = () => {
    if (!shouldUseConfigurationFlow) {
      return;
    }

    navigate("/product-config", {
      state: { product },
    });
  };

  const selectedCardClass = "bg-card shadow-[0_10px_28px_rgba(0,0,0,0.06)]";
  const unselectedCardClass = "border-border bg-card hover:border-primary/50 hover:shadow-md";
  const showStepper = isAddToCartEnabled && isSelected && !hasConfigurableOptions;
  const selectedCardStyle = isSelected
    ? {
        borderColor: "var(--color-primary)",
        backgroundColor: "color-mix(in srgb, var(--color-primary) 8%, white)",
        boxShadow: "0 10px 28px rgba(0,0,0,0.06), 0 0 0 1px color-mix(in srgb, var(--color-primary) 20%, transparent)",
      }
    : undefined;

  return (
    <div
      className={`relative text-left p-5 overflow-hidden md:flex-shrink-0 rounded-2xl border transition-all duration-200 flex flex-col ${hasAnyDescriptionInSection ? 'min-h-[490px]' : 'min-h-[430px]'} ${
        isSelected ? selectedCardClass : unselectedCardClass
      }`}
      style={selectedCardStyle}
    >
      {isSelected && selectionNumber && (
        <div
          className="absolute top-3 right-3 rounded-full min-w-7 h-7 px-2 flex items-center justify-center z-10 shadow-sm"
          style={{
            backgroundColor: "var(--color-primary)",
            color: "var(--btn-text-color)",
          }}
        >
          <span className="text-xs font-extrabold leading-none">{selectionNumber}</span>
        </div>
      )}
      <div className={`relative border-border bg-muted/20 flex-shrink-0`}>
        <button
          type="button"
          onClick={() => setIsImagePreviewOpen(true)}
          className="relative h-44 w-full cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/70"
          aria-label={`${product.name} afbeelding vergroten`}
        >
          <img
            src={product.image}
            alt={product.name}
            className="absolute inset-0 w-full h-full object-contain"
            loading="lazy"
          />
        </button> 
      </div>
      <div className="flex flex-1 flex-col">
        <div className="flex flex-wrap gap-1.5 mb-2">
          {isRentProduct ? (
            <span
              className="inline-flex text-xs font-semibold px-2 py-1 rounded-full"
              style={{
                color: "var(--color-primary)",
                backgroundColor: "color-mix(in srgb, var(--color-primary) 10%, transparent)",
              }}
            >
              Verhuur
            </span>
          ) : null}
          {product.pickupWindow ? (
            <span
              className="inline-flex text-xs font-semibold px-2 py-1 rounded-full"
              style={{
                color: "var(--color-primary)",
                backgroundColor: "color-mix(in srgb, var(--color-primary) 10%, transparent)",
              }}
            >
              {product.pickupWindow}
            </span>
          ) : null}
        </div>
        <h3
          className={`text-[1.05rem] font-extrabold text-black leading-snug break-words ${
            shouldUseConfigurationFlow ? "cursor-pointer hover:underline" : ""
          } ${hasPrice ? "" : "min-h-[78px]"}`}
          onClick={shouldUseConfigurationFlow ? handleNavigateToProductConfig : undefined}
        >
          {product.name && product.name.length > 25 ? `${product.name.slice(0, 25)}...` : product.name} 
        </h3>
        {hasPrice ? (
          <p className="text-[1.1rem] font-extrabold text-[#0f6f45] mt-1 mb-2 break-words">
            vanaf {product.priceLabel}
          </p>
        ) : null}
        <p className="text-muted-foreground text-sm mb-3 break-words line-clamp-4">
          {product.description && product.description.length > 100  
            ? `${product.description.slice(0, 100)}...`
            : product.description}
        </p>
        {hasContents ? (
          <>
            <button
              type="button"
              onClick={() => setShowContents(!showContents)}
              className="flex items-center gap-1 text-sm font-semibold cursor-pointer hover:underline w-fit"
              style={{ color: "var(--color-primary)" }}
            >
              Inhoud
              <ChevronDownIcon className={`w-4 h-4 transition-transform duration-300 ${showContents ? "rotate-180" : ""}`} />
            </button>
            {showContents && (
              <ul className="space-y-1 mt-2">
                {product.contents.map((item, index) => (
                  <li key={index} className="flex gap-2 text-sm text-card-foreground items-start">
                    <span className="w-1.5 mt-[6px] h-1.5 rounded-full bg-primary shrink-0"></span>
                    {item}
                  </li>
                ))}
              </ul>
            )}
          </>
        ) : null}
        {product.extraOptions ? (
          <p className="text-xs text-muted-foreground mt-2">{product.extraOptions}</p>
        ) : null}
        <div className="flex-1" />
        {showStepper ? (
          <div
            className="mt-4 flex w-full items-center gap-2 rounded-2xl border-2 bg-white p-1.5 shadow-sm"
            style={{ borderColor: "var(--color-primary)" }}
          >
            <button
              type="button"
              onClick={handleDecrease}
              disabled={isUnavailable}
              className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border text-2xl font-semibold leading-none transition ${
                isUnavailable ? "bg-gray-100 text-gray-400 cursor-not-allowed" : "bg-white text-black hover:opacity-90"
              }`}
              style={
                isUnavailable
                  ? undefined
                  : {
                      borderColor: "var(--color-primary)",
                    }
              }
              aria-label="Verwijderen"
            >
              -
            </button>
            <span className="min-w-5 flex-1 select-none px-1 text-center text-base font-extrabold tabular-nums text-black">
              {selectionNumber}
            </span>
            <button
              type="button"
              onClick={() => {
                handleAdd();
                if (!isUnavailable) {
                  showToast("Aantal bijgewerkt");
                }
              }}
              disabled={isUnavailable}
              className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border text-2xl font-semibold leading-none transition ${
                isUnavailable ? "bg-gray-100 text-gray-400 cursor-not-allowed" : "hover:brightness-95"
              }`}
              style={
                isUnavailable
                  ? undefined
                  : {
                      borderColor: "var(--color-primary)",
                      backgroundColor: "var(--color-primary)",
                      color: "var(--btn-text-color)",
                    }
              }
              aria-label="Toevoegen"
            >
              +
            </button>
          </div>
        ) : (
          <button
            type="button"
            onClick={() => {
              if (shouldUseConfigurationFlow) {
                handleNavigateToProductConfig();
              } else {
                handleAdd();
                if (!isUnavailable) {
                  showToast(isSelected ? "Aantal bijgewerkt" : "Product toegevoegd aan bestelling");
                }
              }
            }}
            disabled={isUnavailable}
            className={`mt-4 w-full flex items-center justify-center gap-1.5 h-11 rounded-xl text-sm font-semibold transition ${
              isUnavailable
                ? "bg-gray-300 text-gray-600 cursor-not-allowed"
                : "hover:opacity-95"
            }`}
            style={
              isUnavailable
                ? undefined
                : {
                    backgroundColor: "var(--color-primary)",
                    color: "var(--btn-text-color)",
                  }
            }
          >
            {!isDateExpired && !hasConfigurableOptions ? <PlusIcon className="w-4 h-4" /> : null}
            {isDateExpired ? "Verlopen" : isOutOfStock ? "Niet beschikbaar" : isAtStockLimit ? "Vol" : hasConfigurableOptions && isAddToCartEnabled ? "Kies opties" : "Toevoegen"}
          </button>
        )}
      </div>
      {isImagePreviewOpen && (
        <div
          className="fixed inset-0 z-[60] bg-black/80 backdrop-blur-sm p-4 flex items-center justify-center"
          onClick={() => setIsImagePreviewOpen(false)}
          role="dialog"
          aria-modal="true"
          aria-label={`${product.name} afbeelding preview`}
        >
          <button
            type="button"
            className="absolute top-4 right-4 text-white/90 text-sm font-semibold px-3 py-1.5 rounded-full transition"
            onClick={() => setIsImagePreviewOpen(false)}
          >
            <CloseIcon className="w-4 h-4 icon-color hover:opacity-80 " />
          </button>
          <img
            src={product.image}
            alt={product.name}
            className="max-h-[90vh] max-w-[min(92vw,960px)] object-contain rounded-xl shadow-2xl"
            loading="eager"
            onClick={(event) => event.stopPropagation()}
          />
        </div>
      )}
    </div>
  );
}
