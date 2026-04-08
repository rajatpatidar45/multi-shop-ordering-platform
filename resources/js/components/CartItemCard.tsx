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
  const optionGroups = getProductExtras(item);
  const selectedExtraIndices = Array.isArray(item.selectedExtraIndices) ? item.selectedExtraIndices : [];
  const lineTotal = getCartItemLineTotal(item);

  const isValueSelected = (groupIndex, valueIndex) => {
    return selectedExtraIndices.some(selection => 
      typeof selection === 'object' && 
      selection.groupIndex === groupIndex && 
      selection.valueIndex === valueIndex
    );
  };

  const renderCheckboxGroup = (group, groupIndex) => (
    <div key={group.id} className="space-y-1">
      <p className="font-medium text-foreground text-xs mb-1">{group.name}</p>
      {group.values.map((value, valueIndex) => {
        const isChecked = isValueSelected(groupIndex, valueIndex);
        return (
          <label
            key={`${item.name}-${group.id}-${value.id}`}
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
              onClick={() => onToggleExtra(item.name, groupIndex, valueIndex)}
              className="peer h-4 w-4 shrink-0 rounded border border-primary ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 data-[state=checked]:bg-primary data-[state=checked]:border-primary data-[state=checked]:text-primary-foreground"
            >
              {isChecked && (
                <span className="flex h-4 w-4 items-center bg-primary rounded justify-center text-current pointer-events-none">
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
                    className="h-3 w-3 text-black"
                  >
                    <path d="M20 6 9 17l-5-5" />
                  </svg>
                </span>
              )}
            </button>
            <span className="flex-1">{value.name}</span>
            <span className="font-bold text-secondary">
              +{formatCurrency(value.price)}
            </span>
          </label>
        );
      })}
    </div>
  );

  const renderRadioGroup = (group, groupIndex) => (
    <div key={group.id} className="space-y-1">
      <p className="font-medium text-foreground text-xs mb-1">{group.name}</p>
      {group.values.map((value, valueIndex) => {
        const isChecked = isValueSelected(groupIndex, valueIndex);
        return (
          <label
            key={`${item.name}-${group.id}-${value.id}`}
            className={`flex items-center gap-2.5 rounded-xl border p-2 cursor-pointer text-xs transition ${
              isChecked
                ? "border-primary bg-primary/5 shadow-sm"
                : "border-border hover:border-primary/30"
            }`}
          >
            <button
              type="button"
              role="radio"
              aria-checked={isChecked}
              onClick={() => onToggleExtra(item.name, groupIndex, valueIndex)}
              className="peer h-4 w-4 shrink-0 rounded-full border border-primary ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 data-[state=checked]:bg-primary data-[state=checked]:border-primary data-[state=checked]:text-primary-foreground"
            >
              {isChecked && (
                <span className="flex h-4 w-4 items-center bg-primary rounded-full justify-center text-current pointer-events-none">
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
                    className="h-3 w-3 text-black"
                  >
                    <path d="M20 6 9 17l-5-5" />
                  </svg>
                </span>
              )}
            </button>
            <span className="flex-1">{value.name}</span>
            <span className="font-bold text-secondary">
              +{formatCurrency(value.price)}
            </span>
          </label>
        );
      })}
    </div>
  );

  const renderDropdownGroup = (group, groupIndex) => {
    const selectedValue = group.values.find((value, valueIndex) => isValueSelected(groupIndex, valueIndex));
    const [isOpen, setIsOpen] = React.useState(false);
    
    return (
      <div key={group.id} className="space-y-1">
        <p className="font-medium text-foreground text-xs mb-1">{group.name}</p>
        <div className="relative">
          <button
            type="button"
            role="combobox"
            aria-controls={`${group.id}-options`}
            aria-expanded={isOpen}
            aria-autocomplete="none"
            data-state={isOpen ? "open" : "closed"}
            onClick={() => setIsOpen(!isOpen)}
            className="flex h-10 items-center justify-between rounded-xl border border-input bg-background px-3 py-2 text-sm ring-offset-background focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 w-full"
          >
            <span className={selectedValue ? "text-foreground" : "text-muted-foreground"}>
              {selectedValue ? `${selectedValue.name} (+${formatCurrency(selectedValue.price)})` : "Selecteer een optie..."}
            </span>
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" className="h-4 w-4 opacity-50">
              <path d="m6 9 6 6 6-6"></path>
            </svg>
          </button>
          
          {isOpen && (
            <div id={`${group.id}-options`} className="absolute z-10 w-full mt-1 rounded-xl border border-input bg-white shadow-lg">
              {group.values.map((value) => (
                <button
                  key={value.id}
                  type="button"
                  onClick={() => {
                    const valueIndex = group.values.findIndex(v => v.id === value.id);
                    if (valueIndex >= 0) {
                      onToggleExtra(item.name, groupIndex, valueIndex);
                    }
                    setIsOpen(false);
                  }}
                  className="w-full px-3 py-2 text-left text-sm hover:bg-accent focus:bg-accent first:rounded-t-xl last:rounded-b-xl"
                >
                  {value.name} (+{formatCurrency(value.price)})
                </button>
              ))}
            </div>
          )}
        </div>
      </div>
    );
  };

  const renderTextGroup = (group, groupIndex) => {
    const selectedValue = group.values.find((value, valueIndex) => isValueSelected(groupIndex, valueIndex));
    
    return (
      <div key={group.id} className="space-y-1">
        <p className="font-medium text-foreground text-xs mb-1">{group.name}</p>
        <input
          type="text"
          placeholder={group.values[0]?.name || ""}
          value={selectedValue?.name || ""}
          onChange={(e) => {
            // For text input, we'll treat it as selecting the first option with the entered text
            onToggleExtra(item.name, groupIndex, 0);
          }}
          className="w-full rounded-lg border border-border bg-background px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary"
        />
        {group.values[0] && (
          <p className="text-xs text-muted-foreground">
            +{formatCurrency(group.values[0].price)}
          </p>
        )}
      </div>
    );
  };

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
      {optionGroups.length > 0 && (
        <div className="mt-3 space-y-3">
          {optionGroups.map((group, groupIndex) => {
            switch (group.type) {
              case 'checkbox':
                return renderCheckboxGroup(group, groupIndex);
              case 'radio':
                return renderRadioGroup(group, groupIndex);
              case 'dropdown':
                return renderDropdownGroup(group, groupIndex);
              case 'text':
                return renderTextGroup(group, groupIndex);
              default:
                return renderCheckboxGroup(group, groupIndex);
            }
          })}
        </div>
      )}
    </div>
  );
}
