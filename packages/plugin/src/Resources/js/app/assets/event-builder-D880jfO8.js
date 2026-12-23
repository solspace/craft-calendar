import{a as e,c as t,d as n,i as r,l as i,o as a,r as o,s,t as c,u as l}from"./translations-Cke5ZUlz.js";import{a as u,i as d,n as f,r as p,t as m}from"./http-CG5Mu1NH.js";import{B as h,C as g,D as _,F as v,I as y,L as b,P as x,V as S,i as C,l as w,n as T,r as E,v as D,w as ee,x as te,z as ne}from"./date-picker.theme-DUH7dQAJ.js";import{C as re,E as ie,T as O,_ as ae,a as oe,c as se,d as ce,f as le,g as k,h as ue,i as de,l as fe,m as pe,n as me,o as he,p as ge,r as _e,s as et,t as tt,u as nt,v as rt,w as A,x as it,y as at}from"./calendar-preview.operations-DiHZ2C5B.js";import{t as ot}from"./ai-button-DOiUrCX3.js";import{n as st,t as ct}from"./create-with-ai-CZ0C5Ba7.js";import{t as lt}from"./open-event-create-with-ai-AyWFumb6.js";import{a as ut,c as dt,f as ft,l as pt,n as mt,o as ht,r as gt,s as _t,t as en,u as tn}from"./date-picker-CN-eI1X2.js";import{t as nn}from"./calendar.edited-occurrence-icon-DH-Vxww3.js";import{g as rn,l as an,p as on}from"./calendar.events-CEKnM6VZ.js";import{a as sn,i as cn,t as ln}from"./mixins-BAYgvkMp.js";import{t as j}from"./components-BUl2hRLI.js";function un(e,t){let n=_(e,t?.in);if(isNaN(+n))throw RangeError(`Invalid time value`);let r=t?.format??`extended`,i=t?.representation??`complete`,a=``,o=``,s=r===`extended`?`-`:``,c=r===`extended`?`:`:``;if(i!==`time`){let e=w(n.getDate(),2),t=w(n.getMonth()+1,2);a=`${w(n.getFullYear(),4)}${s}${t}${s}${e}`}if(i!==`date`){let e=n.getTimezoneOffset();if(e!==0){let t=Math.abs(e),n=w(Math.trunc(t/60),2),r=w(t%60,2);o=`${e<0?`+`:`-`}${n}:${r}`}else o=`Z`;let t=w(n.getHours(),2),r=w(n.getMinutes(),2),i=w(n.getSeconds(),2),s=a===``?``:`T`,l=[t,r,i].join(c);a=`${a}${s}${l}${o}`}return a}var dn=l((e=>{var t=i(),n=typeof Object.is==`function`?Object.is:function(e,t){return e===t&&(e!==0||1/e==1/t)||e!==e&&t!==t},r=t.useSyncExternalStore,a=t.useRef,o=t.useEffect,s=t.useMemo,c=t.useDebugValue;e.useSyncExternalStoreWithSelector=function(e,t,i,l,u){var d=a(null);if(d.current===null){var f={hasValue:!1,value:null};d.current=f}else f=d.current;d=s(function(){function e(e){if(!r){if(r=!0,a=e,e=l(e),u!==void 0&&f.hasValue){var t=f.value;if(u(t,e))return o=t}return o=e}if(t=o,n(a,e))return t;var i=l(e);return u!==void 0&&u(t,i)?(a=e,t):(a=e,o=i)}var r=!1,a,o,s=i===void 0?null:i;return[function(){return e(t())},s===null?void 0:function(){return e(s())}]},[t,i,l,u]);var p=r(e,d[0],d[1]);return o(function(){f.hasValue=!0,f.value=p},[p]),c(p),p}})),fn=l(((e,t)=>{t.exports=dn()})),pn=n(a()),M=n(i(),1),N=n(i()),mn=fn();function hn(){let e=null,t=null;return{clear(){e=null,t=null},notify(){(function(e){e()})(()=>{let t=e;for(;t;)t.callback(),t=t.next})},get(){let t=[],n=e;for(;n;)t.push(n),n=n.next;return t},subscribe(n){let r=!0,i=t={callback:n,next:null,prev:t};return i.prev?i.prev.next=i:e=i,function(){r&&e!==null&&(r=!1,i.next?i.next.prev=i.prev:t=i.prev,i.prev?i.prev.next=i.next:e=i.next)}}}}var gn={notify(){},get:()=>[]};function _n(e,t){let n,r=gn,i=0,a=!1;function o(){l.onStateChange&&l.onStateChange()}function s(){i++,n||(n=t?t.addNestedSub(o):e.subscribe(o),r=hn())}function c(){i--,n&&i===0&&(n(),n=void 0,r.clear(),r=gn)}let l={addNestedSub:function(e){s();let t=r.subscribe(e),n=!1;return()=>{n||(n=!0,t(),c())}},notifyNestedSubs:function(){r.notify()},handleChangeWrapper:o,isSubscribed:function(){return a},trySubscribe:function(){a||(a=!0,s())},tryUnsubscribe:function(){a&&(a=!1,c())},getListeners:()=>r};return l}var er=typeof window<`u`&&window.document!==void 0&&window.document.createElement!==void 0,tr=typeof navigator<`u`&&navigator.product===`ReactNative`,nr=er||tr?M.useLayoutEffect:M.useEffect,rr=Symbol.for(`react-redux-context`),ir=typeof globalThis<`u`?globalThis:{},P=function(){if(!M.createContext)return{};let e=ir[rr]??(ir[rr]=new Map),t=e.get(M.createContext);return t||(t=M.createContext(null),e.set(M.createContext,t)),t}(),ar=function(e){let{children:t,context:n,serverState:r,store:i}=e,a=M.useMemo(()=>{let e=_n(i);return{store:i,subscription:e,getServerState:r?()=>r:void 0}},[i,r]),o=M.useMemo(()=>i.getState(),[i]);nr(()=>{let{subscription:e}=a;return e.onStateChange=e.notifyNestedSubs,e.trySubscribe(),o!==i.getState()&&e.notifyNestedSubs(),()=>{e.tryUnsubscribe(),e.onStateChange=void 0}},[a,o]);let s=n||P;return M.createElement(s.Provider,{value:a},t)};function or(e=P){return function(){return M.useContext(e)}}var sr=or();function cr(e=P){let t=e===P?sr:or(e),n=()=>{let{store:e}=t();return e};return Object.assign(n,{withTypes:()=>n}),n}var lr=cr(),F=function(e=P){let t=e===P?lr:cr(e),n=()=>t().dispatch;return Object.assign(n,{withTypes:()=>n}),n}(),ur=(e,t)=>e===t,I=function(e=P){let t=e===P?sr:or(e),n=(e,n={})=>{let{equalityFn:r=ur}=typeof n==`function`?{equalityFn:n}:n,{store:i,subscription:a,getServerState:o}=t();M.useRef(!0);let s=M.useCallback({[e.name](t){return e(t)}}[e.name],[e]),c=mn.useSyncExternalStoreWithSelector(a.addNestedSub,i.getState,o||i.getState,s,r);return M.useDebugValue(c),c};return Object.assign(n,{withTypes:()=>n}),n}(),dr=e=>{let t=window.jQuery;if(e&&t)return t(e).closest(`[data-element-editor]`).data(`elementEditor`)??t(e).closest(`form`).data(`elementEditor`)},fr=async e=>{let t=dr(e);if(!t)throw Error(`The event editor is unavailable.`);return await t.ensureIsDraftOrRevision(),await t.checkForm(!1,!0),t.settings.elementId},pr=new WeakSet,mr=e=>{let t=window.jQuery;if(pr.has(e)||!t)return;pr.add(e);let n=Number(e.dataset.calendarId),r=e.querySelector(`button.menubtn`),i=r?.querySelector(`.inline-flex`),a=i?.innerHTML,o=!1;t(e).on(`change`,async()=>{let s=Number(t(e).data(`value`));if(i&&a&&(i.innerHTML=a),t(e).data(`value`,n),e.querySelectorAll(`[data-value]`).forEach(e=>{e.classList.toggle(`sel`,Number(e.dataset.value)===n)}),o||s===n||!s)return;o=!0,r&&(r.disabled=!0);let c=dr(e),l=!1;try{let t=await fr(e);c?.pause(),l=!!c;let n=new Craft.CpScreenSlideout(`calendar/event-calendar/edit`,{params:{eventId:t,siteId:Number(e.dataset.siteId),targetCalendarId:s}}),i=!1;n.on(`submit`,e=>{let t=e?.response?.data?.url;i=!0,window.location.assign(t||window.location.href)}),n.on(`close`,()=>{!i&&l&&c?.resume(),o=!1,r&&(r.disabled=!1)})}catch{l&&c?.resume(),o=!1,r&&(r.disabled=!1),Craft.cp.displayError(Craft.t(`calendar`,`Couldn’t open the calendar mapping.`))}})},hr=e=>{let t=JSON.parse(e.dataset.populated||`{}`),n=Array.from(e.querySelectorAll(`select[data-field-mapping]`)),r=n.map(e=>e.value).filter(Boolean),i=r.length!==new Set(r).size,a=new Set(r),o=Object.entries(t).filter(([e])=>!a.has(e)),s=e.querySelector(`[data-unmapped-warning]`),c=e.querySelector(`[data-unmapped-fields]`),l=e.querySelector(`[data-mapping-error]`),u=e.querySelector(`input[data-calendar-transfer-confirm]`)?.checked,d=e.closest(`form.cp-screen`)?.querySelector(`.so-footer button.submit`);if(d){let e=!u||i;d.disabled=e,d.classList.toggle(`disabled`,e),d.setAttribute(`aria-disabled`,String(e))}s&&(s.hidden=o.length===0),l&&(l.hidden=!i),c&&c.replaceChildren(...o.map(([,e])=>{let t=document.createElement(`li`);return t.textContent=e,t})),n.forEach(e=>{e.setCustomValidity(i?Craft.t(`calendar`,`Each source field can only be mapped once.`):``)})},gr=e=>{pr.has(e)||(pr.add(e),e.addEventListener(`change`,()=>hr(e)),hr(e))},_r=`<rect x="2" y="3" width="12" height="11" rx="2"/><path d="M2 6h12M5 2v2m6-2v2"/>`,ei={day:`${_r}<circle cx="5.25" cy="9" r="1" fill="black" stroke="none"/>`,week:`${_r}<rect x="4.2" y="8.5" width="7.6" height="2.2" rx=".6" fill="black" stroke="none"/>`,month:`${_r}<path d="M5 8.5h.1m2.9 0h.1m2.9 0h.1M5 11.2h.1m2.9 0h.1m2.9 0h.1" stroke-width="1.8"/>`,year:`<rect x="1.75" y="1.75" width="5" height="5" rx=".8"/><rect x="9.25" y="1.75" width="5" height="5" rx=".8"/><rect x="1.75" y="9.25" width="5" height="5" rx=".8"/><rect x="9.25" y="9.25" width="5" height="5" rx=".8"/>`,custom:`<path d="M2 3.5h3m3 0h6M2 8h7m3 0h2M2 12.5h4m3 0h5"/><circle cx="6.5" cy="3.5" r="1.5"/><circle cx="10.5" cy="8" r="1.5"/><circle cx="7.5" cy="12.5" r="1.5"/>`},ti=e=>({maskImage:`url("data:image/svg+xml,${encodeURIComponent(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="none" stroke="black" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round">${ei[e]}</svg>`)}")`}),ni=r`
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
`,ri=e.button`
  && {
    ${ni}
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
`,ii=o`
  .menu.calendar-event-dropdown-menu [data-schedule-value] {
    ${ni}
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
    flex: 0 0 14px;
    height: 14px;
    background: currentColor;
    mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 14 14'%3E%3Cpath d='m1.5 7 3.5 3.5L12.5 3' fill='none' stroke='black' stroke-width='1.8' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E") center / contain no-repeat;
    visibility: hidden;
  }

  .menu.calendar-event-dropdown-menu .sel .calendar-event-dropdown-check {
    visibility: visible;
  }

  :root .menu.calendar-event-dropdown-menu [data-schedule-value].sel:not(.hover, :hover) {
    background: transparent;
    color: var(--text-color);
  }
`,ai=()=>!1;function L(e){return`Minified Redux error #${e}; visit https://redux.js.org/Errors?code=${e} for the full message or use the non-minified dev environment for full errors. `}var oi=typeof Symbol==`function`&&Symbol.observable||`@@observable`,si=()=>Math.random().toString(36).substring(7).split(``).join(`.`),ci={INIT:`@@redux/INIT${si()}`,REPLACE:`@@redux/REPLACE${si()}`,PROBE_UNKNOWN_ACTION:()=>`@@redux/PROBE_UNKNOWN_ACTION${si()}`};function li(e){if(typeof e!=`object`||!e)return!1;let t=e;for(;Object.getPrototypeOf(t)!==null;)t=Object.getPrototypeOf(t);return Object.getPrototypeOf(e)===t||Object.getPrototypeOf(e)===null}function ui(e,t,n){if(typeof e!=`function`)throw Error(L(2));if(typeof t==`function`&&typeof n==`function`||typeof n==`function`&&typeof arguments[3]==`function`)throw Error(L(0));if(typeof t==`function`&&n===void 0&&(n=t,t=void 0),n!==void 0){if(typeof n!=`function`)throw Error(L(1));return n(ui)(e,t)}let r=e,i=t,a=new Map,o=a,s=0,c=!1;function l(){o===a&&(o=new Map,a.forEach((e,t)=>{o.set(t,e)}))}function u(){if(c)throw Error(L(3));return i}function d(e){if(typeof e!=`function`)throw Error(L(4));if(c)throw Error(L(5));let t=!0;l();let n=s++;return o.set(n,e),function(){if(t){if(c)throw Error(L(6));t=!1,l(),o.delete(n),a=null}}}function f(e){if(!li(e))throw Error(L(7));if(e.type===void 0)throw Error(L(8));if(typeof e.type!=`string`)throw Error(L(17));if(c)throw Error(L(9));try{c=!0,i=r(i,e)}finally{c=!1}return(a=o).forEach(e=>{e()}),e}return f({type:ci.INIT}),{dispatch:f,subscribe:d,getState:u,replaceReducer:function(e){if(typeof e!=`function`)throw Error(L(10));r=e,f({type:ci.REPLACE})},[oi]:function(){let e=d;return{subscribe(t){if(typeof t!=`object`||!t)throw Error(L(11));function n(){let e=t;e.next&&e.next(u())}return n(),{unsubscribe:e(n)}},[oi](){return this}}}}}function di(e){Object.keys(e).forEach(t=>{let n=e[t];if(n(void 0,{type:ci.INIT})===void 0)throw Error(L(12));if(n(void 0,{type:ci.PROBE_UNKNOWN_ACTION()})===void 0)throw Error(L(13))})}function fi(e){let t=Object.keys(e),n={};for(let r=0;r<t.length;r++){let i=t[r];typeof e[i]==`function`&&(n[i]=e[i])}let r=Object.keys(n),i;try{di(n)}catch(e){i=e}return function(e={},t){if(i)throw i;let a=!1,o={};for(let i=0;i<r.length;i++){let s=r[i],c=n[s],l=e[s],u=c(l,t);if(u===void 0)throw t&&t.type,Error(L(14));o[s]=u,a=a||u!==l}return(a=a||r.length!==Object.keys(e).length)?o:e}}function pi(...e){return e.length===0?e=>e:e.length===1?e[0]:e.reduce((e,t)=>(...n)=>e(t(...n)))}function mi(...e){return t=>(n,r)=>{let i=t(n,r),a=()=>{throw Error(L(15))},o={getState:i.getState,dispatch:(e,...t)=>a(e,...t)};return a=pi(...e.map(e=>e(o)))(i.dispatch),{...i,dispatch:a}}}var hi=Symbol.for(`immer-nothing`),gi=Symbol.for(`immer-draftable`),R=Symbol.for(`immer-state`);function z(e,...t){throw Error(`[Immer] minified error nr: ${e}. Full error at: https://bit.ly/3cXEKWf`)}var B=Object,V=B.getPrototypeOf,_i=`constructor`,ea=`prototype`,ta=`configurable`,na=`enumerable`,ra=`writable`,ia=`value`,H=e=>!!e&&!!e[R];function U(e){return e?sa(e)||pa(e)||!!e[gi]||!!e[_i]?.[gi]||ma(e)||ha(e):!1}var aa=B[ea][_i].toString(),oa=new WeakMap;function sa(e){if(!e||!ga(e))return!1;let t=V(e);if(t===null||t===B[ea])return!0;let n=B.hasOwnProperty.call(t,_i)&&t[_i];if(n===Object)return!0;if(!W(n))return!1;let r=oa.get(n);return r===void 0&&(r=Function.toString.call(n),oa.set(n,r)),r===aa}function ca(e,t,n=!0){la(e)===0?(n?Reflect.ownKeys(e):B.keys(e)).forEach(n=>{t(n,e[n],e)}):e.forEach((n,r)=>t(r,n,e))}function la(e){let t=e[R];return t?t.type_:pa(e)?1:ma(e)?2:ha(e)?3:0}var ua=(e,t,n=la(e))=>n===2?e.has(t):B[ea].hasOwnProperty.call(e,t),da=(e,t,n=la(e))=>n===2?e.get(t):e[t],fa=(e,t,n,r=la(e))=>{r===2?e.set(t,n):r===3?e.add(n):e[t]=n},pa=Array.isArray,ma=e=>e instanceof Map,ha=e=>e instanceof Set,ga=e=>typeof e==`object`,W=e=>typeof e==`function`,_a=e=>typeof e==`boolean`,G=e=>e.copy_||e.base_,eo=e=>e.modified_?e.copy_:e.base_;function to(e,t){if(ma(e))return new Map(e);if(ha(e))return new Set(e);if(pa(e))return Array[ea].slice.call(e);let n=sa(e);if(t===!0||t===`class_only`&&!n){let t=B.getOwnPropertyDescriptors(e);delete t[R];let n=Reflect.ownKeys(t);for(let r=0;r<n.length;r++){let i=n[r],a=t[i];a[ra]===!1&&(a[ra]=!0,a[ta]=!0),(a.get||a.set)&&(t[i]={[ta]:!0,[ra]:!0,[na]:a[na],[ia]:e[i]})}return B.create(V(e),t)}{let t=V(e);if(t!==null&&n)return{...e};let r=B.create(t);return B.assign(r,e)}}function no(e,t=!1){return io(e)||H(e)||!U(e)||(la(e)>1&&B.defineProperties(e,{set:ro,add:ro,clear:ro,delete:ro}),B.freeze(e),t&&ca(e,(e,t)=>{no(t,!0)},!1)),e}var ro={[ia]:function(){z(2)}};function io(e){return e===null||!ga(e)||B.isFrozen(e)}var ao=`MapSet`,oo=`Patches`,so=`ArrayMethods`,co={};function K(e){let t=co[e];return t||z(0,e),t}var lo=e=>!!co[e],uo,fo=()=>uo,po=(e,t)=>({drafts_:[],parent_:e,immer_:t,canAutoFreeze_:!0,unfinalizedDrafts_:0,handledSet_:new Set,processedForPatches_:new Set,mapSetPlugin_:lo(ao)?K(ao):void 0,arrayMethodsPlugin_:lo(so)?K(so):void 0});function mo(e,t){t&&(e.patchPlugin_=K(oo),e.patches_=[],e.inversePatches_=[],e.patchListener_=t)}function ho(e){go(e),e.drafts_.forEach(es),e.drafts_=null}function go(e){e===uo&&(uo=e.parent_)}var _o=e=>uo=po(uo,e);function es(e){let t=e[R];t.type_===0||t.type_===1?t.revoke_():t.revoked_=!0}function ts(e,t){t.unfinalizedDrafts_=t.drafts_.length;let n=t.drafts_[0];if(e!==void 0&&e!==n){n[R].modified_&&(ho(t),z(4)),U(e)&&(e=ns(t,e));let{patchPlugin_:r}=t;r&&r.generateReplacementPatches_(n[R].base_,e,t)}else e=ns(t,n);return rs(t,e,!0),ho(t),t.patches_&&t.patchListener_(t.patches_,t.inversePatches_),e===hi?void 0:e}function ns(e,t){if(io(t))return t;let n=t[R];if(!n)return ds(t,e.handledSet_,e);if(!as(n,e))return t;if(!n.modified_)return n.base_;if(!n.finalized_){let{callbacks_:t}=n;if(t)for(;t.length>0;)t.pop()(e);ls(n,e)}return n.copy_}function rs(e,t,n=!1){!e.parent_&&e.immer_.autoFreeze_&&e.canAutoFreeze_&&no(t,n)}function is(e){e.finalized_=!0,e.scope_.unfinalizedDrafts_--}var as=(e,t)=>e.scope_===t,os=[];function ss(e,t,n,r){let i=G(e),a=e.type_;if(r!==void 0&&da(i,r,a)===t){fa(i,r,n,a);return}if(!e.draftLocations_){let t=e.draftLocations_=new Map;ca(i,(e,n)=>{if(H(n)){let r=t.get(n)||[];r.push(e),t.set(n,r)}})}let o=e.draftLocations_.get(t)??os;for(let e of o)fa(i,e,n,a)}function cs(e,t,n){e.callbacks_.push(function(r){let i=t;if(!i||!as(i,r))return;r.mapSetPlugin_?.fixSetContents(i);let a=eo(i);ss(e,i.draft_??i,a,n),ls(i,r)})}function ls(e,t){if(e.modified_&&!e.finalized_&&(e.type_===3||e.type_===1&&e.allIndicesReassigned_||(e.assigned_?.size??0)>0)){let{patchPlugin_:n}=t;if(n){let r=n.getPath(e);r&&n.generatePatches_(e,r,t)}is(e)}}function us(e,t,n){let{scope_:r}=e;if(H(n)){let i=n[R];as(i,r)&&i.callbacks_.push(function(){ec(e),ss(e,n,eo(i),t)})}else U(n)&&e.callbacks_.push(function(){let i=G(e);e.type_===3?i.has(n)&&ds(n,r.handledSet_,r):da(i,t,e.type_)===n&&r.drafts_.length>1&&(e.assigned_.get(t)??!1)===!0&&e.copy_&&ds(da(e.copy_,t,e.type_),r.handledSet_,r)})}function ds(e,t,n){return!n.immer_.autoFreeze_&&n.unfinalizedDrafts_<1||H(e)||t.has(e)||!U(e)||io(e)||(t.add(e),ca(e,(r,i)=>{if(H(i)){let t=i[R];as(t,n)&&(fa(e,r,eo(t),e.type_),is(t))}else U(i)&&ds(i,t,n)})),e}function fs(e,t){let n=pa(e),r={type_:+!!n,scope_:t?t.scope_:fo(),modified_:!1,finalized_:!1,assigned_:void 0,parent_:t,base_:e,draft_:null,copy_:null,revoke_:null,isManual_:!1,callbacks_:void 0},i=r,a=ps;n&&(i=[r],a=ms);let{revoke:o,proxy:s}=Proxy.revocable(i,a);return r.draft_=s,r.revoke_=o,[s,r]}var ps={get(e,t){if(t===R)return e;if(t===`constructor`||t===`__proto__`){let n=G(e)[t];return new Proxy(n||{},{get:(e,t)=>t===`__proto__`||t===`prototype`?Object.freeze(Object.create(null)):Reflect.get(e,t),set:()=>!0,apply:(e,t,n)=>Reflect.apply(e,t,n)})}let n=e.scope_.arrayMethodsPlugin_,r=e.type_===1&&typeof t==`string`;if(r&&n?.isArrayOperationMethod(t))return n.createMethodInterceptor(e,t);let i=G(e);if(!ua(i,t,e.type_))return function(e,t,n){let r=gs(t,n);return r?ia in r?r[ia]:r.get?.call(e.draft_):void 0}(e,i,t);let a=i[t];if(e.finalized_||!U(a)||r&&e.operationMethod&&n?.isMutatingArrayMethod(e.operationMethod)&&function(e){let t=+e;return Number.isInteger(t)&&String(t)===e}(t))return a;if(a===hs(e.base_,t)){ec(e);let n=e.type_===1?+t:t,r=tc(e.scope_,a,e,n);return e.copy_[n]=r}return a},has(e,t){return t===`constructor`||t===`__proto__`||t===`prototype`?!1:t in G(e)},ownKeys(e){return Reflect.ownKeys(G(e))},set(e,t,n){if(t===`constructor`||t===`__proto__`||t===`prototype`)return!0;let r=gs(G(e),t);if(r?.set)return r.set.call(e.draft_,n),!0;if(!e.modified_){let r=hs(G(e),t),i=r?.[R];if(i&&i.base_===n)return e.copy_[t]=n,e.assigned_.set(t,!1),!0;if(function(e,t){return e===t?e!==0||1/e==1/t:e!==e&&t!==t}(n,r)&&(n!==void 0||ua(e.base_,t,e.type_)))return!0;ec(e),_s(e)}return e.copy_[t]===n&&(n!==void 0||ua(e.copy_,t,e.type_))||Number.isNaN(n)&&Number.isNaN(e.copy_[t])||(e.copy_[t]=n,e.assigned_.set(t,!0),us(e,t,n)),!0},deleteProperty(e,t){return ec(e),hs(e.base_,t)!==void 0||t in e.base_?(e.assigned_.set(t,!1),_s(e)):e.assigned_.delete(t),e.copy_&&delete e.copy_[t],!0},getOwnPropertyDescriptor(e,t){let n=G(e),r=Reflect.getOwnPropertyDescriptor(n,t);return r&&{[ra]:!0,[ta]:e.type_!==1||t!==`length`,[na]:r[na],[ia]:n[t]}},defineProperty(){z(11)},getPrototypeOf(e){return V(e.base_)},setPrototypeOf(){z(12)}},ms={};for(let e in ps){let t=ps[e];ms[e]=function(){let e=arguments;return e[0]=e[0][0],t.apply(this,e)}}ms.deleteProperty=function(e,t){return ms.set.call(this,e,t,void 0)},ms.set=function(e,t,n){return ps.set.call(this,e[0],t,n,e[0])};function hs(e,t){let n=e[R];return(n?G(n):e)[t]}function gs(e,t){if(!(t in e))return;let n=V(e);for(;n;){let e=Object.getOwnPropertyDescriptor(n,t);if(e)return e;n=V(n)}}function _s(e){e.modified_||(e.modified_=!0,e.parent_&&_s(e.parent_))}function ec(e){e.copy_||(e.assigned_=new Map,e.copy_=to(e.base_,e.scope_.immer_.useStrictShallowCopy_))}function tc(e,t,n,r){let[i,a]=ma(t)?K(ao).proxyMap_(t,n):ha(t)?K(ao).proxySet_(t,n):fs(t,n);return(n?.scope_??fo()).drafts_.push(i),a.callbacks_=n?.callbacks_??[],a.key_=r,n&&r!==void 0?cs(n,a,r):a.callbacks_.push(function(e){e.mapSetPlugin_?.fixSetContents(a);let{patchPlugin_:t}=e;a.modified_&&t&&t.generatePatches_(a,[],e)}),i}function nc(e){return H(e)||z(10,e),rc(e)}function rc(e){if(!U(e)||io(e))return e;let t=e[R],n,r=!0;if(t){if(!t.modified_)return t.base_;t.finalized_=!0,n=to(e,t.scope_.immer_.useStrictShallowCopy_),r=t.scope_.immer_.shouldUseStrictIteration()}else n=to(e,!0);return ca(n,(e,t)=>{fa(n,e,rc(t))},r),t&&(t.finalized_=!1),n}var ic=new class{constructor(e){this.autoFreeze_=!0,this.useStrictShallowCopy_=!1,this.useStrictIteration_=!1,this.produce=(e,t,n)=>{if(W(e)&&!W(t)){let n=t;t=e;let r=this;return function(e=n,...i){return r.produce(e,e=>t.call(this,e,...i))}}W(t)||z(6),n!==void 0&&!W(n)&&z(7);let r;if(U(e)){let i=_o(this),a=tc(i,e,void 0),o=!0;try{r=t(a),o=!1}finally{o?ho(i):go(i)}return mo(i,n),ts(r,i)}if(!e||!ga(e)){if((r=t(e))===void 0&&(r=e),r===hi&&(r=void 0),this.autoFreeze_&&no(r,!0),n){let t=[],i=[];K(oo).generateReplacementPatches_(e,r,{patches_:t,inversePatches_:i}),n(t,i)}return r}z(1,e)},this.produceWithPatches=(e,t)=>{if(W(e))return(t,...n)=>this.produceWithPatches(t,t=>e(t,...n));let n,r;return[this.produce(e,t,(e,t)=>{n=e,r=t}),n,r]},_a(e?.autoFreeze)&&this.setAutoFreeze(e.autoFreeze),_a(e?.useStrictShallowCopy)&&this.setUseStrictShallowCopy(e.useStrictShallowCopy),_a(e?.useStrictIteration)&&this.setUseStrictIteration(e.useStrictIteration)}createDraft(e){U(e)||z(8),H(e)&&(e=nc(e));let t=_o(this),n=tc(t,e,void 0);return n[R].isManual_=!0,go(t),n}finishDraft(e,t){let n=e&&e[R];n&&n.isManual_||z(9);let{scope_:r}=n;return mo(r,t),ts(void 0,r)}setAutoFreeze(e){this.autoFreeze_=e}setUseStrictShallowCopy(e){this.useStrictShallowCopy_=e}setUseStrictIteration(e){this.useStrictIteration_=e}shouldUseStrictIteration(){return this.useStrictIteration_}applyPatches(e,t){let n;for(n=t.length-1;n>=0;n--){let r=t[n];if(r.path.length===0&&r.op===`replace`){e=r.value;break}}n>-1&&(t=t.slice(n+1));let r=K(oo).applyPatches_;return H(e)?r(e,t):this.produce(e,e=>r(e,t))}}().produce;function ac(e){return({dispatch:t,getState:n})=>r=>i=>typeof i==`function`?i(t,n,e):r(i)}var oc=ac(),sc=ac,cc=typeof window<`u`&&window.__REDUX_DEVTOOLS_EXTENSION_COMPOSE__?window.__REDUX_DEVTOOLS_EXTENSION_COMPOSE__:function(){if(arguments.length!==0)return typeof arguments[0]==`object`?pi:pi.apply(null,arguments)};typeof window<`u`&&window.__REDUX_DEVTOOLS_EXTENSION__&&window.__REDUX_DEVTOOLS_EXTENSION__;function lc(e,t){function n(...n){if(t){let r=t(...n);if(!r)throw Error(q(0));return{type:e,payload:r.payload,...`meta`in r&&{meta:r.meta},...`error`in r&&{error:r.error}}}return{type:e,payload:n[0]}}return n.toString=()=>`${e}`,n.type=e,n.match=t=>li(t)&&`type`in t&&typeof t.type==`string`&&t.type===e,n}var uc=class e extends Array{constructor(...t){super(...t),Object.setPrototypeOf(this,e.prototype)}static get[Symbol.species](){return e}concat(...e){return super.concat.apply(this,e)}prepend(...t){return t.length===1&&Array.isArray(t[0])?new e(...t[0].concat(this)):new e(...t.concat(this))}};function dc(e){return U(e)?ic(e,()=>{}):e}function fc(e,t,n){return e.has(t)?e.get(t):e.set(t,n(t)).get(t)}var pc=()=>function(e){let{thunk:t=!0,immutableCheck:n=!0,serializableCheck:r=!0,actionCreatorCheck:i=!0}=e??{},a=new uc;return t&&(function(e){return typeof e==`boolean`}(t)?a.push(oc):a.push(sc(t.extraArgument))),a},mc=`RTK_autoBatch`,hc=e=>t=>{setTimeout(t,e)},gc=(e,t)=>n=>{let r=!1,i=()=>{r||(r=!0,cancelAnimationFrame(a),clearTimeout(o),n())},a=e(i),o=setTimeout(i,t)},_c=(e={type:`raf`})=>t=>(...n)=>{let r=t(...n),i=!0,a=!1,o=!1,s=new Set,c=e.type===`tick`?queueMicrotask:e.type===`raf`?typeof window<`u`&&window.requestAnimationFrame?gc(window.requestAnimationFrame,100):hc(10):e.type===`callback`?e.queueNotification:hc(e.timeout),l=()=>{o=!1,a&&(a=!1,s.forEach(e=>e()))};return Object.assign({},r,{subscribe(e){let t=r.subscribe(()=>i&&e());return s.add(e),()=>{t(),s.delete(e)}},dispatch(e){try{return i=!e?.meta?.[mc],(a=!i)&&(o||(o=!0,c(l))),r.dispatch(e)}finally{i=!0}}})},el=e=>function(t){let{autoBatch:n=!0}=t??{},r=new uc(e);return n&&r.push(_c(typeof n==`object`?n:void 0)),r};function tl(e){let t=pc(),{reducer:n=void 0,middleware:r,devTools:i=!0,duplicateMiddlewareCheck:a=!0,preloadedState:o=void 0,enhancers:s=void 0}=e||{},c,l;if(typeof n==`function`)c=n;else if(li(n))c=fi(n);else throw Error(q(1));l=typeof r==`function`?r(t):t();let u=pi;i&&(u=cc({trace:!1,...typeof i==`object`&&i}));let d=el(mi(...l)),f=typeof s==`function`?s(d):d(),p=u(...f);return ui(c,o,p)}function nl(e){let t={},n=[],r,i={addCase(e,n){let r=typeof e==`string`?e:e.type;if(!r)throw Error(q(28));if(r in t)throw Error(q(29));return t[r]=n,i},addAsyncThunk(e,r){return r.pending&&(t[e.pending.type]=r.pending),r.rejected&&(t[e.rejected.type]=r.rejected),r.fulfilled&&(t[e.fulfilled.type]=r.fulfilled),r.settled&&n.push({matcher:e.settled,reducer:r.settled}),i},addMatcher(e,t){return n.push({matcher:e,reducer:t}),i},addDefaultCase(e){return r=e,i}};return e(i),[t,n,r]}function rl(e,t){let[n,r,i]=nl(t),a;if(function(e){return typeof e==`function`}(e))a=()=>dc(e());else{let t=dc(e);a=()=>t}function o(e=a(),t){let o=[n[t.type],...r.filter(({matcher:e})=>e(t)).map(({reducer:e})=>e)];return o.filter(e=>!!e).length===0&&(o=[i]),o.reduce((e,n)=>{if(n){if(H(e)){let r=n(e,t);return r===void 0?e:r}if(U(e))return ic(e,e=>n(e,t));{let r=n(e,t);if(r===void 0){if(e===null)return e;throw Error(`A case reducer on a non-draftable value must not return undefined`)}return r}}return e},e)}return o.getInitialState=a,o}var il=Symbol.for(`rtk-slice-createasyncthunk`);function al(e,t,n,r){function i(i,...a){let o=t(i);return o===void 0&&r&&(o=n()),e(o,...a)}return i.unwrapped=e,i}var ol=function({creators:e}={}){let t=e?.asyncThunk?.[il];return function(e){let{name:n,reducerPath:r=n}=e;if(!n)throw Error(q(11));let i=(typeof e.reducers==`function`?e.reducers(sl()):e.reducers)||{},a=Object.keys(i),o={sliceCaseReducersByName:{},sliceCaseReducersByType:{},actionCreators:{},sliceMatchers:[]},s={addCase(e,t){let n=typeof e==`string`?e:e.type;if(!n)throw Error(q(12));if(n in o.sliceCaseReducersByType)throw Error(q(13));return o.sliceCaseReducersByType[n]=t,s},addMatcher(e,t){return o.sliceMatchers.push({matcher:e,reducer:t}),s},exposeAction(e,t){return o.actionCreators[e]=t,s},exposeCaseReducer(e,t){return o.sliceCaseReducersByName[e]=t,s}};a.forEach(r=>{let a=i[r],o={reducerName:r,type:function(e,t){return`${e}/${t}`}(n,r),createNotation:typeof e.reducers==`function`};a._reducerDefinitionType===`asyncThunk`?ll(o,a,s,t):cl(o,a,s)});function c(){let[t={},n=[],r=void 0]=typeof e.extraReducers==`function`?nl(e.extraReducers):[e.extraReducers],i={...t,...o.sliceCaseReducersByType};return rl(e.initialState,e=>{for(let t in i)e.addCase(t,i[t]);for(let t of o.sliceMatchers)e.addMatcher(t.matcher,t.reducer);for(let t of n)e.addMatcher(t.matcher,t.reducer);r&&e.addDefaultCase(r)})}let l=e=>e,u=new Map,d=new WeakMap,f;function p(e,t){return f||(f=c()),f(e,t)}function m(){return f||(f=c()),f.getInitialState()}function h(t,n=!1){function r(e){let i=e[t];return i===void 0&&n&&(i=fc(d,r,m)),i}function i(t=l){return fc(fc(u,n,()=>new WeakMap),t,()=>{let r={};for(let[i,a]of Object.entries(e.selectors??{}))r[i]=al(a,t,()=>fc(d,t,m),n);return r})}return{reducerPath:t,getSelectors:i,get selectors(){return i(r)},selectSlice:r}}let g={name:n,reducer:p,actions:o.actionCreators,caseReducers:o.sliceCaseReducersByName,getInitialState:m,...h(r),injectInto(e,{reducerPath:t,...n}={}){let i=t??r;return e.inject({reducerPath:i,reducer:p},n),{...g,...h(i,!0)}}};return g}}();function sl(){function e(e,t){return{_reducerDefinitionType:`asyncThunk`,payloadCreator:e,...t}}return e.withTypes=()=>e,{reducer(e){return Object.assign({[e.name](...t){return e(...t)}}[e.name],{_reducerDefinitionType:`reducer`})},preparedReducer(e,t){return{_reducerDefinitionType:`reducerWithPrepare`,prepare:e,reducer:t}},asyncThunk:e}}function cl({type:e,reducerName:t,createNotation:n},r,i){let a,o;if(`reducer`in r){if(n&&r._reducerDefinitionType!==`reducerWithPrepare`)throw Error(q(17));a=r.reducer,o=r.prepare}else a=r;i.addCase(e,a).exposeCaseReducer(t,a).exposeAction(t,o?lc(e,o):lc(e))}function ll({type:e,reducerName:t},n,r,i){if(!i)throw Error(q(18));let{payloadCreator:a,fulfilled:o,pending:s,rejected:c,settled:l,options:u}=n,d=i(e,a,u);r.exposeAction(t,d),o&&r.addCase(d.fulfilled,o),s&&r.addCase(d.pending,s),c&&r.addCase(d.rejected,c),l&&r.addMatcher(d.settled,l),r.exposeCaseReducer(t,{fulfilled:o||ul,pending:s||ul,rejected:c||ul,settled:l||ul})}function ul(){}var dl=`listener`,fl=`completed`,pl=`cancelled`;`${pl}`,`${fl}`,`${dl}${pl}`,`${dl}${fl}`;var{assign:ml}=Object,hl=`listenerMiddleware`,gl=ml(lc(`${hl}/add`),{withTypes:()=>gl});`${hl}`;var _l=ml(lc(`${hl}/remove`),{withTypes:()=>_l});function q(e){return`Minified Redux Toolkit error #${e}; visit https://redux-toolkit.js.org/Errors?code=${e} for the full message or use the non-minified dev environment for full errors. `}var eu=ol({name:`app`,initialState:{pro:!1},reducers:{}}),{actions:tu}=eu,nu=eu.reducer,J={config:e=>e.app,isPro:e=>e.app.pro,formats:e=>e.app.formats,weekStartDay:e=>e.app.weekStartDay??0,timeInterval:e=>e.app.timeInterval??30,eventDuration:e=>e.app.eventDuration??60,allDayDefault:e=>e.app.allDayDefault??!1,overlapThreshold:e=>e.app.overlapThreshold??0,isSolspaceAiConnected:e=>!!e.app.isSolspaceAiConnected},ru=ol({name:`event`,initialState:{start:Math.floor(Date.now()/1e3),end:Math.floor(Date.now()/1e3)+3600,until:void 0,allDay:!1,repeatType:`NEVER`,repeatEndType:`NEVER`,rrule:void 0,freq:O.DAILY,interval:1,count:void 0,byweekday:void 0,bymonth:void 0,bymonthday:void 0,byyearday:void 0,bysetpos:void 0},reducers:{setStart:(e,t)=>{let n=e.end-e.start,r=e.until?e.until-e.start:void 0;e.start=t.payload,e.end=e.start+n,e.until&&e.repeatEndType===`ON_DATE`&&(e.until=ce(e,e.until)),r!==void 0&&(e.until=e.start+r),k(e)},setEnd:(e,t)=>{e.end=t.payload},setUntil:(e,t)=>{let n=t.payload;e.until=n==null?void 0:ce(e,n),k(e)},setAllDay:(e,t)=>{let{enabled:n,eventDuration:r}=t.payload;e.allDay=n;let i=n?0:new Date().getUTCHours(),a=h(e.start);a.setHours(i,0,0,0),e.start=y(a);let o=h(e.end);n?o=ft(D(o),1):(o=dt(o,1),o=_t(o,a.getHours()),o=tn(o,r)),e.end=y(o),e.until&&e.repeatEndType===`ON_DATE`&&(e.until=ce(e,e.until)),k(e)},setRepeatType:(e,t)=>{e.repeatType===`NEVER`&&t.payload!==`NEVER`&&(e.rrule=ae(`RDATE`,e.rrule)),e.repeatType=t.payload,k(e)},setRepeatEndType:(e,t)=>{let n=t.payload;e.repeatEndType=n,e.count=n===`AFTER`?it(e.count):null,k(e)},setFreq:(e,t)=>{e.freq=t.payload,at(e,t.payload),k(e)},setCount:(e,t)=>{e.count=it(t.payload),k(e)},setInterval:(e,t)=>{e.interval=Math.max(1,t.payload),k(e)},setDays:(e,t)=>{let{type:n,values:r}=t.payload;e[n]=ue(r),k(e)},setByRules:(e,t)=>{let n=t.payload;`byweekday`in n&&(e.byweekday=ue(n.byweekday)),`bymonth`in n&&(e.bymonth=ue(n.bymonth)),`bymonthday`in n&&(e.bymonthday=ue(n.bymonthday)),`byyearday`in n&&(e.byyearday=ue(n.byyearday)),`bysetpos`in n&&(e.bysetpos=ue(n.bysetpos)),k(e)},clearExcludedDates:e=>{e.rrule=ae(`EXDATE`,e.rrule)},setRRule:(e,t)=>{e.rrule=t.payload||void 0},applyGeneratedSchedule:(e,t)=>{Object.assign(e,le(t.payload))}}}),{actions:Y}=ru,iu=ru.reducer,X={state:e=>e.event},au=n(t()),ou=`calendar:occurrences-changed`,su=async(e,t,n)=>{if(!n.length)return;let r=await fr(e),i=await m(Craft.getActionUrl(`calendar/occurrences/apply-edits`),{method:`POST`,headers:{Accept:`application/json`,"Content-Type":`application/json`},body:JSON.stringify({eventId:r,siteId:t,occurrenceEdits:n})});if(!i.ok){let e=c(`Couldn’t save the occurrence.`);try{let t=await i.json();e=t.message||t.error||e}catch{}throw Error(e)}window.dispatchEvent(new Event(ou))},Z=s(),cu=(e,t)=>{let n=document.querySelector(e);n&&(n.value=t,n.dispatchEvent(new Event(`input`,{bubbles:!0})),n.dispatchEvent(new Event(`change`,{bubbles:!0})))},lu=e=>{cu(`#title, input[name='title']`,e)},uu=(e,t)=>{if(!e)return;let n=CSS.escape(e);cu(`textarea[name="fields[${n}]"], input[name="fields[${n}]"], #fields-${n}`,t??``)},du=e=>document.querySelector(e)?.value?.trim()??``,fu=e=>{if(!e)return``;let t=CSS.escape(e);return du(`textarea[name="fields[${t}]"], input[name="fields[${t}]"], #fields-${t}`)},pu=e=>C(h(e),`yyyy-MM-dd'T'HH:mm:ss`),mu=()=>{window.location.href=Craft.getCpUrl(`calendar/settings/solspaceai`)},hu=(e,t)=>!e?.length||e.includes(t),gu=({context:e})=>{let t=N.useRef(null),n=N.useRef(!1),r=F(),i=I(J.isSolspaceAiConnected),a=I(X.state),{showPopover:o,hidePopover:s}=p(),l=document.querySelector(`[data-event-ai-create-root]`),u=()=>{let t=document.querySelector(`[data-event-builder]`)?.querySelector(`input[name="rrule"]`)?.value?.trim()||``,n=a.rrule?.trim()||``,r=e=>(e.includes(`RDATE`)?2:0)+(e.includes(`EXDATE`)?2:0)+e.length/1e3,i=r(t)>=r(n)&&t||n;return{title:du(`#title, input[name='title']`)||`Untitled`,description:fu(e?.descriptionFieldHandle),location:fu(e?.locationFieldHandle),start:pu(a.start),end:pu(a.end),allDay:a.allDay,repeatType:a.repeatType,rrule:i,calendarId:e?.calendarId}},d=async t=>{let n=t.changedFields,i=t.occurrenceEdits??[],o=i.length>0&&(!n?.length||n.includes(`occurrenceEdits`)||n.includes(`additionalDates`));if(hu(n,`title`)&&lu(t.title),hu(n,`description`)&&uu(e?.descriptionFieldHandle,t.description),hu(n,`location`)&&uu(e?.locationFieldHandle,t.location),(!n?.length||[`start`,`end`,`allDay`,`repeatType`,`rrule`,`additionalDates`,`excludedDates`,`occurrenceEdits`].some(e=>n.includes(e)))&&(n?.length&&n.every(e=>[`additionalDates`,`excludedDates`,`rrule`,`occurrenceEdits`].includes(e))&&t.rrule?r(Y.setRRule(t.rrule)):r(Y.applyGeneratedSchedule({start:t.start,end:t.end,allDay:t.allDay,repeatType:t.repeatType||`NEVER`,repeatEndType:t.repeatEndType||void 0,until:t.until??void 0,rrule:t.rrule||void 0,timezone:a.timezone}))),s(),o&&e)try{await su(document.querySelector(`[data-event-builder]`),e.siteId,i)}catch(e){Craft.cp.displayError(e instanceof Error?e.message:c(`Couldn’t save the occurrence.`))}},f=()=>{if(!i){mu();return}let e=t.current;e&&o(Z.jsx(ct,{mode:`edit`,calendarSelected:!0,currentEvent:u(),onCancel:s,onApplyDraft:d}),e,{alignment:`end`,position:[`bottom`,`top`,`right`,`left`]})},m=N.useRef(f);return m.current=f,N.useEffect(()=>{if(n.current||!l||!i||!lt())return;n.current=!0;let e=window.setTimeout(()=>m.current(),100);return()=>window.clearTimeout(e)},[i,l]),l?au.createPortal(Z.jsx(ot,{ref:t,icon:`edit`,connected:i,label:c(`Update with AI`),onClick:f}),l):null},_u=e.div`
  padding-top: 16px;
  width: 100%;
`,ed=e.div`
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
`,td=e.p`
  && {
    margin: 0 0 8px;
    padding: 0;
    color: var(--gray-600);
    font-size: 13px;
    font-weight: 400;
    line-height: 18px;
  }
`,nd=e.div`
  display: flex;
  align-items: center;
  gap: 10px;
`,rd=e.div`
  position: relative;
  flex: 1;

  .react-datepicker-wrapper {
    display: inline-block;
  }

  .react-datepicker-popper {
    z-index: 20;
  }

  ${T}

  .react-datepicker__current-month {
    display: none;
  }

  .react-datepicker__day[aria-disabled="true"] {
    color: color-mix(in srgb, var(--gray-600, #596673) 55%, var(--pane-bg, white));
    cursor: not-allowed;
  }
`,id=e.button`
  cursor: pointer;

  &.icon.minus {
    &::before {
      content: "minus";
    }
  }
`,ad=e.div`
  position: relative;
  flex-shrink: 0;
`,od=e.button`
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
`,sd=e.div`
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
`,cd=e.div`
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 6px;
  margin-bottom: 10px;
`,ld=e.div`
  color: var(--gray-700);
  font-size: 12px;
  font-weight: 600;
  text-transform: uppercase;
`,ud=e.ul`
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 5px;
`,dd=e.li`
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
`,fd=e.button`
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
    ${ln}
  }

  &[data-icon="remove"]::before {
    font-size: 16px;
  }

  &:hover:not(:disabled) {
    color: var(--link-color);
  }

  &.occurrence-edit:hover:not(:disabled) {
    background-color: color-mix(in srgb, currentColor 10%, transparent);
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
`,pd=e.div`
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
`,md=e.ul`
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
`,hd=e.li`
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
`,gd=[`start`,`end`,`until`,`timezone`,`allDay`,`repeatType`,`repeatEndType`,`rrule`],_d=e=>{let t=e?.closest(`[data-event-builder]`),n={};for(let e of gd){let r=t?.querySelector(`input[name="${e}"]`);r&&(n[e]=r.value)}return n},ef=({context:e,refreshKey:t,onOccurrencesChanged:n})=>{let r=N.useRef(null),[i,a]=N.useState([]),[o,s]=N.useState(null),[l,u]=N.useState(null),d=N.useRef(0),[f,p]=N.useState(new Map),h=I(X.state),g=I(J.formats),_=e=>rn({...e,...f.get(e.recurrenceId)},g),v=N.useCallback(()=>dr(r.current)?.settings.elementId??e.eventId,[e.eventId]),y=N.useCallback(async()=>{let t=v();if(!t)return;let n=new URL(Craft.getActionUrl(`calendar/occurrences/list`),window.location.origin);n.searchParams.set(`eventId`,String(t)),n.searchParams.set(`siteId`,String(e.siteId));let r=await m(n,{headers:{Accept:`application/json`}});if(!r.ok)return;let i=(await r.json()).occurrences??[];++d.current,a(i),u(null),p(new Map)},[e.siteId,v]);N.useEffect(()=>{y()},[y,t]);let b=N.useCallback(async()=>{let t=v();if(!t)return;let n=++d.current,i=await m(Craft.getActionUrl(`calendar/occurrences/check-schedule`),{method:`POST`,headers:{"Content-Type":`application/json`,Accept:`application/json`},body:JSON.stringify({eventId:t,siteId:e.siteId,..._d(r.current)})});if(!i.ok)return;let a=await i.json();n===d.current&&(u(new Set(a.orphaned??[])),p(new Map(a.occurrences?.map(e=>[e.recurrenceId,e])??[])))},[e.siteId,v]);N.useEffect(()=>{if(++d.current,i.length===0)return;let e=setTimeout(()=>void b(),400);return()=>clearTimeout(e)},[h,i,b]);let x=e=>l?l.has(e.recurrenceId):e.orphaned;N.useEffect(()=>{n?.(i.map(e=>({...e,...f.get(e.recurrenceId),orphaned:l?l.has(e.recurrenceId):e.orphaned})))},[i,l,f,n]);let S=async t=>{s(t.recurrenceId);try{let n=await fr(r.current);if(!n)return;an({eventId:n,recurrenceId:f.get(t.recurrenceId)?.scheduleRecurrenceId??t.recurrenceId,siteId:e.siteId,onSave:()=>void y()})}catch{Craft.cp.displayError(c(`Couldn’t open the occurrence for editing.`))}finally{s(null)}},C=async(t,n)=>{if(await Craft.Calendar.confirmOccurrenceReset(n,_(t))){s(t.recurrenceId);try{let n=await fr(r.current);if(!n)return;let i=await m(Craft.getActionUrl(`calendar/occurrences/reset`),{method:`POST`,headers:{"Content-Type":`application/json`,Accept:`application/json`},body:JSON.stringify({eventId:n,siteId:e.siteId,recurrenceId:f.get(t.recurrenceId)?.scheduleRecurrenceId??t.recurrenceId})});if(!i.ok){let e=await i.json().catch(()=>null);Craft.cp.displayError(e?.message||c(`Couldn’t reset the occurrence.`));return}await y()}catch{Craft.cp.displayError(c(`Couldn’t reset the occurrence.`))}finally{s(null)}}};return Z.jsx(pd,{ref:r,children:i.length>0&&Z.jsxs(Z.Fragment,{children:[Z.jsx(ed,{as:`h3`,children:c(`Edited occurrences`)}),Z.jsx(td,{children:c(`Occurrences with their own changes. Changes made here go live with the event.`)}),i.some(x)&&Z.jsx(td,{className:`warning`,children:c(`Edited occurrences that don’t fall on the schedule are kept, but hidden, until you discard them.`)}),Z.jsx(md,{children:i.map(e=>Z.jsxs(hd,{className:E(x(e)&&`is-orphaned`,e.cancelled&&`is-cancelled`),children:[Z.jsxs(`div`,{className:`occurrence-details`,children:[Z.jsx(`span`,{className:`occurrence-title`,children:e.title}),e.cancelled&&Z.jsx(`span`,{className:`occurrence-state cancelled`,children:c(`Cancelled`)}),x(e)&&Z.jsxs(`span`,{className:`occurrence-state off-schedule`,children:[Z.jsx(`span`,{"data-icon":`alert`,"aria-hidden":`true`}),c(`Off schedule`)]})]}),Z.jsx(`div`,{className:`occurrence-date`,children:_(e)}),Z.jsx(`div`,{className:`occurrence-changes`,children:Z.jsx(`span`,{children:e.changes.join(`, `)})}),Z.jsxs(`div`,{className:`occurrence-actions`,children:[!x(e)&&Z.jsx(fd,{type:`button`,className:`occurrence-edit`,"aria-label":c(`Edit occurrence on {date}`,{date:_(e)}),title:c(`Edit occurrence`),disabled:o!==null,onClick:()=>void S(e),children:Z.jsx(nn,{})}),Z.jsx(fd,{type:`button`,className:`icon occurrence-discard`,"data-icon":`remove`,"aria-label":`${c(`Discard`)}: ${_(e)}`,title:c(`Removes everything this occurrence changes.`),disabled:o!==null,onClick:t=>void C(e,t.currentTarget)})]})]},e.recurrenceId))})]})})},tf=e.div`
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
    --fc-border-color: color-mix(in srgb, var(--gray-200) 65%, var(--pane-bg));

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
      background-color: color-mix(in srgb, var(--gray-100) 70%, var(--pane-bg));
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
        background-color: color-mix(in srgb, var(--gray-200) 65%, var(--pane-bg));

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
          background-color: color-mix(in srgb, var(--gray-050) 55%, var(--pane-bg));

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
            background-color: light-dark(
              color-mix(in srgb, var(--gray-200) 78%, var(--pane-bg)),
              color-mix(in srgb, var(--link-color, #8bb8ee) 25%, var(--pane-bg))
            );
            color: var(--text-color);

            .fc-daygrid-day-number {
              font-weight: 600;
            }
          }

          &.fc-excluded-date {
            background-color: light-dark(
              color-mix(in srgb, var(--red-100) 72%, white),
              color-mix(in srgb, var(--fg-error, #ff7b72) 14%, var(--pane-bg))
            );
            color: light-dark(var(--gray-600), var(--fg-error, #ff7b72));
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
`,nf=e.div`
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
`,rf=e.h4`
  margin: 0;
  padding: 0;
  font-size: 14px;
  font-weight: 700;
  color: var(--gray-700);
`,af=e.p`
  margin: 0;
  padding: 0;
  font-size: 13px;
  color: var(--gray-600);
`,of=e.p`
  margin: 0;
  padding: 0;
  font-size: 13px;
  color: var(--gray-600);
`,sf=e.div`
  min-width: 0;

  p {
    padding-top: 57px;
    word-wrap: break-word;
  }
`,cf=e.ul`
  display: flex;
  flex-direction: column;
  justify-content: ${e=>e.$count>7?`space-between`:`start`};
  gap: 5px;

  margin: 0;
  padding: 0;
  list-style: none;
`,lf=e.li`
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
`,uf=e.ul`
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
`,df=e=>new Date(`${e.replace(` `,`T`)}Z`),ff=(e,t,n,r=[],i,a)=>{if(!n)return[];let o=new Date(`${b(n)}T00:00:00Z`),s=i??new Date(Date.UTC(o.getUTCFullYear()+100,0,1)),c=r.filter(t=>{if(t.orphaned)return!1;let n=df(t.scheduleRecurrenceId??t.recurrenceId);return e.recurrenceSet?.between(n,n,!0).length===1}),l=new Map(c.map(e=>[e.scheduleRecurrenceId?.replace(` `,`T`)??e.recurrenceId.replace(` `,`T`),e])),u=t.end-t.start,d=(e.recurrenceSet?e.recurrenceSet.between(i?new Date(o.getTime()-Math.max(0,u)*1e3):o,s,!0,a===void 0?void 0:(e,t)=>t<a+c.length):[new Date(t.start*1e3)]).filter(e=>!l.has(ne(e))).map(e=>{let n=e.getTime()/1e3,r=t.allDay&&t.end%86400==0?u-1:u;return{recurrenceId:ne(e),scheduleRecurrenceId:ne(e),start:n,end:n+r,allDay:t.allDay,title:null,edited:!1,cancelled:!1}});for(let e of c)d.push({...e,scheduleRecurrenceId:e.scheduleRecurrenceId??e.recurrenceId,edited:!0});let f=d.filter(e=>i?e.start<s.getTime()/1e3&&e.end>=o.getTime()/1e3:e.start>=o.getTime()/1e3).sort((e,t)=>e.start-t.start||e.recurrenceId.localeCompare(t.recurrenceId));return a===void 0?f:f.slice(0,a)},pf=(e,t)=>{let n=b(t),r=e.allDay?e.end:Math.max(e.start,e.end-1);return b(new Date(e.start*1e3))<=n&&b(new Date(r*1e3))>=n},mf=(e,t=[])=>{let n=[],r=(e,t,r)=>{e>0&&n.push(c(e===1?t:r,{count:e}))},i=(e.recurrenceSet?.rdates()??[]).filter(t=>{let n=fe(e,t);return n.full&&!n.base&&n.timestamp!==e.startTimestamp}).length,a=(e.recurrenceSet?.exdates()??[]).filter(t=>fe(e,t).excluded).length,o=t.filter(e=>!e.orphaned);return r(i,`{count} additional date`,`{count} additional dates`),r(a,`{count} excluded date`,`{count} excluded dates`),r(o.filter(e=>!e.cancelled).length,`{count} edited occurrence`,`{count} edited occurrences`),r(o.filter(e=>e.cancelled).length,`{count} cancelled occurrence`,`{count} cancelled occurrences`),r(t.filter(e=>e.orphaned).length,`{count} edit off schedule`,`{count} edits off schedule`),n},hf=(e,t,n,r=`PP`,i=`PPp`)=>{let a=e=>C(h(e),n?r:i,{locale:g()});return e?.splitAt?c(`This draft changes the series from {date} onward.`,{date:a(e.splitAt)}):e?.series?.later?c(`This part of the series starts on {start} and ends before {end}.`,{start:a(t),end:a(e.series.later.start)}):e?.series?.earlier?c(`This part of the series starts on {date}.`,{date:a(t)}):null},gf=8,_f=({context:e,onOccurrenceSaved:t,editedOccurrences:n})=>{let r=N.useRef(null),[i,a]=N.useState(!1),o=F(),s=I(J.weekStartDay),l=I(J.formats),u=l?.date.short.icu??`P`,d=l?.datetime?.short.icu??`Pp`,f=I(X.state),{start:p,rrule:m}=f,h=!!(e?.eventId&&m),[_,v]=N.useState(null),y=N.useMemo(()=>_e(m,p),[m,p]),x=N.useMemo(()=>ff(y,f,_?.start??null,n,_?.end),[y,f,_,n]),w=N.useMemo(()=>x.map(e=>({id:e.recurrenceId,start:b(new Date(e.start*1e3)),allDay:!0})),[x]),T=N.useMemo(()=>ff(y,f,_?.start??null,n,void 0,gf),[y,f,_,n]),E=e=>x.filter(t=>pf(t,e)),D=e=>[e.title,rn(e,l),e.cancelled?c(`Cancelled`):e.edited?c(`Edited occurrence`):null].filter(Boolean).join(` · `),ee=N.useMemo(()=>he(y,u),[y,u]),ne=N.useMemo(()=>{let e=me(y,T.length);return e?oe(e):null},[y,T]),re=N.useMemo(()=>mf(y,n),[y,n]),ie=hf(e,p,f.allDay,u,d),O=N.useCallback((e,t,n)=>{o(Y.setRRule(tt(f,y,e,t,n)))},[o,y,f]),ae=N.useCallback(e=>{let t=se(y,e);if(t){let{timestamp:n}=fe(y,e);O(t,n,t===`exdate`)}},[O,y]),ce=e=>{let t=E(e).find(e=>e.edited),r=n?.find(t=>!t.orphaned&&b(df(t.scheduleRecurrenceId??t.recurrenceId))===b(e));if(h&&(t||r)){k((t??r).scheduleRecurrenceId??(t??r).recurrenceId);return}let i=fe(y,e);i.base&&i.excluded?O(`exdate`,i.timestamp,!1):i.full?ae(e):i.full||O(`rdate`,i.timestamp,!0)},le=N.useCallback(e=>fe(y,e),[y]),k=async n=>{if(e&&!i){a(!0);try{let i=await fr(r.current);an({eventId:i,recurrenceId:n.replace(` `,`T`),siteId:e.siteId,onSave:()=>t?.()})}catch{Craft.cp.displayError(c(`Couldn’t open the occurrence for editing.`))}finally{a(!1)}}};return Z.jsx(tf,{ref:r,children:Z.jsxs(ut,{children:[Z.jsxs(j,{$direction:`column`,$gap:10,children:[Z.jsx(rf,{children:c(`Schedule Preview`)}),ee&&Z.jsx(af,{children:ee})]}),re.length>0&&Z.jsx(uf,{"aria-label":c(`Schedule changes`),children:re.map(e=>Z.jsx(`li`,{children:e},e))}),ie&&Z.jsx(af,{children:ie}),Z.jsxs(nf,{children:[Z.jsxs(j,{$direction:`column`,$gap:10,children:[Z.jsx(cn,{...te(),height:`auto`,expandRows:!1,themeSystem:`bootstrap5`,plugins:[sn,st],initialView:`dayGridMonth`,dayHeaderFormat:{weekday:`narrow`},dayHeaderDidMount:e=>e.el.setAttribute(`aria-label`,new Intl.DateTimeFormat(g().code,{weekday:`long`,timeZone:`UTC`}).format(e.date)),firstDay:s,timeZone:`UTC`,eventDisplay:`none`,events:w,headerToolbar:{start:`title`,end:`prev,today,next`},datesSet:e=>v({start:e.start,end:e.end,currentStart:e.view.currentStart}),dayCellClassNames:e=>{let t=le(e.date),n=E(e.date);return[n.length>0?`fc-has-event`:``,n.length>0&&t.rdate?`fc-extra-date`:``,n.length===0&&t.excluded?`fc-excluded-date`:``,n.some(e=>e.cancelled)?`fc-cancelled-date`:``,n.some(e=>e.edited)?`fc-edited-date`:``].filter(Boolean)},dayCellContent:e=>{let t=E(e.date).map(D),n=t.length?t.join(`
`):void 0;return Z.jsxs(`span`,{title:n,children:[e.dayNumberText,n&&Z.jsxs(`span`,{className:`cancelled-date-label`,children:[`, `,n]})]})},dateClick:e=>ce(e.date)}),ne&&Z.jsx(of,{children:ne})]}),Z.jsx(sf,{children:T.length===0?Z.jsxs(`p`,{children:[c(`No occurrences starting from`),Z.jsx(`br`,{}),C(S(_?.currentStart??new Date),`PP`,{locale:g()})]}):Z.jsx(cf,{$count:T.length,children:T.map(e=>{let t=new Date(e.start*1e3),n=e.cancelled,r=df(e.scheduleRecurrenceId),a=C(S(t),u,{locale:g()}),o=se(y,r),s=h?e.scheduleRecurrenceId:null,l=c(o===`rdate`?`Remove additional date {date}`:`Exclude occurrence on {date}`,{date:a});return Z.jsxs(lf,{title:D(e),className:[n?`is-cancelled`:``,e.edited?`is-edited`:``].filter(Boolean).join(` `),children:[Z.jsxs(`span`,{className:`occurrence-date`,children:[Z.jsx(`span`,{children:a}),e.edited&&!n&&Z.jsx(`span`,{className:`occurrence-state`,children:c(`Edited occurrence`)}),n&&Z.jsx(`span`,{className:`occurrence-state`,children:c(`Cancelled`)})]}),Z.jsxs(`div`,{className:`occurrence-actions`,children:[s&&Z.jsx(fd,{type:`button`,className:`occurrence-edit`,"aria-label":c(`Edit occurrence on {date}`,{date:a}),title:c(`Edit occurrence`),disabled:i,onClick:()=>void k(s),children:Z.jsx(nn,{})}),o&&Z.jsx(fd,{type:`button`,className:`icon occurrence-remove`,"data-icon":`remove`,disabled:i,"aria-label":l,title:l,onClick:()=>ae(r)})]})]},e.recurrenceId)})})})]})]})})},ep=({context:e,refreshKey:t})=>{let n=I(X.state),{showOverlapWarnings:r,formats:i}=I(J.config),a=N.useRef(null),o=N.useCallback(()=>dr(a.current)?.settings.elementId??e?.eventId,[e?.eventId]);return e?.calendarId?Z.jsx(`div`,{ref:a,style:{padding:r?`0 20px 12px`:`0 20px`,marginTop:r?-8:0},children:Z.jsx(on,{formats:i,enabled:r,schedule:{...n,rrule:n.rrule??``,calendarId:e.calendarId,siteId:e.siteId},resolveEventId:o,refreshKey:t})}):null},tp=e.div`
  position: relative;
  display: grid;
  grid-template-columns: minmax(0, 1fr);

  padding: 0;
  width: 100%;

  background-color: color-mix(in srgb, var(--gray-100) 55%, var(--pane-bg));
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
    box-shadow: inset 0 0 0 1px var(
      --custom-border-color,
      light-dark(var(--gray-200), var(--input-border-color, var(--gray-200)))
    );
  }
`,np=e.div`
  container: calendar-event-controls / inline-size;

  display: flex;
  flex-direction: column;

  padding: 0;
  width: 100%;
  min-width: 0;

  background-color: var(--custom-bg-color, color-mix(in srgb, var(--gray-050) 35%, var(--pane-bg)));
`,rp=e.div`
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
`,ip=e=>y(dt(h(e),1)),ap=(e,t,n)=>{let r=sp(t,n);return e.getTime()>=r.getTime()},op=({value:e,start:t,allDay:n,timeInterval:r})=>{if(n){let t=h(e),n=ft(D(t),1);return y(n)}let i=h(e),a=sp(t,r);return i.getTime()>=a.getTime()?e:y(a)},sp=(e,t)=>tn(h(e),t),Q=({options:e,value:t,onChange:n,translateOptions:r=!1,ariaLabel:i,...a})=>{let o=N.useId(),s=a.id??o,l=N.useRef(null),u=N.useRef(null),d=e.map(e=>({...e,value:String(e.value),label:r?c(e.label):e.label})),f=d.find(e=>e.value===String(t))??d[0],p=f?.value,m=N.useRef({onChange:n,selectedValue:p}),h=JSON.stringify(d),g=c(i??a.label??``),_=typeof Garnish<`u`&&typeof Garnish.MenuBtn==`function`;return N.useEffect(()=>{m.current={onChange:n,selectedValue:p}},[n,p]),N.useEffect(()=>{let e=l.current;if(!_||!e)return;let t=document.createElement(`div`);t.className=`menu calendar-event-dropdown-menu`,t.setAttribute(`aria-label`,g),t.style.minWidth=`${e.getBoundingClientRect().width}px`,u.current=t;let n=document.createElement(`ul`);t.append(n);for(let e of JSON.parse(h)){let t=document.createElement(`li`),r=document.createElement(`a`);if(r.dataset.scheduleValue=e.value,e.icon){let t=document.createElement(`span`);t.className=`calendar-event-dropdown-icon`,t.setAttribute(`aria-hidden`,`true`),Object.assign(t.style,ti(e.icon)),r.append(t)}let i=document.createElement(`span`);i.className=`calendar-event-dropdown-label`,i.textContent=e.label;let a=document.createElement(`span`);a.className=`calendar-event-dropdown-check`,a.setAttribute(`aria-hidden`,`true`),r.append(i,a),t.append(r),n.append(t)}e.after(t);let r=new Garnish.MenuBtn(e,{onOptionSelect:t=>{let n=t.dataset.scheduleValue;r.hideMenu(),e.focus({preventScroll:!0});let i=m.current;n!==void 0&&n!==i.selectedValue&&i.onChange?.(n)}});r.menu.on(`show`,()=>{t.style.minWidth=`${e.getBoundingClientRect().width}px`});let i=t=>{t.key===`Escape`&&r.showingMenu&&(t.preventDefault(),t.stopPropagation(),r.hideMenu(),e.focus({preventScroll:!0}))};return e.addEventListener(`keydown`,i,!0),()=>{e.removeEventListener(`keydown`,i,!0),r.hideMenu(),r.destroy(),t.remove(),u.current=null}},[h,_,g]),N.useEffect(()=>{u.current?.querySelectorAll(`[data-schedule-value]`).forEach(e=>{e.classList.toggle(`sel`,e.dataset.scheduleValue===p)})},[h,_,g,p]),Z.jsx(ut,{...a,id:s,children:_?Z.jsxs(ri,{ref:l,id:s,type:`button`,className:`btn menubtn fullwidth`,"aria-label":g?`${g}: ${f?.label??``}`:f?.label,disabled:!d.length,children:[f?.icon&&Z.jsx(`span`,{className:`calendar-event-dropdown-icon`,style:ti(f.icon),"aria-hidden":`true`}),Z.jsx(`span`,{className:`calendar-event-dropdown-label`,children:f?.label})]}):Z.jsx(`div`,{className:`select fullwidth`,children:Z.jsx(`select`,{id:s,"aria-label":i?g:void 0,className:`fullwidth`,value:p,onChange:e=>n?.(e.target.value),children:d.map(e=>Z.jsx(`option`,{value:e.value,children:e.label},e.value))})})})},cp=e=>{if(!e.trim())return null;let t=Number(e);return Number.isFinite(t)?Math.trunc(t):null},lp=({inputValue:e,value:t,min:n})=>{let r=cp(e)??n??t??0;return n===void 0?r:Math.max(r,n)},up=({value:e,min:t,debounceMs:n,onChange:r})=>{let[i,a]=N.useState(e?.toString()??``),o=N.useRef(void 0),s=N.useCallback(()=>{o.current!==void 0&&(window.clearTimeout(o.current),o.current=void 0)},[]),c=N.useCallback((e,t=`debounced`)=>{s(),r&&(!n||t===`immediate`?r(e):o.current=window.setTimeout(()=>{o.current=void 0,r(e)},n))},[s,n,r]);return N.useEffect(()=>{a(e?.toString()??``)},[e]),N.useEffect(()=>s,[s]),{inputValue:i,handleChange:N.useCallback(e=>{e.stopPropagation();let n=e.currentTarget.value;a(n);let r=cp(n);r===null||t!==void 0&&r<t?s():c(r)},[s,c,t]),handleBlur:N.useCallback(n=>{n.stopPropagation();let r=lp({inputValue:i,value:e,min:t});a(r.toString()),c(r,`immediate`)},[c,i,t,e])}},dp=({value:e,min:t,debounceMs:n,onChange:r,...i})=>{let{inputValue:a,handleChange:o,handleBlur:s}=up({value:e,min:t,debounceMs:n,onChange:r});return Z.jsx(ut,{...i,children:Z.jsx(`input`,{type:`number`,className:`text number`,min:t,step:1,value:a,onChange:o,onBlur:s})})},fp=()=>null,pp=[{value:`MO`,label:`Monday`,days:[A.MO.weekday]},{value:`TU`,label:`Tuesday`,days:[A.TU.weekday]},{value:`WE`,label:`Wednesday`,days:[A.WE.weekday]},{value:`TH`,label:`Thursday`,days:[A.TH.weekday]},{value:`FR`,label:`Friday`,days:[A.FR.weekday]},{value:`SA`,label:`Saturday`,days:[A.SA.weekday]},{value:`SU`,label:`Sunday`,days:[A.SU.weekday]},{value:`WD`,label:`Weekday (Mon-Fri)`,days:[A.MO.weekday,A.TU.weekday,A.WE.weekday,A.TH.weekday,A.FR.weekday]},{value:`WEK`,label:`Weekend (Sat/Sun)`,days:[A.SA.weekday,A.SU.weekday]}],mp=e=>{if(e&&e.length!==0)return Array.from(new Set(e)).sort((e,t)=>e-t)},hp=(e,t)=>{let n=mp(e),r=mp(t);return!n||!r||n.length!==r.length?!1:n.every((e,t)=>e===r[t])},gp=(e,t)=>{if(e){let t=pp.find(t=>hp(t.days,e));if(t)return t.value}if(t!==void 0){let e=pp.find(e=>e.days.length===1&&e.days[0]===t);if(e)return e.value}return pp[0].value},_p=e=>pp.find(t=>t.value===e)?.days??[A.MO.weekday],em=e.button`
  width: 100%;
  padding: 0.5rem;

  background-color: var(--gray-150);
  border-right: 1px solid var(--gray-050);
  border-bottom: 1px solid var(--gray-050);
  border-left: none;
  border-top: none;
`,tm=e(em)`
  cursor: pointer;
  width: 100%;

  &:hover {
    background: var(--gray-200);
  }

  &.active {
    color: white;
    background: var(--gray-600);
  }
`,nm=e(em)`
  background: var(--gray-150);

  user-select: none;
  pointer-events: none;
`,rm=e.div`
  display: grid;
  gap: 0;
  padding: 0;

  background: var(--button-bg);
  border: 1px solid var(--gray-050);
  border-radius: var(--button-border-radius);

  &, &:after, &:before {
    box-sizing: initial !important;
  }
`,im=e(rm)`
  grid-template-columns: repeat(7, 1fr);

  ${em} {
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
`,am=e(rm)`
  --weekday-selected-bg: var(--ui-control-selected-bg, var(--bg-selection-dark));
  --weekday-selected-color: var(--ui-control-selected-color, #fff);
  grid-template-columns: repeat(7, minmax(0, 1fr));
  gap: 1px;
  border: 0;
  background: var(--pane-bg);

  ${tm} {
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
`,om=e(rm)`
  grid-template-columns: repeat(4, 1fr);

  ${em} {
    &:first-child {
      border-top-left-radius: ${`5px`};
    }

    &:nth-child(4) {
      border-top-right-radius: ${`5px`};
    }

    &:nth-child(9) {
      border-bottom-left-radius: ${`5px`};
    }

    &:last-child {
      border-bottom-right-radius: ${`5px`};
    }

    &:nth-child(4n) {
      border-right: none;
    }

    &:nth-child(n + 9) {
      border-bottom: none;
    }
  }
`,sm=({label:e,values:t,onChange:n})=>Z.jsx(ut,{label:e,children:Z.jsxs(im,{children:[Array.from({length:31},(e,t)=>t+1).map(e=>Z.jsx(tm,{type:`button`,className:E(t.includes(e)&&`active`),onClick:()=>{let r=t.filter(t=>t!==e);t.includes(e)||(r=[...r,e]),r.length!==0&&(r.sort((e,t)=>e-t),n(r))},children:e},e)),Array.from({length:4},(e,t)=>t+1).map(e=>Z.jsx(nm,{},e))]})}),cm=[{value:`MONTHDAY`,label:`On day of month`},{value:`WEEKDAY`,label:`On the nth weekday`}],lm=[{value:1,label:`First`},{value:2,label:`Second`},{value:3,label:`Third`},{value:4,label:`Fourth`},{value:-1,label:`Last`}],um=()=>{let e=F(),{start:t,bymonthday:n,byweekday:r,bysetpos:i}=I(X.state),a=h(t),o=a.getDate(),s=(a.getDay()+6)%7,c=i?.length&&r?.length?`WEEKDAY`:`MONTHDAY`,l=n?.length?n:[o],u=i?.[0]??1,d=gp(r,s),f=t=>{e(Y.setByRules({bymonthday:t.length?t:void 0,byweekday:void 0,bysetpos:void 0}))},p=(t,n)=>{e(Y.setByRules({bymonthday:void 0,byweekday:_p(t),bysetpos:[n]}))};return Z.jsxs(j,{$direction:`column`,style:{margin:`20px 0 0`,width:`100%`},children:[Z.jsx(Q,{translateOptions:!0,label:`Repeat on`,value:c,options:cm,onChange:e=>{e===`WEEKDAY`?p(d,u):f(l)}}),c===`MONTHDAY`&&Z.jsx(sm,{label:`Days of Month`,values:l,onChange:e=>f(e)}),c===`WEEKDAY`&&Z.jsxs(j,{children:[Z.jsx(Q,{translateOptions:!0,label:`Position`,value:u,options:lm,onChange:e=>p(d,Number.parseInt(e,10))}),Z.jsx(Q,{translateOptions:!0,label:`Day`,value:d,options:pp.map(e=>({value:e.value,label:e.label})),onChange:e=>p(e,u)})]})]})},dm=[{weekday:A.SU,label:`Sun`},{weekday:A.MO,label:`Mon`},{weekday:A.TU,label:`Tue`},{weekday:A.WE,label:`Wed`},{weekday:A.TH,label:`Thu`},{weekday:A.FR,label:`Fri`},{weekday:A.SA,label:`Sat`}],fm=()=>{let e=F(),{byweekday:t}=I(X.state);return Z.jsx(j,{$direction:`column`,style:{margin:`20px 0 0`,width:`100%`},children:Z.jsx(ut,{label:`On`,children:Z.jsx(am,{children:dm.map(({weekday:n,label:r})=>Z.jsx(tm,{type:`button`,"aria-pressed":t?.includes(n.weekday)??!1,onClick:()=>{let r=t?[...t]:[];r.includes(n.weekday)?r=r.filter(e=>e!==n.weekday):r.push(n.weekday),r.length!==0&&e(Y.setDays({type:`byweekday`,values:r}))},children:c(r)},n.weekday))})})})},pm=[{value:`MONTHDAY`,label:`On specific date`},{value:`WEEKDAY`,label:`On the nth weekday`}],mm=[{value:1,label:`First`},{value:2,label:`Second`},{value:3,label:`Third`},{value:4,label:`Fourth`},{value:-1,label:`Last`}],hm=[{value:1,label:`Jan`},{value:2,label:`Feb`},{value:3,label:`Mar`},{value:4,label:`Apr`},{value:5,label:`May`},{value:6,label:`Jun`},{value:7,label:`Jul`},{value:8,label:`Aug`},{value:9,label:`Sep`},{value:10,label:`Oct`},{value:11,label:`Nov`},{value:12,label:`Dec`}],gm=()=>{let e=F(),{start:t,bymonth:n,bymonthday:r,byweekday:i,bysetpos:a}=I(X.state),o=h(t),s=o.getDate(),l=o.getMonth()+1,u=(o.getDay()+6)%7,d=a?.length&&i?.length?`WEEKDAY`:`MONTHDAY`,f=r?.length?r:[s],p=n?.length?n:[l],m=a?.[0]??1,g=gp(i,u),_=(t,n)=>{e(Y.setByRules({bymonth:t.length?t:void 0,bymonthday:n.length?n:void 0,byweekday:void 0,bysetpos:void 0}))},v=(t,n,r)=>{e(Y.setByRules({bymonth:t.length?t:void 0,bymonthday:void 0,byweekday:_p(n),bysetpos:[r]}))};return Z.jsxs(j,{$direction:`column`,style:{margin:`20px 0 0`,width:`100%`},children:[Z.jsx(ut,{label:`Month`,children:Z.jsx(om,{children:hm.map(e=>{let t=p.includes(e.value);return Z.jsx(tm,{type:`button`,className:E(t&&`active`),onClick:()=>{let n=p.filter(t=>t!==e.value);t||(n=[...n,e.value]),n.length!==0&&(n.sort((e,t)=>e-t),d===`WEEKDAY`?v(n,g,m):_(n,f))},children:c(e.label)},e.value)})})}),Z.jsx(Q,{translateOptions:!0,label:`Repeat on`,value:d,options:pm,onChange:e=>{e===`WEEKDAY`?v(p,g,m):_(p,f)}}),d===`MONTHDAY`&&Z.jsx(sm,{label:`Days of Month`,values:f,onChange:e=>_(p,e)}),d===`WEEKDAY`&&Z.jsxs(j,{children:[Z.jsx(Q,{translateOptions:!0,label:`Position`,value:m,options:mm,onChange:e=>v(p,g,Number.parseInt(e,10))}),Z.jsx(Q,{translateOptions:!0,label:`Day`,value:g,options:pp.map(e=>({value:e.value,label:e.label})),onChange:e=>v(p,e,m)})]})]})},_m=()=>{let{freq:e}=I(X.state);return e===O.DAILY?Z.jsx(fp,{}):e===O.WEEKLY?Z.jsx(fm,{}):e===O.MONTHLY?Z.jsx(um,{}):e===O.YEARLY?Z.jsx(gm,{}):null},eh=e=>Z.jsx(`svg`,{xmlns:`http://www.w3.org/2000/svg`,viewBox:`0 0 640 640`,fill:`currentColor`,"aria-hidden":`true`,focusable:`false`,...e,children:Z.jsx(`path`,{d:`M297.4 470.6C309.9 483.1 330.2 483.1 342.7 470.6L534.7 278.6C547.2 266.1 547.2 245.8 534.7 233.3C522.2 220.8 501.9 220.8 489.4 233.3L320 402.7L150.6 233.4C138.1 220.9 117.8 220.9 105.3 233.4C92.8 245.9 92.8 266.2 105.3 278.7L297.3 470.7z`})}),th=e=>Z.jsx(`svg`,{xmlns:`http://www.w3.org/2000/svg`,viewBox:`0 0 640 640`,fill:`currentColor`,"aria-hidden":`true`,focusable:`false`,...e,children:Z.jsx(`path`,{d:`M297.4 169.4C309.9 156.9 330.2 156.9 342.7 169.4L534.7 361.4C547.2 373.9 547.2 394.2 534.7 406.7C522.2 419.2 501.9 419.2 489.4 406.7L320 237.3L150.6 406.6C138.1 419.1 117.8 419.1 105.3 406.6C92.8 394.1 92.8 373.8 105.3 361.3L297.3 169.3z`})}),nh=()=>{let e=F(),{interval:t}=I(X.state);return Z.jsxs(rh,{children:[Z.jsx(`span`,{children:c(`Every`)}),Z.jsx(ih,{"aria-label":c(`Repeat interval`),type:`text`,className:`text`,value:t,onChange:t=>{let n=parseInt(t.target.value,10)||1;e(Y.setInterval(n))}}),Z.jsxs(ah,{children:[Z.jsx(oh,{type:`button`,"aria-label":c(`Increase interval`),onClick:()=>e(Y.setInterval(t+1)),children:Z.jsx(th,{})}),Z.jsx(oh,{type:`button`,"aria-label":c(`Decrease interval`),onClick:()=>e(Y.setInterval(t-1)),children:Z.jsx(eh,{})})]})]})},rh=e.div`
  display: flex;
  flex-direction: row;
  align-items: center;
  gap: 8px;
`,ih=e.input`
  width: 60px;
`,ah=e.div`
  display: inline-flex;
  flex: 0 0 auto;
  flex-direction: column;
  width: 26px;
`,oh=e.button`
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
`,sh=d({position:[`bottom`,`top`],alignment:`end`,padding:8}),ch=(e,t,n,r)=>{let[i,a]=N.useState();return N.useLayoutEffect(()=>{if(!e)return;let i=t.current,o=n.current,s=r.current;if(!i||!o||!s)return;let c=()=>{let e=u({anchorRect:i.getBoundingClientRect(),popoverRect:o.getBoundingClientRect(),viewportWidth:window.innerWidth,viewportHeight:window.innerHeight,options:sh}),t=s.getBoundingClientRect(),n={top:e.top-t.top,left:e.left-t.left};a(e=>e?.top===n.top&&e.left===n.left?e:n)};c();let l=new ResizeObserver(c);return l.observe(i),l.observe(o),window.addEventListener(`resize`,c),window.addEventListener(`scroll`,c,!0),()=>{l.disconnect(),window.removeEventListener(`resize`,c),window.removeEventListener(`scroll`,c,!0)}},[e,t,n,r]),i},lh=(e,t,n)=>{N.useEffect(()=>{if(!e)return;let r=e=>{let r=e.target;t.some(e=>e.current?.contains(r))||n()},i=e=>{e.key===`Escape`&&n()};return window.addEventListener(`mousedown`,r),window.addEventListener(`keydown`,i),()=>{window.removeEventListener(`mousedown`,r),window.removeEventListener(`keydown`,i)}},[e,n,t])},uh=({title:e,description:t,actionLabel:n,actionClass:r,popoverTitle:i,dates:a,openToDate:o,weekStartDay:s,formatDate:l,filterDate:u,onAdd:d,onRemove:f,onClear:p})=>{let[m,h]=N.useState(!1),g=N.useRef(null),_=N.useRef(null),v=N.useRef(null),b=ch(m,_,v,g);return N.useEffect(()=>{a.length===0&&h(!1)},[a.length]),lh(m,[_,v],()=>h(!1)),Z.jsxs(_u,{children:[Z.jsx(ed,{children:c(e)}),t&&Z.jsx(td,{children:c(t)}),Z.jsxs(nd,{children:[Z.jsxs(ad,{ref:g,children:[Z.jsx(od,{ref:_,type:`button`,disabled:a.length===0,className:E({active:m}),onClick:()=>{a.length!==0&&h(e=>!e)},children:a.length}),m&&Z.jsxs(sd,{ref:v,style:{top:b?.top??0,left:b?.left??0,visibility:b?`visible`:`hidden`},children:[Z.jsxs(cd,{children:[Z.jsx(ld,{children:c(i)}),p&&Z.jsx(`button`,{type:`button`,className:`btn small`,onClick:p,children:c(`Clear all`)})]}),Z.jsx(ud,{children:a.map(e=>Z.jsxs(dd,{children:[Z.jsx(`span`,{children:l(e)}),Z.jsx(`button`,{type:`button`,"aria-label":c(`Remove date {date}`,{date:l(e)}),onClick:()=>f(e),children:`×`})]},e))})]})]}),o?Z.jsx(rd,{children:Z.jsx(ht,{...ee(),selected:null,onChange:e=>{e&&d(y(D(e)))},customInput:Z.jsx(dh,{label:n,className:E(`btn`,r)}),shouldCloseOnSelect:!0,showTimeSelect:!1,showMonthDropdown:!0,showYearDropdown:!0,dropdownMode:`select`,renderCustomHeader:e=>Z.jsx(mt,{...e}),todayButton:c(`Today`),openToDate:o,calendarStartDay:s,filterDate:u})}):Z.jsx(dh,{label:n,className:E(`btn`,r),disabled:!0})]}),!o&&Z.jsx(td,{role:`status`,style:{marginBlockStart:8},children:c(`No dates to exclude.`)})]})},dh=N.forwardRef(({label:e,...t},n)=>Z.jsx(id,{type:`button`,ref:n,...t,children:c(e)}));dh.displayName=`PickerTrigger`;var fh=e.div`
  display: flex;
  flex-direction: column;
  padding: 0 20px 20px;
  box-sizing: border-box;
  width: 100%;

  > div:not(:last-child) {
    flex-wrap: wrap;
  }
`,ph=e.div`
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
  margin-top: 20px;
  border-block-start: 1px solid var(--gray-200);

  @container calendar-event-controls (max-width: 440px) {
    grid-template-columns: minmax(0, 1fr);
    gap: 0;
  }
`,mh=()=>{let e=F(),t=I(X.state),{start:n,rrule:r}=t,i=N.useMemo(()=>_e(r,n),[r,n]),{startTimestamp:a,baseRule:o,recurrenceSet:s}=i,c=N.useMemo(()=>s?Array.from(new Set(s.rdates().map(e=>y(D(S(e)))).filter(e=>o?!0:e!==a))).sort((e,t)=>e-t):[],[o,s,a]),l=N.useMemo(()=>s?Array.from(new Set(s.exdates().map(e=>y(D(S(e)))))).sort((e,t)=>e-t):[],[s]),u=N.useMemo(()=>new Set(c),[c]),d=N.useMemo(()=>et(i),[i]),f=N.useCallback(e=>{let t=v(D(e)),n=x(pt(e)),r=o?o.between(t,n,!0).length>0:!1,i=s?s.between(t,n,!0).length>0:y(D(e))===a;return{full:i,base:r,excluded:r&&!i}},[o,s,a]),p=n=>{let r=n({baseRule:o,rdates:s?.rdates().filter(e=>o?!0:y(D(S(e)))!==a)??[],exdates:s?.exdates()??[]});e(Y.setRRule(pe(t,r.baseRule,hh(r.rdates),hh(r.exdates))))};return{addedDates:c,excludedDates:l,addFixedDate:(e,n)=>{if(e===`exdate`&&nt(i,n))return;let r=ge(t,n);p(({baseRule:t,rdates:n,exdates:i})=>({baseRule:t,rdates:e===`rdate`?[...n,r]:rt(n,r.getTime()),exdates:e===`exdate`?[...i,r]:i}))},removeFixedDate:(e,n)=>{if(e===`rdate`&&nt(i,n))return;let r=ge(t,n).getTime();p(({baseRule:t,rdates:n,exdates:i})=>({baseRule:t,rdates:e===`rdate`?rt(n,r):n,exdates:e===`exdate`?rt(i,r):i}))},canAddOccurrence:N.useCallback(e=>{let t=y(D(e)),n=f(e);return!n.full&&!n.excluded&&!u.has(t)},[u,f]),canExcludeOccurrence:N.useCallback(e=>de(i,v(e)),[i]),firstExcludableDate:d,getStatus:f}},hh=e=>{let t=new Map(e.map(e=>[e.getTime(),e])).values();return Array.from(t).sort((e,t)=>e.getTime()-t.getTime())},gh=[{value:`NEVER`,label:`Never`},{value:`DAILY`,label:`Every Day`,icon:`day`},{value:`WEEKLY`,label:`Every Week`,icon:`week`},{value:`MONTHLY`,label:`Every Month`,icon:`month`},{value:`YEARLY`,label:`Every Year`,icon:`year`},{value:`CUSTOM`,label:`Custom`,icon:`custom`}],_h=[{value:`NEVER`,label:`Never`},{value:`AFTER`,label:`After`},{value:`ON_DATE`,label:`On date`}],eg=e=>[{value:O.DAILY,label:e?`Days`:`Day`},{value:O.WEEKLY,label:e?`Weeks`:`Week`},{value:O.MONTHLY,label:e?`Months`:`Month`},{value:O.YEARLY,label:e?`Years`:`Year`}],tg=300,ng=()=>{let e=F(),t=I(X.state),n=I(J.weekStartDay),r=I(J.formats)?.date.short.icu??`P`,{repeatType:i,repeatEndType:a,count:o,until:s,freq:c,start:l,interval:u}=t,d=i!==`NEVER`,{addedDates:f,excludedDates:p,addFixedDate:m,removeFixedDate:_,canAddOccurrence:v,canExcludeOccurrence:y,firstExcludableDate:b}=mh(),x=N.useMemo(()=>h(l),[l]),S=e=>C(h(e),r,{locale:g()});return Z.jsxs(fh,{children:[Z.jsxs(j,{$alignItems:`end`,style:{width:`100%`},children:[Z.jsx(Q,{translateOptions:!0,label:`Repeats`,value:i,options:gh,onChange:t=>e(Y.setRepeatType(t))}),i===`CUSTOM`&&Z.jsxs(Z.Fragment,{children:[Z.jsx(nh,{}),Z.jsx(Q,{translateOptions:!0,label:``,ariaLabel:`Repeat interval`,value:c,options:eg(u>1),onChange:t=>e(Y.setFreq(Number.parseInt(t,10)))})]})]}),i===`CUSTOM`&&Z.jsx(_m,{}),i!==`NEVER`&&Z.jsxs(j,{style:{margin:`20px 0 0`,width:`100%`},children:[Z.jsx(Q,{translateOptions:!0,label:`Ends`,options:_h,value:a,onChange:t=>e(Y.setRepeatEndType(t))}),a===`AFTER`&&Z.jsx(dp,{label:`Times`,value:o,min:1,debounceMs:tg,onChange:t=>e(Y.setCount(t))}),a===`ON_DATE`&&Z.jsx(en,{label:``,value:s||null,onChange:t=>e(Y.setUntil(t)),datePickerProps:{dateFormat:r,showTimeInput:!1,showMonthDropdown:!0,showYearDropdown:!0,dropdownMode:`select`,calendarStartDay:n,minDate:x}})]}),Z.jsxs(ph,{children:[Z.jsx(uh,{title:`Additional Dates`,description:`Add dates outside the recurring pattern.`,actionLabel:`Add Dates`,actionClass:`icon add dashed`,popoverTitle:`Additional Dates`,dates:f,openToDate:x,formatDate:S,filterDate:v,weekStartDay:n,onAdd:e=>m(`rdate`,e),onRemove:e=>_(`rdate`,e)}),d&&Z.jsx(uh,{title:`Excluded Dates`,description:`Remove dates generated by the recurring pattern.`,actionLabel:`Remove Dates`,actionClass:`icon dashed minus`,popoverTitle:`Excluded Dates`,dates:p,openToDate:b,formatDate:S,filterDate:y,weekStartDay:n,onAdd:e=>m(`exdate`,e),onRemove:e=>_(`exdate`,e),onClear:()=>e(Y.clearExcludedDates())})]})]})},rg=({context:e,onOccurrenceSaved:t})=>{let n=N.useId(),r=N.useId(),i=N.useId(),[a,o]=N.useState(0),[s,l]=N.useState([]);N.useEffect(()=>{let e=()=>o(e=>e+1);return window.addEventListener(ou,e),()=>window.removeEventListener(ou,e)},[]);let u=F(),{start:d,end:f,allDay:p}=I(X.state),{date:m,time:g,datetime:_}=I(J.formats),v=I(J.weekStartDay),y=I(J.timeInterval),b=I(J.eventDuration),x=N.useMemo(()=>p?m.short.icu:_.short.icu,[p,m,_]),S=N.useMemo(()=>p?ip(f):f,[p,f]);return Z.jsxs(tp,{children:[Z.jsxs(np,{children:[Z.jsxs(rp,{children:[Z.jsx(en,{id:r,label:`Starts`,value:d,onChange:e=>u(Y.setStart(e)),datePickerProps:{id:r,showIcon:!0,icon:Z.jsx(gt,{}),toggleCalendarOnIconClick:!0,showTimeSelect:!p,showMonthDropdown:!0,showYearDropdown:!0,dropdownMode:`select`,dateFormat:x,timeFormat:g.short.icu,todayButton:c(`Today`),calendarStartDay:v,timeIntervals:y}}),Z.jsx(en,{id:i,label:`Ends`,value:S,onChange:e=>{e!=null&&u(Y.setEnd(op({value:e,start:d,allDay:p,timeInterval:y})))},datePickerProps:{id:i,showIcon:!0,icon:Z.jsx(gt,{}),toggleCalendarOnIconClick:!0,minDate:h(d),showTimeSelect:!p,showMonthDropdown:!0,showYearDropdown:!0,dropdownMode:`select`,dateFormat:x,timeFormat:g.short.icu,todayButton:c(`Today`),calendarStartDay:v,timeIntervals:y,filterTime:e=>ap(new Date(e),d,y)}}),Z.jsx(ie,{id:n,label:`All Day`,enabled:p,style:{margin:0},onClick:e=>u(Y.setAllDay({enabled:e,eventDuration:b}))})]}),Z.jsx(ep,{context:e,refreshKey:a}),Z.jsx(ng,{}),e?.eventId&&Z.jsx(ef,{context:e,refreshKey:a,onOccurrencesChanged:l})]}),Z.jsx(_f,{context:e,editedOccurrences:s,onOccurrenceSaved:()=>{o(e=>e+1),t?.()}})]})},ig=e.div`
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
`,ag=e.div`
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
`,og=({context:e})=>{let{allDay:t}=I(X.state),n=I(J.formats),r=(e,t=!1)=>C(S(new Date(e*1e3)),t?n?.datetime.short.icu??`Pp`:n?.date.short.icu??`P`,{locale:g()}),{splitAt:i,series:a}=e,o=a?.earlier??null,s=a?.later??null;return!i&&!o&&!s?null:Z.jsxs(ag,{children:[i&&Z.jsx(`p`,{children:c(`This draft changes the event from {date} on. Applying it makes the occurrences before then a separate event in the same series.`,{date:r(i,!t)})}),(o||s)&&Z.jsxs(`nav`,{children:[Z.jsx(`span`,{children:c(`Part of a series`)}),o&&Z.jsxs(`a`,{href:o.url,children:[`← `,c(`Earlier part, from {date}`,{date:r(o.start)})]}),s&&Z.jsxs(`a`,{href:s.url,children:[c(`Later part, from {date}`,{date:r(s.start)}),` →`]})]})]})},sg=({context:e})=>{let{rrule:t}=I(X.state),n=N.useMemo(ai,[]),r=t?re(t,{forceset:!0}).all((e,t)=>t<10).map(e=>{let t=S(e);return`${C(t,`yyyy-MM-dd HH:mm`)} [${un(e)}]`}):[];return Z.jsxs(f,{children:[Z.jsx(ii,{}),Z.jsxs(ig,{children:[e&&Z.jsx(og,{context:e}),Z.jsx(gu,{context:e}),Z.jsx(rg,{context:e}),n&&Z.jsxs(`code`,{children:[Z.jsx(`pre`,{children:t}),Z.jsx(`pre`,{children:JSON.stringify(r,null,2)})]})]})]})},cg=(e,t)=>{let{start:n,end:r,until:i,timezone:a,allDay:o,rrule:s,repeatType:c,repeatEndType:l}=e.getState().event;$(t,`start`,lg(n)),$(t,`end`,lg(r)),$(t,`until`,i?lg(i):``),$(t,`timezone`,a||`UTC`),$(t,`allDay`,o?`1`:`0`),$(t,`repeatType`,c??`NEVER`),$(t,`repeatEndType`,l??`NEVER`),$(t,`rrule`,s??``)},lg=e=>{let t=h(e);return C(t,`yyyy-MM-dd'T'HH:mm:ss`)},$=(e,t,n)=>{let r=e.querySelector(`input[name="${t}"]`);if(!r)return;let i=n.toString();r.value!==i&&(r.value=i,r.dispatchEvent(new Event(`input`,{bubbles:!0})),r.dispatchEvent(new Event(`change`,{bubbles:!0})))},ug=e=>{let t={app:e.app,event:le(e.event)};return tl({reducer:{app:nu,event:iu},preloadedState:t})},dg=new Map,fg=e=>{if(dg.has(e))return;e.dataset.eventBuilderMounted=`true`;let t=e.querySelector(`script[data-config]`),n=e.querySelector(`div[data-root]`),r=JSON.parse(t.textContent),i=ug(r),a=pn.createRoot(n),o=i.subscribe(()=>{cg(i,e)});dg.set(e,()=>{o(),a.unmount(),delete e.dataset.eventBuilderMounted}),cg(i,e),a.render(Z.jsx(ar,{store:i,children:Z.jsx(sg,{context:r.context})}))},pg=(e=document)=>{e.querySelectorAll(`[data-calendar-transfer-select]`).forEach(mr),e.querySelectorAll(`[data-calendar-transfer]`).forEach(gr),e.querySelectorAll(`[data-event-builder]:not([data-event-builder-mounted])`).forEach(fg)},mg=()=>{pg(),new MutationObserver(e=>{for(let[e,t]of dg)e.isConnected||(dg.delete(e),t());e.forEach(e=>{e.addedNodes.forEach(e=>{e instanceof HTMLElement&&(e.matches(`[data-calendar-transfer-select]`)&&mr(e),e.matches(`[data-calendar-transfer]`)&&gr(e),e.matches(`[data-event-builder]`)&&fg(e),pg(e))})})}).observe(document.documentElement,{childList:!0,subtree:!0})};document.readyState===`loading`?document.addEventListener(`DOMContentLoaded`,mg):mg();