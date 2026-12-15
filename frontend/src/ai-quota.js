import { useEffect, useState } from 'react';
import { create } from 'zustand';

export const useAiQuota = create(() => ({ active: false, until: 0 }));
export function aiWait() { return Math.max(0, Math.ceil((useAiQuota.getState().until - Date.now()) / 1000)); }
export function recordAiWait(value) {
  let seconds = /^\d+$/.test(String(value || '')) ? Number(value) : Math.ceil((Date.parse(value) - Date.now()) / 1000);
  if (!Number.isFinite(seconds) || seconds < 0) return;
  useAiQuota.setState(state => ({ until: Math.max(state.until, Date.now() + Math.min(seconds,86400) * 1000) }));
}
export function useAiAvailability() {
  const active=useAiQuota(state=>state.active),until=useAiQuota(state=>state.until),[now,setNow]=useState(Date.now());
  useEffect(()=>{setNow(Date.now());if(until<=Date.now())return;const timer=setInterval(()=>{setNow(Date.now());if(Date.now()>=until)clearInterval(timer);},500);return()=>clearInterval(timer);},[until]);
  const remaining=Math.max(0,Math.ceil((until-now)/1000));
  return {blocked:active||remaining>0,remaining,active};
}
