import React, { useEffect, useMemo, useRef, useState } from "react";
import PickupCalendar from "./PickupCalendar";

type PickupDatePickerProps = {
  value: string;
  selectedDate: Date | null;
  onChange: (value: string) => void;
  isDateSelectable: (date: Date) => boolean;
  rangeHint: string;
  todayDate: Date;
  initialMonthDate: Date;
};

type CalendarCell = {
  date: Date;
  isCurrentMonth: boolean;
};

const WEEKDAY_LABELS = ["ma", "di", "wo", "do", "vr", "za", "zo"];

function buildCalendarCells(monthDate: Date) {
  const year = monthDate.getFullYear();
  const month = monthDate.getMonth();
  const firstOfMonth = new Date(year, month, 1);
  const mondayStartIndex = (firstOfMonth.getDay() + 6) % 7;
  const daysInMonth = new Date(year, month + 1, 0).getDate();
  const totalCells = Math.ceil((mondayStartIndex + daysInMonth) / 7) * 7;
  const firstCellDate = new Date(year, month, 1 - mondayStartIndex);

  return Array.from({ length: totalCells }, (_, index) => {
    const date = new Date(firstCellDate.getFullYear(), firstCellDate.getMonth(), firstCellDate.getDate() + index);
    return {
      date,
      isCurrentMonth: date.getMonth() === month,
    };
  });
}

function toYmd(date: Date) {
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, "0");
  const day = String(date.getDate()).padStart(2, "0");
  return `${year}-${month}-${day}`;
}

const PickupDatePicker = ({
  value,
  selectedDate,
  onChange,
  isDateSelectable,
  rangeHint,
  todayDate,
  initialMonthDate,
}: PickupDatePickerProps) => {
  const [isOpen, setIsOpen] = useState(false);
  const [placement, setPlacement] = useState<"top" | "bottom">("bottom");
  const [calendarMonth, setCalendarMonth] = useState(() => {
    const startDate = selectedDate ?? initialMonthDate;
    return new Date(startDate.getFullYear(), startDate.getMonth(), 1);
  });
  const containerRef = useRef<HTMLDivElement | null>(null);

  useEffect(() => {
    if (!selectedDate) {
      return;
    }

    setCalendarMonth(new Date(selectedDate.getFullYear(), selectedDate.getMonth(), 1));
  }, [selectedDate]);

  useEffect(() => {
    if (!isOpen) {
      return;
    }

    const handleDocumentClick = (event: MouseEvent) => {
      if (containerRef.current && !containerRef.current.contains(event.target as Node)) {
        setIsOpen(false);
      }
    };

    document.addEventListener("mousedown", handleDocumentClick);
    return () => {
      document.removeEventListener("mousedown", handleDocumentClick);
    };
  }, [isOpen]);

  const calendarCells = useMemo(() => buildCalendarCells(calendarMonth), [calendarMonth]);

  const calendarRows = useMemo(() => {
    const rows: CalendarCell[][] = [];
    for (let index = 0; index < calendarCells.length; index += 7) {
      rows.push(calendarCells.slice(index, index + 7));
    }
    return rows;
  }, [calendarCells]);

  const monthLabel = useMemo(
    () =>
      calendarMonth.toLocaleDateString("nl-BE", {
        month: "long",
        year: "numeric",
      }),
    [calendarMonth],
  );

  const buttonLabel = useMemo(() => {
    if (!selectedDate) {
      return "Kies een datum";
    }

    return selectedDate.toLocaleDateString("nl-BE", {
      weekday: "long",
      day: "numeric",
      month: "long",
      year: "numeric",
    });
  }, [selectedDate]);

  const toggleCalendar = () => {
    if (isOpen) {
      setIsOpen(false);
      return;
    }

    const containerRect = containerRef.current?.getBoundingClientRect();
    if (!containerRect) {
      setPlacement("bottom");
      setIsOpen(true);
      return;
    }

    const estimatedPopupHeight = 380;
    const spaceBelow = window.innerHeight - containerRect.bottom;
    const spaceAbove = containerRect.top;
    const shouldOpenTop = spaceBelow < estimatedPopupHeight && spaceAbove > spaceBelow;

    setPlacement(shouldOpenTop ? "top" : "bottom");
    setIsOpen(true);
  };

  const handleDateSelect = (date: Date) => {
    if (!isDateSelectable(date)) {
      return;
    }

    onChange(toYmd(date));
    setCalendarMonth(new Date(date.getFullYear(), date.getMonth(), 1));
    setIsOpen(false);
  };

  return (
    <div>
      <label className="block text-sm font-semibold text-foreground mb-1" htmlFor="order-pickup-date">
        Gewenste ophaaldatum
      </label>
      <div className="relative" ref={containerRef}>
        <button
          type="button"
          className={`w-full px-3 py-2 rounded-xl border border-input bg-background text-left flex items-center gap-2 focus:outline-none focus:ring-2 focus:ring-ring transition ${
            selectedDate ? "text-foreground" : "text-muted-foreground"
          }`}
          aria-haspopup="dialog"
          aria-expanded={isOpen}
          aria-controls="order-pickup-calendar"
          data-state={isOpen ? "open" : "closed"}
          onClick={toggleCalendar}
        >
          {buttonLabel}
        </button>
        <input
          id="order-pickup-date"
          value={value}
          onChange={(event) => onChange(event.target.value)}
          required
          tabIndex={-1}
          className="sr-only"
        />

        {isOpen && (
          <PickupCalendar
            monthLabel={monthLabel}
            calendarRows={calendarRows}
            weekdayLabels={WEEKDAY_LABELS}
            selectedDate={selectedDate}
            todayDate={todayDate}
            isDateSelectable={isDateSelectable}
            onDateSelect={handleDateSelect}
            onPrevMonth={() => setCalendarMonth((prev) => new Date(prev.getFullYear(), prev.getMonth() - 1, 1))}
            onNextMonth={() => setCalendarMonth((prev) => new Date(prev.getFullYear(), prev.getMonth() + 1, 1))}
            rangeHint={rangeHint}
            placement={placement}
          />
        )}
      </div>
    </div>
  );
};

export default PickupDatePicker;

