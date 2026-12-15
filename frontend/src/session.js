import { create } from 'zustand';
import { createJSONStorage, persist } from 'zustand/middleware';
import { bootstrap } from './bootstrap';

export const useSession = create(persist((set) => ({
  token: null,
  user: null,
  signIn: ({ token, user }) => set({ token: token || 'cookie', user }),
  updateUser: (user) => set({ user }),
  signOut: () => set({ token: null, user: null }),
}), {
  name: 'kekoding-session',
  storage: createJSONStorage(() => sessionStorage),
}));

// The HTTP-only cookie, checked by Laravel, is authoritative on a fresh document.
// Keep legacy explicit API-token sessions compatible with static/local previews.
if (bootstrap && (!useSession.getState().token || useSession.getState().token === 'cookie')) {
  if (bootstrap.user) useSession.getState().signIn({ user: bootstrap.user });
  else useSession.getState().signOut();
}
