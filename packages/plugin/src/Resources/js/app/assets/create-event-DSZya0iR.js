import{a as e,d as t,r as n,t as r}from"./date-picker-CN-eI1X2.js";import{E as i,S as a,T as o,b as s,o as c,r as l,w as u}from"./calendar-preview.operations-DiHZ2C5B.js";import{B as d,C as f,I as p,S as m,i as h,r as g}from"./date-picker.theme-DUH7dQAJ.js";import{a as _,d as v,i as y,l as b,r as x,s as S,t as C,u as w}from"./translations-Cke5ZUlz.js";import{p as ee,t as T}from"./calendar.events-CEKnM6VZ.js";import{c as te,i as ne,l as re,s as ie,u as ae}from"./calendar.create-session-ClqG7idS.js";import{t as oe}from"./dist-vyfbbwW-.js";import{r as E,t as D}from"./http-CG5Mu1NH.js";import{t as O}from"./components-BUl2hRLI.js";var k=w(((e,t)=>{t.exports=function(e,t){if(t=t.split(`:`)[0],!(e=+e))return!1;switch(t){case`http`:case`ws`:return e!==80;case`https`:case`wss`:return e!==443;case`ftp`:return e!==21;case`gopher`:return e!==70;case`file`:return!1}return e!==0}})),A=w((e=>{var t=Object.prototype.hasOwnProperty,n;function r(e){try{return decodeURIComponent(e.replace(/\+/g,` `))}catch{return null}}function i(e){try{return encodeURIComponent(e)}catch{return null}}e.stringify=function(e,r){r=r||``;var a=[],o,s;for(s in typeof r!=`string`&&(r=`?`),e)if(t.call(e,s)){if(!(o=e[s])&&(o===null||o===n||isNaN(o))&&(o=``),s=i(s),o=i(o),s===null||o===null)continue;a.push(s+`=`+o)}return a.length?r+a.join(`&`):``},e.parse=function(e){for(var t=/([^=?#&]+)=?([^&]*)/g,n={},i;i=t.exec(e);){var a=r(i[1]),o=r(i[2]);a===null||o===null||a in n||(n[a]=o)}return n}})),j=w(((e,t)=>{var n=k(),r=A(),i=/^[\x00-\x20\u00a0\u1680\u2000-\u200a\u2028\u2029\u202f\u205f\u3000\ufeff]+/,a=/[\n\r\t]/g,o=/^[A-Za-z][A-Za-z0-9+-.]*:\/\//,s=/:\d+$/,c=/^([a-z][a-z0-9.+-]*:)?(\/\/)?([\\/]+)?([\S\s]*)/i,l=/^[a-zA-Z]:/;function u(e){return(e||``).toString().replace(i,``)}var d=[[`#`,`hash`],[`?`,`query`],function(e,t){return m(t.protocol)?e.replace(/\\/g,`/`):e},[`/`,`pathname`],[`@`,`auth`,1],[NaN,`host`,void 0,1,1],[/:(\d*)$/,`port`,void 0,1],[NaN,`hostname`,void 0,1,1]],f={hash:1,query:1};function p(e){var t=(typeof window<`u`?window:typeof global<`u`?global:typeof self<`u`?self:{}).location||{};e=e||t;var n={},r=typeof e,i;if(e.protocol===`blob:`)n=new _(unescape(e.pathname),{});else if(r===`string`)for(i in n=new _(e,{}),f)delete n[i];else if(r===`object`){for(i in e)i in f||(n[i]=e[i]);n.slashes===void 0&&(n.slashes=o.test(e.href))}return n}function m(e){return e===`file:`||e===`ftp:`||e===`http:`||e===`https:`||e===`ws:`||e===`wss:`}function h(e,t){e=u(e),e=e.replace(a,``),t=t||{};var n=c.exec(e),r=n[1]?n[1].toLowerCase():``,i=!!n[2],o=!!n[3],s=0,l;return i?o?(l=n[2]+n[3]+n[4],s=n[2].length+n[3].length):(l=n[2]+n[4],s=n[2].length):o?(l=n[3]+n[4],s=n[3].length):l=n[4],r===`file:`?s>=2&&(l=l.slice(2)):m(r)?l=n[4]:r?i&&(l=l.slice(2)):s>=2&&m(t.protocol)&&(l=n[4]),{protocol:r,slashes:i||m(r),slashesCount:s,rest:l}}function g(e,t){if(e===``)return t;for(var n=(t||`/`).split(`/`).slice(0,-1).concat(e.split(`/`)),r=n.length,i=n[r-1],a=!1,o=0;r--;)n[r]===`.`?n.splice(r,1):n[r]===`..`?(n.splice(r,1),o++):o&&(r===0&&(a=!0),n.splice(r,1),o--);return a&&n.unshift(``),(i===`.`||i===`..`)&&n.push(``),n.join(`/`)}function _(e,t,i){if(e=u(e),e=e.replace(a,``),!(this instanceof _))return new _(e,t,i);var o,s,c,f,v,y,b=d.slice(),x=typeof t,S=this,C=0;for(x!==`object`&&x!==`string`&&(i=t,t=null),i&&typeof i!=`function`&&(i=r.parse),t=p(t),s=h(e||``,t),o=!s.protocol&&!s.slashes,S.slashes=s.slashes||o&&t.slashes,S.protocol=s.protocol||t.protocol||``,e=s.rest,(s.protocol===`file:`&&(s.slashesCount!==2||l.test(e))||!s.slashes&&(s.protocol||s.slashesCount<2||!m(S.protocol)))&&(b[3]=[/(.*)/,`pathname`]);C<b.length;C++)typeof(f=b[C])==`function`?e=f(e,S):(c=f[0],y=f[1],c===c?typeof c==`string`?~(v=c===`@`?e.lastIndexOf(c):e.indexOf(c))&&(typeof f[2]==`number`?(S[y]=e.slice(0,v),e=e.slice(v+f[2])):(S[y]=e.slice(v),e=e.slice(0,v))):(v=c.exec(e))&&(S[y]=v[1],e=e.slice(0,v.index)):S[y]=e,S[y]=S[y]||o&&f[3]&&t[y]||``,f[4]&&(S[y]=S[y].toLowerCase()));i&&(S.query=i(S.query)),o&&t.slashes&&S.pathname.charAt(0)!==`/`&&(S.pathname!==``||t.pathname!==``)&&(S.pathname=g(S.pathname,t.pathname)),S.pathname.charAt(0)!==`/`&&m(S.protocol)&&(S.pathname=`/`+S.pathname),n(S.port,S.protocol)||(S.host=S.hostname,S.port=``),S.username=S.password=``,S.auth&&(~(v=S.auth.indexOf(`:`))?(S.username=S.auth.slice(0,v),S.username=encodeURIComponent(decodeURIComponent(S.username)),S.password=S.auth.slice(v+1),S.password=encodeURIComponent(decodeURIComponent(S.password))):S.username=encodeURIComponent(decodeURIComponent(S.auth)),S.auth=S.password?S.username+`:`+S.password:S.username),S.origin=S.protocol!==`file:`&&m(S.protocol)&&S.host?S.protocol+`//`+S.host:`null`,S.href=S.toString()}_.prototype={set:function(e,t,i){var a=this;switch(e){case`query`:typeof t==`string`&&t.length&&(t=(i||r.parse)(t)),a[e]=t;break;case`port`:a[e]=t,n(t,a.protocol)?t&&(a.host=a.hostname+`:`+t):(a.host=a.hostname,a[e]=``);break;case`hostname`:a[e]=t,a.port&&(t+=`:`+a.port),a.host=t;break;case`host`:a[e]=t,s.test(t)?(t=t.split(`:`),a.port=t.pop(),a.hostname=t.join(`:`)):(a.hostname=t,a.port=``);break;case`protocol`:a.protocol=t.toLowerCase(),a.slashes=!i;break;case`pathname`:case`hash`:if(t){var o=e===`pathname`?`/`:`#`;a[e]=t.charAt(0)===o?t:o+t}else a[e]=t;break;case`username`:case`password`:a[e]=encodeURIComponent(t);break;case`auth`:var c=t.indexOf(`:`);~c?(a.username=t.slice(0,c),a.username=encodeURIComponent(decodeURIComponent(a.username)),a.password=t.slice(c+1),a.password=encodeURIComponent(decodeURIComponent(a.password))):a.username=encodeURIComponent(decodeURIComponent(t))}for(var l=0;l<d.length;l++){var u=d[l];u[4]&&(a[u[1]]=a[u[1]].toLowerCase())}return a.auth=a.password?a.username+`:`+a.password:a.username,a.origin=a.protocol!==`file:`&&m(a.protocol)&&a.host?a.protocol+`//`+a.host:`null`,a.href=a.toString(),a},toString:function(e){e&&typeof e==`function`||(e=r.stringify);var t,n=this,i=n.host,a=n.protocol;a&&a.charAt(a.length-1)!==`:`&&(a+=`:`);var o=a+(n.protocol&&n.slashes||m(n.protocol)?`//`:``);return n.username?(o+=n.username,n.password&&(o+=`:`+n.password),o+=`@`):n.password?(o+=`:`+n.password,o+=`@`):n.protocol!==`file:`&&m(n.protocol)&&!i&&n.pathname!==`/`&&(o+=`@`),(i[i.length-1]===`:`||s.test(n.hostname)&&!n.port)&&(i+=`:`),o+=i+n.pathname,(t=typeof n.query==`object`?e(n.query):n.query)&&(o+=t.charAt(0)===`?`?t:`?`+t),n.hash&&(o+=n.hash),o}},_.extractProtocol=h,_.location=p,_.trimLeft=u,_.qs=r,t.exports=_})),M=v(b()),N=S(),P=v(j()),F=window.location.href.match(/^(.*?\/calendar)(?=\/|$)/i)?.[1]??window.location.href.replace(/\/[^/]*$/,``),I=(e,t=!0)=>{e=(e??``).replace(/\/+/g,`/`).replace(/^\/(.*)/,`$1`).replace(/\/$/,``),e=e.length?`/${e}`:``;let n=(0,P.default)(`${F}${e}`);return t?n.href:n.pathname},L=M.createContext(null),R=({config:e,children:t})=>{let n=M.useMemo(()=>({...e,overlapThresholdString:`0${e.overlapThreshold||0}:00:00`}),[e]);return N.jsx(L.Provider,{value:n,children:t})},z=()=>{let e=M.useContext(L);if(!e)throw Error(`ConfigContext is not provided`);return e},se=({value:t,placeholder:n,autofocus:r,className:i,onChange:a,...o})=>{let s=M.useRef(null);return M.useEffect(()=>{r&&setTimeout(()=>{s.current?.focus()},10)},[r]),N.jsx(e,{...o,children:N.jsx(`input`,{ref:s,id:o.id,"aria-required":o.required||void 0,type:`text`,className:g(`text`,i),placeholder:n,value:t??``,onChange:e=>a?.(e.target.value)})})},ce=({options:t,value:n,onChange:r})=>{let i=M.useId(),a=M.useRef(null),o=M.useRef(null),s=M.useRef(r),c=JSON.stringify(t),l=t.find(e=>e.value===n);return M.useEffect(()=>{s.current=r},[r]),M.useEffect(()=>{let e=a.current;if(!e)return;let t=document.createElement(`div`);t.className=`menu calendar-quick-create-menu`,t.style.minWidth=`${e.getBoundingClientRect().width}px`,t.setAttribute(`aria-label`,C(`Calendar`)),o.current=t;let n=document.createElement(`ul`);t.append(n),JSON.parse(c).forEach(e=>{let t=document.createElement(`li`),r=document.createElement(`a`);r.dataset.calendarId=String(e.value);let i=document.createElement(`span`);i.className=`color-indicator`,i.style.backgroundColor=e.color||`var(--gray-400)`,i.setAttribute(`aria-hidden`,`true`),r.append(i,document.createTextNode(e.label)),t.append(r),n.append(t)}),e.after(t);let r=new Garnish.MenuBtn(e,{onOptionSelect:t=>{r.hideMenu(),s.current(Number(t.dataset.calendarId)),e.focus()}}),i=t=>{t.key===`Escape`&&r.showingMenu&&(t.preventDefault(),t.stopPropagation(),r.hideMenu(),e.focus())};return document.addEventListener(`keydown`,i,!0),()=>{document.removeEventListener(`keydown`,i,!0),r.hideMenu(),r.destroy(),t.remove(),o.current=null}},[c]),M.useEffect(()=>{o.current?.querySelectorAll(`[data-calendar-id]`).forEach(e=>{let t=Number(e.dataset.calendarId)===n;e.classList.toggle(`sel`,t),e.setAttribute(`aria-selected`,String(t))})},[n,c]),N.jsxs(e,{label:C(`Calendar`),id:i,required:!0,children:[N.jsx(V,{}),N.jsxs(H,{ref:a,id:i,type:`button`,className:`btn menubtn fullwidth`,"aria-required":`true`,children:[N.jsx(`span`,{className:`color-indicator`,style:{backgroundColor:l?.color||`var(--gray-400)`},"aria-hidden":`true`}),N.jsx(`span`,{className:`calendar-name`,children:l?.label})]})]})},B=y`
  display: inline-block;
  flex: 0 0 10px;
  width: 10px;
  height: 10px;
  margin: 0;
  border-radius: 50%;
  box-shadow: inset 0 0 1px rgba(0, 0, 0, 0.6);
`,V=x`
  .menu.calendar-quick-create-menu [data-calendar-id] {
    display: flex;
    align-items: center;
    gap: 5px;
  }
  .calendar-quick-create-menu .color-indicator { ${B} }
`,H=_.button`
  && {
    display: flex;
    align-items: center;
    justify-content: flex-start;
    gap: 7px;
    text-align: start;
  }

  .color-indicator {
    ${B}
  }

  .calendar-name {
    flex: 1;
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }
`,U=e=>Math.floor(e/86400)*86400,W=e=>Math.max(U(e.start),U(e.recurrence?.until??e.start))+(e.allDay?0:e.start-U(e.start)),G=e=>{let t=e.recurrence;if(!t||t.type===`NEVER`||!K(e))return;let n=t.type===`WEEKDAYS`,r=t.type===`WEEKDAYS`?`CUSTOM`:t.type,i={DAILY:o.DAILY,WEEKDAYS:o.WEEKLY,WEEKLY:o.WEEKLY,MONTHLY:o.MONTHLY,YEARLY:o.YEARLY}[t.type],a=t.endType===`ON_DATE`?W(e):void 0,c=t.endType===`AFTER`?t.count:void 0,l=new Date(e.start*1e3),d=new u({dtstart:l,freq:i,interval:1,...n&&{byweekday:[u.MO,u.TU,u.WE,u.TH,u.FR]},...t.type===`WEEKLY`&&{byweekday:[(l.getUTCDay()+6)%7]},...t.type===`MONTHLY`&&{bymonthday:l.getUTCDate()},...t.type===`YEARLY`&&{bymonth:l.getUTCMonth()+1,bymonthday:l.getUTCDate()},count:c,until:a===void 0?void 0:new Date(a*1e3)});return{repeatType:r,repeatEndType:t.endType,rrule:s(d.toString(),e.allDay),...a!==void 0&&{until:a}}},K=e=>!e.recurrence||e.recurrence.type===`NEVER`||e.recurrence.endType!==`AFTER`||Number.isSafeInteger(e.recurrence.count)&&(e.recurrence.count??0)>=1,q=e=>e?/(?:^|;)COUNT=\d+/i.test(e)?`AFTER`:/(?:^|;)UNTIL=/i.test(e)?`ON_DATE`:`NEVER`:`NEVER`,J=e=>{if(e.recurrence)return G(e)??{repeatType:`NEVER`,repeatEndType:`NEVER`};if(!e.repeatType||e.repeatType===`NEVER`)return{repeatType:`NEVER`,repeatEndType:`NEVER`};let t=q(e.rrule),n=t===`NEVER`?e.repeatEndType||`NEVER`:t;return{repeatType:e.repeatType,repeatEndType:n,rrule:e.rrule||``,...n===`ON_DATE`&&e.until!=null?{until:e.until}:{}}},Y=(e,t,n,r)=>({title:e.title||C(`New Event`),start:e.start,end:e.end,allDay:e.allDay,calendarId:t,siteId:n,...J(e),...r&&{details:r}}),le=({refetchEvents:e,onSuccess:t,getUrl:n=I})=>{let{hidePopover:r}=E(),{currentSiteId:i}=z(),[a,o]=M.useState(null),[s,c]=M.useState(null),l=M.useCallback(async(a,s,l,u)=>{o(u?`prepare`:`create`),c(null);try{let o=Y(a,s,i,l);u&&(o.title=a.title);let c=await D(n(u?`/api/events/prepare`:`/api/events`),{method:`POST`,headers:{"Content-Type":`application/json`},body:JSON.stringify(o)});if(!c.ok){let e=null;try{e=await c.json()}catch{}let t=e?.message||`Failed to create event`;throw Array.isArray(e?.errors)&&(t=e.errors.join(` `)),Error(t)}let d=await c.json();if(u){if(typeof d?.url!=`string`||!d.url)throw Error(C(`Couldn’t create event.`));return d.url}return T(),window.dispatchEvent(new Event(`calendar:schedule-history-reset`)),e?.(),t?.(d),r(),null}catch(e){return e instanceof Error?c(e.message):c(`Failed to create event`),null}finally{o(null)}},[r,t,e,i,n]);return{createEvent:(e,t,n)=>l(e,t,n,!1),prepareEvent:(e,t,n)=>l(e,t,n,!0),error:s,isFetching:a!==null,isOpeningEditor:a===`prepare`}},ue=_.div`
  width: 440px;
  max-width: calc(100vw - 32px);
  max-height: var(--calendar-popover-max-height, calc(100dvh - 32px));
  display: flex;
  flex-direction: column;
  box-sizing: border-box;

  label.required::after {
    font-size: 10px;
  }

  hr {
    margin: 15px 0;
  }
`,de=_.div`
  min-height: 0;
  overflow-y: auto;
  overscroll-behavior: contain;
  scrollbar-gutter: stable;
  padding: 15px;
`,et=_(O)`
  align-items: center;

  padding-bottom: 15px;

  .field {
    flex: 1;
  }

  input.text {
    width: 100%;
  }
`,tt=_.div`
  display: flex;
  flex-direction: column;
  gap: 12px;

  .field {
    margin-block: 0;
  }

  hr {
    margin: 3px 0;
  }

  textarea.text {
    resize: vertical;
    min-height: 72px;
  }
`,nt=_.div`
  display: flex;
  align-items: center;
  gap: 8px;
`,X=_.div`
  display: grid;
  gap: 12px;
  padding: 12px;
  border: 1px solid var(--border-hairline);
  border-radius: 5px;
  background: var(--gray-050);
`,rt=_.div`
  display: flex;
  align-items: flex-end;
  flex-wrap: wrap;
  gap: 10px;

  > .field { flex: 1 1 140px; min-width: 0; }
  input { width: 100%; }
`,Z=_.p`
  && { margin: 0; }
  font-size: 12px;
  line-height: 1.5;
  color: var(--light-text-color);
`,it=_.label`
  font-weight: 600;
  cursor: pointer;
`,at=_(O)`
  flex-shrink: 0;
  flex-wrap: wrap;
  align-items: center;
  border-top: 1px solid var(--border-hairline);
  padding: 12px 15px;

  @media (max-height: 600px) {
    padding-block: 10px;
  }
`,ot=_.div`
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: flex-end;
  gap: 6px;

  .btn + .btn {
    margin-inline-start: 0;
  }
`,st=_.button`
  margin-inline-end: auto;
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--link-color);
  cursor: pointer;

  &:hover:not(:disabled) {
    text-decoration: underline;
  }

  &:disabled {
    opacity: .5;
    cursor: default;
  }
`,ct=({draft:i,onChange:a,formats:o,weekStartDay:s,disabled:u})=>{let g=M.useId(),_=i.recurrence??{type:`NEVER`,endType:`NEVER`},v=d(i.start),y=o.date.short.icu??`P`,b=f(),x=G(i),S=x?c(l(x.rrule,i.start),y):null,w=[{value:`NEVER`,label:C(`Does not repeat`)},{value:`DAILY`,label:C(`Every Day`)},{value:`WEEKDAYS`,label:C(`Weekdays (Monday–Friday)`)},{value:`WEEKLY`,label:C(`Weekly on {weekday}`,{weekday:h(v,`EEEE`,{locale:b})})},{value:`MONTHLY`,label:C(`Monthly on day {day}`,{day:v.getDate()})},{value:`YEARLY`,label:C(`Yearly on {date}`,{date:new Intl.DateTimeFormat(m(),{month:`long`,day:`numeric`}).format(v)})}];return N.jsxs(X,{children:[N.jsx(e,{label:`Repeat`,id:`${g}-repeat`,children:N.jsx(`div`,{className:`select fullwidth`,children:N.jsx(`select`,{id:`${g}-repeat`,className:`fullwidth`,value:_.type,disabled:u,onChange:e=>a({...i,recurrence:{..._,type:e.target.value}}),children:w.map(({value:e,label:t})=>N.jsx(`option`,{value:e,children:t},e))})})}),_.type!==`NEVER`&&N.jsxs(N.Fragment,{children:[N.jsxs(rt,{children:[N.jsx(e,{label:`Repeat ends`,id:`${g}-ends`,children:N.jsx(`div`,{className:`select fullwidth`,children:N.jsxs(`select`,{id:`${g}-ends`,className:`fullwidth`,value:_.endType,disabled:u,onChange:e=>a({...i,recurrence:{..._,endType:e.target.value,count:_.count??10,until:_.until??p(t(v,1))}}),children:[N.jsx(`option`,{value:`NEVER`,children:C(`Never`)}),N.jsx(`option`,{value:`AFTER`,children:C(`After`)}),N.jsx(`option`,{value:`ON_DATE`,children:C(`On date`)})]})})}),_.endType===`AFTER`&&N.jsx(e,{label:`Occurrences`,id:`${g}-count`,required:!0,children:N.jsx(`input`,{id:`${g}-count`,className:`text fullwidth`,type:`number`,min:1,step:1,required:!0,disabled:u,value:_.count??``,onChange:e=>a({...i,recurrence:{..._,count:e.target.value===``?void 0:e.target.valueAsNumber}})})}),_.endType===`ON_DATE`&&N.jsx(r,{portal:!0,id:`${g}-until`,label:C(`Last date`),value:W(i),required:!0,datePickerProps:{disabled:u,showIcon:!0,icon:N.jsx(n,{}),toggleCalendarOnIconClick:!0,dateFormat:y,minDate:v,showMonthDropdown:!0,showYearDropdown:!0,dropdownMode:`select`,calendarStartDay:s},onChange:e=>{e!==null&&a({...i,recurrence:{..._,until:e}})}})]}),S&&N.jsx(Z,{role:`status`,"aria-live":`polite`,children:S})]})]})},lt=e=>Craft.getCpUrl(`calendar${e}`),Q=({draft:t,onChange:o,refetchEvents:s,onConfirm:c,onCancel:l,variant:u=`popover`,showMoreDetails:f=!0})=>{let{currentSiteId:p,showOverlapWarnings:m,calendars:h,calendarColors:_,calendarAllowRepeating:v,quickCreateFields:y,quickCreateRequiredFields:b,formats:x,weekStartDay:S,eventDuration:w,timeInterval:T}=z(),E=M.useId(),D=M.useMemo(()=>Object.entries(h).map(([e,t])=>({value:Number(e),label:t,color:_?.[Number(e)]})),[h,_]),O=t.calendarId&&D.some(e=>e.value===t.calendarId)?t.calendarId:D[0]?.value??0,[k,A]=M.useState(O),[j,P]=M.useState(()=>{if(!t.calendarId)return{};let e=y?.[t.calendarId];if(!e)return{};let n={};return e.location&&t.location&&(n[e.location]=t.location),e.description&&t.description&&(n[e.description]=t.description),Object.keys(n).length?{[t.calendarId]:n}:{}}),F=v?.[k]??!1,I=F||!t.recurrence&&!t.rrule?t:{...t,recurrence:void 0,repeatType:`NEVER`,repeatEndType:`NEVER`,rrule:void 0,until:void 0},L=K(I),R=J(I),B=y?.[k],V=B?.location,H=B?.description,U=b?.[k],W=j[k]??{},G=M.useMemo(()=>!F||t.recurrence||!t.rrule||t.repeatType===`NEVER`?null:a(t.rrule),[F,t.recurrence,t.repeatType,t.rrule]),q=V||H?{...V&&{location:W[V]??``},...H&&{description:W[H]??``}}:void 0,Y=(e,t)=>{P(n=>({...n,[k]:{...n[k],[e]:t}}))},{createEvent:X,prepareEvent:rt,error:Z,isFetching:Q,isOpeningEditor:$}=le({refetchEvents:s,onSuccess:c,getUrl:u===`widget`?lt:void 0}),ut=M.useMemo(()=>t.allDay?x.date.short.icu:x.datetime.short.icu,[x,t.allDay]),dt=M.useMemo(()=>ne(t),[t]);return oe(`keydown`,e=>{u===`popover`&&e.key===`Escape`&&!Q&&l()}),N.jsxs(ue,{"data-quick-create-variant":u,children:[N.jsxs(de,{children:[N.jsx(et,{children:N.jsx(se,{label:C(`Title`),id:`${E}-title`,required:!0,autofocus:u===`popover`,value:t.title,placeholder:C(`Event Title`),onChange:e=>o(ae(t,e))})}),N.jsxs(tt,{children:[N.jsx(ce,{value:k,options:D,onChange:e=>{A(e),!v?.[e]&&(t.recurrence||t.rrule)&&o({...t,recurrence:void 0,repeatType:`NEVER`,repeatEndType:`NEVER`,rrule:void 0,until:void 0})}}),N.jsx(`hr`,{}),N.jsxs(nt,{children:[N.jsx(i,{enabled:t.allDay,onClick:e=>o(ie(t,e,{eventDuration:w}))}),N.jsx(it,{onClick:()=>o(ie(t,!t.allDay,{eventDuration:w})),children:C(`All Day`)})]}),N.jsx(r,{portal:!0,id:`${E}-start`,required:!0,label:C(`Starts`),value:t.start,datePickerProps:{showIcon:!0,icon:N.jsx(n,{}),toggleCalendarOnIconClick:!0,dateFormat:ut,timeFormat:x.time.short.icu,showTimeSelect:!t.allDay,showMonthDropdown:!0,showYearDropdown:!0,dropdownMode:`select`,calendarStartDay:S,timeIntervals:T},onChange:e=>{e!==null&&o(re(t,e,{eventDuration:w}))}}),N.jsx(r,{portal:!0,id:`${E}-end`,required:!0,label:C(`Ends`),value:dt,datePickerProps:{showIcon:!0,icon:N.jsx(n,{}),toggleCalendarOnIconClick:!0,minDate:d(t.start),dateFormat:ut,timeFormat:x.time.short.icu,showTimeSelect:!t.allDay,showMonthDropdown:!0,showYearDropdown:!0,dropdownMode:`select`,calendarStartDay:S,timeIntervals:T,filterTime:e=>{if(!t.start)return!0;let n=d(t.start),r=new Date(e);return n.getTime()<r.getTime()}},onChange:e=>{e!==null&&o(te(t,e,{eventDuration:w}))}}),G&&N.jsxs(`p`,{children:[N.jsxs(`b`,{children:[C(`Repeats`),`:`]}),` `,G]}),F&&!G&&N.jsx(ct,{draft:t,onChange:o,formats:x,weekStartDay:S,disabled:Q}),N.jsx(ee,{formats:x,enabled:m&&!!k&&L,schedule:{start:t.start,end:t.allDay?t.end-1:t.end,allDay:t.allDay,calendarId:k,siteId:p,...R}}),(V||H)&&N.jsx(`hr`,{}),V&&N.jsx(e,{label:C(`Location`),id:`${E}-location`,required:U?.location,children:N.jsx(`input`,{id:`${E}-location`,type:`text`,className:`text fullwidth`,disabled:Q,"aria-required":U?.location||void 0,value:W[V]??``,onChange:e=>Y(V,e.target.value)})}),H&&N.jsx(e,{label:C(`Description`),id:`${E}-description`,required:U?.description,children:N.jsx(`textarea`,{id:`${E}-description`,className:`text fullwidth`,rows:3,disabled:Q,"aria-required":U?.description||void 0,value:W[H]??``,onChange:e=>Y(H,e.target.value)})})]}),Z&&N.jsx(`p`,{className:`error`,role:`alert`,children:Z})]}),N.jsxs(at,{$justifyContent:`flex-end`,$gap:8,children:[f&&N.jsx(st,{type:`button`,disabled:!k||Q||!L,onClick:async()=>{let e=await rt(I,k,q);e&&(window.location.href=e)},children:C($?`Processing...`:`More details…`)}),N.jsxs(ot,{children:[u===`popover`&&N.jsx(`button`,{type:`button`,className:g(`btn`,Q&&`disabled`),disabled:Q,onClick:l,children:C(`Cancel`)}),N.jsx(`button`,{type:`button`,className:g(`btn submit`,Q&&`disabled`),disabled:!t.title.trim()||!k||Q||!L,onClick:()=>X(I,k,q),children:C(Q&&!$?`Creating Event...`:`Create Event`)})]})]})]})},$=Q;export{de as a,R as c,at as i,z as l,Q as n,et as o,nt as r,X as s,$ as t,I as u};