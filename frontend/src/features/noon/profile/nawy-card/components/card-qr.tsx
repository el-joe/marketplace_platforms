"use client";

import Image from "next/image";
import { RefreshCw } from "lucide-react";
import { useCardToken } from "../helpers/use-card-token";

type Props = {
  alt: string;
  unavailableText: string;
  refreshLabel: string;
};

/** The member QR on the Nawy card (signed, refreshed every 60 s). 84 px on a white 6 px tile, per board 05. */
export default function CardQr({ alt, unavailableText, refreshLabel }: Props) {
  const { token, failed, refresh } = useCardToken();

  return (
    <div className="flex flex-col items-center gap-1">
      <div
        className="size-24 rounded-[10px] bg-white p-1.5 grid place-items-center"
        data-testid="nawy-card-qr"
      >
        {token ? (
          <Image
            src={token.qr_svg}
            alt={alt}
            width={84}
            height={84}
            unoptimized
            className="size-21"
          />
        ) : (
          <span className="text-[10px] text-gray text-center leading-tight">
            {failed ? unavailableText : "…"}
          </span>
        )}
      </div>
      <button
        type="button"
        onClick={refresh}
        className="flex items-center gap-1 text-[10px] text-white/80 cursor-pointer"
        aria-label={refreshLabel}
      >
        <RefreshCw className="size-3" />
        {refreshLabel}
      </button>
    </div>
  );
}
