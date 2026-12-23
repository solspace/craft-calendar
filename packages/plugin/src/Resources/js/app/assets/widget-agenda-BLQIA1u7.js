import{n as e,r as t}from"./http-CG5Mu1NH.js";import{a as n,c as r,i,r as a,s as o,t as s}from"./calendar.event-content-vNoXTFXq.js";import{n as c,o as l,t as u}from"./calendar.day-preview-d7gXr86n.js";import{n as d}from"./calendar.events-CEKnM6VZ.js";import{i as f,n as p,r as m}from"./calendar.now-indicator-DnPQni2Q.js";import{x as h}from"./date-picker.theme-DUH7dQAJ.js";import{a as g,d as _,l as v,s as y,t as b}from"./translations-Cke5ZUlz.js";import{a as x,i as S}from"./mixins-CJ2hO1zL.js";import{a as C,i as w,n as T,o as E,r as D,s as O,t as k}from"./loader-DXjQpocR.js";var A=_(v()),j=g(l)`
  ${O}

  .calendar-widget-grid {
    overflow: visible;
  }

  &[data-view="week"] .calendar-widget-grid {
    overflow-x: auto;
    overflow-y: hidden;
    overscroll-behavior: contain;
    scrollbar-width: thin;
  }
  &[data-view="week"] .fc { min-width: 560px; }
  .calendar-widget-agenda-range {
    margin-bottom: 12px;
    .calendar-agenda-range { display: flex; align-items: center; gap: 8px; font-size: 12px; }
    .select { flex: 0 1 160px; margin: 0; }
    select { width: 100%; min-height: 28px; font-size: 12px; }
    label { color: var(--gray-600); }
  }
  && .fc-col-header-cell-cushion {
    padding: 6px 2px;
    min-height: 0;
    color: var(--gray-600);
    font-size: 11px;
    line-height: 20px;
    text-align: center;
  }
  && .fc-daygrid-day-number { width: 24px; height: 24px; font-size: 12px; }
  .fc-daygrid-day-top { padding: 3px; }
  .fc-daygrid-day-events { margin-bottom: 8px; }
  .fc-daygrid-event .fc-event-title { font-size: 11px; }
  .fc-more-link {
    display: inline-flex; align-items: center; justify-content: center;
    min-height: 18px; padding: 0 4px; border-radius: 3px;
    color: var(--gray-600); font-size: 10px; line-height: 18px; text-decoration: none;
    &:hover, &:focus-visible { background: var(--gray-150); color: var(--link-color); }
  }
  .fc-timegrid-slot-label-cushion { font-size: 11px; }
  && .fc-timegrid-axis-cushion { padding: 2px 4px; font-size: 11px; line-height: 16px; }
  && .fc-timegrid .fc-daygrid-day-frame { min-height: 24px; }
  && .fc-timegrid .fc-daygrid-day-events { min-height: 20px; margin: 2px 0; }
  .fc-timegrid-event .fc-event-title { font-size: 11px; }
  .fc-list-day-cushion { font-size: 12px; }
  && .fc-list-event td { padding: 10px; }
  && .fc-list-event-time { min-width: 0; width: 76px; padding-inline-end: 16px; white-space: normal; font-size: 11px; }
  .calendar-agenda-title { flex-basis: 100px; font-size: 12px; }
  .calendar-agenda-calendar { margin-inline-start: 0; }
  .calendar-agenda-description { display: none; }
  .calendar-agenda-meta { font-size: 11px; }
  && .calendar-now-agenda-row td { padding: 8px 10px; }
  && .fc-list-empty { min-height: 120px; font-size: 12px; }

  @container (max-width: 720px) {
    .fc-daygrid-dot-event .fc-event-time { display: none; }
  }
  @container (max-width: 360px) {
    && .fc-daygrid-day-number { width: 22px; height: 22px; font-size: 11px; }
    .fc-daygrid-day-top { padding: 1px; }
    .fc-daygrid-day-events { margin-bottom: 4px; }
    .fc-more-link { line-height: 12px; }
    .fc-daygrid-event .fc-event-time,
    .fc-daygrid-event .fc-event-title-container { display: none; }
    && .fc-daygrid-dot-event .fc-event-main-frame-inline { justify-content: center; height: 10px; }
    && .fc-daygrid-dot-event .fc-color-icon { width: 6px; height: 6px; border-radius: 50%; }
    .fc-daygrid-block-event { min-height: 8px; }
    .calendar-agenda-calendar { max-width: 100%; }
  }
  @container (min-width: 480px) {
    && .fc-list-event-time { width: 110px; white-space: nowrap; }
  }
`,M=y(),N=new Set,P={day:`timeGridDay`,week:`timeGridWeek`,month:`dayGridMonth`,agenda:`listMonth`},F={day:`Day`,week:`Week`,month:`Month`,agenda:`Agenda`},I=({config:t})=>M.jsx(e,{children:M.jsx(L,{config:t})}),L=({config:e})=>{let l=A.useRef(null),g=A.useRef(null),_=m(),v=A.useMemo(()=>{let t=Object.keys(P),n=t.filter(t=>!e.enabledViews||e.enabledViews.includes(t));return n.length?n:t},[e.enabledViews]),[y,O]=A.useState(e.view&&v.includes(e.view)?e.view:v.includes(`month`)?`month`:v[0]),[k,I]=A.useState(_),[L,R]=A.useState(``),[z,B]=A.useState(!1),[V,H]=A.useState(!1),[U,W]=A.useState(`month`),G=A.useRef(U),K=A.useCallback(()=>l.current?.getApi(),[]),{showPopover:q,hidePopover:J}=t(),Y=A.useRef(new WeakMap);A.useEffect(()=>{G.current!==U&&(G.current=U,y===`agenda`&&K()?.refetchEvents())},[U,K,y]),C(g,l);let X=A.useCallback(()=>{let e=g.current?.querySelector(`.calendar-now-agenda-row`),t=e?.closest(`.fc-scroller`);e&&t&&(t.scrollTop+=e.getBoundingClientRect().top-t.getBoundingClientRect().top-48)},[]);A.useEffect(()=>{if(y!==`agenda`||z)return;let e=()=>{g.current?.querySelector(`.calendar-now-agenda-row`)&&(X(),t.disconnect())},t=new MutationObserver(e);g.current&&t.observe(g.current,{childList:!0,subtree:!0});let n=requestAnimationFrame(e);return()=>{cancelAnimationFrame(n),t.disconnect()}},[y,z,X]);let Z=A.useMemo(()=>d(N,e.currentSiteId,e.calendars),[e.currentSiteId,e.calendars]),Q=`${b(`Now`)} · ${new Intl.DateTimeFormat(e.language,{...e.formats.time.short.js,timeZone:`UTC`}).format(_)}`;return f(g,K,_,Q,new Intl.DateTimeFormat(e.language,{weekday:`long`,month:`long`,day:`numeric`,timeZone:`UTC`}).format(_),!0),M.jsxs(j,{ref:g,"data-view":y,"aria-busy":z,children:[M.jsxs(`div`,{className:`calendar-widget-heading`,children:[M.jsx(`h3`,{"aria-live":`polite`,children:L}),M.jsxs(`div`,{className:`calendar-widget-nav`,children:[M.jsx(`button`,{type:`button`,"aria-label":b(`Previous`),onClick:()=>K()?.prev(),children:M.jsx(T,{})}),M.jsx(`button`,{type:`button`,onClick:()=>{K()?.today(),requestAnimationFrame(X)},children:b(`Today`)}),M.jsx(`button`,{type:`button`,"aria-label":b(`Next`),onClick:()=>K()?.next(),children:M.jsx(T,{next:!0})})]})]}),v.length>1&&M.jsx(`fieldset`,{className:`calendar-widget-view-switcher`,"aria-label":b(`Calendar View`),children:v.map(e=>M.jsx(`button`,{type:`button`,"aria-pressed":y===e,onClick:()=>{O(e),K()?.changeView(P[e])},children:b(F[e])},e))}),y===`agenda`&&M.jsx(`div`,{className:`calendar-widget-agenda-range`,children:M.jsx(i,{range:U,onChange:W,disabled:z})}),M.jsx(`div`,{className:`calendar-widget-grid`,children:M.jsx(S,{...h(),ref:l,plugins:[x,o,r],views:{listMonth:n(U)},initialView:P[y],initialDate:e.currentDay,locale:e.language,timeZone:`UTC`,now:_,nowIndicator:!0,firstDay:e.weekStartDay,nextDayThreshold:`0${e.overlapThreshold||0}:00:00`,fixedWeekCount:!1,dayMaxEvents:2,moreLinkContent:({num:e})=>`+${e}`,moreLinkDidMount:({el:t})=>{let n=n=>{if(n instanceof KeyboardEvent&&n.key!==`Enter`&&n.key!==` `)return;n.preventDefault(),n.stopImmediatePropagation();let r=t.closest(`[data-date]`)?.dataset.date;if(!r)return;let i=new Date(`${r}T00:00:00Z`),a=c(w(K()?.getEvents()??[],i));q(M.jsx(u,{compact:!0,closable:!0,date:i,events:a,anchor:t,language:e.language,formats:e.formats,onEventSelect:()=>{}}),t,{position:[`bottom`,`top`,`right`,`left`]})};t.setAttribute(`aria-haspopup`,`dialog`),t.removeAttribute(`aria-expanded`),t.addEventListener(`click`,n,!0),t.addEventListener(`keydown`,n,!0),Y.current.set(t,()=>{t.removeEventListener(`click`,n,!0),t.removeEventListener(`keydown`,n,!0)})},moreLinkWillUnmount:({el:e})=>Y.current.get(e)?.(),height:y===`month`?`auto`:400,events:Z,eventClassNames:s,eventContent:a,eventDidMount:e=>{p(e),e.el.title=e.event.title,e.el.setAttribute(`aria-label`,e.event.title)},eventTimeFormat:e.formats.time.short.js,displayEventEnd:y===`agenda`,headerToolbar:!1,navLinks:v.includes(`day`),navLinkDayClick:e=>{O(`day`),K()?.changeView(`timeGridDay`,e)},dayHeaderFormat:{weekday:`short`,day:y===`week`?`numeric`:void 0},listDayFormat:{weekday:`long`,month:`short`,day:`numeric`},listDaySideFormat:!1,noEventsContent:b(V?`Couldn’t load events. Use Refresh to try again.`:z?`Loading events…`:`No events in this date range.`),loading:e=>{e&&(H(!1),J()),B(e)},eventSourceFailure:()=>H(!0),datesSet:({view:e})=>{J(),R(e.title),I(e.calendar.getDate())},editable:!1,selectable:!1})}),V&&M.jsx(`p`,{className:`calendar-widget-status`,role:`alert`,children:b(`Couldn’t load events. Use Refresh to try again.`)}),M.jsx(D,{href:E(k,y,e.siteHandle),loading:z,refresh:()=>K()?.refetchEvents()})]})};k(`agenda`,I);