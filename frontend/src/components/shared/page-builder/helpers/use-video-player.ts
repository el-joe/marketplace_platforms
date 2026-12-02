"use client";
import { useCallback, useState } from "react";

/** Click-to-play state of the video spotlight (the poster is shown until the visitor presses play). */
export function useVideoPlayer(autoStart: boolean) {
  const [playing, setPlaying] = useState(autoStart);
  const play = useCallback(() => setPlaying(true), []);
  return { playing, play };
}
