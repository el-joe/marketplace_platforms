import type { ReactNode } from "react";
import { Link } from "@/i18n/navigation";
import { storefrontHref } from "../helpers/storefront-href";

type Props = {
  href: string | null | undefined;
  className?: string;
  children: ReactNode;
  "aria-label"?: string;
};

/** Internal path → i18n Link, absolute URL → new-tab anchor, no link → plain span. */
export function PbLink({ href, className, children, ...rest }: Props) {
  const target = storefrontHref(href);
  if (!target) {
    return (
      <span className={className} {...rest}>
        {children}
      </span>
    );
  }
  if (target.external) {
    return (
      <a
        href={target.href}
        target="_blank"
        rel="noopener noreferrer"
        className={className}
        {...rest}
      >
        {children}
      </a>
    );
  }
  return (
    <Link href={target.href} className={className} {...rest}>
      {children}
    </Link>
  );
}
