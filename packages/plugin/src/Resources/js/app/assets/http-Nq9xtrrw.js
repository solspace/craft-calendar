import{a as e,c as t,d as n,l as r,s as i}from"./translations-CL8ZheTP.js";var a=n(r()),o=n(t()),s={positions:[`bottom`],alignment:`start`,gap:8,padding:8},c=(e,t,n)=>n<=t?t:Math.min(Math.max(e,t),n),l=(e,t,n,r)=>{switch(r){case`center`:return e+(t-n)/2;case`end`:return e+t-n;default:return e}},u=(e,t,n,r,i)=>{switch(e){case`top`:return{position:e,top:t.top-n.height-r,left:l(t.left,t.width,n.width,i)};case`right`:return{position:e,top:l(t.top,t.height,n.height,i),left:t.right+r};case`left`:return{position:e,top:l(t.top,t.height,n.height,i),left:t.left-n.width-r};default:return{position:`bottom`,top:t.bottom+r,left:l(t.left,t.width,n.width,i)}}},d=(e,t,n,r,i)=>{let a=e.top,o=e.left,s=a+t.height,c=o+t.width;return a>=i&&o>=i&&s<=r-i&&c<=n-i},f=(e,t,n,r,i)=>{let a=r-i-t.height,o=n-i-t.width;return{...e,top:c(e.top,i,a),left:c(e.left,i,o)}},p=(e,t,n)=>{let r=e.left,i=e.top,a=r+t.width,o=i+t.height;return Math.max(0,Math.min(a,n.right)-Math.max(r,n.left))*Math.max(0,Math.min(o,n.bottom)-Math.max(i,n.top))},m=e=>{if(!e)return s;let t=Array.isArray(e.position)?e.position:e.position?[e.position]:s.positions;return{positions:t.length?t:s.positions,alignment:e.alignment??s.alignment,gap:e.gap??s.gap,padding:e.padding??s.padding,closeDelayMs:e.closeDelayMs}},h=({anchorRect:e,popoverRect:t,viewportWidth:n,viewportHeight:r,options:i})=>{let a=i.positions.map(n=>u(n,e,t,i.gap,i.alignment)),o=a.find(e=>d(e,t,n,r,i.padding));if(o)return o;let s=a.map(e=>f(e,t,n,r,i.padding)),c=s[0],l=p(c,t,e);for(let n of s.slice(1)){let r=p(n,t,e);r<l&&(c=n,l=r)}return c},g=e=>{switch(e){case`top`:return`bottom`;case`right`:return`left`;case`left`:return`right`;default:return`top`}},_=({placement:e,anchorRect:t,popoverRect:n,arrowPadding:r})=>{let i=g(e.position);return i===`top`||i===`bottom`?{side:i,left:c(t.left+t.width/2-e.left,r,n.width-r)}:{side:i,top:c(t.top+t.height/2-e.top,r,n.height-r)}},v=(e,t,n)=>{let{top:r,left:i,position:a}=e,o=i+n.width,s=r+n.height,c=a===`bottom`||a===`top`,l=c?Math.max(i,t.left):a===`right`?t.right:o,u=c?a===`bottom`?t.bottom:s:Math.max(r,t.top),d=c?Math.min(o,t.right):a===`right`?i:t.left,f=c?a===`bottom`?r:t.top:Math.min(s,t.bottom),p=d-l,m=f-u;if(p>0&&m>0)return{top:u,left:l,width:p,height:m}},y=({anchorRect:e,popoverRect:t,viewportWidth:n,viewportHeight:r,options:i,arrowPadding:a})=>{let o=h({anchorRect:e,popoverRect:t,viewportWidth:n,viewportHeight:r,options:i});return{top:o.top,left:o.left,position:o.position,hoverBridge:i.closeDelayMs===void 0?void 0:v(o,e,t),arrow:_({placement:o,anchorRect:e,popoverRect:t,arrowPadding:a})}},b=14,x=e=>{if(e instanceof MouseEvent){let t=e.target;if(t instanceof HTMLElement){let n=t.getBoundingClientRect(),r=n.left+e.offsetX,i=n.top+e.offsetY;return new DOMRect(r,i,1,1)}return new DOMRect(e.clientX,e.clientY,1,1)}return e.getBoundingClientRect()},S=({state:e,popoverRef:t})=>{let[n,r]=(0,a.useState)(),i=(0,a.useMemo)(()=>{if(e)return m(e.options)},[e]),o=(0,a.useCallback)(()=>{if(!e||!i){r(void 0);return}let n=t.current;if(!n)return;let a=x(e.anchor),o=n.getBoundingClientRect();r({...y({anchorRect:a,popoverRect:o,viewportWidth:window.innerWidth,viewportHeight:window.innerHeight,options:i,arrowPadding:b}),maxHeight:Math.max(0,window.innerHeight-i.padding*2-2)})},[e,i,t]);return(0,a.useLayoutEffect)(()=>{o()},[o]),(0,a.useEffect)(()=>{if(!e)return;let n=()=>o(),r=typeof ResizeObserver>`u`?void 0:new ResizeObserver(n);return t.current&&r?.observe(t.current),window.addEventListener(`resize`,n),window.addEventListener(`scroll`,n,!0),()=>{window.removeEventListener(`resize`,n),window.removeEventListener(`scroll`,n,!0),r?.disconnect()}},[e,o,t]),n},C=e.div`
  position: relative;
`,w=e.div`
  --calendar-popover-bg: var(--modal-bg, var(--pane-bg));
  --calendar-popover-border: var(--border-hairline-medium);
  --calendar-popover-max-height: ${({$maxHeight:e})=>e===void 0?`calc(100dvh - 32px)`:`${e}px`};
  position: fixed;
  top: 0;
  left: 0;
  /* Match Craft's menu layer. Garnish appends open menus later in the body. */
  z-index: 100;

  border: 1px solid var(--calendar-popover-border);
  border-radius: 5px;
  background-color: var(--calendar-popover-bg);
  color: var(--text-color);
  box-shadow: 0 8px 24px rgb(0 0 0 / 22%);

  &:has(> [data-quick-create-variant]) {
    box-shadow: 0 16px 48px rgb(0 0 0 / 34%);
    box-shadow:
      0 16px 48px rgb(0 0 0 / 34%),
      0 0 24px light-dark(
        color-mix(in srgb, var(--focus-ring-color, var(--link-color)) 15%, transparent),
        rgb(0 0 0 / 55%)
      );
  }
`,T=e.span`
  position: absolute;
  width: 0;
  height: 0;
  pointer-events: none;
  z-index: 12;

  ${({side:e,left:t,top:n})=>{switch(e){case`top`:return`
          top: -9px;
          left: ${t??0}px;
          transform: translateX(-50%);

          &::before,
          &::after {
            content: "";
            position: absolute;
            left: 50%;
            transform: translateX(-50%);
          }

          &::before {
            border-left: 9px solid transparent;
            border-right: 9px solid transparent;
            border-bottom: 9px solid var(--calendar-popover-border);
          }

          &::after {
            top: 1px;
            border-left: 8px solid transparent;
            border-right: 8px solid transparent;
            border-bottom: 8px solid var(--calendar-popover-bg);
          }
        `;case`bottom`:return`
          bottom: -1px;
          left: ${t??0}px;
          transform: translateX(-50%);

          &::before,
          &::after {
            content: "";
            position: absolute;
            left: 50%;
            transform: translateX(-50%);
          }

          &::before {
            border-left: 9px solid transparent;
            border-right: 9px solid transparent;
            border-top: 9px solid var(--calendar-popover-border);
          }

          &::after {
            top: -1px;
            border-left: 8px solid transparent;
            border-right: 8px solid transparent;
            border-top: 8px solid var(--calendar-popover-bg);
          }
        `;case`left`:return`
          left: -9px;
          top: ${n??0}px;
          transform: translateY(-50%);

          &::before,
          &::after {
            content: "";
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
          }

          &::before {
            border-top: 9px solid transparent;
            border-bottom: 9px solid transparent;
            border-right: 9px solid var(--calendar-popover-border);
          }

          &::after {
            left: 1px;
            border-top: 8px solid transparent;
            border-bottom: 8px solid transparent;
            border-right: 8px solid var(--calendar-popover-bg);
          }
        `;default:return`
          right: -1px;
          top: ${n??0}px;
          transform: translateY(-50%);

          &::before,
          &::after {
            content: "";
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
          }

          &::before {
            border-top: 9px solid transparent;
            border-bottom: 9px solid transparent;
            border-left: 9px solid var(--calendar-popover-border);
          }

          &::after {
            left: -1px;
            border-top: 8px solid transparent;
            border-bottom: 8px solid transparent;
            border-left: 8px solid var(--calendar-popover-bg);
          }
        `}}}
`,E=i(),D=(0,a.createContext)(null),O=()=>{let e=(0,a.useContext)(D);if(!e)throw Error(`usePopover must be used within a PopoverProvider`);return e},k=({children:e})=>{let[t,n]=(0,a.useState)(),r=(0,a.useRef)(null),i=(0,a.useRef)(void 0),s=(0,a.useRef)(!1),c=(0,a.useCallback)((e,t,r)=>{clearTimeout(i.current),s.current=!1,n({content:e,anchor:t,options:r})},[]),l=(0,a.useCallback)(()=>{clearTimeout(i.current),n(void 0)},[]),u=(0,a.useCallback)(()=>{clearTimeout(i.current),s.current=!0},[]),d=(0,a.useMemo)(()=>({showPopover:c,hidePopover:l,keepPopoverOpen:u}),[c,l,u]),f=S({state:t,popoverRef:r}),p=t?.options?.closeDelayMs,m=(0,a.useCallback)(()=>clearTimeout(i.current),[]),h=(0,a.useCallback)(({relatedTarget:e})=>{if(p===void 0||s.current)return;clearTimeout(i.current);let a=t?.anchor;e instanceof Node&&(r.current?.contains(e)||a instanceof HTMLElement&&a.contains(e))||(i.current=setTimeout(()=>n(void 0),p))},[p,t?.anchor]);(0,a.useEffect)(()=>{let e=t?.anchor;if(p!==void 0&&e instanceof HTMLElement)return e.addEventListener(`mouseenter`,m),e.addEventListener(`mouseleave`,h),()=>{e.removeEventListener(`mouseenter`,m),e.removeEventListener(`mouseleave`,h)}},[t,p,m,h]),(0,a.useEffect)(()=>()=>clearTimeout(i.current),[]);let g=t?.content?(0,E.jsxs)(w,{$maxHeight:f?.maxHeight,ref:r,onMouseEnter:m,onMouseLeave:h,style:{top:f?.top??0,left:f?.left??0,visibility:f?`visible`:`hidden`,pointerEvents:`auto`},children:[f&&(0,E.jsx)(T,{side:f.arrow.side,top:f.arrow.top,left:f.arrow.left}),f?.hoverBridge&&(0,E.jsx)(`span`,{"aria-hidden":`true`,style:{position:`fixed`,...f.hoverBridge}}),t.content]}):null;return(0,E.jsx)(D.Provider,{value:d,children:(0,E.jsxs)(C,{children:[e,g&&(0,o.createPortal)(g,document.body)]})})},A=()=>{let e=window.Craft;return e?.csrfTokenValue?e.csrfTokenValue:null},j=e=>{if(!e)return!1;let t=e.toUpperCase();return![`GET`,`HEAD`,`OPTIONS`].includes(t)},M=(e,t={})=>{let n=new Headers(t.headers);if(j(t.method)){let e=A();e&&n.set(`X-CSRF-Token`,e)}return fetch(e,{...t,credentials:t.credentials??`same-origin`,headers:n})};export{h as a,m as i,k as n,O as r,M as t};