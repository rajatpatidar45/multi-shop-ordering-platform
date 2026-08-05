import { useEffect, useMemo, useState } from "react";
import { Link, useLocation, useNavigate } from "react-router-dom";
import { useCart } from "../context/CartContext";
import { formatCurrency, getProductExtrasFromGroups } from "../data";

function normalizeSelections(optionGroups, initialSelections) {
  return optionGroups.map((group, groupIndex) => {
    const selection = Array.isArray(initialSelections) ? initialSelections[groupIndex] : null;
    const selectedValues = Array.isArray(selection?.selectedValues)
      ? selection.selectedValues
          .filter((valueIndex) => Number.isInteger(valueIndex) && valueIndex >= 0)
          .sort((a, b) => a - b)
      : [];

    return {
      ...group,
      selectedValues,
    };
  });
}

function decodeHtmlEntities(str) {
  if (typeof str !== "string") return str;
  try {
    const parser = new DOMParser();
    const doc = parser.parseFromString(str, "text/html");
    return doc.documentElement.textContent ?? str;
  } catch (e) {
    return str;
  }
}
function splitSpecContent(content) {
  if (Array.isArray(content)) {
    content = content.map((c) => String(c).trim()).filter(Boolean).join("\n");
  }
  if (typeof content !== "string") return [];
  const trimmed = content.trim();
  if (!trimmed) return [];
  if (trimmed.startsWith("<") && /<li/i.test(trimmed)) {
    try {
      const parser = new DOMParser();
      const doc = parser.parseFromString(trimmed, "text/html");
      const items = Array.from(doc.querySelectorAll("li")).map((li) => li.textContent?.trim() ?? "").filter(Boolean);
      if (items.length) return items.map(decodeHtmlEntities);
    } catch (e) {
    }
  }
  if (/<br|<p/i.test(trimmed)) {
    const stripped = trimmed
      .replace(/<\/p>/gi, "\n")
      .replace(/<br\s*\/?/gi, "\n")
      .replace(/<[^>]+>/g, "");
    return stripped.split(/\r?\n/).map((s) => decodeHtmlEntities(s.trim())).filter(Boolean);
  }
  if (trimmed.includes("\n")) return trimmed.split(/\r?\n/).map((s) => decodeHtmlEntities(s.trim())).filter(Boolean);
  const commaCount = (trimmed.match(/,/g) || []).length;
  if (commaCount > 0) return trimmed.split(/,\s*/).map((s) => decodeHtmlEntities(s.trim())).filter(Boolean);
  if (trimmed.includes(";") || trimmed.includes("•")) return trimmed.split(/[;•]+/).map((s) => decodeHtmlEntities(s.trim())).filter(Boolean);
  return [decodeHtmlEntities(trimmed)];
}
function getProductSpecs(product) {
  const specs = [];
  if (product?.productType === "rent") {
  }
  if (product?.pickupWindow) {
  }
  const items = splitSpecContent(product?.contents);
  let finalItems = items;
  if (finalItems.length === 1) {
    const s = finalItems[0];
    const byNumber = s.split(/(?=\b\d+[xX]?\s)|(?=\b\d+\.)/).map((p) => p.trim()).filter(Boolean);
    if (byNumber.length > 1) {
      finalItems = byNumber;
    }
  }
  if (finalItems.length > 0) {
    specs.push({ label: "Specificaties", value: finalItems.slice(0, 20) });
  }
  return specs;
}

export default function ProductConfigurationPage() {
  const navigate = useNavigate();
  const location = useLocation();
  const { addToCart, updateCartItemConfiguration } = useCart();
  const product = location.state?.product ?? null;
  const activeCategoryId = location.state?.activeCategoryId ?? "";
  const cartItemIndex = typeof location.state?.cartItemIndex === "number" ? location.state.cartItemIndex : null;
  const initialSelections = Array.isArray(location.state?.initialSelections) ? location.state.initialSelections : [];
  const optionGroups = getProductExtrasFromGroups(product?.optionGroups);
  const hasConfigurableOptions = optionGroups.length > 0;
  const [extraSelections, setExtraSelections] = useState(() => normalizeSelections(optionGroups, initialSelections));

  useEffect(() => {
    if (!product || !hasConfigurableOptions) {
      navigate("/", { replace: true });
    }
  }, [hasConfigurableOptions, navigate, product]);

  useEffect(() => {
    setExtraSelections(normalizeSelections(optionGroups, initialSelections));
  }, [product, location.state]);

  const extrasTotal = useMemo(
    () =>
      extraSelections.reduce((sum, group) => {
        const values = Array.isArray(group?.values) ? group.values : [];
        const selectedValues = Array.isArray(group?.selectedValues) ? group.selectedValues : [];

        return (
          sum +
          selectedValues.reduce((groupSum, valueIndex) => {
            const value = values[valueIndex];
            return groupSum + Number(value?.price ?? 0);
          }, 0)
        );
      }, 0),
    [extraSelections],
  );

  const specs = useMemo(() => getProductSpecs(product), [product]);
  const specsGridColsClass = specs.length === 1 ? "sm:grid-cols-1" : "sm:grid-cols-2";
  const basePrice = Number(product?.basePrice ?? 0);
  const showBasePrice = basePrice > 0;
  const totalPerUnit = basePrice + extrasTotal;
  const showTotalPerUnit = totalPerUnit > 0;

  if (!product) {
    return null;
  }

  if (!hasConfigurableOptions) {
    return null;
  }

  const toggleSelection = (groupIndex, valueIndex) => {
    setExtraSelections((prev) =>
      prev.map((group, currentGroupIndex) => {
        if (currentGroupIndex !== groupIndex) {
          return group;
        }

        const currentValues = Array.isArray(group?.selectedValues) ? [...group.selectedValues] : [];
        const selectionType = String(group?.type ?? "").toLowerCase().trim();
        const isSingleSelect = selectionType === "radio" || selectionType === "dropdown";
        const isSelected = currentValues.includes(valueIndex);

        return {
          ...group,
          selectedValues:
            valueIndex < 0
              ? []
              : isSingleSelect
                ? isSelected
                  ? []
                  : [valueIndex]
                : isSelected
                  ? currentValues.filter((selectedValue) => selectedValue !== valueIndex)
                  : [...currentValues, valueIndex].sort((a, b) => a - b),
        };
      }),
    );
  };

  const handleAddToCart = () => {
    if (cartItemIndex !== null) {
      updateCartItemConfiguration(cartItemIndex, extraSelections);
    } else {
      addToCart(product, activeCategoryId, extraSelections);
    }
    navigate("/card-item");
  };

  const renderChoiceGroup = (group, groupIndex, type) => (
    <div key={group.id ?? `${group.name}-${groupIndex}`} className="space-y-3 rounded-[24px] border border-border bg-card p-5">
      <p className="text-sm font-semibold text-foreground">{group.name}</p>
      <div className="space-y-2">
        {group.values.map((value, valueIndex) => {
          const isChecked = extraSelections[groupIndex]?.selectedValues?.includes(valueIndex);
          const isRadio = type === "radio";

          return (
            <button
              key={`${group.id ?? groupIndex}-${value.id ?? valueIndex}`}
              type="button"
              onClick={() => toggleSelection(groupIndex, valueIndex)}
              className="flex w-full items-center gap-3 rounded-2xl border px-4 py-3 text-left transition"
              style={
                isChecked
                  ? {
                      borderColor: "var(--color-primary)",
                      backgroundColor: "color-mix(in srgb, var(--color-primary) 8%, white)",
                    }
                  : undefined
              }
            >
              <span
                className={`flex h-5 w-5 shrink-0 items-center justify-center border ${isRadio ? "rounded-full" : "rounded-md"}`}
                style={
                  isChecked
                    ? {
                        borderColor: "var(--color-primary)",
                        backgroundColor: "var(--color-primary)",
                        color: "var(--btn-text-color)",
                      }
                    : undefined
                }
              >
                {isChecked ? <span className="text-xs font-bold">✓</span> : null}
              </span>
              <span className="min-w-0 flex-1 text-sm font-medium text-foreground">{value.name}</span>
              {value.price > 0 ? (
                <span className="text-sm font-bold" style={{ color: "var(--color-primary)" }}>
                  +{formatCurrency(value.price)}
                </span>
              ) : null}
            </button>
          );
        })}
      </div>
    </div>
  );

  const renderDropdownGroup = (group, groupIndex) => {
    const selectedValueIndex = extraSelections[groupIndex]?.selectedValues?.[0] ?? -1;

    return (
      <div key={group.id ?? `${group.name}-${groupIndex}`} className="space-y-3 rounded-[24px] border border-border bg-card p-5">
        <label className="block text-sm font-semibold text-foreground" htmlFor={`product-option-${groupIndex}`}>
          {group.name}
        </label>
        <select
          id={`product-option-${groupIndex}`}
          value={selectedValueIndex >= 0 ? String(selectedValueIndex) : "-1"}
          onChange={(event) => {
            const nextValue = Number.parseInt(event.target.value, 10);
            toggleSelection(groupIndex, Number.isNaN(nextValue) ? -1 : nextValue);
          }}
          className="w-full rounded-2xl border border-input bg-background px-4 py-3 text-sm text-foreground focus:outline-none focus:ring-2 focus:ring-ring"
        >
          <option value="-1">Selecteer een optie...</option>
          {group.values.map((value, valueIndex) => (
            <option key={`${group.id ?? groupIndex}-${value.id ?? valueIndex}`} value={valueIndex}>
              {value.name}
              {value.price > 0 ? ` (+${formatCurrency(value.price)})` : ""}
            </option>
          ))}
        </select>
      </div>
    );
  };
  const renderSpecValue = (value) => {
    if (Array.isArray(value)) {
      const flat = value.flatMap((v) => splitSpecContent(v));
      return (
        <ul className="space-y-2 mt-1">
          {flat.map((v, i) => (
            <li key={i} className="flex gap-2 items-start">
              <span className="w-1.5 h-1.5 mt-[6px] rounded-full bg-primary shrink-0"></span>
              <span>{v}</span>
            </li>
          ))}
        </ul>
      );
    }

    if (typeof value === "string" && /<li|<ul/i.test(value)) {
      try {
        const parser = new DOMParser();
        const doc = parser.parseFromString(value, "text/html");
        const items = Array.from(doc.querySelectorAll("li")).map((li) => decodeHtmlEntities(li.textContent?.trim() ?? "")).filter(Boolean);
        if (items.length > 0) {
          return (
            <ul className="space-y-2 mt-1">
              {items.map((v, i) => (
                <li key={i} className="flex gap-2 items-start">
                  <span className="w-1.5 h-1.5 mt-[6px] rounded-full bg-primary shrink-0"></span>
                  <span>{v}</span>
                </li>
              ))}
            </ul>
          );
        }
      } catch (e) {
      }
    }

    return <p className="mt-1 text-sm font-medium text-foreground">{value}</p>;
  };

  return (
    <main className="min-h-screen bg-background">
      <div className="border-b border-border bg-white/90 backdrop-blur">
        <div className="container mx-auto flex items-center justify-between px-6 py-4">
          <Link to="/" className="text-sm font-semibold text-muted-foreground transition hover:text-foreground">
            Terug
          </Link>
          <p className="text-sm font-bold text-foreground">Product configureren</p>
          <Link to="/card-item" className="text-sm font-semibold text-muted-foreground transition hover:text-foreground">
            Winkelwagen
          </Link>
        </div>
      </div>

      <div className="container mx-auto max-w-6xl px-6 py-8">
        <div className="grid gap-6 lg:grid-cols-[1.05fr_0.95fr]">
          <section className="overflow-hidden rounded-[32px] border border-border bg-white shadow-sm">
            <div className="aspect-[4/3] bg-[linear-gradient(135deg,#f7f7f7_0%,#ececec_100%)] p-8">
              <img
                src={product.image}
                alt={product.name}
                className="h-full w-full rounded-[24px] object-contain"
              />
            </div>

            <div className="border-t border-border p-6">
              <div className="flex flex-wrap gap-2">
                {product?.productType === "rent" ? (
                  <span
                    className="inline-flex rounded-full px-3 py-1 text-xs font-semibold"
                    style={{
                      color: "var(--color-primary)",
                      backgroundColor: "color-mix(in srgb, var(--color-primary) 12%, white)",
                    }}
                  >
                    Verhuur
                  </span>
                ) : null}
                {product?.pickupWindow ? (
                  <span className="inline-flex rounded-full bg-muted px-3 py-1 text-xs font-semibold text-muted-foreground">
                    {product.pickupWindow}
                  </span>
                ) : null}
              </div>

              <h1 className="mt-4 text-3xl font-extrabold text-foreground">{product.name}</h1>
              {product.description ? <p className="mt-3 max-w-2xl text-sm leading-6 text-muted-foreground">{product.description}</p> : null}

              <div className={`mt-6 grid gap-2 ${specsGridColsClass}`}>
                {specs.map((spec, index) => (
                  <div key={`${spec.label}-${index}`} className="rounded-2xl border border-border bg-card px-4 py-3">
                    <p className="text-[11px] font-semibold uppercase tracking-[0.2em] text-muted-foreground">{spec.label}</p>
                    {renderSpecValue(spec.value)}
                  </div>
                ))}
              </div>
            </div>
          </section>

          <aside className="rounded-[32px] border border-border bg-white p-6 shadow-sm">
            {showBasePrice ? (
              <div className="rounded-[24px] border border-border bg-card p-5">
                <p className="text-xs font-semibold uppercase tracking-[0.2em] text-muted-foreground">Vanaf prijs</p>
                <p className="mt-2 text-3xl font-extrabold" style={{ color: "var(--color-primary)" }}>
                  {formatCurrency(basePrice)}
                </p>
                <p className="mt-2 text-sm text-muted-foreground">
                  Kies hieronder de gewenste uitvoering en extra opties.
                </p>
              </div>
            ) : null}

            <div className={`${showBasePrice ? "mt-5" : ""} space-y-4`}>
              {optionGroups.map((group, groupIndex) => {
                switch (group.type) {
                  case "radio":
                    return renderChoiceGroup(group, groupIndex, "radio");
                  case "dropdown":
                    return renderDropdownGroup(group, groupIndex);
                  case "checkbox":
                  default:
                    return renderChoiceGroup(group, groupIndex, "checkbox");
                }
              })}
            </div>

            <div className="mt-6 rounded-[24px] border border-border bg-card p-5">
              {showTotalPerUnit ? (
                <>
                  <p className="text-xs font-semibold uppercase tracking-[0.2em] text-muted-foreground">Totaal per stuk</p>
                  <p className="mt-2 text-3xl font-extrabold" style={{ color: "var(--color-primary)" }}>
                    {formatCurrency(totalPerUnit)}
                  </p>
                </>
              ) : null}
              <button
                type="button"
                onClick={handleAddToCart}
                className={`${showTotalPerUnit ? "mt-5" : ""} w-full rounded-2xl px-5 py-4 text-sm font-semibold transition hover:opacity-95`}
                style={{
                  backgroundColor: "var(--color-primary)",
                  color: "var(--btn-text-color)",
                }}
              >
                {cartItemIndex !== null ? "Wijzig bestelling" : "Toevoegen aan bestelling"}
              </button>
            </div>
          </aside>
        </div>
      </div>
    </main>
  );
}
