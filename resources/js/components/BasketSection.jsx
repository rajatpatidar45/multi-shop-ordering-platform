import BasketCard from "./BasketCard";

export default function BasketSection({ section, onAddToCart, selectedProducts = [] }) {
  const gridClass =
    section.forceThreeColumns
      ? "grid gap-3 items-stretch sm:grid-cols-1 lg:grid-cols-3"
      : section.products.length > 2
      ? "grid gap-3 items-stretch sm:grid-cols-1 lg:grid-cols-3"
      : "grid gap-3 items-stretch sm:grid-cols-1 lg:grid-cols-2";

  return (
    <fieldset className={`rounded-xl p-4 md:flex-shrink-0 border-[3px] border-[#eeb717] ${section.widthClass}`}>
      <legend className="px-2 text-xs font-semibold text-muted-foreground uppercase tracking-wider">
        {section.title}
      </legend>
      <div className={gridClass}>
        {section.products.map((product, index) => {
          const isSelected = selectedProducts.some((p) => p.name === product.name);
          const selectionNumber = isSelected ? 1 : null;
          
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
