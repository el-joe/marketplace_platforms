import type { ComponentProps, ReactNode } from "react";
import { cn } from "@/src/lib/utils";

type Props = Omit<ComponentProps<"section">, "title"> & {
  title?: ReactNode;
  /** Rendered at the end of the card header row (e.g. an outline button). */
  action?: ReactNode;
  /** Use "none" when the children manage their own padding (tables, lists). */
  padding?: "default" | "none";
};

/** Account surface: white, radius 14, one hairline border, no shadow. */
export default function AccountCard({
  title,
  action,
  padding = "default",
  className,
  children,
  ...props
}: Props) {
  return (
    <section
      className={cn(
        "rounded-[14px] border border-gray-borders bg-white",
        padding === "default" && "p-4 md:p-5",
        className,
      )}
      {...props}
    >
      {(title || action) && (
        <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
          {title && (
            <h2 className="text-base font-semibold text-primary">{title}</h2>
          )}
          {action}
        </div>
      )}
      {children}
    </section>
  );
}
