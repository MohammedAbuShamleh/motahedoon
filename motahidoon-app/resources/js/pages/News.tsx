import { Head, Link } from "@inertiajs/react";
import { useMemo, useState } from "react";
import { Layout } from "@/app/Layout";
import { useLocalized, useSite, useU } from "@/lib/site";
import type { NewsItem, NewsPillar } from "@/types";

function formatNewsDate(iso: string | null, locale: string): string | null {
  if (!iso) return null;
  const d = new Date(`${iso}T00:00:00`);
  if (Number.isNaN(d.getTime())) return iso;
  const lang = locale === "ar" ? "ar-EG" : locale === "tr" ? "tr-TR" : "en-US";
  return new Intl.DateTimeFormat(lang, { year: "numeric", month: "long", day: "numeric" }).format(d);
}

export default function News({
  items,
  pillars,
}: {
  items: NewsItem[];
  pillars: NewsPillar[];
}) {
  const U = useU();
  const { locale } = useSite();
  const localize = useLocalized();
  const [filter, setFilter] = useState<string>("all");

  const filtered = useMemo(
    () => (filter === "all" ? items : items.filter((n) => n.pillar?.slug === filter)),
    [items, filter],
  );

  const lead = filtered[0] ?? null;
  const rest = filtered.slice(1);

  return (
    <Layout active="news">
      <Head title={U("الأخبار")} />
      <section className="band news-page">
        <div className="news-page__in">
          <Link className="pa-back" href={localize("/")}>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6" /></svg>
            {U("العودة إلى الرئيسية")}
          </Link>

          <header className="news-page__head">
            <div>
              <h1 className="news-page__title">{U("الأخبار")}</h1>
              <p className="news-page__facts">
                <span><b>{items.length}</b> {U("الأخبار")}</span>
              </p>
            </div>

            {pillars.length > 0 && (
              <div className="news-filter" role="tablist" aria-label={U("مجالات العمل")}>
                <button
                  type="button"
                  role="tab"
                  aria-selected={filter === "all"}
                  className={filter === "all" ? "news-filter__btn is-on" : "news-filter__btn"}
                  onClick={() => setFilter("all")}
                >
                  {U("الكل")}
                </button>
                {pillars.map((p) => (
                  <button
                    key={p.slug}
                    type="button"
                    role="tab"
                    aria-selected={filter === p.slug}
                    className={filter === p.slug ? "news-filter__btn is-on" : "news-filter__btn"}
                    onClick={() => setFilter(p.slug)}
                  >
                    {p.short}
                  </button>
                ))}
              </div>
            )}
          </header>

          {filtered.length === 0 ? (
            <p className="news-page__empty">{U("لا أخبار منشورة بعد")}</p>
          ) : (
            <>
              {lead && (
                <article className="news-lead">
                  <Link className="news-lead__media" href={localize(`/news/${lead.slug}`)}>
                    {lead.cover ? (
                      <img src={lead.cover} alt={lead.title} loading="eager" decoding="async" />
                    ) : (
                      <span className="news-card__placeholder" aria-hidden="true" />
                    )}
                  </Link>
                  <div className="news-lead__body">
                    <div className="news-meta">
                      {lead.featured && <span className="news-badge">{U("مميز")}</span>}
                      {lead.pillar && <span className="news-tag">{lead.pillar.short}</span>}
                      {lead.date && (
                        <time className="news-date" dateTime={lead.date}>
                          {formatNewsDate(lead.date, locale)}
                        </time>
                      )}
                    </div>
                    <h2 className="news-lead__title">
                      <Link href={localize(`/news/${lead.slug}`)}>{lead.title}</Link>
                    </h2>
                    {lead.summary && <p className="news-lead__summary">{lead.summary}</p>}
                    <Link className="news-more" href={localize(`/news/${lead.slug}`)}>
                      {U("اقرأ المزيد")}
                      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 6l-6 6 6 6" /></svg>
                    </Link>
                  </div>
                </article>
              )}

              {rest.length > 0 && (
                <div className="news-grid">
                  {rest.map((item) => (
                    <article key={item.id} className="news-card">
                      <Link className="news-card__media" href={localize(`/news/${item.slug}`)}>
                        {item.cover ? (
                          <img src={item.cover} alt={item.title} loading="lazy" decoding="async" />
                        ) : (
                          <span className="news-card__placeholder" aria-hidden="true" />
                        )}
                      </Link>
                      <div className="news-card__body">
                        <div className="news-meta">
                          {item.pillar && <span className="news-tag">{item.pillar.short}</span>}
                          {item.date && (
                            <time className="news-date" dateTime={item.date}>
                              {formatNewsDate(item.date, locale)}
                            </time>
                          )}
                        </div>
                        <h3 className="news-card__title">
                          <Link href={localize(`/news/${item.slug}`)}>{item.title}</Link>
                        </h3>
                        {item.summary && <p className="news-card__summary">{item.summary}</p>}
                        <Link className="news-more" href={localize(`/news/${item.slug}`)}>
                          {U("اقرأ المزيد")}
                          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 6l-6 6 6 6" /></svg>
                        </Link>
                      </div>
                    </article>
                  ))}
                </div>
              )}
            </>
          )}
        </div>
      </section>
    </Layout>
  );
}
