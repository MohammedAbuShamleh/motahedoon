import { Link } from "@inertiajs/react";
import { useLocalized, useSite, useU } from "@/lib/site";
import type { NewsItem } from "@/types";

const pad = (n: number) => String(n).padStart(2, "0");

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
          <div className="hnews__side">
            <Link className="btn btn--ghost hnews__all" href={localize("/news")}>
              {U("الأخبار")}
            </Link>
          </div>
        </header>

        <div className={rest.length > 0 ? "hnews__body" : "hnews__body hnews__body--solo"}>
          <article className="hnews__lead">
            <Link className="hnews__frame" href={localize(`/news/${lead.slug}`)}>
              <span className="hnews__media">
                {lead.cover ? (
                  <img src={lead.cover} alt={lead.title} loading="lazy" decoding="async" />
                ) : (
                  <span className="hnews__placeholder" aria-hidden="true" />
                )}
              </span>
            </Link>

            <div className="hnews__plate">
              <span className="hnews__no" aria-hidden="true" dir="ltr">{pad(1)}</span>
              <div className="hnews__cap">
                <p className="hnews__meta">
                  {lead.featured && <span className="hnews__feat">{U("مميز")}</span>}
                  {lead.pillar && <span className="hnews__tag">{lead.pillar.short}</span>}
                  {lead.date && (
                    <time dateTime={lead.date}>{formatNewsDate(lead.date, locale)}</time>
                  )}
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
            </div>
          </article>

          {rest.length > 0 && (
            <div className="hnews__aside">
              <ol className="hnews__list">
                {rest.map((item, i) => (
                  <li key={item.id}>
                    <Link className="hnews__row" href={localize(`/news/${item.slug}`)}>
                      <span className="hnews__rno" aria-hidden="true" dir="ltr">{pad(i + 2)}</span>
                      <span className="hnews__thumb">
                        {item.cover ? (
                          <img src={item.cover} alt="" loading="lazy" decoding="async" />
                        ) : (
                          <span className="hnews__placeholder" aria-hidden="true" />
                        )}
                      </span>
                      <span className="hnews__rtext">
                        <span className="hnews__rmeta">
                          {item.pillar && <span className="hnews__rtag">{item.pillar.short}</span>}
                          {item.date && <time dateTime={item.date}>{formatNewsDate(item.date, locale)}</time>}
                        </span>
                        <strong className="hnews__rt">{item.title}</strong>
                        {item.summary && <span className="hnews__rs">{item.summary}</span>}
                      </span>
                    </Link>
                  </li>
                ))}
              </ol>
            </div>
          )}
        </div>
      </div>
    </section>
  );
}
