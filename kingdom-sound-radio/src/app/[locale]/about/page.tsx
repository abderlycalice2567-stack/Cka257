import type { Metadata } from "next";
import Link from "next/link";
import { localizedMeta, resolveLocale } from "@/lib/page";
import { pick } from "@/lib/i18n/config";
import { getPage, getStation } from "@/modules/content";
import { listPresenters, mediaUrl } from "@/modules/catalog";
import { Markdown } from "@/lib/markdown";
import { Avatar } from "@/components/ui/art";
import { PageHeader, SampleBadge } from "@/components/ui/blocks";
import { StationContact } from "@/components/site/station-contact";

export async function generateMetadata({ params }: { params: Promise<{ locale: string }> }): Promise<Metadata> {
  const { locale, t } = await resolveLocale(params);
  return localizedMeta(locale, "/about", t.about.title);
}

/**
 * About page built from the station profile (Admin → Broadcasting → Station identity),
 * the published presenters, and the optional editable "about" page body.
 * Only sections the station has filled in are shown.
 */
export default async function AboutPage({ params }: { params: Promise<{ locale: string }> }) {
  const { locale, t } = await resolveLocale(params);
  const [station, presenters, page] = await Promise.all([getStation(), listPresenters(), getPage("about", locale)]);
  const realPresenters = presenters.filter((p) => !p.is_sample);

  const identity = [
    { id: "mission", label: t.about.mission, text: pick(station.mission, locale) },
    { id: "objective", label: t.about.objective, text: pick(station.objective, locale) },
    { id: "guiding-principles", label: t.about.guiding, text: pick(station.guiding_principles, locale) },
    { id: "genre", label: t.about.genre, text: pick(station.genre, locale) },
  ].filter((s) => s.text);
  const leaderTitle = pick(station.leader_title, locale);
  const hasContent = identity.length > 0 || station.leader_name || realPresenters.length > 0 || page;

  return (
    <>
      <PageHeader eyebrow={t.nav.about} title={station.name} intro={pick(station.tagline, locale) || t.meta.tagline} />
      <div className="container space-y-12 py-10">
        {identity.length > 0 && (
          <section id="mission" className="grid scroll-mt-24 gap-5 md:grid-cols-2">
            {identity.map((s) => (
              <article key={s.id} id={s.id} className="card scroll-mt-24 p-6">
                <h2 className="mb-2 text-sm font-semibold uppercase tracking-wide text-accent">{s.label}</h2>
                <p className="whitespace-pre-line leading-relaxed">{s.text}</p>
              </article>
            ))}
          </section>
        )}

        {page && (
          <section className="max-w-3xl">
            {page.is_sample && <div className="mb-4"><SampleBadge label={t.common.sample} /></div>}
            <Markdown source={page.body} />
          </section>
        )}

        {(station.leader_name || realPresenters.length > 0) && (
          <section id="leadership" className="scroll-mt-24 space-y-5">
            {station.leader_name && (
              <div>
                <h2 className="mb-3 text-xl font-semibold">{t.about.leadership}</h2>
                <div className="card flex items-center gap-4 p-5 sm:max-w-md">
                  <Avatar name={station.leader_name} size={64} />
                  <div>
                    <p className="text-lg font-semibold">{station.leader_name}</p>
                    <p className="text-sm text-muted">{leaderTitle || t.about.responsible}</p>
                  </div>
                </div>
              </div>
            )}
            {realPresenters.length > 0 && (
              <div>
                <h2 className="mb-3 text-xl font-semibold">{t.about.team}</h2>
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                  {realPresenters.map((p) => (
                    <Link key={p.id} href={`/${locale}/presenters/${p.slug}`} className="card flex items-center gap-4 p-4 hover:shadow-lift">
                      <Avatar name={pick(p.display_name, locale)} src={mediaUrl(p.photo_key)} size={56} />
                      <div className="min-w-0">
                        <p className="font-semibold">{pick(p.display_name, locale)}</p>
                        <p className="text-sm text-muted">{pick(p.title, locale)}</p>
                      </div>
                    </Link>
                  ))}
                </div>
              </div>
            )}
          </section>
        )}

        {!hasContent && (
          <div className="card max-w-2xl space-y-4 p-6">
            <p className="text-muted">{t.about.pending}</p>
            <div className="flex flex-wrap gap-2">
              <Link href={`/${locale}/presenters`} className="btn-outline btn-sm">{t.about.meetPresenters}</Link>
              <Link href={`/${locale}/contact`} className="btn-gold btn-sm">{t.nav.contact}</Link>
            </div>
          </div>
        )}

        <section className="card p-6">
          <StationContact station={station} locale={locale} t={t} />
        </section>
      </div>
    </>
  );
}
