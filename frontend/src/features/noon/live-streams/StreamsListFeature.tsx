'use client';

import { useEffect, useState } from 'react';
import { useTranslations } from 'next-intl';
import useLocale from '@/src/hooks/use-locale';
import Link from 'next/link';
import Image from 'next/image';
import { getStreams } from './api';
import PageHeaderBand from '@/src/components/shared/page-header-band';
import EmptyStateCard from '@/src/components/shared/empty-state-card';
import { useRadioPlayer } from './radio-player-context';
import type { LiveStreamCard, StreamStatus } from './types';
import { getImageURL } from '@/src/helpers/get-image-url';
import LocalDateTime from "@/src/components/shared/local-date-time";
import useCountryDateFormatter from "@/src/hooks/use-country-date-formatter";

function StreamCard({
  stream,
  locale,
  t,
}: {
  stream: LiveStreamCard;
  locale: string;
  t: ReturnType<typeof useTranslations>;
}) {
  const title = stream.title[locale as 'en' | 'ar'] || stream.title.en;
  const formatDate = useCountryDateFormatter();
  const STATUS_CONFIG: Record<StreamStatus, { label: string; badge: string }> = {
    live:      { label: t('statusLive'),      badge: 'bg-red-600 text-white' },
    scheduled: { label: t('statusScheduled'), badge: 'bg-white text-brand-800 shadow-e1' },
    ended:     { label: t('statusEnded'),     badge: 'bg-white/90 text-gray-700' },
  };
  const cfg = STATUS_CONFIG[stream.status];
  const miniPlayer = useRadioPlayer();
  const canMini = stream.source === 'recorded' && stream.status !== 'ended';

  return (
    <Link
      href={`/live-streams/${stream.id}`}
      className="group bg-white rounded-2xl border border-border overflow-hidden transition hover:border-brand-200 hover:shadow-e2"
    >
      <div className="relative aspect-video bg-gray-100">
        {stream.thumbnail_url ? (
          <Image
            src={getImageURL(stream.thumbnail_url)}
            alt={title}
            fill
            className="object-cover group-hover:scale-105 transition-transform duration-300"
            sizes="(max-width:640px)100vw,400px"
          />
        ) : (
          <div className="w-full h-full flex items-center justify-center text-5xl">📹</div>
        )}

        <span className={`absolute top-2 start-2 text-xs font-bold px-2.5 py-1 rounded-full ${cfg.badge} flex items-center gap-1.5`}>
          {stream.status === 'live' && (
            <span className="w-1.5 h-1.5 rounded-full bg-white animate-pulse" />
          )}
          {cfg.label}
        </span>

        {stream.source === 'recorded' && (
          <span className="absolute bottom-2 start-2 bg-black/60 text-white text-xs px-2 py-0.5 rounded-full">
            {stream.media_type === 'video' ? '🎬' : '📻'} {t('radioChannel')}
          </span>
        )}

        {stream.source !== 'recorded' && stream.media_mode && stream.status !== 'scheduled' && (
          <span className="absolute bottom-2 start-2 bg-black/60 text-white text-xs px-2 py-0.5 rounded-full">
            {stream.media_mode === 'audio' ? `🎧 ${t('badgeAudio')}` : `🎥 ${t('badgeVideo')}`}
          </span>
        )}

        {stream.status === 'live' && (
          <span className="absolute top-2 end-2 bg-black/60 text-white text-xs px-2 py-0.5 rounded-full">
            👁 {stream.total_viewers.toLocaleString()}
          </span>
        )}
      </div>

      <div className="p-4">
        <h3 className="font-semibold text-gray-900 line-clamp-2">{title}</h3>
        <div className="flex items-center gap-3 mt-2 text-xs text-gray-500">
          <span>❤️ {stream.likes_count.toLocaleString()}</span>
          {stream.scheduled_at && stream.status === 'scheduled' && (
            <span>🗓 <LocalDateTime value={stream.scheduled_at} />{stream.rescheduled ? ` · ${t('rescheduled')}` : ''}</span>
          )}
          {stream.source === 'recorded' && stream.scheduled_end_at && stream.status === 'live' && (
            <span>{t('radioEndsAt', { time: formatDate(stream.scheduled_end_at, { hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }) })}</span>
          )}
          {stream.ended_at && stream.status === 'ended' && (
            <span>{t('endedOn', { date: formatDate(stream.ended_at, { year: 'numeric', month: 'short', day: 'numeric' }) })}</span>
          )}
        </div>
        {canMini && (
          <button
            type="button"
            onClick={e => { e.preventDefault(); miniPlayer.open(stream.id); }}
            className="mt-3 bg-brand-600 hover:bg-brand-700 text-white text-xs font-semibold px-3 py-1.5 rounded-full transition-colors"
          >
            ⧉ {t('radioMiniPlay')}
          </button>
        )}
      </div>
    </Link>
  );
}

export default function StreamsListFeature() {
  const locale  = useLocale();
  const t = useTranslations('liveStreams');
  const [streams, setStreams] = useState<LiveStreamCard[]>([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    const load = () => getStreams().then(setStreams).catch(console.error).finally(() => setLoading(false));
    load();
    // Radio channels start and end on their own schedule, so keep the list fresh.
    const timer = setInterval(load, 30000);
    return () => clearInterval(timer);
  }, []);

  const live      = streams.filter(s => s.status === 'live');
  const scheduled = streams.filter(s => s.status === 'scheduled');
  const ended     = streams.filter(s => s.status === 'ended');

  if (loading) return (
    <div className="container py-8">
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
        {Array.from({ length: 8 }).map((_, i) => (
          <div key={i} className="bg-gray-2 rounded-2xl aspect-video animate-pulse" />
        ))}
      </div>
    </div>
  );

  return (
    <div className="container py-4 lg:py-6 space-y-8 lg:space-y-10">
      <PageHeaderBand
        variant="tinted"
        title={t('pageTitle')}
        subtitle={t('pageSubtitle')}
      />

      {live.length > 0 && (
        <section>
          <h2 className="text-lg lg:text-xl font-bold text-light mb-4 flex items-center gap-2">
            <span className="w-2.5 h-2.5 rounded-full bg-red-500 animate-pulse" /> {t('liveNow')}
          </h2>
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            {live.map(s => <StreamCard key={s.id} stream={s} locale={locale} t={t} />)}
          </div>
        </section>
      )}

      {scheduled.length > 0 && (
        <section>
          <h2 className="text-lg lg:text-xl font-bold text-light mb-4">🗓 {t('upcoming')}</h2>
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            {scheduled.map(s => <StreamCard key={s.id} stream={s} locale={locale} t={t} />)}
          </div>
        </section>
      )}

      {ended.length > 0 && (
        <section>
          <h2 className="text-lg lg:text-xl font-bold text-light mb-4">📼 {t('pastStreams')}</h2>
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            {ended.map(s => <StreamCard key={s.id} stream={s} locale={locale} t={t} />)}
          </div>
        </section>
      )}

      {streams.length === 0 && (
        <EmptyStateCard
          art="no-campaigns"
          title={t('emptyTitle')}
          description={t('emptyBody')}
        />
      )}
    </div>
  );
}
