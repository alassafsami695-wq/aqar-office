"use client";

import { storePath } from "@/lib/store-path";
import { useId, useState, type FormEvent } from "react";
import { Send, CheckCircle2, AlertCircle, Loader2 } from "lucide-react";
import { cn } from "@/lib/utils";

type LeadSource = "contact_form" | "property_inquiry" | "project_inquiry" | "vehicle_inquiry" | "other";

interface LeadFormProps {
  source?: LeadSource;
  propertyCode?: string;
  projectSlug?: string;
  vehicleCode?: string;
  defaultMessage?: string;
  title?: string;
  subtitle?: string;
  submitLabel?: string;
  className?: string;
  compact?: boolean;
}

type FieldErrors = Partial<Record<"name" | "phone" | "message", string>>;

export function LeadForm({
  source = "contact_form",
  propertyCode,
  projectSlug,
  vehicleCode,
  defaultMessage = "",
  title,
  subtitle,
  submitLabel = "أرسل الطلب",
  className = "",
  compact = false,
}: LeadFormProps) {
  const uid = useId();
  const [name, setName] = useState("");
  const [phone, setPhone] = useState("");
  const [message, setMessage] = useState(defaultMessage);
  const [website, setWebsite] = useState(""); // Honeypot
  const [status, setStatus] = useState<"idle" | "sending" | "success" | "error">("idle");
  const [serverMessage, setServerMessage] = useState("");
  const [fieldErrors, setFieldErrors] = useState<FieldErrors>({});

  async function handleSubmit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    if (status === "sending") return;

    setStatus("sending");
    setFieldErrors({});
    setServerMessage("");

    try {
      const res = await fetch(storePath("/api/v1/leads"), {
        method: "POST",
        headers: { "Content-Type": "application/json", Accept: "application/json" },
        body: JSON.stringify({
          name: name.trim(),
          phone: phone.trim(),
          message: message.trim() || null,
          property_code: propertyCode || null,
          project_slug: projectSlug || null,
          vehicle_code: vehicleCode || null,
          source,
          website,
        }),
      });

      const json = (await res.json().catch(() => null)) as
        | { data?: { message?: string }; message?: string; errors?: Record<string, string[]> }
        | null;

      if (res.ok) {
        setStatus("success");
        setServerMessage(json?.data?.message || "تم إرسال طلبك بنجاح، سيتواصل معك فريق المكتب قريباً.");
        return;
      }

      if (res.status === 422 && json?.errors) {
        const next: FieldErrors = {};
        if (json.errors.name?.[0]) next.name = json.errors.name[0];
        if (json.errors.phone?.[0]) next.phone = json.errors.phone[0];
        if (json.errors.message?.[0]) next.message = json.errors.message[0];
        setFieldErrors(next);
        setStatus("error");
        setServerMessage(json.errors.name?.[0] || json.errors.phone?.[0] || "يرجى التحقق من البيانات المدخلة.");
        return;
      }

      if (res.status === 429) {
        setStatus("error");
        setServerMessage("تم إرسال طلبات كثيرة خلال فترة قصيرة. يرجى المحاولة بعد دقيقة.");
        return;
      }

      setStatus("error");
      setServerMessage("تعذّر إرسال الطلب حالياً. يرجى المحاولة مجدداً أو التواصل عبر واتساب.");
    } catch {
      setStatus("error");
      setServerMessage("تعذّر الاتصال بالخادم. تأكد من اتصالك بالإنترنت وحاول مجدداً.");
    }
  }

  function resetForm() {
    setName("");
    setPhone("");
    setMessage(defaultMessage);
    setStatus("idle");
    setServerMessage("");
    setFieldErrors({});
  }

  if (status === "success") {
    return (
      <div className={cn("card flex flex-col items-center p-6 text-center sm:p-8", className)}>
        <div className="grid size-16 place-items-center rounded-full bg-emerald-50 text-emerald-600">
          <CheckCircle2 className="size-9" />
        </div>
        <h3 className="mt-4 text-lg font-extrabold text-ink">شكراً لثقتك بنا!</h3>
        <p className="mt-2 max-w-sm text-sm leading-7 text-ink/65">{serverMessage}</p>
        <button type="button" onClick={resetForm} className="btn btn-outline btn-sm mt-5">
          إرسال طلب آخر
        </button>
      </div>
    );
  }

  return (
    <form
      onSubmit={handleSubmit}
      noValidate
      className={cn("card p-5 sm:p-6", className)}
      aria-label={title || "نموذج التواصل"}
    >
      {(title || subtitle) && (
        <div className="mb-4">
          {title && <h3 className="text-lg font-extrabold text-ink">{title}</h3>}
          {subtitle && <p className="mt-1 text-[13px] leading-6 text-ink/55">{subtitle}</p>}
        </div>
      )}

      {status === "error" && serverMessage && (
        <div
          role="alert"
          className="mb-4 flex items-start gap-2 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-[13px] font-semibold leading-6 text-rose-700"
        >
          <AlertCircle className="mt-0.5 size-4 shrink-0" />
          <span>{serverMessage}</span>
        </div>
      )}

      <div className={cn("grid gap-4", compact ? "grid-cols-1" : "sm:grid-cols-2")}>
        <div>
          <label htmlFor={`${uid}-name`} className="label">
            الاسم الكامل <span className="text-rose-500">*</span>
          </label>
          <input
            id={`${uid}-name`}
            name="name"
            type="text"
            required
            minLength={2}
            maxLength={120}
            autoComplete="name"
            value={name}
            onChange={(e) => setName(e.target.value)}
            placeholder="مثال: أحمد الحلبي"
            className={cn("field", fieldErrors.name && "!border-rose-400")}
            aria-invalid={Boolean(fieldErrors.name)}
            aria-describedby={fieldErrors.name ? `${uid}-name-err` : undefined}
          />
          {fieldErrors.name && (
            <p id={`${uid}-name-err`} className="mt-1.5 text-xs font-semibold text-rose-600">
              {fieldErrors.name}
            </p>
          )}
        </div>

        <div>
          <label htmlFor={`${uid}-phone`} className="label">
            رقم الهاتف <span className="text-rose-500">*</span>
          </label>
          <input
            id={`${uid}-phone`}
            name="phone"
            type="tel"
            required
            inputMode="tel"
            autoComplete="tel"
            dir="ltr"
            value={phone}
            onChange={(e) => setPhone(e.target.value)}
            placeholder="+963 9XX XXX XXX"
            className={cn("field text-right", fieldErrors.phone && "!border-rose-400")}
            aria-invalid={Boolean(fieldErrors.phone)}
            aria-describedby={fieldErrors.phone ? `${uid}-phone-err` : undefined}
          />
          {fieldErrors.phone && (
            <p id={`${uid}-phone-err`} className="mt-1.5 text-xs font-semibold text-rose-600">
              {fieldErrors.phone}
            </p>
          )}
        </div>
      </div>

      <div className="mt-4">
        <label htmlFor={`${uid}-message`} className="label">
          رسالتك {compact ? "" : <span className="font-normal text-ink/40">(اختياري)</span>}
        </label>
        <textarea
          id={`${uid}-message`}
          name="message"
          rows={compact ? 3 : 4}
          maxLength={2000}
          value={message}
          onChange={(e) => setMessage(e.target.value)}
          placeholder="اكتب استفسارك أو تفاصيل العقار الذي تبحث عنه..."
          className="field resize-y leading-7"
        />
      </div>

      {/* مصيدة الروبوتات — مخفية عن المستخدمين */}
      <div className="sr-only" aria-hidden="true">
        <label htmlFor={`${uid}-website`}>موقع إلكتروني</label>
        <input
          id={`${uid}-website`}
          name="website"
          type="text"
          tabIndex={-1}
          autoComplete="off"
          value={website}
          onChange={(e) => setWebsite(e.target.value)}
        />
      </div>

      <button type="submit" disabled={status === "sending"} className="btn btn-primary mt-4 w-full btn-lg">
        {status === "sending" ? (
          <>
            <Loader2 className="size-4 animate-spin" />
            جارٍ الإرسال...
          </>
        ) : (
          <>
            <Send className="size-4" />
            {submitLabel}
          </>
        )}
      </button>

      <p className="mt-3 text-center text-[11.5px] leading-5 text-ink/45">
        بياناتك سرية ولن تُستخدم إلا للتواصل معك بخصوص طلبك.
      </p>
    </form>
  );
}
