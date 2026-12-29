import { useEffect, useState } from 'react';
import { useAuth } from '@/contexts/AuthContext';
import type { ResumeDetail } from '@/types/api';
import { formatDateShort } from '@/utils/format';

export function AtsLivePreview({ resume }: { resume: ResumeDetail }) {
  const { accessToken } = useAuth();
  const [photoObjectUrl, setPhotoObjectUrl] = useState<string | null>(null);

  const pi = resume.personalInformation;

  useEffect(() => {
    let active = true;
    let createdUrl: string | null = null;

    if (!pi.hasPhoto || !pi.photoUrl || !accessToken) {
      setPhotoObjectUrl(null);
      return;
    }

    const separator = pi.photoUrl.includes('?') ? '&' : '?';
    const versionedPhotoUrl = `${pi.photoUrl}${separator}v=${encodeURIComponent(resume.updatedAt)}`;

    fetch(versionedPhotoUrl, {
      headers: { Authorization: `Bearer ${accessToken}` },
      credentials: 'include',
    })
      .then((res) => (res.ok ? res.blob() : null))
      .then((blob) => {
        if (active && blob) {
          createdUrl = URL.createObjectURL(blob);
          setPhotoObjectUrl(createdUrl);
        }
      })
      .catch(() => {
        if (active) setPhotoObjectUrl(null);
      });

    return () => {
      active = false;
      if (createdUrl) {
        URL.revokeObjectURL(createdUrl);
      }
    };
  }, [pi.hasPhoto, pi.photoUrl, resume.updatedAt, accessToken]);

  const contactItems = [
    pi.email,
    pi.phone,
    [pi.city, pi.country].filter(Boolean).join(', '),
    pi.linkedinUrl,
    pi.portfolioUrl,
  ].filter((v): v is string => Boolean(v && v.trim() !== ''));

  const fontStyle = resume.fontFamily === 'Arial' ? 'Arial, Helvetica, sans-serif' : 'Calibri, "DM Sans", sans-serif';
  const presentLabel = resume.locale === 'en' ? 'Present' : 'Présent';

  return (
    <div
      className="ats-print-sheet mx-auto w-full max-w-[760px] rounded-lg border border-slate-200 bg-white p-8 text-slate-900 shadow-sm"
      style={{ fontFamily: fontStyle, fontSize: `${resume.fontSizePt}pt`, lineHeight: 1.45 }}
    >
      {/* Header block — single column ATS structure, photo visual-only */}
      <div className="flex items-start justify-between gap-6 border-b border-slate-200 pb-4">
        <div className="min-w-0 flex-1">
          <h2 className="text-2xl font-bold tracking-tight" style={{ color: resume.accentColor }}>
            {pi.fullName || 'Votre Nom Complet'}
          </h2>
          {pi.professionalTitle && (
            <p className="mt-0.5 text-base font-semibold text-slate-700">{pi.professionalTitle}</p>
          )}
          {contactItems.length > 0 && (
            <p className="mt-2 text-xs text-slate-600">{contactItems.join(' | ')}</p>
          )}
        </div>
        {photoObjectUrl && (
          <div className="shrink-0 text-right">
            <img
              src={photoObjectUrl}
              alt="Portrait du candidat"
              className="h-20 w-20 rounded-md border border-slate-200 object-cover"
            />
            <span className="mt-1 block text-[10px] text-slate-400">Aperçu uniquement</span>
          </div>
        )}
      </div>

      {/* Ordered single-column ATS sections */}
      <div className="mt-5 space-y-5">
        {resume.sections
          .filter((s) => s.isVisible)
          .map((section) => (
            <section key={section.id} className="space-y-2">
              <h3
                className="border-b border-slate-200 pb-1 text-xs font-bold uppercase tracking-wider"
                style={{ color: resume.accentColor }}
              >
                {section.title}
              </h3>

              {section.type === 'SUMMARY' && (
                <p className="text-slate-800 whitespace-pre-line">
                  {pi.summary || 'Ajoutez un résumé professionnel factuel.'}
                </p>
              )}

              {section.type === 'EXPERIENCE' && (
                <div className="space-y-3">
                  {resume.experiences.map((exp) => (
                    <div key={exp.id}>
                      <div className="flex flex-wrap items-baseline justify-between gap-2">
                        <p className="font-semibold text-slate-900">
                          {exp.jobTitle} <span className="font-normal italic text-slate-700">— {exp.companyName}</span>
                        </p>
                        <p className="text-xs text-slate-500 tabular-nums">
                          {formatDateShort(exp.startDate)} – {exp.isCurrent ? presentLabel : formatDateShort(exp.endDate)}
                          {exp.location ? ` · ${exp.location}` : ''}
                        </p>
                      </div>
                      {exp.description && <p className="mt-1 text-slate-700">{exp.description}</p>}
                      {exp.achievements.length > 0 && (
                        <ul className="mt-1 list-disc pl-5 text-slate-700 space-y-0.5">
                          {exp.achievements.map((ach, idx) => (
                            <li key={idx}>{ach}</li>
                          ))}
                        </ul>
                      )}
                    </div>
                  ))}
                </div>
              )}

              {section.type === 'EDUCATION' && (
                <div className="space-y-2">
                  {resume.educations.map((edu) => (
                    <div key={edu.id} className="flex flex-wrap items-baseline justify-between gap-2">
                      <div>
                        <p className="font-semibold text-slate-900">
                          {edu.degree}
                          {edu.fieldOfStudy ? ` — ${edu.fieldOfStudy}` : ''}
                        </p>
                        <p className="text-xs text-slate-600">{edu.institution}</p>
                      </div>
                      <p className="text-xs text-slate-500 tabular-nums">
                        {edu.startDate.slice(0, 4)} – {edu.isCurrent ? presentLabel : edu.endDate?.slice(0, 4) ?? ''}
                      </p>
                    </div>
                  ))}
                </div>
              )}

              {section.type === 'SKILL' && (
                <p className="text-slate-800">
                  {resume.skills.map((s) => s.name).join(' · ') || 'Aucune compétence saisie.'}
                </p>
              )}

              {section.type === 'CERTIFICATION' && (
                <ul className="space-y-1 text-slate-800">
                  {resume.certifications.map((c) => (
                    <li key={c.id}>
                      <span className="font-semibold">{c.name}</span> — {c.issuer}
                      {c.credentialId ? ` (ID: ${c.credentialId})` : ''}
                    </li>
                  ))}
                </ul>
              )}

              {section.type === 'LANGUAGE' && (
                <p className="text-slate-800">
                  {resume.languages.map((l) => `${l.name} (${l.proficiency})`).join(' · ')}
                </p>
              )}

              {section.type === 'PROJECT' && (
                <div className="space-y-2">
                  {resume.projects.map((p) => (
                    <div key={p.id}>
                      <p className="font-semibold text-slate-900">
                        {p.name}
                        {p.role ? ` — ${p.role}` : ''}
                      </p>
                      {p.description && <p className="text-slate-700">{p.description}</p>}
                    </div>
                  ))}
                </div>
              )}

              {(section.type === 'ACHIEVEMENT' || section.type === 'INTEREST') && section.customItems.length > 0 && (
                <ul className="list-disc pl-5 text-slate-700 space-y-0.5">
                  {section.customItems.map((item, idx) => (
                    <li key={idx}>{item}</li>
                  ))}
                </ul>
              )}
            </section>
          ))}
      </div>
    </div>
  );
}
