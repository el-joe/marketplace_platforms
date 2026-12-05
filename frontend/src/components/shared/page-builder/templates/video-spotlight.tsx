import Image from "next/image";
import { flag, sectionHeading, slotOf } from "../helpers/template-data";
import { pickLocalized } from "../helpers/pick-localized";
import { videoSource } from "../helpers/video-source";
import { PbLink } from "../primitives/pb-link";
import { SectionShell } from "../primitives/section-shell";
import { VideoPlayer } from "../primitives/video-player";
import type { TemplateProps } from "./types";

/**
 * `video_spotlight`: 16:9 video with its poster, a play disc and a title / CTA
 * caption at the bottom start. Phones: title only.
 */
export default function VideoSpotlight({ section, locale, t }: TemplateProps) {
  const block = slotOf(section, "video");
  const config = block?.config ?? {};
  const source = videoSource(config.video_url);
  const poster = pickLocalized({ en: config.poster_url, ar: config.poster_url_ar }, locale);
  if (!block || (!source && !poster)) return null;

  const heading = sectionHeading(section, locale, t, block);
  const title = heading.title;
  const subtitle =
    pickLocalized({ en: config.subtitle_en, ar: config.subtitle_ar }, locale) ||
    heading.subtitle;
  const ctaLabel = pickLocalized({ en: config.cta_label_en, ar: config.cta_label_ar }, locale);
  const ctaHref = config.cta_url || null;

  const posterLayer = (
    <>
      {poster && (
        <Image
          src={poster}
          alt={title}
          fill
          sizes="(min-width: 1800px) 1768px, calc(100vw - 32px)"
          className="object-contain"
        />
      )}
      <span aria-hidden className="absolute inset-0 bg-brand-950/38" />
    </>
  );

  const caption = (title || subtitle || (ctaLabel && ctaHref)) && (
    <div className="pointer-events-none absolute inset-x-4 bottom-[18px] flex flex-col items-start gap-2 text-start md:inset-x-12 md:bottom-12 md:gap-3 xl:bottom-[66px]">
      {title && (
        <h2 className="line-clamp-2 max-w-[560px] text-lg/[26px] font-bold md:text-4xl md:leading-[1.1] md:font-extrabold xl:text-[44px] md:rtl:leading-[1.3]">
          {title}
        </h2>
      )}
      {subtitle && (
        <p className="hidden max-w-[560px] text-base/6 font-semibold md:block">{subtitle}</p>
      )}
      {ctaLabel && ctaHref && (
        <PbLink
          href={ctaHref}
          className="pointer-events-auto hidden rounded-full bg-white px-6 py-3 text-base/6 font-semibold text-brand-800 transition hover:bg-brand-50 md:inline-block"
        >
          {ctaLabel}
        </PbLink>
      )}
    </div>
  );

  return (
    <SectionShell section={section} locale={locale}>
      <div className="relative aspect-video overflow-hidden rounded-[16px] bg-brand-950 text-white">
        {source ? (
          <VideoPlayer
            source={source}
            title={title || t("playVideo")}
            playLabel={t("playVideo")}
            autoplay={flag(config.autoplay, false) && flag(config.muted, true)}
            poster={posterLayer}
            caption={caption}
          />
        ) : (
          <>
            {posterLayer}
            {caption}
          </>
        )}
      </div>
    </SectionShell>
  );
}
