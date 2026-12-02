export type VideoSource =
  | { kind: "file"; src: string }
  | { kind: "embed"; src: string };

/** A direct video file, or the embeddable player URL of a YouTube / Vimeo link. */
export function videoSource(url: string | null | undefined): VideoSource | null {
  const value = (url ?? "").trim();
  if (!/^https?:\/\//i.test(value)) return null;
  const youtube = value.match(
    /(?:youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/)|youtu\.be\/)([\w-]{6,})/i,
  );
  if (youtube) {
    return {
      kind: "embed",
      src: `https://www.youtube-nocookie.com/embed/${youtube[1]}?autoplay=1&rel=0`,
    };
  }
  const vimeo = value.match(/vimeo\.com\/(?:video\/)?(\d+)/i);
  if (vimeo) {
    return { kind: "embed", src: `https://player.vimeo.com/video/${vimeo[1]}?autoplay=1` };
  }
  return { kind: "file", src: value };
}
