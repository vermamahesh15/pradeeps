import { createContext, PropsWithChildren, useContext, useEffect, useMemo, useState } from 'react';
import { AdminUser, readSession, signIn as apiSignIn, signOut as apiSignOut, StoredSession } from '../lib/api';

type AuthValue = {
  ready: boolean;
  user: AdminUser | null;
  token: string | null;
  signIn: (email: string, password: string) => Promise<void>;
  signOut: () => Promise<void>;
};

const AuthContext = createContext<AuthValue | null>(null);

export function AuthProvider({ children }: PropsWithChildren) {
  const [ready, setReady] = useState(false);
  const [session, setSession] = useState<StoredSession | null>(null);
  useEffect(() => { readSession().then(setSession).catch(() => setSession(null)).finally(() => setReady(true)); }, []);

  const value = useMemo<AuthValue>(() => ({
    ready,
    user: session?.user ?? null,
    token: session?.token ?? null,
    signIn: async (email, password) => { const next = await apiSignIn(email, password); setSession(next); },
    signOut: async () => { try { if (session?.token) await apiSignOut(session.token); } finally { setSession(null); } },
  }), [ready, session]);

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth(): AuthValue {
  const value = useContext(AuthContext);
  if (!value) throw new Error('useAuth must be used inside AuthProvider.');
  return value;
}
