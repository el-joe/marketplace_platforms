import type { ReactNode } from "react";
import Image from "next/image";
import { cn } from "@/src/lib/utils";

type Props = {
  title: ReactNode;
  message?: ReactNode;
  /** Optional illustration (kept from the original page). */
  image?: string;
  imageAlt?: string;
  /** Existing action of the page, if it had one. */
  action?: ReactNode;
  className?: string;
};

/** Shared empty state: illustration, title, one line of help, optional action. */
export default function AccountEmptyState({
  title,
  message,
  image,
  imageAlt = "",
  action,
  className,
}: Props) {
  return (
    <div
      className={cn(
        "flex flex-col items-center rounded-[14px] border border-gray-borders bg-white px-6 py-10 text-center md:py-14",
        className,
      )}
    >
      {image && (
        <Image
          src={image}
          alt={imageAlt}
          width={220}
          height={160}
          className="h-auto w-44 md:w-56"
        />
      )}
      <h2 className="mt-4 text-lg font-bold text-primary">{title}</h2>
      {message && (
        <p className="mt-1 max-w-md text-sm text-gray">{message}</p>
      )}
      {action && <div className="mt-5">{action}</div>}
    </div>
  );
}
