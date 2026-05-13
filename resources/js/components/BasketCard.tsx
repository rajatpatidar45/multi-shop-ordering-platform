import { useEffect, useState } from "react";
import { ChevronDownIcon, CloseIcon, PlusIcon } from "./icons";
import { showToast } from "./Toaster";

export default function BasketCard({
  product,
  onAddToCart,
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

  return (
    <div
      className={`relative text-left overflow-hidden md:flex-shrink-0 rounded-xl border-2 p-5 transition-all duration-200 border-primary-40 flex flex-col h-full  ${isSelected ? "border-primary bg-primary/5 shadow-sm" : "border-border bg-card hover:border-primary/40"
        }`}
    >
      {isSelected && selectionNumber && (
        <div className="absolute top-3 right-3 bg-primary rounded-full w-6 h-6 flex items-center justify-center z-10">
          <span className="text-xs font-bold">{selectionNumber}</span>
        </div>
      )}
      <div className="relative rounded-lg overflow-hidden mb-3">
        <button
          type="button"
          onClick={() => setIsImagePreviewOpen(true)}
          className="relative h-36 w-full cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/70"
          aria-label={`${product.name} afbeelding vergroten`}
        >
          <img
            src={product.image}
            alt={product.name}
            className="absolute inset-0 w-full h-full object-contain rounded-lg"
            loading="lazy"
          />
        </button>
      </div>
      <h3 className="text-lg font-bold text-card-foreground mb-0.5 break-words">{product.name}</h3>
      <p className="text-xl font-extrabold text-secondary mb-2 break-words">vanaf {product.priceLabel}</p>
      {isRentProduct ? (
        <span className="inline-block text-xs font-semibold text-primary bg-primary/10 px-2 py-0.5 rounded-full mb-2">
          {/* Verhuur product{stockQuantity > 0 ? ` - Stock: ${stockQuantity}` : ""} */}
          Verhuur product
        </span>
      ) : null}
      {product.pickupWindow ? (
        <span className="inline-block text-xs font-semibold text-primary bg-primary/10 px-2 py-0.5 rounded-full mb-2">
          {product.pickupWindow}
        </span>
      ) : null}
      <p className="text-muted-foreground text-sm mb-3 break-words">{product.description}</p>
      {product.contents && product.contents.length > 0 && (
        <>
          <button
            type="button"
            onClick={() => setShowContents(!showContents)}
            className="flex items-center gap-1 text-sm font-semibold text-primary cursor-pointer hover:underline"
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
      )}
      <p className="text-xs text-muted-foreground mt-2">{product.extraOptions}</p>
      <div className="flex-1" />
      <button
        type="button"
        onClick={() => {
          handleAdd();
          if (!isUnavailable) {
            showToast("Mand toegevoegd aan bestelling");
          }
        }}
        disabled={isUnavailable}
        className={`mt-3 w-full flex items-center justify-center gap-1.5 py-2 rounded-xl text-sm font-semibold transition ${isUnavailable
          ? "bg-gray-300 text-gray-600 cursor-not-allowed"
          : "bg-primary hover:opacity-90"
          }`}
      >
        {!isDateExpired ? <PlusIcon className="w-4 h-4" /> : null}
        {isDateExpired ? "Verlopen" : isOutOfStock ? "Niet beschikbaar" : isAtStockLimit ? "Vol" : "Toevoegen"}
      </button>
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
