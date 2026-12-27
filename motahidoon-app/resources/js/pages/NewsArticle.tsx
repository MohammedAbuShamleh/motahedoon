import { Head, Link } from "@inertiajs/react";
import { useState, type CSSProperties } from "react";
import { Layout } from "@/app/Layout";
import { RichText } from "@/components/RichText";
import { NewsGallery } from "@/features/news/Gallery";
import { BRAND_COLORS, SocialIcon, type SocialPlatform } from "@/components/SocialIcon";
import { useLocalized, useSite, useU } from "@/lib/site";
import type { NewsArticle as NewsArticleType, NewsItem } from "@/types";

function formatNewsDate(iso: string | null, locale: string): string | null {
  if (!iso) return null;
  const d = new Date(`${iso}T00:00:00`);
  if (Number.isNaN(d.getTime())) return iso;
  const lang = locale === "ar" ? "ar-EG" : locale === "tr" ? "tr-TR" : "en-US";
  return new Intl.DateTimeFormat(lang, { year: "numeric", month: "long", day: "numeric" }).format(d);
}

function ShareBar({ title }: { title: string }) {
  const U = useU();
  const [copied, setCopied] = useState(false);

  const shareUrl = typeof window !== "undefined" ? window.location.href : "";
  const encodedUrl = encodeURIComponent(shareUrl);
  const encodedTitle = encodeURIComponent(title);

  const copy = async () => {
    if (!shareUrl) return;
    try {
      await navigator.clipboard.writeText(shareUrl);
      setCopied(true);
      window.setTimeout(() => setCopied(false), 2200);
    } catch {
      /* ignore clipboard errors */
    }
  };

  const channels: { platform: SocialPlatform; label: string; href: string }[] = [
    { platform: "whatsapp", label: "WhatsApp", href: `https://wa.me/?text=${encodedTitle}%20${encodedUrl}` },
    { platform: "telegram", label: "Telegram", href: `https://t.me/share/url?url=${encodedUrl}&text=${encodedTitle}` },
    { platform: "x", label: "X", href: `https://twitter.com/intent/tweet?url=${encodedUrl}&text=${encodedTitle}` },
    { platform: "facebook", label: "Facebook", href: `https://www.facebook.com/sharer/sharer.php?u=${encodedUrl}` },
  ];

  return (
    <div className="news-share" aria-label={U("مشاركة الخبر")}>
      <div className="news-share__head">
        <span className="news-share__dot" aria-hidden="true" />
        <span className="news-share__label">{U("مشاركة الخبر")}</span>
      </div>

      <div className="news-share__btns">
        {channels.map((ch) => {
          const [bg, fg] = BRAND_COLORS[ch.platform];
          return (
            <a
              key={ch.platform}
              className="news-share__soc"
              href={ch.href}
              target="_blank"
              rel="noopener noreferrer"
              aria-label={ch.label}
              title={ch.label}
              style={{ "--soc-bg": bg, "--soc-fg": fg } as CSSProperties}
            >
              <SocialIcon platform={ch.platform} />
            </a>
          );
        })}

        <button
          type="button"
          className={copied ? "news-share__copy is-copied" : "news-share__copy"}
          onClick={copy}
        >
          <svg viewBox="0 0 24 24" aria-hidden="true">
            {copied ? (
              <path d="M5 12.5 10 17.5 19 7" />
            ) : (
              <>
                <rect x="9" y="9" width="11" height="11" rx="2" />
                <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1" />
              </>
            )}
          </svg>
          <span>{copied ? U("تم النسخ") : U("نسخ الرابط")}</span>
        </button>
      </div>
    </div>
  );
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
      <Head title={article.title}>
        {article.summary && <meta name="description" content={article.summary} />}
      </Head>
      <article className="band news-article">
        <div className="news-article__in">
          <Link className="pa-back" href={localize("/news")}>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6" /></svg>
            {U("العودة إلى الأخبار")}
          </Link>

          <div className={article.cover ? "news-article__sheet has-cover" : "news-article__sheet"}>
            {/* الغلاف بنسبته وألوانه، بعرض الورقة كاملاً — لا قصّ إلى 16:9 */}
            {article.cover && (
              <figure className="news-article__cover">
                <img src={article.cover} alt={article.title} decoding="async" fetchPriority="high" />
              </figure>
            )}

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

            {article.body && (
              <div className="news-article__content">
                <RichText value={article.body} />
              </div>
            )}

            <NewsGallery images={article.images} title={article.title} />

            <ShareBar title={article.title} />
          </div>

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
