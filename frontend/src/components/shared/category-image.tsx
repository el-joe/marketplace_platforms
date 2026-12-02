import Image from "next/image";
import { getImageURL } from "@/src/helpers/get-image-url";
import { cn } from "@/src/lib/utils";

type Props = {
  /** Raw `image_url` from the API (absolute, storage-relative or empty). */
  src: string | null | undefined;
  /** Category name: used as alt text and for the initial-letter placeholder. */
  name: string;
  /** Rendered width hint for next/image, e.g. "96px" or "(min-width: 1024px) 16vw, 33vw". */
  sizes: string;
  /** Frame shape/size classes (the frame is always 1:1). */
  className?: string;
  shape?: "rounded" | "circle";
  priority?: boolean;
};

/**
 * The one way the storefront draws a category image.
 *
 * Spec (matches the admin upload hint): square 1:1 frame, ≥ 600×600 px source,
 * PNG/WebP on a transparent or white background. The image is always
 * `object-contain` with a small inset on a neutral background, so a non-square
 * upload is letter-boxed instead of cropped, and a missing image falls back to
 * the category's initial instead of a "No image" picture.
 */
export default function CategoryImage({
  src,
  name,
  sizes,
  className,
  shape = "rounded",
  priority,
}: Props) {
  const url = src ? getImageURL(src) : null;
  const hasImage = !!url && !url.startsWith("/images/no-image");

  return (
    <span
      className={cn(
        "relative flex aspect-square shrink-0 items-center justify-center overflow-hidden border border-gray-200 bg-gray-50",
        shape === "circle" ? "rounded-full" : "rounded-lg",
        className,
      )}
    >
      {hasImage ? (
        <Image
          src={url}
          alt={name}
          fill
          sizes={sizes}
          priority={priority}
          className={cn(
            "object-contain",
            shape === "circle" ? "p-[14%]" : "p-[8%]",
          )}
        />
      ) : (
        <span
          aria-hidden
          className="select-none text-xl font-bold uppercase text-gray-400 md:text-2xl"
        >
          {name.trim().charAt(0)}
        </span>
      )}
    </span>
  );
}
