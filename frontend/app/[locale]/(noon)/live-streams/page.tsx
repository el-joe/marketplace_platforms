import { Suspense } from 'react';
import { getTranslations } from 'next-intl/server';
import StreamsListFeature from '@/src/features/noon/live-streams/StreamsListFeature';

export async function generateMetadata() {
  const t = await getTranslations('liveStreams');

  return { title: t('pageTitle') };
}

export default function LiveStreamsPage() {
  return (
    <Suspense>
      <StreamsListFeature />
    </Suspense>
  );
}
