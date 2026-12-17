import { useEffect, useState } from 'react';
import { Link, useNavigate, useSearchParams } from 'react-router-dom';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { authApi } from '@/api/endpoints';
import { ApiError } from '@/api/client';
import { useAuth } from '@/contexts/AuthContext';
import { useNotify } from '@/contexts/NotificationContext';
import { loginSchema, registerSchema, type LoginFormValues, type RegisterFormValues } from '@/schemas/forms';
import { Button } from '@/components/Button';
import { FormInput } from '@/components/FormField';

export function LoginPage() {
  const { login } = useAuth();
  const navigate = useNavigate();
  const [serverError, setServerError] = useState<string | null>(null);

  const {
    register,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm<LoginFormValues>({
    resolver: zodResolver(loginSchema),
  });

  const onSubmit = async (values: LoginFormValues) => {
    setServerError(null);
    try {
      await login(values.email, values.password);
      navigate('/app');
    } catch (err) {
      setServerError(err instanceof ApiError ? err.message : 'Erreur de connexion.');
    }
  };

  return (
    <div className="mx-auto max-w-md px-6 py-16">
      <div className="rounded-xl border border-slate-200 bg-white p-8">
        <h1 className="font-display text-2xl font-bold text-slate-900">Connexion</h1>
        <p className="mt-1.5 text-sm text-slate-600">
          Accédez à vos CV et analyses d'offres.
        </p>

        {serverError && (
          <div role="alert" className="mt-4 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm text-red-800">
            {serverError}
          </div>
        )}

        <form onSubmit={handleSubmit(onSubmit)} className="mt-6 space-y-4" noValidate>
          <FormInput
            label="Adresse e-mail"
            htmlFor="login-email"
            type="email"
            autoComplete="email"
            error={errors.email?.message}
            {...register('email')}
          />
          <FormInput
            label="Mot de passe"
            htmlFor="login-password"
            type="password"
            autoComplete="current-password"
            error={errors.password?.message}
            {...register('password')}
          />
          <div className="flex justify-end">
            <Link to="/forgot-password" className="text-xs font-medium text-blue-800 hover:underline">
              Mot de passe oublié ?
            </Link>
          </div>
          <Button type="submit" className="w-full" loading={isSubmitting}>
            Se connecter
          </Button>
        </form>

        <p className="mt-6 text-center text-sm text-slate-600">
          Pas encore de compte ?{' '}
          <Link to="/register" className="font-medium text-blue-800 hover:underline">
            Créer un compte
          </Link>
        </p>
      </div>
    </div>
  );
}

export function RegisterPage() {
  const { notify } = useNotify();
  const [serverError, setServerError] = useState<string | null>(null);
  const [submittedMessage, setSubmittedMessage] = useState<string | null>(null);

  const {
    register,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm<RegisterFormValues>({
    resolver: zodResolver(registerSchema),
    defaultValues: {
      locale: 'fr',
      aiConsent: false,
    },
  });

  const onSubmit = async (values: RegisterFormValues) => {
    setServerError(null);
    try {
      const res = await authApi.register(values);
      setSubmittedMessage(res.message);
      notify('Demande d\'inscription enregistrée.', 'success');
    } catch (err) {
      setServerError(err instanceof ApiError ? err.message : 'Erreur lors de l\'inscription.');
    }
  };

  return (
    <div className="mx-auto max-w-lg px-6 py-16">
      <div className="rounded-xl border border-slate-200 bg-white p-8">
        <h1 className="font-display text-2xl font-bold text-slate-900">Créer un compte</h1>
        <p className="mt-1.5 text-sm text-slate-600">
          Démarrez avec 3 modèles gratuits optimisés pour les ATS.
        </p>

        {submittedMessage ? (
          <div className="mt-6 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
            <p className="font-medium">{submittedMessage}</p>
            <Link to="/login" className="mt-3 inline-block text-xs font-semibold text-emerald-800 underline">
              Retour à la page de connexion
            </Link>
          </div>
        ) : (
          <form onSubmit={handleSubmit(onSubmit)} className="mt-6 space-y-4" noValidate>
            {serverError && (
              <div role="alert" className="rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm text-red-800">
                {serverError}
              </div>
            )}

            <div className="grid gap-4 sm:grid-cols-2">
              <FormInput
                label="Prénom"
                htmlFor="reg-first"
                error={errors.firstName?.message}
                {...register('firstName')}
              />
              <FormInput
                label="Nom"
                htmlFor="reg-last"
                error={errors.lastName?.message}
                {...register('lastName')}
              />
            </div>

            <FormInput
              label="Adresse e-mail"
              htmlFor="reg-email"
              type="email"
              autoComplete="email"
              error={errors.email?.message}
              {...register('email')}
            />

            <FormInput
              label="Mot de passe"
              htmlFor="reg-password"
              type="password"
              autoComplete="new-password"
              hint="12 caractères minimum avec majuscule, minuscule, chiffre et caractère spécial."
              error={errors.password?.message}
              {...register('password')}
            />

            <label className="flex items-start gap-2.5 text-sm text-slate-700">
              <input type="checkbox" className="mt-1 rounded border-slate-300" {...register('acceptTerms')} />
              <span>
                J'accepte les <Link to="/legal/terms" className="text-blue-800 underline">conditions d'utilisation</Link> et la{' '}
                <Link to="/legal/privacy" className="text-blue-800 underline">politique de confidentialité RGPD</Link>.
              </span>
            </label>
            {errors.acceptTerms && <p className="text-xs font-medium text-red-700">{errors.acceptTerms.message}</p>}

            <label className="flex items-start gap-2.5 text-sm text-slate-700">
              <input type="checkbox" className="mt-1 rounded border-slate-300" {...register('aiConsent')} />
              <span>
                J'autorise le traitement ponctuel des textes de mon CV par le fournisseur IA configuré pour la reformulation (facultatif).
              </span>
            </label>

            <Button type="submit" className="w-full" loading={isSubmitting}>
              Créer mon compte
            </Button>
          </form>
        )}
      </div>
    </div>
  );
}

export function VerifyEmailPage() {
  const [params] = useSearchParams();
  const token = params.get('token') ?? '';
  const [status, setStatus] = useState<'loading' | 'ok' | 'error'>('loading');
  const [message, setMessage] = useState('');

  useEffect(() => {
    if (!token) {
      setStatus('error');
      setMessage('Jeton de vérification manquant.');
      return;
    }

    authApi
      .verifyEmail(token)
      .then((res) => {
        setStatus('ok');
        setMessage(res.message);
      })
      .catch((err) => {
        setStatus('error');
        setMessage(err instanceof ApiError ? err.message : 'Vérification impossible.');
      });
  }, [token]);

  return (
    <div className="mx-auto max-w-md px-6 py-16">
      <div className="rounded-xl border border-slate-200 bg-white p-8 text-center">
        <h1 className="font-display text-xl font-bold text-slate-900">Vérification d'adresse e-mail</h1>
        <p className="mt-3 text-sm text-slate-600">{status === 'loading' ? 'Vérification en cours…' : message}</p>
        {status !== 'loading' && (
          <Link to="/login" className="mt-6 inline-block rounded-lg bg-blue-800 px-4 py-2 text-sm font-medium text-white">
            Aller à la connexion
          </Link>
        )}
      </div>
    </div>
  );
}

export function ForgotPasswordPage() {
  const [email, setEmail] = useState('');
  const [sentMessage, setSentMessage] = useState<string | null>(null);
  const [loading, setLoading] = useState(false);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setLoading(true);
    try {
      const res = await authApi.forgotPassword(email);
      setSentMessage(res.message);
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="mx-auto max-w-md px-6 py-16">
      <div className="rounded-xl border border-slate-200 bg-white p-8">
        <h1 className="font-display text-xl font-bold text-slate-900">Mot de passe oublié</h1>
        {sentMessage ? (
          <p className="mt-4 text-sm text-slate-700">{sentMessage}</p>
        ) : (
          <form onSubmit={handleSubmit} className="mt-5 space-y-4">
            <FormInput
              label="Adresse e-mail"
              htmlFor="forgot-email"
              type="email"
              required
              value={email}
              onChange={(e) => setEmail(e.target.value)}
            />
            <Button type="submit" className="w-full" loading={loading}>
              Envoyer le lien
            </Button>
          </form>
        )}
      </div>
    </div>
  );
}

export function ResetPasswordPage() {
  const [params] = useSearchParams();
  const token = params.get('token') ?? '';
  const navigate = useNavigate();
  const { notify } = useNotify();
  const [password, setPassword] = useState('');
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(false);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setError(null);
    setLoading(true);
    try {
      await authApi.resetPassword(token, password);
      notify('Mot de passe réinitialisé.', 'success');
      navigate('/login');
    } catch (err) {
      setError(err instanceof ApiError ? err.message : 'Erreur lors de la réinitialisation.');
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="mx-auto max-w-md px-6 py-16">
      <div className="rounded-xl border border-slate-200 bg-white p-8">
        <h1 className="font-display text-xl font-bold text-slate-900">Nouveau mot de passe</h1>
        {error && (
          <div role="alert" className="mt-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800">
            {error}
          </div>
        )}
        <form onSubmit={handleSubmit} className="mt-5 space-y-4">
          <FormInput
            label="Nouveau mot de passe"
            htmlFor="reset-pass"
            type="password"
            required
            hint="12 caractères min. (majuscule, minuscule, chiffre, spécial)."
            value={password}
            onChange={(e) => setPassword(e.target.value)}
          />
          <Button type="submit" className="w-full" loading={loading}>
            Mettre à jour
          </Button>
        </form>
      </div>
    </div>
  );
}
