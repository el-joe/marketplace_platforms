"use client";
import { useCallback, useEffect, useRef, useState } from "react";

/**
 * Scroll state of a CSS scroll-snap rail: which arrows are useful and a
 * "scroll one page" action that follows the reading direction (RTL scrolls the
 * other way and reports negative offsets).
 */
export function useRailScroll<T extends HTMLElement>() {
  const ref = useRef<T>(null);
  const [edges, setEdges] = useState({ canPrev: false, canNext: false });

  useEffect(() => {
    const el = ref.current;
    if (!el) return;
    const update = () => {
      const max = el.scrollWidth - el.clientWidth;
      const offset = Math.abs(el.scrollLeft);
      setEdges((current) => {
        const next = { canPrev: offset > 4, canNext: offset < max - 4 };
        return current.canPrev === next.canPrev && current.canNext === next.canNext
          ? current
          : next;
      });
    };
    el.addEventListener("scroll", update, { passive: true });
    // Fires once on observe, so no synchronous measurement is needed here.
    const observer = new ResizeObserver(update);
    observer.observe(el);
    Array.from(el.children).forEach((child) => observer.observe(child));
    return () => {
      el.removeEventListener("scroll", update);
      observer.disconnect();
    };
  }, []);

  const scrollByPage = useCallback((direction: 1 | -1) => {
    const el = ref.current;
    if (!el) return;
    const rtl = getComputedStyle(el).direction === "rtl";
    el.scrollBy({
      left: direction * (rtl ? -1 : 1) * el.clientWidth * 0.85,
      behavior: "smooth",
    });
  }, []);

  return { ref, ...edges, scrollByPage };
}
