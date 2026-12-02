import type { Block, PageBuilder, PageBuilderSection } from "../types";

/**
 * Sections to render for a page-builder payload.
 *
 * The API returns blocks that are not attached to any section in the
 * top-level `blocks` array (`section_id` NULL). Rendering only `sections`
 * dropped them, so a page built without sections looked empty ("Page Under
 * Construction"). Wrap those loose blocks in one synthetic stack section,
 * placed after the real sections.
 */
export function toRenderableSections(
  pageBuilder: PageBuilder | null | undefined,
): PageBuilderSection[] {
  if (!pageBuilder) return [];
  const sections = pageBuilder.sections ?? [];
  const looseBlocks = ((pageBuilder.blocks ?? []) as Block[]).filter(
    (block) => !!block?.block_type,
  );
  if (looseBlocks.length === 0) return sections;

  const looseSection: PageBuilderSection = {
    id: `${pageBuilder.page_id}-unsectioned`,
    name: "",
    position: sections.length + 1,
    layout: "stack",
    columns_config: null,
    background_color: null,
    background_image_url: { ar: null, en: null },
    max_width: null,
    padding_top: 0,
    padding_bottom: 0,
    columns: [],
    blocks: [...looseBlocks].sort((a, b) => a.position - b.position),
  };

  return [...sections, looseSection];
}
