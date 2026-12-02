import { EyeOff } from "lucide-react";

type Props = { title: string; body: string };

/** Friendly full-page note for an expired / invalid preview link or a failed load. */
export default function PreviewMessage({ title, body }: Props) {
  return (
    <div className="container flex min-h-[60vh] items-center justify-center py-10">
      <div className="max-w-md rounded-2xl bg-white p-8 text-center shadow-e1">
        <span className="mx-auto mb-4 flex size-12 items-center justify-center rounded-full bg-brand-50 text-brand-700">
          <EyeOff className="size-6" aria-hidden />
        </span>
        <h1 className="text-lg font-bold text-primary">{title}</h1>
        <p className="mt-2 text-sm leading-relaxed text-light">{body}</p>
      </div>
    </div>
  );
}
