import { Link } from "@inertiajs/react";
import { Layout } from "@/app/Layout";
import { RichText } from "@/components/RichText";
import { useLocalized, useSite, useU } from "@/lib/site";
import type { NewsArticle as NewsArticleType, NewsItem } from "@/types";

function formatNewsDate(iso: string | null, locale: string): string | null {
  if (!iso) return null;
  const d = new Date(`${iso}T00:00:00`);
  if (Number.isNaN(d.getTime())) return iso;
  const lang = locale === "ar" ? "ar-EG" : locale === "tr" ? "tr-TR" : "en-US";
  return new Intl.DateTimeFormat(lang, { year: "numeric", month: "long", day: "numeric" }).format(d);
}

export default function NewsArticle({
  article,
  related,
}: {
  article: NewsArticleType;
  related: NewsItem[];
}) {
  const U = useU();
  const { locale } = useSite();
  const localize = useLocalized();

  return (
    <Layout active="news">
      <article className="band news-article">
        <div className="news-article__in">
          <Link className="pa-back" href={localize("/news")}>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6" /></svg>
            {U("العودة إلى الأخبار")}
          </Link>

          <header className="news-article__head">
            <div className="news-meta">
              {article.pillar && (
                <Link className="news-tag news-tag--link" href={localize(`/p/${article.pillar.slug}`)}>
                  {article.pillar.short}
                </Link>
              )}
              {article.date && (
                <time className="news-date" dateTime={article.date}>
                  {formatNewsDate(article.date, locale)}
                </time>
              )}
            </div>

            <h1 className="news-article__title">{article.title}</h1>
            {article.summary && <p className="news-article__lead">{article.summary}</p>}
          </header>

          {article.cover && (
            <figure className="news-article__cover">
              <img src={article.cover} alt={article.title} decoding="async" />
            </figure>
          )}

          {article.body && (
            <div className="news-article__content">
              <RichText value={article.body} />
            </div>
          )}

          {related.length > 0 && (
            <section className="news-related" aria-labelledby="related-news-heading">
              <h2 id="related-news-heading" className="news-related__h">{U("أخبار ذات صلة")}</h2>
              <div className="news-grid news-grid--compact">
                {related.map((item) => (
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
                    </div>
                  </article>
                ))}
              </div>
            </section>
          )}
        </div>
      </article>
    </Layout>
  );
}
