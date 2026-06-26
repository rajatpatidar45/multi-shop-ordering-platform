import { useEffect, useState } from "react";
import { ChevronDownIcon, CloseIcon, MinusIcon, PlusIcon } from "./icons";
import { showToast } from "./Toaster";

export default function BasketCard({
  product,
  onAddToCart,
  onDecreaseCartItem,
  isSelected,
  selectionNumber,
  isDateExpired = false,
}) {
  const [showContents, setShowContents] = useState(false);
  const [isImagePreviewOpen, setIsImagePreviewOpen] = useState(false);
  const isRentProduct = String(product?.productType ?? product?.product_type ?? "sale").toLowerCase() === "rent";
  const stockQuantity = Number(product?.stockQuantity ?? product?.stock_quantity ?? 0);
  const selectedCount = Number.isFinite(Number(selectionNumber)) ? Number(selectionNumber) : 0;
  const isOutOfStock = isRentProduct && (!Number.isFinite(stockQuantity) || stockQuantity < 1);
  const isAtStockLimit = isRentProduct && stockQuantity > 0 && selectedCount >= stockQuantity;
  const isUnavailable = isOutOfStock || isAtStockLimit || isDateExpired;
  const hasContents = Array.isArray(product.contents) && product.contents.length > 0;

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
    onDecreaseCartItem && onDecreaseCartItem(product);
  };

  return (
    <div
      className={`relative text-left overflow-hidden md:flex-shrink-0 rounded-xl border bg-card transition-all duration-200 flex flex-col h-full shadow-sm ${isSelected ? "border-primary ring-1 ring-primary/30" : "border-border hover:border-primary/50 hover:shadow-md"
        }`}
    >
      {isSelected && selectionNumber && (
        <div className="absolute top-3 right-3 bg-primary rounded-full min-w-7 h-7 px-2 flex items-center justify-center z-10 shadow-sm">
          <span className="text-xs font-bold">{selectionNumber}</span>
        </div>
      )}
      <div className="relative bg-muted/20 border-b border-border">
        <button
          type="button"
          onClick={() => setIsImagePreviewOpen(true)}
          className="relative h-44 w-full cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/70"
          aria-label={`${product.name} afbeelding vergroten`}
        >
          <img
            src={product.image}
            alt={product.name}
            className="absolute inset-0 w-full h-full object-contain p-4"
            loading="lazy"
          />
        </button>
      </div>
      <div className="flex flex-1 flex-col p-4">
        <div className="flex flex-wrap gap-1.5 mb-2 min-h-[24px]">
          {isRentProduct ? (
            <span className="inline-flex text-xs font-semibold text-primary bg-primary/10 px-2 py-1 rounded-full">
              Verhuur
            </span>
          ) : null}
          {product.pickupWindow ? (
            <span className="inline-flex text-xs font-semibold text-primary bg-primary/10 px-2 py-1 rounded-full">
              {product.pickupWindow}
            </span>
          ) : null}
        </div>
        <h3 className="text-base font-bold text-card-foreground leading-snug min-h-[42px] break-words">{product.name}</h3>
        <p className="text-xl font-extrabold text-secondary mt-1 mb-2 break-words">vanaf {product.priceLabel}</p>
        <p className="text-muted-foreground text-sm mb-3 break-words line-clamp-3 min-h-[60px]">{product.description}</p>
        {hasContents ? (
          <>
            <button
              type="button"
              onClick={() => setShowContents(!showContents)}
              className="flex items-center gap-1 text-sm font-semibold text-primary cursor-pointer hover:underline w-fit"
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
        {product.extraOptions ? <p className="text-xs text-muted-foreground mt-2">{product.extraOptions}</p> : null}
        <div className="flex-1" />
        {isSelected ? (
          <div className="mt-4 grid grid-cols-[44px_1fr_44px] items-center rounded-xl border border-border bg-background overflow-hidden">
            <button
              type="button"
              onClick={handleDecrease}
              className="h-11 flex items-center justify-center text-foreground hover:bg-muted transition"
              aria-label="Aantal verlagen"
            >
              <MinusIcon className="w-4 h-4" />
            </button>
            <div className="h-11 flex items-center justify-center border-x border-border text-sm font-bold">
              {selectionNumber}
            </div>
            <button
              type="button"
              onClick={() => {
                handleAdd();
                if (!isUnavailable) {
                  showToast("Aantal bijgewerkt");
                }
              }}
              disabled={isUnavailable}
              className={`h-11 flex items-center justify-center transition ${
                isUnavailable ? "text-muted-foreground bg-muted cursor-not-allowed" : "text-foreground hover:bg-muted"
              }`}
              aria-label="Aantal verhogen"
            >
              <PlusIcon className="w-4 h-4" />
            </button>
          </div>
        ) : (
          <button
            type="button"
            onClick={() => {
              handleAdd();
              if (!isUnavailable) {
                showToast("Product toegevoegd aan bestelling");
              }
            }}
            disabled={isUnavailable}
            className={`mt-4 w-full flex items-center justify-center gap-1.5 h-11 rounded-xl text-sm font-semibold transition ${isUnavailable
              ? "bg-gray-300 text-gray-600 cursor-not-allowed"
              : "bg-primary hover:opacity-90"
              }`}
          >
            {!isDateExpired ? <PlusIcon className="w-4 h-4" /> : null}
            {isDateExpired ? "Verlopen" : isOutOfStock ? "Niet beschikbaar" : isAtStockLimit ? "Vol" : "Toevoegen"}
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
