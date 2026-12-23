import{s as e,t}from"./loader-DXjQpocR.js";import{n}from"./http-CG5Mu1NH.js";import{t as r}from"./calendar.now-indicator-DnPQni2Q.js";import{a as i,c as a,i as o,n as s,o as c,r as l,s as u}from"./create-event-DSZya0iR.js";import{a as d,d as f,l as p,s as m,t as h}from"./translations-Cke5ZUlz.js";var g=f(p()),_=d.div`
  ${e}
  container-type: inline-size;

  [data-quick-create-variant="widget"] { width: 100%; max-width: none; max-height: none; }
  ${i} { padding: 0; overflow: visible; scrollbar-gutter: auto; }
  ${c} { padding-bottom: 14px; }
  ${o} { margin-top: 14px; padding: 12px 0 0; gap: 10px; border-top: 0; }
  ${l} { min-height: 24px; }
  ${u} { padding: 10px; }
  .field { min-width: 0; margin: 0; }
  .heading { margin-bottom: 5px; }
  label { font-size: 12px; }
  input.text, select { min-height: 34px; width: 100%; }
  textarea.text { font-size: 13px; }
  .btn { display: inline-flex; align-items: center; justify-content: center; min-height: 34px; }
  .btn:disabled { opacity: 0.5; cursor: default; }
  .error { margin: 12px 0 0; font-size: 12px; line-height: 1.5; }
  .calendar-widget-success {
    display: grid;
    gap: 4px;
    margin: 12px 0 0;
    padding: 10px 12px;
    border: 1px solid var(--gray-150);
    border-radius: 5px;
    color: var(--enabled-color, #008539);
    background: var(--green-050, #f1fcf5);
    font-size: 12px;
    line-height: 1.5;
  }
`,v=m(),y=e=>{let t=r();t.setUTCMinutes(0,0,0),e.allDayDefault&&t.setUTCHours(0);let n=t.getTime()/1e3;return{id:`widget-create-event`,title:``,allDay:e.allDayDefault,start:n,end:n+(e.allDayDefault?86400:Math.max(1,e.eventDuration)*60)}};t(`event`,({config:e})=>{let[t,r]=g.useState(()=>y(e)),[i,o]=g.useState(0),[c,l]=g.useState(null),u=()=>{r(y(e)),o(e=>e+1)};return Object.keys(e.calendars).length?v.jsx(a,{config:{...e,language:e.language||`en-US`,timezone:e.timezone||`UTC`,isSolspaceAiConnected:!1,isMultiSite:!1,isDragAndDropEnabled:!1,isQuickCreateEnabled:!0,canEditEvents:!0},children:v.jsx(n,{children:v.jsxs(_,{children:[v.jsx(s,{variant:`widget`,showMoreDetails:e.showMoreDetails??!0,draft:t,onChange:r,onCancel:()=>{u(),l(null)},onConfirm:e=>{l({...e,title:e?.title||t.title}),u()},refetchEvents:()=>window.dispatchEvent(new Event(`calendar:events-changed`))},i),c&&v.jsxs(`div`,{className:`calendar-widget-success`,role:`status`,children:[v.jsx(`strong`,{children:h(`Event created successfully`)}),c.url&&v.jsxs(`a`,{href:c.url,children:[h(`View event`),`: `,c.title]})]})]})})}):v.jsx(_,{children:v.jsx(`p`,{className:`calendar-widget-status`,children:h(`No calendars are available.`)})})});