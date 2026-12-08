import type { Dictionary } from "@/lib/i18n";
import type { Locale } from "@/lib/i18n/config";
import { pick } from "@/lib/i18n/config";
import { visiblePlatforms, type Station } from "@/modules/content";
import * as I from "@/components/icons";

/** Public contact details from the station profile; only confirmed fields are shown. */
export async function StationContact({ station, locale, t }: { station: Station; locale: Locale; t: Dictionary }) {
  const social = (await visiblePlatforms()).filter((p) => p.kind === "social" || p.kind === "video");
  const telHref = station.phone ? `tel:${station.phone.replace(/[^0-9+]/g, "")}` : null;
  const rows = [
    station.address && { label: t.about.address, value: <span className="whitespace-pre-line">{station.address}</span> },
    station.phone && { label: t.about.phone, value: <a className="link" href={telHref!}>{station.phone}</a> },
    station.contact_email && { label: t.about.email, value: <a className="link" href={`mailto:${station.contact_email}`}>{station.contact_email}</a> },
    station.leader_name && { label: t.about.responsible, value: <>{station.leader_name}{pick(station.leader_title, locale) ? `, ${pick(station.leader_title, locale)}` : ""}</> },
  ].filter(Boolean) as { label: string; value: React.ReactNode }[];

  return (
    <div className="space-y-4 text-sm">
      <p className="text-base font-semibold">{station.name}</p>
      {rows.length ? (
        <dl className="grid gap-x-6 gap-y-2 sm:grid-cols-[max-content_1fr]">
          {rows.map((r) => (
            <div key={r.label} className="contents">
              <dt className="text-muted">{r.label}</dt>
              <dd>{r.value}</dd>
            </div>
          ))}
        </dl>
      ) : (
        <p className="text-muted">{t.common.contactPending}</p>
      )}
      {social.length > 0 && (
        <div>
          <p className="mb-2 font-semibold">{t.about.followUs}</p>
          <div className="flex flex-wrap gap-2">
            {social.map((p) => (
              <a key={p.key} href={p.url!} rel="noopener noreferrer" target="_blank" className="chip hover:border-accent hover:text-fg">
                {p.name} <I.External size={12} />
              </a>
            ))}
          </div>
        </div>
      )}
    </div>
  );
}
