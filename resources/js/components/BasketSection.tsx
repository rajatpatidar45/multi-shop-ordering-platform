import BasketCard from "./BasketCard";

function startOfLocalDay(date) {
  return new Date(date.getFullYear(), date.getMonth(), date.getDate());
}

function parseBackendDate(value) {
  if (!value) {
    return null;
  }

  if (value instanceof Date && !Number.isNaN(value.getTime())) {
    return startOfLocalDay(value);
  }

  const rawValue = String(value).trim();
  if (!rawValue) {
    return null;
  }

  const ymdMatch = rawValue.match(/^(\d{4})-(\d{2})-(\d{2})$/);
  if (ymdMatch) {
    const [, yearText, monthText, dayText] = ymdMatch;
    const year = Number.parseInt(yearText, 10);
    const month = Number.parseInt(monthText, 10);
    const day = Number.parseInt(dayText, 10);
    if (year && month && day) {
      return new Date(year, month - 1, day);
    }
  }

  const parsedDate = new Date(rawValue);
  if (Number.isNaN(parsedDate.getTime())) {
    return null;
  }

  return startOfLocalDay(parsedDate);
}

function isProductDateExpired(product, today) {
  const isRentProduct = String(product?.productType ?? product?.product_type ?? "sale").toLowerCase() === "rent";
  const expiryDateValue = isRentProduct
    ? product?.rentEndDate ?? product?.pickupEndDate ?? product?.rentStartDate ?? product?.pickupStartDate
    : product?.pickupEndDate ?? product?.pickupStartDate;
  const expiryDate = parseBackendDate(expiryDateValue);

  if (!expiryDate) {
    return false;
  }

  return expiryDate < today;
}

export default function BasketSection({
  section,
  onAddToCart,
  onDecreaseCartItem,
  isAddToCartEnabled = false,
  selectedProducts = [],
  totalSections = 0,
}) {
  const getProductKey = (product) => String(product?.selectionKey ?? product?.selection_key ?? product?.id ?? product?.name ?? "");
  const getItemQuantity = (item) => {
    const rawQuantity = Number.parseInt(String(item?.quantity ?? 1), 10);
    return Number.isFinite(rawQuantity) && rawQuantity > 0 ? rawQuantity : 1;
  };
  const today = startOfLocalDay(new Date());

  const productCount = section.products.length;
  const isSectionExpired =
    productCount > 0 && section.products.every((product) => isProductDateExpired(product, today));
  const hasAnyDescription = section.products.some(product => product.description);

  const desktopColumnsClass =
    productCount === 1
      ? "grid-cols-1"
      : totalSections === 1
        ? "grid-cols-1 sm:grid-cols-2 lg:grid-cols-3"
        : totalSections === 3
          ? "grid-cols-1"
          : totalSections >= 3
            ? "grid-cols-1 sm:grid-cols-2"
            : section.forceThreeColumns || productCount > 2
              ? "grid-cols-1 sm:grid-cols-2 lg:grid-cols-2"
              : "grid-cols-1 sm:grid-cols-2 lg:grid-cols-2";
  const gridClass = `grid gap-3 items-stretch ${desktopColumnsClass}`;

  return (
    <fieldset
      aria-disabled={isSectionExpired}
      className={`rounded-xl p-4 border-[3px] border-[#eeb717] flex flex-col w-full ${
        productCount === 3 ? "" : "h-full"
      } ${isSectionExpired ? "border-border bg-muted/10" : ""}`}
    >
      <legend className="px-2 text-xs font-semibold w-fit text-muted-foreground uppercase tracking-wider">
        {section.title}
      </legend>
      {/* {isSectionExpired ? (
        <p className="mb-3 text-xs font-semibold text-red-600">Niet beschikbaar: datum is verlopen.</p>
      ) : null} */}
      <div className={`flex-1 ${productCount === 1 ? "flex justify-center" : ""}`}>
        <div
          className={`${gridClass} ${productCount === 3 ? "" : "h-full"} ${
            productCount === 1 ? "w-full max-w-md" : ""
          }`}
        >
          {section.products.map((product) => {
            const productKey = getProductKey(product);
            const selectionNumber = selectedProducts.reduce((sum, selectedProduct) => {
              if (getProductKey(selectedProduct) !== productKey) {
                return sum;
              }

              return sum + getItemQuantity(selectedProduct);
            }, 0);
            const isSelected = selectionNumber > 0;
            const isDateExpired = isSectionExpired || isProductDateExpired(product, today);

            return (
              <div
                        key={productKey}
                        className="w-full flex flex-col"
                      >
                <BasketCard
                  product={product}
                  onAddToCart={onAddToCart}
                  onDecreaseCartItem={onDecreaseCartItem}
                  isAddToCartEnabled={isAddToCartEnabled}
                  isSelected={isSelected}
                  selectionNumber={isSelected ? selectionNumber : null}
                  isDateExpired={isDateExpired}
                  hasAnyDescriptionInSection={hasAnyDescription}
                />
              </div>
            );
          })}
        </div>
      </div>
    </fieldset>
  );
}
