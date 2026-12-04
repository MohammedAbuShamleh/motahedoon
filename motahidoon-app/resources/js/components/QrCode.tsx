import { forwardRef, useMemo } from "react";
import QRCode from "qrcode";

/* رمز QR مرسوم SVG من بيانات الرمز نفسها — لا صورة تُرفع ولا مكتبة رسم:
   مسار واحد لكلّ الوحدات الداكنة، بهامش هادئ (4 وحدات) كما يشترطه المعيار
   لتقرأه الكاميرات. تصحيح أخطاء M: يحتمل خدشاً أو طيّاً في المطبوع. */

interface Props {
  value: string;
  /** لون الوحدات والخلفية — الحبري على الورق افتراضاً (أعلى تباين للمسح) */
  fg?: string;
  bg?: string;
  className?: string;
  title?: string;
}

export const QrCode = forwardRef<SVGSVGElement, Props>(function QrCode(
  { value, fg = "#1A1A1A", bg = "#FFFFFF", className, title },
  ref,
) {
  const { size, path } = useMemo(() => {
    const qr = QRCode.create(value, { errorCorrectionLevel: "M" });
    const n = qr.modules.size;
    const data = qr.modules.data;
    let d = "";
    for (let y = 0; y < n; y++) {
      for (let x = 0; x < n; x++) {
        if (data[y * n + x]) d += `M${x + 4} ${y + 4}h1v1h-1z`;
      }
    }
    return { size: n + 8, path: d };
  }, [value]);

  return (
    <svg ref={ref} xmlns="http://www.w3.org/2000/svg" viewBox={`0 0 ${size} ${size}`}
      shapeRendering="crispEdges" className={className} role="img" aria-label={title}>
      {title && <title>{title}</title>}
      <rect width={size} height={size} fill={bg} />
      <path d={path} fill={fg} />
    </svg>
  );
});
