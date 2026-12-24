"use client";

import { useCallback, useState } from "react";
import { Phone, Link2, Check, Share2 } from "lucide-react";
import type { ProjectCardData, Settings } from "@/lib/types";
import { projectWhatsAppHref, telLink, siteUrl } from "@/lib/utils";
import { trackEvent } from "@/lib/track";
import { WhatsAppIcon } from "./icons";

/** أزرار التواصل والمشاركة الخاصة بصفحة المشروع */
export function ProjectActions({
  settings,
  project,
  shareUrl: shareUrlProp,
}: {
  settings: Settings;
  project: Pick<ProjectCardData, "id" | "slug" | "title">;
  shareUrl?: string;
}) {
  const [copied, setCopied] = useState(false);
  const shareUrl = shareUrlProp || `${siteUrl()}/projects/${project.slug}`;
  const waHref = projectWhatsAppHref(settings, project);

  const copy = useCallback(async () => {
    try {
      if (navigator.clipboard?.writeText) {
        await navigator.clipboard.writeText(shareUrl);
      } else {
        const ta = document.createElement("textarea");
        ta.value = shareUrl;
        ta.style.position = "fixed";
        ta.style.opacity = "0";
        document.body.appendChild(ta);
        ta.select();
        document.execCommand("copy");
        ta.remove();
      }
      setCopied(true);
      trackEvent({ projectSlug: project.slug }, "share");
      setTimeout(() => setCopied(false), 2200);
    } catch {
      /* تجاهل */
    }
  }, [project.slug, shareUrl]);

  const nativeShare = useCallback(async () => {
    if (typeof navigator.share !== "function") return;
    try {
      await navigator.share({ title: project.title, url: shareUrl });
      trackEvent({ projectSlug: project.slug }, "share");
    } catch {
      /* ألغى المستخدم */
    }
  }, [project.slug, project.title, shareUrl]);

  return (
    <div className="space-y-3">
      <a
        href={waHref}
        target="_blank"
        rel="noopener noreferrer"
        onClick={() => trackEvent({ projectSlug: project.slug }, "whatsapp_click")}
        className="btn btn-whatsapp btn-lg w-full"
      >
        <WhatsAppIcon className="size-5" />
        استفسر عن المشروع عبر واتساب
      </a>

      <div className="grid grid-cols-2 gap-2.5">
        <a
          href={telLink(settings.phone_primary)}
          onClick={() => trackEvent({ projectSlug: project.slug }, "call_click")}
          className="btn btn-outline"
        >
          <Phone className="size-4 text-brand" />
          اتصل بالمكتب
        </a>
        <button type="button" onClick={copy} className="btn btn-dark">
          {copied ? <Check className="size-4 text-emerald-400" /> : <Link2 className="size-4" />}
          {copied ? "تم نسخ الرابط" : "نسخ الرابط"}
        </button>
      </div>

      {typeof navigator !== "undefined" && typeof navigator.share === "function" && (
        <button type="button" onClick={nativeShare} className="btn btn-outline w-full">
          <Share2 className="size-4" />
          مشاركة المشروع
        </button>
      )}

      {settings.phone_primary && (
        <p className="text-center text-[12px] text-ink/50">
          هاتف المكتب:{" "}
          <a href={telLink(settings.phone_primary)} dir="ltr" className="font-bold text-ink/75 hover:text-brand">
            {settings.phone_primary}
          </a>
        </p>
      )}
    </div>
  );
}
