import{a as e,c as t,d as n,i as r,l as i,o as a,r as o,s,t as c,u as l}from"./translations-CL8ZheTP.js";import{a as u,i as d,n as f,r as p,t as m}from"./http-Nq9xtrrw.js";import{F as h,L as g,M as _,N as v,P as y,R as b,S as x,T as S,g as C,n as w,s as T,t as E,x as D,y as ee,z as O}from"./clsx-cTcqfvCk.js";import{a as te,i as ne,t as re}from"./mixins-BwkLGLSB.js";import{n as ie,t as ae}from"./create-with-ai-DEiAk9LQ.js";import{a as k,c as oe,f as se,i as ce,l as le,n as ue,o as de,r as fe,s as pe,t as me,u as he}from"./date-picker-OzVsRh08.js";import{g as ge,l as _e,p as ve}from"./calendar.events-C5eUsYZh.js";import{t as ye}from"./calendar.edited-occurrence-icon-BWhp-KH5.js";import{C as be,E as xe,T as A,_ as Se,a as Ce,c as we,d as Te,f as Ee,g as j,h as De,i as Oe,l as ke,m as Ae,n as je,o as Me,p as Ne,r as Pe,s as Fe,t as Ie,u as Le,v as Re,w as M,x as ze,y as Be}from"./calendar-preview.operations-D0yLL2dh.js";import{t as N}from"./components-BWRsZ4NF.js";import{t as Ve}from"./ai-button-CXq_Ss-z.js";import{t as He}from"./open-event-create-with-ai-AyWFumb6.js";function Ue(e,t){let n=S(e,t?.in);if(isNaN(+n))throw RangeError(`Invalid time value`);let r=t?.format??`extended`,i=t?.representation??`complete`,a=``,o=``,s=r===`extended`?`-`:``,c=r===`extended`?`:`:``;if(i!==`time`){let e=T(n.getDate(),2),t=T(n.getMonth()+1,2);a=`${T(n.getFullYear(),4)}${s}${t}${s}${e}`}if(i!==`date`){let e=n.getTimezoneOffset();if(e!==0){let t=Math.abs(e),n=T(Math.trunc(t/60),2),r=T(t%60,2);o=`${e<0?`+`:`-`}${n}:${r}`}else o=`Z`;let t=T(n.getHours(),2),r=T(n.getMinutes(),2),i=T(n.getSeconds(),2),s=a===``?``:`T`,l=[t,r,i].join(c);a=`${a}${s}${l}${o}`}return a}var We=l((e=>{var t=i();function n(e,t){return e===t&&(e!==0||1/e==1/t)||e!==e&&t!==t}var r=typeof Object.is==`function`?Object.is:n,a=t.useSyncExternalStore,o=t.useRef,s=t.useEffect,c=t.useMemo,l=t.useDebugValue;e.useSyncExternalStoreWithSelector=function(e,t,n,i,u){var d=o(null);if(d.current===null){var f={hasValue:!1,value:null};d.current=f}else f=d.current;d=c(function(){function e(e){if(!a){if(a=!0,o=e,e=i(e),u!==void 0&&f.hasValue){var t=f.value;if(u(t,e))return s=t}return s=e}if(t=s,r(o,e))return t;var n=i(e);return u!==void 0&&u(t,n)?(o=e,t):(o=e,s=n)}var a=!1,o,s,c=n===void 0?null:n;return[function(){return e(t())},c===null?void 0:function(){return e(c())}]},[t,n,i,u]);var p=a(e,d[0],d[1]);return s(function(){f.hasValue=!0,f.value=p},[p]),l(p),p}})),Ge=l(((e,t)=>{t.exports=We()})),Ke=n(a()),P=n(i(),1),qe=Ge();function Je(e){e()}function Ye(){let e=null,t=null;return{clear(){e=null,t=null},notify(){Je(()=>{let t=e;for(;t;)t.callback(),t=t.next})},get(){let t=[],n=e;for(;n;)t.push(n),n=n.next;return t},subscribe(n){let r=!0,i=t={callback:n,next:null,prev:t};return i.prev?i.prev.next=i:e=i,function(){r&&e!==null&&(r=!1,i.next?i.next.prev=i.prev:t=i.prev,i.prev?i.prev.next=i.next:e=i.next)}}}}var Xe={notify(){},get:()=>[]};function Ze(e,t){let n,r=Xe,i=0,a=!1;function o(e){u();let t=r.subscribe(e),n=!1;return()=>{n||(n=!0,t(),d())}}function s(){r.notify()}function c(){m.onStateChange&&m.onStateChange()}function l(){return a}function u(){i++,n||(n=t?t.addNestedSub(c):e.subscribe(c),r=Ye())}function d(){i--,n&&i===0&&(n(),n=void 0,r.clear(),r=Xe)}function f(){a||(a=!0,u())}function p(){a&&(a=!1,d())}let m={addNestedSub:o,notifyNestedSubs:s,handleChangeWrapper:c,isSubscribed:l,trySubscribe:f,tryUnsubscribe:p,getListeners:()=>r};return m}var Qe=typeof window<`u`&&window.document!==void 0&&window.document.createElement!==void 0,$e=typeof navigator<`u`&&navigator.product===`ReactNative`,et=Qe||$e?P.useLayoutEffect:P.useEffect,tt=Symbol.for(`react-redux-context`),nt=typeof globalThis<`u`?globalThis:{};function rt(){if(!P.createContext)return{};let e=nt[tt]??(nt[tt]=new Map),t=e.get(P.createContext);return t||(t=P.createContext(null),e.set(P.createContext,t)),t}var F=rt();function it(e){let{children:t,context:n,serverState:r,store:i}=e,a=P.useMemo(()=>{let e=Ze(i);return{store:i,subscription:e,getServerState:r?()=>r:void 0}},[i,r]),o=P.useMemo(()=>i.getState(),[i]);et(()=>{let{subscription:e}=a;return e.onStateChange=e.notifyNestedSubs,e.trySubscribe(),o!==i.getState()&&e.notifyNestedSubs(),()=>{e.tryUnsubscribe(),e.onStateChange=void 0}},[a,o]);let s=n||F;return P.createElement(s.Provider,{value:a},t)}var at=it;function ot(e=F){return function(){return P.useContext(e)}}var st=ot();function ct(e=F){let t=e===F?st:ot(e),n=()=>{let{store:e}=t();return e};return Object.assign(n,{withTypes:()=>n}),n}var lt=ct();function ut(e=F){let t=e===F?lt:ct(e),n=()=>t().dispatch;return Object.assign(n,{withTypes:()=>n}),n}var I=ut(),dt=(e,t)=>e===t;function ft(e=F){let t=e===F?st:ot(e),n=(e,n={})=>{let{equalityFn:r=dt}=typeof n==`function`?{equalityFn:n}:n,{store:i,subscription:a,getServerState:o}=t();P.useRef(!0);let s=P.useCallback({[e.name](t){return e(t)}}[e.name],[e]),c=(0,qe.useSyncExternalStoreWithSelector)(a.addNestedSub,i.getState,o||i.getState,s,r);return P.useDebugValue(c),c};return Object.assign(n,{withTypes:()=>n}),n}var L=ft(),pt=e=>{let t=window.jQuery;if(e&&t)return t(e).closest(`[data-element-editor]`).data(`elementEditor`)??t(e).closest(`form`).data(`elementEditor`)},mt=async e=>{let t=pt(e);if(!t)throw Error(`The event editor is unavailable.`);return await t.ensureIsDraftOrRevision(),await t.checkForm(!1,!0),t.settings.elementId},ht=new WeakSet,gt=e=>{let t=window.jQuery;if(ht.has(e)||!t)return;ht.add(e);let n=Number(e.dataset.calendarId),r=e.querySelector(`button.menubtn`),i=r?.querySelector(`.inline-flex`),a=i?.innerHTML,o=!1;t(e).on(`change`,async()=>{let s=Number(t(e).data(`value`));if(i&&a&&(i.innerHTML=a),t(e).data(`value`,n),e.querySelectorAll(`[data-value]`).forEach(e=>{e.classList.toggle(`sel`,Number(e.dataset.value)===n)}),o||s===n||!s)return;o=!0,r&&(r.disabled=!0);let c=pt(e),l=!1;try{let t=await mt(e);c?.pause(),l=!!c;let n=new Craft.CpScreenSlideout(`calendar/event-calendar/edit`,{params:{eventId:t,siteId:Number(e.dataset.siteId),targetCalendarId:s}}),i=!1;n.on(`submit`,e=>{let t=e?.response?.data?.url;i=!0,window.location.assign(t||window.location.href)}),n.on(`close`,()=>{!i&&l&&c?.resume(),o=!1,r&&(r.disabled=!1)})}catch{l&&c?.resume(),o=!1,r&&(r.disabled=!1),Craft.cp.displayError(Craft.t(`calendar`,`Couldn’t open the calendar mapping.`))}})},_t=e=>{let t=JSON.parse(e.dataset.populated||`{}`),n=Array.from(e.querySelectorAll(`select[data-field-mapping]`)),r=n.map(e=>e.value).filter(Boolean),i=r.length!==new Set(r).size,a=new Set(r),o=Object.entries(t).filter(([e])=>!a.has(e)),s=e.querySelector(`[data-unmapped-warning]`),c=e.querySelector(`[data-unmapped-fields]`),l=e.querySelector(`[data-mapping-error]`),u=e.querySelector(`input[data-calendar-transfer-confirm]`)?.checked,d=e.closest(`form.cp-screen`)?.querySelector(`.so-footer button.submit`);if(d){let e=!u||i;d.disabled=e,d.classList.toggle(`disabled`,e),d.setAttribute(`aria-disabled`,String(e))}s&&(s.hidden=o.length===0),l&&(l.hidden=!i),c&&c.replaceChildren(...o.map(([,e])=>{let t=document.createElement(`li`);return t.textContent=e,t})),n.forEach(e=>{e.setCustomValidity(i?Craft.t(`calendar`,`Each source field can only be mapped once.`):``)})},vt=e=>{ht.has(e)||(ht.add(e),e.addEventListener(`change`,()=>_t(e)),_t(e))},yt=`<rect x="2" y="3" width="12" height="11" rx="2"/><path d="M2 6h12M5 2v2m6-2v2"/>`,bt={day:`${yt}<circle cx="5.25" cy="9" r="1" fill="black" stroke="none"/>`,week:`${yt}<rect x="4.2" y="8.5" width="7.6" height="2.2" rx=".6" fill="black" stroke="none"/>`,month:`${yt}<path d="M5 8.5h.1m2.9 0h.1m2.9 0h.1M5 11.2h.1m2.9 0h.1m2.9 0h.1" stroke-width="1.8"/>`,year:`<rect x="1.75" y="1.75" width="5" height="5" rx=".8"/><rect x="9.25" y="1.75" width="5" height="5" rx=".8"/><rect x="1.75" y="9.25" width="5" height="5" rx=".8"/><rect x="9.25" y="9.25" width="5" height="5" rx=".8"/>`,custom:`<path d="M2 3.5h3m3 0h6M2 8h7m3 0h2M2 12.5h4m3 0h5"/><circle cx="6.5" cy="3.5" r="1.5"/><circle cx="10.5" cy="8" r="1.5"/><circle cx="7.5" cy="12.5" r="1.5"/>`},xt=e=>({maskImage:`url("data:image/svg+xml,${encodeURIComponent(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="none" stroke="black" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round">${bt[e]}</svg>`)}")`}),St=r`
  display: flex;
  align-items: center;
  gap: 10px;

  .calendar-event-dropdown-icon {
    width: 15px;
    height: 15px;
    flex: 0 0 15px;
    background-color: currentColor;
    mask-position: center;
    mask-repeat: no-repeat;
    mask-size: contain;
  }

  .calendar-event-dropdown-label {
    flex: 1;
    min-width: 0;
  }
`,Ct=e.button`
  && {
    ${St}
    justify-content: flex-start;
    text-align: start;
    min-height: var(--ui-control-height, 34px);

    :root[data-dark-mode="dark"] & {
      background-color: color-mix(in srgb, var(--button-bg), var(--gray-300) 30%);

      &:hover:not(:disabled), &[aria-expanded="true"] {
        background-color: color-mix(in srgb, var(--button-bg), var(--gray-300) 50%);
      }
    }

    :root:not([data-dark-mode="dark"]) & {
      background-color: var(--gray-200);

      &:hover:not(:disabled), &[aria-expanded="true"] {
        background-color: color-mix(in srgb, var(--gray-200), var(--gray-300) 25%);
      }
    }
  }

  .calendar-event-dropdown-label {
    overflow: hidden;
    text-overflow: ellipsis;
  }
`,wt=o`
  .menu.calendar-event-dropdown-menu [data-schedule-value] {
    ${St}
    box-sizing: border-box;
    min-height: 40px;
    line-height: 20px;
    padding: 8px 14px;

    .calendar-event-dropdown-icon {
      width: 18px;
      height: 18px;
      flex-basis: 18px;
    }
  }

  .calendar-event-dropdown-menu .calendar-event-dropdown-check {
    display: inline-flex;
    align-items: center;
    margin-inline-start: 8px;
    visibility: hidden;
  }

  .menu.calendar-event-dropdown-menu .sel .calendar-event-dropdown-check {
    visibility: visible;
  }

  :root .menu.calendar-event-dropdown-menu [data-schedule-value].sel:not(.hover, :hover) {
    background: transparent;
    color: var(--text-color);
  }
`,Tt=()=>!1;function R(e){return`Minified Redux error #${e}; visit https://redux.js.org/Errors?code=${e} for the full message or use the non-minified dev environment for full errors. `}var Et=typeof Symbol==`function`&&Symbol.observable||`@@observable`,Dt=()=>Math.random().toString(36).substring(7).split(``).join(`.`),Ot={INIT:`@@redux/INIT${Dt()}`,REPLACE:`@@redux/REPLACE${Dt()}`,PROBE_UNKNOWN_ACTION:()=>`@@redux/PROBE_UNKNOWN_ACTION${Dt()}`};function kt(e){if(typeof e!=`object`||!e)return!1;let t=e;for(;Object.getPrototypeOf(t)!==null;)t=Object.getPrototypeOf(t);return Object.getPrototypeOf(e)===t||Object.getPrototypeOf(e)===null}function At(e,t,n){if(typeof e!=`function`)throw Error(R(2));if(typeof t==`function`&&typeof n==`function`||typeof n==`function`&&typeof arguments[3]==`function`)throw Error(R(0));if(typeof t==`function`&&n===void 0&&(n=t,t=void 0),n!==void 0){if(typeof n!=`function`)throw Error(R(1));return n(At)(e,t)}let r=e,i=t,a=new Map,o=a,s=0,c=!1;function l(){o===a&&(o=new Map,a.forEach((e,t)=>{o.set(t,e)}))}function u(){if(c)throw Error(R(3));return i}function d(e){if(typeof e!=`function`)throw Error(R(4));if(c)throw Error(R(5));let t=!0;l();let n=s++;return o.set(n,e),function(){if(t){if(c)throw Error(R(6));t=!1,l(),o.delete(n),a=null}}}function f(e){if(!kt(e))throw Error(R(7));if(e.type===void 0)throw Error(R(8));if(typeof e.type!=`string`)throw Error(R(17));if(c)throw Error(R(9));try{c=!0,i=r(i,e)}finally{c=!1}return(a=o).forEach(e=>{e()}),e}function p(e){if(typeof e!=`function`)throw Error(R(10));r=e,f({type:Ot.REPLACE})}function m(){let e=d;return{subscribe(t){if(typeof t!=`object`||!t)throw Error(R(11));function n(){let e=t;e.next&&e.next(u())}return n(),{unsubscribe:e(n)}},[Et](){return this}}}return f({type:Ot.INIT}),{dispatch:f,subscribe:d,getState:u,replaceReducer:p,[Et]:m}}function jt(e){Object.keys(e).forEach(t=>{let n=e[t];if(n(void 0,{type:Ot.INIT})===void 0)throw Error(R(12));if(n(void 0,{type:Ot.PROBE_UNKNOWN_ACTION()})===void 0)throw Error(R(13))})}function Mt(e){let t=Object.keys(e),n={};for(let r=0;r<t.length;r++){let i=t[r];typeof e[i]==`function`&&(n[i]=e[i])}let r=Object.keys(n),i;try{jt(n)}catch(e){i=e}return function(e={},t){if(i)throw i;let a=!1,o={};for(let i=0;i<r.length;i++){let s=r[i],c=n[s],l=e[s],u=c(l,t);if(u===void 0)throw t&&t.type,Error(R(14));o[s]=u,a=a||u!==l}return a=a||r.length!==Object.keys(e).length,a?o:e}}function Nt(...e){return e.length===0?e=>e:e.length===1?e[0]:e.reduce((e,t)=>(...n)=>e(t(...n)))}function Pt(...e){return t=>(n,r)=>{let i=t(n,r),a=()=>{throw Error(R(15))},o={getState:i.getState,dispatch:(e,...t)=>a(e,...t)};return a=Nt(...e.map(e=>e(o)))(i.dispatch),{...i,dispatch:a}}}function Ft(e){return kt(e)&&`type`in e&&typeof e.type==`string`}var It=Symbol.for(`immer-nothing`),Lt=Symbol.for(`immer-draftable`),z=Symbol.for(`immer-state`);function B(e,...t){throw Error(`[Immer] minified error nr: ${e}. Full error at: https://bit.ly/3cXEKWf`)}var V=Object,H=V.getPrototypeOf,Rt=`constructor`,zt=`prototype`,Bt=`configurable`,Vt=`enumerable`,Ht=`writable`,Ut=`value`,U=e=>!!e&&!!e[z];function W(e){return e?Kt(e)||$t(e)||!!e[Lt]||!!e[Rt]?.[Lt]||en(e)||tn(e):!1}var Wt=V[zt][Rt].toString(),Gt=new WeakMap;function Kt(e){if(!e||!nn(e))return!1;let t=H(e);if(t===null||t===V[zt])return!0;let n=V.hasOwnProperty.call(t,Rt)&&t[Rt];if(n===Object)return!0;if(!rn(n))return!1;let r=Gt.get(n);return r===void 0&&(r=Function.toString.call(n),Gt.set(n,r)),r===Wt}function qt(e,t,n=!0){Jt(e)===0?(n?Reflect.ownKeys(e):V.keys(e)).forEach(n=>{t(n,e[n],e)}):e.forEach((n,r)=>t(r,n,e))}function Jt(e){let t=e[z];return t?t.type_:$t(e)?1:en(e)?2:tn(e)?3:0}var Yt=(e,t,n=Jt(e))=>n===2?e.has(t):V[zt].hasOwnProperty.call(e,t),Xt=(e,t,n=Jt(e))=>n===2?e.get(t):e[t],Zt=(e,t,n,r=Jt(e))=>{r===2?e.set(t,n):r===3?e.add(n):e[t]=n};function Qt(e,t){return e===t?e!==0||1/e==1/t:e!==e&&t!==t}var $t=Array.isArray,en=e=>e instanceof Map,tn=e=>e instanceof Set,nn=e=>typeof e==`object`,rn=e=>typeof e==`function`,an=e=>typeof e==`boolean`;function on(e){let t=+e;return Number.isInteger(t)&&String(t)===e}var G=e=>e.copy_||e.base_,sn=e=>e.modified_?e.copy_:e.base_;function cn(e,t){if(en(e))return new Map(e);if(tn(e))return new Set(e);if($t(e))return Array[zt].slice.call(e);let n=Kt(e);if(t===!0||t===`class_only`&&!n){let t=V.getOwnPropertyDescriptors(e);delete t[z];let n=Reflect.ownKeys(t);for(let r=0;r<n.length;r++){let i=n[r],a=t[i];a[Ht]===!1&&(a[Ht]=!0,a[Bt]=!0),(a.get||a.set)&&(t[i]={[Bt]:!0,[Ht]:!0,[Vt]:a[Vt],[Ut]:e[i]})}return V.create(H(e),t)}{let t=H(e);if(t!==null&&n)return{...e};let r=V.create(t);return V.assign(r,e)}}function ln(e,t=!1){return fn(e)||U(e)||!W(e)||(Jt(e)>1&&V.defineProperties(e,{set:dn,add:dn,clear:dn,delete:dn}),V.freeze(e),t&&qt(e,(e,t)=>{ln(t,!0)},!1)),e}function un(){B(2)}var dn={[Ut]:un};function fn(e){return e===null||!nn(e)||V.isFrozen(e)}var pn=`MapSet`,mn=`Patches`,hn=`ArrayMethods`,gn={};function K(e){let t=gn[e];return t||B(0,e),t}var _n=e=>!!gn[e],vn,yn=()=>vn,bn=(e,t)=>({drafts_:[],parent_:e,immer_:t,canAutoFreeze_:!0,unfinalizedDrafts_:0,handledSet_:new Set,processedForPatches_:new Set,mapSetPlugin_:_n(pn)?K(pn):void 0,arrayMethodsPlugin_:_n(hn)?K(hn):void 0});function xn(e,t){t&&(e.patchPlugin_=K(mn),e.patches_=[],e.inversePatches_=[],e.patchListener_=t)}function Sn(e){Cn(e),e.drafts_.forEach(Tn),e.drafts_=null}function Cn(e){e===vn&&(vn=e.parent_)}var wn=e=>vn=bn(vn,e);function Tn(e){let t=e[z];t.type_===0||t.type_===1?t.revoke_():t.revoked_=!0}function En(e,t){t.unfinalizedDrafts_=t.drafts_.length;let n=t.drafts_[0];if(e!==void 0&&e!==n){n[z].modified_&&(Sn(t),B(4)),W(e)&&(e=Dn(t,e));let{patchPlugin_:r}=t;r&&r.generateReplacementPatches_(n[z].base_,e,t)}else e=Dn(t,n);return On(t,e,!0),Sn(t),t.patches_&&t.patchListener_(t.patches_,t.inversePatches_),e===It?void 0:e}function Dn(e,t){if(fn(t))return t;let n=t[z];if(!n)return In(t,e.handledSet_,e);if(!An(n,e))return t;if(!n.modified_)return n.base_;if(!n.finalized_){let{callbacks_:t}=n;if(t)for(;t.length>0;)t.pop()(e);Pn(n,e)}return n.copy_}function On(e,t,n=!1){!e.parent_&&e.immer_.autoFreeze_&&e.canAutoFreeze_&&ln(t,n)}function kn(e){e.finalized_=!0,e.scope_.unfinalizedDrafts_--}var An=(e,t)=>e.scope_===t,jn=[];function Mn(e,t,n,r){let i=G(e),a=e.type_;if(r!==void 0&&Xt(i,r,a)===t){Zt(i,r,n,a);return}if(!e.draftLocations_){let t=e.draftLocations_=new Map;qt(i,(e,n)=>{if(U(n)){let r=t.get(n)||[];r.push(e),t.set(n,r)}})}let o=e.draftLocations_.get(t)??jn;for(let e of o)Zt(i,e,n,a)}function Nn(e,t,n){e.callbacks_.push(function(r){let i=t;if(!i||!An(i,r))return;r.mapSetPlugin_?.fixSetContents(i);let a=sn(i);Mn(e,i.draft_??i,a,n),Pn(i,r)})}function Pn(e,t){if(e.modified_&&!e.finalized_&&(e.type_===3||e.type_===1&&e.allIndicesReassigned_||(e.assigned_?.size??0)>0)){let{patchPlugin_:n}=t;if(n){let r=n.getPath(e);r&&n.generatePatches_(e,r,t)}kn(e)}}function Fn(e,t,n){let{scope_:r}=e;if(U(n)){let i=n[z];An(i,r)&&i.callbacks_.push(function(){Wn(e),Mn(e,n,sn(i),t)})}else W(n)&&e.callbacks_.push(function(){let i=G(e);e.type_===3?i.has(n)&&In(n,r.handledSet_,r):Xt(i,t,e.type_)===n&&r.drafts_.length>1&&(e.assigned_.get(t)??!1)===!0&&e.copy_&&In(Xt(e.copy_,t,e.type_),r.handledSet_,r)})}function In(e,t,n){return!n.immer_.autoFreeze_&&n.unfinalizedDrafts_<1||U(e)||t.has(e)||!W(e)||fn(e)||(t.add(e),qt(e,(r,i)=>{if(U(i)){let t=i[z];An(t,n)&&(Zt(e,r,sn(t),e.type_),kn(t))}else W(i)&&In(i,t,n)})),e}function Ln(e,t){let n=$t(e),r={type_:+!!n,scope_:t?t.scope_:yn(),modified_:!1,finalized_:!1,assigned_:void 0,parent_:t,base_:e,draft_:null,copy_:null,revoke_:null,isManual_:!1,callbacks_:void 0},i=r,a=Rn;n&&(i=[r],a=zn);let{revoke:o,proxy:s}=Proxy.revocable(i,a);return r.draft_=s,r.revoke_=o,[s,r]}var Rn={get(e,t){if(t===z)return e;if(t===`constructor`||t===`__proto__`){let n=G(e)[t];return new Proxy(n||{},{get:(e,t)=>t===`__proto__`||t===`prototype`?Object.freeze(Object.create(null)):Reflect.get(e,t),set:()=>!0,apply:(e,t,n)=>Reflect.apply(e,t,n)})}let n=e.scope_.arrayMethodsPlugin_,r=e.type_===1&&typeof t==`string`;if(r&&n?.isArrayOperationMethod(t))return n.createMethodInterceptor(e,t);let i=G(e);if(!Yt(i,t,e.type_))return Vn(e,i,t);let a=i[t];if(e.finalized_||!W(a)||r&&e.operationMethod&&n?.isMutatingArrayMethod(e.operationMethod)&&on(t))return a;if(a===Bn(e.base_,t)){Wn(e);let n=e.type_===1?+t:t,r=Kn(e.scope_,a,e,n);return e.copy_[n]=r}return a},has(e,t){return t===`constructor`||t===`__proto__`||t===`prototype`?!1:t in G(e)},ownKeys(e){return Reflect.ownKeys(G(e))},set(e,t,n){if(t===`constructor`||t===`__proto__`||t===`prototype`)return!0;let r=Hn(G(e),t);if(r?.set)return r.set.call(e.draft_,n),!0;if(!e.modified_){let r=Bn(G(e),t),i=r?.[z];if(i&&i.base_===n)return e.copy_[t]=n,e.assigned_.set(t,!1),!0;if(Qt(n,r)&&(n!==void 0||Yt(e.base_,t,e.type_)))return!0;Wn(e),Un(e)}return e.copy_[t]===n&&(n!==void 0||Yt(e.copy_,t,e.type_))||Number.isNaN(n)&&Number.isNaN(e.copy_[t])||(e.copy_[t]=n,e.assigned_.set(t,!0),Fn(e,t,n)),!0},deleteProperty(e,t){return Wn(e),Bn(e.base_,t)!==void 0||t in e.base_?(e.assigned_.set(t,!1),Un(e)):e.assigned_.delete(t),e.copy_&&delete e.copy_[t],!0},getOwnPropertyDescriptor(e,t){let n=G(e),r=Reflect.getOwnPropertyDescriptor(n,t);return r&&{[Ht]:!0,[Bt]:e.type_!==1||t!==`length`,[Vt]:r[Vt],[Ut]:n[t]}},defineProperty(){B(11)},getPrototypeOf(e){return H(e.base_)},setPrototypeOf(){B(12)}},zn={};for(let e in Rn){let t=Rn[e];zn[e]=function(){let e=arguments;return e[0]=e[0][0],t.apply(this,e)}}zn.deleteProperty=function(e,t){return zn.set.call(this,e,t,void 0)},zn.set=function(e,t,n){return Rn.set.call(this,e[0],t,n,e[0])};function Bn(e,t){let n=e[z];return(n?G(n):e)[t]}function Vn(e,t,n){let r=Hn(t,n);return r?Ut in r?r[Ut]:r.get?.call(e.draft_):void 0}function Hn(e,t){if(!(t in e))return;let n=H(e);for(;n;){let e=Object.getOwnPropertyDescriptor(n,t);if(e)return e;n=H(n)}}function Un(e){e.modified_||(e.modified_=!0,e.parent_&&Un(e.parent_))}function Wn(e){e.copy_||(e.assigned_=new Map,e.copy_=cn(e.base_,e.scope_.immer_.useStrictShallowCopy_))}var Gn=class{constructor(e){this.autoFreeze_=!0,this.useStrictShallowCopy_=!1,this.useStrictIteration_=!1,this.produce=(e,t,n)=>{if(rn(e)&&!rn(t)){let n=t;t=e;let r=this;return function(e=n,...i){return r.produce(e,e=>t.call(this,e,...i))}}rn(t)||B(6),n!==void 0&&!rn(n)&&B(7);let r;if(W(e)){let i=wn(this),a=Kn(i,e,void 0),o=!0;try{r=t(a),o=!1}finally{o?Sn(i):Cn(i)}return xn(i,n),En(r,i)}if(!e||!nn(e)){if(r=t(e),r===void 0&&(r=e),r===It&&(r=void 0),this.autoFreeze_&&ln(r,!0),n){let t=[],i=[];K(mn).generateReplacementPatches_(e,r,{patches_:t,inversePatches_:i}),n(t,i)}return r}B(1,e)},this.produceWithPatches=(e,t)=>{if(rn(e))return(t,...n)=>this.produceWithPatches(t,t=>e(t,...n));let n,r;return[this.produce(e,t,(e,t)=>{n=e,r=t}),n,r]},an(e?.autoFreeze)&&this.setAutoFreeze(e.autoFreeze),an(e?.useStrictShallowCopy)&&this.setUseStrictShallowCopy(e.useStrictShallowCopy),an(e?.useStrictIteration)&&this.setUseStrictIteration(e.useStrictIteration)}createDraft(e){W(e)||B(8),U(e)&&(e=qn(e));let t=wn(this),n=Kn(t,e,void 0);return n[z].isManual_=!0,Cn(t),n}finishDraft(e,t){let n=e&&e[z];n&&n.isManual_||B(9);let{scope_:r}=n;return xn(r,t),En(void 0,r)}setAutoFreeze(e){this.autoFreeze_=e}setUseStrictShallowCopy(e){this.useStrictShallowCopy_=e}setUseStrictIteration(e){this.useStrictIteration_=e}shouldUseStrictIteration(){return this.useStrictIteration_}applyPatches(e,t){let n;for(n=t.length-1;n>=0;n--){let r=t[n];if(r.path.length===0&&r.op===`replace`){e=r.value;break}}n>-1&&(t=t.slice(n+1));let r=K(mn).applyPatches_;return U(e)?r(e,t):this.produce(e,e=>r(e,t))}};function Kn(e,t,n,r){let[i,a]=en(t)?K(pn).proxyMap_(t,n):tn(t)?K(pn).proxySet_(t,n):Ln(t,n);return(n?.scope_??yn()).drafts_.push(i),a.callbacks_=n?.callbacks_??[],a.key_=r,n&&r!==void 0?Nn(n,a,r):a.callbacks_.push(function(e){e.mapSetPlugin_?.fixSetContents(a);let{patchPlugin_:t}=e;a.modified_&&t&&t.generatePatches_(a,[],e)}),i}function qn(e){return U(e)||B(10,e),Jn(e)}function Jn(e){if(!W(e)||fn(e))return e;let t=e[z],n,r=!0;if(t){if(!t.modified_)return t.base_;t.finalized_=!0,n=cn(e,t.scope_.immer_.useStrictShallowCopy_),r=t.scope_.immer_.shouldUseStrictIteration()}else n=cn(e,!0);return qt(n,(e,t)=>{Zt(n,e,Jn(t))},r),t&&(t.finalized_=!1),n}var Yn=new Gn().produce;function Xn(e){return({dispatch:t,getState:n})=>r=>i=>typeof i==`function`?i(t,n,e):r(i)}var Zn=Xn(),Qn=Xn,$n=typeof window<`u`&&window.__REDUX_DEVTOOLS_EXTENSION_COMPOSE__?window.__REDUX_DEVTOOLS_EXTENSION_COMPOSE__:function(){if(arguments.length!==0)return typeof arguments[0]==`object`?Nt:Nt.apply(null,arguments)};typeof window<`u`&&window.__REDUX_DEVTOOLS_EXTENSION__&&window.__REDUX_DEVTOOLS_EXTENSION__;function er(e,t){function n(...n){if(t){let r=t(...n);if(!r)throw Error(q(0));return{type:e,payload:r.payload,...`meta`in r&&{meta:r.meta},...`error`in r&&{error:r.error}}}return{type:e,payload:n[0]}}return n.toString=()=>`${e}`,n.type=e,n.match=t=>Ft(t)&&t.type===e,n}var tr=class e extends Array{constructor(...t){super(...t),Object.setPrototypeOf(this,e.prototype)}static get[Symbol.species](){return e}concat(...e){return super.concat.apply(this,e)}prepend(...t){return t.length===1&&Array.isArray(t[0])?new e(...t[0].concat(this)):new e(...t.concat(this))}};function nr(e){return W(e)?Yn(e,()=>{}):e}function rr(e,t,n){return e.has(t)?e.get(t):e.set(t,n(t)).get(t)}function ir(e){return typeof e==`boolean`}var ar=()=>function(e){let{thunk:t=!0,immutableCheck:n=!0,serializableCheck:r=!0,actionCreatorCheck:i=!0}=e??{},a=new tr;return t&&(ir(t)?a.push(Zn):a.push(Qn(t.extraArgument))),a},or=`RTK_autoBatch`,sr=e=>t=>{setTimeout(t,e)},cr=(e,t)=>n=>{let r=!1,i=()=>{r||(r=!0,cancelAnimationFrame(a),clearTimeout(o),n())},a=e(i),o=setTimeout(i,t)},lr=(e={type:`raf`})=>t=>(...n)=>{let r=t(...n),i=!0,a=!1,o=!1,s=new Set,c=e.type===`tick`?queueMicrotask:e.type===`raf`?typeof window<`u`&&window.requestAnimationFrame?cr(window.requestAnimationFrame,100):sr(10):e.type===`callback`?e.queueNotification:sr(e.timeout),l=()=>{o=!1,a&&(a=!1,s.forEach(e=>e()))};return Object.assign({},r,{subscribe(e){let t=r.subscribe(()=>i&&e());return s.add(e),()=>{t(),s.delete(e)}},dispatch(e){try{return i=!e?.meta?.[or],a=!i,a&&(o||(o=!0,c(l))),r.dispatch(e)}finally{i=!0}}})},ur=e=>function(t){let{autoBatch:n=!0}=t??{},r=new tr(e);return n&&r.push(lr(typeof n==`object`?n:void 0)),r};function dr(e){let t=ar(),{reducer:n=void 0,middleware:r,devTools:i=!0,duplicateMiddlewareCheck:a=!0,preloadedState:o=void 0,enhancers:s=void 0}=e||{},c;if(typeof n==`function`)c=n;else if(kt(n))c=Mt(n);else throw Error(q(1));let l;l=typeof r==`function`?r(t):t();let u=Nt;i&&(u=$n({trace:!1,...typeof i==`object`&&i}));let d=ur(Pt(...l)),f=typeof s==`function`?s(d):d(),p=u(...f);return At(c,o,p)}function fr(e){let t={},n=[],r,i={addCase(e,n){let r=typeof e==`string`?e:e.type;if(!r)throw Error(q(28));if(r in t)throw Error(q(29));return t[r]=n,i},addAsyncThunk(e,r){return r.pending&&(t[e.pending.type]=r.pending),r.rejected&&(t[e.rejected.type]=r.rejected),r.fulfilled&&(t[e.fulfilled.type]=r.fulfilled),r.settled&&n.push({matcher:e.settled,reducer:r.settled}),i},addMatcher(e,t){return n.push({matcher:e,reducer:t}),i},addDefaultCase(e){return r=e,i}};return e(i),[t,n,r]}function pr(e){return typeof e==`function`}function mr(e,t){let[n,r,i]=fr(t),a;if(pr(e))a=()=>nr(e());else{let t=nr(e);a=()=>t}function o(e=a(),t){let o=[n[t.type],...r.filter(({matcher:e})=>e(t)).map(({reducer:e})=>e)];return o.filter(e=>!!e).length===0&&(o=[i]),o.reduce((e,n)=>{if(n){if(U(e)){let r=n(e,t);return r===void 0?e:r}if(W(e))return Yn(e,e=>n(e,t));{let r=n(e,t);if(r===void 0){if(e===null)return e;throw Error(`A case reducer on a non-draftable value must not return undefined`)}return r}}return e},e)}return o.getInitialState=a,o}var hr=Symbol.for(`rtk-slice-createasyncthunk`);function gr(e,t){return`${e}/${t}`}function _r({creators:e}={}){let t=e?.asyncThunk?.[hr];return function(e){let{name:n,reducerPath:r=n}=e;if(!n)throw Error(q(11));let i=(typeof e.reducers==`function`?e.reducers(br()):e.reducers)||{},a=Object.keys(i),o={sliceCaseReducersByName:{},sliceCaseReducersByType:{},actionCreators:{},sliceMatchers:[]},s={addCase(e,t){let n=typeof e==`string`?e:e.type;if(!n)throw Error(q(12));if(n in o.sliceCaseReducersByType)throw Error(q(13));return o.sliceCaseReducersByType[n]=t,s},addMatcher(e,t){return o.sliceMatchers.push({matcher:e,reducer:t}),s},exposeAction(e,t){return o.actionCreators[e]=t,s},exposeCaseReducer(e,t){return o.sliceCaseReducersByName[e]=t,s}};a.forEach(r=>{let a=i[r],o={reducerName:r,type:gr(n,r),createNotation:typeof e.reducers==`function`};Sr(a)?wr(o,a,s,t):xr(o,a,s)});function c(){let[t={},n=[],r=void 0]=typeof e.extraReducers==`function`?fr(e.extraReducers):[e.extraReducers],i={...t,...o.sliceCaseReducersByType};return mr(e.initialState,e=>{for(let t in i)e.addCase(t,i[t]);for(let t of o.sliceMatchers)e.addMatcher(t.matcher,t.reducer);for(let t of n)e.addMatcher(t.matcher,t.reducer);r&&e.addDefaultCase(r)})}let l=e=>e,u=new Map,d=new WeakMap,f;function p(e,t){return f||(f=c()),f(e,t)}function m(){return f||(f=c()),f.getInitialState()}function h(t,n=!1){function r(e){let i=e[t];return i===void 0&&n&&(i=rr(d,r,m)),i}function i(t=l){return rr(rr(u,n,()=>new WeakMap),t,()=>{let r={};for(let[i,a]of Object.entries(e.selectors??{}))r[i]=vr(a,t,()=>rr(d,t,m),n);return r})}return{reducerPath:t,getSelectors:i,get selectors(){return i(r)},selectSlice:r}}let g={name:n,reducer:p,actions:o.actionCreators,caseReducers:o.sliceCaseReducersByName,getInitialState:m,...h(r),injectInto(e,{reducerPath:t,...n}={}){let i=t??r;return e.inject({reducerPath:i,reducer:p},n),{...g,...h(i,!0)}}};return g}}function vr(e,t,n,r){function i(i,...a){let o=t(i);return o===void 0&&r&&(o=n()),e(o,...a)}return i.unwrapped=e,i}var yr=_r();function br(){function e(e,t){return{_reducerDefinitionType:`asyncThunk`,payloadCreator:e,...t}}return e.withTypes=()=>e,{reducer(e){return Object.assign({[e.name](...t){return e(...t)}}[e.name],{_reducerDefinitionType:`reducer`})},preparedReducer(e,t){return{_reducerDefinitionType:`reducerWithPrepare`,prepare:e,reducer:t}},asyncThunk:e}}function xr({type:e,reducerName:t,createNotation:n},r,i){let a,o;if(`reducer`in r){if(n&&!Cr(r))throw Error(q(17));a=r.reducer,o=r.prepare}else a=r;i.addCase(e,a).exposeCaseReducer(t,a).exposeAction(t,o?er(e,o):er(e))}function Sr(e){return e._reducerDefinitionType===`asyncThunk`}function Cr(e){return e._reducerDefinitionType===`reducerWithPrepare`}function wr({type:e,reducerName:t},n,r,i){if(!i)throw Error(q(18));let{payloadCreator:a,fulfilled:o,pending:s,rejected:c,settled:l,options:u}=n,d=i(e,a,u);r.exposeAction(t,d),o&&r.addCase(d.fulfilled,o),s&&r.addCase(d.pending,s),c&&r.addCase(d.rejected,c),l&&r.addMatcher(d.settled,l),r.exposeCaseReducer(t,{fulfilled:o||Tr,pending:s||Tr,rejected:c||Tr,settled:l||Tr})}function Tr(){}var Er=`listener`,Dr=`completed`,Or=`cancelled`;`${Or}`,`${Dr}`,`${Er}${Or}`,`${Er}${Dr}`;var{assign:kr}=Object,Ar=`listenerMiddleware`,jr=kr(er(`${Ar}/add`),{withTypes:()=>jr});`${Ar}`;var Mr=kr(er(`${Ar}/remove`),{withTypes:()=>Mr});function q(e){return`Minified Redux Toolkit error #${e}; visit https://redux-toolkit.js.org/Errors?code=${e} for the full message or use the non-minified dev environment for full errors. `}var Nr=yr({name:`app`,initialState:{pro:!1},reducers:{}}),{actions:Pr}=Nr,Fr=Nr.reducer,J={config:e=>e.app,isPro:e=>e.app.pro,formats:e=>e.app.formats,weekStartDay:e=>e.app.weekStartDay??0,timeInterval:e=>e.app.timeInterval??30,eventDuration:e=>e.app.eventDuration??60,allDayDefault:e=>e.app.allDayDefault??!1,overlapThreshold:e=>e.app.overlapThreshold??0,isSolspaceAiConnected:e=>!!e.app.isSolspaceAiConnected},Ir=yr({name:`event`,initialState:{start:Math.floor(Date.now()/1e3),end:Math.floor(Date.now()/1e3)+3600,until:void 0,allDay:!1,repeatType:`NEVER`,repeatEndType:`NEVER`,rrule:void 0,freq:A.DAILY,interval:1,count:void 0,byweekday:void 0,bymonth:void 0,bymonthday:void 0,byyearday:void 0,bysetpos:void 0},reducers:{setStart:(e,t)=>{let n=e.end-e.start,r=e.until?e.until-e.start:void 0;e.start=t.payload,e.end=e.start+n,e.until&&e.repeatEndType===`ON_DATE`&&(e.until=Te(e,e.until)),r!==void 0&&(e.until=e.start+r),j(e)},setEnd:(e,t)=>{e.end=t.payload},setUntil:(e,t)=>{let n=t.payload;e.until=n==null?void 0:Te(e,n),j(e)},setAllDay:(e,t)=>{let{enabled:n,eventDuration:r}=t.payload;e.allDay=n;let i=n?0:new Date().getUTCHours(),a=b(e.start);a.setHours(i,0,0,0),e.start=y(a);let o=b(e.end);n?o=se(C(o),1):(o=oe(o,1),o=pe(o,a.getHours()),o=he(o,r)),e.end=y(o),e.until&&e.repeatEndType===`ON_DATE`&&(e.until=Te(e,e.until)),j(e)},setRepeatType:(e,t)=>{e.repeatType===`NEVER`&&t.payload!==`NEVER`&&(e.rrule=Se(`RDATE`,e.rrule)),e.repeatType=t.payload,j(e)},setRepeatEndType:(e,t)=>{let n=t.payload;e.repeatEndType=n,e.count=n===`AFTER`?ze(e.count):null,j(e)},setFreq:(e,t)=>{e.freq=t.payload,Be(e,t.payload),j(e)},setCount:(e,t)=>{e.count=ze(t.payload),j(e)},setInterval:(e,t)=>{e.interval=Math.max(1,t.payload),j(e)},setDays:(e,t)=>{let{type:n,values:r}=t.payload;e[n]=De(r),j(e)},setByRules:(e,t)=>{let n=t.payload;`byweekday`in n&&(e.byweekday=De(n.byweekday)),`bymonth`in n&&(e.bymonth=De(n.bymonth)),`bymonthday`in n&&(e.bymonthday=De(n.bymonthday)),`byyearday`in n&&(e.byyearday=De(n.byyearday)),`bysetpos`in n&&(e.bysetpos=De(n.bysetpos)),j(e)},clearExcludedDates:e=>{e.rrule=Se(`EXDATE`,e.rrule)},setRRule:(e,t)=>{e.rrule=t.payload||void 0},applyGeneratedSchedule:(e,t)=>{Object.assign(e,Ee(t.payload))}}}),{actions:Y}=Ir,Lr=Ir.reducer,X={state:e=>e.event},Rr=n(t()),zr=`calendar:occurrences-changed`,Br=async(e,t,n)=>{if(!n.length)return;let r=await mt(e),i=await m(Craft.getActionUrl(`calendar/occurrences/apply-edits`),{method:`POST`,headers:{Accept:`application/json`,"Content-Type":`application/json`},body:JSON.stringify({eventId:r,siteId:t,occurrenceEdits:n})});if(!i.ok){let e=c(`Couldn’t save the occurrence.`);try{let t=await i.json();e=t.message||t.error||e}catch{}throw Error(e)}window.dispatchEvent(new Event(zr))},Z=s(),Vr=(e,t)=>{let n=document.querySelector(e);n&&(n.value=t,n.dispatchEvent(new Event(`input`,{bubbles:!0})),n.dispatchEvent(new Event(`change`,{bubbles:!0})))},Hr=e=>{Vr(`#title, input[name='title']`,e)},Ur=(e,t)=>{if(!e)return;let n=CSS.escape(e);Vr(`textarea[name="fields[${n}]"], input[name="fields[${n}]"], #fields-${n}`,t??``)},Wr=e=>document.querySelector(e)?.value?.trim()??``,Gr=e=>{if(!e)return``;let t=CSS.escape(e);return Wr(`textarea[name="fields[${t}]"], input[name="fields[${t}]"], #fields-${t}`)},Kr=e=>w(b(e),`yyyy-MM-dd'T'HH:mm:ss`),qr=()=>{window.location.href=Craft.getCpUrl(`calendar/settings/solspaceai`)},Jr=(e,t)=>!e?.length||e.includes(t),Yr=({context:e})=>{let t=(0,P.useRef)(null),n=(0,P.useRef)(!1),r=I(),i=L(J.isSolspaceAiConnected),a=L(X.state),{showPopover:o,hidePopover:s}=p(),l=document.querySelector(`[data-event-ai-create-root]`),u=()=>{let t=document.querySelector(`[data-event-builder]`)?.querySelector(`input[name="rrule"]`)?.value?.trim()||``,n=a.rrule?.trim()||``,r=e=>(e.includes(`RDATE`)?2:0)+(e.includes(`EXDATE`)?2:0)+e.length/1e3,i=r(t)>=r(n)&&t||n;return{title:Wr(`#title, input[name='title']`)||`Untitled`,description:Gr(e?.descriptionFieldHandle),location:Gr(e?.locationFieldHandle),start:Kr(a.start),end:Kr(a.end),allDay:a.allDay,repeatType:a.repeatType,rrule:i,calendarId:e?.calendarId}},d=async t=>{let n=t.changedFields,i=t.occurrenceEdits??[],o=i.length>0&&(!n?.length||n.includes(`occurrenceEdits`)||n.includes(`additionalDates`));if(Jr(n,`title`)&&Hr(t.title),Jr(n,`description`)&&Ur(e?.descriptionFieldHandle,t.description),Jr(n,`location`)&&Ur(e?.locationFieldHandle,t.location),(!n?.length||[`start`,`end`,`allDay`,`repeatType`,`rrule`,`additionalDates`,`excludedDates`,`occurrenceEdits`].some(e=>n.includes(e)))&&(n?.length&&n.every(e=>[`additionalDates`,`excludedDates`,`rrule`,`occurrenceEdits`].includes(e))&&t.rrule?r(Y.setRRule(t.rrule)):r(Y.applyGeneratedSchedule({start:t.start,end:t.end,allDay:t.allDay,repeatType:t.repeatType||`NEVER`,repeatEndType:t.repeatEndType||void 0,until:t.until??void 0,rrule:t.rrule||void 0,timezone:a.timezone}))),s(),o&&e)try{await Br(document.querySelector(`[data-event-builder]`),e.siteId,i)}catch(e){Craft.cp.displayError(e instanceof Error?e.message:c(`Couldn’t save the occurrence.`))}},f=()=>{if(!i){qr();return}let e=t.current;e&&o((0,Z.jsx)(ae,{mode:`edit`,calendarSelected:!0,currentEvent:u(),onCancel:s,onApplyDraft:d}),e,{alignment:`end`,position:[`bottom`,`top`,`right`,`left`]})},m=(0,P.useRef)(f);return m.current=f,(0,P.useEffect)(()=>{if(n.current||!l||!i||!He())return;n.current=!0;let e=window.setTimeout(()=>m.current(),100);return()=>window.clearTimeout(e)},[i,l]),l?(0,Rr.createPortal)((0,Z.jsx)(Ve,{ref:t,icon:`edit`,connected:i,label:c(`Update with AI`),onClick:f}),l):null},Xr=e.div`
  padding-top: 16px;
  width: 100%;
`,Zr=e.div`
  && {
    margin: 0 0 3px;
    padding: 0;
    color: var(--gray-700);
    font-size: 13px;
    font-weight: 600;
    letter-spacing: 0.02em;
    text-transform: uppercase;
    line-height: 18px;
  }
`,Qr=e.p`
  && {
    margin: 0 0 8px;
    padding: 0;
    color: var(--gray-600);
    font-size: 13px;
    font-weight: 400;
    line-height: 18px;
  }
`,$r=e.div`
  display: flex;
  align-items: center;
  gap: 10px;
`,ei=e.div`
  position: relative;
  flex: 1;

  .react-datepicker-wrapper {
    display: block;
  }

  .react-datepicker-popper {
    z-index: 20;
  }

  ${ue}

  .react-datepicker__current-month {
    display: none;
  }

  .react-datepicker__day:not([aria-disabled="true"], .react-datepicker__day--selected) {
    --available-date-fill: color-mix(
      in srgb, var(--gray-300, #a9b5c4) 13%, var(--pane-bg, white)
    );
    background-color: var(--available-date-fill);
    color: var(--gray-900, #263440);
    font-weight: 600;

    &:hover {
      background-color: light-dark(
        color-mix(in srgb, var(--available-date-fill), black 3%),
        color-mix(in srgb, var(--available-date-fill), black 8%)
      );
    }
  }
`,ti=e.button`
  cursor: pointer;

  &.icon.minus {
    &::before {
      content: "minus";
    }
  }
`,ni=e.div`
  position: relative;
  flex-shrink: 0;
`,ri=e.button`
  display: inline-grid;
  place-items: center;
  box-sizing: border-box;
  width: max-content;
  min-width: 36px;
  aspect-ratio: 1;
  padding: 0 5px;

  color: var(--gray-800);
  background: var(--gray-100);
  border: 1px solid var(--gray-300);
  border-radius: 100%;

  font-size: 12px;
  font-weight: 700;
  line-height: 1;
  cursor: pointer;

  &:hover:not(:disabled) {
    background: var(--gray-150);
  }

  &:disabled {
    opacity: 0.5;
    cursor: default;
  }

  &.active {
    --active-background: var(--ui-control-selected-bg, var(--gray-600));
    color: var(--ui-control-selected-color, var(--white));
    background: var(--active-background);
    border-color: var(--active-background);

    &:hover:not(:disabled) {
      background: color-mix(in srgb, var(--active-background) 90%, currentColor);
    }
  }
`,ii=e.div`
  position: absolute;
  z-index: 20;

  box-sizing: border-box;
  width: min(350px, calc(100vw - 16px));
  max-height: calc(100vh - 16px);
  padding: 14px;
  overflow-y: auto;

  background: var(--modal-bg, var(--pane-bg));
  color: var(--text-color);
  border: 1px solid var(--modal-border-color, var(--gray-250, var(--gray-200)));
  border-radius: var(--radius-lg, 10px);
  box-shadow: 0 16px 36px light-dark(rgba(15, 23, 42, 0.12), rgba(0, 0, 0, 0.45));

  ul {
    margin: 0;
  }
`,ai=e.div`
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 6px;
  margin-bottom: 10px;
`,oi=e.div`
  color: var(--gray-700);
  font-size: 12px;
  font-weight: 600;
  text-transform: uppercase;
`,si=e.ul`
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 5px;
`,ci=e.li`
  display: flex;
  align-items: center;
  gap: 3px;
  padding: 3px 8px;

  background: var(--gray-050);
  border: 1px solid var(--gray-200);
  border-radius: 5px;

  font-family: monospace;
  font-size: 12px;
  line-height: 12px;

  button {
    padding: 0;
    border: 0;
    background: transparent;
    color: var(--gray-600);
    font-size: 14px;
    line-height: 1;
    cursor: pointer;
  }
`,li=e.button`
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 22px;
  width: 22px;
  height: 22px;
  margin: 0;
  padding: 0;
  border: 0;
  border-radius: var(--small-border-radius, 3px);
  background: transparent;
  color: var(--gray-600);
  font-size: 12px;
  line-height: 1;
  cursor: pointer;

  &::before {
    color: inherit;
    font-size: inherit;
  }

  &.occurrence-edit {
    ${re}
  }

  &[data-icon="remove"]::before {
    font-size: 16px;
  }

  &:hover:not(:disabled) {
    color: var(--link-color);
  }

  &:is(.occurrence-discard, .occurrence-remove):hover:not(:disabled) {
    color: var(--fg-error, var(--error-color, #b42318));
    background-color: var(--bg-error, #f851491a);
  }

  &:focus-visible {
    outline: 2px solid var(--link-color);
    outline-offset: 1px;
  }

  &:disabled {
    opacity: 0.5;
    cursor: default;
  }
`,ui=e.div`
  container-type: inline-size;

  &:empty {
    display: none;
  }

  margin: 0 20px 20px;
  padding: 16px 0 0;
  border-top: 1px solid var(--gray-200);

  > p.warning {
    color: var(--error-color, #cf1124);
  }
`,di=e.ul`
  && {
    margin: 0;
    padding: 0;
    list-style: none;
  }

  && > li {
    margin: 0;
    padding: 8px 0;
    list-style: none;
  }
`,fi=e.li`
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  grid-template-areas:
    "details actions"
    "date actions"
    "changes actions";
  align-items: start;
  gap: 2px 12px;
  line-height: 22px;

  &:not(:last-child) {
    border-bottom: 1px solid var(--gray-200);
  }

  > div {
    margin: 0;
    padding: 0;
  }

  .occurrence-details {
    grid-area: details;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 3px 5px;
    min-width: 0;
  }

  &.is-orphaned .occurrence-details {
    color: var(--gray-600);
  }

  .occurrence-title {
    flex-basis: 100%;
    min-width: 0;
    font-size: 13px;
    font-weight: 700;
    overflow-wrap: anywhere;
  }

  .occurrence-date {
    grid-area: date;
    min-width: 0;
    color: var(--gray-600);
    font-size: 13px;
    font-weight: 400;
    font-variant-numeric: tabular-nums;
    overflow-wrap: anywhere;
  }

  .occurrence-changes {
    grid-area: changes;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 4px 8px;
    min-width: 0;
    color: var(--gray-600);
    font-size: 12px;
    line-height: 1.5;
    overflow-wrap: anywhere;
  }

  .occurrence-state {
    padding: 1px 4px;
    border-radius: var(--small-border-radius, 3px);
    background-color: var(--gray-100);
    font-size: 11px;
    font-weight: 400;
    line-height: 18px;
    box-sizing: border-box;
    max-width: 100%;
    overflow-wrap: anywhere;
    color: var(--gray-600);

    &.cancelled,
    &.off-schedule {
      color: var(--fg-warning);
      background-color: var(--bg-warning);
      border: 1px solid var(--border-warning);
      line-height: 16px;
    }

    &.off-schedule {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      font-weight: 600;

      [data-icon] {
        --icon-color: var(--fg-warning);
        flex-shrink: 0;
        display: inline-flex;
        align-items: center;
        font-size: 10px;
        line-height: 1;
      }
    }
  }

  .occurrence-actions {
    grid-area: actions;
    display: flex;
    align-items: center;
    gap: 0;
  }

  @container (min-width: 440px) {
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.4fr) auto;
    grid-template-areas:
      "details date actions"
      "changes changes actions";
    column-gap: 16px;
  }

  @container (min-width: 560px) {
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.4fr) minmax(0, .7fr) auto;
    grid-template-areas: "details date changes actions";
  }
`,pi=[`start`,`end`,`until`,`timezone`,`allDay`,`repeatType`,`repeatEndType`,`rrule`],mi=e=>{let t=e?.closest(`[data-event-builder]`),n={};for(let e of pi){let r=t?.querySelector(`input[name="${e}"]`);r&&(n[e]=r.value)}return n},hi=({context:e,refreshKey:t,onOccurrencesChanged:n})=>{let r=(0,P.useRef)(null),[i,a]=(0,P.useState)([]),[o,s]=(0,P.useState)(null),[l,u]=(0,P.useState)(null),d=(0,P.useRef)(0),[f,p]=(0,P.useState)(new Map),h=L(X.state),g=L(J.formats),_=e=>ge({...e,...f.get(e.recurrenceId)},g),v=(0,P.useCallback)(()=>pt(r.current)?.settings.elementId??e.eventId,[e.eventId]),y=(0,P.useCallback)(async()=>{let t=v();if(!t)return;let n=new URL(Craft.getActionUrl(`calendar/occurrences/list`),window.location.origin);n.searchParams.set(`eventId`,String(t)),n.searchParams.set(`siteId`,String(e.siteId));let r=await m(n,{headers:{Accept:`application/json`}});if(!r.ok)return;let i=(await r.json()).occurrences??[];++d.current,a(i),u(null),p(new Map)},[e.siteId,v]);(0,P.useEffect)(()=>{y()},[y,t]);let b=(0,P.useCallback)(async()=>{let t=v();if(!t)return;let n=++d.current,i=await m(Craft.getActionUrl(`calendar/occurrences/check-schedule`),{method:`POST`,headers:{"Content-Type":`application/json`,Accept:`application/json`},body:JSON.stringify({eventId:t,siteId:e.siteId,...mi(r.current)})});if(!i.ok)return;let a=await i.json();n===d.current&&(u(new Set(a.orphaned??[])),p(new Map(a.occurrences?.map(e=>[e.recurrenceId,e])??[])))},[e.siteId,v]);(0,P.useEffect)(()=>{if(++d.current,i.length===0)return;let e=setTimeout(()=>void b(),400);return()=>clearTimeout(e)},[h,i,b]);let x=e=>l?l.has(e.recurrenceId):e.orphaned;(0,P.useEffect)(()=>{n?.(i.map(e=>({...e,...f.get(e.recurrenceId),orphaned:l?l.has(e.recurrenceId):e.orphaned})))},[i,l,f,n]);let S=async t=>{s(t.recurrenceId);try{let n=await mt(r.current);if(!n)return;_e({eventId:n,recurrenceId:f.get(t.recurrenceId)?.scheduleRecurrenceId??t.recurrenceId,siteId:e.siteId,onSave:()=>void y()})}catch{Craft.cp.displayError(c(`Couldn’t open the occurrence for editing.`))}finally{s(null)}},C=async(t,n)=>{if(await Craft.Calendar.confirmOccurrenceReset(n,_(t))){s(t.recurrenceId);try{let n=await mt(r.current);if(!n)return;let i=await m(Craft.getActionUrl(`calendar/occurrences/reset`),{method:`POST`,headers:{"Content-Type":`application/json`,Accept:`application/json`},body:JSON.stringify({eventId:n,siteId:e.siteId,recurrenceId:f.get(t.recurrenceId)?.scheduleRecurrenceId??t.recurrenceId})});if(!i.ok){let e=await i.json().catch(()=>null);Craft.cp.displayError(e?.message||c(`Couldn’t reset the occurrence.`));return}await y()}catch{Craft.cp.displayError(c(`Couldn’t reset the occurrence.`))}finally{s(null)}}};return(0,Z.jsx)(ui,{ref:r,children:i.length>0&&(0,Z.jsxs)(Z.Fragment,{children:[(0,Z.jsx)(Zr,{as:`h3`,children:c(`Edited occurrences`)}),(0,Z.jsx)(Qr,{children:c(`Occurrences with their own changes. Changes made here go live with the event.`)}),i.some(x)&&(0,Z.jsx)(Qr,{className:`warning`,children:c(`Edited occurrences that don’t fall on the schedule are kept, but hidden, until you discard them.`)}),(0,Z.jsx)(di,{children:i.map(e=>(0,Z.jsxs)(fi,{className:E(x(e)&&`is-orphaned`,e.cancelled&&`is-cancelled`),children:[(0,Z.jsxs)(`div`,{className:`occurrence-details`,children:[(0,Z.jsx)(`span`,{className:`occurrence-title`,children:e.title}),e.cancelled&&(0,Z.jsx)(`span`,{className:`occurrence-state cancelled`,children:c(`Cancelled`)}),x(e)&&(0,Z.jsxs)(`span`,{className:`occurrence-state off-schedule`,children:[(0,Z.jsx)(`span`,{"data-icon":`alert`,"aria-hidden":`true`}),c(`Off schedule`)]})]}),(0,Z.jsx)(`div`,{className:`occurrence-date`,children:_(e)}),(0,Z.jsx)(`div`,{className:`occurrence-changes`,children:(0,Z.jsx)(`span`,{children:e.changes.join(`, `)})}),(0,Z.jsxs)(`div`,{className:`occurrence-actions`,children:[!x(e)&&(0,Z.jsx)(li,{type:`button`,className:`occurrence-edit`,"aria-label":c(`Edit occurrence on {date}`,{date:_(e)}),title:c(`Edit occurrence`),disabled:o!==null,onClick:()=>void S(e),children:(0,Z.jsx)(ye,{})}),(0,Z.jsx)(li,{type:`button`,className:`icon occurrence-discard`,"data-icon":`remove`,"aria-label":`${c(`Discard`)}: ${_(e)}`,title:c(`Removes everything this occurrence changes.`),disabled:o!==null,onClick:t=>void C(e,t.currentTarget)})]})]},e.recurrenceId))})]})})},gi=e.div`
  container: calendar-schedule-preview / inline-size;

  display: flex;
  flex-direction: row;
  gap: 20px;

  padding: 20px;
  width: 100%;
  min-width: 0;
  box-sizing: border-box;

  > .field {
    margin: 0;
    width: 100%;

    .input {
      display: flex;
      flex-direction: column;
      gap: 10px;

      width: 100%;
    }
  }

  table:not(.data) {
    th, td {
      padding-block: 0;

      &:not(:first-child) {
        padding-inline-start: 0;
      }

      &:not(:last-child) {
        padding-inline-end: 0;
      }
    }
  }

  .fc {
    --fc-border-color: var(--gray-200);

    width: 100%;
    min-width: 0;
    max-width: 260px;
    color: var(--gray-600);

    .cancelled-date-label {
      position: absolute;
      width: 1px;
      height: 1px;
      padding: 0;
      overflow: hidden;
      clip-path: inset(50%);
      white-space: nowrap;
    }

    .fc-edited-date .fc-daygrid-day-frame::after {
      content: "";
      position: absolute;
      top: 4px;
      inset-inline-end: 4px;
      width: 4px;
      height: 4px;
      border-radius: 50%;
      background-color: var(--blue-600);
      pointer-events: none;
    }

    .fc-scrollgrid,
    th,
    td {
      border-color: var(--fc-border-color);
    }

    .fc-col-header-cell {
      background-color: var(--gray-100);
      color: var(--gray-600);
      text-align: center;
    }

    .fc-col-header-cell-cushion {
      padding: 5px 0;
      font-weight: 700;
    }

    .fc-header-toolbar {
      margin-bottom: 10px;

      .fc-toolbar-title {
        font-size: 14px;
        font-weight: 600;
        font-family: inherit;
      }

      .fc-button-group {
        display: flex;
        flex-direction: row;
        gap: 3px;
      }

      .fc-button {
        font-size: 10px;
      }

      .fc-today-button {
        display: none;
      }

      .fc-prev-button,
      .fc-next-button {
        display: inline-grid;
        place-items: center;
        inline-size: 30px;
        block-size: 30px;
        padding: 0;
        font-size: 12px;
        outline: none !important;
        box-shadow: none !important;
        border: 0 !important;
        color: var(--gray-700);
        border-radius: var(--radius-lg);
        background-color: var(--gray-200);

        &:hover {
          background-color: var(--gray-150);
        }

        &:focus {
          outline: none !important;
        }

        &:focus-visible {
          outline: 2px solid var(--focus-ring-color, var(--link-color)) !important;
          outline-offset: 2px;
        }

        &:active {
          background-color: var(--gray-150);
        }
      }

      .fc-prev-button {
        border-bottom-right-radius: 0;
        border-top-right-radius: 0;
      }

      .fc-next-button {
        border-bottom-left-radius: 0;
        border-top-left-radius: 0;
      }
    }

    .fc-scrollgrid {
      user-select: none;

      > thead {
        font-size: 13px;
      }

      >tbody {

        td.fc-day  {
          padding-inline-start: 0;
          padding-inline-end: 0;
          cursor: pointer;
          background-color: var(--gray-050);

          box-sizing: border-box;
          height: 32px;
          padding: 0;
          line-height: 1;
          vertical-align: middle;

          .fc-daygrid-day-number {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-sizing: border-box;
            width: 26px;
            height: 26px;
            padding: 0;
            line-height: 1;
            border: 2px solid transparent;
            border-radius: 50%;
          }

          &.fc-day-today {
            .fc-daygrid-day-number {
              border-color: var(--gray-200);
              border-color: light-dark(
                var(--gray-200),
                color-mix(in srgb, var(--focus-ring-color, var(--link-color)) 70%, var(--gray-200))
              );
            }
          }

          &.fc-has-event {
            background-color: var(--gray-150);
          }

          &.fc-extra-date {
            background-color: var(--gray-150);
          }

          &.fc-excluded-date {
            background: color-mix(in srgb, var(--red-100) 72%, white);
            color: var(--gray-600);
          }

          &.fc-cancelled-date {
            background-color: var(--yellow-050);

            .fc-daygrid-day-number {
              color: var(--yellow-700);
              text-decoration: line-through;
            }
          }

          div.fc-daygrid-day-frame {
            display: flex;
            align-items: center;
            justify-content: center;
            box-sizing: border-box;
            height: 31px;
            min-height: 31px;

            .fc-daygrid-day-top {
              display: flex;
              align-items: center;
              justify-content: center;
              flex-direction: row;
              font-size: 13px;
              width: 100%;
            }

            .fc-daygrid-day-events {
              display: none;
            }
          }
        }
      }
    }
  }
`,_i=e.div`
  display: grid;
  grid-template-columns: 260px minmax(0, 1fr);
  align-items: start;
  gap: 16px;

  margin-top: 10px;
  width: 100%;
  box-sizing: border-box;

  @container calendar-schedule-preview (max-width: 449px) {
    grid-template-columns: minmax(0, 1fr);
  }
`,vi=e.h4`
  margin: 0;
  padding: 0;
  font-size: 14px;
  font-weight: 700;
  color: var(--gray-700);
`,yi=e.p`
  margin: 0;
  padding: 0;
  font-size: 13px;
  color: var(--gray-600);
`,bi=e.p`
  margin: 0;
  padding: 0;
  font-size: 13px;
  color: var(--gray-600);
`,xi=e.div`
  min-width: 0;

  p {
    padding-top: 57px;
    word-wrap: break-word;
  }
`,Si=e.ul`
  display: flex;
  flex-direction: column;
  justify-content: ${e=>e.$count>7?`space-between`:`start`};
  gap: 5px;

  margin: 0;
  padding: 0;
  list-style: none;
`,Ci=e.li`
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 6px;
  margin: 0;
  padding: 4px 6px;

  font-size: 13px;
  line-height: 20px;
  font-variant-numeric: tabular-nums;
  white-space: nowrap;

  background-color: var(--gray-050);
  border: 1px solid var(--gray-200);
  border-radius: var(--small-border-radius, 3px);

  > span {
    flex: 1;
    min-width: 0;
  }

  .occurrence-actions {
    display: inline-flex;
    align-items: center;
    flex: 0 0 auto;
    gap: 0;
  }

  .occurrence-date {
    display: flex;
    align-items: center;
    gap: 6px;
    line-height: 18px;

    > span:first-child {
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    .occurrence-state {
      position: absolute;
      width: 1px;
      height: 1px;
      padding: 0;
      overflow: hidden;
      clip-path: inset(50%);
      white-space: nowrap;
    }
  }

  &.is-edited .occurrence-date::after {
    content: "";
    flex: 0 0 4px;
    width: 4px;
    height: 4px;
    border-radius: 50%;
    background-color: var(--blue-600);
  }

  &.is-cancelled {
    background-color: var(--yellow-050);

    .occurrence-date > span:first-child {
      color: var(--gray-600);
      text-decoration: line-through;
    }
  }
`,wi=e.ul`
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin: 0;
  padding: 0;
  list-style: none;

  li {
    padding: 3px 8px;
    border: 1px solid var(--gray-200);
    border-radius: var(--radius-sm);
    background: var(--gray-050);
    font-size: 12px;
    line-height: 1.4;
    color: var(--gray-700);
  }
`,Ti=e=>new Date(`${e.replace(` `,`T`)}Z`),Ei=(e,t,n,r=[],i,a)=>{if(!n)return[];let o=new Date(`${h(n)}T00:00:00Z`),s=i??new Date(Date.UTC(o.getUTCFullYear()+100,0,1)),c=r.filter(t=>{if(t.orphaned)return!1;let n=Ti(t.scheduleRecurrenceId??t.recurrenceId);return e.recurrenceSet?.between(n,n,!0).length===1}),l=new Map(c.map(e=>[e.scheduleRecurrenceId?.replace(` `,`T`)??e.recurrenceId.replace(` `,`T`),e])),u=t.end-t.start,d=(e.recurrenceSet?e.recurrenceSet.between(i?new Date(o.getTime()-Math.max(0,u)*1e3):o,s,!0,a===void 0?void 0:(e,t)=>t<a+c.length):[new Date(t.start*1e3)]).filter(e=>!l.has(g(e))).map(e=>{let n=e.getTime()/1e3,r=t.allDay&&t.end%86400==0?u-1:u;return{recurrenceId:g(e),scheduleRecurrenceId:g(e),start:n,end:n+r,allDay:t.allDay,title:null,edited:!1,cancelled:!1}});for(let e of c)d.push({...e,scheduleRecurrenceId:e.scheduleRecurrenceId??e.recurrenceId,edited:!0});let f=d.filter(e=>i?e.start<s.getTime()/1e3&&e.end>=o.getTime()/1e3:e.start>=o.getTime()/1e3).sort((e,t)=>e.start-t.start||e.recurrenceId.localeCompare(t.recurrenceId));return a===void 0?f:f.slice(0,a)},Di=(e,t)=>{let n=h(t),r=e.allDay?e.end:Math.max(e.start,e.end-1);return h(new Date(e.start*1e3))<=n&&h(new Date(r*1e3))>=n},Oi=(e,t=[])=>{let n=[],r=(e,t,r)=>{e>0&&n.push(c(e===1?t:r,{count:e}))},i=(e.recurrenceSet?.rdates()??[]).filter(t=>{let n=ke(e,t);return n.full&&!n.base&&n.timestamp!==e.startTimestamp}).length,a=(e.recurrenceSet?.exdates()??[]).filter(t=>ke(e,t).excluded).length,o=t.filter(e=>!e.orphaned);return r(i,`{count} additional date`,`{count} additional dates`),r(a,`{count} excluded date`,`{count} excluded dates`),r(o.filter(e=>!e.cancelled).length,`{count} edited occurrence`,`{count} edited occurrences`),r(o.filter(e=>e.cancelled).length,`{count} cancelled occurrence`,`{count} cancelled occurrences`),r(t.filter(e=>e.orphaned).length,`{count} edit off schedule`,`{count} edits off schedule`),n},ki=(e,t,n,r=`PP`,i=`PPp`)=>{let a=e=>w(b(e),n?r:i,{locale:D()});return e?.splitAt?c(`This draft changes the series from {date} onward.`,{date:a(e.splitAt)}):e?.series?.later?c(`This part of the series starts on {start} and ends before {end}.`,{start:a(t),end:a(e.series.later.start)}):e?.series?.earlier?c(`This part of the series starts on {date}.`,{date:a(t)}):null},Ai=8,ji=({context:e,onOccurrenceSaved:t,editedOccurrences:n})=>{let r=(0,P.useRef)(null),[i,a]=(0,P.useState)(!1),o=I(),s=L(J.weekStartDay),l=L(J.formats),u=l?.date.short.icu??`P`,d=l?.datetime?.short.icu??`Pp`,f=L(X.state),{start:p,rrule:m}=f,g=!!(e?.eventId&&m),[_,v]=(0,P.useState)(null),y=(0,P.useMemo)(()=>Pe(m,p),[m,p]),b=(0,P.useMemo)(()=>Ei(y,f,_?.start??null,n,_?.end),[y,f,_,n]),x=(0,P.useMemo)(()=>b.map(e=>({id:e.recurrenceId,start:h(new Date(e.start*1e3)),allDay:!0})),[b]),S=(0,P.useMemo)(()=>Ei(y,f,_?.start??null,n,void 0,Ai),[y,f,_,n]),C=e=>b.filter(t=>Di(t,e)),T=e=>[e.title,ge(e,l),e.cancelled?c(`Cancelled`):e.edited?c(`Edited occurrence`):null].filter(Boolean).join(` · `),E=(0,P.useMemo)(()=>Me(y,u),[y,u]),re=(0,P.useMemo)(()=>{let e=je(y,S.length);return e?Ce(e):null},[y,S]),ae=(0,P.useMemo)(()=>Oi(y,n),[y,n]),oe=ki(e,p,f.allDay,u,d),se=(0,P.useCallback)((e,t,n)=>{o(Y.setRRule(Ie(f,y,e,t,n)))},[o,y,f]),ce=(0,P.useCallback)(e=>{let t=we(y,e);if(t){let{timestamp:n}=ke(y,e);se(t,n,t===`exdate`)}},[se,y]),le=e=>{let t=C(e).find(e=>e.edited),r=n?.find(t=>!t.orphaned&&h(Ti(t.scheduleRecurrenceId??t.recurrenceId))===h(e));if(g&&(t||r)){de((t??r).scheduleRecurrenceId??(t??r).recurrenceId);return}let i=ke(y,e);i.base&&i.excluded?se(`exdate`,i.timestamp,!1):i.full?ce(e):i.full||se(`rdate`,i.timestamp,!0)},ue=(0,P.useCallback)(e=>ke(y,e),[y]),de=async n=>{if(e&&!i){a(!0);try{let i=await mt(r.current);_e({eventId:i,recurrenceId:n.replace(` `,`T`),siteId:e.siteId,onSave:()=>t?.()})}catch{Craft.cp.displayError(c(`Couldn’t open the occurrence for editing.`))}finally{a(!1)}}};return(0,Z.jsx)(gi,{ref:r,children:(0,Z.jsxs)(k,{children:[(0,Z.jsxs)(N,{$direction:`column`,$gap:10,children:[(0,Z.jsx)(vi,{children:c(`Schedule Preview`)}),E&&(0,Z.jsx)(yi,{children:E})]}),ae.length>0&&(0,Z.jsx)(wi,{"aria-label":c(`Schedule changes`),children:ae.map(e=>(0,Z.jsx)(`li`,{children:e},e))}),oe&&(0,Z.jsx)(yi,{children:oe}),(0,Z.jsxs)(_i,{children:[(0,Z.jsxs)(N,{$direction:`column`,$gap:10,children:[(0,Z.jsx)(ne,{...ee(),height:`auto`,expandRows:!1,themeSystem:`bootstrap5`,plugins:[te,ie],initialView:`dayGridMonth`,dayHeaderFormat:{weekday:`narrow`},dayHeaderDidMount:e=>e.el.setAttribute(`aria-label`,new Intl.DateTimeFormat(D().code,{weekday:`long`,timeZone:`UTC`}).format(e.date)),firstDay:s,timeZone:`UTC`,eventDisplay:`none`,events:x,headerToolbar:{start:`title`,end:`prev,today,next`},datesSet:e=>v({start:e.start,end:e.end,currentStart:e.view.currentStart}),dayCellClassNames:e=>{let t=ue(e.date),n=C(e.date);return[n.length>0?`fc-has-event`:``,n.length>0&&t.rdate?`fc-extra-date`:``,n.length===0&&t.excluded?`fc-excluded-date`:``,n.some(e=>e.cancelled)?`fc-cancelled-date`:``,n.some(e=>e.edited)?`fc-edited-date`:``].filter(Boolean)},dayCellContent:e=>{let t=C(e.date).map(T),n=t.length?t.join(`
`):void 0;return(0,Z.jsxs)(`span`,{title:n,children:[e.dayNumberText,n&&(0,Z.jsxs)(`span`,{className:`cancelled-date-label`,children:[`, `,n]})]})},dateClick:e=>le(e.date)}),re&&(0,Z.jsx)(bi,{children:re})]}),(0,Z.jsx)(xi,{children:S.length===0?(0,Z.jsxs)(`p`,{children:[c(`No occurrences starting from`),(0,Z.jsx)(`br`,{}),w(O(_?.currentStart??new Date),`PP`,{locale:D()})]}):(0,Z.jsx)(Si,{$count:S.length,children:S.map(e=>{let t=new Date(e.start*1e3),n=e.cancelled,r=Ti(e.scheduleRecurrenceId),a=w(O(t),u,{locale:D()}),o=we(y,r),s=g?e.scheduleRecurrenceId:null,l=c(o===`rdate`?`Remove additional date {date}`:`Exclude occurrence on {date}`,{date:a});return(0,Z.jsxs)(Ci,{title:T(e),className:[n?`is-cancelled`:``,e.edited?`is-edited`:``].filter(Boolean).join(` `),children:[(0,Z.jsxs)(`span`,{className:`occurrence-date`,children:[(0,Z.jsx)(`span`,{children:a}),e.edited&&!n&&(0,Z.jsx)(`span`,{className:`occurrence-state`,children:c(`Edited occurrence`)}),n&&(0,Z.jsx)(`span`,{className:`occurrence-state`,children:c(`Cancelled`)})]}),(0,Z.jsxs)(`div`,{className:`occurrence-actions`,children:[s&&(0,Z.jsx)(li,{type:`button`,className:`occurrence-edit`,"aria-label":c(`Edit occurrence on {date}`,{date:a}),title:c(`Edit occurrence`),disabled:i,onClick:()=>void de(s),children:(0,Z.jsx)(ye,{})}),o&&(0,Z.jsx)(li,{type:`button`,className:`icon occurrence-remove`,"data-icon":`remove`,disabled:i,"aria-label":l,title:l,onClick:()=>ce(r)})]})]},e.recurrenceId)})})})]})]})})},Mi=({context:e,refreshKey:t})=>{let n=L(X.state),{showOverlapWarnings:r,formats:i}=L(J.config),a=(0,P.useRef)(null),o=(0,P.useCallback)(()=>pt(a.current)?.settings.elementId??e?.eventId,[e?.eventId]);return e?.calendarId?(0,Z.jsx)(`div`,{ref:a,style:{padding:r?`0 20px 12px`:`0 20px`,marginTop:r?-8:0},children:(0,Z.jsx)(ve,{formats:i,enabled:r,schedule:{...n,rrule:n.rrule??``,calendarId:e.calendarId,siteId:e.siteId},resolveEventId:o,refreshKey:t})}):null},Ni=e.div`
  position: relative;
  display: grid;
  grid-template-columns: minmax(0, 1fr);

  padding: 0;
  width: 100%;

  background-color: var(--gray-100);
  border-radius: var(--radius-lg);
  box-shadow: 0 2px 6px -1px rgba(0,0,0,.05);

  @container calendar-event-builder (min-width: 760px) {
    grid-template-columns: minmax(0, 1fr) 320px;
  }

  @container calendar-event-builder (min-width: 1140px) {
    grid-template-columns: minmax(0, 1fr) 535px;
  }

  &:before {
    content: "";
    position: absolute;
    z-index: 1;

    inset: 0;
    pointer-events: none;
    border-radius: var(--radius-lg);
    box-shadow: inset 0 0 0 1px var(--custom-border-color,var(--gray-200));
  }
`,Pi=e.div`
  container: calendar-event-controls / inline-size;

  display: flex;
  flex-direction: column;

  padding: 0;
  width: 100%;
  min-width: 0;

  background-color: var(--custom-bg-color,var(--gray-050));
`,Fi=e.div`
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr)) auto;
  align-items: start;
  gap: 16px;

  padding: 20px;
  box-sizing: border-box;

  > .field {
    margin: 0;
    min-width: 0;
  }

  > .field > .input:has(> .lightswitch) {
    display: flex;
    align-items: center;
    min-block-size: 34px;
  }

  @container calendar-event-controls (max-width: 550px) {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  @container calendar-event-controls (max-width: 395px) {
    grid-template-columns: minmax(0, 1fr);
  }
`,Ii=e=>y(oe(b(e),1)),Li=(e,t,n)=>{let r=zi(t,n);return e.getTime()>=r.getTime()},Ri=({value:e,start:t,allDay:n,timeInterval:r})=>{if(n){let t=b(e),n=se(C(t),1);return y(n)}let i=b(e),a=zi(t,r);return i.getTime()>=a.getTime()?e:y(a)},zi=(e,t)=>he(b(e),t),Q=({options:e,value:t,onChange:n,translateOptions:r=!1,ariaLabel:i,...a})=>{let o=(0,P.useId)(),s=a.id??o,l=(0,P.useRef)(null),u=(0,P.useRef)(null),d=e.map(e=>({...e,value:String(e.value),label:r?c(e.label):e.label})),f=d.find(e=>e.value===String(t))??d[0],p=f?.value,m=(0,P.useRef)({onChange:n,selectedValue:p}),h=JSON.stringify(d),g=c(i??a.label??``),_=typeof Garnish<`u`&&typeof Garnish.MenuBtn==`function`;return(0,P.useEffect)(()=>{m.current={onChange:n,selectedValue:p}},[n,p]),(0,P.useEffect)(()=>{let e=l.current;if(!_||!e)return;let t=document.createElement(`div`);t.className=`menu calendar-event-dropdown-menu`,t.setAttribute(`aria-label`,g),t.style.minWidth=`${e.getBoundingClientRect().width}px`,u.current=t;let n=document.createElement(`ul`);t.append(n);for(let e of JSON.parse(h)){let t=document.createElement(`li`),r=document.createElement(`a`);if(r.dataset.scheduleValue=e.value,e.icon){let t=document.createElement(`span`);t.className=`calendar-event-dropdown-icon`,t.setAttribute(`aria-hidden`,`true`),Object.assign(t.style,xt(e.icon)),r.append(t)}let i=document.createElement(`span`);i.className=`calendar-event-dropdown-label`,i.textContent=e.label;let a=document.createElement(`span`);a.className=`calendar-event-dropdown-check`,a.dataset.icon=`check`,a.setAttribute(`aria-hidden`,`true`),r.append(i,a),t.append(r),n.append(t)}e.after(t);let r=new Garnish.MenuBtn(e,{onOptionSelect:t=>{let n=t.dataset.scheduleValue;r.hideMenu(),e.focus({preventScroll:!0});let i=m.current;n!==void 0&&n!==i.selectedValue&&i.onChange?.(n)}});r.menu.on(`show`,()=>{t.style.minWidth=`${e.getBoundingClientRect().width}px`});let i=t=>{t.key===`Escape`&&r.showingMenu&&(t.preventDefault(),t.stopPropagation(),r.hideMenu(),e.focus({preventScroll:!0}))};return e.addEventListener(`keydown`,i,!0),()=>{e.removeEventListener(`keydown`,i,!0),r.hideMenu(),r.destroy(),t.remove(),u.current=null}},[h,_,g]),(0,P.useEffect)(()=>{u.current?.querySelectorAll(`[data-schedule-value]`).forEach(e=>{e.classList.toggle(`sel`,e.dataset.scheduleValue===p)})},[h,_,g,p]),(0,Z.jsx)(k,{...a,id:s,children:_?(0,Z.jsxs)(Ct,{ref:l,id:s,type:`button`,className:`btn menubtn fullwidth`,"aria-label":g?`${g}: ${f?.label??``}`:f?.label,disabled:!d.length,children:[f?.icon&&(0,Z.jsx)(`span`,{className:`calendar-event-dropdown-icon`,style:xt(f.icon),"aria-hidden":`true`}),(0,Z.jsx)(`span`,{className:`calendar-event-dropdown-label`,children:f?.label})]}):(0,Z.jsx)(`div`,{className:`select fullwidth`,children:(0,Z.jsx)(`select`,{id:s,"aria-label":i?g:void 0,className:`fullwidth`,value:p,onChange:e=>n?.(e.target.value),children:d.map(e=>(0,Z.jsx)(`option`,{value:e.value,children:e.label},e.value))})})})},Bi=e=>{if(!e.trim())return null;let t=Number(e);return Number.isFinite(t)?Math.trunc(t):null},Vi=({inputValue:e,value:t,min:n})=>{let r=Bi(e)??n??t??0;return n===void 0?r:Math.max(r,n)},Hi=({value:e,min:t,debounceMs:n,onChange:r})=>{let[i,a]=(0,P.useState)(e?.toString()??``),o=(0,P.useRef)(void 0),s=(0,P.useCallback)(()=>{o.current!==void 0&&(window.clearTimeout(o.current),o.current=void 0)},[]),c=(0,P.useCallback)((e,t=`debounced`)=>{s(),r&&(!n||t===`immediate`?r(e):o.current=window.setTimeout(()=>{o.current=void 0,r(e)},n))},[s,n,r]);return(0,P.useEffect)(()=>{a(e?.toString()??``)},[e]),(0,P.useEffect)(()=>s,[s]),{inputValue:i,handleChange:(0,P.useCallback)(e=>{e.stopPropagation();let n=e.currentTarget.value;a(n);let r=Bi(n);r===null||t!==void 0&&r<t?s():c(r)},[s,c,t]),handleBlur:(0,P.useCallback)(n=>{n.stopPropagation();let r=Vi({inputValue:i,value:e,min:t});a(r.toString()),c(r,`immediate`)},[c,i,t,e])}},Ui=({value:e,min:t,debounceMs:n,onChange:r,...i})=>{let{inputValue:a,handleChange:o,handleBlur:s}=Hi({value:e,min:t,debounceMs:n,onChange:r});return(0,Z.jsx)(k,{...i,children:(0,Z.jsx)(`input`,{type:`number`,className:`text number`,min:t,step:1,value:a,onChange:o,onBlur:s})})},Wi=()=>null,Gi=[{value:`MO`,label:`Monday`,days:[M.MO.weekday]},{value:`TU`,label:`Tuesday`,days:[M.TU.weekday]},{value:`WE`,label:`Wednesday`,days:[M.WE.weekday]},{value:`TH`,label:`Thursday`,days:[M.TH.weekday]},{value:`FR`,label:`Friday`,days:[M.FR.weekday]},{value:`SA`,label:`Saturday`,days:[M.SA.weekday]},{value:`SU`,label:`Sunday`,days:[M.SU.weekday]},{value:`WD`,label:`Weekday (Mon-Fri)`,days:[M.MO.weekday,M.TU.weekday,M.WE.weekday,M.TH.weekday,M.FR.weekday]},{value:`WEK`,label:`Weekend (Sat/Sun)`,days:[M.SA.weekday,M.SU.weekday]}],Ki=e=>{if(e&&e.length!==0)return Array.from(new Set(e)).sort((e,t)=>e-t)},qi=(e,t)=>{let n=Ki(e),r=Ki(t);return!n||!r||n.length!==r.length?!1:n.every((e,t)=>e===r[t])},Ji=(e,t)=>{if(e){let t=Gi.find(t=>qi(t.days,e));if(t)return t.value}if(t!==void 0){let e=Gi.find(e=>e.days.length===1&&e.days[0]===t);if(e)return e.value}return Gi[0].value},Yi=e=>Gi.find(t=>t.value===e)?.days??[M.MO.weekday],Xi=`5px`,Zi=e.button`
  width: 100%;
  padding: 0.5rem;

  background-color: var(--gray-150);
  border-right: 1px solid var(--gray-050);
  border-bottom: 1px solid var(--gray-050);
  border-left: none;
  border-top: none;
`,Qi=e(Zi)`
  cursor: pointer;
  width: 100%;

  &:hover {
    background: var(--gray-200);
  }

  &.active {
    color: white;
    background: var(--gray-600);
  }
`,$i=e(Zi)`
  background: var(--gray-150);

  user-select: none;
  pointer-events: none;
`,ea=e.div`
  display: grid;
  gap: 0;
  padding: 0;

  background: var(--button-bg);
  border: 1px solid var(--gray-050);
  border-radius: var(--button-border-radius);

  &, &:after, &:before {
    box-sizing: initial !important;
  }
`,ta=e(ea)`
  grid-template-columns: repeat(7, 1fr);

  ${Zi} {
    &:first-child {
      border-top-left-radius: var(--button-border-radius);
    }

    &:nth-child(7) {
      border-top-right-radius: var(--button-border-radius);
    }

    &:last-child {
      border-bottom-right-radius: var(--button-border-radius);
    }

    &:nth-child(29) {
      border-bottom-left-radius: var(--button-border-radius);
    }

    &:nth-child(7n) {
      border-right: none;
    }

    &:nth-child(n + 29) {
      border-bottom: none;
    }
  }
`,na=e(ea)`
  --weekday-selected-bg: var(--ui-control-selected-bg, var(--bg-selection-dark));
  --weekday-selected-color: var(--ui-control-selected-color, #fff);
  grid-template-columns: repeat(7, minmax(0, 1fr));
  gap: 1px;
  border: 0;
  background: var(--pane-bg);

  ${Qi} {
    display: grid;
    place-items: center;
    min-width: 0;
    min-height: var(--ui-control-height, 34px);
    padding: 4px clamp(3px, 1vw, 10px);
    border: 0;
    background: var(--gray-200);
    background: light-dark(
      var(--gray-200),
      color-mix(in srgb, var(--button-bg) 95%, var(--button-text-color))
    );
    color: var(--button-text-color);

    &:hover {
      background: var(--button-bg--hover);
      background: light-dark(
        color-mix(in srgb, var(--gray-200), var(--gray-300) 25%),
        color-mix(in srgb, var(--button-bg) 90%, var(--button-text-color))
      );
    }

    &[aria-pressed="true"] {
      background: var(--weekday-selected-bg);
      color: var(--weekday-selected-color);

      &:hover {
        background: color-mix(in srgb, var(--weekday-selected-bg) 92%, var(--weekday-selected-color));
      }
    }

    &:focus-visible {
      outline: 2px solid var(--focus-ring-color, var(--link-color));
      outline-offset: -2px;
    }

    &:first-child {
      border-start-start-radius: var(--button-border-radius);
      border-end-start-radius: var(--button-border-radius);
    }

    &:last-child {
      border-start-end-radius: var(--button-border-radius);
      border-end-end-radius: var(--button-border-radius);
    }
  }
`,ra=e(ea)`
  grid-template-columns: repeat(4, 1fr);

  ${Zi} {
    &:first-child {
      border-top-left-radius: ${Xi};
    }

    &:nth-child(4) {
      border-top-right-radius: ${Xi};
    }

    &:nth-child(9) {
      border-bottom-left-radius: ${Xi};
    }

    &:last-child {
      border-bottom-right-radius: ${Xi};
    }

    &:nth-child(4n) {
      border-right: none;
    }

    &:nth-child(n + 9) {
      border-bottom: none;
    }
  }
`,ia=({label:e,values:t,onChange:n})=>(0,Z.jsx)(k,{label:e,children:(0,Z.jsxs)(ta,{children:[Array.from({length:31},(e,t)=>t+1).map(e=>(0,Z.jsx)(Qi,{type:`button`,className:E(t.includes(e)&&`active`),onClick:()=>{let r=t.filter(t=>t!==e);t.includes(e)||(r=[...r,e]),r.length!==0&&(r.sort((e,t)=>e-t),n(r))},children:e},e)),Array.from({length:4},(e,t)=>t+1).map(e=>(0,Z.jsx)($i,{},e))]})}),aa=[{value:`MONTHDAY`,label:`On day of month`},{value:`WEEKDAY`,label:`On the nth weekday`}],oa=[{value:1,label:`First`},{value:2,label:`Second`},{value:3,label:`Third`},{value:4,label:`Fourth`},{value:-1,label:`Last`}],sa=()=>{let e=I(),{start:t,bymonthday:n,byweekday:r,bysetpos:i}=L(X.state),a=b(t),o=a.getDate(),s=(a.getDay()+6)%7,c=i?.length&&r?.length?`WEEKDAY`:`MONTHDAY`,l=n?.length?n:[o],u=i?.[0]??1,d=Ji(r,s),f=t=>{e(Y.setByRules({bymonthday:t.length?t:void 0,byweekday:void 0,bysetpos:void 0}))},p=(t,n)=>{e(Y.setByRules({bymonthday:void 0,byweekday:Yi(t),bysetpos:[n]}))};return(0,Z.jsxs)(N,{$direction:`column`,style:{margin:`20px 0 0`,width:`100%`},children:[(0,Z.jsx)(Q,{translateOptions:!0,label:`Repeat on`,value:c,options:aa,onChange:e=>{e===`WEEKDAY`?p(d,u):f(l)}}),c===`MONTHDAY`&&(0,Z.jsx)(ia,{label:`Days of Month`,values:l,onChange:e=>f(e)}),c===`WEEKDAY`&&(0,Z.jsxs)(N,{children:[(0,Z.jsx)(Q,{translateOptions:!0,label:`Position`,value:u,options:oa,onChange:e=>p(d,Number.parseInt(e,10))}),(0,Z.jsx)(Q,{translateOptions:!0,label:`Day`,value:d,options:Gi.map(e=>({value:e.value,label:e.label})),onChange:e=>p(e,u)})]})]})},ca=[{weekday:M.SU,label:`Sun`},{weekday:M.MO,label:`Mon`},{weekday:M.TU,label:`Tue`},{weekday:M.WE,label:`Wed`},{weekday:M.TH,label:`Thu`},{weekday:M.FR,label:`Fri`},{weekday:M.SA,label:`Sat`}],la=()=>{let e=I(),{byweekday:t}=L(X.state);return(0,Z.jsx)(N,{$direction:`column`,style:{margin:`20px 0 0`,width:`100%`},children:(0,Z.jsx)(k,{label:`On`,children:(0,Z.jsx)(na,{children:ca.map(({weekday:n,label:r})=>(0,Z.jsx)(Qi,{type:`button`,"aria-pressed":t?.includes(n.weekday)??!1,onClick:()=>{let r=t?[...t]:[];r.includes(n.weekday)?r=r.filter(e=>e!==n.weekday):r.push(n.weekday),r.length!==0&&e(Y.setDays({type:`byweekday`,values:r}))},children:c(r)},n.weekday))})})})},ua=[{value:`MONTHDAY`,label:`On specific date`},{value:`WEEKDAY`,label:`On the nth weekday`}],da=[{value:1,label:`First`},{value:2,label:`Second`},{value:3,label:`Third`},{value:4,label:`Fourth`},{value:-1,label:`Last`}],fa=[{value:1,label:`Jan`},{value:2,label:`Feb`},{value:3,label:`Mar`},{value:4,label:`Apr`},{value:5,label:`May`},{value:6,label:`Jun`},{value:7,label:`Jul`},{value:8,label:`Aug`},{value:9,label:`Sep`},{value:10,label:`Oct`},{value:11,label:`Nov`},{value:12,label:`Dec`}],pa=()=>{let e=I(),{start:t,bymonth:n,bymonthday:r,byweekday:i,bysetpos:a}=L(X.state),o=b(t),s=o.getDate(),l=o.getMonth()+1,u=(o.getDay()+6)%7,d=a?.length&&i?.length?`WEEKDAY`:`MONTHDAY`,f=r?.length?r:[s],p=n?.length?n:[l],m=a?.[0]??1,h=Ji(i,u),g=(t,n)=>{e(Y.setByRules({bymonth:t.length?t:void 0,bymonthday:n.length?n:void 0,byweekday:void 0,bysetpos:void 0}))},_=(t,n,r)=>{e(Y.setByRules({bymonth:t.length?t:void 0,bymonthday:void 0,byweekday:Yi(n),bysetpos:[r]}))};return(0,Z.jsxs)(N,{$direction:`column`,style:{margin:`20px 0 0`,width:`100%`},children:[(0,Z.jsx)(k,{label:`Month`,children:(0,Z.jsx)(ra,{children:fa.map(e=>{let t=p.includes(e.value);return(0,Z.jsx)(Qi,{type:`button`,className:E(t&&`active`),onClick:()=>{let n=p.filter(t=>t!==e.value);t||(n=[...n,e.value]),n.length!==0&&(n.sort((e,t)=>e-t),d===`WEEKDAY`?_(n,h,m):g(n,f))},children:c(e.label)},e.value)})})}),(0,Z.jsx)(Q,{translateOptions:!0,label:`Repeat on`,value:d,options:ua,onChange:e=>{e===`WEEKDAY`?_(p,h,m):g(p,f)}}),d===`MONTHDAY`&&(0,Z.jsx)(ia,{label:`Days of Month`,values:f,onChange:e=>g(p,e)}),d===`WEEKDAY`&&(0,Z.jsxs)(N,{children:[(0,Z.jsx)(Q,{translateOptions:!0,label:`Position`,value:m,options:da,onChange:e=>_(p,h,Number.parseInt(e,10))}),(0,Z.jsx)(Q,{translateOptions:!0,label:`Day`,value:h,options:Gi.map(e=>({value:e.value,label:e.label})),onChange:e=>_(p,e,m)})]})]})},ma=()=>{let{freq:e}=L(X.state);return e===A.DAILY?(0,Z.jsx)(Wi,{}):e===A.WEEKLY?(0,Z.jsx)(la,{}):e===A.MONTHLY?(0,Z.jsx)(sa,{}):e===A.YEARLY?(0,Z.jsx)(pa,{}):null},ha=e=>(0,Z.jsx)(`svg`,{xmlns:`http://www.w3.org/2000/svg`,viewBox:`0 0 640 640`,fill:`currentColor`,"aria-hidden":`true`,focusable:`false`,...e,children:(0,Z.jsx)(`path`,{d:`M297.4 470.6C309.9 483.1 330.2 483.1 342.7 470.6L534.7 278.6C547.2 266.1 547.2 245.8 534.7 233.3C522.2 220.8 501.9 220.8 489.4 233.3L320 402.7L150.6 233.4C138.1 220.9 117.8 220.9 105.3 233.4C92.8 245.9 92.8 266.2 105.3 278.7L297.3 470.7z`})}),ga=e=>(0,Z.jsx)(`svg`,{xmlns:`http://www.w3.org/2000/svg`,viewBox:`0 0 640 640`,fill:`currentColor`,"aria-hidden":`true`,focusable:`false`,...e,children:(0,Z.jsx)(`path`,{d:`M297.4 169.4C309.9 156.9 330.2 156.9 342.7 169.4L534.7 361.4C547.2 373.9 547.2 394.2 534.7 406.7C522.2 419.2 501.9 419.2 489.4 406.7L320 237.3L150.6 406.6C138.1 419.1 117.8 419.1 105.3 406.6C92.8 394.1 92.8 373.8 105.3 361.3L297.3 169.3z`})}),_a=()=>{let e=I(),{interval:t}=L(X.state);return(0,Z.jsxs)(va,{children:[(0,Z.jsx)(`span`,{children:c(`Every`)}),(0,Z.jsx)(ya,{"aria-label":c(`Repeat interval`),type:`text`,className:`text`,value:t,onChange:t=>{let n=parseInt(t.target.value,10)||1;e(Y.setInterval(n))}}),(0,Z.jsxs)(ba,{children:[(0,Z.jsx)(xa,{type:`button`,"aria-label":c(`Increase interval`),onClick:()=>e(Y.setInterval(t+1)),children:(0,Z.jsx)(ga,{})}),(0,Z.jsx)(xa,{type:`button`,"aria-label":c(`Decrease interval`),onClick:()=>e(Y.setInterval(t-1)),children:(0,Z.jsx)(ha,{})})]})]})},va=e.div`
  display: flex;
  flex-direction: row;
  align-items: center;
  gap: 8px;
`,ya=e.input`
  width: 60px;
`,ba=e.div`
  display: inline-flex;
  flex: 0 0 auto;
  flex-direction: column;
  width: 26px;
`,xa=e.button`
  display: flex;
  align-items: center;
  justify-content: center;

  width: 26px;
  height: 18px;
  margin: 0;
  padding: 0;

  color: var(--gray-800);
  cursor: pointer;
  appearance: none;

  border: 1px solid var(--gray-050);
  background: var(--gray-200);

  svg {
    display: block;
    width: 12px;
    height: 12px;
  }

  &:first-child {
    border-radius: 5px 5px 0 0;
  }

  &:last-child {
    margin-top: -1px;
    border-radius: 0 0 5px 5px;
  }

  &:hover {
    position: relative;
    z-index: 1;
    color: var(--gray-800);
    background: var(--button-bg--hover);
  }

  &:focus-visible {
    position: relative;
    z-index: 2;
    outline: 2px solid var(--blue-500);
    outline-offset: 1px;
  }

  &:active {
    background: var(--button-bg--active);
  }
`,Sa=d({position:[`bottom`,`top`],alignment:`end`,padding:8}),Ca=(e,t,n,r)=>{let[i,a]=(0,P.useState)();return(0,P.useLayoutEffect)(()=>{if(!e)return;let i=t.current,o=n.current,s=r.current;if(!i||!o||!s)return;let c=()=>{let e=u({anchorRect:i.getBoundingClientRect(),popoverRect:o.getBoundingClientRect(),viewportWidth:window.innerWidth,viewportHeight:window.innerHeight,options:Sa}),t=s.getBoundingClientRect(),n={top:e.top-t.top,left:e.left-t.left};a(e=>e?.top===n.top&&e.left===n.left?e:n)};c();let l=new ResizeObserver(c);return l.observe(i),l.observe(o),window.addEventListener(`resize`,c),window.addEventListener(`scroll`,c,!0),()=>{l.disconnect(),window.removeEventListener(`resize`,c),window.removeEventListener(`scroll`,c,!0)}},[e,t,n,r]),i},wa=(e,t,n)=>{(0,P.useEffect)(()=>{if(!e)return;let r=e=>{let r=e.target;t.some(e=>e.current?.contains(r))||n()},i=e=>{e.key===`Escape`&&n()};return window.addEventListener(`mousedown`,r),window.addEventListener(`keydown`,i),()=>{window.removeEventListener(`mousedown`,r),window.removeEventListener(`keydown`,i)}},[e,n,t])},Ta=({title:e,description:t,actionLabel:n,actionClass:r,popoverTitle:i,dates:a,openToDate:o,weekStartDay:s,formatDate:l,filterDate:u,onAdd:d,onRemove:f,onClear:p})=>{let[m,h]=(0,P.useState)(!1),g=(0,P.useRef)(null),_=(0,P.useRef)(null),v=(0,P.useRef)(null),b=Ca(m,_,v,g);return(0,P.useEffect)(()=>{a.length===0&&h(!1)},[a.length]),wa(m,[_,v],()=>h(!1)),(0,Z.jsxs)(Xr,{children:[(0,Z.jsx)(Zr,{children:c(e)}),t&&(0,Z.jsx)(Qr,{children:c(t)}),(0,Z.jsxs)($r,{children:[(0,Z.jsxs)(ni,{ref:g,children:[(0,Z.jsx)(ri,{ref:_,type:`button`,disabled:a.length===0,className:E({active:m}),onClick:()=>{a.length!==0&&h(e=>!e)},children:a.length}),m&&(0,Z.jsxs)(ii,{ref:v,style:{top:b?.top??0,left:b?.left??0,visibility:b?`visible`:`hidden`},children:[(0,Z.jsxs)(ai,{children:[(0,Z.jsx)(oi,{children:c(i)}),p&&(0,Z.jsx)(`button`,{type:`button`,className:`btn small`,onClick:p,children:c(`Clear all`)})]}),(0,Z.jsx)(si,{children:a.map(e=>(0,Z.jsxs)(ci,{children:[(0,Z.jsx)(`span`,{children:l(e)}),(0,Z.jsx)(`button`,{type:`button`,"aria-label":c(`Remove date {date}`,{date:l(e)}),onClick:()=>f(e),children:`×`})]},e))})]})]}),o?(0,Z.jsx)(ei,{children:(0,Z.jsx)(de,{...x(),selected:null,onChange:e=>{e&&d(y(C(e)))},customInput:(0,Z.jsx)(Ea,{label:n,className:E(`btn`,r)}),shouldCloseOnSelect:!0,showTimeSelect:!1,showMonthDropdown:!0,showYearDropdown:!0,dropdownMode:`select`,renderCustomHeader:e=>(0,Z.jsx)(fe,{...e}),todayButton:c(`Today`),openToDate:o,calendarStartDay:s,filterDate:u})}):(0,Z.jsx)(Ea,{label:n,className:E(`btn`,r),disabled:!0})]}),!o&&(0,Z.jsx)(Qr,{role:`status`,style:{marginBlockStart:8},children:c(`No dates to exclude.`)})]})},Ea=(0,P.forwardRef)(({label:e,...t},n)=>(0,Z.jsx)(ti,{type:`button`,ref:n,...t,children:c(e)}));Ea.displayName=`PickerTrigger`;var Da=e.div`
  display: flex;
  flex-direction: column;
  padding: 0 20px 20px;
  box-sizing: border-box;
  width: 100%;

  > div:not(:last-child) {
    flex-wrap: wrap;
  }
`,Oa=e.div`
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
  margin-top: 20px;
  border-block-start: 1px solid var(--gray-200);

  @container calendar-event-controls (max-width: 440px) {
    grid-template-columns: minmax(0, 1fr);
    gap: 0;
  }
`,ka=()=>{let e=I(),t=L(X.state),{start:n,rrule:r}=t,i=(0,P.useMemo)(()=>Pe(r,n),[r,n]),{startTimestamp:a,baseRule:o,recurrenceSet:s}=i,c=(0,P.useMemo)(()=>s?Array.from(new Set(s.rdates().map(e=>y(C(O(e)))).filter(e=>o?!0:e!==a))).sort((e,t)=>e-t):[],[o,s,a]),l=(0,P.useMemo)(()=>s?Array.from(new Set(s.exdates().map(e=>y(C(O(e)))))).sort((e,t)=>e-t):[],[s]),u=(0,P.useMemo)(()=>new Set(c),[c]),d=(0,P.useMemo)(()=>Fe(i),[i]),f=(0,P.useCallback)(e=>{let t=v(C(e)),n=_(le(e)),r=o?o.between(t,n,!0).length>0:!1,i=s?s.between(t,n,!0).length>0:y(C(e))===a;return{full:i,base:r,excluded:r&&!i}},[o,s,a]),p=n=>{let r=n({baseRule:o,rdates:s?.rdates().filter(e=>o?!0:y(C(O(e)))!==a)??[],exdates:s?.exdates()??[]});e(Y.setRRule(Ae(t,r.baseRule,Aa(r.rdates),Aa(r.exdates))))};return{addedDates:c,excludedDates:l,addFixedDate:(e,n)=>{if(e===`exdate`&&Le(i,n))return;let r=Ne(t,n);p(({baseRule:t,rdates:n,exdates:i})=>({baseRule:t,rdates:e===`rdate`?[...n,r]:Re(n,r.getTime()),exdates:e===`exdate`?[...i,r]:i}))},removeFixedDate:(e,n)=>{if(e===`rdate`&&Le(i,n))return;let r=Ne(t,n).getTime();p(({baseRule:t,rdates:n,exdates:i})=>({baseRule:t,rdates:e===`rdate`?Re(n,r):n,exdates:e===`exdate`?Re(i,r):i}))},canAddOccurrence:(0,P.useCallback)(e=>{let t=y(C(e)),n=f(e);return!n.full&&!n.excluded&&!u.has(t)},[u,f]),canExcludeOccurrence:(0,P.useCallback)(e=>Oe(i,v(e)),[i]),firstExcludableDate:d,getStatus:f}},Aa=e=>{let t=new Map(e.map(e=>[e.getTime(),e])).values();return Array.from(t).sort((e,t)=>e.getTime()-t.getTime())},ja=[{value:`NEVER`,label:`Never`},{value:`DAILY`,label:`Every Day`,icon:`day`},{value:`WEEKLY`,label:`Every Week`,icon:`week`},{value:`MONTHLY`,label:`Every Month`,icon:`month`},{value:`YEARLY`,label:`Every Year`,icon:`year`},{value:`CUSTOM`,label:`Custom`,icon:`custom`}],Ma=[{value:`NEVER`,label:`Never`},{value:`AFTER`,label:`After`},{value:`ON_DATE`,label:`On date`}],Na=e=>[{value:A.DAILY,label:e?`Days`:`Day`},{value:A.WEEKLY,label:e?`Weeks`:`Week`},{value:A.MONTHLY,label:e?`Months`:`Month`},{value:A.YEARLY,label:e?`Years`:`Year`}],Pa=300,Fa=()=>{let e=I(),t=L(X.state),n=L(J.weekStartDay),r=L(J.formats)?.date.short.icu??`P`,{repeatType:i,repeatEndType:a,count:o,until:s,freq:c,start:l,interval:u}=t,d=i!==`NEVER`,{addedDates:f,excludedDates:p,addFixedDate:m,removeFixedDate:h,canAddOccurrence:g,canExcludeOccurrence:_,firstExcludableDate:v}=ka(),y=(0,P.useMemo)(()=>b(l),[l]),x=e=>w(b(e),r,{locale:D()});return(0,Z.jsxs)(Da,{children:[(0,Z.jsxs)(N,{$alignItems:`end`,style:{width:`100%`},children:[(0,Z.jsx)(Q,{translateOptions:!0,label:`Repeats`,value:i,options:ja,onChange:t=>e(Y.setRepeatType(t))}),i===`CUSTOM`&&(0,Z.jsxs)(Z.Fragment,{children:[(0,Z.jsx)(_a,{}),(0,Z.jsx)(Q,{translateOptions:!0,label:``,ariaLabel:`Repeat interval`,value:c,options:Na(u>1),onChange:t=>e(Y.setFreq(Number.parseInt(t,10)))})]})]}),i===`CUSTOM`&&(0,Z.jsx)(ma,{}),i!==`NEVER`&&(0,Z.jsxs)(N,{style:{margin:`20px 0 0`,width:`100%`},children:[(0,Z.jsx)(Q,{translateOptions:!0,label:`Ends`,options:Ma,value:a,onChange:t=>e(Y.setRepeatEndType(t))}),a===`AFTER`&&(0,Z.jsx)(Ui,{label:`Times`,value:o,min:1,debounceMs:Pa,onChange:t=>e(Y.setCount(t))}),a===`ON_DATE`&&(0,Z.jsx)(me,{label:``,value:s||null,onChange:t=>e(Y.setUntil(t)),datePickerProps:{dateFormat:r,showTimeInput:!1,showMonthDropdown:!0,showYearDropdown:!0,dropdownMode:`select`,calendarStartDay:n,minDate:y}})]}),(0,Z.jsxs)(Oa,{children:[(0,Z.jsx)(Ta,{title:`Additional Dates`,description:`Add dates outside the recurring pattern.`,actionLabel:`Add Dates`,actionClass:`icon add dashed`,popoverTitle:`Additional Dates`,dates:f,openToDate:y,formatDate:x,filterDate:g,weekStartDay:n,onAdd:e=>m(`rdate`,e),onRemove:e=>h(`rdate`,e)}),d&&(0,Z.jsx)(Ta,{title:`Excluded Dates`,description:`Remove dates generated by the recurring pattern.`,actionLabel:`Remove Dates`,actionClass:`icon dashed minus`,popoverTitle:`Excluded Dates`,dates:p,openToDate:v,formatDate:x,filterDate:_,weekStartDay:n,onAdd:e=>m(`exdate`,e),onRemove:e=>h(`exdate`,e),onClear:()=>e(Y.clearExcludedDates())})]})]})},Ia=({context:e,onOccurrenceSaved:t})=>{let n=(0,P.useId)(),r=(0,P.useId)(),i=(0,P.useId)(),[a,o]=(0,P.useState)(0),[s,l]=(0,P.useState)([]);(0,P.useEffect)(()=>{let e=()=>o(e=>e+1);return window.addEventListener(zr,e),()=>window.removeEventListener(zr,e)},[]);let u=I(),{start:d,end:f,allDay:p}=L(X.state),{date:m,time:h,datetime:g}=L(J.formats),_=L(J.weekStartDay),v=L(J.timeInterval),y=L(J.eventDuration),x=(0,P.useMemo)(()=>p?m.short.icu:g.short.icu,[p,m,g]),S=(0,P.useMemo)(()=>p?Ii(f):f,[p,f]);return(0,Z.jsxs)(Ni,{children:[(0,Z.jsxs)(Pi,{children:[(0,Z.jsxs)(Fi,{children:[(0,Z.jsx)(me,{id:r,label:`Starts`,value:d,onChange:e=>u(Y.setStart(e)),datePickerProps:{id:r,showIcon:!0,icon:(0,Z.jsx)(ce,{}),toggleCalendarOnIconClick:!0,showTimeSelect:!p,showMonthDropdown:!0,showYearDropdown:!0,dropdownMode:`select`,dateFormat:x,timeFormat:h.short.icu,todayButton:c(`Today`),calendarStartDay:_,timeIntervals:v}}),(0,Z.jsx)(me,{id:i,label:`Ends`,value:S,onChange:e=>{e!=null&&u(Y.setEnd(Ri({value:e,start:d,allDay:p,timeInterval:v})))},datePickerProps:{id:i,showIcon:!0,icon:(0,Z.jsx)(ce,{}),toggleCalendarOnIconClick:!0,minDate:b(d),showTimeSelect:!p,showMonthDropdown:!0,showYearDropdown:!0,dropdownMode:`select`,dateFormat:x,timeFormat:h.short.icu,todayButton:c(`Today`),calendarStartDay:_,timeIntervals:v,filterTime:e=>Li(new Date(e),d,v)}}),(0,Z.jsx)(xe,{id:n,label:`All Day`,enabled:p,style:{margin:0},onClick:e=>u(Y.setAllDay({enabled:e,eventDuration:y}))})]}),(0,Z.jsx)(Mi,{context:e,refreshKey:a}),(0,Z.jsx)(Fa,{}),e?.eventId&&(0,Z.jsx)(hi,{context:e,refreshKey:a,onOccurrencesChanged:l})]}),(0,Z.jsx)(ji,{context:e,editedOccurrences:s,onOccurrenceSaved:()=>{o(e=>e+1),t?.()}})]})},La=e.div`
  container: calendar-event-builder / inline-size;

  code {
    display: block;
    padding: 12px;
    background-color: var(--gray-100);
    border: 1px solid var(--gray-300);
    border-radius: 4px;
    font-size: 12px;
    line-height: 1.4;
    color: var(--gray-800);
  }
`,Ra=e.div`
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 12px 20px;

  > p {
    margin: 0;
    padding: 10px 14px;
    border-radius: var(--large-border-radius, 5px);
    background: var(--blue-050, #edf3fa);
    color: var(--gray-700);
  }

  > nav {
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    gap: 6px 16px;
    color: var(--gray-600);
  }
`,za=({context:e})=>{let{allDay:t}=L(X.state),n=L(J.formats),r=(e,t=!1)=>w(O(new Date(e*1e3)),t?n?.datetime.short.icu??`Pp`:n?.date.short.icu??`P`,{locale:D()}),{splitAt:i,series:a}=e,o=a?.earlier??null,s=a?.later??null;return!i&&!o&&!s?null:(0,Z.jsxs)(Ra,{children:[i&&(0,Z.jsx)(`p`,{children:c(`This draft changes the event from {date} on. Applying it makes the occurrences before then a separate event in the same series.`,{date:r(i,!t)})}),(o||s)&&(0,Z.jsxs)(`nav`,{children:[(0,Z.jsx)(`span`,{children:c(`Part of a series`)}),o&&(0,Z.jsxs)(`a`,{href:o.url,children:[`← `,c(`Earlier part, from {date}`,{date:r(o.start)})]}),s&&(0,Z.jsxs)(`a`,{href:s.url,children:[c(`Later part, from {date}`,{date:r(s.start)}),` →`]})]})]})},Ba=({context:e})=>{let{rrule:t}=L(X.state),n=(0,P.useMemo)(Tt,[]),r=t?be(t,{forceset:!0}).all((e,t)=>t<10).map(e=>{let t=O(e);return`${w(t,`yyyy-MM-dd HH:mm`)} [${Ue(e)}]`}):[];return(0,Z.jsxs)(f,{children:[(0,Z.jsx)(wt,{}),(0,Z.jsxs)(La,{children:[e&&(0,Z.jsx)(za,{context:e}),(0,Z.jsx)(Yr,{context:e}),(0,Z.jsx)(Ia,{context:e}),n&&(0,Z.jsxs)(`code`,{children:[(0,Z.jsx)(`pre`,{children:t}),(0,Z.jsx)(`pre`,{children:JSON.stringify(r,null,2)})]})]})]})},Va=(e,t)=>{let{start:n,end:r,until:i,timezone:a,allDay:o,rrule:s,repeatType:c,repeatEndType:l}=e.getState().event;$(t,`start`,Ha(n)),$(t,`end`,Ha(r)),$(t,`until`,i?Ha(i):``),$(t,`timezone`,a||`UTC`),$(t,`allDay`,o?`1`:`0`),$(t,`repeatType`,c??`NEVER`),$(t,`repeatEndType`,l??`NEVER`),$(t,`rrule`,s??``)},Ha=e=>{let t=b(e);return w(t,`yyyy-MM-dd'T'HH:mm:ss`)},$=(e,t,n)=>{let r=e.querySelector(`input[name="${t}"]`);if(!r)return;let i=n.toString();r.value!==i&&(r.value=i,r.dispatchEvent(new Event(`input`,{bubbles:!0})),r.dispatchEvent(new Event(`change`,{bubbles:!0})))},Ua=e=>{let t={app:e.app,event:Ee(e.event)};return dr({reducer:{app:Fr,event:Lr},preloadedState:t})},Wa=new WeakSet,Ga=e=>{if(Wa.has(e))return;Wa.add(e),e.dataset.eventBuilderMounted=`true`;let t=e.querySelector(`script[data-config]`),n=e.querySelector(`div[data-root]`),r=JSON.parse(t.textContent),i=Ua(r),a=Ke.createRoot(n);i.subscribe(()=>{Va(i,e)}),Va(i,e),a.render((0,Z.jsx)(at,{store:i,children:(0,Z.jsx)(Ba,{context:r.context})}))},Ka=(e=document)=>{e.querySelectorAll(`[data-calendar-transfer-select]`).forEach(gt),e.querySelectorAll(`[data-calendar-transfer]`).forEach(vt),e.querySelectorAll(`[data-event-builder]:not([data-event-builder-mounted])`).forEach(Ga)},qa=()=>{Ka(),new MutationObserver(e=>{e.forEach(e=>{e.addedNodes.forEach(e=>{e instanceof HTMLElement&&(e.matches(`[data-calendar-transfer-select]`)&&gt(e),e.matches(`[data-calendar-transfer]`)&&vt(e),e.matches(`[data-event-builder]`)&&Ga(e),Ka(e))})})}).observe(document.documentElement,{childList:!0,subtree:!0})};document.readyState===`loading`?document.addEventListener(`DOMContentLoaded`,qa):qa();