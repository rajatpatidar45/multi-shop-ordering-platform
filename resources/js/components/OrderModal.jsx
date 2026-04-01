import { useMemo } from "react";

const ShoppingBagIcon = () => (
  <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" className="w-5 h-5 text-primary">
    <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path>
    <path d="M3 6h18"></path>
    <path d="M16 10a4 4 0 0 1-8 0"></path>
  </svg>
);

const TrashIcon = () => (
  <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" className="w-4 h-4">
    <path d="M3 6h18"></path>
    <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"></path>
    <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"></path>
    <line x1="10" x2="10" y1="11" y2="17"></line>
    <line x1="14" x2="14" y1="11" y2="17"></line>
  </svg>
);

export default function OrderModal({
  isOpen,
  onClose,
  product,
  selectedExtras,
  onToggleExtra,
  heading = "Uw bestelling (1 mand)",
}) {
  const totalPrice = useMemo(() => {
    let total = product.basePrice || parseFloat(product.priceLabel.match(/\d+\.\d+/)?.[0] || 0);
    selectedExtras.forEach((index) => {
      if (product.extras && product.extras[index]) {
        total += product.extras[index].price;
      }
    });
    return total.toFixed(2);
  }, [selectedExtras, product]);

  if (!isOpen) return null;

  return (
    <div className="fixed inset-0 bg-black/50 z-50 flex items-end md:items-center justify-center">
      <div className="bg-background w-full md:max-w-md rounded-t-2xl md:rounded-2xl p-6 max-h-[90vh] overflow-y-auto">
        <div className="flex items-center justify-between mb-6">
          <div className="flex items-center gap-2">
            <ShoppingBagIcon />
            <h3 className="text-base font-bold text-foreground">{heading}</h3>
          </div>
          <button
            onClick={onClose}
            className="text-muted-foreground hover:text-foreground"
          >
            ✕
          </button>
        </div>

        <div className="space-y-3 mb-4">
          <div className="bg-card border border-border rounded-xl p-3">
            <div className="flex items-start justify-between gap-2">
              <div className="min-w-0">
                <p className="font-semibold text-foreground text-sm">{product.name}</p>
              </div>
              <div className="flex items-center gap-2 shrink-0">
                <span className="font-bold text-secondary text-sm">
                  €{product.basePrice || parseFloat(product.priceLabel.match(/\d+\.\d+/)?.[0] || 0).toFixed(2)}
                </span>
                <button
                  type="button"
                  onClick={onClose}
                  className="text-muted-foreground hover:text-destructive transition"
                >
                  <TrashIcon />
                </button>
              </div>
            </div>

            {product.extras && product.extras.length > 0 && (
              <div className="mt-2 space-y-1">
                {product.extras.map((extra, index) => (
                  <label key={index} className="flex items-center gap-2.5 rounded-lg border p-2 cursor-pointer text-xs transition border-border hover:border-primary/30">
                    <input
                      type="checkbox"
                      checked={selectedExtras.has(index)}
                      onChange={() => onToggleExtra(index)}
                      className="w-4 h-4 rounded border-primary accent-primary"
                    />
                    <span className="flex-1">{extra.name}</span>
                    <span className="font-bold text-secondary">+€{extra.price.toFixed(2)}</span>
                  </label>
                ))}
              </div>
            )}
          </div>
        </div>

        <div className="border-t border-border pt-3 flex justify-between">
          <span className="font-bold text-foreground">Totaal</span>
          <span className="font-extrabold text-secondary text-lg">€{totalPrice}</span>
        </div>

        <button
          type="button"
          className="mt-4 w-full bg-primary text-primary-foreground py-2 rounded-lg text-sm font-semibold hover:opacity-90 transition"
        >
          Confirm Order
        </button>
      </div>
    </div>
  );
}
