import React from "react";

type CalendarCell = {
  date: Date;
  isCurrentMonth: boolean;
};

type PickupCalendarProps = {
  monthLabel: string;
  calendarRows: CalendarCell[][];
  weekdayLabels: string[];
  selectedDate: Date | null;
  todayDate: Date;
  isDateSelectable: (date: Date) => boolean;
  onDateSelect: (date: Date) => void;
  onPrevMonth: () => void;
  onNextMonth: () => void;
  rangeHint: string;
  placement: "top" | "bottom";
};

function ChevronLeftIcon({ className = "w-4 h-4" }) {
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
      <path d="m15 18-6-6 6-6" />
    </svg>
  );
}

function ChevronRightIcon({ className = "w-4 h-4" }) {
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
      <path d="m9 18 6-6-6-6" />
    </svg>
  );
}

function startOfLocalDay(date: Date) {
  return new Date(date.getFullYear(), date.getMonth(), date.getDate());
}

function isSameDay(a: Date, b: Date) {
  return (
    a.getFullYear() === b.getFullYear() &&
    a.getMonth() === b.getMonth() &&
    a.getDate() === b.getDate()
  );
}

function toYmd(date: Date) {
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, "0");
  const day = String(date.getDate()).padStart(2, "0");
  return `${year}-${month}-${day}`;
}

const PickupCalendar = ({
  monthLabel,
  calendarRows,
  weekdayLabels,
  selectedDate,
  todayDate,
  isDateSelectable,
  onDateSelect,
  onPrevMonth,
  onNextMonth,
  rangeHint,
  placement,
}: PickupCalendarProps) => {
  return (
    <div
      id="order-pickup-calendar"
      role="dialog"
      className={`absolute left-0 z-[1000] rounded-md border bg-popover text-popover-foreground shadow-md outline-none p-0 min-w-[280px] sm:min-w-[280px] max-w-[calc(100vw-3rem)] bg-white ${
        placement === "top" ? "bottom-full mb-2" : "top-full mt-2"
      }`}
    >
      <div className="rdp p-3 pointer-events-auto">
        <div className="flex flex-col space-y-4">
          <div className="space-y-4">
            <div className="flex justify-center pt-1 relative items-center">
              <div className="text-sm font-medium capitalize">{monthLabel}</div>
              <div className="space-x-1 flex items-center">
                <button
                  type="button"
                  aria-label="Vorige maand"
                  className="inline-flex items-center justify-center rounded-md text-sm border border-input hover:bg-accent hover:text-accent-foreground h-7 w-7 bg-transparent p-0 opacity-80 hover:opacity-100 absolute left-1"
                  onClick={onPrevMonth}
                >
                  <ChevronLeftIcon />
                </button>
                <button
                  type="button"
                  aria-label="Volgende maand"
                  className="inline-flex items-center justify-center rounded-md text-sm border border-input hover:bg-accent hover:text-accent-foreground h-7 w-7 bg-transparent p-0 opacity-80 hover:opacity-100 absolute right-1"
                  onClick={onNextMonth}
                >
                  <ChevronRightIcon />
                </button>
              </div>
            </div>

            <table className="w-full border-collapse space-y-1" role="grid">
              <thead>
                <tr className="flex">
                  {weekdayLabels.map((weekday) => (
                    <th
                      key={weekday}
                      scope="col"
                      className="text-muted-foreground rounded-md w-9 font-normal text-[0.8rem]"
                    >
                      {weekday}
                    </th>
                  ))}
                </tr>
              </thead>
              <tbody>
                {calendarRows.map((week, rowIndex) => (
                  <tr key={`week-${rowIndex}`} className="flex w-full mt-2">
                    {week.map((cell) => {
                      const day = startOfLocalDay(cell.date);
                      const isDisabled = !isDateSelectable(day);
                      const isSelected = selectedDate ? isSameDay(day, selectedDate) : false;
                      const isToday = isSameDay(day, todayDate);

                      return (
                        <td key={toYmd(cell.date)} className="h-9 w-9 text-center text-sm p-0 relative" role="presentation">
                          <button
                            type="button"
                            onClick={() => onDateSelect(cell.date)}
                            disabled={isDisabled}
                            aria-disabled={isDisabled}
                            className={`inline-flex items-center justify-center rounded-md text-sm h-9 w-9 p-0 font-normal transition ${
                              cell.isCurrentMonth ? "text-foreground" : "text-muted-foreground opacity-50"
                            } ${
                              isSelected
                                ? "bg-accent text-accent-foreground"
                                : isToday
                                ? "bg-accent text-accent-foreground"
                                : isDisabled
                                ? "text-muted-foreground opacity-40 cursor-not-allowed hover:bg-transparent hover:text-muted-foreground"
                                : "hover:bg-accent hover:text-accent-foreground"
                            }`}
                          >
                            {cell.date.getDate()}
                          </button>
                        </td>
                      );
                    })}
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      </div>
      <p className="text-xs text-muted-foreground px-3 pb-3">{rangeHint}</p>
    </div>
  );
};

export default PickupCalendar;
