import { Eye } from "lucide-react";

type Props = {
  label: string;
  hint: string;
  pageName?: string | null;
};

/** Slim "Preview — not live" bar above the previewed page. */
export default function PreviewBar({ label, hint, pageName }: Props) {
  return (
    <div className="bg-brand-900 text-white" role="status">
      <div className="container flex min-h-9 flex-wrap items-center gap-x-3 gap-y-0.5 py-1.5 text-xs">
        <span className="inline-flex items-center gap-1.5 font-semibold text-yellow">
          <Eye className="size-3.5" aria-hidden />
          {label}
        </span>
        {pageName && <span className="font-semibold">{pageName}</span>}
        <span className="text-brand-100 max-md:hidden">{hint}</span>
      </div>
    </div>
  );
}
