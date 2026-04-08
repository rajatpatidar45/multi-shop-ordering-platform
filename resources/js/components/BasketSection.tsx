import BasketCard from "./BasketCard";

export default function BasketSection({ section, onAddToCart, selectedProducts = [] }) {
  const productCount = section.products.length;
  const desktopColumnsClass =
    productCount === 1
      ? "lg:grid-cols-1"
      : productCount === 2
      ? "lg:grid-cols-2"
      : section.forceThreeColumns || productCount > 2
      ? "lg:grid-cols-3"
      : "lg:grid-cols-2";
  const gridClass = `grid gap-3 items-stretch grid-cols-1 ${desktopColumnsClass}`;

  return (
    <fieldset className={`rounded-xl p-4 md:flex-shrink-0 border-[3px] border-[#eeb717] ${section.widthClass}`}>
      <legend className="px-2 text-xs font-semibold text-muted-foreground uppercase tracking-wider">
        {section.title}
      </legend>
      <div className={gridClass}>
        {section.products.map((product, index) => {
          const matchingItems = selectedProducts.filter((p) => p.name === product.name);
          const isSelected = matchingItems.length > 0;
          const selectionNumber = isSelected ? matchingItems.length : null;
          
          return (
            <div key={product.name}>
              <BasketCard
                product={product}
                onAddToCart={onAddToCart}
                isSelected={isSelected}
                selectionNumber={isSelected ? selectionNumber : null}
              />
            </div>
          );
        })}
      </div>
    </fieldset>
  );
}
