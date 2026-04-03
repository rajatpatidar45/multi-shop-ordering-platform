import React, { useEffect, useRef, useState } from "react";

type PickupTimeSelectProps = {
  value: string;
  options: string[];
  onChange: (value: string) => void;
};

function ChevronDownIcon({ className = "w-4 h-4" }) {
  return (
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
      className={className}
    >
      <path d="m6 9 6 6 6-6" />
    </svg>
  );
}

const PickupTimeSelect = ({ value, options, onChange }: PickupTimeSelectProps) => {
  const [isOpen, setIsOpen] = useState(false);
  const containerRef = useRef<HTMLDivElement | null>(null);

  useEffect(() => {
    if (!isOpen) {
      return;
    }

    const handleDocumentClick = (event: MouseEvent) => {
      if (containerRef.current && !containerRef.current.contains(event.target as Node)) {
        setIsOpen(false);
      }
    };

    const handleEscape = (event: KeyboardEvent) => {
      if (event.key === "Escape") {
        setIsOpen(false);
      }
    };

    document.addEventListener("mousedown", handleDocumentClick);
    document.addEventListener("keydown", handleEscape);
    return () => {
      document.removeEventListener("mousedown", handleDocumentClick);
      document.removeEventListener("keydown", handleEscape);
    };
  }, [isOpen]);

  const handleSelect = (nextValue: string) => {
    onChange(nextValue);
    setIsOpen(false);
  };

  return (
    <div>
      <label className="block text-sm font-semibold text-foreground mb-1" htmlFor="order-pickup-time">
        Gewenst afhaaltijdstip
      </label>
      <div className="relative" ref={containerRef}>
        <button
          type="button"
          role="combobox"
          aria-controls="order-pickup-time-options"
          aria-expanded={isOpen}
          aria-autocomplete="none"
          data-state={isOpen ? "open" : "closed"}
          onClick={() => setIsOpen((prev) => !prev)}
          className="flex h-10 items-center justify-between rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 [&>span]:line-clamp-1 w-full"
        >
          <span className={value ? "text-foreground" : "text-muted-foreground"}>{value || "Kies een tijdstip"}</span>
          <ChevronDownIcon className="h-4 w-4 opacity-50" />
        </button>

        <select
          id="order-pickup-time"
          value={value}
          onChange={(event) => onChange(event.target.value)}
          tabIndex={-1}
          aria-hidden="true"
          className="sr-only"
          required
        >
          <option value="">Kies een tijdstip</option>
          {options.map((timeOption) => (
            <option key={timeOption} value={timeOption}>
              {timeOption}
            </option>
          ))}
        </select>

        {isOpen && (
          <div
            id="order-pickup-time-options"
            role="listbox"
            className="absolute z-[1000] mt-2 w-full overflow-hidden rounded-md bg-white border bg-popover text-popover-foreground shadow-md"
          >
            <div className="max-h-64 overflow-y-auto p-1">
              {options.map((timeOption) => {
                const isSelected = value === timeOption;
                return (
                  <button
                    key={timeOption}
                    type="button"
                    role="option"
                    aria-selected={isSelected}
                    onClick={() => handleSelect(timeOption)}
                    className={`relative flex w-full cursor-default select-none items-center rounded-sm px-2 py-1.5 text-sm text-left outline-none transition ${
                      isSelected
                        ? "bg-accent text-accent-foreground"
                        : "text-popover-foreground hover:bg-accent hover:text-accent-foreground"
                    }`}
                  >
                    {timeOption}
                  </button>
                );
              })}
            </div>
          </div>
        )}
      </div>
    </div>
  );
};

export default PickupTimeSelect;
