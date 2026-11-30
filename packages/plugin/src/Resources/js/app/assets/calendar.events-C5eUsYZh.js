import{a as e,d as t,l as n,s as r,t as i}from"./translations-CL8ZheTP.js";import{t as a}from"./http-Nq9xtrrw.js";import{F as o,L as s,R as c,m as l,n as u,x as d}from"./clsx-cTcqfvCk.js";var f=(e,t)=>{let n=c(e.start),r=c(e.end),a={locale:d()},o=t?.date.short.icu??`P`,s=t?.time?.short.icu??`p`,f=u(n,o,a),p=u(r,o,a),m=l(n,r);if(e.allDay)return`${m?f:`${f} - ${p}`} (${i(`all day`)})`;let h=u(n,s,a),g=u(r,s,a);return`${f} ${h} - ${m?g:`${p} ${g}`}`},p=t(n()),m=r(),h=`var(--fg-warning, #966000)`,g=e.div`
  display: grid;
  gap: 6px;
  border: 1px solid var(--border-warning, #d69e2e);
  border-radius: 5px;
  background: var(--bg-warning, #fff8e6);
  color: var(--text-color, #33404d);
  padding: 8px 10px;
  font-size: 12px;
  line-height: 1.5;
  margin-block: 10px;
  overflow-wrap: anywhere;

  .overlap-summary {
    display: grid;
    gap: 2px;
  }

  && .overlap-heading {
    display: flex;
    align-items: center;
    gap: 6px;
    margin: 0;
    color: ${h};
    line-height: 1.4;
  }

  .overlap-heading .calendar-overlap-flag {
    flex: 0 0 auto;
    margin: 0;
  }

  && p { margin: 0; text-align: start; }
  && ul {
    display: grid;
    gap: 6px;
    margin: 0;
    padding: 0;
    list-style: none;
  }
  && li {
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    gap: 2px 8px;
    margin: 0;
  }
  .overlap-event-title {
    flex: 1 1 80px;
    min-width: 0;
  }
  li small {
    margin-inline-start: auto;
    max-width: 100%;
    text-align: end;
    font-variant-numeric: tabular-nums;
  }
  a { color: var(--link-color); text-decoration: underline; }
  small {
    display: block;
    color: var(--light-text-color, #596673);
    font-size: 11px;
    line-height: 1.4;
  }
`,_=e.div`
  display: grid;
  gap: 8px;

  ${g} { margin: 0; }

  && > p {
    margin: 0;
    font-size: 12px;
    line-height: 1.5;
    text-align: start;
  }

  && > .overlap-clear {
    display: flex;
    align-items: center;
    gap: 5px;
    color: var(--fg-success, #06756c);

    svg {
      display: block;
      flex-shrink: 0;
    }
  }
`,v=e.span`
  display: inline-flex;
  align-items: center;
  vertical-align: -0.1em;
  line-height: 1;
  margin-inline-end: 4px;
  color: ${h};

  svg { display: block; }
`,y=({count:e})=>e?(0,m.jsx)(v,{role:`img`,className:`calendar-overlap-flag`,title:i(`Scheduling conflict`),"aria-label":i(`Scheduling conflict`),children:(0,m.jsx)(`svg`,{width:`11`,height:`11`,viewBox:`0 0 16 16`,fill:`currentColor`,"aria-hidden":`true`,children:(0,m.jsx)(`path`,{d:`M8 1a1 1 0 0 1 .87.5l7 12A1 1 0 0 1 15 15H1a1 1 0 0 1-.87-1.5l7-12A1 1 0 0 1 8 1Zm0 3.5a.75.75 0 0 0-.75.75v4a.75.75 0 0 0 1.5 0v-4A.75.75 0 0 0 8 4.5ZM8 11a1 1 0 1 0 0 2 1 1 0 0 0 0-2Z`})})}):null,b=({result:e,formats:t,isEditing:n=!1})=>{if(!e?.count)return null;let r=e.events.slice(0,3),a=e.count-r.length;return(0,m.jsxs)(g,{role:`status`,"aria-live":`polite`,children:[(0,m.jsxs)(`div`,{className:`overlap-summary`,children:[(0,m.jsxs)(`strong`,{className:`overlap-heading`,children:[(0,m.jsx)(y,{count:e.count}),(0,m.jsx)(`span`,{children:i(`Scheduling conflict`)})]}),(0,m.jsx)(`p`,{children:i(n?`Overlaps with other events in this calendar. You can still save.`:`Overlaps with other events in this calendar.`)})]}),(0,m.jsx)(`ul`,{children:r.map(e=>(0,m.jsxs)(`li`,{children:[e.url?(0,m.jsx)(`a`,{className:`overlap-event-title`,href:e.url,target:`_blank`,rel:`noopener noreferrer`,children:e.title}):(0,m.jsx)(`span`,{className:`overlap-event-title`,children:e.title}),(0,m.jsx)(`small`,{children:f({...e,end:e.allDay?e.end-1:e.end},t)})]},e.id))}),a>0&&(0,m.jsx)(`small`,{children:i(`And {count} more`,{count:a})})]})},x=({enabled:e,formats:t,schedule:n,resolveEventId:r,refreshKey:o=0})=>{let[s,c]=(0,p.useState)(null),[l,u]=(0,p.useState)(`loading`),d=JSON.stringify(n);if((0,p.useEffect)(()=>{if(c(null),!e)return;u(`loading`);let t=new AbortController,n=setTimeout(async()=>{try{let e=JSON.parse(d);r&&(e.eventId=r());let n=await a(Craft.getCpUrl(`calendar/api/events/overlaps`),{method:`POST`,headers:{"Content-Type":`application/json`,Accept:`application/json`},body:JSON.stringify(e),signal:t.signal});if(!n.ok)throw Error();let i=await n.json();t.signal.aborted||(c(i),u(`done`))}catch{t.signal.aborted||u(`error`)}},400);return()=>{clearTimeout(n),t.abort()}},[e,d,r,o]),!e)return null;let f=l===`done`&&s?.count===0,h=l===`loading`?i(`Checking for overlaps…`):l===`error`?i(`Couldn’t check for overlaps. You can still save.`):f?i(`No conflicts found`):null;return(0,m.jsxs)(_,{children:[(0,m.jsx)(b,{result:s,formats:t,isEditing:!0}),h&&(0,m.jsxs)(`p`,{className:f?`overlap-clear`:`light`,role:`status`,"aria-live":`polite`,children:[f&&(0,m.jsx)(`svg`,{width:`12`,height:`12`,viewBox:`0 0 16 16`,fill:`none`,"aria-hidden":`true`,children:(0,m.jsx)(`path`,{d:`m3 8 3 3 7-7`,stroke:`currentColor`,strokeWidth:`2`,strokeLinecap:`round`,strokeLinejoin:`round`})}),(0,m.jsx)(`span`,{children:h})]})]})},S={success:e=>{Craft.cp.displaySuccess(e)},notice:e=>{Craft.cp.displayNotice(e)},error:e=>{Craft.cp.displayError(e)}},C=new Map,w=new Map,T=e=>{if(e===void 0||e===`*`)return;let t=Array.isArray(e)?e.join(`,`):e;return t===``?void 0:t},E=(e,t,n,r,i=``)=>JSON.stringify([e,t,n,r,i]),D=(e,t,n,r,i=``)=>{let s=o(e),c=o(t),l=T(r),u=i.trim(),d=E(s,c,n,l,u),f=C.get(d);if(f)return Promise.resolve(f);let p=w.get(d);if(p)return p;let m=new URL(Craft.getCpUrl(`calendar/api/events`),window.location.origin);m.searchParams.set(`start`,s),m.searchParams.set(`end`,c),n!==void 0&&m.searchParams.set(`siteId`,String(n)),l!==void 0&&m.searchParams.set(`calendars`,l),u&&m.searchParams.set(`criteria[search]`,u);let h=a(m).then(async e=>{if(!e.ok)throw Error(`Network response was not ok`);let t=await e.json();return C.set(d,t),t}).finally(()=>{w.delete(d)});return w.set(d,h),h},O=e=>Number.parseInt(e.split(`-`,1)[0]||e,10),k=(e,t)=>e?t?o(e):s(e):null,A=(e,t)=>!e||!t?null:Math.round((e.getTime()-t.getTime())/1e3),j=class extends Error{},M=async(e,t)=>{let n=await a(Craft.getCpUrl(`calendar/api/events/${e}`),{method:`POST`,headers:{Accept:`application/json`,"Content-Type":`application/json`},body:JSON.stringify(t)}),r=await n.json().catch(()=>null);if(!n.ok||!r||r.success===!1)throw new j(typeof r?.message==`string`?r.message:``);return r},N=(e,t)=>{S.error(e instanceof j&&e.message?e.message:t)},P=async(e,{event:t,siteId:n,refetchEvents:r,revert:i,onHistoryEntry:a},o,s)=>{try{let r=await M(e,{eventId:O(String(t.id)),siteId:n,...a?{recordHistory:!0}:{},...o});a&&typeof r.historyToken==`string`&&a(r.historyToken)}catch(e){return i?.(),N(e,s),!1}return W(),a||window.dispatchEvent(new Event(`calendar:schedule-history-reset`)),r(),!0},F=e=>{let t=/^\d+-(\d{8})(\d{6})$/.exec(e);if(!t)return null;let[,n,r]=t,i=Number.parseInt(n.slice(0,4),10),a=Number.parseInt(n.slice(4,6),10)-1,o=Number.parseInt(n.slice(6,8),10),s=Number.parseInt(r.slice(0,2),10),c=Number.parseInt(r.slice(2,4),10),l=Number.parseInt(r.slice(4,6),10);return k(new Date(Date.UTC(i,a,o,s,c,l)),!1)},I=e=>{let{event:t,recurrenceId:n,scope:r=`series`}=e;return P(`move`,e,{scope:r,recurrenceId:n,start:k(t.start,t.allDay),end:k(t.end,t.allDay),allDay:t.allDay},i(`Couldn’t save event.`))},L=e=>{let{event:t,oldEvent:n,recurrenceId:r,scope:a=`series`}=e;return P(`resize`,e,{scope:a,recurrenceId:r,start:k(t.start,t.allDay),end:k(t.end,t.allDay),oldStart:k(n.start,n.allDay),oldEnd:k(n.end,n.allDay),startDeltaSeconds:A(t.start,n.start),endDeltaSeconds:A(t.end,n.end),allDay:t.allDay},i(`Couldn’t save event.`))},R=e=>{let{recurrenceId:t,scope:n=`series`}=e;return P(`delete`,e,{scope:n,recurrenceId:t},i(`Couldn’t delete event.`))},z=e=>{let{recurrenceId:t,cancelled:n}=e;return P(`cancel`,e,{recurrenceId:t,cancelled:n},i(`Couldn’t save the occurrence.`))},B=async({event:e,recurrenceId:t,siteId:n})=>{try{let r=await M(`edit-following`,{eventId:O(String(e.id)),recurrenceId:t,siteId:n});if(typeof r.url!=`string`)throw new j(``);return r.url}catch(e){return N(e,i(`Couldn’t open the occurrences for editing.`)),null}},V=async(e,t)=>{try{return await M(`history`,{token:e,direction:t}),W(),!0}catch(e){return N(e,i(`Couldn’t restore the event change.`)),!1}},H=async(e,t)=>{try{let n=await M(`duplicate`,{eventId:O(String(e.id)),siteId:t});if(typeof n.url!=`string`)throw new j(``);return W(),n.url}catch(e){return N(e,i(`Couldn’t duplicate event.`)),null}},U=({eventId:e,recurrenceId:t,siteId:n,onSave:r})=>{let i={eventId:e,recurrenceId:t};n!==void 0&&(i.siteId=n),new Craft.CpScreenSlideout(`calendar/occurrences/edit`,{params:i}).on(`submit`,()=>{W(),window.dispatchEvent(new Event(`calendar:schedule-history-reset`)),r()})},W=()=>{C.clear(),w.clear()},G=(e,t,n,r=``)=>(i,a,o)=>{let s=i.start,c=i.end;return D(s,c,t,n,r).then(t=>{let n;return n=e.size?t.filter(t=>!e.has(t.calendar)):t,a(n),n}).catch(e=>(o(e),[]))};export{B as a,I as c,L as d,z as f,f as g,b as h,H as i,U as l,y as m,G as n,O as o,x as p,R as r,F as s,W as t,V as u};