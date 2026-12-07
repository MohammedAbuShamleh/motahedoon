import { Head, useForm } from "@inertiajs/react";
import type { FormEvent } from "react";
import { AdminLayout } from "../../components/AdminLayout";
import { RichEditor } from "../../components/RichEditor";
import { TranslationFields } from "../../components/TranslationFields";
import {
  Card,
  ErrorSummary,
  Field,
  FileField,
  LinkButton,
  PageHeader,
  SubmitBar,
  TextArea,
  TextField,
  Toggle,
  inputClass,
} from "../../components/ui";
import { emptyTranslations, send, str } from "../../lib/form";
import type { MediaBrief, Translations } from "../../types";

type NewsItem = {
  id: number;
  slug: string;
  title: string;
  summary: string | null;
  body: string | null;
  pillar_id: number | null;
  published_at: string | null;
  is_featured: boolean;
  is_published: boolean;
  cover: MediaBrief;
  translations: Translations;
};

type PillarOption = { id: number; short: string };

export default function Form({
  item: n,
  pillars,
}: {
  item: NewsItem | null;
  pillars: PillarOption[];
}) {
  const form = useForm({
    slug: n?.slug ?? "",
    title: n?.title ?? "",
    summary: str(n?.summary),
    body: str(n?.body),
    pillar_id: n?.pillar_id ? String(n.pillar_id) : "",
    published_at: n?.published_at ?? new Date().toISOString().slice(0, 10),
    is_featured: n?.is_featured ?? false,
    is_published: n?.is_published ?? true,
    cover: null as File | null,
    remove_cover: false,
    translations: n?.translations ?? emptyTranslations(["title", "summary", "body"]),
  });

  const { data, setData } = form;
  const e = form.errors as Record<string, string | undefined>;

  const submit = (ev: FormEvent) => {
    ev.preventDefault();
    send(form, n ? "put" : "post", n ? `/admin/news/${n.id}` : "/admin/news");
  };

  return (
    <AdminLayout>
      <Head title={n ? n.title : "خبر جديد"} />
      <PageHeader
        title={n ? n.title : "خبر جديد"}
        actions={
          <>
            {n?.is_published && (
              <a
                href={`/news/${n.slug}`}
                target="_blank"
                rel="noopener noreferrer"
                className="inline-flex items-center justify-center gap-1.5 rounded-lg border border-rule bg-paper px-3.5 py-2 text-sm font-bold text-ink transition hover:border-ink/40"
              >
                عرض في الموقع
              </a>
            )}
            <LinkButton href="/admin/news">رجوع</LinkButton>
          </>
        }
      />

      <ErrorSummary errors={e} />

      <form onSubmit={submit} className="space-y-6">
        <Card title="البيانات الأساسية (العربية)">
          <div className="grid gap-4 md:grid-cols-2">
            <TextField
              className="md:col-span-2"
              label="عنوان الخبر"
              value={data.title}
              onChange={(v) => setData("title", v)}
              error={e.title}
            />
            <TextField
              label="المعرّف في الرابط"
              value={data.slug}
              onChange={(v) =>
                setData(
                  "slug",
                  v
                    .toLowerCase()
                    .replace(/\s+/g, "-")
                    .replace(/[^\p{L}\p{N}-]+/gu, "")
                    .replace(/-+/g, "-"),
                )
              }
              error={e.slug}
              hint="يقبل العربية والإنجليزية والأرقام، وتُستبدل المسافات بشرطات (-)"
            />
            <TextField
              label="تاريخ النشر"
              type="date"
              dir="ltr"
              value={data.published_at}
              onChange={(v) => setData("published_at", v)}
              error={e.published_at}
            />
            <Field label="مجال العمل (اختياري)" error={e.pillar_id}>
              <select
                value={data.pillar_id}
                onChange={(ev) => setData("pillar_id", ev.target.value)}
                className={inputClass}
              >
                <option value="">عام — غير مرتبط بمجال محدّد</option>
                {pillars.map((p) => (
                  <option key={p.id} value={String(p.id)}>
                    {p.short}
                  </option>
                ))}
              </select>
            </Field>
            <div className="flex flex-wrap items-center gap-6 pt-2">
              <Toggle
                label="خبر مميّز (يظهر في الصدارة)"
                checked={data.is_featured}
                onChange={(v) => setData("is_featured", v)}
              />
              <Toggle
                label="منشور في الموقع"
                checked={data.is_published}
                onChange={(v) => setData("is_published", v)}
              />
            </div>
            <TextArea
              className="md:col-span-2"
              label="موجز الخبر"
              value={data.summary}
              onChange={(v) => setData("summary", v)}
              error={e.summary}
              hint="ملخّص قصير يظهر في بطاقة الخبر وفي نتائج المشاركة."
            />
            <div className="md:col-span-2">
              <FileField
                label="صورة الغلاف"
                current={n?.cover ?? null}
                file={data.cover}
                remove={data.remove_cover}
                onFile={(f) => setData("cover", f)}
                onRemove={(v) => setData("remove_cover", v)}
                error={e.cover}
                hint="تُحفظ الصورة بألوانها كاملة وتُعرض في بطاقة الخبر ورأس المقال."
              />
            </div>
          </div>
        </Card>

        <Card title="نص الخبر المنسَّق (العربية)">
          <RichEditor
            label="المحتوى"
            value={data.body}
            onChange={(v) => setData("body", v)}
            error={e.body}
            hint="يمكنك تنسيق العناوين والقوائم والروابط والصور المضمّنة كما في تفاصيل المجالات."
          />
        </Card>

        <Card title="الترجمة الإنجليزية والتركية">
          <TranslationFields
            fields={[
              { key: "title", label: "عنوان الخبر" },
              { key: "summary", label: "موجز الخبر", multiline: true },
              { key: "body", label: "نص الخبر", rich: true },
            ]}
            value={data.translations}
            onChange={(t) => setData("translations", t)}
            errors={e}
          />
        </Card>

        <SubmitBar processing={form.processing} label={n ? "حفظ التعديلات" : "نشر الخبر"} />
      </form>
    </AdminLayout>
  );
}
