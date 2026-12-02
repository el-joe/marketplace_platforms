"use client";
import { CameraIcon, ImageIcon } from "lucide-react";
import { useRef } from "react";
import { Button } from "@/src/components/ui/button";

type Props = {
  accept: string;
  takePhotoLabel: string;
  galleryLabel: string;
  disabled?: boolean;
  onPick: (file: File) => void;
};

/** "Take photo" (rear camera on phones) + "Choose from gallery" file pickers. */
export default function PhotoPickButtons({
  accept,
  takePhotoLabel,
  galleryLabel,
  disabled,
  onPick,
}: Props) {
  const cameraRef = useRef<HTMLInputElement>(null);
  const galleryRef = useRef<HTMLInputElement>(null);

  const handleChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    e.target.value = "";
    if (file) onPick(file);
  };

  return (
    <div className="grid grid-cols-2 gap-3">
      <Button
        type="button"
        variant="outline"
        className="h-24 flex-col gap-2 text-sm"
        disabled={disabled}
        onClick={() => cameraRef.current?.click()}
      >
        <CameraIcon className="size-6 text-primary" />
        {takePhotoLabel}
      </Button>
      <Button
        type="button"
        variant="outline"
        className="h-24 flex-col gap-2 text-sm"
        disabled={disabled}
        onClick={() => galleryRef.current?.click()}
      >
        <ImageIcon className="size-6 text-primary" />
        {galleryLabel}
      </Button>
      <input
        ref={cameraRef}
        type="file"
        accept={accept}
        capture="environment"
        className="hidden"
        onChange={handleChange}
      />
      <input
        ref={galleryRef}
        type="file"
        accept={accept}
        className="hidden"
        onChange={handleChange}
      />
    </div>
  );
}
