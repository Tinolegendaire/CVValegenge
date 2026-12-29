import { createContext, useCallback, useContext, useEffect, useMemo, useRef, useState, type ReactNode } from 'react';
import { useQueryClient } from '@tanstack/react-query';
import { configureApiAuthHandlers } from '@/api/client';
import { authApi } from '@/api/endpoints';
import type { UserContext } from '@/types/api';

interface AuthContextValue {
  user: UserContext | null;
  accessToken: string | null;
  isLoading: boolean;
  isAuthenticated: boolean;
  login: (email: string, password: string) => Promise<UserContext>;
  logout: () => Promise<void>;
  refreshSession: () => Promise<string | null>;
  reloadUser: () => Promise<void>;
}

const AuthContext = createContext<AuthContextValue | null>(null);

export function AuthProvider({ children }: { children: ReactNode }) {
  const queryClient = useQueryClient();
  const [user, setUser] = useState<UserContext | null>(null);
  const [accessToken, setAccessToken] = useState<string | null>(null);
  const [isLoading, setIsLoading] = useState(true);
  const tokenRef = useRef<string | null>(null);
  const sessionVersionRef = useRef(0);

  const setSession = useCallback((token: string | null, nextUser: UserContext | null) => {
    sessionVersionRef.current += 1;
    tokenRef.current = token;
    setAccessToken(token);
    setUser(nextUser);
  }, []);

  const refreshSession = useCallback(async (): Promise<string | null> => {
    const startVersion = sessionVersionRef.current;
    try {
      const res = await authApi.refresh();
      if (sessionVersionRef.current !== startVersion) {
        return tokenRef.current;
      }
      setSession(res.accessToken, res.user);
      return res.accessToken;
    } catch {
      if (sessionVersionRef.current === startVersion) {
        setSession(null, null);
      }
      return null;
    }
  }, [setSession]);

  useEffect(() => {
    configureApiAuthHandlers(() => tokenRef.current, refreshSession);
  }, [refreshSession]);

  useEffect(() => {
    let active = true;
    const startVersion = sessionVersionRef.current;
    (async () => {
      try {
        const res = await authApi.refresh();
        if (active && sessionVersionRef.current === startVersion) {
          setSession(res.accessToken, res.user);
        }
      } catch {
        if (active && sessionVersionRef.current === startVersion) {
          setSession(null, null);
        }
      } finally {
        if (active) {
          setIsLoading(false);
        }
      }
    })();

    return () => {
      active = false;
    };
  }, [setSession]);

  const login = useCallback(
    async (email: string, password: string): Promise<UserContext> => {
      const res = await authApi.login(email, password);
      setSession(res.accessToken, res.user);
      return res.user;
    },
    [setSession]
  );

  const logout = useCallback(async (): Promise<void> => {
    try {
      await authApi.logout();
    } finally {
      setSession(null, null);
      queryClient.clear();
    }
  }, [queryClient, setSession]);

  const reloadUser = useCallback(async (): Promise<void> => {
    if (!tokenRef.current) {
      return;
    }
    const fresh = await authApi.me();
    setUser(fresh);
  }, []);

  const value = useMemo<AuthContextValue>(
    () => ({
      user,
      accessToken,
      isLoading,
      isAuthenticated: user !== null && accessToken !== null,
      login,
      logout,
      refreshSession,
      reloadUser,
    }),
    [user, accessToken, isLoading, login, logout, refreshSession, reloadUser]
  );

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth(): AuthContextValue {
  const ctx = useContext(AuthContext);
  if (!ctx) {
    throw new Error('useAuth must be used inside AuthProvider');
  }
  return ctx;
}