import Image, { getImageProps } from "next/image";

type Props = {
  desktop: string;
  /** Mobile artwork (<768px); empty → the desktop image on every device. */
  mobile?: string;
  alt: string;
  sizes: string;
  /** Above-the-fold hero: fetched eagerly with high priority. */
  priority?: boolean;
  className?: string;
};

/**
 * Cover image that fills its (relative, sized) parent. With a mobile variant it
 * is art-directed through `<picture>`, so only the artwork of the current
 * breakpoint is downloaded.
 */
export function ArtImage({ desktop, mobile, alt, sizes, priority, className }: Props) {
  if (!mobile || mobile === desktop) {
    return (
      <Image
        src={desktop}
        alt={alt}
        fill
        sizes={sizes}
        preload={priority}
        fetchPriority={priority ? "high" : undefined}
        className={className}
      />
    );
  }

  const common = { alt, fill: true, sizes } as const;
  const {
    props: { srcSet: desktopSrcSet },
  } = getImageProps({ ...common, src: desktop });
  const {
    props: { srcSet: mobileSrcSet, ...rest },
  } = getImageProps({ ...common, src: mobile });

  return (
    <picture>
      <source media="(min-width: 768px)" srcSet={desktopSrcSet} sizes={sizes} />
      <source media="(max-width: 767px)" srcSet={mobileSrcSet} sizes={sizes} />
      <img
        {...rest}
        alt={alt}
        loading={priority ? "eager" : "lazy"}
        fetchPriority={priority ? "high" : undefined}
        className={className}
      />
    </picture>
  );
}
