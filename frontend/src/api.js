import { aiWait, recordAiWait, useAiQuota } from './ai-quota';
const baseUrl = (import.meta.env.VITE_API_BASE_URL || '/api/v1').replace(/\/$/, '');

export class ApiError extends Error {
  constructor(status, data, retryAfter) {
    super(data?.message || 'Permintaan gagal. Silakan coba lagi.');
    this.status = status;
    this.fields = data?.errors || {};
    this.code = data?.code;
    this.retryAfter = retryAfter;
  }
}


let csrfRequest = null;
const csrfToken = () => { const match=document.cookie.split('; ').find(item=>item.startsWith('XSRF-TOKEN='));return match?decodeURIComponent(match.slice(11)):null; };
async function ensureCsrf(force=false) {
  if(!force&&csrfToken())return;
  if(!csrfRequest){
    const origin=new URL(baseUrl,window.location.href).origin;
    csrfRequest=fetch(origin+'/sanctum/csrf-cookie',{credentials:'include',referrerPolicy:'origin',headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}}).then(response=>{
      if(!response.ok||!csrfToken())throw new ApiError(419,{message:'Cookie keamanan belum tersedia. Aktifkan cookie lalu muat ulang halaman.'});
    }).finally(()=>{csrfRequest=null;});
  }
  return csrfRequest;
}
async function send(path,{method='GET',token,body,signal,sessionless=false}={},retry=false) {
  const write=!['GET','HEAD','OPTIONS'].includes(method.toUpperCase());
  if(write&&!sessionless)await ensureCsrf();
  const headers={Accept:'application/json','X-Requested-With':'XMLHttpRequest','X-Kekoding-Client':'web'};
  if(!sessionless&&token&&token!=='cookie')headers.Authorization='Bearer '+token;
  const multipart=body instanceof FormData;
  if(body!==undefined&&!multipart)headers['Content-Type']='application/json';
  if(write&&!sessionless)headers['X-XSRF-TOKEN']=csrfToken();
  // Sanctum needs the frontend origin even after a no-referrer verification page.
  // Origin-only referrers keep signed URLs out of subsequent API request headers.
  const response=await fetch(baseUrl+path,{method,headers,credentials:sessionless?'omit':'include',referrerPolicy:sessionless?'no-referrer':'origin',signal,body:body===undefined?undefined:multipart?body:JSON.stringify(body)});
  // Laravel rejects a CSRF mismatch before the controller runs; retry once with a fresh token.
  if(response.status===419&&write&&!sessionless&&!retry){await ensureCsrf(true);return send(path,{method,token,body,signal,sessionless},true);}
  return response;
}
export async function request(path, options={}) {
  const ai=options.method?.toUpperCase()==='POST' && (/^\/me\/ai\//.test(path)||/^\/admin\/ai\/drafts\/(lesson|quiz|challenge|code-example|lesson-summary|seo)$/.test(path)||/^\/admin\/chapters\/\d+\/ai\/lesson-drafts$/.test(path));
  if(ai&&(useAiQuota.getState().active||aiWait()>0))throw new ApiError(429,{message:'Tunggu sebelum meminta bantuan AI lagi.'},String(aiWait()||3));
  if(ai)useAiQuota.setState({active:true});
  let response;
  try {
    response=await send(path,options);
    if(ai){if(response.status===429)recordAiWait(response.headers.get('Retry-After')||60);else recordAiWait(response.headers.get('X-AI-Cooldown'));}
  } finally {if(ai)useAiQuota.setState({active:false});}
  if(response.status===204)return null;
  const data=response.headers.get('content-type')?.includes('application/json')?await response.json():null;
  if(!response.ok||data===null)throw new ApiError(response.status,data,response.headers.get('Retry-After'));
  return data;
}
export async function requestFile(path,{token}={}) {
  const response=await send(path,{token});
  if(!response.ok){const data=response.headers.get('content-type')?.includes('application/json')?await response.json():null;throw new ApiError(response.status,data);}
  return response.blob();
}
