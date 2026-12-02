"use client";

import { ChevronLeftIcon, ChevronRightIcon } from "lucide-react";

import usePagination from "./helpers/use-pagination";
import useLocale from "@/src/hooks/use-locale";

type Props = {
  totalPages: number;
};

const Pagination = ({ totalPages }: Props) => {
  const { currentPage, goToPage } = usePagination();
  const locale = useLocale();

  return (
    <nav className="flex items-center justify-center gap-2 py-6">
      <button
        type="button"
        onClick={() => goToPage(currentPage - 1)}
        disabled={currentPage === 1}
        aria-disabled={currentPage === 1}
        className={`flex size-9 items-center justify-center rounded-lg border border-border-color bg-white ${
          currentPage === 1
            ? "pointer-events-none opacity-50"
            : "hover:bg-gray-2"
        }`}
      >
        {locale === "ar" ? (
          <ChevronRightIcon className="size-4" />
        ) : (
          <ChevronLeftIcon className="size-4" />
        )}
      </button>
      {Array.from({ length: totalPages }, (_, i) => i + 1).map((page) => (
        <button
          key={page}
          type="button"
          onClick={() => goToPage(page)}
          aria-current={page === currentPage ? "page" : undefined}
          className={`flex size-9 items-center justify-center rounded-lg border text-sm font-semibold transition-colors duration-200 ${
            page === currentPage
              ? "border-brand-600 bg-brand-600 text-white"
              : "border-border-color bg-white hover:border-brand-300 hover:bg-brand-50"
          }`}
        >
          {page}
        </button>
      ))}
      <button
        type="button"
        onClick={() => goToPage(currentPage + 1)}
        disabled={currentPage === totalPages}
        aria-disabled={currentPage === totalPages}
        className={`flex size-9 items-center justify-center rounded-lg border border-border-color bg-white ${
          currentPage === totalPages
            ? "pointer-events-none opacity-50"
            : "hover:bg-gray-2"
        }`}
      >
        {locale === "ar" ? (
          <ChevronLeftIcon className="size-4" />
        ) : (
          <ChevronRightIcon className="size-4" />
        )}
      </button>
    </nav>
  );
};

export default Pagination;
