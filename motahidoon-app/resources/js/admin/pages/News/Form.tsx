import { Head, useForm } from "@inertiajs/react";
import { useEffect, useMemo, type FormEvent } from "react";
import { AdminLayout } from "../../components/AdminLayout";
import { RichEditor } from "../../components/RichEditor";
import { TranslationFields } from "../../components/TranslationFields";
import {
  Button,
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
  fileInputClass,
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
  images: GalleryImage[];
  translations: Translations;
};

type GalleryImage = { id: number; url: string };

/* معرض صور الخبر: يُرفع مرّة واحدة ويظهر في كلّ اللغات، بألوانه.
   الموجودة تُرتَّب وتُعلَّم للحذف، والجديدة تُلحَق آخر المعرض عند الحفظ. */
function GalleryField({ current, order, removed, files, onOrder, onRemoved, onFiles, error }: {
  current: GalleryImage[]; order: number[]; removed: number[]; files: File[];
  onOrder: (ids: number[]) => void; onRemoved: (ids: number[]) => void; onFiles: (f: File[]) => void;
  error?: string;
}) {
  const byId = useMemo(() => new Map(current.map((i) => [i.id, i])), [current]);
  const previews = useMemo(() => files.map((f) => URL.createObjectURL(f)), [files]);
  useEffect(() => () => previews.forEach((u) => URL.revokeObjectURL(u)), [previews]);

  const move = (i: number, d: -1 | 1) => {
    const next = [...order];
    const j = i + d;
    if (j < 0 || j >= next.length) return;
    [next[i], next[j]] = [next[j], next[i]];
    onOrder(next);
  };
  const toggle = (id: number) =>
    onRemoved(removed.includes(id) ? removed.filter((x) => x !== id) : [...removed, id]);

  const tile = "relative overflow-hidden rounded-lg border border-rule bg-paper";

  return (
    <Field as="div" label="صور الخبر" error={error}
      hint="تُرفع هنا مرّة واحدة وتظهر في العربية والإنجليزية والتركية معاً، بألوانها. لا تُدرج الصور داخل نصّ كلّ لغة.">
      <div className="space-y-4">
        {(order.length > 0 || files.length > 0) && (
          <ul className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
            {order.map((id, i) => {
              const img = byId.get(id);
              if (!img) return null;
              const off = removed.includes(id);
              return (
                <li key={id} className={tile}>
                  <img src={img.url} alt="" className={`aspect-[4/3] w-full object-cover transition ${off ? "opacity-30" : ""}`} />
                  <span className="absolute start-2 top-2 rounded bg-ink/80 px-1.5 text-xs font-bold text-paper">{i + 1}</span>
                  <div className="flex items-center justify-between gap-1 border-t border-rule p-1.5">
                    <div className="flex gap-1">
                      <Button size="sm" variant="secondary" aria-label="تقديم" disabled={i === 0} onClick={() => move(i, -1)}>→</Button>
                      <Button size="sm" variant="secondary" aria-label="تأخير" disabled={i === order.length - 1} onClick={() => move(i, 1)}>←</Button>
                    </div>
                    <Button size="sm" variant="secondary" onClick={() => toggle(id)} className={off ? "" : "text-red"}>
                      {off ? "تراجع" : "حذف"}
                    </Button>
                  </div>
                </li>
              );
            })}
            {previews.map((u, i) => (
              <li key={u} className={`${tile} border-dashed border-green`}>
                <img src={u} alt="" className="aspect-[4/3] w-full object-cover" />
                <div className="flex items-center justify-between gap-1 border-t border-rule p-1.5 text-xs font-bold text-green">
                  جديدة — تُرفع عند الحفظ
                  <Button size="sm" variant="secondary" onClick={() => onFiles(files.filter((_, k) => k !== i))}>إلغاء</Button>
                </div>
              </li>
            ))}
          </ul>
        )}
        <input type="file" multiple accept="image/jpeg,image/png,image/webp" aria-label="إضافة صور"
          onChange={(ev) => { onFiles([...files, ...Array.from(ev.target.files ?? [])]); ev.target.value = ""; }}
          className={fileInputClass} />
      </div>
    </Field>
  );
}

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
    images: [] as File[],
    image_order: (n?.images ?? []).map((i) => i.id),
    remove_images: [] as number[],
    translations: n?.translations ?? emptyTranslations(["title", "summary", "body"]),
  });

  const { data, setData } = form;

  // بعد حفظ ناجح يتغيّر المعرض في الخادم: تُصفَّر الإضافات والحذف ويُؤخذ ترتيبه الجديد.
  // المفتاح معرّفات الصور لا مرجع المصفوفة — خطأ تحقّق يعيد الخصائص نفسها فلا تضيع الصور المختارة
  const galleryKey = (n?.images ?? []).map((i) => i.id).join(",");
  useEffect(() => {
    form.setData((d) => ({ ...d, images: [], remove_images: [], image_order: galleryKey ? galleryKey.split(",").map(Number) : [] }));
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [galleryKey]);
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

        <Card title="معرض الصور (لكلّ اللغات)">
          <GalleryField
            current={n?.images ?? []}
            order={data.image_order}
            removed={data.remove_images}
            files={data.images}
            onOrder={(ids) => setData("image_order", ids)}
            onRemoved={(ids) => setData("remove_images", ids)}
            onFiles={(f) => setData("images", f)}
            error={e.images ?? Object.entries(e).find(([k]) => k.startsWith("images."))?.[1]}
          />
        </Card>

        <Card title="نص الخبر المنسَّق (العربية)">
          <RichEditor
            label="المحتوى"
            value={data.body}
            onChange={(v) => setData("body", v)}
            error={e.body}
            images={false}
            hint="العناوين والقوائم والروابط والجداول. الصور تُضاف في «معرض الصور» أعلاه فتظهر في كلّ اللغات."
          />
        </Card>

        <Card title="الترجمة الإنجليزية والتركية">
          <TranslationFields
            fields={[
              { key: "title", label: "عنوان الخبر" },
              { key: "summary", label: "موجز الخبر", multiline: true },
              { key: "body", label: "نص الخبر", rich: true, images: false },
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
