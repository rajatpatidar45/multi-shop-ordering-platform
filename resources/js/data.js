

export const DONUT_THEMES = ["Pasen", "Surprise"];
export const DONUT_PRICE = 1.59;




export function clamp(value, min, max) {
  return Math.min(max, Math.max(min, value));
}

export function formatCurrency(amount) {
  return new Intl.NumberFormat("nl-BE", {
    style: "currency",
    currency: "EUR",
  }).format(amount);
}

export function parsePriceToNumber(priceText) {
  const numericText = String(priceText ?? "").match(/\d+(?:[.,]\d+)?/)?.[0] ?? "0";
  const parsed = Number.parseFloat(numericText.replace(",", "."));
  return Number.isNaN(parsed) ? 0 : parsed;
}

export function getProductExtrasFromGroups(optionGroups) {
  const groups = Array.isArray(optionGroups) ? optionGroups : [];
  return groups
    .map((group) => {
      const values = Array.isArray(group?.values)
        ? group.values
            .map((value) => ({
              id: value?.id,
              rawId: value?.raw_id ?? value?.rawId ?? value?.id,
              name: value?.name,
              price: parsePriceToNumber(value?.price),
              sortOrder: value?.sort_order,
            }))
            .filter((value) => String(value?.name ?? "").trim() !== "")
        : [];

      const name = String(group?.name ?? "").trim();
      const type = String(group?.type ?? "").trim().toLowerCase();
      const hasMeaningfulValues = values.length > 0;
      const isTextGroup = type === "text";

      if (!name || !type || (!isTextGroup && !hasMeaningfulValues)) {
        return null;
      }

      return {
        id: group?.id,
        rawId: group?.raw_id ?? group?.rawId ?? group?.id,
        name,
        type,
        sortOrder: group?.sort_order,
        values,
      };
    })
    .filter(Boolean);
}

export function getSelectedProductOptionSelections(item) {
  if (!item || typeof item !== "object") {
    return [];
  }

  const selectedExtraIndices = Array.isArray(item.selectedExtraIndices) ? item.selectedExtraIndices : [];
  if (selectedExtraIndices.length > 0) {
    return selectedExtraIndices
      .filter(
        (selection) =>
          selection &&
          typeof selection === "object" &&
          Number.isInteger(selection.groupIndex) &&
          Number.isInteger(selection.valueIndex) &&
          selection.valueIndex >= 0,
      )
      .map((selection) => ({
        groupIndex: selection.groupIndex,
        valueIndex: selection.valueIndex,
      }));
  }

  const extraSelections = Array.isArray(item.extraSelections) ? item.extraSelections : [];
  if (extraSelections.length === 0) {
    return [];
  }

  const selections = [];
  extraSelections.forEach((groupSelection, groupIndex) => {
    const selectedValues = Array.isArray(groupSelection?.selectedValues) ? groupSelection.selectedValues : [];
    selectedValues.forEach((valueIndex) => {
      if (Number.isInteger(valueIndex) && valueIndex >= 0) {
        selections.push({
          groupIndex,
          valueIndex,
        });
      }
    });
  });

  return selections;
}
