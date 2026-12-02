"use client";
import type { ReactNode } from "react";
import { Play } from "lucide-react";
import { useVideoPlayer } from "../helpers/use-video-player";
import type { VideoSource } from "../helpers/video-source";

type Props = {
  source: VideoSource;
  title: string;
  playLabel: string;
  /** Muted background playback from the start (direct video files only). */
  autoplay?: boolean;
  /** Server-rendered poster and caption; both make way for the player on play. */
  poster: ReactNode;
  caption?: ReactNode;
};

/** Poster with a play disc; the video (or the embedded player) is only loaded once it is played. */
export function VideoPlayer({ source, title, playLabel, autoplay, poster, caption }: Props) {
  const background = !!autoplay && source.kind === "file";
  const { playing, play } = useVideoPlayer(false);

  if (playing) {
    return source.kind === "embed" ? (
      <iframe
        src={source.src}
        title={title}
        allow="autoplay; encrypted-media; picture-in-picture; fullscreen"
        allowFullScreen
        className="absolute inset-0 size-full border-0"
      />
    ) : (
      <video
        src={source.src}
        controls
        autoPlay
        playsInline
        className="absolute inset-0 size-full bg-black object-contain"
      />
    );
  }

  return (
    <>
      {background && (
        <video
          src={source.src}
          autoPlay
          muted
          loop
          playsInline
          aria-hidden
          className="absolute inset-0 size-full object-cover"
        />
      )}
      {poster}
      <button
        type="button"
        aria-label={playLabel}
        onClick={play}
        className="group absolute inset-0 flex cursor-pointer items-center justify-center"
      >
        <span className="flex size-14 items-center justify-center rounded-full bg-white text-brand-700 shadow-e2 transition group-hover:scale-105 md:size-24">
          <Play className="size-5 translate-x-px fill-current md:size-9 md:translate-x-0.5" aria-hidden />
        </span>
      </button>
      {caption}
    </>
  );
}
