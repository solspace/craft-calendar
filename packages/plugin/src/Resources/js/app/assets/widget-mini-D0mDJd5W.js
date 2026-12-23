import{a as e,i as t,n,o as r,r as i,s as a,t as o}from"./loader-DXjQpocR.js";import{n as s,r as c}from"./http-CG5Mu1NH.js";import{i as l,n as u,t as d}from"./calendar.day-preview-D4mM4YWu.js";import{n as f}from"./calendar.events-CEKnM6VZ.js";import{r as p}from"./calendar.now-indicator-DnPQni2Q.js";import{x as m}from"./date-picker.theme-DUH7dQAJ.js";import{a as h,d as g,l as _,s as v,t as y}from"./translations-Cke5ZUlz.js";import{a as b,i as x}from"./mixins-BAYgvkMp.js";var S=g(_()),C=h(l)`
  ${a}

  && .fc-scrollgrid, && .fc-theme-standard td, && .fc-theme-standard th { border: 0; }
  .fc-view, .fc-scrollgrid { background: transparent; }
  .fc-col-header-cell { background: transparent; }
  && .fc-col-header-cell-cushion {
    padding: 0 0 8px;
    color: var(--gray-500);
    font-size: 11px;
    font-weight: 600;
    text-align: center;
  }
  .fc-daygrid-day-frame { min-height: 40px; }
  .fc-daygrid-day-top { display: flex; justify-content: center; padding: 0; }
  && .fc-daygrid-day { background: transparent; }
  && .fc-daygrid-day-number {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 36px;
    padding: 0;
    border-radius: 6px;
    color: var(--gray-600);
    font-size: 13px;
    line-height: 1;
    &:hover { background: var(--gray-100); }
    &:focus-visible { outline: 2px solid var(--link-color); outline-offset: 1px; }
  }
  && .fc-day-today .fc-daygrid-day-number {
    background: var(--primary-button-bg);
    color: white;
    .calendar-mini-dots i { background: currentColor !important; }
  }
  .calendar-mini-date { display: grid; justify-items: center; gap: 5px; }
  .calendar-mini-dots {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 3px;
    height: 4px;
    i { width: 4px; height: 4px; border-radius: 50%; }
  }
  .fc-daygrid-day-events, .fc-daygrid-day-bg { display: none; }
`,w=v(),T=new Set,E=({config:e})=>w.jsx(s,{children:w.jsx(D,{config:e})}),D=({config:a})=>{let o=S.useRef(null),s=S.useRef(null),l=p(),[h,g]=S.useState(l),[_,v]=S.useState(``),[E,D]=S.useState([]),[O,k]=S.useState(!1),[A,j]=S.useState(!1),{showPopover:M,hidePopover:N}=c(),P=S.useCallback(e=>{if(O||A)return;let n=e.closest(`[data-date]`)?.dataset.date;if(!n)return;let r=new Date(`${n}T00:00:00Z`),i=t(E,r);M(w.jsx(d,{compact:!0,date:r,anchor:e,language:a.language,formats:a.formats,events:u(i),onEventSelect:e=>{let t=i.find(t=>t.id===e);t?.url&&(window.location.href=t.url)}}),e,{position:[`bottom`,`top`,`right`,`left`],closeDelayMs:300})},[O,A,E,a.language,a.formats,M]);S.useEffect(()=>{let e=s.current;if(!e)return;let t;N();let n=e=>e.target instanceof HTMLElement?e.target.closest(`.fc-daygrid-day-number[href]`):null,r=e=>{let r=n(e);!r||e.relatedTarget instanceof Node&&r.contains(e.relatedTarget)||(clearTimeout(t),t=setTimeout(()=>P(r),300))},i=e=>{let r=n(e);r&&!(e.relatedTarget instanceof Node&&r.contains(e.relatedTarget))&&clearTimeout(t)},a=e=>{let r=n(e);r&&(clearTimeout(t),P(r))},o=e=>{e.relatedTarget instanceof HTMLElement&&e.relatedTarget.closest(`[data-calendar-year-preview]`)||N()},c=e=>{if(e.key!==`ArrowDown`||!n(e))return;let t=document.querySelector(`[data-calendar-year-preview] :is(a[href], button)`);t&&(e.preventDefault(),t.focus())};return e.addEventListener(`mouseover`,r),e.addEventListener(`mouseout`,i),e.addEventListener(`focusin`,a),e.addEventListener(`focusout`,o),e.addEventListener(`keydown`,c),()=>{clearTimeout(t),N(),e.removeEventListener(`mouseover`,r),e.removeEventListener(`mouseout`,i),e.removeEventListener(`focusin`,a),e.removeEventListener(`focusout`,o),e.removeEventListener(`keydown`,c)}},[N,P]),e(s,o);let F=S.useCallback(e=>D(e),[]),I=S.useMemo(()=>f(T,a.currentSiteId,a.calendars),[a.currentSiteId,a.calendars]);return w.jsxs(C,{ref:s,"aria-busy":O,children:[w.jsxs(`div`,{className:`calendar-widget-heading`,children:[w.jsx(`h3`,{"aria-live":`polite`,children:_}),w.jsxs(`div`,{className:`calendar-widget-nav`,children:[w.jsx(`button`,{type:`button`,"aria-label":y(`Previous month`),onClick:()=>o.current?.getApi().prev(),children:w.jsx(n,{})}),w.jsx(`button`,{type:`button`,onClick:()=>o.current?.getApi().today(),children:y(`Today`)}),w.jsx(`button`,{type:`button`,"aria-label":y(`Next month`),onClick:()=>o.current?.getApi().next(),children:w.jsx(n,{next:!0})})]})]}),w.jsx(x,{...m(),ref:o,plugins:[b],initialView:`dayGridMonth`,initialDate:a.currentDay,locale:a.language,timeZone:`UTC`,now:l,firstDay:a.weekStartDay,height:`auto`,events:I,eventsSet:F,eventContent:()=>null,dayHeaderFormat:{weekday:`narrow`},dayCellContent:e=>{let n=t(E,e.date),r=[...new Set(n.map(e=>e.backgroundColor))].slice(0,3);return w.jsxs(`span`,{className:`calendar-mini-date`,children:[w.jsx(`span`,{children:e.dayNumberText}),w.jsx(`span`,{className:`visually-hidden`,children:y(n.length===1?`1 event`:`{count} events`,{count:n.length})}),w.jsx(`span`,{className:`calendar-mini-dots`,"aria-hidden":`true`,children:r.map(e=>w.jsx(`i`,{style:{background:e||`var(--gray-500)`}},e))})]})},dayCellDidMount:({el:e,date:t,isDisabled:n})=>{n||e.querySelector(`.fc-daygrid-day-number`)?.setAttribute(`href`,r(t,`day`,a.siteHandle))},showNonCurrentDates:!1,fixedWeekCount:!1,headerToolbar:!1,loading:e=>{e&&j(!1),k(e)},eventSourceFailure:()=>j(!0),datesSet:({view:e})=>{g(e.calendar.getDate()),v(e.title)}}),A&&w.jsx(`p`,{className:`calendar-widget-status`,role:`alert`,children:y(`Couldn’t load events. Use Refresh to try again.`)}),w.jsx(i,{href:r(h,`month`,a.siteHandle),loading:O,refresh:()=>o.current?.getApi().refetchEvents()})]})};o(`mini`,E);