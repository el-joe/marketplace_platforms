import { cn } from "@/src/lib/utils";

/** Which drawn measurement line a size-guide column key maps to. */
export type MeasureLine = "length" | "bust" | "waist" | "sleeve" | "shoulder" | "height";

const LINE_FOR_KEY: Array<[RegExp, MeasureLine]> = [
  [/height/i, "height"],
  [/sleeve/i, "sleeve"],
  [/shoulder/i, "shoulder"],
  [/bust|chest/i, "bust"],
  [/waist|hip|width/i, "waist"],
  [/length/i, "length"],
];

export function measureLineFor(key: string): MeasureLine | null {
  return LINE_FOR_KEY.find(([re]) => re.test(key))?.[1] ?? null;
}

/** Geometry of each measurement line on the 200×300 figure + where its number sits. */
const LINES: Record<MeasureLine, { d: string; n: [number, number] }> = {
  height: { d: "M18 22 V288", n: [18, 14] },
  length: { d: "M150 62 V280", n: [162, 170] },
  shoulder: { d: "M72 62 H128", n: [100, 54] },
  bust: { d: "M70 96 H130", n: [100, 89] },
  waist: { d: "M66 140 H134", n: [100, 133] },
  sleeve: { d: "M130 66 L172 150", n: [182, 108] },
};

/**
 * Simple how-to-measure figure (inline SVG, no image asset): an abaya outline
 * with numbered measurement lines. Lines for the guide's own columns are drawn
 * in the brand colour; `items` order gives the numbers shown in the legend.
 */
export default function MeasureFigure({
  items,
  className,
}: {
  items: Array<{ key: string; line: MeasureLine | null }>;
  className?: string;
}) {
  const numbered = items.filter((i) => i.line) as Array<{ key: string; line: MeasureLine }>;
  return (
    <svg
      viewBox="0 0 200 300"
      role="img"
      aria-hidden
      className={cn("h-auto w-full text-gray-300", className)}
    >
      <defs>
        <marker id="mf-cap" viewBox="0 0 6 6" refX="3" refY="3" markerWidth="6" markerHeight="6" orient="auto">
          <path d="M3 0 V6" stroke="var(--brand-600)" strokeWidth="1.5" />
        </marker>
      </defs>
      {/* head + neck */}
      <circle cx="100" cy="34" r="14" fill="currentColor" opacity="0.6" />
      <path d="M94 47 h12 v10 h-12z" fill="currentColor" opacity="0.6" />
      {/* abaya body */}
      <path
        d="M72 60 Q100 54 128 60 L134 100 L146 280 Q100 288 54 280 L66 100 Z"
        fill="var(--brand-50)"
        stroke="var(--brand-300)"
        strokeWidth="1.5"
      />
      {/* sleeves */}
      <path d="M72 60 L36 150 L50 156 L70 104 Z" fill="var(--brand-50)" stroke="var(--brand-300)" strokeWidth="1.5" />
      <path d="M128 60 L164 150 L150 156 L130 104 Z" fill="var(--brand-50)" stroke="var(--brand-300)" strokeWidth="1.5" />
      {/* front opening */}
      <path d="M100 60 V282" stroke="var(--brand-200)" strokeWidth="1" strokeDasharray="3 3" />
      {/* ground */}
      <path d="M10 290 H190" stroke="currentColor" strokeWidth="1" />

      {numbered.map(({ key, line }, i) => {
        const g = LINES[line];
        return (
          <g key={key}>
            <path
              d={g.d}
              stroke="var(--brand-600)"
              strokeWidth="2"
              strokeDasharray="5 3"
              fill="none"
              markerStart="url(#mf-cap)"
              markerEnd="url(#mf-cap)"
            />
            <circle cx={g.n[0]} cy={g.n[1]} r="8" fill="var(--brand-600)" />
            <text
              x={g.n[0]}
              y={g.n[1] + 3.5}
              textAnchor="middle"
              fontSize="10"
              fontWeight="700"
              fill="#fff"
            >
              {i + 1}
            </text>
          </g>
        );
      })}
    </svg>
  );
}
