import { useState } from "react";
import { ChevronDownIcon, PlusIcon } from "./icons";
import { showToast } from "./Toaster";

export default function BasketCard({ product, onAddToCart, isSelected, selectionNumber }) {
  const [showContents, setShowContents] = useState(false);
  
  const handleAdd = () => {
    onAddToCart && onAddToCart(product);
  };
  
  return (
    <div className={`relative text-left h-full rounded-xl border-2 p-5 transition-all duration-200 border-primary-40 flex flex-col ${isSelected ? "border-primary bg-primary/5 shadow-sm" : "border-border bg-card hover:border-primary/40"}`}>
      {isSelected && selectionNumber && (
        <div className="absolute top-3 right-3 bg-primary rounded-full w-6 h-6 flex items-center justify-center z-10">
          <span className="text-xs font-bold">{selectionNumber}</span>
        </div>
      )}
      <div className="relative rounded-lg overflow-hidden mb-3 group">
        <div className="relative h-36">
          <img
            src={product.image}
            alt={`${product.name} 1`}
            className="absolute inset-0 w-full h-full object-cover transition-opacity duration-500 opacity-100"
            loading="lazy"
          />
        </div>
      </div>
      <h3 className="text-lg font-bold text-card-foreground mb-0.5">{product.name}</h3>
      <p className="text-xl font-extrabold text-secondary mb-2">vanaf {product.priceLabel}</p>
      {product.pickupWindow ? (
        <span className="inline-block text-xs font-semibold text-primary bg-primary/10 px-2 py-0.5 rounded-full mb-2">
          {product.pickupWindow}
        </span>
      ) : null}
      <p className="text-muted-foreground text-sm mb-3">{product.description}</p>
      <div 
        onClick={() => setShowContents(!showContents)}
        className="flex items-center gap-1 text-sm font-semibold text-primary cursor-pointer hover:underline"
      >
        Inhoud
        <ChevronDownIcon className={`w-4 h-4 transition-transform duration-300 ${showContents ? "rotate-180" : ""}`} />
      </div>
      {showContents && product.contents && (
        <ul className="space-y-1 mt-2">
          {product.contents.map((item, index) => (
            <li key={index} className="flex gap-2 text-sm text-card-foreground">
              <span className="w-1.5 mt-[6px] h-1.5 rounded-full bg-primary shrink-0"></span>
              {item}
            </li>
          ))}
        </ul>
      )}
      <p className="text-xs text-muted-foreground mt-2">{product.extraOptions}</p>
      <div className="flex-1" />
      <button
        type="button"
        onClick={ () => {
          handleAdd();
          showToast("Mand toegevoegd aan bestelling");
        }}
        className="mt-3 w-full flex items-center justify-center gap-1.5 bg-primary  py-2 rounded-xl text-sm font-semibold hover:opacity-90 transition"
      >
        <PlusIcon className="w-4 h-4" />
        Toevoegen
      </button>
    </div>
  );
}
