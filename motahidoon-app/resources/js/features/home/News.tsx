import { Link } from "@inertiajs/react";
import { useLocalized, useSite, useU } from "@/lib/site";
import type { NewsItem } from "@/types";

function formatNewsDate(iso: string | null, locale: string): string | null {
  if (!iso) return null;
  const d = new Date(`${iso}T00:00:00`);
  if (Number.isNaN(d.getTime())) return iso;
  const lang = locale === "ar" ? "ar-EG" : locale === "tr" ? "tr-TR" : "en-US";
  return new Intl.DateTimeFormat(lang, { year: "numeric", month: "long", day: "numeric" }).format(d);
}

export function HomeNews({ items }: { items: NewsItem[] }) {
  const U = useU();
  const { locale } = useSite();
  const localize = useLocalized();

  if (!items.length) return null;

  const [lead, ...rest] = items;

  return (
    <section className="band hnews" id="news">
      <div className="hnews__in reveal">
        <header className="hnews__head">
          <div>
            <p className="hnews__k">{U("من الميدان")}</p>
            <h2 className="h-sec">{U("الأخبار")}</h2>
          </div>
          <Link className="btn btn--ghost hnews__all" href={localize("/news")}>
            {U("الأخبار")}
          </Link>
        </header>

        <article className="hnews__lead">
          <div className="hnews__lead-body">
            <p className="hnews__meta">
              {lead.featured && <span className="hnews__feat">{U("مميز")}</span>}
              {lead.pillar && <span className="hnews__tag">{lead.pillar.short}</span>}
              {lead.date && <time dateTime={lead.date}>{formatNewsDate(lead.date, locale)}</time>}
            </p>
            <h3 className="hnews__t">
              <Link href={localize(`/news/${lead.slug}`)}>{lead.title}</Link>
            </h3>
            {lead.summary && <p className="hnews__d">{lead.summary}</p>}
            <Link className="hnews__more" href={localize(`/news/${lead.slug}`)}>
              {U("اقرأ المزيد")}
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 6l-6 6 6 6" /></svg>
            </Link>
          </div>

          <Link className="hnews__lead-media" href={localize(`/news/${lead.slug}`)}>
            {lead.cover ? (
              <img src={lead.cover} alt={lead.title} loading="lazy" decoding="async" />
            ) : (
              <span className="hnews__placeholder" aria-hidden="true" />
            )}
          </Link>
        </article>

        {rest.length > 0 && (
          <div className={rest.length === 1 ? "hnews__cols hnews__cols--single" : "hnews__cols"}>
            {rest.map((item) => (
              <article key={item.id} className="hnews__col">
                <Link className="hnews__col-media" href={localize(`/news/${item.slug}`)}>
                  {item.cover ? (
                    <img src={item.cover} alt={item.title} loading="lazy" decoding="async" />
                  ) : (
                    <span className="hnews__placeholder" aria-hidden="true" />
                  )}
                </Link>
                <div className="hnews__col-body">
                  <p className="hnews__meta">
                    {item.pillar && <span className="hnews__tag">{item.pillar.short}</span>}
                    {item.date && <time dateTime={item.date}>{formatNewsDate(item.date, locale)}</time>}
                  </p>
                  <h3 className="hnews__ct">
                    <Link href={localize(`/news/${item.slug}`)}>{item.title}</Link>
                  </h3>
                  {item.summary && <p className="hnews__cs">{item.summary}</p>}
                  <Link className="hnews__more" href={localize(`/news/${item.slug}`)}>
                    {U("اقرأ المزيد")}
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 6l-6 6 6 6" /></svg>
                  </Link>
                </div>
              </article>
            ))}
          </div>
        )}
      </div>
    </section>
  );
}
