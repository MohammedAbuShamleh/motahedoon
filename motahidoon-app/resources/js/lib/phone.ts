/* ---------- الهاتف ----------
   الرقم يُكتب في حقل عربي (من اليمين)، فتنتهي «+» أحياناً في آخره:
   «905530827711+» — ورابط tel: بها في آخره لا يتّصل من الموبايل
   (2026-12-04). الصيغة الدولية «+» واحدة في أوّله أيّاً كان موضعها
   حين كُتب، والرابط أرقام فقط بعدها. */

/** الرقم للعرض: «+» في أوّله إن وُجدت في أيّ موضع، وبقية الكتابة كما هي. */
export function displayPhone(raw: string): string {
  const v = raw.trim();
  return v.includes("+") ? `+${v.replace(/\+/g, "").trim()}` : v;
}

/** رابط الاتّصال: tel: ثم «+» إن كانت، ثم الأرقام وحدها. */
export function telHref(raw: string): string {
  const digits = raw.replace(/\D/g, "");
  return `tel:${raw.includes("+") ? "+" : ""}${digits}`;
}
