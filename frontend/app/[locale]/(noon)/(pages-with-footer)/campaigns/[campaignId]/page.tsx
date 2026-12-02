import CampaignLanding from "@/src/features/noon/campaigns";

type Props = { params: Promise<{ campaignId: string }> };

// PROMO-ENGINE §9 (M2-16 / M2-03): campaign landing page — static segment, takes precedence over the category catch-all.
export default async function page({ params }: Props) {
  const { campaignId } = await params;
  return <CampaignLanding campaignId={campaignId} />;
}
