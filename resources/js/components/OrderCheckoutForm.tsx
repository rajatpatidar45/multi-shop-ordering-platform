import React from "react";
import PickupDatePicker from "./PickupDatePicker";
import PickupTimeSelect from "./PickupTimeSelect";

type OrderFormData = {
  name: string;
  email: string;
  phone: string;
  pickupDate: string;
  pickupTime: string;
  note: string;
};

type OrderCheckoutFormProps = {
  orderFormData: OrderFormData;
  onFieldChange: (field: keyof OrderFormData, value: string) => void;
  onSubmit: (event: React.FormEvent<HTMLFormElement>) => void;
  selectedPickupDate: Date | null;
  minimumPickupDate: Date;
  todayDate: Date;
  isPickupDateSelectable: (date: Date) => boolean;
  pickupRangeHint: string;
  pickupTimeOptions: string[];
  cartTotal: number;
  formatCurrency: (amount: number) => string;
};

const OrderCheckoutForm = ({
  orderFormData,
  onFieldChange,
  onSubmit,
  selectedPickupDate,
  minimumPickupDate,
  todayDate,
  isPickupDateSelectable,
  pickupRangeHint,
  pickupTimeOptions,
  cartTotal,
  formatCurrency,
}: OrderCheckoutFormProps) => {
  return (
    <form className="space-y-4" onSubmit={onSubmit}>
      <div>
        <label className="block text-sm font-semibold text-foreground mb-1" htmlFor="order-name">
          Naam
        </label>
        <input
          id="order-name"
          type="text"
          placeholder="Volledige naam"
          value={orderFormData.name}
          onChange={(event) => onFieldChange("name", event.target.value)}
          className="w-full px-3 py-2 rounded-lg border border-input bg-background text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
          required
        />
      </div>

      <div>
        <label className="block text-sm font-semibold text-foreground mb-1" htmlFor="order-email">
          E-mailadres
        </label>
        <input
          id="order-email"
          type="email"
          placeholder="jouw@email.be"
          value={orderFormData.email}
          onChange={(event) => onFieldChange("email", event.target.value)}
          className="w-full px-3 py-2 rounded-lg border border-input bg-background text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
          required
        />
      </div>

      <div>
        <label className="block text-sm font-semibold text-foreground mb-1" htmlFor="order-phone">
          Telefoonnummer
        </label>
        <input
          id="order-phone"
          type="tel"
          placeholder="+32 ..."
          value={orderFormData.phone}
          onChange={(event) => onFieldChange("phone", event.target.value)}
          className="w-full px-3 py-2 rounded-lg border border-input bg-background text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
          required
        />
      </div>

      <PickupDatePicker
        value={orderFormData.pickupDate}
        selectedDate={selectedPickupDate}
        onChange={(value) => onFieldChange("pickupDate", value)}
        isDateSelectable={isPickupDateSelectable}
        rangeHint={pickupRangeHint}
        todayDate={todayDate}
        initialMonthDate={minimumPickupDate}
      />

      <PickupTimeSelect
        value={orderFormData.pickupTime}
        options={pickupTimeOptions}
        onChange={(value) => onFieldChange("pickupTime", value)}
      />

      <div>
        <label className="block text-sm font-semibold text-foreground mb-1" htmlFor="order-note">
          Opmerking <span className="text-muted-foreground font-normal">(optioneel)</span>
        </label>
        <textarea
          id="order-note"
          placeholder="Bijv. 'Graag een kaartje met Gelukkige Verjaardag'"
          rows={2}
          value={orderFormData.note}
          onChange={(event) => onFieldChange("note", event.target.value)}
          className="w-full px-3 py-2 rounded-lg border border-input bg-background text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring resize-none"
        />
      </div>

      <p className="text-xs text-muted-foreground text-center">Bestellingen zijn niet annuleerbaar na betaling.</p>

      <button
        type="submit"
        className="w-full bg-primary hover:bg-accent text-primary-foreground font-bold py-3 rounded-lg transition disabled:opacity-60 flex items-center justify-center gap-2"
      >
        Afrekenen - {formatCurrency(cartTotal)}
      </button>
    </form>
  );
};

export default OrderCheckoutForm;

