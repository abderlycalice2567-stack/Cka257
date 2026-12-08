import type { Dictionary } from "@/lib/i18n";
import { getStation, visiblePlatforms } from "@/modules/content";

/** Slim bar above the header with confirmed contact details and social links; hidden until any exist. */
export async function TopBar({ t }: { t: Dictionary }) {
  const [station, platforms] = await Promise.all([getStation(), visiblePlatforms()]);
  const social = platforms.filter((p) => p.kind === "social" || p.kind === "video");
  if (!station.phone && !station.contact_email && social.length === 0) return null;
  return (
    <div className="hidden border-b border-white/10 bg-[#071327] text-xs text-ivory/75 md:block">
      <div className="container flex h-8 items-center gap-5">
        {station.phone && (
          <a href={`tel:${station.phone.replace(/[^0-9+]/g, "")}`} className="hover:text-gold">
            <span className="sr-only">{t.about.phone}: </span>{station.phone}
          </a>
        )}
        {station.contact_email && (
          <a href={`mailto:${station.contact_email}`} className="hover:text-gold">
            <span className="sr-only">{t.about.email}: </span>{station.contact_email}
          </a>
        )}
        {social.length > 0 && (
          <nav aria-label={t.about.followUs} className="ml-auto flex items-center gap-4">
            {social.map((p) => (
              <a key={p.key} href={p.url!} rel="noopener noreferrer" target="_blank" className="hover:text-gold">{p.name}</a>
            ))}
          </nav>
        )}
      </div>
    </div>
  );
}
