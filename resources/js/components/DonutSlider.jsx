import { ChevronLeftIcon, ChevronRightIcon } from "./icons";

const DONUT_SLIDES = [
  {
    src: "https://aawfnaktmrgbtjcgupam.supabase.co/storage/v1/object/public/donut-themes/8a74ef01-ffe4-466a-bbaf-ef0e4d982cc1/1773781791650.jpeg?t=1773781791650",
    alt: "Pasen 1",
  },
  {
    src: "https://aawfnaktmrgbtjcgupam.supabase.co/storage/v1/object/public/donut-themes/8a74ef01-ffe4-466a-bbaf-ef0e4d982cc1/1773781795944.jpeg?t=1773781795944",
    alt: "Pasen 2",
  },
];

export default function DonutSlider({ currentSlide, onPrev, onNext, isMobile }) {
  return (
    <div
      className={
        isMobile
          ? "lg:hidden mb-4 animate-in fade-in slide-in-from-top-2 duration-300"
          : "hidden lg:block absolute right-full mr-6 top-0 w-64 animate-in fade-in slide-in-from-left-4 duration-300"
      }
    >
      <div className="rounded-xl overflow-hidden border border-border sticky top-4 shadow-lg relative group">
        <div className={isMobile ? "aspect-video relative overflow-hidden" : "aspect-square relative overflow-hidden"}>
          {DONUT_SLIDES.map((slide, index) => (
            <img
              key={slide.src}
              src={slide.src}
              alt={slide.alt}
              className={`absolute inset-0 w-full h-full object-cover transition-opacity duration-500 ${
                index === currentSlide ? "opacity-100" : "opacity-0"
              }`}
              loading="lazy"
            />
          ))}
        </div>
        <button
          type="button"
          onClick={onPrev}
          className="absolute left-1.5 top-1/2 -translate-y-1/2 bg-background/70 hover:bg-background/90 rounded-full p-1 opacity-0 group-hover:opacity-100 transition"
          aria-label="Vorige slide"
        >
          <ChevronLeftIcon className="w-4 h-4 text-foreground" />
        </button>
        <button
          type="button"
          onClick={onNext}
          className="absolute right-1.5 top-1/2 -translate-y-1/2 bg-background/70 hover:bg-background/90 rounded-full p-1 opacity-0 group-hover:opacity-100 transition"
          aria-label="Volgende slide"
        >
          <ChevronRightIcon className="w-4 h-4 text-foreground" />
        </button>
        <div className="absolute bottom-2 left-1/2 -translate-x-1/2 flex gap-1">
          {DONUT_SLIDES.map((slide, index) => (
            <span
              key={`${slide.src}-dot`}
              className={`w-1.5 h-1.5 rounded-full transition ${
                index === currentSlide ? "bg-primary" : "bg-background/60"
              }`}
            />
          ))}
        </div>
      </div>
    </div>
  );
}
