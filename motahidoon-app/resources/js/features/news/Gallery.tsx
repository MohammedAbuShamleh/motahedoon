import { useCallback, useEffect, useRef, useState } from "react";
import { useSite, useU } from "@/lib/site";
import type { NewsImage } from "@/types";

/* معرض صور الخبر — واحد لكلّ اللغات، بألوانه.
   شبكة تُبرز الصورة الأولى، ونقرة تفتح العارض: أسهم، Esc، وسحب على اللمس.
   الاتجاه يتبع اللغة: في العربية «التالية» إلى اليسار. */
export function NewsGallery({ images, title }: { images: NewsImage[]; title: string }) {
  const U = useU();
  const { locale } = useSite();
  const rtl = locale === "ar";
  const [open, setOpen] = useState<number | null>(null);
  const dialog = useRef<HTMLDialogElement>(null);
  const touchX = useRef<number | null>(null);

  const count = images.length;
  const go = useCallback((d: 1 | -1) =>
    setOpen((i) => (i === null ? i : (i + d + count) % count)), [count]);

  useEffect(() => {
    const el = dialog.current;
    if (!el) return;
    if (open !== null && !el.open) el.showModal();
    if (open === null && el.open) el.close();
  }, [open]);

  useEffect(() => {
    if (open === null) return;
    const onKey = (e: KeyboardEvent) => {
      if (e.key === "ArrowLeft") go(rtl ? 1 : -1);
      else if (e.key === "ArrowRight") go(rtl ? -1 : 1);
    };
    window.addEventListener("keydown", onKey);
    document.documentElement.classList.add("is-locked");
    return () => {
      window.removeEventListener("keydown", onKey);
      document.documentElement.classList.remove("is-locked");
    };
  }, [open, go, rtl]);

  if (count === 0) return null;
  const shown = open === null ? null : images[open];

  return (
    <section className="ngal" aria-label={U("صور الخبر")}>
      <header className="ngal__head">
        <h2 className="ngal__h">{U("صور الخبر")}</h2>
        <span className="ngal__count">{count}</span>
      </header>

      <ul className={`ngal__grid ngal__grid--n${Math.min(count, 5)}`}>
        {images.map((img, i) => (
          <li key={img.url} className="ngal__item">
            <button type="button" className="ngal__btn" onClick={() => setOpen(i)}
              aria-label={`${U("عرض الصورة")} ${i + 1} / ${count}`}>
              <img src={img.url} alt="" loading="lazy" decoding="async"
                width={img.width ?? undefined} height={img.height ?? undefined} />
            </button>
          </li>
        ))}
      </ul>

      <dialog ref={dialog} className="nlb" aria-label={title}
        onClose={() => setOpen(null)}
        onClick={(e) => { if (e.target === e.currentTarget) setOpen(null); }}
        onTouchStart={(e) => { touchX.current = e.touches[0]?.clientX ?? null; }}
        onTouchEnd={(e) => {
          const start = touchX.current;
          const end = e.changedTouches[0]?.clientX;
          touchX.current = null;
          if (start == null || end == null || Math.abs(end - start) < 48) return;
          // السحب نحو اليسار يكشف ما على اليمين: التالية في اللاتينية، السابقة في العربية
          go((end < start) !== rtl ? 1 : -1);
        }}>
        {shown && (
          <figure className="nlb__fig">
            <img src={shown.url} alt={`${title} — ${open! + 1} / ${count}`} />
            <figcaption className="nlb__cap">{open! + 1} / {count}</figcaption>
          </figure>
        )}
        <button type="button" className="nlb__close" onClick={() => setOpen(null)} aria-label={U("إغلاق")}>
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" /></svg>
        </button>
        {count > 1 && (
          <>
            <button type="button" className="nlb__nav nlb__nav--prev" onClick={() => go(-1)} aria-label={U("الصورة السابقة")}>
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6" /></svg>
            </button>
            <button type="button" className="nlb__nav nlb__nav--next" onClick={() => go(1)} aria-label={U("الصورة التالية")}>
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 6l-6 6 6 6" /></svg>
            </button>
          </>
        )}
      </dialog>
    </section>
  );
}
