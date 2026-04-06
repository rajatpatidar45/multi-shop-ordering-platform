import React from "react";

const TrashIcon = () => (
  <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" className="w-4 h-4">
    <path d="M3 6h18"></path>
    <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"></path>
    <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"></path>
    <line x1="10" x2="10" y1="11" y2="17"></line>
    <line x1="14" x2="14" y1="11" y2="17"></line>
  </svg>
);

export default function CartItemCard({ 
  item, 
  onRemove, 
  onToggleExtra, 
  formatCurrency,
  getCartItemLineTotal,
  getProductExtras 
}) {
  const itemExtras = getProductExtras(item);
  const selectedExtraIndices = Array.isArray(item.selectedExtraIndices) ? item.selectedExtraIndices : [];
  const lineTotal = getCartItemLineTotal(item);

  return (
    <div className="bg-card border border-border rounded-xl p-3">
      <div className="flex items-start justify-between gap-2">
        <div className="min-w-0 flex-1">
          <p className="font-semibold text-foreground text-sm">{item.name}</p>
        </div>

        <div className="flex items-center gap-2 shrink-0">
          <span className="font-bold text-secondary text-sm">{formatCurrency(lineTotal)}</span>
          <button
            type="button"
            onClick={() => onRemove(item.name)}
            className="text-muted-foreground hover:text-destructive transition"
            aria-label="Verwijder product"
          >
            <TrashIcon />
          </button>
        </div>
      </div>

      {/* Extra Options */}
      {itemExtras.length > 0 && (
        <div className="mt-2 space-y-1">
          {itemExtras.map((extra, index) => {
            const isChecked = selectedExtraIndices.includes(index);
            return (
              <label
                key={`${item.name}-${extra.name}`}
                className={`flex items-center gap-2.5 rounded-xl border p-2 cursor-pointer text-xs transition ${
                  isChecked
                    ? "border-primary bg-primary/5 shadow-sm"
                    : "border-border hover:border-primary/30"
                }`}
              >
                <button
                  type="button"
                  role="checkbox"
                  aria-checked={isChecked}
                  onClick={() => onToggleExtra(item.name, index)}
                  className="peer h-4 w-4 shrink-0 rounded-full border border-primary ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 data-[state=checked]:bg-primary data-[state=checked]:border-primary data-[state=checked]:text-primary-foreground"
                >
                  {isChecked && (
                    <span className="flex items-center bg-primary rounded-full justify-center text-current pointer-events-none">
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
                        className="h-4 w-4 text-black"
                      >
                        <path d="M20 6 9 17l-5-5" />
                      </svg>
                    </span>
                  )}
                </button>
                <span className="flex-1">{extra.name}</span>
                <span className="font-bold text-secondary">
                  +{formatCurrency(extra.price)}
                </span>
              </label>
            );
          })}
        </div>
      )}
    </div>
  );
}
