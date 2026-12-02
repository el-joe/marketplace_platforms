import type { ReactNode } from "react";
import { ArrowLeft } from "lucide-react";
import { Link } from "@/i18n/navigation";
import { cn } from "@/src/lib/utils";

type Props = {
  title: ReactNode;
  subtitle?: ReactNode;
  /** Filters / buttons rendered at the end of the header (stack under the title on mobile). */
  actions?: ReactNode;
  /** Optional back link rendered above the title. */
  backHref?: string;
  backLabel?: ReactNode;
  className?: string;
};

/**
 * Shared page header for every account page: title (H1 22/30), optional
 * subtitle and end-aligned actions. Presentation only.
 */
export default function AccountPageHeader({
  title,
  subtitle,
  actions,
  backHref,
  backLabel,
  className,
}: Props) {
  return (
    <div className={cn("mb-5 flex flex-col gap-3", className)}>
      {backHref && (
        <Link
          href={backHref}
          className="inline-flex w-fit items-center gap-1.5 text-sm font-semibold text-brand-700 hover:text-brand-800"
        >
          <ArrowLeft className="size-4 rtl:rotate-180" aria-hidden="true" />
          {backLabel}
        </Link>
      )}
      <div className="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
        <div className="min-w-0">
          <h1 className="text-xl font-bold leading-[30px] text-primary md:text-[22px]">
            {title}
          </h1>
          {subtitle && <p className="mt-1 text-sm text-gray">{subtitle}</p>}
        </div>
        {actions && (
          <div className="flex w-full flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center md:w-auto md:justify-end">
            {actions}
          </div>
        )}
      </div>
    </div>
  );
}
