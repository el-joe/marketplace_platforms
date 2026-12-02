import { safeHex } from "../helpers/color";
import { slotOf } from "../helpers/template-data";
import { SectionShell } from "../primitives/section-shell";
import type { TemplateProps } from "./types";

const clamp = (value: unknown, fallback: number) => {
  const number = Number(value);
  return Number.isFinite(number) ? Math.min(200, Math.max(0, number)) : fallback;
};

/** `divider`: a 1px line (solid / dashed / dotted) or a plain spacer, with the admin's margins. */
export default function Divider({ section, locale }: TemplateProps) {
  const block = slotOf(section, "line");
  if (!block) return null;
  const config = block.config ?? {};
  const style = config.style ?? "solid";

  return (
    <SectionShell section={section} locale={locale}>
      {/* Padding, not margins: the space above and below belongs to the section. */}
      <div
        style={{
          paddingTop: clamp(config.margin_top, 12),
          paddingBottom: clamp(config.margin_bottom, 12),
        }}
      >
        <hr
          aria-hidden={style === "space" || undefined}
          className="m-0 border-0 border-t border-[#d3d6df]"
          style={{
            borderTopStyle:
              style === "dashed" || style === "dotted" ? style : style === "space" ? "none" : "solid",
            borderTopColor: safeHex(config.color),
          }}
        />
      </div>
    </SectionShell>
  );
}
