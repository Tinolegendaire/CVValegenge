import { useEffect, useState } from 'react';
import { useNavigate, useParams } from 'react-router-dom';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { exportApi, resumeApi, templateApi } from '@/api/endpoints';
import { ApiError } from '@/api/client';
import { useAuth } from '@/contexts/AuthContext';
import { useNotify } from '@/contexts/NotificationContext';
import { triggerBlobDownload } from '@/services/download';
import { Button } from '@/components/Button';
import { FormInput, FormTextarea } from '@/components/FormField';
import { ErrorBanner, SkeletonRows } from '@/components/StateViews';
import { AtsLivePreview } from '@/features/editor/AtsLivePreview';
import { AiAssistantPanel } from '@/features/editor/AiAssistantPanel';
import { formatDateShort } from '@/utils/format';
import type { ResumeDetail, ResumeSection, SectionType } from '@/types/api';
import { ArrowDown, ArrowUp, Download, History, Languages, Plus, Sparkles, Trash2 } from 'lucide-react';

type EditorTab =
  | 'PERSONAL'
  | 'EXPERIENCE'
  | 'EDUCATION'
  | 'SKILLS'
  | 'CREDENTIALS'
  | 'SECTIONS'
  | 'DESIGN'
  | 'VERSIONS'
  | 'AI'
  | 'ATS_SIM';

export function ResumeEditorPage() {
  const { id } = useParams<{ id: string }>();
  const navigate = useNavigate();
  const { t } = useTranslation();
  const queryClient = useQueryClient();
  const { user, reloadUser } = useAuth();
  const { notify } = useNotify();

  const [activeTab, setActiveTab] = useState<EditorTab>('PERSONAL');
  const [draft, setDraft] = useState<ResumeDetail | null>(null);
  const [saveState, setSaveState] = useState<'idle' | 'saving' | 'saved'>('idle');
  const [isTranslating, setIsTranslating] = useState(false);
  const [versionLabel, setVersionLabel] = useState('');
  const [atsSimulation, setAtsSimulation] = useState<{
    extractedPlainText: string;
    technicalChecksPassed: boolean;
    structuralIssues: string[];
    disclaimer: string;
  } | null>(null);

  const resumeQuery = useQuery({
    queryKey: ['resume', id],
    queryFn: () => resumeApi.get(id!),
    enabled: Boolean(id),
  });

  const templatesQuery = useQuery({
    queryKey: ['user-templates'],
    queryFn: () => templateApi.listForUser(),
  });

  const versionsQuery = useQuery({
    queryKey: ['resume-versions', id],
    queryFn: () => resumeApi.listVersions(id!),
    enabled: Boolean(id) && activeTab === 'VERSIONS',
  });

  useEffect(() => {
    if (resumeQuery.data) {
      setDraft(resumeQuery.data);
    }
  }, [resumeQuery.data]);

  const updateMetaMutation = useMutation({
    mutationFn: (payload: Record<string, unknown>) => resumeApi.update(id!, payload),
    onMutate: () => setSaveState('saving'),
    onSuccess: (updated) => {
      queryClient.setQueryData(['resume', id], updated);
      setSaveState('saved');
    },
    onError: (err) => {
      setSaveState('idle');
      notify(err instanceof ApiError ? err.message : 'Erreur d\'enregistrement.', 'error');
    },
  });

  const handleSavePersonalInfo = () => {
    if (!draft) return;
    updateMetaMutation.mutate({
      title: draft.title,
      targetRole: draft.targetRole,
      locale: draft.locale,
      personalInformation: draft.personalInformation,
    });
  };

  const handleSyncExperiences = async () => {
    if (!draft) return;
    setSaveState('saving');
    try {
      const updated = await resumeApi.syncExperiences(draft.id, draft.experiences);
      queryClient.setQueryData(['resume', id], updated);
      setSaveState('saved');
      notify('Expériences enregistrées.', 'success');
    } catch (err) {
      setSaveState('idle');
      notify(err instanceof ApiError ? err.message : 'Erreur.', 'error');
    }
  };

  const handleSyncEducations = async () => {
    if (!draft) return;
    setSaveState('saving');
    try {
      const updated = await resumeApi.syncEducations(draft.id, draft.educations);
      queryClient.setQueryData(['resume', id], updated);
      setSaveState('saved');
      notify('Formations enregistrées.', 'success');
    } catch (err) {
      setSaveState('idle');
      notify(err instanceof ApiError ? err.message : 'Erreur.', 'error');
    }
  };

  const handleSyncSkills = async () => {
    if (!draft) return;
    setSaveState('saving');
    try {
      const updated = await resumeApi.syncSkills(draft.id, draft.skills);
      queryClient.setQueryData(['resume', id], updated);
      setSaveState('saved');
      notify('Compétences enregistrées.', 'success');
    } catch (err) {
      setSaveState('idle');
      notify(err instanceof ApiError ? err.message : 'Erreur.', 'error');
    }
  };

  const handleSyncCredentials = async () => {
    if (!draft) return;
    setSaveState('saving');
    try {
      const updated = await resumeApi.syncCredentials(draft.id, {
        certifications: draft.certifications,
        languages: draft.languages,
        projects: draft.projects,
      });
      queryClient.setQueryData(['resume', id], updated);
      setSaveState('saved');
      notify('Certifications, langues et projets enregistrés.', 'success');
    } catch (err) {
      setSaveState('idle');
      notify(err instanceof ApiError ? err.message : 'Erreur.', 'error');
    }
  };

  const handleSyncSections = async (sections: ResumeSection[]) => {
    if (!draft) return;
    setSaveState('saving');
    try {
      const updated = await resumeApi.syncSections(draft.id, sections);
      queryClient.setQueryData(['resume', id], updated);
      setSaveState('saved');
    } catch (err) {
      setSaveState('idle');
      notify(err instanceof ApiError ? err.message : 'Erreur.', 'error');
    }
  };

  const handleExport = async (format: 'pdf' | 'docx') => {
    if (!draft) return;
    try {
      const { blob, filename } = await exportApi.exportDocument(draft.id, format);
      triggerBlobDownload(blob, filename);
      notify(`Export ${format.toUpperCase()} généré et vérifié.`, 'success');
    } catch (err) {
      notify(err instanceof ApiError ? err.message : 'Échec de l\'export.', 'error');
    }
  };

  const handleRunSimulator = async () => {
    if (!draft) return;
    try {
      const res = await exportApi.simulateAts(draft.id);
      setAtsSimulation(res);
    } catch (err) {
      notify(err instanceof ApiError ? err.message : 'Simulateur réservé au forfait Premium.', 'error');
    }
  };

  const handlePhotoUpload = async (file: File | undefined) => {
    if (!file || !draft) return;
    try {
      await resumeApi.uploadPhoto(draft.id, file);
      await queryClient.invalidateQueries({ queryKey: ['resume', id] });
      notify('Photo ajoutée à l\'aperçu visuel (exclue des exports ATS).', 'success');
    } catch (err) {
      notify(err instanceof ApiError ? err.message : 'Téléversement refusé.', 'error');
    }
  };

  const handleTranslate = async () => {
    if (!draft || isTranslating) return;
    const targetLocale: 'en' | 'fr' = draft.locale === 'en' ? 'fr' : 'en';
    setIsTranslating(true);
    try {
      const created = await resumeApi.translate(draft.id, targetLocale);
      await queryClient.invalidateQueries({ queryKey: ['resumes'] });
      await reloadUser();
      notify(created.notice, created.translationMode === 'llm' ? 'success' : 'info');
      navigate(`/app/resumes/${created.id}`);
    } catch (err) {
      notify(
        err instanceof ApiError ? err.message : 'Impossible de convertir ce CV.',
        'error'
      );
    } finally {
      setIsTranslating(false);
    }
  };

  if (resumeQuery.isLoading || !draft) {
    return <SkeletonRows rows={8} />;
  }

  if (resumeQuery.isError) {
    return <ErrorBanner message="Impossible de charger ce CV." onRetry={() => resumeQuery.refetch()} />;
  }

  const completionSteps = [
    Boolean(draft.personalInformation.fullName && draft.personalInformation.email),
    Boolean(draft.personalInformation.summary),
    draft.experiences.length > 0,
    draft.educations.length > 0,
    draft.skills.length > 0,
  ];
  const completionPct = Math.round((completionSteps.filter(Boolean).length / completionSteps.length) * 100);

  const tabs: Array<{ key: EditorTab; label: string }> = [
    { key: 'PERSONAL', label: 'Coordonnées & Résumé' },
    { key: 'EXPERIENCE', label: 'Expériences' },
    { key: 'EDUCATION', label: 'Formations' },
    { key: 'SKILLS', label: 'Compétences' },
    { key: 'CREDENTIALS', label: 'Langues / Certifs / Projets' },
    { key: 'SECTIONS', label: 'Sections & Ordre' },
    { key: 'DESIGN', label: 'Modèle & Style' },
    { key: 'VERSIONS', label: 'Versions' },
    { key: 'AI', label: 'Assistant IA' },
    { key: 'ATS_SIM', label: 'Simulateur ATS' },
  ];

  const moveSection = (index: number, delta: -1 | 1) => {
    const next = [...draft.sections];
    const targetIdx = index + delta;
    const itemA = next[index];
    const itemB = next[targetIdx];
    if (!itemA || !itemB) return;
    next[index] = itemB;
    next[targetIdx] = itemA;
    const reordered = next.map((s, i) => ({ ...s, position: i }));
    setDraft({ ...draft, sections: reordered });
    void handleSyncSections(reordered);
  };

  const addMissingSection = (type: SectionType) => {
    const labels: Record<SectionType, string> = {
      SUMMARY: 'Profil Professionnel',
      EXPERIENCE: 'Expériences Professionnelles',
      EDUCATION: 'Formation',
      SKILL: 'Compétences',
      CERTIFICATION: 'Certifications',
      LANGUAGE: 'Langues',
      PROJECT: 'Projets',
      ACHIEVEMENT: 'Réalisations',
      INTEREST: 'Centres d\'intérêt',
    };
    const next: ResumeSection[] = [
      ...draft.sections,
      {
        id: `temp_${Date.now()}`,
        type,
        title: labels[type],
        position: draft.sections.length,
        isVisible: true,
        customItems: [],
      },
    ];
    setDraft({ ...draft, sections: next });
    void handleSyncSections(next);
  };

  return (
    <div className="space-y-6">
      {/* Editor Toolbar */}
      <div className="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <div className="flex items-center gap-3">
            <h1 className="font-display text-xl font-bold text-slate-900">{draft.title}</h1>
            <span className="font-mono text-xs text-slate-500 tabular-nums">
              Complétude {completionPct} % ·{' '}
              {saveState === 'saving' ? 'Enregistrement…' : saveState === 'saved' ? 'Enregistré' : `v${draft.currentVersion}`}
            </span>
          </div>
          <p className="mt-1 text-xs text-slate-500">
            Modèle : {draft.template.name} · Police {draft.fontFamily} {draft.fontSizePt}pt · Langue : {draft.locale.toUpperCase()} · 1 colonne ATS
          </p>
        </div>

        <div className="flex flex-wrap items-center gap-2.5">
          <Button
            variant="secondary"
            size="sm"
            loading={isTranslating}
            onClick={() => void handleTranslate()}
          >
            <Languages className="h-3.5 w-3.5" aria-hidden="true" />
            {isTranslating
              ? t('editor.converting')
              : draft.locale === 'en'
                ? t('editor.convertToFrench')
                : t('editor.convertToEnglish')}
          </Button>
          <Button variant="secondary" size="sm" onClick={() => handleExport('docx')}>
            <Download className="h-3.5 w-3.5" aria-hidden="true" />
            Exporter DOCX
          </Button>
          <Button size="sm" onClick={() => handleExport('pdf')}>
            <Download className="h-3.5 w-3.5" aria-hidden="true" />
            Exporter PDF
          </Button>
        </div>
      </div>

      {/* Step Navigation Tabs */}
      <div className="flex flex-wrap gap-1.5 rounded-xl border border-slate-200 bg-white p-2">
        {tabs.map((tab) => (
          <button
            key={tab.key}
            type="button"
            onClick={() => setActiveTab(tab.key)}
            className={`rounded-lg px-3 py-1.5 text-xs font-medium whitespace-nowrap transition-colors ${
              activeTab === tab.key ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
            }`}
          >
            {tab.label}
          </button>
        ))}
      </div>

      {/* Main Split: Form Left / Live Preview Right */}
      <div className="grid gap-6 xl:grid-cols-12">
        <div className="rounded-xl border border-slate-200 bg-white p-6 xl:col-span-6 space-y-5">
          {activeTab === 'PERSONAL' && (
            <div className="space-y-4">
              <h2 className="font-display text-base font-semibold text-slate-900">
                Informations personnelles & Résumé
              </h2>
              <div className="grid gap-4 sm:grid-cols-2">
                <FormInput
                  label="Nom du fichier / CV"
                  htmlFor="ed-doc-title"
                  value={draft.title}
                  onChange={(e) => setDraft({ ...draft, title: e.target.value })}
                />
                <FormInput
                  label="Nom complet"
                  htmlFor="ed-fullname"
                  value={draft.personalInformation.fullName}
                  onChange={(e) =>
                    setDraft({
                      ...draft,
                      personalInformation: { ...draft.personalInformation, fullName: e.target.value },
                    })
                  }
                />
                <FormInput
                  label="Titre professionnel"
                  htmlFor="ed-role"
                  value={draft.personalInformation.professionalTitle}
                  onChange={(e) =>
                    setDraft({
                      ...draft,
                      personalInformation: { ...draft.personalInformation, professionalTitle: e.target.value },
                    })
                  }
                />
                <FormInput
                  label="E-mail de contact"
                  htmlFor="ed-email"
                  type="email"
                  value={draft.personalInformation.email}
                  onChange={(e) =>
                    setDraft({
                      ...draft,
                      personalInformation: { ...draft.personalInformation, email: e.target.value },
                    })
                  }
                />
                <FormInput
                  label="Téléphone"
                  htmlFor="ed-phone"
                  value={draft.personalInformation.phone}
                  onChange={(e) =>
                    setDraft({
                      ...draft,
                      personalInformation: { ...draft.personalInformation, phone: e.target.value },
                    })
                  }
                />
                <FormInput
                  label="Ville"
                  htmlFor="ed-city"
                  value={draft.personalInformation.city}
                  onChange={(e) =>
                    setDraft({
                      ...draft,
                      personalInformation: { ...draft.personalInformation, city: e.target.value },
                    })
                  }
                />
                <FormInput
                  label="Pays"
                  htmlFor="ed-country"
                  value={draft.personalInformation.country}
                  onChange={(e) =>
                    setDraft({
                      ...draft,
                      personalInformation: { ...draft.personalInformation, country: e.target.value },
                    })
                  }
                />
                <FormInput
                  label="LinkedIn (URL)"
                  htmlFor="ed-linkedin"
                  value={draft.personalInformation.linkedinUrl ?? ''}
                  onChange={(e) =>
                    setDraft({
                      ...draft,
                      personalInformation: { ...draft.personalInformation, linkedinUrl: e.target.value },
                    })
                  }
                />
              </div>

              <FormTextarea
                label="Résumé professionnel"
                htmlFor="ed-summary"
                rows={4}
                value={draft.personalInformation.summary}
                onChange={(e) =>
                  setDraft({
                    ...draft,
                    personalInformation: { ...draft.personalInformation, summary: e.target.value },
                  })
                }
              />

              {/* Optional Photo (Visual only) */}
              <div className="rounded-lg border border-slate-200 bg-slate-50 p-4 space-y-2">
                <p className="text-xs font-medium text-slate-800">Photo facultative (aperçu visuel uniquement)</p>
                <p className="text-xs text-slate-600">
                  La photo est réencodée et stockée hors zone publique. Elle est automatiquement exclue des exports DOCX et PDF ATS.
                </p>
                <div className="flex flex-wrap items-center gap-3 pt-1">
                  <input
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    aria-label="Téléverser une photo"
                    onChange={(e) => handlePhotoUpload(e.target.files?.[0])}
                    className="text-xs text-slate-600"
                  />
                  {draft.personalInformation.hasPhoto && (
                    <Button
                      size="sm"
                      variant="secondary"
                      onClick={async () => {
                        await resumeApi.deletePhoto(draft.id);
                        await queryClient.invalidateQueries({ queryKey: ['resume', id] });
                      }}
                    >
                      Retirer la photo
                    </Button>
                  )}
                </div>
              </div>

              <div className="flex justify-end">
                <Button onClick={handleSavePersonalInfo} loading={updateMetaMutation.isPending}>
                  Enregistrer les coordonnées
                </Button>
              </div>
            </div>
          )}

          {activeTab === 'EXPERIENCE' && (
            <div className="space-y-4">
              <div className="flex items-center justify-between">
                <h2 className="font-display text-base font-semibold text-slate-900">Expériences professionnelles</h2>
                <Button
                  size="sm"
                  variant="secondary"
                  onClick={() =>
                    setDraft({
                      ...draft,
                      experiences: [
                        {
                          id: `tmp_${Date.now()}`,
                          jobTitle: '',
                          companyName: '',
                          location: '',
                          startDate: '2024-01-01',
                          endDate: null,
                          isCurrent: true,
                          description: '',
                          achievements: [],
                          position: 0,
                        },
                        ...draft.experiences,
                      ],
                    })
                  }
                >
                  <Plus className="h-3.5 w-3.5" aria-hidden="true" />
                  Ajouter
                </Button>
              </div>

              {draft.experiences.map((exp, idx) => (
                <div key={exp.id} className="rounded-lg border border-slate-200 p-4 space-y-3">
                  <div className="flex justify-between items-center">
                    <span className="text-xs font-medium text-slate-500">Expérience {idx + 1}</span>
                    <button
                      type="button"
                      onClick={() =>
                        setDraft({ ...draft, experiences: draft.experiences.filter((_, i) => i !== idx) })
                      }
                      className="text-xs text-red-700 hover:underline"
                    >
                      Supprimer
                    </button>
                  </div>
                  <div className="grid gap-3 sm:grid-cols-2">
                    <FormInput
                      label="Poste"
                      htmlFor={`exp-title-${idx}`}
                      value={exp.jobTitle}
                      onChange={(e) => {
                        const copy = [...draft.experiences];
                        copy[idx] = { ...exp, jobTitle: e.target.value };
                        setDraft({ ...draft, experiences: copy });
                      }}
                    />
                    <FormInput
                      label="Entreprise"
                      htmlFor={`exp-comp-${idx}`}
                      value={exp.companyName}
                      onChange={(e) => {
                        const copy = [...draft.experiences];
                        copy[idx] = { ...exp, companyName: e.target.value };
                        setDraft({ ...draft, experiences: copy });
                      }}
                    />
                    <FormInput
                      label="Date de début"
                      htmlFor={`exp-start-${idx}`}
                      type="date"
                      value={exp.startDate}
                      onChange={(e) => {
                        const copy = [...draft.experiences];
                        copy[idx] = { ...exp, startDate: e.target.value };
                        setDraft({ ...draft, experiences: copy });
                      }}
                    />
                    <FormInput
                      label="Date de fin"
                      htmlFor={`exp-end-${idx}`}
                      type="date"
                      disabled={exp.isCurrent}
                      value={exp.endDate ?? ''}
                      onChange={(e) => {
                        const copy = [...draft.experiences];
                        copy[idx] = { ...exp, endDate: e.target.value || null };
                        setDraft({ ...draft, experiences: copy });
                      }}
                    />
                  </div>
                  <label className="flex items-center gap-2 text-xs text-slate-700">
                    <input
                      type="checkbox"
                      checked={exp.isCurrent}
                      onChange={(e) => {
                        const copy = [...draft.experiences];
                        copy[idx] = { ...exp, isCurrent: e.target.checked, endDate: e.target.checked ? null : exp.endDate };
                        setDraft({ ...draft, experiences: copy });
                      }}
                    />
                    Poste actuel (en cours)
                  </label>
                  <FormTextarea
                    label="Description"
                    htmlFor={`exp-desc-${idx}`}
                    rows={2}
                    value={exp.description}
                    onChange={(e) => {
                      const copy = [...draft.experiences];
                      copy[idx] = { ...exp, description: e.target.value };
                      setDraft({ ...draft, experiences: copy });
                    }}
                  />
                  <FormTextarea
                    label="Réalisations clés (une par ligne)"
                    htmlFor={`exp-ach-${idx}`}
                    rows={2}
                    value={exp.achievements.join('\n')}
                    onChange={(e) => {
                      const copy = [...draft.experiences];
                      copy[idx] = { ...exp, achievements: e.target.value.split('\n') };
                      setDraft({ ...draft, experiences: copy });
                    }}
                  />
                </div>
              ))}

              <div className="flex justify-end">
                <Button onClick={handleSyncExperiences}>Enregistrer les expériences</Button>
              </div>
            </div>
          )}

          {activeTab === 'EDUCATION' && (
            <div className="space-y-4">
              <div className="flex items-center justify-between">
                <h2 className="font-display text-base font-semibold text-slate-900">Formations</h2>
                <Button
                  size="sm"
                  variant="secondary"
                  onClick={() =>
                    setDraft({
                      ...draft,
                      educations: [
                        ...draft.educations,
                        {
                          id: `tmp_${Date.now()}`,
                          degree: '',
                          institution: '',
                          fieldOfStudy: '',
                          startDate: '2020-09-01',
                          endDate: '2022-06-30',
                          isCurrent: false,
                          description: '',
                          position: draft.educations.length,
                        },
                      ],
                    })
                  }
                >
                  <Plus className="h-3.5 w-3.5" aria-hidden="true" />
                  Ajouter
                </Button>
              </div>

              {draft.educations.map((edu, idx) => (
                <div key={edu.id} className="rounded-lg border border-slate-200 p-4 space-y-3">
                  <div className="grid gap-3 sm:grid-cols-2">
                    <FormInput
                      label="Diplôme"
                      htmlFor={`edu-deg-${idx}`}
                      value={edu.degree}
                      onChange={(e) => {
                        const copy = [...draft.educations];
                        copy[idx] = { ...edu, degree: e.target.value };
                        setDraft({ ...draft, educations: copy });
                      }}
                    />
                    <FormInput
                      label="Établissement"
                      htmlFor={`edu-inst-${idx}`}
                      value={edu.institution}
                      onChange={(e) => {
                        const copy = [...draft.educations];
                        copy[idx] = { ...edu, institution: e.target.value };
                        setDraft({ ...draft, educations: copy });
                      }}
                    />
                    <FormInput
                      label="Début"
                      htmlFor={`edu-start-${idx}`}
                      type="date"
                      value={edu.startDate}
                      onChange={(e) => {
                        const copy = [...draft.educations];
                        copy[idx] = { ...edu, startDate: e.target.value };
                        setDraft({ ...draft, educations: copy });
                      }}
                    />
                    <FormInput
                      label="Fin"
                      htmlFor={`edu-end-${idx}`}
                      type="date"
                      value={edu.endDate ?? ''}
                      onChange={(e) => {
                        const copy = [...draft.educations];
                        copy[idx] = { ...edu, endDate: e.target.value || null };
                        setDraft({ ...draft, educations: copy });
                      }}
                    />
                  </div>
                  <button
                    type="button"
                    onClick={() => setDraft({ ...draft, educations: draft.educations.filter((_, i) => i !== idx) })}
                    className="text-xs text-red-700 hover:underline"
                  >
                    Retirer cette formation
                  </button>
                </div>
              ))}

              <div className="flex justify-end">
                <Button onClick={handleSyncEducations}>Enregistrer les formations</Button>
              </div>
            </div>
          )}

          {activeTab === 'SKILLS' && (
            <div className="space-y-4">
              <div className="flex items-center justify-between">
                <h2 className="font-display text-base font-semibold text-slate-900">Compétences</h2>
                <Button
                  size="sm"
                  variant="secondary"
                  onClick={() =>
                    setDraft({
                      ...draft,
                      skills: [
                        ...draft.skills,
                        { id: `tmp_${Date.now()}`, name: '', category: 'Technique', level: 'Avancé', position: draft.skills.length },
                      ],
                    })
                  }
                >
                  <Plus className="h-3.5 w-3.5" aria-hidden="true" />
                  Ajouter
                </Button>
              </div>

              <div className="space-y-2">
                {draft.skills.map((sk, idx) => (
                  <div key={sk.id} className="grid grid-cols-12 items-center gap-2">
                    <input
                      aria-label="Nom de compétence"
                      value={sk.name}
                      onChange={(e) => {
                        const copy = [...draft.skills];
                        copy[idx] = { ...sk, name: e.target.value };
                        setDraft({ ...draft, skills: copy });
                      }}
                      placeholder="Ex. Symfony 7"
                      className="col-span-5 rounded-lg border border-slate-300 px-3 py-1.5 text-sm"
                    />
                    <input
                      aria-label="Catégorie"
                      value={sk.category}
                      onChange={(e) => {
                        const copy = [...draft.skills];
                        copy[idx] = { ...sk, category: e.target.value };
                        setDraft({ ...draft, skills: copy });
                      }}
                      className="col-span-5 rounded-lg border border-slate-300 px-3 py-1.5 text-sm"
                    />
                    <button
                      type="button"
                      aria-label="Supprimer compétence"
                      onClick={() => setDraft({ ...draft, skills: draft.skills.filter((_, i) => i !== idx) })}
                      className="col-span-2 flex justify-center rounded p-1.5 text-red-700 hover:bg-red-50"
                    >
                      <Trash2 className="h-4 w-4" />
                    </button>
                  </div>
                ))}
              </div>

              <div className="flex justify-end">
                <Button onClick={handleSyncSkills}>Enregistrer les compétences</Button>
              </div>
            </div>
          )}

          {activeTab === 'CREDENTIALS' && (
            <div className="space-y-6">
              <div>
                <div className="flex items-center justify-between">
                  <h3 className="font-display text-sm font-semibold text-slate-900">Langues</h3>
                  <Button
                    size="sm"
                    variant="secondary"
                    onClick={() =>
                      setDraft({
                        ...draft,
                        languages: [...draft.languages, { id: `tmp_${Date.now()}`, name: '', proficiency: 'B2', position: draft.languages.length }],
                      })
                    }
                  >
                    Ajouter langue
                  </Button>
                </div>
                <div className="mt-3 space-y-2">
                  {draft.languages.map((lang, idx) => (
                    <div key={lang.id} className="grid grid-cols-12 gap-2">
                      <input
                        value={lang.name}
                        placeholder="Langue"
                        onChange={(e) => {
                          const copy = [...draft.languages];
                          copy[idx] = { ...lang, name: e.target.value };
                          setDraft({ ...draft, languages: copy });
                        }}
                        className="col-span-5 rounded-lg border border-slate-300 px-3 py-1.5 text-sm"
                      />
                      <input
                        value={lang.proficiency}
                        placeholder="Niveau (C1, Natif...)"
                        onChange={(e) => {
                          const copy = [...draft.languages];
                          copy[idx] = { ...lang, proficiency: e.target.value };
                          setDraft({ ...draft, languages: copy });
                        }}
                        className="col-span-5 rounded-lg border border-slate-300 px-3 py-1.5 text-sm"
                      />
                      <button
                        type="button"
                        onClick={() => setDraft({ ...draft, languages: draft.languages.filter((_, i) => i !== idx) })}
                        className="col-span-2 text-xs text-red-700"
                      >
                        Retirer
                      </button>
                    </div>
                  ))}
                </div>
              </div>

              <div>
                <div className="flex items-center justify-between">
                  <h3 className="font-display text-sm font-semibold text-slate-900">Certifications</h3>
                  <Button
                    size="sm"
                    variant="secondary"
                    onClick={() =>
                      setDraft({
                        ...draft,
                        certifications: [
                          ...draft.certifications,
                          { id: `tmp_${Date.now()}`, name: '', issuer: '', issuedAt: null, expiresAt: null, credentialId: null, position: draft.certifications.length },
                        ],
                      })
                    }
                  >
                    Ajouter certification
                  </Button>
                </div>
                <div className="mt-3 space-y-2">
                  {draft.certifications.map((cert, idx) => (
                    <div key={cert.id} className="grid grid-cols-12 gap-2">
                      <input
                        value={cert.name}
                        placeholder="Certification"
                        onChange={(e) => {
                          const copy = [...draft.certifications];
                          copy[idx] = { ...cert, name: e.target.value };
                          setDraft({ ...draft, certifications: copy });
                        }}
                        className="col-span-5 rounded-lg border border-slate-300 px-3 py-1.5 text-sm"
                      />
                      <input
                        value={cert.issuer}
                        placeholder="Organisme"
                        onChange={(e) => {
                          const copy = [...draft.certifications];
                          copy[idx] = { ...cert, issuer: e.target.value };
                          setDraft({ ...draft, certifications: copy });
                        }}
                        className="col-span-5 rounded-lg border border-slate-300 px-3 py-1.5 text-sm"
                      />
                      <button
                        type="button"
                        onClick={() => setDraft({ ...draft, certifications: draft.certifications.filter((_, i) => i !== idx) })}
                        className="col-span-2 text-xs text-red-700"
                      >
                        Retirer
                      </button>
                    </div>
                  ))}
                </div>
              </div>

              <div className="flex justify-end">
                <Button onClick={handleSyncCredentials}>Enregistrer langues & certifications</Button>
              </div>
            </div>
          )}

          {activeTab === 'SECTIONS' && (
            <div className="space-y-4">
              <h2 className="font-display text-base font-semibold text-slate-900">Ordre et visibilité des sections</h2>
              <div className="space-y-2">
                {draft.sections.map((sec, idx) => (
                  <div key={sec.id} className="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2">
                    <div className="flex items-center gap-3">
                      <input
                        type="checkbox"
                        checked={sec.isVisible}
                        onChange={(e) => {
                          const next = [...draft.sections];
                          next[idx] = { ...sec, isVisible: e.target.checked };
                          setDraft({ ...draft, sections: next });
                          void handleSyncSections(next);
                        }}
                      />
                      <span className="text-sm font-medium text-slate-800">{sec.title}</span>
                    </div>
                    <div className="flex items-center gap-1">
                      <button
                        type="button"
                        disabled={idx === 0}
                        onClick={() => moveSection(idx, -1)}
                        aria-label="Monter la section"
                        className="rounded p-1 text-slate-600 hover:bg-slate-100 disabled:opacity-30"
                      >
                        <ArrowUp className="h-4 w-4" />
                      </button>
                      <button
                        type="button"
                        disabled={idx === draft.sections.length - 1}
                        onClick={() => moveSection(idx, 1)}
                        aria-label="Descendre la section"
                        className="rounded p-1 text-slate-600 hover:bg-slate-100 disabled:opacity-30"
                      >
                        <ArrowDown className="h-4 w-4" />
                      </button>
                    </div>
                  </div>
                ))}
              </div>
              <div className="flex flex-wrap gap-2 pt-2">
                {(['CERTIFICATION', 'PROJECT', 'ACHIEVEMENT', 'INTEREST'] as SectionType[])
                  .filter((t) => !draft.sections.some((s) => s.type === t))
                  .map((t) => (
                    <Button key={t} size="sm" variant="secondary" onClick={() => addMissingSection(t)}>
                      + {t}
                    </Button>
                  ))}
              </div>
            </div>
          )}

          {activeTab === 'DESIGN' && (
            <div className="space-y-4">
              <h2 className="font-display text-base font-semibold text-slate-900">Modèle ATS et typographie contrôlée</h2>
              <div className="space-y-1.5">
                <label htmlFor="design-tpl" className="block text-sm font-medium text-slate-800">
                  Modèle
                </label>
                <select
                  id="design-tpl"
                  value={draft.template.code}
                  onChange={(e) => updateMetaMutation.mutate({ templateCode: e.target.value })}
                  className="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
                >
                  {(templatesQuery.data?.items ?? []).map((tpl) => (
                    <option key={tpl.code} value={tpl.code} disabled={tpl.isAccessible === false}>
                      {tpl.name} ({tpl.requiredTier})
                    </option>
                  ))}
                </select>
              </div>

              <div className="grid gap-4 sm:grid-cols-2">
                <div className="space-y-1.5">
                  <label htmlFor="design-font" className="block text-sm font-medium text-slate-800">
                    Police standard ATS
                  </label>
                  <select
                    id="design-font"
                    value={draft.fontFamily}
                    onChange={(e) => updateMetaMutation.mutate({ fontFamily: e.target.value })}
                    className="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
                  >
                    {draft.template.allowedFonts.map((f) => (
                      <option key={f} value={f}>{f}</option>
                    ))}
                  </select>
                </div>

                <div className="space-y-1.5">
                  <label htmlFor="design-size" className="block text-sm font-medium text-slate-800">
                    Taille (10–12 pt)
                  </label>
                  <select
                    id="design-size"
                    value={draft.fontSizePt}
                    onChange={(e) => updateMetaMutation.mutate({ fontSizePt: Number(e.target.value) })}
                    className="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
                  >
                    <option value={10}>10 pt</option>
                    <option value={11}>11 pt</option>
                    <option value={12}>12 pt</option>
                  </select>
                </div>
              </div>

              <div>
                <p className="text-sm font-medium text-slate-800">Couleur d'accentuation autorisée</p>
                <div className="mt-2 flex gap-3">
                  {draft.template.allowedColors.map((hex) => (
                    <button
                      key={hex}
                      type="button"
                      onClick={() => updateMetaMutation.mutate({ accentColor: hex })}
                      aria-label={`Choisir la couleur ${hex}`}
                      className={`h-8 w-8 rounded-full border-2 ${
                        draft.accentColor === hex ? 'border-blue-800 ring-2 ring-blue-300' : 'border-slate-300'
                      }`}
                      style={{ backgroundColor: hex }}
                    />
                  ))}
                </div>
              </div>
            </div>
          )}

          {activeTab === 'VERSIONS' && (
            <div className="space-y-4">
              <h2 className="font-display text-base font-semibold text-slate-900">Historique des versions</h2>
              <form
                onSubmit={async (e) => {
                  e.preventDefault();
                  await resumeApi.createVersion(draft.id, versionLabel || 'Sauvegarde manuelle');
                  setVersionLabel('');
                  await queryClient.invalidateQueries({ queryKey: ['resume-versions', id] });
                  await queryClient.invalidateQueries({ queryKey: ['resume', id] });
                  notify('Version sauvegardée.', 'success');
                }}
                className="flex gap-2"
              >
                <input
                  value={versionLabel}
                  onChange={(e) => setVersionLabel(e.target.value)}
                  placeholder="Libellé de version (ex. Version offre Stripe)"
                  className="flex-1 rounded-lg border border-slate-300 px-3 py-1.5 text-sm"
                />
                <Button type="submit" size="sm">
                  <History className="h-3.5 w-3.5" aria-hidden="true" />
                  Créer instantané
                </Button>
              </form>

              <ul className="divide-y divide-slate-100">
                {(versionsQuery.data?.items ?? []).map((v) => (
                  <li key={v.id} className="flex items-center justify-between py-2.5 text-sm">
                    <div>
                      <span className="font-mono font-medium text-slate-900">v{v.versionNumber}</span> · {v.label}
                      <span className="ml-2 text-xs text-slate-500">{formatDateShort(v.createdAt)}</span>
                    </div>
                    <Button
                      size="sm"
                      variant="secondary"
                      onClick={async () => {
                        const restored = await resumeApi.restoreVersion(draft.id, v.id);
                        queryClient.setQueryData(['resume', id], restored);
                        notify(`Version v${v.versionNumber} restaurée.`, 'success');
                      }}
                    >
                      Restaurer
                    </Button>
                  </li>
                ))}
              </ul>
            </div>
          )}

          {activeTab === 'AI' && (
            <div>
              <div className="mb-4 flex items-center gap-2">
                <Sparkles className="h-4 w-4 text-blue-800" aria-hidden="true" />
                <h2 className="font-display text-base font-semibold text-slate-900">Assistant de rédaction IA</h2>
              </div>
              {!user?.subscription.features.ai_assistant && user?.subscription.planCode === 'FREE' ? (
                <p className="text-sm text-slate-600">
                  L'assistant IA avancé est inclus dans les forfaits Pro et Premium (quotas limités en Gratuit).
                </p>
              ) : null}
              <AiAssistantPanel resumeId={draft.id} />
            </div>
          )}

          {activeTab === 'ATS_SIM' && (
            <div className="space-y-4">
              <h2 className="font-display text-base font-semibold text-slate-900">Simulateur de lecture ATS (Premium)</h2>
              <p className="text-xs leading-relaxed text-slate-600">
                Inspectez le texte brut réellement extrait de votre PDF généré et repérez les éventuels problèmes de structure.
              </p>
              <Button onClick={handleRunSimulator}>Lancer l'extraction PDF brute</Button>
              {atsSimulation && (
                <div className="space-y-3 pt-2">
                  <div className="rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs text-slate-700">
                    {atsSimulation.disclaimer}
                  </div>
                  {atsSimulation.structuralIssues.length > 0 && (
                    <ul className="list-disc pl-5 text-xs text-amber-800 space-y-1">
                      {atsSimulation.structuralIssues.map((iss, i) => (
                        <li key={i}>{iss}</li>
                      ))}
                    </ul>
                  )}
                  <pre className="max-h-80 overflow-auto rounded-lg border border-slate-200 bg-slate-900 p-4 font-mono text-xs text-slate-100 whitespace-pre-wrap">
                    {atsSimulation.extractedPlainText}
                  </pre>
                </div>
              )}
            </div>
          )}
        </div>

        {/* Live Preview Panel */}
        <div className="xl:col-span-6">
          <div className="sticky top-6 space-y-3">
            <div className="flex items-center justify-between text-xs text-slate-500">
              <span>Aperçu temps réel · Format A4 mono-colonne</span>
              <span>Photo masquée automatiquement dans DOCX/PDF</span>
            </div>
            <AtsLivePreview resume={draft} />
          </div>
        </div>
      </div>
    </div>
  );
}
