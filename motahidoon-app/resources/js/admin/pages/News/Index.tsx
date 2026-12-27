import { Head, Link } from "@inertiajs/react";
import { useMemo, useState } from "react";
import { AdminLayout } from "../../components/AdminLayout";
import { Badge, Card, DeleteButton, Empty, LinkButton, PageHeader, inputClass } from "../../components/ui";
import type { MediaBrief } from "../../types";

type NewsRow = {
  id: number;
  slug: string;
  title: string;
  summary: string | null;
  published_at: string | null;
  is_featured: boolean;
  is_published: boolean;
  pillar: { id: number; short: string } | null;
  cover: MediaBrief;
  images_count: number;
  locales: { en: boolean; tr: boolean };
};

export default function Index({ items }: { items: NewsRow[] }) {
  const [query, setQuery] = useState("");

  const filtered = useMemo(() => {
    const q = query.trim().toLowerCase();
    if (!q) return items;
    return items.filter(
      (n) =>
        n.title.toLowerCase().includes(q) ||
        n.slug.toLowerCase().includes(q) ||
        (n.pillar?.short.toLowerCase().includes(q) ?? false),
    );
  }, [items, query]);

  return (
    <AdminLayout>
      <Head title="الأخبار" />
      <PageHeader
        title="الأخبار"
        subtitle="إدارة أخبار الائتلاف بالعربية والإنجليزية والتركية مع محرّر نصوص منسَّق."
        actions={
          <>
            <a
              href="/news"
              target="_blank"
              rel="noopener noreferrer"
              className="inline-flex items-center justify-center gap-1.5 rounded-lg border border-rule bg-paper px-3.5 py-2 text-sm font-bold text-ink transition hover:border-ink/40"
            >
              عرض صفحة الأخبار
            </a>
            <LinkButton href="/admin/news/create" variant="primary">+ خبر جديد</LinkButton>
          </>
        }
      />

      {items.length > 0 && (
        <div className="mb-4 max-w-sm">
          <input
            type="search"
            value={query}
            onChange={(e) => setQuery(e.target.value)}
            placeholder="بحث بالعنوان أو المعرّف أو المجال…"
            className={inputClass}
          />
        </div>
      )}

      <Card flush>
        {filtered.length === 0 ? (
          <div className="p-5">
            <Empty>
              {items.length === 0 ? "لا أخبار بعد. أضف أوّل خبر لعرضه في الموقع." : "لا نتائج مطابقة للبحث."}
            </Empty>
          </div>
        ) : (
          <ul className="divide-y divide-rule">
            {filtered.map((n) => (
              <li key={n.id} className="flex flex-wrap items-center gap-x-4 gap-y-3 px-5 py-4">
                {n.cover ? (
                  <img
                    src={n.cover.url}
                    alt=""
                    className="aspect-video w-24 shrink-0 rounded-md border border-rule bg-ink object-cover"
                  />
                ) : (
                  <span
                    aria-hidden="true"
                    className="aspect-video w-24 shrink-0 rounded-md border border-dashed border-rule bg-rule/20"
                  />
                )}

                <div className="min-w-0 flex-1">
                  <Link href={`/admin/news/${n.id}/edit`} className="font-bold transition hover:text-green">
                    {n.title}
                  </Link>
                  <p className="mt-0.5 text-xs text-ink/55">
                    <span dir="ltr">{n.slug}</span>
                    {n.published_at && <> · <span dir="ltr">{n.published_at}</span></>}
                    {n.pillar && <> · {n.pillar.short}</>}
                  </p>
                </div>

                <div className="flex flex-wrap items-center gap-1.5">
                  {n.is_featured && <Badge tone="green">مميز</Badge>}
                  {n.images_count > 0 && <Badge tone="neutral">{n.images_count} صور</Badge>}
                  {!n.is_published && <Badge tone="red">مخفيّ عن الموقع</Badge>}
                  <Badge tone={n.locales.en ? "olive" : "neutral"}>EN {n.locales.en ? "✓" : "—"}</Badge>
                  <Badge tone={n.locales.tr ? "olive" : "neutral"}>TR {n.locales.tr ? "✓" : "—"}</Badge>
                </div>

                <div className="flex gap-2">
                  <LinkButton href={`/admin/news/${n.id}/edit`} size="sm">تحرير</LinkButton>
                  <DeleteButton
                    small
                    url={`/admin/news/${n.id}`}
                    confirm="حذف هذا الخبر وترجماته نهائياً؟ لا يمكن التراجع."
                  />
                </div>
              </li>
            ))}
          </ul>
        )}
      </Card>
    </AdminLayout>
  );
}
