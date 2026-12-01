import{a as e,c as t,d as n,l as r,n as i,o as a,s as o,t as s}from"./translations-CL8ZheTP.js";import{c,l,t as u,u as d}from"./create-event-BeJlIyNI.js";import{n as f,r as p,t as m}from"./http-Nq9xtrrw.js";import{F as h,I as g,N as _,S as v,n as y,t as b,x,y as S,z as C}from"./clsx-cTcqfvCk.js";import{a as w,c as ee,i as T,n as E,r as D,t as te}from"./mixins-BwkLGLSB.js";import{n as ne,t as re}from"./create-with-ai-DEiAk9LQ.js";import{a as O,c as ie,i as ae,n as k,o as oe,r as se,s as ce,t as le}from"./calendar.event-content-BqlM6h1G.js";import{c as ue,f as de,o as fe}from"./date-picker-OzVsRh08.js";import{n as pe,t as me}from"./dist-BJ_a415c.js";import{a as he,d as ge,n as _e,r as ve}from"./calendar.create-session-CQsOYVVR.js";import{a as A,c as ye,d as be,f as xe,h as j,i as Se,l as M,n as Ce,o as we,r as Te,s as Ee,t as De,u as Oe}from"./calendar.events-C5eUsYZh.js";import{t as ke}from"./calendar.edited-occurrence-icon-BWhp-KH5.js";import{i as Ae,n as je,r as Me}from"./calendar.now-indicator-BzpgMqmV.js";import{a as Ne,o as Pe,r as Fe,t as N}from"./calendar.day-preview-BixfADay.js";import{o as Ie,r as Le}from"./calendar-preview.operations-D0yLL2dh.js";import{t as P}from"./components-BWRsZ4NF.js";import{t as Re}from"./ai-button-CXq_Ss-z.js";var F=n(r(),1),ze=/^(?:[a-z][a-z0-9+.-]*:|[\\/]{2})/i,I=/^[\\/]{2}/;function L(e,t){return t+e.replace(/\\/g,`/`)}var Be=`popstate`;function R(e){return typeof e==`object`&&!!e&&`pathname`in e&&`search`in e&&`hash`in e&&`state`in e&&`key`in e}function Ve(e={}){function t(e,t){let n=t.state?.masked,{pathname:r,search:i,hash:a}=n||e.location;return Ue(``,{pathname:r,search:i,hash:a},t.state&&t.state.usr||null,t.state&&t.state.key||`default`,n?{pathname:e.location.pathname,search:e.location.search,hash:e.location.hash}:void 0)}function n(e,t){return typeof t==`string`?t:H(t)}return U(t,n,null,e)}function z(e,t){if(e===!1||e==null)throw Error(t)}function B(e,t){if(!e){typeof console<`u`&&console.warn(t);try{throw Error(t)}catch{}}}function He(){return Math.random().toString(36).substring(2,10)}function V(e,t){return{usr:e.state,key:e.key,idx:t,masked:e.mask?{pathname:e.pathname,search:e.search,hash:e.hash}:void 0}}function Ue(e,t,n=null,r,i){return{pathname:typeof e==`string`?e:e.pathname,search:``,hash:``,...typeof t==`string`?We(t):t,state:n,key:t&&t.key||r||He(),mask:i}}function H({pathname:e=`/`,search:t=``,hash:n=``}){return t&&t!==`?`&&(e+=t.charAt(0)===`?`?t:`?`+t),n&&n!==`#`&&(e+=n.charAt(0)===`#`?n:`#`+n),e}function We(e){let t={};if(e){let n=e.indexOf(`#`);n>=0&&(t.hash=e.substring(n),e=e.substring(0,n));let r=e.indexOf(`?`);r>=0&&(t.search=e.substring(r),e=e.substring(0,r)),e&&(t.pathname=e)}return t}function U(e,t,n,r={}){let{window:i=document.defaultView,v5Compat:a=!1}=r,o=i.history,s=`POP`,c=null,l=u();l??(l=0,o.replaceState({...o.state,idx:l},``));function u(){return(o.state||{idx:null}).idx}function d(){s=`POP`;let e=u(),t=e==null?null:e-l;l=e,c&&c({action:s,location:h.location,delta:t})}function f(e,t){s=`PUSH`;let r=R(e)?e:Ue(h.location,e,t);n&&n(r,e),l=u()+1;let d=V(r,l),f=h.createHref(r.mask||r);try{o.pushState(d,``,f)}catch(e){if(e instanceof DOMException&&e.name===`DataCloneError`)throw e;i.location.assign(f)}a&&c&&c({action:s,location:h.location,delta:1})}function p(e,t){s=`REPLACE`;let r=R(e)?e:Ue(h.location,e,t);n&&n(r,e),l=u();let i=V(r,l),d=h.createHref(r.mask||r);o.replaceState(i,``,d),a&&c&&c({action:s,location:h.location,delta:0})}function m(e){return Ge(i,e)}let h={get action(){return s},get location(){return e(i,o)},listen(e){if(c)throw Error(`A history only accepts one active listener`);return i.addEventListener(Be,d),c=e,()=>{i.removeEventListener(Be,d),c=null}},createHref(e){return t(i,e)},createURL:m,encodeLocation(e){let t=m(e);return{pathname:t.pathname,search:t.search,hash:t.hash}},push:f,replace:p,go(e){return o.go(e)}};return h}function Ge(e,t,n=!1){let r=`http://localhost`;e&&(r=e.location.origin===`null`?e.location.href:e.location.origin),z(r,`No window.location.(origin|href) available to create URL`);let i=typeof t==`string`?t:H(t);return i=i.replace(/ $/,`%20`),!n&&I.test(i)&&(i=r+i),new URL(i,r)}function Ke(e,t,n=`/`){return qe(e,t,n,!1)}function qe(e,t,n,r,i){let a=q((typeof t==`string`?We(t):t).pathname||`/`,n);if(a==null)return null;let o=i??Je(e),s=null,c=ct(a);for(let e=0;s==null&&e<o.length;++e)s=it(o[e],c,r);return s}function Je(e){let t=Ye(e);return Xe(t),t}function Ye(e,t=[],n=[],r=``,i=!1){let a=(e,a,o=i,s)=>{let c={relativePath:s===void 0?e.path||``:s,caseSensitive:e.caseSensitive===!0,childrenIndex:a,route:e};if(c.relativePath.startsWith(`/`)){if(!c.relativePath.startsWith(r)&&o)return;z(c.relativePath.startsWith(r),`Absolute route path "${c.relativePath}" nested under path "${r}" is not valid. An absolute child route path must start with the combined path of all its parent routes.`),c.relativePath=c.relativePath.slice(r.length)}let l=J([r,c.relativePath]),u=n.concat(c);e.children&&e.children.length>0&&(z(e.index!==!0,`Index routes must not have child routes. Please remove all child routes from route path "${l}".`),Ye(e.children,t,u,l,o)),(e.path!=null||e.index)&&t.push({path:l,score:nt(l,e.index),routesMeta:u.map((e,t)=>{let[n,r]=st(e.relativePath,e.caseSensitive,t===u.length-1);return{...e,matcher:n,compiledParams:r}})})};return e.forEach((e,t)=>{if(e.path===``||!e.path?.includes(`?`))a(e,t);else for(let n of W(e.path))a(e,t,!0,n)}),t}function W(e){let t=e.split(`/`);if(t.length===0)return[];let[n,...r]=t,i=n.endsWith(`?`),a=n.replace(/\?$/,``);if(r.length===0)return i?[a,``]:[a];let o=W(r.join(`/`)),s=[];return s.push(...o.map(e=>e===``?a:[a,e].join(`/`))),i&&s.push(...o),s.map(t=>e.startsWith(`/`)&&t===``?`/`:t)}function Xe(e){e.sort((e,t)=>e.score===t.score?rt(e.routesMeta.map(e=>e.childrenIndex),t.routesMeta.map(e=>e.childrenIndex)):t.score-e.score)}var Ze=/^:[\w-]+$/,Qe=3,G=2,K=1,$e=10,et=-2,tt=e=>e===`*`;function nt(e,t){let n=e.split(`/`),r=n.length;return n.some(tt)&&(r+=et),t&&(r+=G),n.filter(e=>!tt(e)).reduce((e,t)=>e+(Ze.test(t)?Qe:t===``?K:$e),r)}function rt(e,t){return e.length===t.length&&e.slice(0,-1).every((e,n)=>e===t[n])?e[e.length-1]-t[t.length-1]:0}function it(e,t,n=!1){let{routesMeta:r}=e,i={},a=`/`,o=[];for(let e=0;e<r.length;++e){let s=r[e],c=e===r.length-1,l=a===`/`?t:t.slice(a.length)||`/`,u={path:s.relativePath,caseSensitive:s.caseSensitive,end:c},d=s.matcher&&s.compiledParams?ot(u,l,s.matcher,s.compiledParams):at(u,l),f=s.route;if(!d&&c&&n&&!r[r.length-1].route.index&&(d=at({path:s.relativePath,caseSensitive:s.caseSensitive,end:!1},l)),!d)return null;Object.assign(i,d.params),o.push({params:i,pathname:J([a,d.pathname]),pathnameBase:gt(J([a,d.pathnameBase])),route:f}),d.pathnameBase!==`/`&&(a=J([a,d.pathnameBase]))}return o}function at(e,t){typeof e==`string`&&(e={path:e,caseSensitive:!1,end:!0});let[n,r]=st(e.path,e.caseSensitive,e.end);return ot(e,t,n,r)}function ot(e,t,n,r){let i=t.match(n);if(!i)return null;let a=i[0],o=Y(a,1),s=i.slice(1);return{params:r.reduce((e,{paramName:t,isOptional:n},r)=>{if(t===`*`){let e=s[r]||``;o=Y(a.slice(0,a.length-e.length),1)}let i=s[r];return e[t]=n&&!i?void 0:(i||``).replace(/%2F/g,`/`),e},{}),pathname:a,pathnameBase:o,pattern:e}}function st(e,t=!1,n=!0){B(e===`*`||!e.endsWith(`*`)||e.endsWith(`/*`),`Route path "${e}" will be treated as if it were "${e.replace(/\*$/,`/*`)}" because the \`*\` character must always follow a \`/\` in the pattern. To get rid of this warning, please change the route path to "${e.replace(/\*$/,`/*`)}".`);let r=[],i=`^`+e.replace(/\/*\*?$/,``).replace(/^\/*/,`/`).replace(/[\\.*+^${}|()[\]]/g,`\\$&`).replace(/\/:([\w-]+)(\?)?/g,(e,t,n,i,a)=>{if(r.push({paramName:t,isOptional:n!=null}),n){let t=a.charAt(i+e.length);return t&&t!==`/`?`/([^\\/]*)`:`(?:/([^\\/]*))?`}return`/([^\\/]+)`}).replace(/\/([\w-]+)\?(\/|$)/g,`(/$1)?$2`);return e.endsWith(`*`)?(r.push({paramName:`*`}),i+=e===`*`||e===`/*`?`(.*)$`:`(?:\\/(.+)|\\/*)$`):n?i+=`\\/*$`:e!==``&&e!==`/`&&(i+=`(?:(?=\\/|$))`),[new RegExp(i,t?void 0:`i`),r]}function ct(e){try{return e.split(`/`).map(e=>decodeURIComponent(e).replace(/\//g,`%2F`)).join(`/`)}catch(t){return B(!1,`The URL path "${e}" could not be decoded because it is a malformed URL segment. This is probably due to a bad percent encoding (${t}).`),e}}function q(e,t){if(t===`/`)return e;if(!e.toLowerCase().startsWith(t.toLowerCase()))return null;let n=t.endsWith(`/`)?t.length-1:t.length,r=e.charAt(n);return r&&r!==`/`?null:e.slice(n)||`/`}function lt(e,t=`/`){let{pathname:n,search:r=``,hash:i=``}=typeof e==`string`?We(e):e,a;return n?(n=ht(n),a=n.startsWith(`/`)||n.startsWith(`\\`)?ut(n.substring(1),`/`):ut(n,t)):a=t,{pathname:a,search:_t(r),hash:vt(i)}}function ut(e,t){let n=Y(t).split(`/`);return e.split(`/`).forEach(e=>{e===`..`?n.length>1&&n.pop():e!==`.`&&n.push(e)}),n.length>1?n.join(`/`):`/`}function dt(e,t,n,r){return`Cannot include a '${e}' character in a manually specified \`to.${t}\` field [${JSON.stringify(r)}].  Please separate it out to the \`to.${n}\` field. Alternatively you may provide the full path as a string in <Link to="..."> and the router will parse it for you.`}function ft(e){return e.filter((e,t)=>t===0||e.route.path&&e.route.path.length>0)}function pt(e){let t=ft(e);return t.map((e,n)=>n===t.length-1?e.pathname:e.pathnameBase)}function mt(e,t,n,r=!1){let i;typeof e==`string`?i=We(e):(i={...e},z(!i.pathname||!i.pathname.includes(`?`),dt(`?`,`pathname`,`search`,i)),z(!i.pathname||!i.pathname.includes(`#`),dt(`#`,`pathname`,`hash`,i)),z(!i.search||!i.search.includes(`#`),dt(`#`,`search`,`hash`,i)));let a=e===``||i.pathname===``,o=a?`/`:i.pathname,s;if(o==null)s=n;else{let e=t.length-1;if(!r&&o.startsWith(`..`)){let t=o.split(`/`);for(;t[0]===`..`;)t.shift(),--e;i.pathname=t.join(`/`)}s=e>=0?t[e]:`/`}let c=lt(i,s),l=o&&o!==`/`&&o.endsWith(`/`),u=(a||o===`.`)&&n.endsWith(`/`);return!c.pathname.endsWith(`/`)&&(l||u)&&(c.pathname+=`/`),c}var ht=e=>e.replace(/[\\/]{2,}/g,`/`),J=e=>ht(e.join(`/`));function Y(e,t=0){let n=e.length;for(;n>t&&e.charCodeAt(n-1)===47;)n--;return n===e.length?e:e.slice(0,n)}var gt=e=>Y(e).replace(/^\/*/,`/`),_t=e=>!e||e===`?`?``:e.startsWith(`?`)?e:`?`+e,vt=e=>!e||e===`#`?``:e.startsWith(`#`)?e:`#`+e,yt=class{constructor(e,t,n,r=!1){this.status=e,this.statusText=t||``,this.internal=r,n instanceof Error?(this.data=n.toString(),this.error=n):this.data=n}};function bt(e){return e!=null&&typeof e.status==`number`&&typeof e.statusText==`string`&&typeof e.internal==`boolean`&&`data`in e}function xt(e){return J(e.map(e=>e.route.path).filter(Boolean))||`/`}var St=typeof window<`u`&&window.document!==void 0&&window.document.createElement!==void 0;function Ct(e,t){let n=e;if(typeof n!=`string`||!ze.test(n))return{absoluteURL:void 0,isExternal:!1,to:n};let r=n,i=!1;if(St)try{let e=new URL(window.location.href),r=I.test(n)?new URL(L(n,e.protocol)):new URL(n),a=q(r.pathname,t);r.origin===e.origin&&a!=null?n=a+r.search+r.hash:i=!0}catch{B(!1,`<Link to="${n}"> contains an invalid URL which will probably break when clicked - please update to a valid URL path.`)}return{absoluteURL:r,isExternal:i,to:n}}Object.getOwnPropertyNames(Object.prototype).sort().join(`\0`);var wt=new URL(`http://localhost`);function Tt(e){if(e.createURL)return e.createURL(`/`);try{return new URL(e.createHref(`/`),wt)}catch{return wt}}function Et(e,t){return e.origin===t.origin&&(e.origin!==`null`||e.protocol===t.protocol&&e.host===t.host)}function Dt(e,t){if(e.startsWith(`//`))return!0;let n=t.protocol.toLowerCase();return e.toLowerCase().startsWith(n)?t.host===``||e.slice(n.length).startsWith(`//`):!1}function Ot(e,t,n,r){let i=null;try{i=e==null?null:new URL(e,n)}catch{}let a=new URL(t,n),o=i!=null&&!Et(i,n),s=!Et(a,n);if(r===`reject`){if(o||s)throw Error(`External navigation is not allowed`)}else if(s&&(i==null||!Dt(e,i)||!Et(i,a)))throw Error(`External navigation is not allowed`)}var kt=[`POST`,`PUT`,`PATCH`,`DELETE`];new Set(kt);var At=[`GET`,...kt];new Set(At);var jt=[`about:`,`blob:`,`chrome:`,`chrome-untrusted:`,`content:`,`data:`,`devtools:`,`file:`,`filesystem:`,`javascript:`];function Mt(e){try{return jt.includes(new URL(e).protocol)}catch{return!1}}var Nt=F.createContext(null);Nt.displayName=`DataRouter`;var Pt=F.createContext(null);Pt.displayName=`DataRouterState`;var Ft=F.createContext(!1);function It(){return F.useContext(Ft)}var Lt=F.createContext({isTransitioning:!1});Lt.displayName=`ViewTransition`;var Rt=F.createContext(new Map);Rt.displayName=`Fetchers`;var zt=F.createContext(null);zt.displayName=`Await`;var X=F.createContext(null);X.displayName=`Navigation`;var Bt=F.createContext(null);Bt.displayName=`Location`;var Z=F.createContext({outlet:null,matches:[],isDataRoute:!1});Z.displayName=`Route`;var Vt=F.createContext(null);Vt.displayName=`RouteError`;var Ht=`REACT_ROUTER_ERROR`,Ut=`REDIRECT`,Wt=`ROUTE_ERROR_RESPONSE`;function Gt(e){if(e.startsWith(`${Ht}:${Ut}:{`))try{let t=JSON.parse(e.slice(28));if(typeof t==`object`&&t&&typeof t.status==`number`&&typeof t.statusText==`string`&&typeof t.location==`string`&&typeof t.reloadDocument==`boolean`&&typeof t.replace==`boolean`)return t}catch{}}function Kt(e){if(e.startsWith(`${Ht}:${Wt}:{`))try{let t=JSON.parse(e.slice(40));if(typeof t==`object`&&t&&typeof t.status==`number`&&typeof t.statusText==`string`)return new yt(t.status,t.statusText,t.data)}catch{}}function qt(e,{relative:t}={}){z(Jt(),`useHref() may be used only in the context of a <Router> component.`);let{basename:n,navigator:r}=F.useContext(X),{hash:i,pathname:a,search:o}=tn(e,{relative:t}),s=a;return n!==`/`&&(s=a===`/`?n:J([n,a])),r.createHref({pathname:s,search:o,hash:i})}function Jt(){return F.useContext(Bt)!=null}function Q(){return z(Jt(),`useLocation() may be used only in the context of a <Router> component.`),F.useContext(Bt).location}var Yt=`You should call navigate() in a React.useEffect(), not when your component is first rendered.`;function Xt(e){F.useContext(X).static||F.useLayoutEffect(e)}function Zt(){let{isDataRoute:e}=F.useContext(Z);return e?yn():Qt()}function Qt(){z(Jt(),`useNavigate() may be used only in the context of a <Router> component.`);let e=F.useContext(Nt),{basename:t,navigator:n}=F.useContext(X),{matches:r}=F.useContext(Z),{pathname:i}=Q(),a=JSON.stringify(pt(r)),o=F.useRef(!1);return Xt(()=>{o.current=!0}),F.useCallback((r,s={})=>{if(B(o.current,Yt),!o.current)return;if(typeof r==`number`){n.go(r);return}let c=mt(r,JSON.parse(a),i,s.relative===`path`);e==null&&t!==`/`&&(c.pathname=c.pathname===`/`?t:J([t,c.pathname])),Ot(typeof r==`string`?r:H(r),n.createHref(c),Tt(n),`reject`),(s.replace?n.replace:n.push)(c,s.state,s)},[t,n,a,i,e])}var $t=F.createContext(null);function en(e){let t=F.useContext(Z).outlet;return F.useMemo(()=>t&&F.createElement($t.Provider,{value:e},t),[t,e])}function tn(e,{relative:t}={}){let{matches:n}=F.useContext(Z),{pathname:r}=Q(),i=JSON.stringify(pt(n));return F.useMemo(()=>mt(e,JSON.parse(i),r,t===`path`),[e,i,r,t])}function nn(e,t){return rn(e,t)}function rn(e,t,n){z(Jt(),`useRoutes() may be used only in the context of a <Router> component.`);let{navigator:r}=F.useContext(X),{matches:i}=F.useContext(Z),a=i[i.length-1],o=a?a.params:{},s=a?a.pathname:`/`,c=a?a.pathnameBase:`/`,l=a&&a.route;{let e=l&&l.path||``;xn(s,!l||e.endsWith(`*`)||e.endsWith(`*?`),`You rendered descendant <Routes> (or called \`useRoutes()\`) at "${s}" (under <Route path="${e}">) but the parent route path has no trailing "*". This means if you navigate deeper, the parent won't match anymore and therefore the child routes will never render.

Please change the parent <Route path="${e}"> to <Route path="${e===`/`?`*`:`${e}/*`}">.`)}let u=Q(),d;if(t){let e=typeof t==`string`?We(t):t;z(c===`/`||e.pathname?.startsWith(c),`When overriding the location using \`<Routes location>\` or \`useRoutes(routes, location)\`, the location pathname must begin with the portion of the URL pathname that was matched by all parent routes. The current pathname base is "${c}" but pathname "${e.pathname}" was given in the \`location\` prop.`),d=e}else d=u;let f=d.pathname||`/`,p=f;if(c!==`/`){let e=c.replace(/^\//,``).split(`/`);p=`/`+f.replace(/^\//,``).split(`/`).slice(e.length).join(`/`)}let m=n&&n.state.matches.length?n.state.matches.map(e=>Object.assign(e,{route:n.manifest[e.route.id]||e.route})):Ke(e,{pathname:p});B(l||m!=null,`No routes matched location "${d.pathname}${d.search}${d.hash}" `),B(m==null||m[m.length-1].route.element!==void 0||m[m.length-1].route.Component!==void 0||m[m.length-1].route.lazy!==void 0,`Matched leaf route at location "${d.pathname}${d.search}${d.hash}" does not have an element or Component. This means it will render an <Outlet /> with a null value by default resulting in an "empty" page.`);let h=dn(m&&m.map(e=>Object.assign({},e,{params:Object.assign({},o,e.params),pathname:J([c,r.encodeLocation?r.encodeLocation(e.pathname.replace(/%/g,`%25`).replace(/\?/g,`%3F`).replace(/#/g,`%23`)).pathname:e.pathname]),pathnameBase:e.pathnameBase===`/`?c:J([c,r.encodeLocation?r.encodeLocation(e.pathnameBase.replace(/%/g,`%25`).replace(/\?/g,`%3F`).replace(/#/g,`%23`)).pathname:e.pathnameBase])})),i,n);return t&&h?F.createElement(Bt.Provider,{value:{location:{pathname:`/`,search:``,hash:``,state:null,key:`default`,mask:void 0,...d},navigationType:`POP`}},h):h}function an(){let e=vn(),t=bt(e)?`${e.status} ${e.statusText}`:e instanceof Error?e.message:JSON.stringify(e),n=e instanceof Error?e.stack:null,r=`rgba(200,200,200, 0.5)`,i={padding:`0.5rem`,backgroundColor:r},a={padding:`2px 4px`,backgroundColor:r},o=null;return console.error(`Error handled by React Router default ErrorBoundary:`,e),o=F.createElement(F.Fragment,null,F.createElement(`p`,null,`💿 Hey developer 👋`),F.createElement(`p`,null,`You can provide a way better UX than this when your app throws errors by providing your own `,F.createElement(`code`,{style:a},`ErrorBoundary`),` or`,` `,F.createElement(`code`,{style:a},`errorElement`),` prop on your route.`)),F.createElement(F.Fragment,null,F.createElement(`h2`,null,`Unexpected Application Error!`),F.createElement(`h3`,{style:{fontStyle:`italic`}},t),n?F.createElement(`pre`,{style:i},n):null,o)}var on=F.createElement(an,null),sn=class extends F.Component{constructor(e){super(e),this.state={location:e.location,revalidation:e.revalidation,error:e.error}}static getDerivedStateFromError(e){return{error:e}}static getDerivedStateFromProps(e,t){return t.location!==e.location||t.revalidation!==`idle`&&e.revalidation===`idle`?{error:e.error,location:e.location,revalidation:e.revalidation}:{error:e.error===void 0?t.error:e.error,location:t.location,revalidation:e.revalidation||t.revalidation}}componentDidCatch(e,t){this.props.onError?this.props.onError(e,t):console.error(`React Router caught the following error during render`,e)}render(){let e=this.state.error;if(this.context&&typeof e==`object`&&e&&`digest`in e&&typeof e.digest==`string`){let t=Kt(e.digest);t&&(e=t)}let t=e===void 0?this.props.children:F.createElement(Z.Provider,{value:this.props.routeContext},F.createElement(Vt.Provider,{value:e,children:this.props.component}));return this.context?F.createElement(ln,{error:e},t):t}};sn.contextType=Ft;var cn=new WeakMap;function ln({children:e,error:t}){let{basename:n,navigator:r}=F.useContext(X);if(typeof t==`object`&&t&&`digest`in t&&typeof t.digest==`string`){let e=Gt(t.digest);if(e){let i=cn.get(t);if(i)throw i;let a=Ct(e.location,n),o=a.absoluteURL||a.to;if(Ot(e.location,o,Tt(r),`allow-explicit`),Mt(o))throw Error(`Invalid redirect location`);if(St&&!cn.get(t)){if(a.isExternal||e.reloadDocument)window.location.href=o;else{let n=Promise.resolve().then(()=>window.__reactRouterDataRouter.navigate(a.to,{replace:e.replace}));throw cn.set(t,n),n}}return F.createElement(`meta`,{httpEquiv:`refresh`,content:`0;url=${o}`})}}return e}function un({routeContext:e,match:t,children:n}){let r=F.useContext(Nt);return r&&r.static&&r.staticContext&&(t.route.errorElement||t.route.ErrorBoundary)&&(r.staticContext._deepestRenderedBoundaryId=t.route.id),F.createElement(Z.Provider,{value:e},n)}function dn(e,t=[],n){let r=n?.state;if(e==null){if(!r)return null;if(r.errors)e=r.matches;else if(t.length===0&&!r.initialized&&r.matches.length>0)e=r.matches;else return null}let i=e,a=r?.errors;if(a!=null){let e=i.findIndex(e=>e.route.id&&a?.[e.route.id]!==void 0);z(e>=0,`Could not find a matching route for errors on route IDs: ${Object.keys(a).join(`,`)}`),i=i.slice(0,Math.min(i.length,e+1))}let o=!1,s=-1;if(n&&r){o=r.renderFallback;for(let e=0;e<i.length;e++){let t=i[e];if((t.route.HydrateFallback||t.route.hydrateFallbackElement)&&(s=e),t.route.id){let{loaderData:e,errors:a}=r,c=t.route.loader&&!e.hasOwnProperty(t.route.id)&&(!a||a[t.route.id]===void 0);if(t.route.lazy||c){n.isStatic&&(o=!0),i=s>=0?i.slice(0,s+1):[i[0]];break}}}}let c=n?.onError,l=r&&c?(e,t)=>{c(e,{location:r.location,params:r.matches?.[0]?.params??{},pattern:xt(r.matches),errorInfo:t})}:void 0;return i.reduceRight((e,n,c)=>{let u,d=!1,f=null,p=null;r&&(u=a&&n.route.id?a[n.route.id]:void 0,f=n.route.errorElement||on,o&&(s<0&&c===0?(xn(`route-fallback`,!1,"No `HydrateFallback` element provided to render during initial hydration"),d=!0,p=null):s===c&&(d=!0,p=n.route.hydrateFallbackElement||null)));let m=t.concat(i.slice(0,c+1)),h=()=>{let t;return t=u?f:d?p:n.route.Component?F.createElement(n.route.Component,null):n.route.element?n.route.element:e,F.createElement(un,{match:n,routeContext:{outlet:e,matches:m,isDataRoute:r!=null},children:t})};return r&&(n.route.ErrorBoundary||n.route.errorElement||c===0)?F.createElement(sn,{location:r.location,revalidation:r.revalidation,component:f,error:u,children:h(),routeContext:{outlet:null,matches:m,isDataRoute:!0},onError:l}):h()},null)}function fn(e){return`${e} must be used within a data router.  See https://reactrouter.com/en/main/routers/picking-a-router.`}function pn(e){let t=F.useContext(Nt);return z(t,fn(e)),t}function mn(e){let t=F.useContext(Pt);return z(t,fn(e)),t}function hn(e){let t=F.useContext(Z);return z(t,fn(e)),t}function gn(e){let t=hn(e),n=t.matches[t.matches.length-1];return z(n.route.id,`${e} can only be used on routes that contain a unique "id"`),n.route.id}function _n(){return gn(`useRouteId`)}function vn(){let e=F.useContext(Vt),t=mn(`useRouteError`),n=gn(`useRouteError`);return e===void 0?t.errors?.[n]:e}function yn(){let{router:e}=pn(`useNavigate`),t=gn(`useNavigate`),n=F.useRef(!1);return Xt(()=>{n.current=!0}),F.useCallback(async(r,i={})=>{B(n.current,Yt),n.current&&(typeof r==`number`?await e.navigate(r):await e.navigate(r,{fromRouteId:t,...i}))},[e,t])}var bn={};function xn(e,t,n){!t&&!bn[e]&&(bn[e]=!0,B(!1,n))}F.memo(Sn);function Sn({routes:e,manifest:t,future:n,state:r,isStatic:i,onError:a}){return rn(e,void 0,{manifest:t,state:r,isStatic:i,onError:a,future:n})}function Cn(e){return en(e.context)}function wn(e){z(!1,`A <Route> is only ever to be used as the child of <Routes> element, never rendered directly. Please wrap your <Route> in a <Routes>.`)}function Tn({basename:e=`/`,children:t=null,location:n,navigationType:r=`POP`,navigator:i,static:a=!1,useTransitions:o}){z(!Jt(),`You cannot render a <Router> inside another <Router>. You should never have more than one in your app.`);let s=e.replace(/^\/*/,`/`),c=F.useMemo(()=>({basename:s,navigator:i,static:a,useTransitions:o,future:{}}),[s,i,a,o]);typeof n==`string`&&(n=We(n));let{pathname:l=`/`,search:u=``,hash:d=``,state:f=null,key:p=`default`,mask:m}=n,h=F.useMemo(()=>{let e=q(l,s);return e==null?null:{location:{pathname:e,search:u,hash:d,state:f,key:p,mask:m},navigationType:r}},[s,l,u,d,f,p,r,m]);return B(h!=null,`<Router basename="${s}"> is not able to match the URL "${l}${u}${d}" because it does not start with the basename, so the <Router> won't render anything.`),h==null?null:F.createElement(X.Provider,{value:c},F.createElement(Bt.Provider,{children:t,value:h}))}function En({children:e,location:t}){return nn(Dn(e),t)}F.Component;function Dn(e,t=[]){let n=[];return F.Children.forEach(e,(e,r)=>{if(!F.isValidElement(e))return;let i=[...t,r];if(e.type===F.Fragment){n.push.apply(n,Dn(e.props.children,i));return}z(e.type===wn,`[${typeof e.type==`string`?e.type:e.type.name}] is not a <Route> component. All component children of <Routes> must be a <Route> or <React.Fragment>`),z(!e.props.index||!e.props.children,`An index route cannot have child routes.`);let a={id:e.props.id||i.join(`-`),caseSensitive:e.props.caseSensitive,element:e.props.element,Component:e.props.Component,index:e.props.index,path:e.props.path,middleware:e.props.middleware,loader:e.props.loader,action:e.props.action,hydrateFallbackElement:e.props.hydrateFallbackElement,HydrateFallback:e.props.HydrateFallback,errorElement:e.props.errorElement,ErrorBoundary:e.props.ErrorBoundary,hasErrorBoundary:e.props.hasErrorBoundary===!0||e.props.ErrorBoundary!=null||e.props.errorElement!=null,shouldRevalidate:e.props.shouldRevalidate,handle:e.props.handle,lazy:e.props.lazy};e.props.children&&(a.children=Dn(e.props.children,i)),n.push(a)}),n}var On=`get`,kn=`application/x-www-form-urlencoded`;function An(e){return typeof HTMLElement<`u`&&e instanceof HTMLElement}function jn(e){return An(e)&&e.tagName.toLowerCase()===`button`}function Mn(e){return An(e)&&e.tagName.toLowerCase()===`form`}function Nn(e){return An(e)&&e.tagName.toLowerCase()===`input`}function Pn(e){return!!(e.metaKey||e.altKey||e.ctrlKey||e.shiftKey)}function Fn(e,t){return e.button===0&&(!t||t===`_self`)&&!Pn(e)}var In=null;function Ln(){if(In===null)try{new FormData(document.createElement(`form`),0),In=!1}catch{In=!0}return In}var Rn=new Set([`application/x-www-form-urlencoded`,`multipart/form-data`,`text/plain`]);function zn(e){return e!=null&&!Rn.has(e)?(B(!1,`"${e}" is not a valid \`encType\` for \`<Form>\`/\`<fetcher.Form>\` and will default to "${kn}"`),null):e}function Bn(e,t){let n,r,i,a,o;if(Mn(e)){let o=e.getAttribute(`action`);r=o?q(o,t):null,n=e.getAttribute(`method`)||On,i=zn(e.getAttribute(`enctype`))||kn,a=new FormData(e)}else if(jn(e)||Nn(e)&&(e.type===`submit`||e.type===`image`)){let o=e.form;if(o==null)throw Error(`Cannot submit a <button> or <input type="submit"> without a <form>`);let s=e.getAttribute(`formaction`)||o.getAttribute(`action`);if(r=s?q(s,t):null,n=e.getAttribute(`formmethod`)||o.getAttribute(`method`)||On,i=zn(e.getAttribute(`formenctype`))||zn(o.getAttribute(`enctype`))||kn,a=new FormData(o,e),!Ln()){let{name:t,type:n,value:r}=e;if(n===`image`){let e=t?`${t}.`:``;a.append(`${e}x`,`0`),a.append(`${e}y`,`0`)}else t&&a.append(t,r)}}else if(An(e))throw Error(`Cannot submit element that is not <form>, <button>, or <input type="submit|image">`);else n=On,r=null,i=kn,o=e;return a&&i===`text/plain`&&(o=a,a=void 0),{action:r,method:n.toLowerCase(),encType:i,formData:a,body:o}}Object.getOwnPropertyNames(Object.prototype).sort().join(`\0`);function Vn(e,t){if(e===!1||e==null)throw Error(t)}function Hn(e,t,n,r){let i=typeof e==`string`?new URL(e,typeof window>`u`?`server://singlefetch/`:window.location.origin):e;return i.pathname=n?i.pathname.endsWith(`/`)?`${i.pathname}_.${r}`:`${i.pathname}.${r}`:i.pathname===`/`?`_root.${r}`:t&&q(i.pathname,t)===`/`?`${Y(t)}/_root.${r}`:`${Y(i.pathname)}.${r}`,i}async function Un(e,t){if(e.id in t)return t[e.id];try{let n=await import(e.module);return t[e.id]=n,n}catch(t){return console.error(`Error loading route module \`${e.module}\`, reloading page...`),console.error(t),window.__reactRouterContext&&window.__reactRouterContext.isSpaMode,window.location.reload(),new Promise(()=>{})}}function Wn(e){return e!=null&&typeof e.page==`string`}function Gn(e){return e==null?!1:e.href==null?e.rel===`preload`&&typeof e.imageSrcSet==`string`&&typeof e.imageSizes==`string`:typeof e.rel==`string`&&typeof e.href==`string`}async function Kn(e,t,n){return Zn((await Promise.all(e.map(async e=>{let r=t.routes[e.route.id];if(r){let e=await Un(r,n);return e.links?e.links():[]}return[]}))).flat(1).filter(Gn).filter(e=>e.rel===`stylesheet`||e.rel===`preload`).map(e=>e.rel===`stylesheet`?{...e,rel:`prefetch`,as:`style`}:{...e,rel:`prefetch`}))}function qn(e,t,n,r,i,a){let o=(e,t)=>!n[t]||e.route.id!==n[t].route.id,s=(e,t)=>n[t].pathname!==e.pathname||n[t].route.path?.endsWith(`*`)&&n[t].params[`*`]!==e.params[`*`];return a===`assets`?t.filter((e,t)=>o(e,t)||s(e,t)):a===`data`?t.filter((t,a)=>{let c=r.routes[t.route.id];if(!c||!c.hasLoader)return!1;if(o(t,a)||s(t,a))return!0;if(t.route.shouldRevalidate){let r=t.route.shouldRevalidate({currentUrl:new URL(i.pathname+i.search+i.hash,window.origin),currentParams:n[0]?.params||{},nextUrl:new URL(e,window.origin),nextParams:t.params,defaultShouldRevalidate:!0});if(typeof r==`boolean`)return r}return!0}):[]}function Jn(e,t,{includeHydrateFallback:n}={}){return Yn(e.map(e=>{let r=t.routes[e.route.id];if(!r)return[];let i=[r.module];return r.clientActionModule&&(i=i.concat(r.clientActionModule)),r.clientLoaderModule&&(i=i.concat(r.clientLoaderModule)),n&&r.hydrateFallbackModule&&(i=i.concat(r.hydrateFallbackModule)),r.imports&&(i=i.concat(r.imports)),i}).flat(1))}function Yn(e){return[...new Set(e)]}function Xn(e){let t={},n=Object.keys(e).sort();for(let r of n)t[r]=e[r];return t}function Zn(e,t){let n=new Set,r=new Set(t);return e.reduce((e,i)=>{if(t&&!Wn(i)&&i.as===`script`&&i.href&&r.has(i.href))return e;let a=JSON.stringify(Xn(i));return n.has(a)||(n.add(a),e.push({key:a,link:i})),e},[])}function Qn(){let e=F.useContext(Nt);return Vn(e,`You must render this element inside a <DataRouterContext.Provider> element`),e}function $n(){let e=F.useContext(Pt);return Vn(e,`You must render this element inside a <DataRouterStateContext.Provider> element`),e}var er=F.createContext(void 0);er.displayName=`FrameworkContext`;function tr(){let e=F.useContext(er);return Vn(e,`You must render this element inside a <HydratedRouter> element`),e}function nr(e,t){let n=F.useContext(er),[r,i]=F.useState(!1),[a,o]=F.useState(!1),{onFocus:s,onBlur:c,onMouseEnter:l,onMouseLeave:u,onTouchStart:d}=t,f=F.useRef(null);F.useEffect(()=>{if(e===`render`&&o(!0),e===`viewport`){let e=new IntersectionObserver(e=>{e.forEach(e=>{o(e.isIntersecting)})},{threshold:.5});return f.current&&e.observe(f.current),()=>{e.disconnect()}}},[e]),F.useEffect(()=>{if(r){let e=setTimeout(()=>{o(!0)},100);return()=>{clearTimeout(e)}}},[r]);let p=()=>{i(!0)},m=()=>{i(!1),o(!1)};return n?e===`intent`?[a,f,{onFocus:rr(s,p),onBlur:rr(c,m),onMouseEnter:rr(l,p),onMouseLeave:rr(u,m),onTouchStart:rr(d,p)}]:[a,f,{}]:[!1,f,{}]}function rr(e,t){return n=>{e&&e(n),n.defaultPrevented||t(n)}}function ir({page:e,...t}){let n=It(),{nonce:r}=tr(),{router:i}=Qn(),a=F.useMemo(()=>Ke(i.routes,e,i.basename),[i.routes,e,i.basename]);return a?(t.nonce==null&&r&&(t={...t,nonce:r}),n?F.createElement(or,{page:e,matches:a,...t}):F.createElement(sr,{page:e,matches:a,...t})):null}function ar(e){let{manifest:t,routeModules:n}=tr(),[r,i]=F.useState([]);return F.useEffect(()=>{let r=!1;return Kn(e,t,n).then(e=>{r||i(e)}),()=>{r=!0}},[e,t,n]),r}function or({page:e,matches:t,...n}){let r=Q(),{future:i}=tr(),{basename:a}=Qn(),o=F.useMemo(()=>{if(e===r.pathname+r.search+r.hash)return[];let n=Hn(e,a,i.v8_trailingSlashAwareDataRequests,`rsc`),o=!1,s=[];for(let e of t)typeof e.route.shouldRevalidate==`function`?o=!0:s.push(e.route.id);return o&&s.length>0&&n.searchParams.set(`_routes`,s.join(`,`)),[n.pathname+n.search]},[a,i.v8_trailingSlashAwareDataRequests,e,r,t]);return F.createElement(F.Fragment,null,o.map(e=>F.createElement(`link`,{key:e,rel:`prefetch`,as:`fetch`,href:e,...n})))}function sr({page:e,matches:t,...n}){let r=Q(),{future:i,manifest:a,routeModules:o}=tr(),{basename:s}=Qn(),{loaderData:c,matches:l}=$n(),u=F.useMemo(()=>qn(e,t,l,a,r,`data`),[e,t,l,a,r]),d=F.useMemo(()=>qn(e,t,l,a,r,`assets`),[e,t,l,a,r]),f=F.useMemo(()=>{if(e===r.pathname+r.search+r.hash)return[];let n=new Set,l=!1;if(t.forEach(e=>{let t=a.routes[e.route.id];t&&t.hasLoader&&(!u.some(t=>t.route.id===e.route.id)&&e.route.id in c&&o[e.route.id]?.shouldRevalidate||t.hasClientLoader?l=!0:n.add(e.route.id))}),n.size===0)return[];let d=Hn(e,s,i.v8_trailingSlashAwareDataRequests,`data`);return l&&n.size>0&&d.searchParams.set(`_routes`,t.filter(e=>n.has(e.route.id)).map(e=>e.route.id).join(`,`)),[d.pathname+d.search]},[s,i.v8_trailingSlashAwareDataRequests,c,r,a,u,t,e,o]),p=F.useMemo(()=>Jn(d,a),[d,a]),m=ar(d);return F.createElement(F.Fragment,null,f.map(e=>F.createElement(`link`,{key:e,rel:`prefetch`,as:`fetch`,href:e,...n})),p.map(e=>F.createElement(`link`,{key:e,rel:`modulepreload`,href:e,...n})),m.map(({key:e,link:t})=>F.createElement(`link`,{key:e,nonce:n.nonce,...t,crossOrigin:t.crossOrigin??n.crossOrigin})))}function cr(...e){return t=>{e.forEach(e=>{typeof e==`function`?e(t):e!=null&&(e.current=t)})}}F.Component;var lr=typeof window<`u`&&window.document!==void 0&&window.document.createElement!==void 0;try{lr&&(window.__reactRouterVersion=`7.18.5`)}catch{}function ur({basename:e,children:t,useTransitions:n,window:r}){let i=F.useRef();i.current??(i.current=Ve({window:r,v5Compat:!0}));let a=i.current,[o,s]=F.useState({action:a.action,location:a.location}),c=F.useCallback(e=>{n===!1?s(e):F.startTransition(()=>s(e))},[n]);return F.useLayoutEffect(()=>a.listen(c),[a,c]),F.createElement(Tn,{basename:e,children:t,location:o.location,navigationType:o.action,navigator:a,useTransitions:n})}var dr=F.forwardRef(function({onClick:e,discover:t=`render`,prefetch:n=`none`,relative:r,reloadDocument:i,replace:a,mask:o,state:s,target:c,to:l,preventScrollReset:u,viewTransition:d,defaultShouldRevalidate:f,...p},m){let{basename:h,navigator:g,useTransitions:_}=F.useContext(X),v=typeof l==`string`&&ze.test(l),y=Ct(l,h);l=y.to;let b=qt(l,{relative:r}),x=Q(),S=null;if(o){let e=mt(o,[],x.mask?x.mask.pathname:`/`,!0);h!==`/`&&(e.pathname=e.pathname===`/`?h:J([h,e.pathname])),S=g.createHref(e)}let[C,w,ee]=nr(n,p),T=gr(l,{replace:a,mask:o,state:s,target:c,preventScrollReset:u,relative:r,viewTransition:d,defaultShouldRevalidate:f,useTransitions:_});function E(t){e&&e(t),t.defaultPrevented||T(t)}let D=!(y.isExternal||i),te=F.createElement(`a`,{...p,...ee,href:(D?S:void 0)||y.absoluteURL||b,onClick:D?E:e,ref:cr(m,w),target:c,"data-discover":!v&&t===`render`?`true`:void 0});return C&&!v?F.createElement(F.Fragment,null,te,F.createElement(ir,{page:b})):te});dr.displayName=`Link`;var fr=F.forwardRef(function({"aria-current":e=`page`,caseSensitive:t=!1,className:n=``,end:r=!1,style:i,to:a,viewTransition:o,children:s,...c},l){let u=tn(a,{relative:c.relative}),d=Q(),f=F.useContext(Pt),{navigator:p,basename:m}=F.useContext(X),h=f!=null&&xr(u)&&o===!0,g=p.encodeLocation?p.encodeLocation(u).pathname:u.pathname,_=d.pathname,v=f&&f.navigation&&f.navigation.location?f.navigation.location.pathname:null;t||(_=_.toLowerCase(),v=v?v.toLowerCase():null,g=g.toLowerCase()),v&&m&&(v=q(v,m)||v);let y=g!==`/`&&g.endsWith(`/`)?g.length-1:g.length,b=_===g||!r&&_.startsWith(g)&&_.charAt(y)===`/`,x=v!=null&&(v===g||!r&&v.startsWith(g)&&v.charAt(g.length)===`/`),S={isActive:b,isPending:x,isTransitioning:h},C=b?e:void 0,w;w=typeof n==`function`?n(S):[n,b?`active`:null,x?`pending`:null,h?`transitioning`:null].filter(Boolean).join(` `);let ee=typeof i==`function`?i(S):i;return F.createElement(dr,{...c,"aria-current":C,className:w,ref:l,style:ee,to:a,viewTransition:o},typeof s==`function`?s(S):s)});fr.displayName=`NavLink`;var pr=F.forwardRef(({discover:e=`render`,fetcherKey:t,navigate:n,reloadDocument:r,replace:i,state:a,method:o=On,action:s,onSubmit:c,relative:l,preventScrollReset:u,viewTransition:d,defaultShouldRevalidate:f,...p},m)=>{let{useTransitions:h}=F.useContext(X),g=yr(),_=br(s,{relative:l}),v=o.toLowerCase()===`get`?`get`:`post`,y=typeof s==`string`&&ze.test(s);return F.createElement(`form`,{ref:m,method:v,action:_,onSubmit:r?c:e=>{if(c&&c(e),e.defaultPrevented)return;e.preventDefault();let r=e.nativeEvent.submitter,s=r?.getAttribute(`formmethod`)||o,p=()=>g(r||e.currentTarget,{fetcherKey:t,method:s,navigate:n,replace:i,state:a,relative:l,preventScrollReset:u,viewTransition:d,defaultShouldRevalidate:f});h&&n!==!1?F.startTransition(()=>p()):p()},...p,"data-discover":!y&&e===`render`?`true`:void 0})});pr.displayName=`Form`;function mr(e){return`${e} must be used within a data router.  See https://reactrouter.com/en/main/routers/picking-a-router.`}function hr(e){let t=F.useContext(Nt);return z(t,mr(e)),t}function gr(e,{target:t,replace:n,mask:r,state:i,preventScrollReset:a,relative:o,viewTransition:s,defaultShouldRevalidate:c,useTransitions:l}={}){let u=Zt(),d=Q(),f=tn(e,{relative:o});return F.useCallback(p=>{if(Fn(p,t)){p.preventDefault();let t=n===void 0?H(d)===H(f):n,m=()=>u(e,{replace:t,mask:r,state:i,preventScrollReset:a,relative:o,viewTransition:s,defaultShouldRevalidate:c});l?F.startTransition(()=>m()):m()}},[d,u,f,n,r,i,t,e,a,o,s,c,l])}var _r=0,vr=()=>`__${String(++_r)}__`;function yr(){let{router:e}=hr(`useSubmit`),{basename:t}=F.useContext(X),n=_n(),r=e.fetch,i=e.navigate;return F.useCallback(async(e,a={})=>{let{action:o,method:s,encType:c,formData:l,body:u}=Bn(e,t);if(a.navigate===!1){let e=a.fetcherKey||vr();await r(e,n,a.action||o,{defaultShouldRevalidate:a.defaultShouldRevalidate,preventScrollReset:a.preventScrollReset,formData:l,body:u,formMethod:a.method||s,formEncType:a.encType||c,flushSync:a.flushSync})}else await i(a.action||o,{defaultShouldRevalidate:a.defaultShouldRevalidate,preventScrollReset:a.preventScrollReset,formData:l,body:u,formMethod:a.method||s,formEncType:a.encType||c,replace:a.replace,state:a.state,fromRouteId:n,flushSync:a.flushSync,viewTransition:a.viewTransition})},[r,i,t,n])}function br(e,{relative:t}={}){let{basename:n}=F.useContext(X),r=F.useContext(Z);z(r,`useFormAction must be used inside a RouteContext`);let[i]=r.matches.slice(-1),a={...tn(e||`.`,{relative:t})},o=Q();if(e==null){a.search=o.search;let e=new URLSearchParams(a.search),t=e.getAll(`index`);if(t.some(e=>e===``)){e.delete(`index`),t.filter(e=>e).forEach(t=>e.append(`index`,t));let n=e.toString();a.search=n?`?${n}`:``}}return(!e||e===`.`)&&i.route.index&&(a.search=a.search?a.search.replace(/^\?/,`?index&`):`?index`),n!==`/`&&(a.pathname=a.pathname===`/`?n:J([n,a.pathname])),H(a)}function xr(e,{relative:t}={}){let n=F.useContext(Lt);z(n!=null,"`useViewTransitionState` must be used within `react-router-dom`'s `RouterProvider`.  Did you accidentally import `RouterProvider` from `react-router`?");let{basename:r}=hr(`useViewTransitionState`),i=tn(e,{relative:t});if(!n.isTransitioning)return!1;let a=q(n.currentLocation.pathname,r)||n.currentLocation.pathname,o=q(n.nextLocation.pathname,r)||n.nextLocation.pathname;return at(i.pathname,o)!=null||at(i.pathname,a)!=null}var $=o(),Sr=()=>(0,$.jsx)(Cn,{}),Cr=n(t()),wr=n(a()),Tr=`solspace-calendar-hidden-calendars`,Er={day:`timeGridDay`,week:`timeGridWeek`,month:`dayGridMonth`,year:`calendarYear`,agenda:`listMonth`},Dr=()=>{let e=window.location.pathname.split(`/`).filter(Boolean).at(-1);return e&&Er[e]||null},Or=e=>Object.entries(Er).find(([,t])=>t===e)?.[0]??`month`,kr=(e=`month`,t)=>{let n=(0,F.useMemo)(()=>{let e=Object.keys(Er),n=e.filter(e=>!t||t.includes(e));return(n.length?n:e).map(e=>Er[e])},[t]),r=(0,F.useCallback)(t=>n.includes(t)?t:n.includes(Er[e])?Er[e]:n.includes(`dayGridMonth`)?`dayGridMonth`:n[0],[e,n]),[i,a]=(0,F.useState)(()=>r(Dr()||Er[e]||`dayGridMonth`)),[o,s]=(0,F.useState)(!1);return(0,F.useEffect)(()=>{s(!0)},[]),{view:i,setView:e=>{a(r(e)),s(!0)},isReady:o,enabledViews:n,resolveView:r}},Ar=()=>{let[e,t]=pe(Tr,[]);return{hiddenCalendarIds:e,toggleCalendarVisibility:e=>{t(t=>t.includes(e)?t.filter(t=>t!==e):[...t,e])}}},jr=(e,t)=>{let n=t??Dr(),r=n?`/${Or(n)}`:``,i=new URL(Craft.getCpUrl(`calendar/${g(e)}${r}`),window.location.origin);i.search=window.location.search,i.toString()!==window.location.href&&history.pushState(`data`,``,i.toString())},Mr=`prev,today,datepicker,next`,Nr=(e,{datePickerButton:t})=>({prev:{text:Craft.t(`calendar`,`Previous`),icon:`chevron-left`,click:()=>{e.prev(),jr(e.getDate())}},next:{text:Craft.t(`calendar`,`Next`),icon:`chevron-right`,click:()=>{e.next(),jr(e.getDate())}},datepicker:t}),Pr=(e,t,n)=>{let{weekStartDay:r}=l(),i=(0,F.useRef)(null),[a,o]=(0,F.useState)(!1),[s,c]=(0,F.useState)(null),[u,d]=(0,F.useState)(null),f=(0,F.useCallback)(()=>{o(!1),c(null)},[]);(0,F.useEffect)(()=>{if(!a)return;let e=e=>{let t=e.target;i.current?.contains(t)||t.closest(`.fc-datepicker-button`)||f()},t=e=>{e.key===`Escape`&&f()};return window.addEventListener(`mousedown`,e),window.addEventListener(`keydown`,t),()=>{window.removeEventListener(`mousedown`,e),window.removeEventListener(`keydown`,t)}},[f,a]);let p=(0,F.useCallback)(t=>{if(!t)return;let n=_(t);jr(n),e.gotoDate(n),d(t),f()},[f,e]),m=(0,F.useCallback)((t,n)=>{let{bottom:r,right:i}=n.getBoundingClientRect();d(C(e.getDate())),o(e=>!e),c({top:r+8,left:i})},[e]);return{dateSelector:a&&s?(0,$.jsx)(Fr,{view:t,agendaRange:n,popoverRef:i,position:s,selectedDate:u,weekStartDay:r,onDateSelect:p}):null,datePickerButton:{text:Craft.t(`calendar`,`Pick a Date`),icon:`datepicker`,click:m}}},Fr=({view:e,agendaRange:t,popoverRef:n,position:r,selectedDate:i,weekStartDay:a,onDateSelect:o})=>{let s=e===`timeGridWeek`||e===`listMonth`&&t===`week`,c=e===`calendarYear`||e===`listMonth`&&t===`year`,l=e===`dayGridMonth`||e===`listMonth`&&!s&&!c;return(0,$.jsx)(`div`,{ref:n,className:`fc-datepicker-popover`,style:{top:r.top,left:r.left},children:(0,$.jsx)(fe,{...v(),inline:!0,selected:i,onChange:o,showMonthDropdown:!0,showYearDropdown:!0,dropdownMode:`select`,calendarStartDay:a,showWeekPicker:s,showWeekNumbers:s,showMonthYearPicker:l,showYearPicker:c})})},Ir=`calendar:schedule-history-reset`,Lr=e=>{let[t,n]=(0,F.useState)([]),[r,i]=(0,F.useState)([]),[a,o]=(0,F.useState)(!1),s=(0,F.useRef)(!1),c=(0,F.useCallback)(()=>{n([]),i([])},[]);(0,F.useEffect)(()=>(window.addEventListener(Ir,c),()=>window.removeEventListener(Ir,c)),[c]);let l=(0,F.useCallback)(e=>{n(t=>[...t,e].slice(-50)),i([])},[]),u=(0,F.useCallback)(async e=>{if(s.current)return!1;s.current=!0,o(!0);try{return await e()}finally{s.current=!1,o(!1)}},[]);return{add:l,run:u,replay:(0,F.useCallback)(async a=>{let o=(a===`undo`?t:r).at(-1);o&&await u(async()=>await Oe(o,a)?(a===`undo`?(n(e=>e.slice(0,-1)),i(e=>[...e,o])):(i(e=>e.slice(0,-1)),n(e=>[...e,o])),e(),!0):!1)},[t,r,u,e]),clear:c,busy:a,canUndo:t.length>0,canRedo:r.length>0}},Rr=e.div`
  display: flex;
  align-items: center;
  overflow: hidden;
  border-radius: var(--medium-border-radius, 4px);
  background: var(--button-bg);
`,zr=e.button`
  display: flex;
  align-items: center;
  justify-content: center;
  width: 39px;
  height: 34px;
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--button-text-color);
  cursor: pointer;
  & + & { border-inline-start: 1px solid var(--border-hairline-medium); }
  &:hover:not(:disabled) { background: var(--button-bg--hover); }
  &:active:not(:disabled) { background: var(--button-bg--active); }
  &:focus-visible { outline: 2px solid var(--focus-ring-color, var(--link-color)); outline-offset: -2px; }
  &:disabled { color: var(--light-text-color); opacity: 0.65; cursor: default; }
`,Br=({canUndo:e,canRedo:t,disabled:n,onReplay:r})=>((0,F.useEffect)(()=>{let i=i=>{if(n||i.defaultPrevented||i.altKey||!(i.metaKey||i.ctrlKey))return;let a=i.target;if(a instanceof HTMLElement&&a.closest(`input, textarea, select, [contenteditable]:not([contenteditable=false]), [role=textbox]`)||document.querySelector(`.modal:not(.hidden), .cp-screen-slideout:not(.hidden)`))return;let o=i.key.toLowerCase(),s=o===`z`?i.shiftKey?`redo`:`undo`:o===`y`&&i.ctrlKey?`redo`:null;s&&(s===`undo`?e:t)&&(i.preventDefault(),r(s))};return document.addEventListener(`keydown`,i),()=>document.removeEventListener(`keydown`,i)},[e,t,n,r]),(0,$.jsx)(Rr,{role:`group`,"aria-label":s(`Event history`),children:[`undo`,`redo`].map(i=>(0,$.jsx)(zr,{type:`button`,disabled:n||!(i===`undo`?e:t),title:s(i===`undo`?`Undo`:`Redo`),"aria-label":s(i===`undo`?`Undo`:`Redo`),onClick:()=>r(i),children:(0,$.jsx)(`svg`,{viewBox:`0 0 96 80`,width:`18`,height:`16`,"aria-hidden":`true`,focusable:`false`,children:(0,$.jsx)(`g`,{transform:i===`redo`?`translate(96 0) scale(-1 1)`:void 0,children:(0,$.jsx)(`path`,{fill:`currentColor`,d:`M37 1 1 30l36 29V41h18c15 0 23 8 23 22 0 6-2 11-5 16 12-8 19-19 19-31 0-20-14-31-37-31H37V1Z`})})})},i))})),Vr=()=>new URL(window.location.href).searchParams.get(`search`)?.trim()??``,Hr=({initialSearch:e,onSearchChange:t})=>{let[n,r]=(0,F.useState)(e),i=(0,F.useId)(),a=(0,F.useRef)(null);(0,F.useEffect)(()=>{let e=setTimeout(()=>t(n.trim()),250);return()=>clearTimeout(e)},[n,t]);let o=()=>{r(``),t(``),a.current?.focus()};return(0,$.jsx)(Ne,{children:(0,$.jsxs)(`div`,{className:`calendar-search-toolbar`,children:[(0,$.jsxs)(`div`,{className:`calendar-search-input`,children:[(0,$.jsx)(`span`,{className:`calendar-search-icon`,"data-icon":`search`,"aria-hidden":`true`}),(0,$.jsx)(`input`,{type:`search`,ref:a,className:`text fullwidth`,"aria-label":s(`Search events`),"aria-describedby":i,placeholder:Craft.t(`app`,`Search`),value:n,onChange:e=>r(e.target.value),onKeyDown:e=>{e.key===`Escape`&&n&&(e.stopPropagation(),o())}}),n&&(0,$.jsx)(`button`,{type:`button`,className:`calendar-search-clear`,"aria-label":s(`Clear search`),"data-icon":`remove`,onClick:o})]}),(0,$.jsx)(`span`,{id:i,className:`visually-hidden`,children:s(`Searches events in the displayed date range.`)})]})})},Ur=(e,t,n)=>new Date(Date.UTC(e,t,n)),Wr=e=>{let t=new Map;for(let n of e){let e=n.range.start,r=Ur(e.getUTCFullYear(),e.getUTCMonth(),e.getUTCDate());for(;r<n.range.end;){let e=h(r),i=t.get(e)??[];i.push(n),t.set(e,i),r.setUTCDate(r.getUTCDate()+1)}}for(let e of t.values())e.sort((e,t)=>Number(t.def.allDay)-Number(e.def.allDay)||(e.instance?.range.start.getTime()??0)-(t.instance?.range.start.getTime()??0)||e.def.title.localeCompare(t.def.title));return t},Gr=e=>e.def.extendedProps.calendarColor||e.ui.backgroundColor||`#607d9f`,Kr=e=>{let t=new Map;for(let n of e){let e=!!n.def.extendedProps.cancelled,r=Gr(n),i=e?`cancelled`:String(n.def.extendedProps.calendar??r);t.set(i,{color:r,cancelled:e})}return Array.from(t.entries())},qr=({content:e,disabled:t,loading:n,error:r,search:i,onDateSelect:a,onMonthSelect:o,onEventSelect:c})=>{let{language:u,weekStartDay:d,formats:f}=l(),{showPopover:m,hidePopover:g}=p(),_=(0,F.useRef)(void 0),v=e.dateProfile.currentRange.start.getUTCFullYear(),y=(0,F.useMemo)(()=>Wr(ee(e,!0)),[e]),x=(0,F.useMemo)(()=>new Intl.DateTimeFormat(u,{month:`long`,timeZone:`UTC`}),[u]),S=(0,F.useMemo)(()=>new Intl.DateTimeFormat(u,{weekday:`narrow`,timeZone:`UTC`}),[u]),C=Array.from({length:7},(e,t)=>Ur(2023,0,1+d+t)),w=h(new Date);(0,F.useEffect)(()=>()=>{clearTimeout(_.current),g()},[g]),(0,F.useEffect)(()=>{clearTimeout(_.current),g()},[g,e.eventStore,v,t,n]);let T=(e,r,i)=>{t||n||!r.length||m((0,$.jsx)(N,{date:e,language:u,formats:f,events:r.map(e=>({id:e.def.publicId||e.def.defId,title:e.def.title,start:(e.instance?.range??e.range).start,end:(e.instance?.range??e.range).end,allDay:e.def.allDay,color:Gr(e),cancelled:e.def.extendedProps.cancelled,calendarName:e.def.extendedProps.calendarName,overlapCount:e.def.extendedProps.overlaps?.count})),anchor:i,onEventSelect:c}),i,{position:[`bottom`,`top`,`right`,`left`],closeDelayMs:300})};return(0,$.jsxs)(Fe,{children:[(0,$.jsx)(`div`,{className:`calendar-year-grid`,children:Array.from({length:12},(e,n)=>{let r=Ur(v,n,1),i=x.format(r),c=(r.getUTCDay()-d+7)%7,l=Ur(v,n+1,0).getUTCDate();return(0,$.jsxs)(`section`,{className:`calendar-year-month`,"aria-label":i,children:[(0,$.jsx)(`h3`,{children:(0,$.jsx)(`button`,{type:`button`,disabled:t,onClick:()=>o(r),children:i})}),(0,$.jsx)(`div`,{className:`calendar-year-weekdays`,"aria-hidden":`true`,children:C.map(e=>(0,$.jsx)(`span`,{children:S.format(e)},e.getUTCDay()))}),(0,$.jsx)(`div`,{className:`calendar-year-days`,children:Array.from({length:42},(e,r)=>{let i=r-c+1;if(i<1||i>l)return(0,$.jsx)(`span`,{},r);let o=Ur(v,n,i),d=h(o),f=y.get(d)??[],p=Kr(f),m=o.toLocaleDateString(u,{dateStyle:`full`,timeZone:`UTC`}),x=s(f.length===1?`{count} event`:`{count} events`,{count:f.length}),S=f.filter(e=>e.def.extendedProps.cancelled).length;return(0,$.jsxs)(`button`,{type:`button`,className:b(`calendar-year-day`,{"is-today":d===w,"has-events":f.length>0}),"data-date":d,"aria-label":`${m}, ${x}${S?`, ${s(`Cancelled`)}: ${S}`:``}`,"aria-current":d===w?`date`:void 0,disabled:t,onClick:()=>{clearTimeout(_.current),a(o)},onMouseEnter:e=>{let t=e.currentTarget;clearTimeout(_.current),_.current=setTimeout(()=>T(o,f,t),300)},onMouseLeave:()=>clearTimeout(_.current),onFocus:e=>{clearTimeout(_.current),T(o,f,e.currentTarget)},onBlur:e=>{e.relatedTarget instanceof HTMLElement&&e.relatedTarget.closest(`[data-calendar-year-preview]`)||g()},children:[(0,$.jsx)(`span`,{className:`calendar-year-day-number`,children:i}),(0,$.jsxs)(`span`,{className:`calendar-year-markers`,"aria-hidden":`true`,children:[p.slice(0,3).map(([e,t])=>(0,$.jsx)(`span`,{className:b(`calendar-year-dot`,{"is-cancelled":t.cancelled}),style:{backgroundColor:t.color}},e)),p.length>3&&(0,$.jsx)(`span`,{className:`calendar-year-more`,children:`+`})]})]},r)})})]},n)})}),(0,$.jsxs)(`div`,{className:`calendar-year-footer`,children:[(0,$.jsx)(`span`,{role:`status`,children:!r&&(n||y.size===0)&&s(n?`Loading events…`:i?`No matching events in this date range.`:`No events in this date range.`)}),(0,$.jsxs)(`span`,{className:`calendar-year-legend`,children:[(0,$.jsx)(`span`,{className:`calendar-year-dot is-cancelled`,"aria-hidden":`true`}),s(`Cancelled`)]})]})]})},Jr=e.div`
  position: relative;
  width: max-content;
  max-width: min(360px, calc(100vw - 32px));
  box-sizing: border-box;
  padding: 15px;
  overflow-wrap: anywhere;

  .btn:not(.action-btn) {
    max-width: 100%;
    height: auto;
    white-space: normal;
    overflow-wrap: anywhere;
  }

  hr {
    margin: 15px 0;
  }

  h3,
  p {
    text-align: center;
  }

  .calendar-label {
    display: flex;
    align-items: center;
    gap: 7px;
    margin: 0;
    color: var(--gray-600);
    font-size: 14px;
    font-weight: 500;
    line-height: 1.2;
  }

  .event-title {
    margin: 0 0 6px;
    padding-inline-end: 28px;
    font-size: 18px;
    line-height: 24px;
  }

  h1.is-cancelled {
    text-decoration: line-through;
  }

  .occurrence-status {
    margin: 12px 0 0;
    padding: 8px 10px;
    border: 1px solid;
    border-radius: var(--radius-sm);
    font-size: 13px;
    line-height: 1.4;
  }

  .occurrence-status.is-edited {
    display: flex;
    align-items: flex-start;
    gap: 6px;
    ${te};
    border-color: color-mix(in srgb, currentColor 40%, var(--calendar-popover-bg));
    background: color-mix(in srgb, currentColor 12%, var(--calendar-popover-bg));

    > svg {
      flex: none;
      margin-block-start: 2px;
    }
  }

  .occurrence-status.is-cancelled {
    border-color: var(--border-warning);
    background: var(--bg-warning);
    color: var(--fg-warning);
  }

  .occurrence-status.is-disabled {
    border-color: var(--gray-200);
    background: var(--gray-050);
    color: var(--gray-700);
  }

  .calendar-label-dot {
    display: inline-block;
    width: 10px;
    height: 10px;
    flex: 0 0 10px;
    border-radius: 50%;
  }

  .event-details {
    display: grid;
    gap: 8px;
    margin: 12px 0 0;
    line-height: 1.4;
  }

  .event-details dt {
    font-weight: 600;
  }

  .event-details > div {
    min-width: 0;
  }

  .event-details dd {
    margin: 2px 0 0;
    color: var(--gray-600);
    overflow: hidden;
  }

  .event-location {
    white-space: nowrap;
    text-overflow: ellipsis;
  }

  .event-description {
    display: -webkit-box;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 2;
  }
`,Yr=e.div`
  display: flex;
  flex-wrap: wrap;
  align-items: stretch;
  justify-content: flex-end;
  gap: 8px;

  && .btn.action-btn {
    width: 40px;
    min-height: var(--input-height, 34px);
    height: auto;
    padding: 0;
    border: 1px solid var(--gray-200);
    background: var(--gray-050);

    &:hover:not(:disabled) {
      border-color: var(--gray-300);
      background: var(--gray-100);
    }

    &:active:not(:disabled),
    &.active {
      border-color: var(--gray-300);
      background: var(--gray-100);
    }
  }
`,Xr=e.button`
  && {
    position: absolute;
    top: 12px;
    inset-inline-end: 12px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 24px;
    height: 24px;
    padding: 0;
    border: 0;
    background: transparent;
    color: var(--gray-600);
    cursor: pointer;
  }

  &::before {
    color: inherit;
    font-size: 16px;
  }

  &:hover:not(:disabled) {
    color: var(--link-color);
  }

  &:focus-visible {
    outline: 2px solid var(--link-color);
    outline-offset: 2px;
  }

  &:disabled {
    opacity: .5;
    cursor: default;
  }
`,Zr={move:`You are moving an event.`,resize:`You are changing an event’s length.`,delete:`You are deleting an event.`},Qr={move:`Which occurrences do you want to move?`,resize:`Which occurrences do you want to change?`,delete:`Which occurrences do you want to delete?`},$r={occurrence:`Only this occurrence`,following:`This and following`,series:`All occurrences`},ei=({action:e,onSelect:t,onCancel:n})=>{let{hidePopover:r}=p(),[i,a]=(0,F.useState)(null),o=(0,F.useRef)(!0),c=(0,F.useRef)(!1),l=i!==null;(0,F.useEffect)(()=>()=>{o.current=!1,c.current||n?.()},[]);let u=(0,F.useCallback)(()=>{l||r()},[r,l]);me(`keydown`,e=>{e.key===`Escape`&&u()});let d=async e=>{if(!l){c.current=!0,a(e);try{await t(e)&&r()}finally{o.current&&a(null)}}};return(0,$.jsxs)(Jr,{children:[(0,$.jsx)(`h3`,{children:s(Zr[e])}),(0,$.jsx)(`p`,{children:s(Qr[e])}),(0,$.jsx)(`hr`,{}),(0,$.jsxs)(P,{$direction:`column`,$alignItems:`center`,$gap:8,children:[[`occurrence`,`following`,`series`].map(e=>(0,$.jsx)(`button`,{type:`button`,className:b(`btn small`,e===`occurrence`&&`submit`,l&&`disabled`),disabled:l,onClick:()=>d(e),children:s(i===e?`Processing...`:$r[e])},e)),(0,$.jsx)(`button`,{type:`button`,className:b(`btn small`,l&&`disabled`),disabled:l,onClick:u,children:s(`Cancel`)})]})]})},ti=({actions:e,disabled:t})=>{let{eventActionIcons:n}=l(),{keepPopoverOpen:r}=p(),i=(0,F.useRef)(null),a=(0,F.useRef)({actions:e,disabled:t}),o=JSON.stringify(e.map(({label:e,destructive:t,icon:r,color:i})=>({label:e,destructive:t,icon:r?n?.[r]:void 0,color:i})));return(0,F.useEffect)(()=>{a.current={actions:e,disabled:t}},[e,t]),(0,F.useEffect)(()=>{let e=i.current;if(!e)return;let t=document.createElement(`div`);t.className=`menu menu--disclosure calendar-event-action-menu`,t.setAttribute(`aria-label`,s(`More actions`));let n=document.createElement(`ul`);t.append(n),JSON.parse(o).forEach((e,r)=>{e.destructive&&r>0&&(t.append(document.createElement(`hr`)),n=document.createElement(`ul`),t.append(n));let i=document.createElement(`li`),a=document.createElement(`a`);if(a.className=`menu-item`,e.icon){let t=document.createElement(`span`);t.className=e.color?`icon ${e.color}`:`icon`,t.setAttribute(`aria-hidden`,`true`),t.innerHTML=e.icon,a.append(t)}let o=document.createElement(`span`);o.className=`menu-item-label`,o.textContent=e.label,a.append(o),a.dataset.action=String(r),e.destructive&&a.classList.add(`error`),i.append(a),n.append(i)}),e.after(t);let c=new Garnish.MenuBtn(e,{onOptionSelect:e=>{a.current.disabled||(c.hideMenu(),a.current.actions[Number(e.dataset.action)]?.onSelect())}});c.menu.on(`show`,r);let l=t=>{t.key===`Escape`&&c.showingMenu&&(t.preventDefault(),t.stopPropagation(),c.hideMenu(),e.focus())};return document.addEventListener(`keydown`,l,!0),()=>{document.removeEventListener(`keydown`,l,!0),c.hideMenu(),c.destroy(),t.remove()}},[o,r]),(0,$.jsx)(`button`,{ref:i,type:`button`,className:`btn menubtn action-btn`,disabled:t,"aria-label":s(`More actions`),title:s(`More actions`)})},ni=({fcEvent:e})=>{let{hidePopover:t,showPopover:n}=p(),{currentSiteId:r,formats:i}=l(),[a,o]=(0,F.useState)(!1),[c,u]=(0,F.useState)(!1),[d,f]=(0,F.useState)(!1),[m,h]=(0,F.useState)(!1),g=a||c||d||m;me(`keydown`,e=>{e.key===`Escape`&&t()});let _=e.event,v=_.extendedProps.canEdit===!0,{end:S,allDay:w}=_,ee=_.extendedProps.calendarName,T=typeof _.extendedProps.location==`string`?_.extendedProps.location.trim():``,E=typeof _.extendedProps.description==`string`?_.extendedProps.description.trim():``,D=_.extendedProps.calendarColor??_.backgroundColor??_.borderColor??`#607d9f`,te=(0,F.useMemo)(()=>w?ue(S,1):S,[w,S]),ne=!!_.extendedProps.rrule,re=ne?Ie(Le(_.extendedProps.rrule,_.start.getTime()/1e3)):null,O=Ee(String(_.id)),ie=_.allDay?`PP`:`PPp`,ae=_.extendedProps.enabled===!1,k=!!_.extendedProps.cancelled,oe=!!_.extendedProps.isEdited,se=!!_.extendedProps.hasOverride,ce=()=>e.view.calendar.refetchEvents(),le=()=>{O&&(t(),M({eventId:we(String(_.id)),recurrenceId:O,siteId:r,onSave:ce}))},de=async()=>{if(!O||g)return;f(!0);let e=await A({event:_,recurrenceId:O,siteId:r});e?window.location.href=e:f(!1)},fe=async()=>{if(O&&!g){u(!0);try{await xe({event:_,recurrenceId:O,cancelled:!k,siteId:r,refetchEvents:ce})&&t()}finally{u(!1)}}},pe=async()=>{if(!a){o(!0);try{await Te({event:_,scope:`series`,recurrenceId:O,siteId:r,refetchEvents:ce})&&t()}finally{o(!1)}}},he=()=>{n((0,$.jsx)(ei,{action:`delete`,onSelect:async e=>e===`occurrence`&&se&&!window.confirm(s(`This occurrence has its own changes, which are deleted with it. Delete it?`))?!1:Te({event:_,scope:e,recurrenceId:O,siteId:r,refetchEvents:ce})}),e.el)},ge=async()=>{if(g)return;h(!0);let e=await Se(_,r);e?window.location.href=e:h(!1)},_e=[{label:s(m?`Duplicating...`:`Duplicate Event`),icon:`clone-dashed`,color:`fuchsia`,onSelect:()=>void ge()}];return ne&&O&&_e.push({label:s(`Edit occurrence`),icon:`pencil`,onSelect:le},{label:s(d?`Processing...`:`Edit this and following occurrences`),icon:`calendar-pen`,onSelect:()=>void de()},{label:s(k?`Restore occurrence`:`Cancel occurrence`),icon:k?`rotate-left`:`ban`,onSelect:()=>void fe()}),_e.push({label:s(a?`Deleting...`:`Delete`),icon:`trash`,destructive:!0,onSelect:()=>{ne?he():window.confirm(s(`Are you sure you want to delete this event?`))&&pe()}}),(0,$.jsxs)(Jr,{children:[(0,$.jsx)(Xr,{type:`button`,className:`icon`,"data-icon":`remove`,"aria-label":s(`Close`),title:s(`Close`),disabled:g,onClick:t}),(0,$.jsx)(`h1`,{className:b(`event-title`,k&&`is-cancelled`),children:_.title}),ee&&(0,$.jsxs)(`div`,{className:`calendar-label`,children:[(0,$.jsx)(`span`,{className:`calendar-label-dot`,style:{backgroundColor:D},"aria-hidden":`true`}),(0,$.jsx)(`span`,{children:ee})]}),ae&&(0,$.jsx)(`div`,{className:`occurrence-status is-disabled`,children:s(`This event is disabled.`)}),(k||oe)&&(0,$.jsx)(`div`,{className:b(`occurrence-status`,k?`is-cancelled`:`is-edited`),children:k?s(`This occurrence is cancelled.`):(0,$.jsxs)($.Fragment,{children:[(0,$.jsx)(ke,{size:14}),(0,$.jsx)(`span`,{children:s(`This occurrence has its own changes.`)})]})}),(0,$.jsx)(j,{result:_.extendedProps.overlaps,formats:i}),(0,$.jsx)(`hr`,{}),(0,$.jsxs)(`div`,{children:[(0,$.jsxs)(`b`,{children:[s(`Starts`),`:`]}),` `,y(C(_.start),ie,{locale:x()}),(0,$.jsx)(`br`,{}),(0,$.jsxs)(`b`,{children:[s(`Ends`),`:`]}),` `,y(C(te),ie,{locale:x()})]}),re&&(0,$.jsxs)(`div`,{children:[(0,$.jsxs)(`b`,{children:[s(`Repeats`),`:`]}),` `,re]}),(T||E)&&(0,$.jsxs)(`dl`,{className:`event-details`,children:[T&&(0,$.jsxs)(`div`,{children:[(0,$.jsx)(`dt`,{children:s(`Location`)}),(0,$.jsx)(`dd`,{className:`event-location`,children:T})]}),E&&(0,$.jsxs)(`div`,{children:[(0,$.jsx)(`dt`,{children:s(`Description`)}),(0,$.jsx)(`dd`,{className:`event-description`,children:E})]})]}),(0,$.jsx)(`hr`,{}),(0,$.jsxs)(Yr,{children:[(0,$.jsx)(`a`,{href:_.url,className:b(`btn`,v&&`submit`,g&&`disabled`),"aria-disabled":g,onClick:e=>{g&&e.preventDefault()},children:s(v?`Edit Event`:`View Event`)}),v&&(0,$.jsx)(ti,{actions:_e,disabled:g})]})]})},ri=new Intl.DateTimeFormat(x().code,{weekday:`short`,timeZone:`UTC`}),ii=new Intl.DateTimeFormat(x().code,{day:`numeric`,timeZone:`UTC`}),ai=new Intl.DateTimeFormat(x().code,{weekday:`long`,timeZone:`UTC`}),oi=new Intl.DateTimeFormat(x().code,{month:`long`,year:`numeric`,timeZone:`UTC`}),si={dayGridMonth:{dayHeaderFormat:{weekday:`long`}},listMonth:{displayEventEnd:!0,listDayFormat:{weekday:`long`,month:`long`,day:`numeric`},listDaySideFormat:!1}},ci={closeDelayMs:300,position:[`bottom`,`top`,`right`,`left`]},li=e=>{let t=Math.floor(e/60),n=e%60;return`${String(t).padStart(2,`0`)}:${String(n).padStart(2,`0`)}:00`},ui=e=>!!(e.extendedProps?.rrule||e.extendedProps?.repeats),di=({hiddenCalendarIds:e,registerApplyAiDraft:t,selectedDate:n,onDateChange:r,miniDateSelection:i,onMiniDateSelectionHandled:a})=>{let{hidePopover:o,showPopover:s}=p(),{range:c,setRange:d}=oe(),{currentDay:f,language:m,formats:v,weekStartDay:y,overlapThresholdString:b,allDayDefault:x,eventDuration:C,timeInterval:ee,canEditEvents:E,isDragAndDropEnabled:D,isQuickCreateEnabled:te,currentSiteId:re,defaultCalendarView:ue,enabledCalendarViews:fe}=l(),{view:pe,setView:me,isReady:A,enabledViews:xe,resolveView:j}=kr(ue,fe),Se=E&&te,M=(0,F.useRef)(null),we=(0,F.useRef)(null),[Te,Oe]=(0,F.useState)(null),ke=(0,F.useRef)(c),Ne=e.join(`,`),Fe=(0,F.useRef)(null),N=(0,F.useRef)(void 0),Ie=(0,F.useRef)(!1),Le=(0,F.useRef)(0),[P,Re]=(0,F.useState)(null),[ze,I]=(0,F.useState)(null),[L,Be]=(0,F.useState)(!1),[R,Ve]=(0,F.useState)(Vr),[z,B]=(0,F.useState)(!1);(0,F.useEffect)(()=>{A&&Oe(we.current?.querySelector(`.fc-header-toolbar .fc-toolbar-chunk:first-child`)??null)},[A]);let He=(0,F.useCallback)(()=>M.current?.getApi(),[M.current]),V=(0,F.useMemo)(()=>He(),[He]),Ue=(0,F.useMemo)(()=>({alignment:`center`,position:[`right`,`left`,`bottom`,`top`]}),[]),{datePickerButton:H,dateSelector:We}=Pr(V,pe,c),U=Me(),Ge=`${Craft.t(`calendar`,`Now`)} · ${new Intl.DateTimeFormat(m,{...v.time.short.js,timeZone:`UTC`}).format(U)}`;Ae(we,He,U,Ge,new Intl.DateTimeFormat(m,{weekday:`long`,month:`long`,day:`numeric`,timeZone:`UTC`}).format(U),A),(0,F.useEffect)(()=>{if(ke.current===c)return;ke.current=c;let e=M.current?.getApi();e?.view.type===`listMonth`&&e.refetchEvents()},[c]);let Ke=(0,F.useMemo)(()=>new Set(e),[e]),qe=li(ee),Je=(0,F.useMemo)(()=>Ce(Ke,re,void 0,R),[Ke,re,R]),Ye=(0,F.useMemo)(()=>Nr(V,{datePickerButton:H}),[H,V]),W=(0,F.useCallback)(()=>{M.current?.getApi().refetchEvents()},[]),Xe=Lr(W),{add:Ze,run:Qe,busy:G}=Xe,[K,$e]=(0,F.useState)(!1),et=(0,F.useCallback)((e,t)=>{clearTimeout(N.current),o();let n=j(t);jr(e,n),M.current?.getApi().changeView(n,e)},[o,j]),tt=(0,F.useCallback)((e,t,n)=>{let r=M.current?.getApi(),i=r?.getEventById(e);!i||!r||G||K||L||s((0,$.jsx)(ni,{fcEvent:{event:i,el:t,jsEvent:n.nativeEvent,view:r.view}}),t)},[s,G,K,L]),nt=(0,F.useMemo)(()=>({...si,listMonth:{...si.listMonth,...O(c)},calendarYear:{duration:{years:1},dateAlignment:`year`,dateIncrement:{years:1},titleFormat:{year:`numeric`},content:e=>(0,$.jsx)(qr,{content:e,disabled:G||K||P!==null,loading:L,error:z,search:R,onDateSelect:e=>et(e,`timeGridDay`),onMonthSelect:e=>et(e,`dayGridMonth`),onEventSelect:tt})}}),[c,G,K,P,L,z,R,et,tt]),rt=(0,F.useCallback)(()=>{Re(null),I(null)},[]);(0,F.useEffect)(()=>{if(!A)return;let e=M.current?.getApi();e&&(Fe.current===null?Fe.current=Ne:Fe.current!==Ne&&(Fe.current=Ne,e.refetchEvents()))},[Ne,A]);let it=(0,F.useCallback)(()=>{rt(),o()},[rt,o]),at=(0,F.useCallback)(e=>{let t=M.current?.getApi();t&&Number.isFinite(e.start)&&t.gotoDate(new Date(e.start*1e3)),Re(e);let n=we.current?.querySelector(`.fc-toolbar-title`)??we.current;I(n??null)},[]);(0,F.useEffect)(()=>{t(at)},[at,t]);let ot=(0,F.useCallback)(e=>{if(e===R)return;clearTimeout(N.current),it(),Ve(e);let t=new URL(window.location.href);e?t.searchParams.set(`search`,e):t.searchParams.delete(`search`),history.replaceState(null,``,t)},[R,it]);(0,F.useEffect)(()=>{let e=M.current?.getApi();if(!e)return;let t=e.getEvents().find(e=>he(e));P?t?ge(t,P):e.addEvent(_e(P)):t?.remove()},[P]),(0,F.useEffect)(()=>{P&&ze?s((0,$.jsx)(u,{draft:P,onChange:Re,refetchEvents:W,onConfirm:rt,onCancel:it}),ze,Ue):o()},[it,rt,P,ze,o,Ue,W,s]);let st=(0,F.useCallback)(e=>{clearTimeout(N.current),o(),e.view.calendar.getEvents().find(e=>he(e))?.remove(),I(null),Re(ve(e,{allDayDefault:x,eventDuration:C})),e.view.calendar.unselect()},[x,C,o]),ct=(0,F.useCallback)(e=>{e.jsEvent.detail<2||(clearTimeout(N.current),o(),V.getEvents().find(e=>he(e))?.remove(),I(null),Re(ve({start:e.date,end:e.allDay?de(e.date,1):e.date,allDay:e.allDay},{allDayDefault:x,eventDuration:C})))},[V,x,C,o]);(0,F.useEffect)(()=>()=>clearTimeout(N.current),[]),(0,F.useEffect)(()=>{let e=M.current?.getApi();if(!e||!i)return;let t=j(e.view.type===`listMonth`?`listMonth`:`timeGridDay`);e.changeView(t,i),jr(i,t),a()},[i,a,j]),(0,F.useEffect)(()=>{let e=M.current?.getApi();e&&h(e.getDate())!==h(n)&&e.gotoDate(n)},[n]);let q=(0,F.useCallback)(()=>clearTimeout(N.current),[]),lt=(0,F.useCallback)(()=>{Ie.current=!0,clearTimeout(N.current),o()},[o]),ut=(0,F.useCallback)(()=>{Ie.current=!1},[]),dt=(0,F.useCallback)(e=>{je(e),he(e.event)&&I(e.el)},[]),ft=(0,F.useCallback)(e=>{he(e.event)&&I(t=>t===e.el?null:t)},[]),pt=(0,F.useCallback)((e,t)=>{if(he(t.event)||G){t.revert();return}let n=async n=>{let r={event:t.event,recurrenceId:Ee(String(t.event.id)),scope:n,siteId:re,refetchEvents:W,revert:t.revert,onHistoryEntry:Ze},i=!1,a=await Qe(()=>(i=!0,e===`move`?ye(r):be({...r,oldEvent:t.oldEvent})));return i||t.revert(),a};ui(t.event)?($e(!0),s((0,$.jsx)(ei,{action:e,onSelect:async e=>{let t=await n(e);return $e(!1),t||o(),t},onCancel:()=>{t.revert(),$e(!1)}},++Le.current),t.jsEvent)):n()},[re,o,W,s,Ze,Qe,G]),mt=(0,F.useCallback)(e=>{let t=_(e),n=j(`timeGridDay`);jr(t,n),M.current?.getApi().changeView(n,t)},[j]),ht=(0,F.useCallback)(e=>e.view.type===`timeGridWeek`&&h(e.date)===h(U)?[`fc-title-today`]:[],[U]),J=(0,F.useCallback)(e=>{if(e.view.type===`listMonth`){let t=e;return(0,$.jsxs)(`a`,{...t.navLinkAttrs,href:Craft.getCpUrl(`calendar/${g(e.date)}/${Or(j(`timeGridDay`))}`),id:t.textId,className:`calendar-agenda-day`,"aria-label":e.text,children:[(0,$.jsx)(`span`,{className:`calendar-agenda-day-number`,"aria-hidden":`true`,children:ii.format(e.date)}),(0,$.jsxs)(`span`,{className:`calendar-agenda-day-label`,"aria-hidden":`true`,children:[(0,$.jsx)(`span`,{children:ai.format(e.date)}),(0,$.jsx)(`span`,{className:`calendar-agenda-day-month`,children:oi.format(e.date)})]}),h(e.date)===h(U)&&(0,$.jsx)(`span`,{className:`calendar-agenda-today`,children:Craft.t(`calendar`,`Today`)})]})}if(e.view.type!==`timeGridWeek`)return e.text;let t=ri.format(e.date),n=ii.format(e.date);return(0,$.jsxs)($.Fragment,{children:[(0,$.jsx)(`span`,{className:`fc-day-header-label`,children:t}),(0,$.jsx)(`span`,{className:`fc-day-header-date`,children:n})]})},[j,U]);if(!A)return null;let Y=document.querySelector(`[data-calendar-history-root]`),gt=E&&D?(0,$.jsx)(Br,{canUndo:Xe.canUndo,canRedo:Xe.canRedo,disabled:G||L||K||P!==null,onReplay:e=>{o(),Xe.replay(e)}}):null,_t=document.querySelector(`[data-calendar-search-root]`),vt=(0,$.jsx)(Hr,{initialSearch:R,onSearchChange:ot});return(0,$.jsxs)(Pe,{ref:we,children:[_t?(0,Cr.createPortal)(vt,_t):vt,Y?(0,Cr.createPortal)(gt,Y):gt,pe===`listMonth`&&Te&&(0,Cr.createPortal)((0,$.jsx)(ae,{range:c,disabled:G||K||P!==null,onChange:e=>{clearTimeout(N.current),o(),d(e)}}),Te),z&&(0,$.jsxs)(`div`,{className:`calendar-event-load-error`,children:[(0,$.jsx)(`span`,{role:`alert`,children:Craft.t(`calendar`,`Couldn’t load events.`)}),(0,$.jsx)(`button`,{type:`button`,className:`btn small`,onClick:()=>{De(),W()},children:Craft.t(`app`,`Retry`)})]}),(0,$.jsx)(T,{...S(),ref:M,themeSystem:`bootstrap5`,plugins:[w,ce,ie,ne],customButtons:Ye,initialView:pe,initialDate:f,height:pe===`listMonth`||pe===`calendarYear`?`auto`:void 0,locale:m,views:nt,timeZone:`UTC`,now:U,nowIndicator:!0,firstDay:y,nextDayThreshold:b,fixedWeekCount:!0,dayMaxEventRows:!0,editable:E&&D&&!G&&!K&&!L,selectable:Se,selectMirror:!1,selectMinDistance:5,slotDuration:qe,snapDuration:qe,navLinks:!0,navLinkDayClick:mt,select:Se?st:void 0,dateClick:Se?ct:void 0,dayHeaderClassNames:ht,dayHeaderContent:J,events:Je,eventClassNames:le,eventContent:se,progressiveEventRendering:!0,eventTimeFormat:v.time.short.js,loading:e=>{e&&B(!1),Be(e)},eventSourceFailure:()=>B(!0),noEventsContent:()=>z?null:(0,$.jsx)(`span`,{role:`status`,children:Craft.t(`calendar`,L?`Loading events…`:R?`No matching events in this date range.`:`No events in this date range.`)}),eventDidMount:dt,eventWillUnmount:ft,eventMouseEnter:e=>{P!==null||Ie.current||G||L||K||k(e.event,e.jsEvent.target)!==`ignore`&&(clearTimeout(N.current),N.current=setTimeout(()=>s((0,$.jsx)(ni,{fcEvent:e}),e.el,ci),300),e.jsEvent.preventDefault(),e.jsEvent.stopPropagation())},eventMouseLeave:q,eventDragStart:lt,eventDragStop:ut,eventResizeStart:lt,eventResizeStop:ut,eventClick:e=>{P!==null||G||L||K?e.jsEvent.preventDefault():k(e.event,e.jsEvent.target)===`open`&&(q(),s((0,$.jsx)(ni,{fcEvent:e}),e.el),e.jsEvent.preventDefault(),e.jsEvent.stopPropagation())},eventDrop:e=>pt(`move`,e),eventResize:e=>pt(`resize`,e),headerToolbar:{start:`title`,center:xe.join(`,`),end:Mr},buttonText:{dayGridMonth:Craft.t(`calendar`,`Month`),timeGridWeek:Craft.t(`calendar`,`Week`),timeGridDay:Craft.t(`calendar`,`Day`),listMonth:Craft.t(`calendar`,`Agenda`),calendarYear:Craft.t(`calendar`,`Year`),today:Craft.t(`calendar`,`Today`)},datesSet:({view:e})=>{r(e.calendar.getDate()),setTimeout(()=>{me(e.type),jr(e.calendar.getDate(),e.type)},50)}}),We]})},fi=(0,F.createContext)(null),pi=()=>(0,F.useContext)(fi),mi=()=>{window.location.href=Craft.getCpUrl(`calendar/settings/solspaceai`)},hi=({buttonRef:e,isSolspaceAiConnected:t,canEditEvents:n})=>{let{showPopover:r,hidePopover:i}=p(),a=pi();return n?(0,$.jsx)(Re,{ref:e,connected:t,onClick:()=>{if(!t||!a){mi();return}let n=e.current;n&&r((0,$.jsx)(re,{onCancel:i,onApplyDraft:e=>{a.applyAiDraft(e),i()}}),n,{alignment:`end`,position:[`bottom`,`top`,`right`,`left`]})}}):null},gi=e.div`
  color: var(--gray-600);
`,_i=e.div`
  display: grid;
  grid-template-columns: 20px 1fr 20px;
  align-items: center;
  margin-bottom: 10px;

  > span {
    color: var(--gray-600);
    font-size: 13px;
    font-weight: 600;
    text-align: center;
    white-space: nowrap;
  }
`,vi=e.button`
  position: relative;
  width: 20px;
  height: 20px;
  margin: 0;
  padding: 0;
  border: 0;
  border-radius: 3px;
  background: transparent;
  cursor: pointer;

  &::before {
    content: "";
    position: absolute;
    top: 6px;
    left: ${({$next:e})=>e?`4px`:`7px`};
    width: 7px;
    height: 7px;
    border: solid var(--gray-600);
    border-width: 0 0 2px 2px;
    transform: rotate(${({$next:e})=>e?`225deg`:`45deg`});
  }

  &:hover {
    background: var(--button-bg--hover);
  }
`,yi=e.div`
  display: grid;
  grid-template-columns: repeat(7, minmax(0, 1fr));
  margin-bottom: 7px;

  span {
    color: var(--gray-600);
    font-size: 13px;
    font-weight: 600;
    text-align: center;
  }
`,bi=e.div`
  display: grid;
  grid-template-columns: repeat(7, minmax(0, 1fr));
  row-gap: 4px;
`,xi=e.button`
  justify-self: center;
  display: inline-flex;
  width: 24px;
  height: 24px;
  align-items: center;
  justify-content: center;
  margin: 0;
  padding: 0;
  border: 0;
  border-radius: ${({$isToday:e})=>e?`50%`:`3px`};
  background: ${({$isToday:e})=>e?`var(--primary-button-bg)`:`transparent`};
  color: ${({$isCurrentMonth:e,$isToday:t})=>t?`var(--white)`:e?`var(--gray-600)`:`var(--light-text-color)`};
  cursor: pointer;
  font-size: 13px;
  line-height: 1;

  &:hover {
    background: ${({$isToday:e})=>e?`var(--primary-button-bg)`:`var(--button-bg--hover)`};
  }
`,Si=(e,t,n)=>new Date(Date.UTC(e,t,n)),Ci=e=>Si(e.getUTCFullYear(),e.getUTCMonth(),1),wi=(e,t)=>Si(e.getUTCFullYear(),e.getUTCMonth()+t,1),Ti=({selectedDate:e,onDateSelect:t})=>{let{language:n,weekStartDay:r}=l(),[i,a]=(0,F.useState)(()=>Ci(e));(0,F.useEffect)(()=>{a(Ci(e))},[e]);let o=(0,F.useMemo)(()=>new Intl.DateTimeFormat(n,{month:`long`,year:`numeric`,timeZone:`UTC`}),[n]),s=(0,F.useMemo)(()=>new Intl.DateTimeFormat(n,{weekday:`narrow`,timeZone:`UTC`}),[n]),c=(0,F.useMemo)(()=>Array.from({length:7},(e,t)=>s.format(Si(2023,0,1+r+t))),[r,s]),u=(0,F.useMemo)(()=>{let e=i.getUTCFullYear(),t=i.getUTCMonth(),n=Si(e,t,1),a=Si(e,t+1,0),o=(n.getUTCDay()-r+7)%7,s=((r+6)%7-a.getUTCDay()+7)%7,c=o+a.getUTCDate()+s;return Array.from({length:c},(n,r)=>Si(e,t,1-o+r))},[i,r]),d=h(new Date);return(0,$.jsxs)(gi,{children:[(0,$.jsxs)(_i,{children:[(0,$.jsx)(vi,{"aria-label":Craft.t(`calendar`,`Previous month`),type:`button`,onClick:()=>a(e=>wi(e,-1))}),(0,$.jsx)(`span`,{children:o.format(i)}),(0,$.jsx)(vi,{"aria-label":Craft.t(`calendar`,`Next month`),type:`button`,$next:!0,onClick:()=>a(e=>wi(e,1))})]}),(0,$.jsx)(yi,{children:c.map((e,t)=>(0,$.jsx)(`span`,{children:e},`${e}-${t}`))}),(0,$.jsx)(bi,{children:u.map(e=>{let r=h(e);return(0,$.jsx)(xi,{"aria-label":e.toLocaleDateString(n,{timeZone:`UTC`}),type:`button`,$isCurrentMonth:e.getUTCMonth()===i.getUTCMonth(),$isToday:r===d,onClick:()=>t(e),children:e.getUTCDate()},r)})})]})},Ei=i`
  100% {
    transform: translateX(100%);
  }
`,Di=e.div`
  position: relative;
  overflow: hidden;

  background: ${D.gray200};

  &::after {
    content: "";

    position: absolute;
    inset: 0;

    transform: translateX(-100%);
    background: linear-gradient(
      90deg,
      transparent,
      rgb(from ${D.gray050} r g b / 70%),
      transparent
    );

    animation: ${Ei} 1.4s ${E.easeInOut} infinite;
  }
`,Oi=({width:e=`100%`,height:t=16,borderRadius:n=4,className:r})=>(0,$.jsx)(Di,{"aria-hidden":`true`,className:r,style:{borderRadius:n,height:t,width:e}}),ki=async e=>{let t=await m(d(`/api/calendars`),{signal:e});if(!t.ok)throw Error(`Failed to fetch calendars`);return t.json()},Ai=()=>{let[e,t]=(0,F.useState)([]),[n,r]=(0,F.useState)(null),[i,a]=(0,F.useState)(!1),o=(0,F.useCallback)(async e=>{a(!0),r(null);try{let n=await ki(e);t(n)}catch(e){if(e instanceof DOMException&&e.name===`AbortError`)return;r(e instanceof Error?e:Error(`Failed to fetch calendars`))}finally{a(!1)}},[]);return(0,F.useEffect)(()=>{let e=new AbortController;return o(e.signal),()=>{e.abort()}},[o]),{data:e,error:n,isPending:i,refetch:o}},ji=e.div`
  padding: 0;
`,Mi=e.div`
  display: flex;
  flex-direction: column;
`,Ni=e.hr`
  width: 100%;
  margin: 16px 0;
  border: 0;
  border-top: 1px solid var(--border-hairline);
`,Pi=e.ul`
  display: flex;
  flex-direction: column;
  gap: 6px;

  margin: 0;
  padding: 0;

  list-style: none;
`,Fi=e.li`
  margin: 0;
`,Ii=e.label`
  display: flex;
  align-items: center;
  gap: 9px;

  padding: 0;

  border-radius: 4px;

  color: ${D.gray800};
  cursor: pointer;
`,Li=e.input`
  position: absolute;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);

  &:focus-visible + span {
    outline: 2px solid var(--focus-ring-color, var(--link-color));
    outline-offset: 2px;
  }

  &:checked + span {
    border: 1px solid var(--calendar-color);
  }

  &:checked + span:after {
    opacity: 1;
  }
`,Ri=e.span`
  position: relative;

  width: 15px;
  height: 15px;

  border: 1px solid var(--calendar-color);
  border-radius: 50%;
  background-color: var(--calendar-color);

  &:after {
    content: "";

    position: absolute;
    top: 50%;
    left: 50%;

    width: 4px;
    height: 7px;

    border: solid var(--calendar-color-contrast);
    border-width: 0 2px 2px 0;

    opacity: 0;
    transform: translate(-50%, -60%) rotate(45deg);
  }
`,zi=e.span`
  font-size: 13px;

  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
`,Bi=e.div`
  display: flex;
  flex-direction: column;
  gap: 8px;
`,Vi=e.div`
  font-size: 13px;
  color: var(--fg-error, var(--error-color));
`,Hi=({hiddenCalendarIds:e,onToggleCalendar:t})=>{let{data:n,error:r,isPending:i}=Ai(),a=new Set(e),o=i&&n.length===0;return(0,$.jsxs)(ji,{children:[o&&(0,$.jsxs)(Bi,{children:[(0,$.jsx)(Oi,{height:16}),(0,$.jsx)(Oi,{height:16}),(0,$.jsx)(Oi,{height:16})]}),!o&&r&&(0,$.jsx)(Vi,{children:r.message}),!o&&!r&&(0,$.jsx)(Pi,{children:n.map(e=>(0,$.jsx)(Fi,{children:(0,$.jsxs)(Ii,{style:{"--calendar-color":e.color.base,"--calendar-color-contrast":e.color.contrast},children:[(0,$.jsx)(Li,{type:`checkbox`,checked:!a.has(e.id),onChange:()=>t(e.id)}),(0,$.jsx)(Ri,{}),(0,$.jsx)(zi,{children:e.title})]})},e.id))})]})},Ui=()=>{let e=document.querySelector(`[data-sidebar-root]`),t=document.querySelector(`[data-ai-create-root]`),{isSolspaceAiConnected:n,canEditEvents:r,currentDay:i}=l(),{hiddenCalendarIds:a,toggleCalendarVisibility:o}=Ar(),s=(0,F.useRef)(null),[c,u]=(0,F.useState)(null),[d,p]=(0,F.useState)(()=>new Date(i)),[m,h]=(0,F.useState)(null),g=(0,F.useCallback)(e=>{u(()=>e)},[]),_=(0,F.useCallback)(e=>{c?.(e)},[c]);return(0,$.jsx)(f,{children:(0,$.jsxs)(fi.Provider,{value:{applyAiDraft:_},children:[(0,$.jsx)(di,{hiddenCalendarIds:a,registerApplyAiDraft:g,selectedDate:d,onDateChange:p,miniDateSelection:m,onMiniDateSelectionHandled:()=>h(null)}),t&&(0,Cr.createPortal)((0,$.jsx)(hi,{buttonRef:s,isSolspaceAiConnected:n,canEditEvents:r}),t),e&&(0,Cr.createPortal)((0,$.jsxs)(Mi,{children:[(0,$.jsx)(Hi,{hiddenCalendarIds:a,onToggleCalendar:o}),(0,$.jsx)(Ni,{}),(0,$.jsx)(Ti,{selectedDate:d,onDateSelect:e=>{p(e),h(e)}})]}),e)]})})},Wi=document.getElementById(`calendar-overview`),Gi=Wi.querySelector(`[data-root]`),Ki=Wi.querySelector(`[data-config]`),qi=JSON.parse(Ki?.textContent||`{}`);wr.createRoot(Gi).render((0,$.jsx)(c,{config:qi,children:(0,$.jsx)(ur,{basename:d(`/`,!1),children:(0,$.jsx)(En,{children:(0,$.jsxs)(wn,{path:`/`,element:(0,$.jsx)(Sr,{}),children:[(0,$.jsx)(wn,{index:!0,element:(0,$.jsx)(Ui,{})}),(0,$.jsx)(wn,{path:`overview`,element:(0,$.jsx)(Ui,{})}),(0,$.jsx)(wn,{path:`:year/:month/:day/:view?`,element:(0,$.jsx)(Ui,{})})]})})})}));